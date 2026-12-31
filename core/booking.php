<?php
/**
 * Billets d'événement payants : ils passent par le même système de réservation et de paiement
 * que les hôtels (table reservations, page index.php?page=payment).
 */
function tq_pdo(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
        try {
            $pdo = new PDO(tq_dsn(), TQ_DB_USER, TQ_DB_PASS, $options);
        } catch (PDOException $e) {
            if ((int) $e->getCode() !== 1049 || TQ_DB_NAME !== 'tuniquest_demo') {   // 1049 = base inconnue
                throw $e;
            }
            tq_install_demo();
            $pdo = new PDO(tq_dsn(), TQ_DB_USER, TQ_DB_PASS, $options);
        }
    }
    return $pdo;
}

/** Crée la réservation à payer pour une inscription ; retourne son numéro. */
function tq_ticket_reservation(int $registrationId, int $minutes = 5): int
{
    $pdo = tq_pdo();
    $st = $pdo->prepare('SELECT r.user_id, r.prix_paye, e.id AS event_id, e.titre, e.date_debut, e.date_fin, e.capacite_max
                         FROM event_registration r JOIN evenements e ON e.id = r.event_id WHERE r.id = ?');
    $st->execute([$registrationId]);
    $t = $st->fetch(PDO::FETCH_ASSOC);
    $pdo->prepare("INSERT INTO resources (name, description, type, total_qty, price, image_url, status, event_id)
                   VALUES (?, 'Billet d''événement', 'Événement', ?, 0, '', 'Disponible', ?)
                   ON DUPLICATE KEY UPDATE name = VALUES(name), total_qty = VALUES(total_qty)")
        ->execute(['Billet : ' . $t['titre'], $t['capacite_max'], $t['event_id']]);
    $st = $pdo->prepare('SELECT id FROM resources WHERE event_id = ?');
    $st->execute([$t['event_id']]);
    $pdo->prepare("INSERT INTO reservations (resource_id, user_id, reservation_date, start_date, end_date, expire_at, quantity, amount, status, registration_id)
                   VALUES (?, ?, ?, ?, ?, ?, 1, ?, 'En attente de paiement', ?)")
        ->execute([$st->fetchColumn(), $t['user_id'], date('Y-m-d'), $t['date_debut'], $t['date_fin'],
                   date('Y-m-d H:i:s', time() + $minutes * 60), $t['prix_paye'], $registrationId]);
    return (int) $pdo->lastInsertId();
}

/** Réservation en attente de paiement d'une inscription (0 s'il n'y en a pas). */
function tq_ticket_payment_id(int $registrationId): int
{
    $st = tq_pdo()->prepare("SELECT id FROM reservations WHERE registration_id = ? AND status = 'En attente de paiement' ORDER BY id DESC LIMIT 1");
    $st->execute([$registrationId]);
    return (int) $st->fetchColumn();
}

/** Le client paiera à l'entrée : la place est gardée. Faux si le délai est déjà passé. */
function tq_ticket_pay_on_site(int $registrationId): bool
{
    $pdo = tq_pdo();
    $pdo->beginTransaction();
    $st = $pdo->prepare("UPDATE reservations SET status = 'Confirmée', expire_at = end_date
                         WHERE registration_id = ? AND status = 'En attente de paiement' AND expire_at > ?");
    $st->execute([$registrationId, date('Y-m-d H:i:s')]);
    if ($st->rowCount() === 0) {
        $pdo->rollBack();
        return false;
    }
    $pdo->prepare("UPDATE event_registration SET statut = 'confirmee', mode_paiement = 'sur_place' WHERE id = ?")->execute([$registrationId]);
    return $pdo->commit();
}

/** L'organisateur a reçu l'argent à l'entrée : le paiement entre dans les comptes. */
function tq_ticket_collect(int $registrationId): bool
{
    $pdo = tq_pdo();
    $now = date('Y-m-d H:i:s');
    $st = $pdo->prepare("UPDATE event_registration SET encaisse_le = ?
                         WHERE id = ? AND statut = 'confirmee' AND mode_paiement = 'sur_place' AND encaisse_le IS NULL");
    $st->execute([$now, $registrationId]);
    if ($st->rowCount() === 0) {
        return false;
    }
    $pdo->prepare("UPDATE reservations SET paid_at = ?, payment_ref = ? WHERE registration_id = ? AND status = 'Confirmée' AND paid_at IS NULL")
        ->execute([$now, 'SP-' . strtoupper(bin2hex(random_bytes(4))), $registrationId]);
    return true;
}

/** Garde billets et réservations cohérents (appelé à chaque page). */
function tq_sync_tickets(): void
{
    $pdo = tq_pdo();
    if (empty($_SESSION['tickets_v2'])) {   // colonnes du paiement sur place
        $has = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                            AND TABLE_NAME = 'event_registration' AND COLUMN_NAME = 'encaisse_le'")->fetchColumn();
        if (!$has) {
            $pdo->exec("ALTER TABLE event_registration ADD COLUMN mode_paiement VARCHAR(10) NULL, ADD COLUMN encaisse_le DATETIME NULL");
        }
        $_SESSION['tickets_v2'] = true;
    }
    // payé => billet confirmé
    $pdo->exec("UPDATE event_registration e JOIN reservations r ON r.registration_id = e.id
                SET e.statut = 'confirmee' WHERE r.paid_at IS NOT NULL AND r.status = 'Confirmée' AND e.statut = 'a_payer'");
    // réservation annulée ou délai dépassé => la place est libérée
    $st = $pdo->prepare("DELETE e FROM event_registration e JOIN reservations r ON r.registration_id = e.id
                         WHERE r.status IN ('Annulée','Refusée','Expirée')
                            OR (e.statut = 'a_payer' AND r.status = 'En attente de paiement' AND r.expire_at < ?)");
    $st->execute([date('Y-m-d H:i:s')]);
    // inscription annulée => réservation annulée
    $pdo->exec("UPDATE reservations r LEFT JOIN event_registration e ON e.id = r.registration_id
                SET r.status = 'Annulée' WHERE r.registration_id IS NOT NULL AND e.id IS NULL
                AND r.status NOT IN ('Annulée','Refusée','Expirée')");
}
