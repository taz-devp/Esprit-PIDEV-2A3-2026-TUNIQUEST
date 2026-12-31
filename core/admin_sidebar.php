<?php
/**
 * Menu COMMUN du back office : le même dans tous les modules.
 * Une case = un groupe de $tqMenu : un clic ouvre ses pages en dessous. Pour ajouter une page : [libellé, lien, icône].
 * Le groupe '' (Tableau de bord) et le groupe 'Site' restent des liens directs.
 */
$tqRole = $_SESSION['user']['role'] ?? '';
$tqIcons = [
    'dash'   => 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z',
    'pay'    => 'M20 4H4c-1.11 0-1.99.89-1.99 2L2 18c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z',
    'users'  => 'M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z',
    'tag'    => 'M21.41 11.58l-9-9C12.05 2.22 11.55 2 11 2H4c-1.1 0-2 .9-2 2v7c0 .55.22 1.05.59 1.42l9 9c.36.36.86.58 1.41.58.55 0 1.05-.22 1.41-.59l7-7c.37-.36.59-.86.59-1.41 0-.55-.23-1.06-.59-1.42zM5.5 7C4.67 7 4 6.33 4 5.5S4.67 4 5.5 4 7 4.67 7 5.5 6.33 7 5.5 7z',
    'chart'  => 'M5 9.2h3V19H5V9.2zM10.6 5h2.8v14h-2.8V5zm5.6 8H19v6h-2.8v-6z',
    'mail'   => 'M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4-8 5-8-5V6l8 5 8-5v2z',
    'user'   => 'M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z',
    'lock'   => 'M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z',
    'clock'  => 'M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z',
    'case'   => 'M20 6h-4V4c0-1.11-.89-2-2-2h-4c-1.11 0-2 .89-2 2v2H4c-1.11 0-1.99.89-1.99 2L2 19c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V8c0-1.11-.89-2-2-2zm-6 0h-4V4h4v2z',
    'grid'   => 'M4 11h5V5H4v6zm0 7h5v-6H4v6zm6 0h5v-6h-5v6zm6 0h5v-6h-5v6zm-6-7h5V5h-5v6zm6-6v6h5V5h-5z',
    'cal'    => 'M17 10H7v2h10v-2zm2-7h-1V1h-2v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19a2 2 0 0 0 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11zm-5-5H7v2h7v-2z',
    'box'    => 'M20 2H4c-1 0-2 .9-2 2v3.01c0 .72.43 1.34 1 1.69V20c0 1.1 1.1 2 2 2h14c.9 0 2-.9 2-2V8.7c.57-.35 1-.97 1-1.69V4c0-1.1-1-2-2-2zm-5 12H9v-2h6v2zm5-7H4V4h16v3z',
    'hotel'  => 'M7 13c1.66 0 3-1.34 3-3S8.66 7 7 7s-3 1.34-3 3 1.34 3 3 3zm12-6h-8v7H3V5H1v15h2v-3h18v3h2v-9c0-2.21-1.79-4-4-4z',
    'food'   => 'M11 9H9V2H7v7H5V2H3v7c0 2.12 1.66 3.84 3.75 3.97V22h2.5v-9.03C11.34 12.84 13 11.12 13 9V2h-2v7zm5-3v8h2.5v8H21V2c-2.76 0-5 2.24-5 4z',
    'pin'    => 'M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z',
    'eye'    => 'M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z',
    'map'    => 'M20.5 3l-.16.03L15 5.1 9 3 3.36 4.9c-.21.07-.36.25-.36.48V20.5c0 .28.22.5.5.5l.16-.03L9 18.9l6 2.1 5.64-1.9c.21-.07.36-.25.36-.48V3.5c0-.28-.22-.5-.5-.5zM15 19l-6-2.11V5l6 2.11V19z',
    'tune'   => 'M3 17v2h6v-2H3zM3 5v2h10V5H3zm10 16v-2h8v-2h-8v-2h-2v6h2zM7 9v2H3v2h4v2h2V9H7zm14 4v-2H11v2h10zm-6-4h2V7h4V5h-4V3h-2v6z',
    'cup'    => 'M19 5h-2V3H7v2H5c-1.1 0-2 .9-2 2v1c0 2.55 1.92 4.63 4.39 4.94.63 1.5 1.98 2.63 3.61 2.96V19H7v2h10v-2h-4v-3.1c1.63-.33 2.98-1.46 3.61-2.96C19.08 12.63 21 10.55 21 8V7c0-1.1-.9-2-2-2z',
    'gift'   => 'M20 6h-2.18c.11-.31.18-.65.18-1 0-1.66-1.34-3-3-3-1.05 0-1.96.54-2.5 1.35l-.5.67-.5-.68C10.96 2.54 10.05 2 9 2 7.34 2 6 3.34 6 5c0 .35.07.69.18 1H4c-1.11 0-1.99.89-1.99 2L2 19c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V8c0-1.11-.89-2-2-2zm0 13H4v-2h16v2zm0-5H4V8h16v6z',
    'star'   => 'M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z',
    'flag'   => 'M14.4 6 14 4H5v17h2v-7h5.6l.4 2h7V6z',
    'home'   => 'M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z',
    'qr'     => 'M3 11h8V3H3v8zm2-6h4v4H5V5zM3 21h8v-8H3v8zm2-6h4v4H5v-4zM13 3v8h8V3h-8zm6 6h-4V5h4v4zM13 13h3v3h-3zM18 13h3v3h-3zM13 18h3v3h-3zM18 18h3v3h-3z',
    'out'    => 'M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z',
];
$tqPerso = [
    ['Profil & Identité Pro', 'index.php?page=profile', 'user'],
    ['Sécurité & 2FA', 'index.php?page=security', 'lock'],
    ['Historique', 'index.php?page=history', 'clock'],
];
if ($tqRole === 'admin') {
    $tqMenu = [
        '' => [['Tableau de bord', 'index.php?page=dashboard', 'dash']],
        'Administration' => [
            ['Paiements', 'index.php?page=payments', 'pay'],
            ['Utilisateurs', 'index.php?page=admin', 'users'],
            ['Codes promo', 'index.php?page=admin-promos', 'tag'],
            ['Statistiques', 'index.php?page=statistics', 'chart'],
            ['QR code du site', 'index.php?page=site-qr', 'qr'],
            ['Configuration e-mail', 'events.php?c=admin_mail', 'mail'],
        ],
        'Espace personnel' => $tqPerso,
        'Services' => [
            ['Services', 'marketplace_admin.php?c=annonce', 'case'],
            ['Catégories', 'marketplace_admin.php?c=categorie', 'grid'],
        ],
        'Réservation' => [
            ['Réservations', 'index.php?page=reservations', 'cal'],
            ['Planning', 'index.php?page=planning', 'grid'],
            ['Ressources', 'index.php?page=resources', 'box'],
            ['Hôtels', 'index.php?page=admin-hotels', 'hotel'],
            ['Restaurants', 'index.php?page=admin-restaurants', 'food'],
        ],
        'Voyages' => [
            ['Destinations', 'destinations.php?c=admin_destination', 'pin'],
            ['Points d’intérêt', 'destinations.php?c=admin_point', 'eye'],
            ['Itinéraires', 'planner.php?c=admin_planner', 'map'],
            ['Préférences', 'planner.php?c=admin_preference', 'tune'],
        ],
        'Activités' => [
            ['Événements', 'events.php?c=admin_event', 'cal'],
            ['Défis', 'challenges.php?c=admin_challenge', 'cup'],
            ['Participations', 'challenges.php?c=admin_participation', 'users'],
            ['Récompenses', 'challenges.php?c=admin_reward', 'gift'],
            ['Avis', 'reviews.php?action=admin_reviews', 'star'],
            ['Signalements', 'reviews.php?action=admin_reports', 'flag'],
        ],
    ];
} elseif ($tqRole === 'organisateur') {
    $tqMenu = [
        'Gestion' => [
            ['Tableau de bord', 'events.php?c=admin_dashboard', 'dash'],
            ['Événements', 'events.php?c=admin_event', 'cal'],
            ['Services', 'marketplace_admin.php?c=annonce', 'case'],
        ],
        'Espace personnel' => $tqPerso,
    ];
} else {
    $tqMenu = ['Espace personnel' => array_merge($tqPerso, [['Mes réservations', 'index.php?page=my-reservations', 'cal']])];
}
// Icône de chaque case
$tqGroupIcons = ['Administration' => 'tune', 'Espace personnel' => 'user', 'Services' => 'case', 'Réservation' => 'cal', 'Voyages' => 'map', 'Activités' => 'cup', 'Gestion' => 'grid'];
$tqMenu['Site'] = [
    ['Voir le site', 'index.php?page=home', 'home'],
    ['Déconnexion', 'index.php?page=logout', 'out'],
];

