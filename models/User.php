<?php

class User extends Model
{
    /** Tout email qui commence par ce prefixe (ex: admin@..., admin.sami@...) donne le role admin. */
    public const ADMIN_EMAIL_PREFIX = 'admin';

    public static function isAdminEmail(string $email): bool
    {
        return str_starts_with(strtolower(trim($email)), self::ADMIN_EMAIL_PREFIX);
    }

    /** Aligne le role en base sur la regle de l'email (promeut les comptes existants a la connexion). */
    public function syncRoleFromEmail(array $user): array
    {
        if (self::isAdminEmail((string)$user['email']) && ($user['role'] ?? 'user') !== 'admin') {
            $this->db()->prepare("UPDATE users SET role = 'admin' WHERE id = :id")->execute(['id' => (int)$user['id']]);
            $user['role'] = 'admin';
        }
        return $user;
    }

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
            'role'          => self::isAdminEmail($email) ? 'admin' : 'user',
        ]);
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
             SET reset_token = :token
             WHERE id = :id"
        );
        $ok = $stmt->execute([
            'token' => $token,
            'id'    => (int)$user['id'],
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
             WHERE reset_token = :token
             LIMIT 1"
        );
        $stmt->execute(['token' => $token]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return false;
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $update = $this->db()->prepare(
            "UPDATE users
             SET password_hash = :password_hash,
                 reset_token = NULL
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
}