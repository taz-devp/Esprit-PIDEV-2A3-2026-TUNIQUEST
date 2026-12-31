<?php // Front : billet d'une reservation payee. Variables : $r, $qr (SVG), $ticketUrl ?>
<div class="bradcam_area breadcam_bg_1">
    <h3>Paiement vérifié</h3>
</div>
<div class="offers_area padding_top" style="padding-bottom:80px;">
    <div class="container">
        <div class="tqt-success">
            <div class="tqt-check"><svg viewBox="0 0 52 52" aria-hidden="true"><circle cx="26" cy="26" r="24"/><path d="M15 27l8 8 15-16"/></svg></div>
            <h3>Votre paiement est vérifié</h3>
            <p>Voici votre billet. Présentez le QR code à l'arrivée.</p>
        </div>

        <div class="tqt">
            <div class="tqt-main">
                <div class="tqt-top"><span>TUNIQUEST · Billet</span><span><?= e($r['payment_ref']) ?></span></div>
                <h4><?= e($r['resource_name']) ?></h4>
                <p class="tqt-type"><?= e($r['resource_type']) ?></p>
                <div class="tqt-route">
                    <div><small>Arrivée</small><strong><?= e(date('H:i', strtotime($r['start_date']))) ?></strong><span><?= e(date('d/m/Y', strtotime($r['start_date']))) ?></span></div>
                    <div class="tqt-line"></div>
                    <div class="right"><small>Départ</small><strong><?= e(date('H:i', strtotime($r['end_date']))) ?></strong><span><?= e(date('d/m/Y', strtotime($r['end_date']))) ?></span></div>
                </div>
                <div class="tqt-facts">
                    <div><small>Quantité</small><strong><?= (int)$r['quantity'] ?></strong></div>
                    <div><small>Montant payé</small><strong><?= number_format((float)$r['amount'], 3, '.', ' ') ?> TND</strong></div>
                    <div><small>Payé le</small><strong><?= e(fmtDateTime($r['paid_at'])) ?></strong></div>
                </div>
            </div>
            <div class="tqt-stub">
                <?= $qr ?>
                <strong>Scannez-moi</strong>
                <small>Réservation #<?= (int)$r['id'] ?></small>
            </div>
        </div>

        <div class="tq-receipt tqt-actions">
            <a class="book_now" href="index.php?page=receipt-pdf&amp;id=<?= (int)$r['id'] ?>">Télécharger le billet (PDF)</a>
            <a class="book_now" href="index.php?page=my-reservations">Mes réservations</a>
        </div>
        <p class="tqt-url">Adresse du QR code : <a href="<?= e($ticketUrl) ?>"><?= e($ticketUrl) ?></a></p>
    </div>
</div>
