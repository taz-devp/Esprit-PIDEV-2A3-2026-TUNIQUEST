
<?php

require_once __DIR__ . '/../models/Utilisateur.php';

class UtilisateurController
{
    private $utilisateur;

    public function __construct()
    {
        $this->utilisateur = new Utilisateur();
    }

    public function index()
    {
        $utilisateurs = $this->utilisateur->getAll();
        require __DIR__ . '/../views/back/utilisateurs/index.php';
    }

    public function add()
    {
        $erreur = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom = trim($_POST['nom'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $motDePasse = $_POST['mot_de_passe'] ?? '';
            $role = $_POST['role'] ?? 'user';

            if ($nom === '' || $email === '' || $motDePasse === '') {
                $erreur = 'Tous les champs sont obligatoires.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erreur = 'Adresse email invalide.';
            } elseif (!in_array($role, ['admin', 'user'], true)) {
                $erreur = 'Rôle invalide.';
            } else {
                try {
                    $this->utilisateur->create($nom, $email, $motDePasse, $role);
                    header('Location: ' . BASE_URL . 'index.php?action=admin_utilisateurs');
                    exit;
                } catch (PDOException $e) {
                    $erreur = 'Cette adresse email existe déjà.';
                }
            }
        }

        require __DIR__ . '/../views/back/utilisateurs/add.php';
    }

    public function edit($id)
    {
        $utilisateur = $this->utilisateur->getById($id);

        if (!$utilisateur) {
            header('Location: ' . BASE_URL . 'index.php?action=admin_utilisateurs');
            exit;
        }

        $erreur = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom = trim($_POST['nom'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $role = $_POST['role'] ?? 'user';

            if ($nom === '' || $email === '') {
                $erreur = 'Tous les champs sont obligatoires.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erreur = 'Adresse email invalide.';
            } elseif (!in_array($role, ['admin', 'user'], true)) {
                $erreur = 'Rôle invalide.';
            } else {
                try {
                    $this->utilisateur->update($id, $nom, $email, $role);
                    header('Location: ' . BASE_URL . 'index.php?action=admin_utilisateurs');
                    exit;
                } catch (PDOException $e) {
                    $erreur = 'Cette adresse email existe déjà.';
                }
            }
        }

        require __DIR__ . '/../views/back/utilisateurs/edit.php';
    }

    public function delete($id)
    {
        if ($id === (int) $_SESSION['utilisateur']['id']) {
            header('Location: ' . BASE_URL . 'index.php?action=admin_utilisateurs');
            exit;
        }

        $this->utilisateur->delete($id);

        header('Location: ' . BASE_URL . 'index.php?action=admin_utilisateurs');
        exit;
    }
}
