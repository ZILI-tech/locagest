<?php
// Variables fournies par ReleveController::historique() :
// $lignes, $total, $page, $totalPages, $parPage, $filtres, $filtresActifs, $biens, $aDateSaisie, $typesLabels

$baseUrl   = 'index.php?' . http_build_query(array_merge(['action' => 'historique_releves'], $filtresActifs));
$exportUrl = 'index.php?' . http_build_query(array_merge(['action' => 'export_releves'], $filtresActifs));
$nb = function ($v, $dec = 2) { return number_format((float)$v, $dec, ',', ' '); };

// Affiche la cellule d'un compteur : index, consommation, alertes, photo
$cellule = function ($d, $unite) use ($nb) {
    if ($d === null) {
        echo '<span class="text-muted">—</span>';
        return;
    }
    echo '<div class="fw-bold">' . $nb($d['index']) . ' <span class="small fw-normal text-muted">' . $unite . '</span></div>';

    if ($d['delta'] === null) {
        echo '<div class="small text-muted">Premier relevé</div>';
    } elseif ($d['remplace']) {
        echo '<div class="small"><span class="badge text-bg-info">Index en baisse / compteur remplacé</span></div>';
    } else {
        $cls = $d['suspect'] ? 'text-danger fw-semibold' : 'text-muted';
        echo '<div class="small ' . $cls . '">+' . $nb($d['delta']) . ' ' . $unite . ' en ' . (int)$d['jours'] . ' j (' . $nb($d['par_jour']) . '/j)</div>';
        if ($d['suspect']) {
            echo '<div class="small"><span class="badge text-bg-danger">Conso. suspecte (sans contrat)</span></div>';
        }
    }

    if ($d['photo']) {
        $src = htmlspecialchars($d['photo']);
        echo '<a href="' . $src . '" data-photo="' . $src . '" class="photo-link d-inline-block mt-1">'
           . '<img src="' . $src . '" alt="Photo du compteur" loading="lazy" width="56" height="56" '
           . 'class="rounded border" style="object-fit:cover;"></a>';
    } else {
        echo '<div class="mt-1"><span class="badge text-bg-danger"><i class="bi bi-camera-fill"></i> Sans photo</span></div>';
    }
};

