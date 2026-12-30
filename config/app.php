<?php
/**
 * Adresse utilisee dans le QR code du site. Vide = detection automatique.
 * Si le telephone n'ouvre pas le site, creez config/app.local.php avec l'adresse IP du PC :
 *   <?php return ['public_url' => 'http://192.168.1.15/tuniquest_voyages/tuniquest'];
 */
$config = ['public_url' => ''];
$local = __DIR__ . '/app.local.php';
return is_file($local) ? array_merge($config, require $local) : $config;
