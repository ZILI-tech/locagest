<?php
// Variables : $valeurs (['nom', 'representant', 'adresse', 'telephone', 'ville']), $erreurs
$titrePage = 'Paramètres';
include __DIR__ . '/../partials/debut_page.php';
$champs = [
    'agence_nom'          => ['nom', 'text', "Ex : Résidence Les Palmiers, ou votre nom"],
    'agence_representant' => ['representant', 'text', 'Ex : TCHAKALA Zyaratou'],
    'agence_adresse'      => ['adresse', 'text', 'Quartier, rue, BP…'],
    'agence_telephone'    => ['telephone', 'tel', 'Ex : +228 90 00 00 00'],
    'agence_ville'        => ['ville', 'text', 'Ex : Lomé'],
];
?>

<div class="container mb-5" style="max-width: 980px;">
    <h2 class="fw-bold mb-1"><i class="bi bi-gear me-2"></i>Paramètres</h2>
    <p class="text-muted">Ces coordonnées sont imprimées sur les contrats de bail, les contrats de résiliation et les reçus de loyer.</p>

    <?php include __DIR__ . '/../partials/flash.php'; ?>
    <?php if (!empty($erreurs)): ?>
        <div class="alert alert-danger shadow-sm"><ul class="mb-0 ps-3"><?php foreach ($erreurs as $er): ?><li><?= Affichage::e($er) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">Le bailleur</h5>
                    <form method="POST" action="index.php?action=parametres" autocomplete="off">
                        <?= Auth::champCsrf() ?>
                        <?php foreach ($champs as $cle => $c): $def = ReglageModel::AGENCE[$cle]; ?>
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="<?= $cle ?>"><?= Affichage::e($def[0]) ?>
                                    <?php if (in_array($cle, ['agence_nom', 'agence_ville'], true)): ?><span class="text-danger">*</span><?php endif; ?></label>
                                <input type="<?= $c[1] ?>" class="form-control apercu" id="<?= $cle ?>" name="<?= $cle ?>" maxlength="<?= (int)$def[2] ?>"
                                       data-cible="<?= $c[0] ?>" placeholder="<?= Affichage::e($c[2]) ?>" value="<?= Affichage::e($valeurs[$c[0]]) ?>"
                                       <?= in_array($cle, ['agence_nom', 'agence_ville'], true) ? 'required' : '' ?>>
                            </div>
                        <?php endforeach; ?>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Enregistrer</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4" style="font-family: 'Times New Roman', Times, serif;">
                    <div class="section-label mb-3" style="font-family: system-ui, sans-serif;">Aperçu sur les documents</div>
                    <strong>Le Bailleur (ou son représentant) :</strong> <span data-apercu="nom"></span><br>
                    <span data-ligne="adresse">Adresse : <span data-apercu="adresse"></span><br></span>
                    <span data-ligne="telephone">Téléphone : <span data-apercu="telephone"></span><br></span>
                    <span data-ligne="representant">Représenté par : <strong data-apercu="representant"></strong><br></span>
                    <div class="mt-3">Fait à <span data-apercu="ville"></span>, le <?= date('d/m/Y') ?>.</div>
                    <div class="text-end mt-3"><strong>Le Bailleur / Gérant</strong><br><span data-apercu="signataire"></span></div>
                </div>
            </div>
            <div class="small text-muted mt-2">Les contrats déjà imprimés ne changent pas ; une nouvelle impression reprend ces coordonnées.</div>
        </div>
    </div>
</div>

<?php
$scriptPage = <<<'JS'
    function majApercu() {
        const v = {};
        document.querySelectorAll('.apercu').forEach(function (i) { v[i.dataset.cible] = i.value.trim(); });
        v.signataire = v.representant || v.nom;
        document.querySelectorAll('[data-apercu]').forEach(function (el) { el.textContent = v[el.dataset.apercu] || ''; });
        document.querySelectorAll('[data-ligne]').forEach(function (el) { el.style.display = v[el.dataset.ligne] ? '' : 'none'; });
    }
    document.querySelectorAll('.apercu').forEach(function (i) { i.addEventListener('input', majApercu); });
    majApercu();
JS;
include __DIR__ . '/../partials/fin_page.php';
