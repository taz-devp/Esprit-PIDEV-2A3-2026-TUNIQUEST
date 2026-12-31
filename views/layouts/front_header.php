<?php $front = BASE_URL . 'assets/front/montana-master/public/assets/'; ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars($pageTitle ?? 'Voyage') ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" type="image/png" href="<?= BASE_URL ?>assets/images/logo-tuniquest.png">

    <link rel="stylesheet" href="<?= $front ?>css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= $front ?>css/owl.carousel.min.css">
    <link rel="stylesheet" href="<?= $front ?>css/magnific-popup.css">
    <link rel="stylesheet" href="<?= $front ?>css/font-awesome.min.css">
    <link rel="stylesheet" href="<?= $front ?>css/themify-icons.css">
    <link rel="stylesheet" href="<?= $front ?>css/nice-select.css">
    <link rel="stylesheet" href="<?= $front ?>css/flaticon.css">
    <link rel="stylesheet" href="<?= $front ?>css/gijgo.css">
    <link rel="stylesheet" href="<?= $front ?>css/animate.css">
    <link rel="stylesheet" href="<?= $front ?>css/slicknav.css">
    <link rel="stylesheet" href="<?= $front ?>css/style.css">
<style>
.footer .footer_title{color:#fff}.footer .footer_text{color:#bbb}
#sticky-header{background:#fff;padding:6px 20px}
#sticky-header #navigation li a,#sticky-header .book_btn a{color:#0b2350}
.header-area{position:relative}
</style>
</head>
<body>

    <header>
        <div class="header-area">
            <div id="sticky-header" class="main-header-area">
                <div class="container-fluid p-0">
                    <div class="row align-items-center no-gutters">
                        <div class="col-xl-5 col-lg-6">
                            <div class="main-menu d-none d-lg-block">
                                <nav>
                                    <ul id="navigation">
                                        <li><a class="active" href="index.php">Accueil</a></li>
                                        <li><a href="index.php#destinations">Destinations</a></li>
                                        <li><a href="index.php?action=admin_destinations">Admin</a></li>
                                    </ul>
                                </nav>
                            </div>
                        </div>
                        <div class="col-xl-2 col-lg-2">
                            <div class="logo-img">
                                <a href="index.php">
                                    <img src="<?= BASE_URL ?>assets/images/logo-tuniquest.png" alt="TuniQuest" style="height:90px;width:auto">
                                </a>
                            </div>
                        </div>
                        <div class="col-xl-5 col-lg-4 d-none d-lg-block">
                            <div class="book_room">
                                <div class="book_btn d-none d-lg-block">
                                    <a href="index.php?action=admin_destinations">Admin</a>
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

      <?php
    $isHome   = (($_GET['action'] ?? 'home') === 'home');
    $heroFile = __DIR__ . '/../../assets/images/destinations/acceuil.jpg';
    $existe   = file_exists($heroFile);
    $version  = $existe ? filemtime($heroFile) : time();
    ?>

    </p>

    <?php if ($isHome): ?>
        <div>
            <img src="<?= BASE_URL ?>assets/images/destinations/acceuil.jpg?v=<?= $version ?>"
                 alt="TuniQuest - Bienvenue en Tunisie"
                 style="width:100%; height:auto; display:block;">
        </div>
    <?php else: ?>
        <div class="bradcam_area breadcam_bg_1">
            <h3><?= htmlspecialchars($pageTitle ?? 'Voyage') ?></h3>
        </div>
    <?php endif; ?>