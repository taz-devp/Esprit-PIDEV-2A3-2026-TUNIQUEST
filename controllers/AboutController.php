<?php
class AboutController extends Controller {
    protected string $page = 'about';
    protected string $title = 'À propos | TUNIQUEST';

    public function index(): void {
        $this->render('about');
    }

    /** Auteurs et licences des photos du site */
    public function credits(): void {
        $this->page = 'credits';
        $this->title = 'Crédits photos | TUNIQUEST';
        $this->render('credits', ['photos' => require __DIR__ . '/../core/photo_credits.php']);
    }
}
