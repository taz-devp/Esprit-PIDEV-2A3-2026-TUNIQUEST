<?php
class EventRegistration
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function find(int $id)
    {
        $st = $this->db->prepare('SELECT * FROM event_registration WHERE id = :id');
        $st->execute(['id' => $id]);
        return $st->fetch();
    }

    public function findByUserEvent(int $userId, int $eventId)
    {
        $st = $this->db->prepare(
            'SELECT * FROM event_registration WHERE user_id = :u AND event_id = :e'
        );
        $st->execute(['u' => $userId, 'e' => $eventId]);
        return $st->fetch();
    }

    /** Détails complets (utilisateur + événement + catégorie) : emails et billet */
    public function details(int $id)
    {
        $st = $this->db->prepare(
            'SELECT r.*, u.nom AS user_nom, u.email,
                    e.titre, e.lieu, e.date_debut, e.date_fin,
                    c.nom AS categorie_nom
             FROM event_registration r
             JOIN user u ON u.id = r.user_id
             JOIN event e ON e.id = r.event_id
             LEFT JOIN ticket_category c ON c.id = r.ticket_category_id
             WHERE r.id = :id'
        );
        $st->execute(['id' => $id]);
        return $st->fetch();
    }

    /**
     * Inscrits confirmés dans le "périmètre de quota" :
     * la catégorie si elle existe, sinon l'événement entier.
     */
    public function countConfirmed(int $eventId, ?int $categoryId = null): int
    {
        if ($categoryId !== null) {
            $st = $this->db->prepare(
                "SELECT COUNT(*) FROM event_registration
                 WHERE ticket_category_id = :c AND statut = 'confirmee'"
            );
            $st->execute(['c' => $categoryId]);
        } else {
            $st = $this->db->prepare(
                "SELECT COUNT(*) FROM event_registration
                 WHERE event_id = :e AND ticket_category_id IS NULL AND statut = 'confirmee'"
            );
            $st->execute(['e' => $eventId]);
        }
        return (int) $st->fetchColumn();
    }

    /** JOIN : inscriptions d'un utilisateur (Front Office) */
    public function byUser(int $userId): array
    {
        $st = $this->db->prepare(
            'SELECT r.*, e.titre, e.lieu, e.date_debut, e.date_fin, c.nom AS categorie_nom
             FROM event_registration r
             JOIN event e ON e.id = r.event_id
             LEFT JOIN ticket_category c ON c.id = r.ticket_category_id
             WHERE r.user_id = :u
             ORDER BY e.date_debut ASC'
        );
        $st->execute(['u' => $userId]);
        return $st->fetchAll();
    }

    /** JOIN : inscrits d'un événement (Back Office) */
    public function byEvent(int $eventId): array
    {
        $st = $this->db->prepare(
            'SELECT r.*, u.nom, u.email, c.nom AS categorie_nom
             FROM event_registration r
             JOIN user u ON u.id = r.user_id
             LEFT JOIN ticket_category c ON c.id = r.ticket_category_id
             WHERE r.event_id = :e
             ORDER BY r.date_inscription ASC, r.id ASC'
        );
        $st->execute(['e' => $eventId]);
        return $st->fetchAll();
    }

    /** Règle avancée : détection de conflit d'horaire */
    private function hasConflict(int $userId, array $event): bool
    {
        $st = $this->db->prepare(
            'SELECT COUNT(*) FROM event_registration r
             JOIN event e ON e.id = r.event_id
             WHERE r.user_id = :u AND e.id <> :eid
               AND e.date_debut < :fin AND e.date_fin > :debut'
        );
        $st->execute([
            'u'     => $userId,
            'eid'   => $event['id'],
            'fin'   => $event['date_fin'],
            'debut' => $event['date_debut'],
        ]);
        return (int) $st->fetchColumn() > 0;
    }

    private function generateCode(): string
    {
        return 'FEST-' . strtoupper(bin2hex(random_bytes(4)));
    }

    /** Inscription avec toutes les règles métiers (catégories, quotas, liste d'attente) */
    public function register(int $userId, int $eventId, ?int $categoryId = null): array
    {
        $fail = fn(string $m) => ['ok' => false, 'msg' => $m];

        $event = (new Event())->find($eventId);
        if (!$event) {
            return $fail('Événement introuvable.');
        }
        if (strtotime($event['date_debut']) <= time()) {
            return $fail('Impossible de s\'inscrire à un événement déjà commencé ou passé.');
        }
        if ($this->findByUserEvent($userId, $eventId)) {
            return $fail('Vous êtes déjà inscrit à cet événement.');
        }
        if ($this->hasConflict($userId, $event)) {
            return $fail('Conflit d\'horaire avec un autre événement auquel vous êtes inscrit.');
        }

        $cats = new TicketCategory();
        $hasCategories = count($cats->forEvent($eventId)) > 0;
        $prix = 0.0;
        $scopeCategory = null;
        $limit = (int) $event['capacite_max'];

        if ($hasCategories) {
            if (!$categoryId) {
                return $fail('Veuillez choisir une catégorie de billet.');
            }
            $category = $cats->find($categoryId);
            if (!$category || (int) $category['event_id'] !== $eventId) {
                return $fail('Catégorie de billet invalide.');
            }
            $window = TicketCategory::window($category);
            if ($window === 'a_venir') {
                return $fail('La vente de cette catégorie n\'a pas encore commencé.');
            }
            if ($window === 'termine') {
                return $fail('La vente de cette catégorie est terminée.');
            }
            $prix = (float) $category['prix'];
            $scopeCategory = (int) $category['id'];
            $limit = (int) $category['quantite'];
        }

        // Quota atteint => liste d'attente automatique
        $statut = $this->countConfirmed($eventId, $scopeCategory) < $limit ? 'confirmee' : 'en_attente';

        try {
            $st = $this->db->prepare(
                'INSERT INTO event_registration (user_id, event_id, ticket_category_id, prix_paye, code_billet, statut)
                 VALUES (:u, :e, :c, :p, :code, :s)'
            );
            $st->execute([
                'u' => $userId, 'e' => $eventId, 'c' => $scopeCategory,
                'p' => $prix, 'code' => $this->generateCode(), 's' => $statut,
            ]);
            $id = (int) $this->db->lastInsertId();
        } catch (PDOException $ex) {
            return $fail('Inscription impossible (doublon).');
        }

        return [
            'ok'     => true,
            'id'     => $id,
            'statut' => $statut,
            'msg'    => $statut === 'confirmee'
                ? 'Inscription confirmée !'
                : 'Catégorie complète : vous êtes sur la liste d\'attente.',
        ];
    }

    /** Annulation par l'utilisateur (délai minimum de 24 h) */
    public function cancel(int $userId, int $eventId): array
    {
        $reg   = $this->findByUserEvent($userId, $eventId);
        $event = (new Event())->find($eventId);
        if (!$reg || !$event) {
            return ['ok' => false, 'msg' => 'Inscription introuvable.'];
        }
        if (strtotime($event['date_debut']) - time() < 24 * 3600) {
            return ['ok' => false, 'msg' => 'Annulation impossible moins de 24 h avant l\'événement.'];
        }
        $details  = $this->details((int) $reg['id']);
        $promoted = $this->delete((int) $reg['id']);
        return ['ok' => true, 'msg' => 'Inscription annulée.', 'cancelled' => $details, 'promoted' => $promoted];
    }

    public function updateStatus(int $id, string $statut): void
    {
        $st = $this->db->prepare('UPDATE event_registration SET statut = :s WHERE id = :id');
        $st->execute(['s' => $statut, 'id' => $id]);
    }

    /** Suppression + promotion automatique. Retourne l'id de l'inscription promue (ou null). */
    public function delete(int $id): ?int
    {
        $reg = $this->find($id);
        if (!$reg) {
            return null;
        }
        $st = $this->db->prepare('DELETE FROM event_registration WHERE id = :id');
        $st->execute(['id' => $id]);

        if ($reg['statut'] === 'confirmee') {
            return $this->promoteNext(
                (int) $reg['event_id'],
                $reg['ticket_category_id'] !== null ? (int) $reg['ticket_category_id'] : null
            );
        }
        return null;
    }

    private function promoteNext(int $eventId, ?int $categoryId): ?int
    {
        if ($categoryId !== null) {
            $cat = (new TicketCategory())->find($categoryId);
            $limit = $cat ? (int) $cat['quantite'] : 0;
        } else {
            $event = (new Event())->find($eventId);
            $limit = $event ? (int) $event['capacite_max'] : 0;
        }
        if ($this->countConfirmed($eventId, $categoryId) >= $limit) {
            return null;
        }
        $st = $this->db->prepare(
            "SELECT id FROM event_registration
             WHERE event_id = :e AND ticket_category_id <=> :c AND statut = 'en_attente'
             ORDER BY date_inscription ASC, id ASC LIMIT 1"
        );
        $st->execute(['e' => $eventId, 'c' => $categoryId]);
        $next = $st->fetchColumn();
        if ($next) {
            $this->updateStatus((int) $next, 'confirmee');
            return (int) $next;
        }
        return null;
    }
}
