<?php
// Back Office : gestion des récompenses
class AdminRewardController
{
    private Reward $model;

    public function __construct()
    {
        requireBackOffice();
        $this->model = new Reward();
    }

    public function index(): void
    {
        $rewards = $this->model->all();
        render('back/rewards', compact('rewards'));
    }

    public function create(): void
    {
        $this->form([], [], 'store', 'Nouvelle récompense');
    }

    public function store(): void
    {
        requirePost();
        $d = $this->input();
        $errors = Reward::validate($d);
        if ($errors) {
            $this->form($d, $errors, 'store', 'Nouvelle récompense');
            return;
        }
        $this->model->create($d);
        flash('success', 'Récompense créée avec succès.');
        redirect('admin_reward');
    }

    public function edit(): void
    {
        $reward = $this->findOrRedirect((int) ($_GET['id'] ?? 0));
        $this->form($reward, [], 'update', 'Modifier la récompense');
    }

    public function update(): void
    {
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        $this->findOrRedirect($id);
        $d = $this->input();
        $errors = Reward::validate($d);
        if ($errors) {
            $this->form($d + ['id' => $id], $errors, 'update', 'Modifier la récompense');
            return;
        }
        $this->model->update($id, $d);
        flash('success', 'Récompense modifiée avec succès.');
        redirect('admin_reward');
    }

    public function delete(): void
    {
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        $this->findOrRedirect($id);
        if ((new Participation())->rewardUsed($id)) {
            flash('error', 'Cette récompense a déjà été échangée : elle ne peut pas être supprimée.');
            redirect('admin_reward');
        }
        $this->model->delete($id);
        flash('success', 'Récompense supprimée.');
        redirect('admin_reward');
    }

    private function form(array $reward, array $errors, string $do, string $title): void
    {
        $action = 'challenges.php?c=admin_reward&a=' . $do;
        render('back/reward_form', compact('reward', 'errors', 'action', 'title'));
    }

    private function findOrRedirect(int $id): array
    {
        $reward = $this->model->find($id);
        if (!$reward) {
            flash('error', 'Récompense introuvable.');
            redirect('admin_reward');
        }
        return $reward;
    }

    private function input(): array
    {
        return [
            'nom'           => trim((string) ($_POST['nom'] ?? '')),
            'description'   => trim((string) ($_POST['description'] ?? '')),
            'points_requis' => trim((string) ($_POST['points_requis'] ?? '')),
            'type'          => trim((string) ($_POST['type'] ?? '')),
        ];
    }
}
