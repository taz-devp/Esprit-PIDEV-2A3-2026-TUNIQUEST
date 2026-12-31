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
        ? ['Back office', 'reviews.php?action=admin', ['admin', 'admin_reviews', 'admin_reports']]
        : ['Mon espace',    'reviews.php?action=dashboard', ['dashboard']];
    // >>> Module Review (Membre 4)
    $navItems[] = ['Mes avis',  'reviews.php?action=my_reviews',  ['my_reviews']];
    $navItems[] = ['Mes signalements',  'reviews.php?action=my_reports',  ['my_reports', 'report_edit']];
    // <<< Module Review
} else {
    $navItems[] = ['Connexion',  'index.php?page=login',    ['login']];
    $navItems[] = ['Créer un compte', 'index.php?page=register', ['register']];
}
?>
<!doctype html>
<html class="no-js" lang="fr">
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
<?php require TQ_ROOT . '/core/header.php'; ?>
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
                            <p class="footer_text">Découvrez, partagez votre avis<br>et aidez les autres à choisir.</p>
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
                            Copyright &copy;<?= date('Y') ?> TuniQuest | Template by <a href="https://colorlib.com" target="_blank" rel="noopener">Colorlib</a> | <a href="index.php?page=credits">Crédits photos</a>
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
    <?php require TQ_ROOT . '/chatbot/widget.php'; ?>
</body>
</html>
