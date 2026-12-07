<?php
require_once __DIR__ . '/../config/Database.php';

class Destination {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    // READ : toutes les destinations
    public function getAll(): array {
        return $this->db->query("SELECT * FROM destination ORDER BY nom")->fetchAll();
    }

    // READ : une destination
    public function getById(int $id) {
        $stmt = $this->db->prepare("SELECT * FROM destination WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    // CREATE
    public function add(array $d): bool {
        $stmt = $this->db->prepare(
            "INSERT INTO destination (nom, pays, description, prix_moyen, image)
             VALUES (?, ?, ?, ?, ?)"
        );
        return $stmt->execute([
            $d['nom'], $d['pays'], $d['description'], $d['prix_moyen'], $d['image']
        ]);
    }

    // UPDATE
    public function update(int $id, array $d): bool {
        $stmt = $this->db->prepare(
            "UPDATE destination
             SET nom = ?, pays = ?, description = ?, prix_moyen = ?, image = ?
             WHERE id = ?"
        );
        return $stmt->execute([
            $d['nom'], $d['pays'], $d['description'], $d['prix_moyen'], $d['image'], $id
        ]);
    }

    // DELETE
    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM destination WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // RÈGLE MÉTIER : pas de doublon nom + pays
    public function exists(string $nom, string $pays, ?int $excludeId = null): bool {
        $sql = "SELECT COUNT(*) FROM destination WHERE nom = ? AND pays = ?";
        $params = [$nom, $pays];
        if ($excludeId) {
            $sql .= " AND id <> ?";
            $params[] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }

    // JOINTURE : destinations avec le nombre de points d'intérêt
    public function getAllWithPointsCount(): array {
        $sql = "SELECT d.*, COUNT(p.id) AS nb_points
                FROM destination d
                LEFT JOIN point_interet p ON p.id_destination = d.id
                GROUP BY d.id
                ORDER BY d.nom";
        return $this->db->query($sql)->fetchAll();
    }

    // Nombre de points d'intérêt d'une destination (utile pour la règle de suppression)
    public function countPoints(int $id): int {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM point_interet WHERE id_destination = ?");
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
    }
}