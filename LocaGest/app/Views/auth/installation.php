<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Installation - LocaGest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px 0;
               background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 55%, #2563eb 100%);
               font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        .card-setup { width: 100%; max-width: 480px; border: 0; border-radius: 20px; box-shadow: 0 25px 60px rgba(0,0,0,.35); }
        .brand-icon { width: 64px; height: 64px; border-radius: 18px; display: inline-flex; align-items: center; justify-content: center;
                      background: linear-gradient(135deg, #2563eb, #1e3a8a); color: #fff; font-size: 1.9rem; }
    </style>
</head>
<body>
<div class="container px-3">
    <div class="card card-setup mx-auto">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <span class="brand-icon mb-3"><i class="bi bi-shield-lock"></i></span>
                <h3 class="fw-bold mb-1">Première installation</h3>
                <p class="text-muted mb-0">Créez le compte <strong>propriétaire</strong> de LocaGest.<br>
                   Il aura accès à toutes les alertes et gérera les accès.</p>
            </div>

            <?php if (!empty($conflits)): ?>
                <div class="alert alert-warning small">
                    <strong><i class="bi bi-exclamation-triangle-fill me-1"></i>Une table du même nom existe déjà dans votre base, avec une autre structure.</strong>
                    <ul class="mt-2 mb-2 ps-3">
                        <?php foreach ($conflits as $table => $manquantes): ?>
                            <li><code><?= htmlspecialchars($table) ?></code> : colonnes manquantes <code><?= htmlspecialchars(implode(', ', $manquantes)) ?></code></li>
                        <?php endforeach; ?>
                    </ul>
                    Pour la conserver sans rien perdre, exécutez dans phpMyAdmin (onglet SQL), puis rechargez cette page :
                    <pre class="bg-white border rounded p-2 mt-2 mb-0"><?php foreach ($conflits as $table => $manquantes): ?>RENAME TABLE <?= htmlspecialchars($table) ?> TO <?= htmlspecialchars($table) ?>_ancienne;
<?php endforeach; ?></pre>
                </div>
            <?php endif; ?>

            <?php if (!empty($erreurs)): ?>
                <div class="alert alert-danger small">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($erreurs as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php?action=installation" autocomplete="off">
                <?= Auth::champCsrf() ?>

                <div class="mb-3">
                    <label class="form-label fw-semibold small" for="nom">Votre nom complet</label>
                    <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($old['nom']) ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small" for="identifiant">Identifiant de connexion</label>
                    <input type="text" class="form-control" id="identifiant" name="identifiant" value="<?= htmlspecialchars($old['identifiant']) ?>"
                           placeholder="ex : proprietaire" required>
                    <div class="form-text">Lettres, chiffres, point, tiret ou underscore (3 à 50 caractères).</div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold small" for="mot_de_passe">Mot de passe</label>
                        <input type="password" class="form-control" id="mot_de_passe" name="mot_de_passe" minlength="8" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label fw-semibold small" for="confirmation">Confirmation</label>
                        <input type="password" class="form-control" id="confirmation" name="confirmation" minlength="8" required>
                    </div>
                </div>
                <div class="form-text mb-4">8 caractères minimum. Choisissez un mot de passe que le gérant ne peut pas deviner.</div>

                <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold"><i class="bi bi-check2-circle me-1"></i> Créer mon compte et commencer</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
