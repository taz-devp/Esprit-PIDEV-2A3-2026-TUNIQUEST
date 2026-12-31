<?php $extraScripts = '<script src="public/js/challenges.js"></script>'; ?>
<div class="mb-7 flex flex-wrap items-start justify-between gap-6">
  <div>
    <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default">Gestion des récompenses</h2>
    <p class="mb-0 text-muted"><span data-cq-total><?= count($rewards) ?></span> récompense(s) affichée(s)</p>
  </div>
  <div class="flex flex-wrap gap-4 pt-1.5">
    <a class="<?= bkBtn('primary') ?>" href="challenges.php?c=admin_reward&a=create">+ Nouvelle récompense</a>
    <a class="<?= bkBtn('outline') ?>" href="challenges.php?c=admin_challenge">Défis</a>
  </div>
</div>

<div class="card mb-3.5">
  <div class="card-body">
    <div class="cq-tools">
      <input type="text" class="form-control form-control-bordered" data-cq-search placeholder="Rechercher une récompense..." aria-label="Rechercher">
      <select class="form-control form-control-bordered" data-cq-filter="type" aria-label="Filtrer par type">
        <option value="">Tous les types</option>
        <?php foreach (Reward::TYPES as $t): ?><option><?= e($t) ?></option><?php endforeach; ?>
      </select>
      <button type="button" class="<?= bkBtn('outline') ?>" data-cq-reset>Réinitialiser</button>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-body px-4 pb-4">
    <div class="overflow-x-auto">
      <table class="table table-striped-odd mb-0 whitespace-nowrap">
        <thead>
          <tr>
            <th data-cq-sortby="nom">Nom</th>
            <th data-cq-sortby="points">Points requis</th>
            <th data-cq-sortby="type">Type</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody data-cq-list>
        <?php foreach ($rewards as $r): ?>
          <tr data-cq-item data-nom="<?= e($r['nom']) ?>" data-points="<?= (int) $r['points_requis'] ?>" data-type="<?= e($r['type']) ?>">
            <td>
              <?= tq_img('', $r['nom'], (int) $r['id'], 'cadeau', 'class="cq-thumb"') ?>
              <span class="font-medium text-default"><?= e($r['nom']) ?></span>
              <div class="cq-desc text-xs text-muted" title="<?= e($r['description']) ?>"><?= e($r['description']) ?></div>
            </td>
            <td><?= (int) $r['points_requis'] ?> pts</td>
            <td><span class="<?= bkBadge('wait') ?>"><?= e($r['type']) ?></span></td>
            <td>
              <div class="flex items-center justify-end gap-2">
                <a class="<?= bkBtn('primary', true) ?>" href="challenges.php?c=admin_reward&a=edit&id=<?= (int) $r['id'] ?>">Modifier</a>
                <form method="post" action="challenges.php?c=admin_reward&a=delete" class="m-0" data-cq-confirm="Supprimer la récompense « <?= e($r['nom']) ?> » ?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                  <button class="<?= bkBtn('danger', true) ?>">Supprimer</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="cq-empty text-center text-muted" data-cq-empty <?= $rewards ? 'hidden' : '' ?>>Aucune récompense trouvée.</p>
  </div>
</div>
