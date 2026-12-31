<?php

session_start();

// Détecte automatiquement le dossier du projet
define('BASE_URL', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/');

require_once __DIR__ . '/controllers/DestinationController.php';
require_once __DIR__ . '/controllers/PointInteretController.php';
require_once __DIR__ . '/controllers/DashboardController.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UtilisateurController.php';

$action = $_GET['action'] ?? 'home';
$id = (int) ($_GET['id'] ?? 0);

$dc = new DestinationController();
$pc = new PointInteretController();
$dashboard = new DashboardController();
$auth = new AuthController();
$uc = new UtilisateurController();

switch ($action) {
    case 'home':
        $dc->front();
        break;

    case 'detail_destination':
        $dc->detail($id);
        break;

    case 'signin':
        $erreur = '';
        require __DIR__ . '/views/back/auth/signin.php';
        break;

    case 'login':
        $auth->login();
        break;

    case 'logout':
        $auth->logout();
        break;

    case 'admin':
        if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role'] !== 'admin') {
            header('Location: ' . BASE_URL . 'index.php?action=signin');
            exit;
        }
        $dashboard->index();
        break;

    case 'admin_destinations':
        if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role'] !== 'admin') {
            header('Location: ' . BASE_URL . 'index.php?action=signin');
            exit;
        }
        $dc->index();
        break;

    case 'add_destination':
        if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role'] !== 'admin') {
            header('Location: ' . BASE_URL . 'index.php?action=signin');
            exit;
        }
        $dc->add();
        break;

    case 'edit_destination':
        if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role'] !== 'admin') {
            header('Location: ' . BASE_URL . 'index.php?action=signin');
            exit;
        }
        $dc->edit($id);
        break;

    case 'delete_destination':
        if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role'] !== 'admin') {
            header('Location: ' . BASE_URL . 'index.php?action=signin');
            exit;
        }
        $dc->delete($id);
        break;

    case 'admin_points':
        if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role'] !== 'admin') {
            header('Location: ' . BASE_URL . 'index.php?action=signin');
            exit;
        }
        $pc->index();
        break;

    case 'add_point':
        if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role'] !== 'admin') {
            header('Location: ' . BASE_URL . 'index.php?action=signin');
            exit;
        }
        $pc->add();
        break;

    case 'edit_point':
        if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role'] !== 'admin') {
            header('Location: ' . BASE_URL . 'index.php?action=signin');
            exit;
        }
        $pc->edit($id);
        break;

    case 'delete_point':
        if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role'] !== 'admin') {
            header('Location: ' . BASE_URL . 'index.php?action=signin');
            exit;
        }
        $pc->delete($id);
        break;

    case 'admin_utilisateurs':
        if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role'] !== 'admin') {
            header('Location: ' . BASE_URL . 'index.php?action=signin');
            exit;
        }
        $uc->index();
        break;

    case 'add_utilisateur':
        if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role'] !== 'admin') {
            header('Location: ' . BASE_URL . 'index.php?action=signin');
            exit;
        }
        $uc->add();
        break;

    case 'edit_utilisateur':
        if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role'] !== 'admin') {
            header('Location: ' . BASE_URL . 'index.php?action=signin');
            exit;
        }
        $uc->edit($id);
        break;

    case 'delete_utilisateur':
        if (!isset($_SESSION['utilisateur']) || $_SESSION['utilisateur']['role'] !== 'admin') {
            header('Location: ' . BASE_URL . 'index.php?action=signin');
            exit;
        }
        $uc->delete($id);
        break;

    default:
        http_response_code(404);
        echo "Page introuvable. Action reçue : [" . htmlspecialchars($action) . "]";
        break;
}