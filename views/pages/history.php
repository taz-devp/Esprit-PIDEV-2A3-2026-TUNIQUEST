<div class="page-head">
    <div>
        <h2>Mon Historique</h2>
        <p>Connexions et actions effectuées avec votre compte</p>
    </div>
</div>

<div class="card">
    <div class="card-body card-flush">
        <div class="card-head">
            <div>
                <h3 class="card-title">Journal d'activité</h3>
                <p class="card-subtitle"><?= count($logs) ?> entrée(s)</p>
            </div>
            <div style="width:100%;max-width:300px;">
                <input type="text" id="historyFilter" class="form-control form-control-soft" placeholder="Filtrer par action ou détail..." aria-label="Filtrer l'historique">
            </div>
        </div>
        <div class="table-wrap">
            <table class="table table-striped-odd">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Action</th>
                        <th>Détails</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody id="historyTableBody">
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="4" class="empty">Aucune action enregistrée.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?= e($log['created_at']) ?></td>
                                <td><span class="badge badge-primary"><?= e($log['action']) ?></span></td>
                                <td class="wrap"><?= e($log['details']) ?></td>
                                <td><?= e($log['ip_address'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
