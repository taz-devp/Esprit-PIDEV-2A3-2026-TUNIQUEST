<?php
class Preference
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function all(): array
    {
        $sql = "SELECT p.*,
                  (SELECT COUNT(*) FROM trip t WHERE t.preference_id = p.id) AS trip_count
                FROM preference p
                ORDER BY p.id DESC";
        return $this->db->query($sql)->fetchAll();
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
