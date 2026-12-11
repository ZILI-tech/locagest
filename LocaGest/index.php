<?php
/**
 * LocaGest — point d'entrée unique : toutes les pages passent par index.php?action=...
 *  1. session sécurisée et connexion à la base ;
 *  2. contrôle d'accès (connexion + rôle) à partir de la table des routes ;
 *  3. appel du contrôleur correspondant.
 */
require_once __DIR__ . '/app/Helpers/Auth.php';
Auth::demarrerSession();

require_once __DIR__ . '/config/database.php';
$database = new Database();
$pdo = $database->getConnection();

require_once __DIR__ . '/app/Models/SchemaModel.php';
require_once __DIR__ . '/app/Models/UtilisateurModel.php';
require_once __DIR__ . '/app/Models/JournalModel.php';
require_once __DIR__ . '/app/Models/PaiementModel.php';

// -----------------------------------------------------------------------------
// ERREURS IMPRÉVUES : une page lisible plutôt qu'une trace brute
// -----------------------------------------------------------------------------
function pageErreur($code, $titre, $message, $detail = '') {
    if (!headers_sent()) {
        http_response_code($code);
    }
    echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">'
       . '<title>' . htmlspecialchars($titre) . ' - LocaGest</title>'
       . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head>'
       . '<body style="background:#f1f5f9"><div class="container py-5" style="max-width:720px">'
       . '<div class="card shadow-sm border-0"><div class="card-body p-4">'
       . '<h2 class="fw-bold">' . htmlspecialchars($titre) . '</h2><p class="text-muted">' . htmlspecialchars($message) . '</p>'
       . ($detail !== '' ? '<pre class="small bg-light p-3 rounded" style="white-space:pre-wrap">' . htmlspecialchars($detail) . '</pre>' : '')
       . '<a href="index.php" class="btn btn-primary">Retour à l\'accueil</a></div></div></div></body></html>';
    exit;
}

set_exception_handler(function ($e) {
    error_log('LocaGest : ' . $e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')');
    pageErreur(500, 'Une erreur est survenue', "L'opération n'a pas pu aboutir. Réessayez ; si le problème persiste, contactez l'administrateur.",
        LOCAGEST_DEBUG ? $e->getMessage() . "\n" . $e->getFile() . ' : ligne ' . $e->getLine() : '');
});

// -----------------------------------------------------------------------------
// ROUTES : action => [contrôleur, méthode, rôles autorisés]
// Toute action absente de cette table est refusée (sécurité par défaut).
// -----------------------------------------------------------------------------
$tous    = [Auth::ROLE_PROPRIO, Auth::ROLE_GERANT];
$proprio = [Auth::ROLE_PROPRIO];
$gerant  = [Auth::ROLE_GERANT];

