<?php
/**
 * controllers/ExperienceController.php
 *
 * *** STAND-IN DE TEST UNIQUEMENT ***
 * La table `experiences` appartient au module "Marketplace" d'un autre membre.
 * Ce contrôleur ne sert qu'à afficher une liste d'expériences pour pouvoir tester les reviews.
 * Au moment de l'intégration : NE PAS copier ce fichier.
 */
require_once __DIR__ . '/../config/database.php';

class ExperienceController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAllWithRating(): array
    {
        $stmt = $this->db->query(
            'SELECT e.id_experience, e.localisation, e.prix,
                    (SELECT AVG(r.rating) FROM reviews r
                      WHERE r.experience_id = e.id_experience AND r.status = \'visible\') AS average,
                    (SELECT COUNT(*) FROM reviews r
                      WHERE r.experience_id = e.id_experience AND r.status = \'visible\') AS total
             FROM experiences e
             ORDER BY e.id_experience ASC'
        );
        return $stmt->fetchAll();
    }
}
