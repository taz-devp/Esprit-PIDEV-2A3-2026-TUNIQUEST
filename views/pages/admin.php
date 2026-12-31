<?php
$allUsers = $users ?? [];
if (empty($allUsers) && class_exists('User')) {
    $adminUserModel = new User();
    if (method_exists($adminUserModel, 'getAllUsers')) {
        $allUsers = $adminUserModel->getAllUsers() ?: [];
    }
}

$totalUsers = count($allUsers);
$activeUsers = 0;
$twoFaUsers = 0;
$adminUsers = 0;

foreach ($allUsers as $u) {
    if ((int)($u['is_active'] ?? 0) === 1) {
        $activeUsers++;
    }
    if ((int)($u['two_fa_enabled'] ?? 0) === 1) {
        $twoFaUsers++;
    }
    if (strtolower(trim((string)($u['role'] ?? ''))) === 'admin') {
        $adminUsers++;
    }
}

$kpis = [
    ['label' => 'Total utilisateurs', 'value' => $totalUsers,  'icon' => 'account-box', 'color' => 'primary'],
    ['label' => 'Comptes actifs',     'value' => $activeUsers, 'icon' => 'stars',       'color' => 'info'],
    ['label' => '2FA activée',        'value' => $twoFaUsers,  'icon' => 'lock',        'color' => 'secondary'],
    ['label' => 'Administrateurs',    'value' => $adminUsers,  'icon' => 'business',    'color' => 'warning'],
];
?>

<div class="page-head">
    <div>
        <h2>Utilisateurs &amp; Statistiques</h2>
        <p>Vue globale des comptes inscrits et de leurs informations</p>
    </div>
</div>

<?php if (!empty($notice)): ?>
    <div class="alert alert-success"><?= e($notice) ?></div>
<?php endif; ?>

<div class="grid grid-4">
    <?php foreach ($kpis as $k): ?>
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-between gap-2">
                    <div>
                        <p class="stat-value"><?= (int)$k['value'] ?></p>
                        <p class="stat-label"><?= e($k['label']) ?></p>
                    </div>
                    <?= icon($k['icon'], 26, 'text-' . $k['color']) ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="card" style="margin-top: 14px;">
    <div class="card-body card-flush">
        <div class="card-head">
            <div>
                <h3 class="card-title">Liste des utilisateurs</h3>
                <p class="card-subtitle"><?= $totalUsers ?> compte(s)</p>
            </div>
        </div>
        <div class="table-wrap">
            <table class="table table-striped-odd">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Utilisateur</th>
                        <th>Téléphone</th>
                        <th>Rôle</th>
                        <th>Poste &amp; Organisation</th>
                        <th>Bio</th>
                        <th>2FA</th>
                        <th>État</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($allUsers)): ?>
                        <tr><td colspan="9" class="empty">Aucun utilisateur trouvé.</td></tr>
                    <?php else: ?>
                        <?php foreach ($allUsers as $u): ?>
                            <?php $isRowActive = (int)($u['is_active'] ?? 0) === 1; ?>
                            <tr>
                                <td><?= (int)($u['id'] ?? 0) ?></td>
                                <td>
                                    <div class="cell-user">
                                        <span class="rb-avatar"><?= e(initials($u['full_name'] ?? '')) ?></span>
                                        <div>
                                            <strong><?= e($u['full_name'] ?? '-') ?></strong>
                                            <span class="sub"><?= e($u['email'] ?? '-') ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td><?= e(($u['phone'] ?? '') !== '' ? $u['phone'] : '-') ?></td>
                                <td><span class="badge badge-primary"><?= e(strtoupper((string)($u['role'] ?? 'USER'))) ?></span>
                                    <?php $r = strtolower((string)($u['role'] ?? 'user')); if ($r !== 'admin'): ?>
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="role_user_id" value="<?= (int)($u['id'] ?? 0) ?>">
                                        <input type="hidden" name="new_role" value="<?= $r === 'organisateur' ? 'user' : 'organisateur' ?>">
                                        <button type="submit" class="btn btn-sm btn-primary"><?= $r === 'organisateur' ? 'Retirer organisateur' : 'Nommer organisateur' ?></button>
                                    </form>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= e(($u['job_title'] ?? '') !== '' ? $u['job_title'] : 'Non défini') ?>
                                    <?php if (!empty($u['company'])): ?>
                                        <br><span class="text-muted small"><?= e($u['company']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="wrap"><?= e(($u['bio'] ?? '') !== '' ? $u['bio'] : '-') ?></td>
                                <td>
                                    <?php if ((int)($u['two_fa_enabled'] ?? 0) === 1): ?>
                                        <span class="badge badge-info">Activée</span>
                                    <?php else: ?>
                                        <span class="badge">Non</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $isRowActive ? 'badge-info' : 'badge-secondary' ?>"><?= $isRowActive ? 'Actif' : 'Désactivé' ?></span>
                                </td>
                                <td class="text-end">
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="toggle_user_id" value="<?= (int)($u['id'] ?? 0) ?>">
                                        <input type="hidden" name="new_status" value="<?= $isRowActive ? 0 : 1 ?>">
                                        <button type="submit" class="btn btn-sm <?= $isRowActive ? 'btn-danger' : 'btn-primary' ?>">
                                            <?= $isRowActive ? 'Désactiver' : 'Activer' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
