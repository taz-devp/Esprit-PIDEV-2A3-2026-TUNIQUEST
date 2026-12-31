<?php
define('TQ_ROOT', __DIR__);
require __DIR__ . '/modules/travel/bootstrap.php';
tq_dispatch([
    'destination' => 'DestinationController',
    'admin_destination' => 'AdminDestinationController',
    'admin_point' => 'AdminPointController',
], 'destination');
