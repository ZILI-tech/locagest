<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon compte - LocaGest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>body { background-color: #f4f6f9; }</style>
</head>
<body>
<?php include __DIR__ . '/../partials/navbar.php'; ?>
<div class="container mb-5" style="max-width: 640px;">
    <h2 class="fw-bold mb-4"><i class="bi bi-person-circle me-2"></i>Mon compte</h2>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> shadow-sm"><?= htmlspecialchars($flash['texte']) ?></div>
    <?php endif; ?>
    <?php if (!empty($erreurs)): ?>
        <div class="alert alert-danger shadow-sm"><ul class="mb-0 ps-3">
            <?php foreach ($erreurs as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <div class="row">
                <div class="col-6"><div class="text-muted small">Nom</div><div class="fw-semibold"><?= htmlspecialchars($user['nom']) ?></div></div>
                <div class="col-6"><div class="text-muted small">Identifiant</div><div class="fw-semibold"><?= htmlspecialchars($user['identifiant']) ?></div></div>
            </div>
            <div class="mt-3"><span class="badge text-bg-<?= $user['role'] === Auth::ROLE_PROPRIO ? 'primary' : 'secondary' ?>"><?= Auth::libelleRole($user['role']) ?></span></div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-bold"><i class="bi bi-key me-2"></i>Changer mon mot de passe</div>
        <div class="card-body">
            <form method="POST" action="index.php?action=mon_compte" autocomplete="off">
                <?= Auth::champCsrf() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold" for="mot_de_passe_actuel">Mot de passe actuel</label>
                    <input type="password" class="form-control" id="mot_de_passe_actuel" name="mot_de_passe_actuel" autocomplete="current-password" required>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold" for="nouveau_mot_de_passe">Nouveau mot de passe</label>
                        <input type="password" class="form-control" id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" minlength="8" autocomplete="new-password" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label small fw-semibold" for="confirmation">Confirmation</label>
                        <input type="password" class="form-control" id="confirmation" name="confirmation" minlength="8" autocomplete="new-password" required>
                    </div>
                </div>
                <div class="form-text mb-3">8 caractères minimum.</div>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Enregistrer</button>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
