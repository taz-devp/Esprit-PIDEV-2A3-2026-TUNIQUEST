<?php
/**
 * Layout "coque TUNIQUEST" : sidebar + topbar + contenu + pied de page.
 * Utilisé par les vues listées dans appViews() (core/helpers.php) :
 * profil, sécurité, historique, mes inscriptions, itinéraires et préférences IA.
 *
 * Variables fournies par render() : $pageTitle, $currentPage, $content, $user, $flash
 */
require_once __DIR__ . '/../partials/app/head.php';
?>
<body class="tq">
<div class="tq-app">
    <?php require __DIR__ . '/../partials/app/sidebar.php'; ?>

    <div class="tq-main-col">
        <?php require __DIR__ . '/../partials/app/topbar.php'; ?>

        <main class="tq-content">
            <?php if ($flash): ?>
                <div class="tq-alert <?= e(tqFlashClass($flash['type'])) ?>" role="alert"><?= e($flash['msg']) ?></div>
            <?php endif; ?>
            <?= $content ?>
        </main>

        <?php require __DIR__ . '/../partials/app/footer.php'; ?>
    </div>
</div>
<script src="public/js/app-shell.js"></script>
<script src="public/js/validation.js"></script>
<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
