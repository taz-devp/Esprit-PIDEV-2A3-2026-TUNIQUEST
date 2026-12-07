<?php
// Front-office : modifier ma réservation (dates / quantité). Variables : $r (réservation + ressource), $error, $old
$old = $old ?? [];
$toLocal = fn(string $d): string => date('Y-m-d\TH:i', strtotime($d));
$startVal = e($old['start_date'] ?? $toLocal($r['start_date']));
$endVal   = e($old['end_date'] ?? $toLocal($r['end_date']));
$qtyVal   = (int)($old['quantity'] ?? $r['quantity']);
?>
<div class="bradcam_area breadcam_bg_1">
    <h3>Modifier la réservation #<?= (int)$r['id'] ?></h3>
</div>

<div class="offers_area padding_top" style="padding-bottom:80px;">
    <div class="container" style="max-width:640px;">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <p><strong><?= e($r['resource_name']) ?></strong> <span class="text-muted">(<?= e($r['resource_type']) ?> · <?= number_format((float)$r['resource_price'], 2) ?> TND / unité · stock <?= (int)$r['resource_total'] ?>)</span></p>
        <?php if (!empty($r['paid_at'])): ?>
            <p class="small text-muted">Cette réservation est déjà payée : le montant sera recalculé selon les nouvelles dates et la nouvelle quantité.</p>
        <?php endif; ?>

        <form method="post" action="index.php?page=edit-reservation&amp;id=<?= (int)$r['id'] ?>" id="editReservationForm" data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
            <div class="form-group">
                <label for="er-start">Début</label>
                <input type="datetime-local" class="form-control" id="er-start" name="start_date" value="<?= $startVal ?>" data-rules="required|future">
            </div>
            <div class="form-group">
                <label for="er-end">Fin</label>
                <input type="datetime-local" class="form-control" id="er-end" name="end_date" value="<?= $endVal ?>" data-rules="required|slot:#er-start">
            </div>
            <div class="form-group">
                <label for="er-qty">Quantité</label>
                <input type="number" class="form-control" id="er-qty" name="quantity" value="<?= $qtyVal ?>" data-rules="required|int|min:1|max:<?= (int)$r['resource_total'] ?>">
            </div>
            <button type="submit" class="boxed-btn3">Enregistrer</button>
            <a href="index.php?page=my-reservations" class="btn btn-link">Annuler</a>
        </form>
    </div>
</div>
