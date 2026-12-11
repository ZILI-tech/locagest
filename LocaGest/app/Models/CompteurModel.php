<?php

class CompteurModel {
    private $db;

    // Seuils de consommation suspecte pour un bien "Disponible" (par JOUR écoulé entre 2 relevés).
    // À ajuster selon vos biens : un frigo oublié ou une veilleuse restent sous ces valeurs.
    const SEUIL_ELEC_KWH_JOUR = 2.0;
    const SEUIL_EAU_M3_JOUR   = 0.2;

    // Un bien sans relevé depuis plus de N jours apparaît dans les alertes du dashboard
    const DELAI_RELEVE_JOURS = 30;

    // Un relevé saisi plus de N jours après la date indiquée est signalé comme "antidaté"
    const ANTIDATE_JOURS = 3;

    // Types de relevé autorisés
    const TYPES_RELEVE = ['periodique', 'entree', 'sortie'];

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    // -------------------------------------------------------------------------
    // 1. ENREGISTREMENT
    // -------------------------------------------------------------------------

    /**
     * Ajoute un relevé. $index_eau et $index_elec peuvent être null (relevé partiel).
     */
    public function ajouterReleve($bien_code, $date_releve, $index_eau, $index_elec, $utilisateur, $type_releve = 'periodique', $photo_eau = null, $photo_elec = null) {
        if (!in_array($type_releve, self::TYPES_RELEVE, true)) {
            $type_releve = 'periodique';
        }
        $stmt = $this->db->prepare("
            INSERT INTO releves_compteurs (bien_code, date_releve, index_eau, index_elec, type_releve, enregistre_par, photo_eau, photo_elec)
            VALUES (:bien_code, :date_releve, :index_eau, :index_elec, :type_releve, :utilisateur, :photo_eau, :photo_elec)
        ");
        return $stmt->execute([
            ':bien_code'   => $bien_code,
            ':date_releve' => $date_releve,
            ':index_eau'   => $index_eau,
            ':index_elec'  => $index_elec,
            ':type_releve' => $type_releve,
            ':utilisateur' => $utilisateur,
            ':photo_eau'   => $photo_eau,
            ':photo_elec'  => $photo_elec
        ]);
    }

    // ------------------------------------------------------------------
    // MODIFICATION / SUPPRESSION (propriétaire uniquement)
    // ------------------------------------------------------------------

    public function getReleve($id) {
        $stmt = $this->db->prepare("SELECT * FROM releves_compteurs WHERE id = :id");
        $stmt->execute([':id' => (int)$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function modifierReleve($id, $bien_code, $date_releve, $index_eau, $index_elec, $type_releve, $photo_eau, $photo_elec) {
        if (!in_array($type_releve, self::TYPES_RELEVE, true)) {
            $type_releve = 'periodique';
        }
        $stmt = $this->db->prepare("
            UPDATE releves_compteurs
            SET bien_code = :bien, date_releve = :d, index_eau = :eau, index_elec = :elec,
                type_releve = :type, photo_eau = :pe, photo_elec = :pl
            WHERE id = :id
        ");
        return $stmt->execute([
            ':bien' => $bien_code, ':d' => $date_releve, ':eau' => $index_eau, ':elec' => $index_elec,
            ':type' => $type_releve, ':pe' => $photo_eau, ':pl' => $photo_elec, ':id' => (int)$id
        ]);
    }

    public function supprimerReleve($id) {
        $stmt = $this->db->prepare("DELETE FROM releves_compteurs WHERE id = :id");
        $stmt->execute([':id' => (int)$id]);
        return $stmt->rowCount() > 0;
    }

    /** Vérifie qu'un code bien existe. */
    public function bienExiste($bien_code) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM biens WHERE code_bien = :code");
        $stmt->execute([':code' => $bien_code]);
        return (int)$stmt->fetchColumn() > 0;
    }

    // -------------------------------------------------------------------------
    // 2. LECTURE / AIDE À LA SAISIE
    // -------------------------------------------------------------------------

    /** Colonne autorisée uniquement (jamais de valeur venant de l'utilisateur dans le SQL). */
    private function colonne($compteur) {
        return $compteur === 'eau' ? 'index_eau' : 'index_elec';
    }

    /**
     * Index connus juste avant et juste après une date, pour un compteur ('eau' ou 'elec').
     * Sert à refuser un index incohérent (plus petit que le précédent, plus grand que le suivant).
     * @return array ['avant' => float|null, 'apres' => float|null]
     */
    public function getIndexEncadrants($bien_code, $compteur, $date_releve, $excludeId = null) {
        $col = $this->colonne($compteur);
        // En modification, le relevé modifié ne doit pas être comparé à lui-même
        $ex = $excludeId ? ' AND id <> ' . (int)$excludeId : '';

        $stmt = $this->db->prepare("
            SELECT $col FROM releves_compteurs
            WHERE bien_code = :code AND $col IS NOT NULL AND date_releve <= :d $ex
            ORDER BY date_releve DESC, id DESC LIMIT 1
        ");
        $stmt->execute([':code' => $bien_code, ':d' => $date_releve]);
        $avant = $stmt->fetchColumn();

        $stmt = $this->db->prepare("
            SELECT $col FROM releves_compteurs
            WHERE bien_code = :code AND $col IS NOT NULL AND date_releve > :d $ex
            ORDER BY date_releve ASC, id ASC LIMIT 1
        ");
        $stmt->execute([':code' => $bien_code, ':d' => $date_releve]);
        $apres = $stmt->fetchColumn();

        return [
            'avant' => ($avant === false) ? null : (float)$avant,
            'apres' => ($apres === false) ? null : (float)$apres
        ];
    }

    /**
     * Dernier index connu de chaque bien (affiché à côté du formulaire).
     * @return array ['CODE' => ['eau' => x|null, 'elec' => y|null, 'date_eau' => ..., 'date_elec' => ...]]
     */
    public function getDerniersIndexParBien() {
        $resultat = [];
        $codes = $this->db->query("SELECT code_bien FROM biens")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($codes as $code) {
            $resultat[$code] = ['eau' => null, 'elec' => null, 'date_eau' => null, 'date_elec' => null];
            foreach (['eau', 'elec'] as $c) {
                $col = $this->colonne($c);
                $stmt = $this->db->prepare("
                    SELECT $col AS idx, date_releve FROM releves_compteurs
                    WHERE bien_code = :code AND $col IS NOT NULL
                    ORDER BY date_releve DESC, id DESC LIMIT 1
                ");
                $stmt->execute([':code' => $code]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $resultat[$code][$c] = (float)$row['idx'];
                    $resultat[$code]['date_' . $c] = $row['date_releve'];
                }
            }
        }
        return $resultat;
    }

    /**
     * Relevé d'un bien le plus proche d'une date (à $tolerance jours près), en privilégiant un type donné.
     * Sert à reporter les index d'ENTRÉE sur le contrat de bail et ceux de SORTIE sur la résiliation.
     * @return array|null
     */
    public function getReleveProche($bien_code, $date, $typePrefere = null, $tolerance = 15) {
        $stmt = $this->db->prepare("
            SELECT *, ABS(DATEDIFF(date_releve, :d1)) AS ecart_jours
            FROM releves_compteurs
            WHERE bien_code = :code AND ABS(DATEDIFF(date_releve, :d2)) <= :tol
            ORDER BY (type_releve = :type) DESC, ecart_jours ASC, id DESC
            LIMIT 1
        ");
        $stmt->execute([':d1' => $date, ':d2' => $date, ':code' => $bien_code, ':tol' => (int)$tolerance, ':type' => (string)$typePrefere]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Derniers relevés d'un bien (fiche du bien). */
    public function getDerniersReleves($bien_code, $limite = 5) {
        $stmt = $this->db->prepare("
            SELECT * FROM releves_compteurs WHERE bien_code = :code
            ORDER BY date_releve DESC, id DESC LIMIT " . (int)$limite);
        $stmt->execute([':code' => $bien_code]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Derniers relevés enregistrés (historique affiché sous le formulaire). */
    public function getHistorique($limite = 15) {
        $stmt = $this->db->prepare("
            SELECT * FROM releves_compteurs
            ORDER BY date_releve DESC, id DESC
            LIMIT " . (int)$limite);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // -------------------------------------------------------------------------
    // 3. DÉTECTION D'OCCUPATION NON DÉCLARÉE
    // -------------------------------------------------------------------------

    /**
     * Un bien est suspect si, pour un compteur donné :
     *  - il est "Disponible",
     *  - AUCUN contrat ne couvre la période entre ses deux derniers relevés,
     *  - et la consommation PAR JOUR sur cette période dépasse le seuil.
     *
     * Le contrôle des dates de contrat évite la fausse alerte classique : le relevé
     * de SORTIE d'un locataire (bien déjà repassé "Disponible") n'est plus comparé
     * à un relevé pris pendant l'occupation.
     */
    public function getAnomaliesConsommation() {
        $biens = $this->db->query("
            SELECT id, code_bien, type FROM biens
            WHERE LOWER(statut) = 'disponible'
            ORDER BY code_bien ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $anomalies = [];
        foreach ($biens as $bien) {
            $anomalie = [
                'code_bien'           => $bien['code_bien'],
                'type'                => $bien['type'],
                'date_actuelle'       => null,
                'date_precedente'     => null,
                'jours'               => null,
                'conso_eau_suspecte'  => null,
                'conso_elec_suspecte' => null
            ];
            $suspect = false;

            foreach (['eau' => self::SEUIL_EAU_M3_JOUR, 'elec' => self::SEUIL_ELEC_KWH_JOUR] as $compteur => $seuil) {
                $col = $this->colonne($compteur);

                // Les deux derniers relevés de CE compteur (un relevé partiel est donc géré)
                $stmt = $this->db->prepare("
                    SELECT $col AS idx, date_releve FROM releves_compteurs
                    WHERE bien_code = :code AND $col IS NOT NULL
                    ORDER BY date_releve DESC, id DESC LIMIT 2
                ");
                $stmt->execute([':code' => $bien['code_bien']]);
                $releves = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (count($releves) < 2) {
                    continue;
                }

                $actuel   = $releves[0];
                $precedent = $releves[1];
                $conso = (float)$actuel['idx'] - (float)$precedent['idx'];
                if ($conso <= 0) {
                    continue; // compteur remplacé ou aucune consommation
                }

                $jours = max(1, (int)(new DateTime($precedent['date_releve']))->diff(new DateTime($actuel['date_releve']))->days);
                if (($conso / $jours) <= $seuil) {
                    continue;
                }
                if ($this->contratCouvrePeriode($bien['id'], $precedent['date_releve'], $actuel['date_releve'])) {
                    continue; // consommation normale : le bien était loué
                }

                $suspect = true;
                $anomalie['conso_' . $compteur . '_suspecte'] = round($conso, 2);
                // On garde la période la plus récente pour l'affichage
                if ($anomalie['date_actuelle'] === null || $actuel['date_releve'] > $anomalie['date_actuelle']) {
                    $anomalie['date_actuelle']   = $actuel['date_releve'];
                    $anomalie['date_precedente'] = $precedent['date_releve'];
                    $anomalie['jours']           = $jours;
                }
            }

            if ($suspect) {
                $anomalies[] = $anomalie;
            }
        }
        return $anomalies;
    }

    /**
     * Biens sans relevé récent. Contrôle de l'ACTIVITÉ du gérant : s'il ne relève rien,
     * aucune alerte de consommation ne peut se déclencher.
     * Tous les statuts sont surveillés (Disponible, Occupé, En maintenance).
     * Un bien jamais relevé n'est signalé qu'au bout de DELAI_RELEVE_JOURS après sa création.
     * @return array liste de ['code_bien', 'statut', 'dernier_releve' (date|null), 'jours' (int|null)]
     */
    public function getRelevesManquants($delai = self::DELAI_RELEVE_JOURS) {
        $stmt = $this->db->query("
            SELECT b.*,
                   (SELECT MAX(r.date_releve) FROM releves_compteurs r WHERE r.bien_code = b.code_bien) AS dernier_releve
            FROM biens b
            ORDER BY b.code_bien ASC
        ");
        $aujourdhui = new DateTime('today');
        $manquants = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $b) {
            if (!empty($b['dernier_releve'])) {
                $jours = (int)(new DateTime($b['dernier_releve']))->diff($aujourdhui)->days;
                if ($jours > $delai) {
                    $manquants[] = ['code_bien' => $b['code_bien'], 'statut' => $b['statut'],
                                    'dernier_releve' => $b['dernier_releve'], 'jours' => $jours];
                }
            } else {
                // Jamais relevé : délai de grâce depuis la création du bien
                $ref = !empty($b['created_at']) ? new DateTime(substr($b['created_at'], 0, 10)) : null;
                if ($ref === null || (int)$ref->diff($aujourdhui)->days > $delai) {
                    $manquants[] = ['code_bien' => $b['code_bien'], 'statut' => $b['statut'],
                                    'dernier_releve' => null, 'jours' => $ref ? (int)$ref->diff($aujourdhui)->days : null];
                }
            }
        }
        return $manquants;
    }

    // -------------------------------------------------------------------------
    // 4. HISTORIQUE CONSULTABLE (page "Historique des relevés" + export)
    // -------------------------------------------------------------------------

    /** La colonne existe-t-elle dans releves_compteurs ? (ex. created_at, absente d'anciennes tables) */
    public function colonneReleveExiste($colonne) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'releves_compteurs' AND COLUMN_NAME = :c
        ");
        $stmt->execute([':c' => $colonne]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Recherche filtrée des relevés, chacun enrichi de :
     *  - la consommation depuis le relevé précédent du même compteur (total, jours, par jour),
     *  - les signaux de contrôle : sans photo, consommation suspecte (bien sans contrat),
     *    compteur remplacé / index en baisse, relevé antidaté.
     *
     * @param array $f      filtres : bien, compteur ('eau'|'elec'|''), du, au, type, sans_photo
     * @param int|null $limite  nombre de lignes (null = tout, plafonné à 5000)
     * @return array ['lignes' => [...], 'total' => int]
     */
    public function rechercherReleves(array $f, $limite = 25, $offset = 0) {
        $where = [];
        $params = [];

        if (!empty($f['bien']))  { $where[] = 'bien_code = :bien';    $params[':bien'] = $f['bien']; }
        if (!empty($f['du']))    { $where[] = 'date_releve >= :du';   $params[':du']   = $f['du']; }
        if (!empty($f['au']))    { $where[] = 'date_releve <= :au';   $params[':au']   = $f['au']; }
        if (!empty($f['type']))  { $where[] = 'type_releve = :type';  $params[':type'] = $f['type']; }

        $c = $f['compteur'] ?? '';
        if ($c === 'elec')     { $where[] = 'index_elec IS NOT NULL'; }
        elseif ($c === 'eau')  { $where[] = 'index_eau IS NOT NULL'; }

        if (!empty($f['sans_photo'])) {
            $sansElec = "(index_elec IS NOT NULL AND (photo_elec IS NULL OR photo_elec = ''))";
            $sansEau  = "(index_eau IS NOT NULL AND (photo_eau IS NULL OR photo_eau = ''))";
            $where[] = ($c === 'elec') ? $sansElec : (($c === 'eau') ? $sansEau : "($sansElec OR $sansEau)");
        }

        if (!empty($f['antidate']) && $this->colonneReleveExiste('created_at')) {
            $where[] = "(created_at IS NOT NULL AND DATEDIFF(DATE(created_at), date_releve) > " . (int)self::ANTIDATE_JOURS . ")";
        }

        $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM releves_compteurs $sqlWhere");
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        $limite = ($limite === null) ? 5000 : max(1, (int)$limite);
        $offset = max(0, (int)$offset);
        $stmt = $this->db->prepare("
            SELECT * FROM releves_compteurs $sqlWhere
            ORDER BY date_releve DESC, id DESC
            LIMIT $limite OFFSET $offset
        ");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // code_bien => id (pour retrouver les contrats)
        $idsBiens = $this->db->query("SELECT code_bien, id FROM biens")->fetchAll(PDO::FETCH_KEY_PAIR);
        $seuils = ['elec' => self::SEUIL_ELEC_KWH_JOUR, 'eau' => self::SEUIL_EAU_M3_JOUR];

        foreach ($rows as &$r) {
            $r['a_probleme'] = false;

            foreach (['elec', 'eau'] as $compteur) {
                $col = $this->colonne($compteur);
                if ($r[$col] === null) {
                    $r[$compteur] = null;
                    continue;
                }
                $photo = $r['photo_' . $compteur] ?? null;
                $d = [
                    'index'      => (float)$r[$col],
                    'photo'      => $photo ?: null,
                    'sans_photo' => empty($photo),
                    'delta'      => null, 'jours' => null, 'par_jour' => null,
                    'suspect'    => false,
                    'remplace'   => false
                ];

                // Relevé précédent du même compteur
                $stmt = $this->db->prepare("
                    SELECT $col AS idx, date_releve FROM releves_compteurs
                    WHERE bien_code = :code AND $col IS NOT NULL
                      AND (date_releve < :d1 OR (date_releve = :d2 AND id < :id))
                    ORDER BY date_releve DESC, id DESC LIMIT 1
                ");
                $stmt->execute([':code' => $r['bien_code'], ':d1' => $r['date_releve'], ':d2' => $r['date_releve'], ':id' => $r['id']]);
                $prev = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($prev) {
                    $d['delta'] = round($d['index'] - (float)$prev['idx'], 2);
                    $d['jours'] = max(1, (int)(new DateTime($prev['date_releve']))->diff(new DateTime($r['date_releve']))->days);
                    $d['par_jour'] = round($d['delta'] / $d['jours'], 2);

                    if ($d['delta'] < 0) {
                        $d['remplace'] = true; // compteur remplacé / remis à zéro (ou index erroné)
                    } elseif ($d['par_jour'] > $seuils[$compteur]
                              && !$this->contratCouvrePeriode($idsBiens[$r['bien_code']] ?? 0, $prev['date_releve'], $r['date_releve'])) {
                        $d['suspect'] = true;
                    }
                }

                if ($d['suspect'] || $d['sans_photo']) {
                    $r['a_probleme'] = true;
                }
                $r[$compteur] = $d;
            }

            // Relevé antidaté : saisi bien après la date qu'il indique
            $r['antidate_jours'] = null;
            if (!empty($r['created_at'])) {
                $ecart = (int)(new DateTime($r['date_releve']))->diff(new DateTime(substr($r['created_at'], 0, 10)))->format('%r%a');
                if ($ecart > self::ANTIDATE_JOURS) {
                    $r['antidate_jours'] = $ecart;
                    $r['a_probleme'] = true;
                }
            }
        }
        unset($r);

        return ['lignes' => $rows, 'total' => $total];
    }

    /**
     * Un contrat (en cours, expiré ou résilié) chevauche-t-il la période ]du ; au] ?
     * date_fin vide ou <= 2000-01-01 = durée indéterminée (même convention que DashboardModel).
     */
    private function contratCouvrePeriode($bien_id, $du, $au) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM contrats
            WHERE bien_id = :bien_id
              AND date_debut <= :au
              AND (date_fin IS NULL OR date_fin <= '2000-01-01' OR date_fin >= :du)
        ");
        $stmt->execute([':bien_id' => $bien_id, ':au' => $au, ':du' => $du]);
        return (int)$stmt->fetchColumn() > 0;
    }
}
?>
