<?php
/** Back-office (ADMIN uniquement) : catalogue des ressources - ajout, modification, suppression. */
class ResourceController extends Controller {
    private Resource $resourceModel;
    private Reservation $reservationModel;

    public function __construct() {
        $this->resourceModel = new Resource();
        $this->reservationModel = new Reservation();
    }

    public function index(): void {
        $adminId = $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost($adminId);
        }

        $resources = $this->resourceModel->getAll();
        $editing = null;
        if (!empty($_GET['edit'])) {
            $editing = $this->resourceModel->findById((int)$_GET['edit']);
        }

        $this->page = 'resources';
        $this->title = 'Gestion des ressources | TUNIQUEST';
        $this->mode = 'back';
        $this->render('admin_resources', ['resources' => $resources, 'editing' => $editing, 'hotels' => (new Hotel())->getAll(), 'restaurants' => (new Restaurant())->getAll()]);
    }

    private function handlePost(int $adminId): void {
        if (!csrf_valid()) {
            flash('error', "Session expirée, veuillez réessayer.");
            redirect('resources');
        }
        $action = $_POST['action'] ?? '';
        $user = new User();

        if ($action === 'delete_resource') {
            $id = (int)($_POST['resource_id'] ?? 0);
            if ($this->reservationModel->peakReserved($id) > 0) {
                flash('error', "Suppression impossible : cette ressource a des réservations actives. Annulez-les ou passez la ressource en « Indisponible ».");
            } elseif ($this->reservationModel->hasPaymentsForResource($id)) {
                flash('error', "Suppression impossible : cette ressource a des paiements enregistrés. Passez-la en « Indisponible ».");
            } else {
                $this->resourceModel->delete($id);
                $user->addHistory($adminId, 'RESOURCE_DELETE', "Ressource #$id supprimée");
                flash('success', "Ressource supprimée du catalogue.");
            }
            redirect('resources');
        }

        if ($action === 'create_resource' || $action === 'update_resource') {
            $id = (int)($_POST['resource_id'] ?? 0);
            [$error, $data] = $this->validate($_POST);

            if (!$error && $action === 'update_resource') {
                if (!$this->resourceModel->findById($id)) {
                    $error = "Ressource introuvable.";
                } else {
                    // On ne peut pas descendre sous le pic de reservations deja acceptees/en attente.
                    $peak = $this->reservationModel->peakReserved($id);
                    if ($data['total_qty'] < $peak) {
                        $error = "Stock total trop bas : jusqu'à $peak unité(s) sont déjà réservées en même temps.";
                    }
                }
            }

            if ($error) {
                flash('error', $error);
                redirect($action === 'update_resource' ? 'resources&edit=' . $id : 'resources');
            }

            if ($action === 'create_resource') {
                $this->resourceModel->create($data);
                $user->addHistory($adminId, 'RESOURCE_CREATE', "Ressource « {$data['name']} » ajoutée");
                flash('success', "Ressource ajoutée au catalogue.");
            } else {
                $this->resourceModel->update($id, $data);
                $user->addHistory($adminId, 'RESOURCE_UPDATE', "Ressource #$id « {$data['name']} » modifiée");
                flash('success', "Ressource modifiée.");
            }
            redirect('resources');
        }

        flash('error', "Action inconnue.");
        redirect('resources');
    }

    /** Fiche dont le nom (le plus long) figure dans $name ; sinon le lien deja enregistre. */
    private function linkedId(array $places, string $name, int $current): int {
        $best = 0;
        $length = 0;
        foreach ($places as $p) {
            if (mb_strlen($p['name']) > $length && mb_stripos($name, $p['name']) !== false) {
                $best = (int)$p['id'];
                $length = mb_strlen($p['name']);
            }
        }
        return $best ?: $current;
    }

    /** Retourne [message d'erreur|null, donnees nettoyees]. */
    private function validate(array $in): array {
        $name  = trim($in['name'] ?? '');
        $type  = trim($in['type'] ?? '');
        $desc  = trim($in['description'] ?? '');
        $qty   = (int)($in['total_qty'] ?? 0);
        [$uploadError, $uploaded] = uploadedImage();
        if ($uploadError) {
            return [$uploadError, []];
        }
        $img   = $uploaded !== '' ? $uploaded : trim($in['image_url'] ?? '');
        $price = (float)str_replace(',', '.', trim((string)($in['price'] ?? '0')));
        $status = $in['status'] ?? 'Disponible';

        if ($name === '' || $type === '' || $desc === '') {
            return ["Nom, type et description sont obligatoires.", []];
        }
        if (mb_strlen($name) < 2 || mb_strlen($type) < 2) {
            return ["Nom et type : 2 caractères minimum.", []];
        }
        if (mb_strlen($name) > 150 || mb_strlen($type) > 100) {
            return ["Nom (150 max) ou type (100 max) trop long.", []];
        }
        if (mb_strlen($desc) < 10 || mb_strlen($desc) > 2000) {
            return ["La description doit contenir entre 10 et 2000 caractères.", []];
        }
        if (!isset($in['price']) || !is_numeric(str_replace(',', '.', trim((string)$in['price'])))) {
            return ["Le prix doit être un nombre valide.", []];
        }
        if ($qty < 1 || $qty > 1000) {
            return ["Le stock total doit être compris entre 1 et 1000.", []];
        }
        if ($price < 0 || $price > 100000) {
            return ["Le prix doit être compris entre 0 et 100000 TND.", []];
        }
        if (!in_array($status, ['Disponible', 'Indisponible'], true)) {
            return ["Statut invalide.", []];
        }
        if ($img !== '' && !isUploadedPath($img) && (!preg_match('#^https?://#i', $img) || filter_var($img, FILTER_VALIDATE_URL) === false || mb_strlen($img) > 255)) {
            return ["URL de l'image invalide (http:// ou https://, 255 caractères max).", []];
        }

        $old = (new Resource())->findById((int)($in['resource_id'] ?? 0));
        if (!isset(Resource::TYPES[$type]) && $type !== ($old['type'] ?? null)) {
            return ["Choisissez un type dans la liste.", []];
        }

        // Chambre / table : l'hotel ou le restaurant est retrouve grace a son nom ecrit dans « Nom ».
        $hotelId = $type === 'Hébergement / Hôtel' ? $this->linkedId((new Hotel())->getAll(), $name, (int)($old['hotel_id'] ?? 0)) : 0;
        $restaurantId = $type === 'Restaurant / Table' ? $this->linkedId((new Restaurant())->getAll(), $name, (int)($old['restaurant_id'] ?? 0)) : 0;
        if (($type === 'Hébergement / Hôtel' && !$hotelId) || ($type === 'Restaurant / Table' && !$restaurantId)) {
            return ["Écrivez dans « Nom » le nom exact de l'hôtel ou du restaurant (ajoutez-le d'abord), ex : Chambre double - Dar Said.", []];
        }

        return [null, [
            'restaurant_id' => $restaurantId ?: null,
            'hotel_id'    => $hotelId ?: null,
            'name'        => $name,
            'type'        => $type,
            'description' => $desc,
            'total_qty'   => $qty,
            'price'       => round($price, 2),
            'image_url'   => $img !== '' ? $img : 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=400&q=80',
            'status'      => $status,
        ]];
    }
}
