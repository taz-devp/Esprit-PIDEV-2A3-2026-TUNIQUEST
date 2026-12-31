<?php
class AuthController
{
    public function login(): void
    {
        $errors = [];
        $email = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $user = (new User())->findByEmail($email);
            if ($user && password_verify($password, $user['mot_de_passe'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => $user['id'], 'nom' => $user['nom'],
                    'email' => $user['email'], 'role' => $user['role'],
                ];
                flash('success', 'Bienvenue ' . $user['nom'] . ' !');
                redirect(in_array($user['role'], ['admin', 'organisateur'], true) ? 'admin_event' : 'event');
            }
            $errors['global'] = 'Email ou mot de passe incorrect.';
        }
        render('auth/login', compact('errors', 'email'));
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

            if (mb_strlen($data['nom']) < 2) {
                $errors['nom'] = 'Le nom doit contenir au moins 2 caractères.';
            }
            if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Email invalide.';
            } elseif ((new User())->findByEmail($data['email'])) {
                $errors['email'] = 'Cet email est déjà utilisé.';
            }
            if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9\s])\S{8,}$/', $password)) {
                $errors['password'] = '8 caractères min., avec majuscule, minuscule, chiffre et caractère spécial, sans espace.';
            }

            if (!$errors) {
                (new User())->create($data['nom'], $data['email'], $password);
                flash('success', 'Compte créé, connectez-vous.');
                redirect('auth', 'login');
            }
        }
        render('auth/register', compact('errors', 'data'));
    }

    public function logout(): void
    {
        session_destroy();
        session_start();
        flash('success', 'Vous êtes déconnecté.');
        redirect('event');
    }
}
