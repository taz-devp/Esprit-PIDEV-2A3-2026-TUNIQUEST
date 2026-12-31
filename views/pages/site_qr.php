<?php
/* Back-office ADMIN : QR code du site et carte de visite. Variables : $url, $ip, $addresses, $local, $offline, $qr */
$card = static function () use ($url, $qr, $local): void { ?>
    <div class="sq-pair">
        <div class="sq-card sq-front">
            <img class="sq-bg" src="public/images/photos/sidibou.jpg" alt="">
            <img class="sq-logo" src="assets/montana/img/tuniquest-logo-light.png" alt="TuniQuest">
            <p>Hôtels, événements, itinéraires et défis partout en Tunisie</p>
        </div>
        <div class="sq-card sq-back">
            <div class="sq-code"><?= $qr ?></div>
            <div class="sq-text">
                <strong>Visitez le site</strong>
                <?php if ($local): ?>
                    <ol>
                        <li>Connectez votre téléphone au <b>même Wi-Fi que le PC</b><span class="sq-wifi"></span></li>
                        <li>Scannez le code</li>
                    </ol>
                <?php else: ?>
                    <p>Scannez le code avec votre téléphone.</p>
                <?php endif; ?>
                <small><?= e(preg_replace('#^https?://#', '', rtrim($url, '/'))) ?></small>
            </div>
        </div>
    </div>
<?php }; ?>
<link rel="stylesheet" href="public/css/site-qr.css">
<div class="sq">
    <h2>QR code du site</h2>
    <?php if ($offline): ?>
        <div class="alert alert-danger">Le PC n’est connecté à aucun réseau. Connectez-le au Wi-Fi, puis actualisez cette page.</div>
    <?php else: ?>
        <div class="sq-top">
            <div class="sq-panel sq-main"><?= $qr ?><a href="<?= e($url) ?>" target="_blank" rel="noopener"><?= e($url) ?></a></div>
            <div class="sq-panel">
                <h3>Avant de scanner</h3>
                <?php if ($local): ?>
                    <ol class="sq-steps">
                        <li>Le PC et le téléphone sont sur le même Wi-Fi.</li>
                        <li>Apache et MySQL sont démarrés dans XAMPP.</li>
                        <li>Le Wi-Fi a changé ? Actualisez cette page : le code se met à jour. Les cartes déjà imprimées, elles, gardent l’ancienne adresse.</li>
                    </ol>
                <?php else: ?>
                    <p>Le site a une adresse publique : le code fonctionne partout.</p>
                <?php endif; ?>
                <?php if (count($addresses) > 1): ?>
                    <p class="sq-label">Le téléphone n’ouvre pas le site ? Essayez une autre adresse du PC :</p>
                    <div class="sq-ips">
                        <?php foreach ($addresses as $a): ?><a href="index.php?page=site-qr&amp;ip=<?= e($a) ?>"<?= $a === $ip ? ' class="on" aria-current="true"' : '' ?>><?= e($a) ?></a><?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="sq-panel">
            <div class="sq-bar">
                <div>
                    <h3>Carte de visite</h3>
                    <p>Cinq cartes par page A4. Découpez, pliez au milieu et collez les deux faces.</p>
                </div>
                <?php if ($local): ?><label>Nom du Wi-Fi (facultatif)<input type="text" id="sq-ssid" maxlength="24" autocomplete="off"></label><?php endif; ?>
                <button type="button" id="sq-print">Imprimer ou enregistrer en PDF</button>
            </div>
            <div class="sq-preview"><?php $card(); ?></div>
        </div>
        <div class="sq-sheet" aria-hidden="true"><?php for ($i = 0; $i < 5; $i++) { $card(); } ?></div>
        <script>
            document.getElementById('sq-print').addEventListener('click', () => window.print());
            document.getElementById('sq-ssid')?.addEventListener('input', (ev) => {
                const name = ev.target.value.trim();
                document.querySelectorAll('.sq-wifi').forEach((el) => { el.textContent = name ? ' : ' + name : ''; });
            });
        </script>
    <?php endif; ?>
</div>
