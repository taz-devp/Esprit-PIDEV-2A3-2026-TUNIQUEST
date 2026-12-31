<?php
require_once __DIR__ . '/../models/PointInteret.php';
require_once __DIR__ . '/../models/Destination.php';
require_once __DIR__ . '/../config/Flash.php';

class PointInteretController {
    private PointInteret $model;
    private Destination $destinationModel;

    // Liste fermée des types autorisés (règle métier)
    private array $types = ['Musée', 'Plage', 'Monument', 'Restaurant', 'Nature', 'Autre'];

    public function __construct() {
        $this->model = new PointInteret();
        $this->destinationModel = new Destination();
    }

    // BACK : liste
    public function index() {
        $points = $this->model->getAllWithDestination();
        require __DIR__ . '/../views/back/point/index.php';
    }

    // BACK : ajout
    public function add() {
        $errors = [];
        $old = [];
        $destinations = $this->destinationModel->getAll();   // pour la liste déroulante
        $types = $this->types;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $_POST;
            $errors = $this->validate($_POST);

            if (empty($errors)) {
                $data = $this->clean($_POST);
                $this->model->add($data);
                Flash::set('success', "Point d'intérêt « " . $data['nom'] . " » ajouté avec succès.");
                header("Location: index.php?action=admin_points");
                exit;
            }
        }
        require __DIR__ . '/../views/back/point/add.php';
    }

    // BACK : modification
    public function edit(int $id) {
        $point = $this->model->getById($id);
        if (!$point) {
            die("Point d'intérêt introuvable.");
        }

        $errors = [];
        $old = $point;
        $destinations = $this->destinationModel->getAll();
        $types = $this->types;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $_POST;
            $errors = $this->validate($_POST, $id);

            if (empty($errors)) {
                $data = $this->clean($_POST);
                $this->model->update($id, $data);
                Flash::set('success', "Point d'intérêt « " . $data['nom'] . " » modifié avec succès.");
                header("Location: index.php?action=admin_points");
                exit;
            }
        }
        require __DIR__ . '/../views/back/point/edit.php';
    }

    // BACK : suppression
    public function delete(int $id) {
        $this->model->delete($id);
        Flash::set('success', "Point d'intérêt supprimé avec succès.");
        header("Location: index.php?action=admin_points");
        exit;
    }

    private function clean(array $data): array {
        return [
            'nom'            => trim($data['nom']),
            'type'           => $data['type'],
            'description'    => trim($data['description'] ?? ''),
            'adresse'        => trim($data['adresse'] ?? ''),
            'prix_entree'    => (float) $data['prix_entree'],
            'id_destination' => (int) $data['id_destination']
        ];
    }

    // VALIDATION PHP + RÈGLES MÉTIERS
    private function validate(array $data, ?int $id = null): array {
        $e = [];
        $nom  = trim($data['nom'] ?? '');
        $type = $data['type'] ?? '';
        $prix = $data['prix_entree'] ?? '';
        $idDest = (int) ($data['id_destination'] ?? 0);

        if (mb_strlen($nom) < 3) {
            $e['nom'] = "Le nom doit contenir au moins 3 caractères.";
        }

        if (!in_array($type, $this->types, true)) {
            $e['type'] = "Veuillez choisir un type valide.";
        }

        if (!is_numeric($prix) || $prix < 0) {
            $e['prix_entree'] = "Le prix doit être un nombre positif ou nul (0 = gratuit).";
        }

        // La destination choisie doit réellement exister (jointure)
        if ($idDest <= 0 || !$this->destinationModel->getById($idDest)) {
            $e['id_destination'] = "Veuillez choisir une destination valide.";
        }

        // Règle métier : pas de doublon dans une même destination
        if (!isset($e['nom']) && !isset($e['id_destination'])
            && $this->model->exists($nom, $idDest, $id)) {
            $e['nom'] = "Ce point d'intérêt existe déjà dans cette destination.";
        }

        return $e;
    }
}