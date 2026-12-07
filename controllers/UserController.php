<?php

class UserController extends Controller
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    public function login(): void
    {
        $this->page = 'login';
        $this->title = 'Connexion | YALLA DEV';
        $this->mode = 'front';
        $error = null;
        $pending2fa = $_SESSION['pending_2fa_user'] ?? null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['verify_2fa']) && $pending2fa) {
                $user = $this->userModel->findById((int)$pending2fa);
                if ($user && trim($_POST['code'] ?? '') === (string)$user['two_fa_code']) {
                    $user = $this->userModel->syncRoleFromEmail($user);
                    $this->userModel->setTwoFaCode((int)$user['id'], null);
                    unset($_SESSION['pending_2fa_user'], $_SESSION['demo_2fa_code']);
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$user['id'];
                    $this->userModel->addHistory((int)$user['id'], 'LOGIN_2FA', 'Connexion validée via 2FA');
                    redirect($this->afterLoginPage($user));
                } else {
                    $error = "Code 2FA invalide.";
                }
            } else {
                $email = trim($_POST['email'] ?? '');
                $password = $_POST['password'] ?? '';
                $user = $this->userModel->findByEmail($email);

                if ($email === '' || $password === '' || !validEmail($email)) {
                    $error = "Veuillez saisir un email valide et votre mot de passe.";
                } elseif (!$user || !password_verify($password, $user['password_hash'])) {
                    $error = "Email ou mot de passe incorrect.";
                } elseif ((int)$user['is_active'] === 0) {
                    $error = "Ce compte est désactivé.";
                } elseif ((int)$this->syncRole($user)['two_fa_enabled'] === 1) {
                    $code = (string)random_int(100000, 999999);
                    $this->userModel->setTwoFaCode((int)$user['id'], $code);
                    $_SESSION['pending_2fa_user'] = (int)$user['id'];
                    $_SESSION['demo_2fa_code'] = $code;
                    $pending2fa = (int)$user['id'];
                } else {
                    $user = $this->syncRole($user);
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$user['id'];
                    $this->userModel->addHistory((int)$user['id'], 'LOGIN', 'Connexion réussie');
                    redirect($this->afterLoginPage($user));
                }
            }
        }

        $this->render('login', [
            'error' => $error,
            'pending2fa' => $pending2fa,
            'demoCode' => $_SESSION['demo_2fa_code'] ?? null
        ]);
    }

    /** Regle email -> role (voir User::ADMIN_EMAIL_PREFIX) : promeut le compte en admin si besoin. */
    private function syncRole(array $user): array
    {
        return $this->userModel->syncRoleFromEmail($user);
    }

    /**
     * Apres connexion : reprend une reservation commencee sur le front-office ;
     * sinon l'admin va au back-office et l'utilisateur simple au site public.
     */
    private function afterLoginPage(array $user): string
    {
        if (!empty($_SESSION['pending_booking'])) {
            return 'book';
        }
        return ($user['role'] ?? 'user') === 'admin' ? 'dashboard' : 'home';
    }

    public function logout(): void
    {
        if (!empty($_SESSION['user_id'])) {
            $this->userModel->addHistory((int)$_SESSION['user_id'], 'LOGOUT', 'Déconnexion');
        }

        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        session_destroy();
        redirect('login');
    }

    public function register(): void
    {
        $this->page = 'register';
        $this->title = 'Créer un compte | YALLA DEV';
        $this->mode = 'front';
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $pass = $_POST['password'] ?? '';

            if (!validPersonName($name)) {
                $error = "Nom invalide (lettres uniquement, 2 caractères minimum).";
            } elseif (!validEmail($email)) {
                $error = "Adresse email invalide.";
            } elseif (mb_strlen($pass) < 6 || mb_strlen($pass) > 72) {
                $error = "Le mot de passe doit contenir entre 6 et 72 caractères.";
            } elseif ($this->userModel->findByEmail($email)) {
                $error = "Cet email existe déjà.";
            } elseif ($this->userModel->create($name, $email, $pass)) {
                $created = $this->userModel->findByEmail($email);
                if ($created) {
                    $this->userModel->addHistory((int)$created['id'], 'REGISTER', 'Création du compte');
                }
                redirect('login');
            } else {
                $error = "Erreur lors de la création du compte.";
            }
        }

        $this->render('register', ['error' => $error]);
    }

    public function resetPassword(): void
    {
        $this->page = 'reset-password';
        $this->title = 'Reset Password | YALLA DEV';
        $this->mode = 'front';
        $message = null;
        $tokenGenerated = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!empty($_POST['email'])) {
                $tokenGenerated = $this->userModel->createResetToken(trim($_POST['email']));
                $message = $tokenGenerated
                    ? "Token généré (simulation email) : {$tokenGenerated}"
                    : "Si l'email existe, un lien de réinitialisation a été envoyé.";
            } elseif (!empty($_POST['token']) && !empty($_POST['new_password'])) {
                if (mb_strlen($_POST['new_password']) < 6 || mb_strlen($_POST['new_password']) > 72) {
                    $message = "Le mot de passe doit contenir entre 6 et 72 caractères.";
                } else {
                    $ok = $this->userModel->resetPasswordByToken(trim($_POST['token']), $_POST['new_password']);
                    $message = $ok ? "Mot de passe réinitialisé avec succès." : "Token invalide.";
                }
            }
        }

        $this->render('reset_password', [
            'message' => $message,
            'tokenGenerated' => $tokenGenerated
        ]);
    }

    public function profile(): void
    {
        $userId = $this->requireAuth();
        $this->page = 'profile';
        $this->title = 'Mon Profil & Identité Pro | YALLA DEV';
        $this->mode = 'back';
        $notice = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['deactivate'])) {
                $this->userModel->addHistory($userId, 'DEACTIVATE', 'Désactivation du compte');
                $this->userModel->deactivateAccount($userId);
                $this->logout();
            } else {
                $in = [
                    'full_name' => trim($_POST['full_name'] ?? ''),
                    'phone'     => trim($_POST['phone'] ?? ''),
                    'job_title' => trim($_POST['job_title'] ?? ''),
                    'company'   => trim($_POST['company'] ?? 'Yalla Dev'),
                    'bio'       => trim($_POST['bio'] ?? '')
                ];
                if (!validPersonName($in['full_name'])) {
                    flash('error', "Nom invalide (lettres uniquement, 2 caractères minimum).");
                } elseif (!validPhone($in['phone'])) {
                    flash('error', "Téléphone invalide (8 à 15 chiffres).");
                } elseif (mb_strlen($in['job_title']) > 100 || mb_strlen($in['company']) > 100 || mb_strlen($in['bio']) > 1000) {
                    flash('error', "Poste et société : 100 caractères max ; bio : 1000 max.");
                } else {
                    $this->userModel->updateProfileAndIdentity($userId, $in);
                    $this->userModel->addHistory($userId, 'UPDATE_PROFILE', 'Mise à jour profil et identité professionnelle');
                    $notice = "Informations et identité professionnelle mises à jour.";
                }
            }
        }

        $user = $this->userModel->findById($userId);
        if (!$user || (int)$user['is_active'] === 0) {
            $this->logout();
        }

        $this->render('profile', ['user' => $user, 'notice' => $notice]);
    }

    public function security(): void
    {
        $userId = $this->requireAuth();
        $this->page = 'security';
        $this->title = 'Sécurité & 2FA | YALLA DEV';
        $this->mode = 'back';
        $notice = null;
        $error = null;
        $user = $this->userModel->findById($userId);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['change_password'])) {
                $current = $_POST['current_password'] ?? '';
                $next = $_POST['new_password'] ?? '';
                if (!password_verify($current, $user['password_hash'])) {
                    $error = "Mot de passe actuel incorrect.";
                } elseif (mb_strlen($next) < 6 || mb_strlen($next) > 72) {
                    $error = "Le nouveau mot de passe doit contenir entre 6 et 72 caractères.";
                } else {
                    $this->userModel->updatePassword($userId, $next);
                    $this->userModel->addHistory($userId, 'CHANGE_PASSWORD', 'Changement du mot de passe');
                    $notice = "Mot de passe modifié.";
                }
            } elseif (isset($_POST['toggle_2fa'])) {
                $enabled = (int)$user['two_fa_enabled'] === 1 ? 0 : 1;
                $this->userModel->toggleTwoFa($userId, $enabled);
                $this->userModel->addHistory($userId, 'TOGGLE_2FA', $enabled ? 'Activation 2FA' : 'Désactivation 2FA');
                $notice = $enabled ? "Authentification à 2 facteurs activée." : "Authentification à 2 facteurs désactivée.";
                $user = $this->userModel->findById($userId);
            }
        }

        $this->render('security', ['user' => $user, 'notice' => $notice, 'error' => $error]);
    }

    public function history(): void
    {
        $userId = $this->requireAuth();
        $this->page = 'history';
        $this->title = 'Mon Historique | YALLA DEV';
        $this->mode = 'back';

        $logs = $this->userModel->getHistory($userId);
        $this->render('history', ['logs' => $logs]);
    }

    public function admin(): void
    {
        $userId = $this->requireAdmin();

        $this->page = 'admin';
        $this->title = 'Administration | YALLA DEV';
        $this->mode = 'back';
        $notice = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_user_id'])) {
            $targetId = (int)$_POST['toggle_user_id'];
            $newStatus = (int)$_POST['new_status'] === 1 ? 1 : 0;
            if ($targetId === $userId && $newStatus === 0) {
                $notice = "Vous ne pouvez pas désactiver votre propre compte administrateur.";
            } else {
                $this->userModel->setActiveStatus($targetId, $newStatus);
                $this->userModel->addHistory(
                    $userId,
                    'ADMIN_USER_STATUS',
                    "Changement statut user #{$targetId} -> is_active={$newStatus}"
                );
                $notice = "Statut de l'utilisateur mis à jour.";
            }
        }

        $users = $this->userModel->getAllUsers();
        $this->render('admin', ['users' => $users, 'notice' => $notice]);
    }
}