<?php
// Back Office : gestion des inscriptions d'un événement
class AdminRegistrationController
{
    private EventRegistration $model;

    public function __construct()
    {
        requireBackOffice();
        $this->model = new EventRegistration();
    }

    public function index(): void
    {
        $event = $this->ownedEvent((int) ($_GET['event_id'] ?? 0));
        $registrations = $this->model->byEvent((int) $event['id']);
        render('back/registrations', compact('event', 'registrations'));
    }

    public function update(): void
    {
        requirePost();
        $reg = $this->model->find((int) ($_POST['id'] ?? 0));
        if ($reg) {
            $this->ownedEvent((int) $reg['event_id']);
            $statut = $_POST['statut'] ?? '';
            if (in_array($statut, ['en_attente', 'confirmee'], true)) {
                // place encore à payer : la confirmer à la main revient à « payer sur place »
                if ($statut !== 'confirmee' || $reg['statut'] !== 'a_payer' || !tq_ticket_pay_on_site((int) $reg['id'])) {
                    $this->model->updateStatus((int) $reg['id'], $statut);
                }
                if ($statut === 'confirmee' && $reg['statut'] !== 'confirmee') {
                    Mailer::promotion((int) $reg['id']);   // l'inscrit est prévenu
                }
                flash('success', 'Statut mis à jour.');
            }
            redirect('admin_registration', 'index', ['event_id' => $reg['event_id']]);
        }
        redirect('admin_event');
    }

    /** L'organisateur a reçu le paiement sur place */
    public function collect(): void
    {
        requirePost();
        $reg = $this->model->find((int) ($_POST['id'] ?? 0));
        if (!$reg) {
            redirect('admin_event');
        }
        $this->ownedEvent((int) $reg['event_id']);
        $ok = tq_ticket_collect((int) $reg['id']);
        flash($ok ? 'success' : 'error', $ok ? 'Paiement sur place enregistré.' : 'Ce paiement est déjà enregistré.');
        redirect('admin_registration', 'index', ['event_id' => $reg['event_id']]);
    }

    public function delete(): void
    {
        requirePost();
        $reg = $this->model->find((int) ($_POST['id'] ?? 0));
        if ($reg) {
            $this->ownedEvent((int) $reg['event_id']);
            $promoted = $this->model->delete((int) $reg['id']);
            if ($promoted) {
                Mailer::promotion($promoted);
            }
            flash('success', 'Inscription supprimée.');
            redirect('admin_registration', 'index', ['event_id' => $reg['event_id']]);
        }
        redirect('admin_event');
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
}
