<?php
class HomeController extends Controller {
    protected string $page = 'home';
    protected string $title = 'TUNIQUEST | Smart Reservation';

    public function index(): void {
        $this->render('home', ['resources' => (new Resource())->getAll()]);
    }
}
