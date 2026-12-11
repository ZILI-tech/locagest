<?php
require_once __DIR__ . '/../../Helpers/Affichage.php';
// Variables : $lignes, $compteurs, $etatFiltre, $suiviDepuis, $encaisseMois, $flash
$proprio = Auth::estProprietaire();
$totalContrats = array_sum($compteurs);
$onglets = [
    ''        => ['Tous', $totalContrats, 'secondary'],
    'retard'  => ['En retard (3 j+)', $compteurs['retard'], 'danger'],
    'du'      => ['À encaisser', $compteurs['du'], 'warning'],
    'bientot' => ['Dans 3 jours', $compteurs['bientot'], 'info'],
    'a_jour'  => ['À jour', $compteurs['a_jour'], 'success'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suivi des loyers - LocaGest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>body { background-color: #f1f5f9; }</style>
</head>
<body>

<?php include __DIR__ . '/../partials/navbar.php'; ?>

<div class="container-xxl px-3 px-lg-4 mb-5">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="fw-bold mb-1"><i class="bi bi-cash-coin me-2"></i>Suivi des loyers</h2>
            <p class="text-muted mb-0">Le mois doit s'écouler avant le paiement : le loyer est dû <?= PaiementModel::PERIODE_JOURS ?> jours après l'entrée du locataire, puis tous les <?= PaiementModel::PERIODE_JOURS ?> jours. Un paiement enregistré génère un reçu et avance l'échéance de <?= PaiementModel::PERIODE_JOURS ?> jours.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="index.php?action=paiements" class="btn btn-outline-primary"><i class="bi bi-journal-text me-1"></i>Historique des paiements</a>
            <?php if ($proprio): ?>
                <a href="index.php?action=rapport_loyers" class="btn btn-outline-success"><i class="bi bi-graph-up-arrow me-1"></i>Rapport financier</a>
                <a href="index.php?action=notifications" class="btn btn-outline-secondary"><i class="bi bi-send me-1"></i>Alertes envoyées</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <?php $cls = ['success' => 'success', 'info' => 'info'][$flash['type']] ?? 'danger'; ?>
        <div class="alert alert-<?= $cls ?> alert-dismissible fade show shadow-sm" role="alert">
            <?= htmlspecialchars($flash['texte']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    <?php endif; ?>

    <!-- Filtres par état -->
    <div class="d-flex flex-wrap gap-2 mb-3">
        <?php foreach ($onglets as $cle => $o): ?>
            <a href="index.php?action=loyers<?= $cle !== '' ? '&etat=' . $cle : '' ?>"
               class="btn btn-sm <?= $etatFiltre === $cle ? 'btn-' . $o[2] : 'btn-outline-' . $o[2] ?>">
                <?= htmlspecialchars($o[0]) ?> <span class="badge text-bg-light ms-1"><?= (int)$o[1] ?></span>
            </a>
        <?php endforeach; ?>
        <span class="ms-auto small text-muted align-self-center">
            Encaissé ce mois : <strong><?= Affichage::fcfa($encaisseMois['somme']) ?></strong> (<?= (int)$encaisseMois['n'] ?> paiement<?= $encaisseMois['n'] > 1 ? 's' : '' ?>)
        </span>
    </div>

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Bien</th><th>Locataire</th><th class="text-end">Loyer</th>
                        <th>Dernier paiement</th><th>Prochaine échéance</th><th>État</th><th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($lignes)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">
                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>Aucun contrat à suivre pour ce filtre.</td></tr>
                <?php else: foreach ($lignes as $s): ?>
                    <tr class="<?= $s['etat'] === 'retard' ? 'table-danger' : ($s['etat'] === 'du' ? 'table-warning' : '') ?>">
                        <td class="ps-3 fw-bold"><?= htmlspecialchars($s['code_bien']) ?></td>
                        <td><?= htmlspecialchars(trim($s['locataire_prenom'] . ' ' . $s['locataire_nom'])) ?></td>
                        <td class="text-end text-nowrap"><?= Affichage::fcfa($s['montant_loyer']) ?></td>
                        <td class="small">
                            <?php if ($s['dernier_paiement']): $d = $s['dernier_paiement']; ?>
                                <div class="fw-semibold"><?= Affichage::date($d['date_paiement']) ?></div>
                                <a href="index.php?action=imprimer_recu&id=<?= (int)$d['id'] ?>" target="_blank" class="text-muted text-decoration-none">
                                    <?= htmlspecialchars($d['numero_recu']) ?> · échéance du <?= Affichage::date($d['echeance']) ?></a>
                            <?php else: ?>
                                <span class="text-muted">Aucun paiement enregistré</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap fw-semibold"><?= Affichage::date($s['prochaine_echeance']) ?></td>
                        <td>
                            <?= Affichage::badgeEtat($s) ?>
                            <?php if ($s['nb_echus'] > 1): ?>
                                <div class="small text-danger mt-1"><?= (int)$s['nb_echus'] ?> échéances impayées · <?= Affichage::fcfa($s['montant_du']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end pe-3 text-nowrap">
                            <a href="index.php?action=nouveau_paiement&contrat_id=<?= (int)$s['contrat_id'] ?>" class="btn btn-sm btn-primary">
                                <i class="bi bi-cash me-1"></i>Encaisser</a>
                            <a href="index.php?action=paiements&contrat=<?= (int)$s['contrat_id'] ?>" class="btn btn-sm btn-outline-secondary" title="Historique de ce contrat"><i class="bi bi-clock-history"></i></a>
                            <?php if ($proprio && in_array($s['etat'], ['du', 'retard'], true)): ?>
                                <form method="POST" action="index.php?action=alerter_gerant" class="d-inline">
                                    <?= Auth::champCsrf() ?>
                                    <input type="hidden" name="contrat_id" value="<?= (int)$s['contrat_id'] ?>">
                                    <input type="hidden" name="retour" value="loyers">
                                    <button type="submit" class="btn btn-sm btn-outline-danger"
                                            title="<?= $s['derniere_alerte'] ? 'Dernière alerte le ' . date('d/m/Y H:i', strtotime($s['derniere_alerte'])) : 'Envoyer une alerte au gérant' ?>">
                                        <i class="bi bi-bell me-1"></i><?= $s['derniere_alerte'] ? 'Relancer' : 'Alerter le gérant' ?></button>
                                </form>
                                <?php if ($s['derniere_alerte']): ?>
                                    <div class="small text-muted mt-1">Alerté le <?= date('d/m H:i', strtotime($s['derniere_alerte'])) ?></div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($proprio): ?>
        <details class="mt-3">
            <summary class="small text-muted" style="cursor:pointer;">Paramètre : date de départ du suivi</summary>
            <form method="POST" action="index.php?action=reglage_suivi" class="card card-body shadow-sm border-0 mt-2 d-flex flex-row flex-wrap gap-2 align-items-end">
                <?= Auth::champCsrf() ?>
                <div>
                    <label class="form-label small fw-semibold mb-1" for="suivi_depuis">Suivre les loyers à partir du</label>
                    <input type="date" class="form-control form-control-sm" id="suivi_depuis" name="suivi_depuis" value="<?= htmlspecialchars($suiviDepuis) ?>" required>
                </div>
                <button type="submit" class="btn btn-sm btn-outline-primary">Enregistrer</button>
                <div class="small text-muted w-100">
                    Les échéances antérieures à cette date ne sont ni exigées ni signalées (aucun paiement n'a été enregistré avant la mise en service).
                    Reculez la date pour saisir l'historique de paiements passés.
                </div>
            </form>
        </details>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
