<?php
abstract class Controller {
    /** Cle de la page courante, utilisee par la navbar/sidebar pour l'etat actif */
    protected string $page = 'login';
    /** Titre affiche dans <title> */
    protected string $title = 'YALLA DEV';
    /** 'front' = template Montana (views/includes) | 'back' = back-office (views/partials) */
    protected string $mode = 'front';

    /**
     * Rend une vue de contenu (views/pages/{$view}.php) dans le layout commun.
     *
     * @param string      $view         nom du fichier de vue (sans .php) dans views/pages
     * @param array       $data         variables a extraire dans la vue de contenu
     * @param string|null $scriptsView  nom du fichier de script specifique (sans .php), optionnel
     */
    protected function render(string $view, array $data = [], ?string $scriptsView = null): void {
        $viewPath = __DIR__ . '/../views/pages/' . $view . '.php';
        $layoutPath = __DIR__ . '/../views/layout.php';

        if (!file_exists($viewPath)) {
            die("Vue introuvable : " . $viewPath);
        }
        if (!file_exists($layoutPath)) {
            die("Layout introuvable : " . $layoutPath);
        }

        $content = $this->capture($viewPath, $data);
        $extraScripts = $scriptsView
            ? $this->capture(__DIR__ . '/../views/pages/' . $scriptsView . '.php', $data)
            : '';

        $title = $this->title;
        $currentPage = $this->page;
        $layoutMode = $this->mode;

        if ($this->mode === 'front') {
            // Donnees communes au front-office : liste des ressources du modal de reservation + messages flash
            $bookingResources = (new Resource())->getAll();
            $flashes = pullFlash();
            $frontUser = $this->currentUser();   // nom affiche dans la navbar
        } else {
            // Donnees communes au back-office (sidebar + header) : utilisateur connecte et derniere activite
            $authUser = $this->currentUser();
            $recentActivity = $authUser ? (new User())->getHistory((int)$authUser['id'], 4) : [];
            $flashes = pullFlash();
        }

        require_once $layoutPath;
    }

    private function capture(string $path, array $data): string {
        extract($data);
        ob_start();
        require $path;
        return ob_get_clean();
    }

    private ?array $cachedUser = null;

    /** Utilisateur connecte (ligne users) ou null. */
    protected function currentUser(): ?array {
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        if ($this->cachedUser === null) {
            $this->cachedUser = (new User())->findById((int)$_SESSION['user_id']);
        }
        return $this->cachedUser;
    }

    protected function isAdmin(): bool {
        return (($this->currentUser()['role'] ?? 'user') === 'admin');
    }

    /** Exige un utilisateur connecte et actif. */
    protected function requireAuth(): int {
        if (empty($_SESSION['user_id'])) {
            redirect('login');
        }
        $user = $this->currentUser();
        if (!$user || (int)($user['is_active'] ?? 0) === 0) {
            redirect('logout');
        }
        return (int)$user['id'];
    }

    /** Exige un administrateur : un utilisateur simple est renvoye vers le site public. */
    protected function requireAdmin(): int {
        $userId = $this->requireAuth();
        if (!$this->isAdmin()) {
            flash('error', "Accès réservé aux administrateurs.");
            redirect('home');
        }
        return $userId;
    }
}
