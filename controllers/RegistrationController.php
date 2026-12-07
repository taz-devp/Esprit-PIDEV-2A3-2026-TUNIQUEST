<?php
// Front Office : inscriptions de l'utilisateur connecté
class RegistrationController
{
    public function __construct()
    {
        requireLogin();
    }

    public function mine(): void
    {
        $registrations = (new EventRegistration())->byUser((int) currentUser()['id']);
        render('front/my_registrations', compact('registrations'));
    }

    public function store(): void
    {
        requirePost();
        $eventId = (int) ($_POST['event_id'] ?? 0);
        $categoryId = (int) ($_POST['category_id'] ?? 0) ?: null;

        $r = (new EventRegistration())->register((int) currentUser()['id'], $eventId, $categoryId);
        $msg = $r['msg'];
        if ($r['ok'] && Mailer::confirmation((int) $r['id'])) {
            $msg .= ' Un email vous a été envoyé.';
        }
        flash($r['ok'] ? 'success' : 'error', $msg);
        redirect('event', 'show', ['id' => $eventId]);
    }

    public function cancel(): void
    {
        requirePost();
        $eventId = (int) ($_POST['event_id'] ?? 0);
        $r = (new EventRegistration())->cancel((int) currentUser()['id'], $eventId);
        if ($r['ok']) {
            Mailer::cancellation($r['cancelled']);
            if ($r['promoted']) {
                Mailer::promotion((int) $r['promoted']);   // le suivant en liste d'attente est prévenu
            }
        }
        flash($r['ok'] ? 'success' : 'error', $r['msg']);
        redirect('registration', 'mine');
    }

    /** Billet imprimable (avec QR code) : réservé au propriétaire, inscription confirmée */
    public function ticket(): void
    {
        $reg = (new EventRegistration())->details((int) ($_GET['id'] ?? 0));
        if (!$reg || (int) $reg['user_id'] !== (int) currentUser()['id']) {
            flash('error', 'Billet introuvable.');
            redirect('registration', 'mine');
        }
        if ($reg['statut'] !== 'confirmee') {
            flash('error', 'Le billet est disponible uniquement pour une inscription confirmée.');
            redirect('registration', 'mine');
        }
        render('front/ticket', compact('reg'));
    }
}
