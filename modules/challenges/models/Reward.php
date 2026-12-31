<?php
// Module Défis & Récompenses : une récompense accessible selon les points requis
class Reward
{
    public const TYPES = ['Bon cadeau', 'Activité', 'Produit', 'Réduction', 'Badge', 'Autre'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function all(): array
    {
        return $this->db->query('SELECT * FROM rewards ORDER BY id DESC')->fetchAll();
    }

    public function find(int $id)
    {
        $st = $this->db->prepare('SELECT * FROM rewards WHERE id = :id');
        $st->execute(['id' => $id]);
        return $st->fetch();
    }

    public function create(array $d): int
    {
        $st = $this->db->prepare(
            'INSERT INTO rewards (nom, description, points_requis, type)
             VALUES (:nom, :description, :points_requis, :type)'
        );
        $st->execute($this->params($d));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $st = $this->db->prepare(
            'UPDATE rewards
             SET nom = :nom, description = :description, points_requis = :points_requis, type = :type
             WHERE id = :id'
        );
        $st->execute($this->params($d) + ['id' => $id]);
    }

    public function delete(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM rewards WHERE id = :id');
        $st->execute(['id' => $id]);
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM rewards')->fetchColumn();
    }

    /** Sécurité serveur : mêmes règles que public/js/challenges.js */
    public static function validate(array $d): array
    {
        $errors = [];
        $nom = mb_strlen($d['nom']);
        if ($nom < 3 || $nom > 150) {
            $errors['nom'] = 'Le nom doit contenir entre 3 et 150 caractères.';
        }
        $desc = mb_strlen($d['description']);
        if ($desc < 10 || $desc > 1000) {
            $errors['description'] = 'La description doit contenir entre 10 et 1000 caractères.';
        }
        if (!preg_match('/^\d{1,6}$/', $d['points_requis']) || (int) $d['points_requis'] < 1 || (int) $d['points_requis'] > 100000) {
            $errors['points_requis'] = 'Les points doivent être un nombre entier entre 1 et 100000.';
        }
        if (!in_array($d['type'], self::TYPES, true)) {
            $errors['type'] = 'Veuillez choisir un type.';
        }
        return $errors;
    }

    private function params(array $d): array
    {
        return [
            'nom'           => $d['nom'],
            'description'   => $d['description'],
            'points_requis' => (int) $d['points_requis'],
            'type'          => $d['type'],
        ];
    }
}
