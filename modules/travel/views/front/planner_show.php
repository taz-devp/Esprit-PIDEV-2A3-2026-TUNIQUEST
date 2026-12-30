<?php
$extraScripts = '<script src="public/js/planner.js"></script>';
$perPerson = (int) $trip['duration'] * $dailyCost;
?>
<p class="tq-noprint"><a href="planner.php">&larr; Tous les itinéraires</a></p>
<?= tq_img('', $trip['title'] . ' ' . $trip['region'], (int) $trip['id'], 'guide', 'class="tq-hero"') ?>

<div class="row">
  <div class="col-lg-8">
    <h2 class="ev-section-title"><?= e($trip['title']) ?></h2>
    <p class="ev-sub"><i class="fa fa-map-marker"></i> <?= e($trip['region']) ?> &middot; <?= (int) $trip['duration'] ?> jour(s) &middot; profil
      <a href="planner.php?c=planner&a=preferences#pref-<?= (int) $trip['preference_id'] ?>"><?= e($trip['preference_label']) ?></a></p>

    <ol class="tr-timeline">
      <?php foreach ($days as $i => $d): ?>
        <li data-tr-stop="<?= e($d['lieu']) ?>">
          <?= tq_img('', $d['lieu'], $i, 'guide') ?>
          <div><small>Jour <?= (int) $d['jour'] ?><span data-tr-date="<?= (int) $d['jour'] ?>"></span></small><strong><?= e($d['lieu']) ?></strong>
            <a class="tq-noprint" href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($d['lieu'] . ', Tunisie')) ?>" target="_blank" rel="noopener">Voir sur la carte</a></div>
        </li>
      <?php endforeach; ?>
    </ol>
  </div>

  <aside class="col-lg-4">
    <div class="ev-card tr-budget" data-tr-budget data-title="<?= e($trip['title']) ?>" data-price="<?= e((string) ($perPerson / currency()['rate'])) ?>" data-label="<?= e(currency()['label']) ?>">
      <h3>Préparer mon voyage</h3>
      <label class="ev-field">Date de départ
        <input type="date" class="form-control" data-tr-start>
        <small class="error-msg"></small>
      </label>
      <div class="ev-field">Voyageurs
        <div class="tr-stepper"><button type="button" data-tr-step="-1" aria-label="Un voyageur de moins">&minus;</button><output data-tr-people>2</output><button type="button" data-tr-step="1" aria-label="Un voyageur de plus">+</button></div>
      </div>
      <p class="tr-total"><small>Budget estimé</small><strong data-tr-total-price></strong><small><?= (int) $trip['duration'] ?> jour(s) &times; <?= e(money($dailyCost)) ?> par personne</small></p>
      <button type="button" class="ev-btn tq-noprint" data-tr-ics>Ajouter à mon calendrier</button>
      <button type="button" class="ev-btn small tq-noprint" data-tr-print>Imprimer le carnet</button>
      <a class="tq-noprint tr-link" href="destinations.php">Voir les destinations</a>
    </div>
  </aside>
</div>

<?php if ($places): ?>
  <h2 class="ev-section-title tq-noprint">Sur votre route</h2>
  <div class="row tq-noprint">
    <?php foreach ($places as $p): ?>
      <div class="col-lg-4 col-md-6 mb-4"><article class="ev-card h-100">
        <?= tq_img($p['image'], $p['nom'], (int) $p['id'], 'medina', 'class="tq-cover"') ?>
        <h3><?= e($p['nom']) ?></h3>
        <a class="ev-btn small" href="destinations.php?c=destination&a=show&id=<?= (int) $p['id'] ?>">Découvrir la destination</a>
      </article></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($others): ?>
  <h2 class="ev-section-title tq-noprint">Dans le même esprit</h2>
  <div class="row tq-noprint">
    <?php foreach ($others as $t): ?>
      <div class="col-lg-4 col-md-6 mb-4"><article class="ev-card h-100">
        <?= tq_img('', $t['title'] . ' ' . $t['region'], (int) $t['id'], 'guide', 'class="tq-cover"') ?>
        <h3><?= e($t['title']) ?></h3><p class="ev-muted-line"><?= (int) $t['duration'] ?> jour(s) &middot; <?= e($t['region']) ?></p>
        <a class="ev-btn small" href="planner.php?c=planner&a=show&id=<?= (int) $t['id'] ?>">Voir le programme</a>
      </article></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
