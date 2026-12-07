<?php
$ICON_EVENT = 'M17 10H7v2h10v-2zm2-7h-1V1h-2v2H8V1H6v2H5c-1.11 0-1.99.9-1.99 2L3 19a2 2 0 0 0 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V8h14v11zm-5-5H7v2h7v-2z';
$ICON_USER  = 'M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z';
$ICON_WAIT  = 'M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.2 14.2L11 13V7h1.5v5.2l4.5 2.7-.8 1.3z';
$ICON_MONEY = 'M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1.41 16.09V20h-2.67v-1.93c-1.71-.36-3.16-1.46-3.27-3.4h1.96c.1 1.05.82 1.87 2.65 1.87 1.96 0 2.4-.98 2.4-1.59 0-.83-.44-1.61-2.67-2.14-2.48-.6-4.18-1.62-4.18-3.67 0-1.72 1.39-2.84 3.11-3.21V4h2.67v1.95c1.86.45 2.79 1.86 2.85 3.39H14.3c-.05-1.11-.64-1.87-2.22-1.87-1.5 0-2.4.68-2.4 1.64 0 .84.65 1.39 2.67 1.91s4.18 1.39 4.18 3.91c-.01 1.83-1.38 2.83-3.12 3.16z';
$cards = [
    ['Événements',           (int) $totaux['evenements'],    $ICON_EVENT, 'primary'],
    ['Inscrits confirmés',   (int) $totaux['confirmes'],     $ICON_USER,  'info'],
    ['En liste d\'attente',  (int) $totaux['attente'],       $ICON_WAIT,  'warning'],
    ['Revenus (billets confirmés)', money($totaux['revenus']), $ICON_MONEY, 'secondary'],
];
?>
<div class="mb-7 flex flex-wrap items-start justify-between gap-6">
  <div>
    <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default">Tableau de bord</h2>
    <p class="mb-0 text-muted">Remplissage, liste d'attente et revenus de vos événements</p>
  </div>
  <div class="flex flex-wrap gap-4 pt-1.5">
    <a class="<?= bkBtn('primary') ?>" href="index.php?c=admin_event&a=create">+ Nouvel événement</a>
    <a class="<?= bkBtn('outline') ?>" href="index.php?c=admin_event">Gérer les événements</a>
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
  <div class="card-body px-4 pb-4">
    <div class="px-4">
      <h3 class="card-title mb-1.5">Remplissage par événement</h3>
      <p class="card-subtitle mb-0"><?= count($stats) ?> événement(s)</p>
    </div>
    <div class="mt-4.5 overflow-x-auto">
      <table class="table table-striped-odd mb-0 whitespace-nowrap">
        <thead>
          <tr>
            <th scope="col">Événement</th>
            <th scope="col">Date</th>
            <th scope="col" class="min-w-48">Remplissage</th>
            <th scope="col">Confirmés</th>
            <th scope="col">Attente</th>
            <th scope="col" class="text-end">Revenus</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!$stats): ?>
          <tr><td colspan="6" class="text-center text-muted">Aucun événement pour le moment.</td></tr>
        <?php endif; ?>
        <?php foreach ($stats as $s):
            $taux = $s['capacite_max'] > 0 ? min(100, round($s['confirmes'] / $s['capacite_max'] * 100)) : 0; ?>
          <tr>
            <td class="font-medium text-default"><?= e($s['titre']) ?></td>
            <td><?= e(formatDate($s['date_debut'])) ?></td>
            <td>
              <div class="flex items-center gap-3">
                <div class="progress grow" role="progressbar" aria-label="Remplissage" aria-valuenow="<?= (int) $taux ?>" aria-valuemin="0" aria-valuemax="100">
                  <div class="progress-bar bg-primary" style="width: <?= (int) $taux ?>%"></div>
                </div>
                <span class="text-xs text-muted"><?= (int) $taux ?> % (<?= (int) $s['confirmes'] ?>/<?= (int) $s['capacite_max'] ?>)</span>
              </div>
            </td>
            <td><?= (int) $s['confirmes'] ?></td>
            <td><?= (int) $s['attente'] ?></td>
            <td class="text-end"><?= e(money($s['revenus'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php if (!empty($plannerStats)): ?>
<div class="card mt-3.5">
  <div class="card-body flex flex-wrap items-center justify-between gap-4">
    <div>
      <h3 class="card-title mb-1.5">Module Planification IA</h3>
      <p class="card-subtitle mb-0">
        <?= (int) $plannerStats['tripCount'] ?> itinéraire(s) planifié(s) &middot;
        <?= (int) $plannerStats['prefCount'] ?> profil(s) de préférences &middot;
        Budget moyen : <?= e(money($plannerStats['avgBudget'])) ?>
      </p>
    </div>
    <div class="flex flex-wrap gap-3">
      <a class="<?= bkBtn('primary', true) ?>" href="index.php?c=admin_planner">Gérer Planification IA</a>
      <a class="<?= bkBtn('outline', true) ?>" href="index.php?c=admin_preference">Préférences IA</a>
    </div>
  </div>
</div>
<?php endif; ?>
