<?php
// Front-office : modifier ma réservation (dates / quantité). Variables : $r (réservation + ressource), $error, $old
$old = $old ?? [];
$toLocal = fn(string $d): string => date('Y-m-d\TH:i', strtotime($d));
$qtyVal   = (int)($old['quantity'] ?? $r['quantity']);
?>
<div class="bradcam_area breadcam_bg_1">
    <h3>Modifier la réservation #<?= (int)$r['id'] ?></h3>
</div>

<div class="offers_area padding_top" style="padding-bottom:80px;">
    <div class="container" style="max-width:880px;">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <p><strong><?= e($r['resource_name']) ?></strong> <span class="text-muted">(<?= e($r['resource_type']) ?> · <?= number_format((float)$r['resource_price'], 2) ?> TND / unité)</span></p>
        <?php if (!empty($r['paid_at'])): ?>
            <p class="small text-muted">Cette réservation est déjà payée : le montant sera recalculé selon les nouvelles dates et la nouvelle quantité.</p>
        <?php endif; ?>

        <form method="post" action="index.php?page=edit-reservation&amp;id=<?= (int)$r['id'] ?>" id="editReservationForm" class="tqp-card" data-planner data-rate="<?= (float)currency()['rate'] ?>" data-label="<?= e(currency()['label']) ?>" data-exclude="<?= (int)$r['id'] ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="resource_id" value="<?= (int)$r['resource_id'] ?>" data-price="<?= (float)$r['resource_price'] ?>" data-total="<?= (int)$r['resource_total'] ?>">
            <div class="tqp">
                <?php $plStart = $old['start_date'] ?? $toLocal($r['start_date']); $plEnd = $old['end_date'] ?? $toLocal($r['end_date']); $plQty = $qtyVal;
                require __DIR__ . '/../includes/planner.php'; ?>
            </div>
            <button type="submit" class="tqp-submit">Enregistrer les modifications</button>
            <p class="text-center mb-0 mt-2"><a href="index.php?page=my-reservations">Annuler</a></p>
        </form>
    </div>
</div>
