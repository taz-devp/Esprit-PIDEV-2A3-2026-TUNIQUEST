<?php
// Front-office : paiement (place bloquee 5 minutes). Variables : $r, $secondsLeft, $error, $useGateway, $gatewayName
$price = number_format((float)$r['amount'], 3, '.', ' ');
$year = (int)date('Y');
?>
<?php if (currency()['code'] !== 'TND'): ?>
    <p class="text-center" style="margin:20px 0 0;">Montant débité : <strong><?= $price ?> TND</strong> (≈ <?= money((float)$r['amount']) ?>)</p>
<?php endif; ?>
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
                <div class="alert alert-info">Un code à 6 chiffres a été envoyé par email à <strong><?= e($otpDest) ?></strong>. Vérifiez aussi le dossier spam.</div>
                <form method="post" autocomplete="off" data-validate novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                    <input type="hidden" name="action" value="confirm_code">
                    <div class="form-group">
                        <input class="form-control text-center" type="text" name="code" inputmode="numeric" maxlength="6" placeholder="Code de vérification" autocomplete="one-time-code" data-rules="required|digits:6" autofocus>
                    </div>
                    <button type="submit" id="payBtn" class="tq-pay-btn">Confirmer le paiement de <?= $price ?> TND</button>
                </form>
                <form method="post" class="mt-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                    <input type="hidden" name="action" value="change_card">
                    <button type="submit" class="btn btn-link p-0">Changer de carte ou d'email / renvoyer un code</button>
                </form>
            <?php else: ?>

            <?php if (!empty($r['promo_code'])): ?>
                <div class="alert alert-success">Code <strong><?= e($r['promo_code']) ?></strong> appliqué : -<?= (int)$r['discount_percent'] ?> %</div>
            <?php elseif (empty($r['gateway_ref'])): ?>
                <form method="post" class="form-row mb-3" data-validate novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                    <input type="hidden" name="action" value="apply_promo">
                    <div class="col-8"><input class="form-control" type="text" name="promo" maxlength="30" placeholder="Code promo" data-rules="required|promo"></div>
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
                <div class="alert alert-warning"><strong>Paiement de démonstration.</strong> Aucune somme n'est débitée. Carte de test : <strong>4242 4242 4242 4242</strong>, date future, code quelconque. N'utilisez jamais votre vraie carte.</div>
                <form method="post" id="payForm" autocomplete="off" data-validate novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                    <div class="form-group">
                        <input class="form-control" type="text" name="card_number" inputmode="numeric" maxlength="23" placeholder="4242 4242 4242 4242" data-rules="required|cardnum">
                    </div>
                    <div class="form-row">
                        <div class="form-group col-4">
                            <select class="form-control" name="card_month" data-rules="required|cardexp:[name=card_year]">
                                <option value="">Mois</option>
                                <?php for ($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?= sprintf('%02d', $m) ?>"><?= sprintf('%02d', $m) ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="form-group col-4">
                            <select class="form-control" name="card_year" data-rules="required">
                                <option value="">Année</option>
                                <?php for ($y = $year; $y <= $year + 10; $y++): ?>
                                    <option value="<?= substr((string)$y, 2) ?>"><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="form-group col-4">
                            <input class="form-control" type="password" name="card_cvc" maxlength="4" inputmode="numeric" placeholder="Code de sûreté" data-rules="required|digits:3-4">
                        </div>
                    </div>
                    <div class="form-group">
                        <input class="form-control" type="text" name="card_holder" placeholder="Le nom du détenteur" value="<?= e($_POST['card_holder'] ?? '') ?>" data-rules="required|name">
                    </div>
                    <div class="form-group">
                        <label class="d-block">Le code de vérification sera envoyé à cet email :</label>
                        <input class="form-control" type="text" name="email" data-rules="required|email" placeholder="Votre adresse email" value="<?= e($_POST['email'] ?? $userEmail) ?>">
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

    // Mois / annee sont affiches par nice-select : on revalide apres un choix
    document.addEventListener('click', function (e) {
        var option = e.target.closest('.nice-select .option');
        if (!option) { return; }
        setTimeout(function () { option.closest('.form-group').querySelector('select').dispatchEvent(new Event('blur')); }, 0);
    });

    var card = document.querySelector('[name=card_number]');
    if (card) {
        card.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 19).replace(/(.{4})/g, '$1 ').trim();
        });
    }
})();
</script>
