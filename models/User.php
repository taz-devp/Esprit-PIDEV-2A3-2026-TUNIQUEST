<?php

class User extends Model
{
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db()->prepare(
            "SELECT *
             FROM users
             WHERE email = :email
             LIMIT 1"
        );
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db()->prepare(
            "SELECT id, full_name, email, phone, role, is_active, two_fa_enabled, two_fa_code, job_title, company, bio, created_at
             FROM users
             WHERE id = :id
             LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(string $fullName, string $email, string $password): bool
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db()->prepare(
            "INSERT INTO users (full_name, email, password_hash, role, is_active, two_fa_enabled, company)
             VALUES (:full_name, :email, :password_hash, :role, 1, 0, 'Yalla Dev')"
        );
        return $stmt->execute([
            'full_name'     => $fullName,
            'email'         => $email,
            'password_hash' => $hash,
            'role'          => 'user',   // un admin est promu uniquement en base, jamais par son email
        ]);
    }

    /** Compte relié à Google ou Facebook. $provider vient de SocialLogin (liste fermée). */
    public function findBySocial(string $provider, string $socialId): ?array
    {
        $stmt = $this->db()->prepare("SELECT * FROM users WHERE {$provider}_id = :id LIMIT 1");
        $stmt->execute(['id' => $socialId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function linkSocial(int $id, string $provider, string $socialId): bool
    {
        $stmt = $this->db()->prepare("UPDATE IGNORE users SET {$provider}_id = :sid WHERE id = :id");
        return $stmt->execute(['sid' => $socialId, 'id' => $id]);
    }

    public function updateProfileAndIdentity(int $id, array $data): bool
    {
        $stmt = $this->db()->prepare(
            "UPDATE users
             SET full_name = :full_name,
                 phone = :phone,
                 job_title = :job_title,
                 company = :company,
                 bio = :bio
             WHERE id = :id"
        );
        return $stmt->execute([
            'full_name' => $data['full_name'] ?? '',
            'phone'     => $data['phone'] ?? '',
            'job_title' => $data['job_title'] ?? '',
            'company'   => $data['company'] ?? 'Yalla Dev',
            'bio'       => $data['bio'] ?? '',
            'id'        => $id,
        ]);
    }

    public function updatePassword(int $id, string $newPassword): bool
    {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $this->db()->prepare(
            "UPDATE users
             SET password_hash = :password_hash
             WHERE id = :id"
        );
        return $stmt->execute([
            'password_hash' => $hash,
            'id'            => $id,
        ]);
    }

    public function toggleTwoFa(int $id, int $enabled): bool
    {
        $stmt = $this->db()->prepare(
            "UPDATE users
             SET two_fa_enabled = :enabled,
                 two_fa_code = CASE WHEN :enabled = 0 THEN NULL ELSE two_fa_code END
             WHERE id = :id"
        );
        return $stmt->execute([
            'enabled' => $enabled === 1 ? 1 : 0,
            'id'      => $id,
        ]);
    }

    public function setTwoFaCode(int $id, ?string $code): bool
    {
        $stmt = $this->db()->prepare(
            "UPDATE users
             SET two_fa_code = :code
             WHERE id = :id"
        );
        return $stmt->execute([
            'code' => $code,
            'id'   => $id,
        ]);
    }

    public function deactivateAccount(int $id): bool
    {
        $stmt = $this->db()->prepare(
            "UPDATE users
             SET is_active = 0
             WHERE id = :id"
        );
        return $stmt->execute(['id' => $id]);
    }

    public function createResetToken(string $email): ?string
    {
        $user = $this->findByEmail($email);
        if (!$user) {
            return null;
        }

        $token = bin2hex(random_bytes(16));
        $stmt = $this->db()->prepare(
            "UPDATE users
             SET reset_token = :token, reset_expires_at = :expires
             WHERE id = :id"
        );
        $ok = $stmt->execute([
            'token'   => hash('sha256', $token),   // la base ne contient jamais le token en clair
            'expires' => date('Y-m-d H:i:s', time() + 1800),
            'id'      => (int)$user['id'],
        ]);

        return $ok ? $token : null;
    }

    public function resetPasswordByToken(string $token, string $newPassword): bool
    {
        if ($token === '') {
            return false;
        }

        $stmt = $this->db()->prepare(
            "SELECT id
             FROM users
             WHERE reset_token = :token AND reset_expires_at >= :now
             LIMIT 1"
        );
        $stmt->execute(['token' => hash('sha256', $token), 'now' => date('Y-m-d H:i:s')]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return false;
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $update = $this->db()->prepare(
            "UPDATE users
             SET password_hash = :password_hash,
                 reset_token = NULL,
                 reset_expires_at = NULL
             WHERE id = :id"
        );
        return $update->execute([
            'password_hash' => $hash,
            'id'            => (int)$user['id'],
        ]);
    }

    public function addHistory(int $userId, string $action, string $details): bool
    {
        $stmt = $this->db()->prepare(
            "INSERT INTO user_history (user_id, action, details)
             VALUES (:user_id, :action, :details)"
        );
        return $stmt->execute([
            'user_id' => $userId,
            'action'  => $action,
            'details' => $details,
        ]);
    }

    public function getHistory(int $userId, ?int $limit = null): array
    {
        $sql = "SELECT id, action, details, ip_address, created_at
                FROM user_history
                WHERE user_id = :user_id
                ORDER BY id DESC";
        if ($limit !== null && $limit > 0) {
            $sql .= " LIMIT " . (int)$limit;
        }
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Nombre total de comptes (dashboard admin). */
    public function countAll(): int
    {
        return (int)$this->db()->query("SELECT COUNT(*) FROM users")->fetchColumn();
    }

    public function getAllUsers(): array
    {
        $stmt = $this->db()->query(
            "SELECT id, full_name, email, phone, role, is_active, two_fa_enabled, job_title, company, bio, created_at
             FROM users
             ORDER BY id DESC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function setActiveStatus(int $targetUserId, int $active): bool
    {
        $stmt = $this->db()->prepare(
            "UPDATE users
             SET is_active = :act
             WHERE id = :id"
        );
        return $stmt->execute([
            'act' => $active === 1 ? 1 : 0,
            'id'  => $targetUserId,
        ]);
    }

    // ---------- Protection contre les essais de mots de passe ----------

    public const MAX_LOGIN_TRIES = 5;
    public const LOGIN_LOCK_MINUTES = 15;

    /** Minutes d'attente restantes pour cet email depuis cette adresse IP (0 = connexion autorisee). */
    public function loginWait(string $email, string $ip): int {
        $since = date('Y-m-d H:i:s', time() - self::LOGIN_LOCK_MINUTES * 60);
        $this->db()->prepare("DELETE FROM login_attempts WHERE created_at <= :s")->execute(['s' => $since]);
        $stmt = $this->db()->prepare("SELECT COUNT(*) AS n, MAX(created_at) AS last_try FROM login_attempts WHERE email = :e AND ip = :i");
        $stmt->execute(['e' => mb_strtolower($email), 'i' => $ip]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ((int)$row['n'] < self::MAX_LOGIN_TRIES) {
            return 0;
        }
        return max(1, (int)ceil((strtotime($row['last_try']) + self::LOGIN_LOCK_MINUTES * 60 - time()) / 60));
    }

    public function loginFailed(string $email, string $ip): void {
        $this->db()->prepare("INSERT INTO login_attempts (email, ip, created_at) VALUES (:e, :i, :d)")
            ->execute(['e' => mb_substr(mb_strtolower($email), 0, 150), 'i' => $ip, 'd' => date('Y-m-d H:i:s')]);
    }

    public function clearLoginFailures(string $email, string $ip): void {
        $this->db()->prepare("DELETE FROM login_attempts WHERE email = :e AND ip = :i")->execute(['e' => mb_strtolower($email), 'i' => $ip]);
    }
}
