<?php
// Métiers avancés : tarification dynamique, fidélité, recommandation, prévision
class Metier
{
    /** Le prix monte avec le taux de remplissage : +10 % dès 50 %, +20 % dès 80 % */
    public static function prixDynamique(float $base, int $vendus, int $quota): float
    {
        $taux = $quota > 0 ? $vendus / $quota : 0;
        $coef = $taux >= 0.8 ? 1.20 : ($taux >= 0.5 ? 1.10 : 1.0);
        return round($base * $coef, 2);
    }

    /** Remise fidélité selon les inscriptions confirmées : 10 % dès 3, 15 % dès 5 */
    public static function tauxFidelite(int $userId): int
    {
        $st = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM event_registration WHERE user_id = :u AND statut = 'confirmee'"
        );
        $st->execute(['u' => $userId]);
        $n = (int) $st->fetchColumn();
        return $n >= 5 ? 15 : ($n >= 3 ? 10 : 0);
    }

    public static function appliquerRemise(float $prix, int $userId): float
    {
        return round($prix * (100 - self::tauxFidelite($userId)) / 100, 2);
    }

    /** 3 événements suggérés : lieu et organisateur déjà fréquentés, puis popularité */
    public static function recommandations(int $userId): array
    {
        $events = (new Event())->all();
        $mine = array_column((new EventRegistration())->byUser($userId), 'event_id');
        $lieux = $orgs = [];
        foreach ($events as $e) {
            if (in_array($e['id'], $mine)) {
                $lieux[] = $e['lieu'];
                $orgs[] = $e['organisateur_id'];
            }
        }
        $choix = [];
        foreach ($events as $e) {
            if (in_array($e['id'], $mine) || strtotime($e['date_debut']) <= time() || $e['inscrits'] >= $e['capacite_max']) {
                continue;
            }
            $e['score'] = (in_array($e['lieu'], $lieux) ? 3 : 0)
                + (in_array($e['organisateur_id'], $orgs) ? 2 : 0)
                + 2 * $e['inscrits'] / max(1, $e['capacite_max']);
            $choix[] = $e;
        }
        usort($choix, fn($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($choix, 0, 3);
    }

    /** Prévision de remplissage à partir du rythme moyen des inscriptions */
    public static function prevision(array $s): array
    {
        $debut = strtotime($s['date_debut']);
        $reste = (int) $s['capacite_max'] - (int) $s['confirmes'];
        if ($reste <= 0) {
            return ['Complet', 'wait'];
        }
        if ($debut <= time()) {
            return ['Événement commencé', 'muted'];
        }
        if (!$s['premiere'] || !(int) $s['confirmes']) {
            return ['Pas encore de ventes', 'muted'];
        }
        $rythme = $s['confirmes'] / max(1, (time() - strtotime($s['premiere'])) / 86400);
        $complet = time() + (int) ceil($reste / $rythme) * 86400;
        if ($complet <= $debut) {
            return ['Complet prévu le ' . date('d/m/Y', $complet), 'confirmee'];
        }
        $final = (int) $s['confirmes'] + $rythme * ($debut - time()) / 86400;
        return ['Risque : ' . (int) round($final / $s['capacite_max'] * 100) . ' % prévu (promotion conseillée)', 'wait'];
    }
}
