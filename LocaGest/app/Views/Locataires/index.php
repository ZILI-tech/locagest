<?php
// Variables : $locataires, $logements [locataire_id => contrats actifs]
$titrePage = 'Locataires';
include __DIR__ . '/../partials/debut_page.php';

$proprio = Auth::estProprietaire();
$nbAvecLogement = 0;
foreach ($locataires as $l) { if (!empty($logements[$l['id']])) { $nbAvecLogement++; } }
$onglets = ['tous' => ['Tous', 'secondary', count($locataires)], 'loge' => ['Avec un bail en cours', 'success', $nbAvecLogement],
            'sans' => ['Sans bail en cours', 'dark', count($locataires) - $nbAvecLogement]];
?>

<div class="container-xxl px-3 px-lg-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="fw-bold mb-0"><i class="bi bi-people me-2"></i>Locataires</h2>
        <a href="index.php?action=ajouter_locataire" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Nouveau locataire</a>
    </div>

    <?php include __DIR__ . '/../partials/flash.php'; ?>

    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <?php foreach ($onglets as $cle => $o): ?>
            <button type="button" class="btn btn-sm btn-outline-<?= $o[1] ?> filtre<?= $cle === 'tous' ? ' active' : '' ?>" data-filtre="<?= $cle ?>">
                <?= $o[0] ?> <span class="badge text-bg-light ms-1"><?= (int)$o[2] ?></span>
            </button>
        <?php endforeach; ?>
        <div class="ms-auto" style="min-width: 240px;">
            <input type="search" class="form-control form-control-sm" id="recherche" placeholder="Rechercher : nom, téléphone, pièce, bien…">
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
                <thead class="table-light">
                    <tr><th class="ps-3">Nom &amp; prénom</th><th>Téléphone</th><th>Email</th><th>Pièce d'identité</th><th>Bien loué</th><th class="text-end pe-3">Actions</th></tr>
                </thead>
                <tbody>
                <?php if (empty($locataires)): ?>
                    <tr><td colspan="6" class="text-center py-5 text-muted">
                        Aucun locataire enregistré pour le moment.<br>
                        <a href="index.php?action=ajouter_locataire" class="btn btn-sm btn-outline-primary mt-3">Ajouter votre premier locataire</a>
                    </td></tr>
                <?php else: foreach ($locataires as $l):
                    $baux = $logements[$l['id']] ?? [];
                    $codes = array_map(function ($c) { return $c['code_bien']; }, $baux);
                    $texte = mb_strtolower($l['nom'] . ' ' . $l['prenom'] . ' ' . $l['telephone'] . ' ' . ($l['email'] ?? '') . ' ' . $l['piece_id'] . ' ' . implode(' ', $codes));
                ?>
                    <tr data-groupe="<?= empty($baux) ? 'sans' : 'loge' ?>" data-texte="<?= Affichage::e($texte) ?>">
                        <td class="ps-3 fw-bold"><a class="text-decoration-none text-reset" href="index.php?action=voir_locataire&id=<?= (int)$l['id'] ?>"><?= Affichage::e($l['nom'] . ' ' . $l['prenom']) ?></a></td>
                        <td class="text-nowrap"><a class="text-decoration-none" href="tel:<?= Affichage::e(preg_replace('/[^0-9+]/', '', $l['telephone'])) ?>"><?= Affichage::e($l['telephone']) ?></a></td>
                        <td class="small">
                            <?php if (!empty($l['email'])): ?>
                                <a href="mailto:<?= Affichage::e($l['email']) ?>"><?= Affichage::e($l['email']) ?></a>
                            <?php else: ?><span class="text-muted fst-italic">Non renseigné</span><?php endif; ?>
                        </td>
                        <td class="small"><?= Affichage::e($l['piece_id']) ?></td>
                        <td>
                            <?php if (empty($baux)): ?><span class="text-muted">—</span>
                            <?php else: foreach ($baux as $c): ?>
                                <a href="index.php?action=voir_bien&id=<?= (int)$c['bien_id'] ?>" class="badge bg-dark text-decoration-none"><?= Affichage::e($c['code_bien']) ?></a>
                            <?php endforeach; endif; ?>
                        </td>
                        <td class="text-end pe-3 text-nowrap">
                            <a href="index.php?action=voir_locataire&id=<?= (int)$l['id'] ?>" class="btn btn-sm btn-outline-info" title="Voir la fiche"><i class="bi bi-eye"></i></a>
                            <a href="index.php?action=modifier_locataire&id=<?= (int)$l['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Modifier"><i class="bi bi-pencil"></i></a>
                            <?php if ($proprio): ?>
                                <form method="POST" action="index.php?action=supprimer_locataire" class="d-inline"
                                      onsubmit="return confirm(<?= Affichage::e(json_encode('Supprimer définitivement ' . $l['prenom'] . ' ' . $l['nom'] . ' ?')) ?>);">
                                    <?= Auth::champCsrf() ?>
                                    <input type="hidden" name="id" value="<?= (int)$l['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                    <tr id="aucunResultat" class="d-none"><td colspan="6" class="text-center text-muted py-4">Aucun locataire ne correspond à ce filtre.</td></tr>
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
