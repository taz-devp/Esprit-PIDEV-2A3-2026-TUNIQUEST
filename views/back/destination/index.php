
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Destinations - TuniQuest</title>
    <link rel="stylesheet" href="/voyage/assets/back/assets/main-D5ZJjTKu.css">
    <script defer src="/voyage/assets/back/assets/main-yyuNVI5H.js"></script>
</head>
<body class="bg-subtle">
    <div class="flex min-h-screen">
        <aside class="w-64 shrink-0 border-default bg-default border-e">
            <div class="p-6">
                <a href="/voyage/index.php?action=admin" class="text-2xl font-bold text-default no-underline">
                    TuniQuest
                </a>
            </div>

            <nav class="px-4">
                <a href="/voyage/index.php?action=admin" class="mb-2 block rounded-lg p-3 text-default no-underline hover:bg-subtle">
                    Dashboard
                </a>

                <a href="/voyage/index.php?action=admin_destinations" class="mb-2 block rounded-lg bg-primary p-3 text-white no-underline">
                    Destinations
                </a>

                <a href="/voyage/index.php?action=admin_points" class="mb-2 block rounded-lg p-3 text-default no-underline hover:bg-subtle">
                    Points d'intérêt
                </a>

                <a href="/voyage/index.php?action=home" class="mb-2 block rounded-lg p-3 text-default no-underline hover:bg-subtle">
                    Front Office
                </a>

                <a href="/voyage/index.php?action=logout" class="mb-2 block rounded-lg p-3 text-default no-underline hover:bg-subtle">
                    Sign Out
                </a>
            </nav>
        </aside>

        <main class="min-w-0 flex-1 p-6 lg:p-8">

            <?php require __DIR__ . '/../../layouts/flash.php'; ?>

            <div class="mb-7 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="mb-2 text-4xl font-bold text-default">Destinations</h1>
                    <p class="text-muted">Gestion des destinations touristiques</p>
                </div>

                <a href="/voyage/index.php?action=add_destination" class="btn btn-primary">
                    + Ajouter une destination
                </a>
            </div>

            <div class="card mb-6">
                <div class="card-body">
                    <form method="GET" action="/voyage/index.php" class="flex flex-wrap items-center gap-3">
                        <input type="hidden" name="action" value="admin_destinations">

                        <input
                            type="text"
                            name="q"
                            value="<?= htmlspecialchars($recherche ?? '') ?>"
                            placeholder="Rechercher par nom ou pays..."
                            class="form-control form-control-bordered min-w-0 flex-1"
                        >

                        <button type="submit" class="btn btn-primary">
                            Rechercher
                        </button>

                        <a href="/voyage/index.php?action=admin_destinations" class="btn btn-outline-neutral">
                            Réinitialiser
                        </a>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <?php if (empty($destinations)): ?>
                        <p class="py-6 text-center text-muted">
                            Aucune destination trouvée.
                        </p>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table class="table table-striped-odd mb-0 whitespace-nowrap">
                                <thead>
                                    <tr>
                                        <th>Nom</th>
                                        <th>Pays</th>
                                        <th>Prix moyen</th>
                                        <th>Points d'intérêt</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($destinations as $d): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($d['nom'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($d['pays'] ?? '') ?></td>
                                            <td><?= htmlspecialchars($d['prix_moyen'] ?? 0) ?> DT</td>
                                            <td><?= htmlspecialchars($d['points_count'] ?? $d['nombre_points'] ?? $d['nb_points'] ?? 0) ?></td>
                                            <td>
                                                <div class="flex gap-2">
                                                    <a href="/voyage/index.php?action=edit_destination&id=<?= (int) $d['id'] ?>" class="btn btn-outline-neutral btn-sm">
                                                        Modifier
                                                    </a>

                                                    <a href="/voyage/index.php?action=delete_destination&id=<?= (int) $d['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Supprimer cette destination ?')">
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
