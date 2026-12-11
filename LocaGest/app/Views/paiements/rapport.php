<?php
// Variables : $nbMois, $mois (PaiementModel::getRapportMensuel), $totaux, $taux, $impayes, $totalImpayes,
//             $encaisseAnnee, $suiviDepuis
$titrePage = 'Rapport financier';
$stylePage = '
    .kpi-val { font-size: 1.5rem; font-weight: 700; line-height: 1.15; color: #191919; }
    .chart-box { position: relative; height: 300px; }
';
include __DIR__ . '/../partials/debut_page.php';

$moisFr = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
$libelleMois = function ($ym) use ($moisFr) { return $moisFr[(int)substr($ym, 5, 2) - 1] . ' ' . substr($ym, 0, 4); };
$nbLocatairesImpayes = count(array_unique(array_column($impayes, 'locataire_id')));
?>

<div class="container-xxl px-3 px-lg-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="fw-bold mb-1"><i class="bi bi-graph-up-arrow me-2"></i>Rapport financier des loyers</h2>
            <p class="text-muted mb-0">Ce qui était attendu, ce qui a été réglé et ce qui est réellement entré en caisse, mois par mois.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <div class="btn-group" role="group" aria-label="Période">
                <?php foreach ([6, 12, 24] as $n): ?>
                    <a href="index.php?action=rapport_loyers&mois=<?= $n ?>" class="btn btn-sm <?= $nbMois === $n ? 'btn-primary' : 'btn-outline-primary' ?>"><?= $n ?> mois</a>
                <?php endforeach; ?>
            </div>
            <a href="index.php?action=loyers" class="btn btn-sm btn-outline-secondary"><i class="bi bi-cash-coin me-1"></i>Suivi des loyers</a>
            <a href="index.php?action=paiements" class="btn btn-sm btn-outline-secondary"><i class="bi bi-journal-text me-1"></i>Historique</a>
        </div>
    </div>

    <!-- Indicateurs -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="panel p-3 h-100">
                <div class="text-muted small fw-semibold">Encaissé sur <?= (int)$nbMois ?> mois</div>
                <div class="kpi-val"><?= Affichage::fcfa($totaux['encaisse']) ?></div>
                <div class="small text-muted mt-1">dont <?= date('Y') ?> : <?= Affichage::fcfa($encaisseAnnee) ?></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="panel p-3 h-100">
                <div class="text-muted small fw-semibold">Loyers attendus</div>
                <div class="kpi-val"><?= Affichage::fcfa($totaux['attendu']) ?></div>
                <div class="small text-muted mt-1"><?= (int)$totaux['nb_attendu'] ?> échéance(s) sur la période</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="panel p-3 h-100">
                <div class="text-muted small fw-semibold">Taux de recouvrement</div>
                <div class="kpi-val"><?= $taux === null ? '—' : str_replace('.', ',', (string)$taux) . ' %' ?></div>
                <div class="small text-muted mt-1"><?= (int)$totaux['nb_regle'] ?> échéance(s) réglée(s) sur <?= (int)$totaux['nb_attendu'] ?></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="panel p-3 h-100" style="<?= $totalImpayes > 0 ? 'border-left: 5px solid #dc3c3d;' : '' ?>">
                <div class="text-muted small fw-semibold"><?php if ($totalImpayes > 0): ?><i class="bi bi-exclamation-octagon-fill text-danger me-1"></i><?php endif; ?>Impayés à ce jour</div>
                <div class="kpi-val"><?= Affichage::fcfa($totalImpayes) ?></div>
                <div class="small text-muted mt-1"><?= $totalImpayes > 0 ? $nbLocatairesImpayes . ' locataire(s) concerné(s)' : 'Aucun loyer en attente' ?></div>
            </div>
        </div>
    </div>

    <!-- Graphique : attendu / encaissé -->
    <div class="panel p-3 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-2">
            <div class="fw-bold">Loyers attendus et encaissés par mois (FCFA)</div>
            <div class="small text-muted">Un loyer payé en retard est encaissé le mois de son paiement.</div>
        </div>
        <div class="chart-box"><canvas id="chartRapport" aria-label="Loyers attendus et encaissés par mois, détaillés dans le tableau ci-dessous" role="img"></canvas></div>
    </div>

    <!-- Tableau mensuel (vue détaillée du graphique) -->
    <div class="panel mb-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Mois</th>
                        <th class="text-end">Échéances attendues</th>
                        <th class="text-end">Montant attendu</th>
                        <th class="text-end">Échéances réglées</th>
                        <th class="text-end">Recouvrement</th>
                        <th class="text-end pe-3">Encaissé dans le mois</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach (array_reverse($mois) as $m):
                    $t = $m['nb_attendu'] > 0 ? round($m['nb_regle'] / $m['nb_attendu'] * 100) : null; ?>
                    <tr>
                        <td class="ps-3 fw-semibold text-nowrap"><?= Affichage::e(ucfirst($libelleMois($m['mois']))) ?></td>
                        <td class="text-end"><?= (int)$m['nb_attendu'] ?></td>
                        <td class="text-end text-nowrap"><?= Affichage::fcfa($m['attendu']) ?></td>
                        <td class="text-end"><?= (int)$m['nb_regle'] ?></td>
                        <td class="text-end">
                            <?php if ($t === null): ?><span class="text-muted">—</span>
                            <?php else: ?>
                                <span class="<?= $t < 100 ? 'text-danger fw-semibold' : 'text-success' ?>"><?= $t ?> %</span>
                                <?php if ($t < 100): ?><i class="bi bi-exclamation-circle text-danger ms-1" title="<?= (int)($m['nb_attendu'] - $m['nb_regle']) ?> échéance(s) de ce mois encore impayée(s)"></i><?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="text-end pe-3 text-nowrap fw-semibold"><?= Affichage::fcfa($m['encaisse']) ?>
                            <span class="small text-muted fw-normal">(<?= (int)$m['nb_encaisse'] ?>)</span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td class="ps-3">Total</td>
                        <td class="text-end"><?= (int)$totaux['nb_attendu'] ?></td>
                        <td class="text-end text-nowrap"><?= Affichage::fcfa($totaux['attendu']) ?></td>
                        <td class="text-end"><?= (int)$totaux['nb_regle'] ?></td>
                        <td class="text-end"><?= $taux === null ? '—' : str_replace('.', ',', (string)$taux) . ' %' ?></td>
                        <td class="text-end pe-3 text-nowrap"><?= Affichage::fcfa($totaux['encaisse']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="small text-muted px-3 py-2">Les échéances antérieures au début du suivi des loyers (<?= Affichage::date($suiviDepuis) ?>) ne sont pas comptées.</div>
    </div>

    <!-- Impayés -->
    <div class="panel" id="impayes">
        <div class="p-3 pb-2 d-flex justify-content-between align-items-center">
            <div class="fw-bold"><i class="bi bi-person-exclamation me-2 text-danger"></i>Impayés par locataire</div>
            <?php if ($totalImpayes > 0): ?><span class="small text-muted">Total : <strong class="text-danger"><?= Affichage::fcfa($totalImpayes) ?></strong></span><?php endif; ?>
        </div>
        <?php if (empty($impayes)): ?>
            <div class="text-muted small px-3 pb-3"><i class="bi bi-check-circle-fill text-success me-1"></i>Tous les loyers échus sont réglés.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th class="ps-3">Locataire</th><th>Bien</th><th class="text-end">Échéances impayées</th><th>Plus ancienne</th><th>État</th><th class="text-end">Montant dû</th><th class="text-end pe-3"></th></tr></thead>
                    <tbody>
                    <?php foreach ($impayes as $s): ?>
                        <tr>
                            <td class="ps-3 fw-semibold"><a class="text-decoration-none" href="index.php?action=voir_locataire&id=<?= (int)$s['locataire_id'] ?>"><?= Affichage::e(trim($s['locataire_prenom'] . ' ' . $s['locataire_nom'])) ?></a></td>
                            <td><a class="badge bg-dark text-decoration-none" href="index.php?action=voir_bien&id=<?= (int)$s['bien_id'] ?>"><?= Affichage::e($s['code_bien']) ?></a></td>
                            <td class="text-end"><?= (int)$s['nb_echus'] ?></td>
                            <td class="text-nowrap"><?= Affichage::date($s['prochaine_echeance']) ?></td>
                            <td><?= Affichage::badgeEtat($s) ?></td>
                            <td class="text-end text-nowrap fw-bold"><?= Affichage::fcfa($s['montant_du']) ?></td>
                            <td class="text-end pe-3 text-nowrap">
                                <?php if (in_array($s['etat'], ['du', 'retard'], true)): ?>
                                    <form method="POST" action="index.php?action=alerter_gerant" class="d-inline">
                                        <?= Auth::champCsrf() ?>
                                        <input type="hidden" name="contrat_id" value="<?= (int)$s['contrat_id'] ?>">
                                        <input type="hidden" name="retour" value="rapport">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-bell me-1"></i><?= $s['derniere_alerte'] ? 'Relancer' : 'Alerter le gérant' ?></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<?php
$donnees = [
    'mois'     => array_map(function ($m) use ($libelleMois) { return $libelleMois($m['mois']); }, $mois),
    'attendu'  => array_map(function ($m) { return round($m['attendu']); }, $mois),
    'encaisse' => array_map(function ($m) { return round($m['encaisse']); }, $mois),
];
$scriptPage = 'const donnees = ' . json_encode($donnees, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ";\n" . <<<'JS'
    if (typeof Chart !== 'undefined') {
        const fcfa = function (v) { return new Intl.NumberFormat('fr-FR').format(v) + ' FCFA'; };
        const compact = function (v) { return v >= 1e6 ? (v / 1e6).toLocaleString('fr-FR') + ' M' : (v >= 1e3 ? (v / 1e3).toLocaleString('fr-FR') + ' k' : v); };
        const barre = { borderRadius: { topLeft: 4, topRight: 4 }, borderSkipped: 'bottom', maxBarThickness: 24, barPercentage: 0.85, categoryPercentage: 0.7 };
        new Chart(document.getElementById('chartRapport'), {
            type: 'bar',
            data: {
                labels: donnees.mois,
                datasets: [
                    Object.assign({ label: 'Loyers attendus', data: donnees.attendu, backgroundColor: '#257de0' }, barre),
                    Object.assign({ label: 'Encaissé', data: donnees.encaisse, backgroundColor: '#f47230' }, barre)
                ]
            },
            options: {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top', align: 'start', labels: { usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 10, color: '#191919' } },
                    tooltip: { callbacks: { label: function (c) { return ' ' + c.dataset.label + ' : ' + fcfa(c.parsed.y); } } }
                },
                scales: {
                    y: { beginAtZero: true, border: { display: false }, grid: { color: '#eef1f6' }, ticks: { color: '#666666', callback: compact } },
                    x: { grid: { display: false }, ticks: { color: '#666666' } }
                }
            }
        });
    }
JS;
include __DIR__ . '/../partials/fin_page.php';
