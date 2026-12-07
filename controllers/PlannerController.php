<?php
// Front Office : Planification IA (itinéraires & préférences)
class PlannerController
{
    private Trip $tripModel;
    private Preference $prefModel;

    public function __construct()
    {
        $this->tripModel = new Trip();
        $this->prefModel = new Preference();
    }

    public function index(): void
    {
        $search = trim($_GET['q'] ?? '');
        $editId = (int) ($_GET['edit'] ?? 0);
        $editing = $editId > 0 ? ($this->tripModel->find($editId) ?: []) : [];
        if ($editId > 0 && !$editing) {
            flash('error', 'Itinéraire introuvable.');
            redirect('planner');
        }

        $trips = $this->tripModel->allWithPreference($search ?: null);
        $preferences = $this->prefModel->all();
        $errors = [];
        $dailyCost = Trip::DAILY_COST;

        render('front/planner', compact('trips', 'preferences', 'editing', 'errors', 'search', 'dailyCost'));
    }

    public function store(): void
    {
        requirePost();
        $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        if ($id !== null && !$this->tripModel->find($id)) {
            flash('error', 'Itinéraire introuvable.');
            redirect('planner');
        }

        $d = $this->tripInput();
        $pref = $this->prefModel->find((int) $d['preference_id']) ?: null;
        $errors = Trip::validate($d, $pref);

        if ($errors) {
            $editing = $d + ($id ? ['id' => $id] : []);
            $trips = $this->tripModel->allWithPreference();
            $preferences = $this->prefModel->all();
            $search = '';
            $dailyCost = Trip::DAILY_COST;
            render('front/planner', compact('trips', 'preferences', 'editing', 'errors', 'search', 'dailyCost'));
            return;
        }

        if ($id) {
            $this->tripModel->update($id, $d);
            flash('success', 'Itinéraire mis à jour.');
        } else {
            $this->tripModel->create($d);
            flash('success', 'Itinéraire sauvegardé.');
        }
        redirect('planner');
    }

    public function delete(): void
    {
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0 && $this->tripModel->find($id)) {
            $this->tripModel->delete($id);
            flash('success', 'Itinéraire supprimé.');
        } else {
            flash('error', 'Itinéraire introuvable.');
        }
        redirect('planner');
    }

    public function preferences(): void
    {
        $editId = (int) ($_GET['edit'] ?? 0);
        $editing = $editId > 0 ? ($this->prefModel->find($editId) ?: []) : [];
        if ($editId > 0 && !$editing) {
            flash('error', 'Profil de préférence introuvable.');
            redirect('planner', 'preferences');
        }

        $preferences = $this->prefModel->all();
        $errors = [];
        render('front/planner_prefs', compact('preferences', 'editing', 'errors'));
    }

    public function storepref(): void
    {
        requirePost();
        $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
        if ($id !== null && !$this->prefModel->find($id)) {
            flash('error', 'Profil de préférence introuvable.');
            redirect('planner', 'preferences');
        }

        $d = $this->prefInput();
        $errors = Preference::validate($d);

        if ($errors) {
            $editing = $d + ($id ? ['id' => $id] : []);
            $preferences = $this->prefModel->all();
            render('front/planner_prefs', compact('preferences', 'editing', 'errors'));
            return;
        }

        if ($id) {
            $this->prefModel->update($id, $d);
            flash('success', 'Profil de préférence mis à jour.');
        } else {
            $this->prefModel->create($d);
            flash('success', 'Profil de préférence créé.');
        }
        redirect('planner', 'preferences');
    }

    public function deletepref(): void
    {
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0 && $this->prefModel->find($id)) {
            $this->prefModel->delete($id);
            flash('success', 'Profil de préférence supprimé.');
        } else {
            flash('error', 'Profil de préférence introuvable.');
        }
        redirect('planner', 'preferences');
    }

    private function tripInput(): array
    {
        return [
            'preference_id' => trim($_POST['preference_id'] ?? ''),
            'title'         => trim($_POST['title'] ?? ''),
            'duration'      => trim($_POST['duration'] ?? ''),
            'region'        => trim($_POST['region'] ?? ''),
            'stops'         => trim($_POST['stops'] ?? ''),
        ];
    }

    private function prefInput(): array
    {
        return [
            'label'          => trim($_POST['label'] ?? ''),
            'default_budget' => str_replace(',', '.', trim($_POST['default_budget'] ?? '')),
            'interests'      => trim($_POST['interests'] ?? ''),
            'language'       => trim($_POST['language'] ?? 'fr'),
        ];
    }
}
