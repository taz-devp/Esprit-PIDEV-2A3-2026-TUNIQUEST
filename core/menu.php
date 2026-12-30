<?php
// Menu principal du site.
$tqLogged = !empty($_SESSION['user_id']);
$tqFile   = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$tqPage   = $tqFile === 'index.php' ? ($_GET['page'] ?? 'home') : '';
if (!function_exists('tq_account_links')) {
    /** Liens du compte connecté : [libellé, lien] */
    function tq_account_links(): array
    {
        $links = [
            ['Mon profil', 'index.php?page=profile'],
            ['Sécurité & 2FA', 'index.php?page=security'],
            ['Mon historique', 'index.php?page=history'],
        ];
        if (($_SESSION['user']['role'] ?? '') === 'admin') {
            $links[] = ['Back Office', 'index.php?page=dashboard'];
        }
        $links[] = ['Déconnexion', 'index.php?page=logout'];
        return $links;
    }
}
?>
<ul id="navigation">
    <li><a class="<?= $tqPage === 'home' ? 'active' : '' ?>" href="index.php?page=home">Accueil</a></li>
    <li><a class="<?= in_array($tqFile, ['planner.php', 'destinations.php'], true) ? 'active' : '' ?>" href="planner.php">Voyages <i class="ti-angle-down"></i></a>
        <ul class="submenu">
            <li><a href="planner.php">Itinéraires</a></li>
            <li><a href="planner.php?c=planner&amp;a=preferences">Préférences</a></li>
            <li><a href="destinations.php">Destinations</a></li>
        </ul>
    </li>
    <li><a class="<?= $tqPage === 'contact' ? 'active' : '' ?>" href="index.php?page=contact">Contact</a></li>
    <?php // Petit écran : le compte est dans le menu ; grand écran : il est à droite (core/header.php) ?>
    <li class="tq-mobile"><a href="<?= $tqLogged ? 'index.php?page=profile' : 'index.php?page=login' ?>"><?= $tqLogged ? 'Mon compte' : 'Connexion' ?></a>
        <?php if ($tqLogged): ?><ul class="submenu">
            <?php foreach (tq_account_links() as [$tqLabel, $tqHref]): ?><li><a href="<?= htmlspecialchars($tqHref) ?>"><?= htmlspecialchars($tqLabel) ?></a></li>
            <?php endforeach; ?>
        </ul><?php endif; ?>
    </li>
</ul>
