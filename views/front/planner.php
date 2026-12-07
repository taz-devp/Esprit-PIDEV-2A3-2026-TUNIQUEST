<?php
$val = fn(string $k, string $default = '') => e($editing[$k] ?? $default);
$isEdit = !empty($editing['id']);
$isStaff = currentUser() && in_array(currentUser()['role'], ['admin', 'organisateur'], true);
?>

<div class="tq-page-head">
  <div>
    <h1>Planificateur IA — Itinéraires</h1>
    <p>Coût journalier de référence : <?= e(money($dailyCost)) ?> / jour &middot; <?= count($trips) ?> itinéraire(s)</p>
  </div>
  <div class="tq-actions">
    <a class="tq-btn" href="index.php?c=planner&a=preferences">Préférences</a>
    <?php if ($isStaff): ?>
      <a class="tq-btn" href="index.php?c=admin_planner">Back-Office</a>
    <?php endif; ?>
  </div>
</div>

<div class="tq-card">
  <h2><?= $isEdit ? 'Modifier l\'itinéraire #' . (int) $editing['id'] : 'Nouvel itinéraire' ?></h2>

  <?php if (!$preferences): ?>
    <p style="margin: 0;">
      Aucun profil de préférence disponible.
      <a href="index.php?c=planner&a=preferences">Créez d'abord un profil de préférence</a> pour planifier un itinéraire.
    </p>
  <?php else: ?>
    <form method="post" action="index.php?c=planner&a=store" id="form-trip" data-daily-cost="<?= (float) $dailyCost ?>" novalidate>
      <?= csrf_field() ?>
      <?php if ($isEdit): ?>
        <input type="hidden" name="id" id="tripId" value="<?= (int) $editing['id'] ?>">
      <?php endif; ?>

      <div class="tq-grid tq-cols-4">
        <label class="tq-field"><span class="tq-label">Titre de l'itinéraire</span>
          <input type="text" name="title" id="tripTitle" placeholder="Ex : Circuit Nord &amp; Côtes" value="<?= $val('title') ?>">
          <small class="error-msg"><?= e($errors['title'] ?? '') ?></small>
        </label>
        <label class="tq-field"><span class="tq-label">Profil de préférence</span>
          <select name="preference_id" id="tripPrefId">
            <option value="">-- Choisir --</option>
            <?php foreach ($preferences as $pref):
                $sel = ((int) ($editing['preference_id'] ?? 0) === (int) $pref['id']) ? 'selected' : ''; ?>
              <option value="<?= (int) $pref['id'] ?>"
                      data-budget="<?= (float) $pref['default_budget'] ?>"
                      data-interests="<?= e($pref['interests']) ?>"
                      <?= $sel ?>>
                <?= e($pref['label']) ?> (Max <?= e(money($pref['default_budget'])) ?>)
              </option>
            <?php endforeach; ?>
          </select>
          <small class="error-msg"><?= e($errors['preference_id'] ?? '') ?></small>
        </label>
        <label class="tq-field"><span class="tq-label">Durée (jours)</span>
          <input type="number" name="duration" id="tripDuration" min="1" max="30" value="<?= $val('duration', '3') ?>">
          <small class="error-msg"><?= e($errors['duration'] ?? '') ?></small>
        </label>
        <label class="tq-field"><span class="tq-label">Région</span>
          <input type="text" name="region" id="tripRegion" placeholder="Ex : Nord / Tunis" value="<?= $val('region') ?>">
          <small class="error-msg"><?= e($errors['region'] ?? '') ?></small>
        </label>
        <label class="tq-field tq-span-all"><span class="tq-label">Étapes (stops)</span>
          <textarea name="stops" id="tripStops" rows="4" placeholder="Jour 1 : Tunis &amp; Médina&#10;Jour 2 : Carthage"><?= $val('stops') ?></textarea>
          <small class="error-msg"><?= e($errors['stops'] ?? '') ?></small>
        </label>
      </div>

      <div class="tq-form-foot">
        <div class="tq-actions">
          <button class="tq-btn" type="submit"><?= $isEdit ? 'Mettre à jour' : 'Enregistrer' ?></button>
          <?php if ($isEdit): ?>
            <a class="tq-btn danger" href="index.php?c=planner">Annuler</a>
          <?php endif; ?>
        </div>
        <p class="tq-muted" id="tripCostPreview"></p>
      </div>
    </form>
  <?php endif; ?>
</div>

<div class="tq-card">
  <form method="get" action="index.php" class="tq-search">
    <input type="hidden" name="c" value="planner">
    <input type="text" class="tq-input" name="q" placeholder="Rechercher par titre, région, préférence ou étape" value="<?= e($search) ?>">
    <button class="tq-btn" type="submit">Rechercher</button>
    <?php if ($search !== ''): ?>
      <a class="tq-btn ghost" href="index.php?c=planner">Réinitialiser</a>
    <?php endif; ?>
  </form>
</div>

<div class="tq-card">
  <div class="tq-table-wrap">
    <table class="tq-table">
      <thead>
        <tr><th>#</th><th>Titre</th><th>Préférence</th><th>Durée</th><th>Coût est.</th><th>Région</th><th>Étapes</th><th>Actions</th></tr>
      </thead>
      <tbody>
      <?php if (!$trips): ?>
        <tr><td colspan="8" class="tq-empty">Aucun itinéraire enregistré.</td></tr>
      <?php endif; ?>
      <?php foreach ($trips as $trip):
          $estCost = (int) $trip['duration'] * (float) $dailyCost;
      ?>
        <tr>
          <td><?= (int) $trip['id'] ?></td>
          <td><strong><?= e($trip['title']) ?></strong></td>
          <td>
            <?= e($trip['preference_label']) ?><br>
            <span class="tq-muted"><?= e($trip['interests']) ?></span>
          </td>
          <td><span class="tq-badge violet"><?= (int) $trip['duration'] ?> j</span></td>
          <td><span class="tq-badge ok"><?= e(money($estCost)) ?></span></td>
          <td><?= e($trip['region']) ?></td>
          <td class="tq-pre"><?= e($trip['stops']) ?></td>
          <td>
            <div class="tq-row-actions">
              <a class="tq-btn small" href="index.php?c=planner&edit=<?= (int) $trip['id'] ?>">Modifier</a>
              <form method="post" action="index.php?c=planner&a=delete" onsubmit="return confirm('Supprimer cet itinéraire ?');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $trip['id'] ?>">
                <button class="tq-btn small danger" type="submit">Supprimer</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
