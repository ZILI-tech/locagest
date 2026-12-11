<?php
require_once __DIR__ . '/NotificationModel.php';

/**
 * Suivi des loyers : échéancier, paiements, reçus.
 *
 * RÈGLES
 *  - Le loyer se paie À TERME ÉCHU : le mois doit s'écouler avant le paiement. La 1re échéance tombe donc
 *    30 jours après l'entrée du locataire (début + 30 j), puis tous les 30 jours (+ 60 j, + 90 j...).
 *    Chaque paiement couvre les 30 jours qui viennent de s'écouler. Le calendrier ne dérive pas : il reste
 *    ancré sur la date d'entrée, que le locataire paie en avance ou en retard.
 *  - Un paiement enregistré règle toujours la plus ancienne échéance impayée ; l'échéance suivante avance donc de 30 jours.
 *  - 3 jours avant l'échéance : rappel au gérant. 3 jours après sans paiement : alerte au propriétaire.
 *  - Le suivi ne commence qu'à la date "suivi_loyers_depuis" (par défaut : le jour de la mise en service),
 *    pour ne pas inventer des impayés sur des mois antérieurs dont rien n'a été enregistré.
 */
class PaiementModel {
    const PERIODE_JOURS      = 30;
    const RAPPEL_AVANT_JOURS = 3;
    const ALERTE_APRES_JOURS = 3;
    const MODES = ['Espèces', 'Mobile Money', 'Virement bancaire', 'Chèque'];

    const ORDRE_ETATS = ['retard' => 0, 'du' => 1, 'bientot' => 2, 'a_jour' => 3, 'termine' => 4];

    private $db;

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    // ------------------------------------------------------------------ Mise en place

