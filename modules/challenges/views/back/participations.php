<?php
$extraScripts = '<script src="public/js/challenges.js"></script>';
$badge = ['En attente' => 'wait', 'En cours' => 'muted', 'Validé' => 'confirmee', 'Refusé' => 'muted'];
?>
<div class="mb-7 flex flex-wrap items-start justify-between gap-6">
  <div>
    <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default">Participations aux défis</h2>
    <p class="mb-0 text-muted"><span data-cq-total><?= count($participations) ?></span> participation(s) &middot; vérifiez les preuves pour donner les points</p>
  </div>
</div>

<div class="card mb-3.5"><div class="card-body"><div class="cq-tools">
  <input type="text" class="form-control form-control-bordered" data-cq-search placeholder="Rechercher un voyageur ou un défi..." aria-label="Rechercher">
  <select class="form-control form-control-bordered" data-cq-filter="statut" aria-label="Filtrer par statut">
    <option value="">Tous les statuts</option>
    <?php foreach (Participation::STATUTS as $s): ?><option><?= e($s) ?></option><?php endforeach; ?>
  </select>
  <button type="button" class="<?= bkBtn('outline') ?>" data-cq-reset>Réinitialiser</button>
</div></div></div>

<div data-cq-list>
<?php foreach ($participations as $p): ?>
  <div class="card mb-3.5" data-cq-item data-titre="<?= e($p['titre'] . ' ' . $p['full_name']) ?>" data-statut="<?= e($p['statut']) ?>">
    <div class="card-body cq-review">
      <?= tq_img($p['photo'], $p['titre'], (int) $p['challenge_id'], 'trophee') ?>
      <div>
        <span class="<?= bkBadge($badge[$p['statut']]) ?>"><?= e($p['statut']) ?></span>
        <h3 class="card-title mb-1.5"><?= e($p['titre']) ?></h3>
        <p class="mb-2 text-muted"><?= e($p['full_name']) ?> &middot; <?= e($p['email']) ?> &middot; <?= (int) ($p['points'] ?: $p['points_defi']) ?> points</p>
        <p class="mb-2"><?= $p['preuve'] ? nl2br(e($p['preuve'])) : 'Aucune preuve envoyée pour le moment.' ?></p>
        <?php if ($p['photo']): ?><p class="mb-2"><a class="link link-primary" href="<?= e($p['photo']) ?>" target="_blank" rel="noopener">Ouvrir la photo</a></p><?php endif; ?>
        <?php if ($p['commentaire']): ?><p class="mb-2 text-muted">Refus : <?= e($p['commentaire']) ?></p><?php endif; ?>
        <?php if ($p['statut'] === 'En attente'): ?>
          <div class="cq-decide">
            <form method="post" action="challenges.php?c=admin_participation&a=approve">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
              <button class="<?= bkBtn('primary') ?>" type="submit">Valider (+<?= (int) $p['points_defi'] ?> pts)</button>
            </form>
            <form method="post" action="challenges.php?c=admin_participation&a=refuse" data-cq-refuse novalidate>
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
              <div><input class="form-control form-control-bordered" type="text" name="commentaire" placeholder="Raison du refus" aria-label="Raison du refus"><small class="error-msg text-xs text-secondary-dark"></small></div>
              <button class="<?= bkBtn('danger') ?>" type="submit">Refuser</button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
<p class="cq-empty text-center text-muted" data-cq-empty <?= $participations ? 'hidden' : '' ?>>Aucune participation trouvée.</p>

<div class="card">
  <div class="card-body px-4 pb-4">
    <h3 class="card-title mb-1.5 px-4">Récompenses échangées</h3>
    <div class="overflow-x-auto">
      <table class="table table-striped-odd mb-0 whitespace-nowrap">
        <thead><tr><th>Code</th><th>Récompense</th><th>Voyageur</th><th>Points</th><th class="text-end">Statut</th></tr></thead>
        <tbody>
        <?php if (!$claims): ?><tr><td colspan="5" class="text-center text-muted">Aucun échange pour le moment.</td></tr><?php endif; ?>
        <?php foreach ($claims as $c): ?>
          <tr>
            <td class="font-medium text-default"><?= e($c['code']) ?></td><td><?= e($c['nom']) ?></td><td><?= e($c['full_name']) ?></td><td><?= (int) $c['points'] ?></td>
            <td class="text-end">
              <?php if ($c['statut'] === 'Remis'): ?><span class="<?= bkBadge('confirmee') ?>">Remis</span>
              <?php else: ?>
                <form method="post" action="challenges.php?c=admin_participation&a=deliver" class="m-0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button class="<?= bkBtn('primary', true) ?>" type="submit">Marquer comme remis</button></form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
