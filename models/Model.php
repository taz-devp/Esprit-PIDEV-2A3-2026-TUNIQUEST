<?php

abstract class Model
{
    protected static ?PDO $db = null;

    protected function db(): PDO
    {
        if (self::$db === null) {
            try {
                self::$db = new PDO(
                    "mysql:host=localhost;dbname=yalladev_db;charset=utf8mb4",
                    "root",
                    "",
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
                self::ensureSchema(self::$db);
            } catch (PDOException $e) {
                die("DB Error: " . $e->getMessage());
            }
        }
        return self::$db;
    }

    /**
     * Migration automatique (idempotente, une fois par session) : ajoute les colonnes recentes
     * si la base a ete creee avant elles.
     */
    private static function ensureSchema(PDO $pdo): void
    {
        if (!empty($_SESSION['schema_v3'])) {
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
        // Paiement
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
        $_SESSION['schema_v3'] = true;
    }
}
