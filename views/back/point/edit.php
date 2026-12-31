<?php
$pageTitle = "Modifier un point d'intérêt";
$pageSubtitle = "Mettez à jour les informations du point d'intérêt";
$active = 'points';
$pageScript = 'validation_point.js';
require __DIR__ . '/../../layouts/back_header.php';
?>

<div class="card" style="max-width:700px;">
  <div class="card-body">
    <form method="POST" id="formPoint" novalidate>
      <p>
        <label>Destination</label><br>
        <select name="id_destination" id="id_destination" class="form-control form-control-bordered" style="width:100%;">
          <option value="">-- Choisir une destination --</option>
          <?php foreach ($destinations as $d): ?>
            <option value="<?= $d['id'] ?>" <?= ($old['id_destination'] ?? '') == $d['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($d['nom']) ?> (<?= htmlspecialchars($d['pays']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <span style="color:red" id="err-id_destination"><?= $errors['id_destination'] ?? '' ?></span>
      </p>
      <p>
        <label>Nom</label><br>
        <input type="text" name="nom" id="nom" class="form-control form-control-bordered" style="width:100%;" value="<?= htmlspecialchars($old['nom'] ?? '') ?>">
        <span style="color:red" id="err-nom"><?= $errors['nom'] ?? '' ?></span>
      </p>
      <p>
        <label>Type</label><br>
        <select name="type" id="type" class="form-control form-control-bordered" style="width:100%;">
          <option value="">-- Choisir un type --</option>
          <?php foreach ($types as $t): ?>
            <option value="<?= htmlspecialchars($t) ?>" <?= ($old['type'] ?? '') === $t ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
          <?php endforeach; ?>
        </select>
        <span style="color:red" id="err-type"><?= $errors['type'] ?? '' ?></span>
      </p>
      <p>
        <label>Description</label><br>
        <textarea name="description" id="description" rows="4" class="form-control form-control-bordered" style="width:100%;"><?= htmlspecialchars($old['description'] ?? '') ?></textarea>
      </p>
      <p>
        <label>Adresse</label><br>
        <input type="text" name="adresse" id="adresse" class="form-control form-control-bordered" style="width:100%;" value="<?= htmlspecialchars($old['adresse'] ?? '') ?>">
      </p>
      <p>
        <label>Prix d'entrée (DT, 0 = gratuit)</label><br>
        <input type="text" name="prix_entree" id="prix_entree" class="form-control form-control-bordered" style="width:100%;" value="<?= htmlspecialchars($old['prix_entree'] ?? '') ?>">
        <span style="color:red" id="err-prix_entree"><?= $errors['prix_entree'] ?? '' ?></span>
      </p>
      <div class="flex gap-3">
        <button type="submit" class="btn btn-primary">Mettre à jour</button>
        <a href="<?= BASE_URL ?>index.php?action=admin_points" class="btn btn-outline-neutral">Annuler</a>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../layouts/back_footer.php'; ?>
