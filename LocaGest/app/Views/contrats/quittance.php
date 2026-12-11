<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Quittance de Loyer - <?php echo $contrat['code_bien']; ?></title>
    <style>
        /* Styles spécifiques pour l'impression */
        body { font-family: Arial, sans-serif; padding: 40px; color: #333; }
        .quittance-container { max-width: 800px; margin: 0 auto; border: 2px solid #333; padding: 40px; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 20px; margin-bottom: 30px; }
        .details { margin-bottom: 40px; line-height: 1.8; }
        .montant-box { background-color: #f8f9fa; padding: 15px; border: 1px solid #ddd; text-align: center; font-size: 20px; font-weight: bold; margin-bottom: 40px; }
        .signatures { display: flex; justify-content: space-between; margin-top: 50px; }
        .signature-box { text-align: center; width: 250px; }
        
        /* Cache le bouton d'impression sur la version papier */
        @media print {
            .no-print { display: none !important; }
            .quittance-container { border: none; padding: 0; }
        }
    </style>
</head>
<body>

    <button class="no-print" onclick="window.print()" style="margin-bottom: 20px; padding: 10px 20px; cursor: pointer;">
        🖨️ Imprimer la quittance
    </button>

    <div class="quittance-container">
        <div class="header">
            <h1>REÇU DE LOYER</h1>
            <p><strong> Reçu pour la période du :</strong> <?php echo date('01/m/Y', strtotime($contrat['date_debut'])); ?> au <?php echo date('t/m/Y', strtotime($contrat['date_debut'])); ?></p>
        </div>

        <div class="details">
            <p><strong>Locataire :</strong> <?php echo htmlspecialchars($contrat['prenom_locataire'] . ' ' . $contrat['nom_locataire']); ?></p>
            <p><strong>Bien loué (Code) :</strong> <?php echo htmlspecialchars($contrat['code_bien']); ?></p>
            <p><strong>Date de signature du contrat :</strong> <?php echo date('d/m/Y', strtotime($contrat['date_debut'])); ?></p>
        </div>

        <div class="montant-box">
            Montant perçu : <?php echo number_format($contrat['montant_loyer'], 0, ',', ' '); ?> FCFA
        </div>

        <p>Reçu de M./Mme <strong><?php echo htmlspecialchars($contrat['nom_locataire']); ?></strong> la somme indiquée ci-dessus au titre du paiement du loyer pour le bien désigné, sous réserve de tous mes droits pour le passé et l'avenir.</p>

        <div class="signatures">
            <div class="signature-box">
                <p>Fait à Lomé, le <?php echo date('d/m/Y'); ?></p>
                <p><strong>Le Gérant</strong></p>
                <br><br><br>
                <p>TCHAKALA</p>
            </div>
        </div>
    </div>

    <!-- Ce script lance l'impression automatiquement à l'ouverture de la page -->
    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>