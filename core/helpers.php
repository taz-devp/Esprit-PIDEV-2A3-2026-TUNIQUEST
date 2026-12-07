<?php
function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function redirect(string $c, string $a = 'index', array $params = []): void
{
    $q = http_build_query(array_merge(['c' => $c, 'a' => $a], $params));
    header("Location: index.php?$q");
    exit;
}

function flash(?string $type = null, ?string $msg = null)
{
    if ($type !== null) {
        $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
        return null;
    }
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/**
 * Titre de page + clé de menu actif pour chaque vue.
 * Une vue peut les redéfinir en posant $pageTitle / $currentPage (ex. event_show).
 */
function pageMeta(string $view): array
{
    static $meta = [
        'front/events'           => ['Événements',             'events'],
        'front/event_show'       => ['Détail événement',       'events'],
        'front/my_registrations' => ['Mes inscriptions',       'mine'],
        'front/ticket'           => ['Mon billet',             'mine'],
        'front/planner'          => ['Planificateur IA — Itinéraires', 'trips'],
        'front/planner_prefs'    => ['Planificateur IA — Préférences', 'prefs'],
        'front/profile'          => ['Profil & Identité Pro',  'profile'],
        'front/security'         => ['Sécurité & 2FA',         'security'],
        'front/history'          => ['Mon Historique',         'history'],
        'auth/login'             => ['Connexion',              'login'],
        'auth/register'          => ['Inscription',            'register'],
        'auth/reset_password'    => ['Mot de passe oublié',    'reset'],
        'back/dashboard'         => ['Tableau de bord',        'dashboard'],
        'back/events'            => ['Événements',             'events'],
        'back/event_form'        => ['Événement',              'events'],
        'back/categories'        => ['Tarifs',                 'events'],
        'back/category_form'     => ['Catégorie',              'events'],
        'back/registrations'     => ['Inscrits',               'events'],
        'back/planner'           => ['Planification IA',       'planner'],
        'back/planner_form'      => ['Itinéraire IA',          'planner'],
        'back/preferences'       => ['Préférences IA',         'preferences'],
        'back/preference_form'   => ['Profil de préférence',   'preferences'],
        'back/users'             => ['Utilisateurs',           'users'],
    ];
    return $meta[$view] ?? ['Événements & Festivals', ''];
}

/**
 * Rend une vue de contenu dans le layout commun (même principe que Controller::render() de l'atelier).
 *  - vues "back/*"                      -> views/layouts/back.php  (template Rhombus)
 *  - vues "auth/*"                      -> views/layouts/auth.php  (coque TUNIQUEST, page centrée)
 *  - vues listées dans appViews()       -> views/layouts/app.php   (coque TUNIQUEST : sidebar + topbar)
 *  - autres vues "front/*"              -> views/layouts/front.php (template Montana)
 * Le layout reçoit : $content, $pageTitle, $currentPage, $user, $flash
 */
function render(string $view, array $data = []): void
{
    extract($data);
    $__root = dirname(__DIR__);
    [$pageTitle, $currentPage] = pageMeta($view);

    ob_start();
    require $__root . '/views/' . $view . '.php';   // la vue peut redéfinir $pageTitle / $currentPage
    $content = ob_get_clean();

    $user  = currentUser();
    $flash = flash();
    $layout = layoutFor($view);
    require $__root . '/views/layouts/' . $layout . '.php';
}

/** Vues du front rendues dans la coque TUNIQUEST (sidebar + topbar) */
function appViews(): array
{
    return [
        'front/profile',
        'front/security',
        'front/history',
        'front/my_registrations',
        'front/planner',
        'front/planner_prefs',
    ];
}

/** Nom du layout (views/layouts/<nom>.php) utilisé pour une vue */
function layoutFor(string $view): string
{
    if (str_starts_with($view, 'back/')) {
        return 'back';
    }
    if (str_starts_with($view, 'auth/')) {
        return 'auth';
    }
    return in_array($view, appViews(), true) ? 'app' : 'front';
}

/** Icône SVG (Material) de la coque TUNIQUEST */
function tqIcon(string $name, int $size = 24): string
{
    static $paths = [
        'dashboard' => 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z',
        'profile'   => 'M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z',
        'lock'      => 'M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z',
        'history'   => 'M17 10H7v2h10v-2zm2-7h-1V1h-2v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19a2 2 0 0 0 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11zm-5-5H7v2h7v-2z',
        'ticket'    => 'M22 10V6c0-1.1-.9-2-2-2H4c-1.1 0-1.99.9-1.99 2v4c1.1 0 1.99.9 1.99 2s-.89 2-2 2v4c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2v-4c-1.1 0-2-.9-2-2s.9-2 2-2zm-9 7.5h-2v-2h2v2zm0-4.5h-2v-2h2v2zm0-4.5h-2v-2h2v2z',
        'users'     => 'M12 7V3H2v18h20V7H12zM6 19H4v-2h2v2zm0-4H4v-2h2v2zm0-4H4V9h2v2zm0-4H4V5h2v2zm4 12H8v-2h2v2zm0-4H8v-2h2v2zm0-4H8V9h2v2zm0-4H8V5h2v2zm10 12h-8v-2h2v-2h-2v-2h2v-2h-2V9h8v10zm-2-8h-2v2h2v-2zm0 4h-2v2h2v-2z',
        'planner'   => 'M19 3h-4.18C14.4 1.84 13.3 1 12 1c-1.3 0-2.4.84-2.82 2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 0c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zm2 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z',
        'trips'     => 'M2.01 21 23 12 2.01 3 2 10l15 2-15 2z',
        'prefs'     => 'm12 21.35-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z',
        'destination' => 'M21 5v6.5H9.33V5H21zm-6.33 14v-6.5H9.33V19h5.34zm1-6.5V19H21v-6.5h-5.33zM8.33 19V5H3v14h5.33z',
        'market'    => 'M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1.41 16.09V20h-2.67v-1.93c-1.71-.36-3.16-1.46-3.27-3.4h1.96c.1 1.05.82 1.87 2.65 1.87 1.96 0 2.4-.98 2.4-1.59 0-.83-.44-1.61-2.67-2.14-2.48-.6-4.18-1.62-4.18-3.67 0-1.72 1.39-2.84 3.11-3.21V4h2.67v1.95c1.86.45 2.79 1.86 2.85 3.39H14.3c-.05-1.11-.64-1.87-2.22-1.87-1.5 0-2.4.68-2.4 1.64 0 .84.65 1.39 2.67 1.91s4.18 1.39 4.18 3.91c-.01 1.83-1.38 2.83-3.12 3.16z',
        'reviews'   => 'M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zm4.24 16L12 15.45 7.77 18l1.12-4.81-3.73-3.23 4.92-.42L12 5l1.92 4.53 4.92.42-3.73 3.23L16.23 18z',
        'menu'      => 'M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z',
    ];
    $d = $paths[$name] ?? $paths['dashboard'];
    return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size
        . '" fill="currentColor" aria-hidden="true" viewBox="0 0 24 24"><path d="' . $d . '"/></svg>';
}

/** Lien du menu latéral TUNIQUEST ("active" quand la page courante correspond) */
function tqNavItem(string $key, string $label, string $href, string $icon, string $currentPage): void
{
    $active = $key === $currentPage;
    echo '<a href="' . e($href) . '" class="' . ($active ? 'active' : '') . '"' . ($active ? ' aria-current="page"' : '') . '>'
        . tqIcon($icon) . '<span>' . e($label) . '</span></a>' . "\n";
}

/** Initiales (2 lettres max) pour l'avatar : "ayoub aroua" -> "AA" */
function tqInitials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $out .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $out !== '' ? $out : '?';
}

/** Classe d'une alerte flash (coque TUNIQUEST) */
function tqFlashClass(string $type): string
{
    return $type === 'success' ? 'success' : 'error';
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
    $file = dirname(__DIR__) . '/public/back/signin.html';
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
        flash('error', 'Veuillez vous connecter.');
        redirect('auth', 'login');
    }
}

function requireBackOffice(): void
{
    requireLogin();
    if (!in_array(currentUser()['role'], ['admin', 'organisateur'], true)) {
        flash('error', 'Accès réservé aux organisateurs et administrateurs.');
        redirect('event');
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
    return $v <= 0 ? 'Gratuit' : number_format($v, 2, ',', ' ') . ' DT';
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

