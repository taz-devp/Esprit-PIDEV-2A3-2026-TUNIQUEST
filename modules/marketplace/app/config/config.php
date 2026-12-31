<?php
require_once TQ_ROOT . '/core/config.php';
return ['db_host' => TQ_DB_HOST, 'db_port' => 3306, 'db_name' => TQ_DB_NAME,
        'db_user' => TQ_DB_USER, 'db_pass' => TQ_DB_PASS, 'db_charset' => 'utf8mb4'];
