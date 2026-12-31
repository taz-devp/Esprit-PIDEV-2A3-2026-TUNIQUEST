<?php
declare(strict_types=1);

class Annonce
{
    private ?int $id = null;
    private string $titre = '';
    private string $description = '';
    private float $prix = 0.0;
    private string $dateDebut = '';
    private string $dateFin = '';
    private string $localisation = '';
    private int $idCategorie = 0;
    private string $nomPartageur = '';
    private array $spokenLanguages = [];
    private string $telephoneProfessionnel = '';
    private string $emailProfessionnel = '';

    public function __construct(array $data = [])
    {
        $this->hydrate($data);
    }

    public function hydrate(array $d): self
    {
        if (isset($d['id_annonce']))   $this->id = (int) $d['id_annonce'];
        if (isset($d['titre']))        $this->titre = trim((string) $d['titre']);
        if (isset($d['description']))  $this->description = trim((string) $d['description']);
        if (isset($d['prix']))         $this->prix = (float) str_replace(',', '.', (string) $d['prix']);
        if (isset($d['date_debut']))   $this->dateDebut = trim((string) $d['date_debut']);
        if (isset($d['date_fin']))     $this->dateFin = trim((string) $d['date_fin']);
        if (isset($d['localisation'])) $this->localisation = trim((string) $d['localisation']);
        if (isset($d['id_categorie'])) $this->idCategorie = (int) $d['id_categorie'];
        if (isset($d['nom_partageur'])) $this->nomPartageur = trim((string) $d['nom_partageur']);
        if (isset($d['spoken_languages'])) {
            $langs = $d['spoken_languages'];
            if (is_string($langs)) {
                $decoded = json_decode($langs, true);
                $langs = is_array($decoded) ? $decoded : array_filter(array_map('trim', explode(',', $langs)));
            }
            $allowed = ['Arabe', 'Français', 'English', 'Deutsch', 'Italiano', 'Español'];
            $this->spokenLanguages = array_values(array_intersect($allowed, array_map('strval', (array) $langs)));
        }
        if (isset($d['telephone_professionnel'])) $this->telephoneProfessionnel = trim((string) $d['telephone_professionnel']);
        if (isset($d['email_professionnel'])) $this->emailProfessionnel = trim((string) $d['email_professionnel']);
        return $this;
    }

    public function getId(): ?int { return $this->id; }
    public function getTitre(): string { return $this->titre; }
    public function getDescription(): string { return $this->description; }
    public function getPrix(): float { return $this->prix; }
    public function getDateDebut(): string { return $this->dateDebut; }
    public function getDateFin(): string { return $this->dateFin; }
    public function getLocalisation(): string { return $this->localisation; }
    public function getIdCategorie(): int { return $this->idCategorie; }

    public function toArray(): array
    {
        return [
            'id_annonce'   => $this->id,
            'titre'        => $this->titre,
            'description'  => $this->description,
            'prix'         => $this->prix > 0 ? (string) $this->prix : '',
            'date_debut'   => $this->dateDebut,
            'date_fin'     => $this->dateFin,
            'localisation' => $this->localisation,
            'id_categorie' => $this->idCategorie ?: '',
            'nom_partageur' => $this->nomPartageur,
            'spoken_languages' => $this->spokenLanguages,
            'telephone_professionnel' => $this->telephoneProfessionnel,
            'email_professionnel' => $this->emailProfessionnel,
        ];
    }

    /* ------------------------------ Règles métiers ------------------------------ */

    /** État d'une annonce selon ses dates : a_venir | en_cours | expiree. */
    public static function etat(string $dateDebut, string $dateFin): string
    {
        $today = date('Y-m-d');
        if ($dateFin < $today) return 'expiree';
        if ($dateDebut > $today) return 'a_venir';
        return 'en_cours';
    }

    public static function etatLabel(string $etat): string
    {
        return ['expiree' => 'Expirée', 'a_venir' => 'À venir', 'en_cours' => 'En cours'][$etat] ?? $etat;
    }

