<?php
/** Back-office ADMIN : CRUD des codes promo. */
class PromoController extends Controller {
    private PromoCode $promoModel;

    public function __construct() {
        $this->promoModel = new PromoCode();
    }

    public function index(): void {
        $adminId = $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost($adminId);
        }
        $this->page = 'admin-promos';
        $this->title = 'Codes promo | TUNIQUEST';
        $this->mode = 'back';
        $this->render('admin_promos', [
            'promos'  => $this->promoModel->getAll(),
            'editing' => !empty($_GET['edit']) ? $this->promoModel->findById((int)$_GET['edit']) : null,
        ]);
    }

    private function handlePost(int $adminId): void {
        if (!csrf_valid()) {
            flash('error', "Session expirée, veuillez réessayer.");
            redirect('admin-promos');
        }
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['promo_id'] ?? 0);

        if ($action === 'delete_promo') {
            $this->promoModel->delete($id);
            (new User())->addHistory($adminId, 'PROMO_DELETE', "Code promo #$id supprimé");
            flash('success', "Code promo supprimé.");
        } elseif ($action === 'create_promo' || $action === 'update_promo') {
            [$error, $data] = $this->validate($_POST);
            $same = $error ? null : $this->promoModel->findByCode($data['code']);
            if ($same && ($action === 'create_promo' || (int)$same['id'] !== $id)) {
                $error = "Ce code existe déjà.";
            }
            if ($error) {
                flash('error', $error);
                redirect($action === 'update_promo' ? 'admin-promos&edit=' . $id : 'admin-promos');
            }
            $action === 'create_promo' ? $this->promoModel->create($data) : $this->promoModel->update($id, $data);
            (new User())->addHistory($adminId, 'PROMO_SAVE', "Code promo {$data['code']} enregistré");
            flash('success', "Code promo enregistré.");
        }
        redirect('admin-promos');
    }

    private function validate(array $in): array {
        $code = strtoupper(trim((string)($in['code'] ?? '')));
        $percent = (int)($in['percent'] ?? 0);
        $max = (int)($in['max_uses'] ?? 0);
        $date = parseDateTimeInput((string)($in['expires_on'] ?? ''));

        if (!preg_match('/^[A-Z0-9]{3,30}$/', $code)) {
            return ["Code : 3 à 30 lettres ou chiffres, sans espaces.", []];
        }
        if ($percent < 1 || $percent > 90) {
            return ["La remise doit être entre 1 et 90 %.", []];
        }
        if ($max < 1 || $max > 100000) {
            return ["Nombre d'utilisations : entre 1 et 100000.", []];
        }
        if (!$date) {
            return ["Date d'expiration invalide.", []];
        }
        return [null, [
            'code' => $code, 'percent' => $percent, 'max_uses' => $max,
            'expires_on' => $date->format('Y-m-d'), 'active' => empty($in['active']) ? 0 : 1,
        ]];
    }
}
