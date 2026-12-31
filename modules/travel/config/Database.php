<?php
class Database
{
    private const UPDATE = 'contenu-voyages-2';

    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = new PDO(tq_dsn(), TQ_DB_USER, TQ_DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            self::updateContent(self::$pdo);
        }
        return self::$pdo;
    }

    /** Une seule fois par base : retire les itinéraires et profils en double, ajoute les nouveaux. */
    private static function updateContent(PDO $pdo): void
    {
        try {
            $pdo->exec('CREATE TABLE IF NOT EXISTS tq_updates (name VARCHAR(60) PRIMARY KEY, done_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
            $st = $pdo->prepare('INSERT IGNORE INTO tq_updates (name, done_at) VALUES (?, NOW())');
            $st->execute([self::UPDATE]);
            if ($st->rowCount() === 0) {
                return;   // déjà fait : ce que l'admin supprime ensuite ne revient pas
            }
            $sql = (string) file_get_contents(TQ_ROOT . '/database/ajout_contenu.sql');
            $sql = (string) preg_replace('/^(--.*|USE .*|SET NAMES .*)$/m', '', $sql);
            $pdo->beginTransaction();
            foreach (preg_split('/;\s*(?:\R|$)/', $sql) as $query) {
                if (trim($query) !== '') {
                    $pdo->exec($query);
                }
            }
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $pdo->prepare('DELETE FROM tq_updates WHERE name = ?')->execute([self::UPDATE]);
            error_log('Contenu voyages : ' . $e->getMessage());
        }
    }
}
