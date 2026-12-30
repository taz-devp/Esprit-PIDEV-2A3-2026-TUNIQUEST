<div class="mb-7 flex flex-wrap items-center justify-between gap-4">
  <h2 class="mb-0 text-3xl font-bold text-default">Destinations</h2>
  <a class="<?= bkBtn('primary') ?>" href="destinations.php?c=admin_destination&a=add">+ Ajouter une destination</a>
</div>
<div class="card mb-3.5"><div class="card-body">
  <form method="get" action="destinations.php" class="flex flex-wrap items-center gap-3">
    <input type="hidden" name="c" value="admin_destination">
    <input class="form-control form-control-bordered grow" name="q" value="<?= e($search) ?>" placeholder="Rechercher par nom ou pays...">
    <button class="<?= bkBtn('primary') ?>">Rechercher</button>
    <a class="<?= bkBtn('outline') ?>" href="destinations.php?c=admin_destination">Réinitialiser</a>
  </form>
</div></div>
<div class="card"><div class="card-body px-4 pb-4"><div class="overflow-x-auto">
  <table class="table table-striped-odd mb-0 whitespace-nowrap">
    <thead><tr><th>Nom</th><th>Pays</th><th>Prix moyen</th><th>Points</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    <?php if (!$destinations): ?><tr><td colspan="5" class="text-center text-muted">Aucun élément.</td></tr><?php endif; ?>
    <?php foreach ($destinations as $d): ?>
      <tr><td><?= e($d['nom']) ?></td><td><?= e($d['pays']) ?></td><td><?= e($d['prix_moyen']) ?> DT</td><td><?= (int) $d['nb_points'] ?></td>
        <td><div class="flex items-center justify-end gap-2">
            <a class="<?= bkBtn('primary', true) ?>" href="destinations.php?c=admin_destination&a=edit&id=<?= (int) $d['id'] ?>">Modifier</a>
            <form method="post" action="destinations.php?c=admin_destination&a=delete" class="m-0" onsubmit="return confirm('Supprimer cette destination ?');">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
              <button class="<?= bkBtn('danger', true) ?>">Supprimer</button>
            </form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div></div></div>
