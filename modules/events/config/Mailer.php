<?php
use PHPMailer\PHPMailer\PHPMailer;

class Mailer
{
    /** Dernière erreur SMTP, affichée sur la page de configuration */
    public static string $erreur = '';

    private static function config(): array
    {
        $file = __DIR__ . '/mail.php';
        return require (file_exists($file) ? $file : __DIR__ . '/mail.example.php');
    }

    /** Enregistre toujours une copie de l'email dans storage/mails/ (utile en développement) */
    private static function log(string $to, string $subject, string $html, string $status): void
    {
        $dir = dirname(__DIR__) . '/storage/mails';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        $name = date('Ymd_His') . '_' . preg_replace('/[^a-z0-9]+/i', '_', $to) . '_' . substr(md5($subject . microtime()), 0, 4) . '.html';
        $header = "<!-- A: $to | Sujet: $subject | Statut: $status -->\n";
        @file_put_contents("$dir/$name", $header . $html);
    }

    /** Retourne true seulement si l'email a réellement été envoyé par SMTP */
    public static function send(string $to, string $toName, string $subject, string $html): bool
    {
        $cfg = self::config();
        if (empty($cfg['enabled'])) {
            self::log($to, $subject, $html, 'non envoyé (envoi désactivé dans config/mail.php)');
            return false;
        }

        $lib = dirname(__DIR__) . '/libs/PHPMailer/';
        require_once $lib . 'Exception.php';
        require_once $lib . 'PHPMailer.php';
        require_once $lib . 'SMTP.php';

        try {
            $m = new PHPMailer(true);
            $m->isSMTP();
            $m->Host       = $cfg['host'];
            $m->SMTPAuth   = true;
            $m->Username   = $cfg['username'];
            $m->Password   = $cfg['password'];
            $m->SMTPSecure = $cfg['secure'];
            $m->Port       = (int) $cfg['port'];
            $m->Timeout    = 10;
            $m->CharSet    = 'UTF-8';
            if (empty($cfg['verify_ssl'])) {
                $m->SMTPOptions = ['ssl' => [
                    'verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true,
                ]];
            }
            $m->setFrom($cfg['from_email'], $cfg['from_name']);
            $m->addAddress($to, $toName);
            $m->isHTML(true);
            $m->Subject = $subject;
            $m->Body    = $html;
            $m->AltBody = trim(strip_tags($html));
            $m->send();
            self::log($to, $subject, $html, 'envoyé');
            return true;
        } catch (\Throwable $e) {
            self::$erreur = $e->getMessage();
            self::log($to, $subject, $html, 'ERREUR : ' . $e->getMessage());
            return false;
        }
    }

    // ---------- Emails métier ----------

    /** Confirmation d'inscription (ou information de liste d'attente) */
    public static function confirmation(int $regId): bool
    {
        $r = (new EventRegistration())->details($regId);
        if (!$r) {
            return false;
        }
        if ($r['statut'] === 'confirmee') {
            $subject = 'Confirmation de votre inscription - ' . $r['titre'];
            $intro = '<p>Bonjour ' . e($r['user_nom']) . ',</p><p>Votre inscription est <strong>confirmée</strong>. Voici le récapitulatif :</p>';
            $footer = '<p><a href="' . e(self::ticketUrl($r)) . '" style="background:#2f6fed;color:#fff;padding:10px 18px;border-radius:4px;text-decoration:none">Voir ma réservation</a></p>';
        } else {
            $subject = 'Liste d\'attente - ' . $r['titre'];
            $intro = '<p>Bonjour ' . e($r['user_nom']) . ',</p><p>La catégorie choisie est complète : vous êtes placé(e) sur la <strong>liste d\'attente</strong>. Vous recevrez un email dès qu\'une place se libère.</p>';
            $footer = '';
        }
        return self::send($r['email'], $r['user_nom'], $subject, self::layout($subject, $intro . self::recap($r) . $footer));
    }

    /** Place libérée : passage de la liste d'attente à confirmé */
    public static function promotion(int $regId): bool
    {
        $r = (new EventRegistration())->details($regId);
        if (!$r) {
            return false;
        }
        $subject = 'Bonne nouvelle : votre place est confirmée - ' . $r['titre'];
        $body = '<p>Bonjour ' . e($r['user_nom']) . ',</p><p>Une place s\'est libérée : votre inscription est maintenant <strong>confirmée</strong>.</p>'
              . self::recap($r)
              . '<p><a href="' . e(self::ticketUrl($r)) . '" style="background:#2f6fed;color:#fff;padding:10px 18px;border-radius:4px;text-decoration:none">Voir ma réservation</a></p>';
        return self::send($r['email'], $r['user_nom'], $subject, self::layout($subject, $body));
    }

    /** Annulation (reçoit les détails récupérés avant la suppression) */
    public static function cancellation(?array $r): bool
    {
        if (!$r) {
            return false;
        }
        $subject = 'Annulation de votre inscription - ' . $r['titre'];
        $body = '<p>Bonjour ' . e($r['user_nom']) . ',</p><p>Votre inscription à <strong>' . e($r['titre']) . '</strong> a bien été annulée.</p>';
        return self::send($r['email'], $r['user_nom'], $subject, self::layout($subject, $body));
    }

    // ---------- Gabarits ----------

    private static function ticketUrl(array $r): string
    {
        $base = rtrim(self::config()['base_url'] ?? '', '/');
        return $base . '/events.php?c=registration&a=ticket&id=' . (int) $r['id'];
    }

    private static function recap(array $r): string
    {
        $rows = [
            'Événement' => $r['titre'],
            'Date'      => formatDate($r['date_debut']) . ' - ' . formatDate($r['date_fin']),
            'Lieu'      => $r['lieu'],
            'Itinéraire' => mapsUrl($r['lieu']),
            'Catégorie' => $r['categorie_nom'] ?: 'Standard',
            'Prix'      => money($r['prix_paye']),
            'Paiement'  => EventRegistration::paiement($r)[0],
            'Code billet' => $r['code_billet'],
            'Statut'    => $r['statut'] === 'confirmee' ? 'Confirmée' : 'En attente',
        ];
        $html = '<table style="border-collapse:collapse;width:100%;margin:12px 0">';
        foreach ($rows as $k => $v) {
            $html .= '<tr><td style="padding:6px 10px;border-bottom:1px solid #eee;color:#666">' . e($k)
                   . '</td><td style="padding:6px 10px;border-bottom:1px solid #eee"><strong>' . e($v) . '</strong></td></tr>';
        }
        return $html . '</table>';
    }

    private static function layout(string $title, string $body): string
    {
        return '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>' . e($title) . '</title></head>'
             . '<body style="font-family:Arial,sans-serif;background:#f4f6f9;padding:20px">'
             . '<div style="max-width:560px;margin:auto;background:#fff;border-radius:8px;overflow:hidden">'
             . '<div style="background:#1f2a44;color:#fff;padding:16px 20px;font-weight:bold">TuniQuest</div>'
             . '<div style="padding:20px;color:#222;line-height:1.5">' . $body . '</div>'
             . '<div style="padding:12px 20px;background:#eef1f6;color:#777;font-size:12px">Cet email est envoyé automatiquement, merci de ne pas y répondre.</div>'
             . '</div></body></html>';
    }
}
