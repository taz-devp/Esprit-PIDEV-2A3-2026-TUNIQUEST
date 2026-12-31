
<?php
$base = BASE_URL . 'assets/back/assets/';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des utilisateurs - TuniQuest</title>
    <link rel="stylesheet" href="<?= $base ?>main-D5ZJjTKu.css">
</head>
<body class="min-h-screen bg-body text-body-color">

<div class="flex min-h-screen">
    <aside class="w-64 bg-secondary-darker p-6 text-white">
        <h2 class="mb-10 text-2xl font-bold">TuniQuest</h2>

        <nav class="flex flex-col gap-4">
            <a href="<?= BASE_URL ?>index.php?action=admin" class="rounded-lg p-3 hover:bg-secondary">Dashboard</a>
            <a href="<?= BASE_URL ?>index.php?action=admin_destinations" class="rounded-lg p-3 hover:bg-secondary">Destinations</a>
            <a href="<?= BASE_URL ?>index.php?action=admin_points" class="rounded-lg p-3 hover:bg-secondary">Points d'intérêt</a>
            <a href="<?= BASE_URL ?>index.php?action=admin_utilisateurs" class="rounded-lg bg-primary p-3">Utilisateurs</a>
            <a href="<?= BASE_URL ?>index.php?action=home" class="rounded-lg p-3 hover:bg-secondary">Site web</a>
            <a href="<?= BASE_URL ?>index.php?action=logout" class="rounded-lg p-3 hover:bg-secondary">Déconnexion</a>
        </nav>
    </aside>

    <main class="flex-1 p-8">
        <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold">Gestion des utilisateurs</h1>
                <p class="mt-2 text-muted">Consulter et gérer les comptes utilisateurs</p>
            </div>

            <a href="<?= BASE_URL ?>index.php?action=add_utilisateur" class="rounded-lg bg-primary px-5 py-3 font-semibold text-white hover:bg-primary-dark">
                + Ajouter un utilisateur
            </a>
        </div>

        <div class="overflow-x-auto rounded-xl border border-border bg-white p-6">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-border">
                        <th class="p-4">ID</th>
                        <th class="p-4">Nom</th>
                        <th class="p-4">Email</th>
                        <th class="p-4">Rôle</th>
                        <th class="p-4">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($utilisateurs as $u): ?>
                        <tr class="border-b border-border">
                            <td class="p-4"><?= htmlspecialchars($u['id']) ?></td>
                            <td class="p-4"><?= htmlspecialchars($u['nom']) ?></td>
                            <td class="p-4"><?= htmlspecialchars($u['email']) ?></td>
                            <td class="p-4">
                                <span class="rounded-full bg-primary-lighter px-3 py-1 text-primary-darker">
                                    <?= htmlspecialchars($u['role']) ?>
                                </span>
                            </td>
                            <td class="p-4">
                                <div class="flex gap-3">
                                    <a href="<?= BASE_URL ?>index.php?action=edit_utilisateur&id=<?= $u['id'] ?>" class="font-semibold text-info">Modifier</a>
                                    <?php if ((int) $u['id'] !== (int) $_SESSION['utilisateur']['id']): ?>
                                        <a href="<?= BASE_URL ?>index.php?action=delete_utilisateur&id=<?= $u['id'] ?>" class="font-semibold text-danger" onclick="return confirm('Supprimer cet utilisateur ?')">Supprimer</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($utilisateurs)): ?>
                        <tr>
                            <td colspan="5" class="p-6 text-center text-muted">Aucun utilisateur trouvé.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

</body>
</html>
