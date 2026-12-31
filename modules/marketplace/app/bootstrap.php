<?php
declare(strict_types=1);


define('ROOT', dirname(__DIR__));
define('APP', ROOT . '/app');

$script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/marketplace.php');
define('SELF', $script);
define('PUBLIC_URL', rtrim(dirname($script), '/'));
define('ASSETS_URL', PUBLIC_URL . '/modules/marketplace/assets');

// Chargement automatique des classes (core, models, controllers)
spl_autoload_register(function (string $class): void {
    foreach (['core', 'models', 'controllers/front', 'controllers/back'] as $folder) {
        $file = APP . "/$folder/$class.php";
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

require APP . '/helpers.php';
