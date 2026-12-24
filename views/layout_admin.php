<?php
/**
 * views/layout_admin.php
 * BACKOFFICE layout = template "Rhombus" (Hummingbird + Tailwind, ThemeWagon, licence MIT).
 * Remplace la version du workshop (Annexe B). Les mêmes variables sont attendues :
 *   $title (string), $content (string), $activePage (string), $user (UserModel)
 * Les assets sont dans assets/rhombus/ (admin.css, admin.js) : fichiers locaux uniquement,
 * donc compatibles avec la CSP "default-src 'self'". Aucun script inline.
 *
 * >>> A l'intégration : ajouter ici les liens de la sidebar des autres modules ($navItems).
 */
$activePage = $activePage ?? 'dashboard';
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$username = (isset($user) && $user && method_exists($user, 'getUsername')) ? (string) $user->getUsername() : 'Admin';
$initial  = strtoupper(mb_substr($username !== '' ? $username : 'A', 0, 1, 'UTF-8'));

// Icônes Material (SVG inline : autorisé par la CSP, pas de requête externe)
if (!function_exists('rb_icon')) {
    function rb_icon(string $name, string $class = '', int $size = 22): string
    {
        static $paths = [
            'dashboard' => 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z',
            'stars'     => 'M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zm4.24 16L12 15.45 7.77 18l1.12-4.81-3.73-3.23 4.92-.42L12 5l1.92 4.53 4.92.42-3.73 3.23L16.23 18z',
            'chart'     => 'M5 9.2h3V19H5V9.2zM10.6 5h2.8v14h-2.8V5zm5.6 8H19v6h-2.8v-6z',
            'flag'      => 'M14.4 6 14 4H5v17h2v-7h5.6l.4 2h7V6z',
            'back'      => 'M20 11H7.83l5.59-5.59L12 4l-8 8 8 8 1.41-1.41L7.83 13H20v-2z',
            'menu'      => 'M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z',
            'down'      => 'm7 10 5 5 5-5z',
        ];
        $d = $paths[$name] ?? '';
        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" class="' . $class
            . '" fill="currentColor" aria-hidden="true" viewBox="0 0 24 24"><path d="' . $d . '"/></svg>';
    }
}

