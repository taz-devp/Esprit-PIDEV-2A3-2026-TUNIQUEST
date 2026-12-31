<?php
// Module Défis & Récompenses : un défi touristique et les points qu'il rapporte
class Challenge
{
    public const STATUTS = ['Actif', 'Inactif'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /** Tous les défis (back office) */
    public function all(): array
    {
        return $this->db->query('SELECT * FROM challenges ORDER BY id DESC')->fetchAll();
    }

    /** Défis visibles par les visiteurs : actifs et non terminés */
    public function visibles(): array
    {
        return $this->db->query(
            "SELECT * FROM challenges
             WHERE statut = 'Actif' AND date_fin >= CURDATE()
             ORDER BY date_fin ASC"
        )->fetchAll();
    }

    public function find(int $id)
    {
        $st = $this->db->prepare('SELECT * FROM challenges WHERE id = :id');
        $st->execute(['id' => $id]);
        return $st->fetch();
    }

    public function create(array $d): int
    {
        $st = $this->db->prepare(
            'INSERT INTO challenges (titre, description, date_debut, date_fin, points, statut)
             VALUES (:titre, :description, :date_debut, :date_fin, :points, :statut)'
        );
        $st->execute($this->params($d));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $st = $this->db->prepare(
            'UPDATE challenges
             SET titre = :titre, description = :description, date_debut = :date_debut,
                 date_fin = :date_fin, points = :points, statut = :statut
             WHERE id = :id'
        );
        $st->execute($this->params($d) + ['id' => $id]);
    }

    public function delete(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM challenges WHERE id = :id');
        $st->execute(['id' => $id]);
    }

    /** Chiffres du tableau de bord */
    public function stats(): array
    {
        return $this->db->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(statut = 'Actif'), 0) AS actifs,
                    COALESCE(SUM(points), 0) AS points
             FROM challenges"
        )->fetch();
    }

    /** Sécurité serveur : mêmes règles que public/js/challenges.js */
    public static function validate(array $d): array
    {
        $errors = [];
        $titre = mb_strlen($d['titre']);
        if ($titre < 3 || $titre > 150) {
            $errors['titre'] = 'Le titre doit contenir entre 3 et 150 caractères.';
        }
        $desc = mb_strlen($d['description']);
        if ($desc < 10 || $desc > 1000) {
            $errors['description'] = 'La description doit contenir entre 10 et 1000 caractères.';
        }
        $debutOk = self::isDate($d['date_debut']);
        if (!$debutOk) {
            $errors['date_debut'] = 'La date de début est obligatoire.';
        }
        if (!self::isDate($d['date_fin'])) {
            $errors['date_fin'] = 'La date de fin est obligatoire.';
        } elseif ($debutOk && $d['date_fin'] <= $d['date_debut']) {
            $errors['date_fin'] = 'La date de fin doit être après la date de début.';
        }
        if (!preg_match('/^\d{1,6}$/', $d['points']) || (int) $d['points'] < 1 || (int) $d['points'] > 100000) {
            $errors['points'] = 'Les points doivent être un nombre entier entre 1 et 100000.';
        }
        if (!in_array($d['statut'], self::STATUTS, true)) {
            $errors['statut'] = 'Veuillez choisir un statut.';
        }
        return $errors;
    }

    private static function isDate(string $v): bool
    {
        $dt = DateTime::createFromFormat('Y-m-d', $v);
        return $dt !== false && $dt->format('Y-m-d') === $v;
    }

    private function params(array $d): array
    {
        return [
            'titre'       => $d['titre'],
            'description' => $d['description'],
            'date_debut'  => $d['date_debut'],
            'date_fin'    => $d['date_fin'],
            'points'      => (int) $d['points'],
            'statut'      => $d['statut'],
        ];
    }
}
