<?php

/**
 * Journal d'activité : qui a fait quoi, quand, depuis quelle adresse IP.
 * Un échec d'écriture dans le journal ne doit jamais bloquer l'application.
 */
class JournalModel {
    private $db;

    // action => [libellé, couleur Bootstrap]
    const ACTIONS = [
        'installation'        => ['Installation de LocaGest', 'secondary'],
        'connexion'           => ['Connexion', 'success'],
        'connexion_echec'     => ['Échec de connexion', 'danger'],
        'deconnexion'         => ['Déconnexion', 'secondary'],
        'releve_enregistre'   => ['Relevé enregistré', 'primary'],
        'releve_refuse'       => ['Relevé refusé', 'warning'],
        'releve_modifie'      => ['Relevé modifié', 'warning'],
        'releve_supprime'     => ['Relevé supprimé', 'danger'],
        'ajouter_bien'        => ['Bien ajouté', 'primary'],
        'modifier_bien'       => ['Bien modifié', 'warning'],
        'supprimer_bien'      => ['Bien supprimé', 'danger'],
        'ajouter_locataire'   => ['Locataire ajouté', 'primary'],
        'modifier_locataire'  => ['Locataire modifié', 'warning'],
        'supprimer_locataire' => ['Locataire supprimé', 'danger'],
        'sauvegarder_contrat' => ['Contrat créé', 'primary'],
        'prolonger_contrat'   => ['Contrat prolongé', 'warning'],
        'resilier_contrat'    => ['Contrat résilié', 'danger'],
        'paiement_enregistre' => ['Paiement enregistré', 'success'],
        'paiement_annule'     => ['Paiement annulé', 'danger'],
        'alerte_gerant'       => ['Gérant alerté', 'warning'],
        'notification_lue'    => ['Alerte lue par le gérant', 'info'],
        'suivi_modifie'       => ['Départ du suivi des loyers modifié', 'info'],
        'utilisateur_cree'    => ['Compte créé', 'info'],
        'utilisateur_active'  => ['Compte activé', 'info'],
        'utilisateur_desactive' => ['Compte désactivé', 'info'],
        'mdp_reinitialise'    => ['Mot de passe réinitialisé', 'info'],
        'mdp_change'          => ['Mot de passe modifié', 'info'],
        'parametres_modifies' => ['Paramètres modifiés', 'info'],
    ];

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    public static function libelle($action) {
        return self::ACTIONS[$action][0] ?? $action;
    }

    public static function couleur($action) {
        return self::ACTIONS[$action][1] ?? 'secondary';
    }

    public function enregistrer($utilisateurId, $utilisateurNom, $action, $detail = null) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO journal_activite (utilisateur_id, utilisateur_nom, action, detail, ip)
                VALUES (:uid, :nom, :action, :detail, :ip)
            ");
            $stmt->execute([
                ':uid'    => $utilisateurId,
                ':nom'    => $utilisateurNom,
                ':action' => $action,
                ':detail' => $detail !== null ? mb_substr($detail, 0, 250) : null,
                ':ip'     => $_SERVER['REMOTE_ADDR'] ?? null
            ]);
        } catch (Exception $e) {
            // On n'interrompt jamais l'application à cause du journal
        }
    }

    /** Entrées récentes (pour le tableau de bord). */
    public function recents($n = 8) {
        return $this->db->query("
            SELECT j.*, u.role
            FROM journal_activite j LEFT JOIN utilisateurs u ON u.id = j.utilisateur_id
            ORDER BY j.id DESC LIMIT " . (int)$n)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Liste filtrée et paginée.
     * @param array $f utilisateur (id), du, au, action
     * @return array ['lignes' => [...], 'total' => int]
     */
    public function lister(array $f, $limite = 30, $offset = 0) {
        $where = [];
        $params = [];
        if (!empty($f['utilisateur'])) { $where[] = 'j.utilisateur_id = :uid';     $params[':uid'] = (int)$f['utilisateur']; }
        if (!empty($f['action']))      { $where[] = 'j.action = :action';          $params[':action'] = $f['action']; }
        if (!empty($f['du']))          { $where[] = 'DATE(j.created_at) >= :du';   $params[':du'] = $f['du']; }
        if (!empty($f['au']))          { $where[] = 'DATE(j.created_at) <= :au';   $params[':au'] = $f['au']; }
        $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM journal_activite j $sqlWhere");
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        $limite = max(1, (int)$limite);
        $offset = max(0, (int)$offset);
        $stmt = $this->db->prepare("
            SELECT j.*, u.role
            FROM journal_activite j LEFT JOIN utilisateurs u ON u.id = j.utilisateur_id
            $sqlWhere
            ORDER BY j.id DESC
            LIMIT $limite OFFSET $offset
        ");
        $stmt->execute($params);
        return ['lignes' => $stmt->fetchAll(PDO::FETCH_ASSOC), 'total' => $total];
    }
}
?>
