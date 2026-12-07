<?php
class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByEmail(string $email)
    {
        $st = $this->db->prepare('SELECT * FROM user WHERE email = :email LIMIT 1');
        $st->execute(['email' => $email]);
        return $st->fetch();
    }

    public function findById(int $id)
    {
        $st = $this->db->prepare(
            'SELECT id, nom, email, role, phone, job_title, company, bio, is_active, two_fa_enabled, two_fa_code, created_at
             FROM user
             WHERE id = :id
             LIMIT 1'
        );
        $st->execute(['id' => $id]);
        return $st->fetch();
    }

    public function findWithPassword(int $id)
    {
        $st = $this->db->prepare('SELECT * FROM user WHERE id = :id LIMIT 1');
        $st->execute(['id' => $id]);
        return $st->fetch();
    }

    public function create(string $nom, string $email, string $password, string $role = 'participant'): int
    {
        $st = $this->db->prepare(
            'INSERT INTO user (nom, email, mot_de_passe, role) VALUES (:nom, :email, :mdp, :role)'
        );
        $st->execute([
            'nom'   => $nom,
            'email' => $email,
            'mdp'   => password_hash($password, PASSWORD_DEFAULT),
            'role'  => $role,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function updateProfileAndIdentity(int $id, array $data): void
    {
        $st = $this->db->prepare(
            'UPDATE user
             SET nom = :nom, phone = :phone, job_title = :job_title, company = :company, bio = :bio
             WHERE id = :id'
        );
        $st->execute([
            'nom'       => $data['nom'],
            'phone'     => $data['phone'],
            'job_title' => $data['job_title'],
            'company'   => $data['company'],
            'bio'       => $data['bio'],
            'id'        => $id,
        ]);
    }

    public function updatePassword(int $id, string $newPassword): void
    {
        $st = $this->db->prepare('UPDATE user SET mot_de_passe = :mdp WHERE id = :id');
        $st->execute([
            'mdp' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id'  => $id,
        ]);
    }

    public function toggleTwoFa(int $id, int $enabled): void
    {
        $flag = $enabled === 1 ? 1 : 0;
        $st = $this->db->prepare(
            'UPDATE user
             SET two_fa_enabled = :enabled,
                 two_fa_code = CASE WHEN :enabled_check = 0 THEN NULL ELSE two_fa_code END
             WHERE id = :id'
        );
        $st->execute([
            'enabled'       => $flag,
            'enabled_check' => $flag,
            'id'            => $id,
        ]);
    }

    public function setTwoFaCode(int $id, ?string $code): void
    {
        $st = $this->db->prepare('UPDATE user SET two_fa_code = :code WHERE id = :id');
        $st->execute(['code' => $code, 'id' => $id]);
    }

    public function deactivateAccount(int $id): void
    {
        $st = $this->db->prepare('UPDATE user SET is_active = 0 WHERE id = :id');
        $st->execute(['id' => $id]);
    }

    public function createResetToken(string $email): ?string
    {
        $user = $this->findByEmail($email);
        if (!$user) {
            return null;
        }
        $token = bin2hex(random_bytes(16));
        $st = $this->db->prepare('UPDATE user SET reset_token = :token WHERE id = :id');
        $st->execute(['token' => $token, 'id' => (int) $user['id']]);
        return $token;
    }

    public function resetPasswordByToken(string $token, string $newPassword): bool
    {
        if ($token === '') {
            return false;
        }
        $st = $this->db->prepare('SELECT id FROM user WHERE reset_token = :token LIMIT 1');
        $st->execute(['token' => $token]);
        $user = $st->fetch();
        if (!$user) {
            return false;
        }
        $upd = $this->db->prepare('UPDATE user SET mot_de_passe = :mdp, reset_token = NULL WHERE id = :id');
        $upd->execute([
            'mdp' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id'  => (int) $user['id'],
        ]);
        $this->addHistory((int) $user['id'], 'RESET_PASSWORD', 'Réinitialisation du mot de passe via token');
        return true;
    }

    public function addHistory(int $userId, string $action, string $details): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        // INSERT ... SELECT : ne crée la ligne que si l'utilisateur existe encore
        // (sinon la clé étrangère user_history -> user provoquerait une erreur fatale)
        $st = $this->db->prepare(
            'INSERT INTO user_history (user_id, action, details, ip_address)
             SELECT id, :action, :details, :ip FROM user WHERE id = :user_id'
        );
        $st->execute([
            'user_id' => $userId,
            'action'  => $action,
            'details' => $details,
            'ip'      => $ip,
        ]);
    }

    public function getHistory(int $userId): array
    {
        $st = $this->db->prepare(
            'SELECT id, action, details, ip_address, created_at
             FROM user_history
             WHERE user_id = :user_id
             ORDER BY id DESC'
        );
        $st->execute(['user_id' => $userId]);
        return $st->fetchAll();
    }

    public function getAllUsers(): array
    {
        return $this->db->query(
            'SELECT id, nom, email, role, phone, job_title, company, bio, is_active, two_fa_enabled, created_at
             FROM user
             ORDER BY id DESC'
        )->fetchAll();
    }

    public function setActiveStatus(int $targetUserId, int $active): void
    {
        $st = $this->db->prepare('UPDATE user SET is_active = :act WHERE id = :id');
        $st->execute([
            'act' => $active === 1 ? 1 : 0,
            'id'  => $targetUserId,
        ]);
    }
}
