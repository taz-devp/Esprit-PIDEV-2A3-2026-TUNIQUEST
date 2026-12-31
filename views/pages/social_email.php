<?php // Inscription sociale sans email transmis. Variables : $name, $who, $email, $error ?>
<div class="bradcam_area breadcam_bg_2">
    <h3>Encore une étape</h3>
</div>
<section class="contact-section tq-auth">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>
                <p><?= $who !== '' ? 'Bonjour ' . e($who) . '. ' : '' ?><?= e($name) ?> ne nous a pas transmis votre email. Saisissez-le pour recevoir vos réservations.</p>
                <form class="form-contact" method="post" data-user-form="social-email" data-validate>
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <input class="form-control" type="email" name="email" placeholder="Votre email" aria-label="Votre email" value="<?= e($email) ?>" data-rules="required|email|maxlen:150" required autofocus>
                    </div>
                    <button type="submit" class="button button-contactForm boxed-btn">Terminer l'inscription</button>
                </form>
                <p class="tq-auth-links"><a href="index.php?page=register">Revenir au formulaire d'inscription</a></p>
            </div>
        </div>
    </div>
</section>
