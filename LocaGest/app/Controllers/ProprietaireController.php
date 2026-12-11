<?php
require_once __DIR__ . '/../Helpers/Auth.php';
require_once __DIR__ . '/../Models/DashboardModel.php';
require_once __DIR__ . '/../Models/CompteurModel.php';
require_once __DIR__ . '/../Models/PaiementModel.php';
require_once __DIR__ . '/../Models/ProprietaireModel.php';
require_once __DIR__ . '/../Models/UtilisateurModel.php';
require_once __DIR__ . '/../Models/JournalModel.php';

/**
 * Espace propriétaire : tableau de bord de contrôle (alertes), journal d'activité, gestion des accès.
 * Toutes ces routes sont réservées au rôle "proprietaire" par le routeur (index.php).
 */
class ProprietaireController {
    private $db;
    private $dashboardModel;
    private $compteurModel;
    private $proprioModel;
    private $users;
    private $journal;

    public function __construct($pdo) {
        $this->db = $pdo;
        $this->dashboardModel = new DashboardModel($pdo);
        $this->compteurModel = new CompteurModel($pdo);
        $this->proprioModel = new ProprietaireModel($pdo);
        $this->users = new UtilisateurModel($pdo);
        $this->journal = new JournalModel($pdo);
    }

    // ------------------------------------------------------------------ TABLEAU DE BORD

    public function dashboard() {
        $stats = $this->dashboardModel->getStats();

        // Alertes
        $alertesFraudes   = $this->compteurModel->getAnomaliesConsommation();
        $relevesManquants = $this->compteurModel->getRelevesManquants();
        $aCreatedAt       = $this->compteurModel->colonneReleveExiste('created_at');
        $sansPhoto        = $this->proprioModel->countRelevesSansPhoto(30);
        $antidates        = $aCreatedAt ? $this->proprioModel->countRelevesAntidates(30, CompteurModel::ANTIDATE_JOURS) : null;
        $echeances        = $this->proprioModel->getContratsEcheance(30);

        // Loyers : retards de 3 jours ou plus, encaissement du mois, état de chaque bien
        $paiementModel = new PaiementModel($this->db);
        $suiviLoyers   = $paiementModel->getSuivi();
        $loyersRetard  = array_values(array_filter($suiviLoyers, function ($s) { return $s['etat'] === 'retard'; }));
        $encaisseMois  = $paiementModel->getEncaisseMois();
        $suiviParBien  = [];
        foreach ($suiviLoyers as $s) {            // trié : le contrat le plus urgent d'un bien l'emporte
            if ($s['etat'] !== 'termine' && !isset($suiviParBien[$s['bien_id']])) {
                $suiviParBien[$s['bien_id']] = $s;
            }
        }

        // Nombre de catégories de vigilance en alerte (les échéances sont informatives, elles ne comptent pas)
        $nbVigilance = (count($alertesFraudes) > 0 ? 1 : 0)
                     + (count($relevesManquants) > 0 ? 1 : 0)
                     + (count($loyersRetard) > 0 ? 1 : 0)
                     + ($sansPhoto > 0 ? 1 : 0)
                     + (($antidates ?? 0) > 0 ? 1 : 0);

        // Santé du parc : chaque bien avec ses indicateurs, les biens à problème en premier
        $codesSuspects = array_column($alertesFraudes, 'code_bien');
        $codesRetard   = array_column($relevesManquants, 'code_bien');
        $sante = $this->proprioModel->getSanteDesBiens();
        foreach ($sante as &$b) {
            $statut = mb_strtolower($b['statut'] ?? '');
            $occupe = mb_strpos($statut, 'occup') !== false;
            $maint  = mb_strpos($statut, 'maint') !== false;
            $b['suspect']     = in_array($b['code_bien'], $codesSuspects, true);
            $b['retard']      = in_array($b['code_bien'], $codesRetard, true);
            $b['incoherent']  = !$maint && ($occupe xor $b['contrat'] !== null);
            $b['loyer_retard'] = isset($suiviParBien[$b['id']]) && $suiviParBien[$b['id']]['etat'] === 'retard';
            $b['priorite']    = ($b['suspect'] ? 8 : 0) + ($b['loyer_retard'] ? 4 : 0) + ($b['retard'] ? 2 : 0) + ($b['incoherent'] ? 1 : 0);
        }
        unset($b);
        usort($sante, function ($a, $b) {
            return ($b['priorite'] <=> $a['priorite']) ?: strcmp($a['code_bien'], $b['code_bien']);
        });

        // Activité
        $parMois        = $this->proprioModel->getRelevesParMois(6);
        $activite       = $this->journal->recents(8);
        $derniereSaisie = $this->proprioModel->getDerniereSaisie($aCreatedAt);
        $gerants = array_values(array_filter($this->users->lister(), function ($u) {
            return $u['role'] === Auth::ROLE_GERANT;
        }));

        $periode30 = date('Y-m-d', strtotime('-30 days'));
        $flash = Auth::lireFlash();

        require __DIR__ . '/../Views/proprietaire/dashboard.php';
    }

