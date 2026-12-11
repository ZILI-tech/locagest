<?php
// Variables : $bien (valeurs enregistrées), $old (valeurs du formulaire), $erreurs, $mode = 'modification'
$titrePage = 'Modifier ' . $bien['code_bien'];
include __DIR__ . '/../partials/debut_page.php';
?>
<div class="container mb-5" style="max-width: 820px;">
    <a href="index.php?action=voir_bien&id=<?= (int)$bien['id'] ?>" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Retour à la fiche du bien</a>
    <h2 class="fw-bold mt-2 mb-4"><i class="bi bi-pencil-square me-2"></i>Modifier le bien <?= Affichage::e($bien['code_bien']) ?></h2>
    <?php include __DIR__ . '/_form.php'; ?>
</div>
<?php include __DIR__ . '/../partials/fin_page.php'; ?>
