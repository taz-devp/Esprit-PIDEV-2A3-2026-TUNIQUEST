<?php
class AdminDestinationController
{
    private Destination $model;

    public function __construct()
    {
        requireAdmin();
        $this->model = new Destination();
    }

    public function index(): void
    {
        $search = trim($_GET['q'] ?? '');
        $destinations = $this->model->getAllWithPointsCount();
        if ($search !== '') {
            $destinations = array_filter($destinations, fn($d) =>
                mb_stripos($d['nom'], $search) !== false || mb_stripos($d['pays'], $search) !== false);
        }
        render('back/destinations', compact('destinations', 'search'));
    }

    public function add(): void { $this->save(null); }

    public function edit(): void { $this->save((int) ($_GET['id'] ?? 0)); }

    private function save(?int $id): void
    {
        $old = [];
        if ($id !== null && !($old = $this->model->getById($id))) {
            flash('error', 'Destination introuvable.');
            redirect('admin_destination');
        }
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            requirePost();
            $old = $_POST;
            $errors = $this->validate($_POST, $id);
            if (!$errors) {
                $data = $this->clean($_POST);
                $id === null ? $this->model->add($data) : $this->model->update($id, $data);
                flash('success', 'Destination enregistrée.');
                redirect('admin_destination');
            }
        }
        render('back/destination_form', compact('old', 'errors', 'id'));
    }

    public function delete(): void
    {
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        if (($nb = $this->model->countPoints($id)) > 0) {
            flash('error', "Impossible de supprimer : $nb point(s) d’intérêt sont liés à cette destination.");
        } else {
            $this->model->delete($id);
            flash('success', 'Destination supprimée.');
        }
        redirect('admin_destination');
    }

    private function clean(array $data): array
    {
        return [
            'nom' => trim($data['nom']),
            'pays' => trim($data['pays']),
            'description' => trim($data['description']),
            'prix_moyen' => (float) $data['prix_moyen'],
            'image' => trim($data['image'] ?? '')
        ];
    }

    private function validate(array $data, ?int $id = null): array
    {
        $e = [];
        $nom = trim($data['nom'] ?? '');
        $pays = trim($data['pays'] ?? '');
        $desc = trim($data['description'] ?? '');
        $prix = $data['prix_moyen'] ?? '';

        if (mb_strlen($nom) < 3) {
            $e['nom'] = "Le nom doit contenir au moins 3 caractères.";
        } elseif (!preg_match("/^[\p{L} '\-]+$/u", $nom)) {
            $e['nom'] = "Le nom ne doit contenir que des lettres.";
        }

        if ($pays === '') {
            $e['pays'] = "Le pays est obligatoire.";
        }

        if (mb_strlen($desc) < 10) {
            $e['description'] = "La description doit contenir au moins 10 caractères.";
        }

        if (!is_numeric($prix) || $prix <= 0) {
            $e['prix_moyen'] = "Le prix doit être un nombre positif.";
        }

        if (!isset($e['nom']) && !isset($e['pays']) && $this->model->exists($nom, $pays, $id)) {
            $e['nom'] = "Cette destination existe déjà pour ce pays.";
        }

        return $e;
    }
}
