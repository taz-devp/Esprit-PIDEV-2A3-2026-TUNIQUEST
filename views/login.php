<?php
/**
 * views/login.php (stand-in de test, basé sur le workshop 4.4 + CSRF 7.4)
 * Expects: $errors (array), $csrfToken (string)
 */
ob_start();
?>
<div class="container">
    <h1>Log in</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?action=login">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <label for="email">Email address</label>
        <input type="email" id="email" name="email" required autocomplete="email">

        <label for="password">Password</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">

        <button type="submit">Log in</button>
    </form>
</div>
<?php
$content = ob_get_clean();
$title = 'Log in - TuniQuest';
require __DIR__ . '/layout.php';
