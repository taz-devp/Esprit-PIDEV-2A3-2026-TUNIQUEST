<?php
/**
 * views/layout.php
 * FRONTOFFICE layout = template "Montana" (Colorlib, licence CC BY 3.0 : le lien de crédit du pied de page doit rester).
 * Remplace la version du workshop (Annexe A). Les mêmes variables sont attendues :
 *   $title (string)   $content (string, déjà généré/échappé)
 *   $pageHeading (string, optionnel) : titre du bandeau ; par défaut = $title sans le suffixe " - TuniQuest"
 * Les assets sont dans assets/montana/ : fichiers locaux uniquement (CSP "default-src 'self'"),
 * aucun script inline, polices Raleway hébergées en local.
 *
 * >>> A l'intégration : compléter $navItems avec les pages des autres modules.
 */
$e = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$title       = $title ?? 'TuniQuest';
$pageHeading = $pageHeading ?? trim((string) preg_replace('/\s*[-–]\s*TuniQuest\s*$/u', '', $title));
$currentAction = (string) ($_GET['action'] ?? 'home');
$isAuth  = !empty($_SESSION['user_id']);
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';

// libellé, lien, actions considérées comme "page active"
$navItems = [];
if ($isAuth) {
    $navItems[] = $isAdmin
        ? ['Admin panel', 'index.php?action=admin', ['admin', 'admin_reviews', 'admin_reports']]
        : ['My space',    'index.php?action=dashboard', ['dashboard']];
    // >>> Module Review (Membre 4)
    $navItems[] = ['Experiences', 'index.php?action=experiences', ['experiences', 'reviews', 'review_write', 'review_edit', 'review_report']];
    $navItems[] = ['My reviews',  'index.php?action=my_reviews',  ['my_reviews']];
    $navItems[] = ['My reports',  'index.php?action=my_reports',  ['my_reports', 'report_edit']];
    // <<< Module Review
} else {
    $navItems[] = ['Log in',  'index.php?action=login',    ['login']];
    $navItems[] = ['Sign up', 'index.php?action=register', ['register']];
}
?>
<!doctype html>
<html class="no-js" lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title) ?></title>
    <link rel="shortcut icon" type="image/png" href="assets/montana/img/favicon.png">

    <link rel="stylesheet" href="assets/montana/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/montana/css/font-awesome.min.css">
    <link rel="stylesheet" href="assets/montana/css/themify-icons.css">
    <link rel="stylesheet" href="assets/montana/css/slicknav.css">
    <link rel="stylesheet" href="assets/montana/css/style.css">
    <link rel="stylesheet" href="assets/montana/css/fo-compat.css">
</head>
<body>

    <!-- header-start -->
    <header>
        <div class="header-area">
            <div id="sticky-header" class="main-header-area">
                <div class="container-fluid p-0">
                    <div class="row align-items-center no-gutters">
                        <div class="col-xl-6 col-lg-7">
                            <div class="main-menu d-none d-lg-block">
                                <nav>
                                    <ul id="navigation">
                                        <?php foreach ($navItems as [$label, $href, $actions]): ?>
                                            <li><a class="<?= in_array($currentAction, $actions, true) ? 'active' : '' ?>" href="<?= $e($href) ?>"><?= $e($label) ?></a></li>
                                        <?php endforeach; ?>
                                        <?php if ($isAuth): ?>
                                            <li class="d-lg-none"><a href="index.php?action=logout">Log out</a></li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                            </div>
                        </div>
                        <div class="col-xl-2 col-lg-2">
                            <div class="logo-img">
                                <a href="index.php">
                                    <img class="brand-logo brand-full" src="assets/montana/img/tuniquest-logo-light.png" alt="TuniQuest"><img class="brand-logo brand-wide" src="assets/montana/img/tuniquest-logo-wide.png" alt="TuniQuest">
                                </a>
                            </div>
                        </div>
                        <div class="col-xl-4 col-lg-3 d-none d-lg-block">
                            <div class="book_room">
                                <div class="book_btn d-none d-lg-block">
                                    <?php if ($isAuth): ?>
                                        <a href="index.php?action=logout">Log out</a>
                                    <?php else: ?>
                                        <a href="index.php?action=login">Log in</a>
                                    <?php endif; ?>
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

    <!-- bradcam_area_start -->
    <div class="bradcam_area fo-banner">
        <h3><?= $e($pageHeading) ?></h3>
    </div>
    <!-- bradcam_area_end -->

    <!-- contenu des vues -->
    <main class="fo-page">
        <?= $content ?>
    </main>

    <!-- footer start -->
    <footer class="footer">
        <div class="footer_top">
            <div class="container">
                <div class="row">
                    <div class="col-xl-4 col-md-6 col-lg-4">
                        <div class="footer_widget">
                            <h3 class="footer_title">TuniQuest</h3>
                            <p class="footer_text">Discover experiences, share your opinion<br>and help others choose.</p>
                        </div>
                    </div>
                    <div class="col-xl-4 col-md-6 col-lg-4">
                        <div class="footer_widget">
                            <h3 class="footer_title">Contact</h3>
                            <p class="footer_text">contact@tuniquest.tn</p>
                        </div>
                    </div>
                    <div class="col-xl-4 col-md-6 col-lg-4">
                        <div class="footer_widget">
                            <h3 class="footer_title">Navigation</h3>
                            <ul>
                                <?php foreach ($navItems as [$label, $href, $actions]): ?>
                                    <li><a href="<?= $e($href) ?>"><?= $e($label) ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="copy-right_text">
            <div class="container">
                <div class="footer_border"></div>
                <div class="row">
                    <div class="col-12">
                        <p class="copy_right">
                            Copyright &copy;<?= date('Y') ?> TuniQuest | Template by <a href="https://colorlib.com" target="_blank" rel="noopener">Colorlib</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <!-- footer end -->

    <script src="assets/montana/js/jquery-3.7.1.min.js"></script>
    <script src="assets/montana/js/popper.min.js"></script>
    <script src="assets/montana/js/bootstrap.min.js"></script>
    <script src="assets/montana/js/jquery.slicknav.min.js"></script>
    <script src="assets/montana/js/fo.js"></script>
</body>
</html>
