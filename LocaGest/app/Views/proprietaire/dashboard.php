<?php
// Variables fournies par ProprietaireController::dashboard() :
// $stats, $alertesFraudes, $relevesManquants, $sansPhoto, $antidates, $echeances, $nbVigilance,
// $sante, $parMois, $activite, $derniereSaisie, $gerants, $periode30, $flash

require_once __DIR__ . '/../../Helpers/Affichage.php';
$joursFr = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
$moisFr  = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$moisCourts = ['janv', 'févr', 'mars', 'avr', 'mai', 'juin', 'juil', 'août', 'sept', 'oct', 'nov', 'déc'];
$dateLongue = $joursFr[(int)date('w')] . ' ' . date('j') . ' ' . $moisFr[(int)date('n') - 1] . ' ' . date('Y');

$fcfa = function ($v) { return number_format((float)$v, 0, ',', ' ') . ' FCFA'; };
$depuis = function ($datetime) {
    $d = time() - strtotime($datetime);
    if ($d < 60)    return "à l'instant";
    if ($d < 3600)  return 'il y a ' . floor($d / 60) . ' min';
    if ($d < 86400) return 'il y a ' . floor($d / 3600) . ' h';
    return 'il y a ' . floor($d / 86400) . ' j';
};
$badgeStatut = function ($statut) {
    $s = mb_strtolower((string)$statut);
    if (mb_strpos($s, 'occup') !== false) return 'success';
    if (mb_strpos($s, 'maint') !== false) return 'warning';
    return 'info';
};

// Les 5 tuiles du centre de contrôle
$tuiles = [
    ['titre' => 'Occupation non déclarée', 'nb' => count($alertesFraudes), 'niveau' => 'danger', 'icone' => 'shield-exclamation',
     'sous' => 'bien(s) avec consommation suspecte', 'ok' => 'Aucune consommation suspecte', 'lien' => '#detail-alertes'],
    ['titre' => 'Loyers impayés', 'nb' => count($loyersRetard), 'niveau' => 'danger', 'icone' => 'cash-coin',
     'sous' => 'loyer(s) en retard de ' . PaiementModel::ALERTE_APRES_JOURS . ' j ou plus', 'ok' => 'Tous les loyers sont à jour', 'lien' => '#loyers-retard'],
    ['titre' => 'Relevés en retard', 'nb' => count($relevesManquants), 'niveau' => 'warning', 'icone' => 'clock-history',
     'sous' => 'bien(s) sans relevé depuis ' . CompteurModel::DELAI_RELEVE_JOURS . ' j', 'ok' => 'Tous les biens sont à jour', 'lien' => '#detail-alertes'],
    ['titre' => 'Relevés sans photo', 'nb' => $sansPhoto, 'niveau' => 'danger', 'icone' => 'camera',
     'sous' => 'sur les 30 derniers jours', 'ok' => 'Tous les relevés ont une preuve photo',
     'lien' => 'index.php?action=historique_releves&sans_photo=1&du=' . $periode30],
    ['titre' => 'Relevés antidatés', 'nb' => $antidates, 'niveau' => 'warning', 'icone' => 'calendar-x',
     'sous' => 'saisis > ' . CompteurModel::ANTIDATE_JOURS . ' j après leur date', 'ok' => 'Aucun relevé antidaté',
     'lien' => 'index.php?action=historique_releves&antidate=1&du=' . $periode30],
    ['titre' => 'Échéances de contrat', 'nb' => count($echeances), 'niveau' => 'info', 'icone' => 'calendar-event', 'info' => true,
     'sous' => 'dans les 30 prochains jours', 'ok' => 'Aucune échéance proche', 'lien' => '#echeances'],
];

