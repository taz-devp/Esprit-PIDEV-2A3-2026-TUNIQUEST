<?php
$val = fn(string $k, string $default = '') => e($editing[$k] ?? $default);
$isEdit = !empty($editing['id']);
$lang = (string) ($editing['language'] ?? 'fr');
$isStaff = currentUser() && in_array(currentUser()['role'], ['admin', 'organisateur'], true);
?>

<div class="tq-page-head">
  <div>
    <h1>Planificateur IA — Préférences</h1>
    <p>Définir les profils budgétaires et centres d'intérêt</p>
  </div>
  <div class="tq-actions">
    <a class="tq-btn" href="index.php?c=planner">Itinéraires</a>
    <?php if ($isStaff): ?>
      <a class="tq-btn" href="index.php?c=admin_preference">Back-Office</a>
    <?php endif; ?>
  </div>
</div>

<div class="tq-card">
  <?php if ($isEdit): ?>
    <h2>Modifier le profil #<?= (int) $editing['id'] ?></h2>
  <?php endif; ?>
  <form method="post" action="index.php?c=planner&a=storepref" id="form-preference" novalidate>
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
      <input type="hidden" name="id" value="<?= (int) $editing['id'] ?>">
    <?php endif; ?>

    <div class="tq-grid tq-cols-pref">
      <label class="tq-field"><span class="tq-label">Libellé du profil</span>
        <input type="text" name="label" placeholder="Ex : Culture &amp; Détente" value="<?= $val('label') ?>">
        <small class="error-msg"><?= e($errors['label'] ?? '') ?></small>
      </label>
      <label class="tq-field"><span class="tq-label">Budget par défaut (DT)</span>
        <input type="number" step="0.01" min="1" name="default_budget" value="<?= $val('default_budget', '500') ?>">
        <small class="error-msg"><?= e($errors['default_budget'] ?? '') ?></small>
      </label>
      <label class="tq-field"><span class="tq-label">Centres d'intérêt</span>
        <input type="text" name="interests" placeholder="Ex : Plages, Médina, Gastronomie" value="<?= $val('interests') ?>">
        <small class="error-msg"><?= e($errors['interests'] ?? '') ?></small>
      </label>
      <label class="tq-field"><span class="tq-label">Langue</span>
        <select name="language">
          <option value="fr" <?= $lang === 'fr' ? 'selected' : '' ?>>FR</option>
          <option value="en" <?= $lang === 'en' ? 'selected' : '' ?>>EN</option>
          <option value="ar" <?= $lang === 'ar' ? 'selected' : '' ?>>AR</option>
        </select>
        <small class="error-msg"><?= e($errors['language'] ?? '') ?></small>
      </label>
    </div>

    <div class="tq-form-foot" style="justify-content: flex-start;">
      <button class="tq-btn" type="submit"><?= $isEdit ? 'Mettre à jour' : 'Ajouter' ?></button>
      <?php if ($isEdit): ?>
        <a class="tq-btn danger" href="index.php?c=planner&a=preferences">Annuler</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="tq-card">
  <div class="tq-table-wrap">
    <table class="tq-table">
      <thead>
        <tr><th>#</th><th>Libellé</th><th>Budget</th><th>Intérêts</th><th>Langue</th><th>Actions</th></tr>
      </thead>
      <tbody>
      <?php if (!$preferences): ?>
        <tr><td colspan="6" class="tq-empty">Aucun profil de préférence.</td></tr>
      <?php endif; ?>
      <?php foreach ($preferences as $pref): ?>
        <tr>
          <td><?= (int) $pref['id'] ?></td>
          <td><?= e($pref['label']) ?></td>
          <td><?= e(money($pref['default_budget'])) ?></td>
          <td><?= e($pref['interests']) ?></td>
          <td><?= e(strtoupper($pref['language'])) ?></td>
          <td>
            <div class="tq-row-actions">
              <a class="tq-btn small" href="index.php?c=planner&a=preferences&edit=<?= (int) $pref['id'] ?>">Modifier</a>
              <form method="post" action="index.php?c=planner&a=deletepref" onsubmit="return confirm('Supprimer ce profil et ses itinéraires associés ?');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $pref['id'] ?>">
                <button class="tq-btn small danger" type="submit">Supprimer</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
