<?php
/**
 * Connexion à la base de données (une seule connexion PDO partagée par toute la requête).
 * Adaptez les identifiants ci-dessous à votre serveur (Laragon : root sans mot de passe).
 */

// Mode développement : affiche le détail des erreurs (mettre false sur un serveur en ligne)
if (!defined('LOCAGEST_DEBUG')) {
    define('LOCAGEST_DEBUG', true);
}

class Database {
    private $host = "localhost";
    private $db_name = "locagest_db";
    private $username = "root";
    private $password = "";

    // 'static' : la connexion survit pendant toute l'exécution du script (créée une seule fois)
    private static $conn = null;

    public function getConnection() {
        if (self::$conn === null) {
            try {
                // utf8mb4 : accents ET caractères spéciaux (emoji…) correctement enregistrés
                self::$conn = new PDO(
                    "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                    $this->username,
                    $this->password,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
            } catch (PDOException $exception) {
                // Sans base, l'application ne peut rien faire : on s'arrête avec un message clair
                // (au lieu de renvoyer null et de provoquer des erreurs fatales plus loin).
                self::afficherErreurConnexion($exception, $this->db_name);
            }
        }
        return self::$conn;
    }

    private static function afficherErreurConnexion(PDOException $e, $base) {
        http_response_code(500);
        $detail = LOCAGEST_DEBUG ? '<p style="color:#64748b;font-size:14px">Détail : ' . htmlspecialchars($e->getMessage()) . '</p>' : '';
        echo '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>LocaGest - Base de données indisponible</title></head>'
           . '<body style="font-family:system-ui,sans-serif;background:#f1f5f9;padding:40px">'
           . '<div style="max-width:640px;margin:auto;background:#fff;border-radius:12px;padding:30px;border-top:5px solid #dc2626">'
           . '<h2 style="margin-top:0">Connexion à la base de données impossible</h2>'
           . '<p>LocaGest n\'arrive pas à se connecter à la base <strong>' . htmlspecialchars($base) . '</strong>.</p>'
           . '<ul><li>Vérifiez que MySQL est démarré (Laragon : bouton « Démarrer tout »).</li>'
           . '<li>Vérifiez que la base existe (phpMyAdmin / HeidiSQL) et les identifiants dans <code>config/database.php</code>.</li></ul>'
           . $detail . '</div></body></html>';
        exit;
    }
}
