<?php
/**
 * models/ReviewReportModel.php
 * Entité Review_Report (module 4). POO : attributs privés, getters/setters, fromArray().
 * Aucune requête SQL ici (tout est dans ReviewReportController).
 */
class ReviewReportModel
{
    // ---------------- Attributs de la table review_reports ----------------
    private int $reportId = 0;
    private int $reviewId = 0;
    private int $userId = 0;
    private string $reason = '';
    private string $category = 'other';
    private string $status = 'pending';
    private string $createdAt = '';

    // ---------------- Attributs issus des jointures ----------------
    private string $reporterUsername = '';
    private string $reviewAuthor = '';
    private string $reviewCommentaire = '';
    private int $reviewRating = 0;
    private string $reviewStatus = 'visible';
    private string $experienceLabel = '';
    private int $experienceId = 0;

    public function __construct()
    {
    }

    // ---------------- Getters ----------------
    public function getReportId(): int { return $this->reportId; }
    public function getReviewId(): int { return $this->reviewId; }
    public function getUserId(): int { return $this->userId; }
    public function getReason(): string { return $this->reason; }
    public function getCategory(): string { return $this->category; }
    public function getStatus(): string { return $this->status; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getReporterUsername(): string { return $this->reporterUsername; }
    public function getReviewAuthor(): string { return $this->reviewAuthor; }
    public function getReviewCommentaire(): string { return $this->reviewCommentaire; }
    public function getReviewRating(): int { return $this->reviewRating; }
    public function getReviewStatus(): string { return $this->reviewStatus; }
    public function getExperienceLabel(): string { return $this->experienceLabel; }
    public function getExperienceId(): int { return $this->experienceId; }

    // ---------------- Setters ----------------
    public function setReportId(int $reportId): void { $this->reportId = $reportId; }
    public function setReviewId(int $reviewId): void { $this->reviewId = $reviewId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function setReason(string $reason): void { $this->reason = $reason; }
    public function setCategory(string $category): void { $this->category = $category; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setReporterUsername(string $v): void { $this->reporterUsername = $v; }
    public function setReviewAuthor(string $v): void { $this->reviewAuthor = $v; }
    public function setReviewCommentaire(string $v): void { $this->reviewCommentaire = $v; }
    public function setReviewRating(int $v): void { $this->reviewRating = $v; }
    public function setReviewStatus(string $v): void { $this->reviewStatus = $v; }
    public function setExperienceLabel(string $v): void { $this->experienceLabel = $v; }
    public function setExperienceId(int $v): void { $this->experienceId = $v; }

    // ---------------- Tableau -> objet ----------------
    public static function fromArray(array $row): self
    {
        $report = new self();
        $report->setReportId((int) ($row['report_id'] ?? 0));
        $report->setReviewId((int) ($row['review_id'] ?? 0));
        $report->setUserId((int) ($row['user_id'] ?? 0));
        $report->setReason((string) ($row['reason'] ?? ''));
        $report->setCategory((string) ($row['category'] ?? 'other'));
        $report->setStatus((string) ($row['status'] ?? 'pending'));
        $report->setCreatedAt((string) ($row['created_at'] ?? ''));
        $report->setReporterUsername((string) ($row['reporter_username'] ?? ''));
        $report->setReviewAuthor((string) ($row['review_author'] ?? ''));
        $report->setReviewCommentaire((string) ($row['review_commentaire'] ?? ''));
        $report->setReviewRating((int) ($row['review_rating'] ?? 0));
        $report->setReviewStatus((string) ($row['review_status'] ?? 'visible'));
        $report->setExperienceLabel((string) ($row['experience_label'] ?? ''));
        $report->setExperienceId((int) ($row['experience_id'] ?? 0));
        return $report;
    }
}
