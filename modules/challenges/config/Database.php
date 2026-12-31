<?php
class Database
{
    private static ?PDO $pdo = null;

    public static function getConnection(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = new PDO(tq_dsn(), TQ_DB_USER, TQ_DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            self::ensureTables(self::$pdo);
        }
        return self::$pdo;
    }

    /** Base importée avant l'ajout du module : on crée les tables manquantes au lieu d'afficher une page blanche. */
    private static function ensureTables(PDO $pdo): void
    {
        $found = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES
                              WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('challenges', 'rewards', 'challenge_participations', 'reward_claims')")->fetchColumn();
        if ((int) $found === 4) {
            return;
        }
        $sql = (string) file_get_contents(TQ_ROOT . '/database/ajout_challenges.sql');
        $sql = (string) preg_replace('/^(--.*|USE .*|SET NAMES .*)$/m', '', $sql);   // la connexion a déjà choisi la base
        foreach (preg_split('/;\s*(?:\R|$)/', $sql) as $query) {
            if (trim($query) !== '') {
                $pdo->exec($query);
            }
        }
    }
}
