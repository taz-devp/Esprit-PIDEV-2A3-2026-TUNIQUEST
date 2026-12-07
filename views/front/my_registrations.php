<?php if (!$registrations): ?>
  <p>Vous n'avez aucune inscription.</p>
<?php else: ?>
<div class="table-responsive"><table class="table ev-table">
  <thead><tr><th>Événement</th><th>Date</th><th>Catégorie</th><th>Prix</th><th>Statut</th><th>Code</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($registrations as $r): ?>
    <tr>
      <td><a href="index.php?c=event&a=show&id=<?= (int) $r['event_id'] ?>"><?= e($r['titre']) ?></a><br><span class="muted"><?= e($r['lieu']) ?></span></td>
      <td><?= e(formatDate($r['date_debut'])) ?></td>
      <td><?= e($r['categorie_nom'] ?: 'Standard') ?></td>
      <td><?= e(money($r['prix_paye'])) ?></td>
      <td><span class="ev-badge <?= e($r['statut']) ?>"><?= e($r['statut']) ?></span></td>
      <td><?= e($r['code_billet']) ?></td>
      <td class="actions">
        <?php if ($r['statut'] === 'confirmee'): ?>
          <a class="ev-btn small" href="index.php?c=registration&a=ticket&id=<?= (int) $r['id'] ?>">Billet</a>
        <?php endif; ?>
        <form method="post" action="index.php?c=registration&a=cancel" onsubmit="return confirm('Annuler cette inscription ?');">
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
