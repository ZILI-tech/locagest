<?php
// Variables : $liste (notifications), $flash
$proprio = Auth::estProprietaire();
$nonLues = 0;
foreach ($liste as $n) { if (!(int)$n['lu']) { $nonLues++; } }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - LocaGest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>body { background-color: #f1f5f9; }</style>
</head>
<body>

<?php include __DIR__ . '/../partials/navbar.php'; ?>

<div class="container mb-5" style="max-width: 860px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="fw-bold mb-1"><i class="bi bi-bell me-2"></i><?= $proprio ? 'Alertes envoyées au gérant' : 'Messages du propriétaire' ?></h2>
            <p class="text-muted mb-0"><?= $proprio
                ? "Vous voyez ici chaque alerte envoyée et si le gérant l'a lue."
                : "Les alertes du propriétaire sur les loyers à relancer." ?></p>
        </div>
        <?php if (!$proprio && $nonLues > 0): ?>
            <form method="POST" action="index.php?action=notification_lue">
                <?= Auth::champCsrf() ?>
                <input type="hidden" name="toutes" value="1">
                <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-check2-all me-1"></i>Tout marquer comme lu</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> shadow-sm"><?= htmlspecialchars($flash['texte']) ?></div>
    <?php endif; ?>

    <?php if (empty($liste)): ?>
        <div class="card shadow-sm border-0"><div class="card-body text-center text-muted py-5">
            <i class="bi bi-bell-slash fs-2 d-block mb-2"></i><?= $proprio ? "Aucune alerte envoyée pour l'instant." : "Aucun message pour l'instant." ?></div></div>
    <?php else: foreach ($liste as $n): $lu = (int)$n['lu']; ?>
        <div class="card shadow-sm border-0 mb-2" style="border-left: 5px solid <?= $lu ? '#cbd5e1' : '#dc2626' ?> !important;">
            <div class="card-body py-3">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-bold <?= $lu ? 'text-muted' : '' ?>"><?= htmlspecialchars($n['titre']) ?>
                            <?php if (!$lu): ?><span class="badge text-bg-danger ms-1"><?= $proprio ? 'Non lue' : 'Nouveau' ?></span><?php endif; ?></div>
                        <div class="small <?= $lu ? 'text-muted' : '' ?>"><?= htmlspecialchars($n['message']) ?></div>
                        <div class="small text-muted mt-1">
                            Envoyé par <?= htmlspecialchars($n['cree_par'] ?? 'Propriétaire') ?> le <?= date('d/m/Y à H:i', strtotime($n['created_at'])) ?>
                            <?php if ($lu): ?> · lu par <?= htmlspecialchars($n['lu_par'] ?? '') ?> le <?= $n['lu_le'] ? date('d/m/Y à H:i', strtotime($n['lu_le'])) : '' ?><?php endif; ?>
                        </div>
                    </div>
                    <?php if (!$proprio && !$lu): ?>
                        <div class="text-nowrap">
                            <?php if (!empty($n['lien'])): ?>
                                <a href="<?= htmlspecialchars($n['lien']) ?>" class="btn btn-sm btn-primary">Encaisser</a>
                            <?php endif; ?>
                            <form method="POST" action="index.php?action=notification_lue" class="d-inline">
                                <?= Auth::champCsrf() ?>
                                <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-secondary">Lu</button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
