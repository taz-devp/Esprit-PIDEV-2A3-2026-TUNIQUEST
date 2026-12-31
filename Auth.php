
<?php

require_once __DIR__ . '/../config/Database.php';

class Auth
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function login($email, $motDePasse)
    {
        $requete = $this->pdo->prepare("SELECT * FROM utilisateur WHERE email = ?");
        $requete->execute([$email]);

        $utilisateur = $requete->fetch();

        if ($utilisateur && password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
            return $utilisateur;
        }

        return false;
    }
}
