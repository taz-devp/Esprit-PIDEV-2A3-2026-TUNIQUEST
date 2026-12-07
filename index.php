<?php
// Contrôleur frontal : toutes les requêtes passent par ici
session_start();

require_once __DIR__ . '/core/helpers.php';

spl_autoload_register(function (string $class) {
    foreach (['config', 'models', 'controllers'] as $dir) {
        $file = __DIR__ . "/$dir/$class.php";
        if (file_exists($file)) {
            require_once $file;
            return;
        }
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
];

$c = $_GET['c'] ?? 'event';
$a = $_GET['a'] ?? 'index';

if (!isset($routes[$c]) || !preg_match('/^[a-z]+$/', $a)) {
    http_response_code(404);
    exit('Page introuvable');
}

$controller = new $routes[$c]();
if (!method_exists($controller, $a)) {
    http_response_code(404);
    exit('Action introuvable');
}
$controller->$a();
