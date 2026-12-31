<div class="mb-7 flex flex-wrap items-start justify-between gap-6">
  <div>
    <h2 class="mb-2.5 text-4xl leading-[1.2] font-bold text-default">Services</h2>
    <p class="mb-0 text-muted"><?= count($annonces) ?> résultat(s)</p>
  </div>
  <div class="pt-1.5">
    <?php if (($_SESSION['user']['role'] ?? '') === 'organisateur'): ?><a href="<?= e(url('annonce', 'create')) ?>" class="btn btn-primary no-underline">+ Nouveau service</a><?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card-body px-4 pb-4">
    <form method="get" action="<?= e(SELF) ?>" class="mb-4 flex flex-wrap items-center gap-3 px-4">
      <input type="hidden" name="c" value="annonce" />
      <input type="search" name="q" value="<?= e($filters['q']) ?>" class="form-control form-control-bordered w-64" placeholder="Titre ou localisation" aria-label="Recherche" />
      <select name="categorie" class="form-select w-56" aria-label="Catégorie">
        <option value="">Toutes les catégories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int) $c['id_categorie'] ?>" <?= (int) $filters['categorie'] === (int) $c['id_categorie'] ? 'selected' : '' ?>><?= e($c['nom_categorie']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="statut" class="form-select w-56" aria-label="Statut">
        <option value="">Tous les statuts</option>
        <option value="publiee" <?= $filters['statut'] === 'publiee' ? 'selected' : '' ?>>Publiés</option>
        <option value="en_attente" <?= $filters['statut'] === 'en_attente' ? 'selected' : '' ?>>En attente de modération</option>
      </select>
      <button type="submit" class="btn btn-outline-neutral">Filtrer</button>
    </form>

    <div class="overflow-x-auto">
      <table class="table table-striped-odd mb-0 whitespace-nowrap">
        <thead>
          <tr>
            <th scope="col" class="w-12">#</th>
            <th scope="col">Titre</th>
            <th scope="col">Catégorie</th>
            <th scope="col">Prix</th>
            <th scope="col">Période</th>
            <th scope="col">Localisation</th>
            <th scope="col">État</th>
            <th scope="col" class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($annonces as $a): ?>
          <tr>
            <td><?= (int) $a['id_annonce'] ?></td>
            <td class="max-w-72 truncate" title="<?= e($a['titre']) ?>"><?= e($a['titre']) ?>
              <?php if ($a['statut'] === 'en_attente'): ?>
                <span class="badge badge-warning" title="<?= e((string) $a['note_moderation']) ?>">En attente</span>
              <?php endif; ?>
            </td>
            <td><?= e($a['nom_categorie']) ?></td>
            <td><?= e(money($a['prix'])) ?></td>
            <td><?= e(date_fr($a['date_debut'])) ?> → <?= e(date_fr($a['date_fin'])) ?></td>
            <td><?= e($a['localisation']) ?></td>
            <td><span class="badge <?= $a['etat'] === 'expiree' ? 'badge-secondary' : ($a['etat'] === 'a_venir' ? 'badge-warning' : 'badge-info') ?>"><?= e(Annonce::etatLabel($a['etat'])) ?></span></td>
            <td class="text-end">
              <div class="flex items-center justify-end gap-4">
                <?php if ($a['statut'] === 'en_attente' && ($_SESSION['user']['role'] ?? '') === 'admin'): ?>
                  <form method="post" action="<?= e(url('annonce', 'approve')) ?>" class="m-0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $a['id_annonce'] ?>" />
                    <button type="submit" class="cursor-pointer link link-primary link-hover" title="<?= e((string) $a['note_moderation']) ?>">Valider</button>
                  </form>
                <?php endif; ?>
                <?php if (($_SESSION['user']['role'] ?? '') === 'organisateur'): ?>
                <a class="link link-primary link-hover" href="<?= e(url('annonce', 'edit', ['id' => $a['id_annonce']])) ?>">Modifier</a>
                <form method="post" action="<?= e(url('annonce', 'delete')) ?>" data-confirm="Supprimer ce service ?" class="m-0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $a['id_annonce'] ?>" />
                  <button type="submit" class="cursor-pointer text-secondary hover:underline">Supprimer</button>
                </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$annonces): ?><tr><td colspan="8" class="text-center text-muted">Aucun service trouvé.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
