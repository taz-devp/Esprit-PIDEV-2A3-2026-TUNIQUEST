<?php
$ICON_PREF   = 'M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z';
$ICON_TRIP   = 'M2.01 21L23 12 2.01 3 2 10l15 2-15 2z';
$ICON_BUDGET = 'M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z';
$ICON_COST   = 'M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-5 14H7v-2h7v2zm3-4H7v-2h10v2zm0-4H7V7h10v2z';

$cards = [
    ['Profils préférences',    (int) $stats['prefCount'], $ICON_PREF,   'primary'],
    ['Itinéraires planifiés',  (int) $stats['tripCount'], $ICON_TRIP,   'info'],
    ['Budget moyen (profils)', money($stats['avgBudget']), $ICON_BUDGET, 'warning'],
    ['Coût moyen estimé',      money($stats['avgCost']),   $ICON_COST,   'secondary'],
];
?>
<div class="mb-7 flex flex-wrap items-start justify-between gap-6">
  <div>
    <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default">Back Office — Planification IA</h2>
    <p class="mb-0 text-muted">Gestion des itinéraires et profils de préférences (référence : <?= e(money($dailyCost)) ?> / jour)</p>
  </div>
  <div class="flex flex-wrap gap-4 pt-1.5">
    <a class="<?= bkBtn('primary') ?>" href="index.php?c=admin_planner&a=create">+ Nouvel itinéraire</a>
    <a class="<?= bkBtn('outline') ?>" href="index.php?c=admin_preference">Préférences IA</a>
    <a class="<?= bkBtn('outline') ?>" href="index.php?c=planner">Vue Front Office</a>
  </div>
</div>

<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
  <?php foreach ($cards as [$label, $value, $icon, $color]): ?>
  <div class="card">
    <div class="card-body">
      <div class="flex items-start justify-between gap-2">
        <div>
          <p class="mb-1.5 text-2xl leading-tight font-bold text-default"><?= e($value) ?></p>
          <p class="mb-0 text-muted"><?= e($label) ?></p>
        </div>
        <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" class="shrink-0 text-<?= $color ?>" fill="currentColor" aria-hidden="true" viewBox="0 0 24 24"><path d="<?= $icon ?>"/></svg>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="card mt-3.5">
  <div class="card-body">
    <form method="get" action="index.php" class="flex flex-wrap items-center gap-3">
      <input type="hidden" name="c" value="admin_planner">
      <input type="text" name="q" class="form-control form-control-bordered grow" value="<?= e($search) ?>" placeholder="Rechercher un itinéraire, région, préférence ou étape...">
      <button type="submit" class="<?= bkBtn('primary') ?>">Rechercher</button>
      <?php if ($search !== ''): ?>
        <a href="index.php?c=admin_planner" class="<?= bkBtn('outline') ?>">Réinitialiser</a>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card mt-3.5">
  <div class="card-body px-4 pb-4">
    <div class="px-4">
      <h3 class="card-title mb-1.5">Itinéraires planifiés</h3>
      <p class="card-subtitle mb-0"><?= count($trips) ?> itinéraire(s)</p>
    </div>
    <div class="mt-4.5 overflow-x-auto">
      <table class="table table-striped-odd mb-0 whitespace-nowrap">
        <thead>
          <tr>
            <th>#</th>
            <th>Titre</th>
            <th>Préférence</th>
            <th>Durée</th>
            <th>Coût est.</th>
            <th>Région</th>
            <th>Étapes</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!$trips): ?>
          <tr><td colspan="8" class="text-center text-muted">Aucun itinéraire trouvé.</td></tr>
        <?php endif; ?>
        <?php foreach ($trips as $trip):
            $estCost = (int) $trip['duration'] * (float) $dailyCost;
        ?>
          <tr>
            <td><?= (int) $trip['id'] ?></td>
            <td class="font-medium text-default"><?= e($trip['title']) ?></td>
            <td><?= e($trip['preference_label']) ?></td>
            <td><span class="<?= bkBadge('confirmee') ?>"><?= (int) $trip['duration'] ?> j</span></td>
            <td><?= e(money($estCost)) ?></td>
            <td><?= e($trip['region']) ?></td>
            <td style="white-space: normal; min-width: 220px;"><?= nl2br(e($trip['stops'])) ?></td>
            <td>
              <div class="flex items-center justify-end gap-2">
                <a class="<?= bkBtn('primary', true) ?>" href="index.php?c=admin_planner&a=edit&id=<?= (int) $trip['id'] ?>">Modifier</a>
                <form method="post" action="index.php?c=admin_planner&a=delete" class="m-0" onsubmit="return confirm('Supprimer cet itinéraire ?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $trip['id'] ?>">
                  <button class="<?= bkBtn('danger', true) ?>">Supprimer</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
