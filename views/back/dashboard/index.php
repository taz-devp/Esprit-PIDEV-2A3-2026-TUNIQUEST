<?php
$pageTitle = 'Dashboard';

// Petite fonction d'aide : largeur (%) d'une barre par rapport au maximum
$pct = function ($valeur, array $lignes) {
    $max = 0;
    foreach ($lignes as $l) { $max = max($max, (int) $l['total']); }
    return $max > 0 ? round(((int) $valeur / $max) * 100) : 0;
};

$card  = 'rounded-xl border border-default bg-default p-6';
$grid3 = 'display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:20px; margin-bottom:24px;';
$grid2 = 'display:grid; grid-template-columns:repeat(auto-fit,minmax(320px,1fr)); gap:20px; margin-bottom:24px;';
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
    <style>
        .bar-row { margin-bottom: 14px; }
        .bar-label { display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 6px; }
        .bar-track { height: 10px; border-radius: 999px; background: rgba(128,128,128,.18); overflow: hidden; }
        .bar-fill  { height: 100%; border-radius: 999px; background: #3b6cf6; }
        .bar-fill.alt { background: #1f9d6b; }
        .dash-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .dash-table th { text-align: left; padding: 8px 0; opacity: .65; font-weight: 600; }
        .dash-table td { padding: 10px 0; border-top: 1px solid rgba(128,128,128,.2); }
    </style>
</head>

<body class="bg-subtle">
<div class="flex min-h-screen">

    <aside class="w-64 shrink-0 border-default bg-default border-e">
        <div class="p-6">
            <a href="<?= BASE_URL ?>index.php?action=admin" class="text-2xl font-bold text-default no-underline">TuniQuest</a>
        </div>
        <nav class="px-4">
            <a href="<?= BASE_URL ?>index.php?action=admin" class="<?= $linkOn ?>">Dashboard</a>
            <a href="<?= BASE_URL ?>index.php?action=admin_destinations" class="<?= $linkOff ?>">Destinations</a>
            <a href="<?= BASE_URL ?>index.php?action=admin_points" class="<?= $linkOff ?>">Points d'intérêt</a>
            <a href="<?= BASE_URL ?>index.php?action=admin_utilisateurs" class="<?= $linkOff ?>">Utilisateurs</a>
            <a href="<?= BASE_URL ?>index.php?action=home" class="<?= $linkOff ?>">Front Office</a>
            <a href="<?= BASE_URL ?>index.php?action=logout" class="<?= $linkOff ?>">Sign Out</a>
        </nav>
    </aside>

    <main class="min-w-0 flex-1 p-6 lg:p-8">

        <?php require __DIR__ . '/../../layouts/flash.php'; ?>

        <div class="mb-7">
            <h1 class="mb-2 text-4xl font-bold text-default">Dashboard</h1>
            <p class="text-muted">Bienvenue, <?= htmlspecialchars($_SESSION['utilisateur']['nom'] ?? 'Admin') ?>. Voici une vue d'ensemble de TuniQuest.</p>
        </div>

        <!-- Compteurs -->
        <div style="<?= $grid3 ?>">
            <div class="<?= $card ?>">
                <p class="mb-2 text-muted">Destinations</p>
                <h3 class="text-3xl font-bold text-default"><?= $destinationsTotal ?></h3>
                <a href="<?= BASE_URL ?>index.php?action=admin_destinations" class="mt-4 inline-block">Voir les destinations</a>
            </div>
            <div class="<?= $card ?>">
                <p class="mb-2 text-muted">Points d'intérêt</p>
                <h3 class="text-3xl font-bold text-default"><?= $pointsTotal ?></h3>
                <a href="<?= BASE_URL ?>index.php?action=admin_points" class="mt-4 inline-block">Voir les points</a>
            </div>
            <div class="<?= $card ?>">
                <p class="mb-2 text-muted">Utilisateurs</p>
                <h3 class="text-3xl font-bold text-default"><?= $utilisateursTotal ?></h3>
                <a href="<?= BASE_URL ?>index.php?action=admin_utilisateurs" class="mt-4 inline-block">Voir les utilisateurs</a>
            </div>
            <div class="<?= $card ?>">
                <p class="mb-2 text-muted">Prix moyen d'une destination</p>
                <h3 class="text-3xl font-bold text-default"><?= number_format($prixMoyenDestinations, 0, ',', ' ') ?> DT</h3>
                <p class="mt-4 text-muted">Entrée moyenne : <?= number_format($prixMoyenEntree, 2, ',', ' ') ?> DT</p>
            </div>
        </div>

        <?php if ($destinationsSansPoint > 0): ?>
            <div style="background:#fff4e0; color:#8a5a00; border:1px solid #f3d9a4; padding:12px 16px; border-radius:8px; margin-bottom:24px;">
                <?= $destinationsSansPoint ?> destination<?= $destinationsSansPoint > 1 ? 's n\'ont' : ' n\'a' ?> encore aucun point d'intérêt.
            </div>
        <?php endif; ?>

        <!-- Graphiques -->
        <div style="<?= $grid2 ?>">
            <div class="<?= $card ?>">
                <h2 class="mb-4 text-xl font-bold text-default">Points d'intérêt par destination</h2>
                <?php if (empty($pointsParDestination)): ?>
                    <p class="text-muted">Aucune donnée.</p>
                <?php else: foreach ($pointsParDestination as $l): ?>
                    <div class="bar-row">
                        <div class="bar-label"><span><?= htmlspecialchars($l['nom']) ?></span><strong><?= (int) $l['total'] ?></strong></div>
                        <div class="bar-track"><div class="bar-fill" style="width:<?= $pct($l['total'], $pointsParDestination) ?>%"></div></div>
                    </div>
                <?php endforeach; endif; ?>
            </div>

            <div class="<?= $card ?>">
                <h2 class="mb-4 text-xl font-bold text-default">Répartition par type</h2>
                <?php if (empty($pointsParType)): ?>
                    <p class="text-muted">Aucune donnée.</p>
                <?php else: foreach ($pointsParType as $l): ?>
                    <div class="bar-row">
                        <div class="bar-label"><span><?= htmlspecialchars($l['type']) ?></span><strong><?= (int) $l['total'] ?></strong></div>
                        <div class="bar-track"><div class="bar-fill alt" style="width:<?= $pct($l['total'], $pointsParType) ?>%"></div></div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <div style="<?= $grid2 ?>">
            <div class="<?= $card ?>">
                <h2 class="mb-4 text-xl font-bold text-default">Derniers points ajoutés</h2>
                <?php if (empty($derniersPoints)): ?>
                    <p class="text-muted">Aucun point d'intérêt pour le moment.</p>
                <?php else: ?>
                    <table class="dash-table">
                        <thead><tr><th>Nom</th><th>Destination</th><th>Type</th><th>Entrée</th></tr></thead>
                        <tbody>
                        <?php foreach ($derniersPoints as $p): ?>
                            <tr>
                                <td><a href="<?= BASE_URL ?>index.php?action=edit_point&id=<?= (int) $p['id'] ?>"><?= htmlspecialchars($p['nom']) ?></a></td>
                                <td><?= htmlspecialchars($p['destination_nom']) ?></td>
                                <td><?= htmlspecialchars($p['type'] ?? '') ?></td>
                                <td><?= number_format((float) $p['prix_entree'], 2, ',', ' ') ?> DT</td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <div class="<?= $card ?>">
                <h2 class="mb-4 text-xl font-bold text-default">Utilisateurs par rôle</h2>
                <?php if (empty($utilisateursParRole)): ?>
                    <p class="text-muted">Aucune donnée.</p>
                <?php else: foreach ($utilisateursParRole as $l): ?>
                    <div class="bar-row">
                        <div class="bar-label"><span><?= htmlspecialchars($l['role']) ?></span><strong><?= (int) $l['total'] ?></strong></div>
                        <div class="bar-track"><div class="bar-fill" style="width:<?= $pct($l['total'], $utilisateursParRole) ?>%"></div></div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

    </main>
</div>
</body>
</html>
