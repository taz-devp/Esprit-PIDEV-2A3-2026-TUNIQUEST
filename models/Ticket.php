<?php
/** Billet electronique : adresse de verification et QR code (librairie MIT de K. Arase, models/lib/qrcode.php). */
class Ticket {
    /** Adresse ouverte par le telephone qui scanne le billet. */
    public static function url(string $token): string {
        $base = rtrim((string)(require __DIR__ . '/../config/app.php')['public_url'], '/');
        if ($base === '') {
            $host = preg_match('/^[A-Za-z0-9.\-]+(:\d+)?$/', $_SERVER['HTTP_HOST'] ?? '') ? $_SERVER['HTTP_HOST'] : 'localhost';
            [$name, $port] = explode(':', $host, 2) + [1 => ''];
            if (in_array($name, ['localhost', '127.0.0.1'], true)) {
                $name = gethostbyname((string)gethostname());   // "localhost" ne veut rien dire pour un telephone
                $host = $name . ($port !== '' ? ":$port" : '');
            }
            $path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
            $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            $base = ($secure ? 'https://' : 'http://') . $host . rtrim($path, '/');
        }
        return $base . '/index.php?page=ticket&t=' . $token;
    }

    /** Matrice du QR code : true = case noire. */
    public static function matrix(string $text): array {
        $qr = QRCode::getMinimumQRCode($text, QR_ERROR_CORRECT_LEVEL_M);
        $n = $qr->getModuleCount();
        $matrix = [];
        for ($row = 0; $row < $n; $row++) {
            for ($col = 0; $col < $n; $col++) {
                $matrix[$row][$col] = $qr->isDark($row, $col);
            }
        }
        return $matrix;
    }

    /** QR code en SVG (marge blanche incluse, necessaire pour la lecture). */
    public static function svg(string $text, int $size = 180): string {
        $matrix = self::matrix($text);
        $n = count($matrix) + 8;
        $path = '';
        foreach ($matrix as $y => $row) {
            foreach ($row as $x => $dark) {
                if ($dark) {
                    $path .= 'M' . ($x + 4) . ' ' . ($y + 4) . 'h1v1h-1z';
                }
            }
        }
        return "<svg width=\"$size\" height=\"$size\" viewBox=\"0 0 $n $n\" shape-rendering=\"crispEdges\" role=\"img\" aria-label=\"QR code du billet\">"
             . "<rect width=\"$n\" height=\"$n\" fill=\"#fff\"/><path d=\"$path\" fill=\"#000\"/></svg>";
    }
}
