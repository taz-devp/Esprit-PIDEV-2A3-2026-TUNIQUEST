<?php
class AuthController
{
    public function login(): void
    {
        $errors = [];
        $email = '';
        $userModel = new User();
        $pending2fa = $_SESSION['pending_2fa_user'] ?? null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();

            if (isset($_POST['cancel_2fa'])) {
                unset($_SESSION['pending_2fa_user'], $_SESSION['demo_2fa_code']);
                redirect('auth', 'login');
            }

            if (isset($_POST['verify_2fa']) && $pending2fa) {
                $user = $userModel->findById((int) $pending2fa);
                $code = trim($_POST['code'] ?? '');
                if ($user && $code !== '' && hash_equals((string) ($user['two_fa_code'] ?? ''), $code)) {
                    $userModel->setTwoFaCode((int) $user['id'], null);
                    unset($_SESSION['pending_2fa_user'], $_SESSION['demo_2fa_code']);
                    $this->completeLogin($user, $userModel, 'LOGIN_2FA', 'Connexion validée via 2FA');
                }
                $errors['global'] = 'Code 2FA invalide.';
            } else {
                $email = trim($_POST['email'] ?? '');
                $password = $_POST['password'] ?? '';
                $user = $userModel->findByEmail($email);

                if (!$user || !password_verify($password, $user['mot_de_passe'])) {
                    $errors['global'] = 'Email ou mot de passe incorrect.';
                } elseif ((int) ($user['is_active'] ?? 1) === 0) {
                    $errors['global'] = 'Ce compte est désactivé.';
                } elseif ((int) ($user['two_fa_enabled'] ?? 0) === 1) {
                    $code = (string) random_int(100000, 999999);
                    $userModel->setTwoFaCode((int) $user['id'], $code);
                    $_SESSION['pending_2fa_user'] = (int) $user['id'];
                    $_SESSION['demo_2fa_code'] = $code;
                    $pending2fa = (int) $user['id'];
                } else {
                    $this->completeLogin($user, $userModel, 'LOGIN', 'Connexion réussie');
                }
            }
        }

        $demoCode = $_SESSION['demo_2fa_code'] ?? null;
        render('auth/login', compact('errors', 'email', 'pending2fa', 'demoCode'));
    }

    public function register(): void
    {
        $errors = [];
        $data = ['nom' => '', 'email' => ''];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $data['nom'] = trim($_POST['nom'] ?? '');
            $data['email'] = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $userModel = new User();

            if (mb_strlen($data['nom']) < 2) {
                $errors['nom'] = 'Le nom doit contenir au moins 2 caractères.';
            }
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Email invalide.';
            } elseif ($userModel->findByEmail($data['email'])) {
                $errors['email'] = 'Cet email est déjà utilisé.';
            }
            if (strlen($password) < 6) {
                $errors['password'] = 'Le mot de passe doit contenir au moins 6 caractères.';
            }

            if (!$errors) {
                $id = $userModel->create($data['nom'], $data['email'], $password);
                $userModel->addHistory($id, 'REGISTER', 'Création du compte');
                flash('success', 'Compte créé, connectez-vous.');
                redirect('auth', 'login');
            }
        }
        render('auth/register', compact('errors', 'data'));
    }

    public function reset(): void
    {
        $message = null;
        $error = null;
        $tokenGenerated = '';
        $userModel = new User();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            if (isset($_POST['request_token'])) {
                $email = trim($_POST['email'] ?? '');
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'Email invalide.';
                } else {
                    $token = $userModel->createResetToken($email);
                    $tokenGenerated = $token ?? '';
                    $message = $token
                        ? "Token généré (simulation email) : {$token}"
                        : "Si cet email existe, un lien de réinitialisation a été généré.";
                }
            } elseif (isset($_POST['apply_reset'])) {
                $token = trim($_POST['token'] ?? '');
                $newPassword = $_POST['new_password'] ?? '';
                if (strlen($newPassword) < 6) {
                    $error = 'Le mot de passe doit contenir au moins 6 caractères.';
                } elseif ($userModel->resetPasswordByToken($token, $newPassword)) {
                    flash('success', 'Mot de passe réinitialisé avec succès.');
                    redirect('auth', 'login');
                } else {
                    $error = 'Token invalide.';
                }
            }
        }

        render('auth/reset_password', compact('message', 'error', 'tokenGenerated'));
    }

    public function logout(): void
    {
        $u = currentUser();
        if ($u) {
            (new User())->addHistory((int) $u['id'], 'LOGOUT', 'Déconnexion');
        }
        session_destroy();
        session_start();
        flash('success', 'Vous êtes déconnecté.');
        redirect('event');
    }

    private function completeLogin(array $user, User $userModel, string $action, string $details): never
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'    => $user['id'],
            'nom'   => $user['nom'],
            'email' => $user['email'],
            'role'  => $user['role'],
        ];
        $userModel->addHistory((int) $user['id'], $action, $details);
        flash('success', 'Bienvenue ' . $user['nom'] . ' !');
        redirect(in_array($user['role'], ['admin', 'organisateur'], true) ? 'admin_dashboard' : 'event');
    }
}
