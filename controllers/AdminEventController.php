<?php
// Back Office : CRUD des événements
class AdminEventController
{
    private Event $model;

    public function __construct()
    {
        requireBackOffice();
        $this->model = new Event();
    }

    public function index(): void
    {
        $u = currentUser();
        $events = $this->model->all(null, $u['role'] === 'admin' ? null : (int) $u['id']);
        render('back/events', compact('events'));
    }

    public function create(): void
    {
        $this->form([], [], 'index.php?c=admin_event&a=store', 'Nouvel événement');
    }

    public function store(): void
    {
        requirePost();
        $d = $this->input();
        $errors = Event::validate($d, true);
        if ($errors) {
            $this->form($d, $errors, 'index.php?c=admin_event&a=store', 'Nouvel événement');
            return;
        }
        $d['organisateur_id'] = currentUser()['id'];
        $this->model->create($d);
        flash('success', 'Événement créé.');
        redirect('admin_event');
    }

    public function edit(): void
    {
        $event = $this->owned((int) ($_GET['id'] ?? 0));
        $this->form($event, [], 'index.php?c=admin_event&a=update', 'Modifier l\'événement');
    }

    public function update(): void
    {
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        $this->owned($id);
        $d = $this->input();
        $errors = Event::validate($d, false);
        if ($errors) {
            $this->form($d + ['id' => $id], $errors, 'index.php?c=admin_event&a=update', 'Modifier l\'événement');
            return;
        }
        $this->model->update($id, $d);
        flash('success', 'Événement modifié.');
        redirect('admin_event');
    }

    public function delete(): void
    {
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        $this->owned($id);
        $this->model->delete($id);
        flash('success', 'Événement supprimé.');
        redirect('admin_event');
    }

    // ---- méthodes privées ----

    private function form(array $event, array $errors, string $action, string $title): void
    {
        render('back/event_form', compact('event', 'errors', 'action', 'title'));
    }

    /** Règle métier : seul l'organisateur (ou l'admin) peut modifier/supprimer */
    private function owned(int $id): array
    {
        $event = $this->model->find($id);
        if (!$event) {
            flash('error', 'Événement introuvable.');
            redirect('admin_event');
        }
        $u = currentUser();
        if ($u['role'] !== 'admin' && (int) $event['organisateur_id'] !== (int) $u['id']) {
            flash('error', 'Vous n\'êtes pas l\'organisateur de cet événement.');
            redirect('admin_event');
        }
        return $event;
    }

    private function input(): array
    {
        return [
            'titre'        => trim($_POST['titre'] ?? ''),
            'description'  => trim($_POST['description'] ?? ''),
            'date_debut'   => str_replace('T', ' ', $_POST['date_debut'] ?? ''),
            'date_fin'     => str_replace('T', ' ', $_POST['date_fin'] ?? ''),
            'lieu'         => trim($_POST['lieu'] ?? ''),
            'capacite_max' => trim($_POST['capacite_max'] ?? ''),
        ];
    }
}
