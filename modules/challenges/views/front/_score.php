<?php /* Carte du niveau. Variable : $score */ ?>
<section class="cq-score" aria-label="Mon niveau">
  <div class="cq-score-level"><i class="fa fa-trophy"></i><div><small>Mon niveau</small><strong><?= e($score['niveau']) ?></strong></div></div>
  <div class="cq-score-bar">
    <div class="cq-bar"><span style="width:<?= (int) $score['progression'] ?>%"></span></div>
    <small><?= $score['suivant'] ? 'Encore ' . (int) $score['reste'] . ' points pour devenir ' . e($score['suivant']) : 'Niveau maximum atteint' ?></small>
  </div>
  <div class="cq-score-pts"><strong data-cq-count="<?= (int) $score['solde'] ?>"><?= (int) $score['solde'] ?></strong><small>points à dépenser</small></div>
</section>
