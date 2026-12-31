<?php
$durations = array_column($trips, 'duration');
$avg = $durations ? array_sum($durations) / count($durations) : 0;
$cards = [
    ['Itinéraires',       count($trips),                                     'text-primary'],
    ['Régions couvertes', count(array_unique(array_column($trips, 'region'))), 'text-info'],
    ['Durée moyenne',     number_format($avg, 1, ',', ' ') . ' jours',       'text-warning'],
    ['Coût moyen',        money($avg * $dailyCost),                          'text-secondary'],
];
?>
<div class="mb-7 flex flex-wrap items-start justify-between gap-6">
  <div>
    <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default">Itinéraires</h2>
    <p class="mb-0 text-muted">Budget calculé sur <?= e(money($dailyCost)) ?> par jour et par personne</p>
  </div>
  <div class="flex flex-wrap gap-4 pt-1.5">
    <a class="<?= bkBtn('primary') ?>" href="planner.php?c=admin_planner&a=create">+ Nouvel itinéraire</a>
    <a class="<?= bkBtn('outline') ?>" href="planner.php?c=planner">Voir sur le site</a>
  </div>
</div>

<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
  <?php foreach ($cards as [$label, $value, $color]): ?>
  <div class="card"><div class="card-body">
    <p class="mb-1.5 text-2xl leading-tight font-bold <?= $color ?>"><?= e($value) ?></p>
    <p class="mb-0 text-muted"><?= e($label) ?></p>
  </div></div>
  <?php endforeach; ?>
</div>

<div class="card mt-3.5">
  <div class="card-body">
    <form method="get" action="planner.php" class="flex flex-wrap items-center gap-3">
      <input type="hidden" name="c" value="admin_planner">
      <input type="text" name="q" class="form-control form-control-bordered grow" value="<?= e($search) ?>" placeholder="Rechercher un itinéraire, région, préférence ou étape...">
      <button type="submit" class="<?= bkBtn('primary') ?>">Rechercher</button>
      <?php if ($search !== ''): ?>
        <a href="planner.php?c=admin_planner" class="<?= bkBtn('outline') ?>">Réinitialiser</a>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card mt-3.5">
  <div class="card-body px-4 pb-4">
    <div class="px-4">
      <p class="card-subtitle mb-0"><?= count($trips) ?> itinéraire(s)</p>
    </div>
    <div class="mt-4.5 overflow-x-auto">
      <table class="table table-striped-odd mb-0 whitespace-nowrap">
        <thead>
          <tr>
            <th></th>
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
            <td><?= tq_img('', $trip['title'] . ' ' . $trip['region'], (int) $trip['id'], 'guide', 'class="tr-thumb"') ?></td>
            <td class="font-medium text-default" style="white-space:normal"><?= e($trip['title']) ?></td>
            <td style="white-space:normal"><?= e($trip['preference_label']) ?></td>
            <td><span class="<?= bkBadge('confirmee') ?>"><?= (int) $trip['duration'] ?> j</span></td>
            <td><?= e(money($estCost)) ?></td>
            <td style="white-space:normal"><?= e($trip['region']) ?></td>
            <td style="white-space: normal; min-width: 170px;"><?= e(implode(' → ', array_column(Trip::days($trip['stops']), 'lieu'))) ?></td>
            <td>
              <div class="flex items-center justify-end gap-2">
                <a class="<?= bkBtn('primary', true) ?>" href="planner.php?c=admin_planner&a=edit&id=<?= (int) $trip['id'] ?>">Modifier</a>
                <form method="post" action="planner.php?c=admin_planner&a=delete" class="m-0" onsubmit="return confirm('Supprimer cet itinéraire ?');">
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
