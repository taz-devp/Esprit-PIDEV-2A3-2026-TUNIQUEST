<div class="row justify-content-center">
  <div class="col-lg-6 col-md-8">
    <form method="post" action="events.php?c=auth&a=register" id="form-register" class="ev-card" novalidate>
      <?= csrf_field() ?>
      <label class="ev-field">Nom
        <input type="text" class="form-control" name="nom" value="<?= e($data['nom']) ?>">
        <small class="error-msg"><?= e($errors['nom'] ?? '') ?></small>
      </label>
      <label class="ev-field">Email
        <input type="email" class="form-control" name="email" value="<?= e($data['email']) ?>">
        <small class="error-msg"><?= e($errors['email'] ?? '') ?></small>
      </label>
      <label class="ev-field">Mot de passe
        <input type="password" class="form-control" name="password">
        <small class="error-msg"><?= e($errors['password'] ?? '') ?></small>
      </label>
      <ul class="pw-rules">
        <li data-rule=".{8,}">8 caractères minimum</li>
        <li data-rule="[A-Z]">Une majuscule</li>
        <li data-rule="[a-z]">Une minuscule</li>
        <li data-rule="\d">Un chiffre</li>
        <li data-rule="[^A-Za-z0-9\s]">Un caractère spécial (* # @ ! ...)</li>
        <li data-rule="^\S+$">Aucun espace</li>
      </ul>
      <button type="submit" class="ev-btn">S'inscrire</button>
    </form>
  </div>
</div>
