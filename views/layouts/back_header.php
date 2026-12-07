<?php
/*
 * Layout back-office (style Rhombus) : sidebar + topbar + zone de contenu.
 *
 * Variables attendues avant le require :
 *   $pageTitle     (obligatoire) titre de l'onglet et du <h1>
 *   $pageSubtitle  (optionnel)   phrase sous le titre
 *   $active        'dashboard' | 'destinations' | 'points' | 'utilisateurs'
 *   $pageAction    (optionnel)   ['label' => '+ Ajouter', 'href' => '...'] bouton à droite du titre
 *   $pageHeading   (optionnel)   texte du <h1> s'il doit différer de $pageTitle
 *   $pageScript    (optionnel)   fichier JS de assets/js/ chargé par back_footer.php
 */
$active = $active ?? '';
$pageSubtitle = $pageSubtitle ?? '';
$pageHeading = $pageHeading ?? $pageTitle;

$userNom  = $_SESSION['utilisateur']['nom'] ?? 'Admin';
$userRole = $_SESSION['utilisateur']['role'] ?? 'admin';
$userInit = function_exists('mb_substr') ? mb_strtoupper(mb_substr($userNom, 0, 1)) : strtoupper(substr($userNom, 0, 1));

// Icônes Material (celles du template Rhombus)
if (!function_exists('bo_icon')) {
    function bo_icon(string $name, int $size = 22): string
    {
        static $paths = [
            'dashboard' => 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z',
            'business'  => 'M12 7V3H2v18h20V7H12zM6 19H4v-2h2v2zm0-4H4v-2h2v2zm0-4H4V9h2v2zm0-4H4V5h2v2zm4 12H8v-2h2v2zm0-4H8v-2h2v2zm0-4H8V9h2v2zm0-4H8V5h2v2zm10 12h-8v-2h2v-2h-2v-2h2v-2h-2V9h8v10zm-2-8h-2v2h2v-2zm0 4h-2v2h2v-2z',
            'points'    => 'M19 3h-4.18C14.4 1.84 13.3 1 12 1c-1.3 0-2.4.84-2.82 2H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 0c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zm2 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z',
            'users'     => 'M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z',
            'front'     => 'M21 5v6.5H9.33V5H21zm-6.33 14v-6.5H9.33V19h5.34zm1-6.5V19H21v-6.5h-5.33zM8.33 19V5H3v14h5.33z',
            'menu'      => 'M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z',
            'star'      => 'M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zm4.24 16L12 15.45 7.77 18l1.12-4.81-3.73-3.23 4.92-.42L12 5l1.92 4.53 4.92.42-3.73 3.23L16.23 18z',
            'money'     => 'M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z',
        ];
        $d = $paths[$name] ?? $paths['dashboard'];
        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size
             . '" fill="currentColor" aria-hidden="true" viewBox="0 0 24 24"><path d="' . $d . '"/></svg>';
    }
}

