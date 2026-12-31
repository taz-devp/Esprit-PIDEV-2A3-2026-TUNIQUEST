<?php
/** Restaurants : liste et fiche (front-office), CRUD (back-office ADMIN). */
class RestaurantController extends Controller {
    private Restaurant $restaurantModel;

    public function __construct() {
        $this->restaurantModel = new Restaurant();
    }

    /** Front : catalogue des restaurants, filtre par ville. */
    public function index(): void {
        $city = is_string($_GET['city'] ?? null) ? trim($_GET['city']) : '';
        $cities = $this->restaurantModel->cities();
        $city = in_array($city, $cities, true) ? $city : '';

        $this->page = 'restaurants';
        $this->title = 'Restaurants | TUNIQUEST';
        $this->render('restaurants', ['restaurants' => $this->restaurantModel->getAll($city), 'cities' => $cities, 'city' => $city]);
    }

    /** Front : fiche d'un restaurant avec ses tables reservables. */
    public function show(): void {
        $restaurant = $this->restaurantModel->findById((int)($_GET['id'] ?? 0));
        if (!$restaurant) {
            flash('error', "Restaurant introuvable.");
            redirect('restaurants');
        }
        $this->page = 'restaurants';
        $this->title = $restaurant['name'] . ' | TUNIQUEST';
        $this->render('restaurant_show', ['restaurant' => $restaurant, 'rooms' => $this->restaurantModel->rooms((int)$restaurant['id'])]);
    }

    /** Back : CRUD. */
    public function admin(): void {
        $adminId = $this->requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost($adminId);
        }
        $this->page = 'admin-restaurants';
        $this->title = 'Gestion des restaurants | TUNIQUEST';
        $this->mode = 'back';
        $this->render('admin_restaurants', [
            'restaurants'  => $this->restaurantModel->getAll(),
            'editing' => !empty($_GET['edit']) ? $this->restaurantModel->findById((int)$_GET['edit']) : null,
        ]);
    }

    private function handlePost(int $adminId): void {
        if (!csrf_valid()) {
            flash('error', "Session expirée, veuillez réessayer.");
            redirect('admin-restaurants');
        }
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['restaurant_id'] ?? 0);
        $user = new User();

        if ($action === 'delete_restaurant') {
            if ($this->restaurantModel->rooms($id)) {
                flash('error', "Suppression impossible : ce restaurant a des tables. Supprimez-les ou détachez-les d'abord.");
            } else {
                $this->restaurantModel->delete($id);
                $user->addHistory($adminId, 'RESTAURANT_DELETE', "Restaurant #$id supprimé");
                flash('success', "Restaurant supprimé.");
            }
            redirect('admin-restaurants');
        }

        if ($action === 'create_restaurant' || $action === 'update_restaurant') {
            [$error, $data] = $this->validate($_POST);
            if (!$error && $action === 'update_restaurant' && !$this->restaurantModel->findById($id)) {
                $error = "Restaurant introuvable.";
            }
            if ($error) {
                flash('error', $error);
                redirect($action === 'update_restaurant' ? 'admin-restaurants&edit=' . $id : 'admin-restaurants');
            }
            if ($action === 'create_restaurant') {
                $this->restaurantModel->create($data);
                $user->addHistory($adminId, 'RESTAURANT_CREATE', "Restaurant « {$data['name']} » ajouté");
                flash('success', "Restaurant ajouté.");
            } else {
                $this->restaurantModel->update($id, $data);
                $user->addHistory($adminId, 'RESTAURANT_UPDATE', "Restaurant #$id modifié");
                flash('success', "Restaurant modifié.");
            }
            redirect('admin-restaurants');
        }

        flash('error', "Action inconnue.");
        redirect('admin-restaurants');
    }

    /** Retourne [message d'erreur|null, donnees nettoyees]. */
    private function validate(array $in): array {
        $d = [];
        foreach (['name', 'city', 'cuisine', 'address', 'phone', 'website', 'description', 'image_url'] as $k) {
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
        if (mb_strlen($d['cuisine']) > 100) {
            return ["Cuisine : 100 caractères maximum.", []];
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
        return [null, $d];
    }
}
