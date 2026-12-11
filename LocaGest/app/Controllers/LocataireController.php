<?php
require_once __DIR__ . '/../Helpers/Auth.php';
require_once __DIR__ . '/../Helpers/Affichage.php';
require_once __DIR__ . '/../Models/LocataireModel.php';
require_once __DIR__ . '/../Models/ContratModel.php';
require_once __DIR__ . '/../Models/PaiementModel.php';
require_once __DIR__ . '/../Models/JournalModel.php';

/**
 * Locataires : liste, fiche, ajout, modification, suppression (propriétaire).
 * Les vues sont dans app/Views/Locataires (avec un L majuscule : le nom exact compte sur un serveur Linux).
 */
class LocataireController {
    const VUES = __DIR__ . '/../Views/Locataires/';

    private $db;
    private $locataireModel;
    private $contratModel;
    private $journal;

    public function __construct($pdo = null) {
        if ($pdo === null) { // compatibilité avec l'ancien appel « new LocataireController() »
            require_once __DIR__ . '/../../config/database.php';
            $pdo = (new Database())->getConnection();
        }
        $this->db = $pdo;
        $this->locataireModel = new LocataireModel($pdo);
        $this->contratModel = new ContratModel($pdo);
        $this->journal = new JournalModel($pdo);
    }

    private function post($cle) {
        return (isset($_POST[$cle]) && is_string($_POST[$cle])) ? trim($_POST[$cle]) : '';
    }

    // ------------------------------------------------------------------ LISTE ET FICHE

    public function index() {
        $locataires = $this->locataireModel->getAllLocataires();
        // Biens loués actuellement par chaque locataire
        $logements = [];
        foreach ($this->contratModel->getContratsActifs() as $c) {
            $logements[$c['locataire_id']][] = $c;
        }
        require self::VUES . 'index.php';
    }

    /** Fiche complète : coordonnées, contrats, situation des loyers, paiements. */
    public function voir() {
        $id = (int)($_GET['id'] ?? 0);
        $locataire = $id > 0 ? $this->locataireModel->getLocataireById($id) : false;
        if (!$locataire) {
            Auth::flash('danger', "Locataire introuvable.");
            Auth::rediriger('index.php?action=liste_locataires');
        }

        $contrats = $this->contratModel->getParLocataire($id);
        $paiementModel = new PaiementModel($this->db);
        $situations = [];   // suivi des loyers des contrats qui ont encore des échéances
        $totalDu = 0;
        foreach ($contrats as &$c) {
            $c['etat'] = Affichage::etatContrat($c);
            $s = $paiementModel->getSuivi($c['id']);
            if (!empty($s) && $s[0]['etat'] !== 'termine') {
                $situations[$c['id']] = $s[0];
                $totalDu += (float)$s[0]['montant_du'];
            }
        }
        unset($c);
        $paiements = $paiementModel->rechercher(['locataire' => $id, 'annule' => 'non'], 10, 0);

        require self::VUES . 'voir.php';
    }

    // ------------------------------------------------------------------ AJOUT ET MODIFICATION

    private function lireFormulaire() {
        $prenom = $this->post('prenom');
        return [
            'nom'       => mb_strtoupper($this->post('nom')),   // nom de famille en majuscules
            'prenom'    => $prenom !== '' ? mb_strtoupper(mb_substr($prenom, 0, 1)) . mb_substr($prenom, 1) : '',
            'telephone' => preg_replace('/\s+/', ' ', $this->post('telephone')),
            'email'     => mb_strtolower($this->post('email')),
            'piece_id'  => $this->post('piece_id'),
        ];
    }

    private function valider(array $d, $id = null) {
        $erreurs = [];
        if ($d['nom'] === '' || mb_strlen($d['nom']) > 100) {
            $erreurs[] = "Le nom est obligatoire (100 caractères maximum).";
        }
        if ($d['prenom'] === '' || mb_strlen($d['prenom']) > 100) {
            $erreurs[] = "Le prénom est obligatoire (100 caractères maximum).";
        }
        if (!preg_match('/^\+?[0-9 ().\/-]{6,30}$/', $d['telephone'])) {
            $erreurs[] = "Le numéro de téléphone est invalide (chiffres, espaces et + uniquement).";
        }
        if ($d['email'] !== '' && (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 150)) {
            $erreurs[] = "L'adresse email est invalide.";
        }
        if ($d['piece_id'] === '' || mb_strlen($d['piece_id']) > 60) {
            $erreurs[] = "Le numéro de pièce d'identité est obligatoire (60 caractères maximum).";
        } elseif ($this->locataireModel->pieceExiste($d['piece_id'], $id)) {
            $erreurs[] = "Un autre locataire est déjà enregistré avec la pièce d'identité « " . $d['piece_id'] . " ».";
        }
        return $erreurs;
    }

