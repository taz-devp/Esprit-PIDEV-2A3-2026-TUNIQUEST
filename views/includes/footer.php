<?php $isLoggedIn = !empty($_SESSION['user_id']); ?>
    <!-- footer -->
    <footer class="footer">
        <div class="footer_top">
            <div class="container">
                <div class="row">
                    <div class="col-xl-3 col-md-6 col-lg-3">
                        <div class="footer_widget">
                            <h3 class="footer_title">Adresse</h3>
                            <p class="footer_text">Raoued, Ariana <br>Tunisie</p>
                            <a href="https://www.google.com/maps/search/?api=1&query=Raoued+Ariana+Tunisie" target="_blank" rel="noopener noreferrer" class="line-button">Itinéraire</a>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 col-lg-3">
                        <div class="footer_widget">
                            <h3 class="footer_title">Réservation</h3>
                            <p class="footer_text"><a href="tel:+21622556615">+216 22556615</a> <br>
                                <a href="mailto:tuniquest@esprit.tn">tuniquest@esprit.tn</a></p>
                        </div>
                    </div>
                    <div class="col-xl-2 col-md-6 col-lg-2">
                        <div class="footer_widget">
                            <h3 class="footer_title">Navigation</h3>
                            <ul>
                                <li><a href="index.php?page=home">Accueil</a></li>
                                <li><a href="index.php?page=rooms">Ressources</a></li>
                                <li><a href="index.php?page=about">À propos</a></li>
                                <li><a href="index.php?page=contact">Contact</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-xl-4 col-md-6 col-lg-4">
                        <div class="footer_widget">
                            <h3 class="footer_title">Espace membre</h3>
                            <ul>
                            <?php if ($isLoggedIn): ?>
                                <li><a href="index.php?page=profile">Mon espace (Back-Office)</a></li>
                                <li><a href="index.php?page=reservations">Mes réservations</a></li>
                                <li><a href="index.php?page=logout">Déconnexion</a></li>
                            <?php else: ?>
                                <li><a href="index.php?page=login">Connexion</a></li>
                                <li><a href="index.php?page=register">Créer un compte</a></li>
                                <li><a href="index.php?page=reset-password">Mot de passe oublié</a></li>
                            <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="copy-right_text">
            <div class="container">
                <div class="footer_border"></div>
                <div class="row">
                    <div class="col-xl-8 col-md-7 col-lg-9">
                        <p class="copy_right">
                            TUNIQUEST &copy; <?= date('Y') ?> — Équipe YallaDev. Tous droits réservés |
                            Template Montana by <a href="https://colorlib.com" target="_blank" rel="noopener noreferrer">Colorlib</a> (CC BY 3.0) | <a href="index.php?page=credits">Crédits photos</a>
                        </p>
                    </div>
                    <div class="col-xl-4 col-md-5 col-lg-3">
                        <div class="socail_links">
                            <ul>
                                <li><a href="#"><i class="fa fa-facebook-square"></i></a></li>
                                <li><a href="#"><i class="fa fa-twitter"></i></a></li>
                                <li><a href="https://www.instagram.com/tuniquest1" target="_blank" rel="noopener" aria-label="TuniQuest sur Instagram"><i class="fa fa-instagram"></i></a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <!-- footer end -->
