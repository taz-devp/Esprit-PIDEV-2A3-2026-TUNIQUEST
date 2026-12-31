<div class="mb-7 flex flex-wrap items-start justify-between gap-6">
  <div>
    <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default">Tarifs : <?= e($event['titre']) ?></h2>
    <p class="mb-0 text-muted">
      Places réparties : <strong class="text-default"><?= (int) $allouees ?> / <?= (int) $event['capacite_max'] ?></strong>
      (la somme des quantités ne peut pas dépasser la capacité de l'événement)
    </p>
  </div>
  <div class="flex flex-wrap gap-4 pt-1.5">
    <a class="<?= bkBtn('primary') ?>" href="events.php?c=admin_category&a=create&event_id=<?= (int) $event['id'] ?>">+ Nouvelle catégorie</a>
    <a class="<?= bkBtn('outline') ?>" href="events.php?c=admin_event">&larr; Retour</a>
  </div>
</div>

<div class="card">
  <div class="card-body px-4 pb-4">
  <?php if (!$categories): ?>
    <p class="mb-0 px-4 pt-4 text-muted">Aucune catégorie : l'entrée est gratuite. Ajoutez par exemple First Release, Second Release, Last Release ou VIP.</p>
  <?php else: ?>
    <div class="overflow-x-auto">
      <table class="table table-striped-odd mb-0 whitespace-nowrap">
        <thead>
          <tr><th>Catégorie</th><th>Prix</th><th>Début de vente</th><th>Fin de vente</th><th>Vendus</th><th>Attente</th><th>État</th><th class="text-end">Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($categories as $c):
            $w = TicketCategory::window($c);
            $complet = (int) $c['confirmes'] >= (int) $c['quantite'];
            [$label, $cls] = $w === 'a_venir' ? ['À venir', 'wait'] : ($w === 'termine' ? ['Terminée', 'muted'] : ($complet ? ['Complet', 'wait'] : ['En vente', 'confirmee']));
        ?>
          <tr>
            <td class="font-medium text-default"><?= e($c['nom']) ?></td>
            <td><?= e(money($c['prix'])) ?></td>
            <td><?= e(formatDate($c['vente_debut'])) ?></td>
            <td><?= e(formatDate($c['vente_fin'])) ?></td>
            <td><?= (int) $c['confirmes'] ?> / <?= (int) $c['quantite'] ?></td>
            <td><?= (int) $c['attente'] ?></td>
            <td><span class="<?= bkBadge($cls) ?>"><?= e($label) ?></span></td>
            <td>
              <div class="flex items-center justify-end gap-2">
                <a class="<?= bkBtn('primary', true) ?>" href="events.php?c=admin_category&a=edit&id=<?= (int) $c['id'] ?>">Modifier</a>
                <form method="post" action="events.php?c=admin_category&a=delete" class="m-0" onsubmit="return confirm('Supprimer cette catégorie ?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                  <button class="<?= bkBtn('danger', true) ?>">Supprimer</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
  </div>
</div>
