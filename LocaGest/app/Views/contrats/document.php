<?php
// Variables : $contrat (ContratModel::getById), $agence (ReglageModel::getAgence), $releveEntree (relevé ou null)
require_once __DIR__ . '/../../Helpers/Affichage.php';
$e = function ($v) { return Affichage::e($v); };
$locataire = trim($contrat['prenom_locataire'] . ' ' . $contrat['nom_locataire']);
$fin = (!empty($contrat['date_fin']) && $contrat['date_fin'] > '2000-01-01') ? $contrat['date_fin'] : null;
$index = function ($v) { return $v === null ? '' : rtrim(rtrim(number_format((float)$v, 2, ',', ' '), '0'), ','); };
$lienReleve = 'index.php?action=releves&bien=' . urlencode($contrat['code_bien']) . '&type=entree'
            . ($contrat['date_debut'] <= date('Y-m-d') ? '&date=' . $contrat['date_debut'] : '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Contrat de bail n° <?= (int)$contrat['id'] ?> - <?= $e($contrat['code_bien']) ?></title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; padding: 40px; color: #111; line-height: 1.6; background: #f4f4f4; }
        .contrat-container { max-width: 800px; margin: 0 auto; border: 1px solid #ccc; padding: 50px; background: #fff; }
        h1 { text-align: center; text-transform: uppercase; font-size: 22px; text-decoration: underline; margin-bottom: 6px; }
        .ref { text-align: center; color: #555; font-size: 13px; margin-bottom: 30px; }
        h3 { text-decoration: underline; margin-top: 25px; font-size: 16px; }
        .article { margin-bottom: 20px; text-align: justify; }
        .partie { margin: 10px 0 16px; }
        .releves { border-collapse: collapse; width: 100%; margin-top: 8px; }
        .releves td, .releves th { padding: 6px 10px; border: 1px solid #999; text-align: left; }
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
        <button onclick="window.print()">🖨️ Imprimer le contrat de bail</button>
        <a href="index.php?action=liste_contrats">← Retour aux contrats</a>
        <?php if (!$releveEntree): ?>
            <a class="avertissement" href="<?= $e($lienReleve) ?>">⚠️ Aucun relevé d'entrée : le saisir</a>
        <?php endif; ?>
    </div>

    <div class="contrat-container" style="font-size: 15px;">
        <h1>Contrat de bail à usage d'habitation</h1>
        <div class="ref">Bail n° <?= (int)$contrat['id'] ?> — Bien <?= $e($contrat['code_bien']) ?></div>

        <strong>ENTRE LES SOUSSIGNÉS :</strong>
        <div class="partie">
            <strong>Le Bailleur (ou son représentant) :</strong> <?= $e($agence['nom']) ?><br>
            <?php if ($agence['adresse'] !== ''): ?>Adresse : <?= $e($agence['adresse']) ?><br><?php endif; ?>
            <?php if ($agence['telephone'] !== ''): ?>Téléphone : <?= $e($agence['telephone']) ?><br><?php endif; ?>
            <?php if ($agence['representant'] !== ''): ?>Représenté par : <strong><?= $e($agence['representant']) ?></strong><br><?php endif; ?>
            Ci-après dénommé <em>« Le Bailleur »</em>, d'une part.
        </div>

        <div class="partie">
            <strong>ET le Preneur (le Locataire) :</strong><br>
            M./Mme : <strong><?= $e($locataire) ?></strong><br>
            Pièce d'identité n° : <?= $e($contrat['locataire_piece'] ?? '') ?><br>
            Téléphone : <?= $e($contrat['locataire_telephone'] ?? '') ?><br>
            Ci-après dénommé <em>« Le Locataire »</em>, d'autre part.
        </div>

        <span>Il a été convenu et arrêté ce qui suit :</span>

        <h3>Article 1 : Objet du contrat</h3>
        <div class="article">
            Le Bailleur donne à bail à usage d'habitation au Locataire, qui l'accepte, le bien suivant :
            <strong><?= $e($contrat['bien_type'] ?? '') ?></strong> référencé <strong><?= $e($contrat['code_bien']) ?></strong>,
            situé : <?= $e($contrat['bien_adresse'] ?? '') ?>.
        </div>

        <h3>Article 2 : Durée du contrat</h3>
        <div class="article">
            Le présent contrat prend effet à compter du <strong><?= Affichage::date($contrat['date_debut']) ?></strong>.
            <?php if ($fin): ?>
                Il est conclu pour une durée déterminée s'achevant le <strong><?= Affichage::date($fin) ?></strong>.
            <?php else: ?>
                Il est conclu pour une durée indéterminée.
            <?php endif; ?>
        </div>

        <h3>Article 3 : Conditions financières</h3>
        <div class="article">
            * <strong>Loyer mensuel :</strong> le présent bail est consenti moyennant un loyer de
            <strong><?= Affichage::fcfa($contrat['montant_loyer']) ?></strong>, payable à terme échu : la première échéance tombe
            <?= PaiementModel::PERIODE_JOURS ?> jours après l'entrée dans les lieux, puis tous les <?= PaiementModel::PERIODE_JOURS ?> jours.
            Chaque loyer doit être réglé au plus tard <?= PaiementModel::ALERTE_APRES_JOURS ?> jours après son échéance ; un reçu numéroté est remis à chaque paiement.<br>
            * <strong>Dépôt de garantie (caution) :</strong> à la signature du présent contrat, le Locataire verse la somme de
            <strong><?= Affichage::fcfa($contrat['caution'] ?? 0) ?></strong> à titre de caution, restituée à la fin du bail sous déduction des sommes éventuellement dues.
        </div>

        <h3>Article 4 : État des lieux et compteurs</h3>
        <div class="article">
            Un état des lieux d'entrée est établi contradictoirement entre les parties. Les index des compteurs relevés à l'entrée du Locataire sont les suivants :
            <table class="releves">
                <tr>
                    <td style="width: 45%;">Compteur d'électricité (kWh)</td>
                    <td><?= $releveEntree ? $index($releveEntree['index_elec']) : '&nbsp;' ?></td>
                </tr>
                <tr>
                    <td>Compteur d'eau (m³)</td>
                    <td><?= $releveEntree ? $index($releveEntree['index_eau']) : '&nbsp;' ?></td>
                </tr>
                <?php if ($releveEntree): ?>
                    <tr><td>Date du relevé</td><td><?= Affichage::date($releveEntree['date_releve']) ?></td></tr>
                <?php endif; ?>
            </table>
        </div>

        <h3>Article 5 : Obligations des parties</h3>
        <div class="article">
            Le Locataire s'engage à maintenir les lieux en bon état d'entretien, à s'acquitter régulièrement du loyer et des consommations
            d'eau et d'électricité. Le Bailleur s'engage à assurer au Locataire la jouissance paisible du bien loué.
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

</body>
</html>
