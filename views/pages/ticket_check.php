<?php
// Page ouverte par le scan du QR code. Variables : $r (ou null), $state ('ok'|'entered'|'used'|'invalid'), $message
$icons = ['ok' => '&#10004;', 'entered' => '&#10004;', 'used' => '&#9888;', 'invalid' => '&#10006;'];
?>
<div class="bradcam_area breadcam_bg_1">
    <h3>Contrôle du billet</h3>
</div>
<div class="offers_area padding_top" style="padding-bottom:80px;">
    <div class="container">
        <div class="tqt-result <?= e($state) ?>">
            <div class="tqt-badge"><?= $icons[$state] ?></div>
            <h3><?= e($message) ?></h3>
            <?php if ($r): ?>
                <p><strong><?= e($r['resource_name']) ?></strong> × <?= (int)$r['quantity'] ?></p>
                <p><?= e($r['user_name']) ?></p>
                <p><?= e(fmtDateTime($r['start_date'])) ?> → <?= e(fmtDateTime($r['end_date'])) ?></p>
                <p class="text-muted">Réf. <?= e($r['payment_ref']) ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>
