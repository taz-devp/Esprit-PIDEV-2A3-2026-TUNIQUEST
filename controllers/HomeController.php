<?php
class HomeController extends Controller {
    protected string $page = 'home';
    protected string $title = 'TuniQuest | Voyager en Tunisie selon vos envies';

    public function index(): void {
        $trips = (new Trip())->allWithPreference();
        $this->render('home', [
            'trips'        => array_slice($trips, 0, 6),
            'tripTotal'    => count($trips),
            'preferences'  => array_values(array_filter((new Preference())->all(), static fn(array $p): bool => (int)$p['trip_count'] > 0)),
            'destinations' => (new Destination())->getAllWithPointsCount(),
        ]);
    }
}
