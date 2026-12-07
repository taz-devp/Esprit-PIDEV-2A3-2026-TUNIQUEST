
<?php

require_once __DIR__ . '/../models/Auth.php';

class AuthController
{
    private $auth;

    public function __construct()
    {
        $this->auth = new Auth();
    }

    public function login()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $motDePasse = $_POST['password'] ?? '';

            $utilisateur = $this->auth->login($email, $motDePasse);

            if ($utilisateur) {
                session_regenerate_id(true);
                $_SESSION['utilisateur'] = $utilisateur;

                header('Location: ' . BASE_URL . 'index.php?action=admin');
                exit;
            }

            $erreur = "Email ou mot de passe incorrect.";
            require __DIR__ . '/../views/back/auth/signin.php';
            return;
        }

        $erreur = '';
        require __DIR__ . '/../views/back/auth/signin.php';
    }

    public function logout()
    {
        $_SESSION = [];
        session_destroy();

        header('Location: ' . BASE_URL . 'index.php?action=signin');
        exit;
    }
}
