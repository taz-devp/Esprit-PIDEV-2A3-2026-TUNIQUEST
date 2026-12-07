<?php
// Back Office : gestion des utilisateurs (admin)
class AdminUserController
{
    private User $userModel;

    public function __construct()
    {
        requireBackOffice();
        if (currentUser()['role'] !== 'admin') {
            flash('error', 'Accès réservé aux administrateurs.');
            redirect('admin_dashboard');
        }
        $this->userModel = new User();
    }

    public function index(): void
    {
        $users = $this->userModel->getAllUsers();
        render('back/users', compact('users'));
    }

    public function toggle(): void
    {
        requirePost();
        $targetId = (int) ($_POST['toggle_user_id'] ?? 0);
        $newStatus = (int) ($_POST['new_status'] ?? 0) === 1 ? 1 : 0;
        $adminId = (int) currentUser()['id'];

        if ($targetId <= 0 || !$this->userModel->findById($targetId)) {
            flash('error', 'Utilisateur introuvable.');
            redirect('admin_user');
        }
        if ($targetId === $adminId && $newStatus === 0) {
            flash('error', 'Vous ne pouvez pas désactiver votre propre compte.');
            redirect('admin_user');
        }

        $this->userModel->setActiveStatus($targetId, $newStatus);
        $this->userModel->addHistory(
            $adminId,
            'ADMIN_USER_STATUS',
            "Changement statut user #{$targetId} -> is_active={$newStatus}"
        );
        flash('success', 'Statut de l\'utilisateur mis à jour.');
        redirect('admin_user');
    }
}
