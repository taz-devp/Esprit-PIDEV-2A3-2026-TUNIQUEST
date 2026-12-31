<?php
declare(strict_types=1);

/** Back Office : statistiques du Marketplace (annonces, catégories, prix, calendrier). ?c=stats */
class BackStatsController extends Controller
{
    public function __construct()
    {
        $this->requireAdmin();
    }

    protected string $area = 'back';

    public function indexAction(): void
    {
        $this->render('stats/index', [
            'title'  => 'Statistiques',
            'active' => 'stats',
            'stats'  => (new AnnonceStatsService())->all(),
        ]);
    }
}
