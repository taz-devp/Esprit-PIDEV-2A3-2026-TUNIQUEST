<?php
/**
 * Tableau de bord du back-office (page "Overview" du template Rhombus).
 * Admin : statistiques de toute la plateforme | Utilisateur : uniquement ses propres reservations.
 */
class DashboardController extends Controller {
    protected string $page = 'dashboard';
    protected string $title = 'Tableau de bord | TUNIQUEST';
    protected string $mode = 'back';

    public function index(): void {
        // Back-office reserve aux administrateurs : statistiques de toute la plateforme.
        $userId = $this->requireAdmin();

        $userModel = new User();
        $me = $this->currentUser();
        $isAdmin = true;
        $scope = null;   // null = toute la plateforme

        $reservationModel = new Reservation();
        $reservationModel->markExpired();
        $resources = (new Resource())->getAll();

        $byStatus = $reservationModel->countByStatus($scope);
        $total = array_sum($byStatus);
        $pending = $byStatus['En attente'] ?? 0;
        $cancelled = $byStatus['Annulée'] ?? 0;
        $active = $total - $cancelled - ($byStatus['Refusée'] ?? 0) - ($byStatus['Expirée'] ?? 0);

        $pct = static function (int $part, int $whole): int {
            return $whole > 0 ? (int)round($part * 100 / $whole) : 0;
        };

        $stats = [
            [
                'value'   => (string)$total,
                'label'   => $isAdmin ? 'Réservations enregistrées' : 'Mes réservations',
                'icon'    => 'event-note',
                'color'   => 'primary',
                'percent' => $pct($active, $total),
                'hint'    => 'actives',
            ],
            [
                'value'   => (string)$pending,
                'label'   => 'Réservations en attente',
                'icon'    => 'stars',
                'color'   => 'warning',
                'percent' => $pct($pending, $total),
                'hint'    => 'du total',
            ],
            [
                'value'   => (string)$cancelled,
                'label'   => 'Réservations annulées',
                'icon'    => 'trending-up',
                'color'   => 'secondary',
                'percent' => $pct($cancelled, $total),
                'hint'    => 'du total',
            ],
        ];

        if ($isAdmin) {
            $users = $userModel->getAllUsers();
            $activeUsers = 0;
            foreach ($users as $u) {
                if ((int)($u['is_active'] ?? 0) === 1) {
                    $activeUsers++;
                }
            }
            $stats[] = [
                'value'   => (string)count($users),
                'label'   => 'Utilisateurs inscrits',
                'icon'    => 'account-box',
                'color'   => 'info',
                'percent' => $pct($activeUsers, count($users)),
                'hint'    => 'actifs',
            ];
        } else {
            $available = 0;
            foreach ($resources as $res) {
                if (($res['status'] ?? '') === 'Disponible') {
                    $available++;
                }
            }
            $stats[] = [
                'value'   => (string)count($resources),
                'label'   => 'Ressources au catalogue',
                'icon'    => 'business',
                'color'   => 'info',
                'percent' => $pct($available, count($resources)),
                'hint'    => 'disponibles',
            ];
        }

        $this->render('dashboard', [
            'isAdmin'      => $isAdmin,
            'firstName'    => trim(explode(' ', trim((string)($me['full_name'] ?? '')))[0] ?? '') ?: 'Utilisateur',
            'stats'        => $stats,
            'byStatus'     => $byStatus,
            'byMonth'      => $reservationModel->countByMonth($scope, 6),
            'trend'        => $reservationModel->countByMonth($scope, 12),
            'topResources' => $reservationModel->topResources($scope, 5),
            'activity'     => $userModel->getHistory($userId, 6),
            'totalStock'   => (new Resource())->totalStock(),
            'payments'     => $reservationModel->paymentsSummary(),
        ]);
    }
}