$routes = [
    // Communs
    'dashboard'            => ['DashboardController', 'index', $tous],
    'mon_compte'           => ['AuthController', 'monCompte', $tous],
    'logout'               => ['AuthController', 'logout', $tous],

    // Biens (la suppression est réservée au propriétaire)
    'liste_biens'          => ['BienController', 'index', $tous],
    'voir_bien'            => ['BienController', 'voir', $tous],
    'ajouter_bien'         => ['BienController', 'create', $tous],
    'modifier_bien'        => ['BienController', 'edit', $tous],
    'supprimer_bien'       => ['BienController', 'delete', $proprio],

    // Locataires
    'liste_locataires'     => ['LocataireController', 'index', $tous],
    'voir_locataire'       => ['LocataireController', 'voir', $tous],
    'ajouter_locataire'    => ['LocataireController', 'create', $tous],
    'modifier_locataire'   => ['LocataireController', 'edit', $tous],
    'supprimer_locataire'  => ['LocataireController', 'delete', $proprio],

    // Contrats
    'liste_contrats'       => ['ContratController', 'index', $tous],
    'ajouter_contrat'      => ['ContratController', 'create', $tous],
    'sauvegarder_contrat'  => ['ContratController', 'store', $tous],
    'prolonger_contrat'    => ['ContratController', 'prolonger', $tous],
    'resilier_contrat'     => ['ContratController', 'resilier', $tous],
    'imprimer_contrat'     => ['ContratController', 'imprimerContrat', $tous],
    'imprimer_resiliation' => ['ContratController', 'imprimerResiliation', $tous],
    'imprimer_quittance'   => ['ContratController', 'quittance', $tous],   // ancien lien : renvoie vers l'encaissement

    // Relevés : le gérant saisit, le propriétaire consulte et contrôle
    'releves'              => ['ReleveController', 'index', $tous],
    'save_releve'          => ['ReleveController', 'store', $tous],
    'historique_releves'   => ['ReleveController', 'historique', $proprio],
    'export_releves'       => ['ReleveController', 'exporter', $proprio],
    'modifier_releve'      => ['ReleveController', 'modifier', $proprio],
    'supprimer_releve'     => ['ReleveController', 'supprimer', $proprio],

    // Loyers : le gérant encaisse ; le propriétaire contrôle, annule, exporte et alerte
    'loyers'               => ['PaiementController', 'loyers', $tous],
    'nouveau_paiement'     => ['PaiementController', 'nouveauPaiement', $tous],
    'enregistrer_paiement' => ['PaiementController', 'enregistrer', $tous],
    'imprimer_recu'        => ['PaiementController', 'recu', $tous],
    'paiements'            => ['PaiementController', 'historique', $tous],
    'notifications'        => ['PaiementController', 'notifications', $tous],
    'notification_lue'     => ['PaiementController', 'notificationLue', $gerant],
    'export_paiements'     => ['PaiementController', 'exporter', $proprio],
    'annuler_paiement'     => ['PaiementController', 'annuler', $proprio],
    'alerter_gerant'       => ['PaiementController', 'alerterGerant', $proprio],
    'reglage_suivi'        => ['PaiementController', 'reglageSuivi', $proprio],
    'rapport_loyers'       => ['PaiementController', 'rapport', $proprio],

    // Espace propriétaire
    'journal'              => ['ProprietaireController', 'journal', $proprio],
    'utilisateurs'         => ['ProprietaireController', 'utilisateurs', $proprio],
    'creer_utilisateur'    => ['ProprietaireController', 'creerUtilisateur', $proprio],
    'modifier_utilisateur' => ['ProprietaireController', 'modifierUtilisateur', $proprio],
    'parametres'           => ['ProprietaireController', 'parametres', $proprio],

    // Pages publiques (sans connexion)
    'login'                => ['AuthController', 'login', null],
    'installation'         => ['AuthController', 'installation', null],
];

// Récupération de l'action demandée (tableau de bord par défaut)
$action = $_GET['action'] ?? 'dashboard';
if (!is_string($action) || !isset($routes[$action])) {
    if (UtilisateurModel::installe($pdo) && Auth::verifierSession($pdo)) {
        pageErreur(404, 'Page introuvable', "La page que vous demandez n'existe pas.");
    }
    $action = 'dashboard';
}

// -----------------------------------------------------------------------------
// CONTRÔLE D'ACCÈS
// -----------------------------------------------------------------------------
if (!UtilisateurModel::installe($pdo)) {
    // Première utilisation : il faut d'abord créer le compte propriétaire
    if ($action !== 'installation') {
        Auth::rediriger('index.php?action=installation');
    }
} elseif ($routes[$action][2] !== null) {
    $etaitConnecte = Auth::estConnecte();
    if (!Auth::verifierSession($pdo)) {
        Auth::rediriger('index.php?action=login' . ($etaitConnecte ? '&expire=1' : ''));
    }
    if (!in_array(Auth::role(), $routes[$action][2], true)) {
        Auth::refuser();
    }

    // Mise à niveau de la base (tables et colonnes manquantes) : une fois par session
    if (($_SESSION['schema_version'] ?? 0) !== SchemaModel::VERSION) {
        (new SchemaModel($pdo))->assurer();
        $_SESSION['schema_version'] = SchemaModel::VERSION;
        unset($_SESSION['loyers_pret']);
    }

    // Suivi des loyers : tables créées au besoin (une fois par session) et pastilles de la navigation
    try {
        $suiviLoyers = new PaiementModel($pdo);
        if (empty($_SESSION['loyers_pret'])) {
            $suiviLoyers->assurerTables();
            $_SESSION['loyers_pret'] = 1;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            Auth::$badges = $suiviLoyers->getBadges(Auth::role());
        }
    } catch (Exception $e) {
        Auth::$badges = [];
    }
}

// -----------------------------------------------------------------------------
// APPEL DU CONTRÔLEUR
// -----------------------------------------------------------------------------
list($classe, $methode) = $routes[$action];
require_once __DIR__ . '/app/Controllers/' . $classe . '.php';
$controleur = new $classe($pdo);
$controleur->$methode();
