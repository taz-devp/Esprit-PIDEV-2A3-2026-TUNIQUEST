<?php
class Trip
{
    public const DAILY_COST = 80.0;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function allWithPreference(?string $search = null): array
    {
        $sql = "SELECT t.*, p.label AS preference_label, p.default_budget, p.interests, p.language
                FROM trip t
                INNER JOIN preference p ON t.preference_id = p.id";
        $params = [];

        if ($search !== null && $search !== '') {
            $sql .= ' WHERE t.title LIKE :s1 OR t.region LIKE :s2 OR t.stops LIKE :s3 OR p.label LIKE :s4';
            $like = '%' . $search . '%';
            $params['s1'] = $like;
            $params['s2'] = $like;
            $params['s3'] = $like;
            $params['s4'] = $like;
        }

        $sql .= ' ORDER BY t.id DESC';
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function find(int $id)
    {
        $st = $this->db->prepare(
            "SELECT t.*, p.label AS preference_label, p.default_budget, p.interests, p.language
             FROM trip t
             INNER JOIN preference p ON t.preference_id = p.id
             WHERE t.id = :id"
        );
        $st->execute(['id' => $id]);
        return $st->fetch();
    }

    public function create(array $d): int
    {
        $st = $this->db->prepare(
            'INSERT INTO trip (preference_id, title, duration, region, stops)
             VALUES (:preference_id, :title, :duration, :region, :stops)'
        );
        $st->execute([
            'preference_id' => (int) $d['preference_id'],
            'title'         => $d['title'],
            'duration'      => (int) $d['duration'],
            'region'        => $d['region'],
            'stops'         => $d['stops'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $st = $this->db->prepare(
            'UPDATE trip
             SET preference_id = :preference_id, title = :title,
                 duration = :duration, region = :region, stops = :stops
             WHERE id = :id'
        );
        $st->execute([
            'preference_id' => (int) $d['preference_id'],
            'title'         => $d['title'],
            'duration'      => (int) $d['duration'],
            'region'        => $d['region'],
            'stops'         => $d['stops'],
            'id'            => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM trip WHERE id = :id');
        $st->execute(['id' => $id]);
    }

    /** Statistiques pour le tableau de bord Planification IA */
    public function stats(): array
    {
        $row = $this->db->query(
            'SELECT
               (SELECT COUNT(*) FROM preference) AS pref_count,
               (SELECT COUNT(*) FROM trip) AS trip_count,
               COALESCE((SELECT ROUND(AVG(default_budget), 2) FROM preference), 0) AS avg_budget,
               COALESCE((SELECT ROUND(AVG(duration * ' . self::DAILY_COST . '), 2) FROM trip), 0) AS avg_cost'
        )->fetch();

        return [
            'prefCount' => (int) ($row['pref_count'] ?? 0),
            'tripCount' => (int) ($row['trip_count'] ?? 0),
            'avgBudget' => (float) ($row['avg_budget'] ?? 0),
            'avgCost'   => (float) ($row['avg_cost'] ?? 0),
        ];
    }

    /** Validation côté serveur + règle métier du coût journalier */
    public static function validate(array $d, ?array $pref): array
    {
        $errors = [];

        $title = trim($d['title'] ?? '');
        if (mb_strlen($title) < 3 || mb_strlen($title) > 150) {
            $errors['title'] = 'Le titre doit contenir entre 3 et 150 caractères.';
        }

        if (!$pref) {
            $errors['preference_id'] = 'Profil de préférence introuvable.';
        }

        $durRaw = (string) ($d['duration'] ?? '');
        $duration = ctype_digit($durRaw) ? (int) $durRaw : 0;
        if ($duration < 1 || $duration > 30) {
            $errors['duration'] = 'La durée doit être comprise entre 1 et 30 jours.';
        }

        if (trim($d['region'] ?? '') === '') {
            $errors['region'] = 'La région est obligatoire.';
        }

        if (trim($d['stops'] ?? '') === '') {
            $errors['stops'] = 'Les étapes (stops) sont obligatoires.';
        }

        if ($pref && $duration >= 1 && $duration <= 30) {
            $budgetCap = (float) ($pref['default_budget'] ?? 0);
            $estimatedCost = $duration * self::DAILY_COST;
            if ($budgetCap > 0 && $estimatedCost > $budgetCap) {
                $errors['duration'] = 'Règle métier : coût estimé ('
                    . money($estimatedCost)
                    . ') supérieur au budget max ('
                    . money($budgetCap)
                    . ').';
            }
        }

        return $errors;
    }
}
