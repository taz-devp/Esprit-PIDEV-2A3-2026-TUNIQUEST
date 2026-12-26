<?php
/** Envoi de SMS : journal (developpement) ou API Twilio. */
class Sms {
    /** Numero tunisien (8 chiffres, avec ou sans +216) au format international, sinon null. */
    public static function normalize(string $phone): ?string {
        $digits = preg_replace('/[\s.\-]/', '', $phone);
        return preg_match('/^(?:\+216|00216)?([2459]\d{7})$/', $digits, $m) ? '+216' . $m[1] : null;
    }

    public static function send(string $to, string $body): bool {
        $c = require __DIR__ . '/../config/sms.php';
        if ($c['mode'] !== 'twilio') {
            error_log("[SMS] A: $to | $body");
            return true;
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
            error_log("SMS : envoi refuse (HTTP $code)");
            return false;
        }
        return true;
    }
}
