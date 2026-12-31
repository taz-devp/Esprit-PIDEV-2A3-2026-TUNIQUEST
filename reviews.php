<?php
declare(strict_types=1);

define('TQ_ROOT', __DIR__);
require __DIR__ . '/core/session.php';

// 3. HTTP security headers (workshop 7.5) - la CSP bloque les scripts inline
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'");

// 4. Controllers
require_once __DIR__ . '/modules/reviews/controllers/AuthController.php';
$authController = new AuthController();

// >>> MODULE REVIEW (Membre 4) : controllers
require_once __DIR__ . '/modules/reviews/controllers/ReviewController.php';
require_once __DIR__ . '/modules/reviews/controllers/ReviewReportController.php';
$reviewController = new ReviewController();
$reportController = new ReviewReportController();
// <<< MODULE REVIEW : controllers

// STAND-IN DE TEST (module Marketplace d'un autre membre) : à ne pas copier
require_once __DIR__ . '/modules/reviews/controllers/ExperienceController.php';
$experienceController = new ExperienceController();

// Message "flash" : affiché une seule fois après une redirection
$flash = $_SESSION['rv_flash'] ?? null;
unset($_SESSION['rv_flash']);

// 5. Routing
$action = $_GET['action'] ?? 'home';

switch ($action) {

    // Connexion unique (module Utilisateurs)
    case 'login':
    case 'logout':
        header('Location: index.php?page=' . $action);
        exit;

    // ---------------- DASHBOARD (stand-in) ----------------
    case 'dashboard':
        AuthController::requireAuth();
        $user = $authController->findById((int) $_SESSION['user_id']);
        if (!$user) {
            $authController->logout();
            header('Location: index.php?page=login');
            exit;
        }
        require __DIR__ . '/modules/reviews/views/user_space.php';
        break;

    // ---------------- ADMIN HOME (stand-in : redirige vers le Back Office du module) ----------------
    case 'admin':
        AuthController::requireRole('admin');
        header('Location: reviews.php?action=admin_reviews');
        exit;

    // ---------------- EXPERIENCES (stand-in du module Marketplace) ----------------
    case 'experiences':   // les avis se consultent dans les pages hôtel, restaurant, service, événement
        header('Location: marketplace.php');
        exit;

    // >>> MODULE REVIEW (Membre 4) : routes Front Office
    // ---------------- ALL REVIEWS d'une expérience (READ) ----------------
    case 'reviews':
        AuthController::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $experienceId = (int) ($_GET['experience_id'] ?? 0);
        $experienceLabel = $reviewController->getExperienceLabel($experienceId);
        if ($experienceLabel === null) {
            http_response_code(404);
            echo '404 - Élément introuvable';
            break;
        }
        $filters    = ReviewController::sanitizeFilters($_GET);
        $page       = ReviewController::sanitizePage($_GET['page'] ?? '1');
        [$reviews, $filteredTotal] = $reviewController->searchVisibleByExperience($experienceId, $filters, $page);
        $pages      = max(1, (int) ceil($filteredTotal / ReviewController::PER_PAGE_FO));
        $page       = min($page, $pages);
        $summary    = $reviewController->getRatingSummary($experienceId);
        $distribution = $reviewController->getRatingDistribution($experienceId);
        $myReview   = $reviewController->findByUserAndExperience($userId, $experienceId);
        $csrfToken  = $reviewController->getCsrfToken();
        require __DIR__ . '/modules/reviews/views/reviews.php';
        break;

    // ---------------- WRITE A REVIEW (CREATE : étoiles + texte + photo) ----------------
    case 'review_write':
        AuthController::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $experienceId = (int) ($_GET['experience_id'] ?? 0);
        $experienceLabel = $reviewController->getExperienceLabel($experienceId);
        if ($experienceLabel === null) {
            http_response_code(404);
            echo '404 - Élément introuvable';
            break;
        }
        $myReview = $reviewController->findByUserAndExperience($userId, $experienceId);   // R1
        $errors = [];
        $old = [];
        if ($myReview === null && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reviewController->createReview($userId, $experienceId, $_POST, $_FILES);
            if (empty($errors)) {
                $created = $reviewController->findByUserAndExperience($userId, $experienceId);
                $_SESSION['rv_flash'] = ($created !== null && $created->isFlagged())
                    ? 'Votre avis est publié. Il contient un mot non autorisé : un modérateur va le vérifier.'
                    : 'Votre avis est publié.';
                header('Location: reviews.php?action=reviews&experience_id=' . $experienceId);
                exit;
            }
            $old = $_POST;
        }
        $csrfToken = $reviewController->getCsrfToken();
        require __DIR__ . '/modules/reviews/views/review_write.php';
        break;

    // ---------------- MY REVIEWS (READ) ----------------
    case 'my_reviews':
        AuthController::requireAuth();
        $userId     = (int) $_SESSION['user_id'];
        $errors     = [];
        $myReviews  = $reviewController->findAllByUser($userId);
        $csrfToken  = $reviewController->getCsrfToken();
        require __DIR__ . '/modules/reviews/views/my_reviews.php';
        break;

    // ---------------- UPDATE (auteur uniquement) ----------------
    case 'review_edit':
        AuthController::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $review = $reviewController->findById((int) ($_GET['review_id'] ?? 0));
        if ($review === null || $review->getUserId() !== $userId) {
            http_response_code(403);
            die('Accès refusé : cet avis n’est pas le vôtre.');
        }

        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reviewController->updateReview($userId, $review->getReviewId(), $_POST, $_FILES);
            if (empty($errors)) {
                $updated = $reviewController->findById($review->getReviewId());
                $_SESSION['rv_flash'] = ($updated !== null && $updated->isFlagged())
                    ? 'Votre avis est modifié. Il contient un mot non autorisé : un modérateur va le vérifier.'
                    : 'Votre avis est modifié.';
                header('Location: reviews.php?action=reviews&experience_id=' . $review->getExperienceId());
                exit;
            }
            $old = $_POST;
        }
        $csrfToken = $reviewController->getCsrfToken();
        require __DIR__ . '/modules/reviews/views/review_edit.php';
        break;

    // ---------------- DELETE (auteur uniquement, POST + CSRF) ----------------
    case 'review_delete':
        AuthController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: reviews.php?action=my_reviews');
            exit;
        }
        $userId = (int) $_SESSION['user_id'];
        $errors = $reviewController->deleteReview($userId, (int) ($_POST['review_id'] ?? 0), $_POST);
        $_SESSION['rv_flash'] = empty($errors) ? 'Votre avis est supprimé.' : implode(' ', $errors);

        // Redirection : liste blanche (jamais une URL venant du formulaire)
        $back = (string) ($_POST['back'] ?? '');
        if (preg_match('/^reviews&experience_id=\d+$/', $back)) {
            header('Location: reviews.php?action=' . $back);
        } else {
            header('Location: reviews.php?action=my_reviews');
        }
        exit;

    // ---------------- CREATE d'un signalement (Review_Report) ----------------
    case 'review_report':
        AuthController::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $review = $reviewController->findById((int) ($_GET['review_id'] ?? 0));
        if ($review === null || $review->getStatus() !== 'visible') {
            http_response_code(404);
            echo '404 - Avis introuvable';
            break;
        }

        $errors = [];
        $old = [];
        if ($review->getUserId() === $userId) {
            $errors[] = 'Vous ne pouvez pas signaler votre propre avis.';
        } elseif ($reportController->hasUserReported($userId, $review->getReviewId())) {
            $errors[] = 'Vous avez déjà signalé cet avis.';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reportController->createReport($userId, $review->getReviewId(), $_POST);
            if (empty($errors)) {
                $_SESSION['rv_flash'] = 'Merci, votre signalement a été envoyé aux administrateurs.';
                header('Location: reviews.php?action=reviews&experience_id=' . $review->getExperienceId());
                exit;
            }
            $old = $_POST;
        }
        $csrfToken = $reviewController->getCsrfToken();
        require __DIR__ . '/modules/reviews/views/review_report.php';
        break;

    // ---------------- MES SIGNALEMENTS : liste (READ) ----------------
    case 'my_reports':
        AuthController::requireAuth();
        $myReports = $reportController->findByUser((int) $_SESSION['user_id']);
        $errors    = [];
        $csrfToken = $reviewController->getCsrfToken();
        require __DIR__ . '/modules/reviews/views/my_reports.php';
        break;

    // ---------------- MES SIGNALEMENTS : modification du motif (UPDATE, auteur + "pending" uniquement) ----------------
    case 'report_edit':
        AuthController::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $report = $reportController->findOneByUser($userId, (int) ($_GET['report_id'] ?? 0));
        if ($report === null) {
            http_response_code(404);
            echo '404 - Signalement introuvable';
            break;
        }
        if ($report->getStatus() !== 'pending') {
            $_SESSION['rv_flash'] = 'Ce signalement a déjà été traité par un administrateur et ne peut plus être modifié.';
            header('Location: reviews.php?action=my_reports');
            exit;
        }

        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reportController->updateMyReport($userId, $report->getReportId(), $_POST);
            if (empty($errors)) {
                $_SESSION['rv_flash'] = 'Votre signalement est modifié.';
                header('Location: reviews.php?action=my_reports');
                exit;
            }
            $old = $_POST;
        }
        $csrfToken = $reviewController->getCsrfToken();
        require __DIR__ . '/modules/reviews/views/report_edit.php';
        break;

    // ---------------- MES SIGNALEMENTS : suppression (DELETE, POST + CSRF, auteur + "pending" uniquement) ----------------
    case 'report_delete':
        AuthController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reportController->deleteMyReport((int) $_SESSION['user_id'], (int) ($_POST['report_id'] ?? 0), $_POST);
            $_SESSION['rv_flash'] = empty($errors) ? 'Votre signalement est supprimé.' : implode(' ', $errors);
        }
        header('Location: reviews.php?action=my_reports');
        exit;
    // <<< MODULE REVIEW : routes Front Office

    // >>> MODULE REVIEW (Membre 4) : routes Back Office (rôle admin uniquement)
    // ---------------- ADMIN : liste des reviews ----------------
    case 'admin_reviews':
        AuthController::requireRole('admin');
        $user           = $authController->findById((int) $_SESSION['user_id']);
        $errors         = [];
        $filters        = ReviewController::sanitizeFilters($_GET);
        $page           = ReviewController::sanitizePage($_GET['page'] ?? '1');
        [$allReviews, $filteredTotal] = $reviewController->searchForAdmin($filters, $page);
        $pages          = max(1, (int) ceil($filteredTotal / ReviewController::PER_PAGE_BO));
        $page           = min($page, $pages);
        $totalReviews   = $reviewController->countReviews();
        $totalHidden    = $reviewController->countHiddenReviews();
        $pendingReports = $reportController->countByStatus('pending');
        $csrfToken      = $reviewController->getCsrfToken();
        require __DIR__ . '/modules/reviews/views/admin_reviews.php';
        break;

    // ---------------- ADMIN : suppression d'une review ----------------
    case 'admin_review_clear_flag':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reviewController->clearFlag((int) ($_POST['review_id'] ?? 0), $_POST);
            $_SESSION['rv_flash'] = empty($errors) ? 'Avis marqué comme vérifié.' : implode(' ', $errors);
        }
        header('Location: reviews.php?action=admin_reviews');
        exit;

    case 'admin_stats':
        AuthController::requireRole('admin');
        $user        = $authController->findById((int) $_SESSION['user_id']);
        $reviewStats = $reviewController->getStatistics(14);
        $reportStats = $reportController->getStatistics();
        require __DIR__ . '/modules/reviews/views/admin_stats.php';
        break;

    case 'admin_review_delete':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reviewController->adminDeleteReview((int) ($_POST['review_id'] ?? 0), $_POST);
            $_SESSION['rv_flash'] = empty($errors) ? 'Avis supprimé.' : implode(' ', $errors);
        }
        header('Location: reviews.php?action=admin_reviews');
        exit;

    // ---------------- ADMIN : liste des signalements (JOIN) ----------------
    case 'admin_reports':
        AuthController::requireRole('admin');
        $user         = $authController->findById((int) $_SESSION['user_id']);
        $errors       = [];
        $filters      = ReviewReportController::sanitizeFilters($_GET);
        $page         = ReviewController::sanitizePage($_GET['page'] ?? '1');
        [$reports, $filteredTotal] = $reportController->searchForAdmin($filters, $page);
        $pages        = max(1, (int) ceil($filteredTotal / ReviewReportController::PER_PAGE_BO));
        $page         = min($page, $pages);
        $csrfToken = $reviewController->getCsrfToken();
        require __DIR__ . '/modules/reviews/views/admin_reports.php';
        break;

    // ---------------- ADMIN : changement de statut d'un signalement ----------------
    case 'admin_report_status':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reportController->updateStatus(
                (int) ($_POST['report_id'] ?? 0),
                (string) ($_POST['status'] ?? ''),
                $_POST
            );
            $_SESSION['rv_flash'] = empty($errors) ? 'Signalement mis à jour.' : implode(' ', $errors);
        }
        header('Location: reviews.php?action=admin_reports');
        exit;

    // ---------------- ADMIN : suppression d'un signalement ----------------
    case 'admin_report_delete':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reportController->deleteReport((int) ($_POST['report_id'] ?? 0), $_POST);
            $_SESSION['rv_flash'] = empty($errors) ? 'Signalement supprimé.' : implode(' ', $errors);
        }
        header('Location: reviews.php?action=admin_reports');
        exit;
    // <<< MODULE REVIEW : routes Back Office

    // ---------------- HOME ----------------
    case 'home':
        if (AuthController::isAuthenticated()) {
            header('Location: reviews.php?action=' . (AuthController::hasRole('admin') ? 'admin' : 'dashboard'));
        } else {
            header('Location: index.php?page=login');
        }
        exit;

    default:
        http_response_code(404);
        echo '404 - Page introuvable';
        break;
}
