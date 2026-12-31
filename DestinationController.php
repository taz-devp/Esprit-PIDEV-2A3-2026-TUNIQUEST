<?php

require_once __DIR__ . '/../models/Destination.php';
require_once __DIR__ . '/../models/PointInteret.php';
require_once __DIR__ . '/../config/Flash.php';

class DestinationController
{
    private Destination $model;

    public function __construct()
    {
        $this->model = new Destination();
    }

    public function index()
    {
        $recherche = trim($_GET['q'] ?? '');
        $destinations = $this->model->getAllWithPointsCount();

        if (!is_array($destinations)) {
            $destinations = [];
        }

        if ($recherche !== '') {
            $destinations = array_filter($destinations, function ($destination) use ($recherche) {
                $nom = $destination['nom'] ?? '';
                $pays = $destination['pays'] ?? '';

                return mb_stripos($nom, $recherche) !== false
                    || mb_stripos($pays, $recherche) !== false;
            });
        }

        require __DIR__ . '/../views/back/destination/index.php';
    }

    public function add()
    {
        $errors = [];
        $old = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $_POST;
            $errors = $this->validate($_POST);

            if (empty($errors)) {
                $data = $this->clean($_POST);
                $this->model->add($data);
                Flash::set('success', "Destination « " . $data['nom'] . " » ajoutée avec succès.");
                header("Location: index.php?action=admin_destinations");
                exit;
            }
        }

        require __DIR__ . '/../views/back/destination/add.php';
    }

    public function edit(int $id)
    {
        $destination = $this->model->getById($id);

        if (!$destination) {
            die("Destination introuvable.");
        }

        $errors = [];
        $old = $destination;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $_POST;
            $errors = $this->validate($_POST, $id);

            if (empty($errors)) {
                $data = $this->clean($_POST);
                $this->model->update($id, $data);
                Flash::set('success', "Destination « " . $data['nom'] . " » modifiée avec succès.");
                header("Location: index.php?action=admin_destinations");
                exit;
            }
        }

        require __DIR__ . '/../views/back/destination/edit.php';
    }

    public function delete(int $id)
    {
        $nb = $this->model->countPoints($id);

        if ($nb > 0) {
            Flash::set('error', "Impossible de supprimer : cette destination contient $nb point(s) d'intérêt. Supprimez-les d'abord.");
        } else {
            $this->model->delete($id);
            Flash::set('success', "Destination supprimée avec succès.");
        }

        header("Location: index.php?action=admin_destinations");
        exit;
    }

    public function front()
    {
        $destinations = $this->model->getAllWithPointsCount();

        // Types de points et total des entrées par destination (filtres, comparateur)
        $infos = [];
        foreach ((new PointInteret())->getAllWithDestination() as $p) {
            $i = $p['id_destination'];
            $infos[$i] ??= ['types' => [], 'total' => 0, 'gratuits' => 0];
            $infos[$i]['types'][$p['type']] = $p['type'];
            $infos[$i]['total'] += (float) $p['prix_entree'];
            $infos[$i]['gratuits'] += $p['prix_entree'] > 0 ? 0 : 1;
        }

        $coords = require __DIR__ . '/../config/coordonnees.php';
        $data = [];
        foreach ($destinations as $d) {
            $c = $coords[mb_strtolower(trim($d['nom']))] ?? null;
            $x = $infos[$d['id']] ?? ['types' => [], 'total' => 0, 'gratuits' => 0];
            $data[] = [
                'id' => (int) $d['id'], 'nom' => $d['nom'], 'pays' => $d['pays'],
                'prix' => (float) $d['prix_moyen'], 'points' => (int) $d['nb_points'],
                'types' => array_values($x['types']), 'total' => $x['total'],
                'gratuits' => $x['gratuits'], 'gps' => $c,
            ];
        }
        require __DIR__ . '/../views/front/destination/index.php';
    }

    public function detail(int $id)
    {
        $destination = $this->model->getById($id);

        if (!$destination) {
            http_response_code(404);
            die("Destination introuvable.");
        }

        $pointModel = new PointInteret();
        $points = $pointModel->getByDestination($id);

        require __DIR__ . '/../views/front/destination/detail.php';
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