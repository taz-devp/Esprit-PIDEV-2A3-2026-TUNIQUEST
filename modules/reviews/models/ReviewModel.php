<?php
/**
 * models/ReviewModel.php
 * Entité Review (module 4). POO : attributs privés, getters/setters, fromArray().
 * Aucune requête SQL ici (tout est dans ReviewController).
 *
 * Les attributs "d'affichage" (authorUsername, experienceLabel, reportCount) sont remplis
 * quand la requête contient une jointure (users, experiences, review_reports).
 */
class ReviewModel
{
    // ---------------- Attributs de la table reviews ----------------
    private int $reviewId = 0;
    private int $userId = 0;
    private int $experienceId = 0;
    private int $rating = 0;
    private string $commentaire = '';
    private ?string $photo = null;
    private string $status = 'visible';
    private bool $flagged = false;            // modération automatique (mot interdit détecté)
    private string $flagReason = '';
    private string $createdAt = '';

    // ---------------- Attributs issus des jointures ----------------
    private string $authorUsername = '';
    private string $experienceLabel = '';
    private int $reportCount = 0;

    public function __construct()
    {
    }

    // ---------------- Getters ----------------
    public function getPhoto(): string { return $this->photo ?? ''; }
    /** URL relative de la photo (vide s'il n'y en a pas). Le nom de fichier est généré par le serveur (hex + extension fixe). */
    public function getPhotoUrl(): string { return $this->photo ? 'uploads/reviews/' . $this->photo : ''; }
    public function getReviewId(): int { return $this->reviewId; }
    public function getUserId(): int { return $this->userId; }
    public function getExperienceId(): int { return $this->experienceId; }
    public function getRating(): int { return $this->rating; }
    public function getCommentaire(): string { return $this->commentaire; }
    public function getStatus(): string { return $this->status; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function isFlagged(): bool { return $this->flagged; }
    public function getFlagReason(): string { return $this->flagReason; }
    /** "To check" (Back Office) : détectée automatiquement OU signalée au moins FLAG_THRESHOLD fois. */
    public function isToCheck(): bool { return $this->flagged || $this->reportCount >= ReviewController::FLAG_THRESHOLD; }
    public function getAuthorUsername(): string { return $this->authorUsername; }
    public function getExperienceLabel(): string { return $this->experienceLabel; }
    public function getReportCount(): int { return $this->reportCount; }

    // ---------------- Setters ----------------
    public function setPhoto(?string $photo): void { $this->photo = ($photo === null || $photo === '') ? null : $photo; }
    public function setReviewId(int $reviewId): void { $this->reviewId = $reviewId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function setExperienceId(int $experienceId): void { $this->experienceId = $experienceId; }
    public function setRating(int $rating): void { $this->rating = $rating; }
    public function setCommentaire(string $commentaire): void { $this->commentaire = $commentaire; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setFlagged(bool $flagged): void { $this->flagged = $flagged; }
    public function setFlagReason(?string $flagReason): void { $this->flagReason = $flagReason ?? ''; }
    public function setAuthorUsername(string $authorUsername): void { $this->authorUsername = $authorUsername; }
    public function setExperienceLabel(string $experienceLabel): void { $this->experienceLabel = $experienceLabel; }
    public function setReportCount(int $reportCount): void { $this->reportCount = $reportCount; }

    // ---------------- Tableau -> objet ----------------
    public static function fromArray(array $row): self
    {
        $review = new self();
        $review->setReviewId((int) ($row['review_id'] ?? 0));
        $review->setUserId((int) ($row['user_id'] ?? 0));
        $review->setExperienceId((int) ($row['experience_id'] ?? 0));
        $review->setRating((int) ($row['rating'] ?? 0));
        $review->setCommentaire((string) ($row['commentaire'] ?? ''));
        $review->setPhoto($row['photo'] ?? null);
        $review->setStatus((string) ($row['status'] ?? 'visible'));
        $review->setCreatedAt((string) ($row['created_at'] ?? ''));
        $review->setFlagged(!empty($row['flagged']));
        $review->setFlagReason($row['flag_reason'] ?? null);
        $review->setAuthorUsername((string) ($row['author_username'] ?? ''));
        $review->setExperienceLabel((string) ($row['experience_label'] ?? ''));
        $review->setReportCount((int) ($row['report_count'] ?? 0));
        return $review;
    }
}
