<?php
// Configuration UNIQUE de la base de données.
defined('TQ_DB_HOST') || define('TQ_DB_HOST', '127.0.0.1');
defined('TQ_DB_NAME') || define('TQ_DB_NAME', 'tuniquest_voyages');   // base propre à cette version
defined('TQ_DB_USER') || define('TQ_DB_USER', 'root');
defined('TQ_DB_PASS') || define('TQ_DB_PASS', '');

/** Connexion à la base ; au tout premier lancement, la base est créée avec database/tuniquest_voyages.sql. */
function tq_connect(array $options = []): PDO
{
    $options += [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
    $dsn = 'mysql:host=' . TQ_DB_HOST . ';dbname=' . TQ_DB_NAME . ';charset=utf8mb4';
    try {
        return new PDO($dsn, TQ_DB_USER, TQ_DB_PASS, $options);
    } catch (PDOException $e) {
        if ((int) $e->getCode() !== 1049) {   // 1049 = base inconnue
            error_log('Base de données : ' . $e->getMessage());
            http_response_code(503);
            exit('Connexion à la base impossible. Démarrez MySQL dans XAMPP, puis actualisez la page.');
        }
        tq_install();
        return new PDO($dsn, TQ_DB_USER, TQ_DB_PASS, $options);
    }
}

function tq_install(): void
{
    $pdo = new PDO('mysql:host=' . TQ_DB_HOST . ';charset=utf8mb4', TQ_DB_USER, TQ_DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->query("SELECT GET_LOCK('tq_install', 30)")->fetchAll();   // deux pages ouvertes en même temps : une seule installe
    $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
    $st->execute([TQ_DB_NAME]);
    if (!$st->fetchColumn()) {
        $result = $pdo->query((string) file_get_contents(dirname(__DIR__) . '/database/tuniquest_voyages.sql'));
        do {
            // on passe chaque requête du fichier : une erreur lève une exception
        } while ($result->nextRowset());
    }
}
