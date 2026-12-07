<?php
$pageTitle    = 'Ajouter un utilisateur';
$pageSubtitle = 'Créer un nouveau compte sur TuniQuest';
$active       = 'utilisateurs';
require __DIR__ . '/../../layouts/back_header.php';
?>

<div class="card" style="max-width:700px;">
    <div class="card-body">
        <?php if (!empty($erreur)): ?>
            <div class="bo-alert-danger"><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>index.php?action=add_utilisateur">
            <p>
                <label>Nom complet</label><br>
                <input type="text" name="nom" required class="form-control form-control-bordered" style="width:100%;" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
            </p>

            <p>
                <label>Adresse email</label><br>
                <input type="email" name="email" required class="form-control form-control-bordered" style="width:100%;" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </p>

            <p>
                <label>Mot de passe</label><br>
                <input type="password" name="mot_de_passe" required minlength="8" class="form-control form-control-bordered" style="width:100%;">
            </p>

            <p>
                <label>Rôle</label><br>
                <select name="role" required class="form-control form-control-bordered" style="width:100%;">
                    <option value="user">Utilisateur</option>
                    <option value="admin">Administrateur</option>
                </select>
            </p>

            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <a href="<?= BASE_URL ?>index.php?action=admin_utilisateurs" class="btn btn-outline-neutral">Annuler</a>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../../layouts/back_footer.php'; ?>
