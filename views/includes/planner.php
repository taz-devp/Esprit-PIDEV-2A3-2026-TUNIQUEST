<?php
/**
 * Selecteur de creneau (calendrier + heures + quantite + resume), commun au modal "Reserver"
 * et a la modification d'une reservation. Le JS (planner.js) remplit les champs caches.
 * Variables : $plStart, $plEnd ('Y-m-d\TH:i' ou ''), $plQty
 */
?>
<div class="tqp-cal-wrap">
    <div class="tqp-cal-head">
        <button type="button" class="tqp-nav" data-prev aria-label="Mois précédent">&#8249;</button>
        <strong data-month></strong>
        <button type="button" class="tqp-nav" data-next aria-label="Mois suivant">&#8250;</button>
    </div>
    <div class="tqp-week"><span>Lun</span><span>Mar</span><span>Mer</span><span>Jeu</span><span>Ven</span><span>Sam</span><span>Dim</span></div>
    <div class="tqp-days" data-days></div>
    <div class="tqp-legend">
        <span><i class="free"></i>Libre</span><span><i class="part"></i>Partiel</span><span><i class="full"></i>Complet à certaines heures</span>
    </div>
</div>
<div class="tqp-side">
    <div class="tqp-times">
        <?php foreach (['start' => 'Arrivée', 'end' => 'Départ'] as $key => $label): ?>
            <div class="tqp-time">
                <span><?= $label ?></span>
                <div class="tqp-stepper">
                    <button type="button" data-time="<?= $key ?>" data-step="-30" aria-label="<?= $label ?> : 30 minutes plus tôt">&minus;</button>
                    <output data-clock="<?= $key ?>">--:--</output>
                    <button type="button" data-time="<?= $key ?>" data-step="30" aria-label="<?= $label ?> : 30 minutes plus tard">+</button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="tqp-presets">
        <button type="button" data-hours="1">1 h</button>
        <button type="button" data-hours="2">2 h</button>
        <button type="button" data-hours="4">Demi-journée</button>
        <button type="button" data-hours="8">Journée</button>
        <button type="button" data-hours="48">2 jours</button>
    </div>
    <div class="tqp-qty">
        <span>Quantité</span>
        <div class="tqp-stepper">
            <button type="button" data-qty="-1" aria-label="Diminuer la quantité">&minus;</button>
            <input type="text" name="quantity" value="<?= (int)$plQty ?>" inputmode="numeric" maxlength="4" aria-label="Quantité">
            <button type="button" data-qty="1" aria-label="Augmenter la quantité">+</button>
        </div>
    </div>
    <div class="tqp-ticket">
        <div class="tqp-leg"><small>Arrivée</small><strong data-sum="start">—</strong></div>
        <div class="tqp-mid"><span data-sum="duration"></span></div>
        <div class="tqp-leg right"><small>Départ</small><strong data-sum="end">—</strong></div>
        <div class="tqp-total"><span>Total</span><strong data-sum="price">—</strong></div>
    </div>
    <div class="tq-hint" data-hint role="status" aria-live="polite"></div>
    <input type="hidden" name="start_date" value="<?= e($plStart) ?>">
    <input type="hidden" name="end_date" value="<?= e($plEnd) ?>">
</div>
