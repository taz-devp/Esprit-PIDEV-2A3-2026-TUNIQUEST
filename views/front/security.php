<?php
$u = $profileUser ?? [];
$twoFaEnabled = (int) ($u['two_fa_enabled'] ?? 0) === 1;
?>

<div class="tq-page-head">
  <div>
    <h1>Sécurité &amp; 2FA</h1>
    <p>Mot de passe et authentification à deux facteurs</p>
  </div>
  <div class="tq-actions">
    <a class="tq-btn" href="index.php?c=account&a=profile">Mon Profil</a>
    <a class="tq-btn" href="index.php?c=account&a=history">Mon Historique</a>
  </div>
</div>

<div class="tq-grid tq-cols-2" style="align-items: start;">
  <div class="tq-card">
    <h2>Changer mon mot de passe</h2>
    <form method="post" action="index.php?c=account&a=security" id="form-password" novalidate>
      <?= csrf_field() ?>
      <div class="tq-stack">
        <label class="tq-field"><span class="tq-label">Mot de passe actuel</span>
          <input type="password" name="current_password" required>
          <small class="error-msg"></small>
        </label>
        <label class="tq-field"><span class="tq-label">Nouveau mot de passe (min 6 caractères)</span>
          <input type="password" name="new_password" minlength="6" required>
          <small class="error-msg"></small>
        </label>
      </div>
      <div class="tq-form-foot" style="justify-content: flex-start;">
        <button type="submit" name="change_password" value="1" class="tq-btn">Mettre à jour le mot de passe</button>
      </div>
    </form>
  </div>

  <div class="tq-card">
    <h2>Authentification à 2 facteurs (2FA)</h2>
    <p>
      Statut actuel :
      <span class="tq-badge <?= $twoFaEnabled ? 'ok' : 'muted' ?>"><?= $twoFaEnabled ? 'Activée' : 'Désactivée' ?></span>
    </p>
    <p class="tq-muted">
      Lorsque la 2FA est activée, un code de vérification à 6 chiffres est demandé lors de votre connexion.
    </p>
    <form method="post" action="index.php?c=account&a=security">
      <?= csrf_field() ?>
      <button type="submit" name="toggle_2fa" value="1" class="tq-btn <?= $twoFaEnabled ? 'danger' : '' ?>">
        <?= $twoFaEnabled ? 'Désactiver la 2FA' : 'Activer la 2FA' ?>
      </button>
    </form>
  </div>
</div>