    public function assurerTables() {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS paiements_loyers (
              id INT AUTO_INCREMENT PRIMARY KEY,
              contrat_id INT NOT NULL,
              bien_id INT NOT NULL,
              locataire_id INT NOT NULL,
              echeance DATE NOT NULL,
              date_paiement DATE NOT NULL,
              montant DECIMAL(12,2) NOT NULL,
              loyer_attendu DECIMAL(12,2) NOT NULL,
              mode_paiement VARCHAR(40) NOT NULL,
              reference VARCHAR(100) NULL,
              note VARCHAR(255) NULL,
              numero_recu VARCHAR(30) NULL,
              enregistre_par_id INT NULL,
              enregistre_par VARCHAR(100) NULL,
              annule TINYINT(1) NOT NULL DEFAULT 0,
              motif_annulation VARCHAR(255) NULL,
              annule_par VARCHAR(100) NULL,
              annule_le DATETIME NULL,
              created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              UNIQUE KEY uq_recu (numero_recu),
              INDEX idx_contrat (contrat_id, echeance),
              INDEX idx_date (date_paiement)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS notifications_locagest (
              id INT AUTO_INCREMENT PRIMARY KEY,
              destinataire_role VARCHAR(20) NOT NULL,
              type VARCHAR(30) NOT NULL,
              titre VARCHAR(150) NOT NULL,
              message VARCHAR(500) NOT NULL,
              contrat_id INT NULL,
              echeance DATE NULL,
              lien VARCHAR(255) NULL,
              cree_par VARCHAR(100) NULL,
              created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              lu TINYINT(1) NOT NULL DEFAULT 0,
              lu_par VARCHAR(100) NULL,
              lu_le DATETIME NULL,
              INDEX idx_dest (destinataire_role, lu),
              INDEX idx_contrat (contrat_id, echeance)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS reglages_locagest (
              cle VARCHAR(60) NOT NULL PRIMARY KEY,
              valeur VARCHAR(255) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $stmt = $this->db->prepare("INSERT IGNORE INTO reglages_locagest (cle, valeur) VALUES ('suivi_loyers_depuis', :d)");
        $stmt->execute([':d' => date('Y-m-d')]);
    }

    public function getSuiviDepuis() {
        $v = $this->db->query("SELECT valeur FROM reglages_locagest WHERE cle = 'suivi_loyers_depuis'")->fetchColumn();
        return $v ?: date('Y-m-d');
    }

    public function setSuiviDepuis($date) {
        $stmt = $this->db->prepare("
            INSERT INTO reglages_locagest (cle, valeur) VALUES ('suivi_loyers_depuis', :d)
            ON DUPLICATE KEY UPDATE valeur = :d2
        ");
        $stmt->execute([':d' => $date, ':d2' => $date]);
    }

    // ------------------------------------------------------------------ Échéancier et état de chaque contrat

    /**
     * État du paiement de chaque contrat (ou d'un seul).
     * Clés ajoutées : prochaine_echeance, jours (>0 : dans N jours ; <=0 : en retard de -N jours), nb_echus,
     * montant_du, etat ('retard'|'du'|'bientot'|'a_jour'|'termine'), dernier_paiement, derniere_alerte.
     * Triés : retards d'abord.
     */
    public function getSuivi($contratId = null) {
        $suiviDepuis = new DateTime($this->getSuiviDepuis());
        $aujourdhui = new DateTime('today');

        $sql = "
            SELECT c.id AS contrat_id, c.bien_id, c.locataire_id, c.date_debut, c.date_fin, c.montant_loyer, c.statut,
                   b.code_bien, l.nom AS locataire_nom, l.prenom AS locataire_prenom
            FROM contrats c
            JOIN biens b ON b.id = c.bien_id
            JOIN locataires l ON l.id = c.locataire_id";
        $params = [];
        if ($contratId !== null) {
            $sql .= " WHERE c.id = :id";
            $params[':id'] = (int)$contratId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $contrats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($contrats)) {
            return [];
        }

        // Échéances déjà réglées
        $payes = [];
        $stmt = $this->db->query("SELECT contrat_id, echeance FROM paiements_loyers WHERE annule = 0");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $payes[$r['contrat_id']][$r['echeance']] = true;
        }

        // Dernier paiement de chaque contrat
        $derniers = [];
        $stmt = $this->db->query("
            SELECT id, contrat_id, date_paiement, echeance, montant, numero_recu
            FROM paiements_loyers WHERE annule = 0 ORDER BY date_paiement DESC, id DESC");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (!isset($derniers[$r['contrat_id']])) {
                $derniers[$r['contrat_id']] = $r;
            }
        }

        // Dernière alerte envoyée au gérant, par contrat et échéance
        $alertes = [];
        $stmt = $this->db->query("
            SELECT contrat_id, echeance, MAX(created_at) AS dernier
            FROM notifications_locagest WHERE type = 'alerte_paiement' GROUP BY contrat_id, echeance");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $alertes[$r['contrat_id'] . '|' . $r['echeance']] = $r['dernier'];
        }

        $res = [];
        foreach ($contrats as $c) {
            $calc = $this->calculerContrat($c, $suiviDepuis, $payes[$c['contrat_id']] ?? [], $aujourdhui);
            $c = array_merge($c, $calc);
            $c['dernier_paiement'] = $derniers[$c['contrat_id']] ?? null;
            $c['derniere_alerte'] = $c['prochaine_echeance'] ? ($alertes[$c['contrat_id'] . '|' . $c['prochaine_echeance']] ?? null) : null;
            $res[] = $c;
        }

        usort($res, function ($a, $b) {
            $oa = self::ORDRE_ETATS[$a['etat']]; $ob = self::ORDRE_ETATS[$b['etat']];
            if ($oa !== $ob) { return $oa <=> $ob; }
            return ($a['jours'] ?? 0) <=> ($b['jours'] ?? 0);
        });
        return $res;
    }

    private function calculerContrat(array $c, DateTime $suiviDepuis, array $payes, DateTime $aujourdhui) {
        $debut = new DateTime($c['date_debut']);
        $fin = (!empty($c['date_fin']) && $c['date_fin'] > '2000-01-01') ? new DateTime($c['date_fin']) : null;

        // Paiement à terme échu : la 1re échéance est 30 jours après l'entrée (k = 1), ou la première
        // échéance postérieure au début du suivi si le contrat était déjà en cours
        $k = 1;
        if ($suiviDepuis > $debut) {
            $k = max(1, (int)ceil($debut->diff($suiviDepuis)->days / self::PERIODE_JOURS));
        }

        $prochaine = null;
        $nbEchus = 0;
        for ($i = 0; $i < 1000; $i++, $k++) {
            $d = (clone $debut)->modify('+' . (self::PERIODE_JOURS * $k) . ' days');
            if ($fin !== null && $d > $fin) {
                break; // un mois qui n'est pas entièrement écoulé à la fin du contrat n'est pas dû
            }
            $ds = $d->format('Y-m-d');
            if (!isset($payes[$ds])) {
                if ($prochaine === null) { $prochaine = $ds; }
                if ($d <= $aujourdhui)   { $nbEchus++; }
            }
            if ($d > $aujourdhui && $prochaine !== null) {
                break;
            }
        }

        $jours = null;
        if ($prochaine === null) {
            $etat = 'termine';
        } else {
            $jours = (int)$aujourdhui->diff(new DateTime($prochaine))->format('%r%a');
            if ($jours <= -self::ALERTE_APRES_JOURS)   { $etat = 'retard'; }
            elseif ($jours <= 0)                       { $etat = 'du'; }
            elseif ($jours <= self::RAPPEL_AVANT_JOURS) { $etat = 'bientot'; }
            else                                       { $etat = 'a_jour'; }
        }

        return [
            'prochaine_echeance' => $prochaine,
            'jours'              => $jours,
            'nb_echus'           => $nbEchus,
            'montant_du'         => $nbEchus * (float)$c['montant_loyer'],
            'etat'               => $etat,
        ];
    }

    /** Contrats à signaler au gérant : échéance dans 3 jours ou moins, ou déjà dépassée. */
    public function getARappelerGerant() {
        return array_values(array_filter($this->getSuivi(), function ($s) {
            return in_array($s['etat'], ['bientot', 'du', 'retard'], true);
        }));
    }

    /** Contrats à signaler au propriétaire : au moins 3 jours de retard. */
    public function getEnRetard() {
        return array_values(array_filter($this->getSuivi(), function ($s) { return $s['etat'] === 'retard'; }));
    }

    /** Pastilles de la navigation. */
    public function getBadges($role) {
        $suivi = $this->getSuivi();
        $notifs = new NotificationModel($this->db);
        if ($role === Auth::ROLE_GERANT) {
            $n = 0;
            foreach ($suivi as $s) { if (in_array($s['etat'], ['bientot', 'du', 'retard'], true)) { $n++; } }
            return ['loyers' => $n, 'notifications' => $notifs->compterNonLues('gerant')];
        }
        $n = 0;
        foreach ($suivi as $s) { if ($s['etat'] === 'retard') { $n++; } }
        return ['loyers' => $n, 'notifications' => 0];
    }

    // ------------------------------------------------------------------ Enregistrement d'un paiement

    /**
     * Enregistre le paiement de la plus ancienne échéance impayée du contrat.
     * @return int|null id du paiement, ou null si le contrat n'a plus rien à payer
     */
    public function enregistrer($contratId, $datePaiement, $montant, $mode, $reference, $note, $userId, $userNom) {
        $this->db->beginTransaction();
        try {
            // Verrou : empêche un double clic d'enregistrer deux fois la même échéance
            $verrou = $this->db->prepare("SELECT id FROM contrats WHERE id = :id FOR UPDATE");
            $verrou->execute([':id' => $contratId]);
            $verrou->fetchAll();

            $suivi = $this->getSuivi($contratId);
            if (empty($suivi) || $suivi[0]['prochaine_echeance'] === null) {
                $this->db->rollBack();
                return null;
            }
            $s = $suivi[0];

            $stmt = $this->db->prepare("
                INSERT INTO paiements_loyers
                  (contrat_id, bien_id, locataire_id, echeance, date_paiement, montant, loyer_attendu,
                   mode_paiement, reference, note, enregistre_par_id, enregistre_par)
                VALUES
                  (:contrat, :bien, :locataire, :echeance, :datep, :montant, :loyer,
                   :mode, :ref, :note, :uid, :unom)
            ");
            $stmt->execute([
                ':contrat' => $contratId, ':bien' => $s['bien_id'], ':locataire' => $s['locataire_id'],
                ':echeance' => $s['prochaine_echeance'], ':datep' => $datePaiement,
                ':montant' => $montant, ':loyer' => $s['montant_loyer'],
                ':mode' => $mode, ':ref' => ($reference !== '' ? $reference : null), ':note' => ($note !== '' ? $note : null),
                ':uid' => $userId, ':unom' => $userNom
            ]);
            $id = (int)$this->db->lastInsertId();

            $this->db->prepare("UPDATE paiements_loyers SET numero_recu = :n WHERE id = :id")
                     ->execute([':n' => sprintf('REC-%s-%06d', date('Y'), $id), ':id' => $id]);

            $this->db->commit();
            return $id;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) { $this->db->rollBack(); }
            throw $e;
        }
    }

    public function getPaiement($id) {
        $stmt = $this->db->prepare("
            SELECT p.*, b.code_bien, l.nom AS locataire_nom, l.prenom AS locataire_prenom
            FROM paiements_loyers p
            JOIN biens b ON b.id = p.bien_id
            JOIN locataires l ON l.id = p.locataire_id
            WHERE p.id = :id
        ");
        $stmt->execute([':id' => (int)$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function annuler($id, $motif, $nom) {
        $stmt = $this->db->prepare("
            UPDATE paiements_loyers SET annule = 1, motif_annulation = :m, annule_par = :n, annule_le = :q
            WHERE id = :id AND annule = 0
        ");
        $stmt->execute([':m' => $motif, ':n' => $nom, ':q' => date('Y-m-d H:i:s'), ':id' => (int)$id]);
        return $stmt->rowCount() > 0;
    }

    // ------------------------------------------------------------------ Historique

    /**
     * Historique des paiements, filtré et paginé.
     * @param array $f bien (code), contrat (id), du, au (date de paiement), annule ('non'|'oui'|'seulement'), ecart (0|1)
     * @return array ['lignes' => [...], 'total' => int, 'somme' => float]
     */
    public function rechercher(array $f, $limite = 25, $offset = 0) {
        $where = [];
        $params = [];
        if (!empty($f['bien']))    { $where[] = 'b.code_bien = :bien';        $params[':bien'] = $f['bien']; }
        if (!empty($f['contrat'])) { $where[] = 'p.contrat_id = :contrat';    $params[':contrat'] = (int)$f['contrat']; }
        if (!empty($f['locataire'])) { $where[] = 'p.locataire_id = :locataire'; $params[':locataire'] = (int)$f['locataire']; }
        if (!empty($f['du']))      { $where[] = 'p.date_paiement >= :du';     $params[':du'] = $f['du']; }
        if (!empty($f['au']))      { $where[] = 'p.date_paiement <= :au';     $params[':au'] = $f['au']; }
        $annule = $f['annule'] ?? 'non';
        if ($annule === 'non')           { $where[] = 'p.annule = 0'; }
        elseif ($annule === 'seulement') { $where[] = 'p.annule = 1'; }
        if (!empty($f['ecart']))   { $where[] = 'ABS(p.montant - p.loyer_attendu) > 0.005'; }
        $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $from = "FROM paiements_loyers p
                 JOIN biens b ON b.id = p.bien_id
                 JOIN locataires l ON l.id = p.locataire_id";

        $stmt = $this->db->prepare("
            SELECT COUNT(*) AS n, COALESCE(SUM(CASE WHEN p.annule = 0 THEN p.montant ELSE 0 END), 0) AS somme
            $from $sqlWhere");
        $stmt->execute($params);
        $tot = $stmt->fetch(PDO::FETCH_ASSOC);

        $limite = ($limite === null) ? 5000 : max(1, (int)$limite);
        $offset = max(0, (int)$offset);
        $stmt = $this->db->prepare("
            SELECT p.*, b.code_bien, l.nom AS locataire_nom, l.prenom AS locataire_prenom
            $from $sqlWhere
            ORDER BY p.date_paiement DESC, p.id DESC
            LIMIT $limite OFFSET $offset");
        $stmt->execute($params);
        $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($lignes as &$r) {
            $r['ecart'] = abs((float)$r['montant'] - (float)$r['loyer_attendu']) > 0.005;
            $r['saisi_apres'] = (int)(new DateTime($r['date_paiement']))->diff(new DateTime(substr($r['created_at'], 0, 10)))->format('%r%a');
            $r['periode_debut'] = (new DateTime($r['echeance']))->modify('-' . self::PERIODE_JOURS . ' days')->format('Y-m-d');
            $r['periode_fin'] = (new DateTime($r['echeance']))->modify('-1 day')->format('Y-m-d');
        }
        unset($r);

        return ['lignes' => $lignes, 'total' => (int)$tot['n'], 'somme' => (float)$tot['somme']];
    }

    // ------------------------------------------------------------------ Rapport financier (propriétaire)

    /**
     * Bilan des N derniers mois, mois par mois (même règle d'échéances que le suivi) :
     *  - attendu   : loyers dont l'échéance tombe dans le mois (depuis le début du suivi) ;
     *  - regle     : parmi eux, ceux qui sont payés (à n'importe quelle date) ;
     *  - encaisse  : argent réellement reçu dans le mois (date du paiement), toutes échéances confondues.
     * @return array liste de ['mois' => 'YYYY-MM', 'nb_attendu', 'attendu', 'nb_regle', 'regle', 'nb_encaisse', 'encaisse']
     */
    public function getRapportMensuel($nbMois = 12) {
        $nbMois = max(1, min(36, (int)$nbMois));
        $aujourdhui = new DateTime('today');
        $debutFenetre = new DateTime(date('Y-m-01', strtotime('first day of -' . ($nbMois - 1) . ' months')));
        $suiviDepuis = new DateTime($this->getSuiviDepuis());
        $depart = ($suiviDepuis > $debutFenetre) ? $suiviDepuis : $debutFenetre;

        $mois = [];
        for ($i = $nbMois - 1; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime('first day of -' . $i . ' months'));
            $mois[$ym] = ['mois' => $ym, 'nb_attendu' => 0, 'attendu' => 0.0, 'nb_regle' => 0, 'regle' => 0.0, 'nb_encaisse' => 0, 'encaisse' => 0.0];
        }

        // Échéances réglées : contrat|échéance => montant payé
        $payes = [];
        foreach ($this->db->query("SELECT contrat_id, echeance, montant FROM paiements_loyers WHERE annule = 0")->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $payes[$r['contrat_id'] . '|' . $r['echeance']] = (float)$r['montant'];
        }

        // Échéances de chaque contrat tombant dans la fenêtre
        $contrats = $this->db->query("SELECT id, date_debut, date_fin, montant_loyer FROM contrats")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($contrats as $c) {
            $debut = new DateTime($c['date_debut']);
            $fin = (!empty($c['date_fin']) && $c['date_fin'] > '2000-01-01') ? new DateTime($c['date_fin']) : null;
            $k = 1;
            if ($depart > $debut) {
                $k = max(1, (int)floor($debut->diff($depart)->days / self::PERIODE_JOURS));
            }
            for ($n = 0; $n < 1000; $n++, $k++) {
                $d = (clone $debut)->modify('+' . (self::PERIODE_JOURS * $k) . ' days');
                if ($d > $aujourdhui || ($fin !== null && $d > $fin)) {
                    break;
                }
                if ($d < $depart) {
                    continue;
                }
                $ym = $d->format('Y-m');
                if (!isset($mois[$ym])) {
                    continue;
                }
                $mois[$ym]['nb_attendu']++;
                $mois[$ym]['attendu'] += (float)$c['montant_loyer'];
                $cle = $c['id'] . '|' . $d->format('Y-m-d');
                if (isset($payes[$cle])) {
                    $mois[$ym]['nb_regle']++;
                    $mois[$ym]['regle'] += $payes[$cle];
                }
            }
        }

        // Argent encaissé dans le mois
        $stmt = $this->db->prepare("
            SELECT DATE_FORMAT(date_paiement, '%Y-%m') AS ym, COUNT(*) AS n, COALESCE(SUM(montant), 0) AS somme
            FROM paiements_loyers WHERE annule = 0 AND date_paiement >= :d GROUP BY ym
        ");
        $stmt->execute([':d' => $debutFenetre->format('Y-m-d')]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (isset($mois[$r['ym']])) {
                $mois[$r['ym']]['nb_encaisse'] = (int)$r['n'];
                $mois[$r['ym']]['encaisse'] = (float)$r['somme'];
            }
        }
        return array_values($mois);
    }

    /** Total encaissé et nombre de paiements du mois en cours. */
    public function getEncaisseMois() {
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(montant), 0) AS somme, COUNT(*) AS n
            FROM paiements_loyers
            WHERE annule = 0 AND date_paiement >= :d1 AND date_paiement <= :d2
        ");
        $stmt->execute([':d1' => date('Y-m-01'), ':d2' => date('Y-m-t')]);
        $r = $stmt->fetch(PDO::FETCH_ASSOC);
        return ['somme' => (float)$r['somme'], 'n' => (int)$r['n']];
    }
}
?>
