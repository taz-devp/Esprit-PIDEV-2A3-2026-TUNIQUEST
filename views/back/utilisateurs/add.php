
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un utilisateur - TuniQuest</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/back/assets/main-D5ZJjTKu.css">
</head>
<body class="min-h-screen bg-body p-8 text-body-color">

<div class="mx-auto max-w-2xl">
    <div class="mb-8">
        <h1 class="text-3xl font-bold">Ajouter un utilisateur</h1>
        <p class="mt-2 text-muted">Créer un nouveau compte sur TuniQuest</p>
    </div>

    <div class="rounded-xl border border-border bg-white p-8">
        <?php if (!empty($erreur)): ?>
            <div class="mb-5 rounded-lg bg-danger-lighter p-4 text-danger">
                <?= htmlspecialchars($erreur) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= BASE_URL ?>index.php?action=add_utilisateur" class="flex flex-col gap-5">
            <div>
                <label class="mb-2 block font-semibold">Nom complet</label>
                <input type="text" name="nom" required class="w-full rounded-lg border border-border p-3" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
            </div>

            <div>
                <label class="mb-2 block font-semibold">Adresse email</label>
                <input type="email" name="email" required class="w-full rounded-lg border border-border p-3" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div>
                <label class="mb-2 block font-semibold">Mot de passe</label>
                <input type="password" name="mot_de_passe" required minlength="8" class="w-full rounded-lg border border-border p-3">
            </div>

            <div>
                <label class="mb-2 block font-semibold">Rôle</label>
                <select name="role" required class="w-full rounded-lg border border-border p-3">
                    <option value="user">Utilisateur</option>
                    <option value="admin">Administrateur</option>
                </select>
            </div>

            <div class="flex gap-3">
                <button type="submit" class="rounded-lg bg-primary px-6 py-3 font-semibold text-white hover:bg-primary-dark">Enregistrer</button>
                <a href="<?= BASE_URL ?>index.php?action=admin_utilisateurs" class="rounded-lg border border-border px-6 py-3">Annuler</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>
