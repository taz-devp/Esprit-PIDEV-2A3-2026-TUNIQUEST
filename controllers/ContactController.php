<?php
class ContactController extends Controller {
    protected string $page = 'contact';
    protected string $title = 'Contact | TUNIQUEST';

    public function index(): void {
        $error = null;
        $old = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'name'    => trim($_POST['name'] ?? ''),
                'email'   => trim($_POST['email'] ?? ''),
                'subject' => trim($_POST['subject'] ?? ''),
                'message' => trim($_POST['message'] ?? ''),
            ];

            if (mb_strlen($old['name']) < 2 || mb_strlen($old['subject']) < 4 || mb_strlen($old['message']) < 10) {
                $error = "Merci de renseigner votre nom, un sujet et un message (10 caractères minimum).";
            } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
                $error = "Adresse email invalide.";
            } else {
                $old['user_id'] = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
                (new Contact())->create($old);
                flash('success', "Merci ! Votre message a bien été envoyé.");
                redirect('contact');
            }
        }

        $this->render('contact', ['error' => $error, 'old' => $old]);
    }

    /** Back office : messages envoyés par le formulaire de contact. */
    public function messages(): void {
        $this->requireAdmin();
        $this->page = 'messages';
        $this->title = 'Messages reçus | TUNIQUEST';
        $this->mode = 'back';
        $model = new Contact();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (csrf_valid()) {
                $model->delete((int)($_POST['delete_id'] ?? 0));
                flash('success', 'Message supprimé.');
            } else {
                flash('error', 'Session expirée, veuillez réessayer.');
            }
            redirect('messages');
        }
        $this->render('messages', ['messages' => $model->getAll()]);
    }
}
