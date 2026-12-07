<?php
// Front-office : paiement (place bloquee 5 minutes). Variables : $r (reservation), $secondsLeft, $error
$minutes = Reservation::HOLD_MINUTES;
?>
<div class="bradcam_area breadcam_bg_1">
    <h3>Paiement</h3>
</div>

<div class="offers_area padding_top" style="padding-bottom:80px;">
    <div class="container">
        <div class="row">
            <div class="col-lg-5 mb-4">
                <div class="p-4" style="border:1px solid #E2E2E2;">
                    <h4>Récapitulatif</h4>
                    <p class="mb-1"><strong><?= e($r['resource_name']) ?></strong></p>
                    <p class="mb-1">Du <?= e(fmtDateTime($r['start_date'])) ?><br>au <?= e(fmtDateTime($r['end_date'])) ?></p>
                    <p class="mb-3">Quantité : <?= (int)$r['quantity'] ?></p>
                    <h3><?= number_format((float)$r['amount'], 2, ',', ' ') ?> TND</h3>
                    <hr>
                    <p class="mb-1">Votre place est bloquée pendant <?= $minutes ?> minutes.</p>
                    <h2 id="countdown" data-seconds="<?= (int)$secondsLeft ?>" style="color:#dc3545;">--:--</h2>
                    <small class="text-muted">Passé ce délai, la réservation est annulée et la place redevient disponible pour les autres.</small>
                </div>
            </div>

            <div class="col-lg-7">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" id="payForm" autocomplete="off" data-validate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                    <div class="form-group">
                        <label>Titulaire de la carte</label>
                        <input class="form-control" type="text" name="card_holder" value="<?= e($_POST['card_holder'] ?? '') ?>" data-rules="required|name" required>
                    </div>
                    <div class="form-group">
                        <label>Numéro de carte</label>
                        <input class="form-control" type="text" name="card_number" inputmode="numeric" maxlength="23" placeholder="4242 4242 4242 4242" data-rules="required|minlen:4|maxlen:23" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-6">
                            <label>Expiration (MM/AA)</label>
                            <input class="form-control" type="text" name="card_expiry" maxlength="5" placeholder="12/28" data-rules="required|expiry" required>
                        </div>
                        <div class="form-group col-6">
                            <label>CVC</label>
                            <input class="form-control" type="password" name="card_cvc" maxlength="4" inputmode="numeric" data-rules="required|digits:3-4" required>
                        </div>
                    </div>
                    <button type="submit" id="payBtn" class="boxed-btn3" style="min-width:220px;">Payer <?= number_format((float)$r['amount'], 2, ',', ' ') ?> TND</button>
                </form>

                <form method="post" onsubmit="return confirm('Annuler la réservation et libérer la place ?');" style="margin-top:14px;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                    <input type="hidden" name="action" value="cancel_hold">
                    <button type="submit" class="btn btn-link text-danger p-0">Annuler la réservation</button>
                </form>

                <p class="text-muted small mt-4">
                    Mode démonstration : aucun vrai paiement n'est effectué et aucune donnée de carte n'est enregistrée.
                    Carte de test acceptée : <code>4242 4242 4242 4242</code> · carte refusée : <code>4000 0000 0000 0002</code>
                    (date future, CVC à 3 chiffres).
                </p>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var el = document.getElementById('countdown');
    var left = parseInt(el.getAttribute('data-seconds'), 10);
    var btn = document.getElementById('payBtn');
    function render() {
        var m = Math.floor(left / 60), s = left % 60;
        el.textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
    }
    render();
    var t = setInterval(function () {
        left--;
        if (left <= 0) {
            clearInterval(t);
            left = 0; render();
            btn.disabled = true;
            window.location.reload();   // le serveur constate l'expiration et libere la place
            return;
        }
        render();
    }, 1000);

    // Mise en forme du numero de carte (groupes de 4) et de la date (MM/AA)
    document.querySelector('[name=card_number]').addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').slice(0, 19).replace(/(.{4})/g, '$1 ').trim();
    });
    document.querySelector('[name=card_expiry]').addEventListener('input', function () {
        var v = this.value.replace(/\D/g, '').slice(0, 4);
        this.value = v.length > 2 ? v.slice(0, 2) + '/' + v.slice(2) : v;
    });
})();
</script>
