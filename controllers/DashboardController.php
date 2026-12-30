<?php
class DashboardController extends Controller {
    protected string $page = 'dashboard';
    protected string $title = 'Tableau de bord | TUNIQUEST';
    protected string $mode = 'back';

    public function index(): void {
        $userId = $this->requireAdmin();
        $st = new Statistics();
        $profiles = $st->profiles();
        usort($profiles, static fn(array $a, array $b): int => $b['hearts'] <=> $a['hearts'] ?: $b['trips'] <=> $a['trips']);
        $this->render('dashboard', [
            'firstName' => explode(' ', trim((string)$this->currentUser()['full_name']))[0] ?: 'Administrateur',
            'totals'    => $st->totals(),
            'trips'     => array_slice((new Trip())->allWithPreference(), 0, 5),
            'profiles'  => array_slice($profiles, 0, 5),
            'messages'  => array_slice((new Contact())->getAll(), 0, 4),
            'activity'  => (new User())->getHistory($userId, 6),
        ]);
    }

    /** Statistiques des voyages : page, ou fichier CSV avec &export=csv. */
    public function statistics(): void {
        $this->requireAdmin();
        $this->page = 'statistics';
        $this->title = 'Statistiques | TUNIQUEST';
        $st = new Statistics();
        $profiles = $st->profiles();
        if (($_GET['export'] ?? '') === 'csv') {
            $this->exportStatistics($profiles);
        }
        $this->render('statistics', [
            'totals'       => $st->totals(),
            'profiles'     => $profiles,
            'durations'    => $st->durations(),
            'destinations' => $st->destinations(),
            'newUsers'     => $st->newUsers(6),
        ]);
    }

    /** QR code du site et carte de visite à imprimer. Recalculés à chaque ouverture : l'adresse du PC change avec le Wi-Fi. */
    public function siteQr(): void {
        $this->requireAdmin();
        $this->page = 'site-qr';
        $this->title = 'QR code du site | TUNIQUEST';
        $addresses = SiteQr::lanAddresses();
        $ip = (string)($_GET['ip'] ?? '');
        if (!in_array($ip, $addresses, true)) {
            $ip = $addresses[0] ?? '';
        }
        $url = SiteQr::siteUrl($ip) . '/';
        $host = (string)parse_url($url, PHP_URL_HOST);
        $this->render('site_qr', [
            'url'       => $url,
            'ip'        => $ip,
            'addresses' => in_array($host, $addresses, true) ? $addresses : [],
            'local'     => filter_var($host, FILTER_VALIDATE_IP) !== false,   // adresse IP = même Wi-Fi obligatoire
            'offline'   => $host === '127.0.0.1',
            'qr'        => SiteQr::svg($url, 240, 'QR code du site'),
        ]);
    }

    private function exportStatistics(array $profiles): void {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="statistiques-voyages.csv"');
        echo "\xEF\xBB\xBF";   // Excel lit alors les accents correctement
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Profil', 'Itinéraires', 'Durée moyenne (jours)', 'Budget maximum (TND)', 'Favoris'], ';', '"', '');
        foreach ($profiles as $p) {
            // une apostrophe devant = + - @ : Excel n'exécute pas le texte comme une formule
            $label = preg_match('/^[=+\-@]/', $p['label']) ? "'" . $p['label'] : $p['label'];
            fputcsv($out, [$label, $p['trips'], number_format((float)$p['days'], 1, ',', ''), number_format((float)$p['budget'], 2, ',', ''), $p['hearts']], ';', '"', '');
        }
        exit;
    }
}
