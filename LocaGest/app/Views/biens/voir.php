<?php
// Variables : $bien, $contrats (avec 'etat'), $contratActuel, $suivi (situation du loyer ou null),
//             $paiements (['lignes', 'total', 'somme']), $releves, $nbReleves
$titrePage = 'Bien ' . $bien['code_bien'];
include __DIR__ . '/../partials/debut_page.php';

$proprio = Auth::estProprietaire();
$typesReleve = ['periodique' => 'Périodique', 'entree' => 'Entrée', 'sortie' => 'Sortie'];
$num = function ($v) { return $v === null ? '<span class="text-muted">—</span>' : Affichage::e(rtrim(rtrim(number_format((float)$v, 2, ',', ' '), '0'), ',')); };
$supprimable = empty($contrats) && (int)$nbReleves === 0;
?>

<div class="container-xxl px-3 px-lg-4 mb-5">
    <a href="index.php?action=liste_biens" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Retour à la liste des biens</a>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 mb-3">
        <div>
            <h2 class="fw-bold mb-1"><i class="bi bi-house-door text-primary me-2"></i><?= Affichage::e($bien['code_bien']) ?>
                <?= Affichage::badgeStatutBien($bien['statut']) ?></h2>
            <div class="text-muted"><?= Affichage::e($bien['type']) ?> · <?= Affichage::e($bien['adresse']) ?></div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="index.php?action=releves&bien=<?= urlencode($bien['code_bien']) ?>" class="btn btn-outline-secondary"><i class="bi bi-speedometer2 me-1"></i>Saisir un relevé</a>
            <a href="index.php?action=modifier_bien&id=<?= (int)$bien['id'] ?>" class="btn btn-outline-primary"><i class="bi bi-pencil-square me-1"></i>Modifier</a>
            <?php if (!$contratActuel): ?>
                <a href="index.php?action=ajouter_contrat&bien_id=<?= (int)$bien['id'] ?>" class="btn btn-primary"><i class="bi bi-file-earmark-plus me-1"></i>Établir un contrat</a>
            <?php endif; ?>
            <?php if ($proprio && $supprimable): ?>
                <form method="POST" action="index.php?action=supprimer_bien" class="d-inline"
                      onsubmit="return confirm(<?= Affichage::e(json_encode('Supprimer définitivement le bien ' . $bien['code_bien'] . ' ?')) ?>);">
                    <?= Auth::champCsrf() ?>
                    <input type="hidden" name="id" value="<?= (int)$bien['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Supprimer</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php include __DIR__ . '/../partials/flash.php'; ?>

    <div class="row g-3 mb-3">
        <!-- Informations -->
        <div class="col-lg-4">
            <div class="panel p-3 h-100">
                <div class="section-label mb-3">Informations</div>
                <div class="mb-3"><span class="detail-label">Code</span><div class="detail-value"><?= Affichage::e($bien['code_bien']) ?></div></div>
                <div class="mb-3"><span class="detail-label">Type</span><div class="detail-value"><?= Affichage::e($bien['type']) ?></div></div>
                <div class="mb-3"><span class="detail-label"><i class="bi bi-geo-alt me-1"></i>Adresse</span><div class="detail-value"><?= Affichage::e($bien['adresse']) ?></div></div>
                <div class="mb-3"><span class="detail-label">Loyer de référence</span><div class="detail-value text-success fw-bold"><?= Affichage::fcfa($bien['loyer_mensuel']) ?></div></div>
                <?php if (!empty($bien['created_at'])): ?>
                    <div class="small text-muted">Ajouté le <?= Affichage::date(substr($bien['created_at'], 0, 10)) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Location en cours -->
        <div class="col-lg-8">
            <div class="panel p-3 h-100">
                <div class="section-label mb-3">Location en cours</div>
                <?php if (!$contratActuel): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-door-open fs-2 d-block mb-2"></i>Aucun locataire actuellement.
                        <?php if (mb_stripos((string)$bien['statut'], 'maint') === false): ?>
                            <div class="mt-2"><a href="index.php?action=ajouter_contrat&bien_id=<?= (int)$bien['id'] ?>" class="btn btn-sm btn-primary">Établir un contrat</a></div>
                        <?php endif; ?>
                    </div>
                <?php else: $c = $contratActuel; ?>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <span class="detail-label">Locataire</span>
                            <div class="detail-value"><a class="text-decoration-none" href="index.php?action=voir_locataire&id=<?= (int)$c['locataire_id'] ?>">
                                <?= Affichage::e(trim($c['prenom_locataire'] . ' ' . $c['nom_locataire'])) ?></a></div>
                            <div class="small text-muted"><i class="bi bi-telephone me-1"></i><?= Affichage::e($c['locataire_telephone']) ?></div>
                        </div>
                        <div class="col-sm-6">
                            <span class="detail-label">Contrat #<?= (int)$c['id'] ?></span>
                            <div class="detail-value">du <?= Affichage::date($c['date_debut']) ?>
                                <?= !empty($c['date_fin']) && $c['date_fin'] > '2000-01-01' ? 'au ' . Affichage::date($c['date_fin']) : '(durée indéterminée)' ?></div>
                            <?= Affichage::badgeContrat($c) ?>
                        </div>
                        <div class="col-sm-6">
                            <span class="detail-label">Loyer / caution</span>
                            <div class="detail-value"><?= Affichage::fcfa($c['montant_loyer']) ?> <span class="text-muted small">/ <?= Affichage::fcfa($c['caution']) ?></span></div>
                        </div>
                        <div class="col-sm-6">
                            <span class="detail-label">Situation du loyer</span>
                            <?php if ($suivi && $suivi['etat'] !== 'termine'): ?>
                                <div><?= Affichage::badgeEtat($suivi) ?> <span class="small">échéance du <?= Affichage::date($suivi['prochaine_echeance']) ?></span></div>
                                <?php if ((int)$suivi['nb_echus'] > 0): ?>
                                    <div class="small text-danger fw-semibold mt-1"><?= (int)$suivi['nb_echus'] ?> échéance(s) impayée(s) · <?= Affichage::fcfa($suivi['montant_du']) ?></div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="small text-muted">Rien à encaisser.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <a href="index.php?action=nouveau_paiement&contrat_id=<?= (int)$c['id'] ?>" class="btn btn-sm btn-primary"><i class="bi bi-cash me-1"></i>Encaisser un loyer</a>
                        <a href="index.php?action=imprimer_contrat&id=<?= (int)$c['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer me-1"></i>Contrat</a>
                        <a href="index.php?action=paiements&contrat=<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-clock-history me-1"></i>Paiements</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Historique des contrats -->
    <div class="panel mb-3">
        <div class="p-3 pb-2 d-flex justify-content-between align-items-center">
            <div class="section-label">Historique des contrats (<?= count($contrats) ?>)</div>
        </div>
        <?php if (empty($contrats)): ?>
            <div class="text-muted small px-3 pb-3">Ce bien n'a encore jamais été loué.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th class="ps-3">N°</th><th>Locataire</th><th>Début</th><th>Fin</th><th class="text-end">Loyer</th><th>État</th><th class="text-end pe-3"></th></tr></thead>
                    <tbody>
                    <?php foreach ($contrats as $c): ?>
                        <tr>
                            <td class="ps-3 fw-semibold">#<?= (int)$c['id'] ?></td>
                            <td><a class="text-decoration-none" href="index.php?action=voir_locataire&id=<?= (int)$c['locataire_id'] ?>"><?= Affichage::e(trim($c['prenom_locataire'] . ' ' . $c['nom_locataire'])) ?></a></td>
                            <td><?= Affichage::date($c['date_debut']) ?></td>
                            <td><?= !empty($c['date_fin']) && $c['date_fin'] > '2000-01-01' ? Affichage::date($c['date_fin']) : '<span class="text-muted fst-italic">indéterminée</span>' ?></td>
                            <td class="text-end text-nowrap"><?= Affichage::fcfa($c['montant_loyer']) ?></td>
                            <td><?= Affichage::badgeContrat($c) ?></td>
                            <td class="text-end pe-3 text-nowrap">
                                <a href="index.php?action=imprimer_contrat&id=<?= (int)$c['id'] ?>" target="_blank" class="btn btn-sm btn-link p-0" title="Imprimer le contrat"><i class="bi bi-printer"></i></a>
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

    <div class="row g-3">
        <!-- Derniers relevés -->
        <div class="col-lg-6">
            <div class="panel h-100">
                <div class="p-3 pb-2 d-flex justify-content-between align-items-center">
                    <div class="section-label">Derniers relevés de compteurs</div>
                    <?php if ($proprio && $nbReleves > 0): ?>
                        <a href="index.php?action=historique_releves&bien=<?= urlencode($bien['code_bien']) ?>" class="small text-decoration-none">Tout l'historique (<?= (int)$nbReleves ?>) →</a>
                    <?php endif; ?>
                </div>
                <?php if (empty($releves)): ?>
                    <div class="text-muted small px-3 pb-3">Aucun relevé pour ce bien. <a href="index.php?action=releves&bien=<?= urlencode($bien['code_bien']) ?>">Saisir un relevé</a></div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light"><tr><th class="ps-3">Date</th><th>Type</th><th class="text-end">Élec (kWh)</th><th class="text-end">Eau (m³)</th><th class="text-center pe-3">Photos</th></tr></thead>
                            <tbody>
                            <?php foreach ($releves as $r): ?>
                                <tr>
                                    <td class="ps-3"><?= Affichage::date($r['date_releve']) ?></td>
                                    <td class="small"><?= Affichage::e($typesReleve[$r['type_releve'] ?? 'periodique'] ?? '') ?></td>
                                    <td class="text-end"><?= $num($r['index_elec']) ?></td>
                                    <td class="text-end"><?= $num($r['index_eau']) ?></td>
                                    <td class="text-center pe-3 text-nowrap">
                                        <?php if (!empty($r['photo_elec'])): ?><a href="<?= Affichage::e($r['photo_elec']) ?>" target="_blank" rel="noopener" class="text-warning me-1" title="Compteur d'électricité"><i class="bi bi-lightning-fill"></i></a><?php endif; ?>
                                        <?php if (!empty($r['photo_eau'])): ?><a href="<?= Affichage::e($r['photo_eau']) ?>" target="_blank" rel="noopener" class="text-info" title="Compteur d'eau"><i class="bi bi-droplet-fill"></i></a><?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Derniers paiements -->
        <div class="col-lg-6">
            <div class="panel h-100">
                <div class="p-3 pb-2 d-flex justify-content-between align-items-center">
                    <div class="section-label">Derniers loyers encaissés</div>
                    <?php if ($paiements['total'] > 0): ?>
                        <a href="index.php?action=paiements&bien=<?= urlencode($bien['code_bien']) ?>" class="small text-decoration-none">Tous les paiements (<?= (int)$paiements['total'] ?>) →</a>
                    <?php endif; ?>
                </div>
                <?php if (empty($paiements['lignes'])): ?>
                    <div class="text-muted small px-3 pb-3">Aucun loyer encaissé pour ce bien.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light"><tr><th class="ps-3">Payé le</th><th>Locataire</th><th class="text-end">Montant</th><th class="pe-3">Reçu</th></tr></thead>
                            <tbody>
                            <?php foreach ($paiements['lignes'] as $p): ?>
                                <tr>
                                    <td class="ps-3"><?= Affichage::date($p['date_paiement']) ?></td>
                                    <td class="small"><?= Affichage::e(trim($p['locataire_prenom'] . ' ' . $p['locataire_nom'])) ?></td>
                                    <td class="text-end text-nowrap"><?= Affichage::fcfa($p['montant']) ?></td>
                                    <td class="pe-3 small"><a href="index.php?action=imprimer_recu&id=<?= (int)$p['id'] ?>" target="_blank" class="text-decoration-none"><?= Affichage::e($p['numero_recu']) ?></a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="small text-muted px-3 py-2">Total encaissé sur ce bien : <strong class="text-success"><?= Affichage::fcfa($paiements['somme']) ?></strong></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../partials/fin_page.php'; ?>
