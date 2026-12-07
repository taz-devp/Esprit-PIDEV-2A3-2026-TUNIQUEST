<?php
// Front Office : Profil & Identité Pro, Sécurité & 2FA, Mon Historique
class AccountController
{
    private User $userModel;

    public function __construct()
    {
        requireLogin();
        $this->userModel = new User();
    }

    public function index(): void
    {
        $this->profile();
    }

    public function profile(): void
    {
        $userId = (int) currentUser()['id'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            if (isset($_POST['deactivate'])) {
                $this->userModel->addHistory($userId, 'DEACTIVATE', 'Désactivation du compte');
                $this->userModel->deactivateAccount($userId);
                session_destroy();
                session_start();
                flash('success', 'Votre compte a été désactivé.');
                redirect('event');
            }

            $nom = trim($_POST['nom'] ?? '');
            if (mb_strlen($nom) < 2) {
                flash('error', 'Le nom complet doit contenir au moins 2 caractères.');
                redirect('account', 'profile');
            }

            $this->userModel->updateProfileAndIdentity($userId, [
                'nom'       => $nom,
                'phone'     => trim($_POST['phone'] ?? ''),
                'job_title' => trim($_POST['job_title'] ?? ''),
                'company'   => trim($_POST['company'] ?? 'Yalla Dev'),
                'bio'       => trim($_POST['bio'] ?? ''),
            ]);
            $_SESSION['user']['nom'] = $nom;
            $this->userModel->addHistory($userId, 'UPDATE_PROFILE', 'Mise à jour profil et identité professionnelle');
            flash('success', 'Informations et identité professionnelle mises à jour.');
            redirect('account', 'profile');
        }

        $profileUser = $this->userModel->findById($userId) ?: currentUser();
        $logs = $this->userModel->getHistory($userId);
        render('front/profile', compact('profileUser', 'logs'));
    }

    public function security(): void
    {
        $userId = (int) currentUser()['id'];
        $profileUser = $this->userModel->findWithPassword($userId);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            if (isset($_POST['change_password'])) {
                $current = $_POST['current_password'] ?? '';
                $next = $_POST['new_password'] ?? '';
                if (!password_verify($current, $profileUser['mot_de_passe'] ?? '')) {
                    flash('error', 'Mot de passe actuel incorrect.');
                } elseif (strlen($next) < 6) {
                    flash('error', 'Le nouveau mot de passe doit contenir au moins 6 caractères.');
                } else {
                    $this->userModel->updatePassword($userId, $next);
                    $this->userModel->addHistory($userId, 'CHANGE_PASSWORD', 'Changement du mot de passe');
                    flash('success', 'Mot de passe modifié.');
                }
            } elseif (isset($_POST['toggle_2fa'])) {
                $enabled = (int) ($profileUser['two_fa_enabled'] ?? 0) === 1 ? 0 : 1;
                $this->userModel->toggleTwoFa($userId, $enabled);
                $this->userModel->addHistory($userId, 'TOGGLE_2FA', $enabled ? 'Activation 2FA' : 'Désactivation 2FA');
                flash('success', $enabled
                    ? 'Authentification à 2 facteurs activée.'
                    : 'Authentification à 2 facteurs désactivée.');
            }
            redirect('account', 'security');
        }

        render('front/security', compact('profileUser'));
    }

    public function history(): void
    {
        $userId = (int) currentUser()['id'];
        $logs = $this->userModel->getHistory($userId);
        render('front/history', compact('logs'));
    }
}
