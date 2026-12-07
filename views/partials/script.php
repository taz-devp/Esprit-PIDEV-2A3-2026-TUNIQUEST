<!-- ======== All Javascript files linkup ======== -->
<script src="<?= asset('js/rhombus.js') ?>"></script>
<script src="<?= asset('js/user.js') ?>"></script>
<script src="<?= asset('js/validation.js') ?>"></script>
<?php if (!empty($extraScripts)): ?>
    <?= $extraScripts ?>
<?php endif; ?>
</body>
</html>
