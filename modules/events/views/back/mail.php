<div class="mb-7">
  <h2 class="mb-2.5 text-3xl font-bold text-default">Configuration e-mail</h2>
  <p class="mb-0 text-muted">Utilisez un « mot de passe d'application » Google, pas votre mot de passe habituel.</p>
</div>
<div class="card max-w-3xl"><div class="card-body">
  <form method="post" action="events.php?c=admin_mail&a=save">
    <?= csrf_field() ?>
    <p><label class="block">Adresse Gmail</label><input type="email" class="form-control" name="email" required value="<?= e(!empty($cfg['enabled']) ? $cfg['username'] : '') ?>"></p>
    <p><label class="block">Mot de passe d'application (16 caractères)</label><input type="password" class="form-control" name="password" required autocomplete="off"></p>
    <button class="<?= bkBtn('primary') ?>" type="submit">Enregistrer et envoyer un test</button>
  </form>
</div></div>
