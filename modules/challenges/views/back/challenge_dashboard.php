<?php
$extraScripts = '<script src="public/js/challenges.js"></script>';
$cards = [
    ['Total défis',   $stats['total'],   'text-primary'],
    ['Défis actifs',       $stats['actifs'],  'text-info'],
    ['Récompenses',        $stats['rewards'], 'text-warning'],
    ['Preuves à vérifier', $stats['pending'], 'text-secondary'],
];
?>
<div class="mb-7 flex flex-wrap items-start justify-between gap-6">
  <div>
    <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default">Défis &amp; Récompenses</h2>
    <p class="mb-0 text-muted">Gérez vos défis touristiques et leurs récompenses</p>
  </div>
  <div class="flex flex-wrap gap-4 pt-1.5">
    <a class="<?= bkBtn('primary') ?>" href="challenges.php?c=admin_challenge&a=create">+ Nouveau défi</a>
    <a class="<?= bkBtn('outline') ?>" href="challenges.php?c=admin_reward&a=create">+ Nouvelle récompense</a>
    <a class="<?= bkBtn('outline') ?>" href="challenges.php?c=admin_participation">Vérifier les preuves</a>
  </div>
</div>

<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
  <?php foreach ($cards as [$label, $value, $color]): ?>
  <div class="card">
    <div class="card-body">
      <p class="mb-1.5 text-2xl leading-tight font-bold <?= $color ?>" data-cq-count="<?= (int) $value ?>"><?= (int) $value ?></p>
      <p class="mb-0 text-muted"><?= e($label) ?></p>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="card mt-3.5">
  <div class="card-body px-4 pb-4">
    <div class="px-4">
      <h3 class="card-title mb-1.5">Défis visibles sur le site</h3>
      <p class="card-subtitle mb-0">Actifs et non terminés, du plus proche de la fin au plus loin</p>
    </div>
    <div class="mt-4.5 overflow-x-auto">
      <table class="table table-striped-odd mb-0 whitespace-nowrap">
        <thead><tr><th>Titre</th><th>Points</th><th>Fin</th><th>Temps restant</th></tr></thead>
        <tbody>
        <?php if (!$challenges): ?>
          <tr><td colspan="4" class="text-center text-muted">Aucun défi visible pour le moment.</td></tr>
        <?php endif; ?>
        <?php foreach ($challenges as $ch): ?>
          <tr>
            <td class="font-medium text-default"><?= e($ch['titre']) ?></td>
            <td><?= (int) $ch['points'] ?> pts</td>
            <td><?= e(date('d/m/Y', strtotime($ch['date_fin']))) ?></td>
            <td><span class="<?= bkBadge('wait') ?>" data-cq-start="<?= e($ch['date_debut']) ?>" data-cq-end="<?= e($ch['date_fin']) ?>"></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
