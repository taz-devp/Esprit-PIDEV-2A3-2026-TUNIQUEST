<?php
// Front Office : itinéraires (liste + carnet de voyage) et profils de préférence (quiz + favoris).
// La création, la modification et la suppression se font uniquement dans le Back Office
// (AdminPlannerController / AdminPreferenceController, protégés par requireBackOffice()).
class PlannerController
{
    private Trip $tripModel;
    private Preference $prefModel;

    public function __construct()
    {
        $this->tripModel = new Trip();
        $this->prefModel = new Preference();
    }

    /** Itinéraires seulement ; les profils ont leur propre page (preferences) */
    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $prefId = (int) ($_GET['pref'] ?? 0);
        $trips = $this->unique($this->tripModel->allWithPreference($search ?: null, $prefId ?: null), 'title');
        $preferences = $this->unique($this->prefModel->all(), 'label');
        $dailyCost = Trip::DAILY_COST;
        render('front/planner', compact('trips', 'preferences', 'search', 'prefId', 'dailyCost'));
    }

    /** Carnet de voyage : programme jour par jour, budget du groupe, calendrier, impression */
    public function show(): void
    {
        $trip = $this->tripModel->find((int) ($_GET['id'] ?? 0));
        if (!$trip) {
            flash('error', 'Itinéraire introuvable.');
            redirect('planner');
        }
        $days = Trip::days($trip['stops']);
        $places = $this->placesIn($trip['stops']);
        $others = array_slice(array_filter(
            $this->tripModel->allWithPreference(null, (int) $trip['preference_id']),
            static fn(array $t): bool => (int) $t['id'] !== (int) $trip['id']
        ), 0, 3);
        $dailyCost = Trip::DAILY_COST;
        render('front/planner_show', compact('trip', 'days', 'places', 'others', 'dailyCost'));
    }

    /** Le même titre n'apparaît qu'une fois sur le site */
    private function unique(array $rows, string $column): array
    {
        $seen = [];
        return array_values(array_filter($rows, static function (array $r) use (&$seen, $column): bool {
            $key = mb_strtolower(trim((string) $r[$column]));
            if (isset($seen[$key])) {
                return false;
            }
            return $seen[$key] = true;
        }));
    }

    /** Destinations du site citées dans les étapes */
    private function placesIn(string $stops): array
    {
        return array_values(array_filter(
            (new Destination())->getAll(),
            static fn(array $d): bool => $d['nom'] !== '' && mb_stripos($stops, $d['nom']) !== false
        ));
    }

    public function preferences(): void
    {
        $search = trim($_GET['q'] ?? '');
        $preferences = $this->unique($this->prefModel->all($search ?: null), 'label');

        $user = currentUser();
        $favoriteIds = $user ? $this->prefModel->favoriteIds((int) $user['id']) : [];
        $favoriteStats = $this->prefModel->favoriteStats();

        render('front/planner_prefs', compact('preferences', 'search', 'favoriteIds', 'favoriteStats'));
    }

    /** Clic sur le cœur d'un profil (utilisateur connecté, POST) */
    public function favorite(): void
    {
        requireLogin();
        requirePost();
        $prefId = (int) ($_POST['preference_id'] ?? 0);
        if ($this->prefModel->find($prefId)) {
            $this->prefModel->toggleFavorite((int) currentUser()['id'], $prefId);
        }
        $q = trim($_POST['q'] ?? '');
        $query = http_build_query(['c' => 'planner', 'a' => 'preferences'] + ($q !== '' ? ['q' => $q] : []));
        header("Location: planner.php?$query#pref-$prefId");
        exit;
    }
}
