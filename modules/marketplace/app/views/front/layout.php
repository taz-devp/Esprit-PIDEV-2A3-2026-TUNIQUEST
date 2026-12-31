<!doctype html>
<html class="no-js" lang="fr">
<head>
  <meta charset="utf-8">
  <meta http-equiv="x-ua-compatible" content="ie=edge">
  <title><?= e($title ?? 'Services') ?> – TuniQuest</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="shortcut icon" type="image/x-icon" href="<?= asset('front/img/favicon.png') ?>">

  <link rel="stylesheet" href="<?= asset('front/css/bootstrap.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('front/css/owl.carousel.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('front/css/magnific-popup.css') ?>">
  <link rel="stylesheet" href="<?= asset('front/css/font-awesome.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('front/css/themify-icons.css') ?>">
  <link rel="stylesheet" href="<?= asset('front/css/nice-select.css') ?>">
  <link rel="stylesheet" href="<?= asset('front/css/flaticon.css') ?>">
  <link rel="stylesheet" href="<?= asset('front/css/gijgo.css') ?>">
  <link rel="stylesheet" href="<?= asset('front/css/animate.css') ?>">
  <link rel="stylesheet" href="<?= asset('front/css/slicknav.css') ?>">
  <link rel="stylesheet" href="<?= asset('front/css/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('front/css/marketplace.css') ?>">
</head>
<body>
  <!-- header-start -->
<?php if (($_SESSION['user']['role'] ?? '') === 'organisateur') { $tqAction = ['Ajouter un service', url('annonce', 'create')]; } ?>
<?php require TQ_ROOT . '/core/header.php'; ?>
  <!-- header-end -->

  <!-- bradcam_area_start -->
  <div class="bradcam_area breadcam_bg_1">
    <h3><?= e($title ?? 'Services') ?></h3>
  </div>
  <!-- bradcam_area_end -->

  <?php if (!empty($flash)): ?>
    <div class="container" style="margin-top:40px">
      <div class="flash flash-<?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
    </div>
  <?php endif; ?>

  <?= $content ?>

  <!-- footer -->
  <footer class="footer">
    <div class="footer_top">
      <div class="container">
        <div class="row">
          <div class="col-xl-4 col-md-6">
            <div class="footer_widget">
              <h3 class="footer_title">Services</h3>
              <p class="footer_text">Découvrez et réservez gratuitement des services touristiques.</p>
            </div>
          </div>
          <div class="col-xl-4 col-md-6">
            <div class="footer_widget">
              <h3 class="footer_title">Navigation</h3>
              <ul>
                <li><a href="<?= e(url('annonce')) ?>">Services</a></li>
                <?php if (($_SESSION['user']['role'] ?? '') === 'organisateur'): ?><li><a href="<?= e(url('annonce', 'create')) ?>">Ajouter un service</a></li>
                <li><a href="marketplace_admin.php?c=annonce">Gérer mes services</a></li><?php endif; ?>
                
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="copy-right_text">
      <div class="container">
        <div class="footer_border"></div>
        <p class="copy_right">
          &copy; <?= date('Y') ?> TuniQuest | Template <a href="https://colorlib.com" target="_blank" rel="noopener">Montana by Colorlib</a> | <a href="index.php?page=credits">Crédits photos</a>
        </p>
      </div>
    </div>
  </footer>

  <script src="<?= asset('front/js/vendor/modernizr-3.5.0.min.js') ?>"></script>
  <script src="<?= asset('front/js/vendor/jquery-1.12.4.min.js') ?>"></script>
  <script src="<?= asset('front/js/popper.min.js') ?>"></script>
  <script src="<?= asset('front/js/bootstrap.min.js') ?>"></script>
  <script src="<?= asset('front/js/owl.carousel.min.js') ?>"></script>
  <script src="<?= asset('front/js/isotope.pkgd.min.js') ?>"></script>
  <script src="<?= asset('front/js/waypoints.min.js') ?>"></script>
  <script src="<?= asset('front/js/jquery.counterup.min.js') ?>"></script>
  <script src="<?= asset('front/js/imagesloaded.pkgd.min.js') ?>"></script>
  <script src="<?= asset('front/js/scrollIt.js') ?>"></script>
  <script src="<?= asset('front/js/jquery.scrollUp.min.js') ?>"></script>
  <script src="<?= asset('front/js/wow.min.js') ?>"></script>
  <script src="<?= asset('front/js/nice-select.min.js') ?>"></script>
  <script src="<?= asset('front/js/jquery.slicknav.min.js') ?>"></script>
  <script src="<?= asset('front/js/jquery.magnific-popup.min.js') ?>"></script>
  <script src="<?= asset('front/js/jquery.ajaxchimp.min.js') ?>"></script>
  <script src="<?= asset('front/js/plugins.js') ?>"></script>
  <script src="<?= asset('front/js/main.js') ?>"></script>
  <script src="<?= asset('js/form-validation.js') ?>"></script>
  <?php require TQ_ROOT . '/chatbot/widget.php'; ?>
</body>
</html>
