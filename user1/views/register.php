<?php
/**
 * views/register.php
 * Expects: $errors (array), $old (array), $csrfToken (string)
 */
ob_start();
$old = $old ?? [];
?>
<div class="card">
    <div class="card-header">
        <h1>Créer un compte</h1>
        <p>Remplissez les informations ci-dessous pour vous inscrire.</p>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?action=register">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '', ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-group">
            <label for="username">Nom d'utilisateur *</label>
            <input type="text" id="username" name="username" required
                   placeholder="3 à 50 caractères (lettres, chiffres, _ ou -)"
                   value="<?= htmlspecialchars($old['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="form-group">
            <label for="email">Adresse Email *</label>
            <input type="email" id="email" name="email" required
                   placeholder="exemple@email.com"
                   value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="form-group">
            <label for="password">Mot de passe (min. 8 caractères) *</label>
            <input type="password" id="password" name="password" required autocomplete="new-password"
                   placeholder="Minimum 8 caractères">
        </div>

        <div class="form-group">
            <label for="password_confirm">Confirmer le mot de passe *</label>
            <input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password"
                   placeholder="Répétez le mot de passe">
        </div>

        <button type="submit" class="btn btn-primary">S'inscrire</button>
    </form>

    <div class="card-footer">
        <p>Déjà un compte ? <a href="index.php?action=login">Se connecter</a></p>
    </div>
</div>
<?php
$content = ob_get_clean();
$title = 'Créer un compte - YallaDev';
require __DIR__ . '/layout.php';