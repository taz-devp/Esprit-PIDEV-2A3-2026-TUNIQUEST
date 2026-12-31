<?php if (!$registrations): ?>
  <p>Vous n'avez aucune inscription.</p>
<?php else: ?>
<div class="table-responsive"><table class="table ev-table">
  <thead><tr><th>Événement</th><th>Date</th><th>Catégorie</th><th>Prix</th><th>Paiement</th><th>Code</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($registrations as $r): ?>
    <tr>
      <td><a href="events.php?c=event&a=show&id=<?= (int) $r['event_id'] ?>"><?= e($r['titre']) ?></a><br><span class="muted"><?= e($r['lieu']) ?></span></td>
      <td><?= e(formatDate($r['date_debut'])) ?></td>
      <td><?= e($r['categorie_nom'] ?: 'Standard') ?></td>
      <td><?= e(money($r['prix_paye'])) ?></td>
      <td><?php [$label, $cls] = EventRegistration::paiement($r); ?><span class="ev-badge <?= e($cls) ?>"><?= e($label) ?></span></td>
      <td><?= e($r['code_billet']) ?></td>
      <td class="actions">
        <a class="ev-btn small" href="events.php?c=registration&amp;a=ticket&amp;id=<?= (int) $r['id'] ?>"><?= $r['statut'] === 'a_payer' ? 'Payer' : 'Voir' ?></a>
        <?php if ($r['statut'] === 'confirmee'): ?>
          <a class="ev-btn small" href="events.php?c=registration&amp;a=pdf&amp;id=<?= (int) $r['id'] ?>">PDF</a>
        <?php endif; ?>
        <form method="post" action="events.php?c=registration&a=cancel" onsubmit="return confirm('Annuler cette inscription ?');">
          <?= csrf_field() ?>
          <input type="hidden" name="event_id" value="<?= (int) $r['event_id'] ?>">
          <button class="ev-btn small danger">Annuler</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
