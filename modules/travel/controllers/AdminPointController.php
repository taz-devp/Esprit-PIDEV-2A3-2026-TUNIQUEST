<?php
class AdminPointController
{
    private PointInteret $model;
    private Destination $destinationModel;
    private array $types = ['Musée', 'Plage', 'Monument', 'Restaurant', 'Nature', 'Autre'];

    public function __construct()
    {
        requireAdmin();
        $this->model = new PointInteret();
        $this->destinationModel = new Destination();
    }

    public function index(): void
    {
        $points = $this->model->getAllWithDestination();
        render('back/points', compact('points'));
    }

    public function add(): void { $this->save(null); }

    public function edit(): void { $this->save((int) ($_GET['id'] ?? 0)); }

    private function save(?int $id): void
    {
        $old = [];
        if ($id !== null && !($old = $this->model->getById($id))) {
            flash('error', 'Point d’intérêt introuvable.');
            redirect('admin_point');
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            requirePost();
            $old = $_POST;
            $errors = $this->validate($_POST, $id);
            if (!$errors) {
                $data = $this->clean($_POST);
                $id === null ? $this->model->add($data) : $this->model->update($id, $data);
                flash('success', 'Point d’intérêt enregistré.');
                redirect('admin_point');
            }
        }
        $destinations = $this->destinationModel->getAll();
        $types = $this->types;
        render('back/point_form', compact('old', 'errors', 'id', 'destinations', 'types'));
    }

    public function delete(): void
    {
        requirePost();
        $this->model->delete((int) ($_POST['id'] ?? 0));
        flash('success', 'Point d’intérêt supprimé.');
        redirect('admin_point');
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
