<?php

function isActive(string $page, string $currentPage): string
{
    return $page === $currentPage ? 'active' : '';
}


function isActiveAny(array $pages, string $currentPage): string
{
    return in_array($currentPage, $pages, true) ? 'active' : '';
}

function redirect(string $page): void
{
   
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


function asset(string $path): string
{
    return 'views/assets/' . ltrim($path, '/');
}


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


/* ---------- Envoi des codes secrets (2FA, reinitialisation) ---------- */
function sendSecretMail(string $to, string $subject, string $body): bool
{
    return Mailer::send($to, $subject, $body);   // voir config/mail.php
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

/**
 * Tri d'une liste d'apres ?sort=cle&dir=asc|desc.
 * $columns : cle acceptee dans l'URL => colonne du tableau (liste blanche). Sans ?sort, l'ordre d'origine est garde.
 */
function sortRows(array $rows, array $columns): array {
    $column = $columns[(string)($_GET['sort'] ?? '')] ?? null;
    if ($column === null) {
        return $rows;
    }
    $sign = ($_GET['dir'] ?? '') === 'desc' ? -1 : 1;
    usort($rows, fn(array $a, array $b): int => $sign * strnatcasecmp((string)($a[$column] ?? ''), (string)($b[$column] ?? '')));
    return $rows;
}

/** En-tete de colonne cliquable : un 2e clic inverse l'ordre. Les autres parametres de l'URL sont gardes. */
function sortLink(string $key, string $label): string {
    $active = ($_GET['sort'] ?? '') === $key;
    $dir = $active && ($_GET['dir'] ?? '') !== 'desc' ? 'desc' : 'asc';
    $query = http_build_query(array_merge($_GET, ['sort' => $key, 'dir' => $dir]));
    $arrow = $active ? (($_GET['dir'] ?? '') === 'desc' ? ' &#9660;' : ' &#9650;') : ' &#8597;';
    return '<a href="index.php?' . e($query) . '" style="color:inherit;white-space:nowrap;">' . e($label) . $arrow . '</a>';
}

/** Lien d'export PDF qui garde le filtre et le tri en cours. */
function pdfUrl(string $page): string {
    return 'index.php?' . http_build_query(array_merge($_GET, ['page' => $page]));
}


/** Devise choisie par le visiteur (cookie), limitee a celles de config/currency.php. */
function currency(): array
{
    $all = require __DIR__ . '/config/currency.php';
    $code = is_string($_COOKIE['currency'] ?? null) && isset($all[$_COOKIE['currency']]) ? $_COOKIE['currency'] : 'TND';
    return ['code' => $code] + $all[$code];
}

/** Affiche un montant (enregistre en TND) dans la devise choisie. Le paiement reste en TND. */
function money(float $tnd): string
{
    $c = currency();
    return number_format($tnd / $c['rate'], 2, '.', ' ') . ' ' . $c['label'];
}


/** Photo choisie sur le PC : verifiee puis copiee dans uploads/. Retourne [erreur|null, chemin|'']. */
function uploadedImage(string $field = 'image_file'): array
{
    $f = $_FILES[$field] ?? null;
    if (!$f || !is_int($f['error']) || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, ''];
    }
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2 * 1024 * 1024) {
        return ["Photo trop lourde ou envoi échoué (2 Mo maximum).", ''];
    }
    // Le type est lu dans le contenu du fichier, jamais dans le nom envoye par le navigateur.
    $info = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
    if ($ext === null) {
        return ["Le fichier doit être une photo JPG, PNG ou WEBP.", ''];
    }
    $path = 'uploads/' . bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/' . $path)) {
        return ["Impossible d'enregistrer la photo (dossier uploads).", ''];
    }
    return [null, $path];
}

/** Vrai pour un chemin produit par uploadedImage(). */
function isUploadedPath(string $v): bool
{
    return (bool)preg_match('#^uploads/[a-f0-9]{24}\.(jpg|png|webp)$#', $v);
}
