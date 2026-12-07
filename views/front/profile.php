<?php
$u = $profileUser ?? [];
$logs = $logs ?? [];
$totalActions = count($logs);
$isActive = (int) ($u['is_active'] ?? 1) === 1;
$twoFaEnabled = (int) ($u['two_fa_enabled'] ?? 0) === 1;

$profileFields = [
    'nom'       => 'Nom complet',
    'phone'     => 'Téléphone',
    'job_title' => 'Poste',
    'company'   => 'Organisation',
    'bio'       => 'Bio',
];
$filled = 0;
$missing = [];
foreach ($profileFields as $field => $label) {
    if (trim((string) ($u[$field] ?? '')) !== '') {
        $filled++;
    } else {
        $missing[] = $label;
    }
}
$completionRate = (int) round(($filled / count($profileFields)) * 100);
?>

<div class="tq-page-head">
  <div>
    <h1>Profil &amp; Identité Professionnelle</h1>
    <p>Espace personnel &middot; <?= e($u['email'] ?? '') ?></p>
  </div>
  <div class="tq-actions">
    <a class="tq-btn" href="index.php?c=account&a=security">Sécurité &amp; 2FA</a>
    <a class="tq-btn" href="index.php?c=account&a=history">Mon Historique</a>
    <a class="tq-btn" href="index.php?c=registration&a=mine">Mes inscriptions</a>
  </div>
</div>

<div class="tq-grid tq-cols-4" style="margin-bottom: 24px;">
  <div class="tq-card tq-stat">
    <small>Complétion Profil</small>
    <strong><?= $completionRate ?>%</strong>
    <div class="tq-bar"><i style="width: <?= $completionRate ?>%;"></i></div>
    <em><?= $filled ?> / <?= count($profileFields) ?> champs &middot; <?= empty($missing) ? 'Complet' : 'Manque : ' . e(implode(', ', $missing)) ?></em>
  </div>
  <div class="tq-card tq-stat">
    <small>État du Compte</small>
    <strong><?= $isActive ? 'Actif' : 'Inactif' ?></strong>
  </div>
  <div class="tq-card tq-stat">
    <small>Authentification 2FA</small>
    <strong><?= $twoFaEnabled ? 'Activée' : 'Désactivée' ?></strong>
  </div>
  <div class="tq-card tq-stat">
    <small>Actions Enregistrées</small>
    <strong><?= $totalActions ?></strong>
  </div>
</div>

<div class="tq-grid tq-cols-main">
  <div class="tq-card">
    <h2>Modifier mes informations</h2>
    <form method="post" action="index.php?c=account&a=profile" novalidate>
      <?= csrf_field() ?>
      <div class="tq-stack">
        <label class="tq-field"><span class="tq-label">Nom complet</span>
          <input type="text" name="nom" value="<?= e($u['nom'] ?? '') ?>" required>
        </label>
        <label class="tq-field"><span class="tq-label">Téléphone</span>
          <input type="text" name="phone" value="<?= e($u['phone'] ?? '') ?>">
        </label>
        <label class="tq-field"><span class="tq-label">Poste / Titre professionnel</span>
          <input type="text" name="job_title" value="<?= e($u['job_title'] ?? '') ?>">
        </label>
        <label class="tq-field"><span class="tq-label">Organisation / Équipe</span>
          <input type="text" name="company" value="<?= e($u['company'] ?? 'Yalla Dev') ?>">
        </label>
        <label class="tq-field"><span class="tq-label">Bio professionnelle</span>
          <textarea name="bio" rows="4"><?= e($u['bio'] ?? '') ?></textarea>
        </label>
      </div>
      <div class="tq-form-foot" style="justify-content: flex-start;">
        <button type="submit" class="tq-btn">Enregistrer les modifications</button>
      </div>
    </form>
  </div>

  <div>
    <div class="tq-card">
      <h2>Carte d'Identité Pro</h2>
      <p class="tq-kv"><b>Nom :</b> <?= e($u['nom'] ?? '-') ?></p>
      <p class="tq-kv"><b>Poste :</b> <?= e(($u['job_title'] ?? '') !== '' ? $u['job_title'] : 'Non défini') ?></p>
      <p class="tq-kv"><b>Organisation :</b> <?= e(($u['company'] ?? '') !== '' ? $u['company'] : 'Yalla Dev') ?></p>
      <p class="tq-kv"><b>Rôle :</b> <span class="tq-badge violet"><?= e(strtoupper((string) ($u['role'] ?? 'PARTICIPANT'))) ?></span></p>
      <p class="tq-muted" style="margin: 0;"><?= e(($u['bio'] ?? '') !== '' ? $u['bio'] : 'Aucune bio renseignée.') ?></p>
    </div>

    <div class="tq-card">
      <h2>Raccourcis Sécurité &amp; Historique</h2>
      <p class="tq-sub">Gérez votre mot de passe, la double authentification et vos connexions.</p>
      <div class="tq-actions" style="margin-bottom: 16px;">
        <a href="index.php?c=account&a=security" class="tq-btn small">Sécurité &amp; 2FA</a>
        <a href="index.php?c=account&a=history" class="tq-btn small">Voir l'historique</a>
      </div>
      <form method="post" action="index.php?c=account&a=profile" class="tq-inline" onsubmit="return confirm('Confirmer la désactivation de votre compte ?');">
        <?= csrf_field() ?>
        <button type="submit" name="deactivate" value="1" class="tq-btn small danger">Désactiver mon compte</button>
      </form>
    </div>
  </div>
</div>
