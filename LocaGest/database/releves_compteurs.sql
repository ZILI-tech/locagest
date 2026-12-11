-- LocaGest : table des relevés de compteurs
-- À exécuter dans la base locagest_db (phpMyAdmin > SQL).

CREATE TABLE IF NOT EXISTS releves_compteurs (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  bien_code      VARCHAR(50)  NOT NULL,                  -- = biens.code_bien
  date_releve    DATE         NOT NULL,
  index_eau      DECIMAL(10,2) NULL,                     -- NULL = compteur non relevé
  index_elec     DECIMAL(10,2) NULL,
  type_releve    ENUM('periodique','entree','sortie') NOT NULL DEFAULT 'periodique',
  enregistre_par VARCHAR(100) NULL,
  photo_elec     VARCHAR(255) NULL,                      -- chemin de la photo du compteur d'électricité
  photo_eau      VARCHAR(255) NULL,                      -- chemin de la photo du compteur d'eau
  created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_bien_date (bien_code, date_releve)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------------
-- Si la table EXISTE DÉJÀ (créée à la main), adaptez-la avec ces commandes.
-- N'exécutez que celles qui correspondent à ce qui manque :
-- ---------------------------------------------------------------------------
-- ALTER TABLE releves_compteurs MODIFY index_eau  DECIMAL(10,2) NULL;
-- ALTER TABLE releves_compteurs MODIFY index_elec DECIMAL(10,2) NULL;
-- ALTER TABLE releves_compteurs ADD COLUMN type_releve ENUM('periodique','entree','sortie') NOT NULL DEFAULT 'periodique' AFTER index_elec;
-- ALTER TABLE releves_compteurs ADD INDEX idx_bien_date (bien_code, date_releve);
-- Table existante : voir database/mise_a_jour_table_existante.sql
