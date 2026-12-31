<div class="page-head">
    <div>
        <h2>Sécurité &amp; 2FA</h2>
        <p>Protégez votre compte : mot de passe et double authentification</p>
    </div>
</div>

<?php if (!empty($notice)): ?>
    <div class="alert alert-success"><?= e($notice) ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="grid grid-2">
    <div class="card">
        <div class="card-body">
            <h3 class="card-title sm mb-4">Changer mon mot de passe</h3>
            <form method="post" data-user-form="password" data-validate>
                <?= csrf_field() ?>
                <div class="form-group">
                    <label class="form-label" for="current_password">Mot de passe actuel</label>
                    <div class="input-icon">
                        <input id="current_password" class="form-control" type="password" name="current_password" data-toggle-target data-rules="required" required>
                        <button type="button" data-toggle-btn aria-label="Afficher / masquer"><?= icon('visibility', 20) ?></button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="new_password">Nouveau mot de passe</label>
                    <div class="input-icon">
                        <input id="new_password" class="form-control" type="password" name="new_password" data-toggle-target data-rules="required|password" required>
                        <button type="button" data-toggle-btn aria-label="Afficher / masquer"><?= icon('visibility', 20) ?></button>
                    </div>
                </div>
                <button type="submit" name="change_password" class="btn btn-primary">Mettre à jour</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h3 class="card-title sm mb-4">Authentification à 2 facteurs (2FA)</h3>
            <p class="mb-4">
                Statut actuel :
                <?php if ((int)$user['two_fa_enabled'] === 1): ?>
                    <span class="badge badge-info">Activée</span>
                <?php else: ?>
                    <span class="badge badge-secondary">Désactivée</span>
                <?php endif; ?>
            </p>
            <p class="text-muted mb-6">Un code à 6 chiffres vous sera demandé à chaque connexion lorsque la 2FA est activée.</p>
            <form method="post">
                <?= csrf_field() ?>
                <button type="submit" name="toggle_2fa" class="btn btn-primary">
                    <?= (int)$user['two_fa_enabled'] === 1 ? 'Désactiver la 2FA' : 'Activer la 2FA' ?>
                </button>
            </form>
        </div>
    </div>
</div>
