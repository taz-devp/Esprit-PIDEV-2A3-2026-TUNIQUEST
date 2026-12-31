<?php
// $currentPage est fourni par Controller::render() (voir controllers/controller.php)
$currentPage = $currentPage ?? 'dashboard';
$isAdminUser = (($authUser['role'] ?? 'user') === 'admin');

// Menu : l'ADMIN voit le back-office complet ; un utilisateur simple n'a que son espace personnel
// (le site public et "Mes reservations" sont cote front-office).
$personal = ['label' => 'Espace personnel', 'items' => [
    ['page' => 'profile',  'name' => 'Profil & Identité Pro', 'icon' => 'account-box'],
    ['page' => 'security', 'name' => 'Sécurité & 2FA',        'icon' => 'lock'],
    ['page' => 'history',  'name' => 'Mon Historique',        'icon' => 'description'],
]];
if ($isAdminUser) {
    $menu = [
        ['label' => null, 'items' => [
            ['page' => 'dashboard', 'name' => 'Tableau de bord', 'icon' => 'dashboard'],
        ]],
        ['label' => 'Smart Reservation', 'items' => [
            ['page' => 'reservations', 'name' => 'Réservations', 'icon' => 'event-note'],
            ['page' => 'planning',     'name' => 'Planning',     'icon' => 'view-quilt'],
            ['page' => 'resources',    'name' => 'Ressources',   'icon' => 'business'],
            ['page' => 'admin-hotels', 'name' => 'Hôtels',       'icon' => 'favorite'],
            ['page' => 'admin-restaurants', 'name' => 'Restaurants', 'icon' => 'briefcase-check'],
            ['page' => 'admin-promos', 'name' => 'Codes promo',  'icon' => 'stars'],
        ]],
        ['label' => 'Administration', 'items' => [
            ['page' => 'payments', 'name' => 'Paiements', 'icon' => 'monetization-on'],
            ['page' => 'admin', 'name' => 'Utilisateurs', 'icon' => 'account-box'],
        ]],
        $personal,
    ];
} else {
    $personal['items'][] = ['page' => 'my-reservations', 'name' => 'Mes réservations', 'icon' => 'event-note'];
    $menu = [$personal];
}
?>
<!-- ======== sidebar start ======== -->
<aside class="rb-sidebar" id="sidebar" aria-label="Navigation principale">
    <div class="rb-sidebar-top">
        <button type="button" class="rb-icon-btn rb-only-mobile" data-sidebar-close aria-label="Fermer le menu">
            <?= icon('menu') ?>
        </button>
        <a href="index.php?page=<?= $isAdminUser ? 'dashboard' : 'home' ?>" class="rb-logo">
            <img src="<?= asset('images/logo.svg') ?>" alt="">
            TUNIQUEST
        </a>
    </div>

    <nav class="rb-nav">
        <?php foreach ($menu as $group): ?>
            <?php if (!empty($group['label'])): ?>
                <div class="rb-nav-label"><?= e($group['label']) ?></div>
            <?php endif; ?>
            <?php foreach ($group['items'] as $item): ?>
                <?php $active = isActive($item['page'], $currentPage) === 'active'; ?>
                <a href="index.php?page=<?= e($item['page']) ?>"
                   class="list-group-item <?= $active ? 'active' : '' ?>"
                   <?= $active ? 'aria-current="page"' : '' ?>>
                    <span class="rb-ico"><?= icon($item['icon'], 24) ?></span>
                    <span class="grow"><?= e($item['name']) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>

        <div class="rb-nav-label">Site public</div>
        <a href="index.php?page=home" class="list-group-item">
            <span class="rb-ico"><?= icon('chevron-right', 24) ?></span>
            <span class="grow">Retour au site</span>
        </a>
        <a href="index.php?page=logout" class="list-group-item">
            <span class="rb-ico"><?= icon('lock', 24) ?></span>
            <span class="grow">Déconnexion</span>
        </a>
    </nav>

    <div class="rb-sidebar-foot">
        <strong>TUNIQUEST Smart Reservation</strong>
        Une question sur la plateforme ?
        <a href="mailto:tuniquest@esprit.tn">Contactez-nous</a>
    </div>
</aside>
<div class="rb-backdrop" data-sidebar-close></div>
<!-- ======== sidebar end ======== -->
