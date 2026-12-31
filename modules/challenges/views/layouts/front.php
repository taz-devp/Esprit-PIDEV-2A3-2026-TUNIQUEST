<?php
$p = TQ_ROOT . '/modules/events/views/partials/front';
require $p . '/head.php';
?>
<link rel="stylesheet" href="public/css/travel.css">
<link rel="stylesheet" href="public/css/challenges.css">
<body>
<?php require TQ_ROOT . '/core/header.php'; ?>
<div class="bradcam_area" style="background:linear-gradient(rgba(0,0,0,.35),rgba(0,0,0,.35)),url('public/images/fond.jpg') center/cover no-repeat">
  <h3><?= e($pageTitle) ?></h3>
</div>
<section class="ev-section">
  <div class="container">
    <?php if ($flash): ?><div class="alert <?= e(flashClass($flash['type'])) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>
    <?= $content ?>
  </div>
</section>
<?php require $p . '/footer.php'; require $p . '/scripts.php'; ?>
