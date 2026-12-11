-- LocaGest : tables d'authentification et de journal d'activité.
-- FACULTATIF : l'écran "Première installation" (index.php) les crée automatiquement.
-- À exécuter seulement si vous préférez créer les tables vous-même.

CREATE TABLE IF NOT EXISTS utilisateurs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  identifiant VARCHAR(50) NOT NULL,
  mot_de_passe VARCHAR(255) NOT NULL,             -- hash bcrypt, jamais le mot de passe en clair
  role ENUM('proprietaire','gerant') NOT NULL DEFAULT 'gerant',
  actif TINYINT(1) NOT NULL DEFAULT 1,
  tentatives_echec INT NOT NULL DEFAULT 0,
  verrouille_jusqu DATETIME NULL,
  derniere_connexion DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_identifiant (identifiant)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
