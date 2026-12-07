<?php
$pageTitle    = "Points d'intérêt";
$pageSubtitle = "Liste des points d'intérêt touristiques";
$active       = 'points';
$pageAction   = ['label' => '+ Ajouter un point', 'href' => BASE_URL . 'index.php?action=add_point'];
require __DIR__ . '/../../layouts/back_header.php';
?>

<div class="card">
            <div class="card-body">
                <?php if (empty($points)): ?>
                    <p class="py-6 text-center text-muted">
                        Aucun point d'intérêt pour le moment.
                    </p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="bo-table">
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

<?php require __DIR__ . '/../../layouts/back_footer.php'; ?>
