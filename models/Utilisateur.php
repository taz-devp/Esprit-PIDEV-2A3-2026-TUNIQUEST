
<?php

require_once __DIR__ . '/../config/Database.php';

class Utilisateur
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    public function getAll()
    {
        $requete = $this->pdo->query("SELECT id, nom, email, role FROM utilisateur ORDER BY id DESC");
        return $requete->fetchAll();
    }

    public function getById($id)
    {
        $requete = $this->pdo->prepare("SELECT id, nom, email, role FROM utilisateur WHERE id = ?");
        $requete->execute([$id]);
        return $requete->fetch();
    }

    public function create($nom, $email, $motDePasse, $role)
    {
        $motDePasse = password_hash($motDePasse, PASSWORD_DEFAULT);

        $requete = $this->pdo->prepare("INSERT INTO utilisateur (nom, email, mot_de_passe, role) VALUES (?, ?, ?, ?)");
        return $requete->execute([$nom, $email, $motDePasse, $role]);
    }

    public function update($id, $nom, $email, $role)
    {
        $requete = $this->pdo->prepare("UPDATE utilisateur SET nom = ?, email = ?, role = ? WHERE id = ?");
        return $requete->execute([$nom, $email, $role, $id]);
    }

    public function delete($id)
    {
        $requete = $this->pdo->prepare("DELETE FROM utilisateur WHERE id = ?");
        return $requete->execute([$id]);
    }
}
