<?php
// Variables : $biens, $occupants [bien_id => contrat actif]
$titrePage = 'Biens immobiliers';
include __DIR__ . '/../partials/debut_page.php';

$proprio = Auth::estProprietaire();
$compteurs = ['tous' => count($biens), 'success' => 0, 'danger' => 0, 'warning' => 0];
foreach ($biens as $b) {
    $c = Affichage::couleurStatutBien($b['statut']);
    if (isset($compteurs[$c])) { $compteurs[$c]++; }
}
$onglets = ['tous' => ['Tous', 'secondary'], 'success' => ['Disponibles', 'success'], 'danger' => ['Occupés', 'danger'], 'warning' => ['En maintenance', 'warning']];
$classesLignes = ['success' => 'table-success', 'danger' => 'table-danger', 'warning' => 'table-warning', 'secondary' => ''];
?>

<div class="container-xxl px-3 px-lg-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="fw-bold mb-0"><i class="bi bi-houses me-2"></i>Biens immobiliers</h2>
        <a href="index.php?action=ajouter_bien" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>Nouveau bien</a>
    </div>

    <?php include __DIR__ . '/../partials/flash.php'; ?>

    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <?php foreach ($onglets as $cle => $o): ?>
            <button type="button" class="btn btn-sm btn-outline-<?= $o[1] ?> filtre<?= $cle === 'tous' ? ' active' : '' ?>" data-filtre="<?= $cle ?>">
                <?= $o[0] ?> <span class="badge text-bg-light ms-1"><?= (int)$compteurs[$cle] ?></span>
            </button>
        <?php endforeach; ?>
        <div class="ms-auto" style="min-width: 240px;">
            <input type="search" class="form-control form-control-sm" id="recherche" placeholder="Rechercher : code, adresse, locataire…">
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr><th class="ps-3">Code</th><th>Type</th><th>Adresse</th><th class="text-end">Loyer de référence</th><th>Statut</th><th>Locataire actuel</th><th class="text-end pe-3">Actions</th></tr>
                </thead>
                <tbody>
                <?php if (empty($biens)): ?>
                    <tr><td colspan="7" class="text-center py-5 text-muted">
                        Aucun bien immobilier enregistré pour le moment.<br>
                        <a href="index.php?action=ajouter_bien" class="btn btn-sm btn-outline-primary mt-3">Ajouter votre premier bien</a>
                    </td></tr>
                <?php else: foreach ($biens as $b):
                    $couleur = Affichage::couleurStatutBien($b['statut']);
                    $o = $occupants[$b['id']] ?? null;
                    $occupant = $o ? trim($o['prenom'] . ' ' . $o['nom']) : '';
                    $texte = mb_strtolower($b['code_bien'] . ' ' . $b['type'] . ' ' . $b['adresse'] . ' ' . $b['statut'] . ' ' . $occupant);
                ?>
                    <tr class="<?= $classesLignes[$couleur] ?>" data-groupe="<?= $couleur ?>" data-texte="<?= Affichage::e($texte) ?>">
                        <td class="ps-3 fw-bold"><a class="text-decoration-none text-reset" href="index.php?action=voir_bien&id=<?= (int)$b['id'] ?>"><?= Affichage::e($b['code_bien']) ?></a></td>
                        <td><?= Affichage::e($b['type']) ?></td>
                        <td class="small"><?= Affichage::e($b['adresse']) ?></td>
                        <td class="text-end text-nowrap"><?= Affichage::fcfa($b['loyer_mensuel']) ?></td>
                        <td><?= Affichage::badgeStatutBien($b['statut']) ?></td>
                        <td class="small">
                            <?php if ($o): ?>
                                <a class="text-decoration-none" href="index.php?action=voir_locataire&id=<?= (int)$o['locataire_id'] ?>"><?= Affichage::e($occupant) ?></a>
                                <?php if ($o['date_debut'] > date('Y-m-d')): ?><div class="text-muted">entrée le <?= Affichage::date($o['date_debut']) ?></div><?php endif; ?>
                            <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                        </td>
                        <td class="text-end pe-3 text-nowrap">
                            <a href="index.php?action=voir_bien&id=<?= (int)$b['id'] ?>" class="btn btn-sm btn-outline-dark" title="Voir la fiche"><i class="bi bi-eye"></i></a>
                            <a href="index.php?action=modifier_bien&id=<?= (int)$b['id'] ?>" class="btn btn-sm btn-outline-dark" title="Modifier"><i class="bi bi-pencil"></i></a>
                            <?php if ($proprio): ?>
                                <form method="POST" action="index.php?action=supprimer_bien" class="d-inline"
                                      onsubmit="return confirm(<?= Affichage::e(json_encode('Supprimer définitivement le bien ' . $b['code_bien'] . ' ? Cette action est irréversible.')) ?>);">
                                    <?= Auth::champCsrf() ?>
                                    <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                    <tr id="aucunResultat" class="d-none"><td colspan="7" class="text-center text-muted py-4">Aucun bien ne correspond à ce filtre.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$scriptPage = <<<'JS'
    let filtre = 'tous';
    const lignes = document.querySelectorAll('tbody tr[data-groupe]');
    function appliquer() {
        const q = document.getElementById('recherche').value.trim().toLowerCase();
        let visibles = 0;
        lignes.forEach(function (tr) {
            const ok = (filtre === 'tous' || tr.dataset.groupe === filtre) && (q === '' || tr.dataset.texte.includes(q));
            tr.classList.toggle('d-none', !ok);
            if (ok) { visibles++; }
        });
        document.getElementById('aucunResultat').classList.toggle('d-none', visibles > 0 || lignes.length === 0);
    }
    document.querySelectorAll('.filtre').forEach(function (b) {
        b.addEventListener('click', function () {
            document.querySelectorAll('.filtre').forEach(function (x) { x.classList.remove('active'); });
            b.classList.add('active');
            filtre = b.dataset.filtre;
            appliquer();
        });
    });
    document.getElementById('recherche').addEventListener('input', appliquer);
JS;
include __DIR__ . '/../partials/fin_page.php';
