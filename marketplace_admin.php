<?php
define('TQ_ROOT', __DIR__);
define('IS_ADMIN', true);
require __DIR__ . '/core/session.php';
if (!in_array($_SESSION['user']['role'] ?? '', ['admin', 'organisateur'], true)) {
    header('Location: index.php?page=login');
    exit;
}
require __DIR__ . '/modules/marketplace/app/bootstrap.php';
Router::dispatch('Back', 'dashboard');
