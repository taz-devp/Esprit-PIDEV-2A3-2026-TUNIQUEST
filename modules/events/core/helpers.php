<?php
function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function redirect(string $c, string $a = 'index', array $params = []): void
{
    $q = http_build_query(array_merge(['c' => $c, 'a' => $a], $params));
    header("Location: events.php?$q");
    exit;
}

function flash(?string $type = null, ?string $msg = null)
{
    if ($type !== null) {
        $_SESSION['ev_flash'] = ['type' => $type, 'msg' => $msg];
        return null;
    }
    if (isset($_SESSION['ev_flash'])) {
        $f = $_SESSION['ev_flash'];
        unset($_SESSION['ev_flash']);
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
        'front/events'           => ['Événements',        'events'],
        'front/event_show'       => ['Détail événement',  'events'],
        'front/my_registrations' => ['Mes inscriptions',  'mine'],
        'front/ticket'           => ['Ma réservation',        'mine'],
        'auth/login'             => ['Connexion',         'login'],
        'auth/register'          => ['Inscription',       'register'],
        'back/dashboard'         => ['Tableau de bord',   'dashboard'],
        'back/events'            => ['Événements',        'events'],
        'back/event_form'        => ['Événement',         'events'],
        'back/categories'        => ['Tarifs',            'events'],
        'back/category_form'     => ['Catégorie',         'events'],
        'back/registrations'     => ['Inscrits',          'events'],
        'back/mail'              => ['Configuration e-mail', 'mail'],
    ];
    return $meta[$view] ?? ['Événements & Festivals', ''];
}

/**
 * Rend une vue de contenu dans le layout commun (même principe que Controller::render() de l'atelier).
 *  - vues "back/*"            -> views/layouts/back.php  (template Rhombus)
 *  - vues "front/*", "auth/*" -> views/layouts/front.php (template Montana)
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
    $layout = str_starts_with($view, 'back/') ? 'back' : 'front';
    require $__root . '/views/layouts/' . $layout . '.php';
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


/** Lien Google Maps vers le lieu d'un événement */
function mapsUrl(string $lieu): string
{
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($lieu);
}

/** Photo envoyée pour l'événement, sinon une image choisie d'après son titre */
function eventImage(int $id, string $titre = ''): string
{
    $root = TQ_ROOT . '/';
    $file = "public/images/events/$id.jpg";
    if (is_file($root . $file)) {
        return $file . '?v=' . filemtime($root . $file);
    }
    return tq_scene($titre, $id, 'concert');
}

/** Enregistre la photo du formulaire (convertie en .jpg nommé par l'id). Retourne une erreur ou null */
function saveEventImage(int $id): ?string
{
    $f = $_FILES['photo'] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $info = $f['error'] === UPLOAD_ERR_OK ? @getimagesize($f['tmp_name']) : false;
    if (!$info || $f['size'] > 2 * 1024 * 1024 || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
        return 'Photo refusée : JPG, PNG ou WEBP de 2 Mo maximum.';
    }
    $dir = TQ_ROOT . '/public/images/events';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    // le navigateur reconnaît le vrai format d'après le contenu
    return move_uploaded_file($f['tmp_name'], "$dir/$id.jpg") ? null : "La photo n'a pas pu être enregistrée.";
}
