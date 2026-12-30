<?php
ini_set('display_errors', '0');   // les erreurs vont dans le journal, pas a l'ecran
ini_set('log_errors', '1');
error_reporting(E_ALL);
define('TQ_ROOT', __DIR__);
require __DIR__ . '/core/session.php';
date_default_timezone_set('Africa/Tunis');

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: same-origin");

$baseDir = __DIR__;

$requiredFiles = [
    $baseDir . '/helpers.php',
    $baseDir . '/models/Model.php',
    $baseDir . '/models/User.php',
    $baseDir . '/models/Mailer.php',
    $baseDir . '/models/Statistics.php',
    $baseDir . '/models/lib/qrcode.php',
    $baseDir . '/models/SiteQr.php',
    $baseDir . '/controllers/controller.php',
    $baseDir . '/models/Contact.php',
    $baseDir . '/controllers/UserController.php',
    $baseDir . '/controllers/DashboardController.php',
    $baseDir . '/controllers/HomeController.php',
    $baseDir . '/controllers/AboutController.php',
    $baseDir . '/controllers/ContactController.php',
    $baseDir . '/controllers/ErrorController.php',
    $baseDir . '/controllers/MailController.php',
    // module Voyages : l'accueil, le tableau de bord et les statistiques lisent ses données
    $baseDir . '/modules/travel/config/Database.php',
    $baseDir . '/modules/travel/models/Trip.php',
    $baseDir . '/modules/travel/models/Preference.php',
    $baseDir . '/modules/travel/models/Destination.php',
    $baseDir . '/modules/travel/models/PointInteret.php',
];

foreach ($requiredFiles as $file) {
    if (!file_exists($file)) {
        die("Fichier requis introuvable : " . $file);
    }
    require_once $file;
}

$routesFile = $baseDir . '/routes.php';
if (!file_exists($routesFile)) {
    die("Fichier routes.php introuvable.");
}

$routes = require $routesFile;
if (!is_array($routes)) {
    die("routes.php doit retourner un tableau (return [...]).");
}

$page = $_GET['page'] ?? 'home';
if (!array_key_exists($page, $routes)) {
    // Page inconnue : vue 404 dans le layout front-office
    [$controllerClass, $method] = ['ErrorController', 'notFound'];
} else {
    [$controllerClass, $method] = $routes[$page];
}

if (!class_exists($controllerClass)) {
    die("Classe contrôleur introuvable : " . $controllerClass);
}

$controller = new $controllerClass();

if (!method_exists($controller, $method)) {
    die("Méthode introuvable : " . $controllerClass . "::" . $method);
}

$controller->$method();
