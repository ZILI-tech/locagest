<?php
require_once __DIR__ . '/../../Helpers/Affichage.php';
// Variables : $p (paiement), $debutPeriode, $finPeriode, $prochaine (DateTime), $auto, $agence (coordonnées du bailleur)
$locataire = trim($p['locataire_prenom'] . ' ' . $p['locataire_nom']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Reçu de loyer <?= htmlspecialchars($p['numero_recu']) ?> - <?= htmlspecialchars($p['code_bien']) ?></title>
    <style>
        body { font-family: Arial, sans-serif; padding: 40px; color: #333; }
        .recu { max-width: 800px; margin: 0 auto; border: 2px solid #333; padding: 40px; position: relative; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 30px; }
        .header h1 { margin: 0 0 6px; }
        .bailleur { font-size: 14px; color: #444; margin-bottom: 14px; line-height: 1.5; }
        .numero { font-size: 15px; letter-spacing: 1px; color: #555; }
        .details { margin-bottom: 30px; line-height: 1.9; }
        .montant-box { background-color: #f8f9fa; padding: 15px; border: 1px solid #ddd; text-align: center; font-size: 22px; font-weight: bold; margin-bottom: 30px; }
        .prochaine { text-align: center; font-size: 14px; color: #555; margin-bottom: 30px; }
        .signatures { display: flex; justify-content: flex-end; margin-top: 50px; }
        .signature-box { text-align: center; width: 260px; }
        .annule { position: absolute; top: 40%; left: 50%; transform: translate(-50%, -50%) rotate(-25deg);
                  font-size: 90px; font-weight: bold; color: rgba(200,0,0,.25); border: 8px solid rgba(200,0,0,.25); padding: 0 30px; }
        .barre { margin-bottom: 20px; display: flex; gap: 10px; }
        .barre button, .barre a { padding: 10px 20px; cursor: pointer; font-size: 14px; text-decoration: none; color: #000; border: 1px solid #888; background: #f1f1f1; border-radius: 4px; }
        @media print {
            .no-print { display: none !important; }
            .recu { border: none; padding: 0; }
        }
    </style>
</head>
<body>

    <div class="barre no-print">
        <button onclick="window.print()">🖨️ Imprimer le reçu</button>
        <a href="index.php?action=loyers">← Retour aux loyers</a>
    </div>

    <div class="recu">
        <?php if ($p['annule']): ?><div class="annule">ANNULÉ</div><?php endif; ?>

        <div class="header">
            <div class="bailleur"><strong><?= htmlspecialchars($agence['nom']) ?></strong>
                <?php if ($agence['adresse'] !== '' || $agence['telephone'] !== ''): ?>
                    <br><span><?= htmlspecialchars(trim($agence['adresse'] . ($agence['adresse'] !== '' && $agence['telephone'] !== '' ? ' — ' : '') . ($agence['telephone'] !== '' ? 'Tél. ' . $agence['telephone'] : ''))) ?></span>
                <?php endif; ?>
            </div>
            <h1>REÇU DE LOYER</h1>
            <div class="numero">N° <?= htmlspecialchars($p['numero_recu']) ?></div>
            <p style="margin:12px 0 0;"><strong>Période couverte :</strong> du <?= $debutPeriode->format('d/m/Y') ?> au <?= $finPeriode->format('d/m/Y') ?></p>
        </div>

        <div class="details">
            <div><strong>Locataire :</strong> <?= htmlspecialchars($locataire) ?></div>
            <div><strong>Bien loué (Code) :</strong> <?= htmlspecialchars($p['code_bien']) ?></div>
            <div><strong>Date du paiement :</strong> <?= date('d/m/Y', strtotime($p['date_paiement'])) ?></div>
            <div><strong>Mode de paiement :</strong> <?= htmlspecialchars($p['mode_paiement']) ?><?= $p['reference'] ? ' — réf. ' . htmlspecialchars($p['reference']) : '' ?></div>
        </div>

        <div class="montant-box">Montant perçu : <?= Affichage::fcfa($p['montant']) ?></div>

        <p>Reçu de M./Mme <strong><?= htmlspecialchars($p['locataire_nom']) ?></strong> la somme indiquée ci-dessus au titre du paiement du loyer pour le bien désigné, sous réserve de tous mes droits pour le passé et l'avenir.</p>

        <?php if (!$p['annule']): ?>
            <div class="prochaine">Prochaine échéance : <strong><?= $prochaine->format('d/m/Y') ?></strong></div>
        <?php else: ?>
            <div class="prochaine" style="color:#b00;">Ce reçu a été annulé le <?= date('d/m/Y', strtotime($p['annule_le'])) ?> — motif : <?= htmlspecialchars($p['motif_annulation']) ?></div>
        <?php endif; ?>

        <div class="signatures">
            <div class="signature-box">
                <p>Fait à <?= htmlspecialchars($agence['ville']) ?>, le <?= date('d/m/Y', strtotime($p['date_paiement'])) ?></p>
                <p><strong>Pour le bailleur</strong></p>
                <br><br><br>
                <p><?= htmlspecialchars($agence['representant'] !== '' ? $agence['representant'] : $agence['nom']) ?></p>
                <p style="font-size:12px;color:#777;margin:0;">Encaissé par <?= htmlspecialchars($p['enregistre_par'] ?? '') ?></p>
            </div>
        </div>
    </div>

    <?php if ($auto): ?>
        <!-- Impression automatique juste après l'enregistrement du paiement -->
        <script>window.onload = function () { window.print(); };</script>
    <?php endif; ?>
</body>
</html>
