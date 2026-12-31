<?php
/** Billet electronique : adresse de verification et QR code (librairie MIT de K. Arase, models/lib/qrcode.php). */
class Ticket {
    /** Adresse ouverte par le telephone qui scanne le billet. */
    public static function url(string $token): string {
        $base = self::siteUrl();
        return $base . '/index.php?page=ticket&t=' . $token;
    }

    /** Adresse du site vue par un téléphone. $ip : une autre adresse du PC, quand il en a plusieurs. */
    public static function siteUrl(string $ip = ''): string {
        $base = rtrim((string)(require __DIR__ . '/../config/app.php')['public_url'], '/');
        if ($base !== '') {
            return $base;
        }
        $host = preg_match('/^[A-Za-z0-9.\-]+(:\d+)?$/', $_SERVER['HTTP_HOST'] ?? '') ? $_SERVER['HTTP_HOST'] : 'localhost';
        $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        [$name, $port] = explode(':', $host, 2) + [1 => ''];
        if (in_array($name, ['localhost', '127.0.0.1'], true)) {   // "localhost" ne veut rien dire pour un téléphone
            $host = ($ip !== '' ? $ip : (self::lanAddresses()[0] ?? '127.0.0.1')) . ($port !== '' ? ":$port" : '');
        }
        $path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        return ($secure ? 'https://' : 'http://') . $host . rtrim($path, '/');
    }

    /** Adresses IPv4 du PC sur ses réseaux. La première est celle de la connexion utilisée (Wi-Fi), pas celle d'une machine virtuelle. */
    public static function lanAddresses(): array {
        $list = [];
        // UDP : rien n'est envoyé, le système choisit seulement la carte réseau qu'il utiliserait
        if ($socket = @stream_socket_client('udp://8.8.8.8:53', $code, $error, 1)) {
            $list[] = explode(':', (string)stream_socket_get_name($socket, false))[0];
            fclose($socket);
        }
        $list = array_merge($list, gethostbynamel((string)gethostname()) ?: []);
        return array_values(array_unique(array_filter($list, static fn(string $a): bool =>
            filter_var($a, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false && !preg_match('/^(127|169\.254|0)\./', $a))));
    }

    /** Matrice du QR code : true = case noire. */
    public static function matrix(string $text): array {
        // la librairie s'arrête à la version 10 : 213 octets avec la correction M, 271 avec L
        $level = strlen($text) <= 213 ? QR_ERROR_CORRECT_LEVEL_M : QR_ERROR_CORRECT_LEVEL_L;
        $qr = QRCode::getMinimumQRCode($text, $level);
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
    public static function svg(string $text, int $size = 180, string $label = 'QR code du billet'): string {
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
        return "<svg width=\"$size\" height=\"$size\" viewBox=\"0 0 $n $n\" shape-rendering=\"crispEdges\" role=\"img\" aria-label=\"$label\">"
             . "<rect width=\"$n\" height=\"$n\" fill=\"#fff\"/><path d=\"$path\" fill=\"#000\"/></svg>";
    }
}
