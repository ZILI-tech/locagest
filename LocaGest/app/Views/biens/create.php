<?php
// Variables : $old, $erreurs, $mode = 'ajout'
$titrePage = 'Ajouter un bien';
include __DIR__ . '/../partials/debut_page.php';
?>
<div class="container mb-5" style="max-width: 820px;">
    <a href="index.php?action=liste_biens" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Retour à la liste des biens</a>
    <h2 class="fw-bold mt-2 mb-4"><i class="bi bi-house-add me-2"></i>Ajouter un nouveau bien</h2>
    <?php include __DIR__ . '/_form.php'; ?>
</div>
<?php include __DIR__ . '/../partials/fin_page.php'; ?>
