<?php
// Back Office : gestion des défis touristiques
class AdminChallengeController
{
    private Challenge $model;

    public function __construct()
    {
        requireBackOffice();
        $this->model = new Challenge();
    }

    /** Tableau de bord du module */
    public function dashboard(): void
    {
        $stats = $this->model->stats();
        $stats['rewards'] = (new Reward())->count();
        $stats['pending'] = (new Participation())->pending();
        $challenges = $this->model->visibles();
        render('back/challenge_dashboard', compact('stats', 'challenges'));
    }

    public function index(): void
    {
        $challenges = $this->model->all();
        render('back/challenges', compact('challenges'));
    }

    public function create(): void
    {
        $this->form([], [], 'store', 'Nouveau défi');
    }

    public function store(): void
    {
        requirePost();
        $d = $this->input();
        $errors = Challenge::validate($d);
        if ($errors) {
            $this->form($d, $errors, 'store', 'Nouveau défi');
            return;
        }
        $this->model->create($d);
        flash('success', 'Défi créé avec succès.');
        redirect('admin_challenge');
    }

    public function edit(): void
    {
        $challenge = $this->findOrRedirect((int) ($_GET['id'] ?? 0));
        $this->form($challenge, [], 'update', 'Modifier le défi');
    }

    public function update(): void
    {
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        $this->findOrRedirect($id);
        $d = $this->input();
        $errors = Challenge::validate($d);
        if ($errors) {
            $this->form($d + ['id' => $id], $errors, 'update', 'Modifier le défi');
            return;
        }
        $this->model->update($id, $d);
        flash('success', 'Défi modifié avec succès.');
        redirect('admin_challenge');
    }

    public function delete(): void
    {
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        $this->findOrRedirect($id);
        if ((new Participation())->challengeUsed($id)) {
            flash('error', 'Ce défi a des participants : passez-le en « Inactif » au lieu de le supprimer.');
            redirect('admin_challenge');
        }
        $this->model->delete($id);
        flash('success', 'Défi supprimé.');
        redirect('admin_challenge');
    }

    private function form(array $challenge, array $errors, string $do, string $title): void
    {
        $action = 'challenges.php?c=admin_challenge&a=' . $do;
        render('back/challenge_form', compact('challenge', 'errors', 'action', 'title'));
    }

    private function findOrRedirect(int $id): array
    {
        $challenge = $this->model->find($id);
        if (!$challenge) {
            flash('error', 'Défi introuvable.');
            redirect('admin_challenge');
        }
        return $challenge;
    }

    private function input(): array
    {
        return [
            'titre'       => trim((string) ($_POST['titre'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'date_debut'  => trim((string) ($_POST['date_debut'] ?? '')),
            'date_fin'    => trim((string) ($_POST['date_fin'] ?? '')),
            'points'      => trim((string) ($_POST['points'] ?? '')),
            'statut'      => trim((string) ($_POST['statut'] ?? '')),
        ];
    }
}