// Page ouverte = même fichier + même paramètre (page, c ou action). Les sous-pages allument la case de leur module.
$tqKey = static function (string $file, array $q): string {
    static $alias = [
        'index.php:reservation-edit' => 'index.php:reservations',
        'events.php:admin_category' => 'events.php:admin_event',
        'events.php:admin_registration' => 'events.php:admin_event',
        'marketplace_admin.php:stats' => 'index.php:statistics',
        'reviews.php:admin_stats' => 'index.php:statistics',
    ];
    $v = $q['page'] ?? $q['c'] ?? $q['action'] ?? '';
    $k = $file . ':' . (is_string($v) ? $v : '');
    return $alias[$k] ?? $k;
};
$tqNow = $tqKey(basename($_SERVER['SCRIPT_NAME'] ?? ''), $_GET);
$tqH = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$tqIsNow = static function (array $item) use ($tqKey, $tqNow): bool {
    parse_str((string) parse_url($item[1], PHP_URL_QUERY), $q);
    return $tqKey((string) parse_url($item[1], PHP_URL_PATH), $q) === $tqNow;
};
$tqSvg = static fn(string $icon): string => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="' . $tqIcons[$icon] . '"/></svg>';
$tqLink = static function (array $item) use ($tqIsNow, $tqSvg, $tqH): string {
    $on = $tqIsNow($item);
    return '<a class="tq-side-link' . ($on ? ' is-active' : '') . '" href="' . $tqH($item[1]) . '"' . ($on ? ' aria-current="page"' : '') . '>'
        . $tqSvg($item[2]) . '<span>' . $tqH($item[0]) . '</span></a>';
};
?>
<link rel="stylesheet" href="public/css/admin-sidebar.css?v=<?= (int) @filemtime(TQ_ROOT . '/public/css/admin-sidebar.css') ?>">
<aside class="tq-side" id="tq-sidebar" aria-label="Menu du back office">
  <a class="tq-side-brand" href="<?= $tqH(reset($tqMenu)[0][1]) ?>"><img src="public/images/tuniquest.png" alt="TuniQuest"></a>
  <div class="tq-side-lang"><?= tq_lang_switch() ?></div>
  <nav>
    <?php foreach ($tqMenu as $tqTitle => $tqItems): ?>
      <?php if ($tqTitle === '' || $tqTitle === 'Site'): ?>
        <div class="tq-side-direct<?= $tqTitle === 'Site' ? ' is-site' : '' ?>"><?= implode('', array_map($tqLink, $tqItems)) ?></div>
      <?php else: $tqOpen = (bool) array_filter($tqItems, $tqIsNow) || count($tqMenu) === 2; ?>
        <details class="tq-side-group<?= $tqOpen ? ' has-active' : '' ?>" name="tq-menu"<?= $tqOpen ? ' open' : '' ?>>
          <summary><?= $tqSvg($tqGroupIcons[$tqTitle] ?? 'grid') ?><span><?= $tqH($tqTitle) ?></span><svg class="tq-side-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></summary>
          <div class="tq-side-sub"><?= implode('', array_map($tqLink, $tqItems)) ?></div>
        </details>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>
</aside>
<div class="tq-side-shade"></div>
<script src="public/js/admin-sidebar.js?v=<?= (int) @filemtime(TQ_ROOT . '/public/js/admin-sidebar.js') ?>" defer></script>
