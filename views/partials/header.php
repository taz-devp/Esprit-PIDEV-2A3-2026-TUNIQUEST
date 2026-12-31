<?php
// Header du back-office (barre du haut) : strictement identique sur toutes les pages.
// $authUser est fourni par Controller::render() ; le front-office a sa propre navbar (views/includes/navbar.php).
$fullName = $authUser['full_name'] ?? 'Utilisateur';
$roleName = strtoupper($authUser['role'] ?? 'USER');
$recentActivity = $recentActivity ?? [];
?>
<!-- ======== header start ======== -->
<header class="rb-topbar">
    <button type="button" class="rb-icon-btn rb-only-mobile" data-sidebar-toggle aria-label="Ouvrir le menu" aria-controls="sidebar">
        <?= icon('menu') ?>
    </button>
    <h1 class="sr-only"><?= e($title ?? 'TUNIQUEST') ?></h1>

    <form class="rb-search" role="search" action="#" onsubmit="return false;">
        <?= icon('search', 18) ?>
        <input type="search" class="form-control form-control-soft" placeholder="Rechercher..." aria-label="Rechercher">
    </form>

    <div class="rb-topbar-right">
        <div class="dropdown">
            <button type="button" class="rb-icon-btn" data-dropdown-toggle aria-expanded="false" aria-label="Activité récente">
                <?= icon('notifications') ?>
                <?php if (!empty($recentActivity)): ?><span class="rb-dot"></span><?php endif; ?>
            </button>
            <div class="dropdown-menu dropdown-menu-wide">
                <h6 class="dropdown-header">Activité récente</h6>
                <?php if (empty($recentActivity)): ?>
                    <span class="dropdown-item text-muted">Aucune activité pour le moment.</span>
                <?php else: ?>
                    <?php foreach ($recentActivity as $act): ?>
                        <a class="dropdown-item" href="index.php?page=history">
                            <?= e($act['details']) ?>
                            <small><?= e($act['created_at']) ?></small>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="dropdown">
            <button type="button" class="rb-user" data-dropdown-toggle aria-expanded="false">
                <span class="rb-avatar"><?= e(initials($fullName)) ?></span>
                <span class="rb-user-meta">
                    <span class="name"><?= e($fullName) ?></span>
                    <span class="role"><?= e($roleName) ?></span>
                </span>
            </button>
            <div class="dropdown-menu dropdown-menu-wide">
                <div class="dropdown-item">
                    <strong><?= e($fullName) ?></strong>
                    <small><?= e($authUser['email'] ?? '') ?></small>
                </div>
                <hr class="dropdown-divider">
                <a class="dropdown-item" href="index.php?page=profile"><?= icon('account-box', 18) ?> Mon profil</a>
                <a class="dropdown-item" href="index.php?page=my-reservations"><?= icon('event-note', 18) ?> Mes réservations</a>
                <a class="dropdown-item" href="index.php?page=history"><?= icon('assignment', 18) ?> Historique</a>
                <a class="dropdown-item" href="index.php?page=security"><?= icon('lock', 18) ?> Sécurité &amp; 2FA</a>
                <?php if (($authUser['role'] ?? '') === 'admin'): ?>
                    <hr class="dropdown-divider">
                    <a class="dropdown-item" href="index.php?page=dashboard"><?= icon('dashboard', 18) ?> Tableau de bord</a>
                    <a class="dropdown-item" href="index.php?page=reservations"><?= icon('event-note', 18) ?> Gérer les réservations</a>
                    <a class="dropdown-item" href="index.php?page=resources"><?= icon('view-quilt', 18) ?> Ressources</a>
                    <a class="dropdown-item" href="index.php?page=admin-hotels"><?= icon('business', 18) ?> Hôtels</a>
                    <a class="dropdown-item" href="index.php?page=admin-restaurants"><?= icon('favorite', 18) ?> Restaurants</a>
                    <a class="dropdown-item" href="index.php?page=admin-promos"><?= icon('stars', 18) ?> Codes promo</a>
                    <a class="dropdown-item" href="index.php?page=payments"><?= icon('monetization-on', 18) ?> Paiements</a>
                    <a class="dropdown-item" href="index.php?page=admin"><?= icon('account-box', 18) ?> Utilisateurs</a>
                <?php endif; ?>
                <hr class="dropdown-divider">
                <a class="dropdown-item" href="index.php?page=home"><?= icon('send', 18) ?> Retour au site</a>
                <a class="dropdown-item" href="index.php?page=logout"><?= icon('chevron-right', 18) ?> Déconnexion</a>
            </div>
        </div>
    </div>
</header>
<!-- ======== header end ======== -->
