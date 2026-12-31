<?php
/**
 * En-tête COMMUN du site public : menu à gauche, logo au milieu, connexion à droite.
 * Un module peut ajouter un bouton avant le require : $tqAction = [libellé, lien, classe CSS].
 */
$tqMe = $_SESSION['user'] ?? null;
$tqH  = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<link rel="stylesheet" href="public/css/header.css?v=<?= (int) @filemtime(TQ_ROOT . '/public/css/header.css') ?>">
<header>
  <div class="header-area">
    <div id="sticky-header" class="main-header-area tq-bar">
      <div class="main-menu d-none d-lg-block"><nav aria-label="Menu principal"><?php require __DIR__ . '/menu.php'; ?></nav></div>
      <a class="tq-brand" href="index.php?page=home"><img src="assets/montana/img/tuniquest-logo-light.png" alt="TuniQuest"></a>
      <div class="tq-right d-none d-lg-flex">
        <?= tq_lang_switch() ?>
        <?php if (!empty($tqAction)): ?>
          <a class="tq-btn tq-line <?= $tqH($tqAction[2] ?? '') ?>" href="<?= $tqH($tqAction[1]) ?>"><?= $tqH($tqAction[0]) ?></a>
        <?php endif; ?>
        <?php if ($tqMe): ?>
          <details class="tq-me">
            <summary><span class="tq-face"><?= $tqH(mb_strtoupper(mb_substr($tqMe['nom'], 0, 1))) ?></span><span><?= $tqH($tqMe['nom']) ?></span><i class="ti-angle-down"></i></summary>
            <div class="tq-me-menu">
              <?php foreach (tq_account_links() as [$tqLabel, $tqHref]): ?><a href="<?= $tqH($tqHref) ?>"><?= $tqH($tqLabel) ?></a><?php endforeach; ?>
            </div>
          </details>
        <?php else: ?>
          <a class="tq-btn" href="index.php?page=login">Connexion</a>
        <?php endif; ?>
      </div>
      <div class="tq-mobile-tools d-lg-none">
        <?= tq_lang_switch() ?>
      </div>
      <div class="mobile_menu d-lg-none"></div>
    </div>
  </div>
</header>
<?php require __DIR__ . '/currency_bar.php'; ?>
<script src="public/js/header.js" defer></script>