    // ------------------------------------------------------------------ JOURNAL

    public function journal() {
        $date = function ($v) {
            $v = trim((string)$v);
            $d = DateTime::createFromFormat('Y-m-d', $v);
            return ($d && $d->format('Y-m-d') === $v) ? $v : '';
        };
        $action = (isset($_GET['action_type']) && is_string($_GET['action_type'])) ? $_GET['action_type'] : '';
        $filtres = [
            'utilisateur' => (int)($_GET['utilisateur'] ?? 0),
            'action'      => isset(JournalModel::ACTIONS[$action]) ? $action : '',
            'du'          => $date($_GET['du'] ?? ''),
            'au'          => $date($_GET['au'] ?? '')
        ];

        $parPage = 30;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $res = $this->journal->lister($filtres, $parPage, ($page - 1) * $parPage);
        $totalPages = max(1, (int)ceil($res['total'] / $parPage));
        if ($page > $totalPages) {
            $page = $totalPages;
            $res = $this->journal->lister($filtres, $parPage, ($page - 1) * $parPage);
        }

        $lignes = $res['lignes'];
        $total = $res['total'];
        $utilisateurs = $this->users->lister();
        $filtresActifs = array_filter($filtres, function ($v) { return $v !== '' && $v !== 0; });
        if (isset($filtresActifs['action'])) {            // le paramètre d'URL s'appelle action_type
            $filtresActifs['action_type'] = $filtresActifs['action'];
            unset($filtresActifs['action']);
        }

        require __DIR__ . '/../Views/proprietaire/journal.php';
    }

    // ------------------------------------------------------------------ PARAMÈTRES

    /** Coordonnées du bailleur imprimées sur les contrats, résiliations et reçus. */
    public function parametres() {
        require_once __DIR__ . '/../Models/ReglageModel.php';
        $reglages = new ReglageModel($this->db);
        $actuel = $reglages->getAgence();
        $valeurs = $actuel;
        $erreurs = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Auth::csrfValide()) {
                $erreurs[] = "Votre session a expiré. Veuillez réessayer.";
            }
            $saisie = [];
            foreach (ReglageModel::AGENCE as $cle => $def) {
                $v = (isset($_POST[$cle]) && is_string($_POST[$cle])) ? trim(preg_replace('/\s+/u', ' ', $_POST[$cle])) : '';
                if (mb_strlen($v) > $def[2]) {
                    $erreurs[] = "« " . $def[0] . " » : " . $def[2] . " caractères maximum.";
                }
                $saisie[$cle] = $v;
                $valeurs[substr($cle, 7)] = $v;
            }
            if ($saisie['agence_nom'] === '') {
                $erreurs[] = "Le nom du bailleur (ou de l'agence) est obligatoire.";
            }
            if ($saisie['agence_ville'] === '') {
                $erreurs[] = "La ville est obligatoire (elle apparaît dans « Fait à … »).";
            }

