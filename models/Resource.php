<?php
class Resource extends Model {
    /** Types proposes dans le back-office : valeur enregistree => libelle. */
    public const TYPES = [
        'Guide Touristique'     => 'Guide touristique',
        'Activité / Culture'    => 'Activité culture',
        'Activité / Mer'        => 'Activité mer',
        'Véhicule / Transport'  => 'Transport',
        'Équipement Camping'    => 'Camping',
        'Équipement Outdoor'    => 'Randonnée',
        'Hébergement / Espace'  => 'Espace détente',
        'Hébergement / Hôtel'   => "Chambre d'hôtel",
        'Restaurant / Table'    => 'Table restaurant',
    ];

    public function getAll(): array {
        
        $stmt = $this->db()->prepare(
            "SELECT r.*,
                    GREATEST(0, r.total_qty - COALESCE((
                        SELECT SUM(q.quantity) FROM reservations q
                        WHERE q.resource_id = r.id AND " . Reservation::activeSql('q.') . "
                          AND q.start_date <= :now AND q.end_date > :now2
                    ), 0)) AS available_now
             FROM resources r WHERE r.annonce_id IS NULL AND r.event_id IS NULL ORDER BY r.id DESC"
        );
        $now = date('Y-m-d H:i:s');
        $stmt->execute(['now' => $now, 'now2' => $now]);
        // soon : carte grisee "Bientôt disponible" (mise "Indisponible" par l'admin ou aucun stock). Complet aujourd'hui = reservable a d'autres dates.
        return array_map(static fn(array $r): array => $r + ['soon' => (int)$r['total_qty'] <= 0 || $r['status'] !== 'Disponible'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function servicePeriod(int $annonceId): ?array {
        $stmt = $this->db()->prepare("SELECT date_debut, date_fin FROM annonce WHERE id_annonce = ?");
        $stmt->execute([$annonceId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findById(int $id): ?array {
        $stmt = $this->db()->prepare("SELECT * FROM resources WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function create(array $data): bool {
        $stmt = $this->db()->prepare(
            "INSERT INTO resources (name, description, type, total_qty, price, image_url, status, hotel_id, restaurant_id)
             VALUES (:name, :description, :type, :total_qty, :price, :image_url, :status, :hotel_id, :restaurant_id)"
        );
        return $stmt->execute([
            'name'        => $data['name'],
            'description' => $data['description'],
            'type'        => $data['type'],
            'total_qty'   => (int)$data['total_qty'],
            'price'       => (float)($data['price'] ?? 0),
            'image_url'   => $data['image_url'] ?? '',
            'status'      => $data['status'] ?? 'Disponible',
            'hotel_id'    => $data['hotel_id'] ?? null,
            'restaurant_id' => $data['restaurant_id'] ?? null
        ]);
    }

    public function update(int $id, array $data): bool {
        $stmt = $this->db()->prepare(
            "UPDATE resources
             SET name = :name, description = :description, type = :type,
                 total_qty = :total_qty, price = :price, image_url = :image_url, status = :status, hotel_id = :hotel_id, restaurant_id = :restaurant_id
             WHERE id = :id"
        );
        return $stmt->execute([
            'name'        => $data['name'],
            'description' => $data['description'],
            'type'        => $data['type'],
            'total_qty'   => (int)$data['total_qty'],
            'price'       => (float)($data['price'] ?? 0),
            'image_url'   => $data['image_url'] ?? '',
            'status'      => $data['status'] ?? 'Disponible',
            'hotel_id'    => $data['hotel_id'] ?? null,
            'restaurant_id' => $data['restaurant_id'] ?? null,
            'id'          => $id,
        ]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db()->prepare("DELETE FROM resources WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function countAll(): int {
        return (int)$this->db()->query("SELECT COUNT(*) FROM resources")->fetchColumn();
    }

    
    public function totalStock(): int {
        return (int)$this->db()->query("SELECT COALESCE(SUM(total_qty), 0) FROM resources")->fetchColumn();
    }
}
