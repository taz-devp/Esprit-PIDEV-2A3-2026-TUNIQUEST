<?php // Devise du site (cookie), taux du jour et petit convertisseur.
$rates = require dirname(__DIR__) . '/config/currency.php'; ?>
<div class="tq-currency">
    <div class="tq-conv" id="tqConv" hidden>
        <strong>1 € = <?= $tqH(number_format($rates['EUR']['rate'], 3)) ?> DT</strong>
        <strong>1 $ = <?= $tqH(number_format($rates['USD']['rate'], 3)) ?> DT</strong>
        <label for="tqAmount">Convertir</label>
        <div class="tq-conv-row">
            <input type="text" id="tqAmount" inputmode="decimal" maxlength="10" placeholder="100">
        </div>
        <div class="tq-conv-row" role="radiogroup" aria-label="Devise du montant">
            <?php foreach ($rates as $code => $cur): ?>
                <label><input type="radio" name="tqFrom" value="<?= $tqH((string)$cur['rate']) ?>" <?= $code === 'EUR' ? 'checked' : '' ?>> <?= $tqH($code) ?></label>
            <?php endforeach; ?>
        </div>
        <output id="tqResult" data-rates="<?= $tqH(json_encode($rates)) ?>"></output>
    </div>
    <div class="tq-curbar" role="group" aria-label="Devise">
        <?php foreach ($rates as $code => $cur): ?>
            <button type="button" data-currency="<?= $tqH($code) ?>" class="<?= currency()['code'] === $code ? 'active' : '' ?>"><?= $tqH($code) ?></button>
        <?php endforeach; ?>
        <button type="button" id="tqConvBtn" aria-expanded="false" aria-controls="tqConv">&#8646; Taux</button>
    </div>
</div>
