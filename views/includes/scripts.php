    <!-- JS here -->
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
    <script src="<?= asset('front/js/gijgo.min.js') ?>"></script>
    <script src="<?= asset('front/js/jquery.ajaxchimp.min.js') ?>"></script>

    <!-- Template Javascript -->
    <script src="<?= asset('front/js/main.js') ?>"></script>
    <!-- TUNIQUEST : datepickers + pre-selection de la ressource dans le modal -->
    <script src="<?= asset('front/js/booking.js') ?>"></script>
    <!-- Scripts partages (affichage/masquage du mot de passe, confirmations...) -->
    <script src="<?= asset('js/user.js') ?>"></script>
    <!-- Validation JS des formulaires (data-validate / data-rules) -->
    <script src="<?= asset('js/validation.js') ?>"></script>

<?php if (!empty($extraScripts)): ?>
    <?= $extraScripts ?>
<?php endif; ?>
</body>

</html>
