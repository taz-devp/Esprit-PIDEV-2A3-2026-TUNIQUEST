<?php
/**
 * views/experiences.php
 * *** STAND-IN DE TEST *** (la vraie liste d'expériences est dans le module Marketplace).
 * Expects: $experiences (array)
 */
ob_start();
?>
<div class="container wide">
    <h1>Éléments à noter</h1>
    
    <table>
        <thead><tr><th>Élément</th><th>Prix</th><th>Note</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($experiences as $e): ?>
            <tr>
                
                <td><?= htmlspecialchars((string) $e['localisation'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) $e['prix'], ENT_QUOTES, 'UTF-8') ?> TND</td>
                <td>
                    <?php if ((int) $e['total'] > 0): ?>
                        <?php $n = max(0, min(5, (int) round((float) $e['average']))); ?>
                        <span style="color:#f9ab00;letter-spacing:1px;white-space:nowrap"
                              title="<?= htmlspecialchars((string) round((float) $e['average'], 1), ENT_QUOTES, 'UTF-8') ?>/5 (<?= (int) $e['total'] ?> avis)"><?= str_repeat('★', $n) . str_repeat('☆', 5 - $n) ?></span>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
                <td>
                    <?php $experienceId = (int) $e['id_experience']; $reviewCount = (int) $e['total']; $myReviewId = 0;
                          require __DIR__ . '/partials/review_actions.php'; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php
$content = ob_get_clean();
$title = 'Éléments à noter - TuniQuest';
require __DIR__ . '/layout.php';
