<form method="get" action="events.php" class="ev-search">
  <input type="hidden" name="c" value="event">
  <input type="text" class="form-control" name="q" placeholder="Rechercher par titre ou lieu" value="<?= e($search) ?>">
  <input type="date" class="form-control" name="date" value="<?= e($date) ?>">
  <button class="ev-btn" type="submit">Rechercher</button>
</form>

<?php if ($suggestions): ?>
  <div class="ev-card">
    <h3>Recommandés pour vous</h3>
    <?php foreach ($suggestions as $s): ?>
      <p><a href="events.php?c=event&a=show&id=<?= (int) $s['id'] ?>"><?= e($s['titre']) ?></a> · <?= e($s['lieu']) ?> · <?= e(formatDate($s['date_debut'])) ?></p>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if (!$events): ?>
  <p>Aucun événement trouvé.</p>
<?php endif; ?>

<div class="row">
<?php foreach ($events as $ev): ?>
  <div class="col-lg-4 col-md-6 mb-4">
    <article class="ev-card h-100">
      <img class="ev-photo" style="display:block;width:100%;max-width:100%;height:200px;object-fit:cover" src="<?= e(eventImage((int) $ev['id'], $ev['titre'])) ?>" alt="<?= e($ev['titre']) ?>">
      <span class="ev-date"><i class="fa fa-calendar"></i> <?= e(formatDate($ev['date_debut'])) ?></span>
      <h3><?= e($ev['titre']) ?></h3>
      <p><i class="fa fa-map-marker"></i> <a href="<?= e(mapsUrl($ev['lieu'])) ?>" target="_blank" rel="noopener"><?= e($ev['lieu']) ?> (voir sur Maps)</a></p>
      <p><strong>Prix :</strong> <?= $ev['prix_min'] === null ? 'Gratuit' : 'à partir de ' . e(money($ev['prix_min'])) ?></p>
      <p><strong>Places :</strong> <?= (int) $ev['inscrits'] ?> / <?= (int) $ev['capacite_max'] ?></p>
      <p class="muted">Organisé par <?= e($ev['organisateur_nom']) ?></p>
      <a class="ev-btn" href="events.php?c=event&a=show&id=<?= (int) $ev['id'] ?>">Voir le détail</a>
    </article>
  </div>
<?php endforeach; ?>
</div>
