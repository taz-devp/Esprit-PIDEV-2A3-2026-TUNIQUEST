<?php
/**
 * controllers/ReviewReportController.php
 * Module 4 : CRUD de l'entité Review_Report.
 *   Front Office (touriste) : Create (signaler), Read (mes signalements),
 *                             Update (modifier le motif) et Delete (supprimer) de SES signalements
 *   Back Office (admin)     : Read (tous, avec jointures), Update (statut), Delete
 *
 * Règles métiers :
 *   R3  on ne peut pas signaler sa propre review
 *   R4  un utilisateur ne peut signaler qu'une seule fois la même review
 *   R6  quand un signalement est "accepted", la review est masquée ("hidden") ;
 *       elle redevient visible s'il ne reste plus aucun signalement accepté
 *   R10 un utilisateur ne peut modifier / supprimer que SES signalements, et seulement tant
 *       qu'ils sont "pending" (une fois traité par l'admin, le signalement est figé)
 *  (R1, R2, R5, R7, R9 sont dans ReviewController ; R8 = motif de 10 à 255 caractères, createReport() et updateMyReport())
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/ReviewReportModel.php';
require_once __DIR__ . '/ReviewController.php';

class ReviewReportController
{
    private PDO $db;

    public const STATUSES = ['pending', 'accepted', 'rejected'];
    public const REASON_MIN = 10;
    public const REASON_MAX = 255;
    public const PER_PAGE_BO = 10;

    /** R13 : catégories autorisées (liste blanche) : valeur stockée => libellé affiché. */
    public const CATEGORIES = [
        'spam'      => 'Spam ou publicité',
        'offensive' => 'Offensant ou insultant',
        'fake'      => 'Faux avis',
        'off_topic' => 'Hors sujet',
        'other'     => 'Autre',
    ];

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private function verifyCsrfToken(?string $token): bool
    {
        if (!$token || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    // ==============================================================
    // READ (avec jointures)
    // ==============================================================
    public function hasUserReported(int $userId, int $reviewId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM review_reports WHERE user_id = :user_id AND review_id = :review_id'
        );
        $stmt->execute(['user_id' => $userId, 'review_id' => $reviewId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function findById(int $reportId): ?ReviewReportModel
    {
        $stmt = $this->db->prepare('SELECT * FROM review_reports WHERE report_id = :id LIMIT 1');
        $stmt->execute(['id' => $reportId]);
        $row = $stmt->fetch();
        return $row ? ReviewReportModel::fromArray($row) : null;
    }

    /**
     * Requête commune (JOIN) : review_reports -> reviews -> users (auteur) + users (signalant) + experiences.
     * @param string[] $conditions conditions SQL fixes (jamais de données utilisateur : tout passe par $params)
     * @return ReviewReportModel[]
     */
    private function fetchReports(array $conditions = [], array $params = [], ?int $limit = null, int $offset = 0): array
    {
        $sql = 'SELECT rr.*,
                       reporter.username AS reporter_username,
                       author.username   AS review_author,
                       r.commentaire     AS review_commentaire,
                       r.rating          AS review_rating,
                       r.status          AS review_status,
                       r.experience_id   AS experience_id,
                       e.' . ReviewController::EXPERIENCE_LABEL . ' AS experience_label
                FROM review_reports rr
                JOIN reviews r         ON r.review_id = rr.review_id
                JOIN users reporter    ON reporter.id = rr.user_id
                JOIN users author      ON author.id = r.user_id
                LEFT JOIN ' . ReviewController::EXPERIENCE_TABLE . ' e
                       ON e.' . ReviewController::EXPERIENCE_PK . ' = r.experience_id';
        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY rr.created_at DESC, rr.report_id DESC';
        if ($limit !== null) {
            $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;   // entiers castés : pas de donnée utilisateur
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map(fn(array $row) => ReviewReportModel::fromArray($row), $stmt->fetchAll());
    }

    /**
     * Signalements pour le Back Office (tous les utilisateurs).
     * @param string|null $status filtre (liste blanche), null = tous
     * @return ReviewReportModel[]
     */
    public function findAllForAdmin(?string $status = null): array
    {
        if ($status !== null && in_array($status, self::STATUSES, true)) {
            return $this->fetchReports(['rr.status = :status'], ['status' => $status]);
        }
        return $this->fetchReports();
    }

    /**
     * Nettoie les filtres de l'URL (liste blanche).
     * @return array{status:string, category:string, q:string}
     */
    public static function sanitizeFilters(array $get): array
    {
        $status   = is_string($get['status'] ?? null) ? $get['status'] : '';
        $category = is_string($get['category'] ?? null) ? $get['category'] : '';
        $q        = is_string($get['q'] ?? null) ? $get['q'] : '';
        return [
            'status'   => in_array($status, self::STATUSES, true) ? $status : '',
            'category' => array_key_exists($category, self::CATEGORIES) ? $category : '',
            'q'        => mb_substr(trim($q), 0, 60, 'UTF-8'),
        ];
    }

    /**
     * Back Office : signalements filtrés (statut, catégorie, recherche) et paginés.
     * @return array{0: ReviewReportModel[], 1: int}  [signalements de la page, total après filtres]
     */
    public function searchForAdmin(array $filters, int $page): array
    {
        $conditions = [];
        $params = [];
        if ($filters['status'] !== '') {
            $conditions[] = 'rr.status = :status';
            $params['status'] = $filters['status'];
        }
        if ($filters['category'] !== '') {
            $conditions[] = 'rr.category = :category';
            $params['category'] = $filters['category'];
        }
        if ($filters['q'] !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']) . '%';
            $conditions[] = "(rr.reason LIKE :q1 ESCAPE '!' OR r.commentaire LIKE :q2 ESCAPE '!'
                              OR reporter.username LIKE :q3 ESCAPE '!' OR author.username LIKE :q4 ESCAPE '!')";
            $params['q1'] = $params['q2'] = $params['q3'] = $params['q4'] = $like;
        }

        $countSql = 'SELECT COUNT(*) FROM review_reports rr
                     JOIN reviews r      ON r.review_id = rr.review_id
                     JOIN users reporter ON reporter.id = rr.user_id
                     JOIN users author   ON author.id = r.user_id';
        if (!empty($conditions)) {
            $countSql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        $perPage = self::PER_PAGE_BO;
        $page = max(1, min($page, max(1, (int) ceil($total / $perPage))));
        return [$this->fetchReports($conditions, $params, $perPage, ($page - 1) * $perPage), $total];
    }

    /**
     * Back Office : chiffres pour la page de statistiques.
     * @return array{byStatus:array<string,int>, byCategory:array<string,int>, total:int, processed:int}
     */
    public function getStatistics(): array
    {
        $byStatus = array_fill_keys(self::STATUSES, 0);
        foreach ($this->db->query('SELECT status, COUNT(*) AS total FROM review_reports GROUP BY status')->fetchAll() as $row) {
            $byStatus[$row['status']] = (int) $row['total'];
        }
        $byCategory = array_fill_keys(array_keys(self::CATEGORIES), 0);
        foreach ($this->db->query('SELECT category, COUNT(*) AS total FROM review_reports GROUP BY category')->fetchAll() as $row) {
            if (isset($byCategory[$row['category']])) {
                $byCategory[$row['category']] = (int) $row['total'];
            }
        }
        return [
            'byStatus'   => $byStatus,
            'byCategory' => $byCategory,
            'total'      => array_sum($byStatus),
            'processed'  => $byStatus['accepted'] + $byStatus['rejected'],
        ];
    }

    /**
     * Front Office : mes signalements (JOIN).
     * @return ReviewReportModel[]
     */
    public function findByUser(int $userId): array
    {
        return $this->fetchReports(['rr.user_id = :user_id'], ['user_id' => $userId]);
    }

    /**
     * Front Office : un de MES signalements (null s'il n'existe pas ou n'appartient pas à l'utilisateur).
     */
    public function findOneByUser(int $userId, int $reportId): ?ReviewReportModel
    {
        $rows = $this->fetchReports(
            ['rr.report_id = :report_id', 'rr.user_id = :user_id'],
            ['report_id' => $reportId, 'user_id' => $userId]
        );
        return $rows[0] ?? null;
    }

    public function countByStatus(string $status): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM review_reports WHERE status = :status');
        $stmt->execute(['status' => $status]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Validation côté serveur du motif (R8) et de la catégorie (R13).
     * @return array{0: string[], 1: string, 2: string}  [erreurs, motif, catégorie]
     */
    private function validateReportInput(array $post): array
    {
        $errors = [];
        $reason = trim((string) ($post['reason'] ?? ''));
        $length = mb_strlen($reason, 'UTF-8');
        if ($length < self::REASON_MIN || $length > self::REASON_MAX) {
            $errors[] = "Le motif doit contenir entre " . self::REASON_MIN . " et " . self::REASON_MAX . " caractères.";
        }
        $category = is_string($post['category'] ?? null) ? $post['category'] : '';
        if (!array_key_exists($category, self::CATEGORIES)) {
            $errors[] = "Choisissez une catégorie.";
        }
        return [$errors, $reason, $category];
    }

    // ==============================================================
    // CREATE (Front Office)
    // ==============================================================
    /**
     * @return string[] erreurs ; tableau vide = succès
     */
    public function createReport(int $userId, int $reviewId, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Session expirée, veuillez réessayer."];
        }

        $stmt = $this->db->prepare('SELECT user_id, status FROM reviews WHERE review_id = :id LIMIT 1');
        $stmt->execute(['id' => $reviewId]);
        $review = $stmt->fetch();

        if (!$review || $review['status'] !== 'visible') {
            return ["Cet avis n’existe pas ou n’est plus disponible."];
        }
        // R3 : pas de signalement de sa propre review
        if ((int) $review['user_id'] === $userId) {
            return ["Vous ne pouvez pas signaler votre propre avis."];
        }
        // R4 : un seul signalement par utilisateur et par review
        if ($this->hasUserReported($userId, $reviewId)) {
            return ["Vous avez déjà signalé cet avis."];
        }

        [$errors, $reason, $category] = $this->validateReportInput($post);
        if (!empty($errors)) {
            return $errors;
        }

        try {
            $insert = $this->db->prepare(
                'INSERT INTO review_reports (review_id, user_id, reason, category)
                 VALUES (:review_id, :user_id, :reason, :category)'
            );
            $insert->execute(['review_id' => $reviewId, 'user_id' => $userId, 'reason' => $reason, 'category' => $category]);
        } catch (PDOException $e) {
            return [$e->getCode() === '23000'
                ? "Vous avez déjà signalé cet avis."
                : "Erreur pendant l’envoi du signalement."];
        }

        return [];
    }

    // ==============================================================
    // UPDATE / DELETE de MON signalement (Front Office) - R10
    // ==============================================================
    /**
     * Vérifie que le signalement appartient à l'utilisateur et qu'il est encore "pending".
     * @return string|null message d'erreur, null = autorisé
     */
    private function checkOwnPending(int $userId, int $reportId): ?string
    {
        $report = $this->findById($reportId);
        // Même message si absent ou appartenant à un autre : on ne révèle pas l'existence des signalements d'autrui
        if ($report === null || $report->getUserId() !== $userId) {
            return "Signalement introuvable.";
        }
        if ($report->getStatus() !== 'pending') {
            return "Ce signalement a déjà été traité par un administrateur et ne peut plus être modifié.";
        }
        return null;
    }

    /**
     * @return string[] erreurs ; tableau vide = succès
     */
    public function updateMyReport(int $userId, int $reportId, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Session expirée, veuillez réessayer."];
        }
        $denied = $this->checkOwnPending($userId, $reportId);
        if ($denied !== null) {
            return [$denied];
        }

        [$errors, $reason, $category] = $this->validateReportInput($post);
        if (!empty($errors)) {
            return $errors;
        }

        // user_id et status dans le WHERE : protection supplémentaire (même si la vérification ci-dessus passait)
        $stmt = $this->db->prepare(
            'UPDATE review_reports SET reason = :reason, category = :category
             WHERE report_id = :id AND user_id = :user_id AND status = \'pending\''
        );
        $stmt->execute(['reason' => $reason, 'category' => $category, 'id' => $reportId, 'user_id' => $userId]);

        return [];
    }

    /**
     * @return string[] erreurs ; tableau vide = succès
     */
    public function deleteMyReport(int $userId, int $reportId, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Session expirée, veuillez réessayer."];
        }
        $denied = $this->checkOwnPending($userId, $reportId);
        if ($denied !== null) {
            return [$denied];
        }

        // Un signalement "pending" n'a jamais masqué la review : pas besoin de recalculer sa visibilité (R6)
        $stmt = $this->db->prepare(
            'DELETE FROM review_reports
             WHERE report_id = :id AND user_id = :user_id AND status = \'pending\''
        );
        $stmt->execute(['id' => $reportId, 'user_id' => $userId]);

        return [];
    }

    // ==============================================================
    // UPDATE du statut (Back Office)
    // ==============================================================
    public function updateStatus(int $reportId, string $status, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Session expirée, veuillez réessayer."];
        }
        if (!in_array($status, self::STATUSES, true)) {
            return ["Statut invalide."];
        }
        $report = $this->findById($reportId);
        if ($report === null) {
            return ["Signalement introuvable."];
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE review_reports SET status = :status WHERE report_id = :id');
            $stmt->execute(['status' => $status, 'id' => $reportId]);
            $this->syncReviewVisibility($report->getReviewId());   // R6
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ["Erreur pendant la modification du signalement."];
        }

        return [];
    }

    // ==============================================================
    // DELETE (Back Office)
    // ==============================================================
    public function deleteReport(int $reportId, array $post): array
    {
        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ["Session expirée, veuillez réessayer."];
        }
        $report = $this->findById($reportId);
        if ($report === null) {
            return ["Signalement introuvable."];
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('DELETE FROM review_reports WHERE report_id = :id');
            $stmt->execute(['id' => $reportId]);
            $this->syncReviewVisibility($report->getReviewId());   // R6 : la review peut redevenir visible
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ["Erreur pendant la suppression du signalement."];
        }

        return [];
    }

    // ==============================================================
    // R6 : visibilité de la review = dépend des signalements acceptés
    // ==============================================================
    private function syncReviewVisibility(int $reviewId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE reviews
             SET status = CASE
                 WHEN EXISTS (SELECT 1 FROM review_reports
                              WHERE review_id = :report_review_id AND status = \'accepted\')
                 THEN \'hidden\' ELSE \'visible\' END
             WHERE review_id = :review_id'
        );
        $stmt->execute(['report_review_id' => $reviewId, 'review_id' => $reviewId]);
    }
}
