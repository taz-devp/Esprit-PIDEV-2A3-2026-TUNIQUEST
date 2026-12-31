<?php
$userModelProfile = new User();
$logs = !empty($user['id']) ? $userModelProfile->getHistory((int)$user['id']) : [];
$totalActions = count($logs);
$isActive = (int)($user['is_active'] ?? 0) === 1;
$twoFaEnabled = (int)($user['two_fa_enabled'] ?? 0) === 1;

$profileFields = [
    'full_name' => 'Nom complet',
    'phone'     => 'Téléphone',
    'job_title' => 'Poste',
    'company'   => 'Organisation',
    'bio'       => 'Bio',
];

$filledFields = 0;
$missingLabels = [];
foreach ($profileFields as $field => $label) {
    if (trim((string)($user[$field] ?? '')) !== '') {
        $filledFields++;
    } else {
        $missingLabels[] = $label;
    }
}
$completionRate = (int)round(($filledFields / count($profileFields)) * 100);
?>

<div class="page-head">
    <div>
        <h2>Profil &amp; Identité Professionnelle</h2>
        <p>Espace personnel · <?= e($user['email'] ?? '') ?></p>
    </div>
    <div class="actions">
        <a href="index.php?page=logout" class="btn btn-outline-neutral">Déconnexion</a>
    </div>
</div>

<?php if (!empty($notice)): ?>
    <div class="alert alert-success"><?= e($notice) ?></div>
<?php endif; ?>

<div class="grid grid-4">
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-between gap-2">
                <div>
                    <p class="stat-value"><?= $completionRate ?>%</p>
                    <p class="stat-label">Complétion du profil</p>
                </div>
                <?= icon('account-box', 26, 'text-primary') ?>
            </div>
            <div class="stat-foot">
                <div class="progress" role="progressbar" aria-label="Complétion du profil" aria-valuenow="<?= $completionRate ?>" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar bg-primary" style="width: <?= $completionRate ?>%"></div>
                </div>
                <span class="pct"><?= $filledFields ?>/<?= count($profileFields) ?></span>
            </div>
            <?php if (!empty($missingLabels)): ?>
                <p class="small text-muted" style="margin-top:.75rem;">Manque : <?= e(implode(', ', $missingLabels)) ?></p>
            <?php endif; ?>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-between gap-2">
                <div>
                    <p class="stat-value"><?= $isActive ? 'Actif' : 'Inactif' ?></p>
                    <p class="stat-label">État du compte</p>
                </div>
                <?= icon('stars', 26, 'text-info') ?>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-between gap-2">
                <div>
                    <p class="stat-value"><?= $twoFaEnabled ? 'Activée' : 'Désactivée' ?></p>
                    <p class="stat-label">Authentification 2FA</p>
                </div>
                <?= icon('lock', 26, 'text-secondary') ?>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-between gap-2">
                <div>
                    <p class="stat-value"><?= $totalActions ?></p>
                    <p class="stat-label">Actions enregistrées</p>
                </div>
                <?= icon('description', 26, 'text-warning') ?>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-2-1" style="margin-top: 14px;">
    <div class="card">
        <div class="card-body">
            <h3 class="card-title sm mb-4">Modifier mes informations</h3>
            <form method="post" data-validate>
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label" for="full_name">Nom complet</label>
                    <input id="full_name" class="form-control" type="text" name="full_name" data-rules="required|name" value="<?= e($user['full_name'] ?? '') ?>" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="phone">Téléphone</label>
                        <input id="phone" class="form-control" type="text" name="phone" data-rules="phone" value="<?= e($user['phone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="job_title">Poste / Titre professionnel</label>
                        <input id="job_title" class="form-control" type="text" name="job_title" data-rules="maxlen:100" value="<?= e($user['job_title'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="company">Organisation / Équipe</label>
                    <input id="company" class="form-control" type="text" name="company" data-rules="maxlen:100" value="<?= e($user['company'] ?? 'Yalla Dev') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="bio">Bio professionnelle</label>
                    <textarea id="bio" class="form-control" name="bio" rows="4" data-rules="maxlen:1000"><?= e($user['bio'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </form>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-body">
                <div class="d-flex align-center gap-4 mb-4">
                    <span class="rb-avatar rb-avatar-lg"><?= e(initials($user['full_name'] ?? '')) ?></span>
                    <div>
                        <h3 class="card-title sm mb-0"><?= e($user['full_name'] ?? '-') ?></h3>
                        <p class="text-muted"><?= e(strtoupper((string)($user['role'] ?? 'USER'))) ?></p>
                    </div>
                </div>
                <p style="margin-bottom:.375rem;"><strong>Poste :</strong> <?= e(($user['job_title'] ?? '') !== '' ? $user['job_title'] : 'Non défini') ?></p>
                <p style="margin-bottom:.375rem;"><strong>Organisation :</strong> <?= e($user['company'] ?? 'Yalla Dev') ?></p>
                <p class="text-muted" style="margin-top:.75rem;"><?= e(($user['bio'] ?? '') !== '' ? $user['bio'] : 'Aucune bio renseignée.') ?></p>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h3 class="card-title sm">Sécurité &amp; Historique</h3>
                <p class="text-muted mb-4">Gérez votre mot de passe, la double authentification et vos connexions.</p>
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="index.php?page=security" class="btn btn-primary btn-sm">Sécurité &amp; 2FA</a>
                    <a href="index.php?page=history" class="btn btn-outline-neutral btn-sm">Voir l'historique</a>
                </div>
                <form method="post" data-confirm="Confirmer la désactivation de votre compte ?">
                <?= csrf_field() ?>
                    <button type="submit" name="deactivate" value="1" class="btn btn-danger btn-sm">Désactiver mon compte</button>
                </form>
            </div>
        </div>
    </div>
</div>
