<?php $extraScripts = '<script src="public/js/challenges.js"></script>'; ?>
<h2 class="ev-section-title"><i class="fa fa-trophy"></i>Défis touristiques</h2>
<p class="ev-sub"><span data-cq-total><?= count($challenges) ?></span> défi(s) &middot; <a href="challenges.php?c=challenge&a=rewards">Voir les récompenses</a></p>

<?php if ($score): ?>
  <?php require __DIR__ . '/_score.php'; ?>
<?php else: ?>
  <ol class="cq-steps">
    <li><i class="fa fa-flag"></i><strong>Participez</strong><span>Choisissez un défi et rejoignez-le.</span></li>
    <li><i class="fa fa-camera"></i><strong>Prouvez</strong><span>Racontez votre visite, avec une photo si vous voulez.</span></li>
    <li><i class="fa fa-gift"></i><strong>Gagnez</strong><span>Échangez vos points contre des récompenses.</span></li>
  </ol>
<?php endif; ?>

<div class="ev-search">
  <input type="text" class="form-control" data-cq-search placeholder="Rechercher un défi" aria-label="Rechercher un défi">
  <select class="form-control ev-select" data-cq-sort aria-label="Trier">
    <option value="fin:asc">Fin la plus proche</option>
    <option value="points:desc">Plus de points</option>
    <option value="points:asc">Moins de points</option>
    <option value="titre:asc">Titre A-Z</option>
  </select>
  <button type="button" class="ev-btn" data-cq-reset>Réinitialiser</button>
</div>

<div class="row" data-cq-list>
<?php foreach ($challenges as $ch): ?>
  <div class="col-lg-4 col-md-6 mb-4" data-cq-item data-titre="<?= e($ch['titre']) ?>" data-points="<?= (int) $ch['points'] ?>" data-fin="<?= e($ch['date_fin']) ?>">
    <article class="ev-card h-100">
      <?= tq_img('', $ch['titre'], (int) $ch['id'], 'trophee', 'class="tq-cover"') ?>
      <span class="ev-date"><i class="fa fa-star"></i> <?= (int) $ch['points'] ?> points</span>
      <h3><?= e($ch['titre']) ?></h3>
      <p><?= nl2br(e($ch['description'])) ?></p>
      <p><i class="fa fa-calendar"></i> <?= e(date('d/m/Y', strtotime($ch['date_debut']))) ?> &rarr; <?= e(date('d/m/Y', strtotime($ch['date_fin']))) ?></p>
      <span class="ev-badge wait" data-cq-start="<?= e($ch['date_debut']) ?>" data-cq-end="<?= e($ch['date_fin']) ?>"></span>
      <div class="cq-action">
      <?php $part = $mine[$ch['id']] ?? null; ?>
      <?php if ($part): ?>
        <a class="ev-btn small" href="challenges.php?c=challenge&a=mine#defi-<?= (int) $ch['id'] ?>"><?= $part['statut'] === 'En cours' ? 'Envoyer ma preuve' : 'Voir ma participation' ?></a>
        <span class="cq-state"><?= e($part['statut']) ?></span>
      <?php elseif (!Participation::isOpen($ch)): ?>
        <span class="cq-state">Ouvre le <?= e(date('d/m/Y', strtotime($ch['date_debut']))) ?></span>
      <?php elseif ($score): ?>
        <form method="post" action="challenges.php?c=challenge&a=join">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $ch['id'] ?>">
          <button class="ev-btn small" type="submit">Participer</button>
        </form>
      <?php else: ?>
        <a class="ev-btn small" href="index.php?page=login">Se connecter pour participer</a>
      <?php endif; ?>
      </div>
    </article>
  </div>
<?php endforeach; ?>
</div>
<p class="muted" data-cq-empty <?= $challenges ? 'hidden' : '' ?>>Aucun défi trouvé.</p>

<?php if ($ranking): ?>
<h2 class="ev-section-title"><i class="fa fa-star"></i>Classement des voyageurs</h2>
<ol class="cq-ranking">
  <?php foreach ($ranking as $i => $r): ?>
    <li<?= currentUser() && (int) currentUser()['id'] === (int) $r['id'] ? ' class="me"' : '' ?>>
      <span class="cq-rank"><?= $i + 1 ?></span><strong><?= e($r['nom']) ?></strong>
      <span><?= (int) $r['defis'] ?> défi(s)</span><b><?= (int) $r['points'] ?> pts</b>
    </li>
  <?php endforeach; ?>
</ol>
<?php endif; ?>
