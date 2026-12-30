<?php
class Contact extends Model {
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

    public function delete(int $id): void {
        $this->db()->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
    }
}
