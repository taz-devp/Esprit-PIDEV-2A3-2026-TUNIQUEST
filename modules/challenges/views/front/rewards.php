<?php $extraScripts = '<script src="public/js/challenges.js"></script>'; ?>
<h2 class="ev-section-title"><i class="fa fa-gift"></i>Récompenses</h2>
<p class="ev-sub"><span data-cq-total><?= count($rewards) ?></span> récompense(s) &middot; <a href="challenges.php?c=challenge">Voir les défis</a></p>

<div class="ev-search">
  <input type="text" class="form-control" data-cq-search placeholder="Rechercher une récompense" aria-label="Rechercher une récompense">
  <select class="form-control ev-select" data-cq-filter="type" aria-label="Filtrer par type">
    <option value="">Tous les types</option>
    <?php foreach (Reward::TYPES as $t): ?><option><?= e($t) ?></option><?php endforeach; ?>
  </select>
  <button type="button" class="ev-btn" data-cq-reset>Réinitialiser</button>
</div>

<?php if ($score): ?>
  <?php require __DIR__ . '/_score.php'; ?>
<?php else: ?>
<label class="ev-field cq-budget">J'ai combien de points ?
  <input type="text" inputmode="numeric" class="form-control" data-cq-budget placeholder="Ex : 150">
  <small class="error-msg"></small>
</label>
<?php endif; ?>

<div class="row" data-cq-list>
<?php foreach ($rewards as $r): ?>
  <div class="col-lg-4 col-md-6 mb-4" data-cq-item data-nom="<?= e($r['nom']) ?>" data-points="<?= (int) $r['points_requis'] ?>" data-type="<?= e($r['type']) ?>">
    <article class="ev-card h-100">
      <?= tq_img('', $r['nom'] . ' ' . $r['type'], (int) $r['id'], 'cadeau', 'class="tq-cover"') ?>
      <span class="ev-date"><i class="fa fa-tag"></i> <?= e($r['type']) ?></span>
      <h3><?= e($r['nom']) ?></h3>
      <p><?= nl2br(e($r['description'])) ?></p>
      <p><strong>Points requis :</strong> <?= (int) $r['points_requis'] ?></p>
      <?php if (!$score): ?>
        <span class="ev-badge muted" data-cq-unlock hidden></span>
      <?php elseif ($score['solde'] >= (int) $r['points_requis']): ?>
        <form method="post" action="challenges.php?c=challenge&a=claim" data-cq-confirm="Échanger <?= (int) $r['points_requis'] ?> points contre « <?= e($r['nom']) ?> » ?" data-cq-yes="Échanger">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <button class="ev-btn small" type="submit">Échanger mes points</button>
        </form>
      <?php else: ?>
        <div class="cq-bar"><span style="width:<?= (int) round($score['solde'] * 100 / $r['points_requis']) ?>%"></span></div>
        <small class="muted">Il vous manque <?= (int) $r['points_requis'] - $score['solde'] ?> points</small>
      <?php endif; ?>
    </article>
  </div>
<?php endforeach; ?>
</div>
<p class="muted" data-cq-empty <?= $rewards ? 'hidden' : '' ?>>Aucune récompense trouvée.</p>
