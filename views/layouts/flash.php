<?php
require_once __DIR__ . '/../../config/Flash.php';
$flash = Flash::pull();

if ($flash):
    $ok = ($flash['type'] === 'success');
    $style = $ok
        ? 'background:#e6f4ea; color:#1e6b34; border:1px solid #b7dfc2;'
        : 'background:#feeeed; color:#8f3a35; border:1px solid #ffb1b7;';
?>
<div style="<?= $style ?> padding:12px 16px; border-radius:8px; margin-bottom:20px;
            display:flex; justify-content:space-between; align-items:center;">
    <span><?= htmlspecialchars($flash['message']) ?></span>
    <button type="button" onclick="this.parentElement.remove()"
            style="background:none; border:none; font-size:20px; cursor:pointer; color:inherit;"
            aria-label="Fermer">&times;</button>
</div>
<?php endif; ?>