    /* ------------------------------ Validation (PHP) ------------------------------ */

    /**
     * @param bool $isNew  à la création, la date de début ne peut pas être dans le passé
     * @return array<string,string> erreurs par champ (vide = valide)
     */
    public static function validate(array $d, bool $isNew = true, ?int $ignoreId = null): array
    {
        $errors = [];
        $titre = trim((string) ($d['titre'] ?? ''));
        $desc  = trim((string) ($d['description'] ?? ''));
        $prix  = str_replace(',', '.', trim((string) ($d['prix'] ?? '')));
        $debut = trim((string) ($d['date_debut'] ?? ''));
        $fin   = trim((string) ($d['date_fin'] ?? ''));
        $loc   = trim((string) ($d['localisation'] ?? ''));
        $cat   = (int) ($d['id_categorie'] ?? 0);
        $nomPartageur = trim((string) ($d['nom_partageur'] ?? ''));
        $languages = (array) ($d['spoken_languages'] ?? []);
        $phone = trim((string) ($d['telephone_professionnel'] ?? ''));
        $email = trim((string) ($d['email_professionnel'] ?? ''));

        if ($titre === '') {
            $errors['titre'] = 'Le titre est obligatoire.';
        } elseif (mb_strlen($titre) < 5 || mb_strlen($titre) > 150) {
            $errors['titre'] = 'Le titre doit contenir entre 5 et 150 caractères.';
        }

        if ($desc === '') {
            $errors['description'] = 'La description est obligatoire.';
        } elseif (mb_strlen($desc) < 20) {
            $errors['description'] = 'La description doit contenir au moins 20 caractères.';
        }

        if ($prix === '' || !is_numeric($prix)) {
            $errors['prix'] = 'Le prix est obligatoire et doit être un nombre.';
        } elseif ((float) $prix <= 0) {
            $errors['prix'] = 'Le prix doit être strictement positif.';
        } elseif ((float) $prix > 1000000) {
            $errors['prix'] = 'Le prix est trop élevé.';
        }

        $dDebut = DateTime::createFromFormat('Y-m-d', $debut);
        $dFin   = DateTime::createFromFormat('Y-m-d', $fin);
        $debutOk = $dDebut && $dDebut->format('Y-m-d') === $debut;
        $finOk   = $dFin && $dFin->format('Y-m-d') === $fin;

        if (!$debutOk) {
            $errors['date_debut'] = 'Date de début invalide.';
        } elseif ($isNew && $debut < date('Y-m-d')) {
            $errors['date_debut'] = 'La date de début ne peut pas être dans le passé.';
        }

        if (!$finOk) {
            $errors['date_fin'] = 'Date de fin invalide.';
        } elseif ($debutOk && $fin < $debut) {
            $errors['date_fin'] = 'La date de fin ne peut pas précéder la date de début.';
        }

        if ($loc === '') {
            $errors['localisation'] = 'La localisation est obligatoire.';
        } elseif (mb_strlen($loc) < 2 || mb_strlen($loc) > 150) {
            $errors['localisation'] = 'La localisation doit contenir entre 2 et 150 caractères.';
        }

        if ($nomPartageur === '') {
            $errors['nom_partageur'] = 'Le nom de la personne qui partage le service est obligatoire.';
        } elseif (mb_strlen($nomPartageur) > 120) {
            $errors['nom_partageur'] = 'Le nom ne doit pas dépasser 120 caractères.';
        }
        $allowedLanguages = ['Arabe', 'Français', 'English', 'Deutsch', 'Italiano', 'Español'];
        $languages = array_values(array_intersect($allowedLanguages, array_map('strval', $languages)));
        if (!$languages) $errors['spoken_languages'] = 'Choisissez au moins une langue.';
        if ($phone === '') {
            $errors['telephone_professionnel'] = 'Le téléphone professionnel est obligatoire.';
        } elseif (!preg_match('/^[0-9+().\s-]{6,25}$/', $phone)) {
            $errors['telephone_professionnel'] = 'Numéro de téléphone invalide.';
        }
        if ($email === '') {
            $errors['email_professionnel'] = 'L’email professionnel est obligatoire.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email_professionnel'] = 'Adresse email invalide.';
        }
        if ($cat <= 0 || Categorie::find($cat) === null) {
            $errors['id_categorie'] = 'Veuillez choisir une catégorie valide.';
        }

