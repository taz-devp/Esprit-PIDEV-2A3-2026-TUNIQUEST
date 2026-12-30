<?php
/** Chiffres du module Voyages (tableau de bord et page Statistiques). */
class Statistics extends Model
{
    private function rows(string $sql, array $params = []): array
    {
        $st = $this->db()->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Totaux affichés en haut des pages */
    public function totals(): array
    {
        return array_map('floatval', $this->rows("SELECT
            (SELECT COUNT(*) FROM trip) AS trips, (SELECT COUNT(DISTINCT region) FROM trip) AS regions,
            (SELECT COALESCE(AVG(duration), 0) FROM trip) AS days, (SELECT COUNT(*) FROM preference) AS profiles,
            (SELECT COUNT(*) FROM preference_favorite) AS hearts, (SELECT COUNT(*) FROM destination) AS destinations,
            (SELECT COUNT(*) FROM point_interet) AS points, (SELECT COUNT(*) FROM users) AS users,
            (SELECT COUNT(*) FROM users WHERE is_active = 1) AS active")[0]);
    }

    /** Une ligne par profil : itinéraires, cœurs, durée moyenne et budget */
    public function profiles(): array
    {
        return $this->rows('SELECT p.id, p.label, p.interests, p.default_budget AS budget,
                                   (SELECT COUNT(*) FROM trip t WHERE t.preference_id = p.id) AS trips,
                                   (SELECT AVG(t.duration) FROM trip t WHERE t.preference_id = p.id) AS days,
                                   (SELECT COUNT(*) FROM preference_favorite f WHERE f.preference_id = p.id) AS hearts
                            FROM preference p ORDER BY p.label');
    }

    /** Itinéraires par durée, avec les mêmes tranches que les filtres du site */
    public function durations(): array
    {
        $r = $this->rows('SELECT SUM(duration <= 2) a, SUM(duration BETWEEN 3 AND 4) b, SUM(duration >= 5) c FROM trip')[0];
        return ['Week-end (1 à 2 jours)' => (int) $r['a'], '3 à 4 jours' => (int) $r['b'], '5 jours et plus' => (int) $r['c']];
    }

    public function destinations(): array
    {
        return $this->rows('SELECT d.id, d.nom AS label, COUNT(p.id) AS n FROM destination d
                            LEFT JOIN point_interet p ON p.id_destination = d.id GROUP BY d.id, d.nom ORDER BY n DESC, d.nom');
    }

    /** Nouveaux comptes des $n derniers mois, du plus ancien au mois en cours : ['2026-08' => 0, ...] */
    public function newUsers(int $n): array
    {
        $first = new DateTimeImmutable('first day of this month');
        $out = [];
        for ($i = $n - 1; $i >= 0; $i--) {
            $out[$first->modify("-$i months")->format('Y-m')] = 0;
        }
        foreach ($this->rows("SELECT DATE_FORMAT(created_at, '%Y-%m') m, COUNT(*) v FROM users WHERE created_at >= ? GROUP BY m", [array_key_first($out) . '-01']) as $r) {
            if (isset($out[$r['m']])) {
                $out[$r['m']] = (int) $r['v'];
            }
        }
        return $out;
    }
}
