<?php
// Aucun contrôle HTML ici (pas de required / min / maxlength) : tout est dans public/js/challenges.js
$extraScripts = '<script src="public/js/challenges.js"></script>';
$val = fn(string $k, string $default = '') => e($reward[$k] ?? $default);
$type = (string) ($reward['type'] ?? '');
$lbl = 'mb-1.5 block text-sm font-medium text-default';
$err = 'error-msg mt-1 block min-h-4 text-xs text-secondary-dark';
?>
<div class="mb-7">
  <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default"><?= e($title) ?></h2>
  <p class="mb-0 text-muted">Nom, type et points requis</p>
</div>

<div class="card max-w-3xl">
  <div class="card-body">
    <form method="post" action="<?= e($action) ?>" id="form-reward" novalidate>
      <?= csrf_field() ?>
      <?php if (!empty($reward['id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $reward['id'] ?>">
      <?php endif; ?>

      <label class="<?= $lbl ?>">Nom
        <input type="text" class="form-control form-control-bordered mt-1.5" name="nom" value="<?= $val('nom') ?>" placeholder="Ex : Visite guidée gratuite">
        <small class="<?= $err ?>"><?= e($errors['nom'] ?? '') ?></small>
      </label>

      <label class="<?= $lbl ?>">Description
        <textarea class="form-control form-control-bordered mt-1.5" name="description" rows="4" data-cq-counter="1000" placeholder="Description de la récompense..."><?= $val('description') ?></textarea>
        <small class="<?= $err ?>"><?= e($errors['description'] ?? '') ?></small>
      </label>

      <div class="grid gap-4 sm:grid-cols-2">
        <label class="<?= $lbl ?>">Points requis
          <input type="text" inputmode="numeric" class="form-control form-control-bordered mt-1.5" name="points_requis" value="<?= $val('points_requis', '100') ?>">
          <small class="<?= $err ?>"><?= e($errors['points_requis'] ?? '') ?></small>
        </label>
        <label class="<?= $lbl ?>">Type
          <select class="form-control form-control-bordered mt-1.5" name="type">
            <option value="">-- Choisir --</option>
            <?php foreach (Reward::TYPES as $t): ?>
              <option value="<?= e($t) ?>" <?= $type === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
          </select>
          <small class="<?= $err ?>"><?= e($errors['type'] ?? '') ?></small>
        </label>
      </div>

      <div class="mt-4 flex items-center gap-4">
        <button class="<?= bkBtn('primary') ?>" type="submit">Enregistrer</button>
        <a class="<?= bkBtn('outline') ?>" href="challenges.php?c=admin_reward">Annuler</a>
      </div>
    </form>
  </div>
</div>
