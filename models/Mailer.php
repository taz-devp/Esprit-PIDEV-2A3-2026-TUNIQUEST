<?php
/** Envoi d'emails : journal (developpement), SMTP authentifie, ou mail() de PHP. */
class Mailer {
    public static function send(string $to, string $subject, string $body): bool {
        $c = require __DIR__ . '/../config/mail.php';
        if (!validEmail($to)) {
            return false;
        }
        if ($c['mode'] === 'log') {
            error_log("[MAIL] A: $to | $subject | $body");
            return true;
        }
        $subject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $headers = "From: {$c['from']}\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64";
        $data = chunk_split(base64_encode($body));
        return $c['mode'] === 'smtp' ? self::smtp($c, $to, $subject, $headers, $data) : mail($to, $subject, $data, $headers);
    }

    private static function smtp(array $c, string $to, string $subject, string $headers, string $data): bool {
        $socket = @stream_socket_client($c['host'] . ':' . $c['port'], $errno, $errstr, 10);
        if (!$socket) {
            error_log("SMTP : connexion impossible ($errstr)");
            return false;
        }
        stream_set_timeout($socket, 10);
        // Envoie une commande puis verifie le code de reponse attendu.
        $reply = '';   // derniere reponse du serveur, pour comprendre un refus
        $talk = static function (?string $command, string $expected) use ($socket, &$reply): bool {
            if ($command !== null) {
                fwrite($socket, $command . "\r\n");
            }
            do {
                $line = fgets($socket, 515);
            } while ($line !== false && isset($line[3]) && $line[3] === '-');
            $reply = trim((string)$line);
            return $line !== false && str_starts_with($line, $expected);
        };
        $ok = $talk(null, '220')
            && $talk('EHLO localhost', '250')
            && $talk('AUTH LOGIN', '334')
            && $talk(base64_encode($c['user']), '334')
            && $talk(base64_encode(str_replace(' ', '', $c['password'])), '235')
            && $talk("MAIL FROM:<{$c['from']}>", '250')
            && $talk("RCPT TO:<$to>", '250')
            && $talk('DATA', '354')
            && $talk("To: $to\r\nSubject: $subject\r\n$headers\r\n\r\n$data\r\n.", '250');
        fwrite($socket, "QUIT\r\n");
        fclose($socket);
        if (!$ok) {
            error_log("SMTP : envoi refuse, reponse du serveur : $reply");
        }
        return $ok;
    }
}
