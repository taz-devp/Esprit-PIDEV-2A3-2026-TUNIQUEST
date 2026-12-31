<?php
$val = fn(string $k) => e($category[$k] ?? '');
$dt  = fn(string $k) => e(str_replace(' ', 'T', substr($category[$k] ?? '', 0, 16)));
$lbl = 'mb-1.5 block text-sm font-medium text-default';
$err = 'error-msg mt-1 block min-h-4 text-xs text-secondary-dark';
?>
<div class="mb-7">
  <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default"><?= e($title) ?></h2>
  <p class="mb-0 text-muted">Événement : <?= e($event['titre']) ?></p>
</div>

<div class="card max-w-3xl">
  <div class="card-body">
    <form method="post" action="<?= e($action) ?>" id="form-category" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">
      <?php if (!empty($category['id'])): ?><input type="hidden" name="id" value="<?= (int) $category['id'] ?>"><?php endif; ?>

      <div class="grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2">
          <label class="<?= $lbl ?>">Nom (ex. First Release, Second Release, Last Release, VIP)
            <input type="text" class="form-control form-control-bordered mt-1.5" name="nom" value="<?= $val('nom') ?>">
            <small class="<?= $err ?>"><?= e($errors['nom'] ?? '') ?></small>
          </label>
        </div>
        <div>
          <label class="<?= $lbl ?>">Prix (DT, 0 = gratuit)
            <input type="text" class="form-control form-control-bordered mt-1.5" name="prix" value="<?= $val('prix') ?>">
            <small class="<?= $err ?>"><?= e($errors['prix'] ?? '') ?></small>
          </label>
        </div>
        <div>
          <label class="<?= $lbl ?>">Quantité de billets
            <input type="number" class="form-control form-control-bordered mt-1.5" name="quantite" min="1" value="<?= $val('quantite') ?>">
            <small class="<?= $err ?>"><?= e($errors['quantite'] ?? '') ?></small>
          </label>
        </div>
        <div>
          <label class="<?= $lbl ?>">Début de la vente
            <input type="datetime-local" class="form-control form-control-bordered mt-1.5" name="vente_debut" value="<?= $dt('vente_debut') ?>">
            <small class="<?= $err ?>"><?= e($errors['vente_debut'] ?? '') ?></small>
          </label>
        </div>
        <div>
          <label class="<?= $lbl ?>">Fin de la vente (avant le début de l'événement : <?= e(formatDate($event['date_debut'])) ?>)
            <input type="datetime-local" class="form-control form-control-bordered mt-1.5" name="vente_fin" value="<?= $dt('vente_fin') ?>">
            <small class="<?= $err ?>"><?= e($errors['vente_fin'] ?? '') ?></small>
          </label>
        </div>
      </div>
      <div class="mt-4 flex items-center gap-4">
        <button class="<?= bkBtn('primary') ?>" type="submit">Enregistrer</button>
        <a class="<?= bkBtn('outline') ?>" href="events.php?c=admin_category&event_id=<?= (int) $event['id'] ?>">Annuler</a>
      </div>
    </form>
  </div>
</div>
