<?php
// Back Office : tableau de bord (remplissage, liste d'attente, revenus)
class AdminDashboardController
{
    public function __construct()
    {
        requireBackOffice();
    }

    public function index(): void
    {
        $u = currentUser();
        $stats = (new Event())->stats($u['role'] === 'admin' ? null : (int) $u['id']);
        $totaux = ['evenements' => count($stats), 'confirmes' => 0, 'attente' => 0, 'revenus' => 0.0];
        foreach ($stats as $s) {
            $totaux['confirmes'] += (int) $s['confirmes'];
            $totaux['attente']   += (int) $s['attente'];
            $totaux['revenus']   += (float) $s['revenus'];
        }
        $plannerStats = (new Trip())->stats();
        render('back/dashboard', compact('stats', 'totaux', 'plannerStats'));
    }
}
