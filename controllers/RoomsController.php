<?php
class RoomsController extends Controller {
    protected string $page = 'rooms';
    protected string $title = 'Ressources | TUNIQUEST';

    public function index(): void {
        $this->render('rooms', ['resources' => (new Resource())->getAll()]);
    }
}