$nbSuspects = count($alertesFraudes);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord propriétaire - LocaGest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f1f5f9; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }

        /* En-tête */
        .hero { background: linear-gradient(120deg, #0f172a 0%, #1e3a8a 60%, #2563eb 100%); color: #fff; border-radius: 20px; }
        .hero .btn-hero { background: rgba(255,255,255,.12); color: #fff; border: 1px solid rgba(255,255,255,.25); }
        .hero .btn-hero:hover { background: rgba(255,255,255,.22); color: #fff; }
        .pill { display: inline-flex; align-items: center; gap: .5rem; padding: .55rem 1.1rem; border-radius: 999px; font-weight: 600; }
        .pill-ok  { background: rgba(34,197,94,.2);  color: #bbf7d0; border: 1px solid rgba(34,197,94,.55); }
        .pill-bad { background: rgba(248,113,113,.2); color: #fecaca; border: 1px solid rgba(248,113,113,.6); }

        /* Tuiles du centre de contrôle */
        .tile { display: block; height: 100%; text-decoration: none; color: inherit; background: #fff; border-radius: 16px; padding: 18px;
                border: 1px solid #e8edf4; border-top: 4px solid var(--c); box-shadow: 0 2px 10px rgba(15,23,42,.05); transition: transform .2s, box-shadow .2s; }
        .tile:hover { transform: translateY(-3px); box-shadow: 0 12px 26px rgba(15,23,42,.12); color: inherit; }
        .tile-ok      { --c: #16a34a; --bg: #dcfce7; }
        .tile-danger  { --c: #dc2626; --bg: #fee2e2; }
        .tile-warning { --c: #d97706; --bg: #fef3c7; }
        .tile-info    { --c: #2563eb; --bg: #dbeafe; }
        .tile-neutral { --c: #94a3b8; --bg: #f1f5f9; }
        .tile-icon { width: 42px; height: 42px; border-radius: 12px; background: var(--bg); color: var(--c);
                     display: flex; align-items: center; justify-content: center; font-size: 1.25rem; }
        .tile-nb { font-size: 2.1rem; font-weight: 700; line-height: 1; color: var(--c); }
        .tile-titre { font-weight: 600; font-size: .92rem; }
        .tile-sous { font-size: .78rem; color: #64748b; }

        /* Cartes */
        .panel { background: #fff; border: 1px solid #e8edf4; border-radius: 16px; box-shadow: 0 2px 10px rgba(15,23,42,.05); }
        .panel-title { font-weight: 700; font-size: 1rem; }
        .kpi-icon { width: 46px; height: 46px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; }
        .kpi-val { font-size: 1.6rem; font-weight: 700; line-height: 1.1; }
        .chart-box { position: relative; height: 220px; }
        .feed-dot { width: 10px; height: 10px; border-radius: 50%; margin-top: 6px; flex: 0 0 10px; }
        .table > :not(caption) > * > * { padding-top: .7rem; padding-bottom: .7rem; }
        .section-label { font-size: .72rem; letter-spacing: .08em; text-transform: uppercase; color: #64748b; font-weight: 700; }
    </style>
</head>
<body>

<?php include __DIR__ . '/../partials/navbar.php'; ?>

<div class="container-xxl px-3 px-lg-4 mb-5">

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'info' ? 'info' : 'danger') ?> alert-dismissible fade show shadow-sm" role="alert">
            <?= htmlspecialchars($flash['texte']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    <?php endif; ?>

    <!-- ============ EN-TÊTE ============ -->
    <div class="hero p-4 p-lg-5 mb-4 shadow">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <div class="text-white-50 small text-uppercase fw-semibold mb-1"><?= htmlspecialchars($dateLongue) ?></div>
                <h2 class="fw-bold mb-2">Bonjour, <?= htmlspecialchars(explode(' ', trim(Auth::nom()))[0]) ?></h2>
                <?php if ($nbVigilance === 0): ?>
                    <span class="pill pill-ok"><i class="bi bi-check-circle-fill"></i> Tout est conforme</span>
                <?php else: ?>
                    <span class="pill pill-bad"><i class="bi bi-exclamation-triangle-fill"></i>
                        <?= (int)$nbVigilance ?> point<?= $nbVigilance > 1 ? 's' : '' ?> de vigilance</span>
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="index.php?action=rapport_loyers" class="btn btn-hero"><i class="bi bi-graph-up-arrow me-1"></i>Rapport financier</a>
                <a href="index.php?action=historique_releves" class="btn btn-hero"><i class="bi bi-journal-text me-1"></i>Relevés</a>
                <a href="index.php?action=journal" class="btn btn-hero"><i class="bi bi-activity me-1"></i>Journal</a>
                <a href="index.php?action=utilisateurs" class="btn btn-hero"><i class="bi bi-people me-1"></i>Accès</a>
                <a href="index.php?action=ajouter_contrat" class="btn btn-light fw-semibold"><i class="bi bi-plus-circle me-1"></i>Nouveau contrat</a>
            </div>
        </div>
    </div>

    <!-- ============ CENTRE DE CONTRÔLE ============ -->
    <div class="section-label mb-2">Centre de contrôle</div>
    <div class="row g-3 mb-4">
        <?php foreach ($tuiles as $t): ?>
            <?php
                $indispo = ($t['nb'] === null);
                if ($indispo)                              { $etat = 'neutral'; }
                elseif ($t['nb'] > 0)                      { $etat = $t['niveau']; }
                elseif (!empty($t['info']))                { $etat = 'neutral'; }
                else                                       { $etat = 'ok'; }
                $icone = ($etat === 'ok') ? 'check-circle' : $t['icone'];
            ?>
            <div class="col-6 col-lg">
                <a class="tile tile-<?= $etat ?>" href="<?= htmlspecialchars($t['lien']) ?>">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="tile-icon"><i class="bi bi-<?= $icone ?>"></i></div>
                        <div class="tile-nb"><?= $indispo ? '—' : (int)$t['nb'] ?></div>
                    </div>
                    <div class="tile-titre"><?= htmlspecialchars($t['titre']) ?></div>
                    <div class="tile-sous">
                        <?php if ($indispo): ?>Indisponible : colonne <code>created_at</code> absente
                        <?php elseif ($t['nb'] > 0): ?><?= htmlspecialchars($t['sous']) ?>
                        <?php else: ?><?= htmlspecialchars($t['ok']) ?><?php endif; ?>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- ============ LOYERS IMPAYÉS ============ -->
    <?php if (!empty($loyersRetard)): ?>
    <div class="panel mb-4" id="loyers-retard" style="border-left: 5px solid #dc2626;">
        <div class="p-3 pb-0 d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div>
                <div class="panel-title text-danger"><i class="bi bi-cash-coin me-2"></i>Loyers impayés</div>
                <p class="small text-muted mt-1 mb-2">Ces locataires n'ont pas payé <?= PaiementModel::ALERTE_APRES_JOURS ?> jours après leur échéance. Alertez le gérant en un clic.</p>
            </div>
            <a href="index.php?action=loyers&etat=retard" class="btn btn-sm btn-outline-danger">Voir le suivi des loyers</a>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th class="ps-3">Bien</th><th>Locataire</th><th>Échéance</th><th>Retard</th><th class="text-end">Montant dû</th><th class="text-end pe-3">Alerte</th></tr></thead>
                <tbody>
                <?php foreach ($loyersRetard as $l): ?>
                    <tr>
                        <td class="ps-3 fw-bold"><?= htmlspecialchars($l['code_bien']) ?></td>
                        <td><?= htmlspecialchars(trim($l['locataire_prenom'] . ' ' . $l['locataire_nom'])) ?></td>
                        <td class="text-nowrap"><?= Affichage::date($l['prochaine_echeance']) ?></td>
                        <td><span class="badge text-bg-danger"><?= (int)(-$l['jours']) ?> j</span></td>
                        <td class="text-end text-nowrap fw-semibold"><?= $fcfa($l['montant_du']) ?>
                            <?php if ($l['nb_echus'] > 1): ?><div class="small text-muted fw-normal"><?= (int)$l['nb_echus'] ?> échéances</div><?php endif; ?></td>
                        <td class="text-end pe-3 text-nowrap">
                            <form method="POST" action="index.php?action=alerter_gerant" class="d-inline">
                                <?= Auth::champCsrf() ?>
                                <input type="hidden" name="contrat_id" value="<?= (int)$l['contrat_id'] ?>">
                                <input type="hidden" name="retour" value="dashboard">
                                <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-bell me-1"></i><?= $l['derniere_alerte'] ? 'Relancer' : 'Alerter le gérant' ?></button>
                            </form>
                            <?php if ($l['derniere_alerte']): ?>
                                <div class="small text-muted mt-1">Alerté le <?= date('d/m H:i', strtotime($l['derniere_alerte'])) ?></div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- ============ DÉTAIL DES ALERTES ============ -->
    <?php if (!empty($alertesFraudes) || !empty($relevesManquants)): ?>
    <div class="row g-3 mb-4" id="detail-alertes">

        <?php if (!empty($alertesFraudes)): ?>
        <div class="col-lg-<?= !empty($relevesManquants) ? '7' : '12' ?>">
            <div class="panel h-100" style="border-left: 5px solid #dc2626;">
                <div class="p-3 pb-0">
                    <div class="panel-title text-danger"><i class="bi bi-shield-exclamation me-2"></i>Possible occupation non déclarée</div>
                    <p class="small text-muted mt-1 mb-2">Ces biens sont <strong>« Disponibles »</strong>, sans contrat sur la période, mais leurs compteurs ont tourné.</p>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr><th class="ps-3">Bien</th><th>Période</th><th>Électricité</th><th>Eau</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($alertesFraudes as $a): ?>
                            <tr>
                                <td class="ps-3 fw-bold"><?= htmlspecialchars($a['code_bien']) ?></td>
                                <td class="small"><?= date('d/m', strtotime($a['date_precedente'])) ?> → <?= date('d/m/Y', strtotime($a['date_actuelle'])) ?>
                                    <span class="text-muted">(<?= (int)$a['jours'] ?> j)</span></td>
                                <td class="<?= $a['conso_elec_suspecte'] !== null ? 'text-danger fw-semibold' : 'text-muted' ?>">
                                    <?= $a['conso_elec_suspecte'] !== null ? '+' . $a['conso_elec_suspecte'] . ' kWh' : '—' ?></td>
                                <td class="<?= $a['conso_eau_suspecte'] !== null ? 'text-danger fw-semibold' : 'text-muted' ?>">
                                    <?= $a['conso_eau_suspecte'] !== null ? '+' . $a['conso_eau_suspecte'] . ' m³' : '—' ?></td>
                                <td class="text-end pe-3">
                                    <a class="btn btn-sm btn-outline-danger" href="index.php?action=historique_releves&bien=<?= urlencode($a['code_bien']) ?>">Voir les relevés</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($relevesManquants)): ?>
        <div class="col-lg-<?= !empty($alertesFraudes) ? '5' : '12' ?>">
            <div class="panel h-100" style="border-left: 5px solid #d97706;">
                <div class="p-3 pb-0">
                    <div class="panel-title text-warning-emphasis"><i class="bi bi-clock-history me-2"></i>Relevés en retard</div>
                    <p class="small text-muted mt-1 mb-2">Sans relevé, aucune détection n'est possible sur ces biens.</p>
                </div>
                <ul class="list-group list-group-flush">
                    <?php foreach ($relevesManquants as $m): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-3">
                            <div>
                                <span class="fw-bold"><?= htmlspecialchars($m['code_bien']) ?></span>
                                <span class="badge text-bg-<?= $badgeStatut($m['statut']) ?> ms-1"><?= htmlspecialchars($m['statut']) ?></span>
                            </div>
                            <div class="small text-end">
                                <?php if ($m['dernier_releve']): ?>
                                    <span class="text-muted"><?= date('d/m/Y', strtotime($m['dernier_releve'])) ?></span>
                                    <span class="badge text-bg-warning"><?= (int)$m['jours'] ?> j</span>
                                <?php else: ?>
                                    <span class="badge text-bg-danger">Jamais relevé</span>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- ============ INDICATEURS ============ -->
    <div class="section-label mb-2">Vue d'ensemble</div>
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="panel p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div><div class="text-muted small fw-semibold">Biens</div><div class="kpi-val"><?= (int)$stats['total_biens'] ?></div></div>
                    <div class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-houses"></i></div>
                </div>
                <div class="small text-muted mt-2"><?= (int)$stats['biens_occupes'] ?> occupé(s) · <?= (int)$stats['biens_disponibles'] ?> disponible(s) · <?= (int)$stats['biens_maintenance'] ?> maint.</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="panel p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div><div class="text-muted small fw-semibold">Revenus mensuels</div><div class="kpi-val"><?= number_format((float)$stats['revenu_mensuel'], 0, ',', ' ') ?></div></div>
                    <div class="kpi-icon bg-success-subtle text-success"><i class="bi bi-cash-stack"></i></div>
                </div>
                <div class="small text-muted mt-2">FCFA · loyers des contrats actifs<br>Encaissé ce mois : <strong class="text-success"><?= $fcfa($encaisseMois['somme']) ?></strong></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="panel p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div><div class="text-muted small fw-semibold">Taux d'occupation</div><div class="kpi-val"><?= $stats['taux_occupation'] ?> %</div></div>
                    <div class="kpi-icon bg-warning-subtle text-warning"><i class="bi bi-pie-chart"></i></div>
                </div>
                <div class="progress mt-3" style="height: 6px;"><div class="progress-bar bg-warning" style="width: <?= min(100, (float)$stats['taux_occupation']) ?>%"></div></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="panel p-3 h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div><div class="text-muted small fw-semibold">Locataires actifs</div><div class="kpi-val"><?= (int)$stats['locataires_actifs'] ?></div></div>
                    <div class="kpi-icon bg-info-subtle text-info"><i class="bi bi-person-check"></i></div>
                </div>
                <div class="small text-muted mt-2">avec un contrat en cours</div>
            </div>
        </div>
    </div>

    <!-- ============ GRAPHIQUES + ACTIVITÉ ============ -->
    <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="panel p-3 h-100">
                <div class="panel-title mb-2">Répartition des biens</div>
                <?php if ((int)$stats['total_biens'] > 0): ?>
                    <div class="chart-box"><canvas id="chartOccupation"></canvas></div>
                <?php else: ?>
                    <div class="text-muted small py-5 text-center">Aucun bien enregistré.</div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-md-6 col-lg-4">
            <div class="panel p-3 h-100">
                <div class="panel-title mb-2">Relevés saisis par mois</div>
                <div class="chart-box"><canvas id="chartReleves"></canvas></div>
                <div class="small text-muted mt-2">Une chute signale que le gérant relève moins souvent.</div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="panel p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="panel-title">Activité du gérant</div>
                    <a href="index.php?action=journal" class="small text-decoration-none">Tout voir →</a>
                </div>

                <?php if (empty($gerants)): ?>
                    <div class="alert alert-info small py-2 mb-2">
                        Aucun compte gérant. <a href="index.php?action=utilisateurs" class="alert-link">Créez-en un</a> pour tracer ses actions.
                    </div>
                <?php else: ?>
                    <?php foreach ($gerants as $g): ?>
                        <div class="d-flex justify-content-between align-items-center small bg-light rounded-3 px-3 py-2 mb-2">
                            <div>
                                <i class="bi bi-person-badge me-1"></i><strong><?= htmlspecialchars($g['nom']) ?></strong>
                                <?php if (!(int)$g['actif']): ?><span class="badge text-bg-secondary ms-1">désactivé</span><?php endif; ?>
                            </div>
                            <div class="text-muted">
                                <?= $g['derniere_connexion'] ? 'connecté ' . $depuis($g['derniere_connexion']) : 'jamais connecté' ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if ($derniereSaisie): ?>
                        <div class="small text-muted mb-2"><i class="bi bi-pencil-square me-1"></i>Dernier relevé saisi le <?= date('d/m/Y à H:i', strtotime($derniereSaisie)) ?> (<?= $depuis($derniereSaisie) ?>)</div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if (empty($activite)): ?>
                    <div class="text-muted small text-center py-3">Aucune activité enregistrée.</div>
                <?php else: ?>
                    <div class="mt-2">
                    <?php foreach ($activite as $j): ?>
                        <div class="d-flex gap-2 mb-2">
                            <span class="feed-dot bg-<?= JournalModel::couleur($j['action']) ?>"></span>
                            <div class="small flex-grow-1">
                                <span class="fw-semibold"><?= htmlspecialchars($j['utilisateur_nom'] ?? 'Inconnu') ?></span> —
                                <?= htmlspecialchars(JournalModel::libelle($j['action'])) ?>
                                <?php if (!empty($j['detail'])): ?><div class="text-muted"><?= htmlspecialchars($j['detail']) ?></div><?php endif; ?>
                            </div>
                            <div class="small text-muted text-nowrap"><?= $depuis($j['created_at']) ?></div>
                        </div>
                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ============ SANTÉ DU PARC + ÉCHÉANCES ============ -->
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="panel">
                <div class="p-3 pb-2 d-flex justify-content-between align-items-center">
                    <div class="panel-title"><i class="bi bi-heart-pulse me-2 text-danger"></i>Santé du parc</div>
                    <span class="small text-muted">Biens à vérifier en premier</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr><th class="ps-3">Bien</th><th>Statut</th><th>Locataire</th><th class="text-end">Loyer</th><th>Dernier relevé</th><th>Loyer</th><th class="pe-3">Contrôle</th></tr>
                        </thead>
                        <tbody>
                        <?php if (empty($sante)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">Aucun bien enregistré.</td></tr>
                        <?php else: foreach ($sante as $b): ?>
                            <tr class="<?= $b['suspect'] ? 'table-danger' : ($b['priorite'] > 0 ? 'table-warning' : '') ?>">
                                <td class="ps-3 fw-bold"><a class="text-decoration-none text-dark" href="index.php?action=voir_bien&id=<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['code_bien']) ?></a></td>
                                <td><span class="badge text-bg-<?= $badgeStatut($b['statut']) ?>"><?= htmlspecialchars($b['statut']) ?></span></td>
                                <td class="small"><?= $b['contrat'] ? htmlspecialchars(trim($b['contrat']['prenom'] . ' ' . $b['contrat']['nom'])) : '<span class="text-muted">—</span>' ?></td>
                                <td class="text-end small"><?= $b['contrat'] ? $fcfa($b['contrat']['montant_loyer']) : '<span class="text-muted">—</span>' ?></td>
                                <td class="small text-nowrap">
                                    <?php if ($b['dernier_releve']): ?>
                                        <?= date('d/m/Y', strtotime($b['dernier_releve'])) ?>
                                    <?php else: ?><span class="text-danger">jamais</span><?php endif; ?>
                                </td>
                                <td class="small text-nowrap">
                                    <?php $sp = $suiviParBien[$b['id']] ?? null; ?>
                                    <?php if ($sp): ?>
                                        <?= Affichage::badgeEtat($sp) ?>
                                        <?php if ($sp['dernier_paiement']): ?><div class="text-muted">payé le <?= Affichage::date($sp['dernier_paiement']['date_paiement']) ?></div><?php endif; ?>
                                    <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                                </td>
                                <td class="pe-3">
                                    <?php if ($b['priorite'] === 0): ?>
                                        <span class="text-success small"><i class="bi bi-check-circle-fill"></i> OK</span>
                                    <?php endif; ?>
                                    <?php if ($b['suspect']): ?><span class="badge text-bg-danger">Occupation suspecte</span><?php endif; ?>
                                    <?php if ($b['loyer_retard']): ?><span class="badge text-bg-danger">Loyer impayé</span><?php endif; ?>
                                    <?php if ($b['retard']): ?><span class="badge text-bg-warning">Relevé en retard</span><?php endif; ?>
                                    <?php if ($b['incoherent']): ?><span class="badge text-bg-secondary" title="Le statut du bien ne correspond pas à ses contrats">Statut incohérent</span><?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4" id="echeances">
            <div class="panel h-100">
                <div class="p-3 pb-2">
                    <div class="panel-title"><i class="bi bi-calendar-event me-2 text-primary"></i>Contrats arrivant à échéance</div>
                    <div class="small text-muted">Dans les 30 prochains jours</div>
                </div>
                <?php if (empty($echeances)): ?>
                    <div class="text-center text-muted small py-5"><i class="bi bi-calendar-check fs-2 d-block mb-2"></i>Aucune échéance proche.</div>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($echeances as $e): ?>
                            <?php $reste = (int)floor((strtotime($e['date_fin']) - strtotime(date('Y-m-d'))) / 86400); ?>
                            <li class="list-group-item px-3">
                                <div class="d-flex justify-content-between">
                                    <span class="fw-bold"><?= htmlspecialchars($e['code_bien']) ?></span>
                                    <span class="badge text-bg-<?= $reste <= 7 ? 'danger' : 'primary' ?>">
                                        <?= $reste <= 0 ? "aujourd'hui" : 'dans ' . $reste . ' j' ?></span>
                                </div>
                                <div class="small text-muted">
                                    <?= htmlspecialchars(trim($e['prenom'] . ' ' . $e['nom'])) ?> · fin le <?= date('d/m/Y', strtotime($e['date_fin'])) ?>
                                </div>
                                <a href="index.php?action=liste_contrats" class="small text-decoration-none">Prolonger ou résilier →</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    if (typeof Chart !== 'undefined') {
        // Répartition des biens (anneau)
        const elOcc = document.getElementById('chartOccupation');
        if (elOcc) {
            new Chart(elOcc, {
                type: 'doughnut',
                data: {
                    labels: ['Occupés', 'Disponibles', 'En maintenance'],
                    datasets: [{
                        data: [<?= (int)$stats['biens_occupes'] ?>, <?= (int)$stats['biens_disponibles'] ?>, <?= (int)$stats['biens_maintenance'] ?>],
                        backgroundColor: ['#16a34a', '#38bdf8', '#f59e0b'],
                        borderWidth: 0
                    }]
                },
                options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true } } } }
            });
        }

        // Relevés saisis par mois (barres)
        new Chart(document.getElementById('chartReleves'), {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_map(function ($m) use ($moisCourts) {
                    return $moisCourts[(int)substr($m['mois'], 5, 2) - 1] . ' ' . substr($m['mois'], 2, 2);
                }, $parMois), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                datasets: [{
                    label: 'Relevés',
                    data: <?= json_encode(array_column($parMois, 'n')) ?>,
                    backgroundColor: '#2563eb',
                    borderRadius: 6,
                    maxBarThickness: 36
                }]
            },
            options: {
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef1f6' } }, x: { grid: { display: false } } }
            }
        });
    }
</script>
</body>
</html>