// Liens de pagination (fenêtre de pages autour de la page courante)
$debut = max(1, $page - 2);
$fin   = min($totalPages, $page + 2);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique des relevés - LocaGest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>body { background-color: #f4f6f9; }</style>
</head>
<body>

<?php include __DIR__ . '/../partials/navbar.php'; ?>

<div class="container-fluid px-4 mb-5">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h2 class="fw-bold mb-0"><i class="bi bi-journal-text me-2"></i>Historique des relevés</h2>
        <div class="d-flex gap-2">
            <a href="<?= htmlspecialchars($exportUrl) ?>" class="btn btn-outline-success"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Exporter en CSV</a>
            <a href="index.php?action=releves" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nouveau relevé</a>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show shadow-sm" role="alert">
            <?= htmlspecialchars($flash['texte']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    <?php endif; ?>

    <!-- Filtres -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <form method="GET" action="index.php" class="row g-2 align-items-end">
                <input type="hidden" name="action" value="historique_releves">

                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold mb-1" for="f_bien">Bien</label>
                    <select class="form-select form-select-sm" id="f_bien" name="bien">
                        <option value="">Tous</option>
                        <?php foreach ($biens as $code): ?>
                            <option value="<?= htmlspecialchars($code) ?>" <?= $filtres['bien'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($code) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold mb-1" for="f_compteur">Compteur</label>
                    <select class="form-select form-select-sm" id="f_compteur" name="compteur">
                        <option value="">Les deux</option>
                        <option value="elec" <?= $filtres['compteur'] === 'elec' ? 'selected' : '' ?>>Électricité</option>
                        <option value="eau"  <?= $filtres['compteur'] === 'eau'  ? 'selected' : '' ?>>Eau</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold mb-1" for="f_type">Type</label>
                    <select class="form-select form-select-sm" id="f_type" name="type">
                        <option value="">Tous</option>
                        <?php foreach ($typesLabels as $k => $label): ?>
                            <option value="<?= $k ?>" <?= $filtres['type'] === $k ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold mb-1" for="f_du">Du</label>
                    <input type="date" class="form-control form-control-sm" id="f_du" name="du" value="<?= htmlspecialchars($filtres['du']) ?>">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold mb-1" for="f_au">Au</label>
                    <input type="date" class="form-control form-control-sm" id="f_au" name="au" value="<?= htmlspecialchars($filtres['au']) ?>">
                </div>
                <div class="col-6 col-md-2">
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" id="f_sp" name="sans_photo" value="1" <?= $filtres['sans_photo'] ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="f_sp">Sans photo uniquement</label>
                    </div>
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" id="f_ad" name="antidate" value="1" <?= !empty($filtres['antidate']) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="f_ad">Antidatés uniquement</label>
                    </div>
                    <div class="d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-primary flex-fill"><i class="bi bi-funnel me-1"></i>Filtrer</button>
                        <a href="index.php?action=historique_releves" class="btn btn-sm btn-outline-secondary" title="Réinitialiser">✕</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 small text-muted">
        <span><strong><?= (int)$total ?></strong> relevé(s) trouvé(s). Les lignes en jaune comportent un point à vérifier.</span>
        <span>Page <?= (int)$page ?> / <?= (int)$totalPages ?></span>
    </div>

    <!-- Tableau -->
    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-top mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date du relevé</th>
                        <?php if ($aDateSaisie): ?><th>Saisi le</th><?php endif; ?>
                        <th>Bien</th>
                        <th>Type</th>
                        <th><i class="bi bi-lightning-fill text-warning"></i> Électricité</th>
                        <th><i class="bi bi-droplet-fill text-info"></i> Eau</th>
                        <th>Alertes</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($lignes)): ?>
                        <tr><td colspan="<?= $aDateSaisie ? 8 : 7 ?>" class="text-center text-muted py-4">Aucun relevé ne correspond à ces critères.</td></tr>
                    <?php else: foreach ($lignes as $r): ?>
                        <tr class="<?= $r['a_probleme'] ? 'table-warning' : '' ?>">
                            <td class="text-nowrap fw-semibold"><?= date('d/m/Y', strtotime($r['date_releve'])) ?></td>
                            <?php if ($aDateSaisie): ?>
                                <td class="text-nowrap small text-muted"><?= !empty($r['created_at']) ? date('d/m/Y H:i', strtotime($r['created_at'])) : '—' ?></td>
                            <?php endif; ?>
                            <td class="fw-semibold"><?= htmlspecialchars($r['bien_code']) ?></td>
                            <td class="small"><?= htmlspecialchars($typesLabels[$r['type_releve'] ?? 'periodique'] ?? '') ?></td>
                            <td><?php $cellule($r['elec'], 'kWh'); ?></td>
                            <td><?php $cellule($r['eau'], 'm³'); ?></td>
                            <td class="small">
                                <?php if ($r['antidate_jours'] !== null): ?>
                                    <span class="badge text-bg-warning" title="Relevé saisi bien après la date indiquée">Antidaté (+<?= (int)$r['antidate_jours'] ?> j)</span>
                                <?php elseif (!$r['a_probleme']): ?>
                                    <span class="text-success"><i class="bi bi-check-circle"></i> RAS</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-3 text-nowrap">
                                <a href="index.php?action=modifier_releve&id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary" title="Modifier ce relevé">
                                    <i class="bi bi-pencil"></i></a>
                                <button type="button" class="btn btn-sm btn-outline-danger" title="Supprimer ce relevé" data-bs-toggle="modal" data-bs-target="#modalSupprimerReleve"
                                        data-id="<?= (int)$r['id'] ?>" data-bien="<?= htmlspecialchars($r['bien_code']) ?>" data-date="<?= date('d/m/Y', strtotime($r['date_releve'])) ?>">
                                    <i class="bi bi-trash"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <nav class="mt-3" aria-label="Pagination des relevés">
            <ul class="pagination justify-content-center mb-0">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars($baseUrl . '&page=' . max(1, $page - 1)) ?>">Précédent</a>
                </li>
                <?php if ($debut > 1): ?>
                    <li class="page-item"><a class="page-link" href="<?= htmlspecialchars($baseUrl . '&page=1') ?>">1</a></li>
                    <?php if ($debut > 2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
                <?php endif; ?>
                <?php for ($p = $debut; $p <= $fin; $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="<?= htmlspecialchars($baseUrl . '&page=' . $p) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
                <?php if ($fin < $totalPages): ?>
                    <?php if ($fin < $totalPages - 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
                    <li class="page-item"><a class="page-link" href="<?= htmlspecialchars($baseUrl . '&page=' . $totalPages) ?>"><?= (int)$totalPages ?></a></li>
                <?php endif; ?>
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                    <a class="page-link" href="<?= htmlspecialchars($baseUrl . '&page=' . min($totalPages, $page + 1)) ?>">Suivant</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<!-- Suppression d'un relevé -->
<div class="modal fade" id="modalSupprimerReleve" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="index.php?action=supprimer_releve" class="modal-content">
            <?= Auth::champCsrf() ?>
            <input type="hidden" name="id" id="supprimerReleveId" value="">
            <div class="modal-header">
                <h5 class="modal-title text-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i>Supprimer ce relevé ?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                Relevé du <strong id="supprimerReleveDate"></strong> pour le bien <strong id="supprimerReleveBien"></strong>.
                <p class="small text-muted mt-2 mb-0">Le relevé et ses photos seront définitivement supprimés. L'action est tracée dans le journal d'activité.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-danger">Supprimer définitivement</button>
            </div>
        </form>
    </div>
</div>

<!-- Agrandissement des photos -->
<div class="modal fade" id="photoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title">Photo du compteur</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body text-center p-2">
                <img id="photoModalImg" src="" alt="Photo du compteur" class="img-fluid rounded">
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Remplit la fenêtre de suppression avec le relevé choisi
    document.getElementById('modalSupprimerReleve').addEventListener('show.bs.modal', function (e) {
        document.getElementById('supprimerReleveId').value = e.relatedTarget.dataset.id;
        document.getElementById('supprimerReleveBien').textContent = e.relatedTarget.dataset.bien;
        document.getElementById('supprimerReleveDate').textContent = e.relatedTarget.dataset.date;
    });

    // Clic sur une miniature : ouvre la photo en grand (sans JS, le lien ouvre l'image seule)
    const modalEl = document.getElementById('photoModal');
    const modal = new bootstrap.Modal(modalEl);
    document.querySelectorAll('.photo-link').forEach(function (a) {
        a.addEventListener('click', function (e) {
            e.preventDefault();
            document.getElementById('photoModalImg').src = a.dataset.photo;
            modal.show();
        });
    });
</script>
</body>
</html>
