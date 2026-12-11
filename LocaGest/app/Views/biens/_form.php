<?php
// Formulaire commun à l'ajout et à la modification d'un bien.
// Variables : $old (valeurs du formulaire), $erreurs, $mode ('ajout' | 'modification'), $bien (en modification)
$actionForm = ($mode === 'ajout') ? 'index.php?action=ajouter_bien' : 'index.php?action=modifier_bien&id=' . (int)$bien['id'];
$types = Affichage::TYPES_BIEN;
if ($old['type'] !== '' && !in_array($old['type'], $types, true)) {
    $types[] = $old['type']; // type saisi par une ancienne version : on le conserve
}
?>
<?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger shadow-sm"><strong>Le bien n'a pas été enregistré :</strong>
        <ul class="mb-0 mt-1 ps-3"><?php foreach ($erreurs as $er): ?><li><?= Affichage::e($er) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <form action="<?= Affichage::e($actionForm) ?>" method="POST" autocomplete="off">
            <?= Auth::champCsrf() ?>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="code_bien" class="form-label fw-semibold">Code du bien <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="code_bien" name="code_bien" maxlength="50" placeholder="Ex : APP-003"
                           value="<?= Affichage::e($old['code_bien']) ?>" required>
                    <?php if ($mode === 'modification'): ?>
                        <div class="form-text">Si vous changez le code, les relevés de compteurs du bien suivent automatiquement.</div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label for="type" class="form-label fw-semibold">Type de bien <span class="text-danger">*</span></label>
                    <select class="form-select" id="type" name="type" required>
                        <option value="" <?= $old['type'] === '' ? 'selected' : '' ?> disabled>Choisir un type…</option>
                        <?php foreach ($types as $t): ?>
                            <option value="<?= Affichage::e($t) ?>" <?= $old['type'] === $t ? 'selected' : '' ?>><?= Affichage::e($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mb-3">
                <label for="adresse" class="form-label fw-semibold">Adresse complète <span class="text-danger">*</span></label>
                <textarea class="form-control" id="adresse" name="adresse" rows="3" maxlength="255" placeholder="Quartier, rue, repères…" required><?= Affichage::e($old['adresse']) ?></textarea>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label for="loyer_mensuel" class="form-label fw-semibold">Loyer mensuel de référence (FCFA) <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="loyer_mensuel" name="loyer_mensuel" min="0" step="1" placeholder="Ex : 150000"
                           value="<?= Affichage::e(is_numeric($old['loyer_mensuel']) ? (string)(float)$old['loyer_mensuel'] : $old['loyer_mensuel']) ?>" required>
                    <div class="form-text">Proposé par défaut lors de la création d'un contrat.</div>
                </div>
                <div class="col-md-6">
                    <label for="statut" class="form-label fw-semibold">Statut <span class="text-danger">*</span></label>
                    <select class="form-select" id="statut" name="statut" required>
                        <?php foreach (Affichage::STATUTS_BIEN as $st): ?>
                            <option value="<?= Affichage::e($st) ?>" <?= $old['statut'] === $st ? 'selected' : '' ?>><?= Affichage::e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">« Occupé » et « Disponible » suivent ensuite automatiquement les contrats.</div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="<?= $mode === 'ajout' ? 'index.php?action=liste_biens' : 'index.php?action=voir_bien&id=' . (int)$bien['id'] ?>" class="btn btn-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i><?= $mode === 'ajout' ? 'Enregistrer le bien' : 'Enregistrer les modifications' ?></button>
            </div>
        </form>
    </div>
</div>
