<?php
// Variables : $old, $erreurs, $mode = 'ajout'
$titrePage = 'Nouveau locataire';
include __DIR__ . '/../partials/debut_page.php';
?>
<div class="container mb-5" style="max-width: 820px;">
    <a href="index.php?action=liste_locataires" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Retour à la liste des locataires</a>
    <h2 class="fw-bold mt-2 mb-4"><i class="bi bi-person-plus me-2"></i>Nouveau locataire</h2>
    <?php include __DIR__ . '/_form.php'; ?>
</div>
<?php include __DIR__ . '/../partials/fin_page.php'; ?>
