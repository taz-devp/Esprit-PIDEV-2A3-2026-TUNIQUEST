<?php
class Preference
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function all(?string $search = null): array
    {
        $sql = "SELECT p.*,
                  (SELECT COUNT(*) FROM trip t WHERE t.preference_id = p.id) AS trip_count
                FROM preference p";
        $params = [];

        if ($search !== null && $search !== '') {
            $sql .= ' WHERE p.label LIKE :s1 OR p.interests LIKE :s2 OR p.language LIKE :s3';
            $like = '%' . $search . '%';
            $params['s1'] = $like;
            $params['s2'] = $like;
            $params['s3'] = $like;
        }

        $sql .= ' ORDER BY p.id DESC';
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Ajoute le cœur de l'utilisateur, ou le retire s'il existe déjà */
    public function toggleFavorite(int $userId, int $prefId): void
    {
        $params = ['u' => $userId, 'p' => $prefId];
        $st = $this->db->prepare('DELETE FROM preference_favorite WHERE user_id = :u AND preference_id = :p');
        $st->execute($params);
        if ($st->rowCount() === 0) {
            $this->db->prepare('INSERT INTO preference_favorite (user_id, preference_id) VALUES (:u, :p)')
                     ->execute($params);
        }
    }

    /** Identifiants des profils aimés par un utilisateur */
    public function favoriteIds(int $userId): array
    {
        $st = $this->db->prepare('SELECT preference_id FROM preference_favorite WHERE user_id = :u');
        $st->execute(['u' => $userId]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Profils ayant au moins un cœur, du plus aimé au moins aimé : [id => ['label', 'total']] */
    public function favoriteStats(): array
    {
        return $this->db->query(
            'SELECT p.id, p.label, COUNT(*) AS total
             FROM preference_favorite f
             JOIN preference p ON p.id = f.preference_id
             GROUP BY p.id, p.label
             ORDER BY total DESC, p.label'
        )->fetchAll(PDO::FETCH_UNIQUE);
    }

    public function find(int $id)
    {
        $st = $this->db->prepare('SELECT * FROM preference WHERE id = :id');
        $st->execute(['id' => $id]);
        return $st->fetch();
    }

    public function create(array $d): int
    {
        $st = $this->db->prepare(
            'INSERT INTO preference (label, default_budget, interests, language)
             VALUES (:label, :default_budget, :interests, :language)'
        );
        $st->execute([
            'label'          => $d['label'],
            'default_budget' => (float) $d['default_budget'],
            'interests'      => $d['interests'],
            'language'       => $d['language'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $st = $this->db->prepare(
            'UPDATE preference
             SET label = :label, default_budget = :default_budget,
                 interests = :interests, language = :language
             WHERE id = :id'
        );
        $st->execute([
            'label'          => $d['label'],
            'default_budget' => (float) $d['default_budget'],
            'interests'      => $d['interests'],
            'language'       => $d['language'],
            'id'             => $id,
        ]);
    }

    public function hasTrips(int $id): bool
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM trip WHERE preference_id = :id');
        $st->execute(['id' => $id]);
        return (int) $st->fetchColumn() > 0;
    }

    public function delete(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM preference WHERE id = :id');
        $st->execute(['id' => $id]);
    }

    /** Même libellé : c'est un doublon. */
    public function exists(string $label, int $exceptId = 0): bool
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM preference WHERE LOWER(label) = LOWER(:l) AND id <> :id');
        $st->execute(['l' => $label, 'id' => $exceptId]);
        return (int) $st->fetchColumn() > 0;
    }

    public static function validate(array $d): array
    {
        $errors = [];
        $label = trim($d['label'] ?? '');
        if (mb_strlen($label) < 2 || mb_strlen($label) > 150) {
            $errors['label'] = 'Le libellé doit contenir entre 2 et 150 caractères.';
        }

        $budgetRaw = str_replace(',', '.', (string) ($d['default_budget'] ?? ''));
        if (!is_numeric($budgetRaw) || (float) $budgetRaw <= 0) {
            $errors['default_budget'] = 'Le budget doit être supérieur à 0 DT.';
        }

        if (trim($d['interests'] ?? '') === '') {
            $errors['interests'] = 'Les centres d\'intérêt sont obligatoires.';
        }

        if (!in_array($d['language'] ?? 'fr', ['fr', 'en', 'ar'], true)) {
            $errors['language'] = 'Langue invalide.';
        }

        return $errors;
    }
}
