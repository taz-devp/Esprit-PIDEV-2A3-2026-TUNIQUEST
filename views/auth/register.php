<form method="post" action="index.php?c=auth&a=register" id="form-register" class="tq-card" novalidate>
  <?= csrf_field() ?>
  <h1>Inscription</h1>
  <p class="tq-sub">Créez votre compte pour réserver des événements et planifier vos itinéraires.</p>
  <div class="tq-stack">
    <label class="tq-field"><span class="tq-label">Nom</span>
      <input type="text" name="nom" value="<?= e($data['nom']) ?>">
      <small class="error-msg"><?= e($errors['nom'] ?? '') ?></small>
    </label>
    <label class="tq-field"><span class="tq-label">Email</span>
      <input type="email" name="email" value="<?= e($data['email']) ?>">
      <small class="error-msg"><?= e($errors['email'] ?? '') ?></small>
    </label>
    <label class="tq-field"><span class="tq-label">Mot de passe (6 caractères min.)</span>
      <input type="password" name="password">
      <small class="error-msg"><?= e($errors['password'] ?? '') ?></small>
    </label>
  </div>
  <div class="tq-form-foot" style="margin-top: 20px;">
    <button type="submit" class="tq-btn block">S'inscrire</button>
  </div>
  <div class="tq-auth-links">
    <span>Déjà un compte ? <a href="index.php?c=auth&a=login">Connectez-vous</a></span>
  </div>
</form>
