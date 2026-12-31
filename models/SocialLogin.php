<?php
/** Connexion OAuth 2 (Google, Facebook), sans librairie. Clés : config/social.local.php. */
class SocialLogin {
    private const PROVIDERS = ['google', 'facebook'];
    private array $c;

    private function __construct(public readonly string $provider, array $config, private string $baseUrl) {
        $this->c = $config;
        $this->c['id'] = trim((string)$config['id']);          // un espace copié avec la clé la rend fausse
        $this->c['secret'] = trim((string)$config['secret']);
    }

    /** null si le fournisseur n'existe pas */
    public static function for(string $provider): ?self {
        if (!in_array($provider, self::PROVIDERS, true)) {
            return null;
        }
        $config = require __DIR__ . '/../config/social.php';
        return new self($provider, $config[$provider], (string)$config['base_url']);
    }

    public function name(): string {
        return $this->c['name'];
    }

    public function ready(): bool {
        return $this->c['id'] !== '' && $this->c['secret'] !== '' && !str_contains($this->c['secret'], 'COLLER_');
    }

    /** Adresse de retour : à déclarer telle quelle chez Google ou Facebook. */
    public function redirectUri(): string {
        $base = rtrim($this->baseUrl, '/');
        if ($base === '') {
            $host = preg_match('/^[A-Za-z0-9.\-]+(:\d+)?$/', $_SERVER['HTTP_HOST'] ?? '') ? $_SERVER['HTTP_HOST'] : 'localhost';
            $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            $path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
            $base = ($secure ? 'https://' : 'http://') . $host . $path;
        }
        return $base . '/index.php?page=social&p=' . $this->provider;
    }

    /** Prépare la demande (jeton state + PKCE gardés en session) et retourne l'adresse où envoyer le visiteur. */
    public function start(): string {
        $state = bin2hex(random_bytes(16));
        $verifier = bin2hex(random_bytes(32));
        $_SESSION['social_state'] = ['p' => $this->provider, 'state' => $state, 'verifier' => $verifier, 'expires' => time() + 600];
        $query = [
            'client_id' => $this->c['id'], 'redirect_uri' => $this->redirectUri(), 'response_type' => 'code',
            'scope' => $this->c['scope'], 'state' => $state,
        ];
        if ($this->provider === 'google') {
            $query += [
                'prompt' => 'select_account', 'code_challenge_method' => 'S256',
                'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            ];
        }
        if ($this->provider === 'facebook') {
            $query['auth_type'] = 'rerequest';   // redemande l'email s'il a été refusé la première fois
        }
        return $this->c['auth_url'] . '?' . http_build_query($query);
    }

    /** Retour du fournisseur : ['id', 'name', 'email'], ou null si la demande n'est pas valide. */
    public function finish(string $code, string $state): ?array {
        $asked = $_SESSION['social_state'] ?? null;
        unset($_SESSION['social_state']);
        if (!$asked || $asked['p'] !== $this->provider || $asked['expires'] < time() || !hash_equals($asked['state'], $state)) {
            $this->explain('La demande a expiré. Recommencez depuis la page Connexion, sans utiliser le bouton Retour.');
            return null;
        }
        $fields = [
            'client_id' => $this->c['id'], 'client_secret' => $this->c['secret'], 'redirect_uri' => $this->redirectUri(),
            'grant_type' => 'authorization_code', 'code' => $code,
        ];
        if ($this->provider === 'google') {
            $fields['code_verifier'] = $asked['verifier'];
        }
        $token = $this->request($this->c['token_url'], $fields)['access_token'] ?? '';
        if (!is_string($token) || $token === '') {
            return null;
        }
        $u = $this->request($this->c['user_url'], null, $token);
        $id = (string)($u['sub'] ?? $u['id'] ?? '');
        if ($id === '') {
            return null;
        }
        // Google précise si l'adresse est vérifiée : sinon on ne s'en sert pas
        $trusted = $this->provider !== 'google' || filter_var($u['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        return ['id' => $id, 'name' => trim((string)($u['name'] ?? '')), 'email' => $trusted ? trim((string)($u['email'] ?? '')) : ''];
    }

    private function request(string $url, ?array $post, string $token = ''): array {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => $token === '' ? ['Accept: application/json'] : ['Accept: application/json', "Authorization: Bearer $token"],
        ]);
        if ($post !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
        }
        if ($ca = self::certificates()) {
            curl_setopt($ch, CURLOPT_CAINFO, $ca);
        } elseif (defined('CURLSSLOPT_NATIVE_CA')) {   // sinon ceux de Windows
            curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        }
        $raw = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $data = is_string($raw) ? json_decode($raw, true) : null;
        $data = is_array($data) ? $data : [];
        if ($raw !== false && $http === 200) {
            return $data;
        }
        // Google : {"error": "invalid_client"} ; Facebook : {"error": {"message": "..."}}
        $error = $data['error'] ?? '';
        $code = is_array($error) ? (string)($error['message'] ?? '') : (string)$error;
        error_log("Connexion {$this->provider} : HTTP $http $code " . curl_error($ch));   // jamais le secret ni le jeton
        $this->explain(match (true) {
            in_array(curl_errno($ch), [60, 77], true) => 'PHP ne trouve pas les certificats de sécurité (cacert.pem).',
            $raw === false                 => 'Pas de réponse du fournisseur : ' . curl_error($ch),
            $code === 'invalid_client'     => 'Le Client secret ou le Client ID est faux. Recopiez-les dans config/social.local.php.',
            $code === 'redirect_uri_mismatch' => 'L’adresse de retour déclarée est différente de ' . $this->redirectUri(),
            $code === 'invalid_grant'      => 'Le code a déjà servi ou a expiré. Recommencez depuis la page Connexion.',
            default                        => "Réponse du fournisseur : HTTP $http $code",
        });
        return [];
    }

    /** Affiche la cause d'un échec, seulement sur le PC du site. */
    private function explain(string $cause): void {
        if (in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
            flash('info', "Cause : $cause");
        }
    }

    /** Certificats à utiliser : php.ini s'ils existent vraiment, sinon ceux fournis avec XAMPP. */
    private static function certificates(): string {
        $php = dirname((string)php_ini_loaded_file());
        foreach ([(string)ini_get('curl.cainfo'), (string)ini_get('openssl.cafile'), $php . '/../apache/bin/curl-ca-bundle.crt', $php . '/extras/ssl/cacert.pem'] as $file) {
            if ($file !== '' && @is_file($file)) {
                return $file;
            }
        }
        return '';
    }
}
