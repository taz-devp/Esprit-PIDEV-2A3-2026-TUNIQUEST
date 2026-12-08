<?php
declare(strict_types=1);

session_start();

define('ROOT', dirname(__DIR__));
define('APP', ROOT . '/app');

// URL de la racine "public" (fonctionne que le projet soit à la racine du serveur ou dans un sous-dossier)
$script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
define('SELF', $script);
$dir = rtrim(dirname($script), '/');
define('PUBLIC_URL', defined('IS_ADMIN') ? rtrim(dirname($dir), '/') : $dir);
define('ASSETS_URL', PUBLIC_URL . '/assets');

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
