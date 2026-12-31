<?php // Devise du site (cookie), taux du jour et petit convertisseur.
$rates = require __DIR__ . '/../../config/currency.php'; ?>
<div class="tq-currency">
    <div class="tq-conv" id="tqConv" hidden>
        <strong>1 € = <?= e(number_format($rates['EUR']['rate'], 3)) ?> DT</strong>
        <strong>1 $ = <?= e(number_format($rates['USD']['rate'], 3)) ?> DT</strong>
        <label for="tqAmount">Convertir</label>
        <div class="tq-conv-row">
            <input type="text" id="tqAmount" inputmode="decimal" maxlength="10" placeholder="100">
        </div>
        <div class="tq-conv-row" role="radiogroup" aria-label="Devise du montant">
            <?php foreach ($rates as $code => $cur): ?>
                <label><input type="radio" name="tqFrom" value="<?= e((string)$cur['rate']) ?>" <?= $code === 'EUR' ? 'checked' : '' ?>> <?= e($code) ?></label>
            <?php endforeach; ?>
        </div>
        <output id="tqResult" data-rates="<?= e(json_encode($rates)) ?>"></output>
    </div>
    <div class="tq-curbar" role="group" aria-label="Devise">
        <?php foreach ($rates as $code => $cur): ?>
            <button type="button" data-currency="<?= e($code) ?>" class="<?= currency()['code'] === $code ? 'active' : '' ?>"><?= e($code) ?></button>
        <?php endforeach; ?>
        <button type="button" id="tqConvBtn" aria-expanded="false" aria-controls="tqConv">&#8646; Taux</button>
    </div>
</div>
<script>
(function () {
    document.querySelectorAll('[data-currency]').forEach(function (b) {
        b.addEventListener('click', function () {
            document.cookie = 'currency=' + b.dataset.currency + ';path=/;max-age=31536000;samesite=Lax';
            location.reload();
        });
    });
    var panel = document.getElementById('tqConv'), toggle = document.getElementById('tqConvBtn');
    var amount = document.getElementById('tqAmount'), out = document.getElementById('tqResult');
    toggle.addEventListener('click', function () {
        panel.hidden = !panel.hidden;
        toggle.setAttribute('aria-expanded', String(!panel.hidden));
    });
    function convert() {
        var text = amount.value.trim().replace(',', '.');
        if (text === '') { out.textContent = ''; return; }
        if (!/^\d+(\.\d{1,3})?$/.test(text)) { out.textContent = 'Saisissez un montant positif (chiffres seulement).'; out.className = 'error'; return; }
        var tnd = Number(text) * Number(document.querySelector('[name=tqFrom]:checked').value), rates = JSON.parse(out.dataset.rates);
        out.className = '';
        out.textContent = Object.keys(rates).map(function (c) { return (tnd / rates[c].rate).toFixed(2) + ' ' + c; }).join('  =  ');
    }
    amount.addEventListener('input', convert);
    document.querySelectorAll('[name=tqFrom]').forEach(function (r) { r.addEventListener('change', convert); });
})();
</script>
