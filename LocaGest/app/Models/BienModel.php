<?php
require_once __DIR__ . '/ContratModel.php';

class BienModel {
    // La connexion PDO à la base de données
    private $db;

    // Le nom de la table associée à ce modèle
    private $table_name = "biens";

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    /** Liste de tous les biens (les plus récents en premier). */
    public function getAllBiens() {
        $stmt = $this->db->prepare("SELECT * FROM " . $this->table_name . " ORDER BY created_at DESC, id DESC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Un bien par son ID (ou false). */
    public function getBienById($id) {
        $stmt = $this->db->prepare("SELECT * FROM " . $this->table_name . " WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Ancien nom conservé pour compatibilité
    public function getById($id) {
        return $this->getBienById($id);
    }

    /** Le code est-il déjà utilisé par un autre bien ? */
    public function codeExiste($code, $exclureId = null) {
        $sql = "SELECT COUNT(*) FROM biens WHERE code_bien = :code";
        $params = [':code' => $code];
        if ($exclureId !== null) {
            $sql .= " AND id <> :id";
            $params[':id'] = (int)$exclureId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Ajoute un bien. Les données sont enregistrées TELLES QUELLES (requête préparée) :
     * l'échappement HTML se fait uniquement à l'affichage.
     * @return int|false id du nouveau bien
     */
    public function createBien($code_bien, $adresse, $type, $loyer_mensuel, $statut) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO biens (code_bien, adresse, type, loyer_mensuel, statut)
                VALUES (:code_bien, :adresse, :type, :loyer_mensuel, :statut)
            ");
            $stmt->execute([
                ':code_bien' => $code_bien, ':adresse' => $adresse, ':type' => $type,
                ':loyer_mensuel' => $loyer_mensuel, ':statut' => $statut
            ]);
            return (int)$this->db->lastInsertId();
        } catch (PDOException $exception) {
            // ex. code_bien déjà existant (contrainte UNIQUE)
            error_log('LocaGest createBien : ' . $exception->getMessage());
            return false;
        }
    }

    /**
     * Met à jour un bien. Les relevés de compteurs sont rattachés au bien par son CODE :
     * si le code change, les relevés suivent (sinon ils deviendraient orphelins).
     */
    public function updateBien($id, $code_bien, $adresse, $type, $loyer_mensuel, $statut) {
        $actuel = $this->getBienById($id);
        if (!$actuel) {
            return false;
        }
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare("
                UPDATE biens
                SET code_bien = :code_bien, adresse = :adresse, type = :type, loyer_mensuel = :loyer_mensuel, statut = :statut
                WHERE id = :id
            ");
            $stmt->execute([
                ':code_bien' => $code_bien, ':adresse' => $adresse, ':type' => $type,
                ':loyer_mensuel' => $loyer_mensuel, ':statut' => $statut, ':id' => (int)$id
            ]);
            if ($actuel['code_bien'] !== $code_bien) {
                $this->db->prepare("UPDATE releves_compteurs SET bien_code = :nouveau WHERE bien_code = :ancien")
                         ->execute([':nouveau' => $code_bien, ':ancien' => $actuel['code_bien']]);
            }
            $this->db->commit();
            return true;
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('LocaGest updateBien : ' . $exception->getMessage());
            return false;
        }
    }

    /** Met à jour uniquement le statut d'un bien ('Disponible', 'Occupé', 'En maintenance'). */
    public function updateStatut($id, $statut) {
        $stmt = $this->db->prepare("UPDATE biens SET statut = :statut WHERE id = :id");
        return $stmt->execute([':statut' => $statut, ':id' => (int)$id]);
    }

    /** Nombre de relevés de compteurs enregistrés pour ce code de bien. */
    public function compterReleves($code) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM releves_compteurs WHERE bien_code = :code");
        $stmt->execute([':code' => $code]);
        return (int)$stmt->fetchColumn();
    }

    /** Supprime un bien (le contrôleur vérifie avant qu'il n'a ni contrat ni relevé). */
    public function deleteBien($id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM biens WHERE id = :id");
            $stmt->execute([':id' => (int)$id]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $exception) {
            // Clé étrangère : le bien est encore lié à un contrat
            return false;
        }
    }

    /**
     * Met le statut des biens et des contrats en accord avec les dates des contrats.
     *  1. contrat « En cours » dont la date de fin est dépassée → « Écoulé » ;
     *  2. bien « Occupé » qui n'a plus aucun contrat actif → « Disponible » ;
     *  3. bien « Disponible » qui a un contrat actif → « Occupé ».
     * Un bien « En maintenance » n'est jamais modifié. Les contrats sont reliés aux biens par bien_id.
     */
    public function synchroniserStatuts() {
        $actif = ContratModel::sqlActif('c');

        $this->db->exec("
            UPDATE contrats SET statut = 'Écoulé'
            WHERE (statut IS NULL OR statut = '' OR LOWER(statut) LIKE '%cours%' OR LOWER(statut) = 'actif')
              AND date_fin IS NOT NULL AND date_fin > '2000-01-01' AND date_fin < CURDATE()
        ");
        $this->db->exec("
            UPDATE biens b SET b.statut = 'Disponible'
            WHERE LOWER(b.statut) IN ('occupé', 'occupe', 'loué', 'loue')
              AND EXISTS (SELECT 1 FROM contrats c WHERE c.bien_id = b.id)
              AND NOT EXISTS (SELECT 1 FROM contrats c WHERE c.bien_id = b.id AND $actif)
        ");
        $this->db->exec("
            UPDATE biens b SET b.statut = 'Occupé'
            WHERE LOWER(b.statut) IN ('disponible', 'libre')
              AND EXISTS (SELECT 1 FROM contrats c WHERE c.bien_id = b.id AND $actif)
        ");
    }

    /**
     * Ancien nom (appelé par le tableau de bord). L'ancienne requête cherchait une colonne code_bien
     * dans la table contrats : MySQL la prenait alors dans la table biens, et TOUS les biens passaient
     * « Disponible » dès qu'un seul contrat avait expiré.
     */
    public function libererBiensExpires() {
        $this->synchroniserStatuts();
    }
}
