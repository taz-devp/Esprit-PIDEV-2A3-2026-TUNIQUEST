<?php
function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function redirect(string $c, string $a = 'index', array $params = []): void
{
    $q = http_build_query(array_merge(['c' => $c, 'a' => $a], $params));
    header('Location: ' . basename($_SERVER['SCRIPT_NAME']) . "?$q");
    exit;
}

function flash(?string $type = null, ?string $msg = null)
{
    if ($type !== null) {
        $_SESSION['travel_flash'] = ['type' => $type, 'msg' => $msg];
        return null;
    }
    if (isset($_SESSION['travel_flash'])) {
        $f = $_SESSION['travel_flash'];
        unset($_SESSION['travel_flash']);
        return $f;
    }
    return null;
}

/** Classe Bootstrap d'une alerte flash (front) */
function flashClass(string $type): string
{
    return $type === 'success' ? 'alert-success' : 'alert-danger';
}

/**
 * Assets du template Rhombus (back office).
 * Après "pnpm build" dans rhombus/, Vite écrit des fichiers hashés dans public/back/assets/.
 * On lit public/back/signin.html pour retrouver leurs noms : rien à modifier à la main.
 * Retourne ['css' => [...], 'js' => [...], 'built' => bool]
 */
function backAssets(): array
{
    $file = TQ_ROOT . '/public/back/signin.html';
    $out = ['css' => [], 'js' => [], 'built' => false];
    if (!is_file($file)) {
        return $out;
    }
    $html = (string) file_get_contents($file);
    preg_match_all('/<link\b[^>]*\bhref="([^"]+\.css)"/i', $html, $css);
    preg_match_all('/<script\b[^>]*\bsrc="([^"]+\.js)"/i', $html, $js);
    $fix = fn(string $u) => 'public/back/' . ltrim($u, './');
    $out['css'] = array_map($fix, $css[1]);
    $out['js']  = array_map($fix, $js[1]);
    $out['built'] = $out['css'] !== [];
    return $out;
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function requireLogin(): void
{
    if (!currentUser()) {
        header('Location: index.php?page=login');
        exit;
    }
}

/** Back Office Destinations et Planification : administrateur seulement */
function requireAdmin(): void
{
    requireLogin();
    if (currentUser()['role'] !== 'admin') {
        http_response_code(403);
        exit('Accès réservé à l’administrateur.');
    }
}

function requirePost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Méthode non autorisée');
    }
    csrf_verify();
}

/** Protection CSRF : un jeton secret par session, vérifié sur chaque POST */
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

function csrf_verify(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(419);
        exit('Session expirée ou requête invalide. Retournez en arrière et rechargez la page.');
    }
}

/** Affichage d'un prix : 50,00 DT ou Gratuit */
function money($v): string
{
    $v = (float) $v;
    if ($v <= 0) {
        return 'Gratuit';
    }
    return tq_is_front() ? tq_money($v) : number_format($v, 2, ',', ' ') . ' DT';
}

function formatDate(string $d): string
{
    return date('d/m/Y H:i', strtotime($d));
}

/* ---------- Aides d'affichage du back office (classes Hummingbird / Tailwind du template Rhombus) ---------- */

/** Classes d'un bouton : $variant = primary | outline | danger */
function bkBtn(string $variant = 'primary', bool $small = false): string
{
    $base = match ($variant) {
        'outline' => 'btn btn-outline-neutral',
        'danger'  => 'btn btn-secondary',
        default   => 'btn btn-primary',
    };
    return $small ? $base . ' min-w-0! px-3 text-xs [--btn-height:2rem]' : $base;
}

/** Pastille de statut : $cls = confirmee | en_attente | wait | muted */
function bkBadge(string $cls): string
{
    $color = match ($cls) {
        'confirmee'            => 'bg-info-lighter text-info-darker',
        'wait', 'en_attente'   => 'bg-warning-lighter text-warning-darker',
        default                => 'bg-muted text-muted',
    };
    return 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ' . $color;
}


/** Rend une vue dans le layout front (Montana) ou back (Rhombus) */
function render(string $view, array $data = []): void
{
    $titles = [
        'front/destinations' => ['Destinations', 'destinations'], 'front/destination' => ['Destination', 'destinations'],
        'front/planner' => ['Itinéraires', 'planner'], 'front/planner_show' => ['Carnet de voyage', 'planner'], 'front/planner_prefs' => ['Préférences', 'prefs'],
        'back/destinations' => ['Destinations', 'destinations'], 'back/destination_form' => ['Destination', 'destinations'],
        'back/points' => ['Points d’intérêt', 'points'], 'back/point_form' => ['Point d’intérêt', 'points'],
        'back/planner' => ['Itinéraires', 'planner'], 'back/planner_form' => ['Itinéraire', 'planner'],
        'back/preferences' => ['Préférences', 'prefs'], 'back/preference_form' => ['Profil de préférence', 'prefs'],
    ];
    [$pageTitle, $currentPage] = $titles[$view] ?? ['TuniQuest', ''];
    $extraScripts = '';
    extract($data);
    $root = dirname(__DIR__);
    ob_start();
    require "$root/views/$view.php";
    $content = ob_get_clean();
    $user = currentUser();
    $flash = flash();
    require "$root/views/layouts/" . (str_starts_with($view, 'back/') ? 'back' : 'front') . '.php';
}
