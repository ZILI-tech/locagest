<?php

/**
 * Contrats de bail.
 *
 * Statuts : « En cours », « Écoulé » (arrivé à terme), « Résilié » (date_fin = date d'effet de la résiliation).
 * Un contrat est ACTIF tant qu'il n'est pas terminé : voir sqlActif(), seule définition utilisée partout
 * (tableaux de bord, statut des biens, contrôle des chevauchements) et Affichage::etatContrat() côté PHP.
 */
class ContratModel {
    private $db;

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    /**
     * Condition SQL « contrat actif aujourd'hui ».
     *  - Résilié : actif jusqu'à la veille de la date d'effet (résiliation à date future = préavis en cours) ;
     *              un contrat annulé avant d'avoir commencé (date d'effet <= début) ne l'est jamais.
     *  - Sinon   : actif tant que la date de fin n'est pas dépassée ; date_fin vide (ou <= 2000-01-01) = durée indéterminée.
     * @param string $alias alias de la table contrats dans la requête ('' si aucun)
     */
    public static function sqlActif($alias = 'c') {
        $p = ($alias !== '') ? $alias . '.' : '';
        return "(CASE WHEN LOWER({$p}statut) IN ('résilié', 'resilie')
                      THEN ({$p}date_fin > CURDATE() AND {$p}date_fin > {$p}date_debut)
                      ELSE ({$p}date_fin IS NULL OR {$p}date_fin <= '2000-01-01' OR {$p}date_fin >= CURDATE())
                 END)";
    }

    private const SELECT_COMPLET = "
        SELECT c.*,
               b.code_bien, b.adresse AS bien_adresse, b.type AS bien_type, b.statut AS bien_statut,
               l.nom AS nom_locataire, l.prenom AS prenom_locataire,
               l.nom AS locataire_nom, l.prenom AS locataire_prenom,
               l.telephone AS locataire_telephone, l.email AS locataire_email, l.piece_id AS locataire_piece
        FROM contrats c
        JOIN biens b ON b.id = c.bien_id
        JOIN locataires l ON l.id = c.locataire_id";

    /** Tous les contrats (les plus récents d'abord) avec le bien et le locataire. */
    public function getAll() {
        return $this->db->query(self::SELECT_COMPLET . " ORDER BY c.date_debut DESC, c.id DESC")->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Un contrat avec toutes les informations du bien et du locataire (impressions, contrôles). */
    public function getById($id) {
        $stmt = $this->db->prepare(self::SELECT_COMPLET . " WHERE c.id = :id");
        $stmt->execute([':id' => (int)$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function getParBien($bienId) {
        $stmt = $this->db->prepare(self::SELECT_COMPLET . " WHERE c.bien_id = :id ORDER BY c.date_debut DESC, c.id DESC");
        $stmt->execute([':id' => (int)$bienId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getParLocataire($locataireId) {
        $stmt = $this->db->prepare(self::SELECT_COMPLET . " WHERE c.locataire_id = :id ORDER BY c.date_debut DESC, c.id DESC");
        $stmt->execute([':id' => (int)$locataireId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Contrats actifs avec bien et locataire, ceux déjà commencés d'abord (le plus récent en tête),
     * puis ceux qui commencent plus tard (contrat suivant déjà signé).
     */
    public function getContratsActifs() {
        return $this->db->query("
            SELECT c.id AS contrat_id, c.bien_id, c.locataire_id, c.date_debut, c.date_fin, c.statut, c.montant_loyer,
                   b.code_bien, l.nom, l.prenom
            FROM contrats c
            JOIN biens b ON b.id = c.bien_id
            JOIN locataires l ON l.id = c.locataire_id
            WHERE " . self::sqlActif('c') . "
            ORDER BY (c.date_debut <= CURDATE()) DESC, c.date_debut DESC, c.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Occupant actuel de chaque bien : [bien_id => contrat actif (voir getContratsActifs)]. */
    public function getOccupantsActuels() {
        $res = [];
        foreach ($this->getContratsActifs() as $r) {
            if (!isset($res[$r['bien_id']])) {
                $res[$r['bien_id']] = $r;
            }
        }
        return $res;
    }

    /** Fin du contrat actif de chaque bien occupé : [bien_id => date_fin|null (indéterminée)]. */
    public function getOccupations() {
        $rows = $this->db->query("SELECT c.bien_id, c.date_fin FROM contrats c WHERE " . self::sqlActif('c'))->fetchAll(PDO::FETCH_ASSOC);
        $res = [];
        foreach ($rows as $r) {
            $fin = (!empty($r['date_fin']) && $r['date_fin'] > '2000-01-01') ? $r['date_fin'] : null;
            // Plusieurs contrats actifs (contrat suivant déjà signé) : on garde la fin la plus lointaine
            if (!array_key_exists($r['bien_id'], $res) || ($res[$r['bien_id']] !== null && ($fin === null || $fin > $res[$r['bien_id']]))) {
                $res[$r['bien_id']] = $fin;
            }
        }
        return $res;
    }

    /**
     * Contrats du même bien dont la période chevauche [$debut ; $fin] ($fin vide = durée indéterminée).
     * Un bien ne peut pas être loué deux fois sur la même période ; un contrat résilié libère le bien
     * à sa date d'effet (un nouveau contrat peut commencer ce jour-là).
     */
    public function chevauchements($bienId, $debut, $fin, $exclureId = null) {
        $sql = "
            SELECT c.id, c.date_debut, c.date_fin, c.statut, l.nom, l.prenom
            FROM contrats c JOIN locataires l ON l.id = c.locataire_id
            WHERE c.bien_id = :bien
              AND (CASE WHEN LOWER(c.statut) IN ('résilié', 'resilie')
                        THEN (c.date_fin > :debut1 AND c.date_fin > c.date_debut)
                        ELSE (c.date_fin IS NULL OR c.date_fin <= '2000-01-01' OR c.date_fin >= :debut2)
                   END)";
        $params = [':bien' => (int)$bienId, ':debut1' => $debut, ':debut2' => $debut];
        if ($fin !== null && $fin !== '') {
            $sql .= " AND c.date_debut <= :fin";
            $params[':fin'] = $fin;
        }
        if ($exclureId !== null) {
            $sql .= " AND c.id <> :exclure";
            $params[':exclure'] = (int)$exclureId;
        }
        $stmt = $this->db->prepare($sql . " ORDER BY c.date_debut ASC");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Enregistre un contrat « En cours ». @return int id du contrat */
    public function add($bien_id, $locataire_id, $date_debut, $date_fin, $montant_loyer, $caution) {
        $stmt = $this->db->prepare("
            INSERT INTO contrats (bien_id, locataire_id, date_debut, date_fin, montant_loyer, caution, statut)
            VALUES (:bien_id, :locataire_id, :date_debut, :date_fin, :montant_loyer, :caution, 'En cours')
        ");
        $stmt->execute([
            ':bien_id'       => (int)$bien_id,
            ':locataire_id'  => (int)$locataire_id,
            ':date_debut'    => $date_debut,
            ':date_fin'      => ($date_fin !== null && $date_fin !== '') ? $date_fin : null, // vide = durée indéterminée
            ':montant_loyer' => $montant_loyer,
            ':caution'       => $caution,
        ]);
        return (int)$this->db->lastInsertId();
    }

    /** Repousse la date de fin ; un contrat écoulé redevient « En cours » si la nouvelle date n'est pas passée. */
    public function prolonger($id, $nouvelleFin) {
        $statut = ($nouvelleFin >= date('Y-m-d')) ? 'En cours' : 'Écoulé';
        $stmt = $this->db->prepare("UPDATE contrats SET date_fin = :fin, statut = :statut WHERE id = :id");
        return $stmt->execute([':fin' => $nouvelleFin, ':statut' => $statut, ':id' => (int)$id]);
    }

    /** Résilie le contrat à la date indiquée (la date de fin devient la date d'effet de la résiliation). */
    public function resilier($id, $dateEffet, $motif) {
        $stmt = $this->db->prepare("
            UPDATE contrats SET statut = 'Résilié', date_fin = :d, motif_resiliation = :m WHERE id = :id
        ");
        return $stmt->execute([':d' => $dateEffet, ':m' => $motif, ':id' => (int)$id]);
    }

    public function compterParBien($bienId) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM contrats WHERE bien_id = :id");
        $stmt->execute([':id' => (int)$bienId]);
        return (int)$stmt->fetchColumn();
    }

    public function compterParLocataire($locataireId) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM contrats WHERE locataire_id = :id");
        $stmt->execute([':id' => (int)$locataireId]);
        return (int)$stmt->fetchColumn();
    }
}
