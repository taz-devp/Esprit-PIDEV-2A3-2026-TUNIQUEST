<?php
// $currentPage est fourni par le Controller (voir Controller::render) - sert a marquer le lien actif.
$currentPage = $currentPage ?? '';
$isLoggedIn = !empty($_SESSION['user_id']);
$frontUser = $frontUser ?? null;
$isAdminFront = (($frontUser['role'] ?? 'user') === 'admin');
?>
    <!-- header-start -->
    <header>
        <div class="header-area ">
            <div id="sticky-header" class="main-header-area">
                <div class="container-fluid p-0">
                    <div class="row align-items-center no-gutters">
                        <div class="col-xl-5 col-lg-6">
                            <div class="main-menu  d-none d-lg-block">
                                <nav>
                                    <ul id="navigation">
                                        <li><a class="<?= isActive('home', $currentPage) ?>" href="index.php?page=home">Accueil</a></li>
                                        <li><a class="<?= isActive('rooms', $currentPage) ?>" href="index.php?page=rooms">Ressources</a></li>
                                        <li><a class="<?= isActiveAny(['hotels', 'restaurants'], $currentPage) ?>" href="#">Séjour <i class="ti-angle-down"></i></a>
                                            <ul class="submenu">
                                                <li><a href="index.php?page=hotels">Hôtels</a></li>
                                                <li><a href="index.php?page=restaurants">Restaurants</a></li>
                                            </ul>
                                        </li>
                                        <li><a class="<?= isActive('about', $currentPage) ?>" href="index.php?page=about">À propos</a></li>
                                        <li><a class="<?= isActiveAny(['blog', 'single-blog'], $currentPage) ?>" href="#">blog <i class="ti-angle-down"></i></a>
                                            <ul class="submenu">
                                                <li><a href="index.php?page=blog">blog</a></li>
                                                <li><a href="index.php?page=single-blog">single-blog</a></li>
                                            </ul>
                                        </li>
                                        <li><a class="<?= isActive('elements', $currentPage) ?>" href="index.php?page=elements">elements</a></li>
                                        <li><a class="<?= isActive('contact', $currentPage) ?>" href="index.php?page=contact">Contact</a></li>
                                        <li class="<?= $isLoggedIn ? 'd-lg-none' : '' ?>"><a class="<?= isActiveAny(['login', 'register', 'reset-password', 'my-reservations'], $currentPage) ?>" href="#">compte <i class="ti-angle-down"></i></a>
                                            <ul class="submenu">
                                            <?php if ($isLoggedIn): ?>
                                                <?php if ($isAdminFront): ?>
                                                <li><a href="index.php?page=dashboard">Espace admin</a></li>
                                                <?php endif; ?>
                                                <li><a href="index.php?page=my-reservations">Mes réservations</a></li>
                                                <li><a href="index.php?page=profile">Mon profil</a></li>
                                                <li><a href="index.php?page=logout">Déconnexion</a></li>
                                            <?php else: ?>
                                                <li><a href="index.php?page=login">Connexion</a></li>
                                                <li><a href="index.php?page=register">Créer un compte</a></li>
                                            <?php endif; ?>
                                            </ul>
                                        </li>
                                    </ul>
                                </nav>
                            </div>
                        </div>
                        <div class="col-xl-2 col-lg-2">
                            <div class="logo-img">
                                <a class="tq-logo" href="index.php?page=home">TUNIQUEST</a>
                            </div>
                        </div>
                        <div class="col-xl-5 col-lg-4 d-none d-lg-block">
                            <div class="book_room">
                                <?php if ($isLoggedIn && $frontUser): ?>
                                    <div class="tq-account">
                                        <button type="button" class="tq-user" aria-expanded="false" aria-controls="tq-account-menu">
                                            <span class="tq-avatar"><?= e(initials($frontUser['full_name'])) ?></span>
                                            <?= e($frontUser['full_name']) ?> <i class="fa fa-angle-down"></i>
                                        </button>
                                        <div class="tq-account-menu" id="tq-account-menu" hidden>
                                            <div class="tq-account-head">
                                                <strong><?= e($frontUser['full_name']) ?></strong>
                                                <small><?= e($frontUser['email']) ?></small>
                                            </div>
                                            <a href="index.php?page=profile"><i class="fa fa-user"></i> Mon profil</a>
                                            <a href="index.php?page=my-reservations"><i class="fa fa-calendar"></i> Mes réservations</a>
                                            <a href="index.php?page=history"><i class="fa fa-history"></i> Historique</a>
                                            <a href="index.php?page=security"><i class="fa fa-lock"></i> Sécurité &amp; 2FA</a>
                                            <?php if ($isAdminFront): ?>
                                                <a href="index.php?page=dashboard"><i class="fa fa-tachometer"></i> Tableau de bord</a>
                                                <a href="index.php?page=reservations"><i class="fa fa-list"></i> Gérer les réservations</a>
                                                <a href="index.php?page=resources"><i class="fa fa-th-large"></i> Ressources</a>
                                                <a href="index.php?page=admin-hotels"><i class="fa fa-bed"></i> Hôtels</a>
                                                <a href="index.php?page=admin-restaurants"><i class="fa fa-cutlery"></i> Restaurants</a>
                                                <a href="index.php?page=admin-promos"><i class="fa fa-tag"></i> Codes promo</a>
                                                <a href="index.php?page=payments"><i class="fa fa-money"></i> Paiements</a>
                                                <a href="index.php?page=admin"><i class="fa fa-users"></i> Utilisateurs</a>
                                            <?php endif; ?>
                                            <a href="index.php?page=logout" class="tq-logout"><i class="fa fa-sign-out"></i> Déconnexion</a>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <div class="socail_links">
                                    <ul>
                                        <li><a href="#"><i class="fa fa-facebook-square"></i></a></li>
                                        <li><a href="#"><i class="fa fa-twitter"></i></a></li>
                                        <li><a href="#"><i class="fa fa-instagram"></i></a></li>
                                    </ul>
                                </div>
                                <div class="book_btn d-none d-lg-block">
                                    <a class="popup-with-form" href="#test-form">Réserver</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="mobile_menu d-block d-lg-none"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <!-- header-end -->
<?php if ($isLoggedIn): ?>
<script>
// Menu du compte : clic sur le nom pour ouvrir, clic ailleurs ou Echap pour fermer.
(function () {
    var btn = document.querySelector('.tq-account > button');
    var menu = document.getElementById('tq-account-menu');
    if (!btn || !menu) { return; }
    function set(open) {
        menu.hidden = !open;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    document.addEventListener('click', function (e) {
        if (btn.contains(e.target)) { set(menu.hidden); }
        else if (!menu.contains(e.target)) { set(false); }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { set(false); }
    });
})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/flash.php'; ?>
<?php require __DIR__ . '/currency.php'; ?>
