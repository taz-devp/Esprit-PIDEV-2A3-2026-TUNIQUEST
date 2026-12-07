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
 *  (R3, R4, R6 sont dans ReviewReportController)
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/ReviewModel.php';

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

    // Photo facultative (R11)
    public const PHOTO_MAX_BYTES = 2097152;   // 2 Mo
    public const PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const PHOTO_DIR = __DIR__ . '/../uploads/reviews/';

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
            $errors[] = "Rating must be between 1 and 5.";
        }

        $commentaire = trim((string) ($post['commentaire'] ?? ''));
        $length = mb_strlen($commentaire, 'UTF-8');
        if ($length < self::COMMENT_MIN || $length > self::COMMENT_MAX) {
            $errors[] = "Comment must be " . self::COMMENT_MIN . " to " . self::COMMENT_MAX . " characters.";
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
            return [["Invalid photo upload."], null];            // ex. photo[] envoyé à la main
        }
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            return [["The photo is too large (2 MB maximum)."], null];
        }
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            return [["The photo could not be uploaded. Please try again."], null];
        }
        $size = (int) filesize($file['tmp_name']);
        if ($size <= 0 || $size > self::PHOTO_MAX_BYTES) {
            return [["The photo is too large (2 MB maximum)."], null];
        }
        // On ne fait JAMAIS confiance au nom ni au type MIME envoyés par le navigateur :
        // getimagesize() lit le contenu réel du fichier.
        $info = @getimagesize($file['tmp_name']);
        if ($info === false || !isset(self::PHOTO_TYPES[$info['mime'] ?? ''])) {
            return [["The photo must be a JPG, PNG or WebP image."], null];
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
            return ["Invalid security token. Please try again."];
        }

        [$errors, $rating, $commentaire] = $this->validateReviewInput($post);
        [$photoErrors, $photoInfo] = $this->validatePhotoUpload($files);
        $errors = array_merge($errors, $photoErrors);

        // R9 : l'expérience doit exister
        if ($this->getExperienceLabel($experienceId) === null) {
            $errors[] = "This experience does not exist.";
        }
        // R1 : une seule review par utilisateur et par expérience
        if (empty($errors) && $this->findByUserAndExperience($userId, $experienceId) !== null) {
            $errors[] = "You have already reviewed this experience. You can edit your review instead.";
        }
        if (!empty($errors)) {
            return $errors;
        }

        $photoName = null;
        if ($photoInfo !== null) {
            $photoName = $this->storePhoto($photoInfo);
            if ($photoName === null) {
                return ["The photo could not be saved. Please try again."];
            }
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO reviews (user_id, experience_id, rating, commentaire, photo)
                 VALUES (:user_id, :experience_id, :rating, :commentaire, :photo)'
            );
            $stmt->execute([
                'user_id'       => $userId,
                'experience_id' => $experienceId,
                'rating'        => $rating,
                'commentaire'   => $commentaire,
                'photo'         => $photoName,
            ]);
        } catch (PDOException $e) {
            $this->deletePhotoFile($photoName);   // pas de fichier orphelin si l'INSERT échoue
            // 23000 = violation de contrainte (double clic / deux onglets : la clé UNIQUE protège R1)
            return [$e->getCode() === '23000'
                ? "You have already reviewed this experience."
                : "An error occurred while saving your review."];
        }

        return [];
    }

    // ==============================================================
    // UPDATE (Front Office, auteur uniquement)
    // ==============================================================
    public function updateReview(int $userId, int $reviewId, array $post, array $files = []): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Invalid security token. Please try again."];
        }

        $review = $this->findById($reviewId);
        if ($review === null) {
            return ["Review not found."];
        }
        // R7 : seul l'auteur modifie, et pas une review masquée
        if ($review->getUserId() !== $userId) {
            return ["You can only edit your own reviews."];
        }
        if ($review->getStatus() === 'hidden') {
            return ["This review was hidden by a moderator and cannot be edited."];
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
                return ["The photo could not be saved. Please try again."];
            }
        } elseif (!empty($post['remove_photo'])) {
            $newPhoto = null;
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE reviews SET rating = :rating, commentaire = :commentaire, photo = :photo
                 WHERE review_id = :review_id AND user_id = :user_id'
            );
            $stmt->execute([
                'rating'      => $rating,
                'commentaire' => $commentaire,
                'photo'       => $newPhoto,
                'review_id'   => $reviewId,
                'user_id'     => $userId,
            ]);
        } catch (PDOException $e) {
            if ($newPhoto !== $oldPhoto) {
                $this->deletePhotoFile($newPhoto);   // on annule le nouveau fichier
            }
            return ["An error occurred while updating your review."];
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
            return ["Invalid security token. Please try again."];
        }

        $review = $this->findById($reviewId);
        if ($review === null) {
            return ["Review not found."];
        }
        if ($review->getUserId() !== $userId) {
            return ["You can only delete your own reviews."];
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
            return ["Invalid security token. Please try again."];
        }
        $review = $this->findById($reviewId);
        if ($review === null) {
            return ["Review not found."];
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
