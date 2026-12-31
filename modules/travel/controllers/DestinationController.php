<?php
class DestinationController
{
    private Destination $model;

    public function __construct() { $this->model = new Destination(); }

    public function index(): void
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

        $coords = require dirname(__DIR__) . '/config/coordonnees.php';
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
        render('front/destinations', compact('destinations', 'data'));
    }

    public function show(): void
    {
        $destination = $this->model->getById((int) ($_GET['id'] ?? 0));
        if (!$destination) { http_response_code(404); exit('Destination introuvable.'); }
        $points = (new PointInteret())->getByDestination((int) $destination['id']);
        render('front/destination', compact('destination', 'points') + ['pageTitle' => $destination['nom']]);
    }
}
