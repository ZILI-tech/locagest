<?php

/**
 * Messages internes : le propriétaire alerte le gérant (ex. loyer impayé).
 * Les notifications sont affichées dans l'application (pastille "Messages" + tableau de bord).
 */
class NotificationModel {
    private $db;

    public function __construct($pdo) {
        $this->db = $pdo;
    }

    public function creer($roleDestinataire, $type, $titre, $message, $contratId, $echeance, $lien, $creePar) {
        $stmt = $this->db->prepare("
            INSERT INTO notifications_locagest (destinataire_role, type, titre, message, contrat_id, echeance, lien, cree_par)
            VALUES (:role, :type, :titre, :message, :contrat, :echeance, :lien, :par)
        ");
        $stmt->execute([
            ':role' => $roleDestinataire, ':type' => $type,
            ':titre' => mb_substr($titre, 0, 150), ':message' => mb_substr($message, 0, 500),
            ':contrat' => $contratId, ':echeance' => $echeance, ':lien' => $lien, ':par' => $creePar
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function compterNonLues($role) {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM notifications_locagest WHERE destinataire_role = :r AND lu = 0");
        $stmt->execute([':r' => $role]);
        return (int)$stmt->fetchColumn();
    }

    public function nonLues($role, $n = 5) {
        $stmt = $this->db->prepare("
            SELECT * FROM notifications_locagest WHERE destinataire_role = :r AND lu = 0
            ORDER BY id DESC LIMIT " . (int)$n);
        $stmt->execute([':r' => $role]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Liste complète des notifications destinées à un rôle (les plus récentes d'abord). */
    public function lister($role, $limite = 100) {
        $stmt = $this->db->prepare("
            SELECT * FROM notifications_locagest WHERE destinataire_role = :r
            ORDER BY id DESC LIMIT " . (int)$limite);
        $stmt->execute([':r' => $role]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function marquerLue($id, $role, $nomLecteur) {
        $stmt = $this->db->prepare("
            UPDATE notifications_locagest SET lu = 1, lu_par = :nom, lu_le = :quand
            WHERE id = :id AND destinataire_role = :r AND lu = 0
        ");
        $stmt->execute([':nom' => $nomLecteur, ':quand' => date('Y-m-d H:i:s'), ':id' => $id, ':r' => $role]);
        return $stmt->rowCount();
    }

    public function toutMarquerLu($role, $nomLecteur) {
        $stmt = $this->db->prepare("
            UPDATE notifications_locagest SET lu = 1, lu_par = :nom, lu_le = :quand
            WHERE destinataire_role = :r AND lu = 0
        ");
        $stmt->execute([':nom' => $nomLecteur, ':quand' => date('Y-m-d H:i:s'), ':r' => $role]);
        return $stmt->rowCount();
    }

    /** Quand le loyer est encaissé, les alertes qui le concernaient sont closes automatiquement. */
    public function marquerLuesPourEcheance($contratId, $echeance, $nom) {
        $stmt = $this->db->prepare("
            UPDATE notifications_locagest SET lu = 1, lu_par = :nom, lu_le = :quand
            WHERE contrat_id = :c AND echeance = :e AND lu = 0
        ");
        $stmt->execute([':nom' => $nom . ' (paiement enregistré)', ':quand' => date('Y-m-d H:i:s'), ':c' => $contratId, ':e' => $echeance]);
    }
}
?>
