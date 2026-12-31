<?php
/**
 * Layout FRONT OFFICE (template Montana) - assemble tous les blocs communs
 * et injecte le contenu propre à chaque page ($content) au milieu.
 *
 * Variables attendues (fournies par render() dans core/helpers.php) :
 *   $pageTitle   string       - titre de l'onglet et de la bannière
 *   $currentPage string       - clé de la page courante (menu actif)
 *   $content     string       - HTML de la page (déjà rendu)
 *   $user        array|null   - utilisateur connecté
 *   $flash       array|null   - message flash
 */
require_once __DIR__ . '/../partials/front/head.php';
?>
<body>
<?php require_once __DIR__ . '/../partials/front/navbar.php'; ?>

    <!-- bannière de titre -->
    <div class="bradcam_area" style="background:linear-gradient(rgba(0,0,0,.35),rgba(0,0,0,.35)),url('public/images/fond.jpg') center/cover no-repeat">
        <h3><?= e($pageTitle) ?></h3>
    </div>

    <!-- contenu spécifique à la page -->
    <section class="ev-section">
        <div class="container">
            <?php if ($flash): ?>
                <div class="alert <?= e(flashClass($flash['type'])) ?>"><?= e($flash['msg']) ?></div>
            <?php endif; ?>
            <?= $content ?>
        </div>
    </section>

<?php require_once __DIR__ . '/../partials/front/footer.php'; ?>
<?php require TQ_ROOT . '/chatbot/widget.php'; ?>
<?php require_once __DIR__ . '/../partials/front/scripts.php'; ?>
