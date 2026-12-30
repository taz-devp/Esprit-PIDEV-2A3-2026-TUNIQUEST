<div class="mb-7 flex flex-wrap items-center justify-between gap-4">
  <h2 class="mb-0 text-3xl font-bold text-default">Points d’intérêt</h2>
  <a class="<?= bkBtn('primary') ?>" href="destinations.php?c=admin_point&a=add">+ Ajouter un point</a>
</div>
<div class="card"><div class="card-body px-4 pb-4"><div class="overflow-x-auto">
  <table class="table table-striped-odd mb-0 whitespace-nowrap">
    <thead><tr><th>Nom</th><th>Type</th><th>Destination</th><th>Adresse</th><th>Entrée</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    <?php if (!$points): ?><tr><td colspan="6" class="text-center text-muted">Aucun élément.</td></tr><?php endif; ?>
    <?php foreach ($points as $p): ?>
      <tr><td><?= e($p['nom']) ?></td><td><?= e($p['type']) ?></td><td><?= e($p['destination_nom']) ?></td><td><?= e($p['adresse']) ?></td><td><?= e(money($p['prix_entree'])) ?></td>
        <td><div class="flex items-center justify-end gap-2">
            <a class="<?= bkBtn('primary', true) ?>" href="destinations.php?c=admin_point&a=edit&id=<?= (int) $p['id'] ?>">Modifier</a>
            <form method="post" action="destinations.php?c=admin_point&a=delete" class="m-0" onsubmit="return confirm('Supprimer ce point d’intérêt ?');">
              <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
              <button class="<?= bkBtn('danger', true) ?>">Supprimer</button>
            </form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div></div></div>
