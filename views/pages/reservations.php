<?php
// Back-office ADMIN : gestion des reservations
// Variables : $reservations, $counts (statut => nb), $statuses, $filter
$pendingCount = (int)($counts['En attente'] ?? 0);
?>
<div class="page-head">
    <div>
        <h2>Gestion des réservations</h2>
        <p>Acceptez ou refusez les demandes. Une demande refusée, annulée ou expirée libère automatiquement le stock.</p>
    </div>
</div>

<!-- Filtres par statut -->
<div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:14px;">
    <a href="index.php?page=reservations" class="btn btn-sm <?= $filter === null ? 'btn-primary' : 'btn-outline-neutral' ?>">
        Toutes (<?= array_sum($counts) ?>)
    </a>
    <?php foreach ($statuses as $st): ?>
        <a href="index.php?page=reservations&amp;status=<?= urlencode($st) ?>"
           class="btn btn-sm <?= $filter === $st ? 'btn-primary' : 'btn-outline-neutral' ?>">
            <?= e($st) ?> (<?= (int)($counts[$st] ?? 0) ?>)
        </a>
    <?php endforeach; ?>
</div>

<?php if ($pendingCount > 0 && $filter === null): ?>
    <div class="alert alert-info"><?= $pendingCount ?> demande(s) en attente de validation.</div>
<?php endif; ?>

<div class="card">
    <div class="card-body card-flush">
        <div class="card-head">
            <div>
                <h3 class="card-title"><?= $filter ? e($filter) : 'Toutes les réservations' ?></h3>
                <p class="card-subtitle"><?= count($reservations) ?> réservation(s)</p>
            </div>
            <a class="btn btn-outline-neutral btn-sm" href="<?= e(pdfUrl('reservations-pdf')) ?>">Exporter en PDF</a>
        </div>
        <div class="table-wrap">
            <table class="table table-striped-odd">
                <thead>
                    <tr>
                        <th><?= sortLink('id', 'ID') ?></th>
                        <th><?= sortLink('user', 'Utilisateur') ?></th>
                        <th><?= sortLink('resource', 'Ressource') ?></th>
                        <th><?= sortLink('start', 'Début → Fin') ?></th>
                        <th><?= sortLink('qty', 'Qté') ?></th>
                        <th><?= sortLink('status', 'Statut') ?></th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($reservations)): ?>
                    <tr><td colspan="7" class="empty">Aucune réservation.</td></tr>
                <?php else: foreach ($reservations as $r): ?>
                    <?php
                    $isPending = $r['status'] === 'En attente';
                    $isActive  = in_array($r['status'], ['En attente de paiement', 'En attente', 'Confirmée'], true) && strtotime($r['end_date']) > time();
                    ?>
                    <tr>
                        <td><strong>#<?= (int)$r['id'] ?></strong></td>
                        <td><?= e($r['user_name']) ?><br><span class="small text-muted"><?= e($r['user_email']) ?></span></td>
                        <td><?= e($r['resource_name']) ?><br><span class="small text-muted"><?= e($r['resource_type']) ?></span></td>
                        <td><span class="small"><?= e(fmtDateTime($r['start_date'])) ?><br>→ <?= e(fmtDateTime($r['end_date'])) ?></span></td>
                        <td><?= (int)$r['quantity'] ?> / <?= (int)$r['resource_total'] ?></td>
                        <td><span class="badge <?= statusBadgeClass($r['status']) ?>"><?= e($r['status']) ?></span><?php if (!empty($r['checked_in_at'])): ?> <span class="badge badge-info" title="<?= e(fmtDateTime($r['checked_in_at'])) ?>">Entré</span><?php endif; ?>
                            <?php if (!empty($r['admin_message'])): ?><br><span class="small text-muted"><?= e($r['admin_message']) ?></span><?php endif; ?>
                            <?php if (!empty($r['paid_at'])): ?><br><span class="small text-muted">Payé <?= number_format((float)$r['amount'], 2) ?> TND · <?= e($r['payment_ref'] ?? '') ?></span><?php endif; ?></td>
                        <td class="text-end">
                            <?php if ($isPending): ?>
                                <form method="post" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                                    <button type="submit" class="btn btn-primary btn-sm">Accepter</button>
                                </form>
                                <form method="post" style="display:inline-flex; gap:6px; align-items:center;" onsubmit="return confirm('Refuser cette demande ? Le motif sera envoyé à l\'utilisateur.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                                    <input type="text" name="message" class="form-control" maxlength="255" style="width:230px;"
                                           value="Pas de place disponible sur ce créneau." aria-label="Motif du refus">
                                    <button type="submit" class="btn btn-danger btn-sm">Refuser</button>
                                </form>
                            <?php elseif ($isActive): ?>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Annuler cette réservation ?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="cancel">
                                    <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Annuler</button>
                                </form>
                            <?php endif; ?>
                            <?php $canEdit = Reservation::isEditable($r, true); $canDelete = Reservation::isDeletable($r); ?>
                            <?php if ($canEdit): ?>
                                <a class="btn btn-outline-neutral btn-sm" href="index.php?page=reservation-edit&amp;id=<?= (int)$r['id'] ?>">Modifier</a>
                            <?php endif; ?>
                            <?php if ($canDelete): ?>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Supprimer définitivement cette réservation ?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="reservation_id" value="<?= (int)$r['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                </form>
                            <?php endif; ?>
                            <?php if (!$isPending && !$isActive && !$canDelete): ?>
                                <span class="text-muted small">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
