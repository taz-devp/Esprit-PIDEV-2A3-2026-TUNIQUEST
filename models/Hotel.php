<?php
class Hotel extends Model {
    /** Liste avec le nombre de chambres (ressources) de chaque hotel, filtrable par ville. */
    public function getAll(string $city = ''): array {
        $sql = "SELECT h.*, COUNT(r.id) AS rooms, MIN(r.price) AS price_from
                FROM hotels h LEFT JOIN resources r ON r.hotel_id = h.id"
             . ($city !== '' ? " WHERE h.city = :city" : "")
             . " GROUP BY h.id ORDER BY h.name";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($city !== '' ? ['city' => $city] : []);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function cities(): array {
        return $this->db()->query("SELECT DISTINCT city FROM hotels ORDER BY city")->fetchAll(PDO::FETCH_COLUMN);
    }

    public function findById(int $id): ?array {
        $stmt = $this->db()->prepare("SELECT * FROM hotels WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function create(array $data): bool {
        $stmt = $this->db()->prepare(
            "INSERT INTO hotels (name, city, stars, address, phone, website, description, image_url)
             VALUES (:name, :city, :stars, :address, :phone, :website, :description, :image_url)"
        );
        return $stmt->execute($data);
    }

    public function update(int $id, array $data): bool {
        $stmt = $this->db()->prepare(
            "UPDATE hotels SET name = :name, city = :city, stars = :stars, address = :address,
                    phone = :phone, website = :website, description = :description, image_url = :image_url
             WHERE id = :id"
        );
        return $stmt->execute($data + ['id' => $id]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db()->prepare("DELETE FROM hotels WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /** Chambres de l'hotel, avec le nombre libre en ce moment. */
    public function rooms(int $hotelId): array {
        return array_values(array_filter(
            (new Resource())->getAll(),
            static fn(array $r): bool => (int)$r['hotel_id'] === $hotelId
        ));
    }
}
