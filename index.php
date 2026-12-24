<?php
declare(strict_types=1);

// 1. Secure session configuration (workshop 5.5)
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
session_start();

// 2. Session expiration due to inactivity (30 minutes)
$sessionLifetime = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $sessionLifetime)) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

// 3. HTTP security headers (workshop 7.5) - la CSP bloque les scripts inline
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'");

// 4. Controllers
require_once __DIR__ . '/controllers/AuthController.php';
$authController = new AuthController();

// >>> MODULE REVIEW (Membre 4) : controllers
require_once __DIR__ . '/controllers/ReviewController.php';
require_once __DIR__ . '/controllers/ReviewReportController.php';
$reviewController = new ReviewController();
$reportController = new ReviewReportController();
// <<< MODULE REVIEW : controllers

// STAND-IN DE TEST (module Marketplace d'un autre membre) : à ne pas copier
require_once __DIR__ . '/controllers/ExperienceController.php';
$experienceController = new ExperienceController();

// Message "flash" : affiché une seule fois après une redirection
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

// 5. Routing
$action = $_GET['action'] ?? 'home';

switch ($action) {

    // ---------------- LOGIN (stand-in) ----------------
    case 'login':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=' . (AuthController::hasRole('admin') ? 'admin' : 'dashboard'));
            exit;
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $authController->login($_POST);
            if (empty($errors)) {
                header('Location: index.php?action=' . (($_SESSION['role'] ?? '') === 'admin' ? 'admin' : 'dashboard'));
                exit;
            }
        }
        $csrfToken = $authController->getCsrfToken();
        require __DIR__ . '/views/login.php';
        break;

    // ---------------- LOGOUT (stand-in) ----------------
    case 'logout':
        $authController->logout();
        header('Location: index.php?action=login');
        exit;

    // ---------------- DASHBOARD (stand-in) ----------------
    case 'dashboard':
        AuthController::requireAuth();
        $user = $authController->findById((int) $_SESSION['user_id']);
        if (!$user) {
            $authController->logout();
            header('Location: index.php?action=login');
            exit;
        }
        require __DIR__ . '/views/user_space.php';
        break;

    // ---------------- ADMIN HOME (stand-in : redirige vers le Back Office du module) ----------------
    case 'admin':
        AuthController::requireRole('admin');
        header('Location: index.php?action=admin_reviews');
        exit;

    // ---------------- EXPERIENCES (stand-in du module Marketplace) ----------------
    case 'experiences':
        AuthController::requireAuth();
        $experiences = $experienceController->findAllWithRating();
        require __DIR__ . '/views/experiences.php';
        break;

    // >>> MODULE REVIEW (Membre 4) : routes Front Office
    // ---------------- ALL REVIEWS d'une expérience (READ) ----------------
    case 'reviews':
        AuthController::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $experienceId = (int) ($_GET['experience_id'] ?? 0);
        $experienceLabel = $reviewController->getExperienceLabel($experienceId);
        if ($experienceLabel === null) {
            http_response_code(404);
            echo '404 - Experience not found';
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
        require __DIR__ . '/views/reviews.php';
        break;

    // ---------------- WRITE A REVIEW (CREATE : étoiles + texte + photo) ----------------
    case 'review_write':
        AuthController::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $experienceId = (int) ($_GET['experience_id'] ?? 0);
        $experienceLabel = $reviewController->getExperienceLabel($experienceId);
        if ($experienceLabel === null) {
            http_response_code(404);
            echo '404 - Experience not found';
            break;
        }
        $myReview = $reviewController->findByUserAndExperience($userId, $experienceId);   // R1
        $errors = [];
        $old = [];
        if ($myReview === null && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reviewController->createReview($userId, $experienceId, $_POST, $_FILES);
            if (empty($errors)) {
                $created = $reviewController->findByUserAndExperience($userId, $experienceId);
                $_SESSION['flash'] = ($created !== null && $created->isFlagged())
                    ? 'Your review has been published. It contains a word that is not allowed, so a moderator will check it.'
                    : 'Your review has been published.';
                header('Location: index.php?action=reviews&experience_id=' . $experienceId);
                exit;
            }
            $old = $_POST;
        }
        $csrfToken = $reviewController->getCsrfToken();
        require __DIR__ . '/views/review_write.php';
        break;

    // ---------------- MY REVIEWS (READ) ----------------
    case 'my_reviews':
        AuthController::requireAuth();
        $userId     = (int) $_SESSION['user_id'];
        $errors     = [];
        $myReviews  = $reviewController->findAllByUser($userId);
        $csrfToken  = $reviewController->getCsrfToken();
        require __DIR__ . '/views/my_reviews.php';
        break;

    // ---------------- UPDATE (auteur uniquement) ----------------
    case 'review_edit':
        AuthController::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $review = $reviewController->findById((int) ($_GET['review_id'] ?? 0));
        if ($review === null || $review->getUserId() !== $userId) {
            http_response_code(403);
            die('Access denied: this review is not yours.');
        }

        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reviewController->updateReview($userId, $review->getReviewId(), $_POST, $_FILES);
            if (empty($errors)) {
                $updated = $reviewController->findById($review->getReviewId());
                $_SESSION['flash'] = ($updated !== null && $updated->isFlagged())
                    ? 'Your review has been updated. It contains a word that is not allowed, so a moderator will check it.'
                    : 'Your review has been updated.';
                header('Location: index.php?action=reviews&experience_id=' . $review->getExperienceId());
                exit;
            }
            $old = $_POST;
        }
        $csrfToken = $reviewController->getCsrfToken();
        require __DIR__ . '/views/review_edit.php';
        break;

    // ---------------- DELETE (auteur uniquement, POST + CSRF) ----------------
    case 'review_delete':
        AuthController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=my_reviews');
            exit;
        }
        $userId = (int) $_SESSION['user_id'];
        $errors = $reviewController->deleteReview($userId, (int) ($_POST['review_id'] ?? 0), $_POST);
        $_SESSION['flash'] = empty($errors) ? 'Your review has been deleted.' : implode(' ', $errors);

        // Redirection : liste blanche (jamais une URL venant du formulaire)
        $back = (string) ($_POST['back'] ?? '');
        if (preg_match('/^reviews&experience_id=\d+$/', $back)) {
            header('Location: index.php?action=' . $back);
        } else {
            header('Location: index.php?action=my_reviews');
        }
        exit;

    // ---------------- CREATE d'un signalement (Review_Report) ----------------
    case 'review_report':
        AuthController::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $review = $reviewController->findById((int) ($_GET['review_id'] ?? 0));
        if ($review === null || $review->getStatus() !== 'visible') {
            http_response_code(404);
            echo '404 - Review not found';
            break;
        }

        $errors = [];
        $old = [];
        if ($review->getUserId() === $userId) {
            $errors[] = 'You cannot report your own review.';
        } elseif ($reportController->hasUserReported($userId, $review->getReviewId())) {
            $errors[] = 'You have already reported this review.';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reportController->createReport($userId, $review->getReviewId(), $_POST);
            if (empty($errors)) {
                $_SESSION['flash'] = 'Thank you, your report has been sent to the administrators.';
                header('Location: index.php?action=reviews&experience_id=' . $review->getExperienceId());
                exit;
            }
            $old = $_POST;
        }
        $csrfToken = $reviewController->getCsrfToken();
        require __DIR__ . '/views/review_report.php';
        break;

    // ---------------- MES SIGNALEMENTS : liste (READ) ----------------
    case 'my_reports':
        AuthController::requireAuth();
        $myReports = $reportController->findByUser((int) $_SESSION['user_id']);
        $errors    = [];
        $csrfToken = $reviewController->getCsrfToken();
        require __DIR__ . '/views/my_reports.php';
        break;

    // ---------------- MES SIGNALEMENTS : modification du motif (UPDATE, auteur + "pending" uniquement) ----------------
    case 'report_edit':
        AuthController::requireAuth();
        $userId = (int) $_SESSION['user_id'];
        $report = $reportController->findOneByUser($userId, (int) ($_GET['report_id'] ?? 0));
        if ($report === null) {
            http_response_code(404);
            echo '404 - Report not found';
            break;
        }
        if ($report->getStatus() !== 'pending') {
            $_SESSION['flash'] = 'This report has already been processed by an administrator and can no longer be changed.';
            header('Location: index.php?action=my_reports');
            exit;
        }

        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reportController->updateMyReport($userId, $report->getReportId(), $_POST);
            if (empty($errors)) {
                $_SESSION['flash'] = 'Your report has been updated.';
                header('Location: index.php?action=my_reports');
                exit;
            }
            $old = $_POST;
        }
        $csrfToken = $reviewController->getCsrfToken();
        require __DIR__ . '/views/report_edit.php';
        break;

    // ---------------- MES SIGNALEMENTS : suppression (DELETE, POST + CSRF, auteur + "pending" uniquement) ----------------
    case 'report_delete':
        AuthController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reportController->deleteMyReport((int) $_SESSION['user_id'], (int) ($_POST['report_id'] ?? 0), $_POST);
            $_SESSION['flash'] = empty($errors) ? 'Your report has been deleted.' : implode(' ', $errors);
        }
        header('Location: index.php?action=my_reports');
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
        require __DIR__ . '/views/admin_reviews.php';
        break;

    // ---------------- ADMIN : suppression d'une review ----------------
    case 'admin_review_clear_flag':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reviewController->clearFlag((int) ($_POST['review_id'] ?? 0), $_POST);
            $_SESSION['flash'] = empty($errors) ? 'Review marked as checked.' : implode(' ', $errors);
        }
        header('Location: index.php?action=admin_reviews');
        exit;

    case 'admin_stats':
        AuthController::requireRole('admin');
        $user        = $authController->findById((int) $_SESSION['user_id']);
        $reviewStats = $reviewController->getStatistics(14);
        $reportStats = $reportController->getStatistics();
        require __DIR__ . '/views/admin_stats.php';
        break;

    case 'admin_review_delete':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reviewController->adminDeleteReview((int) ($_POST['review_id'] ?? 0), $_POST);
            $_SESSION['flash'] = empty($errors) ? 'Review deleted.' : implode(' ', $errors);
        }
        header('Location: index.php?action=admin_reviews');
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
        require __DIR__ . '/views/admin_reports.php';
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
            $_SESSION['flash'] = empty($errors) ? 'Report updated.' : implode(' ', $errors);
        }
        header('Location: index.php?action=admin_reports');
        exit;

    // ---------------- ADMIN : suppression d'un signalement ----------------
    case 'admin_report_delete':
        AuthController::requireRole('admin');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $reportController->deleteReport((int) ($_POST['report_id'] ?? 0), $_POST);
            $_SESSION['flash'] = empty($errors) ? 'Report deleted.' : implode(' ', $errors);
        }
        header('Location: index.php?action=admin_reports');
        exit;
    // <<< MODULE REVIEW : routes Back Office

    // ---------------- HOME ----------------
    case 'home':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=' . (AuthController::hasRole('admin') ? 'admin' : 'dashboard'));
        } else {
            header('Location: index.php?action=login');
        }
        exit;

    default:
        http_response_code(404);
        echo '404 - Page not found';
        break;
}
