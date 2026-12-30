<?php $extraScripts = '<script src="public/js/planner.js"></script>'; ?>
<h2 class="ev-section-title"><i class="fa fa-map-signs"></i>Itinéraires prêts à partir</h2>
<p class="ev-sub"><span data-tr-total><?= count($trips) ?></span> itinéraire(s) &middot; Vous hésitez ? <a href="planner.php?c=planner&a=preferences">Faites le test en 3 questions</a></p>

<form method="get" action="planner.php" class="ev-search">
  <input type="hidden" name="c" value="planner">
  <input type="text" class="form-control" name="q" placeholder="Titre, région ou étape" value="<?= e($search) ?>" aria-label="Rechercher">
  <select class="form-control ev-select" name="pref" aria-label="Profil">
    <option value="">Tous les profils</option>
    <?php foreach ($preferences as $pref): ?>
      <option value="<?= (int) $pref['id'] ?>" <?= $prefId === (int) $pref['id'] ? 'selected' : '' ?>><?= e($pref['label']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="ev-btn" type="submit">Rechercher</button>
  <?php if ($search !== '' || $prefId): ?><a class="ev-btn danger" href="planner.php">Réinitialiser</a><?php endif; ?>
</form>

<div class="tr-chips" role="group" aria-label="Durée du voyage">
  <?php foreach (['' => 'Toutes les durées', '1-2' => 'Week-end', '3-4' => '3 à 4 jours', '5-30' => '5 jours et plus'] as $range => $label): ?>
    <button type="button" class="tr-chip<?= $range === '' ? ' on' : '' ?>" data-tr-days="<?= $range ?>"><?= $label ?></button>
  <?php endforeach; ?>
</div>

<div class="row" data-tr-list>
<?php foreach ($trips as $trip): $days = Trip::days($trip['stops']); ?>
  <div class="col-lg-4 col-md-6 mb-4" data-tr-duration="<?= (int) $trip['duration'] ?>">
    <article class="ev-card h-100 tr-card">
      <a class="tr-photo" href="planner.php?c=planner&a=show&id=<?= (int) $trip['id'] ?>" tabindex="-1" aria-hidden="true">
        <?= tq_img('', $trip['title'] . ' ' . $trip['region'], (int) $trip['id'], 'guide', 'class="tq-cover"') ?>
        <span><?= (int) $trip['duration'] ?> jour(s)</span>
      </a>
      <h3><?= e($trip['title']) ?></h3>
      <p class="ev-muted-line"><i class="fa fa-map-marker"></i> <?= e($trip['region']) ?></p>
      <p class="tr-route"><?= e(implode(' → ', array_map(static fn(array $d): string => $d['lieu'], array_slice($days, 0, 3)))) ?><?= count($days) > 3 ? ' …' : '' ?></p>
      <div class="tr-foot">
        <strong><?= e(money((int) $trip['duration'] * $dailyCost)) ?><small> / personne</small></strong>
        <a class="ev-btn small" href="planner.php?c=planner&a=show&id=<?= (int) $trip['id'] ?>">Voir le programme</a>
      </div>
    </article>
  </div>
<?php endforeach; ?>
</div>
<p class="muted" data-tr-empty <?= $trips ? 'hidden' : '' ?>>Aucun itinéraire trouvé. Essayez une autre durée ou un autre mot.</p>
