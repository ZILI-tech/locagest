<?php
require_once __DIR__ . '/../Helpers/Auth.php';
require_once __DIR__ . '/../Helpers/Affichage.php';
require_once __DIR__ . '/../Models/BienModel.php';
require_once __DIR__ . '/../Models/ContratModel.php';
require_once __DIR__ . '/../Models/CompteurModel.php';
require_once __DIR__ . '/../Models/PaiementModel.php';
require_once __DIR__ . '/../Models/JournalModel.php';

/**
 * Biens immobiliers : liste, fiche, ajout, modification, suppression (propriétaire).
 * Les données sont enregistrées telles quelles (requêtes préparées) et échappées uniquement à l'affichage.
 */
class BienController {
    private $db;
    private $bienModel;
    private $contratModel;
    private $journal;

    public function __construct($pdo = null) {
        if ($pdo === null) { // compatibilité avec l'ancien appel « new BienController() »
            require_once __DIR__ . '/../../config/database.php';
            $pdo = (new Database())->getConnection();
        }
        $this->db = $pdo;
        $this->bienModel = new BienModel($pdo);
        $this->contratModel = new ContratModel($pdo);
        $this->journal = new JournalModel($pdo);
    }

    private function post($cle) {
        return (isset($_POST[$cle]) && is_string($_POST[$cle])) ? trim($_POST[$cle]) : '';
    }

    // ------------------------------------------------------------------ LISTE ET FICHE

    public function index() {
        $this->bienModel->synchroniserStatuts();
        $biens = $this->bienModel->getAllBiens();
        $occupants = $this->contratModel->getOccupantsActuels();
        require __DIR__ . '/../Views/biens/index.php';
    }

    /** Fiche complète : contrat en cours, situation du loyer, historique des contrats, relevés, paiements. */
    public function voir() {
        $id = (int)($_GET['id'] ?? 0);
        $this->bienModel->synchroniserStatuts();
        $bien = $id > 0 ? $this->bienModel->getBienById($id) : false;
        if (!$bien) {
            Auth::flash('danger', "Bien introuvable.");
            Auth::rediriger('index.php?action=liste_biens');
        }

        $contrats = $this->contratModel->getParBien($id);
        foreach ($contrats as &$c) {
            $c['etat'] = Affichage::etatContrat($c);
        }
        unset($c);
        $occupants = $this->contratModel->getOccupantsActuels();
        $contratActuel = null;
        if (isset($occupants[$id])) {
            foreach ($contrats as $c) {
                if ((int)$c['id'] === (int)$occupants[$id]['contrat_id']) { $contratActuel = $c; break; }
            }
        }

        $paiementModel = new PaiementModel($this->db);
        $suivi = null;
        if ($contratActuel) {
            $s = $paiementModel->getSuivi($contratActuel['id']);
            $suivi = $s[0] ?? null;
        }
        $paiements = $paiementModel->rechercher(['bien' => $bien['code_bien'], 'annule' => 'non'], 5, 0);
        $releves = (new CompteurModel($this->db))->getDerniersReleves($bien['code_bien'], 5);
        $nbReleves = $this->bienModel->compterReleves($bien['code_bien']);

        require __DIR__ . '/../Views/biens/voir.php';
    }

    // ------------------------------------------------------------------ AJOUT ET MODIFICATION

    private function lireFormulaire() {
        return [
            'code_bien'     => $this->post('code_bien'),
            'type'          => $this->post('type'),
            'adresse'       => $this->post('adresse'),
            'loyer_mensuel' => $this->post('loyer_mensuel'),
            'statut'        => $this->post('statut'),
        ];
    }

    /** @return array liste des erreurs (vide si tout est valide) */
    private function valider(array &$d, $id = null) {
        $erreurs = [];
        if (!preg_match('/^[\p{L}0-9][\p{L}0-9 ._\/-]{0,49}$/u', $d['code_bien'])) {
            $erreurs[] = "Le code du bien est obligatoire (50 caractères maximum : lettres, chiffres, espace, point, tiret, /).";
        } elseif ($this->bienModel->codeExiste($d['code_bien'], $id)) {
            $erreurs[] = "Le code « " . $d['code_bien'] . " » est déjà utilisé par un autre bien.";
        }
        if ($d['type'] === '' || mb_strlen($d['type']) > 50) {
            $erreurs[] = "Choisissez le type de bien.";
        }
        if ($d['adresse'] === '' || mb_strlen($d['adresse']) > 255) {
            $erreurs[] = "L'adresse est obligatoire (255 caractères maximum).";
        }
        $loyer = str_replace([' ', "\u{00A0}", ','], ['', '', '.'], $d['loyer_mensuel']);
        if (!is_numeric($loyer) || (float)$loyer < 0) {
            $erreurs[] = "Le loyer mensuel doit être un montant positif ou nul.";
        } else {
            $d['loyer_mensuel'] = round((float)$loyer, 2);
        }
        if (!in_array($d['statut'], Affichage::STATUTS_BIEN, true)) {
            $erreurs[] = "Choisissez un statut valide.";
        } elseif ($id !== null && $d['statut'] === 'Disponible') {
            // Un bien loué ne se libère pas à la main : c'est la résiliation (ou la fin) du contrat qui le libère
            $occupants = $this->contratModel->getOccupantsActuels();
            if (isset($occupants[$id])) {
                $o = $occupants[$id];
                $erreurs[] = "Ce bien est loué (contrat #" . $o['contrat_id'] . ", " . trim($o['prenom'] . ' ' . $o['nom'])
                           . ") : résiliez ce contrat pour le rendre disponible.";
            }
        }
        return $erreurs;
    }

