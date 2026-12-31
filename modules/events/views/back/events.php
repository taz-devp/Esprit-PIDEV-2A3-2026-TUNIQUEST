<div class="mb-7 flex flex-wrap items-start justify-between gap-6">
  <div>
    <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default">Gestion des événements</h2>
    <p class="mb-0 text-muted"><?= count($events) ?> événement(s)</p>
  </div>
  <div class="flex flex-wrap gap-4 pt-1.5">
    <a class="<?= bkBtn('primary') ?>" href="events.php?c=admin_event&a=create">+ Nouvel événement</a>
    <a class="<?= bkBtn('outline') ?>" href="events.php?c=admin_dashboard">Tableau de bord</a>
  </div>
</div>

<div class="card">
  <div class="card-body px-4 pb-4">
    <div class="overflow-x-auto">
      <table class="table table-striped-odd mb-0 whitespace-nowrap">
        <thead>
          <tr><th>ID</th><th>Titre</th><th>Début</th><th>Lieu</th><th>Inscrits</th><th>Organisateur</th><th class="text-end">Actions</th></tr>
        </thead>
        <tbody>
        <?php if (!$events): ?>
          <tr><td colspan="7" class="text-center text-muted">Aucun événement.</td></tr>
        <?php endif; ?>
        <?php foreach ($events as $ev): ?>
          <tr>
            <td><?= (int) $ev['id'] ?></td>
            <td class="font-medium text-default"><?= e($ev['titre']) ?></td>
            <td><?= e(formatDate($ev['date_debut'])) ?></td>
            <td><?= e($ev['lieu']) ?></td>
            <td><?= (int) $ev['inscrits'] ?> / <?= (int) $ev['capacite_max'] ?></td>
            <td><?= e($ev['organisateur_nom']) ?></td>
            <td>
              <div class="flex items-center justify-end gap-2">
                <a class="<?= bkBtn('outline', true) ?>" href="events.php?c=admin_category&event_id=<?= (int) $ev['id'] ?>">Tarifs</a>
                <a class="<?= bkBtn('outline', true) ?>" href="events.php?c=admin_registration&event_id=<?= (int) $ev['id'] ?>">Inscrits</a>
                <a class="<?= bkBtn('primary', true) ?>" href="events.php?c=admin_event&a=edit&id=<?= (int) $ev['id'] ?>">Modifier</a>
                <form method="post" action="events.php?c=admin_event&a=delete" class="m-0" onsubmit="return confirm('Supprimer cet événement ?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $ev['id'] ?>">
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
