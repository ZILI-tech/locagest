<?php
// Formulaire commun à l'ajout et à la modification d'un locataire.
// Variables : $old, $erreurs, $mode ('ajout' | 'modification'), $locataire (en modification)
$actionForm = ($mode === 'ajout') ? 'index.php?action=ajouter_locataire' : 'index.php?action=modifier_locataire&id=' . (int)$locataire['id'];
?>
<?php if (!empty($erreurs)): ?>
    <div class="alert alert-danger shadow-sm"><strong>Le locataire n'a pas été enregistré :</strong>
        <ul class="mb-0 mt-1 ps-3"><?php foreach ($erreurs as $er): ?><li><?= Affichage::e($er) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <form action="<?= Affichage::e($actionForm) ?>" method="POST" autocomplete="off">
            <?= Auth::champCsrf() ?>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="nom">Nom <span class="text-danger">*</span></label>
                    <input type="text" class="form-control text-uppercase" id="nom" name="nom" maxlength="100" placeholder="Ex : DOSSEH"
                           value="<?= Affichage::e($old['nom']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="prenom">Prénom(s) <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="prenom" name="prenom" maxlength="100" placeholder="Ex : Koffi"
                           value="<?= Affichage::e($old['prenom']) ?>" required>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="telephone">Téléphone <span class="text-danger">*</span></label>
                    <input type="tel" class="form-control" id="telephone" name="telephone" maxlength="30" placeholder="Ex : +228 90 00 00 00"
                           value="<?= Affichage::e($old['telephone']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="email">Adresse email <span class="text-muted fw-normal">(facultatif)</span></label>
                    <input type="email" class="form-control" id="email" name="email" maxlength="150" placeholder="Ex : koffi@email.com"
                           value="<?= Affichage::e($old['email']) ?>">
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold" for="piece_id">Numéro de pièce d'identité (CNI / passeport) <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="piece_id" name="piece_id" maxlength="60" value="<?= Affichage::e($old['piece_id']) ?>" required>
                <div class="form-text">Ce numéro figure sur le contrat de bail et le contrat de résiliation.</div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="<?= $mode === 'ajout' ? 'index.php?action=liste_locataires' : 'index.php?action=voir_locataire&id=' . (int)$locataire['id'] ?>" class="btn btn-secondary">Annuler</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i><?= $mode === 'ajout' ? 'Enregistrer le locataire' : 'Enregistrer les modifications' ?></button>
            </div>
        </form>
    </div>
</div>
