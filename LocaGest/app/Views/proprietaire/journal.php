<?php
// Variables fournies par ProprietaireController::journal() :
// $lignes, $total, $page, $totalPages, $filtres, $filtresActifs, $utilisateurs

$baseUrl = 'index.php?' . http_build_query(array_merge(['action' => 'journal'], $filtresActifs));
$debut = max(1, $page - 2);
$fin   = min($totalPages, $page + 2);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal d'activité - LocaGest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>body { background-color: #f1f5f9; }</style>
</head>
<body>

<?php include __DIR__ . '/../partials/navbar.php'; ?>

<div class="container-xxl px-3 px-lg-4 mb-5">
    <div class="mb-3">
        <h2 class="fw-bold mb-1"><i class="bi bi-activity me-2"></i>Journal d'activité</h2>
        <p class="text-muted mb-0">Qui a fait quoi, quand, et depuis quelle adresse IP. Ce journal ne peut pas être modifié depuis l'application.</p>
    </div>

    <!-- Filtres -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <form method="GET" action="index.php" class="row g-2 align-items-end">
                <input type="hidden" name="action" value="journal">
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-bold mb-1" for="f_u">Utilisateur</label>
                    <select class="form-select form-select-sm" id="f_u" name="utilisateur">
                        <option value="0">Tous</option>
                        <?php foreach ($utilisateurs as $u): ?>
                            <option value="<?= (int)$u['id'] ?>" <?= (int)$filtres['utilisateur'] === (int)$u['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['nom']) ?> (<?= Auth::libelleRole($u['role']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-bold mb-1" for="f_a">Type d'événement</label>
                    <select class="form-select form-select-sm" id="f_a" name="action_type">
                        <option value="">Tous</option>
                        <?php foreach (JournalModel::ACTIONS as $code => $def): ?>
                            <option value="<?= $code ?>" <?= $filtres['action'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($def[0]) ?></option>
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
                <div class="col-12 col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary flex-fill"><i class="bi bi-funnel me-1"></i>Filtrer</button>
                    <a href="index.php?action=journal" class="btn btn-sm btn-outline-secondary" title="Réinitialiser">✕</a>
                </div>
            </form>
        </div>
    </div>

    <div class="d-flex justify-content-between small text-muted mb-2">
        <span><strong><?= (int)$total ?></strong> événement(s)</span>
        <span>Page <?= (int)$page ?> / <?= (int)$totalPages ?></span>
    </div>

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th class="ps-3">Date et heure</th><th>Utilisateur</th><th>Événement</th><th>Détail</th><th class="pe-3">Adresse IP</th></tr>
                </thead>
                <tbody>
                <?php if (empty($lignes)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Aucun événement ne correspond à ces critères.</td></tr>
                <?php else: foreach ($lignes as $j): ?>
                    <tr>
                        <td class="ps-3 text-nowrap small"><?= date('d/m/Y H:i', strtotime($j['created_at'])) ?></td>
                        <td class="small">
                            <?= $j['utilisateur_nom'] !== null ? htmlspecialchars($j['utilisateur_nom']) : '<span class="text-muted">Inconnu</span>' ?>
                            <?php if (!empty($j['role'])): ?>
                                <span class="badge text-bg-<?= $j['role'] === Auth::ROLE_PROPRIO ? 'primary' : 'secondary' ?> ms-1"><?= Auth::libelleRole($j['role']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge text-bg-<?= JournalModel::couleur($j['action']) ?>"><?= htmlspecialchars(JournalModel::libelle($j['action'])) ?></span></td>
                        <td class="small text-muted"><?= htmlspecialchars($j['detail'] ?? '') ?></td>
                        <td class="pe-3 small text-muted"><?= htmlspecialchars($j['ip'] ?? '') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="mt-3" aria-label="Pagination du journal">
            <ul class="pagination justify-content-center mb-0">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= htmlspecialchars($baseUrl . '&page=' . max(1, $page - 1)) ?>">Précédent</a></li>
                <?php if ($debut > 1): ?>
                    <li class="page-item"><a class="page-link" href="<?= htmlspecialchars($baseUrl . '&page=1') ?>">1</a></li>
                    <?php if ($debut > 2): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
                <?php endif; ?>
                <?php for ($p = $debut; $p <= $fin; $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="<?= htmlspecialchars($baseUrl . '&page=' . $p) ?>"><?= $p ?></a></li>
                <?php endfor; ?>
                <?php if ($fin < $totalPages): ?>
                    <?php if ($fin < $totalPages - 1): ?><li class="page-item disabled"><span class="page-link">…</span></li><?php endif; ?>
                    <li class="page-item"><a class="page-link" href="<?= htmlspecialchars($baseUrl . '&page=' . $totalPages) ?>"><?= (int)$totalPages ?></a></li>
                <?php endif; ?>
                <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>"><a class="page-link" href="<?= htmlspecialchars($baseUrl . '&page=' . min($totalPages, $page + 1)) ?>">Suivant</a></li>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
