<?php

require_once __DIR__ . '/../config/Database.php';

class DashboardController
{
    public function index()
    {
        $pdo = Database::getConnection();

        // --- Totaux ---
        $destinationsTotal = (int) $pdo->query("SELECT COUNT(*) FROM destination")->fetchColumn();
        $pointsTotal       = (int) $pdo->query("SELECT COUNT(*) FROM point_interet")->fetchColumn();
        $utilisateursTotal = (int) $pdo->query("SELECT COUNT(*) FROM utilisateur")->fetchColumn();

        // --- Moyennes de prix ---
        $prixMoyenDestinations = (float) $pdo->query("SELECT COALESCE(AVG(prix_moyen), 0) FROM destination")->fetchColumn();
        $prixMoyenEntree       = (float) $pdo->query("SELECT COALESCE(AVG(prix_entree), 0) FROM point_interet")->fetchColumn();

        // --- Points d'intérêt par destination (graphique) ---
        $pointsParDestination = $pdo->query(
            "SELECT d.nom, COUNT(p.id) AS total
             FROM destination d
             LEFT JOIN point_interet p ON p.id_destination = d.id
             GROUP BY d.id, d.nom
             ORDER BY total DESC, d.nom
             LIMIT 8"
        )->fetchAll();

        // --- Points d'intérêt par type (graphique) ---
        $pointsParType = $pdo->query(
            "SELECT COALESCE(NULLIF(TRIM(type), ''), 'Non défini') AS type, COUNT(*) AS total
             FROM point_interet
             GROUP BY 1
             ORDER BY total DESC"
        )->fetchAll();

        // --- Utilisateurs par rôle ---
        $utilisateursParRole = $pdo->query(
            "SELECT role, COUNT(*) AS total FROM utilisateur GROUP BY role ORDER BY total DESC"
        )->fetchAll();

        // --- Destinations sans aucun point d'intérêt ---
        $destinationsSansPoint = (int) $pdo->query(
            "SELECT COUNT(*) FROM destination d
             WHERE NOT EXISTS (SELECT 1 FROM point_interet p WHERE p.id_destination = d.id)"
        )->fetchColumn();

        // --- 5 derniers points d'intérêt ajoutés ---
        $derniersPoints = $pdo->query(
            "SELECT p.id, p.nom, p.type, p.prix_entree, d.nom AS destination_nom
             FROM point_interet p
             INNER JOIN destination d ON p.id_destination = d.id
             ORDER BY p.id DESC
             LIMIT 5"
        )->fetchAll();

        require __DIR__ . '/../views/back/dashboard/index.php';
    }
}
