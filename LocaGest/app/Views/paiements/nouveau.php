<?php
require_once __DIR__ . '/../../Helpers/Affichage.php';
// Variables : $s (suivi du contrat), $erreurs, $old, $modes
$old = $old ?? [];
$erreurs = $erreurs ?? [];
$valDate = $old['date_paiement'] ?? date('Y-m-d');
$valMontant = $old['montant'] ?? (string)(float)$s['montant_loyer'];
$valMode = $old['mode_paiement'] ?? '';
$debutPeriode = (new DateTime($s['prochaine_echeance']))->modify('-' . PaiementModel::PERIODE_JOURS . ' days')->format('Y-m-d');
$finPeriode = (new DateTime($s['prochaine_echeance']))->modify('-1 day')->format('Y-m-d');
$prochaineApres = (new DateTime($s['prochaine_echeance']))->modify('+' . PaiementModel::PERIODE_JOURS . ' days')->format('Y-m-d');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Encaisser un loyer - LocaGest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>body { background-color: #f1f5f9; }</style>
</head>
<body>

<?php include __DIR__ . '/../partials/navbar.php'; ?>

<div class="container mb-5" style="max-width: 760px;">
    <a href="index.php?action=loyers" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Retour au suivi des loyers</a>
    <h2 class="fw-bold mt-2 mb-4"><i class="bi bi-cash-coin me-2"></i>Encaisser un loyer</h2>

    <?php if (!empty($erreurs)): ?>
        <div class="alert alert-danger shadow-sm"><ul class="mb-0 ps-3">
            <?php foreach ($erreurs as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <!-- Récapitulatif -->
    <div class="card shadow-sm border-0 mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-sm-6"><div class="text-muted small">Locataire</div>
                    <div class="fw-bold"><?= htmlspecialchars(trim($s['locataire_prenom'] . ' ' . $s['locataire_nom'])) ?></div></div>
                <div class="col-sm-6"><div class="text-muted small">Bien</div>
                    <div class="fw-bold"><?= htmlspecialchars($s['code_bien']) ?></div></div>
                <div class="col-sm-6"><div class="text-muted small">Loyer attendu</div>
                    <div class="fw-bold"><?= Affichage::fcfa($s['montant_loyer']) ?></div></div>
                <div class="col-sm-6"><div class="text-muted small">Échéance réglée par ce paiement</div>
                    <div class="fw-bold"><?= Affichage::date($s['prochaine_echeance']) ?> <?= Affichage::badgeEtat($s) ?></div>
                    <div class="small text-muted">Période couverte : du <?= Affichage::date($debutPeriode) ?> au <?= Affichage::date($finPeriode) ?></div></div>
            </div>
            <?php if ($s['nb_echus'] > 1): ?>
                <div class="alert alert-warning small mt-3 mb-0">
                    Ce locataire a <strong><?= (int)$s['nb_echus'] ?> échéances impayées</strong>. Ce paiement règle la plus ancienne ; enregistrez ensuite les suivantes une par une.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <form method="POST" action="index.php?action=enregistrer_paiement" autocomplete="off">
                <?= Auth::champCsrf() ?>
                <input type="hidden" name="contrat_id" value="<?= (int)$s['contrat_id'] ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="date_paiement">Date du paiement <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="date_paiement" name="date_paiement" value="<?= htmlspecialchars($valDate) ?>" max="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="montant">Montant reçu (FCFA) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="montant" name="montant" value="<?= htmlspecialchars($valMontant) ?>" min="1" step="1" required>
                        <div class="form-text text-warning-emphasis d-none" id="avertMontant">
                            <i class="bi bi-exclamation-triangle-fill"></i> Ce montant diffère du loyer attendu (<?= Affichage::fcfa($s['montant_loyer']) ?>). Le propriétaire en sera informé dans l'historique.
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="mode_paiement">Mode de paiement <span class="text-danger">*</span></label>
                        <select class="form-select" id="mode_paiement" name="mode_paiement" required>
                            <option value="">-- Choisir --</option>
                            <?php foreach ($modes as $m): ?>
                                <option value="<?= htmlspecialchars($m) ?>" <?= $valMode === $m ? 'selected' : '' ?>><?= htmlspecialchars($m) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="reference">Référence <span class="text-muted fw-normal">(facultatif)</span></label>
                        <input type="text" class="form-control" id="reference" name="reference" maxlength="100"
                               value="<?= htmlspecialchars($old['reference'] ?? '') ?>" placeholder="N° de transaction, de chèque...">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold" for="note">Remarque <span class="text-muted fw-normal">(facultatif)</span></label>
                        <input type="text" class="form-control" id="note" name="note" maxlength="255" value="<?= htmlspecialchars($old['note'] ?? '') ?>">
                    </div>
                </div>

                <div class="alert alert-light border small mt-3 mb-3">
                    <i class="bi bi-info-circle me-1"></i>Après enregistrement, le reçu s'ouvre pour impression. La prochaine échéance sera le <strong><?= Affichage::date($prochaineApres) ?></strong>.
                </div>

                <div class="d-grid">
                    <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-receipt me-2"></i>Enregistrer et imprimer le reçu</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Avertit si le montant saisi diffère du loyer attendu
    const attendu = <?= json_encode((float)$s['montant_loyer']) ?>;
    const champ = document.getElementById('montant');
    function verifierMontant() {
        const v = parseFloat(champ.value);
        document.getElementById('avertMontant').classList.toggle('d-none', isNaN(v) || Math.abs(v - attendu) < 0.005);
    }
    champ.addEventListener('input', verifierMontant);
    verifierMontant();
</script>
</body>
</html>
