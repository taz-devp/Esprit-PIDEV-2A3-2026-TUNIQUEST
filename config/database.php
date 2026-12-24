<?php
/**
 * config/database.php
 * Secure PDO database connection (version du workshop, Partie 2)
 */
class Database
{
    private static $pdo = null;

    public static function getConnexion()
    {
        if (!isset(self::$pdo)) {
            try {
                self::$pdo = new PDO(
                    // --- Adapter au MySQL local (phpMyAdmin) ---
                    'mysql:host=localhost;dbname=member7;charset=utf8mb4', // nom de ta base
                    'root',
                    '', // mot de passe MySQL si besoin
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );
            } catch (Exception $e) {
                die('Erreur: ' . $e->getMessage());
            }
        }
        return self::$pdo;
    }
}