$nav = [
    'dashboard'    => ['Dashboard',        'admin',              'dashboard'],
    'destinations' => ['Destinations',     'admin_destinations', 'business'],
    'points'       => ["Points d'intérêt", 'admin_points',       'points'],
    'utilisateurs' => ['Utilisateurs',     'admin_utilisateurs', 'users'],
    'front'        => ['Front Office',     'home',               'front'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - TuniQuest</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/back/assets/main-D5ZJjTKu.css">
    <script defer src="<?= BASE_URL ?>assets/back/assets/main-yyuNVI5H.js"></script>
    <style>
        :root { --sidebar-width: 15.625rem; --topbar-height: 4.5rem; }

        /* ----- Structure ----- */
        .bo-shell   { display: flex; min-height: 100vh; background: var(--background-color-subtle, #f9f9f9); }
        .bo-main    { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .bo-content { flex: 1; padding: 2rem; }
        .bo-footer  { padding: 1.25rem 2rem; font-size: .875rem; color: var(--text-color-muted, #898989); }

        /* ----- Sidebar ----- */
        .bo-sidebar { width: var(--sidebar-width); flex-shrink: 0; position: sticky; top: 0; height: 100vh;
                      display: flex; flex-direction: column;
                      background: var(--background-color-default, #fff);
                      border-right: 1px solid var(--border-color-default, #dcdcdc); }
        .bo-brand   { height: var(--topbar-height); display: flex; align-items: center; gap: .45rem; padding: 0 1.5rem;
                      font-size: 1.3125rem; font-weight: 700; line-height: 1; text-decoration: none;
                      color: var(--text-color-default, #202020); }
        .bo-nav     { flex: 1; overflow-y: auto; padding: .75rem; }
        .bo-link    { display: flex; align-items: center; gap: .65rem; height: 3.25rem; padding: 0 .95rem; margin-bottom: 2px;
                      border-radius: 10px; text-decoration: none; color: var(--text-color-default, #202020); }
        .bo-link svg { color: var(--text-color-muted, #898989); flex-shrink: 0; }
        .bo-link:hover { background: var(--background-color-muted, #f3f3f3); }
        .bo-link.is-active { background: var(--color-primary-lighter, #ddf5f3); color: var(--color-primary-dark, #0e918b); font-weight: 600; }
        .bo-link.is-active svg { color: var(--color-primary, #16b8b0); }
        .bo-sep     { height: 1px; margin: .75rem .5rem; background: var(--border-color-default, #dcdcdc); opacity: .6; }

        /* ----- Topbar ----- */
        .bo-topbar  { position: sticky; top: 0; z-index: 10; height: var(--topbar-height); display: flex; align-items: center; gap: 1rem;
                      padding: 0 2rem; background: var(--background-color-default, #fff);
                      border-bottom: 1px solid var(--border-color-default, #dcdcdc); }
        .bo-burger  { display: none; background: none; border: 0; padding: 0; cursor: pointer; color: var(--text-color-muted, #898989); }
        .bo-user    { margin-left: auto; position: relative; }
        .bo-user summary { list-style: none; display: flex; align-items: center; gap: .6rem; cursor: pointer; }
        .bo-user summary::-webkit-details-marker { display: none; }
        .bo-avatar  { width: 2rem; height: 2rem; border-radius: 50%; display: grid; place-items: center; font-weight: 700; font-size: .875rem;
                      background: var(--color-primary, #16b8b0); color: #fff; }
        .bo-user-name { line-height: 1.2; text-align: left; }
        .bo-user-name b { display: block; font-size: .875rem; font-weight: 500; color: var(--text-color-default, #202020); }
        .bo-user-name span { display: block; font-size: .75rem; color: var(--text-color-muted, #898989); }
        .bo-menu    { position: absolute; right: 0; top: calc(100% + .6rem); min-width: 11rem; padding: .35rem;
                      background: var(--background-color-default, #fff); border: 1px solid var(--border-color-default, #dcdcdc);
                      border-radius: 8px; box-shadow: 0 6px 20px rgb(0 0 0 / .08); }
        .bo-menu a  { display: block; padding: .55rem .75rem; border-radius: 6px; text-decoration: none; color: var(--text-color-default, #202020); }
        .bo-menu a:hover { background: var(--background-color-muted, #f3f3f3); }
        .bo-overlay { display: none; }

        /* ----- Titre de page ----- */
        .bo-title   { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; margin-bottom: 1.75rem; }
        .bo-title h1 { margin: 0 0 .5rem; font-size: 2.25rem; line-height: 1.2; font-weight: 700; color: var(--text-color-default, #202020); }
        .bo-title p  { margin: 0; color: var(--text-color-muted, #898989); }

        /* ----- Utilitaires de grille (réutilisables dans toutes les pages) ----- */
        .bo-grid     { display: grid; gap: 1rem; margin-bottom: 1rem; }
        .bo-grid-4   { grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); }
        .bo-grid-3   { grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); }
        .bo-grid-2-1 { grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }
        @media (min-width: 1100px) { .bo-grid-2-1 { grid-template-columns: 2fr 1fr; } }

        /* ----- Tableaux ----- */
        .bo-table    { width: 100%; border-collapse: collapse; white-space: nowrap; }
        .bo-table th { text-align: left; padding: .7rem .75rem; font-weight: 600; font-size: .875rem; color: var(--text-color-muted, #898989);
                       border-bottom: 1px solid var(--border-color-default, #dcdcdc); }
        .bo-table td { padding: .8rem .75rem; border-bottom: 1px solid var(--border-color-subtle, #ececec); }
        .bo-table tbody tr:nth-child(odd) { background: var(--background-color-subtle, #f9f9f9); }
        .bo-badge    { display: inline-block; padding: .15rem .65rem; border-radius: 999px; font-size: .8125rem; font-weight: 600;
                       background: var(--color-primary-lighter, #ddf5f3); color: var(--color-primary-dark, #0e918b); }

        /* ----- Champs de formulaire (form-control-bordered absent du CSS compilé) ----- */
        .form-control-bordered { border: 1px solid var(--border-color-default, #dcdcdc); border-radius: .5rem; padding: .6rem .75rem;
                                 background: var(--background-color-default, #fff); }
        .form-control-bordered:focus { outline: 2px solid var(--color-primary-lighter, #ddf5f3); border-color: var(--color-primary, #16b8b0); }
        .bo-alert-danger { margin-bottom: 1.25rem; padding: .85rem 1rem; border-radius: 8px; background: #feeeed; color: #8f3a35; border: 1px solid #ffb1b7; }

        /* ----- Mobile ----- */
        @media (max-width: 1023px) {
            .bo-sidebar { position: fixed; z-index: 40; left: 0; top: 0; transform: translateX(-100%); transition: transform .2s ease; }
            .bo-open .bo-sidebar { transform: none; }
            .bo-open .bo-overlay { display: block; position: fixed; inset: 0; z-index: 30; background: rgb(0 0 0 / .35); }
            .bo-burger  { display: flex; }
            .bo-topbar, .bo-content, .bo-footer { padding-left: 1rem; padding-right: 1rem; }
            .bo-user-name { display: none; }
        }
    </style>
</head>
<body>
<div class="bo-shell" id="boShell">

    <aside class="bo-sidebar" id="boSidebar" aria-label="Navigation principale">
        <a href="<?= BASE_URL ?>index.php?action=admin" class="bo-brand">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <rect x="11.5" y="0.893372" width="15" height="15" transform="rotate(45 11.5 0.893372)" fill="white" stroke="#202020" stroke-linejoin="round"/>
                <rect x="11.5" y="10.0147" width="8" height="8" transform="rotate(45 11.5 10.0147)" fill="#202020" stroke="#202020" stroke-linejoin="round"/>
                <rect x="11.5" y="7.25739" width="6" height="6" transform="rotate(45 11.5 7.25739)" fill="#A0A0A0" stroke="#202020" stroke-linejoin="round"/>
            </svg>
            TuniQuest
        </a>
        <nav class="bo-nav">
            <?php foreach ($nav as $navKey => [$navLabel, $navAction, $navIcon]): ?>
                <?php if ($navKey === 'front'): ?><div class="bo-sep"></div><?php endif; ?>
                <a href="<?= BASE_URL ?>index.php?action=<?= $navAction ?>"
                   class="bo-link<?= $active === $navKey ? ' is-active' : '' ?>"
                   <?= $active === $navKey ? 'aria-current="page"' : '' ?>>
                    <?= bo_icon($navIcon) ?><span><?= htmlspecialchars($navLabel) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </aside>
    <div class="bo-overlay" id="boOverlay"></div>

    <div class="bo-main">
        <header class="bo-topbar">
            <button type="button" class="bo-burger" id="boBurger" aria-label="Ouvrir le menu"><?= bo_icon('menu', 26) ?></button>

            <details class="bo-user">
                <summary>
                    <span class="bo-avatar"><?= htmlspecialchars($userInit) ?></span>
                    <span class="bo-user-name"><b><?= htmlspecialchars($userNom) ?></b><span><?= htmlspecialchars($userRole) ?></span></span>
                </summary>
                <div class="bo-menu">
                    <a href="<?= BASE_URL ?>index.php?action=home">Voir le site</a>
                    <a href="<?= BASE_URL ?>index.php?action=logout">Se déconnecter</a>
                </div>
            </details>
        </header>

        <main class="bo-content">
            <?php require __DIR__ . '/flash.php'; ?>

            <div class="bo-title">
                <div>
                    <h1><?= htmlspecialchars($pageHeading) ?></h1>
                    <?php if ($pageSubtitle !== ''): ?><p><?= htmlspecialchars($pageSubtitle) ?></p><?php endif; ?>
                </div>
                <?php if (!empty($pageAction)): ?>
                    <a href="<?= htmlspecialchars($pageAction['href']) ?>" class="btn btn-primary"><?= htmlspecialchars($pageAction['label']) ?></a>
                <?php endif; ?>
            </div>
