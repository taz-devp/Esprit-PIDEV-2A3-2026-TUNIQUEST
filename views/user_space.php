
<?php
ob_start();
?>

<div class="container">
    <h1>Welcome, <?= htmlspecialchars($user->getUsername()) ?> 👋</h1>

    <p>Role: User</p>

    <table border="1" cellpadding="10">
        <tr>
            <th>ID</th>
            <td><?= $user->getId() ?></td>
        </tr>

        <tr>
            <th>Username</th>
            <td><?= htmlspecialchars($user->getUsername()) ?></td>
        </tr>

        <tr>
            <th>Email</th>
            <td><?= htmlspecialchars($user->getEmail()) ?></td>
        </tr>

        <tr>
            <th>Member since</th>
            <td><?= htmlspecialchars($user->getCreatedAt()) ?></td>
        </tr>
    </table>

    <br>

    <a href="index.php?action=logout">Logout</a>
</div>

<?php
$content = ob_get_clean();
$title = 'My space';
echo $content;
?>
