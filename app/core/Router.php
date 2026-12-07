<?php
declare(strict_types=1);

/** Routeur minimal : ?c=annonce&a=edit  →  {Prefix}AnnonceController::editAction() */
final class Router
{
    public static function dispatch(string $prefix, string $defaultController): void
    {
        $c = preg_replace('/[^a-z]/', '', strtolower((string) ($_GET['c'] ?? ''))) ?: $defaultController;
        $a = preg_replace('/[^a-z]/', '', strtolower((string) ($_GET['a'] ?? ''))) ?: 'index';

        $class  = $prefix . ucfirst($c) . 'Controller';
        $method = $a . 'Action';

        if (!class_exists($class)) {
            self::notFound();
            return;
        }
        $controller = new $class();
        if (!is_callable([$controller, $method])) {
            self::notFound();
            return;
        }
        $controller->$method();
    }

    private static function notFound(): void
    {
        http_response_code(404);
        echo 'Page introuvable.';
    }
}
