<?php
class Event
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /** Liste des événements (jointure avec user) + nombre d'inscrits confirmés */
    public function all(?string $search = null, ?int $organisateurId = null, ?string $date = null): array
    {
        $sql = "SELECT e.*, u.nom AS organisateur_nom,
                  (SELECT COUNT(*) FROM event_registration r
                    WHERE r.event_id = e.id AND r.statut = 'confirmee') AS inscrits
                FROM evenements e
                JOIN ev_users u ON u.id = e.organisateur_id
                WHERE 1 = 1";
        $params = [];
        if ($search) {
            $sql .= ' AND (e.titre LIKE :s1 OR e.lieu LIKE :s2)';
            $params['s1'] = $params['s2'] = "%$search%";
        }
        if ($date) {
            $sql .= ' AND :d BETWEEN DATE(e.date_debut) AND DATE(e.date_fin)';
            $params['d'] = $date;
        }
        if ($organisateurId) {
            $sql .= ' AND e.organisateur_id = :org';
            $params['org'] = $organisateurId;
        }
        $sql .= ' ORDER BY e.date_debut ASC';
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return array_map([$this, 'prixMin'], $st->fetchAll());
    }

    private function prixMin(array $e): array
    {
        $prix = array_column(json_decode((string) ($e['categories'] ?? ''), true) ?: [], 'prix');
        $e['prix_min'] = $prix ? min($prix) : null;
        return $e;
    }

    public function find(int $id)
    {
        $st = $this->db->prepare(
            "SELECT e.*, u.nom AS organisateur_nom,
               (SELECT COUNT(*) FROM event_registration r
                 WHERE r.event_id = e.id AND r.statut = 'confirmee') AS inscrits
             FROM evenements e JOIN ev_users u ON u.id = e.organisateur_id
             WHERE e.id = :id"
        );
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        return $row ? $this->prixMin($row) : false;
    }

    public function create(array $d): int
    {
        $st = $this->db->prepare(
            'INSERT INTO evenements (titre, description, date_debut, date_fin, lieu, capacite_max, organisateur_id)
             VALUES (:titre, :description, :date_debut, :date_fin, :lieu, :capacite_max, :organisateur_id)'
        );
        $st->execute([
            'titre'           => $d['titre'],
            'description'     => $d['description'],
            'date_debut'      => $d['date_debut'],
            'date_fin'        => $d['date_fin'],
            'lieu'            => $d['lieu'],
            'capacite_max'    => (int) $d['capacite_max'],
            'organisateur_id' => (int) $d['organisateur_id'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $st = $this->db->prepare(
            'UPDATE evenements SET titre = :titre, description = :description, date_debut = :date_debut,
                    date_fin = :date_fin, lieu = :lieu, capacite_max = :capacite_max
             WHERE id = :id'
        );
        $st->execute([
            'titre'        => $d['titre'],
            'description'  => $d['description'],
            'date_debut'   => $d['date_debut'],
            'date_fin'     => $d['date_fin'],
            'lieu'         => $d['lieu'],
            'capacite_max' => (int) $d['capacite_max'],
            'id'           => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $st = $this->db->prepare('DELETE FROM evenements WHERE id = :id');
        $st->execute(['id' => $id]);
    }

    /** Statistiques pour le tableau de bord organisateur */
    public function stats(?int $organisateurId = null): array
    {
        $sql = "SELECT e.id, e.titre, e.date_debut, e.capacite_max,
                  COALESCE(SUM(r.statut = 'confirmee'), 0) AS confirmes,
                  MIN(r.date_inscription) AS premiere,
                  COALESCE(SUM(r.statut = 'en_attente'), 0) AS attente,
                  COALESCE(SUM(CASE WHEN r.statut = 'confirmee' AND (r.mode_paiement IS NULL OR r.encaisse_le IS NOT NULL)
                                    THEN r.prix_paye END), 0) AS revenus
                FROM evenements e
                LEFT JOIN event_registration r ON r.event_id = e.id";
        $params = [];
        if ($organisateurId) {
            $sql .= ' WHERE e.organisateur_id = :org';
            $params['org'] = $organisateurId;
        }
        $sql .= ' GROUP BY e.id ORDER BY e.date_debut ASC';
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    /** Validation côté serveur + règles métiers simples */
    public static function validate(array $d, bool $isNew): array
    {
        $errors = [];
        $titre = $d['titre'] ?? '';
        if (mb_strlen($titre) < 3 || mb_strlen($titre) > 150) {
            $errors['titre'] = 'Le titre doit contenir entre 3 et 150 caractères.';
        }
        if (trim($d['lieu'] ?? '') === '') {
            $errors['lieu'] = 'Le lieu est obligatoire.';
        }
        $debut = strtotime($d['date_debut'] ?? '');
        $fin   = strtotime($d['date_fin'] ?? '');
        if (!$debut) {
            $errors['date_debut'] = 'Date de début invalide.';
        } elseif ($isNew && $debut <= time()) {
            $errors['date_debut'] = 'La date de début doit être dans le futur.';
        }
        if (!$fin) {
            $errors['date_fin'] = 'Date de fin invalide.';
        } elseif ($debut && $fin <= $debut) {
            $errors['date_fin'] = 'La date de fin doit être après la date de début.';
        }
        $cap = $d['capacite_max'] ?? '';
        if (!ctype_digit((string) $cap) || (int) $cap < 1) {
            $errors['capacite_max'] = 'La capacité doit être un entier positif.';
        }
        return $errors;
    }
}
