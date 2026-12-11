<?php
require_once __DIR__ . '/../Helpers/Auth.php';
require_once __DIR__ . '/../Models/UtilisateurModel.php';
require_once __DIR__ . '/../Models/JournalModel.php';

class AuthController {
    private $db;
    private $users;
    private $journal;

    public function __construct($pdo) {
        $this->db = $pdo;
        $this->users = new UtilisateurModel($pdo);
        $this->journal = new JournalModel($pdo);
    }

    // ------------------------------------------------------------------ Connexion

    public function login() {
        if (Auth::estConnecte()) {
            Auth::rediriger('index.php?action=dashboard');
        }

        $erreur = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Auth::csrfValide()) {
                $erreur = "Votre session a expiré. Veuillez réessayer.";
            } else {
                $identifiant = trim((string)($_POST['identifiant'] ?? ''));
                $motDePasse  = (string)($_POST['mot_de_passe'] ?? '');
                $u = ($identifiant !== '') ? $this->users->trouverParIdentifiant($identifiant) : null;

                if ($u && !empty($u['verrouille_jusqu']) && strtotime($u['verrouille_jusqu']) > time()) {
                    $minutes = (int)ceil((strtotime($u['verrouille_jusqu']) - time()) / 60);
                    $erreur = "Compte temporairement verrouillé après plusieurs échecs. Réessayez dans " . $minutes . " minute(s).";
                } else {
                    // On vérifie toujours un hash (même si l'identifiant n'existe pas) pour ne pas révéler les comptes par le temps de réponse
                    $hash = $u ? $u['mot_de_passe'] : password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
                    $ok = password_verify($motDePasse, $hash);

                    if ($u && $ok && (int)$u['actif'] === 1) {
                        $this->users->enregistrerSucces($u['id']);
                        Auth::connecter($u);
                        $this->journal->enregistrer($u['id'], $u['nom'], 'connexion');
                        Auth::rediriger('index.php?action=dashboard');
                    }

                    if ($u) {
                        $this->users->enregistrerEchec($u['id']);
                    }
                    $this->journal->enregistrer($u ? $u['id'] : null, $u ? $u['nom'] : null, 'connexion_echec',
                        'Identifiant essayé : ' . mb_substr($identifiant, 0, 50));
                    $erreur = "Identifiant ou mot de passe incorrect.";
                }
            }
        }

        $info = null;
        if (isset($_GET['expire']))     { $info = "Votre session a expiré. Veuillez vous reconnecter."; }
        if (isset($_GET['deconnecte'])) { $info = "Vous avez été déconnecté."; }

        require __DIR__ . '/../Views/auth/login.php';
    }

    public function logout() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && Auth::csrfValide()) {
            $this->journal->enregistrer(Auth::id(), Auth::nom(), 'deconnexion');
            Auth::deconnecter();
            Auth::rediriger('index.php?action=login&deconnecte=1');
        }
        Auth::rediriger('index.php?action=dashboard');
    }

    // ------------------------------------------------------------------ Première installation

    public function installation() {
        if (UtilisateurModel::installe($this->db)) {
            Auth::rediriger('index.php?action=login');
        }

        $erreurs = [];
        $old = ['nom' => '', 'identifiant' => ''];
        $conflits = $this->users->tablesIncompatibles();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom = trim((string)($_POST['nom'] ?? ''));
            $identifiant = trim((string)($_POST['identifiant'] ?? ''));
            $mdp = (string)($_POST['mot_de_passe'] ?? '');
            $conf = (string)($_POST['confirmation'] ?? '');
            $old = ['nom' => $nom, 'identifiant' => $identifiant];

            if (!empty($conflits)) {
                $erreurs[] = "Une table existante bloque l'installation : suivez les instructions en haut de la page.";
            }
            if (!Auth::csrfValide()) {
                $erreurs[] = "Votre session a expiré. Veuillez réessayer.";
            }
            if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
                $erreurs[] = "Indiquez votre nom (2 à 100 caractères).";
            }
            if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $identifiant)) {
                $erreurs[] = "L'identifiant doit contenir 3 à 50 caractères : lettres, chiffres, point, tiret ou underscore.";
            }
            if (strlen($mdp) < 8) {
                $erreurs[] = "Le mot de passe doit contenir au moins 8 caractères.";
            }
            if ($mdp !== $conf) {
                $erreurs[] = "La confirmation ne correspond pas au mot de passe.";
            }

            if (empty($erreurs)) {
                $this->users->creerTables();
                if (UtilisateurModel::installe($this->db)) { // quelqu'un a déjà installé entre-temps
                    Auth::rediriger('index.php?action=login');
                }
                // Toutes les autres tables (biens, locataires, contrats, relevés, loyers) : une base vierge
                // est immédiatement utilisable après l'installation
                require_once __DIR__ . '/../Models/SchemaModel.php';
                require_once __DIR__ . '/../Models/PaiementModel.php';
                (new SchemaModel($this->db))->assurer();
                (new PaiementModel($this->db))->assurerTables();
                $_SESSION['schema_version'] = SchemaModel::VERSION;
                $_SESSION['loyers_pret'] = 1;
                $id = $this->users->creer($nom, $identifiant, $mdp, Auth::ROLE_PROPRIO);
                $this->journal->enregistrer($id, $nom, 'installation');

                Auth::connecter(['id' => $id, 'nom' => $nom, 'identifiant' => $identifiant, 'role' => Auth::ROLE_PROPRIO]);
                Auth::flash('success', "Bienvenue ! Votre compte propriétaire est créé. Prochaine étape : créez le compte de votre gérant dans « Accès ».");
                Auth::rediriger('index.php?action=dashboard');
            }
        }

        require __DIR__ . '/../Views/auth/installation.php';
    }

    // ------------------------------------------------------------------ Mon compte (changement de mot de passe)

    public function monCompte() {
        $user = $this->users->trouverParId(Auth::id());
        $erreurs = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $actuel = (string)($_POST['mot_de_passe_actuel'] ?? '');
            $nouveau = (string)($_POST['nouveau_mot_de_passe'] ?? '');
            $conf = (string)($_POST['confirmation'] ?? '');

            if (!Auth::csrfValide()) {
                $erreurs[] = "Votre session a expiré. Veuillez réessayer.";
            } elseif (!$user || !password_verify($actuel, $user['mot_de_passe'])) {
                $erreurs[] = "Le mot de passe actuel est incorrect.";
            }
            if (strlen($nouveau) < 8) {
                $erreurs[] = "Le nouveau mot de passe doit contenir au moins 8 caractères.";
            }
            if ($nouveau !== $conf) {
                $erreurs[] = "La confirmation ne correspond pas au nouveau mot de passe.";
            }
            if (empty($erreurs) && $nouveau === $actuel) {
                $erreurs[] = "Le nouveau mot de passe doit être différent de l'actuel.";
            }

            if (empty($erreurs)) {
                $this->users->changerMotDePasse($user['id'], $nouveau);
                $this->journal->enregistrer(Auth::id(), Auth::nom(), 'mdp_change');
                Auth::flash('success', "Votre mot de passe a été modifié.");
                Auth::rediriger('index.php?action=mon_compte');
            }
        }

        $flash = Auth::lireFlash();
        require __DIR__ . '/../Views/auth/mon_compte.php';
    }
}
?>
