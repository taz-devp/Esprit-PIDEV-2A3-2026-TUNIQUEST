<div class="mb-7 flex flex-wrap items-start justify-between gap-6">
  <div>
    <h2 class="mb-2.5 text-4xl leading-[1.2] font-bold text-default">Tableau de bord</h2>
    <p class="mb-0 text-muted">Vue d'ensemble du module Marketplace</p>
  </div>
  <div class="flex flex-wrap gap-4 pt-1.5">
    <a href="<?= e(url('categorie', 'create')) ?>" class="btn btn-outline-neutral no-underline">+ Catégorie</a>
    <a href="<?= e(url('annonce', 'create')) ?>" class="btn btn-primary no-underline">+ Annonce</a>
  </div>
</div>

<?php
$cards = [
    ['Annonces au total', $stats['annonces'],   'description',     'primary'],
    ['Annonces actives',  $stats['actives'],    'trending-up',     'info'],
    ['Annonces expirées', $stats['expirees'],   'briefcase-check', 'secondary'],
    ['Catégories',        $stats['categories'], 'view-quilt',      'warning'],
];
?>
<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
  <?php foreach ($cards as [$label, $value, $ico, $color]): ?>
    <div class="card">
      <div class="card-body">
        <div class="flex items-start justify-between gap-2">
          <div>
            <p class="mb-1.5 text-2xl leading-tight font-bold text-default"><?= (int) $value ?></p>
            <p class="mb-0 whitespace-nowrap text-muted"><?= e($label) ?></p>
          </div>
          <?= icon($ico, 'shrink-0 text-' . $color, 26) ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="card mt-3.5">
  <div class="card-body px-4 pb-4">
    <div class="flex items-start justify-between px-4">
      <h3 class="card-title mb-0">Dernières annonces</h3>
      <a href="<?= e(url('annonce')) ?>" class="link link-primary link-hover">Tout voir</a>
    </div>
    <div class="mt-4.5 overflow-x-auto">
      <table class="table table-striped-odd mb-0 whitespace-nowrap">
        <thead>
          <tr><th scope="col">Titre</th><th scope="col">Catégorie</th><th scope="col">Prix</th><th scope="col">État</th></tr>
        </thead>
        <tbody>
        <?php foreach ($recent as $a): ?>
          <tr>
            <td><?= e($a['titre']) ?></td>
            <td><?= e($a['nom_categorie']) ?></td>
            <td><?= e(money($a['prix'])) ?></td>
            <td><span class="badge <?= $a['etat'] === 'expiree' ? 'badge-secondary' : 'badge-info' ?>"><?= e(Annonce::etatLabel($a['etat'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$recent): ?><tr><td colspan="4" class="text-center text-muted">Aucune annonce pour le moment.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
