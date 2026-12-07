<?php
declare(strict_types=1);

class Categorie
{
    private ?int $id = null;
    private string $nom = '';
    private ?string $description = null;

    public function __construct(array $data = [])
    {
        $this->hydrate($data);
    }

    public function hydrate(array $d): self
    {
        if (isset($d['id_categorie'])) {
            $this->id = (int) $d['id_categorie'];
        }
        if (isset($d['nom_categorie'])) {
            $this->nom = trim((string) $d['nom_categorie']);
        }
        if (array_key_exists('description', $d)) {
            $desc = trim((string) $d['description']);
            $this->description = $desc === '' ? null : $desc;
        }
        return $this;
    }

    public function getId(): ?int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getDescription(): ?string { return $this->description; }

    public function toArray(): array
    {
        return [
            'id_categorie'  => $this->id,
            'nom_categorie' => $this->nom,
            'description'   => $this->description ?? '',
        ];
    }

    /* ------------------------------ Validation (PHP) ------------------------------ */

    /** @return array<string,string> erreurs par champ (vide = valide) */
    public static function validate(array $d, ?int $ignoreId = null): array
    {
        $errors = [];
        $nom = trim((string) ($d['nom_categorie'] ?? ''));
        $desc = trim((string) ($d['description'] ?? ''));

        if ($nom === '') {
            $errors['nom_categorie'] = 'Le nom de la catégorie est obligatoire.';
        } elseif (mb_strlen($nom) < 3 || mb_strlen($nom) > 100) {
            $errors['nom_categorie'] = 'Le nom doit contenir entre 3 et 100 caractères.';
        } elseif (!preg_match("/^[\p{L}][\p{L}\s'’-]*$/u", $nom)) {
            $errors['nom_categorie'] = 'Le nom ne doit contenir que des lettres.';
        } elseif (self::nomExists($nom, $ignoreId)) {
            $errors['nom_categorie'] = 'Cette catégorie existe déjà.';
        }

        if (mb_strlen($desc) > 500) {
            $errors['description'] = 'La description ne doit pas dépasser 500 caractères.';
        }
        return $errors;
    }

    /* ------------------------------ CRUD (PDO) ------------------------------ */

    /** Liste avec le nombre d'annonces par catégorie (LEFT JOIN). */
    public static function all(): array
    {
        $sql = 'SELECT c.*, COUNT(a.id_annonce) AS nb_annonces
                FROM categorie c
                LEFT JOIN annonce a ON a.id_categorie = c.id_categorie
                GROUP BY c.id_categorie
                ORDER BY c.nom_categorie';
        return Database::getConnection()->query($sql)->fetchAll();
    }

    public static function find(int $id): ?self
    {
        $st = Database::getConnection()->prepare('SELECT * FROM categorie WHERE id_categorie = :id');
        $st->execute([':id' => $id]);
        $row = $st->fetch();
        return $row ? new self($row) : null;
    }

    public static function nomExists(string $nom, ?int $ignoreId = null): bool
    {
        $st = Database::getConnection()->prepare(
            'SELECT COUNT(*) FROM categorie WHERE nom_categorie = :nom AND id_categorie <> :id'
        );
        $st->execute([':nom' => $nom, ':id' => $ignoreId ?? 0]);
        return (int) $st->fetchColumn() > 0;
    }

    public function save(): void
    {
        $pdo = Database::getConnection();
        if ($this->id === null) {
            $st = $pdo->prepare('INSERT INTO categorie (nom_categorie, description) VALUES (:nom, :desc)');
            $st->execute([':nom' => $this->nom, ':desc' => $this->description]);
            $this->id = (int) $pdo->lastInsertId();
        } else {
            $st = $pdo->prepare('UPDATE categorie SET nom_categorie = :nom, description = :desc WHERE id_categorie = :id');
            $st->execute([':nom' => $this->nom, ':desc' => $this->description, ':id' => $this->id]);
        }
    }

    public function countAnnonces(): int
    {
        $st = Database::getConnection()->prepare('SELECT COUNT(*) FROM annonce WHERE id_categorie = :id');
        $st->execute([':id' => $this->id]);
        return (int) $st->fetchColumn();
    }

    /** Règle métier : impossible de supprimer une catégorie qui contient des annonces. */
    public function delete(): void
    {
        if ($this->countAnnonces() > 0) {
            throw new RuntimeException('Suppression impossible : cette catégorie contient encore des annonces.');
        }
        $st = Database::getConnection()->prepare('DELETE FROM categorie WHERE id_categorie = :id');
        $st->execute([':id' => $this->id]);
    }
}
