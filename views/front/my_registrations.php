<div class="tq-page-head">
  <div>
    <h1>Mes inscriptions</h1>
    <p><?= count($registrations) ?> inscription(s) &middot; billets et statuts de vos événements</p>
  </div>
  <div class="tq-actions">
    <a class="tq-btn" href="index.php?c=event">Voir les événements</a>
  </div>
</div>

<div class="tq-card">
  <div class="tq-table-wrap">
    <table class="tq-table">
      <thead>
        <tr><th>Événement</th><th>Date</th><th>Catégorie</th><th>Prix</th><th>Statut</th><th>Code</th><th>Actions</th></tr>
      </thead>
      <tbody>
      <?php if (!$registrations): ?>
        <tr><td colspan="7" class="tq-empty">Vous n'avez aucune inscription.</td></tr>
      <?php endif; ?>
      <?php foreach ($registrations as $r): ?>
        <tr>
          <td>
            <a href="index.php?c=event&a=show&id=<?= (int) $r['event_id'] ?>"><strong><?= e($r['titre']) ?></strong></a><br>
            <span class="tq-muted"><?= e($r['lieu']) ?></span>
          </td>
          <td><?= e(formatDate($r['date_debut'])) ?></td>
          <td><?= e($r['categorie_nom'] ?: 'Standard') ?></td>
          <td><?= e(money($r['prix_paye'])) ?></td>
          <td><span class="tq-badge <?= $r['statut'] === 'confirmee' ? 'ok' : 'wait' ?>"><?= e($r['statut']) ?></span></td>
          <td><code><?= e($r['code_billet']) ?></code></td>
          <td>
            <div class="tq-row-actions">
              <?php if ($r['statut'] === 'confirmee'): ?>
                <a class="tq-btn small" href="index.php?c=registration&a=ticket&id=<?= (int) $r['id'] ?>">Billet</a>
              <?php endif; ?>
              <form method="post" action="index.php?c=registration&a=cancel" onsubmit="return confirm('Annuler cette inscription ?');">
                <?= csrf_field() ?>
                <input type="hidden" name="event_id" value="<?= (int) $r['event_id'] ?>">
                <button class="tq-btn small danger">Annuler</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
