<?php if (!empty($errors['global'])): ?>
  <div class="tq-alert error"><?= e($errors['global']) ?></div>
<?php endif; ?>

<?php if (!empty($pending2fa)): ?>
  <form method="post" action="index.php?c=auth&a=login" class="tq-card" novalidate>
    <?= csrf_field() ?>
    <h1>Vérification 2FA</h1>
    <p class="tq-sub">Saisissez le code à 6 chiffres pour finaliser votre connexion.</p>
    <?php if (!empty($demoCode)): ?>
      <div class="tq-alert info">Code de vérification (démo) : <strong><?= e($demoCode) ?></strong></div>
    <?php endif; ?>
    <label class="tq-field"><span class="tq-label">Code à 6 chiffres</span>
      <input type="text" name="code" maxlength="10" required placeholder="Ex : 123456" autofocus>
    </label>
    <div class="tq-form-foot" style="justify-content: flex-start;">
      <button type="submit" name="verify_2fa" value="1" class="tq-btn">Valider le code</button>
      <button type="submit" name="cancel_2fa" value="1" class="tq-btn danger" formnovalidate>Annuler</button>
    </div>
  </form>
<?php else: ?>
  <form method="post" action="index.php?c=auth&a=login" id="form-login" class="tq-card" novalidate>
    <?= csrf_field() ?>
    <h1>Connexion</h1>
    <p class="tq-sub">Accédez à votre espace TUNIQUEST.</p>
    <div class="tq-stack">
      <label class="tq-field"><span class="tq-label">Email</span>
        <input type="email" name="email" value="<?= e($email) ?>">
        <small class="error-msg"></small>
      </label>
      <label class="tq-field"><span class="tq-label">Mot de passe</span>
        <input type="password" name="password">
        <small class="error-msg"></small>
      </label>
    </div>
    <div class="tq-form-foot" style="margin-top: 20px;">
      <button type="submit" class="tq-btn block">Se connecter</button>
    </div>
    <div class="tq-auth-links">
      <span>Pas encore de compte ? <a href="index.php?c=auth&a=register">Inscrivez-vous</a></span>
      <a href="index.php?c=auth&a=reset">Mot de passe oublié ?</a>
    </div>
  </form>

  <div class="tq-card">
    <h2 style="font-size: 15px;">Comptes de démonstration <span class="tq-muted" style="font-weight: 400;">(mot de passe : <code>password</code>)</span></h2>
    <p class="tq-kv"><b>Admin (Front + Back Office) :</b> admin@test.com</p>
    <p class="tq-kv"><b>Organisateur (Front + Back Office) :</b> orga@test.com</p>
    <p class="tq-kv" style="margin-bottom: 0;"><b>Participant (Front Office) :</b> user@test.com</p>
  </div>
<?php endif; ?>
