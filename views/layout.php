<?php
/**
 * Layout principal - assemble les blocs communs et injecte le contenu propre a chaque page ($content).
 *
 * Variables fournies par Controller::render() :
 *   $title          string  - titre de l'onglet <title>
 *   $currentPage    string  - cle de la page courante (menu actif)
 *   $layoutMode     string  - 'front' (template Montana) ou 'back' (back-office Rhombus)
 *   $content        string  - HTML de la page (deja rendu)
 *   $extraScripts   string  - JS specifique a la page (optionnel)
 *   $authUser, $recentActivity - uniquement en mode back (sidebar + header)
 *   $bookingResources, $flashes - uniquement en mode front (modal de reservation, messages flash)
 */
$layoutMode = $layoutMode ?? 'front';
?>
<?php if ($layoutMode === 'back'): ?>

    <?php require_once __DIR__ . '/partials/head.php'; ?>
    <div class="rb-shell">
        <?php require_once __DIR__ . '/partials/sidebar.php'; ?>
        <div class="rb-main">
            <?php require_once __DIR__ . '/partials/header.php'; ?>
            <main class="rb-content">
                <?php foreach (($flashes ?? []) as $f): ?>
                    <div class="alert <?= $f['type'] === 'error' ? 'alert-danger' : ($f['type'] === 'success' ? 'alert-success' : 'alert-info') ?>"><?= e($f['message']) ?></div>
                <?php endforeach; ?>
                <?= $content ?? '' ?>
            </main>
            <?php require_once __DIR__ . '/partials/footer.php'; ?>
        </div>
    </div>
    <?php require_once __DIR__ . '/partials/script.php'; ?>

<?php else: ?>

    <?php require_once __DIR__ . '/includes/head.php'; ?>
    <?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <?= $content ?? '' ?>

    <?php require_once __DIR__ . '/includes/footer.php'; ?>
    <?php require_once __DIR__ . '/includes/booking_modal.php'; ?>
    <?php require __DIR__ . '/../chatbot/widget.php'; ?>
    <?php require_once __DIR__ . '/includes/scripts.php'; ?>

<?php endif; ?>
