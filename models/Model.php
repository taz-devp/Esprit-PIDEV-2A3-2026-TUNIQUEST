<?php

abstract class Model
{
    protected static ?PDO $db = null;

    protected function db(): PDO
    {
        if (self::$db === null) {
            try {
                self::$db = new PDO(
                    tq_dsn(), TQ_DB_USER, TQ_DB_PASS,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
                self::ensureSchema(self::$db);
            } catch (PDOException $e) {
                error_log("DB Error: " . $e->getMessage());
                die("Erreur de connexion à la base de données.");
            }
        }
        return self::$db;
    }

 
    private static function ensureSchema(PDO $pdo): void
    {
        if (!empty($_SESSION['schema_v10'])) {
            return;
        }
        $has = function (string $table, string $column) use ($pdo): bool {
            $st = $pdo->prepare(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c"
            );
            $st->execute(['t' => $table, 'c' => $column]);
            return (int)$st->fetchColumn() > 0;
        };

        if (!$has('reservations', 'expire_at')) {
            $pdo->exec("ALTER TABLE reservations ADD COLUMN expire_at DATETIME NULL AFTER end_date");
            $pdo->exec("UPDATE reservations SET expire_at = start_date WHERE status = 'En attente'");
            $pdo->exec("UPDATE reservations SET expire_at = end_date WHERE expire_at IS NULL");
            $pdo->exec("ALTER TABLE reservations MODIFY expire_at DATETIME NOT NULL");
        }
        if (!$has('reservations', 'admin_message')) {
            $pdo->exec("ALTER TABLE reservations ADD COLUMN admin_message VARCHAR(255) NULL");
        }
       
        if (!$has('resources', 'price')) {
            $pdo->exec("ALTER TABLE resources ADD COLUMN price DECIMAL(10,2) NOT NULL DEFAULT 50.00 AFTER total_qty");
        }
        if (!$has('reservations', 'amount')) {
            $pdo->exec("ALTER TABLE reservations ADD COLUMN amount DECIMAL(10,2) NOT NULL DEFAULT 0");
        }
        if (!$has('reservations', 'paid_at')) {
            $pdo->exec("ALTER TABLE reservations ADD COLUMN paid_at DATETIME NULL");
        }
        if (!$has('reservations', 'payment_ref')) {
            $pdo->exec("ALTER TABLE reservations ADD COLUMN payment_ref VARCHAR(40) NULL");
        }
        if (!$has('reservations', 'gateway_ref')) {
            $pdo->exec("ALTER TABLE reservations ADD COLUMN gateway_ref VARCHAR(40) NULL, ADD COLUMN gateway_url VARCHAR(255) NULL");
        }
        if (!$has('reservations', 'pay_attempts')) {
            $pdo->exec("ALTER TABLE reservations ADD COLUMN pay_attempts INT NOT NULL DEFAULT 0");
        }
        if (!$has('reservations', 'ticket_token')) {
            $pdo->exec("ALTER TABLE reservations ADD COLUMN ticket_token CHAR(32) NULL, ADD COLUMN checked_in_at DATETIME NULL");
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(150) NOT NULL,
            ip VARCHAR(45) NOT NULL,
            created_at DATETIME NOT NULL,
            KEY idx_login (email, ip, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        foreach (['google_id', 'facebook_id'] as $column) {
            if (!$has('users', $column)) {
                $pdo->exec("ALTER TABLE users ADD COLUMN $column VARCHAR(64) NULL UNIQUE");
            }
        }
        if (!$has('users', 'reset_expires_at')) {
            $pdo->exec("ALTER TABLE users ADD COLUMN reset_expires_at DATETIME NULL");
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS hotels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    city VARCHAR(100) NOT NULL,
    stars TINYINT NULL,
    address VARCHAR(255) NOT NULL DEFAULT '',
    phone VARCHAR(30) NOT NULL DEFAULT '',
    website VARCHAR(255) NOT NULL DEFAULT '',
    description TEXT NOT NULL,
    image_url VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if (!$has('resources', 'hotel_id')) {
            $pdo->exec("ALTER TABLE resources ADD COLUMN hotel_id INT NULL");
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS restaurants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    city VARCHAR(100) NOT NULL,
    cuisine VARCHAR(100) NOT NULL DEFAULT '',
    address VARCHAR(255) NOT NULL DEFAULT '',
    phone VARCHAR(30) NOT NULL DEFAULT '',
    website VARCHAR(255) NOT NULL DEFAULT '',
    description TEXT NOT NULL,
    image_url VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS promo_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    percent TINYINT NOT NULL,
    expires_on DATE NOT NULL,
    max_uses INT NOT NULL DEFAULT 100,
    active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if (!$has('resources', 'restaurant_id')) {
            $pdo->exec("ALTER TABLE resources ADD COLUMN restaurant_id INT NULL");
        }
        if (!$has('reservations', 'promo_code')) {
            $pdo->exec("ALTER TABLE reservations ADD COLUMN promo_code VARCHAR(30) NULL, ADD COLUMN discount_percent INT NOT NULL DEFAULT 0");
        }
        $_SESSION['schema_v10'] = true;
    }
}
