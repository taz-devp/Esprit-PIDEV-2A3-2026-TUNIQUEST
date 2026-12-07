<?php
declare(strict_types=1);
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
session_start();
$sessionLifetime = 1800; 

if (
    isset($_SESSION['last_activity']) &&
    (time() - $_SESSION['last_activity'] > $sessionLifetime)
) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();
require_once __DIR__ . '/controllers/AuthController.php';
$authController = new AuthController();
$action = $_GET['action'] ?? 'home';



switch ($action) {
    case 'login':
        if (AuthController::isAuthenticated()) {

            header('Location: index.php?action=dashboard');
            exit;
        }

        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $authController->login($_POST);
            if (empty($errors)) {
                $redirect = ($_SESSION['role'] ?? '') === 'admin'
                    ? 'admin'
                    : 'dashboard';

                header('Location: index.php?action=' . $redirect);
                exit;
            }
        }
        require __DIR__ . '/views/login.php';
        break;
    case 'logout':
        $authController->logout();
        header('Location: index.php?action=login');
        exit;
         case 'dashboard':
        $user = $authController->findById(
            (int) $_SESSION['user_id']
        );
        if (!$user) {
            $authController->logout();
             header('Location: index.php?action=login');
            exit;
        }
        require __DIR__ . '/views/user_space.php';
        break;
         case 'home':
        echo '<h1>Home Page</h1>';
        echo '<a href="index.php?action=login">Login</a>';
        break;
    default:
     http_response_code(404);
        echo '404 - Page not found';
        break;
}
