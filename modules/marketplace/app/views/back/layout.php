<!doctype html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($title ?? '') ?> – Back Office Services</title>
  <link rel="icon" type="image/svg+xml" href="<?= asset('back/images/Logo.svg') ?>" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" />
  <link rel="stylesheet" href="<?= asset('back/admin.css') ?>" />
</head>
<body class="bg-subtle">
<div class="lg:grid lg:grid-cols-[var(--sidebar-width)_1fr]">

  <!-- Sidebar (Rhombus) -->
  <?php require TQ_ROOT . '/core/admin_sidebar.php'; ?>

  <div class="flex min-h-dvh min-w-0 flex-col">
    <!-- Topbar (Rhombus) -->
    <header class="sticky top-0 z-10 flex h-(--topbar-height) items-center gap-4 border-b border-default bg-default px-4 sm:px-6 lg:px-8">
      <button type="button" class="btn btn-icon size-auto p-0 text-muted lg:hidden"
              data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Ouvrir la navigation">
        <?= icon('menu') ?>
      </button>
      <h1 class="sr-only"><?= e($title ?? '') ?></h1>

      <form class="hidden w-full max-w-75 md:block" role="search" action="<?= e(SELF) ?>" method="get">
        <input type="hidden" name="c" value="annonce" />
        <div class="input-group-icon">
          <?= icon('search', 'form-control-icon-start start-2 text-muted', 18) ?>
          <input type="search" name="q" class="form-control h-8 py-0 ps-7.5" placeholder="Rechercher un service..." aria-label="Rechercher" />
        </div>
      </form>

      <div class="ms-auto flex items-center gap-4 lg:-me-2">
        <div class="dropdown ms-2.5">
          <button type="button" class="flex items-center gap-2 text-start" data-bs-toggle="dropdown" aria-expanded="false">
            <img src="<?= asset('back/images/joseph.webp') ?>" alt="" class="size-8 rounded-full object-cover" />
            <span class="hidden leading-tight sm:block">
              <span class="block text-sm text-default"><?= e($_SESSION['user']['nom'] ?? '') ?></span>
              <span class="block text-xs text-muted"><?= ($_SESSION['user']['role'] ?? '') === 'admin' ? 'Administrateur' : 'Organisateur' ?></span>
            </span>
          </button>
          <div class="dropdown-menu dropdown-menu-end">
            <a class="dropdown-item" href="<?= e(PUBLIC_URL . '/marketplace.php') ?>">Voir le site</a>
          </div>
        </div>
      </div>
    </header>

    <main class="grow p-4 sm:p-6 lg:p-8">
      <?php if (!empty($flash)): ?>
        <div role="alert" class="mb-6 rounded-lg px-4 py-3 <?= $flash['type'] === 'success' ? 'bg-info-lighter text-info-darker' : 'bg-danger-lighter text-danger-darker' ?>">
          <?= e($flash['message']) ?>
        </div>
      <?php endif; ?>
      <?= $content ?>
    </main>

    <footer class="mt-auto flex flex-col items-center justify-between gap-2 px-4 pb-6 text-muted sm:flex-row sm:px-6 lg:px-8">
      <p class="mb-0">Back Office – Services</p>
      <p class="mb-0">Thème <a href="https://themewagon.com" target="_blank" rel="noopener" class="link link-primary link-hover font-medium">Rhombus / ThemeWagon</a></p>
    </footer>
  </div>
</div>
<script defer src="<?= asset('back/admin.js') ?>"></script>
<script defer src="<?= asset('js/form-validation.js') ?>"></script>
</body>
</html>
