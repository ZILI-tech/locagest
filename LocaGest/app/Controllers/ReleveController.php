<?php
require_once __DIR__ . '/../Helpers/Auth.php';
require_once __DIR__ . '/../Models/CompteurModel.php';
require_once __DIR__ . '/../Models/JournalModel.php';

class ReleveController {
    // Dossier de stockage des photos (sur le disque) et chemin relatif enregistré en base (utilisé dans les liens)
    const DOSSIER_PHOTOS  = __DIR__ . '/../../public/uploads/releves/';
    const CHEMIN_RELATIF  = 'public/uploads/releves/';
    const TAILLE_MAX_PHOTO = 5242880; // 5 Mo
    const TYPES_IMAGES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private $db;
    private $compteurModel;
    private $journal;

    public function __construct($pdo) {
        $this->db = $pdo;
        $this->compteurModel = new CompteurModel($pdo);
        $this->journal = new JournalModel($pdo);
    }

    // Affiche la page avec le formulaire
    public function index() {
        $this->afficherVue();
    }

    // Traite l'envoi du formulaire
    public function store() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=releves');
            exit;
        }

        // Quand les fichiers dépassent post_max_size, PHP vide $_POST ET $_FILES sans aucune erreur
        if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $this->afficherVue(["Les photos sont trop volumineuses pour le serveur (limite : " . ini_get('post_max_size') . "). Réessayez avec des photos plus légères."]);
            return;
        }

        $erreurs = [];

        // Jeton anti-falsification : le relevé doit venir du formulaire de LocaGest
        if (!Auth::csrfValide()) {
            $this->afficherVue(["Votre session a expiré. Veuillez ressaisir le relevé."]);
            return;
        }

        // --- Récupération et nettoyage ---
        $texte = function ($cle) { return (isset($_POST[$cle]) && is_string($_POST[$cle])) ? trim($_POST[$cle]) : ''; };
        $bien_code   = $texte('bien_code');
        $date_releve = $texte('date_releve');
        $type_releve = $texte('type_releve') !== '' ? $texte('type_releve') : 'periodique';
        $remplace    = !empty($_POST['compteur_remplace']);
        $saisie = [
            'eau'  => str_replace(',', '.', $texte('index_eau')),
            'elec' => str_replace(',', '.', $texte('index_elec'))
        ];
        $libelles = ['eau' => 'eau', 'elec' => 'électricité'];

        // --- Validation du bien ---
        if ($bien_code === '') {
            $erreurs[] = "Veuillez sélectionner un bien.";
        } elseif (!$this->compteurModel->bienExiste($bien_code)) {
            $erreurs[] = "Ce bien n'existe pas.";
        }

        // --- Validation de la date ---
        $d = DateTime::createFromFormat('Y-m-d', $date_releve);
        if (!$d || $d->format('Y-m-d') !== $date_releve) {
            $erreurs[] = "La date du relevé est invalide.";
        } elseif ($date_releve > date('Y-m-d')) {
            $erreurs[] = "La date du relevé ne peut pas être dans le futur.";
        }

        if (!in_array($type_releve, CompteurModel::TYPES_RELEVE, true)) {
            $type_releve = 'periodique';
        }

        // --- Validation des index (chacun est optionnel, mais il en faut au moins un) ---
        $valeurs = ['eau' => null, 'elec' => null];
        foreach ($saisie as $compteur => $brut) {
            if ($brut === '') {
                continue;
            }
            if (!is_numeric($brut) || (float)$brut < 0) {
                $erreurs[] = "L'index " . $libelles[$compteur] . " doit être un nombre positif.";
                continue;
            }
            $valeurs[$compteur] = (float)$brut;
        }
        if ($valeurs['eau'] === null && $valeurs['elec'] === null && empty($erreurs)) {
            $erreurs[] = "Saisissez au moins un index (eau ou électricité).";
        }

        // --- Cohérence avec l'historique (sauf compteur remplacé / remis à zéro) ---
        if (empty($erreurs) && !$remplace) {
            foreach ($valeurs as $compteur => $valeur) {
                if ($valeur === null) {
                    continue;
                }
                $enc = $this->compteurModel->getIndexEncadrants($bien_code, $compteur, $date_releve);
                if ($enc['avant'] !== null && $valeur < $enc['avant']) {
                    $erreurs[] = "L'index " . $libelles[$compteur] . " (" . $valeur . ") est inférieur au relevé précédent (" . $enc['avant'] . "). Faute de frappe ? Sinon cochez « Compteur remplacé ».";
                }
                if ($enc['apres'] !== null && $valeur > $enc['apres']) {
                    $erreurs[] = "L'index " . $libelles[$compteur] . " (" . $valeur . ") est supérieur à un relevé ultérieur déjà enregistré (" . $enc['apres'] . ").";
                }
            }
        }

        // --- Photo obligatoire pour chaque index saisi ---
        $photos = [];
        foreach ($valeurs as $compteur => $valeur) {
            if ($valeur === null) {
                continue;
            }
            $res = $this->validerPhoto('photo_' . $compteur, $libelles[$compteur]);
            if (is_string($res)) {
                $erreurs[] = $res;
            } else {
                $photos[$compteur] = $res;
            }
        }

        // --- Erreurs : on réaffiche le formulaire avec les valeurs saisies ---
        if (!empty($erreurs)) {
            // Un relevé refusé est tracé : le propriétaire voit les tentatives (ex. index inférieur au précédent)
            $this->journal->enregistrer(Auth::id(), Auth::nom(), 'releve_refuse', trim($bien_code . ' — ' . $erreurs[0]));
            $old = [
                'bien_code' => $bien_code, 'date_releve' => $date_releve, 'type_releve' => $type_releve,
                'index_eau' => $texte('index_eau'), 'index_elec' => $texte('index_elec'),
                'compteur_remplace' => $remplace
            ];
            $this->afficherVue($erreurs, $old);
            return;
        }

        // --- Tout est valide : on enregistre les photos puis le relevé ---
        $chemins = ['eau' => null, 'elec' => null];
        $fichiersEcrits = [];
        foreach ($photos as $compteur => $photo) {
            $nom = $this->enregistrerPhoto($photo);
            if ($nom === null) {
                $this->supprimerFichiers($fichiersEcrits);
                $this->afficherVue(["Impossible d'enregistrer la photo du compteur " . $libelles[$compteur] . " sur le serveur (droits d'écriture sur public/uploads/releves ?)."], [
                    'bien_code' => $bien_code, 'date_releve' => $date_releve, 'type_releve' => $type_releve,
                    'index_eau' => $texte('index_eau'), 'index_elec' => $texte('index_elec'),
                    'compteur_remplace' => $remplace
                ]);
                return;
            }
            $fichiersEcrits[] = $nom;
            $chemins[$compteur] = self::CHEMIN_RELATIF . $nom;
        }

        // Auteur réel du relevé : l'utilisateur connecté
        $utilisateur = Auth::nom();

        try {
            $this->compteurModel->ajouterReleve($bien_code, $date_releve, $valeurs['eau'], $valeurs['elec'], $utilisateur, $type_releve, $chemins['eau'], $chemins['elec']);
        } catch (Exception $e) {
            $this->supprimerFichiers($fichiersEcrits); // pas de photo orpheline si la base refuse
            throw $e;
        }

        $detail = $bien_code . ' · ' . $date_releve
                . ($valeurs['elec'] !== null ? ' · élec ' . $valeurs['elec'] : '')
                . ($valeurs['eau'] !== null ? ' · eau ' . $valeurs['eau'] : '')
                . ' · ' . count($photos) . ' photo(s)'
                . ($remplace ? ' · compteur remplacé' : '');
        $this->journal->enregistrer(Auth::id(), Auth::nom(), 'releve_enregistre', $detail);

        header('Location: index.php?action=releves&success=1');
        exit;
    }

    // -------------------------------------------------------------------------
    // HISTORIQUE CONSULTABLE
    // -------------------------------------------------------------------------

    // Lit et nettoie les filtres passés dans l'URL (GET)
    private function lireFiltres() {
        $date = function ($v) {
            $v = trim((string)$v);
            $d = DateTime::createFromFormat('Y-m-d', $v);
            return ($d && $d->format('Y-m-d') === $v) ? $v : '';
        };
        $compteur = $_GET['compteur'] ?? '';
        $type = $_GET['type'] ?? '';
        return [
            'bien'       => trim((string)($_GET['bien'] ?? '')),
            'compteur'   => in_array($compteur, ['eau', 'elec'], true) ? $compteur : '',
            'du'         => $date($_GET['du'] ?? ''),
            'au'         => $date($_GET['au'] ?? ''),
            'type'       => in_array($type, CompteurModel::TYPES_RELEVE, true) ? $type : '',
            'sans_photo' => !empty($_GET['sans_photo']) ? 1 : 0,
            'antidate'   => !empty($_GET['antidate']) ? 1 : 0
        ];
    }

    // Page "Historique des relevés" : filtres, consommation, alertes, photos, pagination
    public function historique() {
        $filtres = $this->lireFiltres();
        $parPage = 25;
        $page = max(1, (int)($_GET['page'] ?? 1));

        $res = $this->compteurModel->rechercherReleves($filtres, $parPage, ($page - 1) * $parPage);
        $totalPages = max(1, (int)ceil($res['total'] / $parPage));
        if ($page > $totalPages) {
            $page = $totalPages;
            $res = $this->compteurModel->rechercherReleves($filtres, $parPage, ($page - 1) * $parPage);
        }

        $lignes = $res['lignes'];
        $total = $res['total'];
        $biens = $this->db->query("SELECT code_bien FROM biens ORDER BY code_bien ASC")->fetchAll(PDO::FETCH_COLUMN);
        $aDateSaisie = $this->compteurModel->colonneReleveExiste('created_at');
        $filtresActifs = array_filter($filtres, function ($v) { return $v !== '' && $v !== 0; });
        $typesLabels = ['periodique' => 'Périodique', 'entree' => "Entrée d'un locataire", 'sortie' => "Sortie d'un locataire"];

        $flash = Auth::lireFlash();

        require __DIR__ . '/../Views/releves/historique.php';
    }

    // Export CSV (ouvrable dans Excel) des relevés correspondant aux filtres, un compteur par ligne
    public function exporter() {
        $filtres = $this->lireFiltres();
        $res = $this->compteurModel->rechercherReleves($filtres, null, 0);

        $schema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $racine = $schema . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\') . '/';
        $noms = ['elec' => 'Électricité (kWh)', 'eau' => 'Eau (m3)'];
        $types = ['periodique' => 'Périodique', 'entree' => 'Entrée', 'sortie' => 'Sortie'];

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="releves_' . date('Ymd') . '.csv"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 : Excel affiche correctement les accents
        fputcsv($out, ['Date du relevé', 'Date de saisie', 'Bien', 'Type', 'Compteur', 'Index', 'Consommation depuis le relevé précédent', 'Jours', 'Par jour', 'Photo', 'Alertes'], ';');

        foreach ($res['lignes'] as $r) {
            foreach (['elec', 'eau'] as $c) {
                if ($r[$c] === null) {
                    continue;
                }
                $d = $r[$c];
                $alertes = [];
                if ($d['sans_photo'])   $alertes[] = 'Sans photo';
                if ($d['suspect'])      $alertes[] = 'Consommation suspecte (bien sans contrat)';
                if ($d['remplace'])     $alertes[] = 'Index en baisse / compteur remplacé';
                if ($r['antidate_jours'] !== null) $alertes[] = 'Saisi ' . $r['antidate_jours'] . ' jours après la date';

                fputcsv($out, [
                    $r['date_releve'],
                    !empty($r['created_at']) ? $r['created_at'] : '',
                    $r['bien_code'],
                    $types[$r['type_releve'] ?? 'periodique'] ?? '',
                    $noms[$c],
                    str_replace('.', ',', (string)$d['index']),
                    $d['delta'] !== null ? str_replace('.', ',', (string)$d['delta']) : '',
                    $d['jours'] !== null ? $d['jours'] : '',
                    $d['par_jour'] !== null ? str_replace('.', ',', (string)$d['par_jour']) : '',
                    $d['photo'] ? $racine . $d['photo'] : '',
                    implode(' | ', $alertes)
                ], ';');
            }
        }
        fclose($out);
        exit;
    }

    // -------------------------------------------------------------------------
    // MODIFICATION ET SUPPRESSION D'UN RELEVÉ (propriétaire uniquement, routes protégées par index.php)
    // -------------------------------------------------------------------------

    public function modifier() {
        $id = (int)($_POST['id'] ?? ($_GET['id'] ?? 0));
        $releve = $this->compteurModel->getReleve($id);
        if (!$releve) {
            Auth::flash('danger', "Relevé introuvable.");
            Auth::rediriger('index.php?action=historique_releves');
        }

        $nombre = function ($v) { return ($v === null) ? '' : (string)(float)$v; };
        $old = [
            'bien_code'   => $releve['bien_code'],
            'date_releve' => $releve['date_releve'],
            'type_releve' => $releve['type_releve'] ?? 'periodique',
            'index_eau'   => $nombre($releve['index_eau']),
            'index_elec'  => $nombre($releve['index_elec']),
            'compteur_remplace' => false
        ];
        $erreurs = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $libelles = ['eau' => 'eau', 'elec' => 'électricité'];
            $bien_code   = trim((string)($_POST['bien_code'] ?? ''));
            $date_releve = trim((string)($_POST['date_releve'] ?? ''));
            $type_releve = $_POST['type_releve'] ?? 'periodique';
            $remplace    = !empty($_POST['compteur_remplace']);
            $saisie = [
                'eau'  => trim(str_replace(',', '.', (string)($_POST['index_eau'] ?? ''))),
                'elec' => trim(str_replace(',', '.', (string)($_POST['index_elec'] ?? '')))
            ];
            $old = [
                'bien_code' => $bien_code, 'date_releve' => $date_releve, 'type_releve' => $type_releve,
                'index_eau' => (string)($_POST['index_eau'] ?? ''), 'index_elec' => (string)($_POST['index_elec'] ?? ''),
                'compteur_remplace' => $remplace
            ];

            if (!Auth::csrfValide()) {
                $erreurs[] = "Votre session a expiré. Veuillez réessayer.";
            }
            if ($bien_code === '' || !$this->compteurModel->bienExiste($bien_code)) {
                $erreurs[] = "Choisissez un bien valide.";
            }
            $d = DateTime::createFromFormat('Y-m-d', $date_releve);
            if (!$d || $d->format('Y-m-d') !== $date_releve) {
                $erreurs[] = "La date du relevé est invalide.";
            } elseif ($date_releve > date('Y-m-d')) {
                $erreurs[] = "La date du relevé ne peut pas être dans le futur.";
            }
            if (!in_array($type_releve, CompteurModel::TYPES_RELEVE, true)) {
                $type_releve = 'periodique';
            }

            $valeurs = ['eau' => null, 'elec' => null];
            foreach ($saisie as $compteur => $brut) {
                if ($brut === '') { continue; }
                if (!is_numeric($brut) || (float)$brut < 0) {
                    $erreurs[] = "L'index " . $libelles[$compteur] . " doit être un nombre positif.";
                    continue;
                }
                $valeurs[$compteur] = (float)$brut;
            }
            if ($valeurs['eau'] === null && $valeurs['elec'] === null && empty($erreurs)) {
                $erreurs[] = "Conservez au moins un index (eau ou électricité). Pour tout retirer, supprimez le relevé.";
            }

            // Cohérence avec les autres relevés du bien (le relevé modifié est exclu de la comparaison)
            if (empty($erreurs) && !$remplace) {
                foreach ($valeurs as $compteur => $valeur) {
                    if ($valeur === null) { continue; }
                    $enc = $this->compteurModel->getIndexEncadrants($bien_code, $compteur, $date_releve, $id);
                    if ($enc['avant'] !== null && $valeur < $enc['avant']) {
                        $erreurs[] = "L'index " . $libelles[$compteur] . " (" . $valeur . ") est inférieur au relevé précédent (" . $enc['avant'] . "). Cochez « Compteur remplacé » si c'est voulu.";
                    }
                    if ($enc['apres'] !== null && $valeur > $enc['apres']) {
                        $erreurs[] = "L'index " . $libelles[$compteur] . " (" . $valeur . ") est supérieur à un relevé ultérieur (" . $enc['apres'] . ").";
                    }
                }
            }

            // Photos : facultatives en modification (on conserve l'ancienne si aucune nouvelle n'est envoyée)
            $photos = [];
            foreach ($valeurs as $compteur => $valeur) {
                $cle = 'photo_' . $compteur;
                if ($valeur === null || !isset($_FILES[$cle]) || $_FILES[$cle]['error'] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $res = $this->validerPhoto($cle, $libelles[$compteur]);
                if (is_string($res)) { $erreurs[] = $res; } else { $photos[$compteur] = $res; }
            }

            if (empty($erreurs)) {
                $anciens = ['eau' => $releve['photo_eau'] ?? null, 'elec' => $releve['photo_elec'] ?? null];
                $nouveaux = $anciens;
                $aSupprimer = [];
                $ecrits = [];

                foreach (['eau', 'elec'] as $compteur) {
                    if ($valeurs[$compteur] === null) {          // index retiré : sa photo est retirée aussi
                        if (!empty($anciens[$compteur])) { $aSupprimer[] = $anciens[$compteur]; }
                        $nouveaux[$compteur] = null;
                    } elseif (isset($photos[$compteur])) {        // photo remplacée
                        $nom = $this->enregistrerPhoto($photos[$compteur]);
                        if ($nom === null) {
                            $this->supprimerFichiers($ecrits);
                            $erreurs[] = "Impossible d'enregistrer la photo sur le serveur.";
                            break;
                        }
                        $ecrits[] = $nom;
                        if (!empty($anciens[$compteur])) { $aSupprimer[] = $anciens[$compteur]; }
                        $nouveaux[$compteur] = self::CHEMIN_RELATIF . $nom;
                    }
                }

                if (empty($erreurs)) {
                    try {
                        $this->compteurModel->modifierReleve($id, $bien_code, $date_releve, $valeurs['eau'], $valeurs['elec'], $type_releve, $nouveaux['eau'], $nouveaux['elec']);
                    } catch (Exception $e) {
                        $this->supprimerFichiers($ecrits);
                        throw $e;
                    }
                    foreach ($aSupprimer as $chemin) { $this->supprimerFichierParChemin($chemin); }

                    // Trace précise de ce qui a changé
                    $changes = [];
                    if ($releve['bien_code'] !== $bien_code)            { $changes[] = 'bien ' . $releve['bien_code'] . ' → ' . $bien_code; }
                    if ($releve['date_releve'] !== $date_releve)        { $changes[] = 'date ' . $releve['date_releve'] . ' → ' . $date_releve; }
                    if (($releve['type_releve'] ?? 'periodique') !== $type_releve) { $changes[] = 'type ' . ($releve['type_releve'] ?? 'periodique') . ' → ' . $type_releve; }
                    foreach (['elec' => 'index_elec', 'eau' => 'index_eau'] as $c => $col) {
                        $avant = $releve[$col] === null ? null : (float)$releve[$col];
                        if ($avant !== $valeurs[$c]) {
                            $changes[] = $c . ' ' . ($avant === null ? '—' : $avant) . ' → ' . ($valeurs[$c] === null ? '—' : $valeurs[$c]);
                        }
                    }
                    if (!empty($photos)) { $changes[] = 'photo(s) remplacée(s)'; }
                    $this->journal->enregistrer(Auth::id(), Auth::nom(), 'releve_modifie',
                        '#' . $id . ' · ' . $releve['bien_code'] . ' · ' . (empty($changes) ? 'aucun changement' : implode(' ; ', $changes)));

                    Auth::flash('success', "Le relevé #" . $id . " a été modifié.");
                    Auth::rediriger('index.php?action=historique_releves');
                }
            }
        }

        $biens = $this->db->query("SELECT code_bien, statut FROM biens ORDER BY code_bien ASC")->fetchAll(PDO::FETCH_ASSOC);
        require __DIR__ . '/../Views/releves/modifier.php';
    }

    public function supprimer() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::csrfValide()) {
            Auth::flash('danger', "Requête invalide ou session expirée.");
            Auth::rediriger('index.php?action=historique_releves');
        }
        $id = (int)($_POST['id'] ?? 0);
        $releve = $this->compteurModel->getReleve($id);
        if (!$releve) {
            Auth::flash('danger', "Relevé introuvable (déjà supprimé ?).");
            Auth::rediriger('index.php?action=historique_releves');
        }

        if ($this->compteurModel->supprimerReleve($id)) {
            foreach (['photo_eau', 'photo_elec'] as $col) {
                if (!empty($releve[$col])) { $this->supprimerFichierParChemin($releve[$col]); }
            }
            $this->journal->enregistrer(Auth::id(), Auth::nom(), 'releve_supprime',
                '#' . $id . ' · ' . $releve['bien_code'] . ' · ' . $releve['date_releve']
                . ($releve['index_elec'] !== null ? ' · élec ' . (float)$releve['index_elec'] : '')
                . ($releve['index_eau'] !== null ? ' · eau ' . (float)$releve['index_eau'] : '')
                . ' · saisi par ' . ($releve['enregistre_par'] ?? '?'));
            Auth::flash('success', "Le relevé #" . $id . " (" . $releve['bien_code'] . ") a été supprimé.");
        } else {
            Auth::flash('danger', "Le relevé n'a pas pu être supprimé.");
        }
        Auth::rediriger('index.php?action=historique_releves');
    }

    // Supprime une photo à partir du chemin enregistré en base (uniquement dans le dossier des photos de relevés)
    private function supprimerFichierParChemin($chemin) {
        if (strpos((string)$chemin, self::CHEMIN_RELATIF) === 0) {
            @unlink(self::DOSSIER_PHOTOS . basename($chemin));
        }
    }

    /**
     * Contrôle une photo envoyée. Retourne un message d'erreur (string) ou les infos du fichier (array).
     * Le type est vérifié sur le CONTENU réel du fichier (pas sur son nom ni sur ce que déclare le navigateur).
     */
    private function validerPhoto($cle, $libelle) {
        if (!isset($_FILES[$cle]) || $_FILES[$cle]['error'] === UPLOAD_ERR_NO_FILE) {
            return "La photo du compteur d'" . $libelle . " est obligatoire.";
        }
        $f = $_FILES[$cle];

        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) {
            return "La photo du compteur d'" . $libelle . " est trop volumineuse (limite serveur : " . ini_get('upload_max_filesize') . ").";
        }
        if ($f['error'] !== UPLOAD_ERR_OK) {
            return "Le transfert de la photo du compteur d'" . $libelle . " a échoué. Réessayez.";
        }
        if ($f['size'] > self::TAILLE_MAX_PHOTO) {
            return "La photo du compteur d'" . $libelle . " dépasse 5 Mo.";
        }
        if (!is_uploaded_file($f['tmp_name'])) {
            return "Fichier invalide pour la photo du compteur d'" . $libelle . ".";
        }

        $info = @getimagesize($f['tmp_name']);
        if ($info === false || !isset(self::TYPES_IMAGES[$info['mime']])) {
            return "La photo du compteur d'" . $libelle . " doit être une image JPEG, PNG ou WebP.";
        }

        return ['tmp' => $f['tmp_name'], 'ext' => self::TYPES_IMAGES[$info['mime']]];
    }

    // Déplace la photo dans le dossier public avec un nom aléatoire. Retourne le nom du fichier ou null.
    private function enregistrerPhoto($photo) {
        $dossier = self::DOSSIER_PHOTOS;
        if (!is_dir($dossier) && !@mkdir($dossier, 0755, true)) {
            return null;
        }
        $nom = bin2hex(random_bytes(16)) . '.' . $photo['ext'];
        return @move_uploaded_file($photo['tmp'], $dossier . $nom) ? $nom : null;
    }

    private function supprimerFichiers($noms) {
        foreach ($noms as $nom) {
            @unlink(self::DOSSIER_PHOTOS . $nom);
        }
    }

    // Prépare les données et charge la vue (utilisé par index() et par store() en cas d'erreur)
    private function afficherVue($erreurs = [], $old = []) {
        // Formulaire ouvert depuis un contrat ou une fiche : bien, type (entrée / sortie) et date préremplis
        if (empty($old)) {
            $g = function ($cle) { return (isset($_GET[$cle]) && is_string($_GET[$cle])) ? trim($_GET[$cle]) : ''; };
            $date = DateTime::createFromFormat('Y-m-d', $g('date'));
            $old = [
                'bien_code'   => $g('bien'),
                'type_releve' => in_array($g('type'), CompteurModel::TYPES_RELEVE, true) ? $g('type') : 'periodique',
                'date_releve' => ($date && $date->format('Y-m-d') === $g('date') && $g('date') <= date('Y-m-d')) ? $g('date') : date('Y-m-d'),
            ];
        }
        $stmt = $this->db->query("SELECT code_bien, statut FROM biens ORDER BY code_bien ASC");
        $biens = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $derniersIndex = $this->compteurModel->getDerniersIndexParBien();
        $historique = $this->compteurModel->getHistorique(15);
        // Les alertes sont réservées au propriétaire : le gérant remplit, sans rien voir de ce contrôle
        $relevesManquants = Auth::estProprietaire() ? $this->compteurModel->getRelevesManquants() : [];

        require __DIR__ . '/../Views/releves/index.php';
    }
}
?>
