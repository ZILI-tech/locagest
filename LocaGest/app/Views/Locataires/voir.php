<?php
// Variables : $locataire, $contrats (avec 'etat'), $situations [contrat_id => suivi du loyer], $totalDu,
//             $paiements (['lignes', 'total', 'somme'])
$nomComplet = trim($locataire['prenom'] . ' ' . $locataire['nom']);
$titrePage = $nomComplet;
include __DIR__ . '/../partials/debut_page.php';

$proprio = Auth::estProprietaire();
$aUnBail = false;
foreach ($contrats as $c) { if ($c['etat']['actif']) { $aUnBail = true; break; } }
?>

<div class="container-xxl px-3 px-lg-4 mb-5">
    <a href="index.php?action=liste_locataires" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Retour à la liste des locataires</a>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 mb-3">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold" style="width:56px;height:56px;font-size:1.3rem;">
                <?= Affichage::e(mb_strtoupper(mb_substr($locataire['prenom'], 0, 1) . mb_substr($locataire['nom'], 0, 1))) ?>
            </div>
            <div>
                <h2 class="fw-bold mb-0"><?= Affichage::e($locataire['nom'] . ' ' . $locataire['prenom']) ?></h2>
                <div class="text-muted small"><?= $aUnBail ? '<span class="badge text-bg-success">Bail en cours</span>' : '<span class="badge text-bg-secondary">Aucun bail en cours</span>' ?>
                    <?php if (!empty($locataire['created_at'])): ?> · inscrit le <?= Affichage::date(substr($locataire['created_at'], 0, 10)) ?><?php endif; ?></div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="index.php?action=modifier_locataire&id=<?= (int)$locataire['id'] ?>" class="btn btn-outline-primary"><i class="bi bi-pencil-square me-1"></i>Modifier</a>
            <a href="index.php?action=ajouter_contrat&locataire_id=<?= (int)$locataire['id'] ?>" class="btn btn-primary"><i class="bi bi-file-earmark-plus me-1"></i>Nouveau contrat</a>
            <?php if ($proprio && empty($contrats)): ?>
                <form method="POST" action="index.php?action=supprimer_locataire" class="d-inline"
                      onsubmit="return confirm(<?= Affichage::e(json_encode('Supprimer définitivement ' . $nomComplet . ' ?')) ?>);">
                    <?= Auth::champCsrf() ?>
                    <input type="hidden" name="id" value="<?= (int)$locataire['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Supprimer</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php include __DIR__ . '/../partials/flash.php'; ?>

    <div class="row g-3 mb-3">
        <!-- Coordonnées -->
        <div class="col-lg-4">
            <div class="panel p-3 h-100">
                <div class="section-label mb-3">Coordonnées</div>
                <div class="mb-3"><span class="detail-label"><i class="bi bi-telephone-fill me-1"></i>Téléphone</span>
                    <div class="detail-value"><a class="text-decoration-none" href="tel:<?= Affichage::e(preg_replace('/[^0-9+]/', '', $locataire['telephone'])) ?>"><?= Affichage::e($locataire['telephone']) ?></a></div></div>
                <div class="mb-3"><span class="detail-label"><i class="bi bi-envelope-at-fill me-1"></i>Email</span>
                    <div class="detail-value"><?= !empty($locataire['email']) ? '<a class="text-decoration-none" href="mailto:' . Affichage::e($locataire['email']) . '">' . Affichage::e($locataire['email']) . '</a>' : '<span class="text-muted">Non renseigné</span>' ?></div></div>
                <div><span class="detail-label"><i class="bi bi-person-vcard me-1"></i>Pièce d'identité (CNI / passeport)</span>
                    <div class="detail-value"><?= Affichage::e($locataire['piece_id']) ?></div></div>
            </div>
        </div>

        <!-- Situation des loyers -->
        <div class="col-lg-8">
            <div class="panel p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="section-label">Situation des loyers</div>
                    <?php if ($totalDu > 0): ?><span class="badge text-bg-danger fs-6">Reste dû : <?= Affichage::fcfa($totalDu) ?></span><?php endif; ?>
                </div>
                <?php if (empty($situations)): ?>
                    <div class="text-muted small"><i class="bi bi-check-circle text-success me-1"></i>Aucun loyer à encaisser pour ce locataire.</div>
                <?php else: ?>
                    <?php foreach ($situations as $contratId => $s): ?>
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 border-bottom">
                            <div>
                                <span class="badge bg-dark me-1"><?= Affichage::e($s['code_bien']) ?></span>
                                contrat #<?= (int)$contratId ?> · <?= Affichage::fcfa($s['montant_loyer']) ?> / mois
                                <div class="small mt-1"><?= Affichage::badgeEtat($s) ?> échéance du <?= Affichage::date($s['prochaine_echeance']) ?>
                                    <?php if ((int)$s['nb_echus'] > 0): ?><span class="text-danger fw-semibold"> · <?= (int)$s['nb_echus'] ?> impayée(s) : <?= Affichage::fcfa($s['montant_du']) ?></span><?php endif; ?>
                                </div>
                            </div>
                            <a href="index.php?action=nouveau_paiement&contrat_id=<?= (int)$contratId ?>" class="btn btn-sm btn-primary"><i class="bi bi-cash me-1"></i>Encaisser</a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                <div class="small text-muted mt-3">Total payé à ce jour : <strong class="text-success"><?= Affichage::fcfa($paiements['somme']) ?></strong>
                    (<?= (int)$paiements['total'] ?> paiement<?= $paiements['total'] > 1 ? 's' : '' ?>)</div>
            </div>
        </div>
    </div>

    <!-- Contrats -->
    <div class="panel mb-3">
        <div class="p-3 pb-2"><div class="section-label">Contrats (<?= count($contrats) ?>)</div></div>
        <?php if (empty($contrats)): ?>
            <div class="text-muted small px-3 pb-3">Aucun contrat pour ce locataire. <a href="index.php?action=ajouter_contrat&locataire_id=<?= (int)$locataire['id'] ?>">Établir un contrat</a></div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th class="ps-3">N°</th><th>Bien</th><th>Début</th><th>Fin</th><th class="text-end">Loyer</th><th class="text-end">Caution</th><th>État</th><th class="text-end pe-3"></th></tr></thead>
                    <tbody>
                    <?php foreach ($contrats as $c): ?>
                        <tr>
                            <td class="ps-3 fw-semibold">#<?= (int)$c['id'] ?></td>
                            <td><a href="index.php?action=voir_bien&id=<?= (int)$c['bien_id'] ?>" class="badge bg-dark text-decoration-none"><?= Affichage::e($c['code_bien']) ?></a>
                                <span class="small text-muted"><?= Affichage::e($c['bien_type']) ?></span></td>
                            <td><?= Affichage::date($c['date_debut']) ?></td>
                            <td><?= !empty($c['date_fin']) && $c['date_fin'] > '2000-01-01' ? Affichage::date($c['date_fin']) : '<span class="text-muted fst-italic">indéterminée</span>' ?></td>
                            <td class="text-end text-nowrap"><?= Affichage::fcfa($c['montant_loyer']) ?></td>
                            <td class="text-end text-nowrap"><?= Affichage::fcfa($c['caution']) ?></td>
                            <td><?= Affichage::badgeContrat($c) ?></td>
                            <td class="text-end pe-3 text-nowrap">
                                <a href="index.php?action=imprimer_contrat&id=<?= (int)$c['id'] ?>" target="_blank" class="btn btn-sm btn-link p-0" title="Imprimer le contrat"><i class="bi bi-printer"></i></a>
                                <a href="index.php?action=paiements&contrat=<?= (int)$c['id'] ?>" class="btn btn-sm btn-link p-0 ms-2" title="Paiements de ce contrat"><i class="bi bi-clock-history"></i></a>
                                <?php if (in_array($c['etat']['code'], ['resilie', 'resiliation_prevue'], true)): ?>
                                    <a href="index.php?action=imprimer_resiliation&id=<?= (int)$c['id'] ?>" target="_blank" class="btn btn-sm btn-link text-danger p-0 ms-2" title="Contrat de résiliation"><i class="bi bi-file-earmark-x"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- Paiements -->
    <div class="panel">
        <div class="p-3 pb-2"><div class="section-label">Derniers paiements</div></div>
        <?php if (empty($paiements['lignes'])): ?>
            <div class="text-muted small px-3 pb-3">Aucun paiement enregistré.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th class="ps-3">Payé le</th><th>Bien</th><th>Période couverte</th><th class="text-end">Montant</th><th>Mode</th><th class="pe-3">Reçu</th></tr></thead>
                    <tbody>
                    <?php foreach ($paiements['lignes'] as $p): ?>
                        <tr>
                            <td class="ps-3"><?= Affichage::date($p['date_paiement']) ?></td>
                            <td><span class="badge bg-dark"><?= Affichage::e($p['code_bien']) ?></span></td>
                            <td class="small">du <?= Affichage::date($p['periode_debut']) ?> au <?= Affichage::date($p['periode_fin']) ?></td>
                            <td class="text-end text-nowrap"><?= Affichage::fcfa($p['montant']) ?></td>
                            <td class="small"><?= Affichage::e($p['mode_paiement']) ?></td>
                            <td class="pe-3 small"><a href="index.php?action=imprimer_recu&id=<?= (int)$p['id'] ?>" target="_blank" class="text-decoration-none"><?= Affichage::e($p['numero_recu']) ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../partials/fin_page.php'; ?>
