<?php
/**
 * Configuration du paiement.
 * Ne mettez PAS vos cles ici : creez config/payment.local.php (a ne jamais partager ni pousser sur Git) :
 *
 *   <?php return [
 *       'mode'      => 'konnect',
 *       'api_key'   => 'VOTRE_CLE_SANDBOX',
 *       'wallet_id' => 'VOTRE_WALLET_ID',
 *       'app_url'   => 'http://localhost:8000/index.php',
 *   ];
 */
$config = [
    'mode'      => 'simulation',                                    // 'simulation', 'clictopay' ou 'konnect'
    // ClicToPay : identifiants API fournis par Monétique Tunisie (via votre banque)
    'ctp_user'     => '',
    'ctp_password' => '',
    'ctp_url'      => 'https://test.clictopay.com/payment/rest',    // environnement de TEST
    'api_key'   => '',
    'wallet_id' => '',
    'api_url'   => 'https://api.preprod.konnect.network/api/v2',    // production : https://api.konnect.network/api/v2
    'app_url'   => 'http://localhost:8000/index.php',               // adresse publique de votre index.php
];

$local = __DIR__ . '/payment.local.php';
return is_file($local) ? array_merge($config, require $local) : $config;
