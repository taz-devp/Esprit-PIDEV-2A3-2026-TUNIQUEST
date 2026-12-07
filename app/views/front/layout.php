<!doctype html>
<html class="no-js" lang="fr">
<head>
  <meta charset="utf-8">
  <meta http-equiv="x-ua-compatible" content="ie=edge">
  <title><?= e($title ?? 'Marketplace') ?> – Marketplace</title>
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
  <header>
    <div class="header-area">
      <div id="sticky-header" class="main-header-area">
        <div class="container-fluid p-0">
          <div class="row align-items-center no-gutters">
            <div class="col-xl-5 col-lg-6">
              <div class="main-menu d-none d-lg-block">
                <nav>
                  <ul id="navigation">
                    <li><a class="active" href="<?= e(url('annonce')) ?>">Annonces</a></li>
                    <li><a href="<?= e(url('annonce', 'create')) ?>">Déposer une annonce</a></li>
                    <li><a href="<?= e(PUBLIC_URL . '/admin/index.php') ?>">Espace admin</a></li>
                  </ul>
                </nav>
              </div>
            </div>
            <div class="col-xl-2 col-lg-2">
              <div class="logo-img">
                <a href="<?= e(url('annonce')) ?>"><img src="<?= asset('front/img/logo.png') ?>" alt="Marketplace"></a>
              </div>
            </div>
            <div class="col-xl-5 col-lg-4 d-none d-lg-block">
              <div class="book_room">
                <div class="book_btn d-none d-lg-block">
                  <a href="<?= e(url('annonce', 'create')) ?>">Déposer une annonce</a>
                </div>
              </div>
            </div>
            <div class="col-12"><div class="mobile_menu d-block d-lg-none"></div></div>
          </div>
        </div>
      </div>
    </div>
  </header>
  <!-- header-end -->

  <!-- bradcam_area_start -->
  <div class="bradcam_area breadcam_bg_1">
    <h3><?= e($title ?? 'Marketplace') ?></h3>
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
              <h3 class="footer_title">Marketplace</h3>
              <p class="footer_text">Découvrez et publiez des expériences et services touristiques.</p>
            </div>
          </div>
          <div class="col-xl-4 col-md-6">
            <div class="footer_widget">
              <h3 class="footer_title">Navigation</h3>
              <ul>
                <li><a href="<?= e(url('annonce')) ?>">Annonces</a></li>
                <li><a href="<?= e(url('annonce', 'create')) ?>">Déposer une annonce</a></li>
                <li><a href="<?= e(PUBLIC_URL . '/admin/index.php') ?>">Espace admin</a></li>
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
          &copy; <?= date('Y') ?> Marketplace | Template <a href="https://colorlib.com" target="_blank" rel="noopener">Montana by Colorlib</a>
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
  <script src="<?= asset('front/js/plugins.js') ?>"></script>
  <script src="<?= asset('front/js/main.js') ?>"></script>
  <script src="<?= asset('js/form-validation.js') ?>"></script>
</body>
</html>
