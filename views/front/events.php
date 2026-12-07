<form method="get" action="index.php" class="ev-search">
  <input type="hidden" name="c" value="event">
  <input type="text" class="form-control" name="q" placeholder="Rechercher par titre ou lieu" value="<?= e($search) ?>">
  <button class="ev-btn" type="submit">Rechercher</button>
</form>

<?php if (!$events): ?>
  <p>Aucun événement trouvé.</p>
<?php endif; ?>

<div class="row">
<?php foreach ($events as $ev): ?>
  <div class="col-lg-4 col-md-6 mb-4">
    <article class="ev-card h-100">
      <span class="ev-date"><i class="fa fa-calendar"></i> <?= e(formatDate($ev['date_debut'])) ?></span>
      <h3><?= e($ev['titre']) ?></h3>
      <p><i class="fa fa-map-marker"></i> <?= e($ev['lieu']) ?></p>
      <p><strong>Prix :</strong> <?= $ev['prix_min'] === null ? 'Gratuit' : 'à partir de ' . e(money($ev['prix_min'])) ?></p>
      <p><strong>Places :</strong> <?= (int) $ev['inscrits'] ?> / <?= (int) $ev['capacite_max'] ?></p>
      <p class="muted">Organisé par <?= e($ev['organisateur_nom']) ?></p>
      <a class="ev-btn" href="index.php?c=event&a=show&id=<?= (int) $ev['id'] ?>">Voir le détail</a>
    </article>
  </div>
<?php endforeach; ?>
</div>