    public function create() {
        $erreurs = [];
        $old = ['code_bien' => '', 'type' => '', 'adresse' => '', 'loyer_mensuel' => '', 'statut' => 'Disponible'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->lireFormulaire();
            $erreurs = Auth::csrfValide() ? $this->valider($old) : ["Votre session a expiré. Veuillez réessayer."];

            if (empty($erreurs)) {
                $id = $this->bienModel->createBien($old['code_bien'], $old['adresse'], $old['type'], $old['loyer_mensuel'], $old['statut']);
                if ($id) {
                    $this->journal->enregistrer(Auth::id(), Auth::nom(), 'ajouter_bien',
                        '#' . $id . ' · ' . $old['code_bien'] . ' · ' . $old['type'] . ' · ' . Affichage::fcfa($old['loyer_mensuel']));
                    Auth::flash('success', "Le bien " . $old['code_bien'] . " a été ajouté.", 'index.php?action=ajouter_bien', 'Ajouter un autre bien');
                    Auth::rediriger('index.php?action=voir_bien&id=' . $id);
                }
                $erreurs[] = "Erreur lors de l'enregistrement dans la base de données.";
            }
        }

        $mode = 'ajout';
        require __DIR__ . '/../Views/biens/create.php';
    }

    public function edit() {
        $id = (int)($_GET['id'] ?? 0);
        $bien = $id > 0 ? $this->bienModel->getBienById($id) : false;
        if (!$bien) {
            Auth::flash('danger', "Ce bien n'existe pas.");
            Auth::rediriger('index.php?action=liste_biens');
        }

        $erreurs = [];
        $old = $bien;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->lireFormulaire();
            $erreurs = Auth::csrfValide() ? $this->valider($old, $id) : ["Votre session a expiré. Veuillez réessayer."];

            if (empty($erreurs)) {
                if ($this->bienModel->updateBien($id, $old['code_bien'], $old['adresse'], $old['type'], $old['loyer_mensuel'], $old['statut'])) {
                    // Trace précise de ce qui a changé
                    $changes = [];
                    $libelles = ['code_bien' => 'code', 'type' => 'type', 'adresse' => 'adresse', 'statut' => 'statut'];
                    foreach ($libelles as $champ => $lib) {
                        if ((string)$bien[$champ] !== (string)$old[$champ]) { $changes[] = $lib . ' : ' . $bien[$champ] . ' → ' . $old[$champ]; }
                    }
                    if ((float)$bien['loyer_mensuel'] !== (float)$old['loyer_mensuel']) {
                        $changes[] = 'loyer : ' . Affichage::fcfa($bien['loyer_mensuel']) . ' → ' . Affichage::fcfa($old['loyer_mensuel']);
                    }
                    $this->journal->enregistrer(Auth::id(), Auth::nom(), 'modifier_bien',
                        '#' . $id . ' · ' . $old['code_bien'] . ' · ' . (empty($changes) ? 'aucun changement' : implode(' ; ', $changes)));
                    Auth::flash('success', "Les informations du bien " . $old['code_bien'] . " ont été mises à jour.");
                    Auth::rediriger('index.php?action=voir_bien&id=' . $id);
                }
                $erreurs[] = "Erreur lors de la mise à jour.";
            }
        }

        $mode = 'modification';
        require __DIR__ . '/../Views/biens/edit.php';
    }

    // ------------------------------------------------------------------ SUPPRESSION (propriétaire)

    public function delete() {
        Auth::exigerPostCsrf('index.php?action=liste_biens');
        $id = (int)$this->post('id');
        $bien = $id > 0 ? $this->bienModel->getBienById($id) : false;
        if (!$bien) {
            Auth::flash('danger', "Bien introuvable (déjà supprimé ?).");
            Auth::rediriger('index.php?action=liste_biens');
        }

        // Un bien qui a un historique (contrats, paiements, relevés) est conservé : on le met en maintenance
        $nbContrats = $this->contratModel->compterParBien($id);
        $nbReleves = $this->bienModel->compterReleves($bien['code_bien']);
        if ($nbContrats > 0 || $nbReleves > 0) {
            Auth::flash('danger', "Le bien " . $bien['code_bien'] . " ne peut pas être supprimé : il a " . $nbContrats . " contrat(s) et "
                . $nbReleves . " relevé(s) dans son historique. Passez-le plutôt « En maintenance ».");
            Auth::rediriger('index.php?action=voir_bien&id=' . $id);
        }

        if ($this->bienModel->deleteBien($id)) {
            $this->journal->enregistrer(Auth::id(), Auth::nom(), 'supprimer_bien', '#' . $id . ' · ' . $bien['code_bien'] . ' · ' . $bien['adresse']);
            Auth::flash('success', "Le bien " . $bien['code_bien'] . " a été supprimé.");
        } else {
            Auth::flash('danger', "Impossible de supprimer ce bien.");
        }
        Auth::rediriger('index.php?action=liste_biens');
    }
}
