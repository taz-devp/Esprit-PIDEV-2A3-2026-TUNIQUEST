<div class="mb-7 flex flex-wrap items-start justify-between gap-6">
  <div>
    <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default">Inscrits : <?= e($event['titre']) ?></h2>
    <p class="mb-0 text-muted">Places confirmées : <?= (int) $event['inscrits'] ?> / <?= (int) $event['capacite_max'] ?></p>
  </div>
  <div class="flex flex-wrap gap-4 pt-1.5">
    <a class="<?= bkBtn('outline') ?>" href="events.php?c=admin_event">&larr; Retour aux événements</a>
  </div>
</div>

<div class="card">
  <div class="card-body px-4 pb-4">
  <?php if (!$registrations): ?>
    <p class="mb-0 px-4 pt-4 text-muted">Aucune inscription pour le moment.</p>
  <?php else: ?>
    <div class="overflow-x-auto">
      <table class="table table-striped-odd mb-0 whitespace-nowrap">
        <thead>
          <tr><th>Nom</th><th>Email</th><th>Catégorie</th><th>Prix</th><th>Date d'inscription</th><th>Code</th><th>Paiement</th><th>Statut</th><th class="text-end">Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($registrations as $r): ?>
          <tr>
            <td class="font-medium text-default"><?= e($r['nom']) ?></td>
            <td><?= e($r['email']) ?></td>
            <td><?= e($r['categorie_nom'] ?: 'Standard') ?></td>
            <td><?= e(money($r['prix_paye'])) ?></td>
            <td><?= e(formatDate($r['date_inscription'])) ?></td>
            <td><?= e($r['code_billet']) ?></td>
            <td>
              <?php [$payLabel, $payClass] = EventRegistration::paiement($r); ?>
              <span class="<?= bkBadge($payClass) ?>"><?= e($payLabel) ?></span>
              <?php if ($payLabel === 'À payer sur place'): ?>
                <form method="post" action="events.php?c=admin_registration&amp;a=collect" class="m-0 mt-2">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                  <button class="<?= bkBtn('primary', true) ?>">Argent reçu</button>
                </form>
              <?php endif; ?>
            </td>
            <td>
              <form method="post" action="events.php?c=admin_registration&a=update" class="m-0 flex items-center gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <select name="statut" class="form-select w-auto">
                  <?php if ($r['statut'] === 'a_payer'): ?><option value="a_payer" selected>à payer</option><?php endif; ?>
                  <option value="confirmee" <?= $r['statut'] === 'confirmee' ? 'selected' : '' ?>>confirmée</option>
                  <option value="en_attente" <?= $r['statut'] === 'en_attente' ? 'selected' : '' ?>>en attente</option>
                </select>
                <button class="<?= bkBtn('primary', true) ?>">OK</button>
              </form>
            </td>
            <td>
              <form method="post" action="events.php?c=admin_registration&a=delete" class="m-0 flex justify-end" onsubmit="return confirm('Supprimer cette inscription ?');">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <button class="<?= bkBtn('danger', true) ?>">Supprimer</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
  </div>
</div>
