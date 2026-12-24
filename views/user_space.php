<?php
/**
 * views/user_space.php (stand-in de test, workshop 5.3)
 * Expects: $user (UserModel)
 */
ob_start();
?>
<div class="container wide">
    <h1>Welcome, <?= htmlspecialchars($user->getUsername(), ENT_QUOTES, 'UTF-8') ?></h1>
    <p><span class="badge badge-user">Role: <?= htmlspecialchars($user->getRole(), ENT_QUOTES, 'UTF-8') ?></span></p>
    <table>
        <tr><th>ID</th><td><?= $user->getId() ?></td></tr>
        <tr><th>Username</th><td><?= htmlspecialchars($user->getUsername(), ENT_QUOTES, 'UTF-8') ?></td></tr>
        <tr><th>Email</th><td><?= htmlspecialchars($user->getEmail(), ENT_QUOTES, 'UTF-8') ?></td></tr>
    </table>
    <p><a href="index.php?action=experiences">Browse experiences and write a review</a></p>
</div>
<?php
$content = ob_get_clean();
$title = 'My space - TuniQuest';
require __DIR__ . '/layout.php';
