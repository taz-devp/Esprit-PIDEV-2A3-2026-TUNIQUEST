<?php $u = currentUser(); $f = flash(); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Événements &amp; Festivals</title>
  <link rel="stylesheet" href="public/css/style.css">
</head>
<body>
<nav class="navbar">
  <a class="brand" href="index.php">Événements &amp; Festivals</a>
  <div class="links">
    <a href="index.php?c=event">Événements</a>
    <?php if ($u): ?>
      <a href="index.php?c=registration&a=mine">Mes inscriptions</a>
      <?php if (in_array($u['role'], ['admin', 'organisateur'], true)): ?>
        <a href="index.php?c=admin_event">Back Office</a>
      <?php endif; ?>
      <span class="user"><?= e($u['nom']) ?> (<?= e($u['role']) ?>)</span>
      <a href="index.php?c=auth&a=logout">Déconnexion</a>
    <?php else: ?>
      <a href="index.php?c=auth&a=login">Connexion</a>
      <a href="index.php?c=auth&a=register">Inscription</a>
    <?php endif; ?>
  </div>
</nav>
<main class="container">
<?php if ($f): ?>
  <div class="alert <?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
<?php endif; ?>
