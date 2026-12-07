<?php
/**
 * Module Smart Reservation.
 *  - Front-office (tout utilisateur connecte) : book (reserver), mine (mes reservations), availability (JSON)
 *  - Back-office  (ADMIN uniquement)          : index (gerer / accepter / refuser les reservations)
 */
class ReservationController extends Controller {
    private Reservation $reservationModel;
    private Resource $resourceModel;

    public function __construct() {
        $this->reservationModel = new Reservation();
        $this->resourceModel = new Resource();
    }

    // =====================================================================
    //  FRONT-OFFICE
    // =====================================================================

    /**
     * Reservation depuis le modal "Reserver".
     * Non connecte : la demande est gardee en session, l'utilisateur se connecte, puis elle est enregistree.
     */
    public function book(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_valid()) {
                flash('error', "Session expirée, veuillez réessayer.");
                redirect('rooms');
            }
            $input = [
                'resource_id' => (int)($_POST['resource_id'] ?? 0),
                'start_date'  => trim($_POST['start_date'] ?? ''),
                'end_date'    => trim($_POST['end_date'] ?? ''),
                'quantity'    => (int)($_POST['quantity'] ?? 1),
            ];
        } elseif (!empty($_SESSION['pending_booking'])) {
            $input = $_SESSION['pending_booking'];
        } else {
            redirect('rooms');
        }

        if (empty($_SESSION['user_id'])) {
            $_SESSION['pending_booking'] = $input;
            flash('info', 'Connectez-vous pour confirmer votre réservation.');
            redirect('login');
        }

        $userId = $this->requireAuth();
        unset($_SESSION['pending_booking']);

        [$error, $success, $newId] = $this->createReservation($userId, $input);
        if ($error) {
            flash('error', $error);
            redirect('rooms');
        }
        flash('success', $success);
        redirect('payment&id=' . $newId);   // la place est bloquee 5 minutes : on passe au paiement
    }

    /** Mes reservations (front-office) + annulation. */
    public function mine(): void {
        $userId = $this->requireAuth();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = $_POST['action'] ?? '';
            $rid = (int)($_POST['reservation_id'] ?? 0);
            if (!csrf_valid()) {
                flash('error', "Session expirée, veuillez réessayer.");
            } elseif ($action === 'cancel_reservation') {
                if ($this->reservationModel->cancel($rid, $userId, false)) {
                    flash('success', "Réservation annulée. La quantité a été restituée au stock.");
                } else {
                    flash('error', "Annulation impossible : réservation introuvable, déjà terminée ou déjà commencée.");
                }
            } elseif ($action === 'delete_reservation') {
                if ($this->reservationModel->deleteIfAllowed($rid, $userId, false)) {
                    (new User())->addHistory($userId, 'RESERVATION_DELETE', "Réservation #$rid supprimée");
                    flash('success', "Réservation supprimée de votre historique.");
                } else {
                    flash('error', "Suppression impossible : seules les réservations terminées, annulées, refusées ou expirées peuvent être supprimées.");
                }
            }
            redirect('my-reservations');
        }

        $this->reservationModel->markExpired();
        $this->page = 'my-reservations';
        $this->title = 'Mes réservations | TUNIQUEST';
        $this->mode = 'front';
        $this->render('my_reservations', ['reservations' => $this->reservationModel->getByUser($userId)]);
    }

    /**
     * Page de paiement. La place est bloquee 5 minutes (expire_at) :
     *  - paiement reussi dans le delai  -> la demande passe 'En attente' (validation admin)
     *  - delai depasse / annulation     -> la reservation est liberee, la place redevient disponible
     * Paiement SIMULE (aucune banque reelle, aucune donnee de carte n'est stockee).
     */
    public function payment(): void {
        $userId = $this->requireAuth();
        $id = (int)($_GET['id'] ?? $_POST['reservation_id'] ?? 0);

        $this->reservationModel->markExpired();
        $r = $this->reservationModel->findForUser($id, $userId);
        if (!$r) {
            flash('error', "Réservation introuvable.");
            redirect('my-reservations');
        }
        if ($r['status'] === Reservation::EXPIRED) {
            flash('error', "Le délai de " . Reservation::HOLD_MINUTES . " minutes est dépassé : la réservation a été annulée et la place libérée.");
            redirect('rooms');
        }
        if ($r['status'] !== Reservation::AWAITING_PAYMENT) {
            flash('info', "Cette réservation n'attend plus de paiement (statut : " . $r['status'] . ").");
            redirect('my-reservations');
        }

        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_valid()) {
                $error = "Session expirée, veuillez réessayer.";
            } elseif (($_POST['action'] ?? '') === 'cancel_hold') {
                $this->reservationModel->cancel($id, $userId, false);
                flash('success', "Réservation annulée : la place est de nouveau disponible.");
                redirect('rooms');
            } else {
                $error = $this->validateCard($_POST);
                if (!$error) {
                    $digits = preg_replace('/\D/', '', $_POST['card_number']);
                    if ($digits === '4000000000000002') {   // carte de test "refusee"
                        $error = "Paiement refusé par la banque. Utilisez une autre carte avant la fin du délai.";
                    } else {
                        $ref = 'TQ-' . strtoupper(bin2hex(random_bytes(4)));
                        if ($this->reservationModel->markPaid($id, $userId, $ref)) {
                            (new User())->addHistory($userId, 'PAYMENT', "Paiement de " . number_format((float)$r['amount'], 2) . " TND accepté (réf $ref) pour la réservation #$id");
                            flash('success', "Paiement accepté (réf $ref). Votre réservation est confirmée.");
                            redirect('my-reservations');
                        }
                        flash('error', "Le délai de " . Reservation::HOLD_MINUTES . " minutes est dépassé : la réservation a été libérée.");
                        redirect('rooms');
                    }
                }
            }
        }

        $this->page = 'payment';
        $this->title = 'Paiement | TUNIQUEST';
        $this->mode = 'front';
        $this->render('payment', [
            'r'           => $r,
            'secondsLeft' => max(0, strtotime($r['expire_at']) - time()),
            'error'       => $error,
        ]);
    }

    /** Validation du formulaire de carte. Retourne un message d'erreur ou null. */
    private function validateCard(array $in): ?string {
        $holder = trim($in['card_holder'] ?? '');
        $number = preg_replace('/\D/', '', $in['card_number'] ?? '');
        $expiry = trim($in['card_expiry'] ?? '');
        $cvc    = trim($in['card_cvc'] ?? '');

        if (mb_strlen($holder) < 3) {
            return "Nom du titulaire invalide.";
        }
        // Projet universitaire (paiement simule) : pas de verification Luhn, un numero saisi suffit.
        if ($number === '') {
            return "Veuillez saisir un numéro de carte.";
        }
        if (!preg_match('#^(0[1-9]|1[0-2])\s*/\s*(\d{2})$#', $expiry, $mm)) {
            return "Date d'expiration invalide (format MM/AA).";
        }
        $expiresAt = DateTimeImmutable::createFromFormat('!Y-m-d', '20' . $mm[2] . '-' . $mm[1] . '-01')->modify('last day of this month 23:59:59');
        if ($expiresAt < new DateTimeImmutable('now')) {
            return "Cette carte est expirée.";
        }
        if (!preg_match('/^\d{3,4}$/', $cvc)) {
            return "Code de sécurité (CVC) invalide.";
        }
        return null;
    }

    /** JSON : places disponibles pour une ressource sur un creneau (appel AJAX du modal "Reserver"). */
    public function availability(): void {
        header('Content-Type: application/json; charset=utf-8');
        $input = [
            'resource_id' => (int)($_GET['resource_id'] ?? 0),
            'start_date'  => trim($_GET['start_date'] ?? ''),
            'end_date'    => trim($_GET['end_date'] ?? ''),
            'quantity'    => max(1, (int)($_GET['quantity'] ?? 1)),
        ];
        [$error, $data] = $this->validateBooking($input);
        if ($error) {
            echo json_encode(['ok' => false, 'available' => null, 'message' => $error]);
            return;
        }

        $resource = $this->resourceModel->findById($data['resource_id']);
        if (!$resource || $resource['status'] !== 'Disponible') {
            echo json_encode(['ok' => false, 'available' => 0, 'message' => "Ressource indisponible."]);
            return;
        }

        // Smart Check - collision (seulement si l'utilisateur est connecte)
        if (!empty($_SESSION['user_id'])) {
            $clash = $this->reservationModel->findUserCollision((int)$_SESSION['user_id'], $data['resource_id'], $data['start_date'], $data['end_date']);
            if ($clash) {
                echo json_encode(['ok' => false, 'available' => null, 'message' => $this->collisionMessage($clash)]);
                return;
            }
        }

        $available = max(0, (int)$resource['total_qty'] - $this->reservationModel->reservedQty($data['resource_id'], $data['start_date'], $data['end_date']));
        if ($available === 0) {
            $message = "Aucune place disponible sur ce créneau.";
        } elseif ($data['quantity'] > $available) {
            $message = "Seulement $available place(s) disponible(s) sur ce créneau.";
        } else {
            $message = "$available place(s) disponible(s) sur ce créneau.";
        }
        if ($data['quantity'] > $available) {
            $message .= $this->suggestionText($resource, $data);
        }
        echo json_encode(['ok' => $data['quantity'] <= $available, 'available' => $available, 'message' => $message]);
    }

    // =====================================================================
    //  BACK-OFFICE (ADMIN)
    // =====================================================================

    /** Gestion des reservations : liste globale, accepter / refuser / annuler. */
    public function index(): void {
        $adminId = $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handleAdminAction($adminId);
            redirect('reservations');
        }

        $this->reservationModel->markExpired();

        $statuses = [Reservation::AWAITING_PAYMENT, Reservation::PENDING, Reservation::CONFIRMED, Reservation::REJECTED, Reservation::CANCELLED, Reservation::EXPIRED];
        $filter = $_GET['status'] ?? '';
        $filter = in_array($filter, $statuses, true) ? $filter : null;

        $this->page = 'reservations';
        $this->title = 'Gestion des réservations | TUNIQUEST';
        $this->mode = 'back';
        $this->render('reservations', [
            'reservations' => $this->reservationModel->getAllWithDetails($filter),
            'counts'       => $this->reservationModel->countByStatus(null),
            'statuses'     => $statuses,
            'filter'       => $filter,
        ]);
    }

    /** Back-office (ADMIN) : paiements encaisses + total. */
    public function payments(): void {
        $this->requireAdmin();
        $this->reservationModel->markExpired();
        $this->page = 'payments';
        $this->title = 'Paiements | TUNIQUEST';
        $this->mode = 'back';
        $this->render('admin_payments', [
            'payments' => $this->reservationModel->getPayments(),
            'summary'  => $this->reservationModel->paymentsSummary(),
        ]);
    }

    private function handleAdminAction(int $adminId): void {
        if (!csrf_valid()) {
            flash('error', "Session expirée, veuillez réessayer.");
            return;
        }
        $id = (int)($_POST['reservation_id'] ?? 0);
        $user = new User();

        switch ($_POST['action'] ?? '') {
            case 'approve':
                $target = $this->reservationModel->findById($id);
                if ($this->reservationModel->approve($id)) {
                    $user->addHistory($adminId, 'RESERVATION_APPROVE', "Réservation #$id acceptée");
                    if ($target) {
                        $user->addHistory((int)$target['user_id'], 'RESERVATION_ACCEPTED', "Votre réservation #$id a été acceptée");
                    }
                    flash('success', "Réservation #$id acceptée.");
                } else {
                    flash('error', "Impossible d'accepter #$id : elle n'est plus en attente (traitée ou expirée).");
                }
                break;
            case 'reject':
                $reason = trim($_POST['message'] ?? '') ?: 'Pas de place disponible sur ce créneau.';
                $target = $this->reservationModel->findById($id);
                if ($this->reservationModel->reject($id, $reason)) {
                    $user->addHistory($adminId, 'RESERVATION_REJECT', "Réservation #$id refusée");
                    if ($target) {   // notification dans l'activite recente de l'utilisateur
                        $user->addHistory((int)$target['user_id'], 'RESERVATION_REFUSED', "Votre réservation #$id a été refusée : $reason");
                    }
                    flash('success', "Réservation #$id refusée (l'utilisateur verra le motif). La quantité est restituée au stock.");
                } else {
                    flash('error', "Impossible de refuser #$id : elle n'est plus en attente.");
                }
                break;
            case 'delete':
                if ($this->reservationModel->deleteIfAllowed($id, $adminId, true)) {
                    $user->addHistory($adminId, 'RESERVATION_DELETE', "Réservation #$id supprimée par l'admin");
                    flash('success', "Réservation #$id supprimée.");
                } else {
                    flash('error', "Suppression impossible : annulez d'abord une réservation encore active.");
                }
                break;
            case 'cancel':
                if ($this->reservationModel->cancel($id, $adminId, true)) {
                    $user->addHistory($adminId, 'RESERVATION_CANCEL', "Réservation #$id annulée par l'admin");
                    flash('success', "Réservation #$id annulée. La quantité est restituée au stock.");
                } else {
                    flash('error', "Impossible d'annuler #$id.");
                }
                break;
            default:
                flash('error', "Action inconnue.");
        }
    }

    // =====================================================================
    //  Regles metier
    // =====================================================================

    /**
     * Valide la saisie et normalise les dates ('Y-m-d H:i:s').
     * Retourne [message d'erreur|null, donnees normalisees].
     */
    private function validateBooking(array $input): array {
        $resourceId = (int)($input['resource_id'] ?? 0);
        $qty        = (int)($input['quantity'] ?? 1);

        if ($resourceId <= 0) {
            return ["Veuillez choisir une ressource.", []];
        }
        $start = parseDateTimeInput((string)($input['start_date'] ?? ''));
        $end   = parseDateTimeInput((string)($input['end_date'] ?? ''));
        if (!$start || !$end) {
            return ["Dates ou heures invalides.", []];
        }

        $now = new DateTimeImmutable('now');
        if ($start < $now->modify('-5 minutes')) {
            return ["Le début de la réservation ne peut pas être dans le passé.", []];
        }
        if ($end <= $start) {
            return ["La date/heure de fin doit être postérieure au début.", []];
        }
        $seconds = $end->getTimestamp() - $start->getTimestamp();
        if ($seconds < Reservation::MIN_MINUTES * 60) {
            return ["La durée minimale d'une réservation est de " . Reservation::MIN_MINUTES . " minutes.", []];
        }
        if ($seconds > Reservation::MAX_DAYS * 86400) {
            return ["La durée maximale d'une réservation est de " . Reservation::MAX_DAYS . " jours.", []];
        }
        if ($start > $now->modify('+' . Reservation::MAX_ADVANCE_DAYS . ' days')) {
            return ["Vous ne pouvez pas réserver plus d'un an à l'avance.", []];
        }
        if ($qty < 1) {
            return ["La quantité minimale est de 1.", []];
        }

        return [null, [
            'resource_id' => $resourceId,
            'start_date'  => $start->format('Y-m-d H:i:s'),
            'end_date'    => $end->format('Y-m-d H:i:s'),
            'quantity'    => $qty,
        ]];
    }

    /** Valide et enregistre une reservation. Retourne [message d'erreur|null, message de succes|null]. */
    private function createReservation(int $userId, array $input): array {
        [$error, $data] = $this->validateBooking($input);
        if ($error) {
            return [$error, null, null];
        }

        $resource = $this->resourceModel->findById($data['resource_id']);
        if (!$resource || ($resource['status'] ?? '') !== 'Disponible') {
            return ["Ressource indisponible.", null, null];
        }
        if ($data['quantity'] > (int)$resource['total_qty']) {
            return ["Quantité demandée supérieure au stock total (" . (int)$resource['total_qty'] . ").", null, null];
        }

        // Smart Check - collision : meme type de ressource, ressource differente, meme moment.
        $clash = $this->reservationModel->findUserCollision($userId, $data['resource_id'], $data['start_date'], $data['end_date']);
        if ($clash) {
            return [$this->collisionMessage($clash), null, null];
        }

        // Reservation acceptee seulement s'il reste assez de places sur ce creneau (stock total - reservations
        // actives qui se chevauchent). Un meme utilisateur peut avoir des creneaux qui se chevauchent
        // tant qu'il reste du stock.
        $result = $this->reservationModel->createIfAvailable($data + [
            'user_id'          => $userId,
            'reservation_date' => date('Y-m-d'),
        ]);

        if (!$result['ok']) {
            $msg = $result['available'] > 0
                ? "Il ne reste que " . $result['available'] . " place(s) disponible(s) sur ce créneau."
                : "Aucune place disponible sur ce créneau.";
            return [$msg . $this->suggestionText($resource, $data), null, null];
        }
        return [null, "Place bloquée pendant " . Reservation::HOLD_MINUTES . " minutes : finalisez le paiement pour confirmer votre demande.", $result['id']];
    }

    // =====================================================================
    //  UPDATE d'une reservation (front-office : la sienne / back-office : toutes)
    // =====================================================================

    /** Front-office : modifier une de MES reservations (dates / quantite). */
    public function edit(): void {
        $userId = $this->requireAuth();
        $this->reservationModel->markExpired();
        $id = (int)($_GET['id'] ?? $_POST['reservation_id'] ?? 0);
        $r = $this->reservationModel->findWithDetails($id);

        if (!$r || (int)$r['user_id'] !== $userId) {
            flash('error', "Réservation introuvable.");
            redirect('my-reservations');
        }
        if (!Reservation::isEditable($r, false)) {
            flash('error', "Cette réservation ne peut plus être modifiée (déjà commencée, terminée ou délai de paiement dépassé).");
            redirect('my-reservations');
        }

        $error = null;
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_valid()) {
                $error = "Session expirée, veuillez réessayer.";
            } else {
                $error = $this->updateReservation($r, $_POST, $userId);
                if (!$error) {
                    flash('success', "Réservation #$id modifiée.");
                    redirect('my-reservations');
                }
            }
            $old = $_POST;
        }

        $this->page = 'my-reservations';
        $this->title = 'Modifier ma réservation | TUNIQUEST';
        $this->mode = 'front';
        $this->render('reservation_edit', ['r' => $r, 'error' => $error, 'old' => $old]);
    }

    /** Back-office (ADMIN) : modifier n'importe quelle reservation active. */
    public function adminEdit(): void {
        $adminId = $this->requireAdmin();
        $this->reservationModel->markExpired();
        $id = (int)($_GET['id'] ?? $_POST['reservation_id'] ?? 0);
        $r = $this->reservationModel->findWithDetails($id);

        if (!$r) {
            flash('error', "Réservation introuvable.");
            redirect('reservations');
        }
        if (!Reservation::isEditable($r, true)) {
            flash('error', "Cette réservation ne peut plus être modifiée (terminée, annulée, refusée ou expirée).");
            redirect('reservations');
        }

        $error = null;
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!csrf_valid()) {
                $error = "Session expirée, veuillez réessayer.";
            } else {
                $error = $this->updateReservation($r, $_POST, $adminId);
                if (!$error) {
                    flash('success', "Réservation #$id modifiée.");
                    redirect('reservations');
                }
            }
            $old = $_POST;
        }

        $this->page = 'reservations';
        $this->title = 'Modifier une réservation | TUNIQUEST';
        $this->mode = 'back';
        $this->render('admin_reservation_edit', ['r' => $r, 'error' => $error, 'old' => $old]);
    }

    /**
     * Valide et applique la modification (memes regles que la creation : dates, stock, collision).
     * Retourne un message d'erreur, ou null si la modification est enregistree.
     */
    private function updateReservation(array $r, array $input, int $actorId): ?string {
        [$error, $data] = $this->validateBooking([
            'resource_id' => (int)$r['resource_id'],
            'start_date'  => trim($input['start_date'] ?? ''),
            'end_date'    => trim($input['end_date'] ?? ''),
            'quantity'    => (int)($input['quantity'] ?? 0),
        ]);
        if ($error) {
            return $error;
        }

        $resource = $this->resourceModel->findById((int)$r['resource_id']);
        if (!$resource || ($resource['status'] ?? '') !== 'Disponible') {
            return "Ressource indisponible.";
        }
        if ($data['quantity'] > (int)$resource['total_qty']) {
            return "Quantité demandée supérieure au stock total (" . (int)$resource['total_qty'] . ").";
        }

        $clash = $this->reservationModel->findUserCollision((int)$r['user_id'], (int)$r['resource_id'], $data['start_date'], $data['end_date'], (int)$r['id']);
        if ($clash) {
            return $this->collisionMessage($clash);
        }

        $result = $this->reservationModel->updateSlot($r, $data);
        if (!$result['ok']) {
            $msg = $result['available'] > 0
                ? "Il ne reste que " . $result['available'] . " place(s) disponible(s) sur ce créneau."
                : "Aucune place disponible sur ce créneau.";
            return $msg . $this->suggestionText($resource, $data);
        }

        $user = new User();
        $user->addHistory($actorId, 'RESERVATION_UPDATE', "Réservation #{$r['id']} modifiée");
        if ($actorId !== (int)$r['user_id']) {
            $user->addHistory((int)$r['user_id'], 'RESERVATION_UPDATED', "Votre réservation #{$r['id']} a été modifiée par l'administrateur");
        }
        return null;
    }

    private function collisionMessage(array $clash): string {
        return "Collision détectée : vous avez déjà « " . $clash['name'] . " » (même type de ressource) du "
             . fmtDateTime($clash['start_date']) . " au " . fmtDateTime($clash['end_date'])
             . ". Une personne ne peut pas utiliser deux ressources du même type en même temps : choisissez un autre créneau.";
    }

    /** Phrase de suggestion du prochain creneau libre (ou vide). */
    private function suggestionText(array $resource, array $data): string {
        $slot = $this->reservationModel->suggestNextSlot(
            (int)$resource['id'], (int)$resource['total_qty'], $data['start_date'], $data['end_date'], $data['quantity']
        );
        return $slot
            ? " Prochain créneau disponible : " . fmtDateTime($slot[0]) . " → " . fmtDateTime($slot[1]) . "."
            : " Aucun créneau libre dans les 7 prochains jours.";
    }
}
