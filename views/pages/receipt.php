<?php // Front : recu d'une reservation payee. Variable : $r ?>
<div class="bradcam_area breadcam_bg_1">
    <h3>Paiement vérifié</h3>
</div>
<div class="offers_area padding_top" style="padding-bottom:80px;">
    <div class="container">
        <div style="max-width:660px;margin:0 auto;border:1px solid #e2e2e2;padding:30px;text-align:center;">
            <div style="font-size:64px;color:#28a745;line-height:1;">&#10004;</div>
            <h3>Votre paiement est vérifié</h3>
            <table class="table mt-4" style="text-align:left;">
                <tr><th>Référence</th><td><?= e($r['payment_ref']) ?></td></tr>
                <tr><th>Réservation</th><td><?= e($r['resource_name']) ?> (quantité <?= (int)$r['quantity'] ?>)</td></tr>
                <tr><th>Du</th><td><?= e(fmtDateTime($r['start_date'])) ?></td></tr>
                <tr><th>Au</th><td><?= e(fmtDateTime($r['end_date'])) ?></td></tr>
                <tr><th>Montant</th><td><?= number_format((float)$r['amount'], 3, '.', ' ') ?> TND</td></tr>
                <tr><th>Payé le</th><td><?= e(fmtDateTime($r['paid_at'])) ?></td></tr>
            </table>
            <button type="button" class="book_now" onclick="window.print()">Imprimer le reçu</button>
            <a class="book_now" href="index.php?page=my-reservations">Mes réservations</a>
        </div>
    </div>
</div>
