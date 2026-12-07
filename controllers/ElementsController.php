<?php
class ElementsController extends Controller {
    protected string $page = 'elements';
    protected string $title = 'Elements | TUNIQUEST';

    public function index(): void {
        $this->render('elements');
    }
}
