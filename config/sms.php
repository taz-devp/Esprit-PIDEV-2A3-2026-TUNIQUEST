<?php
/**
 * Envoi des SMS. Pour de vrais SMS (service payant, essai gratuit chez Twilio),
 * creez config/sms.local.php :
 *
 *   <?php return ['mode' => 'twilio', 'sid' => 'AC...', 'token' => '...', 'from' => '+1...'];
 */
$config = [
    'mode'  => 'log',   // 'log' (terminal), 'simule' (code affiche sur la page), 'smsgate' (telephone Android) ou 'twilio'
    'url'      => 'https://api.sms-gate.app/3rdparty/v1/messages',
    'user'     => '',
    'password' => '',
    'sid'   => '',
    'token' => '',
    'from'  => '',
];
$local = __DIR__ . '/sms.local.php';
return is_file($local) ? array_merge($config, require $local) : $config;
