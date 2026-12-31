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
        if (!$r['ok']) {
            flash('error', $msg);
            redirect('event', 'show', ['id' => $eventId]);
        }
        if ($r['statut'] === 'a_payer') {
            tq_ticket_reservation((int) $r['id']);
            $msg = 'Place gardée 5 minutes : choisissez votre moyen de paiement.';
        } elseif (Mailer::confirmation((int) $r['id'])) {
            $msg .= ' Un email vous a été envoyé.';
        }
        flash('success', $msg);
        redirect('registration', 'ticket', ['id' => $r['id']]);
    }

    /** Choix « Payer sur place » */
    public function onsite(): void
    {
        requirePost();
        $reg = $this->mineOrBack((int) ($_POST['id'] ?? 0));
        if (tq_ticket_pay_on_site((int) $reg['id'])) {
            Mailer::confirmation((int) $reg['id']);
            flash('success', 'Réservation confirmée : vous paierez à l’entrée.');
        } else {
            flash('error', 'Ce choix n’est plus possible pour cette réservation.');
        }
        redirect('registration', 'ticket', ['id' => $reg['id']]);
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

    /** Page « Ma réservation » : QR code, informations, choix du paiement, PDF */
    public function ticket(): void
    {
        $reg = $this->mineOrBack((int) ($_GET['id'] ?? 0));
        $payId = $reg['statut'] === 'a_payer' ? tq_ticket_payment_id((int) $reg['id']) : 0;
        $secondsLeft = 0;
        if ($payId) {
            $st = tq_pdo()->prepare('SELECT expire_at FROM reservations WHERE id = ?');
            $st->execute([$payId]);
            $secondsLeft = max(0, strtotime((string) $st->fetchColumn()) - time());
        }
        $qr = $reg['statut'] === 'en_attente' ? '' : Ticket::svg(EventRegistration::qrText($reg), 230);
        render('front/ticket', compact('reg', 'payId', 'secondsLeft', 'qr'));
    }

    public function pdf(): void
    {
        $reg = $this->mineOrBack((int) ($_GET['id'] ?? 0));
        if ($reg['statut'] === 'en_attente') {
            flash('error', 'Le PDF sera disponible dès qu’une place se libère.');
            redirect('registration', 'ticket', ['id' => $reg['id']]);
        }
        $photo = TQ_ROOT . '/' . strtok(eventImage((int) $reg['event_id'], $reg['titre']), '?');
        $pdf = new Pdf('Réservation', false, false);
        $pdf->ticket($reg['titre'], $photo, TQ_ROOT . '/assets/montana/img/tuniquest-logo-light.png',
            EventRegistration::infos($reg), Ticket::matrix(EventRegistration::qrText($reg)),
            match (EventRegistration::paiement($reg)[0]) {
                'À payer sur place'      => 'À régler à l’entrée. Présentez ce code à l’accueil.',
                'En attente de paiement' => 'Réservation non payée : elle s’annule si le délai est dépassé.',
                default                  => 'Présentez ce code à l’accueil de l’événement.',
            });
        $pdf->download('reservation-' . strtolower($reg['code_billet']) . '.pdf');
    }

    /** Réservation du client connecté, sinon retour à sa liste */
    private function mineOrBack(int $id): array
    {
        $reg = (new EventRegistration())->details($id);
        if (!$reg || (int) $reg['user_id'] !== (int) currentUser()['id']) {
            flash('error', 'Réservation introuvable, ou délai de paiement dépassé.');
            redirect('registration', 'mine');
        }
        return $reg;
    }
}
