<?php
/**
 * Layout BACK OFFICE (template Rhombus / Hummingbird + Tailwind).
 * Même principe que le front : un seul fichier assemble head, sidebar, topbar, footer, scripts.
 *
 * Variables attendues (fournies par render()) : $pageTitle, $currentPage, $content, $user, $flash
 */
require_once __DIR__ . '/../partials/back/head.php';
?>
<body class="bg-subtle">
    <div class="lg:grid lg:grid-cols-[var(--sidebar-width)_1fr]">
        <?php require_once __DIR__ . '/../partials/back/sidebar.php'; ?>

        <div class="flex min-h-dvh min-w-0 flex-col">
            <?php require_once __DIR__ . '/../partials/back/topbar.php'; ?>

            <main class="grow p-4 sm:p-6 lg:p-8">
                <?php if ($flash): ?>
                    <div class="mb-6 rounded-lg px-4 py-3 <?= $flash['type'] === 'success' ? 'bg-info-lighter text-info-darker' : 'bg-secondary-lighter text-secondary-darker' ?>" role="alert">
                        <?= e($flash['msg']) ?>
                    </div>
                <?php endif; ?>
                <?= $content ?>
            </main>

            <?php require_once __DIR__ . '/../partials/back/footer.php'; ?>
        </div>
    </div>
<?php require_once __DIR__ . '/../partials/back/scripts.php'; ?>
