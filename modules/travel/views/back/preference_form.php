<?php $extraScripts = '<script src="public/js/planner-validation.js"></script>'; ?>
<?php
$val = fn(string $k, string $default = '') => e($preference[$k] ?? $default);
$lang = (string) ($preference['language'] ?? 'fr');
$lbl = 'mb-1.5 block text-sm font-medium text-default';
$err = 'error-msg mt-1 block min-h-4 text-xs text-secondary-dark';
?>
<div class="mb-7">
  <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default"><?= e($title) ?></h2>
  <p class="mb-0 text-muted">Définir le budget par défaut, les centres d'intérêt et la langue</p>
</div>

<div class="card max-w-3xl">
  <div class="card-body">
    <form method="post" action="<?= e($action) ?>" id="form-preference" novalidate>
      <?= csrf_field() ?>
      <?php if (!empty($preference['id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $preference['id'] ?>">
      <?php endif; ?>

      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label class="<?= $lbl ?>">Libellé du profil
            <input type="text" class="form-control form-control-bordered mt-1.5" name="label" value="<?= $val('label') ?>">
            <small class="<?= $err ?>"><?= e($errors['label'] ?? '') ?></small>
          </label>
        </div>
        <div>
          <label class="<?= $lbl ?>">Budget par défaut (DT)
            <input type="number" step="0.01" min="1" class="form-control form-control-bordered mt-1.5" name="default_budget" value="<?= $val('default_budget', '500') ?>">
            <small class="<?= $err ?>"><?= e($errors['default_budget'] ?? '') ?></small>
          </label>
        </div>
        <div>
          <label class="<?= $lbl ?>">Centres d'intérêt
            <input type="text" class="form-control form-control-bordered mt-1.5" name="interests" value="<?= $val('interests') ?>">
            <small class="<?= $err ?>"><?= e($errors['interests'] ?? '') ?></small>
          </label>
        </div>
        <div>
          <label class="<?= $lbl ?>">Langue
            <select class="form-control form-control-bordered mt-1.5" name="language">
              <option value="fr" <?= $lang === 'fr' ? 'selected' : '' ?>>FR</option>
              <option value="en" <?= $lang === 'en' ? 'selected' : '' ?>>EN</option>
              <option value="ar" <?= $lang === 'ar' ? 'selected' : '' ?>>AR</option>
            </select>
            <small class="<?= $err ?>"><?= e($errors['language'] ?? '') ?></small>
          </label>
        </div>
      </div>

      <div class="mt-4 flex items-center gap-4">
        <button class="<?= bkBtn('primary') ?>" type="submit">Enregistrer</button>
        <a class="<?= bkBtn('outline') ?>" href="planner.php?c=admin_preference">Annuler</a>
      </div>
    </form>
  </div>
</div>
