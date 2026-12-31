<?php
define('TQ_ROOT', __DIR__);
require __DIR__ . '/core/session.php';
require_once __DIR__ . '/modules/events/core/helpers.php';
require_once __DIR__ . '/models/Pdf.php';
require_once __DIR__ . '/models/lib/qrcode.php';
require_once __DIR__ . '/models/Ticket.php';
spl_autoload_register(function (string $class) {
    foreach (['config', 'models', 'controllers'] as $dir) {
        $file = __DIR__ . "/modules/events/$dir/$class.php";
        if (file_exists($file)) { require_once $file; return; }
    }
});
$routes = [
    'auth'               => 'AuthController',
    'event'              => 'EventController',
    'registration'       => 'RegistrationController',
    'admin_event'        => 'AdminEventController',
    'admin_registration' => 'AdminRegistrationController',
    'admin_category'     => 'AdminCategoryController',
    'admin_dashboard'    => 'AdminDashboardController',
    'admin_mail'         => 'AdminMailController',
];
$c = $_GET['c'] ?? 'event';
$a = $_GET['a'] ?? 'index';
if ($c === 'auth') {   // connexion unique
    header('Location: index.php?page=' . ($a === 'register' ? 'register' : ($a === 'logout' ? 'logout' : 'login')));
    exit;
}
if (!isset($routes[$c]) || !preg_match('/^[a-z]+$/', $a)) { http_response_code(404); exit('Page introuvable'); }
$controller = new $routes[$c]();
if (!method_exists($controller, $a)) { http_response_code(404); exit('Action introuvable'); }
$controller->$a();
