<?php
$val = fn(string $k) => e($event[$k] ?? '');
$dt  = fn(string $k) => e(str_replace(' ', 'T', substr($event[$k] ?? '', 0, 16)));
$lbl = 'mb-1.5 block text-sm font-medium text-default';
$err = 'error-msg mt-1 block min-h-4 text-xs text-secondary-dark';
?>
<div class="mb-7">
  <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default"><?= e($title) ?></h2>
  <p class="mb-0 text-muted">Renseignez les informations de l'événement</p>
</div>

<div class="card max-w-3xl">
  <div class="card-body">
    <form method="post" action="<?= e($action) ?>" id="form-event" enctype="multipart/form-data" novalidate>
      <?= csrf_field() ?>
      <?php if (!empty($event['id'])): ?><input type="hidden" name="id" value="<?= (int) $event['id'] ?>"><?php endif; ?>

      <div class="mb-4">
        <label class="<?= $lbl ?>">Titre
          <input type="text" class="form-control form-control-bordered mt-1.5" name="titre" value="<?= $val('titre') ?>">
          <small class="<?= $err ?>"><?= e($errors['titre'] ?? '') ?></small>
        </label>
      </div>
      <div class="mb-4">
        <label class="<?= $lbl ?>">Description
          <textarea class="form-control form-control-bordered mt-1.5" name="description" rows="4"><?= $val('description') ?></textarea>
        </label>
      </div>
      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label class="<?= $lbl ?>">Date de début
            <input type="datetime-local" class="form-control form-control-bordered mt-1.5" name="date_debut" value="<?= $dt('date_debut') ?>">
            <small class="<?= $err ?>"><?= e($errors['date_debut'] ?? '') ?></small>
          </label>
        </div>
        <div>
          <label class="<?= $lbl ?>">Date de fin
            <input type="datetime-local" class="form-control form-control-bordered mt-1.5" name="date_fin" value="<?= $dt('date_fin') ?>">
            <small class="<?= $err ?>"><?= e($errors['date_fin'] ?? '') ?></small>
          </label>
        </div>
        <div>
          <label class="<?= $lbl ?>">Lieu
            <input type="text" class="form-control form-control-bordered mt-1.5" name="lieu" value="<?= $val('lieu') ?>">
            <small class="<?= $err ?>"><?= e($errors['lieu'] ?? '') ?></small>
          </label>
        </div>
        <div>
          <label class="<?= $lbl ?>">Capacité maximale
            <input type="number" class="form-control form-control-bordered mt-1.5" name="capacite_max" min="1" value="<?= $val('capacite_max') ?>">
            <small class="<?= $err ?>"><?= e($errors['capacite_max'] ?? '') ?></small>
          </label>
        </div>
      </div>
      <div class="mt-4">
        <label class="<?= $lbl ?>">Photo (JPG, PNG, WEBP, 2 Mo max.)
          <input type="file" class="form-control mt-1.5" name="photo" accept="image/jpeg,image/png,image/webp">
        </label>
        <?php if (!empty($event['id'])): ?><img src="<?= e(eventImage((int) $event['id'], $event['titre'])) ?>" alt="" style="max-width:220px;margin-top:8px;border-radius:8px"><?php endif; ?>
      </div>
      <div class="mt-4 flex items-center gap-4">
        <button class="<?= bkBtn('primary') ?>" type="submit">Enregistrer</button>
        <a class="<?= bkBtn('outline') ?>" href="events.php?c=admin_event">Annuler</a>
      </div>
    </form>
  </div>
</div>
