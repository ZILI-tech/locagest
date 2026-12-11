<?php
// Variables fournies par ProprietaireController::utilisateurs() : $utilisateurs, $flash, $old
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des accès - LocaGest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>body { background-color: #f1f5f9; }</style>
</head>
<body>

<?php include __DIR__ . '/../partials/navbar.php'; ?>

<div class="container-xxl px-3 px-lg-4 mb-5">
    <div class="mb-3">
        <h2 class="fw-bold mb-1"><i class="bi bi-people me-2"></i>Gestion des accès</h2>
        <p class="text-muted mb-0">Créez le compte de votre gérant, désactivez-le ou changez son mot de passe à tout moment.</p>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show shadow-sm" role="alert">
            <?= htmlspecialchars($flash['texte']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <!-- Création d'un gérant -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-bold"><i class="bi bi-person-plus me-2"></i>Nouveau compte gérant</div>
                <div class="card-body">
                    <form method="POST" action="index.php?action=creer_utilisateur" autocomplete="off">
                        <?= Auth::champCsrf() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold" for="nom">Nom du gérant</label>
                            <input type="text" class="form-control" id="nom" name="nom" value="<?= htmlspecialchars($old['nom']) ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold" for="identifiant">Identifiant de connexion</label>
                            <input type="text" class="form-control" id="identifiant" name="identifiant" value="<?= htmlspecialchars($old['identifiant']) ?>" placeholder="ex : gerant1" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold" for="mot_de_passe">Mot de passe</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="mot_de_passe" name="mot_de_passe" minlength="8" autocomplete="off" required>
                                <button type="button" class="btn btn-outline-secondary" data-generer="mot_de_passe" title="Générer un mot de passe">
                                    <i class="bi bi-magic"></i></button>
                            </div>
                            <div class="form-text">8 caractères minimum. Notez-le avant d'enregistrer : il ne sera plus affiché.</div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check2 me-1"></i>Créer le compte</button>
                    </form>
                </div>
            </div>
            <div class="card border-0 bg-transparent mt-3">
                <div class="small text-muted px-1">
                    <i class="bi bi-info-circle me-1"></i>Le gérant voit uniquement ce qu'il doit remplir : aucune alerte, ni l'historique des relevés, ni ce journal.
                    Chacune de ses actions est enregistrée dans le <a href="index.php?action=journal">journal d'activité</a>.
                </div>
            </div>
        </div>

        <!-- Liste des comptes -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-bold"><i class="bi bi-person-lines-fill me-2"></i>Comptes</div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr><th class="ps-3">Nom</th><th>Rôle</th><th>État</th><th>Dernière connexion</th><th class="text-end pe-3">Actions</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($utilisateurs as $u): ?>
                            <?php $estMoi = ((int)$u['id'] === (int)Auth::id()); $verrouille = !empty($u['verrouille_jusqu']) && strtotime($u['verrouille_jusqu']) > time(); ?>
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-semibold"><?= htmlspecialchars($u['nom']) ?> <?= $estMoi ? '<span class="badge text-bg-light border">Vous</span>' : '' ?></div>
                                    <div class="small text-muted"><?= htmlspecialchars($u['identifiant']) ?></div>
                                </td>
                                <td><span class="badge text-bg-<?= $u['role'] === Auth::ROLE_PROPRIO ? 'primary' : 'secondary' ?>"><?= Auth::libelleRole($u['role']) ?></span></td>
                                <td>
                                    <?php if (!(int)$u['actif']): ?>
                                        <span class="badge text-bg-danger">Désactivé</span>
                                    <?php elseif ($verrouille): ?>
                                        <span class="badge text-bg-warning" title="Trop d'échecs de connexion">Verrouillé jusqu'à <?= date('H:i', strtotime($u['verrouille_jusqu'])) ?></span>
                                    <?php else: ?>
                                        <span class="badge text-bg-success">Actif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= $u['derniere_connexion'] ? date('d/m/Y H:i', strtotime($u['derniere_connexion'])) : 'Jamais' ?></td>
                                <td class="text-end pe-3 text-nowrap">
                                    <?php if ($u['role'] === Auth::ROLE_GERANT): ?>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalMdp"
                                                data-id="<?= (int)$u['id'] ?>" data-nom="<?= htmlspecialchars($u['nom']) ?>"><i class="bi bi-key"></i> Mot de passe</button>
                                        <form method="POST" action="index.php?action=modifier_utilisateur" class="d-inline"
                                              onsubmit="return confirm('<?= (int)$u['actif'] ? 'Désactiver ce compte ? Le gérant ne pourra plus se connecter.' : 'Réactiver ce compte ?' ?>');">
                                            <?= Auth::champCsrf() ?>
                                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                            <input type="hidden" name="op" value="basculer">
                                            <button type="submit" class="btn btn-sm btn-outline-<?= (int)$u['actif'] ? 'danger' : 'success' ?>">
                                                <?= (int)$u['actif'] ? 'Désactiver' : 'Réactiver' ?></button>
                                        </form>
                                    <?php else: ?>
                                        <a href="index.php?action=mon_compte" class="btn btn-sm btn-outline-secondary">Mon compte</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Réinitialisation du mot de passe d'un gérant -->
<div class="modal fade" id="modalMdp" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="index.php?action=modifier_utilisateur" class="modal-content" autocomplete="off">
            <?= Auth::champCsrf() ?>
            <input type="hidden" name="id" id="modalMdpId" value="">
            <input type="hidden" name="op" value="reinitialiser">
            <div class="modal-header">
                <h5 class="modal-title">Nouveau mot de passe pour <span id="modalMdpNom" class="fw-bold"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <div class="input-group">
                    <input type="text" class="form-control" id="nouveau_mot_de_passe" name="nouveau_mot_de_passe" minlength="8" autocomplete="off" required>
                    <button type="button" class="btn btn-outline-secondary" data-generer="nouveau_mot_de_passe" title="Générer un mot de passe"><i class="bi bi-magic"></i></button>
                </div>
                <div class="form-text">8 caractères minimum. Son ancien mot de passe cessera immédiatement de fonctionner. Notez le nouveau avant d'enregistrer.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Remplit la fenêtre de réinitialisation avec le gérant choisi
    document.getElementById('modalMdp').addEventListener('show.bs.modal', function (e) {
        document.getElementById('modalMdpId').value = e.relatedTarget.dataset.id;
        document.getElementById('modalMdpNom').textContent = e.relatedTarget.dataset.nom;
        document.getElementById('nouveau_mot_de_passe').value = '';
    });

    // Générateur de mot de passe (sans caractères ambigus : 0/O, 1/l/I)
    document.querySelectorAll('[data-generer]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
            const octets = new Uint32Array(12);
            crypto.getRandomValues(octets);
            let mdp = '';
            octets.forEach(function (n) { mdp += alphabet[n % alphabet.length]; });
            document.getElementById(btn.dataset.generer).value = mdp;
        });
    });
</script>
</body>
</html>
