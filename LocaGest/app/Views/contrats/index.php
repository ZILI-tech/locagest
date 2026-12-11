<?php
// Variables : $contrats (avec 'etat' et 'groupes'), $compteurs
$titrePage = 'Contrats';
$stylePage = '
    /* Contrat résilié : ligne en rouge pur (choix d\'origine conservé) */
    .ligne-resiliee, .ligne-resiliee td { background-color: #FF0000 !important; color: #FFFFFF !important; }
    .ligne-resiliee a:not(.dropdown-item) { color: #FFFFFF !important; }
    .ligne-resiliee .badge { background-color: #FFFFFF !important; color: #FF0000 !important; }
    .ligne-resiliee .btn-dark { background-color: #FFFFFF !important; color: #FF0000 !important; border-color: #FFFFFF !important; }
';
include __DIR__ . '/../partials/debut_page.php';

$onglets = [
    'tous'       => ['Tous', 'secondary'],
    'actif'      => ['En cours', 'success'],
    'fin_proche' => ['Fin proche (30 j)', 'warning'],
    'ecoule'     => ['Écoulés', 'dark'],
    'resilie'    => ['Résiliés', 'danger'],
];
$classesLignes = ['resilie' => 'ligne-resiliee', 'resiliation_prevue' => 'table-warning', 'ecoule' => 'table-danger',
                  'fin_proche' => 'table-warning', 'en_cours' => 'table-success', 'indetermine' => 'table-success'];
?>

<div class="container-xxl px-3 px-lg-4 mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="fw-bold mb-1"><i class="bi bi-file-earmark-text me-2"></i>Contrats de bail</h2>
            <p class="text-muted mb-0">Un bien ne peut pas être loué deux fois sur la même période. Une résiliation à date future laisse le bien occupé jusqu'à cette date.</p>
        </div>
        <a href="index.php?action=ajouter_contrat" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>Nouveau contrat</a>
    </div>

    <?php include __DIR__ . '/../partials/flash.php'; ?>

    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <?php foreach ($onglets as $cle => $o): ?>
            <button type="button" class="btn btn-sm btn-outline-<?= $o[1] ?> filtre-etat<?= $cle === 'tous' ? ' active' : '' ?>" data-filtre="<?= $cle ?>">
                <?= $o[0] ?> <span class="badge text-bg-light ms-1"><?= (int)$compteurs[$cle] ?></span>
            </button>
        <?php endforeach; ?>
        <div class="ms-auto" style="min-width: 240px;">
            <input type="search" class="form-control form-control-sm" id="recherche" placeholder="Rechercher : locataire, bien, n°…">
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th class="ps-3">N°</th><th>Locataire</th><th>Bien</th><th>Début</th><th>Fin</th>
                        <th class="text-end">Loyer</th><th class="text-end">Caution</th><th>État</th><th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($contrats)): ?>
                    <tr><td colspan="9" class="text-center py-5 text-muted">
                        <em>Aucun contrat n'a été trouvé.</em><br>
                        <a href="index.php?action=ajouter_contrat" class="btn btn-sm btn-outline-primary mt-3">Créer votre premier contrat</a>
                    </td></tr>
                <?php else: foreach ($contrats as $c):
                    $e = $c['etat'];
                    $nom = trim($c['locataire_nom'] . ' ' . $c['locataire_prenom']);
                    $fin = (!empty($c['date_fin']) && $c['date_fin'] > '2000-01-01') ? $c['date_fin'] : null;
                    $estResilie = in_array($e['code'], ['resilie', 'resiliation_prevue'], true);
                    $texte = mb_strtolower('#' . $c['id'] . ' ' . $nom . ' ' . $c['code_bien'] . ' ' . $e['libelle']);
                ?>
                    <tr class="<?= $classesLignes[$e['code']] ?? '' ?>" data-groupes="<?= implode(' ', $c['groupes']) ?>" data-texte="<?= Affichage::e($texte) ?>">
                        <td class="ps-3 fw-bold">#<?= (int)$c['id'] ?></td>
                        <td><a class="text-decoration-none fw-semibold text-reset" href="index.php?action=voir_locataire&id=<?= (int)$c['locataire_id'] ?>"><?= Affichage::e($nom) ?></a></td>
                        <td><a class="text-decoration-none" href="index.php?action=voir_bien&id=<?= (int)$c['bien_id'] ?>"><span class="badge bg-dark"><?= Affichage::e($c['code_bien']) ?></span></a></td>
                        <td class="text-nowrap"><?= Affichage::date($c['date_debut']) ?></td>
                        <td class="text-nowrap"><?= $fin ? Affichage::date($fin) : '<span class="fst-italic opacity-75">Indéterminée</span>' ?></td>
                        <td class="text-end text-nowrap"><?= Affichage::fcfa($c['montant_loyer']) ?></td>
                        <td class="text-end text-nowrap"><?= Affichage::fcfa($c['caution'] ?? 0) ?></td>
                        <td class="fw-semibold">
                            <?= Affichage::e($e['libelle']) ?>
                            <?php if ($estResilie && !empty($c['motif_resiliation'])): ?>
                                <div class="small fw-normal opacity-75" title="Motif de la résiliation"><?= Affichage::e(mb_strimwidth($c['motif_resiliation'], 0, 60, '…')) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end pe-3">
                            <div class="dropdown d-inline-block">
                                <button class="btn btn-sm btn-dark dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Actions</button>
                                <ul class="dropdown-menu dropdown-menu-end shadow">
                                    <li><a class="dropdown-item" href="index.php?action=imprimer_contrat&id=<?= (int)$c['id'] ?>" target="_blank">
                                        <i class="bi bi-printer text-primary me-2"></i>Imprimer le contrat</a></li>
                                    <li><a class="dropdown-item" href="index.php?action=nouveau_paiement&contrat_id=<?= (int)$c['id'] ?>">
                                        <i class="bi bi-cash-coin text-success me-2"></i>Encaisser un loyer</a></li>
                                    <li><a class="dropdown-item" href="index.php?action=paiements&contrat=<?= (int)$c['id'] ?>">
                                        <i class="bi bi-clock-history text-secondary me-2"></i>Historique des paiements</a></li>
                                    <?php if ($estResilie): ?>
                                        <li><a class="dropdown-item text-danger" href="index.php?action=imprimer_resiliation&id=<?= (int)$c['id'] ?>" target="_blank">
                                            <i class="bi bi-file-earmark-x me-2"></i>Imprimer la résiliation</a></li>
                                    <?php else: ?>
                                        <li><hr class="dropdown-divider"></li>
                                        <?php if ($fin !== null): ?>
                                            <li><a class="dropdown-item text-success fw-semibold" href="#" data-bs-toggle="modal" data-bs-target="#modalProlonger"
                                                   data-id="<?= (int)$c['id'] ?>" data-locataire="<?= Affichage::e($nom) ?>" data-bien="<?= Affichage::e($c['code_bien']) ?>"
                                                   data-fin="<?= Affichage::e($fin) ?>">
                                                <i class="bi bi-calendar-plus me-2"></i>Prolonger</a></li>
                                        <?php endif; ?>
                                        <?php if ($e['actif']): ?>
                                            <li><a class="dropdown-item text-danger fw-semibold" href="#" data-bs-toggle="modal" data-bs-target="#modalResilier"
                                                   data-id="<?= (int)$c['id'] ?>" data-locataire="<?= Affichage::e($nom) ?>" data-bien="<?= Affichage::e($c['code_bien']) ?>"
                                                   data-debut="<?= Affichage::e($c['date_debut']) ?>" data-fin="<?= Affichage::e((string)$fin) ?>">
                                                <i class="bi bi-x-octagon me-2"></i>Résilier</a></li>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                    <tr id="aucunResultat" class="d-none"><td colspan="9" class="text-center text-muted py-4">Aucun contrat ne correspond à ce filtre.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Prolongation (une seule fenêtre, remplie selon le contrat choisi) -->
<div class="modal fade" id="modalProlonger" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="index.php?action=prolonger_contrat" method="POST" class="modal-content">
            <?= Auth::champCsrf() ?>
            <input type="hidden" name="contrat_id" id="prolongerId">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Prolonger le contrat <span id="prolongerTitre"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="mb-1">Locataire : <strong id="prolongerLocataire"></strong></p>
                <p>Fin actuelle : <strong id="prolongerFinActuelle"></strong></p>
                <label class="form-label fw-semibold" for="nouvelle_date_fin">Nouvelle date de fin</label>
                <input type="date" class="form-control" id="nouvelle_date_fin" name="nouvelle_date_fin" required>
                <div class="form-text">Un contrat écoulé redevient « En cours » si la nouvelle date n'est pas passée.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-success">Enregistrer la prolongation</button>
            </div>
        </form>
    </div>
</div>

<!-- Résiliation -->
<div class="modal fade" id="modalResilier" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="index.php?action=resilier_contrat" method="POST" class="modal-content">
            <?= Auth::champCsrf() ?>
            <input type="hidden" name="contrat_id" id="resilierId">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">Résilier le contrat <span id="resilierTitre"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning small">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>Le contrat de <strong id="resilierLocataire"></strong> sera clos et le bien
                    <strong id="resilierBien"></strong> redeviendra disponible à la date d'effet (aussitôt si elle est aujourd'hui ou passée).
                    Le contrat de résiliation s'ouvrira pour impression.
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="date_resiliation">Date d'effet de la résiliation</label>
                    <input type="date" class="form-control" id="date_resiliation" name="date_resiliation" required>
                </div>
                <div>
                    <label class="form-label fw-semibold" for="motif_resiliation">Motif <span class="text-muted fw-normal">(facultatif)</span></label>
                    <textarea class="form-control" id="motif_resiliation" name="motif_resiliation" rows="2" maxlength="500" placeholder="Départ volontaire, non-paiement…"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-danger">Confirmer la résiliation</button>
            </div>
        </form>
    </div>
</div>

<?php
$scriptPage = <<<'JS'
    // Filtres par état + recherche (côté navigateur)
    let filtre = 'tous';
    const lignes = document.querySelectorAll('tbody tr[data-groupes]');
    function appliquer() {
        const q = document.getElementById('recherche').value.trim().toLowerCase();
        let visibles = 0;
        lignes.forEach(function (tr) {
            const ok = (filtre === 'tous' || tr.dataset.groupes.split(' ').includes(filtre)) && (q === '' || tr.dataset.texte.includes(q));
            tr.classList.toggle('d-none', !ok);
            if (ok) { visibles++; }
        });
        document.getElementById('aucunResultat').classList.toggle('d-none', visibles > 0 || lignes.length === 0);
    }
    document.querySelectorAll('.filtre-etat').forEach(function (b) {
        b.addEventListener('click', function () {
            document.querySelectorAll('.filtre-etat').forEach(function (x) { x.classList.remove('active'); });
            b.classList.add('active');
            filtre = b.dataset.filtre;
            appliquer();
        });
    });
    document.getElementById('recherche').addEventListener('input', appliquer);

    function lendemain(iso) { const d = new Date(iso + 'T00:00:00'); d.setDate(d.getDate() + 1); return d.toISOString().slice(0, 10); }
    function dateFr(iso) { const p = iso.split('-'); return p[2] + '/' + p[1] + '/' + p[0]; }
    function aujourdhui() { const d = new Date(); d.setMinutes(d.getMinutes() - d.getTimezoneOffset()); return d.toISOString().slice(0, 10); }

    document.getElementById('modalProlonger').addEventListener('show.bs.modal', function (e) {
        const d = e.relatedTarget.dataset;
        document.getElementById('prolongerId').value = d.id;
        document.getElementById('prolongerTitre').textContent = '#' + d.id + ' (' + d.bien + ')';
        document.getElementById('prolongerLocataire').textContent = d.locataire;
        document.getElementById('prolongerFinActuelle').textContent = dateFr(d.fin);
        const champ = document.getElementById('nouvelle_date_fin');
        champ.min = lendemain(d.fin);
        champ.value = '';
    });

    document.getElementById('modalResilier').addEventListener('show.bs.modal', function (e) {
        const d = e.relatedTarget.dataset;
        document.getElementById('resilierId').value = d.id;
        document.getElementById('resilierTitre').textContent = '#' + d.id;
        document.getElementById('resilierLocataire').textContent = d.locataire;
        document.getElementById('resilierBien').textContent = d.bien;
        const champ = document.getElementById('date_resiliation');
        champ.min = d.debut;
        champ.max = d.fin || '';
        let v = aujourdhui();
        if (v < d.debut) { v = d.debut; }
        if (d.fin && v > d.fin) { v = d.fin; }
        champ.value = v;
        document.getElementById('motif_resiliation').value = '';
    });
JS;
include __DIR__ . '/../partials/fin_page.php';
