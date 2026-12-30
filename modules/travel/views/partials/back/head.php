<?php $assets = backAssets(); ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Back Office') ?> – Back Office</title>
    <link rel="icon" type="image/png" href="public/front/img/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<?php if ($assets['built']): ?>
    <!-- CSS compilé du template Rhombus (public/back/assets, généré par "pnpm build") -->
<?php foreach ($assets['css'] as $href): ?>
    <link rel="stylesheet" href="<?= e($href) ?>">
<?php endforeach; ?>
<?php else: ?>
    <!-- Build Rhombus absent : feuille de secours (voir README, section "Compiler le back office") -->
    <link rel="stylesheet" href="public/css/back-fallback.css">
<?php endif; ?>
    <link rel="stylesheet" href="public/css/back-sidebar.css?v=6">
    <style>input.invalid, textarea.invalid, select.invalid { border-color: #f9837c !important; }</style>
</head>
