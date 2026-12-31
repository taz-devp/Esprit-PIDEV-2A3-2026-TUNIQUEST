<?php $extraScripts = '<script src="public/js/validation_point.js"></script>'; ?>
<h2 class="mb-7 text-3xl font-bold text-default"><?= $id === null ? 'Ajouter' : 'Modifier' ?></h2>
<div class="card" style="max-width:700px;">
  <div class="card-body">
    <form method="POST" id="formPoint" novalidate>
      <?= csrf_field() ?>
      <p>
        <label>Destination</label><br>
        <select name="id_destination" id="id_destination" class="form-control form-control-bordered" style="width:100%;">
          <option value="">-- Choisir une destination --</option>
          <?php foreach ($destinations as $d): ?>
            <option value="<?= $d['id'] ?>" <?= ($old['id_destination'] ?? '') == $d['id'] ? 'selected' : '' ?>>
              <?= e($d['nom']) ?> (<?= e($d['pays']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <span style="color:red" id="err-id_destination"><?= $errors['id_destination'] ?? '' ?></span>
      </p>
      <p>
        <label>Nom</label><br>
        <input type="text" name="nom" id="nom" class="form-control form-control-bordered" style="width:100%;" value="<?= e($old['nom'] ?? '') ?>">
        <span style="color:red" id="err-nom"><?= $errors['nom'] ?? '' ?></span>
      </p>
      <p>
        <label>Type</label><br>
        <select name="type" id="type" class="form-control form-control-bordered" style="width:100%;">
          <option value="">-- Choisir un type --</option>
          <?php foreach ($types as $t): ?>
            <option value="<?= e($t) ?>" <?= ($old['type'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
          <?php endforeach; ?>
        </select>
        <span style="color:red" id="err-type"><?= $errors['type'] ?? '' ?></span>
      </p>
      <p>
        <label>Description</label><br>
        <textarea name="description" id="description" rows="4" class="form-control form-control-bordered" style="width:100%;"><?= e($old['description'] ?? '') ?></textarea>
      </p>
      <p>
        <label>Adresse</label><br>
        <input type="text" name="adresse" id="adresse" class="form-control form-control-bordered" style="width:100%;" value="<?= e($old['adresse'] ?? '') ?>">
      </p>
      <p>
        <label>Prix d'entrée (DT, 0 = gratuit)</label><br>
        <input type="text" name="prix_entree" id="prix_entree" class="form-control form-control-bordered" style="width:100%;" value="<?= e($old['prix_entree'] ?? '') ?>">
        <span style="color:red" id="err-prix_entree"><?= $errors['prix_entree'] ?? '' ?></span>
      </p>
      <div class="flex gap-3">
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <a href="destinations.php?c=admin_point" class="btn btn-outline-neutral">Annuler</a>
      </div>
    </form>
  </div>
</div>

