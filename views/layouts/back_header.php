<?php
// Variables attendues : $pageTitle, $pageSubtitle (optionnel), $active ('destinations' | 'points')
$active = $active ?? '';
$linkOff = 'mb-2 block rounded-lg p-3 text-default no-underline hover:bg-subtle';
$linkOn  = 'mb-2 block rounded-lg bg-primary p-3 text-white no-underline';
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
            <a href="<?= BASE_URL ?>index.php?action=admin" class="text-2xl font-bold text-default no-underline"><img src="<?= BASE_URL ?>assets/images/logo-tuniquest.png" alt="TuniQuest" style="width:100%;background:#fff;border-radius:8px"></a>
        </div>
        <nav class="px-4">
            <a href="<?= BASE_URL ?>index.php?action=admin" class="<?= $linkOff ?>">Dashboard</a>
            <a href="<?= BASE_URL ?>index.php?action=admin_destinations" class="<?= $active === 'destinations' ? $linkOn : $linkOff ?>">Destinations</a>
            <a href="<?= BASE_URL ?>index.php?action=admin_points" class="<?= $active === 'points' ? $linkOn : $linkOff ?>">Points d'intérêt</a>
            <a href="<?= BASE_URL ?>index.php?action=home" class="<?= $linkOff ?>">Front Office</a>
            <a href="<?= BASE_URL ?>index.php?action=logout" class="<?= $linkOff ?>">Sign Out</a>
        </nav>
    </aside>

    <main class="min-w-0 flex-1 p-6 lg:p-8">
        <?php require __DIR__ . '/flash.php'; ?>

        <div class="mb-7">
            <h1 class="mb-2 text-4xl font-bold text-default"><?= htmlspecialchars($pageTitle) ?></h1>
            <?php if (!empty($pageSubtitle)): ?>
                <p class="text-muted"><?= htmlspecialchars($pageSubtitle) ?></p>
            <?php endif; ?>
        </div>
