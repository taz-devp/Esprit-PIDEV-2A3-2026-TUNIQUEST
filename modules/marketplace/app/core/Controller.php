<?php
declare(strict_types=1);

abstract class Controller
{
    /** 'front' ou 'back' : détermine le dossier de vues et le layout (Montana / Rhombus). */
    protected string $area = 'front';

    protected function render(string $view, array $data = []): void
    {
        $data['flash'] = $_SESSION['mk_flash'] ?? null;
        unset($_SESSION['mk_flash']);
        extract($data, EXTR_SKIP);

        ob_start();
        require APP . "/views/{$this->area}/{$view}.php";
        $content = ob_get_clean();

        require APP . "/views/{$this->area}/layout.php";
    }

    protected function redirect(string $c, string $a = 'index', array $params = []): void
    {
        header('Location: ' . url($c, $a, $params));
        exit;
    }

    protected function flash(string $type, string $message): void
    {
        $_SESSION['mk_flash'] = ['type' => $type, 'message' => $message];
    }

    protected function isPost(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    }

    /** Protection CSRF pour tous les formulaires POST. */
    protected function verifyCsrf(): void
    {
        $sent = (string) ($_POST['_token'] ?? '');
        if (!hash_equals((string) ($_SESSION['csrf'] ?? ''), $sent)) {
            http_response_code(419);
            exit('Session expirée ou jeton invalide. Rechargez la page.');
        }
    }

    protected function role(): string
    {
        return (string) ($_SESSION['user']['role'] ?? '');
    }

    /** Gestion des services (ajouter / modifier / supprimer) : organisateur uniquement. */
    protected function requireOrganisateur(): void
    {
        if ($this->role() !== 'organisateur') {
            $this->flash('error', 'Seul un organisateur peut publier ou gérer des services.');
            $this->redirect('annonce');
        }
    }

    /** Pages réservées à l'administrateur (catégories, statistiques, modération). */
    protected function requireAdmin(): void
    {
        if ($this->role() !== 'admin') {
            $this->redirect('annonce');
        }
    }

    protected function notFound(): void
    {
        http_response_code(404);
        exit('Ressource introuvable.');
    }
}
