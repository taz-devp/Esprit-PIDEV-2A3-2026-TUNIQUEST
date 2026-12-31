<?php
// Back-office ADMIN : modifier une réservation (dates / quantité). Variables : $r (réservation + ressource + utilisateur), $error, $old
$old = $old ?? [];
$toLocal = fn(string $d): string => date('Y-m-d\TH:i', strtotime($d));
$startVal = e($old['start_date'] ?? $toLocal($r['start_date']));
$endVal   = e($old['end_date'] ?? $toLocal($r['end_date']));
$qtyVal   = (int)($old['quantity'] ?? $r['quantity']);
?>
<div class="page-head">
    <div>
        <h2>Modifier la réservation #<?= (int)$r['id'] ?></h2>
        <p><?= e($r['resource_name']) ?> · <?= e($r['user_name']) ?> (<?= e($r['user_email']) ?>) · statut : <?= e($r['status']) ?></p>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="card" style="max-width:640px;">
    <div class="card-body">
        <form method="post" action="index.php?page=reservation-edit&amp;id=<?= (int)$r['id'] ?>" data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
            <div class="form-group">
                <label class="form-label" for="ar-start">Début</label>
                <input id="ar-start" class="form-control" type="datetime-local" name="start_date" value="<?= $startVal ?>" data-rules="required">
            </div>
            <div class="form-group">
                <label class="form-label" for="ar-end">Fin</label>
                <input id="ar-end" class="form-control" type="datetime-local" name="end_date" value="<?= $endVal ?>" data-rules="required|slot:#ar-start">
            </div>
            <div class="form-group">
                <label class="form-label" for="ar-qty">Quantité (stock total : <?= (int)$r['resource_total'] ?>)</label>
                <input id="ar-qty" class="form-control" type="number" name="quantity" value="<?= $qtyVal ?>" data-rules="required|int|min:1|max:<?= (int)$r['resource_total'] ?>">
            </div>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a href="index.php?page=reservations" class="btn btn-outline-neutral">Annuler</a>
        </form>
    </div>
</div>
