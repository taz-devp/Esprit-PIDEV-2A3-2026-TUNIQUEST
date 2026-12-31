<?php
// Menu principal COMMUN à tous les modules.
$tqLogged = !empty($_SESSION['user_id']);
$tqFile   = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$tqOn = static fn(string $f): string => $tqFile === $f ? 'active' : '';
if (!function_exists('tq_account_links')) {
    /** Liens du compte connecté, selon son rôle : [libellé, lien] */
    function tq_account_links(): array
    {
        $role = $_SESSION['user']['role'] ?? '';
        $links = [
            ['Mon profil', 'index.php?page=profile'],
            ['Sécurité & 2FA', 'index.php?page=security'],
            ['Mes réservations', 'index.php?page=my-reservations'],
            ['Mes inscriptions', 'events.php?c=registration&a=mine'],
            ['Mes défis', 'challenges.php?c=challenge&a=mine'],
            ['Mes avis', 'reviews.php?action=my_reviews'],
            ['Mes signalements', 'reviews.php?action=my_reports'],
        ];
        if ($role === 'admin') {
            $links[] = ['Back Office', 'index.php?page=dashboard'];
        } elseif ($role === 'organisateur') {
            $links[] = ['Gérer mes services', 'marketplace_admin.php?c=annonce'];
            $links[] = ['Back Office', 'events.php?c=admin_dashboard'];
        }
        $links[] = ['Déconnexion', 'index.php?page=logout'];
        return $links;
    }
}
?>
<ul id="navigation">
    <li><a href="index.php?page=home">Accueil</a></li>
    <li><a href="index.php?page=rooms">Ressources <i class="ti-angle-down"></i></a>
        <ul class="submenu">
            <li><a href="index.php?page=rooms">Tout le catalogue</a></li>
            <li><a href="index.php?page=hotels">Hôtels</a></li>
            <li><a href="index.php?page=restaurants">Restaurants</a></li>
        </ul>
    </li>
    <li><a class="<?= $tqOn('marketplace.php') ?>" href="marketplace.php">Services</a></li>
    <li><a class="<?= $tqOn('events.php') ?>" href="events.php">Événements</a></li>
    <li><a class="<?= $tqOn('destinations.php') ?: $tqOn('planner.php') ?>" href="destinations.php">Voyages <i class="ti-angle-down"></i></a>
        <ul class="submenu">
            <li><a href="destinations.php">Destinations</a></li>
            <li><a href="planner.php">Itinéraires</a></li>
            <li><a href="planner.php?c=planner&amp;a=preferences">Préférences</a></li>
        </ul>
    </li>
    <li><a class="<?= $tqOn('challenges.php') ?>" href="challenges.php">Défis <i class="ti-angle-down"></i></a>
        <ul class="submenu">
            <li><a href="challenges.php">Défis touristiques</a></li>
            <li><a href="challenges.php?c=challenge&amp;a=rewards">Récompenses</a></li>
            <?php if ($tqLogged): ?><li><a href="challenges.php?c=challenge&amp;a=mine">Mes défis</a></li><?php endif; ?>
        </ul>
    </li>
    <li><a class="<?= $tqFile === 'index.php' && ($_GET['page'] ?? '') === 'contact' ? 'active' : '' ?>" href="index.php?page=contact">Contact</a></li>
    <?php // Petit écran : le compte est dans le menu ; grand écran : il est à droite (core/header.php) ?>
    <li class="tq-mobile"><a href="<?= $tqLogged ? 'index.php?page=profile' : 'index.php?page=login' ?>"><?= $tqLogged ? 'Mon compte' : 'Connexion' ?></a>
        <?php if ($tqLogged): ?><ul class="submenu">
            <?php foreach (tq_account_links() as [$tqLabel, $tqHref]): ?><li><a href="<?= htmlspecialchars($tqHref) ?>"><?= htmlspecialchars($tqLabel) ?></a></li>
            <?php endforeach; ?>
        </ul><?php endif; ?>
    </li>
</ul>