        // Règle métier : pas de doublon (même titre + même catégorie + même date de début)
        if (!$errors && self::duplicateExists($titre, $cat, $debut, $ignoreId)) {
            $errors['titre'] = 'Un service identique existe déjà dans cette catégorie à cette date.';
        }
        return $errors;
    }

    public static function duplicateExists(string $titre, int $idCategorie, string $dateDebut, ?int $ignoreId = null): bool
    {
        $st = Database::getConnection()->prepare(
            'SELECT COUNT(*) FROM annonce
             WHERE titre = :t AND id_categorie = :c AND date_debut = :d AND id_annonce <> :id'
        );
        $st->execute([':t' => $titre, ':c' => $idCategorie, ':d' => $dateDebut, ':id' => $ignoreId ?? 0]);
        return (int) $st->fetchColumn() > 0;
    }

    /* ------------------------------ CRUD (PDO) ------------------------------ */

    /** Tris disponibles pour la liste (clé => ORDER BY). La clé vient de l'URL : seules ces clés sont acceptées. */
    public const SORTS = [
        'recent'     => 'a.date_debut DESC, a.id_annonce DESC',
        'price_asc'  => 'a.prix ASC, a.id_annonce DESC',
        'price_desc' => 'a.prix DESC, a.id_annonce DESC',
        'debut_asc'  => 'a.date_debut ASC, a.id_annonce DESC',
    ];

    /** Statuts de modération : publiee (visible au Front Office) | en_attente (à valider par un administrateur). */
    public const STATUTS = ['publiee', 'en_attente'];

    private const FROM = 'FROM annonce a INNER JOIN categorie c ON c.id_categorie = a.id_categorie';

    /**
     * Construit la clause WHERE commune à la liste, au comptage et à la pagination.
     * @return array{0:string,1:array<string,mixed>}
     */
    private static function where(array $f): array
    {
        $w = ' WHERE 1 = 1';
        $p = [];
        if (!empty($f['categorie'])) {
            $w .= ' AND a.id_categorie = :cat';
            $p[':cat'] = (int) $f['categorie'];
        }
        if (!empty($f['q'])) {
            // Deux paramètres distincts : avec EMULATE_PREPARES = false, un même :q utilisé deux fois provoque une erreur HY093
            $w .= ' AND (a.titre LIKE :q1 OR a.localisation LIKE :q2)';
            $p[':q1'] = $p[':q2'] = '%' . $f['q'] . '%';
        }
        if (!empty($f['owner'])) {
            $w .= ' AND a.user_id = :owner';
            $p[':owner'] = (int) $f['owner'];
        }
        if (!empty($f['only_active'])) {
            // Règles métiers (Front Office) : une annonce expirée OU en attente de modération n'est pas visible
            $w .= ' AND a.date_fin >= CURDATE() AND a.statut = \'publiee\'';
        }
        if (!empty($f['statut']) && in_array($f['statut'], self::STATUTS, true)) {
            $w .= ' AND a.statut = :statut';
            $p[':statut'] = $f['statut'];
        }
        if (isset($f['prix_min']) && $f['prix_min'] !== '' && $f['prix_min'] !== null) {
            $w .= ' AND a.prix >= :pmin';
            $p[':pmin'] = (float) $f['prix_min'];
        }
        if (isset($f['prix_max']) && $f['prix_max'] !== '' && $f['prix_max'] !== null) {
            $w .= ' AND a.prix <= :pmax';
            $p[':pmax'] = (float) $f['prix_max'];
        }
        if (($f['etat'] ?? '') === 'en_cours') {
            $w .= ' AND a.date_debut <= CURDATE() AND a.date_fin >= CURDATE()';
        } elseif (($f['etat'] ?? '') === 'a_venir') {
            $w .= ' AND a.date_debut > CURDATE()';
        }
        return [$w, $p];
    }

    private static function orderBy(array $f): string
    {
        return ' ORDER BY ' . (self::SORTS[$f['sort'] ?? 'recent'] ?? self::SORTS['recent']);
    }

    /**
     * Liste des annonces avec leur catégorie (INNER JOIN).
     * @param array{categorie?:int,q?:string,only_active?:bool,statut?:string,prix_min?:mixed,prix_max?:mixed,etat?:string,sort?:string} $filters
     */
    public static function search(array $filters = []): array
    {
        [$w, $p] = self::where($filters);
        $st = Database::getConnection()->prepare('SELECT a.*, c.nom_categorie ' . self::FROM . $w . self::orderBy($filters));
        $st->execute($p);
        $rows = $st->fetchAll();
        foreach ($rows as &$r) {
            $r['etat'] = self::etat($r['date_debut'], $r['date_fin']);
        }
        return $rows;
    }

    /**
     * Même recherche, paginée (Front Office).
     * @return array{rows:array,total:int,page:int,pages:int,per_page:int}
     */
    public static function searchPage(array $filters, int $page, int $perPage = 9): array
    {
        [$w, $p] = self::where($filters);
        $pdo = Database::getConnection();

        $cnt = $pdo->prepare('SELECT COUNT(*) ' . self::FROM . $w);
        $cnt->execute($p);
        $total = (int) $cnt->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));
        $sql = 'SELECT a.*, c.nom_categorie ' . self::FROM . $w . self::orderBy($filters)
             . ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) (($page - 1) * $perPage);   // entiers castés : pas d'injection
        $st = $pdo->prepare($sql);
        $st->execute($p);
        $rows = $st->fetchAll();
        foreach ($rows as &$r) {
            $r['etat'] = self::etat($r['date_debut'], $r['date_fin']);
        }
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage];
    }

    /* ------------------------------ Modération des annonces ------------------------------ */

    /**
     * Analyse le texte d'une annonce (titre, description, lieu). Une annonce suspecte est mise "en_attente".
     * @return array{flagged:bool,reasons:string[]}
     */
    public static function moderate(array $data): array
    {
        $text = trim(($data['titre'] ?? '') . ' ' . ($data['description'] ?? '') . ' ' . ($data['localisation'] ?? ''));
        return ContentModerator::check($text, true);   // true : téléphone / email autorisés dans une annonce
    }

    public static function setStatut(int $id, string $statut, ?string $note = null): void
    {
        if (!in_array($statut, self::STATUTS, true)) {
            return;
        }
        $st = Database::getConnection()->prepare('UPDATE annonce SET statut = :s, note_moderation = :n WHERE id_annonce = :id');
        $st->execute([':s' => $statut, ':n' => $note, ':id' => $id]);
    }

    /** Valide une annonce en attente (elle devient visible au Front Office). Retourne false si elle n'était pas en attente. */
    public static function approve(int $id): bool
    {
        $st = Database::getConnection()->prepare(
            "UPDATE annonce SET statut = 'publiee', note_moderation = NULL WHERE id_annonce = :id AND statut = 'en_attente'"
        );
        $st->execute([':id' => $id]);
        return $st->rowCount() > 0;
    }

    /** Une annonce avec le nom de sa catégorie (pour la page détail), ou null. */
    public static function findWithCategorie(int $id): ?array
    {
        $st = Database::getConnection()->prepare(
            'SELECT a.*, c.nom_categorie
             FROM annonce a INNER JOIN categorie c ON c.id_categorie = a.id_categorie
             WHERE a.id_annonce = :id'
        );
        $st->execute([':id' => $id]);
        $row = $st->fetch();
        if (!$row) return null;
        $row['etat'] = self::etat($row['date_debut'], $row['date_fin']);
        return $row;
    }

    public static function find(int $id): ?self
    {
        $st = Database::getConnection()->prepare('SELECT * FROM annonce WHERE id_annonce = :id');
        $st->execute([':id' => $id]);
        $row = $st->fetch();
        return $row ? new self($row) : null;
    }

    public function save(): void
    {
        $pdo = Database::getConnection();
        $params = [
            ':titre' => $this->titre,
            ':desc'  => $this->description,
            ':prix'  => $this->prix,
            ':debut' => $this->dateDebut,
            ':fin'   => $this->dateFin,
            ':loc'   => $this->localisation,
            ':cat'   => $this->idCategorie,
            ':nom_partageur' => $this->nomPartageur,
            ':spoken_languages' => json_encode($this->spokenLanguages, JSON_UNESCAPED_UNICODE),
            ':telephone_professionnel' => $this->telephoneProfessionnel,
            ':email_professionnel' => $this->emailProfessionnel,
        ];
        if ($this->id === null) {
            $st = $pdo->prepare(
                'INSERT INTO annonce (titre, description, prix, date_debut, date_fin, localisation, id_categorie,
                    nom_partageur, spoken_languages, telephone_professionnel, email_professionnel)
                 VALUES (:titre, :desc, :prix, :debut, :fin, :loc, :cat,
                    :nom_partageur, :spoken_languages, :telephone_professionnel, :email_professionnel)'
            );
            $st->execute($params);
            $this->id = (int) $pdo->lastInsertId();
        } else {
            $st = $pdo->prepare(
                'UPDATE annonce SET titre = :titre, description = :desc, prix = :prix, date_debut = :debut,
                        date_fin = :fin, localisation = :loc, id_categorie = :cat,
                        nom_partageur = :nom_partageur, spoken_languages = :spoken_languages,
                        telephone_professionnel = :telephone_professionnel, email_professionnel = :email_professionnel
                 WHERE id_annonce = :id'
            );
            $st->execute($params + [':id' => $this->id]);
        }
    }

    public static function setOwner(int $idAnnonce, int $userId): void
    {
        $st = Database::getConnection()->prepare('UPDATE annonce SET user_id = :u WHERE id_annonce = :id');
        $st->execute([':u' => $userId, ':id' => $idAnnonce]);
    }

    public static function ownerId(int $id): int
    {
        $st = Database::getConnection()->prepare('SELECT user_id FROM annonce WHERE id_annonce = :id');
        $st->execute([':id' => $id]);
        return (int) $st->fetchColumn();
    }

    public static function capacite(int $id): int
    {
        $st = Database::getConnection()->prepare('SELECT capacite FROM annonce WHERE id_annonce = :id');
        $st->execute([':id' => $id]);
        return (int) $st->fetchColumn() ?: 10;
    }

    /** Nombre de places réservables sur un même créneau (1 à 500). */
    public static function setCapacite(int $id, int $places): void
    {
        $st = Database::getConnection()->prepare('UPDATE annonce SET capacite = :c WHERE id_annonce = :id');
        $st->execute([':c' => max(1, min(500, $places)), ':id' => $id]);
    }

    public function delete(): void
    {
        $st = Database::getConnection()->prepare('DELETE FROM annonce WHERE id_annonce = :id');
        $st->execute([':id' => $this->id]);
    }

    /** Statistiques du tableau de bord (Back Office). */
    public static function stats(): array
    {
        $pdo = Database::getConnection();
        return [
            'annonces'   => (int) $pdo->query('SELECT COUNT(*) FROM annonce')->fetchColumn(),
            'actives'    => (int) $pdo->query('SELECT COUNT(*) FROM annonce WHERE date_fin >= CURDATE()')->fetchColumn(),
            'expirees'   => (int) $pdo->query('SELECT COUNT(*) FROM annonce WHERE date_fin < CURDATE()')->fetchColumn(),
            'categories' => (int) $pdo->query('SELECT COUNT(*) FROM categorie')->fetchColumn(),
            'en_attente' => (int) $pdo->query("SELECT COUNT(*) FROM annonce WHERE statut = 'en_attente'")->fetchColumn(),
        ];
    }
}
