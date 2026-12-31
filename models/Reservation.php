<?php
class Reservation extends Model {

    public const AWAITING_PAYMENT = 'En attente de paiement';   // place bloquee HOLD_MINUTES minutes
    public const HOLD_MINUTES     = 5;
    public const MAX_PAY_ATTEMPTS = 5;                           // refus de carte avant annulation
    public const PENDING   = 'En attente';                       // payee, en attente de validation admin
    public const CONFIRMED = 'Confirmée';
    public const REJECTED  = 'Refusée';
    public const CANCELLED = 'Annulée';
    public const EXPIRED   = 'Expirée';

    /** Statuts qui NE consomment PLUS de stock (la quantite est restituee). */
    private const RELEASED = [self::CANCELLED, self::REJECTED, self::EXPIRED];

    // Regles metier sur les creneaux
    public const MIN_MINUTES      = 30;    // duree minimale d'une reservation
    public const MAX_DAYS         = 14;    // duree maximale
    public const MAX_ADVANCE_DAYS = 365;   // on ne reserve pas plus d'un an a l'avance

    /** Liste SQL "'Annulée','Refusée','Expirée'" (constantes internes, aucune donnee utilisateur). */
    public static function releasedSql(): string {
        return "'" . implode("','", self::RELEASED) . "'";
    }

    /**
     * Condition SQL "cette reservation consomme du stock" :
     *  - statut ni annule, ni refuse, ni expire
     *  - ET pas une reservation "en attente de paiement" dont le delai de 5 min est depasse
     *    (ainsi la place redevient disponible AU MOMENT de l'expiration, sans attendre un traitement planifie).
     * $p = prefixe d'alias de table (ex: 'r.').
     */
    public static function activeSql(string $p = ''): string {
        return "{$p}status NOT IN (" . self::releasedSql() . ") AND NOT ({$p}status = 'En attente de paiement' AND {$p}expire_at < '"
             . date('Y-m-d H:i:s') . "')";
    }

    private static function now(): string {
        return date('Y-m-d H:i:s');
    }

    // ---------- Lecture ----------

