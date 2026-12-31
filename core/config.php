<?php
// Configuration UNIQUE de la base de données pour tous les modules.
defined('TQ_DB_HOST') || define('TQ_DB_HOST', '127.0.0.1');
// 'tuniquest_demo' : base de démonstration déjà remplie, créée toute seule au premier lancement.
// 'tuniquest'      : votre base normale. Changez seulement ce nom pour passer de l'une à l'autre.
defined('TQ_DB_NAME') || define('TQ_DB_NAME', 'tuniquest_demo');
defined('TQ_DB_USER') || define('TQ_DB_USER', 'root');
defined('TQ_DB_PASS') || define('TQ_DB_PASS', '');
function tq_dsn(): string { return 'mysql:host=' . TQ_DB_HOST . ';dbname=' . TQ_DB_NAME . ';charset=utf8mb4'; }

/** Crée la base de démonstration si elle n'existe pas encore. */
function tq_install_demo(): void
{
    $pdo = new PDO('mysql:host=' . TQ_DB_HOST . ';charset=utf8mb4', TQ_DB_USER, TQ_DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->query("SELECT GET_LOCK('tq_install', 60)")->fetchAll();   // deux pages ouvertes en même temps : une seule installe
    if (!$pdo->query("SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = 'tuniquest_demo'")->fetchColumn()) {
        $result = $pdo->query((string) file_get_contents(dirname(__DIR__) . '/database/tuniquest_demo.sql'));
        do {
            // chaque requête du fichier est lue : une erreur lève une exception
        } while ($result->nextRowset());
    }
}
