<?php
define('TQ_ROOT', __DIR__);
require __DIR__ . '/core/session.php';
require __DIR__ . '/modules/marketplace/app/bootstrap.php';
Router::dispatch('Front', 'annonce');
