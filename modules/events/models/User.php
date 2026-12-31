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
        $st = $this->db->prepare('SELECT * FROM ev_users WHERE email = :email');
        $st->execute(['email' => $email]);
        return $st->fetch();
    }

    public function create(string $nom, string $email, string $password, string $role = 'participant'): int
    {
        $st = $this->db->prepare(
            'INSERT INTO ev_users (nom, email, mot_de_passe, role) VALUES (:nom, :email, :mdp, :role)'
        );
        $st->execute([
            'nom'   => $nom,
            'email' => $email,
            'mdp'   => password_hash($password, PASSWORD_DEFAULT),
            'role'  => $role,
        ]);
        return (int) $this->db->lastInsertId();
    }
}
