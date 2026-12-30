<?php
/**
 * Menu COMMUN du back office : le même dans tous les modules.
 * Une case = un groupe de $tqMenu : un clic ouvre ses pages en dessous. Pour ajouter une page : [libellé, lien, icône].
 * Le groupe '' (Tableau de bord) et le groupe 'Site' restent des liens directs.
 */
$tqRole = $_SESSION['user']['role'] ?? '';
$tqIcons = [
    'dash'   => 'M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z',
    'users'  => 'M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z',
    'chart'  => 'M5 9.2h3V19H5V9.2zM10.6 5h2.8v14h-2.8V5zm5.6 8H19v6h-2.8v-6z',
    'mail'   => 'M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4-8 5-8-5V6l8 5 8-5v2z',
    'user'   => 'M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z',
    'lock'   => 'M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z',
    'clock'  => 'M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67z',
    'grid'   => 'M4 11h5V5H4v6zm0 7h5v-6H4v6zm6 0h5v-6h-5v6zm6 0h5v-6h-5v6zm-6-7h5V5h-5v6zm6-6v6h5V5h-5z',
    'pin'    => 'M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z',
    'eye'    => 'M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z',
    'map'    => 'M20.5 3l-.16.03L15 5.1 9 3 3.36 4.9c-.21.07-.36.25-.36.48V20.5c0 .28.22.5.5.5l.16-.03L9 18.9l6 2.1 5.64-1.9c.21-.07.36-.25.36-.48V3.5c0-.28-.22-.5-.5-.5zM15 19l-6-2.11V5l6 2.11V19z',
    'tune'   => 'M3 17v2h6v-2H3zM3 5v2h10V5H3zm10 16v-2h8v-2h-8v-2h-2v6h2zM7 9v2H3v2h4v2h2V9H7zm14 4v-2H11v2h10zm-6-4h2V7h4V5h-4V3h-2v6z',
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
            ['Utilisateurs', 'index.php?page=admin', 'users'],
            ['Statistiques', 'index.php?page=statistics', 'chart'],
            ['QR code du site', 'index.php?page=site-qr', 'qr'],
            ['Messages reçus', 'index.php?page=messages', 'mail'],
            ['Configuration e-mail', 'index.php?page=mail-config', 'tune'],
        ],
        'Espace personnel' => $tqPerso,
        'Voyages' => [
            ['Itinéraires', 'planner.php?c=admin_planner', 'map'],
            ['Préférences', 'planner.php?c=admin_preference', 'tune'],
            ['Destinations', 'destinations.php?c=admin_destination', 'pin'],
            ['Points d’intérêt', 'destinations.php?c=admin_point', 'eye'],
        ],
    ];
} else {
    $tqMenu = ['Espace personnel' => $tqPerso];
}
// Icône de chaque case
$tqGroupIcons = ['Administration' => 'tune', 'Espace personnel' => 'user', 'Voyages' => 'map'];
$tqMenu['Site'] = [
    ['Voir le site', 'index.php?page=home', 'home'],
    ['Déconnexion', 'index.php?page=logout', 'out'],
];

// Page ouverte = même fichier + même paramètre (page, c ou action). Les sous-pages allument la case de leur module.
$tqKey = static function (string $file, array $q): string {
    $v = $q['page'] ?? $q['c'] ?? $q['action'] ?? '';
    $k = $file . ':' . (is_string($v) ? $v : '');
    return $k;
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
