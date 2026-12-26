<?php
/** Client des API de paiement ClicToPay et Konnect (page de paiement hebergee : aucune carte ne passe par notre serveur). */
class PaymentGateway {
    private array $config;

    public function __construct(?array $config = null) {
        $this->config = $config ?? require __DIR__ . '/../config/payment.php';
    }

    /** Vrai si le client paie sur la page d'une passerelle (et non sur notre formulaire de demo). */
    public function isHosted(): bool {
        return in_array($this->config['mode'], ['clictopay', 'konnect'], true);
    }

    public function name(): string {
        return $this->config['mode'] === 'clictopay' ? 'ClicToPay' : 'Konnect';
    }

    /** Cree un paiement. Retourne ['ref' => ..., 'url' => ...] ou null. */
    public function init(array $r, int $lifespanMinutes): ?array {
        if ($this->config['mode'] === 'clictopay') {
            return $this->initClicToPay($r, $lifespanMinutes);
        }
        $appUrl = $this->config['app_url'];
        $back = $appUrl . '?page=payment&id=' . (int)$r['id'];
        $body = [
            'receiverWalletId' => $this->config['wallet_id'],
            'token'            => 'TND',
            'amount'           => $this->millimes($r['amount']),
            'type'             => 'immediate',
            'description'      => 'TUNIQUEST - réservation #' . (int)$r['id'],
            'orderId'          => (string)(int)$r['id'],
            'lifespan'         => $lifespanMinutes,
            'successUrl'       => $back,
            'failUrl'          => $back,
        ];
        // Konnect ne peut pas appeler localhost : webhook seulement sur une adresse https publique.
        if (str_starts_with($appUrl, 'https://')) {
            $body['webhook'] = $appUrl . '?page=payment-webhook';
        }
        $res = $this->request('POST', '/payments/init-payment', $body);
        if (empty($res['paymentRef']) || empty($res['payUrl']) || !str_starts_with($res['payUrl'], 'https://')) {
            return null;
        }
        return ['ref' => $res['paymentRef'], 'url' => $res['payUrl']];
    }

    /** Vrai seulement si Konnect confirme CE paiement : bonne commande, bonne devise, montant complet. */
    public function status(array $r): string {
        if ($this->config['mode'] === 'clictopay') {
            return $this->statusClicToPay($r);
        }
        return $this->isPaidKonnect($r) ? 'paid' : 'pending';
    }

    private function initClicToPay(array $r, int $minutes): ?array {
        $back = $this->config['app_url'] . '?page=payment&id=' . (int)$r['id'];
        $res = $this->request('POST', '/register.do', [
            'orderNumber'        => 'TQ' . (int)$r['id'] . 'T' . time(),   // unique a chaque tentative
            'amount'             => $this->millimes($r['amount']),
            'currency'           => 788,                                    // TND
            'returnUrl'          => $back,
            'failUrl'            => $back,
            'language'           => 'fr',
            'sessionTimeoutSecs' => $minutes * 60,
        ]);
        if (empty($res['orderId']) || empty($res['formUrl']) || !str_starts_with($res['formUrl'], 'https://')) {
            error_log('ClicToPay register.do : ' . ($res['errorMessage'] ?? 'pas de reponse'));
            return null;
        }
        return ['ref' => $res['orderId'], 'url' => $res['formUrl']];
    }

    /** orderStatus 2 = paye ; 3 (annule) et 6 (refuse) = echec. Commande, devise et montant sont verifies. */
    private function statusClicToPay(array $r): string {
        $res = $this->request('POST', '/getOrderStatusExtended.do', ['orderId' => $r['gateway_ref'], 'language' => 'fr']);
        $status = (int)($res['orderStatus'] ?? -1);
        if ($status === 3 || $status === 6) {
            return 'failed';
        }
        $ok = $status === 2
            && str_starts_with((string)($res['orderNumber'] ?? ''), 'TQ' . (int)$r['id'] . 'T')
            && (string)($res['currency'] ?? '') === '788'
            && (int)($res['amount'] ?? 0) === $this->millimes($r['amount']);
        return $ok ? 'paid' : 'pending';
    }

    private function isPaidKonnect(array $r): bool {
        $res = $this->request('GET', '/payments/' . rawurlencode($r['gateway_ref']));
        $p = $res['payment'] ?? null;
        $expected = $this->millimes($r['amount']);

        return $p
            && ($p['status'] ?? '') === 'completed'
            && (string)($p['orderId'] ?? '') === (string)(int)$r['id']
            && ($p['token'] ?? '') === 'TND'
            && (int)($p['amount'] ?? 0) === $expected
            && (int)($p['reachedAmount'] ?? 0) >= $expected;
    }

    private function millimes($amount): int {
        return (int)round((float)$amount * 1000);
    }

    protected function request(string $method, string $path, ?array $body = null): ?array {
        $headers = ['x-api-key: ' . $this->config['api_key'], 'Content-Type: application/json'];
        $payload = $body !== null ? json_encode($body) : null;
        $base = $this->config['api_url'];

        if ($this->config['mode'] === 'clictopay') {   // formulaire classique, identifiants dans le corps
            $headers = ['Content-Type: application/x-www-form-urlencoded'];
            $payload = http_build_query(['userName' => $this->config['ctp_user'], 'password' => $this->config['ctp_password']] + $body);
            $base = $this->config['ctp_url'];
        }
        $ch = curl_init($base . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 15,
        ]);
        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        }
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($raw === false || $code < 200 || $code >= 300) {
            error_log("Paiement $method $path : HTTP $code " . curl_error($ch));
            return null;
        }
        return json_decode($raw, true) ?: null;
    }
}
