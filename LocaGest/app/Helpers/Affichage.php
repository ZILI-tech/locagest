<?php
/** Petites fonctions d'affichage partagées par les vues. */
class Affichage {
    // Valeurs autorisées pour les listes déroulantes des biens
    const TYPES_BIEN   = ['Appartement', 'Studio', 'Chambre', 'Villa', 'Magasin', 'Bureau'];
    const STATUTS_BIEN = ['Disponible', 'Occupé', 'En maintenance'];

    /** Échappe un texte pour l'insérer dans du HTML. */
    public static function e($v) {
        return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    }

    public static function fcfa($v) {
        return number_format((float)$v, 0, ',', ' ') . ' FCFA';
    }

    public static function date($d) {
        return ($d && $d > '1000-01-01') ? date('d/m/Y', strtotime($d)) : '—';
    }

    // Pastille d'état d'un loyer, à partir d'une ligne de PaiementModel::getSuivi()
    public static function badgeEtat(array $s) {
        $jours = $s['jours'];
        switch ($s['etat']) {
            case 'retard':
                return '<span class="badge text-bg-danger">En retard de ' . (int)(-$jours) . ' j</span>';
            case 'du':
                return $jours === 0
                    ? '<span class="badge text-bg-warning">À payer aujourd\'hui</span>'
                    : '<span class="badge text-bg-warning">En retard de ' . (int)(-$jours) . ' j</span>';
            case 'bientot':
                return '<span class="badge text-bg-info">Dans ' . (int)$jours . ' j</span>';
            case 'a_jour':
                return '<span class="badge text-bg-success">À jour</span>';
            default:
                return '<span class="badge text-bg-secondary">Terminé</span>';
        }
    }

    /** Couleur Bootstrap associée au statut d'un bien (vert = libre, rouge = loué, jaune = maintenance). */
    public static function couleurStatutBien($statut) {
        $s = mb_strtolower(trim((string)$statut));
        if (in_array($s, ['disponible', 'libre'], true))                          { return 'success'; }
        if (mb_strpos($s, 'occup') !== false || in_array($s, ['loué', 'loue'], true)) { return 'danger'; }
        if (mb_strpos($s, 'maint') !== false || mb_strpos($s, 'travaux') !== false)   { return 'warning'; }
        return 'secondary';
    }

    public static function badgeStatutBien($statut) {
        $c = self::couleurStatutBien($statut);
        return '<span class="badge text-bg-' . $c . '">' . self::e($statut !== '' ? $statut : 'Inconnu') . '</span>';
    }

    /**
     * État d'un contrat à partir de ses dates et de son statut (même règle que ContratModel::sqlActif()).
     *  - résilié : actif jusqu'à la date d'effet de la résiliation (exclue) ;
     *  - sinon   : actif tant que la date de fin n'est pas dépassée (durée indéterminée = toujours actif).
     * @return array code, libelle, classe (couleur Bootstrap), actif (bool), jours_restants (int|null)
     */
    public static function etatContrat(array $c) {
        $aujourdhui = new DateTime('today');
        $fin = (!empty($c['date_fin']) && $c['date_fin'] > '2000-01-01') ? new DateTime($c['date_fin']) : null;
        $jours = $fin ? (int)$aujourdhui->diff($fin)->format('%r%a') : null;
        $statut = mb_strtolower(trim((string)($c['statut'] ?? '')));

        if (in_array($statut, ['résilié', 'resilie'], true)) {
            // Préavis en cours (date d'effet future), sauf contrat annulé avant d'avoir commencé
            if ($fin !== null && $jours > 0 && $c['date_fin'] > ($c['date_debut'] ?? '')) {
                return ['code' => 'resiliation_prevue', 'libelle' => 'Résiliation au ' . $fin->format('d/m/Y'),
                        'classe' => 'warning', 'actif' => true, 'jours_restants' => $jours];
            }
            return ['code' => 'resilie', 'libelle' => 'Résilié', 'classe' => 'danger', 'actif' => false, 'jours_restants' => null];
        }
        if ($fin === null) {
            return ['code' => 'indetermine', 'libelle' => 'En cours (durée indéterminée)', 'classe' => 'success', 'actif' => true, 'jours_restants' => null];
        }
        if ($jours < 0) {
            return ['code' => 'ecoule', 'libelle' => 'Écoulé', 'classe' => 'secondary', 'actif' => false, 'jours_restants' => $jours];
        }
        if ($jours <= 30) {
            return ['code' => 'fin_proche', 'libelle' => $jours === 0 ? "Se termine aujourd'hui" : 'Fin dans ' . $jours . ' j',
                    'classe' => 'warning', 'actif' => true, 'jours_restants' => $jours];
        }
        return ['code' => 'en_cours', 'libelle' => 'En cours', 'classe' => 'success', 'actif' => true, 'jours_restants' => $jours];
    }

    public static function badgeContrat(array $c) {
        $e = self::etatContrat($c);
        return '<span class="badge text-bg-' . $e['classe'] . '">' . self::e($e['libelle']) . '</span>';
    }
}
