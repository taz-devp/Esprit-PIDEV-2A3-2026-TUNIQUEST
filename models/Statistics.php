<?php
/** Chiffres de tous les modules (page Statistiques du back-office). */
class Statistics extends Model
{
    public function count(string $table): int
    {
        return (int) $this->value("SELECT COUNT(*) FROM `$table`");
    }

    /** Lignes d'une requête ; tableau vide si un module n'est pas installé. */
    private function rows(string $sql, array $params = []): array
    {
        try {
            $st = $this->db()->prepare($sql);
            $st->execute($params);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('Statistiques : ' . $e->getMessage());
            return [];
        }
    }

    /** Les $n derniers mois, du plus ancien au mois en cours : ['2026-08' => 0, ...] */
    public static function months(int $n): array
    {
        $first = new DateTimeImmutable('first day of this month');
        $out = [];
        for ($i = $n - 1; $i >= 0; $i--) {
            $out[$first->modify("-$i months")->format('Y-m')] = 0;
        }
        return $out;
    }

    /** @return array{money: array<string,float>, bookings: array<string,int>, users: array<string,int>} */
    public function timeline(int $n): array
    {
        $since = array_key_first(self::months($n)) . '-01';
        $fill = static function (array $rows) use ($n): array {
            $out = self::months($n);
            foreach ($rows as $r) {
                if (isset($out[$r['m']])) {
                    $out[$r['m']] = $r['v'] + 0;
                }
            }
            return $out;
        };
        return [
            'money'    => $fill($this->rows("SELECT DATE_FORMAT(paid_at, '%Y-%m') m, SUM(amount) v FROM reservations
                                             WHERE status = 'Confirmée' AND paid_at >= ? GROUP BY m", [$since])),
            'bookings' => $fill($this->rows("SELECT DATE_FORMAT(created_at, '%Y-%m') m, COUNT(*) v FROM reservations WHERE created_at >= ? GROUP BY m", [$since])),
            'users'    => $fill($this->rows("SELECT DATE_FORMAT(created_at, '%Y-%m') m, COUNT(*) v FROM users WHERE created_at >= ? GROUP BY m", [$since])),
        ];
    }

    public function statuses(string $since): array
    {
        return $this->rows('SELECT status AS label, COUNT(*) AS n FROM reservations WHERE created_at >= ? GROUP BY status', [$since]);
    }

    /** Arrivées par jour (0 = lundi) et tranche horaire (0 = nuit … 3 = soir) */
    public function heatmap(string $since): array
    {
        $grid = array_fill(0, 7, array_fill(0, 4, 0));
        foreach ($this->rows("SELECT WEEKDAY(start_date) d, FLOOR(HOUR(start_date) / 6) h, COUNT(*) n FROM reservations
                              WHERE created_at >= ? AND status NOT IN ('Annulée', 'Refusée', 'Expirée') GROUP BY d, h", [$since]) as $r) {
            $grid[(int) $r['d']][(int) $r['h']] = (int) $r['n'];
        }
        return $grid;
    }

    public function topResources(string $since): array
    {
        return $this->rows("SELECT res.id, res.name, res.type, res.image_url, COUNT(*) n,
                                   COALESCE(SUM(CASE WHEN r.status = 'Confirmée' AND r.paid_at IS NOT NULL THEN r.amount END), 0) money
                            FROM reservations r JOIN resources res ON res.id = r.resource_id
                            WHERE r.created_at >= ? AND r.status NOT IN ('Annulée', 'Refusée', 'Expirée')
                            GROUP BY res.id, res.name, res.type, res.image_url ORDER BY n DESC, money DESC LIMIT 5", [$since]);
    }

    /** Nombre d'avis par note : [5 => n, 4 => n, ...] */
    public function ratings(): array
    {
        $out = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($this->rows("SELECT rating, COUNT(*) n FROM reviews WHERE status = 'visible' GROUP BY rating") as $r) {
            $out[(int) $r['rating']] = (int) $r['n'];
        }
        return $out;
    }

    /** Parcours des défis : inscrits, preuve envoyée, validés */
    public function challengeSteps(): array
    {
        $r = $this->rows("SELECT COUNT(*) a, SUM(statut <> 'En cours') b, SUM(statut = 'Validé') c FROM challenge_participations")[0] ?? [];
        return ['Participations' => (int) ($r['a'] ?? 0), 'Preuves envoyées' => (int) ($r['b'] ?? 0), 'Défis validés' => (int) ($r['c'] ?? 0)];
    }

    /** Ce qui attend une décision de l'administrateur : [libellé, nombre, lien] */
    public function todo(): array
    {
        $n = fn(string $sql): int => (int) $this->value($sql);
        return [
            ['Réservations en attente', $n("SELECT COUNT(*) FROM reservations WHERE status = 'En attente' AND expire_at > NOW()"), 'index.php?page=reservations'],
            ['Preuves de défis à vérifier', $n("SELECT COUNT(*) FROM challenge_participations WHERE statut = 'En attente'"), 'challenges.php?c=admin_participation'],
            ['Récompenses à remettre', $n("SELECT COUNT(*) FROM reward_claims WHERE statut = 'À retirer'"), 'challenges.php?c=admin_participation'],
            ['Avis signalés', $n("SELECT COUNT(*) FROM review_reports WHERE status = 'pending'"), 'reviews.php?action=admin_reports'],
        ];
    }

    /** Table absente (module pas encore installé) : on affiche 0 au lieu de bloquer la page. */
    private function value(string $sql)
    {
        try {
            $v = $this->db()->query($sql)->fetchColumn();
            return $v === false ? null : $v;
        } catch (PDOException $e) {
            error_log('Statistiques : ' . $e->getMessage());
            return null;
        }
    }
}
