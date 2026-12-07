<?php
class Reservation extends Model {

    public const AWAITING_PAYMENT = 'En attente de paiement';   // place bloquee HOLD_MINUTES minutes
    public const HOLD_MINUTES     = 5;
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

    /** Reservation avec sa ressource et son utilisateur (jointures), ou null. */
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

    // ---------- Disponibilite par creneau ----------

    /**
     * Quantite deja reservee (statuts actifs) sur le creneau [$start, $end[ pour une ressource.
     * Deux creneaux se chevauchent si: existant.start < nouveau.end ET existant.end > nouveau.start
     * (9h-11h et 11h-13h ne se chevauchent pas). Le meme utilisateur n'est PAS exclu: ses reservations
     * qui se chevauchent sont autorisees, et chacune consomme du stock.
     */
    public function reservedQty(int $resourceId, string $start, string $end, int $excludeId = 0): int {
        $stmt = $this->db()->prepare(
            "SELECT COALESCE(SUM(quantity), 0) FROM reservations
             WHERE resource_id = :rid AND id <> :ex AND " . self::activeSql() . "
               AND start_date < :end AND end_date > :start"
        );
        $stmt->execute(['rid' => $resourceId, 'start' => $start, 'end' => $end, 'ex' => $excludeId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Pic de reservations simultanees (actives, non terminees) d'une ressource.
     * Sert a refuser une baisse de stock / une suppression qui casserait des reservations existantes.
     */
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

    // ---------- Ecriture ----------

    /**
     * Cree la reservation seulement s'il reste assez de stock sur le creneau.
     * Transaction + verrou sur la ressource pour eviter la sur-reservation en cas de requetes simultanees.
     * Retourne ['ok' => bool, 'available' => int] (available = places libres apres l'operation si ok, avant sinon).
     */
    public function createIfAvailable(array $data): array {
        $pdo = $this->db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT total_qty, status, price FROM resources WHERE id = :id FOR UPDATE");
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

            $data['amount'] = round((float)$res['price'] * $qty, 2);   // montant a payer = prix unitaire x quantite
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
             VALUES (:resource_id, :user_id, :reservation_date, :start_date, :end_date, :expire_at, :quantity, :amount, 'En attente de paiement')"
        );
        return $stmt->execute([
            'resource_id'      => (int)$data['resource_id'],
            'user_id'          => (int)$data['user_id'],
            'reservation_date' => $data['reservation_date'],
            'start_date'       => $data['start_date'],
            'end_date'         => $data['end_date'],
            // A la creation : la place est bloquee HOLD_MINUTES minutes le temps de payer.
            'expire_at'        => $data['expire_at'] ?? date('Y-m-d H:i:s', time() + self::HOLD_MINUTES * 60),
            'amount'           => $data['amount'] ?? 0,
            'quantity'         => (int)($data['quantity'] ?? 1)
        ]);
    }

    /**
     * Passe en 'Expirée' (la quantite est restituee) :
     *  - 'En attente de paiement' dont les 5 minutes sont ecoulees (paiement non effectue)
     *  - 'En attente' (payee) que l'admin n'a pas traitee avant le debut du creneau
     */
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

    /** Reservation d'un utilisateur (avec la ressource), ou null. */
    public function findForUser(int $id, int $userId): ?array {
        $stmt = $this->db()->prepare(
            "SELECT r.*, res.name AS resource_name, res.type AS resource_type
             FROM reservations r JOIN resources res ON r.resource_id = res.id
             WHERE r.id = :id AND r.user_id = :uid LIMIT 1"
        );
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Paiement reussi : seulement si la reservation est encore 'En attente de paiement' ET dans les 5 minutes.
     * Elle passe directement 'Confirmée' (pas de validation admin) : la place est a l'utilisateur jusqu'a la fin du creneau.
     */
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

    /** Admin : accepte une demande en attente (non expiree). Elle reste valable jusqu'a la fin du creneau. */
    public function approve(int $id): bool {
        $stmt = $this->db()->prepare(
            "UPDATE reservations SET status = 'Confirmée', expire_at = end_date
             WHERE id = :id AND status = 'En attente' AND expire_at >= :now"
        );
        $stmt->execute(['id' => $id, 'now' => self::now()]);
        return $stmt->rowCount() > 0;
    }

    /** Admin : refuse une demande en attente avec un motif visible par l'utilisateur. Le stock est restitue. */
    public function reject(int $id, string $message): bool {
        $stmt = $this->db()->prepare(
            "UPDATE reservations SET status = 'Refusée', admin_message = :msg WHERE id = :id AND status = 'En attente'"
        );
        $stmt->execute(['id' => $id, 'msg' => mb_substr(trim($message), 0, 255)]);
        return $stmt->rowCount() > 0;
    }

    // ---------- Smart Check (regles automatiques, sans base de donnees supplementaire) ----------

    /**
     * REGLE 1 - Collision utilisateur : un meme utilisateur ne peut pas avoir, en meme temps, deux ressources
     * DIFFERENTES du MEME TYPE (ex: deux guides, deux vehicules, deux hebergements) : il ne peut pas etre a
     * deux endroits a la fois. Des types differents (tente + quad) restent permis, tout comme la meme
     * ressource en plus grande quantite (groupe). Retourne la reservation en conflit ou null.
     */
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

    /**
     * REGLE 2 - Suggestion : quand il n'y a pas assez de places, cherche (par pas de 30 min, sur 7 jours)
     * le premier creneau de meme duree ou la quantite demandee est disponible. Retourne [debut, fin] ou null.
     */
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

    /**
     * Annule une reservation active. Le stock est restitue automatiquement: la disponibilite est calculee
     * a partir des reservations actives.
     *  - utilisateur : uniquement les siennes, et seulement avant le debut du creneau
     *  - admin       : toute reservation active non terminee
     */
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

    /**
     * Une reservation est modifiable (dates / quantite) tant qu'elle est active :
     *  - utilisateur : 'En attente de paiement' (delai non depasse) ou 'Confirmée', avant le debut du creneau
     *  - admin       : idem, tant que le creneau n'est pas termine
     */
    public static function isEditable(array $r, bool $isAdmin): bool {
        $allowed = [self::AWAITING_PAYMENT, self::PENDING, self::CONFIRMED];   // paye = Confirmée automatiquement
        if (!in_array($r['status'], $allowed, true)) {
            return false;
        }
        if ($r['status'] === self::AWAITING_PAYMENT && $r['expire_at'] < self::now()) {
            return false;
        }
        return $isAdmin ? $r['end_date'] > self::now() : $r['start_date'] > self::now();
    }

    /** Suppression autorisee uniquement pour une reservation terminee ou close (annulee / refusee / expiree). */
    public static function isDeletable(array $r): bool {
        return in_array($r['status'], self::RELEASED, true) || $r['end_date'] <= self::now()
            || ($r['status'] === self::AWAITING_PAYMENT && $r['expire_at'] < self::now());
    }

    /**
     * Modifie le creneau et la quantite d'une reservation active.
     * Transaction + verrou : on verifie le stock du nouveau creneau en excluant la reservation elle-meme.
     * Retourne ['ok' => bool, 'available' => int].
     */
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
                self::AWAITING_PAYMENT => $r['expire_at'],      // le delai de 5 min ne se prolonge pas
                self::PENDING          => $data['start_date'],
                default                => $data['end_date'],    // Confirmée
            };
            $up = $pdo->prepare(
                "UPDATE reservations SET start_date = :s, end_date = :e, quantity = :q, amount = :a, expire_at = :x WHERE id = :id"
            );
            $up->execute([
                's' => $data['start_date'], 'e' => $data['end_date'], 'q' => $qty,
                'a' => round((float)$res['price'] * $qty, 2), 'x' => $expire, 'id' => (int)$r['id'],
            ]);
            $pdo->commit();
            return ['ok' => true, 'available' => $available - $qty];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }
    }

    /** Supprime une reservation close (voir isDeletable). Utilisateur : uniquement les siennes. */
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

    // ---------- Paiements (back-office) ----------

    /** Totaux encaisses : seules les reservations payees ET 'Confirmée' comptent dans le chiffre d'affaires. */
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

    /** Liste des paiements (jointures reservations + ressources + utilisateurs), du plus recent au plus ancien. */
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

    // ---------- Statistiques du dashboard back-office ----------
    // $userId = null : toute la plateforme (admin) | $userId = X : uniquement les reservations de cet utilisateur

    /** Nombre de reservations par statut. Ex: ['En attente' => 3, 'Annulée' => 1] */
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

    /** Reservations par mois sur les $months derniers mois. Ex: ['2026-07' => 4, '2026-08' => 0, ...] */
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

    /** Ressources les plus reservees (tableau "Top" du dashboard). */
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
