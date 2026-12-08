<?php $v = fn(string $k) => e($categorie[$k] ?? ''); ?>
<div class="mb-7">
  <h2 class="mb-2.5 text-4xl leading-[1.2] font-bold text-default"><?= e($title) ?></h2>
  <p class="mb-0 text-muted">Le nom doit être unique.</p>
</div>

<div class="card max-w-2xl">
  <div class="card-body">
    <form method="post" novalidate data-validate action="<?= e($isNew ? url('categorie', 'create') : url('categorie', 'edit', ['id' => $categorie['id_categorie']])) ?>" class="flex flex-col gap-6">
      <?= csrf_field() ?>

      <div>
        <label for="nom_categorie" class="mb-1.5 block text-default">Nom de la catégorie</label>
        <input type="text" id="nom_categorie" name="nom_categorie" value="<?= $v('nom_categorie') ?>" class="form-control form-control-bordered <?= isset($errors['nom_categorie']) ? 'is-invalid-field' : '' ?>" data-rules="required|minlen:3|maxlen:100|letters" placeholder="Ex : Gastronomie" />
        <?= field_error($errors, 'nom_categorie') ?>
      </div>

      <div>
        <label for="description" class="mb-1.5 block text-default">Description (facultative)</label>
        <textarea id="description" name="description" rows="4" class="form-control form-control-bordered <?= isset($errors['description']) ? 'is-invalid-field' : '' ?>" data-rules="maxlen:500"><?= $v('description') ?></textarea>
        <?= field_error($errors, 'description') ?>
      </div>

      <div class="flex gap-4">
        <button type="submit" class="btn btn-primary"><?= $isNew ? 'Ajouter' : 'Enregistrer' ?></button>
        <a href="<?= e(url('categorie')) ?>" class="btn btn-outline-neutral no-underline">Annuler</a>
      </div>
    </form>
  </div>
</div>
