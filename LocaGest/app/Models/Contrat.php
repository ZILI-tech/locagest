<?php

class Contrat {
    private $conn;
    private $table_name = "contrats";

    public function __construct($db) {
        $this->conn = $db;
    }

    /**
     * Récupère tous les contrats avec les informations du bien et du locataire (JOINTURES)
     */
    public function getAllContrats() {
        // C'est ici qu'intervient la jointure (INNER JOIN).
        // On donne des "alias" aux tables (c pour contrats, b pour biens, l pour locataires) pour raccourcir le code.
        $query = "SELECT 
                    c.*, 
                    b.code_bien, b.type AS type_bien, 
                    l.nom AS locataire_nom, l.prenom AS locataire_prenom 
                  FROM " . $this->table_name . " c
                  INNER JOIN biens b ON c.bien_id = b.id
                  INNER JOIN locataires l ON c.locataire_id = l.id
                  ORDER BY c.created_at DESC";
                  
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ajoute un nouveau contrat de bail
     */
    public function createContrat($bien_id, $locataire_id, $date_debut, $date_fin, $montant_loyer, $depot_garantie, $statut = 'Actif') {
        try {
            $query = "INSERT INTO " . $this->table_name . " 
                      (bien_id, locataire_id, date_debut, date_fin, montant_loyer, depot_garantie, statut) 
                      VALUES 
                      (:bien_id, :locataire_id, :date_debut, :date_fin, :montant_loyer, :depot_garantie, :statut)";
            
            $stmt = $this->conn->prepare($query);
            
            $stmt->bindParam(':bien_id', $bien_id, PDO::PARAM_INT);
            $stmt->bindParam(':locataire_id', $locataire_id, PDO::PARAM_INT);
            $stmt->bindParam(':date_debut', $date_debut, PDO::PARAM_STR);
            
            // La date de fin peut être vide (NULL) pour un contrat à durée indéterminée
            if (empty($date_fin)) {
                $stmt->bindValue(':date_fin', null, PDO::PARAM_NULL);
            } else {
                $stmt->bindParam(':date_fin', $date_fin, PDO::PARAM_STR);
            }
            
            // On s'assure que les montants sont des nombres
            $stmt->bindParam(':montant_loyer', $montant_loyer, PDO::PARAM_INT);
            $stmt->bindParam(':depot_garantie', $depot_garantie, PDO::PARAM_INT);
            $stmt->bindParam(':statut', $statut, PDO::PARAM_STR);
            
            return $stmt->execute();
            
        } catch(PDOException $exception) {
            // Optionnel : enregistrer l'erreur dans un fichier de log
            // error_log($exception->getMessage());
            return false;
        }
    }
    
    /**
     * Récupère un contrat spécifique par son ID (utile pour la facture/quittance ou la modification)
     */
    public function getContratById($id) {
        $query = "SELECT 
                    c.*, 
                    b.code_bien, b.adresse, b.type AS type_bien, 
                    l.nom AS locataire_nom, l.prenom AS locataire_prenom, l.telephone, l.piece_id 
                  FROM " . $this->table_name . " c
                  INNER JOIN biens b ON c.bien_id = b.id
                  INNER JOIN locataires l ON c.locataire_id = l.id
                  WHERE c.id = :id LIMIT 1";
                  
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>