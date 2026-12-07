<?php $logs = $logs ?? []; ?>

<div class="tq-page-head">
  <div>
    <h1>Mon Historique</h1>
    <p><?= count($logs) ?> action(s) enregistrée(s)</p>
  </div>
  <div class="tq-actions">
    <a class="tq-btn" href="index.php?c=account&a=profile">Mon Profil</a>
    <a class="tq-btn" href="index.php?c=account&a=security">Sécurité &amp; 2FA</a>
  </div>
</div>

<div class="tq-card">
  <div style="margin-bottom: 18px;">
    <input type="text" class="tq-input" id="historyFilter" placeholder="Filtrer par action, détail ou date...">
  </div>

  <div class="tq-table-wrap">
    <table class="tq-table">
      <thead>
        <tr><th>Date</th><th>Action</th><th>Détails</th><th>IP</th></tr>
      </thead>
      <tbody id="historyTableBody">
      <?php if (!$logs): ?>
        <tr><td colspan="4" class="tq-empty">Aucune activité enregistrée.</td></tr>
      <?php else: ?>
        <?php foreach ($logs as $log): ?>
          <tr>
            <td><?= e(formatDate($log['created_at'])) ?></td>
            <td><span class="tq-badge violet"><?= e($log['action']) ?></span></td>
            <td><?= e($log['details']) ?></td>
            <td class="tq-muted"><?= e($log['ip_address'] ?: '-') ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