            if (empty($erreurs)) {
                $reglages->enregistrerAgence($saisie);
                $changes = [];
                foreach (ReglageModel::AGENCE as $cle => $def) {
                    $court = substr($cle, 7);
                    if ($actuel[$court] !== $saisie[$cle]) {
                        $changes[] = mb_strtolower(explode(' (', $def[0])[0]) . ' : ' . ($actuel[$court] !== '' ? $actuel[$court] : '—') . ' → ' . ($saisie[$cle] !== '' ? $saisie[$cle] : '—');
                    }
                }
                $this->journal->enregistrer(Auth::id(), Auth::nom(), 'parametres_modifies', empty($changes) ? 'aucun changement' : implode(' ; ', $changes));
                Auth::flash('success', "Les paramètres sont enregistrés : ils figurent désormais sur les contrats, résiliations et reçus.");
                Auth::rediriger('index.php?action=parametres');
            }
        }

        require __DIR__ . '/../Views/proprietaire/parametres.php';
    }

    // ------------------------------------------------------------------ GESTION DES ACCÈS

    public function utilisateurs() {
        $utilisateurs = $this->users->lister();
        $flash = Auth::lireFlash();
        $old = $_SESSION['old_utilisateur'] ?? ['nom' => '', 'identifiant' => ''];
        unset($_SESSION['old_utilisateur']);
        require __DIR__ . '/../Views/proprietaire/utilisateurs.php';
    }

    // Création d'un compte gérant
    public function creerUtilisateur() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::csrfValide()) {
            Auth::flash('danger', "Requête invalide. Veuillez réessayer.");
            Auth::rediriger('index.php?action=utilisateurs');
        }

        $nom = trim((string)($_POST['nom'] ?? ''));
        $identifiant = trim((string)($_POST['identifiant'] ?? ''));
        $mdp = (string)($_POST['mot_de_passe'] ?? '');
        $erreurs = [];

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            $erreurs[] = "Indiquez le nom du gérant (2 à 100 caractères).";
        }
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $identifiant)) {
            $erreurs[] = "Identifiant invalide (3 à 50 caractères : lettres, chiffres, point, tiret, underscore).";
        } elseif ($this->users->trouverParIdentifiant($identifiant)) {
            $erreurs[] = "Cet identifiant est déjà utilisé.";
        }
        if (strlen($mdp) < 8) {
            $erreurs[] = "Le mot de passe doit contenir au moins 8 caractères.";
        }

        if (!empty($erreurs)) {
            $_SESSION['old_utilisateur'] = ['nom' => $nom, 'identifiant' => $identifiant];
            Auth::flash('danger', implode(' ', $erreurs));
            Auth::rediriger('index.php?action=utilisateurs');
        }

        $id = $this->users->creer($nom, $identifiant, $mdp, Auth::ROLE_GERANT);
        $this->journal->enregistrer(Auth::id(), Auth::nom(), 'utilisateur_cree', 'Gérant : ' . $nom . ' (' . $identifiant . ')');
        Auth::flash('success', "Le compte gérant « " . $nom . " » a été créé. Communiquez-lui son identifiant et son mot de passe.");
        Auth::rediriger('index.php?action=utilisateurs');
    }

    // Activer / désactiver un gérant, ou réinitialiser son mot de passe
    public function modifierUtilisateur() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::csrfValide()) {
            Auth::flash('danger', "Requête invalide. Veuillez réessayer.");
            Auth::rediriger('index.php?action=utilisateurs');
        }

        $id = (int)($_POST['id'] ?? 0);
        $op = $_POST['op'] ?? '';
        $cible = $this->users->trouverParId($id);

        // Seuls les comptes gérants se modifient ici (jamais soi-même, jamais un autre propriétaire)
        if (!$cible || $cible['role'] !== Auth::ROLE_GERANT) {
            Auth::flash('danger', "Compte introuvable.");
            Auth::rediriger('index.php?action=utilisateurs');
        }

        if ($op === 'basculer') {
            $nouvelEtat = !(int)$cible['actif'];
            $this->users->definirActif($id, $nouvelEtat);
            $this->journal->enregistrer(Auth::id(), Auth::nom(), $nouvelEtat ? 'utilisateur_active' : 'utilisateur_desactive', $cible['nom']);
            Auth::flash('success', "Le compte de « " . $cible['nom'] . " » a été " . ($nouvelEtat ? 'réactivé.' : 'désactivé. Il ne peut plus se connecter.'));
        } elseif ($op === 'reinitialiser') {
            $mdp = (string)($_POST['nouveau_mot_de_passe'] ?? '');
            if (strlen($mdp) < 8) {
                Auth::flash('danger', "Le nouveau mot de passe doit contenir au moins 8 caractères.");
            } else {
                $this->users->changerMotDePasse($id, $mdp);
                $this->journal->enregistrer(Auth::id(), Auth::nom(), 'mdp_reinitialise', $cible['nom']);
                Auth::flash('success', "Mot de passe de « " . $cible['nom'] . " » réinitialisé. Communiquez-lui le nouveau mot de passe.");
            }
        } else {
            Auth::flash('danger', "Opération inconnue.");
        }
        Auth::rediriger('index.php?action=utilisateurs');
    }
}
?>
