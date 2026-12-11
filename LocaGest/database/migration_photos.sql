-- LocaGest : ajout des photos de compteurs
-- À exécuter UNE SEULE FOIS si la table releves_compteurs existe déjà.
-- (Si vous créez la table avec releves_compteurs.sql mis à jour, ce fichier est inutile.)

ALTER TABLE releves_compteurs
  ADD COLUMN photo_elec VARCHAR(255) NULL AFTER enregistre_par,
  ADD COLUMN photo_eau  VARCHAR(255) NULL AFTER photo_elec;
