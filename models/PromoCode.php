<?php
class PromoCode extends Model {
    public function getAll(): array {
        return $this->db()->query(
            "SELECT p.*, (SELECT COUNT(*) FROM reservations r WHERE r.promo_code = p.code AND r.paid_at IS NOT NULL) AS used
             FROM promo_codes p ORDER BY p.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array {
        $stmt = $this->db()->prepare("SELECT * FROM promo_codes WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findByCode(string $code): ?array {
        $stmt = $this->db()->prepare("SELECT * FROM promo_codes WHERE code = :code");
        $stmt->execute(['code' => $code]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function create(array $data): bool {
        return $this->db()->prepare(
            "INSERT INTO promo_codes (code, percent, expires_on, max_uses, active) VALUES (:code, :percent, :expires_on, :max_uses, :active)"
        )->execute($data);
    }

    public function update(int $id, array $data): bool {
        return $this->db()->prepare(
            "UPDATE promo_codes SET code = :code, percent = :percent, expires_on = :expires_on, max_uses = :max_uses, active = :active WHERE id = :id"
        )->execute($data + ['id' => $id]);
    }

    public function delete(int $id): bool {
        return $this->db()->prepare("DELETE FROM promo_codes WHERE id = :id")->execute(['id' => $id]);
    }

    /**
     * Applique un code a une reservation en attente de paiement. Retourne un message d'erreur ou null.
     * Transaction + verrou sur le code : deux clients ne peuvent pas depasser max_uses en meme temps.
     */
    public function apply(string $code, int $reservationId, int $userId): ?string {
        $pdo = $this->db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM promo_codes WHERE code = :code FOR UPDATE");
            $stmt->execute(['code' => $code]);
            $p = $stmt->fetch(PDO::FETCH_ASSOC);
            $error = null;
            if (!$p || !(int)$p['active'] || $p['expires_on'] < date('Y-m-d')) {
                $error = "Code promo invalide ou expiré.";
            } else {
                // utilisations = reservations payees, ou encore en cours de paiement
                $count = $pdo->prepare(
                    "SELECT COUNT(*) AS total, COALESCE(SUM(user_id = :uid), 0) AS mine FROM reservations
                     WHERE promo_code = :code AND (paid_at IS NOT NULL OR (" . Reservation::activeSql() . "))"
                );
                $count->execute(['uid' => $userId, 'code' => $p['code']]);
                $used = $count->fetch(PDO::FETCH_ASSOC);
                if ((int)$used['mine'] > 0) {
                    $error = "Vous avez déjà utilisé ce code.";
                } elseif ((int)$used['total'] >= (int)$p['max_uses']) {
                    $error = "Ce code a atteint son nombre maximal d'utilisations.";
                }
            }
            if (!$error) {
                $up = $pdo->prepare(
                    "UPDATE reservations SET amount = ROUND(amount * (100 - :pct) / 100, 2), promo_code = :code, discount_percent = :pct2
                     WHERE id = :id AND user_id = :uid AND status = 'En attente de paiement' AND expire_at >= :now
                       AND promo_code IS NULL AND gateway_ref IS NULL AND paid_at IS NULL"
                );
                $up->execute([
                    'pct' => (int)$p['percent'], 'pct2' => (int)$p['percent'], 'code' => $p['code'],
                    'id' => $reservationId, 'uid' => $userId, 'now' => date('Y-m-d H:i:s'),
                ]);
                if ($up->rowCount() === 0) {
                    $error = "Un code promo ne peut plus être appliqué à cette réservation.";
                }
            }
            $error ? $pdo->rollBack() : $pdo->commit();
            return $error;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            throw $e;
        }
    }
}
