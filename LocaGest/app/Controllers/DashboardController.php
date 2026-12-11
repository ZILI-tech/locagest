<?php
require_once __DIR__ . '/../Helpers/Auth.php';
require_once __DIR__ . '/../Models/DashboardModel.php';
require_once __DIR__ . '/../Models/BienModel.php'; 
require_once __DIR__ . '/../Models/PaiementModel.php';
require_once __DIR__ . '/../Models/NotificationModel.php';

class DashboardController {
    private $db;
    private $dashboardModel;
    private $bienModel;

    public function __construct($pdo) {
        $this->db = $pdo;
        $this->dashboardModel = new DashboardModel($pdo);
        $this->bienModel = new BienModel($pdo);
    }

    public function index() {
        // 1. DÉCLENCHEMENT DE L'AUTOMATISATION
        // On libère les biens dont le contrat est expiré
        $this->bienModel->libererBiensExpires();

        // 2. Le propriétaire a son propre tableau de bord (alertes, contrôle, journal)
        if (Auth::estProprietaire()) {
            require_once __DIR__ . '/ProprietaireController.php';
            $proprietaire = new ProprietaireController($this->db);
            $proprietaire->dashboard();
            return;
        }

        // 3. Vue GÉRANT : il remplit, il ne voit aucune alerte
        $stats = $this->dashboardModel->getStats();

        // Transforme le tableau $stats en variables individuelles ($totalBiens, $revenuMensuel, etc.)
        if (is_array($stats)) {
            extract($stats); 
        }

        // Derniers contrats enregistrés
        $derniersContrats = $this->dashboardModel->getDerniersContrats();

        // Loyers à encaisser (échéance dans 3 jours ou moins, ou dépassée) et messages du propriétaire
        try {
            $aEncaisser = (new PaiementModel($this->db))->getARappelerGerant();
            $messagesNonLus = (new NotificationModel($this->db))->nonLues('gerant', 5);
        } catch (Exception $e) {
            $aEncaisser = [];
            $messagesNonLus = [];
        }

        require 'app/Views/dashboard/index.php';
    }
}
?>
