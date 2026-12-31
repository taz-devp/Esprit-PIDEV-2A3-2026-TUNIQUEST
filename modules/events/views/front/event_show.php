<?php
// État d'une catégorie : [libellé, classe CSS, achetable]
$etat = function (array $c): array {
    $w = TicketCategory::window($c);
    if ($w === 'a_venir') return ['Ouverture le ' . formatDate($c['vente_debut']), 'wait', false];
    if ($w === 'termine') return ['Vente terminée', 'muted', false];
    if ((int) $c['confirmes'] >= (int) $c['quantite']) return ['Complet - liste d\'attente', 'wait', true];
    return ['Jusqu\'au ' . formatDate($c['vente_fin']), 'confirmee', true];
};
$formOuvert = currentUser() && !$registration;
$premier = true;
?>
<?php $pageTitle = $event['titre']; ?>
<div class="ev-card">
  <img class="ev-photo large" style="display:block;width:100%;max-width:100%;height:340px;object-fit:cover" src="<?= e(eventImage((int) $event['id'], $event['titre'])) ?>" alt="<?= e($event['titre']) ?>">
  <p><?= nl2br(e($event['description'])) ?></p>
  <p><strong>Début :</strong> <?= e(formatDate($event['date_debut'])) ?></p>
  <p><strong>Fin :</strong> <?= e(formatDate($event['date_fin'])) ?></p>
  <p><strong>Lieu :</strong> <?= e($event['lieu']) ?>
    · <a href="<?= e(mapsUrl($event['lieu'])) ?>" target="_blank" rel="noopener">Itinéraire Google Maps</a></p>
  <p><strong>Places confirmées :</strong> <?= (int) $event['inscrits'] ?> / <?= (int) $event['capacite_max'] ?></p>
  <p class="muted">Organisé par <?= e($event['organisateur_nom']) ?></p>
</div>

<div class="ev-card">
  <h3>Billets</h3>
  <?php if ($formOuvert && ($remise = Metier::tauxFidelite((int) currentUser()['id']))): ?>
    <p><span class="ev-badge confirmee">Remise fidélité : -<?= $remise ?> % appliquée à la réservation</span></p>
  <?php endif; ?>

  <?php if ($formOuvert): ?>
  <form method="post" action="events.php?c=registration&a=store" id="form-ticket" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">
  <?php endif; ?>

  <?php if ($categories): ?>
    <div class="table-responsive"><table class="table ev-table">
      <thead><tr><?php if ($formOuvert): ?><th></th><?php endif; ?><th>Catégorie</th><th>Prix</th><th>Places restantes</th><th>Disponibilité</th></tr></thead>
      <tbody>
      <?php foreach ($categories as $c): [$label, $cls, $achetable] = $etat($c); ?>
        <tr>
          <?php if ($formOuvert): ?>
            <td><?php if ($achetable): ?>
              <input type="radio" name="category_id" value="<?= (int) $c['id'] ?>" <?= ($premier && $cls === 'confirmee') ? 'checked' : '' ?>>
              <?php if ($cls === 'confirmee') $premier = false; ?>
            <?php endif; ?></td>
          <?php endif; ?>
          <td><strong><?= e($c['nom']) ?></strong></td>
          <td><?= e(money($c['prix_actuel'])) ?><?php if ($c['prix_actuel'] > $c['prix']): ?> <small class="muted">(forte demande)</small><?php endif; ?></td>
          <td><?= max(0, (int) $c['quantite'] - (int) $c['confirmes']) ?> / <?= (int) $c['quantite'] ?></td>
          <td><span class="ev-badge <?= e($cls) ?>"><?= e($label) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <small class="error-msg" id="ticket-error"></small>
  <?php else: ?>
    <p>Entrée <strong>gratuite</strong> (aucune catégorie de billet définie).
       <?php if ($event['inscrits'] >= $event['capacite_max']): ?><span class="ev-badge wait">Complet - liste d'attente</span><?php endif; ?></p>
  <?php endif; ?>

  <?php if (!currentUser()): ?>
    <p><a href="events.php?c=auth&a=login">Connectez-vous</a> pour réserver votre billet.</p>
  <?php elseif ($registration): ?>
    <?php [$payLabel, $payClass] = EventRegistration::paiement($registration); ?>
    <p>Votre réservation : <span class="ev-badge <?= e($payClass) ?>"><?= e($payLabel) ?></span>
      <a class="ev-btn small" href="events.php?c=registration&amp;a=ticket&amp;id=<?= (int) $registration['id'] ?>"><?= $registration['statut'] === 'a_payer' ? 'Choisir le paiement' : 'Voir ma réservation' ?></a>
    </p>
  <?php else: ?>
    <button class="ev-btn" type="submit">Réserver</button>
  </form>
  <?php endif; ?>
</div>
<a href="events.php?c=event">&larr; Retour à la liste</a>
<?php require_once TQ_ROOT . '/core/reviews_block.php'; tq_reviews_block((int) $event['id'] * 10 + 2); ?>
