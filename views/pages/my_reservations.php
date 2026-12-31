<?php
// Front-office : mes reservations. Variables : $reservations
$reservations = $reservations ?? [];
?>
<div class="bradcam_area breadcam_bg_1">
    <h3>Mes réservations</h3>
</div>

<div class="offers_area padding_top" style="padding-bottom:80px;">
    <div class="container">
        <?php foreach ($reservations as $r): ?>
            <?php if ($r['status'] === 'Refusée' && strtotime($r['end_date']) > time()): ?>
                <div class="alert alert-danger">
                    Votre réservation <strong>#<?= (int)$r['id'] ?></strong> (<?= e($r['resource_name']) ?>, <?= e(fmtDateTime($r['start_date'])) ?>)
                    a été <strong>refusée</strong> : <?= e(($r['admin_message'] ?? '') ?: 'Pas de place disponible sur ce créneau.') ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if (empty($reservations)): ?>
            <div class="text-center">
                <p>Vous n'avez pas encore de réservation.</p>
                <a class="boxed-btn3" href="index.php?page=rooms" style="display:inline-block;margin-top:15px;">Voir les ressources</a>
            </div>
        <?php else: ?>
            <p class="text-right"><a class="btn btn-sm btn-outline-primary" href="<?= e(pdfUrl('my-reservations-pdf')) ?>">Exporter en PDF</a></p>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th><?= sortLink('id', '#') ?></th>
                            <th><?= sortLink('resource', 'Ressource') ?></th>
                            <th><?= sortLink('start', 'Début') ?></th>
                            <th>Fin</th>
                            <th><?= sortLink('qty', 'Qté') ?></th>
                            <th><?= sortLink('status', 'Statut') ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($reservations as $r): ?>
                        <?php
                        $canCancel = in_array($r['status'], ['En attente de paiement', 'En attente', 'Confirmée'], true) && strtotime($r['start_date']) > time();
                        $canEdit = Reservation::isEditable($r, false);
                        $canDelete = Reservation::isDeletable($r);
                        $toPay = $r['status'] === 'En attente de paiement' && strtotime($r['expire_at']) > time();
                        $badge = ['En attente de paiement' => 'badge-info', 'En attente' => 'badge-warning', 'Confirmée' => 'badge-success'][$r['status']] ?? 'badge-secondary';
                        ?>
                        <tr>
                            <td><?= (int)$r['id'] ?></td>
                            <td><?= e($r['resource_name']) ?></td>
                            <td><?= e(fmtDateTime($r['start_date'])) ?></td>
                            <td><?= e(fmtDateTime($r['end_date'])) ?></td>
                            <td><?= (int)$r['quantity'] ?></td>
                            <td><span class="badge <?= $badge ?>"><?= e($r['status']) ?></span>
                                <?php if ($toPay): ?><br><small>à payer avant <?= e(date('H:i:s', strtotime($r['expire_at']))) ?></small><?php endif; ?>
                                <?php if (!empty($r['paid_at'])): ?><br><small class="text-muted">Payé · <?= e($r['payment_ref'] ?? '') ?> · <a href="index.php?page=receipt&amp;id=<?= (int)$r['id'] ?>">Reçu</a></small><?php endif; ?>
                                <?php if (!empty($r['admin_message'] ?? '')): ?><br><small class="text-muted"><?= e($r['admin_message']) ?></small><?php endif; ?></td>
                            <td>
                                <?php if ($toPay): ?>
                                    <a class="btn btn-sm btn-success" href="index.php?page=payment&amp;id=<?= (int)$r['id'] ?>" style="margin-bottom:4px;">Payer</a>
                                <?php endif; ?>
                                <?php if ($canEdit): ?>
                                    <a class="btn btn-sm btn-outline-primary" href="index.php?page=edit-reservation&amp;id=<?= (int)$r['id'] ?>" style="margin-bottom:4px;">Modifier</a>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                    <form method="post" onsubmit="return confirm('Supprimer définitivement cette réservation de votre historique ?');" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete_reservation">
                                        <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($canCancel): ?>
                                    <form method="post" onsubmit="return confirm('Annuler cette réservation ?');" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="cancel_reservation">
                                        <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Annuler</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <p class="text-muted small">Après la réservation, vous avez 5 minutes pour payer, sinon la place est libérée. Une fois le paiement accepté, la réservation est confirmée automatiquement.</p>
        <?php endif; ?>
    </div>
</div>
