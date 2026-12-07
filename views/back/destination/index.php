<?php
$pageTitle    = 'Destinations';
$pageSubtitle = 'Gestion des destinations touristiques';
$active       = 'destinations';
$pageAction   = ['label' => '+ Ajouter une destination', 'href' => BASE_URL . 'index.php?action=add_destination'];
require __DIR__ . '/../../layouts/back_header.php';
?>

<div class="card" style="margin-bottom:1.5rem;">
                <div class="card-body">
                    <form method="GET" action="<?= BASE_URL ?>index.php" class="flex flex-wrap items-center gap-3">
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

                        <a href="<?= BASE_URL ?>index.php?action=admin_destinations" class="btn btn-outline-neutral">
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
                            <table class="bo-table">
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
                                                    <a href="<?= BASE_URL ?>index.php?action=edit_destination&id=<?= (int) $d['id'] ?>" class="btn btn-outline-neutral btn-sm">
                                                        Modifier
                                                    </a>

                                                    <a href="<?= BASE_URL ?>index.php?action=delete_destination&id=<?= (int) $d['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Supprimer cette destination ?')">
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

<?php require __DIR__ . '/../../layouts/back_footer.php'; ?>
