<?php
class BlogController extends Controller {
    public function index(): void {
        $this->page = 'blog';
        $this->title = 'Blog | TUNIQUEST';
        $this->render('blog');
    }

    public function single(): void {
        $this->page = 'single-blog';
        $this->title = 'Article | TUNIQUEST';
        $this->render('single-blog');
    }
}
