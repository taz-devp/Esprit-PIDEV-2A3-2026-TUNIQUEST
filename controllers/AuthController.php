<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/UserModel.php';

class AuthController
{
    private PDO $db;

    // 2FA settings
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const TWO_FACTOR_ISSUER = 'TourismApp';
    private const TWO_FACTOR_TTL = 300;          // 5 minutes to enter the code after the password
    private const TWO_FACTOR_MAX_ATTEMPTS = 5;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ==============================================================
    // SESSION STATE
    // ==============================================================
    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    // ==============================================================
    // DATA ACCESS (prepared statements - SQL injection protection)
    // ==============================================================
    private function existsByEmailOrUsername(string $email, string $username): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = :email OR username = :username LIMIT 1');
        $stmt->execute(['email' => $email, 'username' => $username]);
        return (bool) $stmt->fetch();
    }

    private function insertUser(UserModel $user): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (username, email, password, role) VALUES (:username, :email, :password, :role)'
        );
        return $stmt->execute([
            'username' => $user->getUsername(),
            'email'    => $user->getEmail(),
            'password' => $user->getPassword(),
            'role'     => $user->getRole(),
        ]);
    }

    // ==============================================================
    // REGISTER
    // ==============================================================
    public function register(array $post): array
    {
        $errors = [];

        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            $errors[] = "Invalid security token. Please try again.";
            return $errors;
        }

        $username = trim($post['username'] ?? '');
        $email = trim($post['email'] ?? '');
        $password = $post['password'] ?? '';
        $passwordConfirm = $post['password_confirm'] ?? '';

        if ($username === '' || $email === '' || $password === '') {
            $errors[] = "All fields are required.";
        }
        if (!preg_match('/^[a-zA-Z0-9_\-]{3,50}$/', $username)) {
            $errors[] = "Username must be 3 to 50 characters (letters, digits, _ or -).";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email address.";
        }
        if (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters long.";
        }
        if ($password !== $passwordConfirm) {
            $errors[] = "Passwords do not match.";
        }

        if (!empty($errors)) {
            return $errors;
        }

        if ($this->existsByEmailOrUsername($email, $username)) {
            $errors[] = "This email or username is already taken.";
            return $errors;
        }

        // Secure password hashing (bcrypt via password_hash)
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Build the entity (role forced to 'user' - no self-promotion to admin)
        $user = new UserModel();
        $user->setUsername($username);
        $user->setEmail($email);
        $user->setPassword($hashedPassword);
        $user->setRole('user');

        if (!$this->insertUser($user)) {
            $errors[] = "An error occurred while creating your account.";
        }

        return $errors; // empty array = success
    }

    // ==============================================================
    // LOGIN
    // ==============================================================
    private function findByEmail(string $email): ?UserModel
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ? UserModel::fromArray($row) : null;
    }

    public function login(array $post): array
    {
        $errors = [];

        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            $errors[] = "Invalid security token. Please try again.";
            return $errors;
        }

        $email = trim($post['email'] ?? '');
        $password = $post['password'] ?? '';

        if ($email === '' || $password === '') {
            $errors[] = "Please enter your email and password.";
            return $errors;
        }

        $user = $this->findByEmail($email);

        // Deliberately generic message (never reveal whether the email exists)
        if (!$user || !password_verify($password, $user->getPassword())) {
            $errors[] = "Incorrect email or password.";
            return $errors;
        }

        // 2FA: if enabled, the session is NOT authenticated yet (no user_id)
        if ($user->getTwoFactorEnabled()) {
            session_regenerate_id(true);
            $_SESSION['2fa_user_id'] = $user->getId();
            $_SESSION['2fa_started'] = time();
            $_SESSION['2fa_attempts'] = 0;
            return []; // password OK, second factor still required
        }

        // Regenerate the session ID: protects against session fixation
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['username'] = $user->getUsername();
        $_SESSION['role'] = $user->getRole();
        $_SESSION['last_activity'] = time();

        return []; // success
    }

    // ==============================================================
    // LOGOUT
    // ==============================================================
    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    // ==============================================================
    // USER SPACE (frontoffice)
    // ==============================================================
    public function findById(int $id): ?UserModel
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? UserModel::fromArray($row) : null;
    }

    /**
     * Redirects and stops execution if the user is not authenticated
     */
    public static function requireAuth(): void
    {
        if (!self::isAuthenticated()) {
            header('Location: index.php?action=login');
            exit;
        }
    }

    // ==============================================================
    // ROLE CONTROL
    // ==============================================================
    public static function hasRole(string $role): bool
    {
        return self::isAuthenticated() && ($_SESSION['role'] ?? null) === $role;
    }

    /**
     * Redirects and stops execution if the user doesn't have the required role
     */
    public static function requireRole(string $role): void
    {
        self::requireAuth();
        if (($_SESSION['role'] ?? null) !== $role) {
            http_response_code(403);
            die('Access denied: you do not have the required permissions.');
        }
    }

    // ==============================================================
    // ADMIN BACKOFFICE DATA
    // ==============================================================
    /**
     * Retrieves all users (used by the admin backoffice)
     * @return UserModel[]
     */
    public function getAllUsers(): array
    {
        $stmt = $this->db->query('SELECT * FROM users ORDER BY id ASC');
        $rows = $stmt->fetchAll();
        return array_map(fn(array $row) => UserModel::fromArray($row), $rows);
    }

    /**
     * Counts users by role (used by the admin dashboard stats)
     */
    public function countByRole(string $role): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE role = :role');
        $stmt->execute(['role' => $role]);
        return (int) $stmt->fetchColumn();
    }

    public function countAllUsers(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    // ==============================================================
    // CSRF
    // ==============================================================
    public function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    private function verifyCsrfToken(?string $token): bool
    {
        if (!$token || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    // ==============================================================
    // TWO-FACTOR AUTHENTICATION (TOTP) - MEMBER 3
    // ==============================================================

    // ---------- Base32 / TOTP helpers (RFC 4648 / RFC 6238) ----------
    private function base32Encode(string $binary): string
    {
        $bits = '';
        foreach (str_split($binary) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }
        $output = '';
        foreach (str_split($bits, 5) as $chunk) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            $output .= self::BASE32_ALPHABET[bindec($chunk)];
        }
        return $output;
    }

    private function base32Decode(string $base32): string
    {
        $bits = '';
        foreach (str_split(strtoupper($base32)) as $char) {
            $pos = strpos(self::BASE32_ALPHABET, $char);
            if ($pos === false) {
                continue;
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }
        $output = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $output .= chr(bindec($byte));
            }
        }
        return $output;
    }

    private function generateTwoFactorSecret(): string
    {
        return $this->base32Encode(random_bytes(20)); // 32 characters
    }

    private function computeTotp(string $secret, int $timeStep): string
    {
        $key = $this->base32Decode($secret);
        $counter = pack('N*', 0) . pack('N*', $timeStep);
        $hash = hash_hmac('sha1', $counter, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $value = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);
        return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Checks a 6-digit code (tolerates +/- 30 seconds of clock drift)
     */
    private function verifyTotp(string $secret, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);
        if (!preg_match('/^[0-9]{6}$/', $code) || $secret === '') {
            return false;
        }
        $currentStep = intdiv(time(), 30);
        for ($i = -1; $i <= 1; $i++) {
            if (hash_equals($this->computeTotp($secret, $currentStep + $i), $code)) {
                return true;
            }
        }
        return false;
    }

    // ---------- Data access (prepared statements) ----------
    private function saveTwoFactor(int $userId, ?string $secret, bool $enabled): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE users SET two_factor_secret = :secret, two_factor_enabled = :enabled WHERE id = :id'
        );
        return $stmt->execute([
            'secret'  => $secret,
            'enabled' => $enabled ? 1 : 0,
            'id'      => $userId,
        ]);
    }

    // ---------- Login step 2 ----------
    public static function hasPendingTwoFactor(): bool
    {
        return !empty($_SESSION['2fa_user_id'])
            && (time() - (int) ($_SESSION['2fa_started'] ?? 0)) <= self::TWO_FACTOR_TTL;
    }

    private function clearPendingTwoFactor(): void
    {
        unset($_SESSION['2fa_user_id'], $_SESSION['2fa_started'], $_SESSION['2fa_attempts']);
    }

    public function verifyLoginTwoFactor(array $post): array
    {
        $errors = [];

        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            $errors[] = "Invalid security token. Please try again.";
            return $errors;
        }

        if (!self::hasPendingTwoFactor()) {
            $this->clearPendingTwoFactor();
            $errors[] = "Verification expired. Please log in again.";
            return $errors;
        }

        // Brute-force protection (6 digits = only 1,000,000 possibilities)
        $_SESSION['2fa_attempts'] = (int) ($_SESSION['2fa_attempts'] ?? 0) + 1;
        if ($_SESSION['2fa_attempts'] > self::TWO_FACTOR_MAX_ATTEMPTS) {
            $this->clearPendingTwoFactor();
            $errors[] = "Too many attempts. Please log in again.";
            return $errors;
        }

        $user = $this->findById((int) $_SESSION['2fa_user_id']);
        $code = (string) ($post['code'] ?? '');

        if (!$user || !$user->getTwoFactorEnabled()
            || !$this->verifyTotp($user->getTwoFactorSecret(), $code)) {
            $errors[] = "Invalid verification code.";
            return $errors;
        }

        // Second factor OK: NOW the session becomes authenticated
        session_regenerate_id(true);
        $this->clearPendingTwoFactor();
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['username'] = $user->getUsername();
        $_SESSION['role'] = $user->getRole();
        $_SESSION['last_activity'] = time();

        return []; // success
    }

    // ---------- Activation / deactivation (authenticated user) ----------
    /**
     * Returns the secret + otpauth URI to display during setup.
     * The secret stays in the session until the user confirms a valid code.
     * @return array{secret: string, uri: string}
     */
    public function getTwoFactorSetup(UserModel $user): array
    {
        if (empty($_SESSION['2fa_setup_secret'])) {
            $_SESSION['2fa_setup_secret'] = $this->generateTwoFactorSecret();
        }
        $secret = $_SESSION['2fa_setup_secret'];
        $label = rawurlencode(self::TWO_FACTOR_ISSUER . ':' . $user->getEmail());
        $uri = 'otpauth://totp/' . $label
            . '?secret=' . $secret
            . '&issuer=' . rawurlencode(self::TWO_FACTOR_ISSUER)
            . '&digits=6&period=30';
        return ['secret' => $secret, 'uri' => $uri];
    }

    public function enableTwoFactor(array $post, int $userId): array
    {
        $errors = [];

        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            $errors[] = "Invalid security token. Please try again.";
            return $errors;
        }

        $secret = (string) ($_SESSION['2fa_setup_secret'] ?? '');
        if ($secret === '') {
            $errors[] = "Setup expired. Please reload the page.";
            return $errors;
        }

        if (!$this->verifyTotp($secret, (string) ($post['code'] ?? ''))) {
            $errors[] = "Invalid verification code. Check your app and try again.";
            return $errors;
        }

        if (!$this->saveTwoFactor($userId, $secret, true)) {
            $errors[] = "An error occurred while enabling two-factor authentication.";
            return $errors;
        }

        unset($_SESSION['2fa_setup_secret']);
        return []; // success
    }

    public function disableTwoFactor(array $post, int $userId): array
    {
        $errors = [];

        if (!$this->verifyCsrfToken($post['csrf_token'] ?? null)) {
            $errors[] = "Invalid security token. Please try again.";
            return $errors;
        }

        // Sensitive action: re-ask the password
        $user = $this->findById($userId);
        $password = (string) ($post['password'] ?? '');
        if (!$user || !password_verify($password, $user->getPassword())) {
            $errors[] = "Incorrect password.";
            return $errors;
        }

        if (!$this->saveTwoFactor($userId, null, false)) {
            $errors[] = "An error occurred while disabling two-factor authentication.";
            return $errors;
        }

        unset($_SESSION['2fa_setup_secret']);
        return []; // success
    }
}
