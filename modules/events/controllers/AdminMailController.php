<?php
// Back Office : configuration et test de l'envoi des e-mails (admin seulement)
class AdminMailController
{
    public function __construct()
    {
        requireBackOffice();
        if (currentUser()['role'] !== 'admin') {
            flash('error', "Réservé à l'administrateur.");
            redirect('admin_dashboard');
        }
    }

    public function index(): void
    {
        $file = dirname(__DIR__) . '/config/mail.php';
        $cfg = is_file($file) ? require $file : [];
        render('back/mail', compact('cfg'));
    }

    public function save(): void
    {
        requirePost();
        $email = trim($_POST['email'] ?? '');
        $pass = str_replace(' ', '', $_POST['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) !== 16) {
            flash('error', "Saisissez une adresse Gmail et le mot de passe d'application de 16 caractères.");
            redirect('admin_mail');
        }
        if (!extension_loaded('openssl')) {
            flash('error', "Activez extension=openssl dans php.ini (XAMPP), puis redémarrez Apache.");
            redirect('admin_mail');
        }
        $cfg = [
            'enabled' => true, 'host' => 'smtp.gmail.com', 'port' => 587, 'secure' => 'tls',
            'username' => $email, 'password' => $pass,
            'from_email' => $email, 'from_name' => 'TuniQuest',
            'verify_ssl' => false, // développement local (XAMPP)
            'base_url' => 'http://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'),
        ];
        $file = dirname(__DIR__) . '/config/mail.php';
        // essaie le port 587 (TLS), puis 465 (SSL) si le premier est bloqué
        foreach ([[587, 'tls'], [465, 'ssl']] as [$cfg['port'], $cfg['secure']]) {
            file_put_contents($file, "<?php\nreturn " . var_export($cfg, true) . ";\n");
            if (function_exists('opcache_invalidate')) {
                opcache_invalidate($file, true);
            }
            $ok = Mailer::send($email, currentUser()['nom'], 'Test e-mail TuniQuest', '<p>La configuration fonctionne.</p>');
            if ($ok || stripos(Mailer::$erreur, 'authenticate') !== false) {
                break;
            }
        }
        if (!$ok && stripos(Mailer::$erreur, 'authenticate') !== false) {
            Mailer::$erreur = "Gmail refuse la connexion : vérifiez l'adresse et créez un nouveau mot de passe d'application.";
        }
        flash($ok ? 'success' : 'error', $ok ? "E-mail de test envoyé à $email." : "Échec de l'envoi : " . Mailer::$erreur);
        redirect('admin_mail');
    }
}
