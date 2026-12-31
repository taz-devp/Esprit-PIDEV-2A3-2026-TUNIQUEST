<?php
declare(strict_types=1);

/** Connexion PDO unique (singleton). */
final class Database
{
    private static ?PDO $pdo = null;

    private function __construct() {}

    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            $c = require APP . '/config/config.php';
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $c['db_host'], $c['db_port'], $c['db_name'], $c['db_charset']
            );
            try {
                self::$pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $ex) {
                http_response_code(500);
                exit('Connexion à la base de données impossible : vérifiez app/config/config.php et importez database/marketplace.sql.');
            }
        }
        return self::$pdo;
    }
}
