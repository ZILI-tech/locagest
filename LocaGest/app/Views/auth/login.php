<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - LocaGest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 55%, #2563eb 100%);
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        }
        .login-card { width: 100%; max-width: 420px; border: 0; border-radius: 20px; box-shadow: 0 25px 60px rgba(0,0,0,.35); }
        .brand-icon { width: 64px; height: 64px; border-radius: 18px; display: inline-flex; align-items: center; justify-content: center;
                      background: linear-gradient(135deg, #2563eb, #1e3a8a); color: #fff; font-size: 1.9rem; }
        .input-group-text { background: #f8fafc; }
    </style>
</head>
<body>
<div class="container px-3">
    <div class="card login-card mx-auto">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <span class="brand-icon mb-3"><i class="bi bi-building-gear"></i></span>
                <h3 class="fw-bold mb-1">LocaGest</h3>
                <p class="text-muted mb-0">Connectez-vous pour continuer</p>
            </div>

            <?php if (!empty($info)): ?>
                <div class="alert alert-info py-2 small"><i class="bi bi-info-circle me-1"></i><?= htmlspecialchars($info) ?></div>
            <?php endif; ?>
            <?php if (!empty($erreur)): ?>
                <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-triangle-fill me-1"></i><?= htmlspecialchars($erreur) ?></div>
            <?php endif; ?>

            <form method="POST" action="index.php?action=login" autocomplete="on">
                <?= Auth::champCsrf() ?>

                <div class="mb-3">
                    <label class="form-label fw-semibold small" for="identifiant">Identifiant</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control form-control-lg" id="identifiant" name="identifiant"
                               value="<?= htmlspecialchars($_POST['identifiant'] ?? '') ?>" autocomplete="username" autofocus required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold small" for="mot_de_passe">Mot de passe</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control form-control-lg" id="mot_de_passe" name="mot_de_passe"
                               autocomplete="current-password" required>
                        <button class="btn btn-outline-secondary" type="button" id="voirMdp" title="Afficher / masquer"><i class="bi bi-eye"></i></button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Se connecter
                </button>
            </form>
        </div>
    </div>
    <p class="text-center text-white-50 small mt-3 mb-0">Accès réservé aux utilisateurs autorisés</p>
</div>
<script>
    document.getElementById('voirMdp').addEventListener('click', function () {
        const c = document.getElementById('mot_de_passe');
        c.type = (c.type === 'password') ? 'text' : 'password';
    });
</script>
</body>
</html>
