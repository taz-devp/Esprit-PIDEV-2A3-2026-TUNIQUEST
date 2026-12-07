<?php
require_once __DIR__ . '/../config/Database.php';

class PointInteret {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    // READ + JOINTURE : points d'intérêt avec le nom de leur destination
    public function getAllWithDestination(): array {
        $sql = "SELECT p.*, d.nom AS destination_nom, d.pays AS destination_pays
                FROM point_interet p
                INNER JOIN destination d ON p.id_destination = d.id
                ORDER BY d.nom, p.nom";
        return $this->db->query($sql)->fetchAll();
    }

    // FRONT : points d'intérêt d'une destination
    public function getByDestination(int $idDestination): array {
        $stmt = $this->db->prepare(
            "SELECT * FROM point_interet WHERE id_destination = ? ORDER BY nom"
        );
        $stmt->execute([$idDestination]);
        return $stmt->fetchAll();
    }

    // READ : un point d'intérêt
    public function getById(int $id) {
        $stmt = $this->db->prepare("SELECT * FROM point_interet WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    // CREATE
    public function add(array $d): bool {
        $stmt = $this->db->prepare(
            "INSERT INTO point_interet (nom, type, description, adresse, prix_entree, id_destination)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        return $stmt->execute([
            $d['nom'], $d['type'], $d['description'],
            $d['adresse'], $d['prix_entree'], $d['id_destination']
        ]);
    }

    // UPDATE
    public function update(int $id, array $d): bool {
        $stmt = $this->db->prepare(
            "UPDATE point_interet
             SET nom = ?, type = ?, description = ?, adresse = ?, prix_entree = ?, id_destination = ?
             WHERE id = ?"
        );
        return $stmt->execute([
            $d['nom'], $d['type'], $d['description'],
            $d['adresse'], $d['prix_entree'], $d['id_destination'], $id
        ]);
    }

    // DELETE
    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM point_interet WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // RÈGLE MÉTIER : pas deux points d'intérêt de même nom dans la même destination
    public function exists(string $nom, int $idDestination, ?int $excludeId = null): bool {
        $sql = "SELECT COUNT(*) FROM point_interet WHERE nom = ? AND id_destination = ?";
        $params = [$nom, $idDestination];
        if ($excludeId) {
            $sql .= " AND id <> ?";
            $params[] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }
}