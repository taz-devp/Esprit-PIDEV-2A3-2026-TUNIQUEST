<?php

 
class DashboardController extends Controller {
    protected string $page = 'dashboard';
    protected string $title = 'Tableau de bord | TUNIQUEST';
    protected string $mode = 'back';

    public function index(): void {
        
        $userId = $this->requireAdmin();

        $userModel = new User();
        $me = $this->currentUser();
        $isAdmin = true;
        $scope = null;   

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

    /** Statistiques de toute la plateforme (administrateur) : page, ou fichier CSV avec &export=csv. */
    public function statistics(): void {
        $this->requireAdmin();
        $this->page = 'statistics';
        $this->title = 'Statistiques | TUNIQUEST';

        $period = (int)($_GET['mois'] ?? 6);
        if (!in_array($period, [3, 6, 12], true)) {
            $period = 6;
        }
        $st = new Statistics();
        (new Reservation())->markExpired();
        $timeline = $st->timeline($period);
        $since = array_key_first($timeline['bookings']) . '-01';

        if (($_GET['export'] ?? '') === 'csv') {
            $this->exportStatistics($timeline);
        }

        $modules = [];
        foreach ([
            ['Services', 'annonce', 'marketplace_admin.php?c=annonce', 'poterie'],
            ['Hôtels', 'hotels', 'index.php?page=admin-hotels', 'piscine'],
            ['Restaurants', 'restaurants', 'index.php?page=admin-restaurants', 'legumes'],
            ['Événements', 'evenements', 'events.php?c=admin_event', 'concert'],
            ['Destinations', 'destination', 'destinations.php?c=admin_destination', 'port'],
            ['Itinéraires', 'trip', 'planner.php?c=admin_planner', 'dunes'],
            ['Défis', 'challenges', 'challenges.php?c=admin_challenge', 'berbere'],
            ['Avis', 'reviews', 'reviews.php?action=admin_reviews', 'sidibou'],
        ] as [$label, $table, $href, $photo]) {
            $modules[] = [$label, $st->count($table), $href, $photo];
        }

        $this->render('statistics', [
            'period'   => $period,
            'timeline' => $timeline,
            'statuses' => $st->statuses($since),
            'heatmap'  => $st->heatmap($since),
            'top'      => $st->topResources($since),
            'ratings'  => $st->ratings(),
            'steps'    => $st->challengeSteps(),
            'todo'     => $st->todo(),
            'modules'  => $modules,
            'users'    => $st->count('users'),
            'details'  => [
                ['Services', 'marketplace_admin.php?c=stats'],
                ['Événements', 'events.php?c=admin_dashboard'],
                ['Défis & Récompenses', 'challenges.php?c=admin_challenge&a=dashboard'],
                ['Avis', 'reviews.php?action=admin_stats'],
            ],
        ], 'statistics_scripts');
    }

    /** QR code du site et carte de visite à imprimer. Recalculés à chaque ouverture : l'adresse du PC change avec le Wi-Fi. */
    public function siteQr(): void {
        $this->requireAdmin();
        $this->page = 'site-qr';
        $this->title = 'QR code du site | TUNIQUEST';
        $addresses = Ticket::lanAddresses();
        $ip = (string)($_GET['ip'] ?? '');
        if (!in_array($ip, $addresses, true)) {
            $ip = $addresses[0] ?? '';
        }
        $url = Ticket::siteUrl($ip) . '/';
        $host = (string)parse_url($url, PHP_URL_HOST);
        $this->render('site_qr', [
            'url'       => $url,
            'ip'        => $ip,
            'addresses' => in_array($host, $addresses, true) ? $addresses : [],
            'local'     => filter_var($host, FILTER_VALIDATE_IP) !== false,   // adresse IP = même Wi-Fi obligatoire
            'offline'   => $host === '127.0.0.1',
            'qr'        => Ticket::svg($url, 240, 'QR code du site'),
        ]);
    }

    private function exportStatistics(array $timeline): void {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="statistiques-tuniquest.csv"');
        echo "\xEF\xBB\xBF";   // Excel lit alors les accents correctement
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Mois', 'Encaissé (TND)', 'Réservations', 'Nouveaux utilisateurs'], ';', '"', '');
        foreach ($timeline['bookings'] as $month => $n) {
            fputcsv($out, [$month, number_format((float)$timeline['money'][$month], 2, ',', ''), $n, $timeline['users'][$month]], ';', '"', '');
        }
        exit;
    }
}
