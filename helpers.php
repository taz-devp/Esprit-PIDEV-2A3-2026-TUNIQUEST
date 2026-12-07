<?php

function isActive(string $page, string $currentPage): string
{
    return $page === $currentPage ? 'active' : '';
}

/** Comme isActive(), mais pour un menu parent (ex: Blog -> blog, single-blog). */
function isActiveAny(array $pages, string $currentPage): string
{
    return in_array($currentPage, $pages, true) ? 'active' : '';
}

function redirect(string $page): void
{
    // Accepte "page" ou "page&cle=valeur" (ex: payment&id=13) : seul le nom de page est encode.
    $query = '';
    if (($pos = strpos($page, '&')) !== false) {
        $query = substr($page, $pos);
        $page  = substr($page, 0, $pos);
    }
    header("Location: index.php?page=" . urlencode($page) . $query, true, 303);
    exit;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * URL d'un fichier statique de views/assets/ (relative a index.php, le point d'entree).
 * Ex: asset('front/css/style.css') -> views/assets/front/css/style.css
 */
function asset(string $path): string
{
    return 'views/assets/' . ltrim($path, '/');
}

/** Message flash (affiche une seule fois, apres une redirection). $type: success | error | info */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function pullFlash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/**
 * Icone SVG inline (jeu Material du template Rhombus : views/partials/icons.php).
 * Ex: icon('dashboard', 20, 'text-muted')
 */
function icon(string $name, int $size = 24, string $class = ''): string
{
    static $icons = null;
    if ($icons === null) {
        $icons = require __DIR__ . '/views/partials/icons.php';
    }
    if (!isset($icons[$name])) {
        return '';
    }
    [$viewBox, $inner] = $icons[$name];
    return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '"'
        . ' class="' . e($class) . '" fill="currentColor" aria-hidden="true" viewBox="' . $viewBox . '">'
        . $inner . '</svg>';
}

/** Initiale (majuscule) d'un nom, pour l'avatar du back-office. */
function initials(?string $name): string
{
    $name = trim((string)$name);
    return strtoupper(function_exists('mb_substr') ? mb_substr($name, 0, 1) : substr($name, 0, 1)) ?: 'U';
}


/* ---------- Securite : jeton CSRF pour les formulaires POST ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''));
}

/** Lit une date/heure saisie (datetime-local, "Y-m-d H:i", "Y-m-d"). Retourne null si invalide. */
function parseDateTimeInput(string $value): ?DateTimeImmutable
{
    $value = trim($value);
    foreach (['Y-m-d\TH:i', 'Y-m-d H:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i:s', '!Y-m-d'] as $format) {
        $d = DateTimeImmutable::createFromFormat($format, $value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($d && (!$errors || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
            return $d;
        }
    }
    return null;
}

function fmtDateTime(?string $value): string
{
    $t = $value ? strtotime($value) : false;
    return $t ? date('d/m/Y H:i', $t) : '-';
}

/** Classe CSS du badge de statut d'une reservation. */
function statusBadgeClass(string $status): string
{
    return match ($status) {
        'En attente de paiement' => 'badge-info',
        'En attente' => 'badge-warning',
        'Confirmée'  => 'badge-primary',
        default      => 'badge-secondary',   // Annulée, Refusée, Expirée
    };
}

/** Verification de Luhn (numero de carte bancaire). */
function luhnValid(string $number): bool
{
    $number = preg_replace('/\D/', '', $number);
    $len = strlen($number);
    if ($len < 13 || $len > 19) {
        return false;
    }
    $sum = 0;
    for ($i = 0; $i < $len; $i++) {
        $d = (int)$number[$len - 1 - $i];
        if ($i % 2 === 1) {
            $d *= 2;
            if ($d > 9) { $d -= 9; }
        }
        $sum += $d;
    }
    return $sum % 10 === 0;
}


/* ---------- Validation serveur (reutilisee par les controleurs) ---------- */
function validEmail(string $v): bool
{
    return mb_strlen($v) <= 150 && filter_var($v, FILTER_VALIDATE_EMAIL) !== false;
}

function validPersonName(string $v): bool
{
    return preg_match('/^[\p{L}][\p{L} .\'-]{1,149}$/u', trim($v)) === 1;
}

/** Telephone optionnel : vide ou 8 a 15 chiffres (espaces et + initial acceptes). */
function validPhone(string $v): bool
{
    return $v === '' || preg_match('/^\+?[0-9 ]{8,15}$/', $v) === 1;
}
