<?php
// Valeurs par défaut du formulaire (réaffichées telles quelles après une erreur de validation)
$old = $old ?? [];
$erreurs = $erreurs ?? [];
$valBien   = $old['bien_code'] ?? '';
$valDate   = $old['date_releve'] ?? date('Y-m-d');
$valType   = $old['type_releve'] ?? 'periodique';
$valEau    = $old['index_eau'] ?? '';
$valElec   = $old['index_elec'] ?? '';
$valRempl  = !empty($old['compteur_remplace']);
$typesLabels = ['periodique' => 'Périodique', 'entree' => "Entrée d'un locataire", 'sortie' => "Sortie d'un locataire"];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relevés des compteurs - LocaGest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>body { background-color: #f4f6f9; }</style>
</head>
<body>

<?php include __DIR__ . '/../partials/navbar.php'; ?>

<div class="container mb-5">
    <div class="row">
        <div class="col-lg-8 offset-lg-2">

            <h2 class="fw-bold mb-4"><i class="bi bi-speedometer2 me-2"></i>Relevés des compteurs</h2>

            <?php if (isset($_GET['success']) && $_GET['success'] == 1): ?>
                <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> Le relevé a été enregistré avec succès.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($relevesManquants)): ?>
                <div class="alert alert-warning shadow-sm" role="alert">
                    <strong><i class="bi bi-clock-history me-2"></i>Biens sans relevé récent (plus de <?= CompteurModel::DELAI_RELEVE_JOURS ?> jours) :</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($relevesManquants as $m): ?>
                            <li>
                                <strong><?= htmlspecialchars($m['code_bien']) ?></strong>
                                (<?= htmlspecialchars($m['statut']) ?>) —
                                <?= $m['dernier_releve'] ? 'dernier relevé le ' . date('d/m/Y', strtotime($m['dernier_releve'])) : 'jamais relevé' ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($erreurs)): ?>
                <div class="alert alert-danger shadow-sm" role="alert">
                    <strong><i class="bi bi-exclamation-triangle-fill me-2"></i>Le relevé n'a pas été enregistré :</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($erreurs as $e): ?>
                            <li><?= htmlspecialchars($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="small mt-2">Pensez à sélectionner de nouveau les photos des compteurs : le navigateur ne peut pas les conserver.</div>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-pencil-square me-2"></i>Saisir un nouveau relevé</h5>
                </div>
                <div class="card-body">
                    <form action="index.php?action=save_releve" method="POST" enctype="multipart/form-data">
                        <?= Auth::champCsrf() ?>

                        <div class="mb-3">
                            <label for="bien_code" class="form-label fw-bold">Bien immobilier <span class="text-danger">*</span></label>
                            <select class="form-select" id="bien_code" name="bien_code" required>
                                <option value="">-- Choisir un bien --</option>
                                <?php foreach ($biens as $bien): ?>
                                    <option value="<?= htmlspecialchars($bien['code_bien']) ?>" <?= ($valBien === $bien['code_bien']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($bien['code_bien']) ?> (<?= htmlspecialchars($bien['statut']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="date_releve" class="form-label fw-bold">Date du relevé <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="date_releve" name="date_releve"
                                       value="<?= htmlspecialchars($valDate) ?>" max="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="type_releve" class="form-label fw-bold">Type de relevé</label>
                                <select class="form-select" id="type_releve" name="type_releve">
                                    <?php foreach ($typesLabels as $k => $label): ?>
                                        <option value="<?= $k ?>" <?= ($valType === $k) ? 'selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <p class="text-muted small mb-2">Renseignez au moins un des deux index. Laissez vide le compteur que vous n'avez pas relevé. <strong>Une photo du compteur est obligatoire pour chaque index saisi</strong> (l'index doit y être lisible).</p>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="index_elec" class="form-label fw-bold text-warning"><i class="bi bi-lightning-fill"></i> Index électricité (kWh)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="index_elec" name="index_elec"
                                       value="<?= htmlspecialchars($valElec) ?>" placeholder="Ex: 340.2">
                                <div class="form-text" id="aide_elec"></div>
                                <label for="photo_elec" class="form-label small fw-semibold mt-2 mb-1"><i class="bi bi-camera-fill"></i> Photo du compteur d'électricité</label>
                                <input type="file" class="form-control form-control-sm" id="photo_elec" name="photo_elec" accept="image/*" capture="environment">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="index_eau" class="form-label fw-bold text-info"><i class="bi bi-droplet-fill"></i> Index eau (m³)</label>
                                <input type="number" step="0.01" min="0" class="form-control" id="index_eau" name="index_eau"
                                       value="<?= htmlspecialchars($valEau) ?>" placeholder="Ex: 152.5">
                                <div class="form-text" id="aide_eau"></div>
                                <label for="photo_eau" class="form-label small fw-semibold mt-2 mb-1"><i class="bi bi-camera-fill"></i> Photo du compteur d'eau</label>
                                <input type="file" class="form-control form-control-sm" id="photo_eau" name="photo_eau" accept="image/*" capture="environment">
                            </div>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="compteur_remplace" name="compteur_remplace" value="1" <?= $valRempl ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="compteur_remplace">
                                Compteur remplacé ou remis à zéro (autorise un index inférieur au précédent)
                            </label>
                        </div>

                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-save me-2"></i>Enregistrer le relevé</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <span class="fw-bold"><i class="bi bi-clock-history me-2"></i>Derniers relevés</span>
                    <?php if (Auth::estProprietaire()): ?>
                        <a href="index.php?action=historique_releves" class="btn btn-sm btn-outline-primary">Voir tout l'historique <i class="bi bi-arrow-right"></i></a>
                    <?php endif; ?>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Date</th><th>Bien</th><th>Type</th><th class="text-end">Élec (kWh)</th><th class="text-end">Eau (m³)</th><th class="text-center">Photos</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($historique)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-3">Aucun relevé enregistré.</td></tr>
                            <?php else: foreach ($historique as $h): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($h['date_releve'])) ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($h['bien_code']) ?></td>
                                    <td><?= htmlspecialchars($typesLabels[$h['type_releve'] ?? 'periodique'] ?? '') ?></td>
                                    <td class="text-end"><?= $h['index_elec'] !== null ? htmlspecialchars($h['index_elec']) : '<span class="text-muted">—</span>' ?></td>
                                    <td class="text-end"><?= $h['index_eau'] !== null ? htmlspecialchars($h['index_eau']) : '<span class="text-muted">—</span>' ?></td>
                                    <td class="text-center text-nowrap">
                                        <?php if (!empty($h['photo_elec'])): ?>
                                            <a href="<?= htmlspecialchars($h['photo_elec']) ?>" target="_blank" rel="noopener" class="text-warning me-2" title="Photo compteur électricité"><i class="bi bi-camera-fill"></i><i class="bi bi-lightning-fill"></i></a>
                                        <?php endif; ?>
                                        <?php if (!empty($h['photo_eau'])): ?>
                                            <a href="<?= htmlspecialchars($h['photo_eau']) ?>" target="_blank" rel="noopener" class="text-info" title="Photo compteur eau"><i class="bi bi-camera-fill"></i><i class="bi bi-droplet-fill"></i></a>
                                        <?php endif; ?>
                                        <?php if (Auth::estProprietaire() && empty($h['photo_elec']) && empty($h['photo_eau'])): ?>
                                            <span class="badge text-bg-secondary" title="Relevé sans preuve photo">sans photo</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Aide à la saisie : affiche le dernier index connu du bien sélectionné
    const derniersIndex = <?= json_encode($derniersIndex ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    function formatDate(iso) {
        if (!iso) return '';
        const p = iso.split('-');
        return p[2] + '/' + p[1] + '/' + p[0];
    }
    function majAide() {
        const d = derniersIndex[document.getElementById('bien_code').value];
        ['elec', 'eau'].forEach(function (c) {
            const el = document.getElementById('aide_' + c);
            if (d && d[c] !== null) {
                el.textContent = 'Dernier index : ' + d[c] + ' (le ' + formatDate(d['date_' + c]) + ')';
            } else {
                el.textContent = d ? 'Aucun relevé précédent pour ce compteur.' : '';
            }
        });
    }
    document.getElementById('bien_code').addEventListener('change', majAide);
    majAide();

    // La photo devient obligatoire dès qu'un index est saisi pour ce compteur
    ['elec', 'eau'].forEach(function (c) {
        const idx = document.getElementById('index_' + c);
        const photo = document.getElementById('photo_' + c);
        const maj = function () { photo.required = idx.value.trim() !== ''; };
        idx.addEventListener('input', maj);
        maj();

        // Réduit la photo (1600 px max, JPEG) avant l'envoi : évite de dépasser la limite d'upload du serveur
        photo.addEventListener('change', async function () {
            const f = photo.files[0];
            if (!f || !f.type.startsWith('image/')) return;
            try {
                const bmp = await createImageBitmap(f);
                const ratio = Math.min(1, 1600 / Math.max(bmp.width, bmp.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(bmp.width * ratio);
                canvas.height = Math.round(bmp.height * ratio);
                canvas.getContext('2d').drawImage(bmp, 0, 0, canvas.width, canvas.height);
                const blob = await new Promise(function (r) { canvas.toBlob(r, 'image/jpeg', 0.8); });
                if (!blob) return;
                const dt = new DataTransfer();
                dt.items.add(new File([blob], 'compteur_' + c + '.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
                photo.files = dt.files;
            } catch (e) { /* en cas d'échec on envoie la photo d'origine */ }
        });
    });
</script>
</body>
</html>
