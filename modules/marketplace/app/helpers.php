<?php
declare(strict_types=1);

/** Échappe une valeur pour l'affichage HTML (protection XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Génère une URL du type index.php?c=annonce&a=edit&id=3 (dans l'espace courant : front ou back). */
function url(string $c, string $a = 'index', array $params = []): string
{
    return SELF . '?' . http_build_query(['c' => $c, 'a' => $a] + $params);
}

function asset(string $path): string
{
    return ASSETS_URL . '/' . ltrim($path, '/');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function money(float|string $amount): string
{
    return tq_is_front() ? tq_money((float) $amount) : number_format((float) $amount, 2, ',', ' ') . ' DT';
}

function date_fr(string $date): string
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d ? $d->format('d/m/Y') : $date;
}

/** Icône SVG du thème Rhombus. */
function icon(string $name, string $class = '', int $size = 24): string
{
    static $icons = null;
    $icons ??= require APP . '/config/icons.php';
    $path = $icons[$name] ?? '';
    return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" class="' . e($class)
        . '" fill="currentColor" aria-hidden="true" viewBox="0 0 24 24">' . $path . '</svg>';
}

/** Affiche le message d'erreur d'un champ (rempli côté serveur, ou côté JS si validation échoue). */
function field_error(array $errors, string $field): string
{
    return '<div class="field-error" data-error-for="' . e($field) . '">' . e($errors[$field] ?? '') . '</div>';
}
