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
                                        <li><a class="<?= isActive('about', $currentPage) ?>" href="index.php?page=about">À propos</a></li>
                                        <li><a class="<?= isActiveAny(['blog', 'single-blog'], $currentPage) ?>" href="#">blog <i class="ti-angle-down"></i></a>
                                            <ul class="submenu">
                                                <li><a href="index.php?page=blog">blog</a></li>
                                                <li><a href="index.php?page=single-blog">single-blog</a></li>
                                            </ul>
                                        </li>
                                        <li><a class="<?= isActive('elements', $currentPage) ?>" href="index.php?page=elements">elements</a></li>
                                        <li><a class="<?= isActive('contact', $currentPage) ?>" href="index.php?page=contact">Contact</a></li>
                                        <li><a class="<?= isActiveAny(['login', 'register', 'reset-password', 'my-reservations'], $currentPage) ?>" href="#">compte <i class="ti-angle-down"></i></a>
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
                                    <span class="tq-user"><i class="fa fa-user"></i> <?= e($frontUser['full_name']) ?><?= $isAdminFront ? ' · Admin' : '' ?></span>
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

<?php require __DIR__ . '/flash.php'; ?>
