<?php

class UtilisateurModel {
    const MAX_ECHECS   = 5;    // échecs de connexion avant verrouillage
    const DUREE_VERROU = 900;  // verrouillage : 15 minutes

    private $db;

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    /**
     * L'application est-elle installée (table présente + au moins un propriétaire) ?
     * Ne plante jamais si la table n'existe pas encore.
     */
    public static function installe(PDO $pdo) {
        try {
            $n = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'proprietaire'")->fetchColumn();
            return (int)$n > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    // Colonnes attendues dans chaque table
    const COLONNES = [
        'utilisateurs'     => ['id', 'nom', 'identifiant', 'mot_de_passe', 'role', 'actif', 'tentatives_echec', 'verrouille_jusqu', 'derniere_connexion'],
        'journal_activite' => ['id', 'utilisateur_id', 'utilisateur_nom', 'action', 'detail', 'ip', 'created_at'],
    ];

    /**
     * Tables qui existent déjà dans la base MAIS avec une autre structure (créées auparavant pour un autre usage).
     * "CREATE TABLE IF NOT EXISTS" ne les modifie pas : il faut les renommer avant l'installation.
     * @return array ['table' => ['colonnes manquantes']]
     */
    public function tablesIncompatibles() {
        $res = [];
        $stmt = $this->db->prepare("
            SELECT COLUMN_NAME FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t
        ");
        foreach (self::COLONNES as $table => $requises) {
            $stmt->execute([':t' => $table]);
            $existantes = array_map('strtolower', $stmt->fetchAll(PDO::FETCH_COLUMN));
            if (empty($existantes)) {
                continue; // table absente : elle sera créée
            }
            $manquantes = array_values(array_diff($requises, $existantes));
            if (!empty($manquantes)) {
                $res[$table] = $manquantes;
            }
        }
        return $res;
    }

    /** Crée les tables d'authentification et de journal si elles n'existent pas. */
    public function creerTables() {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS utilisateurs (
              id INT AUTO_INCREMENT PRIMARY KEY,
              nom VARCHAR(100) NOT NULL,
              identifiant VARCHAR(50) NOT NULL,
              mot_de_passe VARCHAR(255) NOT NULL,
              role ENUM('proprietaire','gerant') NOT NULL DEFAULT 'gerant',
              actif TINYINT(1) NOT NULL DEFAULT 1,
              tentatives_echec INT NOT NULL DEFAULT 0,
              verrouille_jusqu DATETIME NULL,
              derniere_connexion DATETIME NULL,
              created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              UNIQUE KEY uq_identifiant (identifiant)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS journal_activite (
              id INT AUTO_INCREMENT PRIMARY KEY,
              utilisateur_id INT NULL,
              utilisateur_nom VARCHAR(100) NULL,
              action VARCHAR(60) NOT NULL,
              detail VARCHAR(255) NULL,
              ip VARCHAR(45) NULL,
              created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              INDEX idx_created (created_at),
              INDEX idx_user (utilisateur_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function trouverParIdentifiant($identifiant) {
        $stmt = $this->db->prepare("SELECT * FROM utilisateurs WHERE identifiant = :i LIMIT 1");
        $stmt->execute([':i' => $identifiant]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function trouverParId($id) {
        $stmt = $this->db->prepare("SELECT * FROM utilisateurs WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function creer($nom, $identifiant, $motDePasse, $role) {
        $stmt = $this->db->prepare("
            INSERT INTO utilisateurs (nom, identifiant, mot_de_passe, role)
            VALUES (:nom, :identifiant, :mdp, :role)
        ");
        $stmt->execute([
            ':nom'         => $nom,
            ':identifiant' => $identifiant,
            ':mdp'         => password_hash($motDePasse, PASSWORD_DEFAULT),
            ':role'        => $role
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function lister() {
        return $this->db->query("
            SELECT id, nom, identifiant, role, actif, derniere_connexion, verrouille_jusqu, created_at
            FROM utilisateurs ORDER BY role ASC, nom ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function changerMotDePasse($id, $motDePasse) {
        $stmt = $this->db->prepare("
            UPDATE utilisateurs SET mot_de_passe = :mdp, tentatives_echec = 0, verrouille_jusqu = NULL WHERE id = :id
        ");
        return $stmt->execute([':mdp' => password_hash($motDePasse, PASSWORD_DEFAULT), ':id' => $id]);
    }

    public function definirActif($id, $actif) {
        $stmt = $this->db->prepare("UPDATE utilisateurs SET actif = :a WHERE id = :id");
        return $stmt->execute([':a' => $actif ? 1 : 0, ':id' => $id]);
    }

    /** Compte un échec ; verrouille le compte après MAX_ECHECS échecs consécutifs. */
    public function enregistrerEchec($id) {
        $this->db->prepare("UPDATE utilisateurs SET tentatives_echec = tentatives_echec + 1 WHERE id = :id")
                 ->execute([':id' => $id]);
        $stmt = $this->db->prepare("SELECT tentatives_echec FROM utilisateurs WHERE id = :id");
        $stmt->execute([':id' => $id]);
        if ((int)$stmt->fetchColumn() >= self::MAX_ECHECS) {
            $this->db->prepare("UPDATE utilisateurs SET verrouille_jusqu = :t, tentatives_echec = 0 WHERE id = :id")
                     ->execute([':t' => date('Y-m-d H:i:s', time() + self::DUREE_VERROU), ':id' => $id]);
        }
    }

    public function enregistrerSucces($id) {
        $this->db->prepare("
            UPDATE utilisateurs SET tentatives_echec = 0, verrouille_jusqu = NULL, derniere_connexion = :d WHERE id = :id
        ")->execute([':d' => date('Y-m-d H:i:s'), ':id' => $id]);
    }
}
?>
