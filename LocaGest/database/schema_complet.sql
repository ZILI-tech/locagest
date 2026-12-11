-- =============================================================================
-- LocaGest : schéma complet de la base (toutes les tables)
-- =============================================================================
-- Ce script n'est PAS obligatoire : l'écran « Première installation » crée toutes les tables,
-- et l'application ajoute d'elle-même les colonnes manquantes d'une base plus ancienne
-- (app/Models/SchemaModel.php). Il sert de référence, ou pour créer la base à la main.
--
-- Toutes les commandes sont en « CREATE TABLE IF NOT EXISTS » : sur une base existante,
-- elles ne modifient RIEN.
--
-- Utilisation (phpMyAdmin / HeidiSQL > onglet SQL) :
--     CREATE DATABASE IF NOT EXISTS locagest_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
--     USE locagest_db;
--     puis exécuter ce fichier.
-- =============================================================================

-- ---------------------------------------------------------------- Parc immobilier
CREATE TABLE IF NOT EXISTS biens (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  code_bien     VARCHAR(50)   NOT NULL,                        -- ex. APP-001 (repris dans les relevés)
  adresse       VARCHAR(255)  NOT NULL,
  type          VARCHAR(50)   NOT NULL,                        -- Appartement, Studio, Chambre, Villa, Magasin, Bureau
  loyer_mensuel DECIMAL(12,2) NOT NULL DEFAULT 0,              -- loyer de référence
  statut        VARCHAR(30)   NOT NULL DEFAULT 'Disponible',   -- Disponible, Occupé, En maintenance
  created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_code_bien (code_bien)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS locataires (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  nom        VARCHAR(100) NOT NULL,
  prenom     VARCHAR(100) NOT NULL,
  telephone  VARCHAR(30)  NOT NULL,
  email      VARCHAR(150) NULL,
  piece_id   VARCHAR(60)  NOT NULL,                            -- N° CNI / passeport
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_piece_id (piece_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Un contrat est « actif » tant que sa date de fin n'est pas dépassée (durée indéterminée = date_fin NULL).
-- Résilié : date_fin = date d'effet de la résiliation. Écoulé : arrivé à terme.
CREATE TABLE IF NOT EXISTS contrats (
  id                INT AUTO_INCREMENT PRIMARY KEY,
  bien_id           INT           NOT NULL,
  locataire_id      INT           NOT NULL,
  date_debut        DATE          NOT NULL,
  date_fin          DATE          NULL,
  montant_loyer     DECIMAL(12,2) NOT NULL,
  caution           DECIMAL(12,2) NOT NULL DEFAULT 0,          -- dépôt de garantie
  statut            VARCHAR(30)   NOT NULL DEFAULT 'En cours',  -- En cours, Écoulé, Résilié
  motif_resiliation VARCHAR(500)  NULL,
  created_at        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_bien (bien_id),
  INDEX idx_locataire (locataire_id),
  CONSTRAINT fk_contrat_bien      FOREIGN KEY (bien_id)      REFERENCES biens(id)      ON DELETE RESTRICT,
  CONSTRAINT fk_contrat_locataire FOREIGN KEY (locataire_id) REFERENCES locataires(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------- Relevés des compteurs
CREATE TABLE IF NOT EXISTS releves_compteurs (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  bien_code      VARCHAR(50)   NOT NULL,                       -- = biens.code_bien
  date_releve    DATE          NOT NULL,
  index_eau      DECIMAL(10,2) NULL,                           -- NULL = compteur non relevé
  index_elec     DECIMAL(10,2) NULL,
  type_releve    ENUM('periodique','entree','sortie') NOT NULL DEFAULT 'periodique',
  enregistre_par VARCHAR(100)  NULL,
  photo_elec     VARCHAR(255)  NULL,
  photo_eau      VARCHAR(255)  NULL,
  created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_bien_date (bien_code, date_releve)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------- Loyers
CREATE TABLE IF NOT EXISTS paiements_loyers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  contrat_id INT NOT NULL,
  bien_id INT NOT NULL,
  locataire_id INT NOT NULL,
  echeance DATE NOT NULL,                       -- échéance réglée par ce paiement
  date_paiement DATE NOT NULL,
  montant DECIMAL(12,2) NOT NULL,
  loyer_attendu DECIMAL(12,2) NOT NULL,
  mode_paiement VARCHAR(40) NOT NULL,
  reference VARCHAR(100) NULL,
  note VARCHAR(255) NULL,
  numero_recu VARCHAR(30) NULL,
  enregistre_par_id INT NULL,
  enregistre_par VARCHAR(100) NULL,
  annule TINYINT(1) NOT NULL DEFAULT 0,
  motif_annulation VARCHAR(255) NULL,
  annule_par VARCHAR(100) NULL,
  annule_le DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_recu (numero_recu),
  INDEX idx_contrat (contrat_id, echeance),
  INDEX idx_date (date_paiement)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications_locagest (
  id INT AUTO_INCREMENT PRIMARY KEY,
  destinataire_role VARCHAR(20) NOT NULL,
  type VARCHAR(30) NOT NULL,
  titre VARCHAR(150) NOT NULL,
  message VARCHAR(500) NOT NULL,
  contrat_id INT NULL,
  echeance DATE NULL,
  lien VARCHAR(255) NULL,
  cree_par VARCHAR(100) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  lu TINYINT(1) NOT NULL DEFAULT 0,
  lu_par VARCHAR(100) NULL,
  lu_le DATETIME NULL,
  INDEX idx_dest (destinataire_role, lu),
  INDEX idx_contrat (contrat_id, echeance)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Réglages clé/valeur : départ du suivi des loyers, coordonnées du bailleur (page Paramètres)…
CREATE TABLE IF NOT EXISTS reglages_locagest (
  cle VARCHAR(60) NOT NULL PRIMARY KEY,
  valeur VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------- Comptes et journal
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
