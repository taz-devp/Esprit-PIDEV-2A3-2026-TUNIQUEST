<?php
/**
 * views/deactivate.php
 * Expects: $errors (array), $csrfToken (string)
 */
ob_start();
?>
<div class="card">
    <div class="card-header">
        <h1 class="text-danger">Désactiver mon compte</h1>
        <p>Cette action suspendra l'accès à votre compte.</p>
    </div>

    <div class="warning-box">
        <strong>Attention :</strong> Votre compte sera désactivé et vous serez déconnecté immédiatement.
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form id="deactivate-form" method="POST" action="index.php?action=deactivate">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '', ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-group">
            <label for="reason">Raison de la désactivation *</label>
            <select id="reason" name="reason" required>
                <option value="">-- Choisir une raison --</option>
                <option value="pause">Je fais une pause temporaire</option>
                <option value="privacy">Préoccupations liées à la confidentialité</option>
                <option value="other">Autre raison</option>
            </select>
        </div>

        <div class="form-group">
            <label for="current_password">Mot de passe actuel (pour confirmer) *</label>
            <input type="password" id="current_password" name="current_password" required
                   autocomplete="current-password" placeholder="Entrez votre mot de passe">
        </div>

        <button type="submit" class="btn btn-primary">Désactiver mon compte</button>
    </form>
</div>

<!-- Modale de confirmation -->
<div id="confirm-modal" class="modal hidden">
    <div class="modal-content">
        <h3>Confirmer la désactivation ?</h3>
        <p>Êtes-vous sûr de vouloir désactiver votre compte maintenant ?</p>
        <div class="modal-actions">
            <button type="button" id="btn-cancel-modal" class="btn btn-secondary">Annuler</button>
            <button type="button" id="btn-confirm-deactivate" class="btn btn-primary">Oui, désactiver</button>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        const form = document.getElementById("deactivate-form");
        const modal = document.getElementById("confirm-modal");
        const btnCancel = document.getElementById("btn-cancel-modal");
        const btnConfirm = document.getElementById("btn-confirm-deactivate");
        let confirmed = false;

        form.addEventListener("submit", (e) => {
            if (!confirmed) {
                e.preventDefault();
                modal.classList.remove("hidden");
            }
        });

        btnCancel.addEventListener("click", () => {
            modal.classList.add("hidden");
        });

        btnConfirm.addEventListener("click", () => {
            confirmed = true;
            modal.classList.add("hidden");
            form.submit();
        });
    });
</script>
<?php
$content = ob_get_clean();
$title = 'Désactiver mon compte - YallaDev';
require __DIR__ . '/layout.php';