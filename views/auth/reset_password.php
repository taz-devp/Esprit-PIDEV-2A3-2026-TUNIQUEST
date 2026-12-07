<?php if (!empty($error)): ?>
  <div class="tq-alert error"><?= e($error) ?></div>
<?php endif; ?>
<?php if (!empty($message)): ?>
  <div class="tq-alert info"><?= e($message) ?></div>
<?php endif; ?>

<form method="post" action="index.php?c=auth&a=reset" class="tq-card" novalidate>
  <?= csrf_field() ?>
  <h1>Mot de passe oublié</h1>
  <p class="tq-sub">Générez un token de réinitialisation pour votre compte.</p>
  <label class="tq-field"><span class="tq-label">Votre email</span>
    <input type="email" name="email" required>
  </label>
  <div class="tq-form-foot" style="margin-top: 20px;">
    <button type="submit" name="request_token" value="1" class="tq-btn block">Générer le token</button>
  </div>
</form>

<form method="post" action="index.php?c=auth&a=reset" class="tq-card" novalidate>
  <?= csrf_field() ?>
  <h2>Appliquer le nouveau mot de passe</h2>
  <div class="tq-stack">
    <label class="tq-field"><span class="tq-label">Token reçu</span>
      <input type="text" name="token" value="<?= e($tokenGenerated) ?>" required>
    </label>
    <label class="tq-field"><span class="tq-label">Nouveau mot de passe (6 caractères min.)</span>
      <input type="password" name="new_password" minlength="6" required>
    </label>
  </div>
  <div class="tq-form-foot" style="margin-top: 20px;">
    <button type="submit" name="apply_reset" value="1" class="tq-btn block">Réinitialiser</button>
  </div>
  <div class="tq-auth-links">
    <a href="index.php?c=auth&a=login">&larr; Retour à la connexion</a>
  </div>
</form>
