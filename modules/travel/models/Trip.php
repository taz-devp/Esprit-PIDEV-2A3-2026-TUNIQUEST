<?php
class Trip
{
    public const DAILY_COST = 80.0;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function allWithPreference(?string $search = null, ?int $preferenceId = null): array
    {
        $sql = "SELECT t.*, p.label AS preference_label, p.default_budget, p.interests, p.language
                FROM trip t
                INNER JOIN preference p ON t.preference_id = p.id";
        $params = [];
        $where = [];

        if ($search !== null && $search !== '') {
            $where[] = '(t.title LIKE :s1 OR t.region LIKE :s2 OR t.stops LIKE :s3 OR p.label LIKE :s4)';
            $like = '%' . $search . '%';
            $params['s1'] = $like;
            $params['s2'] = $like;
            $params['s3'] = $like;
            $params['s4'] = $like;
        }
        if ($preferenceId !== null && $preferenceId > 0) {
            $where[] = 't.preference_id = :pid';
            $params['pid'] = $preferenceId;
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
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

    /** Même titre et même région : c'est un doublon. */
    public function exists(string $title, string $region, int $exceptId = 0): bool
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM trip WHERE LOWER(title) = LOWER(:t) AND LOWER(region) = LOWER(:r) AND id <> :id');
        $st->execute(['t' => $title, 'r' => $region, 'id' => $exceptId]);
        return (int) $st->fetchColumn() > 0;
    }

    /** "Jour 1 : Tunis" => [['jour' => 1, 'lieu' => 'Tunis'], ...] */
    public static function days(string $stops): array
    {
        $days = [];
        foreach (preg_split('/\R/', str_replace('\n', "\n", $stops)) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $days[] = preg_match('/^jour\s*(\d+)\s*[:\-]\s*(.+)$/iu', $line, $m)
                ? ['jour' => (int) $m[1], 'lieu' => $m[2]]
                : ['jour' => count($days) + 1, 'lieu' => $line];
        }
        return $days;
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