// key, lien, libellé, icône
$navItems = [
    ['dashboard', 'index.php?action=admin',         'Dashboard',      'dashboard'],
    // >>> Module Review (Membre 4)
    ['reviews',   'index.php?action=admin_reviews', 'Reviews',        'stars'],
    ['reports',   'index.php?action=admin_reports', 'Review reports', 'flag'],
    ['stats',     'index.php?action=admin_stats',   'Statistics',     'chart'],
    // <<< Module Review
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($title ?? 'Admin Panel') ?></title>
    <link rel="icon" type="image/svg+xml" href="assets/rhombus/images/Logo.svg">
    <link rel="stylesheet" href="assets/rhombus/admin.css">
    <link rel="stylesheet" href="assets/rhombus/bo-compat.css">
</head>
<body class="bg-subtle">
<div class="lg:grid lg:grid-cols-[var(--sidebar-width)_1fr]">

    <!-- ============ SIDEBAR (Rhombus) ============ -->
    <aside class="offcanvas-lg offcanvas-start w-(--sidebar-width) border-default bg-default lg:sticky lg:top-0 lg:h-dvh lg:border-e"
           tabindex="-1" id="sidebar" aria-label="Main navigation">
        <div class="flex h-full flex-col">
            <div class="flex h-(--topbar-height) shrink-0 items-center gap-3 ps-6">
                <button type="button" class="btn btn-icon size-auto p-0 text-muted lg:hidden"
                        data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Close navigation">
                    <?= rb_icon('menu') ?>
                </button>
                <a href="index.php?action=admin" class="flex items-center gap-1.5 text-[1.3125rem] leading-none font-bold text-default no-underline">
                    <img src="assets/rhombus/images/Logo.svg" width="24" height="24" alt="">
                    TuniQuest Admin
                </a>
            </div>

            <nav class="grow overflow-y-auto px-3 pt-3">
                <div class="list-group gap-0">
                    <?php foreach ($navItems as [$key, $href, $label, $icon]): $isActive = ($activePage === $key); ?>
                        <a href="<?= $e($href) ?>"
                           class="list-group-item list-group-item-action flex h-13 items-center gap-2.5 rounded-[10px] border-0 ps-[15px] pe-3 <?= $isActive ? 'active' : '' ?>"
                           <?= $isActive ? 'aria-current="page"' : '' ?>>
                            <?= rb_icon($icon, $isActive ? 'text-primary' : 'text-muted') ?>
                            <span class="grow"><?= $e($label) ?></span>
                        </a>
                    <?php endforeach; ?>

                    <a href="index.php?action=dashboard"
                       class="list-group-item list-group-item-action flex h-13 items-center gap-2.5 rounded-[10px] border-0 ps-[15px] pe-3">
                        <?= rb_icon('back', 'text-muted') ?>
                        <span class="grow">Back to frontoffice</span>
                    </a>
                </div>
            </nav>

            <div class="px-6 pt-6 pb-5">
                <p class="mb-0.5 text-base text-default"><?= $e($username) ?></p>
                <p class="mb-3 text-xs tracking-wide text-primary uppercase">Administrator</p>
                <a href="index.php?action=logout" class="link link-primary underline underline-offset-2">Log out</a>
            </div>
        </div>
    </aside>

    <!-- ============ MAIN ============ -->
    <div class="flex min-h-dvh min-w-0 flex-col">
        <header class="sticky top-0 z-10 flex h-(--topbar-height) items-center gap-4 border-b border-default bg-default px-4 sm:px-6 lg:px-8">
            <button type="button" class="btn btn-icon size-auto p-0 text-muted lg:hidden"
                    data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Open navigation">
                <?= rb_icon('menu') ?>
            </button>

            <h1 class="mb-0 truncate text-lg font-semibold text-default"><?= $e($title ?? 'Admin Panel') ?></h1>

            <div class="ms-auto flex items-center gap-4 lg:-me-2">
                <span class="hidden rounded-full bg-secondary-lighter px-3 py-1 text-xs font-semibold tracking-wide text-secondary-darker sm:inline-block">BACKOFFICE</span>

                <div class="dropdown ms-2.5">
                    <button type="button" class="flex items-center gap-2 text-start" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="flex size-8 items-center justify-center rounded-full bg-primary text-sm font-semibold text-white"><?= $e($initial) ?></span>
                        <span class="hidden leading-tight sm:block">
                            <span class="block text-sm text-default"><?= $e($username) ?></span>
                            <span class="block text-xs text-muted">Administrator</span>
                        </span>
                        <?= rb_icon('down', 'hidden text-muted sm:block', 20) ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end">
                        <a class="dropdown-item" href="index.php?action=dashboard">Back to frontoffice</a>
                        <hr class="dropdown-divider">
                        <a class="dropdown-item" href="index.php?action=logout">Log out</a>
                    </div>
                </div>
            </div>
        </header>

        <main class="grow p-4 sm:p-6 lg:p-8">
            <div class="rb-compat">
                <?= $content ?>
            </div>
        </main>

        <footer class="mt-auto flex flex-col items-center justify-between gap-2 px-4 pb-6 text-muted sm:flex-row sm:px-6 lg:px-8">
            <p class="mb-0">TuniQuest &middot; Back Office</p>
            <p class="mb-0">Template: Rhombus by <a href="https://themewagon.com" target="_blank" rel="noopener" class="link link-primary link-hover font-medium">ThemeWagon</a> (MIT)</p>
        </footer>
    </div>
</div>
<script src="assets/rhombus/admin.js"></script>
</body>
</html>
