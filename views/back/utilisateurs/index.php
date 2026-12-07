<?php
$pageTitle    = 'Utilisateurs';
$pageSubtitle = 'Consulter et gérer les comptes utilisateurs';
$active       = 'utilisateurs';
$pageAction   = ['label' => '+ Ajouter un utilisateur', 'href' => BASE_URL . 'index.php?action=add_utilisateur'];
require __DIR__ . '/../../layouts/back_header.php';
?>

<div class="card">
    <div class="card-body">
        <div style="overflow-x:auto;">
            <table class="bo-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateurs as $u): ?>
                        <tr>
                            <td><?= htmlspecialchars($u['id']) ?></td>
                            <td><?= htmlspecialchars($u['nom']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><span class="bo-badge"><?= htmlspecialchars($u['role']) ?></span></td>
                            <td>
                                <div class="flex gap-2">
                                    <a href="<?= BASE_URL ?>index.php?action=edit_utilisateur&id=<?= (int) $u['id'] ?>" class="btn btn-outline-neutral btn-sm">Modifier</a>
                                    <?php if ((int) $u['id'] !== (int) $_SESSION['utilisateur']['id']): ?>
                                        <a href="<?= BASE_URL ?>index.php?action=delete_utilisateur&id=<?= (int) $u['id'] ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Supprimer cet utilisateur ?')">Supprimer</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($utilisateurs)): ?>
                        <tr>
                            <td colspan="5" style="text-align:center; padding:1.5rem; color:var(--text-color-muted,#898989);">Aucun utilisateur trouvé.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../../layouts/back_footer.php'; ?>
