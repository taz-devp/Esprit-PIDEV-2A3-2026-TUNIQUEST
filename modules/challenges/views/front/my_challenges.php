<?php
$extraScripts = '<script src="public/js/challenges.js"></script>';
$colors = ['En cours' => 'wait', 'En attente' => 'wait', 'Validé' => 'confirmee', 'Refusé' => 'muted'];
?>
<h2 class="ev-section-title"><i class="fa fa-trophy"></i>Mes défis</h2>
<p class="ev-sub"><a href="challenges.php">Tous les défis</a> &middot; <a href="challenges.php?c=challenge&a=rewards">Récompenses</a></p>
<?php require __DIR__ . '/_score.php'; ?>

<?php if (!$mine): ?>
  <p class="muted">Vous ne participez à aucun défi. <a href="challenges.php">Choisir mon premier défi</a></p>
<?php endif; ?>
<?php foreach ($mine as $p): $open = Participation::isOpen(['statut' => $p['statut_defi']] + $p); ?>
  <article class="ev-card cq-mine" id="defi-<?= (int) $p['challenge_id'] ?>">
    <?= tq_img($p['photo'], $p['titre'], (int) $p['challenge_id'], 'trophee') ?>
    <div>
      <span class="ev-badge <?= $colors[$p['statut']] ?>"><?= e($p['statut'] === 'En attente' ? 'En attente de vérification' : $p['statut']) ?></span>
      <h3><?= e($p['titre']) ?></h3>
      <p><?= e($p['description']) ?></p>
      <p class="muted"><?= (int) ($p['statut'] === 'Validé' ? $p['points'] : $p['points_defi']) ?> points &middot; jusqu’au <?= e(date('d/m/Y', strtotime($p['date_fin']))) ?></p>
      <?php if ($p['preuve']): ?><blockquote><?= nl2br(e($p['preuve'])) ?></blockquote><?php endif; ?>
      <?php if ($p['commentaire']): ?><p class="cq-refus"><strong>Raison du refus :</strong> <?= e($p['commentaire']) ?></p><?php endif; ?>
      <?php if (in_array($p['statut'], ['En cours', 'Refusé'], true) && $open): ?>
        <form method="post" enctype="multipart/form-data" action="challenges.php?c=challenge&a=submit" data-cq-proof novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $p['challenge_id'] ?>">
          <label class="ev-field">Racontez votre défi
            <textarea class="form-control" name="preuve" rows="3" data-cq-counter="500" placeholder="Où étiez-vous ? Qu’avez-vous découvert ?"></textarea>
            <small class="error-msg"></small>
          </label>
          <label class="ev-field">Photo (facultative, JPG, PNG ou WEBP, 2 Mo max)
            <input class="form-control-file" type="file" name="photo" accept=".jpg,.jpeg,.png,.webp">
            <small class="error-msg"></small>
          </label>
          <button class="ev-btn" type="submit">Envoyer ma preuve</button>
        </form>
      <?php elseif ($p['statut'] !== 'Validé' && !$open): ?>
        <p class="muted">Ce défi est terminé.</p>
      <?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>

<?php if ($claims): ?>
  <h2 class="ev-section-title"><i class="fa fa-gift"></i>Mes récompenses</h2>
  <div class="row">
    <?php foreach ($claims as $c): ?>
      <div class="col-lg-4 col-md-6 mb-4">
        <article class="cq-coupon">
          <?= tq_img('', $c['nom'] . ' ' . $c['type'], (int) $c['reward_id'], 'cadeau') ?>
          <div><strong><?= e($c['nom']) ?></strong><code><?= e($c['code']) ?></code><small><?= $c['statut'] === 'Remis' ? 'Déjà remise' : 'Présentez ce code pour la retirer' ?></small></div>
        </article>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
