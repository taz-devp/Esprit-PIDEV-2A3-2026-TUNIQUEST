<?php $extraScripts = '<script src="public/js/planner.js"></script>'; ?>
<?php
$chips = fn(string $s): array => array_values(array_filter(array_map('trim', explode(',', $s)), 'strlen'));
?>

<section class="tr-quiz" data-tr-quiz data-profiles="<?= e(json_encode(array_map(static fn(array $p): array => ['id' => (int) $p['id'], 'label' => $p['label'], 'text' => $p['label'] . ' ' . $p['interests'], 'budget' => (float) $p['default_budget'], 'trips' => (int) $p['trip_count']], $preferences), JSON_UNESCAPED_UNICODE)) ?>">
  <div class="tr-quiz-head"><h2>Quel voyageur êtes-vous ?</h2><p>3 questions, et on vous propose le profil et les itinéraires qui vous vont.</p></div>
  <?php
  $quiz = [
      'decor'  => ['Votre décor idéal', [
          ['Le désert', 'dunes', 'desert|sahara|oasis|dune'], ['La mer', 'plage', 'plage|mer|cote|ile|detente|peche'],
          ['Une médina', 'medina', 'medina|musee|carthage|culture|sidi bou|city'], ['La montagne', 'foret', 'montagne|randonnee|nature|foret|faune']]],
      'envie'  => ['Votre envie', [
          ['Me reposer', 'piscine', 'detente|plage|famille|spa'], ['Bouger', 'desert4x4', 'aventure|randonnee|desert|nature|berbere'],
          ['Goûter', 'epices', 'gastronomie|saveur|cuisine|artisanat'], ['Apprendre', 'musee', 'musee|culture|carthage|artisanat|medina|festival']]],
      'budget' => ['Votre budget par personne', [
          ['Petit', 'trek', '300'], ['Moyen', 'port', '550'], ['Confort', 'piscine-nuit', '900']]],
  ];
  foreach ($quiz as $name => [$question, $answers]): ?>
    <fieldset data-tr-question="<?= $name ?>">
      <legend><?= $question ?></legend>
      <div class="tr-answers">
        <?php foreach ($answers as $i => [$label, $scene, $value]): ?>
          <label><input type="radio" name="quiz_<?= $name ?>" value="<?= e($value) ?>"><img src="<?= tq_photo($scene) ?>" alt=""><span><?= $label ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
  <?php endforeach; ?>
  <div class="tr-result" data-tr-result aria-live="polite" hidden></div>
</section>

<h2 class="ev-section-title"><i class="fa fa-heart"></i>Tous les profils</h2>
<p class="ev-sub"><?= count($preferences) ?> profil(s). Cliquez sur le cœur pour garder vos préférés.</p>

<form method="get" action="planner.php" class="ev-search">
  <input type="hidden" name="c" value="planner">
  <input type="hidden" name="a" value="preferences">
  <input type="text" class="form-control" name="q" placeholder="Rechercher par libellé, centre d'intérêt ou langue" value="<?= e($search) ?>">
  <button class="ev-btn" type="submit">Rechercher</button>
  <?php if ($search !== ''): ?>
    <a class="ev-btn danger" href="planner.php?c=planner&a=preferences">Réinitialiser</a>
  <?php endif; ?>
</form>

<div class="row">
<?php if (!$preferences): ?>
  <div class="col-12"><p class="muted"><?= $search !== '' ? 'Aucun profil ne correspond à votre recherche.' : 'Aucun profil de préférence.' ?></p></div>
<?php endif; ?>
<?php foreach ($preferences as $pref): ?>
  <div class="col-lg-4 col-md-6 mb-4">
    <article class="ev-card h-100" id="pref-<?= (int) $pref['id'] ?>">
      <?= tq_img('', $pref['label'] . ' ' . $pref['interests'], (int) $pref['id'], 'guide', 'class="tq-cover"') ?>
      <span class="ev-date"><i class="fa fa-globe"></i> <?= e(['fr' => 'Français', 'en' => 'Anglais', 'ar' => 'Arabe'][$pref['language']] ?? $pref['language']) ?></span>
      <h3><?= e($pref['label']) ?></h3>
      <p><strong>Budget :</strong> <?= e(money($pref['default_budget'])) ?></p>
      <div class="ev-chips">
        <?php foreach ($chips($pref['interests']) as $c): ?><span class="ev-chip"><?= e($c) ?></span><?php endforeach; ?>
      </div>
      <?php if ((int) $pref['trip_count'] > 0): ?>
        <a class="ev-btn small" href="planner.php?c=planner&pref=<?= (int) $pref['id'] ?>">Voir <?= (int) $pref['trip_count'] ?> itinéraire(s)</a>
      <?php else: ?>
        <p class="muted">Itinéraires bientôt disponibles</p>
      <?php endif; ?>
      <?php $liked = in_array((int) $pref['id'], $favoriteIds, true); ?>
      <form method="post" action="planner.php?c=planner&a=favorite" class="ev-heart-form">
        <?= csrf_field() ?>
        <input type="hidden" name="preference_id" value="<?= (int) $pref['id'] ?>">
        <input type="hidden" name="q" value="<?= e($search) ?>">
        <button type="submit" class="ev-heart <?= $liked ? 'liked' : '' ?>" aria-pressed="<?= $liked ? 'true' : 'false' ?>"
                title="<?= $liked ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>">
          <i class="fa <?= $liked ? 'fa-heart' : 'fa-heart-o' ?>"></i>
          <span><?= (int) ($favoriteStats[$pref['id']]['total'] ?? 0) ?></span>
        </button>
      </form>
    </article>
  </div>
<?php endforeach; ?>
</div>
