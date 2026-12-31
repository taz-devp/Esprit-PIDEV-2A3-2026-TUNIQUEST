<?php
/**
 * Module Smart Reservation.
 *  - Front-office (tout utilisateur connecte) : book (reserver), mine (mes reservations), availability (JSON)
 *  - Back-office  (ADMIN uniquement)          : index (gerer / accepter / refuser les reservations)
 */
class ReservationController extends Controller {
    private Reservation $reservationModel;
    private Resource $resourceModel;

    // Colonnes triables (cle dans l'URL => colonne SQL)
    private const SORT_MINE = ['id' => 'id', 'resource' => 'resource_name', 'start' => 'start_date', 'qty' => 'quantity', 'status' => 'status'];
    private const SORT_ADMIN = self::SORT_MINE + ['user' => 'user_name'];
    private const SORT_PAYMENTS = ['date' => 'paid_at', 'client' => 'user_name', 'resource' => 'resource_name', 'qty' => 'quantity', 'amount' => 'amount', 'status' => 'status'];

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
        $new = $this->reservationModel->findById((int)$newId);
        if ($new && $new['status'] === Reservation::CONFIRMED) {   // gratuit : pas de paiement
            redirect('my-reservations');
        }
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
        $this->render('my_reservations', ['reservations' => sortRows($this->reservationModel->getByUser($userId), self::SORT_MINE)]);
    }

    /**
     * Page de paiement. La place est bloquee 5 minutes (expire_at) :
     *  - paiement reussi dans le delai  -> la reservation passe 'Confirmée'
     *  - delai depasse / annulation     -> la reservation est liberee, la place redevient disponible
     * Deux modes (config/payment.php) :
     *  - 'konnect'    : page de paiement hebergee par Konnect, aucune carte ne passe par notre serveur
     *  - 'simulation' : formulaire de demonstration (cartes de test), aucune donnee de carte stockee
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

        $gateway = new PaymentGateway();

        // Retour de Konnect : on ne croit jamais l'URL, on demande le statut a l'API.
        if ($gateway->isHosted() && !empty($r['gateway_ref']) && empty($r['paid_at'])) {
            $outcome = $this->settleGatewayPayment($gateway, $r);
            if ($outcome === 'paid') {
                flash('success', "Paiement accepté (réf {$r['gateway_ref']}). Votre réservation est confirmée.");
                $this->backToTicket($r);
                redirect('my-reservations');
            }
            if ($outcome === 'late') {
                flash('error', "Paiement reçu après le délai : la place n'est plus réservée. Contactez-nous pour le remboursement (réf {$r['gateway_ref']}).");
                redirect('my-reservations');
            }
            if ($outcome === 'failed') {   // lien mort : on permet une nouvelle tentative
                $this->reservationModel->clearGatewayPayment($id);
                $r['gateway_ref'] = $r['gateway_url'] = null;
                flash('error', "Paiement refusé. Vous pouvez réessayer avant la fin du délai.");
            }
        }

        if ($r['status'] === Reservation::EXPIRED) {
            flash('error', "Paiement échoué : le délai de " . Reservation::HOLD_MINUTES . " minutes est dépassé, la place a été libérée.");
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
            } elseif (($_POST['action'] ?? '') === 'apply_promo') {
                $code = strtoupper(trim((string)($_POST['promo'] ?? '')));
                $_SESSION['promo_tries'] = ($_SESSION['promo_tries'] ?? 0) + 1;
                if ($_SESSION['promo_tries'] > 15) {
                    $error = "Trop d'essais de codes promo.";
                } else {
                    $error = (new PromoCode())->apply($code, $id, $userId);
                    if (!$error) {
                        flash('success', "Code promo appliqué.");
                        redirect('payment&id=' . $id);
                    }
                }
            } elseif ($gateway->isHosted()) {
                // Le montant vient TOUJOURS de la base, jamais du formulaire.
                $error = $this->startGatewayPayment($gateway, $r);
            } elseif (($_POST['action'] ?? '') === 'change_card') {
                unset($_SESSION['pay_otp']);
                redirect('payment&id=' . $id);
            } elseif (($_POST['action'] ?? '') === 'confirm_code') {
                $error = $this->confirmPaymentCode($r, $userId);
            } else {
                $error = $this->sendPaymentCode($r, $userId);
            }
        }

        $this->page = 'payment';
        $this->title = 'Paiement | TUNIQUEST';
        $this->mode = 'front';
        $this->render('payment', [
            'r'           => $r,
            'userEmail'   => (new User())->findById($userId)['email'] ?? '',
            'otpDest'    => $this->pendingCode($r) ? $this->maskDestination($_SESSION['pay_otp']['dest']) : null,
            'secondsLeft' => max(0, strtotime($r['expire_at']) - time()),
            'error'       => $error,
            'useGateway'  => $gateway->isHosted(),
            'gatewayName' => $gateway->name(),
        ]);
    }

    /** Front : recu, visible uniquement par le client qui a paye. */
    public function receipt(): void {
        $userId = $this->requireAuth();
        $r = $this->reservationModel->findForUser((int)($_GET['id'] ?? 0), $userId);
        if (!$r || empty($r['paid_at'])) {
            flash('error', "Reçu introuvable.");
            redirect('my-reservations');
        }
        $this->page = 'receipt';
        $this->title = 'Paiement vérifié | TUNIQUEST';
        $this->mode = 'front';
        $url = Ticket::url($this->reservationModel->ticketToken((int)$r['id']));
        $this->render('receipt', ['r' => $r, 'ticketUrl' => $url, 'qr' => Ticket::svg($url)]);
    }

    /** Ouverte par le scan du QR code. Si un ADMIN est connecte sur le telephone, l'entree est enregistree. */
    public function ticket(): void {
        $this->reservationModel->markExpired();
        $r = $this->reservationModel->findByTicket((string)($_GET['t'] ?? ''));
        $isAdmin = (($this->currentUser()['role'] ?? '') === 'admin');

        if (!$r || empty($r['paid_at']) || $r['status'] !== Reservation::CONFIRMED) {
            [$state, $message] = ['invalid', 'Billet non valide'];
        } elseif (strtotime($r['end_date']) < time()) {
            [$state, $message] = ['invalid', 'Billet expiré'];
        } elseif (!empty($r['checked_in_at'])) {
            [$state, $message] = ['used', 'Billet déjà utilisé le ' . fmtDateTime($r['checked_in_at'])];
        } elseif ($isAdmin && $this->reservationModel->checkIn((int)$r['id'])) {
            [$state, $message] = ['entered', 'Entrée validée'];
        } else {
            [$state, $message] = ['ok', 'Billet valide'];
        }

        header('Cache-Control: no-store');
        $this->page = 'ticket';
        $this->title = 'Contrôle du billet | TUNIQUEST';
        $this->mode = 'front';
        $this->render('ticket_check', ['r' => $r, 'state' => $state, 'message' => $message]);
    }

    /** Front : recu en PDF (seulement le client qui a paye). */
    public function receiptPdf(): void {
        $userId = $this->requireAuth();
        $r = $this->reservationModel->findForUser((int)($_GET['id'] ?? 0), $userId);
        if (!$r || empty($r['paid_at'])) {
            flash('error', "Reçu introuvable.");
            redirect('my-reservations');
        }
        $pdf = new Pdf('Billet électronique');
        $pdf->line($r['resource_name'], 18, true);
        $pdf->line('Client : ' . ($this->currentUser()['full_name'] ?? ''), 11);
        $pdf->table([150, 365], [
            ['Référence', $r['payment_ref']],
            ['Réservation', '#' . $r['id']],
            ['Quantité', $r['quantity']],
            ['Arrivée', fmtDateTime($r['start_date'])],
            ['Départ', fmtDateTime($r['end_date'])],
            ['Montant payé', number_format((float)$r['amount'], 3, '.', ' ') . ' TND'],
            ['Payé le', fmtDateTime($r['paid_at'])],
            ['Statut', $r['status']],
        ]);
        $pdf->qr(Ticket::matrix(Ticket::url($this->reservationModel->ticketToken((int)$r['id']))), 190);
        $pdf->line("Scannez ce code à l'arrivée pour vérifier le billet.", 11, true);
        $pdf->download('recu-' . (int)$r['id'] . '.pdf');
    }

    /** Front : mes reservations en PDF. */
    public function minePdf(): void {
        $userId = $this->requireAuth();
        $this->reservationModel->markExpired();
        $rows = array_map(fn(array $r): array => [
            $r['id'], $r['resource_name'], fmtDateTime($r['start_date']), fmtDateTime($r['end_date']), $r['quantity'], $r['status'],
        ], sortRows($this->reservationModel->getByUser($userId), self::SORT_MINE));
        $pdf = new Pdf('Mes réservations');
        $pdf->table([35, 160, 90, 90, 35, 105], $rows, ['#', 'Ressource', 'Début', 'Fin', 'Qté', 'Statut']);
        $pdf->download('mes-reservations.pdf');
    }

    /** Back-office : liste des reservations en PDF (meme filtre et meme tri que l'ecran). */
    public function indexPdf(): void {
        $this->requireAdmin();
        $this->reservationModel->markExpired();
        $status = (string)($_GET['status'] ?? '');
        $filter = in_array($status, [Reservation::AWAITING_PAYMENT, Reservation::PENDING, Reservation::CONFIRMED, Reservation::REJECTED, Reservation::CANCELLED, Reservation::EXPIRED], true) ? $status : null;
        $rows = array_map(fn(array $r): array => [
            $r['id'], $r['user_name'] . ' - ' . $r['user_email'], $r['resource_name'],
            fmtDateTime($r['start_date']), fmtDateTime($r['end_date']), $r['quantity'], $r['status'],
        ], sortRows($this->reservationModel->getAllWithDetails($filter), self::SORT_ADMIN));
        $pdf = new Pdf('Réservations' . ($filter ? " - $filter" : ''), true);
        $pdf->table([35, 210, 170, 95, 95, 35, 120], $rows, ['#', 'Utilisateur', 'Ressource', 'Début', 'Fin', 'Qté', 'Statut']);
        $pdf->line(count($rows) . ' réservation(s)', 9);
        $pdf->download('reservations.pdf');
    }

    /** Back-office : historique des paiements en PDF. */
    public function paymentsPdf(): void {
        $this->requireAdmin();
        $rows = array_map(fn(array $p): array => [
            $p['payment_ref'], fmtDateTime($p['paid_at']), $p['user_name'], $p['resource_name'], $p['quantity'],
            number_format((float)$p['amount'], 3, '.', ' ') . ' TND', $p['status'],
        ], sortRows($this->reservationModel->getPayments(), self::SORT_PAYMENTS));
        $pdf = new Pdf('Paiements', true);
        $pdf->table([110, 100, 140, 170, 35, 100, 105], $rows, ['Référence', 'Date', 'Client', 'Ressource', 'Qté', 'Montant', 'Statut']);
        $summary = $this->reservationModel->paymentsSummary();
        $pdf->line('Total encaissé (réservations confirmées) : ' . number_format($summary['total'], 3, '.', ' ') . ' TND', 11, true);
        $pdf->download('paiements.pdf');
    }

    /** Etape 1 : la carte est controlee puis un code a 6 chiffres est envoye au client. */
    private function sendPaymentCode(array $r, int $userId): ?string {
        $id = (int)$r['id'];
        $_POST['card_expiry'] = ($_POST['card_month'] ?? '') . '/' . ($_POST['card_year'] ?? '');
        if ($error = $this->validateCard($_POST)) {
            return $error;
        }
        $digits = preg_replace('/\D/', '', $_POST['card_number']);
        // Aucune banque n'est branchee : seules les cartes de demonstration passent, pour ne jamais recevoir une vraie carte.
        if (!in_array($digits, ['4242424242424242', '4000000000000002'], true)) {
            return "Carte non acceptée : paiement de démonstration. Utilisez la carte 4242 4242 4242 4242, jamais votre vraie carte.";
        }
        if ($digits === '4000000000000002') {   // carte de test "refusee"
            if ($this->reservationModel->addPayAttempt($id) >= Reservation::MAX_PAY_ATTEMPTS) {
                $this->reservationModel->cancel($id, $userId, false);
                (new User())->addHistory($userId, 'PAYMENT_BLOCKED', "Trop de paiements refusés pour la réservation #$id");
                flash('error', "Trop de tentatives refusées : la réservation a été annulée.");
                redirect('rooms');
            }
            return "Paiement échoué : carte refusée par la banque. Utilisez une autre carte avant la fin du délai.";
        }
        // Le code part uniquement par email : il n'est jamais affiche dans le navigateur.
        $dest = trim((string)($_POST['email'] ?? ''));
        if (!validEmail($dest)) {
            return "Adresse email invalide.";
        }
        $mail = require __DIR__ . '/../config/mail.php';
        if (!in_array($mail['mode'], ['smtp', 'mail'], true)) {
            return "L'envoi d'email n'est pas encore configuré (créez le fichier config/mail.local.php).";
        }
        // limite : evite d'inonder une adresse
        if (($_SESSION['pay_sent'][$id] ?? 0) >= 5 || array_sum($_SESSION['pay_sent'] ?? []) >= 10) {
            return "Trop de codes envoyés, réessayez plus tard.";
        }
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $amount = number_format((float)$r['amount'], 3, '.', ' ');
        $text = "Votre code de vérification est $code pour un paiement de $amount TND. Il expire dans 5 minutes.";
        $sent = sendSecretMail($dest, 'TUNIQUEST : code de paiement', $text);
        if (!$sent) {
            return "Impossible d'envoyer le code, réessayez.";
        }
        $_SESSION['pay_sent'][$id] = ($_SESSION['pay_sent'][$id] ?? 0) + 1;
        // on garde le code hache et le montant : jamais le numero de carte
        $_SESSION['pay_otp'] = [
            'id' => $id, 'hash' => password_hash($code, PASSWORD_DEFAULT), 'amount' => $r['amount'],
            'dest' => $dest, 'expires' => time() + 300, 'tries' => 0,
        ];
        redirect('payment&id=' . $id);
    }

    /** Etape 2 : le bon code confirme le paiement. */
    private function confirmPaymentCode(array $r, int $userId): ?string {
        $id = (int)$r['id'];
        if (!$this->pendingCode($r)) {
            return "Paiement échoué : le code a expiré. Saisissez à nouveau votre carte.";
        }
        if (!password_verify(trim((string)($_POST['code'] ?? '')), $_SESSION['pay_otp']['hash'])) {
            if (++$_SESSION['pay_otp']['tries'] >= 5) {
                unset($_SESSION['pay_otp']);
                return "Paiement échoué : 5 codes incorrects. Saisissez à nouveau votre carte.";
            }
            return "Code incorrect. Il vous reste " . (5 - $_SESSION['pay_otp']['tries']) . " essai(s).";
        }
        $dest = $_SESSION['pay_otp']['dest'];
        unset($_SESSION['pay_otp']);
        $ref = 'TQ-' . strtoupper(bin2hex(random_bytes(4)));
        if (!$this->reservationModel->markPaid($id, $userId, $ref)) {
            flash('error', "Paiement échoué : le délai de " . Reservation::HOLD_MINUTES . " minutes est dépassé, la réservation a été libérée.");
            redirect('rooms');
        }
        $amount = number_format((float)$r['amount'], 3, '.', ' ');
        (new User())->addHistory($userId, 'PAYMENT', "Paiement de $amount TND accepté (réf $ref) pour la réservation #$id");
        $text = "Votre paiement de $amount TND est vérifié. Réservation #$id ({$r['resource_name']}). Référence : $ref.";
        sendSecretMail($dest, "Paiement vérifié $ref", $text);
        flash('success', "Paiement vérifié (réf $ref). Votre réservation est confirmée.");
        $this->backToTicket($r);
        redirect('receipt&id=' . $id);
    }

    /** Billet d'événement payé : retour à la page de sa réservation (QR code et PDF). */
    private function backToTicket(array $r): void {
        if (!empty($r['registration_id'])) {
            header('Location: events.php?c=registration&a=ticket&id=' . (int)$r['registration_id'], true, 303);
            exit;
        }
    }

    /** Un code est valable pour CETTE reservation, CE montant, pendant 5 minutes. */
    private function pendingCode(array $r): bool {
        $otp = $_SESSION['pay_otp'] ?? null;
        return $otp && $otp['id'] === (int)$r['id'] && $otp['amount'] === $r['amount'] && $otp['expires'] >= time();
    }

    private function maskDestination(string $dest): string {
        [$name, $domain] = explode('@', $dest, 2);
        return mb_substr($name, 0, 2) . '***@' . $domain;
    }

    /** Webhook Konnect (serveur a serveur) : GET ...&payment_ref=XXX. Le statut est reverifie via l'API. */
    public function paymentWebhook(): void {
        $gateway = new PaymentGateway();
        $ref = (string)($_GET['payment_ref'] ?? '');
        if (!$gateway->isHosted() || !preg_match('/^[A-Za-z0-9]{8,40}$/', $ref)) {
            http_response_code(404);
            return;
        }
        $r = $this->reservationModel->findByGatewayRef($ref);
        if ($r && empty($r['paid_at'])) {
            $this->settleGatewayPayment($gateway, $r);
        }
        http_response_code(200);
    }

    /** Cree (ou reutilise) la page de paiement Konnect et y redirige. Retourne un message d'erreur sinon. */
    private function startGatewayPayment(PaymentGateway $gateway, array $r): ?string {
        if (!empty($r['gateway_url'])) {   // un seul lien de paiement par reservation
            header('Location: ' . $r['gateway_url'], true, 303);
            exit;
        }
        $minutes = max(1, (int)floor((strtotime($r['expire_at']) - time()) / 60));
        $payment = $gateway->init($r, $minutes);
        if (!$payment) {
            return "Le service de paiement est indisponible, réessayez dans un instant.";
        }
        $this->reservationModel->setGatewayPayment((int)$r['id'], $payment['ref'], $payment['url']);
        header('Location: ' . $payment['url'], true, 303);
        exit;
    }

    /** Verifie le paiement aupres de la passerelle. Retourne 'paid', 'late' (hors delai), 'failed' ou 'pending'. */
    private function settleGatewayPayment(PaymentGateway $gateway, array $r): string {
        $status = $gateway->status($r);
        if ($status !== 'paid') {
            return $status;
        }
        $this->reservationModel->markExpired();
        $id = (int)$r['id'];
        $userId = (int)$r['user_id'];
        $ref = $r['gateway_ref'];
        $amount = number_format((float)$r['amount'], 2) . ' TND';

        if ($this->reservationModel->markPaid($id, $userId, $ref)) {
            (new User())->addHistory($userId, 'PAYMENT', "Paiement de $amount accepté (réf $ref) pour la réservation #$id");
            return 'paid';
        }
        if ($this->reservationModel->markPaidLate($id, $ref)) {
            (new User())->addHistory($userId, 'PAYMENT_LATE', "Paiement de $amount reçu hors délai (réf $ref), réservation #$id : à rembourser");
            return 'late';
        }
        return 'pending';   // deja traite (webhook + retour simultanes)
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
        if (!luhnValid($number)) {
            return "Numéro de carte invalide.";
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

    /** JSON : places libres jour par jour sur un mois (couleurs du calendrier). */
    public function calendarDays(): void {
        header('Content-Type: application/json; charset=utf-8');
        $resource = $this->resourceModel->findById((int)($_GET['resource_id'] ?? 0));
        $month = DateTimeImmutable::createFromFormat('!Y-m', (string)($_GET['month'] ?? ''));
        if (!$resource || !$month) {
            echo json_encode(['days' => [], 'total' => 0]);
            return;
        }
        // En modification, la reservation de l'utilisateur ne doit pas se bloquer elle-meme.
        $exclude = (int)($_GET['exclude'] ?? 0);
        if ($exclude && (empty($_SESSION['user_id']) || !$this->reservationModel->findForUser($exclude, (int)$_SESSION['user_id']))) {
            $exclude = 0;
        }
        $total = (int)$resource['total_qty'];
        $days = array_map(static fn(int $peak): int => max(0, $total - $peak), $this->reservationModel->peakByDay((int)$resource['id'], $month, $exclude));
        echo json_encode(['days' => (object)$days, 'total' => $total]);
    }

    /** Back-office (ADMIN) : planning mensuel des reservations actives. */
    public function planning(): void {
        $this->requireAdmin();
        $this->reservationModel->markExpired();
        $month = DateTimeImmutable::createFromFormat('!Y-m', (string)($_GET['m'] ?? '')) ?: new DateTimeImmutable('first day of this month midnight');
        $resourceId = (int)($_GET['resource'] ?? 0);

        $this->page = 'planning';
        $this->title = 'Planning | TUNIQUEST';
        $this->mode = 'back';
        $this->render('admin_planning', [
            'month'      => $month,
            'resourceId' => $resourceId,
            'resources'  => $this->resourceModel->getAll(),
            'byDay'      => $this->reservationModel->getByDay($month, $resourceId),
        ]);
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
            $message = "Complet sur ces dates." . $this->suggestionText($resource, $data);
        } elseif ($data['quantity'] > $available) {
            $message = "Il ne reste que $available place(s) sur ces dates : diminuez la quantité.";
        } else {
            $message = "Disponible.";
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
            'reservations' => sortRows($this->reservationModel->getAllWithDetails($filter), self::SORT_ADMIN),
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
            'payments' => sortRows($this->reservationModel->getPayments(), self::SORT_PAYMENTS),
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
            return ["Quantité non disponible : diminuez la quantité.", null, null];
        }

        if (!empty($resource['annonce_id'])) {   // un service se réserve pendant sa période
            $period = $this->resourceModel->servicePeriod((int)$resource['annonce_id']);
            if ($period && (substr($data['start_date'], 0, 10) < $period['date_debut'] || substr($data['end_date'], 0, 10) > $period['date_fin'])) {
                return ["Ce service se réserve entre le " . date('d/m/Y', strtotime($period['date_debut'])) . " et le " . date('d/m/Y', strtotime($period['date_fin'])) . ".", null, null];
            }
        }
        if (!empty($resource['event_id'])) {
            return ["Les billets d'événement se réservent depuis la page de l'événement.", null, null];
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
                ? "Il ne reste que " . $result['available'] . " place(s) sur ces dates : diminuez la quantité."
                : "Complet sur ces dates." . $this->suggestionText($resource, $data);
            return [$msg, null, null];
        }
        if ((float)($this->reservationModel->findById((int)$result['id'])['amount']) <= 0) {
            return [null, "Réservation gratuite confirmée.", $result['id']];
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
        if ($r['status'] === Reservation::AWAITING_PAYMENT && !empty($r['gateway_ref'])) {
            return "Un paiement est en cours : terminez-le ou annulez la réservation avant de la modifier.";
        }
        if (!empty($r['paid_at']) && (int)($input['quantity'] ?? 0) > (int)$r['quantity']) {
            return "Réservation déjà payée : pour plus de places, faites une nouvelle réservation.";
        }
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
            return "Quantité non disponible : diminuez la quantité.";
        }

        $clash = $this->reservationModel->findUserCollision((int)$r['user_id'], (int)$r['resource_id'], $data['start_date'], $data['end_date'], (int)$r['id']);
        if ($clash) {
            return $this->collisionMessage($clash);
        }

        $result = $this->reservationModel->updateSlot($r, $data);
        if (!$result['ok']) {
            $msg = $result['available'] > 0
                ? "Il ne reste que " . $result['available'] . " place(s) sur ces dates : diminuez la quantité."
                : "Complet sur ces dates." . $this->suggestionText($resource, $data);
            return $msg ;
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

    /** Phrase qui propose le prochain creneau libre. */
    private function suggestionText(array $resource, array $data): string {
        $slot = $this->reservationModel->suggestNextSlot(
            (int)$resource['id'], (int)$resource['total_qty'], $data['start_date'], $data['end_date'], $data['quantity']
        );
        return $slot
            ? " Prochain créneau libre : " . fmtDateTime($slot[0]) . " → " . fmtDateTime($slot[1]) . "."
            : " Aucun créneau libre dans les 7 jours suivants : choisissez une autre date.";
    }
}
