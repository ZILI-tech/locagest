<?php

/**
 * Structure de la base : création des tables de base et ajout des colonnes manquantes.
 *
 *  - Sur une base VIERGE, l'écran « Première installation » crée toutes les tables (avant, seules
 *    utilisateurs et journal_activite l'étaient : l'application plantait juste après l'installation).
 *  - Sur une base EXISTANTE, rien n'est supprimé ni modifié : on ajoute seulement ce qui manque.
 *
 * Exécuté une fois par session (index.php). Incrémentez VERSION après toute modification de ce fichier.
 */
class SchemaModel {
    const VERSION = 3;

    private $db;

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    /** Met la base à niveau. Ne lève jamais d'exception : un échec est simplement journalisé. */
    public function assurer() {
        $this->creerTablesDeBase();

        // Colonnes ajoutées au fil des versions (la table peut avoir été créée à la main auparavant)
        $this->ajouterColonne('locataires', 'email', "VARCHAR(150) NULL");
        $this->ajouterColonne('contrats', 'caution', "DECIMAL(12,2) NOT NULL DEFAULT 0");
        $this->ajouterColonne('contrats', 'statut', "VARCHAR(30) NOT NULL DEFAULT 'En cours'");
        $this->ajouterColonne('contrats', 'motif_resiliation', "VARCHAR(500) NULL");
        $this->ajouterColonne('releves_compteurs', 'type_releve', "ENUM('periodique','entree','sortie') NOT NULL DEFAULT 'periodique'");
        $this->ajouterColonne('releves_compteurs', 'photo_elec', "VARCHAR(255) NULL");
        $this->ajouterColonne('releves_compteurs', 'photo_eau', "VARCHAR(255) NULL");

        // Date de saisie : les lignes déjà présentes n'en ont pas (NULL = inconnue). Sinon elles prendraient
        // la date du jour : les anciens relevés passeraient pour « antidatés » dans les alertes du propriétaire.
        foreach (['biens', 'locataires', 'contrats', 'releves_compteurs'] as $table) {
            if ($this->ajouterColonne($table, 'created_at', "TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP")) {
                $this->executer("UPDATE `$table` SET created_at = NULL");
            }
        }

        // Un relevé peut ne concerner qu'un seul compteur : les deux index doivent accepter NULL
        $this->rendreNullable('releves_compteurs', 'index_eau', 'DECIMAL(10,2) NULL');
        $this->rendreNullable('releves_compteurs', 'index_elec', 'DECIMAL(10,2) NULL');

        // Contrats créés sans statut (anciennes versions) : ils sont « En cours »
        $this->executer("UPDATE contrats SET statut = 'En cours' WHERE statut IS NULL OR statut = ''");
    }

    private function creerTablesDeBase() {
        $this->executer("
            CREATE TABLE IF NOT EXISTS biens (
              id            INT AUTO_INCREMENT PRIMARY KEY,
              code_bien     VARCHAR(50)   NOT NULL,
              adresse       VARCHAR(255)  NOT NULL,
              type          VARCHAR(50)   NOT NULL,
              loyer_mensuel DECIMAL(12,2) NOT NULL DEFAULT 0,
              statut        VARCHAR(30)   NOT NULL DEFAULT 'Disponible',
              created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
              UNIQUE KEY uq_code_bien (code_bien)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $this->executer("
            CREATE TABLE IF NOT EXISTS locataires (
              id         INT AUTO_INCREMENT PRIMARY KEY,
              nom        VARCHAR(100) NOT NULL,
              prenom     VARCHAR(100) NOT NULL,
              telephone  VARCHAR(30)  NOT NULL,
              email      VARCHAR(150) NULL,
              piece_id   VARCHAR(60)  NOT NULL,
              created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
              UNIQUE KEY uq_piece_id (piece_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $contrats = "
            CREATE TABLE IF NOT EXISTS contrats (
              id                INT AUTO_INCREMENT PRIMARY KEY,
              bien_id           INT           NOT NULL,
              locataire_id      INT           NOT NULL,
              date_debut        DATE          NOT NULL,
              date_fin          DATE          NULL,
              montant_loyer     DECIMAL(12,2) NOT NULL,
              caution           DECIMAL(12,2) NOT NULL DEFAULT 0,
              statut            VARCHAR(30)   NOT NULL DEFAULT 'En cours',
              motif_resiliation VARCHAR(500)  NULL,
              created_at        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
              INDEX idx_bien (bien_id),
              INDEX idx_locataire (locataire_id)%s
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ";
        $cles = ",
              CONSTRAINT fk_contrat_bien      FOREIGN KEY (bien_id)      REFERENCES biens(id)      ON DELETE RESTRICT,
              CONSTRAINT fk_contrat_locataire FOREIGN KEY (locataire_id) REFERENCES locataires(id) ON DELETE RESTRICT";
        // Clés étrangères si possible (tables InnoDB) ; sinon la table est créée sans elles
        if (!$this->executer(sprintf($contrats, $cles))) {
            $this->executer(sprintf($contrats, ''));
        }

        $this->executer("
            CREATE TABLE IF NOT EXISTS releves_compteurs (
              id             INT AUTO_INCREMENT PRIMARY KEY,
              bien_code      VARCHAR(50)   NOT NULL,
              date_releve    DATE          NOT NULL,
              index_eau      DECIMAL(10,2) NULL,
              index_elec     DECIMAL(10,2) NULL,
              type_releve    ENUM('periodique','entree','sortie') NOT NULL DEFAULT 'periodique',
              enregistre_par VARCHAR(100)  NULL,
              photo_elec     VARCHAR(255)  NULL,
              photo_eau      VARCHAR(255)  NULL,
              created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
              INDEX idx_bien_date (bien_code, date_releve)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    // ------------------------------------------------------------------ Outils

    private function colonne($table, $colonne) {
        $stmt = $this->db->prepare("
            SELECT IS_NULLABLE FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c
        ");
        $stmt->execute([':t' => $table, ':c' => $colonne]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** @return bool true si la colonne vient d'être ajoutée */
    private function ajouterColonne($table, $colonne, $definition) {
        // $table et $colonne viennent uniquement de ce fichier (jamais de l'utilisateur)
        if ($this->colonne($table, $colonne) === null) {
            return $this->executer("ALTER TABLE `$table` ADD COLUMN `$colonne` $definition");
        }
        return false;
    }

    private function rendreNullable($table, $colonne, $definition) {
        $c = $this->colonne($table, $colonne);
        if ($c !== null && $c['IS_NULLABLE'] === 'NO') {
            $this->executer("ALTER TABLE `$table` MODIFY `$colonne` $definition");
        }
    }

    private function executer($sql) {
        try {
            $this->db->exec($sql);
            return true;
        } catch (PDOException $e) {
            error_log('LocaGest SchemaModel : ' . $e->getMessage());
            return false;
        }
    }
}
