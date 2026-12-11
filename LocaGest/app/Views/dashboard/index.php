<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - LocaGest</title>
    <!-- CSS Bootstrap 5 & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f6f9; }
        .card-stat { border: none; border-radius: 12px; transition: transform 0.2s ease, box-shadow 0.2s ease; }
        .card-stat:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.08) !important; }
        .stat-icon { width: 50px; height: 50px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; }
        .table-card { border: none; border-radius: 12px; }
    </style>
</head>
<body>

    <?php include __DIR__ . '/../partials/navbar.php'; ?>

    <div class="container mb-5">
        <!-- Message de bienvenue -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark mb-1">Bonjour, <?php echo htmlspecialchars(explode(' ', trim(Auth::nom()))[0]); ?></h2>
                <p class="text-muted mb-0">Voici le résumé de l'activité de gestion locative.</p>
            </div>
            <a href="index.php?action=ajouter_contrat" class="btn btn-primary shadow-sm">
                <i class="bi bi-plus-circle me-1"></i> Nouveau Contrat
            </a>
        </div>

        <?php require_once __DIR__ . '/../../Helpers/Affichage.php'; ?>

        <!-- Messages du propriétaire -->
        <?php if (!empty($messagesNonLus)): ?>
            <div class="alert alert-danger shadow-sm border-0 border-start border-4 border-danger mb-4">
                <h5 class="alert-heading fw-bold"><i class="bi bi-bell-fill me-2"></i>Message du propriétaire</h5>
                <?php foreach ($messagesNonLus as $n): ?>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 border-top border-danger-subtle">
                        <div>
                            <div class="fw-semibold"><?php echo htmlspecialchars($n['titre']); ?></div>
                            <div class="small"><?php echo htmlspecialchars($n['message']); ?></div>
                        </div>
                        <div class="text-nowrap">
                            <?php if (!empty($n['lien'])): ?>
                                <a href="<?php echo htmlspecialchars($n['lien']); ?>" class="btn btn-sm btn-danger">Encaisser</a>
                            <?php endif; ?>
                            <form method="POST" action="index.php?action=notification_lue" class="d-inline">
                                <?php echo Auth::champCsrf(); ?>
                                <input type="hidden" name="id" value="<?php echo (int)$n['id']; ?>">
                                <input type="hidden" name="retour" value="dashboard">
                                <button type="submit" class="btn btn-sm btn-outline-secondary">Lu</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Loyers à encaisser -->
        <div class="card table-card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-bold"><i class="bi bi-cash-coin me-2 text-success"></i>Loyers à encaisser</span>
                <a href="index.php?action=loyers" class="small text-decoration-none">Tous les loyers →</a>
            </div>
            <?php if (empty($aEncaisser)): ?>
                <div class="card-body text-center text-muted py-4">
                    <i class="bi bi-check-circle fs-3 text-success d-block mb-1"></i>
                    Aucun loyer à encaisser dans les <?php echo PaiementModel::RAPPEL_AVANT_JOURS; ?> prochains jours.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr><th class="ps-3">Bien</th><th>Locataire</th><th class="text-end">Loyer</th><th>Échéance</th><th>État</th><th class="text-end pe-3"></th></tr></thead>
                        <tbody>
                        <?php foreach ($aEncaisser as $s): ?>
                            <tr class="<?php echo in_array($s['etat'], ['retard', 'du'], true) ? 'table-warning' : ''; ?>">
                                <td class="ps-3 fw-bold"><?php echo htmlspecialchars($s['code_bien']); ?></td>
                                <td><?php echo htmlspecialchars(trim($s['locataire_prenom'] . ' ' . $s['locataire_nom'])); ?></td>
                                <td class="text-end text-nowrap"><?php echo Affichage::fcfa($s['montant_loyer']); ?></td>
                                <td class="text-nowrap"><?php echo Affichage::date($s['prochaine_echeance']); ?></td>
                                <td><?php echo Affichage::badgeEtat($s); ?></td>
                                <td class="text-end pe-3">
                                    <a href="index.php?action=nouveau_paiement&contrat_id=<?php echo (int)$s['contrat_id']; ?>" class="btn btn-sm btn-primary">Encaisser</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Cartes Statistiques (KPI) -->
        <div class="row g-3 mb-4">
            <!-- Total des biens -->
            <div class="col-md-3">
                <div class="card card-stat h-100 shadow-sm p-3 bg-white border-start border-primary border-4">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase">Total des biens</span>
                            <h3 class="fw-bold my-1"><?php echo $stats['total_biens']; ?></h3>
                        </div>
                        <div class="stat-icon bg-primary-subtle text-primary">
                            <i class="bi bi-houses"></i>
                        </div>
                    </div>
                    <!-- Ajout des détails en bas de la carte -->
                    <div class="mt-3 pt-2 border-top d-flex justify-content-between" style="font-size: 0.75rem;">
                        <span class="text-muted" title="Disponibles">
                            <i class="bi bi-check-circle-fill text-success me-1"></i><?php echo $stats['biens_disponibles']; ?> dispo
                        </span>
                        <span class="text-muted" title="Occupés">
                            <i class="bi bi-door-closed-fill text-danger me-1"></i><?php echo $stats['biens_occupes']; ?> occ
                        </span>
                        <span class="text-muted" title="En maintenance">
                            <i class="bi bi-tools text-warning me-1"></i><?php echo $stats['biens_maintenance']; ?> maint
                        </span>
                    </div>
                </div>
            </div>

            <!-- Revenus mensuels -->
            <div class="col-md-3">
                <div class="card card-stat h-100 shadow-sm p-3 bg-white border-start border-success border-4">
                    <!-- <div class="card card-stat shadow-sm p-3 bg-white border-start border-success border-4"> -->
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted small fw-semibold text-uppercase">Revenus mensuels</span>
                                <h3 class="mb-0 fw-bold text-dark">
    <?php 
        // On récupère la valeur depuis $stats['revenus'] ou $revenus (grâce à l'extract)
        $montant = $stats['revenus'] ?? $revenus ?? 0;
        echo number_format((float)$montant, 0, ',', ' '); 
    ?> FCFA
