<?php
require_once __DIR__ . '/../Helpers/Auth.php';
require_once __DIR__ . '/../Models/PaiementModel.php';
require_once __DIR__ . '/../Models/NotificationModel.php';
require_once __DIR__ . '/../Models/JournalModel.php';
require_once __DIR__ . '/../Models/ReglageModel.php';

/**
 * Suivi des loyers : qui doit payer, qui a payé, reçus, historique, alertes.
 *  - le gérant encaisse (il voit les échéances à venir et les retards) ;
 *  - le propriétaire contrôle (historique complet, impayés, annulations, alerte au gérant).
 */
class PaiementController {
    private $db;
    private $paiements;
    private $notifications;
    private $journal;

    public function __construct($pdo) {
        $this->db = $pdo;
        $this->paiements = new PaiementModel($pdo);
        $this->notifications = new NotificationModel($pdo);
        $this->journal = new JournalModel($pdo);
    }

    // ------------------------------------------------------------------ Utilitaires

    private function get($cle) {
        return (isset($_GET[$cle]) && is_string($_GET[$cle])) ? trim($_GET[$cle]) : '';
    }

    private function post($cle) {
        return (isset($_POST[$cle]) && is_string($_POST[$cle])) ? trim($_POST[$cle]) : '';
    }

    private function dateValide($v) {
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return ($d && $d->format('Y-m-d') === $v) ? $v : '';
    }

    private function fcfa($v) {
        return number_format((float)$v, 0, ',', ' ') . ' FCFA';
    }

