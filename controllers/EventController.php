<?php
// Front Office : consultation des événements
class EventController
{
    public function index(): void
    {
        $search = trim($_GET['q'] ?? '');
        $events = (new Event())->all($search ?: null);
        render('front/events', compact('events', 'search'));
    }

    public function show(): void
    {
        $event = (new Event())->find((int) ($_GET['id'] ?? 0));
        if (!$event) {
            flash('error', 'Événement introuvable.');
            redirect('event');
        }
        $registration = null;
        if (currentUser()) {
            $registration = (new EventRegistration())
                ->findByUserEvent((int) currentUser()['id'], (int) $event['id']);
        }
        $categories = (new TicketCategory())->forEvent((int) $event['id']);
        render('front/event_show', compact('event', 'registration', 'categories'));
    }
}
