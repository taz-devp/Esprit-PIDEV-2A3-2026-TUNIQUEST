<?php
/** Envoi de SMS : journal (developpement), telephone Android (SMS Gateway) ou API Twilio. */
class Sms {
    /** Numero tunisien (8 chiffres, avec ou sans +216) au format international, sinon null. */
    public static function normalize(string $phone): ?string {
        $digits = preg_replace('/[\s.\-]/', '', $phone);
        return preg_match('/^(?:\+216|00216)?([2459]\d{7})$/', $digits, $m) ? '+216' . $m[1] : null;
    }

    public static function send(string $to, string $body): bool {
        $c = require __DIR__ . '/../config/sms.php';
        if (!in_array($c['mode'], ['twilio', 'smsgate'], true)) {
            error_log("[SMS] A: $to | $body");
            return true;
        }
        if (!function_exists('curl_init')) {
            error_log("SMS : activez l'extension curl dans php.ini");
            return false;
        }
        if ($c['mode'] === 'smsgate') {
            return self::sendWithPhone($c, $to, $body);
        }
        $ch = curl_init('https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($c['sid']) . '/Messages.json');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS     => http_build_query(['To' => $to, 'From' => $c['from'], 'Body' => $body]),
            CURLOPT_USERPWD        => $c['sid'] . ':' . $c['token'],
            CURLOPT_TIMEOUT        => 15,
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($raw === false || $code < 200 || $code >= 300) {
            $reason = $raw === false ? curl_error($ch) : (json_decode($raw, true)['message'] ?? $raw);
            error_log("SMS : envoi refuse (HTTP $code) $reason");
            return false;
        }
        return true;
    }

    /** Envoi par un telephone Android avec l'application "SMS Gateway" (sms-gate.app) : le SMS part de sa carte SIM. */
    private static function sendWithPhone(array $c, string $to, string $body): bool {
        $ch = curl_init($c['url']);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS     => json_encode(['textMessage' => ['text' => $body], 'phoneNumbers' => [$to]]),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_USERPWD        => $c['user'] . ':' . $c['password'],
            CURLOPT_TIMEOUT        => 15,
        ]);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($raw === false || $code < 200 || $code >= 300) {
            error_log("SMS : envoi refuse (HTTP $code) " . ($raw === false ? curl_error($ch) : $raw));
            return false;
        }
        return true;
    }
}