    private function exigerPost() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::csrfValide()) {
            Auth::flash('danger', "Requête invalide ou session expirée. Veuillez réessayer.");
            Auth::rediriger('index.php?action=loyers');
        }
    }

    // ------------------------------------------------------------------ SUIVI DES LOYERS

    public function loyers() {
        $etatFiltre = $this->get('etat');
        if (!in_array($etatFiltre, ['retard', 'du', 'bientot', 'a_jour'], true)) {
            $etatFiltre = '';
        }

        // Les contrats entièrement réglés jusqu'à leur fin ne s'affichent pas ici
        $tous = array_values(array_filter($this->paiements->getSuivi(), function ($s) { return $s['etat'] !== 'termine'; }));

        $compteurs = ['retard' => 0, 'du' => 0, 'bientot' => 0, 'a_jour' => 0];
        foreach ($tous as $s) { $compteurs[$s['etat']]++; }

        $lignes = $etatFiltre === '' ? $tous : array_values(array_filter($tous, function ($s) use ($etatFiltre) { return $s['etat'] === $etatFiltre; }));

        $suiviDepuis = $this->paiements->getSuiviDepuis();
        $encaisseMois = $this->paiements->getEncaisseMois();
        $flash = Auth::lireFlash();

        require __DIR__ . '/../Views/paiements/suivi.php';
    }

    // Date de départ du suivi des loyers (propriétaire)
    public function reglageSuivi() {
        $this->exigerPost();
        $date = $this->dateValide($this->post('suivi_depuis'));
        if ($date === '') {
            Auth::flash('danger', "Date invalide.");
        } else {
            $this->paiements->setSuiviDepuis($date);
            $this->journal->enregistrer(Auth::id(), Auth::nom(), 'suivi_modifie', 'Suivi des loyers à partir du ' . date('d/m/Y', strtotime($date)));
            Auth::flash('success', "Le suivi des loyers part désormais du " . date('d/m/Y', strtotime($date)) . ".");
        }
        Auth::rediriger('index.php?action=loyers');
    }

    // ------------------------------------------------------------------ ENCAISSEMENT

    // Formulaire d'encaissement du loyer d'un contrat
    public function nouveauPaiement($erreurs = [], $old = []) {
        $contratId = (int)($_GET['contrat_id'] ?? ($_POST['contrat_id'] ?? 0));
        $suivi = $contratId > 0 ? $this->paiements->getSuivi($contratId) : [];
        $s = $suivi[0] ?? null;

        if (!$s) {
            Auth::flash('danger', "Contrat introuvable.");
            Auth::rediriger('index.php?action=loyers');
        }
        if ($s['prochaine_echeance'] === null) {
            Auth::flash('info', "Le loyer de " . $s['locataire_prenom'] . " " . $s['locataire_nom'] . " (" . $s['code_bien'] . ") est réglé jusqu'à la fin du contrat.");
            Auth::rediriger('index.php?action=loyers');
        }

        $modes = PaiementModel::MODES;
        require __DIR__ . '/../Views/paiements/nouveau.php';
    }

    // Enregistre le paiement et ouvre le reçu
    public function enregistrer() {
        $this->exigerPost();

        $contratId = (int)$this->post('contrat_id');
        $suivi = $contratId > 0 ? $this->paiements->getSuivi($contratId) : [];
        $s = $suivi[0] ?? null;
        if (!$s || $s['prochaine_echeance'] === null) {
            Auth::flash('info', "Ce contrat n'a plus d'échéance à régler.");
            Auth::rediriger('index.php?action=loyers');
        }

        $erreurs = [];
        $datePaiement = $this->dateValide($this->post('date_paiement'));
        if ($datePaiement === '') {
            $erreurs[] = "La date de paiement est invalide.";
        } elseif ($datePaiement > date('Y-m-d')) {
            $erreurs[] = "La date de paiement ne peut pas être dans le futur.";
        }

        $montantBrut = str_replace([' ', ','], ['', '.'], $this->post('montant'));
        if (!is_numeric($montantBrut) || (float)$montantBrut <= 0 || (float)$montantBrut > 100000000) {
            $erreurs[] = "Le montant doit être un nombre positif.";
        }
        $montant = (float)$montantBrut;

        $mode = $this->post('mode_paiement');
        if (!in_array($mode, PaiementModel::MODES, true)) {
            $erreurs[] = "Choisissez un mode de paiement.";
        }
        $reference = mb_substr($this->post('reference'), 0, 100);
        $note = mb_substr($this->post('note'), 0, 255);

        if (!empty($erreurs)) {
            $_GET['contrat_id'] = $contratId;
            $this->nouveauPaiement($erreurs, [
                'date_paiement' => $this->post('date_paiement'), 'montant' => $this->post('montant'),
                'mode_paiement' => $mode, 'reference' => $reference, 'note' => $note
            ]);
            return;
        }

        $id = $this->paiements->enregistrer($contratId, $datePaiement, $montant, $mode, $reference, $note, Auth::id(), Auth::nom());
        if ($id === null) {
            Auth::flash('info', "Cette échéance vient d'être réglée : rien n'a été enregistré en double.");
            Auth::rediriger('index.php?action=loyers');
        }

        $p = $this->paiements->getPaiement($id);
        $this->notifications->marquerLuesPourEcheance($contratId, $p['echeance'], Auth::nom());
        $this->journal->enregistrer(Auth::id(), Auth::nom(), 'paiement_enregistre',
            $p['numero_recu'] . ' · ' . $p['code_bien'] . ' · ' . trim($p['locataire_prenom'] . ' ' . $p['locataire_nom'])
            . ' · ' . $this->fcfa($p['montant']) . ' · échéance du ' . date('d/m/Y', strtotime($p['echeance'])));

        Auth::rediriger('index.php?action=imprimer_recu&id=' . $id . '&auto=1');
    }

    // Reçu imprimable (existe uniquement pour un paiement enregistré)
    public function recu() {
        $p = $this->paiements->getPaiement((int)($_GET['id'] ?? 0));
        if (!$p) {
            http_response_code(404);
            echo "Reçu introuvable.";
            return;
        }
        // Le paiement couvre les 30 jours écoulés avant l'échéance
        $echeance = new DateTime($p['echeance']);
        $debutPeriode = (clone $echeance)->modify('-' . PaiementModel::PERIODE_JOURS . ' days');
        $finPeriode = (clone $echeance)->modify('-1 day');
        $prochaine = (clone $echeance)->modify('+' . PaiementModel::PERIODE_JOURS . ' days');
        $auto = !empty($_GET['auto']);
        $agence = (new ReglageModel($this->db))->getAgence();

        require __DIR__ . '/../Views/paiements/recu.php';
    }

    // ------------------------------------------------------------------ HISTORIQUE

    private function filtresHistorique() {
        $proprio = Auth::estProprietaire();
        $annule = $this->get('annule');
        return [
            'bien'    => $this->get('bien'),
            'contrat' => (int)$this->get('contrat'),
            'du'      => $this->dateValide($this->get('du')),
            'au'      => $this->dateValide($this->get('au')),
            // Seul le propriétaire voit les paiements annulés et les écarts de montant
            'annule'  => ($proprio && in_array($annule, ['oui', 'seulement'], true)) ? $annule : 'non',
            'ecart'   => ($proprio && $this->get('ecart') !== '') ? 1 : 0,
        ];
    }

    public function historique() {
        $filtres = $this->filtresHistorique();
        $parPage = 25;
        $page = max(1, (int)$this->get('page'));

        $res = $this->paiements->rechercher($filtres, $parPage, ($page - 1) * $parPage);
        $totalPages = max(1, (int)ceil($res['total'] / $parPage));
        if ($page > $totalPages) {
            $page = $totalPages;
            $res = $this->paiements->rechercher($filtres, $parPage, ($page - 1) * $parPage);
        }

        $lignes = $res['lignes'];
        $total = $res['total'];
        $somme = $res['somme'];
        $biens = $this->db->query("SELECT code_bien FROM biens ORDER BY code_bien ASC")->fetchAll(PDO::FETCH_COLUMN);
        $filtresActifs = array_filter($filtres, function ($v) { return $v !== '' && $v !== 0 && $v !== 'non'; });
        $flash = Auth::lireFlash();

        require __DIR__ . '/../Views/paiements/historique.php';
    }

    // Export CSV (propriétaire)
    public function exporter() {
        $filtres = $this->filtresHistorique();
        $res = $this->paiements->rechercher($filtres, null, 0);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="paiements_' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 : Excel affiche correctement les accents
        fputcsv($out, ['N° reçu', 'Date de paiement', 'Bien', 'Locataire', 'Échéance', 'Période du', 'Période au', 'Montant (FCFA)',
                       'Loyer attendu (FCFA)', 'Mode', 'Référence', 'Enregistré par', 'Enregistré le', 'Statut', 'Motif d\'annulation', 'Alertes'], ';');

        foreach ($res['lignes'] as $r) {
            $alertes = [];
            if ($r['ecart'])               { $alertes[] = 'Montant différent du loyer'; }
            if ($r['saisi_apres'] > 3)     { $alertes[] = 'Saisi ' . $r['saisi_apres'] . ' jours après le paiement'; }
            fputcsv($out, [
                $r['numero_recu'], $r['date_paiement'], $r['code_bien'], trim($r['locataire_prenom'] . ' ' . $r['locataire_nom']),
                $r['echeance'], $r['periode_debut'], $r['periode_fin'],
                str_replace('.', ',', (string)$r['montant']), str_replace('.', ',', (string)$r['loyer_attendu']),
                $r['mode_paiement'], $r['reference'], $r['enregistre_par'], $r['created_at'],
                $r['annule'] ? 'Annulé' : 'Valide', $r['motif_annulation'], implode(' | ', $alertes)
            ], ';');
        }
        fclose($out);
        exit;
    }

    // Annulation d'un paiement saisi par erreur (propriétaire, avec motif)
    public function annuler() {
        $this->exigerPost();
        $id = (int)$this->post('id');
        $motif = mb_substr($this->post('motif'), 0, 255);

        if (mb_strlen($motif) < 5) {
            Auth::flash('danger', "Indiquez un motif d'annulation (5 caractères minimum).");
        } else {
            $p = $this->paiements->getPaiement($id);
            if ($p && $this->paiements->annuler($id, $motif, Auth::nom())) {
                $this->journal->enregistrer(Auth::id(), Auth::nom(), 'paiement_annule', $p['numero_recu'] . ' · ' . $p['code_bien'] . ' · ' . $motif);
                Auth::flash('success', "Le paiement " . $p['numero_recu'] . " a été annulé. L'échéance correspondante redevient à payer.");
            } else {
                Auth::flash('danger', "Paiement introuvable ou déjà annulé.");
            }
        }
        Auth::rediriger('index.php?action=paiements&annule=oui');
    }

    // ------------------------------------------------------------------ RAPPORT FINANCIER (propriétaire)

    public function rapport() {
        $nbMois = (int)$this->get('mois');
        if (!in_array($nbMois, [6, 12, 24], true)) {
            $nbMois = 12;
        }
        $mois = $this->paiements->getRapportMensuel($nbMois);

        $totaux = ['attendu' => 0.0, 'regle' => 0.0, 'encaisse' => 0.0, 'nb_attendu' => 0, 'nb_regle' => 0];
        foreach ($mois as $m) {
            foreach ($totaux as $cle => $v) { $totaux[$cle] += $m[$cle]; }
        }
        $taux = $totaux['nb_attendu'] > 0 ? round($totaux['nb_regle'] / $totaux['nb_attendu'] * 100, 1) : null;

        // Impayés actuels, du plus ancien au plus récent
        $impayes = array_values(array_filter($this->paiements->getSuivi(), function ($s) { return (int)$s['nb_echus'] > 0; }));
        usort($impayes, function ($a, $b) { return strcmp($a['prochaine_echeance'], $b['prochaine_echeance']); });
        $totalImpayes = array_sum(array_column($impayes, 'montant_du'));

        $encaisseAnnee = (float)$this->db->query("
            SELECT COALESCE(SUM(montant), 0) FROM paiements_loyers WHERE annule = 0 AND YEAR(date_paiement) = YEAR(CURDATE())
        ")->fetchColumn();
        $suiviDepuis = $this->paiements->getSuiviDepuis();

        require __DIR__ . '/../Views/paiements/rapport.php';
    }

    // ------------------------------------------------------------------ ALERTES ET MESSAGES

    // Le propriétaire alerte le gérant à propos d'un loyer impayé
    public function alerterGerant() {
        $this->exigerPost();
        $retours = ['dashboard' => 'index.php?action=dashboard', 'rapport' => 'index.php?action=rapport_loyers#impayes'];
        $retour = $retours[$this->post('retour')] ?? 'index.php?action=loyers';

        $suivi = $this->paiements->getSuivi((int)$this->post('contrat_id'));
        $s = $suivi[0] ?? null;
        if (!$s || !in_array($s['etat'], ['du', 'retard'], true)) {
            Auth::flash('info', "Ce loyer n'est plus en retard : aucune alerte envoyée.");
            Auth::rediriger($retour);
        }

        $locataire = trim($s['locataire_prenom'] . ' ' . $s['locataire_nom']);
        $retardJours = max(0, -(int)$s['jours']);
        $titre = "Loyer impayé : " . $s['code_bien'];
        $message = $locataire . " (" . $s['code_bien'] . ") devait payer " . $this->fcfa($s['montant_loyer']) . " le "
                 . date('d/m/Y', strtotime($s['prochaine_echeance'])) . " — "
                 . ($retardJours > 0 ? $retardJours . " jour(s) de retard. " : "échéance aujourd'hui. ")
                 . "Merci de relancer le locataire et d'enregistrer le paiement dès réception.";

        $this->notifications->creer('gerant', 'alerte_paiement', $titre, $message, $s['contrat_id'], $s['prochaine_echeance'],
            'index.php?action=nouveau_paiement&contrat_id=' . (int)$s['contrat_id'], Auth::nom());
        $this->journal->enregistrer(Auth::id(), Auth::nom(), 'alerte_gerant', $s['code_bien'] . ' · ' . $locataire . ' · ' . $retardJours . ' j de retard');

        Auth::flash('success', "Le gérant a été alerté pour le loyer de " . $locataire . " (" . $s['code_bien'] . ").");
        Auth::rediriger($retour);
    }

    // Messages : le gérant lit ses alertes, le propriétaire voit celles qu'il a envoyées
    public function notifications() {
        $liste = $this->notifications->lister('gerant', 100);
        $flash = Auth::lireFlash();
        require __DIR__ . '/../Views/paiements/notifications.php';
    }

    public function notificationLue() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::csrfValide()) {
            Auth::rediriger('index.php?action=notifications');
        }
        if ($this->post('toutes') !== '') {
            $n = $this->notifications->toutMarquerLu('gerant', Auth::nom());
            if ($n > 0) { $this->journal->enregistrer(Auth::id(), Auth::nom(), 'notification_lue', $n . ' alerte(s)'); }
        } else {
            $id = (int)$this->post('id');
            if ($this->notifications->marquerLue($id, 'gerant', Auth::nom()) > 0) {
                $this->journal->enregistrer(Auth::id(), Auth::nom(), 'notification_lue', 'Alerte #' . $id);
            }
        }
        $retour = ($this->post('retour') === 'dashboard') ? 'index.php?action=dashboard' : 'index.php?action=notifications';
        Auth::rediriger($retour);
    }
}
?>
