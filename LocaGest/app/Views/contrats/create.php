<?php
// Variables : $biens, $locataires, $occupations [bien_id => date de fin|null], $old, $erreurs (facultatif)
$erreurs = $erreurs ?? [];
$titrePage = 'Nouveau contrat';
include __DIR__ . '/../partials/debut_page.php';

// Classement des biens : disponibles, occupés (un contrat suivant reste possible), en maintenance
$groupes = ['Disponibles' => [], 'Occupés : contrat suivant possible après la fin du bail en cours' => [], 'Non disponibles' => []];
foreach ($biens as $b) {
    $enMaintenance = mb_stripos((string)$b['statut'], 'maint') !== false;
    $occupe = array_key_exists($b['id'], $occupations);
    $finOccupation = $occupe ? $occupations[$b['id']] : null;
    if ($enMaintenance) {
        $b['_info'] = 'en maintenance';   $b['_off'] = true;  $groupes['Non disponibles'][] = $b;
    } elseif ($occupe && $finOccupation === null) {
        $b['_info'] = 'loué pour une durée indéterminée'; $b['_off'] = true; $groupes['Non disponibles'][] = $b;
    } elseif ($occupe) {
        $b['_info'] = 'loué jusqu\'au ' . Affichage::date($finOccupation); $b['_off'] = false; $b['_fin'] = $finOccupation;
        $groupes['Occupés : contrat suivant possible après la fin du bail en cours'][] = $b;
    } else {
        $b['_info'] = ''; $b['_off'] = false; $groupes['Disponibles'][] = $b;
    }
}
?>

