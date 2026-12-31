<?php
// Catégories de billets d'un événement : First Release, Second Release, VIP...
class TicketCategory
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /** Catégories d'un événement, lues dans evenements.categories */
    private function load(int $eventId): array
    {
        $st = $this->db->prepare('SELECT categories FROM evenements WHERE id = :e');
        $st->execute(['e' => $eventId]);
        return json_decode((string) $st->fetchColumn(), true) ?: [];
    }

    private function save(int $eventId, array $cats): void
    {
        $st = $this->db->prepare('UPDATE evenements SET categories = :c WHERE id = :e');
        $st->execute(['c' => json_encode(array_values($cats), JSON_UNESCAPED_UNICODE), 'e' => $eventId]);
    }

    /** Toutes les catégories indexées par id (avec leur event_id) */
    private function everything(): array
    {
        $all = [];
        foreach ($this->db->query('SELECT id, categories FROM evenements')->fetchAll() as $row) {
            foreach (json_decode((string) $row['categories'], true) ?: [] as $c) {
                $all[(int) $c['id']] = $c + ['event_id' => (int) $row['id']];
            }
        }
        return $all;
    }

    /** Nom d'une catégorie à partir du JSON d'un événement */
    public static function nom(?string $json, $id): ?string
    {
        foreach (json_decode((string) $json, true) ?: [] as $c) {
            if ((int) $c['id'] === (int) $id) {
                return $c['nom'];
            }
        }
        return null;
    }

    public function forEvent(int $eventId): array
    {
        $st = $this->db->prepare(
            'SELECT statut, COUNT(*) AS n FROM event_registration WHERE ticket_category_id = :c GROUP BY statut'
        );
        $cats = $this->load($eventId);
        foreach ($cats as &$c) {
            $st->execute(['c' => $c['id']]);
            $n = array_column($st->fetchAll(), 'n', 'statut');
            $c['event_id'] = $eventId;
            $c['confirmes'] = (int) ($n['confirmee'] ?? 0) + (int) ($n['a_payer'] ?? 0);
            $c['attente'] = (int) ($n['en_attente'] ?? 0);
            $c['prix_actuel'] = Metier::prixDynamique((float) $c['prix'], $c['confirmes'], (int) $c['quantite']);
        }
        unset($c);
        usort($cats, fn($a, $b) => [$a['vente_debut'], (float) $a['prix']] <=> [$b['vente_debut'], (float) $b['prix']]);
        return $cats;
    }

    public function find(int $id)
    {
        return $this->everything()[$id] ?? false;
    }

    private function fields(array $d): array
    {
        return [
            'nom'         => $d['nom'],
            'prix'        => (float) $d['prix'],
            'quantite'    => (int) $d['quantite'],
            'vente_debut' => $d['vente_debut'],
            'vente_fin'   => $d['vente_fin'],
        ];
    }

    public function create(array $d): int
    {
        $ids = array_keys($this->everything());
        $id = $ids ? max($ids) + 1 : 1;
        $cats = $this->load((int) $d['event_id']);
        $cats[] = ['id' => $id] + $this->fields($d);
        $this->save((int) $d['event_id'], $cats);
        return $id;
    }

    public function update(int $id, array $d): void
    {
        if (!$cat = $this->find($id)) {
            return;
        }
        $cats = $this->load($cat['event_id']);
        foreach ($cats as &$c) {
            if ((int) $c['id'] === $id) {
                $c = ['id' => $id] + $this->fields($d);
            }
        }
        unset($c);
        $this->save($cat['event_id'], $cats);
    }

    public function delete(int $id): void
    {
        if ($cat = $this->find($id)) {
            $this->save($cat['event_id'], array_filter($this->load($cat['event_id']), fn($c) => (int) $c['id'] !== $id));
        }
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
        $total = 0;
        foreach ($this->load($eventId) as $c) {
            if ((int) $c['id'] !== (int) $excludeId) {
                $total += (int) $c['quantite'];
            }
        }
        return $total;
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
