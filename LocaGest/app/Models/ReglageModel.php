<?php

/**
 * Réglages de l'application (table clé/valeur reglages_locagest, créée par PaiementModel::assurerTables()).
 * Ici : les coordonnées du bailleur imprimées sur les contrats, résiliations et reçus
 * (auparavant écrites en dur dans les vues : « LocaGest Management », « TCHAKALA », « Lomé »).
 */
class ReglageModel {
    // clé => [libellé, valeur par défaut, longueur maximale]
    const AGENCE = [
        'agence_nom'          => ["Nom du bailleur ou de l'agence", 'LocaGest Management', 150],
        'agence_representant' => ['Représenté par (signataire)', 'TCHAKALA', 100],
        'agence_adresse'      => ['Adresse', '', 255],
        'agence_telephone'    => ['Téléphone', '', 50],
        'agence_ville'        => ['Ville (« Fait à … »)', 'Lomé', 80],
    ];

    private $db;

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    /**
     * Coordonnées du bailleur : ['nom', 'representant', 'adresse', 'telephone', 'ville'].
     * Les valeurs par défaut s'appliquent tant que rien n'a été enregistré.
     */
    public function getAgence() {
        $valeurs = [];
        try {
            $cles = array_keys(self::AGENCE);
            $marques = implode(',', array_fill(0, count($cles), '?'));
            $stmt = $this->db->prepare("SELECT cle, valeur FROM reglages_locagest WHERE cle IN ($marques)");
            $stmt->execute($cles);
            $valeurs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (PDOException $e) {
            $valeurs = []; // table absente : valeurs par défaut
        }
        $agence = [];
        foreach (self::AGENCE as $cle => $def) {
            $agence[substr($cle, 7)] = array_key_exists($cle, $valeurs) ? $valeurs[$cle] : $def[1];
        }
        return $agence;
    }

    /** Enregistre les coordonnées (tableau indexé par les clés de AGENCE). */
    public function enregistrerAgence(array $valeurs) {
        $stmt = $this->db->prepare("
            INSERT INTO reglages_locagest (cle, valeur) VALUES (:cle, :valeur)
            ON DUPLICATE KEY UPDATE valeur = :valeur2
        ");
        foreach (self::AGENCE as $cle => $def) {
            if (array_key_exists($cle, $valeurs)) {
                $v = mb_substr((string)$valeurs[$cle], 0, $def[2]);
                $stmt->execute([':cle' => $cle, ':valeur' => $v, ':valeur2' => $v]);
            }
        }
    }
}
