<div class="row justify-content-center">
  <div class="col-lg-6 col-md-8">
    <?php if (!empty($errors['global'])): ?><div class="alert alert-danger"><?= e($errors['global']) ?></div><?php endif; ?>
    <form method="post" action="events.php?c=auth&a=login" id="form-login" class="ev-card" novalidate>
      <?= csrf_field() ?>
      <label class="ev-field">Email
        <input type="email" class="form-control" name="email" value="<?= e($email) ?>">
        <small class="error-msg"></small>
      </label>
      <label class="ev-field">Mot de passe
        <input type="password" class="form-control" name="password">
        <small class="error-msg"></small>
      </label>
      <button type="submit" class="ev-btn">Se connecter</button>
      <p class="muted mt-3 mb-0">Pas encore de compte ? <a href="events.php?c=auth&a=register">Inscrivez-vous</a></p>
    </form>
  </div>
</div>
