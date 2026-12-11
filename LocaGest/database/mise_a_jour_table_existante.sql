-- LocaGest : mise à jour d'une table releves_compteurs DÉJÀ EXISTANTE
-- (créée avant les dernières modifications).
--
-- ÉTAPE 1 : regardez d'abord les colonnes présentes :
--     SHOW COLUMNS FROM releves_compteurs;
--
-- ÉTAPE 2 : exécutez les commandes ci-dessous UNE PAR UNE.
-- Si l'une répond « Duplicate column name », la colonne existe déjà : passez à la suivante.

-- 1) Type de relevé (périodique / entrée / sortie)
ALTER TABLE releves_compteurs
  ADD COLUMN type_releve ENUM('periodique','entree','sortie') NOT NULL DEFAULT 'periodique' AFTER index_elec;

-- 2) Photos des compteurs
ALTER TABLE releves_compteurs ADD COLUMN photo_elec VARCHAR(255) NULL;
ALTER TABLE releves_compteurs ADD COLUMN photo_eau  VARCHAR(255) NULL;

-- 3) Autoriser un relevé partiel (un seul des deux compteurs). Sans danger si déjà fait.
ALTER TABLE releves_compteurs MODIFY index_eau  DECIMAL(10,2) NULL;
ALTER TABLE releves_compteurs MODIFY index_elec DECIMAL(10,2) NULL;

-- 4) Index pour accélérer les recherches (« Duplicate key name » = déjà présent, ignorez)
ALTER TABLE releves_compteurs ADD INDEX idx_bien_date (bien_code, date_releve);
