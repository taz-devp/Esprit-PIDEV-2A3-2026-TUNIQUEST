<?php
// Back Office : CRUD des catégories de billets (First Release, Second Release, VIP...)
class AdminCategoryController
{
    private TicketCategory $model;

    public function __construct()
    {
        requireBackOffice();
        $this->model = new TicketCategory();
    }

    public function index(): void
    {
        $event = $this->ownedEvent((int) ($_GET['event_id'] ?? 0));
        $categories = $this->model->forEvent((int) $event['id']);
        $allouees = $this->model->totalQuantite((int) $event['id']);
        render('back/categories', compact('event', 'categories', 'allouees'));
    }

    public function create(): void
    {
        $event = $this->ownedEvent((int) ($_GET['event_id'] ?? 0));
        $this->form($event, [], [], 'events.php?c=admin_category&a=store', 'Nouvelle catégorie de billet');
    }

    public function store(): void
    {
        requirePost();
        $event = $this->ownedEvent((int) ($_POST['event_id'] ?? 0));
        $d = $this->input();
        $errors = TicketCategory::validate($d, $event, $this->model->totalQuantite((int) $event['id']));
        if ($errors) {
            $this->form($event, $d, $errors, 'events.php?c=admin_category&a=store', 'Nouvelle catégorie de billet');
            return;
        }
        $d['event_id'] = $event['id'];
        $this->model->create($d);
        flash('success', 'Catégorie créée.');
        redirect('admin_category', 'index', ['event_id' => $event['id']]);
    }

    public function edit(): void
    {
        $cat = $this->model->find((int) ($_GET['id'] ?? 0));
        $event = $this->ownedEvent((int) ($cat['event_id'] ?? 0));
        $this->form($event, $cat, [], 'events.php?c=admin_category&a=update', 'Modifier la catégorie');
    }

    public function update(): void
    {
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        $cat = $this->model->find($id);
        $event = $this->ownedEvent((int) ($cat['event_id'] ?? 0));
        $d = $this->input();
        $errors = TicketCategory::validate($d, $event, $this->model->totalQuantite((int) $event['id'], $id));
        if ($errors) {
            $this->form($event, $d + ['id' => $id], $errors, 'events.php?c=admin_category&a=update', 'Modifier la catégorie');
            return;
        }
        $this->model->update($id, $d);
        flash('success', 'Catégorie modifiée.');
        redirect('admin_category', 'index', ['event_id' => $event['id']]);
    }

    public function delete(): void
    {
        requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        $cat = $this->model->find($id);
        $event = $this->ownedEvent((int) ($cat['event_id'] ?? 0));
        // Règle métier : on ne supprime pas une catégorie qui a déjà des inscrits
        if ($this->model->countRegistrations($id) > 0) {
            flash('error', 'Suppression impossible : cette catégorie a déjà des inscriptions.');
        } else {
            $this->model->delete($id);
            flash('success', 'Catégorie supprimée.');
        }
        redirect('admin_category', 'index', ['event_id' => $event['id']]);
    }

    private function form(array $event, array $category, array $errors, string $action, string $title): void
    {
        render('back/category_form', compact('event', 'category', 'errors', 'action', 'title'));
    }

    private function ownedEvent(int $eventId): array
    {
        $event = (new Event())->find($eventId);
        $u = currentUser();
        if (!$event || ($u['role'] !== 'admin' && (int) $event['organisateur_id'] !== (int) $u['id'])) {
            flash('error', 'Accès refusé.');
            redirect('admin_event');
        }
        return $event;
    }

    private function input(): array
    {
        return [
            'nom'         => trim($_POST['nom'] ?? ''),
            'prix'        => str_replace(',', '.', trim($_POST['prix'] ?? '')),
            'quantite'    => trim($_POST['quantite'] ?? ''),
            'vente_debut' => str_replace('T', ' ', $_POST['vente_debut'] ?? ''),
            'vente_fin'   => str_replace('T', ' ', $_POST['vente_fin'] ?? ''),
        ];
    }
}
