<?php
/**
 * controllers/ReviewController.php
 * Module 4 : CRUD de l'entité Review (Front Office + Back Office).
 * Toute la logique est ici : SQL (PDO préparé + jointures), validation, règles métiers, CSRF.
 *
 * Règles métiers :
 *   R1  1 utilisateur = 1 review par expérience
 *   R2  rating entre 1 et 5, commentaire de 10 à 500 caractères
 *   R5  une review avec au moins FLAG_THRESHOLD signalements non rejetés est "à vérifier" (BO)
 *   R7  seul l'auteur peut modifier / supprimer sa review ; une review masquée n'est plus modifiable
 *   R9  on ne peut noter qu'une expérience qui existe
 *   R11 photo facultative : JPG / PNG / WebP, 2 Mo max, le vrai type d'image est contrôlé côté serveur
 *   R12 modération automatique : un commentaire contenant un mot interdit est marqué "à vérifier" (flagged)
 *  (R3, R4, R6 sont dans ReviewReportController)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/ReviewModel.php';
require_once __DIR__ . '/../config/content_filter.php';

class ReviewController
{
    private PDO $db;

    /**
     * Noms de la table "expériences" (module Marketplace d'un autre membre).
     * Si les noms changent au moment de l'intégration, il suffit de modifier ces 3 constantes.
     */
    public const EXPERIENCE_TABLE = 'experiences';
    public const EXPERIENCE_PK    = 'id_experience';
    public const EXPERIENCE_LABEL = 'localisation';

    public const FLAG_THRESHOLD = 3;
    public const COMMENT_MIN = 10;
    public const COMMENT_MAX = 500;

    // Recherche / tri / pagination (Front Office et Back Office)
    public const PER_PAGE_FO = 5;
    public const PER_PAGE_BO = 10;
    /** tri autorisé (liste blanche) => clause ORDER BY. Jamais de valeur utilisateur dans le SQL. */
    public const SORTS = [
        'recent' => 'r.created_at DESC, r.review_id DESC',
        'oldest' => 'r.created_at ASC, r.review_id ASC',
        'best'   => 'r.rating DESC, r.created_at DESC, r.review_id DESC',
        'worst'  => 'r.rating ASC, r.created_at DESC, r.review_id DESC',
    ];

    // Photo facultative (R11)
    public const PHOTO_MAX_BYTES = 2097152;   // 2 Mo
    public const PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const PHOTO_DIR = __DIR__ . '/../../../uploads/reviews/';

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ==============================================================
    // CSRF (même clé de session que le reste du projet : 'csrf_token')
    // ==============================================================
    public function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    private function verifyCsrfToken(?string $token): bool
    {
        if (!$token || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    // ==============================================================
    // EXPÉRIENCES (lecture seule : la table appartient à un autre module)
    // ==============================================================
    public function getExperienceLabel(int $experienceId): ?string
    {
        $stmt = $this->db->prepare(
            'SELECT ' . self::EXPERIENCE_LABEL . ' FROM ' . self::EXPERIENCE_TABLE .
            ' WHERE ' . self::EXPERIENCE_PK . ' = :id LIMIT 1'
        );
        $stmt->execute(['id' => $experienceId]);
        $label = $stmt->fetchColumn();
        return $label === false ? null : (string) $label;
    }

    // ==============================================================
    // READ (avec jointures)
    // ==============================================================
    /**
     * Reviews visibles d'une expérience (JOIN users).
     * @return ReviewModel[]
     */
    public function findVisibleByExperience(int $experienceId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.*, u.username AS author_username
             FROM reviews r
             JOIN users u ON u.id = r.user_id
             WHERE r.experience_id = :experience_id AND r.status = \'visible\'
             ORDER BY r.created_at DESC, r.review_id DESC'
        );
        $stmt->execute(['experience_id' => $experienceId]);
        return array_map(fn(array $row) => ReviewModel::fromArray($row), $stmt->fetchAll());
    }

    /**
     * Une review avec son auteur et son expérience (JOIN users + experiences).
     */
    public function findById(int $reviewId): ?ReviewModel
    {
        $stmt = $this->db->prepare(
            'SELECT r.*, u.username AS author_username, e.' . self::EXPERIENCE_LABEL . ' AS experience_label
             FROM reviews r
             JOIN users u ON u.id = r.user_id
             LEFT JOIN ' . self::EXPERIENCE_TABLE . ' e ON e.' . self::EXPERIENCE_PK . ' = r.experience_id
             WHERE r.review_id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $reviewId]);
        $row = $stmt->fetch();
        return $row ? ReviewModel::fromArray($row) : null;
    }

    public function findByUserAndExperience(int $userId, int $experienceId): ?ReviewModel
    {
        $stmt = $this->db->prepare(
            'SELECT r.*, u.username AS author_username
             FROM reviews r
             JOIN users u ON u.id = r.user_id
             WHERE r.user_id = :user_id AND r.experience_id = :experience_id LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId, 'experience_id' => $experienceId]);
        $row = $stmt->fetch();
        return $row ? ReviewModel::fromArray($row) : null;
    }

    /**
     * Reviews d'un utilisateur (JOIN experiences) pour la page "My reviews".
     * @return ReviewModel[]
     */
    public function findAllByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.*, u.username AS author_username, e.' . self::EXPERIENCE_LABEL . ' AS experience_label
             FROM reviews r
             JOIN users u ON u.id = r.user_id
             LEFT JOIN ' . self::EXPERIENCE_TABLE . ' e ON e.' . self::EXPERIENCE_PK . ' = r.experience_id
             WHERE r.user_id = :user_id
             ORDER BY r.created_at DESC, r.review_id DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        return array_map(fn(array $row) => ReviewModel::fromArray($row), $stmt->fetchAll());
    }

    /**
     * Note moyenne et nombre de reviews visibles d'une expérience.
     * @return array{average: float, count: int}
     */
    public function getRatingSummary(int $experienceId): array
    {
        $stmt = $this->db->prepare(
            'SELECT AVG(rating) AS average, COUNT(*) AS total
             FROM reviews WHERE experience_id = :experience_id AND status = \'visible\''
        );
        $stmt->execute(['experience_id' => $experienceId]);
        $row = $stmt->fetch();
        return [
            'average' => $row && $row['average'] !== null ? round((float) $row['average'], 1) : 0.0,
            'count'   => $row ? (int) $row['total'] : 0,
        ];
    }

    // ==============================================================
    // R12 : MODÉRATION AUTOMATIQUE
    // ==============================================================
    /**
     * @return array{0: int, 1: string|null}  [flagged (0/1), raison]
     */
    private function autoModerate(string $commentaire): array
    {
        $word = ContentFilter::findBannedWord($commentaire);
        return $word === null ? [0, null] : [1, 'Mot interdit : ' . $word];
    }

    /** Back Office : l'administrateur a vérifié la review, le drapeau automatique est retiré. */
    public function clearFlag(int $reviewId, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Session expirée, veuillez réessayer."];
        }
        if ($this->findById($reviewId) === null) {
            return ["Avis introuvable."];
        }
        $stmt = $this->db->prepare('UPDATE reviews SET flagged = 0, flag_reason = NULL WHERE review_id = :id');
        $stmt->execute(['id' => $reviewId]);
        return [];
    }

    // ==============================================================
    // RECHERCHE / FILTRES / TRI / PAGINATION
    // ==============================================================
    /** Échappe % _ et ! pour un LIKE ... ESCAPE '!' (même syntaxe sur MySQL et SQLite). */
    private function likePattern(string $text): string
    {
        return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text) . '%';
    }

    /** @return int numéro de page valide (>= 1) */
    public static function sanitizePage($value): int
    {
        return (is_string($value) && ctype_digit($value) && (int) $value > 0) ? min((int) $value, 100000) : 1;
    }

    /**
     * Nettoie les filtres venant de l'URL (liste blanche : jamais de valeur brute dans le SQL).
     * @return array{rating:int, photo:bool, q:string, sort:string, status:string}
     */
    public static function sanitizeFilters(array $get): array
    {
        $rating = (isset($get['rating']) && is_string($get['rating']) && ctype_digit($get['rating'])) ? (int) $get['rating'] : 0;
        $sort = is_string($get['sort'] ?? null) ? $get['sort'] : 'recent';
        $status = is_string($get['status'] ?? null) ? $get['status'] : '';
        $q = is_string($get['q'] ?? null) ? $get['q'] : '';
        return [
            'rating' => ($rating >= 1 && $rating <= 5) ? $rating : 0,
            'photo'  => !empty($get['photo']),
            'q'      => mb_substr(trim($q), 0, 60, 'UTF-8'),
            'sort'   => array_key_exists($sort, self::SORTS) ? $sort : 'recent',
            'status' => in_array($status, ['visible', 'hidden', 'to_check'], true) ? $status : '',
        ];
    }

    /**
     * Front Office : reviews visibles d'une expérience, filtrées, triées et paginées (JOIN users).
     * @return array{0: ReviewModel[], 1: int}  [reviews de la page, nombre total après filtres]
     */
    public function searchVisibleByExperience(int $experienceId, array $filters, int $page): array
    {
        $where  = ['r.experience_id = :experience_id', "r.status = 'visible'"];
        $params = ['experience_id' => $experienceId];
        if ($filters['rating'] > 0) {
            $where[] = 'r.rating = :rating';
            $params['rating'] = $filters['rating'];
        }
        if ($filters['photo']) {
            $where[] = "(r.photo IS NOT NULL AND r.photo <> '')";
        }
        if ($filters['q'] !== '') {
            $where[] = "(r.commentaire LIKE :q1 ESCAPE '!' OR u.username LIKE :q2 ESCAPE '!')";
            $params['q1'] = $params['q2'] = $this->likePattern($filters['q']);
        }
        $whereSql = implode(' AND ', $where);

        $count = $this->db->prepare("SELECT COUNT(*) FROM reviews r JOIN users u ON u.id = r.user_id WHERE $whereSql");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $perPage = self::PER_PAGE_FO;
        $page    = max(1, min($page, max(1, (int) ceil($total / $perPage))));
        $offset  = ($page - 1) * $perPage;
        $order   = self::SORTS[$filters['sort']];

        $stmt = $this->db->prepare(
            "SELECT r.*, u.username AS author_username
             FROM reviews r JOIN users u ON u.id = r.user_id
             WHERE $whereSql ORDER BY $order LIMIT $perPage OFFSET $offset"
        );
        $stmt->execute($params);
        return [array_map(fn(array $row) => ReviewModel::fromArray($row), $stmt->fetchAll()), $total];
    }

    /**
     * Nombre de reviews visibles par note (1 à 5) pour une expérience : sert aux barres de répartition.
     * @return array<int,int>  [5 => n, 4 => n, ... 1 => n]
     */
    public function getRatingDistribution(int $experienceId): array
    {
        $stmt = $this->db->prepare(
            "SELECT rating, COUNT(*) AS total FROM reviews
             WHERE experience_id = :experience_id AND status = 'visible' GROUP BY rating"
        );
        $stmt->execute(['experience_id' => $experienceId]);
        $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($stmt->fetchAll() as $row) {
            $distribution[(int) $row['rating']] = (int) $row['total'];
        }
        return $distribution;
    }

    /**
     * Back Office : reviews filtrées (recherche, statut, note) et paginées.
     * JOIN users + experiences + sous-requête sur review_reports.
     * @return array{0: ReviewModel[], 1: int}
     */
    public function searchForAdmin(array $filters, int $page): array
    {
        $reportCount = "(SELECT COUNT(*) FROM review_reports rr
                          WHERE rr.review_id = r.review_id AND rr.status <> 'rejected')";
        $where  = ['1 = 1'];
        $params = [];
        if ($filters['status'] === 'visible' || $filters['status'] === 'hidden') {
            $where[] = 'r.status = :status';
            $params['status'] = $filters['status'];
        } elseif ($filters['status'] === 'to_check') {
            $where[] = "(r.flagged = 1 OR $reportCount >= " . (int) self::FLAG_THRESHOLD . ')';
        }
        if ($filters['rating'] > 0) {
            $where[] = 'r.rating = :rating';
            $params['rating'] = $filters['rating'];
        }
        if ($filters['q'] !== '') {
            $where[] = "(r.commentaire LIKE :q1 ESCAPE '!' OR u.username LIKE :q2 ESCAPE '!'
                         OR e." . self::EXPERIENCE_LABEL . " LIKE :q3 ESCAPE '!')";
            $params['q1'] = $params['q2'] = $params['q3'] = $this->likePattern($filters['q']);
        }
        $whereSql = implode(' AND ', $where);
        $from = 'FROM reviews r
                 JOIN users u ON u.id = r.user_id
                 LEFT JOIN ' . self::EXPERIENCE_TABLE . ' e ON e.' . self::EXPERIENCE_PK . ' = r.experience_id';

        $count = $this->db->prepare("SELECT COUNT(*) $from WHERE $whereSql");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $perPage = self::PER_PAGE_BO;
        $page    = max(1, min($page, max(1, (int) ceil($total / $perPage))));
        $offset  = ($page - 1) * $perPage;

        $stmt = $this->db->prepare(
            'SELECT r.*, u.username AS author_username, e.' . self::EXPERIENCE_LABEL . " AS experience_label,
                    $reportCount AS report_count
             $from WHERE $whereSql
             ORDER BY r.created_at DESC, r.review_id DESC LIMIT $perPage OFFSET $offset"
        );
        $stmt->execute($params);
        return [array_map(fn(array $row) => ReviewModel::fromArray($row), $stmt->fetchAll()), $total];
    }

    // ==============================================================
    // STATISTIQUES (Back Office)
    // ==============================================================
    /**
     * @return array{total:int, visible:int, hidden:int, flagged:int, average:float,
     *               distribution:array<int,int>, perDay:array<string,int>,
     *               topReported:array<int,array<string,mixed>>, topExperiences:array<int,array<string,mixed>>}
     */
    public function getStatistics(int $days = 14): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status = 'visible' THEN 1 ELSE 0 END) AS visible,
                    SUM(CASE WHEN status = 'hidden'  THEN 1 ELSE 0 END) AS hidden,
                    SUM(CASE WHEN flagged = 1 THEN 1 ELSE 0 END) AS flagged,
                    AVG(CASE WHEN status = 'visible' THEN rating END) AS average
             FROM reviews"
        )->fetch();

        $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($this->db->query("SELECT rating, COUNT(*) AS total FROM reviews WHERE status = 'visible' GROUP BY rating")->fetchAll() as $d) {
            $distribution[(int) $d['rating']] = (int) $d['total'];
        }

        // Reviews par jour sur les $days derniers jours (les jours sans review valent 0)
        $perDay = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $perDay[date('Y-m-d', strtotime("-$i days"))] = 0;
        }
        $stmt = $this->db->prepare(
            'SELECT DATE(created_at) AS day, COUNT(*) AS total FROM reviews
             WHERE created_at >= :since GROUP BY DATE(created_at)'
        );
        $stmt->execute(['since' => array_key_first($perDay) . ' 00:00:00']);
        foreach ($stmt->fetchAll() as $d) {
            if (isset($perDay[$d['day']])) {
                $perDay[$d['day']] = (int) $d['total'];
            }
        }

        // Reviews les plus signalées (JOIN reviews + review_reports + users + experiences)
        $topReported = $this->db->query(
            'SELECT r.review_id, r.commentaire, u.username AS author, e.' . self::EXPERIENCE_LABEL . ' AS experience,
                    COUNT(rr.report_id) AS reports
             FROM reviews r
             JOIN review_reports rr ON rr.review_id = r.review_id
             JOIN users u ON u.id = r.user_id
             LEFT JOIN ' . self::EXPERIENCE_TABLE . ' e ON e.' . self::EXPERIENCE_PK . ' = r.experience_id
             GROUP BY r.review_id, r.commentaire, u.username, e.' . self::EXPERIENCE_LABEL . '
             ORDER BY reports DESC, r.review_id DESC LIMIT 5'
        )->fetchAll();

        // Expériences les mieux notées (reviews visibles seulement)
        $topExperiences = $this->db->query(
            'SELECT e.' . self::EXPERIENCE_LABEL . ' AS experience, AVG(r.rating) AS average, COUNT(*) AS total
             FROM reviews r
             JOIN ' . self::EXPERIENCE_TABLE . ' e ON e.' . self::EXPERIENCE_PK . " = r.experience_id
             WHERE r.status = 'visible'
             GROUP BY e." . self::EXPERIENCE_PK . ', e.' . self::EXPERIENCE_LABEL . '
             ORDER BY average DESC, total DESC LIMIT 5'
        )->fetchAll();

        return [
            'total'          => (int) ($row['total'] ?? 0),
            'visible'        => (int) ($row['visible'] ?? 0),
            'hidden'         => (int) ($row['hidden'] ?? 0),
            'flagged'        => (int) ($row['flagged'] ?? 0),
            'average'        => $row && $row['average'] !== null ? round((float) $row['average'], 1) : 0.0,
            'distribution'   => $distribution,
            'perDay'         => $perDay,
            'topReported'    => $topReported,
            'topExperiences' => $topExperiences,
        ];
    }

    // ==============================================================
    // VALIDATION (côté serveur : jamais seulement côté navigateur)
    // ==============================================================
    /**
     * @return array{0: string[], 1: int, 2: string}  [erreurs, rating, commentaire]
     */
    private function validateReviewInput(array $post): array
    {
        $errors = [];

        $ratingRaw = $post['rating'] ?? '';
        $rating = (is_string($ratingRaw) && ctype_digit($ratingRaw)) ? (int) $ratingRaw : 0;
        if ($rating < 1 || $rating > 5) {
            $errors[] = "La note doit être entre 1 et 5.";
        }

        $commentaire = trim((string) ($post['commentaire'] ?? ''));
        $length = mb_strlen($commentaire, 'UTF-8');
        if ($length < self::COMMENT_MIN || $length > self::COMMENT_MAX) {
            $errors[] = "Le commentaire doit contenir entre " . self::COMMENT_MIN . " et " . self::COMMENT_MAX . " caractères.";
        }

        return [$errors, $rating, $commentaire];
    }

    // ==============================================================
    // PHOTO (upload sécurisé) - R11
    // ==============================================================
    /**
     * Contrôle le fichier envoyé (sans le déplacer).
     * @return array{0: string[], 1: array{tmp: string, ext: string}|null}  [erreurs, infos] ; infos = null si aucune photo
     */
    private function validatePhotoUpload(array $files): array
    {
        $file = $files['photo'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [[], null];                                   // photo facultative
        }
        if (!is_int($file['error']) || !is_string($file['tmp_name'] ?? null)) {
            return [["Envoi de photo invalide."], null];            // ex. photo[] envoyé à la main
        }
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            return [["La photo est trop lourde (2 Mo maximum)."], null];
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return [["La photo n’a pas pu être envoyée. Réessayez."], null];
        }
        $size = (int) filesize($file['tmp_name']);
        if ($size <= 0 || $size > self::PHOTO_MAX_BYTES) {
            return [["La photo est trop lourde (2 Mo maximum)."], null];
        }
        // On ne fait JAMAIS confiance au nom ni au type MIME envoyés par le navigateur :
        // getimagesize() lit le contenu réel du fichier.
        $info = @getimagesize($file['tmp_name']);
        if ($info === false || !isset(self::PHOTO_TYPES[$info['mime'] ?? ''])) {
            return [["La photo doit être au format JPG, PNG ou WebP."], null];
        }
        return [[], ['tmp' => $file['tmp_name'], 'ext' => self::PHOTO_TYPES[$info['mime']]]];
    }

    /**
     * Enregistre la photo avec un nom aléatoire généré par le serveur (le nom d'origine est ignoré).
     * @return string|null nom du fichier, null en cas d'échec
     */
    private function storePhoto(array $info): ?string
    {
        if (!is_dir(self::PHOTO_DIR) && !@mkdir(self::PHOTO_DIR, 0755, true)) {
            return null;
        }
        $name = bin2hex(random_bytes(16)) . '.' . $info['ext'];
        if (!move_uploaded_file($info['tmp'], self::PHOTO_DIR . $name)) {
            return null;
        }
        @chmod(self::PHOTO_DIR . $name, 0644);
        return $name;
    }

    private function deletePhotoFile(?string $name): void
    {
        // basename() + motif strict : on ne supprime que des fichiers de ce dossier, avec un nom généré par nous
        if ($name !== null && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name)) {
            $path = self::PHOTO_DIR . $name;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    // ==============================================================
    // CREATE (Front Office)
    // ==============================================================
    /**
     * @return string[] erreurs ; tableau vide = succès
     */
    public function createReview(int $userId, int $experienceId, array $post, array $files = []): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Session expirée, veuillez réessayer."];
        }

        [$errors, $rating, $commentaire] = $this->validateReviewInput($post);
        [$photoErrors, $photoInfo] = $this->validatePhotoUpload($files);
        $errors = array_merge($errors, $photoErrors);

        // R9 : l'expérience doit exister
        if ($this->getExperienceLabel($experienceId) === null) {
            $errors[] = "Cet élément n’existe pas.";
        }
        // R1 : une seule review par utilisateur et par expérience
        if (empty($errors) && $this->findByUserAndExperience($userId, $experienceId) !== null) {
            $errors[] = "Vous avez déjà donné votre avis. Vous pouvez le modifier.";
        }
        if (!empty($errors)) {
            return $errors;
        }

        $photoName = null;
        if ($photoInfo !== null) {
            $photoName = $this->storePhoto($photoInfo);
            if ($photoName === null) {
                return ["La photo n’a pas pu être enregistrée. Réessayez."];
            }
        }

        // R12 : modération automatique
        [$flagged, $flagReason] = $this->autoModerate($commentaire);

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO reviews (user_id, experience_id, rating, commentaire, photo, flagged, flag_reason)
                 VALUES (:user_id, :experience_id, :rating, :commentaire, :photo, :flagged, :flag_reason)'
            );
            $stmt->execute([
                'user_id'       => $userId,
                'experience_id' => $experienceId,
                'rating'        => $rating,
                'commentaire'   => $commentaire,
                'photo'         => $photoName,
                'flagged'       => $flagged,
                'flag_reason'   => $flagReason,
            ]);
        } catch (PDOException $e) {
            $this->deletePhotoFile($photoName);   // pas de fichier orphelin si l'INSERT échoue
            // 23000 = violation de contrainte (double clic / deux onglets : la clé UNIQUE protège R1)
            return [$e->getCode() === '23000'
                ? "Vous avez déjà donné votre avis."
                : "Erreur pendant l’enregistrement de votre avis."];
        }

        return [];
    }

    // ==============================================================
    // UPDATE (Front Office, auteur uniquement)
    // ==============================================================
    public function updateReview(int $userId, int $reviewId, array $post, array $files = []): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Session expirée, veuillez réessayer."];
        }

        $review = $this->findById($reviewId);
        if ($review === null) {
            return ["Avis introuvable."];
        }
        // R7 : seul l'auteur modifie, et pas une review masquée
        if ($review->getUserId() !== $userId) {
            return ["Vous ne pouvez modifier que vos propres avis."];
        }
        if ($review->getStatus() === 'hidden') {
            return ["Cet avis a été masqué par un modérateur et ne peut plus être modifié."];
        }

        [$errors, $rating, $commentaire] = $this->validateReviewInput($post);
        [$photoErrors, $photoInfo] = $this->validatePhotoUpload($files);
        $errors = array_merge($errors, $photoErrors);
        if (!empty($errors)) {
            return $errors;
        }

        // Photo : nouvelle photo = remplace l'ancienne ; case "Remove" = suppression ; sinon on garde l'actuelle
        $oldPhoto = $review->getPhoto() !== '' ? $review->getPhoto() : null;
        $newPhoto = $oldPhoto;
        if ($photoInfo !== null) {
            $newPhoto = $this->storePhoto($photoInfo);
            if ($newPhoto === null) {
                return ["La photo n’a pas pu être enregistrée. Réessayez."];
            }
        } elseif (!empty($post['remove_photo'])) {
            $newPhoto = null;
        }

        // R12 : le texte modifié est re-contrôlé (le drapeau est recalculé)
        [$flagged, $flagReason] = $this->autoModerate($commentaire);

        try {
            $stmt = $this->db->prepare(
                'UPDATE reviews SET rating = :rating, commentaire = :commentaire, photo = :photo,
                                    flagged = :flagged, flag_reason = :flag_reason
                 WHERE review_id = :review_id AND user_id = :user_id'
            );
            $stmt->execute([
                'rating'      => $rating,
                'commentaire' => $commentaire,
                'photo'       => $newPhoto,
                'flagged'     => $flagged,
                'flag_reason' => $flagReason,
                'review_id'   => $reviewId,
                'user_id'     => $userId,
            ]);
        } catch (PDOException $e) {
            if ($newPhoto !== $oldPhoto) {
                $this->deletePhotoFile($newPhoto);   // on annule le nouveau fichier
            }
            return ["Erreur pendant la modification de votre avis."];
        }

        if ($newPhoto !== $oldPhoto) {
            $this->deletePhotoFile($oldPhoto);       // ancienne photo remplacée / retirée
        }
        return [];
    }

    // ==============================================================
    // DELETE (Front Office, auteur uniquement)
    // ==============================================================
    public function deleteReview(int $userId, int $reviewId, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Session expirée, veuillez réessayer."];
        }

        $review = $this->findById($reviewId);
        if ($review === null) {
            return ["Avis introuvable."];
        }
        if ($review->getUserId() !== $userId) {
            return ["Vous ne pouvez supprimer que vos propres avis."];
        }

        // Les signalements liés sont supprimés par ON DELETE CASCADE
        $stmt = $this->db->prepare('DELETE FROM reviews WHERE review_id = :review_id AND user_id = :user_id');
        $stmt->execute(['review_id' => $reviewId, 'user_id' => $userId]);
        $this->deletePhotoFile($review->getPhoto() !== '' ? $review->getPhoto() : null);

        return [];
    }

    // ==============================================================
    // BACK OFFICE
    // ==============================================================
    /**
     * Toutes les reviews avec auteur, expérience et nombre de signalements non rejetés
     * (JOIN users + experiences + sous-requête sur review_reports).
     * @return ReviewModel[]
     */
    public function findAllForAdmin(): array
    {
        $stmt = $this->db->query(
            'SELECT r.*, u.username AS author_username, e.' . self::EXPERIENCE_LABEL . ' AS experience_label,
                    (SELECT COUNT(*) FROM review_reports rr
                      WHERE rr.review_id = r.review_id AND rr.status <> \'rejected\') AS report_count
             FROM reviews r
             JOIN users u ON u.id = r.user_id
             LEFT JOIN ' . self::EXPERIENCE_TABLE . ' e ON e.' . self::EXPERIENCE_PK . ' = r.experience_id
             ORDER BY r.created_at DESC, r.review_id DESC'
        );
        return array_map(fn(array $row) => ReviewModel::fromArray($row), $stmt->fetchAll());
    }

    public function adminDeleteReview(int $reviewId, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Session expirée, veuillez réessayer."];
        }
        $review = $this->findById($reviewId);
        if ($review === null) {
            return ["Avis introuvable."];
        }
        $stmt = $this->db->prepare('DELETE FROM reviews WHERE review_id = :review_id');
        $stmt->execute(['review_id' => $reviewId]);
        $this->deletePhotoFile($review->getPhoto() !== '' ? $review->getPhoto() : null);
        return [];
    }

    public function countReviews(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM reviews')->fetchColumn();
    }

    public function countHiddenReviews(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM reviews WHERE status = \'hidden\'')->fetchColumn();
    }
}
