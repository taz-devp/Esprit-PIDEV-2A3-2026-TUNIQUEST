<?php
$p = TQ_ROOT . '/modules/events/views/partials/back';
require $p . '/head.php';
?>
<link rel="stylesheet" href="public/css/challenges.css">
<body class="bg-subtle">
<div class="bk-layout">
  <?php require TQ_ROOT . '/core/admin_sidebar.php'; ?>
  <div class="flex min-h-dvh min-w-0 flex-col">
    <?php require $p . '/topbar.php'; ?>
    <main class="grow p-4 sm:p-6 lg:p-8">
      <?php if ($flash): ?>
        <div class="mb-6 rounded-lg px-4 py-3 <?= $flash['type'] === 'success' ? 'bg-info-lighter text-info-darker' : 'bg-secondary-lighter text-secondary-darker' ?>" role="alert"><?= e($flash['msg']) ?></div>
      <?php endif; ?>
      <?= $content ?>
    </main>
    <?php require $p . '/footer.php'; ?>
  </div>
</div>
<?php require $p . '/scripts.php'; ?>
