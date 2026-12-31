<?php
// Modal "Réserver" (Magnific Popup) - commun a toutes les pages du front-office.
// $bookingResources est fourni par Controller::render(). On ne propose que les ressources disponibles.
$bookable = array_filter($bookingResources ?? [], fn($r) => ($r['status'] ?? '') === 'Disponible' && (int)$r['available_now'] > 0);
?>
    <!-- booking popup start -->
    <div id="test-form" class="white-popup-block tqp-popup mfp-hide">
        <div class="popup_box">
            <div class="popup_inner">
                <h3>Composez votre réservation</h3>
                <form action="index.php?page=book" method="post" id="bookingForm" data-planner data-rate="<?= (float)currency()['rate'] ?>" data-label="<?= e(currency()['label']) ?>" novalidate>
                    <?= csrf_field() ?>
                    <div class="tqp-resource">
                        <select class="form-select wide" id="default-select" name="resource_id">
                            <option value="" data-display="Que voulez-vous réserver ?">Que voulez-vous réserver ?</option>
                            <?php foreach ($bookable as $r): ?>
                                <option value="<?= (int)$r['id'] ?>" data-price="<?= (float)($r['price'] ?? 0) ?>" data-total="<?= (int)$r['available_now'] ?>"><?= e($r['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="tqp">
                        <?php $plStart = ''; $plEnd = ''; $plQty = 1; require __DIR__ . '/planner.php'; ?>
                    </div>
                    <button type="submit" class="tqp-submit">Réserver ce créneau</button>
                </form>
            </div>
        </div>
    </div>
    <!-- booking popup end -->
