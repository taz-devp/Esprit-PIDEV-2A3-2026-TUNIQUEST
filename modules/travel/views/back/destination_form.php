<?php $extraScripts = '<script src="public/js/validation_destination.js"></script>'; ?>
<h2 class="mb-7 text-3xl font-bold text-default"><?= $id === null ? 'Ajouter' : 'Modifier' ?></h2>
<div class="card" style="max-width:700px;">
  <div class="card-body">
    <form method="POST" id="formDestination" novalidate>
      <?= csrf_field() ?>
      <p>
        <label>Nom</label><br>
        <input type="text" name="nom" id="nom" class="form-control form-control-bordered" style="width:100%;" value="<?= e($old['nom'] ?? '') ?>">
        <span style="color:red" id="err-nom"><?= $errors['nom'] ?? '' ?></span>
      </p>
      <p>
        <label>Pays</label><br>
        <input type="text" name="pays" id="pays" class="form-control form-control-bordered" style="width:100%;" value="<?= e($old['pays'] ?? '') ?>">
        <span style="color:red" id="err-pays"><?= $errors['pays'] ?? '' ?></span>
      </p>
      <p>
        <label>Description</label><br>
        <textarea name="description" id="description" rows="4" class="form-control form-control-bordered" style="width:100%;"><?= e($old['description'] ?? '') ?></textarea>
        <span style="color:red" id="err-description"><?= $errors['description'] ?? '' ?></span>
      </p>
      <p>
        <label>Prix moyen (DT)</label><br>
        <input type="text" name="prix_moyen" id="prix_moyen" class="form-control form-control-bordered" style="width:100%;" value="<?= e($old['prix_moyen'] ?? '') ?>">
        <span style="color:red" id="err-prix_moyen"><?= $errors['prix_moyen'] ?? '' ?></span>
      </p>
      <p>
        <label>Image (URL, optionnel)</label><br>
        <input type="text" name="image" id="image" class="form-control form-control-bordered" style="width:100%;" value="<?= e($old['image'] ?? '') ?>">
      </p>
      <div class="flex gap-3">
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <a href="destinations.php?c=admin_destination" class="btn btn-outline-neutral">Annuler</a>
      </div>
    </form>
  </div>
</div>

