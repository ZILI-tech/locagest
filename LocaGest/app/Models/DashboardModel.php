<?php
require_once __DIR__ . '/ContratModel.php';

class DashboardModel {
    private $db;

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    /**
     * Récupère toutes les statistiques clés du tableau de bord
     */
    public function getStats() {
        // LA SOLUTION : On crée une condition stricte qui définit ce qu'est un "Contrat Actif"
        // 1. Il ne doit pas être résilié
        // 2. ET (sa date de fin est indéterminée OU sa date de fin n'est pas encore dépassée)
        // Définition unique d'un « contrat actif » (voir ContratModel::sqlActif) : un contrat résilié
        // reste actif jusqu'à sa date d'effet, un contrat à durée indéterminée l'est toujours.
        $conditionActif = ContratModel::sqlActif('');

        // 1. Total des biens
        $stmt = $this->db->query("SELECT COUNT(*) FROM biens");
        $totalBiens = (int)$stmt->fetchColumn();

        // 2. Biens occupés (On utilise notre condition)
        // Remarque : j'utilise bien_id ici (ajustez si votre colonne s'appelle autrement)
        $stmt = $this->db->query("
            SELECT COUNT(DISTINCT bien_id) 
            FROM contrats 
            WHERE $conditionActif
        ");
        $biensOccupes = (int)$stmt->fetchColumn();

        // 3. Biens en maintenance (en comptant ceux dont le statut est 'Maintenance' ou similaire)
        $stmt = $this->db->query("
            SELECT COUNT(*) 
            FROM biens 
            WHERE LOWER(statut) IN ('maintenance', 'en maintenance')
        ");
        $biensMaintenance = (int)$stmt->fetchColumn();

        $biensDisponibles = max(0, $totalBiens - $biensOccupes - $biensMaintenance);
        $tauxOccupation = ($totalBiens > 0) ? round(($biensOccupes / $totalBiens) * 100, 1) : 0;

        // 3. Revenus (On utilise notre condition)
        $stmt = $this->db->query("
            SELECT COALESCE(SUM(montant_loyer), 0) 
            FROM contrats 
            WHERE $conditionActif
        ");
        $revenus = (float)$stmt->fetchColumn();

        // 4. Locataires Actifs (On utilise notre condition)
        $stmt = $this->db->query("
            SELECT COUNT(DISTINCT locataire_id) 
            FROM contrats 
            WHERE $conditionActif
        ");
        $locatairesActifs = (int)$stmt->fetchColumn();

        return [
            'totalBiens' => $totalBiens,
            'biensOccupes' => $biensOccupes,
            'biensDisponibles' => $biensDisponibles,
            'biensMaintenance' => $biensMaintenance,
            'tauxOccupation' => $tauxOccupation,
            'revenus' => $revenus,
            'locatairesActifs' => $locatairesActifs,

            'total_biens' => $totalBiens,
            'biens_occupes' => $biensOccupes,
            'biens_disponibles' => $biensDisponibles,
            'biens_maintenance' => $biensMaintenance,
            'taux_occupation' => $tauxOccupation,
            'revenu_mensuel' => $revenus,
            'locataires_actifs' => $locatairesActifs
        ];
    }

    /**
     * Récupère les 5 derniers contrats enregistrés avec les informations complètes (dont la caution)
     */
    public function getDerniersContrats() {
        $sql = "SELECT c.*, b.code_bien, l.nom AS nom_locataire, l.prenom AS prenom_locataire 
                FROM contrats c 
                JOIN biens b ON c.bien_id = b.id 
                JOIN locataires l ON c.locataire_id = l.id 
                ORDER BY c.id DESC 
                LIMIT 5";
                
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }
}
?>