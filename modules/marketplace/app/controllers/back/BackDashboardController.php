<?php
declare(strict_types=1);

class BackDashboardController extends Controller
{
    public function __construct()
    {
        $this->requireAdmin();
    }

    protected string $area = 'back';

    public function indexAction(): void
    {
        $this->render('dashboard/index', [
            'title'   => 'Tableau de bord',
            'active'  => 'dashboard',
            'stats'   => Annonce::stats(),
            'recent'  => array_slice(Annonce::search(), 0, 5),
        ]);
    }
}
