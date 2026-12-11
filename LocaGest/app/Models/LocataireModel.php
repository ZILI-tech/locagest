<?php

class LocataireModel {
    private $conn;
    private $table_name = "locataires";

    public function __construct($pdo) {
        $this->conn = $pdo;
    }

    // Ancien nom conservé pour compatibilité
    public function getAll() {
        return $this->getAllLocataires();
    }

    /** Tous les locataires par ordre alphabétique. */
    public function getAllLocataires() {
        $stmt = $this->conn->prepare("SELECT * FROM " . $this->table_name . " ORDER BY nom ASC, prenom ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Un locataire par son ID (ou false). */
    public function getLocataireById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM " . $this->table_name . " WHERE id = :id LIMIT 1");
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** Ce numéro de pièce d'identité est-il déjà enregistré pour un autre locataire ? */
    public function pieceExiste($piece, $exclureId = null) {
        $sql = "SELECT COUNT(*) FROM locataires WHERE piece_id = :piece";
        $params = [':piece' => $piece];
        if ($exclureId !== null) {
            $sql .= " AND id <> :id";
            $params[':id'] = (int)$exclureId;
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Ajoute un locataire. Les données sont enregistrées TELLES QUELLES (requête préparée) :
     * l'échappement HTML se fait uniquement à l'affichage.
     * @return int|false id du nouveau locataire
     */
    public function createLocataire($nom, $prenom, $telephone, $email, $piece_id) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO locataires (nom, prenom, telephone, email, piece_id)
                VALUES (:nom, :prenom, :telephone, :email, :piece_id)
            ");
            $stmt->execute([
                ':nom' => $nom, ':prenom' => $prenom, ':telephone' => $telephone,
                ':email' => $email   /* chaîne vide si non renseigné (comme l'ancienne version) */, ':piece_id' => $piece_id
            ]);
            return (int)$this->conn->lastInsertId();
        } catch (PDOException $exception) {
            error_log('LocaGest createLocataire : ' . $exception->getMessage());
            return false;
        }
    }

    /** Met à jour les informations d'un locataire. */
    public function updateLocataire($id, $nom, $prenom, $telephone, $email, $piece_id) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE locataires
                SET nom = :nom, prenom = :prenom, telephone = :telephone, email = :email, piece_id = :piece_id
                WHERE id = :id
            ");
            return $stmt->execute([
                ':nom' => $nom, ':prenom' => $prenom, ':telephone' => $telephone,
                ':email' => $email   /* chaîne vide si non renseigné (comme l'ancienne version) */, ':piece_id' => $piece_id, ':id' => (int)$id
            ]);
        } catch (PDOException $exception) {
            error_log('LocaGest updateLocataire : ' . $exception->getMessage());
            return false;
        }
    }

    /** Supprime un locataire (le contrôleur vérifie avant qu'il n'a aucun contrat). */
    public function deleteLocataire($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM locataires WHERE id = :id");
            $stmt->execute([':id' => (int)$id]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $exception) {
            // Clé étrangère : le locataire est encore lié à un contrat
            return false;
        }
    }
}
