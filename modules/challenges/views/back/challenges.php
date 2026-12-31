<?php $extraScripts = '<script src="public/js/challenges.js"></script>'; ?>
<div class="mb-7 flex flex-wrap items-start justify-between gap-6">
  <div>
    <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default">Gestion des défis</h2>
    <p class="mb-0 text-muted"><span data-cq-total><?= count($challenges) ?></span> défi(s) affiché(s)</p>
  </div>
  <div class="flex flex-wrap gap-4 pt-1.5">
    <a class="<?= bkBtn('primary') ?>" href="challenges.php?c=admin_challenge&a=create">+ Nouveau défi</a>
    <a class="<?= bkBtn('outline') ?>" href="challenges.php?c=admin_reward">Récompenses</a>
  </div>
</div>

<div class="card mb-3.5">
  <div class="card-body">
    <div class="cq-tools">
      <input type="text" class="form-control form-control-bordered" data-cq-search placeholder="Rechercher un défi..." aria-label="Rechercher">
      <select class="form-control form-control-bordered" data-cq-filter="statut" aria-label="Filtrer par statut">
        <option value="">Tous les statuts</option>
        <?php foreach (Challenge::STATUTS as $s): ?><option><?= e($s) ?></option><?php endforeach; ?>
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
            <th data-cq-sortby="titre">Titre</th>
            <th data-cq-sortby="debut">Dates</th>
            <th data-cq-sortby="points">Points</th>
            <th data-cq-sortby="statut">Statut</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody data-cq-list>
        <?php foreach ($challenges as $ch): ?>
          <tr data-cq-item data-titre="<?= e($ch['titre']) ?>" data-debut="<?= e($ch['date_debut']) ?>"
              data-points="<?= (int) $ch['points'] ?>" data-statut="<?= e($ch['statut']) ?>">
            <td>
              <?= tq_img('', $ch['titre'], (int) $ch['id'], 'trophee', 'class="cq-thumb"') ?>
              <span class="font-medium text-default"><?= e($ch['titre']) ?></span>
              <div class="cq-desc text-xs text-muted" title="<?= e($ch['description']) ?>"><?= e($ch['description']) ?></div>
            </td>
            <td><?= e(date('d/m/Y', strtotime($ch['date_debut']))) ?> &rarr; <?= e(date('d/m/Y', strtotime($ch['date_fin']))) ?></td>
            <td><?= (int) $ch['points'] ?> pts</td>
            <td><span class="<?= bkBadge($ch['statut'] === 'Actif' ? 'confirmee' : 'muted') ?>"><?= e($ch['statut']) ?></span></td>
            <td>
              <div class="flex items-center justify-end gap-2">
                <a class="<?= bkBtn('primary', true) ?>" href="challenges.php?c=admin_challenge&a=edit&id=<?= (int) $ch['id'] ?>">Modifier</a>
                <form method="post" action="challenges.php?c=admin_challenge&a=delete" class="m-0" data-cq-confirm="Supprimer le challenge « <?= e($ch['titre']) ?> » ?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $ch['id'] ?>">
                  <button class="<?= bkBtn('danger', true) ?>">Supprimer</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="cq-empty text-center text-muted" data-cq-empty <?= $challenges ? 'hidden' : '' ?>>Aucun défi trouvé.</p>
  </div>
</div>
