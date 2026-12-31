<?php
/** Hotels : liste et fiche (front-office), CRUD (back-office ADMIN). */
class HotelController extends Controller {
    private Hotel $hotelModel;

    public function __construct() {
        $this->hotelModel = new Hotel();
    }

    /** Front : catalogue des hotels, filtre par ville. */
    public function index(): void {
        $city = is_string($_GET['city'] ?? null) ? trim($_GET['city']) : '';
        $cities = $this->hotelModel->cities();
        $city = in_array($city, $cities, true) ? $city : '';

        $this->page = 'hotels';
        $this->title = 'Hôtels | TUNIQUEST';
        $this->render('hotels', ['hotels' => $this->hotelModel->getAll($city), 'cities' => $cities, 'city' => $city]);
    }

    /** Front : fiche d'un hotel avec ses chambres reservables. */
    public function show(): void {
        $hotel = $this->hotelModel->findById((int)($_GET['id'] ?? 0));
        if (!$hotel) {
            flash('error', "Hôtel introuvable.");
            redirect('hotels');
        }
        $this->page = 'hotels';
        $this->title = $hotel['name'] . ' | TUNIQUEST';
        $this->render('hotel_show', ['hotel' => $hotel, 'rooms' => $this->hotelModel->rooms((int)$hotel['id'])]);
    }

    /** Back : CRUD. */
    public function admin(): void {
        $adminId = $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost($adminId);
        }
        $this->page = 'admin-hotels';
        $this->title = 'Gestion des hôtels | TUNIQUEST';
        $this->mode = 'back';
        $this->render('admin_hotels', [
            'hotels'  => $this->hotelModel->getAll(),
            'editing' => !empty($_GET['edit']) ? $this->hotelModel->findById((int)$_GET['edit']) : null,
        ]);
    }

    private function handlePost(int $adminId): void {
        if (!csrf_valid()) {
            flash('error', "Session expirée, veuillez réessayer.");
            redirect('admin-hotels');
        }
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['hotel_id'] ?? 0);
        $user = new User();

        if ($action === 'delete_hotel') {
            if ($this->hotelModel->rooms($id)) {
                flash('error', "Suppression impossible : cet hôtel a des chambres. Supprimez-les ou détachez-les d'abord.");
            } else {
                $this->hotelModel->delete($id);
                $user->addHistory($adminId, 'HOTEL_DELETE', "Hôtel #$id supprimé");
                flash('success', "Hôtel supprimé.");
            }
            redirect('admin-hotels');
        }

        if ($action === 'create_hotel' || $action === 'update_hotel') {
            [$error, $data] = $this->validate($_POST);
            if (!$error && $action === 'update_hotel' && !$this->hotelModel->findById($id)) {
                $error = "Hôtel introuvable.";
            }
            if ($error) {
                flash('error', $error);
                redirect($action === 'update_hotel' ? 'admin-hotels&edit=' . $id : 'admin-hotels');
            }
            if ($action === 'create_hotel') {
                $this->hotelModel->create($data);
                $user->addHistory($adminId, 'HOTEL_CREATE', "Hôtel « {$data['name']} » ajouté");
                flash('success', "Hôtel ajouté.");
            } else {
                $this->hotelModel->update($id, $data);
                $user->addHistory($adminId, 'HOTEL_UPDATE', "Hôtel #$id modifié");
                flash('success', "Hôtel modifié.");
            }
            redirect('admin-hotels');
        }

        flash('error', "Action inconnue.");
        redirect('admin-hotels');
    }

    /** Retourne [message d'erreur|null, donnees nettoyees]. */
    private function validate(array $in): array {
        $d = [];
        foreach (['name', 'city', 'stars', 'address', 'phone', 'website', 'description', 'image_url'] as $k) {
            $d[$k] = is_string($in[$k] ?? null) ? trim($in[$k]) : '';
        }
        [$photoError, $photo] = uploadedImage();
        if ($photoError) {
            return [$photoError, []];
        }
        if ($photo !== '') {
            $d['image_url'] = $photo;
        }
        if (mb_strlen($d['name']) < 2 || mb_strlen($d['name']) > 150) {
            return ["Nom : entre 2 et 150 caractères.", []];
        }
        if (mb_strlen($d['city']) < 2 || mb_strlen($d['city']) > 100) {
            return ["Ville : entre 2 et 100 caractères.", []];
        }
        if ($d['stars'] !== '' && !in_array($d['stars'], ['1', '2', '3', '4', '5'], true)) {
            return ["Le nombre d'étoiles doit être entre 1 et 5.", []];
        }
        if (mb_strlen($d['address']) > 255) {
            return ["Adresse trop longue (255 max).", []];
        }
        if (!validPhone($d['phone'])) {
            return ["Téléphone invalide (8 à 15 chiffres).", []];
        }
        foreach (['website', 'image_url'] as $k) {
            if ($d[$k] !== '' && !($k === 'image_url' && isUploadedPath($d[$k])) && (!preg_match('#^https?://#i', $d[$k]) || !filter_var($d[$k], FILTER_VALIDATE_URL) || mb_strlen($d[$k]) > 255)) {
                return ["URL invalide (http:// ou https://, 255 caractères max).", []];
            }
        }
        if (mb_strlen($d['description']) < 10 || mb_strlen($d['description']) > 2000) {
            return ["La description doit contenir entre 10 et 2000 caractères.", []];
        }
        $d['stars'] = $d['stars'] === '' ? null : (int)$d['stars'];
        return [null, $d];
    }
}
