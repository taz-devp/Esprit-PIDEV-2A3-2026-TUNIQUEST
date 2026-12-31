<?php
class Flash {
    private static function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // Enregistrer un message ('success' ou 'error')
    public static function set(string $type, string $message): void {
        self::start();
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    // Lire le message puis l'effacer (il ne s'affiche qu'une fois)
    public static function pull(): ?array {
        self::start();
        if (!isset($_SESSION['flash'])) {
            return null;
        }
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
}