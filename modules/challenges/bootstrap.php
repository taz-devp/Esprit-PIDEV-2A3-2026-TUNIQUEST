<?php
// Module Défis & Récompenses : session commune, helpers, autoload et routage (même principe que modules/travel)
require TQ_ROOT . '/core/session.php';
require __DIR__ . '/core/helpers.php';
spl_autoload_register(function (string $class) {
    foreach (['config', 'models', 'controllers'] as $dir) {
        $file = __DIR__ . "/$dir/$class.php";
        if (file_exists($file)) { require_once $file; return; }
    }
});
function tq_dispatch(array $routes, string $default): void
{
    $c = $_GET['c'] ?? $default;
    $a = $_GET['a'] ?? 'index';
    if (!is_string($c) || !is_string($a) || !isset($routes[$c]) || !preg_match('/^[a-z]+$/', $a)) {
        http_response_code(404); exit('Page introuvable');
    }
    $controller = new $routes[$c]();
    if (!is_callable([$controller, $a])) { http_response_code(404); exit('Action introuvable'); }
    $controller->$a();
}
