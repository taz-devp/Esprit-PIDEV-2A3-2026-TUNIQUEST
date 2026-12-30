<?php /** @var array $assets défini dans head.php */ ?>
<?php if (!empty($assets['built'])): ?>
    <!-- JS compilé de Rhombus (Hummingbird : dropdowns, offcanvas...) -->
<?php foreach ($assets['js'] as $src): ?>
    <script defer src="<?= e($src) ?>"></script>
<?php endforeach; ?>
<?php endif; ?>
    <script src="public/js/validation.js"></script>
    <?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
