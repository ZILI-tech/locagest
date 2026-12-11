<?php
/**
 * Authentification et rôles de LocaGest.
 *  - propriétaire : voit les alertes, l'historique, le journal, gère les accès
 *  - gérant       : saisit (biens, locataires, contrats, relevés) sans voir aucune alerte
 */
class Auth {
    const ROLE_PROPRIO = 'proprietaire';
    const ROLE_GERANT  = 'gerant';

    // Compteurs affichés sur la navigation (loyers à encaisser / en retard, messages non lus)
    public static $badges = [];

    // Déconnexion automatique après 2 h sans activité
    const INACTIVITE_MAX = 7200;

    // ---------------------------------------------------------------- Session

    public static function demarrerSession() {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('LOCAGEST_SID'); // évite les collisions avec d'autres projets sur localhost
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https,
            'httponly' => true,       // le cookie n'est pas lisible par JavaScript
            'samesite' => 'Lax'       // limite les requêtes forgées depuis un autre site
        ]);
        session_start();
    }

    public static function connecter(array $u) {
        session_regenerate_id(true); // contre la fixation de session
        $_SESSION['utilisateur'] = [
            'id'          => (int)$u['id'],
            'nom'         => $u['nom'],
            'identifiant' => $u['identifiant'],
            'role'        => $u['role']
        ];
        $_SESSION['derniere_activite'] = time();
        unset($_SESSION['csrf']);
    }

    public static function deconnecter() {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    /**
     * À appeler à chaque requête protégée : vérifie l'inactivité ET que le compte
     * existe toujours et est actif (désactiver le gérant prend effet immédiatement).
     */
    public static function verifierSession(PDO $pdo) {
        if (!self::estConnecte()) {
            return false;
        }
        if (time() - (int)($_SESSION['derniere_activite'] ?? 0) > self::INACTIVITE_MAX) {
            self::deconnecter();
            return false;
        }
        $stmt = $pdo->prepare("SELECT id, nom, identifiant, role, actif FROM utilisateurs WHERE id = :id");
        $stmt->execute([':id' => $_SESSION['utilisateur']['id']]);
        $u = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$u || !(int)$u['actif']) {
            self::deconnecter();
            return false;
        }
        // On se fie à la base, pas à la session, pour le rôle
        $_SESSION['utilisateur']['role'] = $u['role'];
        $_SESSION['utilisateur']['nom']  = $u['nom'];
        $_SESSION['derniere_activite'] = time();
        return true;
    }

    // ---------------------------------------------------------------- Utilisateur courant

    public static function utilisateur()   { return $_SESSION['utilisateur'] ?? null; }
    public static function estConnecte()   { return self::utilisateur() !== null; }
    public static function id()            { return self::utilisateur()['id'] ?? null; }
    public static function nom()           { return self::utilisateur()['nom'] ?? 'Inconnu'; }
    public static function role()          { return self::utilisateur()['role'] ?? null; }
    public static function estProprietaire() { return self::role() === self::ROLE_PROPRIO; }
    public static function estGerant()       { return self::role() === self::ROLE_GERANT; }

    // ---------------------------------------------------------------- CSRF

    public static function csrf() {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function champCsrf() {
        return '<input type="hidden" name="csrf" value="' . htmlspecialchars(self::csrf()) . '">';
    }

    public static function csrfValide() {
        $t = $_POST['csrf'] ?? '';
        return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
    }

    /**
     * Pour les actions qui modifient des données : exige une requête POST portant un jeton CSRF valide.
     * Sinon, message d'erreur et retour à $urlRetour (le script s'arrête).
     */
    public static function exigerPostCsrf($urlRetour) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !self::csrfValide()) {
            self::flash('danger', "Requête invalide ou session expirée. Veuillez réessayer.");
            self::rediriger($urlRetour);
        }
    }

    // ---------------------------------------------------------------- Divers

    // Message affiché une seule fois à la page suivante (avec, au besoin, un bouton vers l'étape suivante)
    public static function flash($type, $texte, $lien = null, $libelleLien = null) {
        $_SESSION['flash'] = ['type' => $type, 'texte' => $texte];
        if ($lien !== null) {
            $_SESSION['flash']['lien'] = $lien;
            $_SESSION['flash']['libelle_lien'] = $libelleLien ?? 'Continuer';
        }
    }

    public static function lireFlash() {
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $f;
    }

    public static function rediriger($url) {
        header('Location: ' . $url);
        exit;
    }

    public static function refuser() {
        http_response_code(403);
        require __DIR__ . '/../Views/auth/acces_refuse.php';
        exit;
    }

    public static function libelleRole($role) {
        return $role === self::ROLE_PROPRIO ? 'Propriétaire' : 'Gérant';
    }
}
?>
