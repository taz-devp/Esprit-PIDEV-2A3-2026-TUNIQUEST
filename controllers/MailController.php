<?php
/** Back-office ADMIN : adresse Gmail qui envoie les codes (2FA, mot de passe oublié). */
class MailController extends Controller {
    protected string $page = 'mail-config';
    protected string $title = 'Configuration e-mail | TUNIQUEST';
    protected string $mode = 'back';

    public function index(): void {
        $this->requireAdmin();
        $file = __DIR__ . '/../config/mail.local.php';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->save($file);
            redirect('mail-config');
        }
        $config = require __DIR__ . '/../config/mail.php';
        $this->render('mail_config', ['email' => $config['mode'] === 'smtp' ? $config['user'] : '']);
    }

    private function save(string $file): void {
        $email = trim((string)($_POST['email'] ?? ''));
        $password = str_replace(' ', '', (string)($_POST['password'] ?? ''));
        if (!csrf_valid()) {
            flash('error', 'Session expirée, veuillez réessayer.');
            return;
        }
        if (!validEmail($email) || strlen($password) !== 16) {
            flash('error', "Saisissez une adresse Gmail et le mot de passe d'application de 16 caractères.");
            return;
        }
        if (!extension_loaded('openssl')) {
            flash('error', 'Activez extension=openssl dans php.ini (XAMPP), puis redémarrez Apache.');
            return;
        }
        $old = is_file($file) ? (string)file_get_contents($file) : null;
        $this->write($file, "<?php\nreturn " . var_export(['mode' => 'smtp', 'user' => $email, 'password' => $password, 'from' => $email], true) . ";\n");
        if (Mailer::send($email, 'Test e-mail TuniQuest', 'La configuration fonctionne.')) {
            flash('success', "E-mail de test envoyé à $email.");
            return;
        }
        // l'ancien réglage revient : les codes de connexion continuent de partir
        if ($old !== null) {
            $this->write($file, $old);
        } else {
            unlink($file);
        }
        flash('error', "Échec de l'envoi : vérifiez l'adresse, le mot de passe d'application et la connexion Internet. Réglage non enregistré.");
    }

    private function write(string $file, string $content): void {
        file_put_contents($file, $content);
        if (function_exists('opcache_invalidate')) {
            opcache_invalidate($file, true);
        }
    }
}
