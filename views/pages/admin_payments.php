<?php
// Back-office ADMIN : paiements encaissés. Variables : $payments, $summary
$fmt = fn(float $v): string => number_format($v, 2, ',', ' ') . ' TND';
?>
<div class="page-head">
    <div>
        <h2>Paiements</h2>
        <p>Argent encaissé grâce aux réservations payées. Seules les réservations « Confirmée » comptent dans le total.</p>
    </div>
</div>

<div class="grid grid-4">
    <?php foreach ([
        ['Total encaissé',      $fmt($summary['total']),      'monetization-on', 'primary'],
        ['Encaissé ce mois-ci', $fmt($summary['month']),      'trending-up',     'info'],
        ['Paiements confirmés', (string)$summary['count'],    'event-note',      'warning'],
        ['Panier moyen',        $fmt($summary['average']),    'account-balance-wallet', 'secondary'],
    ] as [$label, $value, $ico, $color]): ?>
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-between gap-2">
                    <div>
                        <p class="stat-value"><?= e($value) ?></p>
                        <p class="stat-label"><?= e($label) ?></p>
                    </div>
                    <?= icon($ico, 26, 'text-' . $color) ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card" style="margin-top:14px;">
    <div class="card-body card-flush">
        <div class="card-head">
            <div>
                <h3 class="card-title">Historique des paiements</h3>
                <p class="card-subtitle"><?= count($payments) ?> paiement(s)<?php if ($summary['cancelled'] > 0): ?> · <?= e($fmt($summary['cancelled'])) ?> sur des réservations annulées/refusées (non comptés)<?php endif; ?></p>
            </div>
            <a class="btn btn-outline-neutral btn-sm" href="<?= e(pdfUrl('payments-pdf')) ?>">Exporter en PDF</a>
        </div>
        <div class="table-wrap">
            <table class="table table-striped-odd">
                <thead>
                    <tr><th>Référence</th><th><?= sortLink('date', 'Date') ?></th><th><?= sortLink('client', 'Client') ?></th><th><?= sortLink('resource', 'Ressource') ?></th><th><?= sortLink('qty', 'Qté') ?></th><th><?= sortLink('amount', 'Montant') ?></th><th><?= sortLink('status', 'Statut') ?></th></tr>
                </thead>
                <tbody>
                <?php if (empty($payments)): ?>
                    <tr><td colspan="7" class="empty">Aucun paiement pour le moment.</td></tr>
                <?php else: foreach ($payments as $p): ?>
                    <tr>
                        <td><strong><?= e($p['payment_ref'] ?? '-') ?></strong><br><span class="small text-muted">Réservation #<?= (int)$p['id'] ?></span></td>
                        <td><?= e(fmtDateTime($p['paid_at'])) ?></td>
                        <td><?= e($p['user_name']) ?><br><span class="small text-muted"><?= e($p['user_email']) ?></span></td>
                        <td><?= e($p['resource_name']) ?></td>
                        <td><?= (int)$p['quantity'] ?></td>
                        <td><strong><?= e($fmt((float)$p['amount'])) ?></strong></td>
                        <td><span class="badge <?= statusBadgeClass($p['status']) ?>"><?= e($p['status']) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
