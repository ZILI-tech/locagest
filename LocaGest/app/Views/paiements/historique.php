<?php
require_once __DIR__ . '/../../Helpers/Affichage.php';
// Variables : $lignes, $total, $somme, $page, $totalPages, $filtres, $filtresActifs, $biens, $flash
$proprio = Auth::estProprietaire();
$baseUrl   = 'index.php?' . http_build_query(array_merge(['action' => 'paiements'], $filtresActifs));
$exportUrl = 'index.php?' . http_build_query(array_merge(['action' => 'export_paiements'], $filtresActifs));
$debut = max(1, $page - 2);
$fin   = min($totalPages, $page + 2);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique des paiements - LocaGest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>body { background-color: #f1f5f9; }</style>
</head>
<body>

<?php include __DIR__ . '/../partials/navbar.php'; ?>

<div class="container-xxl px-3 px-lg-4 mb-5">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="fw-bold mb-1"><i class="bi bi-journal-text me-2"></i>Historique des paiements</h2>
            <p class="text-muted mb-0">Tous les loyers encaissés : qui a payé, pour quel bien, quand, combien, et par qui c'est enregistré.</p>
        </div>
        <div class="d-flex gap-2">
            <?php if ($proprio): ?>
                <a href="<?= htmlspecialchars($exportUrl) ?>" class="btn btn-outline-success"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Exporter en CSV</a>
            <?php endif; ?>
            <a href="index.php?action=loyers" class="btn btn-primary"><i class="bi bi-cash-coin me-1"></i>Suivi des loyers</a>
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
                <input type="hidden" name="action" value="paiements">
                <?php if ($filtres['contrat']): ?><input type="hidden" name="contrat" value="<?= (int)$filtres['contrat'] ?>"><?php endif; ?>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-bold mb-1" for="f_bien">Bien</label>
                    <select class="form-select form-select-sm" id="f_bien" name="bien">
                        <option value="">Tous</option>
                        <?php foreach ($biens as $code): ?>
                            <option value="<?= htmlspecialchars($code) ?>" <?= $filtres['bien'] === $code ? 'selected' : '' ?>><?= htmlspecialchars($code) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold mb-1" for="f_du">Payé du</label>
                    <input type="date" class="form-control form-control-sm" id="f_du" name="du" value="<?= htmlspecialchars($filtres['du']) ?>">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-bold mb-1" for="f_au">Au</label>
                    <input type="date" class="form-control form-control-sm" id="f_au" name="au" value="<?= htmlspecialchars($filtres['au']) ?>">
                </div>
                <?php if ($proprio): ?>
                    <div class="col-6 col-md-3">
                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" id="f_ecart" name="ecart" value="1" <?= $filtres['ecart'] ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="f_ecart">Montant ≠ loyer uniquement</label>
                        </div>
                        <select class="form-select form-select-sm" name="annule" aria-label="Paiements annulés">
                            <option value="non" <?= $filtres['annule'] === 'non' ? 'selected' : '' ?>>Paiements valides</option>
                            <option value="oui" <?= $filtres['annule'] === 'oui' ? 'selected' : '' ?>>Valides + annulés</option>
                            <option value="seulement" <?= $filtres['annule'] === 'seulement' ? 'selected' : '' ?>>Annulés uniquement</option>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-12 col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary flex-fill"><i class="bi bi-funnel me-1"></i>Filtrer</button>
                    <a href="index.php?action=paiements" class="btn btn-sm btn-outline-secondary" title="Réinitialiser">✕</a>
                </div>
            </form>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between small text-muted mb-2">
        <span><strong><?= (int)$total ?></strong> paiement(s) · total encaissé : <strong class="text-success"><?= Affichage::fcfa($somme) ?></strong></span>
        <span>Page <?= (int)$page ?> / <?= (int)$totalPages ?></span>
    </div>

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Payé le</th><th>Bien</th><th>Locataire</th><th>Période couverte</th>
                        <th class="text-end">Montant</th><th>Mode</th><th>N° reçu</th><th>Enregistré par</th>
                        <?php if ($proprio): ?><th class="pe-3">Contrôle</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($lignes)): ?>
                    <tr><td colspan="<?= $proprio ? 9 : 8 ?>" class="text-center text-muted py-5">Aucun paiement ne correspond à ces critères.</td></tr>
                <?php else: foreach ($lignes as $r): ?>
                    <tr class="<?= $r['annule'] ? 'table-secondary' : (($proprio && ($r['ecart'] || $r['saisi_apres'] > 3)) ? 'table-warning' : '') ?>">
                        <td class="ps-3 text-nowrap fw-semibold <?= $r['annule'] ? 'text-decoration-line-through' : '' ?>"><?= Affichage::date($r['date_paiement']) ?></td>
                        <td class="fw-bold"><?= htmlspecialchars($r['code_bien']) ?></td>
                        <td><?= htmlspecialchars(trim($r['locataire_prenom'] . ' ' . $r['locataire_nom'])) ?></td>
                        <td class="small text-nowrap">du <?= Affichage::date($r['periode_debut']) ?><br>au <?= Affichage::date($r['periode_fin']) ?></td>
                        <td class="text-end text-nowrap fw-semibold <?= $r['annule'] ? 'text-decoration-line-through text-muted' : '' ?>"><?= Affichage::fcfa($r['montant']) ?></td>
                        <td class="small"><?= htmlspecialchars($r['mode_paiement']) ?><?= $r['reference'] ? '<div class="text-muted">' . htmlspecialchars($r['reference']) . '</div>' : '' ?></td>
                        <td class="small text-nowrap">
                            <a href="index.php?action=imprimer_recu&id=<?= (int)$r['id'] ?>" target="_blank" class="text-decoration-none"><?= htmlspecialchars($r['numero_recu']) ?></a>
                        </td>
                        <td class="small"><?= htmlspecialchars($r['enregistre_par'] ?? '') ?>
                            <div class="text-muted"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></div></td>
                        <?php if ($proprio): ?>
                            <td class="pe-3 small">
                                <?php if ($r['annule']): ?>
                                    <span class="badge text-bg-secondary">Annulé</span>
                                    <div class="text-muted" title="Annulé par <?= htmlspecialchars($r['annule_par'] ?? '') ?>"><?= htmlspecialchars($r['motif_annulation'] ?? '') ?></div>
                                <?php else: ?>
                                    <?php if ($r['ecart']): ?>
                                        <span class="badge text-bg-warning" title="Loyer attendu : <?= Affichage::fcfa($r['loyer_attendu']) ?>">Montant ≠ loyer</span>
                                    <?php endif; ?>
                                    <?php if ($r['saisi_apres'] > 3): ?>
                                        <span class="badge text-bg-warning">Saisi +<?= (int)$r['saisi_apres'] ?> j après</span>
                                    <?php endif; ?>
                                    <?php if (!$r['ecart'] && $r['saisi_apres'] <= 3): ?><span class="text-success"><i class="bi bi-check-circle-fill"></i> RAS</span><?php endif; ?>
                                    <div><button type="button" class="btn btn-link btn-sm text-danger p-0" data-bs-toggle="modal" data-bs-target="#modalAnnuler"
                                                 data-id="<?= (int)$r['id'] ?>" data-recu="<?= htmlspecialchars($r['numero_recu']) ?>">Annuler</button></div>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="mt-3" aria-label="Pagination des paiements">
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

<?php if ($proprio): ?>
<!-- Annulation d'un paiement -->
<div class="modal fade" id="modalAnnuler" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="index.php?action=annuler_paiement" class="modal-content">
            <?= Auth::champCsrf() ?>
            <input type="hidden" name="id" id="annulerId" value="">
            <div class="modal-header">
                <h5 class="modal-title">Annuler le paiement <span id="annulerRecu" class="fw-bold"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">L'échéance correspondante redevient « à payer ». Le reçu reste consultable, marqué ANNULÉ. Cette action est tracée dans le journal.</p>
                <label class="form-label small fw-semibold" for="motif">Motif de l'annulation <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="motif" name="motif" minlength="5" maxlength="255" required placeholder="Ex : erreur de saisie du montant">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Fermer</button>
                <button type="submit" class="btn btn-danger">Annuler ce paiement</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($proprio): ?>
<script>
    document.getElementById('modalAnnuler').addEventListener('show.bs.modal', function (e) {
        document.getElementById('annulerId').value = e.relatedTarget.dataset.id;
        document.getElementById('annulerRecu').textContent = e.relatedTarget.dataset.recu;
        document.getElementById('motif').value = '';
    });
</script>
<?php endif; ?>
</body>
</html>
