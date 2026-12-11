<?php
// Variables fournies par ReleveController::modifier() : $releve, $old, $erreurs, $biens
$typesLabels = ['periodique' => 'Périodique', 'entree' => "Entrée d'un locataire", 'sortie' => "Sortie d'un locataire"];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier un relevé - LocaGest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>body { background-color: #f1f5f9; }</style>
</head>
<body>

<?php include __DIR__ . '/../partials/navbar.php'; ?>

<div class="container mb-5" style="max-width: 760px;">
    <a href="index.php?action=historique_releves" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Retour à l'historique des relevés</a>
    <h2 class="fw-bold mt-2 mb-1"><i class="bi bi-pencil-square me-2"></i>Modifier le relevé #<?= (int)$releve['id'] ?></h2>
    <p class="text-muted">Saisi par <strong><?= htmlspecialchars($releve['enregistre_par'] ?? 'inconnu') ?></strong>
        <?php if (!empty($releve['created_at'])): ?>le <?= date('d/m/Y à H:i', strtotime($releve['created_at'])) ?><?php endif; ?>.
        Chaque modification est enregistrée dans le journal d'activité.</p>

    <?php if (!empty($erreurs)): ?>
        <div class="alert alert-danger shadow-sm"><ul class="mb-0 ps-3">
            <?php foreach ($erreurs as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
        </ul><div class="small mt-2">Si vous remplacez une photo, resélectionnez-la : le navigateur ne peut pas la conserver.</div></div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form action="index.php?action=modifier_releve" method="POST" enctype="multipart/form-data">
                <?= Auth::champCsrf() ?>
                <input type="hidden" name="id" value="<?= (int)$releve['id'] ?>">

                <div class="mb-3">
                    <label for="bien_code" class="form-label fw-bold">Bien immobilier</label>
                    <select class="form-select" id="bien_code" name="bien_code" required>
                        <?php foreach ($biens as $bien): ?>
                            <option value="<?= htmlspecialchars($bien['code_bien']) ?>" <?= $old['bien_code'] === $bien['code_bien'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($bien['code_bien']) ?> (<?= htmlspecialchars($bien['statut']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="date_releve" class="form-label fw-bold">Date du relevé</label>
                        <input type="date" class="form-control" id="date_releve" name="date_releve" value="<?= htmlspecialchars($old['date_releve']) ?>" max="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="type_releve" class="form-label fw-bold">Type de relevé</label>
                        <select class="form-select" id="type_releve" name="type_releve">
                            <?php foreach ($typesLabels as $k => $label): ?>
                                <option value="<?= $k ?>" <?= $old['type_releve'] === $k ? 'selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="index_elec" class="form-label fw-bold text-warning"><i class="bi bi-lightning-fill"></i> Index électricité (kWh)</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="index_elec" name="index_elec" value="<?= htmlspecialchars($old['index_elec']) ?>">
                        <div class="form-text">Vider ce champ retire l'électricité de ce relevé.</div>
                        <?php if (!empty($releve['photo_elec'])): ?>
                            <a href="<?= htmlspecialchars($releve['photo_elec']) ?>" target="_blank" class="d-inline-block mt-2">
                                <img src="<?= htmlspecialchars($releve['photo_elec']) ?>" alt="Photo électricité" width="72" height="72" class="rounded border" style="object-fit:cover;"></a>
                            <span class="small text-muted ms-1">photo actuelle</span>
                        <?php else: ?>
                            <div class="small text-danger mt-2"><i class="bi bi-camera-fill"></i> Aucune photo enregistrée</div>
                        <?php endif; ?>
                        <input type="file" class="form-control form-control-sm mt-2" id="photo_elec" name="photo_elec" accept="image/*">
                        <div class="form-text">Facultatif : choisissez un fichier pour remplacer la photo.</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="index_eau" class="form-label fw-bold text-info"><i class="bi bi-droplet-fill"></i> Index eau (m³)</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="index_eau" name="index_eau" value="<?= htmlspecialchars($old['index_eau']) ?>">
                        <div class="form-text">Vider ce champ retire l'eau de ce relevé.</div>
                        <?php if (!empty($releve['photo_eau'])): ?>
                            <a href="<?= htmlspecialchars($releve['photo_eau']) ?>" target="_blank" class="d-inline-block mt-2">
                                <img src="<?= htmlspecialchars($releve['photo_eau']) ?>" alt="Photo eau" width="72" height="72" class="rounded border" style="object-fit:cover;"></a>
                            <span class="small text-muted ms-1">photo actuelle</span>
                        <?php else: ?>
                            <div class="small text-danger mt-2"><i class="bi bi-camera-fill"></i> Aucune photo enregistrée</div>
                        <?php endif; ?>
                        <input type="file" class="form-control form-control-sm mt-2" id="photo_eau" name="photo_eau" accept="image/*">
                        <div class="form-text">Facultatif : choisissez un fichier pour remplacer la photo.</div>
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" id="compteur_remplace" name="compteur_remplace" value="1" <?= !empty($old['compteur_remplace']) ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="compteur_remplace">Compteur remplacé ou remis à zéro (autorise un index inférieur au précédent)</label>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-lg flex-fill"><i class="bi bi-save me-2"></i>Enregistrer les modifications</button>
                    <a href="index.php?action=historique_releves" class="btn btn-outline-secondary btn-lg">Annuler</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Réduit les photos (1600 px max, JPEG) avant l'envoi : évite de dépasser la limite d'upload du serveur
    ['elec', 'eau'].forEach(function (c) {
        const photo = document.getElementById('photo_' + c);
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
            } catch (e) { /* on garde la photo d'origine */ }
        });
    });
</script>
</body>
</html>
