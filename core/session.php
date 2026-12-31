<?php
/**
 * Session UNIQUE : la connexion se fait dans index.php?page=login (module Utilisateurs / Réservation).
 * Ce fichier traduit cette connexion dans le format attendu par chaque module.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/booking.php';
require_once __DIR__ . '/images.php';
require_once __DIR__ . '/currency.php';
require_once __DIR__ . '/lang.php';
date_default_timezone_set('Africa/Tunis');
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}
// expiration après 30 minutes d'inactivité
if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 1800) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last_activity'] = time();

tq_lang_start();

function tq_sync_user(): void
{
    $row = null;
    if (!empty($_SESSION['user_id'])) {
        $pdo = tq_pdo();
        $st = $pdo->prepare('SELECT id, full_name, email, role, is_active FROM users WHERE id = ?');
        $st->execute([(int) $_SESSION['user_id']]);
        $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;
        if (!$row || !(int) $row['is_active']) {
            unset($_SESSION['user_id']);
            $row = null;
        }
    }
    if (!$row) {
        unset($_SESSION['user'], $_SESSION['username'], $_SESSION['role']);
        return;
    }
    $role = strtolower((string) $row['role']);
    $_SESSION['username'] = $row['full_name'];
    $_SESSION['role'] = $role === 'admin' ? 'admin' : 'user';
    $_SESSION['user'] = ['id' => (int) $row['id'], 'nom' => $row['full_name'], 'email' => $row['email'],
        'role' => in_array($role, ['admin', 'organisateur'], true) ? $role : 'participant'];
}
tq_sync_user();
tq_sync_tickets();