<div class="container mb-5" style="max-width: 860px;">
    <a href="index.php?action=liste_contrats" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Retour aux contrats</a>
    <h2 class="fw-bold mt-2 mb-4"><i class="bi bi-file-earmark-plus me-2"></i>Établir un nouveau contrat de bail</h2>

    <?php if (!empty($erreurs)): ?>
        <div class="alert alert-danger shadow-sm"><strong>Le contrat n'a pas été enregistré :</strong>
            <ul class="mb-0 mt-1 ps-3"><?php foreach ($erreurs as $er): ?><li><?= Affichage::e($er) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <?php if (empty($biens) || empty($locataires)): ?>
        <div class="alert alert-info shadow-sm">
            Pour établir un contrat, il faut au moins un bien et un locataire.
            <?php if (empty($biens)): ?><a href="index.php?action=ajouter_bien" class="alert-link">Ajouter un bien</a>.<?php endif; ?>
            <?php if (empty($locataires)): ?><a href="index.php?action=ajouter_locataire" class="alert-link">Ajouter un locataire</a>.<?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <form action="index.php?action=sauvegarder_contrat" method="POST" autocomplete="off">
                <?= Auth::champCsrf() ?>

                <h5 class="text-primary border-bottom pb-2 mb-3">1. Les parties</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="select_bien">Bien immobilier <span class="text-danger">*</span></label>
                        <select name="bien_id" id="select_bien" class="form-select" required>
                            <option value="">-- Choisir un bien --</option>
                            <?php foreach ($groupes as $libelle => $liste): if (empty($liste)) { continue; } ?>
                                <optgroup label="<?= Affichage::e($libelle) ?>">
                                    <?php foreach ($liste as $b): ?>
                                        <option value="<?= (int)$b['id'] ?>" data-loyer="<?= (float)$b['loyer_mensuel'] ?>" data-fin="<?= Affichage::e($b['_fin'] ?? '') ?>"
                                            <?= $b['_off'] ? 'disabled' : '' ?> <?= (int)$old['bien_id'] === (int)$b['id'] ? 'selected' : '' ?>>
                                            <?= Affichage::e($b['code_bien'] . ' — ' . $b['type']) ?><?= $b['_info'] !== '' ? ' (' . Affichage::e($b['_info']) . ')' : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text" id="aideBien">Le loyer de référence du bien est proposé automatiquement.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="locataire_id">Locataire <span class="text-danger">*</span></label>
                        <select name="locataire_id" id="locataire_id" class="form-select" required>
                            <option value="">-- Choisir un locataire --</option>
                            <?php foreach ($locataires as $l): ?>
                                <option value="<?= (int)$l['id'] ?>" <?= (int)$old['locataire_id'] === (int)$l['id'] ? 'selected' : '' ?>>
                                    <?= Affichage::e($l['nom'] . ' ' . $l['prenom']) ?> (pièce : <?= Affichage::e($l['piece_id']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Nouveau locataire ? <a href="index.php?action=ajouter_locataire">Enregistrez-le d'abord</a>.</div>
                    </div>
                </div>

                <h5 class="text-primary border-bottom pb-2 mb-3">2. Durée du bail</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="date_debut">Date d'entrée (début) <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="date_debut" name="date_debut" value="<?= Affichage::e($old['date_debut']) ?>" required>
                        <div class="form-text">Le 1er loyer est dû 30 jours après l'entrée, puis tous les 30 jours.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="date_fin">Date de fin</label>
                        <input type="date" class="form-control" id="date_fin" name="date_fin" value="<?= Affichage::e($old['date_fin']) ?>">
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            <?php foreach ([6 => '6 mois', 12 => '1 an', 24 => '2 ans'] as $m => $lib): ?>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 duree" data-mois="<?= $m ?>"><?= $lib ?></button>
                            <?php endforeach; ?>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0" id="sansFin">Indéterminée</button>
                        </div>
                    </div>
                </div>

                <h5 class="text-primary border-bottom pb-2 mb-3">3. Conditions financières</h5>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="input_loyer">Loyer mensuel (FCFA) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" name="montant_loyer" id="input_loyer" min="1" step="1" placeholder="Ex : 150000"
                               value="<?= Affichage::e($old['montant_loyer']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="depot_garantie">Dépôt de garantie / caution (FCFA)</label>
                        <input type="number" class="form-control" id="depot_garantie" name="depot_garantie" min="0" step="1" placeholder="0"
                               value="<?= Affichage::e($old['depot_garantie']) ?>">
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            <?php foreach ([1, 2, 3] as $n): ?>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-0 caution" data-mois="<?= $n ?>"><?= $n ?> mois de loyer</button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="index.php?action=liste_contrats" class="btn btn-secondary">Annuler</a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Valider et enregistrer le contrat</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$scriptPage = <<<'JS'
    const selBien = document.getElementById('select_bien');
    const loyer = document.getElementById('input_loyer');
    const debut = document.getElementById('date_debut');
    const fin = document.getElementById('date_fin');

    function iso(d) { d.setMinutes(d.getMinutes() - d.getTimezoneOffset()); return d.toISOString().slice(0, 10); }
    function dateFr(v) { const p = v.split('-'); return p[2] + '/' + p[1] + '/' + p[0]; }

    // Choix du bien : loyer de référence proposé ; bien encore loué : le contrat commence après la fin du bail en cours
    selBien.addEventListener('change', function () {
        const o = selBien.options[selBien.selectedIndex];
        if (o.dataset.loyer) { loyer.value = Math.round(parseFloat(o.dataset.loyer)); }
        const aide = document.getElementById('aideBien');
        if (o.dataset.fin) {
            const lendemain = new Date(o.dataset.fin + 'T00:00:00'); lendemain.setDate(lendemain.getDate() + 1);
            debut.min = iso(lendemain);
            if (debut.value < debut.min) { debut.value = debut.min; }
            aide.textContent = 'Bien loué jusqu\'au ' + dateFr(o.dataset.fin) + ' : le nouveau contrat commence au plus tôt le ' + dateFr(debut.min) + '.';
        } else {
            debut.removeAttribute('min');
            aide.textContent = 'Le loyer de référence du bien est proposé automatiquement.';
        }
    });

    // Raccourcis de durée : la fin est la veille de la date anniversaire
    document.querySelectorAll('.duree').forEach(function (b) {
        b.addEventListener('click', function () {
            if (!debut.value) { return; }
            const d = new Date(debut.value + 'T00:00:00');
            d.setMonth(d.getMonth() + parseInt(b.dataset.mois, 10));
            d.setDate(d.getDate() - 1);
            fin.value = iso(d);
        });
    });
    document.getElementById('sansFin').addEventListener('click', function () { fin.value = ''; });

    // Bien présélectionné depuis sa fiche : on propose aussitôt son loyer
    if (selBien.value && !loyer.value) { selBien.dispatchEvent(new Event('change')); }

    document.querySelectorAll('.caution').forEach(function (b) {
        b.addEventListener('click', function () {
            const l = parseFloat(loyer.value);
            if (!isNaN(l)) { document.getElementById('depot_garantie').value = Math.round(l * parseInt(b.dataset.mois, 10)); }
        });
    });
JS;
include __DIR__ . '/../partials/fin_page.php';
