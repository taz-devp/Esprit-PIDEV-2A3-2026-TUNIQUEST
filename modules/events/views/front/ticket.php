<?php
/* « Ma réservation ». Variables : $reg, $payId, $secondsLeft, $qr */
$infos = EventRegistration::infos($reg);
[$payLabel, $payClass] = EventRegistration::paiement($reg);
$start = strtotime($reg['date_debut']);
$end = strtotime($reg['date_fin']);
$months = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
?>
<article class="rv">
  <div class="rv-main">
    <div class="rv-photo" style="background-image:url('<?= e(eventImage((int) $reg['event_id'], $reg['titre'])) ?>')">
      <h3><?= e($reg['titre']) ?></h3>
      <p><?= e($reg['lieu']) ?></p>
    </div>
    <div class="rv-when">
      <div class="rv-day"><b><?= date('d', $start) ?></b><span><?= $months[(int) date('n', $start) - 1] ?> <?= date('Y', $start) ?></span></div>
      <div><small>Début</small><strong><?= date('H:i', $start) ?></strong></div>
      <div><small>Fin</small><strong><?= date('H:i', $end) ?></strong><?php if (date('Ymd', $start) !== date('Ymd', $end)): ?><span>le <?= date('d/m/Y', $end) ?></span><?php endif; ?></div>
    </div>
    <dl class="rv-facts">
      <div><dt>Participant</dt><dd><?= e($reg['user_nom']) ?></dd></div>
      <div><dt>Billet</dt><dd><?= e($infos['Billet']) ?></dd></div>
      <div><dt>Prix</dt><dd><?= (float) $reg['prix_paye'] > 0 ? e(money($reg['prix_paye'])) : 'Gratuit' ?></dd></div>
      <div><dt>Réservé le</dt><dd><?= e($infos['Réservé le']) ?></dd></div>
    </dl>
  </div>
  <div class="rv-stub">
    <?php if ($qr): ?>
      <?= $qr ?>
      <strong class="rv-code"><?= e($reg['code_billet']) ?></strong>
    <?php else: ?>
      <p>Le QR code apparaîtra ici dès qu’une place se libère. Vous serez prévenu par email.</p>
    <?php endif; ?>
    <span class="ev-badge <?= e($payClass) ?>"><?= e($payLabel) ?></span>
  </div>
</article>

<?php if ($payId): ?>
  <section class="rv-pay no-print" aria-labelledby="rv-pay-title">
    <h3 id="rv-pay-title">Comment voulez-vous payer ?</h3>
    <p>Votre place est gardée encore <strong id="rv-left" data-seconds="<?= (int) $secondsLeft ?>"></strong></p>
    <div class="rv-choices">
      <a class="rv-choice is-card" href="index.php?page=payment&amp;id=<?= (int) $payId ?>">
        <i class="fa fa-credit-card" aria-hidden="true"></i>
        <strong>Payer en ligne</strong>
        <span>Par carte, tout de suite. Votre entrée est réglée.</span>
        <b><?= e(money($reg['prix_paye'])) ?></b>
      </a>
      <form method="post" action="events.php?c=registration&amp;a=onsite">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $reg['id'] ?>">
        <button class="rv-choice" type="submit">
          <i class="fa fa-map-marker" aria-hidden="true"></i>
          <strong>Payer sur place</strong>
          <span>Vous réglez à l’entrée, le jour de l’événement.</span>
          <b><?= e(money($reg['prix_paye'])) ?></b>
        </button>
      </form>
    </div>
  </section>
  <script>
    (() => {
      const el = document.getElementById('rv-left');
      const end = Date.now() + el.dataset.seconds * 1000;
      const tick = () => {
        const s = Math.max(0, Math.round((end - Date.now()) / 1000));
        const h = Math.floor(s / 3600), m = Math.floor(s / 60) % 60;
        el.textContent = h ? `${h} h ${m} min` : `${m} min ${String(s % 60).padStart(2, '0')} s`;
        if (s === 0) { clearInterval(timer); location.reload(); }   // le serveur libère la place
      };
      const timer = setInterval(tick, 1000);
      tick();
    })();
  </script>
<?php endif; ?>

<div class="rv-actions no-print">
  <?php if ($qr): ?>
    <a class="ev-btn" href="events.php?c=registration&amp;a=pdf&amp;id=<?= (int) $reg['id'] ?>"><i class="fa fa-download" aria-hidden="true"></i> Télécharger le PDF</a>
  <?php endif; ?>
  <a href="events.php?c=registration&amp;a=mine">Toutes mes inscriptions</a>
</div>
