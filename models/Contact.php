<?php
class Contact extends Model {
    public function __construct() {
        // Cree la table au premier usage : evite de re-importer yalladev_db.sql sur une base existante
        $this->db()->exec(
            "CREATE TABLE IF NOT EXISTS contact_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT DEFAULT NULL,
                name VARCHAR(150) NOT NULL,
                email VARCHAR(150) NOT NULL,
                subject VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    public function create(array $data): bool {
        $stmt = $this->db()->prepare(
            "INSERT INTO contact_messages (user_id, name, email, subject, message)
             VALUES (:user_id, :name, :email, :subject, :message)"
        );
        return $stmt->execute([
            'user_id' => $data['user_id'] ?? null,
            'name'    => $data['name'],
            'email'   => $data['email'],
            'subject' => $data['subject'],
            'message' => $data['message'],
        ]);
    }

    public function getAll(): array {
        return $this->db()->query("SELECT * FROM contact_messages ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    }
}
