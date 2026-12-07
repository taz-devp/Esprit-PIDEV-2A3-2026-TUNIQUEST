<?php
$allUsers = $users ?? [];
$totalUsers = count($allUsers);
$activeUsers = 0;
$twoFaUsers = 0;
$adminUsers = 0;

foreach ($allUsers as $u) {
    if ((int) ($u['is_active'] ?? 1) === 1) {
        $activeUsers++;
    }
    if ((int) ($u['two_fa_enabled'] ?? 0) === 1) {
        $twoFaUsers++;
    }
    if (($u['role'] ?? '') === 'admin') {
        $adminUsers++;
    }
}

$ICON_USERS = 'M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z';
$ICON_USER  = 'M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm-7 3c1.93 0 3.5 1.57 3.5 3.5S13.93 13 12 13s-3.5-1.57-3.5-3.5S10.07 6 12 6zm7 13H5v-.23c0-.62.28-1.2.76-1.58C7.47 15.82 9.64 15 12 15s4.53.82 6.24 2.19c.48.38.76.97.76 1.58V19z';
$ICON_LOCK  = 'M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z';
$ICON_STAR  = 'M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z';

$cards = [
    ['Total Utilisateurs', $totalUsers,  $ICON_USERS, 'primary',   null],
    ['Comptes Actifs',     $activeUsers, $ICON_USER,  'info',      $totalUsers ? (int) round($activeUsers / $totalUsers * 100) : 0],
    ['2FA Activée',        $twoFaUsers,  $ICON_LOCK,  'warning',   $totalUsers ? (int) round($twoFaUsers / $totalUsers * 100) : 0],
    ['Administrateurs',    $adminUsers,  $ICON_STAR,  'secondary', $totalUsers ? (int) round($adminUsers / $totalUsers * 100) : 0],
];
?>
<div class="mb-7 flex flex-wrap items-start justify-between gap-6">
  <div>
    <h2 class="mb-2.5 text-3xl leading-[1.2] font-bold text-default">Utilisateurs &amp; Statistiques</h2>
    <p class="mb-0 text-muted">Vue globale des comptes inscrits, statuts et authentification 2FA</p>
  </div>
  <div class="flex flex-wrap gap-4 pt-1.5">
    <a class="<?= bkBtn('outline') ?>" href="index.php?c=admin_dashboard">Tableau de bord</a>
  </div>
</div>

<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
  <?php foreach ($cards as [$label, $value, $icon, $color, $percent]): ?>
  <div class="card">
    <div class="card-body">
      <div class="flex items-start justify-between gap-2">
        <div>
          <p class="mb-1.5 text-2xl leading-tight font-bold text-default"><?= (int) $value ?></p>
          <p class="mb-0 text-muted"><?= e($label) ?></p>
        </div>
        <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" class="shrink-0 text-<?= $color ?>" fill="currentColor" aria-hidden="true" viewBox="0 0 24 24"><path d="<?= $icon ?>"/></svg>
      </div>
      <?php if ($percent !== null): ?>
        <div class="mt-4 flex items-center gap-3">
          <div class="progress grow" role="progressbar" aria-label="<?= e($label) ?>" aria-valuenow="<?= (int) $percent ?>" aria-valuemin="0" aria-valuemax="100">
            <div class="progress-bar bg-primary" style="width: <?= (int) $percent ?>%"></div>
          </div>
          <span class="text-xs text-muted"><?= (int) $percent ?> %</span>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="card mt-3.5">
  <div class="card-body px-4 pb-4">
    <div class="px-4">
      <h3 class="card-title mb-1.5">Liste des Utilisateurs (<?= $totalUsers ?>)</h3>
      <p class="card-subtitle mb-0">Comptes inscrits, du plus récent au plus ancien</p>
    </div>
    <div class="mt-4.5 overflow-x-auto">
      <table class="table table-striped-odd mb-0 whitespace-nowrap">
        <thead>
          <tr>
            <th>ID</th>
            <th>Nom</th>
            <th>Email</th>
            <th>Téléphone</th>
            <th>Rôle</th>
            <th>Poste &amp; Organisation</th>
            <th>2FA</th>
            <th>État</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!$allUsers): ?>
          <tr><td colspan="9" class="text-center text-muted">Aucun utilisateur trouvé.</td></tr>
        <?php endif; ?>
        <?php foreach ($allUsers as $u):
            $uid = (int) $u['id'];
            $isRowActive = (int) ($u['is_active'] ?? 1) === 1;
            $has2fa = (int) ($u['two_fa_enabled'] ?? 0) === 1;
            $isAdmin = ($u['role'] ?? '') === 'admin';
        ?>
          <tr>
            <td><?= $uid ?></td>
            <td class="font-medium text-default"><?= e($u['nom']) ?></td>
            <td><?= e($u['email']) ?></td>
            <td><?= e(($u['phone'] ?? '') !== '' ? $u['phone'] : '-') ?></td>
            <td><span class="<?= bkBadge($isAdmin ? 'confirmee' : 'muted') ?>"><?= e(strtoupper($u['role'])) ?></span></td>
            <td>
              <span class="block text-default"><?= e(($u['job_title'] ?? '') !== '' ? $u['job_title'] : 'Non défini') ?></span>
              <?php if (!empty($u['company'])): ?>
                <span class="block text-xs text-muted"><?= e($u['company']) ?></span>
              <?php endif; ?>
            </td>
            <td><span class="<?= bkBadge($has2fa ? 'confirmee' : 'muted') ?>"><?= $has2fa ? 'Activée' : 'Non' ?></span></td>
            <td><span class="<?= bkBadge($isRowActive ? 'confirmee' : 'wait') ?>"><?= $isRowActive ? 'Actif' : 'Désactivé' ?></span></td>
            <td>
              <div class="flex items-center justify-end gap-2">
                <form method="post" action="index.php?c=admin_user&a=toggle" class="m-0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="toggle_user_id" value="<?= $uid ?>">
                  <input type="hidden" name="new_status" value="<?= $isRowActive ? 0 : 1 ?>">
                  <button type="submit" class="<?= bkBtn($isRowActive ? 'danger' : 'primary', true) ?>">
                    <?= $isRowActive ? 'Désactiver' : 'Activer' ?>
                  </button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
