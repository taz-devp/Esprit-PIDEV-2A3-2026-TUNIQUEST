<?php
// Back Office : gestion Planification IA (itinéraires + statistiques)
class AdminPlannerController
{
    private Trip $tripModel;
    private Preference $prefModel;

    public function __construct()
    {
        requireBackOffice();
        $this->tripModel = new Trip();
        $this->prefModel = new Preference();
    }

    public function index(): void
    {
        $search = trim($_GET['q'] ?? '');
        $trips = $this->tripModel->allWithPreference($search ?: null);
        $stats = $this->tripModel->stats();
        $dailyCost = Trip::DAILY_COST;

        render('back/planner', compact('trips', 'stats', 'search', 'dailyCost'));
    }

    public function create(): void
    {
        $this->form([], [], 'index.php?c=admin_planner&a=store', 'Nouvel itinéraire');
    }

    public function store(): void
    {
        requirePost();
        $d = $this->input();
        $pref = $this->prefModel->find((int) $d['preference_id']) ?: null;
        $errors = Trip::validate($d, $pref);
        if ($errors) {
            $this->form($d, $errors, 'index.php?c=admin_planner&a=store', 'Nouvel itinéraire');
            return;
        }
        $this->tripModel->create($d);
        flash('success', 'Itinéraire créé.');
        redirect('admin_planner');
    }

    public function edit(): void
    {
        $trip = $this->findOrRedirect((int) ($_GET['id'] ?? 0));
        $this->form($trip, [], 'index.php?c=admin_planner&a=update', 'Modifier l\'itinéraire');
    }

    public function update(): void
    {
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        $this->findOrRedirect($id);
        $d = $this->input();
        $pref = $this->prefModel->find((int) $d['preference_id']) ?: null;
        $errors = Trip::validate($d, $pref);
        if ($errors) {
            $this->form($d + ['id' => $id], $errors, 'index.php?c=admin_planner&a=update', 'Modifier l\'itinéraire');
            return;
        }
        $this->tripModel->update($id, $d);
        flash('success', 'Itinéraire modifié.');
        redirect('admin_planner');
    }

    public function delete(): void
    {
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        $this->findOrRedirect($id);
        $this->tripModel->delete($id);
        flash('success', 'Itinéraire supprimé.');
        redirect('admin_planner');
    }

    private function form(array $trip, array $errors, string $action, string $title): void
    {
        $preferences = $this->prefModel->all();
        $dailyCost = Trip::DAILY_COST;
        render('back/planner_form', compact('trip', 'preferences', 'errors', 'action', 'title', 'dailyCost'));
    }

    private function findOrRedirect(int $id): array
    {
        $trip = $this->tripModel->find($id);
        if (!$trip) {
            flash('error', 'Itinéraire introuvable.');
            redirect('admin_planner');
        }
        return $trip;
    }

    private function input(): array
    {
        return [
            'preference_id' => trim($_POST['preference_id'] ?? ''),
            'title'         => trim($_POST['title'] ?? ''),
            'duration'      => trim($_POST['duration'] ?? ''),
            'region'        => trim($_POST['region'] ?? ''),
            'stops'         => trim($_POST['stops'] ?? ''),
        ];
    }
}