</h3>
                            </div>
                            <div class="stat-icon bg-success-subtle text-success">
                                <i class="bi bi-cash-stack"></i>
                            </div>
                        </div>
                    <!-- </div> -->
                </div>
            </div>

            <!-- Taux d'occupation (Calculé dynamiquement) -->
            <div class="col-md-3">
                <div class="card card-stat h-100 shadow-sm p-3 bg-white border-start border-warning border-4">
                    <!-- <div class="card card-stat shadow-sm p-3 bg-white border-start border-warning border-4"> -->
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted small fw-semibold text-uppercase">Taux d'occupation</span>
                                <h3 class="fw-bold my-1"><?php echo $stats['taux_occupation']; ?> %</h3>
                            </div>
                            <div class="stat-icon bg-warning-subtle text-warning">
                                <i class="bi bi-pie-chart"></i>
                            </div>
                        </div>
                    <!-- </div> -->
                </div>
            </div>

            <!-- Locataires actifs -->
            <div class="col-md-3">
                <div class="card card-stat h-100 shadow-sm p-3 bg-white border-start border-info border-4">
                    <!-- <div class="card card-stat shadow-sm p-3 bg-white border-start border-info border-4"> -->
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <span class="text-muted small fw-semibold text-uppercase">Locataires actifs</span>
                                <h3 class="fw-bold my-1"><?php echo $stats['locataires_actifs']; ?></h3>
                            </div>
                            <div class="stat-icon bg-info-subtle text-info">
                                <i class="bi bi-person-check"></i>
                            </div>
                        </div>
                    <!-- </div> -->
                </div>
            </div>
        </div>

        <!-- Tableau des derniers contrats -->
        <div class="card table-card shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-0">
                <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-clock-history me-2 text-primary"></i>Derniers contrats enregistrés</h5>
                <a href="index.php?action=liste_contrats" class="btn btn-sm btn-outline-secondary">Voir tout</a>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Date de début</th>
                            <th>Bien</th>
                            <th>Locataire</th>
                            <th>Loyer mensuel</th>
                            <th>Caution</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($derniersContrats)): ?>
                            <?php foreach ($derniersContrats as $contrat): ?>
                                <tr>
                                    <td class="ps-4">
                                        <i class="bi bi-calendar3 me-2 text-muted"></i>
                                        <?php echo date('d/m/Y', strtotime($contrat['date_debut'])); ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary-subtle text-secondary border px-2 py-1 fs-6">
                                            <?php echo htmlspecialchars($contrat['code_bien']); ?>
                                        </span>
                                    </td>
                                    <td class="fw-semibold text-dark">
                                        <?php echo htmlspecialchars($contrat['prenom_locataire'] . ' ' . $contrat['nom_locataire']); ?>
                                    </td>
                                    <td class="fw-bold text-success">
                                        <?php echo number_format($contrat['montant_loyer'], 0, ',', ' '); ?> FCFA
                                    </td>
                                    <!-- AFFICHE DE LA CAUTION PAR LOCATAIRE -->
                                    <td class="fw-bold text-primary">
                                        <?php echo number_format($contrat['caution'], 0, ',', ' '); ?> FCFA
                                    </td>
                                    <td class="text-end pe-4">
                                        <a href="index.php?action=nouveau_paiement&contrat_id=<?php echo (int)$contrat['id']; ?>" class="btn btn-sm btn-light border text-dark shadow-sm">
                                            <i class="bi bi-cash-coin me-1"></i> Encaisser
                                        </a>
                                        <a href="index.php?action=imprimer_contrat&id=<?php echo (int)$contrat['id']; ?>" target="_blank" class="btn btn-sm btn-light border text-dark shadow-sm" title="Imprimer le contrat">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Aucun contrat enregistré pour le moment.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- JS Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>