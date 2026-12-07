<?php
class ErrorController extends Controller {
    protected string $page = '404';
    protected string $title = '404 | TUNIQUEST';

    public function notFound(): void {
        http_response_code(404);
        $this->render('404');
    }
}
