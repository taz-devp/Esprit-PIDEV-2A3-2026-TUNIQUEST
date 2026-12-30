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
        $this->title = 'Connexion | TUNIQUEST';
        $this->mode = 'front';
        $error = null;
        $pending2fa = $_SESSION['pending_2fa_user'] ?? null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_valid()) {
                $error = "Session expirée, veuillez réessayer.";
            } elseif (isset($_POST['verify_2fa']) && $pending2fa) {
                $user = $this->userModel->findById((int)$pending2fa);
                $otp = $_SESSION['otp'] ?? null;
                if (!$otp || $otp['expires'] < time() || $otp['tries'] >= 5) {
                    unset($_SESSION['pending_2fa_user'], $_SESSION['otp']);
                    $pending2fa = null;
                    $error = "Code expiré ou trop d'essais : reconnectez-vous.";
                } elseif ($user && password_verify(trim($_POST['code'] ?? ''), $otp['hash'])) {
                    unset($_SESSION['pending_2fa_user'], $_SESSION['otp']);
                    $this->openSession($user, 'LOGIN_2FA', 'Connexion validée via 2FA');
                } else {
                    $_SESSION['otp']['tries']++;
                    $error = "Code 2FA invalide.";
                }
            } else {
                $email = trim($_POST['email'] ?? '');
                $password = $_POST['password'] ?? '';
                $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
                $wait = $this->userModel->loginWait($email, $ip);
                $user = $wait > 0 ? null : $this->userModel->findByEmail($email);

                if ($wait > 0) {
                    $error = "Trop d'essais : réessayez dans $wait minute(s).";
                } elseif ($email === '' || $password === '' || !validEmail($email)) {
                    $error = "Veuillez saisir un email valide et votre mot de passe.";
                } elseif (!$user || !password_verify($password, $user['password_hash'])) {
                    $this->userModel->loginFailed($email, $ip);
                    $error = "Email ou mot de passe incorrect.";
                } elseif ((int)$user['is_active'] === 0) {
                    $error = "Ce compte est désactivé.";
                } elseif ((int)$user['two_fa_enabled'] === 1) {
                    $this->askTwoFa($user);
                    $pending2fa = (int)$user['id'];
                } else {
                    $this->userModel->clearLoginFailures($email, $ip);
                    $this->openSession($user, 'LOGIN', 'Connexion réussie');
                }
            }
        }

        $this->render('login', [
            'error' => $error,
            'pending2fa' => $pending2fa
        ]);
    }

    /** Connexion terminée : ouvre la session puis redirige. */
    private function openSession(array $user, string $action, string $details): never
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $this->userModel->addHistory((int)$user['id'], $action, $details);
        redirect($this->afterLoginPage($user));
    }

    private function askTwoFa(array $user): void
    {
        $code = (string)random_int(100000, 999999);
        session_regenerate_id(true);
        $_SESSION['pending_2fa_user'] = (int)$user['id'];
        $_SESSION['otp'] = ['hash' => password_hash($code, PASSWORD_DEFAULT), 'expires' => time() + 300, 'tries' => 0];
        sendSecretMail($user['email'], 'Votre code de connexion', "Code : $code (valable 5 minutes)");
    }

    private function afterLoginPage(array $user): string
    {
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
        $this->title = 'Créer un compte | TUNIQUEST';
        $this->mode = 'front';
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $pass = $_POST['password'] ?? '';

            if (!csrf_valid()) {
                $error = "Session expirée, veuillez réessayer.";
            } elseif (!validPersonName($name)) {
                $error = "Nom invalide (lettres uniquement, 2 caractères minimum).";
            } elseif (!validEmail($email)) {
                $error = "Adresse email invalide.";
            } elseif ($pwError = passwordError($pass)) {
                $error = $pwError;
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
        $this->title = 'Mot de passe oublié | TUNIQUEST';
        $this->mode = 'front';
        $message = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_valid()) {
                $message = "Session expirée, veuillez réessayer.";
            } elseif (!empty($_POST['email'])) {
                $email = trim($_POST['email']);
                $token = validEmail($email) ? $this->userModel->createResetToken($email) : null;
                if ($token) {
                    sendSecretMail($email, 'Réinitialisation du mot de passe', "Token : $token (valable 30 minutes)");
                }
                // Meme message dans les deux cas : on ne revele pas si le compte existe.
                $message = "Si ce compte existe, un code de réinitialisation a été envoyé par email.";
            } elseif (!empty($_POST['token']) && !empty($_POST['new_password'])) {
                if ($pwError = passwordError($_POST['new_password'])) {
                    $message = $pwError;
                } else {
                    $ok = $this->userModel->resetPasswordByToken(trim($_POST['token']), $_POST['new_password']);
                    $message = $ok ? "Mot de passe réinitialisé avec succès." : "Token invalide ou expiré.";
                }
            }
        }

        $this->render('reset_password', [
            'message' => $message
        ]);
    }

    public function profile(): void
    {
        $userId = $this->requireAuth();
        $this->page = 'profile';
        $this->title = 'Mon Profil & Identité Pro | TUNIQUEST';
        $this->mode = 'back';
        $notice = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_valid()) {
                flash('error', "Session expirée, veuillez réessayer.");
            } elseif (isset($_POST['deactivate'])) {
                $this->userModel->addHistory($userId, 'DEACTIVATE', 'Désactivation du compte');
                $this->userModel->deactivateAccount($userId);
                $this->logout();
            } else {
                $in = [
                    'full_name' => trim($_POST['full_name'] ?? ''),
                    'phone'     => trim($_POST['phone'] ?? ''),
                    'job_title' => trim($_POST['job_title'] ?? ''),
                    'company'   => trim($_POST['company'] ?? ''),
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
        $this->title = 'Sécurité & 2FA | TUNIQUEST';
        $this->mode = 'back';
        $notice = null;
        $error = null;
        $user = $this->userModel->findById($userId);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_valid()) {
                $error = "Session expirée, veuillez réessayer.";
            } elseif (isset($_POST['change_password'])) {
                $current = $_POST['current_password'] ?? '';
                $next = $_POST['new_password'] ?? '';
                if (!password_verify($current, $this->userModel->findByEmail($user['email'])['password_hash'])) {   // findById() ne lit pas le hash
                    $error = "Mot de passe actuel incorrect.";
                } elseif ($pwError = passwordError($next)) {
                    $error = $pwError;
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
        $this->title = 'Mon Historique | TUNIQUEST';
        $this->mode = 'back';

        $logs = $this->userModel->getHistory($userId);
        $this->render('history', ['logs' => $logs]);
    }

    public function admin(): void
    {
        $userId = $this->requireAdmin();

        $this->page = 'admin';
        $this->title = 'Administration | TUNIQUEST';
        $this->mode = 'back';
        $notice = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valid()) {
            $notice = "Session expirée, veuillez réessayer.";
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_user_id'])) {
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