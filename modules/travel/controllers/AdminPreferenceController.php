<?php
// Back Office : gestion des profils de préférences IA
class AdminPreferenceController
{
    private Preference $model;

    public function __construct()
    {
        requireAdmin();
        $this->model = new Preference();
    }

    public function index(): void
    {
        $search = trim($_GET['q'] ?? '');
        $preferences = $this->model->all($search ?: null);
        $favoriteStats = $this->model->favoriteStats();
        render('back/preferences', compact('preferences', 'search', 'favoriteStats'));
    }

    public function create(): void
    {
        $this->form([], [], 'planner.php?c=admin_preference&a=store', 'Nouveau profil de préférence');
    }

    public function store(): void
    {
        requirePost();
        $d = $this->input();
        $errors = Preference::validate($d) + $this->duplicate($d);
        if ($errors) {
            $this->form($d, $errors, 'planner.php?c=admin_preference&a=store', 'Nouveau profil de préférence');
            return;
        }
        $this->model->create($d);
        flash('success', 'Profil de préférence créé.');
        redirect('admin_preference');
    }

    public function edit(): void
    {
        $preference = $this->findOrRedirect((int) ($_GET['id'] ?? 0));
        $this->form($preference, [], 'planner.php?c=admin_preference&a=update', 'Modifier le profil de préférence');
    }

    public function update(): void
    {
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        $this->findOrRedirect($id);
        $d = $this->input();
        $errors = Preference::validate($d) + $this->duplicate($d, $id);
        if ($errors) {
            $this->form($d + ['id' => $id], $errors, 'planner.php?c=admin_preference&a=update', 'Modifier le profil de préférence');
            return;
        }
        $this->model->update($id, $d);
        flash('success', 'Profil de préférence modifié.');
        redirect('admin_preference');
    }

    public function delete(): void
    {
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        $this->findOrRedirect($id);
        $this->model->delete($id);
        flash('success', 'Profil de préférence supprimé.');
        redirect('admin_preference');
    }

    private function form(array $preference, array $errors, string $action, string $title): void
    {
        render('back/preference_form', compact('preference', 'errors', 'action', 'title'));
    }

    private function duplicate(array $d, int $id = 0): array
    {
        return $this->model->exists($d['label'], $id) ? ['label' => 'Un profil porte déjà ce nom.'] : [];
    }

    private function findOrRedirect(int $id): array
    {
        $preference = $this->model->find($id);
        if (!$preference) {
            flash('error', 'Profil de préférence introuvable.');
            redirect('admin_preference');
        }
        return $preference;
    }

    private function input(): array
    {
        return [
            'label'          => trim($_POST['label'] ?? ''),
            'default_budget' => str_replace(',', '.', trim($_POST['default_budget'] ?? '')),
            'interests'      => trim($_POST['interests'] ?? ''),
            'language'       => trim($_POST['language'] ?? 'fr'),
        ];
    }
}
