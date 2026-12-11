<?php
// Variables : $contrat (ContratModel::getById), $situation (suivi des loyers du contrat ou null), $agence,
//             $releveSortie (relevé ou null), $auto
require_once __DIR__ . '/../../Helpers/Affichage.php';
$e = function ($v) { return Affichage::e($v); };
$locataire = trim($contrat['prenom_locataire'] . ' ' . $contrat['nom_locataire']);
$dateEffet = !empty($contrat['date_fin']) ? $contrat['date_fin'] : date('Y-m-d');
$dateResiliation = Affichage::date($dateEffet);
$aVenir = $dateEffet > date('Y-m-d');
$motif = trim((string)($contrat['motif_resiliation'] ?? ''));
$caution = (float)($contrat['caution'] ?? 0);
$index = function ($v) { return $v === null ? '' : rtrim(rtrim(number_format((float)$v, 2, ',', ' '), '0'), ','); };
$lienReleve = 'index.php?action=releves&bien=' . urlencode($contrat['code_bien']) . '&type=sortie'
            . (!$aVenir ? '&date=' . $dateEffet : '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Contrat de résiliation - <?= $e($contrat['code_bien']) ?></title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; padding: 40px; color: #111; line-height: 1.6; background: #f4f4f4; }
        .contrat-container { max-width: 800px; margin: 0 auto; border: 1px solid #ccc; padding: 50px; background: #fff; }
        h1 { text-align: center; text-transform: uppercase; font-size: 22px; text-decoration: underline; margin-bottom: 8px; }
        .ref { text-align: center; color: #555; font-size: 13px; margin-bottom: 30px; }
        h3 { text-decoration: underline; margin-top: 25px; font-size: 16px; }
        .article { margin-bottom: 20px; text-align: justify; }
        .partie { margin: 10px 0 16px; }
        .releves td { padding: 6px 10px; border: 1px solid #999; }
        .releves { border-collapse: collapse; width: 100%; margin-top: 8px; }
        .signatures { display: flex; justify-content: space-between; margin-top: 60px; }
        .signature-box { text-align: center; width: 280px; }
        .barre { max-width: 800px; margin: 0 auto 20px auto; display: flex; flex-wrap: wrap; gap: 10px; font-family: system-ui, sans-serif; }
        .barre button, .barre a { padding: 10px 20px; font-size: 15px; cursor: pointer; border: 1px solid #888; background: #fff; color: #000; text-decoration: none; border-radius: 4px; }
        .barre button { background: #0d6efd; color: #fff; border: none; }
        .barre .avertissement { background: #fff3cd; border-color: #e0b84c; }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; background: #fff; }
            .contrat-container { border: none; padding: 0; }
        }
    </style>
</head>
<body>

    <div class="barre no-print">
        <button onclick="window.print()">🖨️ Imprimer le contrat de résiliation</button>
        <a href="index.php?action=liste_contrats">← Retour aux contrats</a>
        <?php if (!$releveSortie): ?>
            <a class="avertissement" href="<?= $e($lienReleve) ?>">⚠️ Aucun relevé de sortie : le saisir</a>
        <?php endif; ?>
    </div>

    <div class="contrat-container" style="font-size: 15px;">
        <h1>Contrat de résiliation de bail</h1>
        <div class="ref">Bail n° <?= (int)$contrat['id'] ?> — Bien <?= $e($contrat['code_bien']) ?></div>

        <strong>ENTRE LES SOUSSIGNÉS :</strong>
        <div class="partie">
            <strong>Le Bailleur (ou son représentant) :</strong> <?= $e($agence['nom']) ?><br>
            <?php if ($agence['adresse'] !== ''): ?>Adresse : <?= $e($agence['adresse']) ?><br><?php endif; ?>
            <?php if ($agence['representant'] !== ''): ?>Représenté par : <strong><?= $e($agence['representant']) ?></strong><br><?php endif; ?>
            Ci-après dénommé <em>« Le Bailleur »</em>, d'une part.
        </div>

        <div class="partie">
            <strong>ET le Preneur (le Locataire) :</strong><br>
            M./Mme : <strong><?= $e($locataire) ?></strong><br>
            Pièce d'identité n° : <?= $e($contrat['locataire_piece'] ?? '') ?><br>
            Ci-après dénommé <em>« Le Locataire »</em>, d'autre part.
        </div>

        <span>Il a été convenu et arrêté ce qui suit :</span>

        <h3>Article 1 : Rappel du bail</h3>
        <div class="article">
            Le Bailleur a donné à bail au Locataire, à usage d'habitation, le bien désigné sous la référence
            <strong><?= $e($contrat['code_bien']) ?></strong> (<?= $e($contrat['bien_adresse'] ?? '') ?>), par contrat prenant effet le
            <strong><?= Affichage::date($contrat['date_debut']) ?></strong>, moyennant un loyer mensuel de
            <strong><?= Affichage::fcfa($contrat['montant_loyer']) ?></strong>
            et un dépôt de garantie de <strong><?= Affichage::fcfa($caution) ?></strong>.
        </div>

        <h3>Article 2 : Résiliation</h3>
        <div class="article">
            Les parties constatent la résiliation du bail désigné à l'article 1, avec effet au
            <strong><?= $dateResiliation ?></strong><?= $aVenir ? ' (le Locataire occupe les lieux jusqu\'à cette date)' : '' ?>.
            <?php if ($motif !== ''): ?>
                <br>Motif de la résiliation : <em><?= $e($motif) ?></em>.
            <?php endif; ?>
        </div>

        <h3>Article 3 : Restitution des lieux</h3>
        <div class="article">
            Le Locataire s'engage à libérer les lieux et à restituer les clés au plus tard à la date de résiliation. Un état des lieux de sortie
            est établi contradictoirement entre les parties. Les index des compteurs relevés à la sortie sont les suivants :
            <table class="releves">
                <tr><td style="width: 45%;">Compteur d'électricité (kWh)</td><td><?= $releveSortie ? $index($releveSortie['index_elec']) : '&nbsp;' ?></td></tr>
                <tr><td>Compteur d'eau (m³)</td><td><?= $releveSortie ? $index($releveSortie['index_eau']) : '&nbsp;' ?></td></tr>
                <?php if ($releveSortie): ?>
                    <tr><td>Date du relevé</td><td><?= Affichage::date($releveSortie['date_releve']) ?></td></tr>
                <?php endif; ?>
            </table>
        </div>

        <h3>Article 4 : Situation financière</h3>
        <div class="article">
            <?php if ($situation !== null && (int)$situation['nb_echus'] > 0): ?>
                À la date d'établissement du présent acte, <strong><?= (int)$situation['nb_echus'] ?> échéance(s) de loyer</strong> demeure(nt) impayée(s),
                soit la somme de <strong><?= Affichage::fcfa($situation['montant_du']) ?></strong>, que le Locataire s'engage à régler.
            <?php elseif ($situation !== null): ?>
                À la date d'établissement du présent acte, les loyers échus sont <strong>soldés</strong>.
            <?php else: ?>
                La situation des loyers échus à la date de résiliation sera arrêtée contradictoirement entre les parties.
            <?php endif; ?>
            <br>
            Le dépôt de garantie de <strong><?= Affichage::fcfa($caution) ?></strong> sera restitué au Locataire après l'état des lieux de sortie,
            sous déduction des sommes éventuellement dues au Bailleur (loyers impayés, réparations locatives constatées).
        </div>

        <h3>Article 5 : Effets de la résiliation</h3>
        <div class="article">
            À compter de la date de résiliation, le Locataire n'est plus redevable de loyers, sous réserve du règlement des sommes restant dues à cette date.
        </div>

        <span style="margin-top: 40px;">Fait à <?= $e($agence['ville']) ?>, le <?= date('d/m/Y') ?>, en deux exemplaires originaux.</span>

        <div class="signatures">
            <div class="signature-box">
                <strong>Le Locataire</strong><br>
                <span style="font-size: 12px; color: #666;">(Signature précédée de la mention «&nbsp;Lu et approuvé&nbsp;»)</span>
                <br><br><br><br>
                <?= $e($locataire) ?>
            </div>
            <div class="signature-box">
                <strong>Le Bailleur / Gérant</strong><br>
                <span style="font-size: 12px; color: #666;">(Signature précédée de la mention «&nbsp;Lu et approuvé&nbsp;»)</span>
                <br><br><br><br>
                <?= $e($agence['representant'] !== '' ? $agence['representant'] : $agence['nom']) ?>
            </div>
        </div>
    </div>

    <?php if (!empty($auto)): ?>
        <!-- Impression automatique juste après la résiliation -->
        <script>window.onload = function () { window.print(); };</script>
    <?php endif; ?>
</body>
</html>
