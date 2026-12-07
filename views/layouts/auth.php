<?php
/**
 * Layout des pages d'authentification (connexion, inscription, mot de passe oublié).
 * Même identité visuelle que la coque TUNIQUEST, mais sans sidebar (utilisateur non connecté).
 *
 * Variables fournies par render() : $pageTitle, $currentPage, $content, $user, $flash
 */
require_once __DIR__ . '/../partials/app/head.php';
?>
<body class="tq">
<div class="tq-auth">
    <header class="tq-auth-top">
        <a href="index.php?c=event" class="tq-brand">
            <img src="public/images/Logo.svg" width="24" height="24" alt="">
            TUNIQUEST
        </a>
        <div class="tq-actions">
            <?php if ($currentPage !== 'login'): ?>
                <a class="tq-btn ghost small" href="index.php?c=auth&a=login">Connexion</a>
            <?php endif; ?>
            <?php if ($currentPage !== 'register'): ?>
                <a class="tq-btn small" href="index.php?c=auth&a=register">Inscription</a>
            <?php endif; ?>
        </div>
    </header>

    <main class="tq-auth-body">
        <div class="tq-auth-box">
            <?php if ($flash): ?>
                <div class="tq-alert <?= e(tqFlashClass($flash['type'])) ?>" role="alert"><?= e($flash['msg']) ?></div>
            <?php endif; ?>
            <?= $content ?>
        </div>
    </main>

    <?php require __DIR__ . '/../partials/app/footer.php'; ?>
</div>
<script src="public/js/app-shell.js"></script>
<script src="public/js/validation.js"></script>
<?php if (!empty($extraScripts)) echo $extraScripts; ?>
</body>
</html>
