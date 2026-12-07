<?php
// Modal "Réserver" (Magnific Popup) - commun a toutes les pages du front-office.
// $bookingResources est fourni par Controller::render(). On ne propose que les ressources disponibles.
$bookable = array_filter($bookingResources ?? [], fn($r) => ($r['status'] ?? '') === 'Disponible');
?>
    <!-- booking popup start -->
    <div id="test-form" class="white-popup-block mfp-hide">
        <div class="popup_box">
            <div class="popup_inner">
                <h3>Réserver une ressource</h3>
                <form action="index.php?page=book" method="post" id="bookingForm" data-validate>
                    <?= csrf_field() ?>
                    <div class="row">
                        <div class="col-xl-6">
                            <label class="tq-label" for="bk-start">Début</label>
                            <input type="datetime-local" id="bk-start" name="start_date" data-rules="required|future">
                        </div>
                        <div class="col-xl-6">
                            <label class="tq-label" for="bk-end">Fin</label>
                            <input type="datetime-local" id="bk-end" name="end_date" data-rules="required|slot:#bk-start">
                        </div>
                        <div class="col-xl-8">
                            <select class="form-select wide" id="default-select" name="resource_id">
                                <option value="" data-display="Ressource">Ressource</option>
                                <?php foreach ($bookable as $r): ?>
                                    <option value="<?= (int)$r['id'] ?>"><?= e($r['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-xl-4">
                            <input type="number" id="booking-quantity" name="quantity" min="1" value="1" placeholder="Quantité" data-rules="required|int|min:1">
                        </div>
                        <div class="col-xl-12">
                            <div id="bk-hint" class="tq-hint" aria-live="polite"></div>
                            <button type="submit" class="boxed-btn3">Réserver</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <!-- booking popup end -->
