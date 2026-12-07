<?php
class AboutController extends Controller {
    protected string $page = 'about';
    protected string $title = 'À propos | TUNIQUEST';

    public function index(): void {
        $this->render('about');
    }
}
