<?php
// Module Défis : participation d'un voyageur, points gagnés et récompenses échangées
class Participation
{
    public const STATUTS = ['En attente', 'En cours', 'Validé', 'Refusé'];

    /** Niveaux : points gagnés au total => nom */
    public const NIVEAUX = [0 => 'Voyageur', 100 => 'Explorateur', 300 => 'Aventurier', 600 => 'Ambassadeur'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /** Participations d'un utilisateur, rangées par défi : [challenge_id => ligne] */
    public function ofUser(int $userId): array
    {
        $st = $this->db->prepare(
            'SELECT p.*, c.titre, c.description, c.date_debut, c.date_fin, c.points AS points_defi, c.statut AS statut_defi
             FROM challenge_participations p JOIN challenges c ON c.id = p.challenge_id
             WHERE p.user_id = :u ORDER BY p.updated_at DESC, p.id DESC'
        );
        $st->execute(['u' => $userId]);
        return array_column($st->fetchAll(), null, 'challenge_id');
    }

    /** Rejoint un défi. Retourne une erreur ou null. */
    public function join(int $challengeId, int $userId): ?string
    {
        $challenge = (new Challenge())->find($challengeId);
        if (!$challenge || !self::isOpen($challenge)) {
            return 'Ce défi n’est pas ouvert à la participation.';
        }
        $st = $this->db->prepare('INSERT IGNORE INTO challenge_participations (challenge_id, user_id) VALUES (:c, :u)');
        $st->execute(['c' => $challengeId, 'u' => $userId]);
        return $st->rowCount() ? null : 'Vous participez déjà à ce défi.';
    }

    /** Envoie la preuve (texte + photo facultative). Une preuve refusée peut être renvoyée. */
    public function submit(int $challengeId, int $userId, string $proof, string $photo): ?string
    {
        $challenge = (new Challenge())->find($challengeId);
        if (!$challenge || !self::isOpen($challenge)) {
            return 'Ce défi est terminé.';
        }
        $st = $this->db->prepare(
            "UPDATE challenge_participations
             SET statut = 'En attente', preuve = :t, photo = IF(:p1 = '', photo, :p2), commentaire = NULL
             WHERE challenge_id = :c AND user_id = :u AND statut IN ('En cours', 'Refusé')"
        );
        $st->execute(['t' => $proof, 'p1' => $photo, 'p2' => $photo, 'c' => $challengeId, 'u' => $userId]);
        return $st->rowCount() ? null : 'Cette preuve ne peut plus être envoyée.';
    }

    public static function isOpen(array $challenge): bool
    {
        $today = date('Y-m-d');
        return $challenge['statut'] === 'Actif' && $challenge['date_debut'] <= $today && $challenge['date_fin'] >= $today;
    }

    /** ['gagnes', 'depenses', 'solde', 'niveau', 'suivant', 'reste', 'progression'] */
    public function score(int $userId): array
    {
        $st = $this->db->prepare(
            "SELECT (SELECT COALESCE(SUM(points), 0) FROM challenge_participations WHERE user_id = :u1 AND statut = 'Validé') AS gagnes,
                    (SELECT COALESCE(SUM(points), 0) FROM reward_claims WHERE user_id = :u2) AS depenses"
        );
        $st->execute(['u1' => $userId, 'u2' => $userId]);
        $row = array_map('intval', $st->fetch());
        $level = 'Voyageur';
        $floor = 0;
        $next = null;
        foreach (self::NIVEAUX as $min => $name) {
            if ($row['gagnes'] >= $min) {
                [$level, $floor] = [$name, $min];
            } else {
                $next = ['nom' => $name, 'min' => $min];
                break;
            }
        }
        return $row + [
            'solde'       => $row['gagnes'] - $row['depenses'],
            'niveau'      => $level,
            'suivant'     => $next['nom'] ?? null,
            'reste'       => $next ? $next['min'] - $row['gagnes'] : 0,
            'progression' => $next ? (int) round(($row['gagnes'] - $floor) * 100 / ($next['min'] - $floor)) : 100,
        ];
    }

    /** Meilleurs voyageurs ; le nom de famille est réduit à son initiale. */
    public function ranking(int $limit = 5): array
    {
        $rows = $this->db->query(
            "SELECT u.id, u.full_name, SUM(p.points) AS points, COUNT(*) AS defis
             FROM challenge_participations p JOIN users u ON u.id = p.user_id
             WHERE p.statut = 'Validé' GROUP BY u.id, u.full_name
             ORDER BY points DESC, MAX(p.updated_at) LIMIT " . $limit
        )->fetchAll();
        foreach ($rows as &$r) {
            $parts = preg_split('/\s+/', trim($r['full_name']));
            $r['nom'] = $parts[0] . (isset($parts[1]) ? ' ' . mb_strtoupper(mb_substr(end($parts), 0, 1)) . '.' : '');
        }
        return $rows;
    }

    /** Échange des points contre une récompense. Retourne [erreur|null, code|null]. */
    public function claim(int $rewardId, int $userId): array
    {
        $reward = (new Reward())->find($rewardId);
        if (!$reward) {
            return ['Récompense introuvable.', null];
        }
        $this->db->beginTransaction();
        // La ligne de l'utilisateur est verrouillée : deux clics rapides ne dépensent pas deux fois les mêmes points.
        $this->db->prepare('SELECT id FROM users WHERE id = :u FOR UPDATE')->execute(['u' => $userId]);
        $cost = (int) $reward['points_requis'];
        if ($this->score($userId)['solde'] < $cost) {
            $this->db->rollBack();
            return ['Vous n’avez pas encore assez de points.', null];
        }
        $code = 'TQ-' . strtoupper(bin2hex(random_bytes(4)));
        $this->db->prepare('INSERT INTO reward_claims (reward_id, user_id, points, code) VALUES (:r, :u, :p, :c)')
            ->execute(['r' => $rewardId, 'u' => $userId, 'p' => $cost, 'c' => $code]);
        $this->db->commit();
        return [null, $code];
    }

    public function claimsOf(int $userId): array
    {
        $st = $this->db->prepare(
            'SELECT rc.*, r.nom, r.type FROM reward_claims rc JOIN rewards r ON r.id = rc.reward_id WHERE rc.user_id = :u ORDER BY rc.id DESC'
        );
        $st->execute(['u' => $userId]);
        return $st->fetchAll();
    }

    /* ---------- Back office ---------- */

    public function all(): array
    {
        return $this->db->query(
            "SELECT p.*, c.titre, c.points AS points_defi, u.full_name, u.email
             FROM challenge_participations p
             JOIN challenges c ON c.id = p.challenge_id
             JOIN users u ON u.id = p.user_id
             ORDER BY FIELD(p.statut, 'En attente', 'En cours', 'Refusé', 'Validé'), p.updated_at DESC"
        )->fetchAll();
    }

    public function claims(): array
    {
        return $this->db->query(
            "SELECT rc.*, r.nom, u.full_name FROM reward_claims rc
             JOIN rewards r ON r.id = rc.reward_id JOIN users u ON u.id = rc.user_id
             ORDER BY FIELD(rc.statut, 'À retirer', 'Remis'), rc.id DESC"
        )->fetchAll();
    }

    public function pending(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM challenge_participations WHERE statut = 'En attente'")->fetchColumn();
    }

    public function approve(int $id): bool
    {
        $st = $this->db->prepare(
            "UPDATE challenge_participations p JOIN challenges c ON c.id = p.challenge_id
             SET p.statut = 'Validé', p.points = c.points, p.commentaire = NULL
             WHERE p.id = :id AND p.statut = 'En attente'"
        );
        $st->execute(['id' => $id]);
        return $st->rowCount() > 0;
    }

    public function refuse(int $id, string $comment): bool
    {
        $st = $this->db->prepare(
            "UPDATE challenge_participations SET statut = 'Refusé', commentaire = :m WHERE id = :id AND statut = 'En attente'"
        );
        $st->execute(['m' => $comment, 'id' => $id]);
        return $st->rowCount() > 0;
    }

    public function deliver(int $id): bool
    {
        $st = $this->db->prepare("UPDATE reward_claims SET statut = 'Remis' WHERE id = :id AND statut = 'À retirer'");
        $st->execute(['id' => $id]);
        return $st->rowCount() > 0;
    }

    public function challengeUsed(int $challengeId): bool
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM challenge_participations WHERE challenge_id = :c');
        $st->execute(['c' => $challengeId]);
        return (int) $st->fetchColumn() > 0;
    }

    public function rewardUsed(int $rewardId): bool
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM reward_claims WHERE reward_id = :r');
        $st->execute(['r' => $rewardId]);
        return (int) $st->fetchColumn() > 0;
    }
}
