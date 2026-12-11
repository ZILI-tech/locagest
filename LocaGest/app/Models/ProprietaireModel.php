<?php
require_once __DIR__ . '/ContratModel.php';

/** Requêtes propres à la vue propriétaire (tableau de bord de contrôle). */
class ProprietaireModel {
    private $db;


    public function __construct($pdo) {
        $this->db = $pdo;
    }

    /**
     * Vue d'ensemble de chaque bien : statut, locataire et loyer actuels, dernier relevé.
     * @return array liste de biens avec les clés 'contrat' (array|null) et 'dernier_releve' (date|null)
     */
    public function getSanteDesBiens() {
        $biens = $this->db->query("
            SELECT b.id, b.code_bien, b.statut,
                   (SELECT MAX(r.date_releve) FROM releves_compteurs r WHERE r.bien_code = b.code_bien) AS dernier_releve
            FROM biens b
            ORDER BY b.code_bien ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare("
            SELECT c.montant_loyer, c.date_fin, l.nom, l.prenom
            FROM contrats c
            JOIN locataires l ON l.id = c.locataire_id
            WHERE c.bien_id = :id AND " . ContratModel::sqlActif('c') . "
            ORDER BY c.date_debut DESC LIMIT 1
        ");
        foreach ($biens as &$b) {
            $stmt->execute([':id' => $b['id']]);
            $b['contrat'] = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        unset($b);
        return $biens;
    }

    /** Contrats actifs à durée déterminée qui se terminent dans les N prochains jours. */
    public function getContratsEcheance($jours = 30) {
        $jours = max(1, (int)$jours);
        return $this->db->query("
            SELECT c.id, c.date_fin, c.montant_loyer, b.code_bien, l.nom, l.prenom
            FROM contrats c
            JOIN biens b ON b.id = c.bien_id
            JOIN locataires l ON l.id = c.locataire_id
            WHERE " . ContratModel::sqlActif('c') . "
              AND c.date_fin > '2000-01-01'
              AND c.date_fin <= DATE_ADD(CURDATE(), INTERVAL $jours DAY)
            ORDER BY c.date_fin ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Relevés des N derniers jours dont au moins un index n'a pas de photo. */
    public function countRelevesSansPhoto($jours = 30) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM releves_compteurs
            WHERE date_releve >= :d
              AND ((index_elec IS NOT NULL AND (photo_elec IS NULL OR photo_elec = ''))
                OR (index_eau  IS NOT NULL AND (photo_eau  IS NULL OR photo_eau  = '')))
        ");
        $stmt->execute([':d' => date('Y-m-d', strtotime('-' . (int)$jours . ' days'))]);
        return (int)$stmt->fetchColumn();
    }

    /** Relevés des N derniers jours saisis bien après leur date. Nécessite la colonne created_at. */
    public function countRelevesAntidates($jours = 30, $ecartJours = 3) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM releves_compteurs
            WHERE date_releve >= :d AND created_at IS NOT NULL
              AND DATEDIFF(DATE(created_at), date_releve) > :n
        ");
        $stmt->execute([':d' => date('Y-m-d', strtotime('-' . (int)$jours . ' days')), ':n' => (int)$ecartJours]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Nombre de relevés par mois sur les N derniers mois (mois sans relevé = 0).
     * @return array liste de ['mois' => 'YYYY-MM', 'n' => int]
     */
    public function getRelevesParMois($nbMois = 6) {
        $nbMois = max(1, (int)$nbMois);
        $debut = date('Y-m-01', strtotime('first day of -' . ($nbMois - 1) . ' months'));

        $stmt = $this->db->prepare("
            SELECT DATE_FORMAT(date_releve, '%Y-%m') AS ym, COUNT(*) AS n
            FROM releves_compteurs WHERE date_releve >= :d GROUP BY ym
        ");
        $stmt->execute([':d' => $debut]);
        $comptes = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

        $res = [];
        for ($i = $nbMois - 1; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime('first day of -' . $i . ' months'));
            $res[] = ['mois' => $ym, 'n' => (int)($comptes[$ym] ?? 0)];
        }
        return $res;
    }

    /** Date et heure du dernier relevé saisi (null si la colonne created_at n'existe pas ou table vide). */
    public function getDerniereSaisie($aCreatedAt) {
        if (!$aCreatedAt) {
            return null;
        }
        $v = $this->db->query("SELECT MAX(created_at) FROM releves_compteurs")->fetchColumn();
        return $v ?: null;
    }
}
?>
