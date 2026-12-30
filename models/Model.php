<?php

abstract class Model
{
    protected static ?PDO $db = null;

    protected function db(): PDO
    {
        if (self::$db === null) {
            try {
                self::$db = tq_connect();
            } catch (PDOException $e) {
                error_log("DB Error: " . $e->getMessage());
                die("Erreur de connexion à la base de données.");
            }
        }
        return self::$db;
    }
}
