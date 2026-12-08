<div class="mb-7 flex flex-wrap items-start justify-between gap-6">
  <div>
    <h2 class="mb-2.5 text-4xl leading-[1.2] font-bold text-default">Catégories</h2>
    <p class="mb-0 text-muted"><?= count($categories) ?> catégorie(s)</p>
  </div>
  <div class="pt-1.5">
    <a href="<?= e(url('categorie', 'create')) ?>" class="btn btn-primary no-underline">+ Nouvelle catégorie</a>
  </div>
</div>

<div class="card">
  <div class="card-body px-4 pb-4">
    <div class="overflow-x-auto">
      <table class="table table-striped-odd mb-0">
        <thead>
          <tr>
            <th scope="col" class="w-12">#</th>
            <th scope="col">Nom</th>
            <th scope="col">Description</th>
            <th scope="col">Annonces</th>
            <th scope="col" class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($categories as $c): ?>
          <tr>
            <td><?= (int) $c['id_categorie'] ?></td>
            <td class="font-medium text-default"><?= e($c['nom_categorie']) ?></td>
            <td class="text-muted"><?= e($c['description'] ?? '') ?></td>
            <td><span class="badge badge-secondary"><?= (int) $c['nb_annonces'] ?></span></td>
            <td class="text-end">
              <div class="flex items-center justify-end gap-4">
                <a class="link link-primary link-hover" href="<?= e(url('categorie', 'edit', ['id' => $c['id_categorie']])) ?>">Modifier</a>
                <form method="post" action="<?= e(url('categorie', 'delete')) ?>" data-confirm="Supprimer cette catégorie ?" class="m-0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $c['id_categorie'] ?>" />
                  <button type="submit" class="cursor-pointer text-secondary hover:underline">Supprimer</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$categories): ?><tr><td colspan="5" class="text-center text-muted">Aucune catégorie.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
