<?php
// Aucun contrôle HTML ici (pas de required / min / maxlength) : tout est dans public/js/challenges.js
$extraScripts = '<script src="public/js/challenges.js"></script>';
$val = fn(string $k, string $default = '') => e($challenge[$k] ?? $default);
$statut = (string) ($challenge['statut'] ?? 'Actif');
$lbl = 'mb-1.5 block text-sm font-medium text-default';
$err = 'error-msg mt-1 block min-h-4 text-xs text-secondary-dark';
?>
<div class="mb-7">
  <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default"><?= e($title) ?></h2>
  <p class="mb-0 text-muted">Titre, période et points à gagner</p>
</div>

<div class="card max-w-3xl">
  <div class="card-body">
    <form method="post" action="<?= e($action) ?>" id="form-challenge" novalidate>
      <?= csrf_field() ?>
      <?php if (!empty($challenge['id'])): ?>
        <input type="hidden" name="id" value="<?= (int) $challenge['id'] ?>">
      <?php endif; ?>

      <label class="<?= $lbl ?>">Titre
        <input type="text" class="form-control form-control-bordered mt-1.5" name="titre" value="<?= $val('titre') ?>" placeholder="Ex : Découvrir la médina">
        <small class="<?= $err ?>"><?= e($errors['titre'] ?? '') ?></small>
      </label>

      <label class="<?= $lbl ?>">Description
        <textarea class="form-control form-control-bordered mt-1.5" name="description" rows="4" data-cq-counter="1000" placeholder="Décrivez les étapes ou le but du défi..."><?= $val('description') ?></textarea>
        <small class="<?= $err ?>"><?= e($errors['description'] ?? '') ?></small>
      </label>

      <div class="grid gap-4 sm:grid-cols-2">
        <label class="<?= $lbl ?>">Date de début
          <input type="date" class="form-control form-control-bordered mt-1.5" name="date_debut" value="<?= $val('date_debut') ?>">
          <small class="<?= $err ?>"><?= e($errors['date_debut'] ?? '') ?></small>
        </label>
        <label class="<?= $lbl ?>">Date de fin
          <input type="date" class="form-control form-control-bordered mt-1.5" name="date_fin" value="<?= $val('date_fin') ?>">
          <small class="<?= $err ?>"><?= e($errors['date_fin'] ?? '') ?></small>
        </label>
        <label class="<?= $lbl ?>">Points à gagner
          <input type="text" inputmode="numeric" class="form-control form-control-bordered mt-1.5" name="points" value="<?= $val('points', '100') ?>">
          <small class="<?= $err ?>"><?= e($errors['points'] ?? '') ?></small>
        </label>
        <label class="<?= $lbl ?>">Statut
          <select class="form-control form-control-bordered mt-1.5" name="statut">
            <option value="">-- Choisir --</option>
            <?php foreach (Challenge::STATUTS as $s): ?>
              <option value="<?= e($s) ?>" <?= $statut === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
          </select>
          <small class="<?= $err ?>"><?= e($errors['statut'] ?? '') ?></small>
        </label>
      </div>

      <div class="mt-4 flex items-center gap-4">
        <button class="<?= bkBtn('primary') ?>" type="submit">Enregistrer</button>
        <a class="<?= bkBtn('outline') ?>" href="challenges.php?c=admin_challenge">Annuler</a>
      </div>
    </form>
  </div>
</div>
