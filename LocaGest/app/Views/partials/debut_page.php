<?php
/**
 * Gabarit commun : début du document HTML + barre de navigation.
 * Variables facultatives : $titrePage (titre de l'onglet), $stylePage (CSS propre à la page).
 * Toujours terminer la vue par : include __DIR__ . '/../partials/fin_page.php';
 */
require_once __DIR__ . '/../../Helpers/Affichage.php';
$titrePage = $titrePage ?? 'LocaGest';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titrePage) ?> - LocaGest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f1f5f9; }
        .panel { background: #fff; border: 1px solid #e8edf4; border-radius: 14px; box-shadow: 0 2px 10px rgba(15,23,42,.05); }
        .detail-label { font-size: .75rem; text-transform: uppercase; letter-spacing: .5px; color: #64748b; font-weight: 600; display: block; margin-bottom: .15rem; }
        .detail-value { font-size: 1.05rem; color: #0f172a; font-weight: 500; }
        .section-label { font-size: .72rem; letter-spacing: .08em; text-transform: uppercase; color: #64748b; font-weight: 700; }
        <?= $stylePage ?? '' ?>
    </style>
</head>
<body>

<?php include __DIR__ . '/navbar.php'; ?>
