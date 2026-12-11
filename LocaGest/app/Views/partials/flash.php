<?php
// Message « flash » (succès, information ou erreur) déposé par Auth::flash() avant une redirection.
// Le contrôleur peut l'avoir déjà lu dans $flash ; sinon on le lit ici (il n'est affiché qu'une fois).
if (!isset($flash)) {
    $flash = Auth::lireFlash();
}
if (!empty($flash)):
    $__flashClasse = ['success' => 'success', 'info' => 'info', 'warning' => 'warning'][$flash['type']] ?? 'danger';
    $__flashIcone = ['success' => 'check-circle-fill', 'info' => 'info-circle-fill', 'warning' => 'exclamation-triangle-fill'][$flash['type']] ?? 'exclamation-octagon-fill';
?>
    <div class="alert alert-<?= $__flashClasse ?> alert-dismissible fade show shadow-sm" role="alert">
        <i class="bi bi-<?= $__flashIcone ?> me-2"></i><?= htmlspecialchars($flash['texte']) ?>
        <?php if (!empty($flash['lien'])): ?>
            <a href="<?= htmlspecialchars($flash['lien']) ?>" class="btn btn-sm btn-<?= $__flashClasse ?> ms-2"><?= htmlspecialchars($flash['libelle_lien']) ?> <i class="bi bi-arrow-right"></i></a>
        <?php endif; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
    </div>
<?php endif; ?>