    public function create() {
        $erreurs = [];
        $old = ['nom' => '', 'prenom' => '', 'telephone' => '', 'email' => '', 'piece_id' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->lireFormulaire();
            $erreurs = Auth::csrfValide() ? $this->valider($old) : ["Votre session a expiré. Veuillez réessayer."];

            if (empty($erreurs)) {
                $id = $this->locataireModel->createLocataire($old['nom'], $old['prenom'], $old['telephone'], $old['email'], $old['piece_id']);
                if ($id) {
                    $nom = $old['prenom'] . ' ' . $old['nom'];
                    $this->journal->enregistrer(Auth::id(), Auth::nom(), 'ajouter_locataire', '#' . $id . ' · ' . $nom . ' · pièce ' . $old['piece_id']);
                    Auth::flash('success', "Le locataire " . $nom . " a été ajouté.",
                        'index.php?action=ajouter_contrat&locataire_id=' . $id, 'Établir son contrat');
                    Auth::rediriger('index.php?action=voir_locataire&id=' . $id);
                }
                $erreurs[] = "Erreur lors de l'enregistrement du locataire.";
            }
        }

        $mode = 'ajout';
        require self::VUES . 'create.php';
    }

    public function edit() {
        $id = (int)($_GET['id'] ?? 0);
        $locataire = $id > 0 ? $this->locataireModel->getLocataireById($id) : false;
        if (!$locataire) {
            Auth::flash('danger', "Ce locataire n'existe pas.");
            Auth::rediriger('index.php?action=liste_locataires');
        }

        $erreurs = [];
        $old = array_merge($locataire, ['email' => (string)($locataire['email'] ?? '')]);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $this->lireFormulaire();
            $erreurs = Auth::csrfValide() ? $this->valider($old, $id) : ["Votre session a expiré. Veuillez réessayer."];

            if (empty($erreurs)) {
                if ($this->locataireModel->updateLocataire($id, $old['nom'], $old['prenom'], $old['telephone'], $old['email'], $old['piece_id'])) {
                    $changes = [];
                    foreach (['nom' => 'nom', 'prenom' => 'prénom', 'telephone' => 'téléphone', 'email' => 'email', 'piece_id' => 'pièce'] as $champ => $lib) {
                        if ((string)($locataire[$champ] ?? '') !== (string)$old[$champ]) {
                            $changes[] = $lib . ' : ' . ($locataire[$champ] ?? '') . ' → ' . $old[$champ];
                        }
                    }
                    $this->journal->enregistrer(Auth::id(), Auth::nom(), 'modifier_locataire',
                        '#' . $id . ' · ' . $old['prenom'] . ' ' . $old['nom'] . ' · ' . (empty($changes) ? 'aucun changement' : implode(' ; ', $changes)));
                    Auth::flash('success', "Les informations de " . $old['prenom'] . ' ' . $old['nom'] . " ont été mises à jour.");
                    Auth::rediriger('index.php?action=voir_locataire&id=' . $id);
                }
                $erreurs[] = "Erreur lors de la mise à jour.";
            }
        }

        $mode = 'modification';
        require self::VUES . 'edit.php';
    }

    // ------------------------------------------------------------------ SUPPRESSION (propriétaire)

    public function delete() {
        Auth::exigerPostCsrf('index.php?action=liste_locataires');
        $id = (int)$this->post('id');
        $locataire = $id > 0 ? $this->locataireModel->getLocataireById($id) : false;
        if (!$locataire) {
            Auth::flash('danger', "Locataire introuvable (déjà supprimé ?).");
            Auth::rediriger('index.php?action=liste_locataires');
        }
        $nom = trim($locataire['prenom'] . ' ' . $locataire['nom']);

        // Un locataire qui a (eu) un contrat est conservé : ses contrats et ses paiements y font référence
        $nbContrats = $this->contratModel->compterParLocataire($id);
        if ($nbContrats > 0) {
            Auth::flash('danger', $nom . " ne peut pas être supprimé : " . $nbContrats . " contrat(s) et leurs paiements font référence à ce locataire.");
            Auth::rediriger('index.php?action=voir_locataire&id=' . $id);
        }

        if ($this->locataireModel->deleteLocataire($id)) {
            $this->journal->enregistrer(Auth::id(), Auth::nom(), 'supprimer_locataire', '#' . $id . ' · ' . $nom . ' · pièce ' . $locataire['piece_id']);
            Auth::flash('success', "Le locataire " . $nom . " a été supprimé.");
        } else {
            Auth::flash('danger', "Impossible de supprimer ce locataire.");
        }
        Auth::rediriger('index.php?action=liste_locataires');
    }
}
