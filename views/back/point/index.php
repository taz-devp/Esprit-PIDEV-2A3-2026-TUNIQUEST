
<?php
$pageTitle = "Gestion des points d'intérêt";
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> - TuniQuest</title>

    <link rel="stylesheet" href="<?= BASE_URL ?>assets/back/assets/main-D5ZJjTKu.css">
    <script defer src="<?= BASE_URL ?>assets/back/assets/main-yyuNVI5H.js"></script>
</head>

<body class="bg-subtle">
<div class="flex min-h-screen">

    <aside class="w-64 shrink-0 border-default bg-default border-e">
        <div class="p-6">
            <a href="<?= BASE_URL ?>index.php?action=admin" class="text-2xl font-bold text-default no-underline">
                TuniQuest
            </a>
        </div>

        <nav class="px-4">
            <a href="<?= BASE_URL ?>index.php?action=admin" class="mb-2 block rounded-lg p-3 text-default no-underline hover:bg-subtle">
                Dashboard
            </a>

            <a href="<?= BASE_URL ?>index.php?action=admin_destinations" class="mb-2 block rounded-lg p-3 text-default no-underline hover:bg-subtle">
                Destinations
            </a>

            <a href="<?= BASE_URL ?>index.php?action=admin_points" class="mb-2 block rounded-lg bg-primary p-3 text-white no-underline">
                Points d'intérêt
            </a>

            <a href="<?= BASE_URL ?>index.php?action=home" class="mb-2 block rounded-lg p-3 text-default no-underline hover:bg-subtle">
                Front Office
            </a>

            <a href="<?= BASE_URL ?>index.php?action=logout" class="mb-2 block rounded-lg p-3 text-default no-underline hover:bg-subtle">
                Sign Out
            </a>
        </nav>
    </aside>

    <main class="min-w-0 flex-1 p-6 lg:p-8">

        <?php require __DIR__ . '/../../layouts/flash.php'; ?>

        <div class="mb-7 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="mb-2 text-4xl font-bold text-default">Points d'intérêt</h1>
                <p class="text-muted">Liste des points d'intérêt touristiques</p>
            </div>

            <a href="<?= BASE_URL ?>index.php?action=add_point" class="btn btn-primary">
                + Ajouter un point
            </a>
        </div>

        <div class="card">
            <div class="card-body">
                <?php if (empty($points)): ?>
                    <p class="py-6 text-center text-muted">
                        Aucun point d'intérêt pour le moment.
                    </p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="table table-striped-odd mb-0 whitespace-nowrap">
                            <thead>
                                <tr>
                                    <th>Nom</th>
                                    <th>Type</th>
                                    <th>Destination</th>
                                    <th>Adresse</th>
                                    <th>Prix d'entrée</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($points as $p): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($p['nom']) ?></td>
                                        <td><?= htmlspecialchars($p['type']) ?></td>
                                        <td>
                                            <?= htmlspecialchars($p['destination_nom']) ?>
                                            (<?= htmlspecialchars($p['destination_pays']) ?>)
                                        </td>
                                        <td><?= htmlspecialchars($p['adresse'] ?? '') ?></td>
                                        <td>
                                            <?= ($p['prix_entree'] ?? 0) > 0
                                                ? htmlspecialchars($p['prix_entree']) . ' DT'
                                                : 'Gratuit' ?>
                                        </td>
                                        <td>
                                            <div class="flex gap-2">
                                                <a href="<?= BASE_URL ?>index.php?action=edit_point&id=<?= (int) $p['id'] ?>" class="btn btn-outline-neutral btn-sm">
                                                    Modifier
                                                </a>

                                                <a href="<?= BASE_URL ?>index.php?action=delete_point&id=<?= (int) $p['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Supprimer ce point d’intérêt ?')">
                                                    Supprimer
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </main>
</div>
</body>
</html>
