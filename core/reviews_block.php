<?php
/** Bloc « Avis » affiché dans la page d'un hôtel, restaurant, service ou événement. */
function tq_reviews_block(int $code): void
{
    $pdo = new PDO(tq_dsn(), TQ_DB_USER, TQ_DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $st = $pdo->prepare("SELECT COUNT(*) AS n, AVG(rating) AS avg FROM reviews WHERE experience_id = ? AND status = 'visible'");
    $st->execute([$code]);
    $sum = $st->fetch(PDO::FETCH_ASSOC);
    $st = $pdo->prepare("SELECT r.rating, r.commentaire, r.created_at, u.full_name FROM reviews r JOIN users u ON u.id = r.user_id
                         WHERE r.experience_id = ? AND r.status = 'visible' ORDER BY r.created_at DESC, r.review_id DESC LIMIT 3");
    $st->execute([$code]);
    $h = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $stars = static fn(int $n) => '<span style="color:#f5a623">' . str_repeat('★', $n) . str_repeat('☆', 5 - $n) . '</span>';
    echo '<div class="container" style="padding:20px 15px 50px"><div style="border-top:1px solid #e5e5e5;padding-top:25px">';
    echo '<h4>Avis' . ($sum['n'] ? ' · ' . number_format((float) $sum['avg'], 1) . '/5 (' . (int) $sum['n'] . ')' : '') . '</h4>';
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        echo '<div style="margin:14px 0"><strong>' . $h($r['full_name']) . '</strong> ' . $stars((int) $r['rating'])
            . '<p style="margin:4px 0">' . nl2br($h($r['commentaire'])) . '</p></div>';
    }
    if (!$sum['n']) { echo '<p>Aucun avis pour le moment.</p>'; }
    echo '<a class="boxed-btn3" style="margin-right:10px" href="reviews.php?action=review_write&amp;experience_id=' . $code . '">Donner un avis</a>';
    if ($sum['n']) { echo '<a href="reviews.php?action=reviews&amp;experience_id=' . $code . '">Tous les avis et signalement</a>'; }
    echo '</div></div>';
}
