<?php
// Front-office : paiement (place bloquee 5 minutes). Variables : $r, $secondsLeft, $error, $useGateway, $gatewayName
$price = number_format((float)$r['amount'], 3, '.', ' ');
$year = (int)date('Y');
?>
<style>
    .tq-pay { max-width:660px; margin:0 auto; background:#fff; border:1px solid #e2e2e2; padding:30px; color:#000; }
    .tq-pay h3 { font-weight:700; line-height:1.4; }
    .tq-pay .form-control { height:46px; }
    .tq-pay .nice-select { width:100%; height:46px; line-height:44px; float:none; padding-top:0; padding-bottom:0; }
    .tq-pay-btn { width:100%; border:0; border-radius:4px; background:#005baa; color:#fff; font-weight:700; font-size:18px; padding:18px; cursor:pointer; }
    .tq-pay-btn:disabled { opacity:.5; }
</style>
<div class="bradcam_area breadcam_bg_1">
    <h3>Paiement</h3>
</div>

<div class="offers_area padding_top" style="padding-bottom:80px;">
    <div class="container">
        <div class="tq-pay">
            <h3>Numéro de la commande<br>№TQ-<?= str_pad((string)(int)$r['id'], 6, '0', STR_PAD_LEFT) ?></h3>
            <p>Il reste jusqu'à la fin de la session <strong id="countdown" data-seconds="<?= (int)$secondsLeft ?>"></strong></p>
            <p class="text-muted small">
                <?= e($r['resource_name']) ?> · quantité <?= (int)$r['quantity'] ?> ·
                du <?= e(fmtDateTime($r['start_date'])) ?> au <?= e(fmtDateTime($r['end_date'])) ?>
            </p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if (!empty($otpDest)): ?>
                <div class="alert alert-info">Un code à 6 chiffres a été envoyé à <strong><?= e($otpDest) ?></strong>.</div>
                <form method="post" autocomplete="off">
                    <?= csrf_field() ?>
                    <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                    <input type="hidden" name="action" value="confirm_code">
                    <div class="form-group">
                        <input class="form-control text-center" type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="Code de vérification" autocomplete="one-time-code" required autofocus>
                    </div>
                    <button type="submit" id="payBtn" class="tq-pay-btn">Confirmer le paiement de <?= $price ?> TND</button>
                </form>
                <form method="post" class="mt-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                    <input type="hidden" name="action" value="change_card">
                    <button type="submit" class="btn btn-link p-0">Changer de carte ou de moyen de réception / renvoyer un code</button>
                </form>
            <?php else: ?>

            <?php if (!empty($r['promo_code'])): ?>
                <div class="alert alert-success">Code <strong><?= e($r['promo_code']) ?></strong> appliqué : -<?= (int)$r['discount_percent'] ?> %</div>
            <?php elseif (empty($r['gateway_ref'])): ?>
                <form method="post" class="form-row mb-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                    <input type="hidden" name="action" value="apply_promo">
                    <div class="col-8"><input class="form-control" type="text" name="promo" maxlength="30" placeholder="Code promo" required></div>
                    <div class="col-4"><button type="submit" class="btn btn-outline-primary btn-block" style="height:46px;">Appliquer</button></div>
                </form>
            <?php endif; ?>

            <?php if ($useGateway): ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                    <p>Vous serez redirigé vers la page de paiement sécurisée de <?= e($gatewayName) ?>.</p>
                    <button type="submit" id="payBtn" class="tq-pay-btn">Paiement <?= $price ?> TND</button>
                </form>
            <?php else: ?>
                <form method="post" id="payForm" autocomplete="off" data-validate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                    <div class="form-group">
                        <input class="form-control" type="text" name="card_number" inputmode="numeric" maxlength="23" placeholder="Numéro de la carte" data-rules="required|card" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-4">
                            <select class="form-control" name="card_month" data-rules="required" required>
                                <option value="">Mois</option>
                                <?php for ($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?= sprintf('%02d', $m) ?>"><?= sprintf('%02d', $m) ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="form-group col-4">
                            <select class="form-control" name="card_year" data-rules="required" required>
                                <option value="">Année</option>
                                <?php for ($y = $year; $y <= $year + 10; $y++): ?>
                                    <option value="<?= substr((string)$y, 2) ?>"><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="form-group col-4">
                            <input class="form-control" type="password" name="card_cvc" maxlength="4" inputmode="numeric" placeholder="Code de sûreté" data-rules="required|digits:3-4" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <input class="form-control" type="text" name="card_holder" placeholder="Le nom du détenteur" value="<?= e($_POST['card_holder'] ?? '') ?>" data-rules="required|name" required>
                    </div>
                    <?php $channel = ($_POST['channel'] ?? '') === 'sms' ? 'sms' : 'email'; ?>
                    <div class="form-group">
                        <label class="d-block">Recevoir le code de vérification par :</label>
                        <label class="mr-4"><input type="radio" name="channel" value="email" <?= $channel === 'email' ? 'checked' : '' ?>> Email</label>
                        <label><input type="radio" name="channel" value="sms" <?= $channel === 'sms' ? 'checked' : '' ?>> SMS</label>
                        <input class="form-control" id="otp-email" type="email" name="email" placeholder="Votre adresse email" value="<?= e($_POST['email'] ?? $userEmail) ?>">
                        <input class="form-control" id="otp-phone" type="tel" name="phone" placeholder="Votre numéro (ex : 22 123 456)" maxlength="20" value="<?= e($_POST['phone'] ?? '') ?>">
                    </div>
                    <button type="submit" id="payBtn" class="tq-pay-btn">Paiement <?= $price ?> TND</button>
                </form>
            <?php endif; ?>

            <?php endif; ?>

            <form method="post" onsubmit="return confirm('Annuler la réservation et libérer la place ?');" style="margin-top:14px;">
                <?= csrf_field() ?>
                <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="action" value="cancel_hold">
                <button type="submit" class="btn btn-link text-danger p-0">Annuler la réservation</button>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    var el = document.getElementById('countdown');
    var left = parseInt(el.getAttribute('data-seconds'), 10);
    function two(n) { return (n < 10 ? '0' : '') + n; }
    function render() { el.textContent = two(Math.floor(left / 60)) + ' min. ' + two(left % 60) + ' sec.'; }
    render();
    var t = setInterval(function () {
        left--;
        if (left <= 0) {
            clearInterval(t);
            left = 0; render();
            document.getElementById('payBtn').disabled = true;
            window.location.href = window.location.href;   // le serveur libere la place
            return;
        }
        render();
    }, 1000);

    // un seul champ visible selon le choix Email / SMS
    var radios = document.querySelectorAll('[name=channel]');
    function toggle() {
        var sms = document.querySelector('[name=channel]:checked').value === 'sms';
        [['otp-email', !sms], ['otp-phone', sms]].forEach(function (f) {
            var input = document.getElementById(f[0]);
            input.hidden = input.disabled = !f[1];
            input.required = f[1];
        });
    }
    if (radios.length) {
        radios.forEach(function (x) { x.addEventListener('change', toggle); });
        toggle();
    }

    var card = document.querySelector('[name=card_number]');
    if (card) {
        card.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 19).replace(/(.{4})/g, '$1 ').trim();
        });
    }
})();
</script>
