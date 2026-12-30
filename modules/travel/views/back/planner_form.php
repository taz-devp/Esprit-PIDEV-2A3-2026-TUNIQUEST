<?php $extraScripts = '<script src="public/js/planner-validation.js"></script>'; ?>
<?php
$val = fn(string $k, string $default = '') => e($trip[$k] ?? $default);
$lbl = 'mb-1.5 block text-sm font-medium text-default';
$err = 'error-msg mt-1 block min-h-4 text-xs text-secondary-dark';
?>
<div class="mb-7">
  <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default"><?= e($title) ?></h2>
  <p class="mb-0 text-muted">Coût journalier de référence : <?= e(money($dailyCost)) ?> / jour</p>
</div>

<div class="card max-w-3xl">
  <div class="card-body">
    <?php if (!$preferences): ?>
      <p class="mb-4 text-muted">Aucun profil de préférence disponible. Créez d'abord un profil pour planifier un itinéraire.</p>
      <a class="<?= bkBtn('primary') ?>" href="planner.php?c=admin_preference&a=create">+ Nouveau profil</a>
      <a class="<?= bkBtn('outline') ?>" href="planner.php?c=admin_planner">Retour</a>
    <?php else: ?>
      <form method="post" action="<?= e($action) ?>" id="form-trip" data-daily-cost="<?= (float) $dailyCost ?>" novalidate>
        <?= csrf_field() ?>
        <?php if (!empty($trip['id'])): ?>
          <input type="hidden" name="id" id="tripId" value="<?= (int) $trip['id'] ?>">
        <?php endif; ?>

        <div class="grid gap-4 sm:grid-cols-2">
          <div>
            <label class="<?= $lbl ?>">Titre de l'itinéraire
              <input type="text" class="form-control form-control-bordered mt-1.5" name="title" id="tripTitle" value="<?= $val('title') ?>">
              <small class="<?= $err ?>"><?= e($errors['title'] ?? '') ?></small>
            </label>
          </div>
          <div>
            <label class="<?= $lbl ?>">Profil de préférence
              <select class="form-control form-control-bordered mt-1.5" name="preference_id" id="tripPrefId">
                <option value="">-- Choisir --</option>
                <?php foreach ($preferences as $pref):
                    $sel = ((int) ($trip['preference_id'] ?? 0) === (int) $pref['id']) ? 'selected' : ''; ?>
                  <option value="<?= (int) $pref['id'] ?>"
                          data-budget="<?= (float) $pref['default_budget'] ?>"
                          data-interests="<?= e($pref['interests']) ?>"
                          <?= $sel ?>>
                    <?= e($pref['label']) ?> (Max <?= e(money($pref['default_budget'])) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
              <small class="<?= $err ?>"><?= e($errors['preference_id'] ?? '') ?></small>
            </label>
          </div>
          <div>
            <label class="<?= $lbl ?>">Durée (jours)
              <input type="number" class="form-control form-control-bordered mt-1.5" name="duration" id="tripDuration" min="1" max="30" value="<?= $val('duration', '3') ?>">
              <small class="<?= $err ?>"><?= e($errors['duration'] ?? '') ?></small>
            </label>
          </div>
          <div>
            <label class="<?= $lbl ?>">Région
              <input type="text" class="form-control form-control-bordered mt-1.5" name="region" id="tripRegion" value="<?= $val('region') ?>">
              <small class="<?= $err ?>"><?= e($errors['region'] ?? '') ?></small>
            </label>
          </div>
        </div>

        <div class="mb-4">
          <label class="<?= $lbl ?>">Programme
            <textarea class="form-control form-control-bordered mt-1.5" name="stops" id="tripStops" rows="4"><?= $val('stops') ?></textarea>
            <small class="<?= $err ?>"><?= e($errors['stops'] ?? '') ?></small>
          </label>
          <p class="mb-0 text-xs text-muted">Une ligne par jour. Cliquez sur un lieu pour l'ajouter au jour suivant :</p>
          <div class="tr-suggest" data-tr-places>
            <?php foreach ($places as $place): ?><button type="button"><?= e($place) ?></button><?php endforeach; ?>
          </div>
        </div>

        <p class="mb-4 text-xs text-muted" id="tripCostPreview"></p>

        <div class="mt-4 flex items-center gap-4">
          <button class="<?= bkBtn('primary') ?>" type="submit">Enregistrer</button>
          <a class="<?= bkBtn('outline') ?>" href="planner.php?c=admin_planner">Annuler</a>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>
