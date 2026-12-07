<div class="mb-7 flex flex-wrap items-start justify-between gap-6">
  <div>
    <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default">Préférences IA</h2>
    <p class="mb-0 text-muted"><?= count($preferences) ?> profil(s) budgétaires et centres d'intérêt</p>
  </div>
  <div class="flex flex-wrap gap-4 pt-1.5">
    <a class="<?= bkBtn('primary') ?>" href="index.php?c=admin_preference&a=create">+ Nouveau profil</a>
    <a class="<?= bkBtn('outline') ?>" href="index.php?c=admin_planner">Itinéraires IA</a>
  </div>
</div>

<div class="card">
  <div class="card-body px-4 pb-4">
    <div class="overflow-x-auto">
      <table class="table table-striped-odd mb-0 whitespace-nowrap">
        <thead>
          <tr><th>#</th><th>Libellé</th><th>Budget max</th><th>Centres d'intérêt</th><th>Langue</th><th>Itinéraires</th><th class="text-end">Actions</th></tr>
        </thead>
        <tbody>
        <?php if (!$preferences): ?>
          <tr><td colspan="7" class="text-center text-muted">Aucun profil de préférence.</td></tr>
        <?php endif; ?>
        <?php foreach ($preferences as $pref): ?>
          <tr>
            <td><?= (int) $pref['id'] ?></td>
            <td class="font-medium text-default"><?= e($pref['label']) ?></td>
            <td><span class="<?= bkBadge('confirmee') ?>"><?= e(money($pref['default_budget'])) ?></span></td>
            <td><?= e($pref['interests']) ?></td>
            <td><span class="<?= bkBadge('muted') ?>"><?= e(strtoupper($pref['language'])) ?></span></td>
            <td><?= (int) $pref['trip_count'] ?></td>
            <td>
              <div class="flex items-center justify-end gap-2">
                <a class="<?= bkBtn('primary', true) ?>" href="index.php?c=admin_preference&a=edit&id=<?= (int) $pref['id'] ?>">Modifier</a>
                <form method="post" action="index.php?c=admin_preference&a=delete" class="m-0" onsubmit="return confirm('Supprimer ce profil et ses itinéraires associés ?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $pref['id'] ?>">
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
