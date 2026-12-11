<?php
// Variables : $locataire (valeurs enregistrées), $old (valeurs du formulaire), $erreurs, $mode = 'modification'
$titrePage = 'Modifier ' . $locataire['nom'];
include __DIR__ . '/../partials/debut_page.php';
?>
<div class="container mb-5" style="max-width: 820px;">
    <a href="index.php?action=voir_locataire&id=<?= (int)$locataire['id'] ?>" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Retour à la fiche du locataire</a>
    <h2 class="fw-bold mt-2 mb-4"><i class="bi bi-pencil-square me-2"></i>Modifier : <?= Affichage::e($locataire['nom'] . ' ' . $locataire['prenom']) ?></h2>
    <?php include __DIR__ . '/_form.php'; ?>
</div>
<?php include __DIR__ . '/../partials/fin_page.php'; ?>
