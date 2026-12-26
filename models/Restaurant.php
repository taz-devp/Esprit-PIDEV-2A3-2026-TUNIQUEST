<?php
class Restaurant extends Model {
    /** Liste avec le nombre de tables (ressources) de chaque restaurant, filtrable par ville. */
    public function getAll(string $city = ''): array {
        $sql = "SELECT h.*, COUNT(r.id) AS rooms, MIN(r.price) AS price_from
                FROM restaurants h LEFT JOIN resources r ON r.restaurant_id = h.id"
             . ($city !== '' ? " WHERE h.city = :city" : "")
             . " GROUP BY h.id ORDER BY h.name";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($city !== '' ? ['city' => $city] : []);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cities(): array {
        return $this->db()->query("SELECT DISTINCT city FROM restaurants ORDER BY city")->fetchAll(PDO::FETCH_COLUMN);
    }

    public function findById(int $id): ?array {
        $stmt = $this->db()->prepare("SELECT * FROM restaurants WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function create(array $data): bool {
        $stmt = $this->db()->prepare(
            "INSERT INTO restaurants (name, city, cuisine, address, phone, website, description, image_url)
             VALUES (:name, :city, :cuisine, :address, :phone, :website, :description, :image_url)"
        );
        return $stmt->execute($data);
    }

    public function update(int $id, array $data): bool {
        $stmt = $this->db()->prepare(
            "UPDATE restaurants SET name = :name, city = :city, cuisine = :cuisine, address = :address,
                    phone = :phone, website = :website, description = :description, image_url = :image_url
             WHERE id = :id"
        );
        return $stmt->execute($data + ['id' => $id]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db()->prepare("DELETE FROM restaurants WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /** Tables de l'restaurant, avec le nombre libre en ce moment. */
    public function rooms(int $restaurantId): array {
        return array_values(array_filter(
            (new Resource())->getAll(),
            static fn(array $r): bool => (int)$r['restaurant_id'] === $restaurantId
        ));
    }
}
