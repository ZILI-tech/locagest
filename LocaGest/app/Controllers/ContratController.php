<?php
require_once __DIR__ . '/../Helpers/Auth.php';
require_once __DIR__ . '/../Helpers/Affichage.php';
require_once __DIR__ . '/../Models/ContratModel.php';
require_once __DIR__ . '/../Models/BienModel.php';
require_once __DIR__ . '/../Models/LocataireModel.php';
require_once __DIR__ . '/../Models/JournalModel.php';
require_once __DIR__ . '/../Models/ReglageModel.php';
require_once __DIR__ . '/../Models/CompteurModel.php';

/**
 * Contrats de bail : liste, création, prolongation, résiliation et documents à imprimer.
 * Toutes les actions qui modifient des données exigent POST + jeton CSRF.
 */
class ContratController {
    private $pdo;
    private $contratModel;
    private $bienModel;
    private $locataireModel;
    private $journal;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->contratModel = new ContratModel($pdo);
        $this->bienModel = new BienModel($pdo);
        $this->locataireModel = new LocataireModel($pdo);
        $this->journal = new JournalModel($pdo);
    }

    // ------------------------------------------------------------------ Utilitaires

    private function post($cle) {
        return (isset($_POST[$cle]) && is_string($_POST[$cle])) ? trim($_POST[$cle]) : '';
    }

    private function dateValide($v) {
        $d = DateTime::createFromFormat('Y-m-d', (string)$v);
        return ($d && $d->format('Y-m-d') === $v) ? $v : '';
    }

    // « 150 000 », « 150000,50 » → 150000.5 ; null si ce n'est pas un nombre
    private function montant($v) {
        $v = str_replace([' ', "\u{00A0}", ','], ['', '', '.'], (string)$v);
        return is_numeric($v) ? round((float)$v, 2) : null;
    }

    private function nomLocataire(array $c) {
        return trim(($c['prenom_locataire'] ?? '') . ' ' . ($c['nom_locataire'] ?? ''));
    }

    // ------------------------------------------------------------------ LISTE

    public function index() {
        $this->bienModel->synchroniserStatuts();
        $contrats = $this->contratModel->getAll();

        $compteurs = ['tous' => 0, 'actif' => 0, 'fin_proche' => 0, 'ecoule' => 0, 'resilie' => 0];
        foreach ($contrats as &$c) {
            $c['etat'] = Affichage::etatContrat($c);
            $groupes = [];
            switch ($c['etat']['code']) {
                case 'fin_proche':          $groupes = ['actif', 'fin_proche']; break;
                case 'resiliation_prevue':  $groupes = ['actif', 'fin_proche', 'resilie']; break;
                case 'ecoule':              $groupes = ['ecoule']; break;
                case 'resilie':             $groupes = ['resilie']; break;
                default:                    $groupes = ['actif'];
            }
            $c['groupes'] = $groupes;
            $compteurs['tous']++;
            foreach ($groupes as $g) { $compteurs[$g]++; }
        }
        unset($c);

        require __DIR__ . '/../Views/contrats/index.php';
    }

    // ------------------------------------------------------------------ CRÉATION

    /** Formulaire de création (aussi réaffiché avec les erreurs de validation). */
    public function create($erreurs = [], $old = []) {
        $biens = $this->bienModel->getAllBiens();
        usort($biens, function ($a, $b) { return strcmp($a['code_bien'], $b['code_bien']); });
        $locataires = $this->locataireModel->getAllLocataires();
        $occupations = $this->contratModel->getOccupations();

        // Pré-sélection depuis la fiche d'un bien ou d'un locataire
        $old += [
            'bien_id'        => (int)($_GET['bien_id'] ?? 0),
            'locataire_id'   => (int)($_GET['locataire_id'] ?? 0),
            'date_debut'     => date('Y-m-d'),
            'date_fin'       => '',
            'montant_loyer'  => '',
            'depot_garantie' => '',
        ];
        require __DIR__ . '/../Views/contrats/create.php';
    }

    public function store() {
        Auth::exigerPostCsrf('index.php?action=ajouter_contrat');

        $old = [
            'bien_id' => (int)$this->post('bien_id'), 'locataire_id' => (int)$this->post('locataire_id'),
            'date_debut' => $this->post('date_debut'), 'date_fin' => $this->post('date_fin'),
            'montant_loyer' => $this->post('montant_loyer'), 'depot_garantie' => $this->post('depot_garantie'),
        ];
        $erreurs = [];

        $bien = $old['bien_id'] > 0 ? $this->bienModel->getBienById($old['bien_id']) : null;
        if (!$bien) {
            $erreurs[] = "Choisissez le bien loué.";
        } elseif (mb_stripos((string)$bien['statut'], 'maint') !== false) {
            $erreurs[] = "Le bien " . $bien['code_bien'] . " est en maintenance : changez d'abord son statut.";
        }
        $locataire = $old['locataire_id'] > 0 ? $this->locataireModel->getLocataireById($old['locataire_id']) : null;
        if (!$locataire) {
            $erreurs[] = "Choisissez le locataire.";
        }

        $debut = $this->dateValide($old['date_debut']);
        if ($debut === '') {
            $erreurs[] = "La date de début est invalide.";
        }
        $fin = '';
        if ($old['date_fin'] !== '') {
            $fin = $this->dateValide($old['date_fin']);
            if ($fin === '') {
                $erreurs[] = "La date de fin est invalide (laissez-la vide pour une durée indéterminée).";
            } elseif ($debut !== '' && $fin <= $debut) {
                $erreurs[] = "La date de fin doit être postérieure à la date de début.";
            }
        }

        $loyer = $this->montant($old['montant_loyer']);
        if ($loyer === null || $loyer <= 0) {
            $erreurs[] = "Le loyer mensuel doit être un montant positif.";
        }
        $caution = $old['depot_garantie'] === '' ? 0.0 : $this->montant($old['depot_garantie']);
        if ($caution === null || $caution < 0) {
            $erreurs[] = "La caution doit être un montant positif ou nul.";
        }

        // Un bien ne peut pas être loué deux fois sur la même période
        if (empty($erreurs)) {
            foreach ($this->contratModel->chevauchements($bien['id'], $debut, $fin) as $autre) {
                $erreurs[] = "Le bien " . $bien['code_bien'] . " est déjà loué sur cette période : contrat #" . $autre['id']
                           . " de " . trim($autre['prenom'] . ' ' . $autre['nom'])
                           . " (du " . Affichage::date($autre['date_debut']) . " au "
                           . (!empty($autre['date_fin']) && $autre['date_fin'] > '2000-01-01' ? Affichage::date($autre['date_fin']) : 'durée indéterminée') . ").";
            }
        }

        if (!empty($erreurs)) {
            $this->create($erreurs, $old);
            return;
        }

        $id = $this->contratModel->add($bien['id'], $locataire['id'], $debut, $fin, $loyer, $caution);
        $this->bienModel->synchroniserStatuts();   // le bien passe « Occupé »

        $nom = trim($locataire['prenom'] . ' ' . $locataire['nom']);
        $this->journal->enregistrer(Auth::id(), Auth::nom(), 'sauvegarder_contrat',
            '#' . $id . ' · ' . $bien['code_bien'] . ' · ' . $nom . ' · ' . Affichage::fcfa($loyer) . ' · du ' . Affichage::date($debut)
            . ($fin !== '' ? ' au ' . Affichage::date($fin) : ' (durée indéterminée)'));

        // Étape suivante : le relevé des compteurs à l'entrée du locataire
        $lienReleve = 'index.php?action=releves&bien=' . urlencode($bien['code_bien']) . '&type=entree'
                    . ($debut <= date('Y-m-d') ? '&date=' . $debut : '');
        Auth::flash('success', "Le contrat #" . $id . " (" . $bien['code_bien'] . " — " . $nom . ") est enregistré. Pensez au relevé des compteurs d'entrée.",
            $lienReleve, "Saisir le relevé d'entrée");
        Auth::rediriger('index.php?action=liste_contrats');
    }

    // ------------------------------------------------------------------ PROLONGATION

    public function prolonger() {
        Auth::exigerPostCsrf('index.php?action=liste_contrats');
        $contrat = $this->contratModel->getById((int)$this->post('contrat_id'));
        if (!$contrat) {
            Auth::flash('danger', "Contrat introuvable.");
            Auth::rediriger('index.php?action=liste_contrats');
        }

        $etat = Affichage::etatContrat($contrat);
        $finActuelle = (!empty($contrat['date_fin']) && $contrat['date_fin'] > '2000-01-01') ? $contrat['date_fin'] : null;
        $nouvelleFin = $this->dateValide($this->post('nouvelle_date_fin'));
        $erreur = null;

        if (in_array($etat['code'], ['resilie', 'resiliation_prevue'], true)) {
            $erreur = "Un contrat résilié ne peut pas être prolongé : établissez un nouveau contrat.";
        } elseif ($finActuelle === null) {
            $erreur = "Ce contrat est à durée indéterminée : il n'y a rien à prolonger.";
        } elseif ($nouvelleFin === '') {
            $erreur = "La nouvelle date de fin est invalide.";
        } elseif ($nouvelleFin <= $finActuelle) {
            $erreur = "La nouvelle date de fin doit être postérieure à la fin actuelle (" . Affichage::date($finActuelle) . ").";
        } else {
            $conflits = $this->contratModel->chevauchements($contrat['bien_id'], $contrat['date_debut'], $nouvelleFin, $contrat['id']);
            if (!empty($conflits)) {
                $a = $conflits[0];
                $erreur = "Impossible : le bien " . $contrat['code_bien'] . " est loué à " . trim($a['prenom'] . ' ' . $a['nom'])
                        . " à partir du " . Affichage::date($a['date_debut']) . " (contrat #" . $a['id'] . ").";
            }
        }
        if ($erreur !== null) {
            Auth::flash('danger', $erreur);
            Auth::rediriger('index.php?action=liste_contrats');
        }

        $this->contratModel->prolonger($contrat['id'], $nouvelleFin);
        $this->bienModel->synchroniserStatuts();
        $this->journal->enregistrer(Auth::id(), Auth::nom(), 'prolonger_contrat',
            '#' . $contrat['id'] . ' · ' . $contrat['code_bien'] . ' · ' . $this->nomLocataire($contrat)
            . ' · fin ' . Affichage::date($finActuelle) . ' → ' . Affichage::date($nouvelleFin));

        Auth::flash('success', "Le contrat #" . $contrat['id'] . " (" . $contrat['code_bien'] . ") est prolongé jusqu'au " . Affichage::date($nouvelleFin) . ".");
        Auth::rediriger('index.php?action=liste_contrats');
    }

    // ------------------------------------------------------------------ RÉSILIATION

    public function resilier() {
        Auth::exigerPostCsrf('index.php?action=liste_contrats');
        $contrat = $this->contratModel->getById((int)$this->post('contrat_id'));
        if (!$contrat) {
            Auth::flash('danger', "Contrat introuvable.");
            Auth::rediriger('index.php?action=liste_contrats');
        }

        $etat = Affichage::etatContrat($contrat);
        $finPrevue = (!empty($contrat['date_fin']) && $contrat['date_fin'] > '2000-01-01') ? $contrat['date_fin'] : null;
        $date = $this->dateValide($this->post('date_resiliation'));
        $motif = mb_substr($this->post('motif_resiliation'), 0, 500);
        $erreur = null;

        if (in_array($etat['code'], ['resilie', 'resiliation_prevue'], true)) {
            $erreur = "Ce contrat est déjà résilié.";
        } elseif ($date === '') {
            $erreur = "La date de résiliation est invalide.";
        } elseif ($date < $contrat['date_debut']) {
            $erreur = "La date de résiliation ne peut pas précéder le début du contrat (" . Affichage::date($contrat['date_debut']) . ").";
        } elseif ($finPrevue !== null && $date > $finPrevue) {
            $erreur = "La date de résiliation dépasse la fin prévue du contrat (" . Affichage::date($finPrevue) . ").";
        }
        if ($erreur !== null) {
            Auth::flash('danger', $erreur);
            Auth::rediriger('index.php?action=liste_contrats');
        }

        // Le bien est libéré à la date d'effet : aussitôt si elle est passée, sinon à cette date (préavis)
        $this->contratModel->resilier($contrat['id'], $date, $motif);
        $this->bienModel->synchroniserStatuts();
        $this->journal->enregistrer(Auth::id(), Auth::nom(), 'resilier_contrat',
            '#' . $contrat['id'] . ' · ' . $contrat['code_bien'] . ' · ' . $this->nomLocataire($contrat)
            . ' · effet le ' . Affichage::date($date) . ($motif !== '' ? ' · ' . $motif : ''));

        // Le contrat de résiliation est généré aussitôt (impression automatique)
        Auth::rediriger('index.php?action=imprimer_resiliation&id=' . (int)$contrat['id'] . '&auto=1');
    }

    // ------------------------------------------------------------------ DOCUMENTS

    // Ancienne « quittance » : un reçu n'existe plus sans paiement enregistré, on envoie vers l'encaissement
    public function quittance() {
        $id = (int)($_GET['id'] ?? 0);
        Auth::rediriger('index.php?action=nouveau_paiement&contrat_id=' . $id);
    }

    /** Contrat de bail officiel (impression / signature). */
    public function imprimerContrat() {
        $contrat = $this->contratModel->getById((int)($_GET['id'] ?? 0));
        if (!$contrat) {
            Auth::flash('danger', "Contrat introuvable.");
            Auth::rediriger('index.php?action=liste_contrats');
        }
        $agence = (new ReglageModel($this->pdo))->getAgence();
        // Index des compteurs à l'entrée du locataire (relevé « entrée » le plus proche du début du contrat)
        $releveEntree = (new CompteurModel($this->pdo))->getReleveProche($contrat['code_bien'], $contrat['date_debut'], 'entree');

        require __DIR__ . '/../Views/contrats/document.php';
    }

    /** Contrat de résiliation d'un bail résilié (impression / signature). */
    public function imprimerResiliation() {
        $id = (int)($_GET['id'] ?? 0);
        $contrat = $id > 0 ? $this->contratModel->getById($id) : null;
        if (!$contrat) {
            Auth::flash('danger', "Contrat introuvable.");
            Auth::rediriger('index.php?action=liste_contrats');
        }
        $statut = mb_strtolower((string)($contrat['statut'] ?? ''));
        if ($statut !== 'résilié' && $statut !== 'resilie') {
            Auth::flash('info', "Le contrat #" . $id . " n'est pas résilié : aucun contrat de résiliation à générer.");
            Auth::rediriger('index.php?action=liste_contrats');
        }

        // Situation des loyers à la date de résiliation (suivi des loyers)
        $situation = null;
        try {
            require_once __DIR__ . '/../Models/PaiementModel.php';
            $suivi = (new PaiementModel($this->pdo))->getSuivi($id);
            $situation = $suivi[0] ?? null;
        } catch (Exception $e) {
            $situation = null;
        }

        $agence = (new ReglageModel($this->pdo))->getAgence();
        // Index des compteurs à la sortie (relevé « sortie » le plus proche de la date d'effet)
        $releveSortie = (new CompteurModel($this->pdo))->getReleveProche($contrat['code_bien'], $contrat['date_fin'] ?: date('Y-m-d'), 'sortie');

        $auto = !empty($_GET['auto']);
        require __DIR__ . '/../Views/contrats/resiliation.php';
    }
}
