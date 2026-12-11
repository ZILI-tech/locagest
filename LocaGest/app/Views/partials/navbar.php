<?php
// Navigation partagée : les liens affichés dépendent du rôle (propriétaire / gérant)
$__navAction = $_GET['action'] ?? 'dashboard';
$__navGroupes = [
    'dashboard'  => ['dashboard'],
    'biens'      => ['liste_biens', 'voir_bien', 'ajouter_bien', 'modifier_bien'],
    'locataires' => ['liste_locataires', 'voir_locataire', 'ajouter_locataire', 'modifier_locataire'],
    'contrats'   => ['liste_contrats', 'ajouter_contrat', 'sauvegarder_contrat', 'prolonger_contrat', 'resilier_contrat', 'imprimer_contrat', 'imprimer_resiliation'],
    'loyers'     => ['loyers', 'nouveau_paiement', 'enregistrer_paiement', 'imprimer_recu', 'paiements', 'export_paiements', 'annuler_paiement', 'alerter_gerant', 'reglage_suivi', 'rapport_loyers'],
    'messages'   => ['notifications', 'notification_lue'],
    'releves'    => ['releves', 'save_releve', 'historique_releves', 'export_releves', 'modifier_releve', 'supprimer_releve'],
    'journal'    => ['journal'],
    'acces'      => ['utilisateurs', 'creer_utilisateur', 'modifier_utilisateur'],
    'parametres' => ['parametres'],
];
$__navActif = function ($g) use ($__navGroupes, $__navAction) {
    return in_array($__navAction, $__navGroupes[$g], true) ? ' active fw-semibold' : '';
};
$__navProprio = Auth::estProprietaire();
$__navNbLoyers = (int)(Auth::$badges['loyers'] ?? 0);
$__navNbMessages = (int)(Auth::$badges['notifications'] ?? 0);
?>
<nav class="navbar navbar-expand-xl navbar-dark bg-dark mb-4 shadow-sm">
    <div class="container-fluid px-3 px-lg-4">
        <a class="navbar-brand fw-bold" href="index.php?action=dashboard"><i class="bi bi-building-gear me-2"></i>LocaGest</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link<?= $__navActif('dashboard') ?>" href="index.php?action=dashboard">Tableau de bord</a></li>
                <li class="nav-item"><a class="nav-link<?= $__navActif('biens') ?>" href="index.php?action=liste_biens">Biens immobiliers</a></li>
                <li class="nav-item"><a class="nav-link<?= $__navActif('locataires') ?>" href="index.php?action=liste_locataires">Locataires</a></li>
                <li class="nav-item"><a class="nav-link<?= $__navActif('contrats') ?>" href="index.php?action=liste_contrats">Contrats</a></li>
                <li class="nav-item"><a class="nav-link<?= $__navActif('loyers') ?>" href="index.php?action=loyers">Loyers<?php if ($__navNbLoyers > 0): ?><span class="badge rounded-pill text-bg-<?= $__navProprio ? 'danger' : 'warning' ?> ms-1"><?= $__navNbLoyers ?></span><?php endif; ?></a></li>
                <?php if ($__navProprio): ?>
                    <li class="nav-item"><a class="nav-link<?= $__navActif('releves') ?>" href="index.php?action=historique_releves">Relevés</a></li>
                    <li class="nav-item"><a class="nav-link<?= $__navActif('journal') ?>" href="index.php?action=journal">Journal</a></li>
                    <li class="nav-item"><a class="nav-link<?= $__navActif('acces') ?>" href="index.php?action=utilisateurs">Accès</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link<?= $__navActif('releves') ?>" href="index.php?action=releves">Saisir un relevé</a></li>
                    <li class="nav-item"><a class="nav-link<?= $__navActif('messages') ?>" href="index.php?action=notifications">Messages<?php if ($__navNbMessages > 0): ?><span class="badge rounded-pill text-bg-danger ms-1"><?= $__navNbMessages ?></span><?php endif; ?></a></li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2 mt-2 mt-xl-0">
                <?php if ($__navProprio): ?>
                    <a class="btn btn-sm <?= $__navActif('parametres') !== '' ? 'btn-light' : 'btn-outline-light' ?>" href="index.php?action=parametres" title="Paramètres (coordonnées du bailleur sur les documents)"><i class="bi bi-gear"></i></a>
                <?php endif; ?>
                <a class="text-decoration-none text-white-50 small" href="index.php?action=mon_compte" title="Mon compte">
                    <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars(Auth::nom()) ?>
                    <span class="badge text-bg-<?= $__navProprio ? 'primary' : 'secondary' ?> ms-1"><?= Auth::libelleRole(Auth::role()) ?></span>
                </a>
                <form method="POST" action="index.php?action=logout" class="d-inline m-0">
                    <?= Auth::champCsrf() ?>
                    <button type="submit" class="btn btn-sm btn-outline-light">Déconnexion</button>
                </form>
            </div>
        </div>
    </div>
</nav>
