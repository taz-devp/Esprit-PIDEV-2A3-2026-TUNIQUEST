<?php
// Catégories de billets d'un événement : First Release, Second Release, VIP...
class TicketCategory
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function forEvent(int $eventId): array
    {
        $st = $this->db->prepare(
            "SELECT c.*,
               (SELECT COUNT(*) FROM event_registration r
                 WHERE r.ticket_category_id = c.id AND r.statut = 'confirmee') AS confirmes,
               (SELECT COUNT(*) FROM event_registration r
                 WHERE r.ticket_category_id = c.id AND r.statut = 'en_attente') AS attente
             FROM ticket_category c
             WHERE c.event_id = :e
             ORDER BY c.vente_debut ASC, c.prix ASC"
        );
        $st->execute(['e' => $eventId]);
        return $st->fetchAll();
    }

    public function find(int $id)
    {
        $st = $this->db->prepare('SELECT * FROM ticket_category WHERE id = :id');
        $st->execute(['id' => $id]);
        return $st->fetch();
    }

    public function create(array $d): int
    {
        $st = $this->db->prepare(
            'INSERT INTO ticket_category (event_id, nom, prix, quantite, vente_debut, vente_fin)
             VALUES (:event_id, :nom, :prix, :quantite, :vente_debut, :vente_fin)'
        );
        $st->execute([
            'event_id'    => (int) $d['event_id'],
            'nom'         => $d['nom'],
            'prix'        => (float) $d['prix'],
            'quantite'    => (int) $d['quantite'],
            'vente_debut' => $d['vente_debut'],
            'vente_fin'   => $d['vente_fin'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $st = $this->db->prepare(
            'UPDATE ticket_category SET nom = :nom, prix = :prix, quantite = :quantite,
                    vente_debut = :vente_debut, vente_fin = :vente_fin
             WHERE id = :id'
        );
        $st->execute([
            'nom'         => $d['nom'],
            'prix'        => (float) $d['prix'],
            'quantite'    => (int) $d['quantite'],
            'vente_debut' => $d['vente_debut'],
            'vente_fin'   => $d['vente_fin'],
            'id'          => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM ticket_category WHERE id = :id');
        $st->execute(['id' => $id]);
    }

    public function countRegistrations(int $id): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM event_registration WHERE ticket_category_id = :id');
        $st->execute(['id' => $id]);
        return (int) $st->fetchColumn();
    }

    /** Total des places déjà réparties entre les catégories d'un événement */
    public function totalQuantite(int $eventId, ?int $excludeId = null): int
    {
        $sql = 'SELECT COALESCE(SUM(quantite), 0) FROM ticket_category WHERE event_id = :e';
        $params = ['e' => $eventId];
        if ($excludeId) {
            $sql .= ' AND id <> :x';
            $params['x'] = $excludeId;
        }
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    /** Fenêtre de vente : a_venir, en_vente ou termine */
    public static function window(array $c): string
    {
        $now = time();
        if ($now < strtotime($c['vente_debut'])) {
            return 'a_venir';
        }
        if ($now > strtotime($c['vente_fin'])) {
            return 'termine';
        }
        return 'en_vente';
    }

    /** Validation + règles métiers des catégories */
    public static function validate(array $d, array $event, int $autresQuantites): array
    {
        $errors = [];
        $nom = $d['nom'] ?? '';
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            $errors['nom'] = 'Le nom doit contenir entre 2 et 100 caractères.';
        }
        if (!is_numeric($d['prix'] ?? '') || (float) $d['prix'] < 0) {
            $errors['prix'] = 'Le prix doit être un nombre positif ou nul.';
        }
        $q = $d['quantite'] ?? '';
        if (!ctype_digit((string) $q) || (int) $q < 1) {
            $errors['quantite'] = 'La quantité doit être un entier positif.';
        } elseif ($autresQuantites + (int) $q > (int) $event['capacite_max']) {
            $reste = max(0, (int) $event['capacite_max'] - $autresQuantites);
            $errors['quantite'] = "Dépasse la capacité de l'événement (il reste $reste place(s) à répartir).";
        }
        $debut = strtotime($d['vente_debut'] ?? '');
        $fin   = strtotime($d['vente_fin'] ?? '');
        if (!$debut) {
            $errors['vente_debut'] = 'Date de début de vente invalide.';
        }
        if (!$fin) {
            $errors['vente_fin'] = 'Date de fin de vente invalide.';
        } elseif ($debut && $fin <= $debut) {
            $errors['vente_fin'] = 'La fin de vente doit être après le début de vente.';
        } elseif ($fin > strtotime($event['date_debut'])) {
            $errors['vente_fin'] = "La vente doit se terminer avant le début de l'événement.";
        }
        return $errors;
    }
}
