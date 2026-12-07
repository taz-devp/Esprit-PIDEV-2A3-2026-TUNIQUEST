<?php
$pageTitle = "Modifier une destination";
$pageSubtitle = "Mettez à jour les informations de la destination";
$active = 'destinations';
$pageScript = 'validation_destination.js';
require __DIR__ . '/../../layouts/back_header.php';
?>

<div class="card" style="max-width:700px;">
  <div class="card-body">
    <form method="POST" id="formDestination" novalidate>
      <p>
        <label>Nom</label><br>
        <input type="text" name="nom" id="nom" class="form-control form-control-bordered" style="width:100%;" value="<?= htmlspecialchars($old['nom'] ?? '') ?>">
        <span style="color:red" id="err-nom"><?= $errors['nom'] ?? '' ?></span>
      </p>
      <p>
        <label>Pays</label><br>
        <input type="text" name="pays" id="pays" class="form-control form-control-bordered" style="width:100%;" value="<?= htmlspecialchars($old['pays'] ?? '') ?>">
        <span style="color:red" id="err-pays"><?= $errors['pays'] ?? '' ?></span>
      </p>
      <p>
        <label>Description</label><br>
        <textarea name="description" id="description" rows="4" class="form-control form-control-bordered" style="width:100%;"><?= htmlspecialchars($old['description'] ?? '') ?></textarea>
        <span style="color:red" id="err-description"><?= $errors['description'] ?? '' ?></span>
      </p>
      <p>
        <label>Prix moyen (DT)</label><br>
        <input type="text" name="prix_moyen" id="prix_moyen" class="form-control form-control-bordered" style="width:100%;" value="<?= htmlspecialchars($old['prix_moyen'] ?? '') ?>">
        <span style="color:red" id="err-prix_moyen"><?= $errors['prix_moyen'] ?? '' ?></span>
      </p>
      <p>
        <label>Image (URL, optionnel)</label><br>
        <input type="text" name="image" id="image" class="form-control form-control-bordered" style="width:100%;" value="<?= htmlspecialchars($old['image'] ?? '') ?>">
      </p>
      <div class="flex gap-3">
        <button type="submit" class="btn btn-primary">Mettre à jour</button>
        <a href="<?= BASE_URL ?>index.php?action=admin_destinations" class="btn btn-outline-neutral">Annuler</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../layouts/back_footer.php'; ?>