    public function getAllWithDetails(?string $status = null): array {
        $sql = "SELECT r.*, res.name AS resource_name, res.type AS resource_type, res.total_qty AS resource_total,
                       u.full_name AS user_name, u.email AS user_email
                FROM reservations r
                JOIN resources res ON r.resource_id = res.id
                JOIN users u ON r.user_id = u.id"
             . ($status !== null ? " WHERE r.status = :status" : "")
             . " ORDER BY (r.status = 'En attente') DESC, r.start_date DESC, r.id DESC";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($status !== null ? ['status' => $status] : []);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getByUser(int $userId): array {
        $sql = "SELECT r.*, res.name AS resource_name, res.type AS resource_type
                FROM reservations r
                JOIN resources res ON r.resource_id = res.id
                WHERE r.user_id = :user_id
                ORDER BY r.id DESC";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

   
    public function findWithDetails(int $id): ?array {
        $stmt = $this->db()->prepare(
            "SELECT r.*, res.name AS resource_name, res.type AS resource_type, res.total_qty AS resource_total,
                    res.price AS resource_price, u.full_name AS user_name, u.email AS user_email
             FROM reservations r
             JOIN resources res ON r.resource_id = res.id
             JOIN users u ON r.user_id = u.id
             WHERE r.id = :id LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findById(int $id): ?array {
        $stmt = $this->db()->prepare("SELECT * FROM reservations WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

   
    /** Quantite deja reservee sur un creneau : une reservation terminee ou a d'autres dates ne bloque plus le stock. */
    public function reservedQty(int $resourceId, string $start, string $end, int $excludeId = 0): int {
        $stmt = $this->db()->prepare(
            "SELECT COALESCE(SUM(quantity), 0) FROM reservations
             WHERE resource_id = :rid AND id <> :ex AND " . self::activeSql() . "
               AND start_date < :end AND end_date > :start"
        );
        $stmt->execute(['rid' => $resourceId, 'start' => $start, 'end' => $end, 'ex' => $excludeId]);
        return (int)$stmt->fetchColumn();
    }

 
     
    public function peakReserved(int $resourceId): int {
        $stmt = $this->db()->prepare(
            "SELECT start_date, end_date, quantity FROM reservations
             WHERE resource_id = :rid AND " . self::activeSql() . " AND end_date > :now"
        );
        $stmt->execute(['rid' => $resourceId, 'now' => self::now()]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $peak = 0;
        foreach ($rows as $r) {
            $sum = 0;
            foreach ($rows as $o) {
                if ($o['start_date'] <= $r['start_date'] && $o['end_date'] > $r['start_date']) {
                    $sum += (int)$o['quantity'];
                }
            }
            $peak = max($peak, $sum);
        }
        return $peak;
    }

    
    public function createIfAvailable(array $data): array {
        $pdo = $this->db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT total_qty, status, price, restaurant_id, annonce_id FROM resources WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => (int)$data['resource_id']]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$res || $res['status'] !== 'Disponible') {
                $pdo->rollBack();
                return ['ok' => false, 'available' => 0];
            }

            $available = max(0, (int)$res['total_qty'] - $this->reservedQty((int)$data['resource_id'], $data['start_date'], $data['end_date']));
            $qty = (int)($data['quantity'] ?? 1);
            if ($qty > $available) {
                $pdo->rollBack();
                return ['ok' => false, 'available' => $available];
            }

            // Restaurants et services : gratuits. Hôtels (et autres ressources) : payants.
            $free = !empty($res['restaurant_id']) || !empty($res['annonce_id']) || (float)$res['price'] <= 0;
            $data['amount'] = $free ? 0 : round((float)$res['price'] * $qty, 2);
            if ($free) {
                $data['status'] = self::CONFIRMED;
                $data['expire_at'] = $data['end_date'];
            }   
            $this->create($data);
            $newId = (int)$pdo->lastInsertId();
            $pdo->commit();
            return ['ok' => true, 'available' => $available - $qty, 'id' => $newId];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }
    }

    public function create(array $data): bool {
        $stmt = $this->db()->prepare(
            "INSERT INTO reservations (resource_id, user_id, reservation_date, start_date, end_date, expire_at, quantity, amount, status)
             VALUES (:resource_id, :user_id, :reservation_date, :start_date, :end_date, :expire_at, :quantity, :amount, :status)"
        );
        return $stmt->execute([
            'resource_id'      => (int)$data['resource_id'],
            'user_id'          => (int)$data['user_id'],
            'reservation_date' => $data['reservation_date'],
            'start_date'       => $data['start_date'],
            'end_date'         => $data['end_date'],
           
            'expire_at'        => $data['expire_at'] ?? date('Y-m-d H:i:s', time() + self::HOLD_MINUTES * 60),
            'amount'           => $data['amount'] ?? 0,
            'status'           => $data['status'] ?? self::AWAITING_PAYMENT,
            'quantity'         => (int)($data['quantity'] ?? 1)
        ]);
    }

 
    public function markExpired(): void {
        $stmt = $this->db()->prepare(
            "UPDATE reservations
             SET admin_message = CASE
                    WHEN status = 'En attente de paiement' THEN 'Paiement non effectué dans les 5 minutes : la place a été libérée.'
                    ELSE 'Demande non traitée à temps : le paiement est remboursé.'
                 END,
                 status = 'Expirée'
             WHERE status IN ('En attente de paiement', 'En attente') AND expire_at < :now"
        );
        $stmt->execute(['now' => self::now()]);
    }

   
    /** Reservations actives du mois, rangees par jour : ['2027-03-05' => [ligne, ...]]. */
    public function getByDay(DateTimeImmutable $month, int $resourceId = 0): array {
        $first = $month->modify('first day of this month')->setTime(0, 0);
        $next = $first->modify('+1 month');
        $sql = "SELECT r.id, r.start_date, r.end_date, r.quantity, r.status, r.resource_id, res.name AS resource_name, u.full_name AS user_name
                FROM reservations r
                JOIN resources res ON r.resource_id = res.id
                JOIN users u ON r.user_id = u.id
                WHERE " . self::activeSql('r.') . " AND r.start_date < :next AND r.end_date > :first"
             . ($resourceId > 0 ? " AND r.resource_id = :rid" : "")
             . " ORDER BY r.start_date, r.id";
        $stmt = $this->db()->prepare($sql);
        $params = ['first' => $first->format('Y-m-d H:i:s'), 'next' => $next->format('Y-m-d H:i:s')];
        if ($resourceId > 0) {
            $params['rid'] = $resourceId;
        }
        $stmt->execute($params);

        $days = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $day = max(new DateTimeImmutable(substr($row['start_date'], 0, 10)), $first);
            $end = new DateTimeImmutable($row['end_date']);
            for (; $day < $end && $day < $next; $day = $day->modify('+1 day')) {
                $days[$day->format('Y-m-d')][] = $row;
            }
        }
        return $days;
    }

    /** Pour chaque jour occupe : plus grande quantite reservee en meme temps. */
    public function peakByDay(int $resourceId, DateTimeImmutable $month, int $excludeId = 0): array {
        $peaks = [];
        foreach ($this->getByDay($month, $resourceId) as $day => $rows) {
            $events = [];
            foreach ($rows as $r) {
                if ((int)$r['id'] !== $excludeId) {
                    $events[] = [max($r['start_date'], "$day 00:00:00"), (int)$r['quantity']];
                    $events[] = [min($r['end_date'], "$day 23:59:59"), -(int)$r['quantity']];
                }
            }
            sort($events);   // a heure egale, les departs (negatifs) passent avant les arrivees
            $current = $peak = 0;
            foreach ($events as [, $delta]) {
                $current += $delta;
                $peak = max($peak, $current);
            }
            $peaks[$day] = $peak;
        }
        return $peaks;
    }

    public function findForUser(int $id, int $userId): ?array {
        $stmt = $this->db()->prepare(
            "SELECT r.*, res.name AS resource_name, res.type AS resource_type
             FROM reservations r JOIN resources res ON r.resource_id = res.id
             WHERE r.id = :id AND r.user_id = :uid LIMIT 1"
        );
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    
    
    public function markPaid(int $id, int $userId, string $ref): bool {
        $stmt = $this->db()->prepare(
            "UPDATE reservations
             SET status = 'Confirmée', expire_at = end_date, paid_at = :paid, payment_ref = :ref
             WHERE id = :id AND user_id = :uid AND status = 'En attente de paiement' AND expire_at >= :now"
        );
        $now = self::now();
        $stmt->execute(['paid' => $now, 'ref' => $ref, 'id' => $id, 'uid' => $userId, 'now' => $now]);
        return $stmt->rowCount() > 0;
    }

   
    /** Jeton secret du billet (cree au premier affichage) : impossible a deviner a partir du numero. */
    public function ticketToken(int $id): string {
        $stmt = $this->db()->prepare("UPDATE reservations SET ticket_token = :t WHERE id = :id AND ticket_token IS NULL");
        $stmt->execute(['t' => bin2hex(random_bytes(16)), 'id' => $id]);
        return (string)$this->findById($id)['ticket_token'];
    }

    public function findByTicket(string $token): ?array {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }
        $stmt = $this->db()->prepare("SELECT id FROM reservations WHERE ticket_token = :t");
        $stmt->execute(['t' => $token]);
        $id = $stmt->fetchColumn();
        return $id ? $this->findWithDetails((int)$id) : null;
    }

    /** Enregistre l'entree une seule fois. Faux si le billet a deja ete utilise. */
    public function checkIn(int $id): bool {
        $stmt = $this->db()->prepare("UPDATE reservations SET checked_in_at = :now WHERE id = :id AND checked_in_at IS NULL");
        $stmt->execute(['now' => self::now(), 'id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function findByGatewayRef(string $ref): ?array {
        $stmt = $this->db()->prepare("SELECT * FROM reservations WHERE gateway_ref = :ref LIMIT 1");
        $stmt->execute(['ref' => $ref]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function setGatewayPayment(int $id, string $ref, string $url): void {
        $this->db()->prepare("UPDATE reservations SET gateway_ref = :ref, gateway_url = :url WHERE id = :id")
             ->execute(['ref' => $ref, 'url' => $url, 'id' => $id]);
    }

    public function clearGatewayPayment(int $id): void {
        $this->db()->prepare("UPDATE reservations SET gateway_ref = NULL, gateway_url = NULL WHERE id = :id")->execute(['id' => $id]);
    }

    /** Argent recu alors que la place est deja liberee : on le trace pour le rembourser. */
    public function markPaidLate(int $id, string $ref): bool {
        $stmt = $this->db()->prepare(
            "UPDATE reservations
             SET paid_at = :paid, payment_ref = :ref, admin_message = 'Paiement reçu hors délai : à rembourser.'
             WHERE id = :id AND paid_at IS NULL AND status IN (" . self::releasedSql() . ")"
        );
        $stmt->execute(['paid' => self::now(), 'ref' => $ref, 'id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function addPayAttempt(int $id): int {
        $this->db()->prepare("UPDATE reservations SET pay_attempts = pay_attempts + 1 WHERE id = :id")->execute(['id' => $id]);
        return (int)($this->findById($id)['pay_attempts'] ?? 0);
    }

    public function approve(int $id): bool {
        $stmt = $this->db()->prepare(
            "UPDATE reservations SET status = 'Confirmée', expire_at = end_date
             WHERE id = :id AND status = 'En attente' AND expire_at >= :now"
        );
        $stmt->execute(['id' => $id, 'now' => self::now()]);
        return $stmt->rowCount() > 0;
    }

   
    public function reject(int $id, string $message): bool {
        $stmt = $this->db()->prepare(
            "UPDATE reservations SET status = 'Refusée', admin_message = :msg WHERE id = :id AND status = 'En attente'"
        );
        $stmt->execute(['id' => $id, 'msg' => mb_substr(trim($message), 0, 255)]);
        return $stmt->rowCount() > 0;
    }

   
    public function findUserCollision(int $userId, int $resourceId, string $start, string $end, int $excludeId = 0): ?array {
        $stmt = $this->db()->prepare(
            "SELECT r.id, r.start_date, r.end_date, res.name
             FROM reservations r
             JOIN resources res ON r.resource_id = res.id
             WHERE r.user_id = :uid
               AND r.resource_id <> :rid
               AND r.id <> :ex
               AND res.type = (SELECT type FROM resources WHERE id = :rid2)
               AND " . self::activeSql('r.') . "
               AND r.start_date < :end AND r.end_date > :start
             LIMIT 1"
        );
        $stmt->execute(['uid' => $userId, 'rid' => $resourceId, 'rid2' => $resourceId, 'start' => $start, 'end' => $end, 'ex' => $excludeId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    
    public function suggestNextSlot(int $resourceId, int $totalQty, string $start, string $end, int $qty): ?array {
        $from = strtotime($start);
        $dur  = strtotime($end) - $from;
        $limit = $from + 7 * 86400;

        $stmt = $this->db()->prepare(
            "SELECT start_date, end_date, quantity FROM reservations
             WHERE resource_id = :rid AND " . self::activeSql() . "
               AND end_date > :from AND start_date < :limit"
        );
        $stmt->execute(['rid' => $resourceId, 'from' => date('Y-m-d H:i:s', $from), 'limit' => date('Y-m-d H:i:s', $limit + $dur)]);
        $rows = array_map(fn($r) => [strtotime($r['start_date']), strtotime($r['end_date']), (int)$r['quantity']], $stmt->fetchAll(PDO::FETCH_ASSOC));

        for ($s = $from + 1800; $s <= $limit; $s += 1800) {
            $e = $s + $dur;
            $reserved = 0;
            foreach ($rows as [$rs, $re, $rq]) {
                if ($rs < $e && $re > $s) { $reserved += $rq; }
            }
            if ($totalQty - $reserved >= $qty) {
                return [date('Y-m-d H:i:s', $s), date('Y-m-d H:i:s', $e)];
            }
        }
        return null;
    }

    
    public function cancel(int $id, int $userId, bool $isAdmin): bool {
        $sql = "UPDATE reservations SET status = 'Annulée'
                WHERE id = :id AND status IN ('En attente de paiement', 'En attente', 'Confirmée')";
        $params = ['id' => $id, 'now' => self::now()];
        if ($isAdmin) {
            $sql .= " AND end_date > :now";
        } else {
            $sql .= " AND user_id = :uid AND start_date > :now";
            $params['uid'] = $userId;
        }
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() > 0;
    }

    
    public static function isEditable(array $r, bool $isAdmin): bool {
        if (!empty($r['registration_id'])) { return false; }   // billet d'événement
        $allowed = [self::AWAITING_PAYMENT, self::PENDING, self::CONFIRMED];   
        if (!in_array($r['status'], $allowed, true)) {
            return false;
        }
        if ($r['status'] === self::AWAITING_PAYMENT && $r['expire_at'] < self::now()) {
            return false;
        }
        return $isAdmin ? $r['end_date'] > self::now() : $r['start_date'] > self::now();
    }

    
    public static function isDeletable(array $r): bool {
        if (!empty($r['paid_at'])) {
            return false;   // un paiement doit rester tracable
        }
        return in_array($r['status'], self::RELEASED, true) || $r['end_date'] <= self::now()
            || ($r['status'] === self::AWAITING_PAYMENT && $r['expire_at'] < self::now());
    }

    
    public function updateSlot(array $r, array $data): array {
        $pdo = $this->db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT total_qty, status, price FROM resources WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => (int)$r['resource_id']]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);

            $cur = $pdo->prepare("SELECT status FROM reservations WHERE id = :id FOR UPDATE");
            $cur->execute(['id' => (int)$r['id']]);
            if (!$res || $res['status'] !== 'Disponible' || $cur->fetchColumn() !== $r['status']) {
                $pdo->rollBack();
                return ['ok' => false, 'available' => 0];
            }

            $available = max(0, (int)$res['total_qty'] - $this->reservedQty((int)$r['resource_id'], $data['start_date'], $data['end_date'], (int)$r['id']));
            $qty = (int)$data['quantity'];
            if ($qty > $available) {
                $pdo->rollBack();
                return ['ok' => false, 'available' => $available];
            }

            $expire = match ($r['status']) {
                self::AWAITING_PAYMENT => $r['expire_at'],     
                self::PENDING          => $data['start_date'],
                default                => $data['end_date'],    
            };
            $up = $pdo->prepare(
                "UPDATE reservations SET start_date = :s, end_date = :e, quantity = :q, amount = :a, expire_at = :x WHERE id = :id"
            );
            $up->execute([
                's' => $data['start_date'], 'e' => $data['end_date'], 'q' => $qty,
                // deja payee : le montant encaisse ne change pas
                'a' => !empty($r['paid_at']) ? $r['amount'] : round((float)$res['price'] * $qty * (100 - (int)($r['discount_percent'] ?? 0)) / 100, 2), 'x' => $expire, 'id' => (int)$r['id'],
            ]);
            $pdo->commit();
            return ['ok' => true, 'available' => $available - $qty];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }
    }

    
    public function deleteIfAllowed(int $id, int $userId, bool $isAdmin): bool {
        $r = $this->findById($id);
        if (!$r || (!$isAdmin && (int)$r['user_id'] !== $userId) || !self::isDeletable($r)) {
            return false;
        }
        return $this->delete($id);
    }

    public function updateStatus(int $id, string $status): bool {
        $stmt = $this->db()->prepare("UPDATE reservations SET status = :status WHERE id = :id");
        return $stmt->execute(['id' => $id, 'status' => $status]);
    }

    public function delete(int $id): bool {
        $stmt = $this->db()->prepare("DELETE FROM reservations WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

   
    public function hasPaymentsForResource(int $resourceId): bool {
        $stmt = $this->db()->prepare("SELECT COUNT(*) FROM reservations WHERE resource_id = :rid AND paid_at IS NOT NULL");
        $stmt->execute(['rid' => $resourceId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function paymentsSummary(): array {
        $row = $this->db()->query(
            "SELECT COALESCE(SUM(CASE WHEN status = 'Confirmée' THEN amount END), 0) AS total,
                    COALESCE(SUM(CASE WHEN status = 'Confirmée' AND DATE_FORMAT(paid_at, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m') THEN amount END), 0) AS month_total,
                    COALESCE(SUM(CASE WHEN status = 'Confirmée' THEN 1 ELSE 0 END), 0) AS cnt,
                    COALESCE(SUM(CASE WHEN status IN ('Annulée','Refusée','Expirée') THEN amount END), 0) AS cancelled
             FROM reservations WHERE paid_at IS NOT NULL"
        )->fetch(PDO::FETCH_ASSOC);
        $count = (int)$row['cnt'];
        return [
            'total'     => (float)$row['total'],
            'month'     => (float)$row['month_total'],
            'count'     => $count,
            'average'   => $count > 0 ? (float)$row['total'] / $count : 0.0,
            'cancelled' => (float)$row['cancelled'],
        ];
    }

    
    public function getPayments(): array {
        return $this->db()->query(
            "SELECT r.id, r.amount, r.quantity, r.status, r.paid_at, r.payment_ref,
                    res.name AS resource_name, u.full_name AS user_name, u.email AS user_email
             FROM reservations r
             JOIN resources res ON r.resource_id = res.id
             JOIN users u ON r.user_id = u.id
             WHERE r.paid_at IS NOT NULL
             ORDER BY r.paid_at DESC, r.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

   
    public function countByStatus(?int $userId = null): array {
        $sql = "SELECT status, COUNT(*) AS total FROM reservations" . ($userId !== null ? " WHERE user_id = :uid" : "") . " GROUP BY status";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($userId !== null ? ['uid' => $userId] : []);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $out[$row['status']] = (int)$row['total'];
        }
        return $out;
    }

   
    public function countByMonth(?int $userId = null, int $months = 6): array {
        $months = max(1, $months);
        $since = date('Y-m-01', strtotime('-' . ($months - 1) . ' months'));
        $sql = "SELECT DATE_FORMAT(reservation_date, '%Y-%m') AS ym, COUNT(*) AS total
                FROM reservations
                WHERE reservation_date >= :since" . ($userId !== null ? " AND user_id = :uid" : "") . "
                GROUP BY ym";
        $params = ['since' => $since];
        if ($userId !== null) {
            $params['uid'] = $userId;
        }
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        $found = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $found[$row['ym']] = (int)$row['total'];
        }
        $out = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $key = date('Y-m', strtotime(date('Y-m-01') . ' -' . $i . ' months'));
            $out[$key] = $found[$key] ?? 0;
        }
        return $out;
    }

    
    public function topResources(?int $userId = null, int $limit = 5): array {
        $sql = "SELECT res.id, res.name, res.type, res.total_qty,
                       COUNT(r.id) AS reservations, COALESCE(SUM(r.quantity), 0) AS places
                FROM reservations r
                JOIN resources res ON r.resource_id = res.id" . ($userId !== null ? " WHERE r.user_id = :uid" : "") . "
                GROUP BY res.id, res.name, res.type, res.total_qty
                ORDER BY reservations DESC, res.name ASC
                LIMIT " . (int)$limit;
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($userId !== null ? ['uid' => $userId] : []);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countAll(?int $userId = null): int {
        $sql = "SELECT COUNT(*) FROM reservations" . ($userId !== null ? " WHERE user_id = :uid" : "");
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($userId !== null ? ['uid' => $userId] : []);
        return (int)$stmt->fetchColumn();
    }
}
