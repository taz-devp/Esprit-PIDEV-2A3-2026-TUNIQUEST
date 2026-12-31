<?php
declare(strict_types=1);

/**
 * Statistiques du module Marketplace (Back Office) : requêtes agrégées sur annonce / categorie.
 */
class AnnonceStatsService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /** @return array<string,mixed> */
    public function all(): array
    {
        return [
            'overview'      => $this->overview(),
            'byCategorie'   => $this->byCategorie(),
            'byMonth'       => $this->byMonth(),
            'priceBuckets'  => $this->priceBuckets(),
            'topLocations'  => $this->topLocations(5),
            'languages'     => $this->languages(),
        ];
    }

    /** Chiffres clés : publiées / en attente / en cours / à venir / expirées, prix moyen. */
    public function overview(): array
    {
        $r = $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(statut = 'publiee')    AS publiees,
                    SUM(statut = 'en_attente') AS en_attente,
                    SUM(date_debut <= CURDATE() AND date_fin >= CURDATE()) AS en_cours,
                    SUM(date_debut > CURDATE())  AS a_venir,
                    SUM(date_fin < CURDATE())    AS expirees,
                    COALESCE(ROUND(AVG(prix), 2), 0) AS prix_moyen,
                    COALESCE(MIN(prix), 0) AS prix_min, COALESCE(MAX(prix), 0) AS prix_max
             FROM annonce"
        )->fetch();
        $r = array_map(static fn($v) => $v === null ? 0 : $v, $r);
        $r['categories'] = (int) $this->db->query('SELECT COUNT(*) FROM categorie')->fetchColumn();
        return $r;
    }

    /** Nombre de services et prix moyen par catégorie (LEFT JOIN : une catégorie vide apparaît avec 0). */
    public function byCategorie(): array
    {
        return $this->db->query(
            "SELECT c.nom_categorie, COUNT(a.id_annonce) AS annonces, ROUND(AVG(a.prix), 2) AS prix_moyen
             FROM categorie c LEFT JOIN annonce a ON a.id_categorie = c.id_categorie
             GROUP BY c.id_categorie, c.nom_categorie
             ORDER BY annonces DESC, c.nom_categorie"
        )->fetchAll();
    }

    /** Annonces par mois de début, de 3 mois avant à 8 mois après aujourd'hui (le calendrier de l'offre). @return array<string,int> */
    public function byMonth(): array
    {
        $start = (new DateTimeImmutable('first day of this month 00:00:00'))->modify('-3 months');
        $end   = $start->modify('+12 months');
        $stmt = $this->db->prepare(
            "SELECT DATE_FORMAT(date_debut, '%Y-%m') AS ym, COUNT(*) AS n
             FROM annonce WHERE date_debut >= :a AND date_debut < :b GROUP BY ym"
        );
        $stmt->execute([':a' => $start->format('Y-m-d'), ':b' => $end->format('Y-m-d')]);
        $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        $out = [];
        for ($i = 0; $i < 12; $i++) {
            $k = $start->modify("+$i months")->format('Y-m');
            $out[$k] = (int) ($rows[$k] ?? 0);
        }
        return $out;
    }

    /** Répartition des annonces par tranche de prix. @return array<string,int> */
    public function priceBuckets(): array
    {
        $r = $this->db->query(
            "SELECT SUM(prix < 50) AS b1, SUM(prix >= 50 AND prix < 100) AS b2,
                    SUM(prix >= 100 AND prix < 200) AS b3, SUM(prix >= 200) AS b4
             FROM annonce"
        )->fetch();
        return ['< 50 DT' => (int) $r['b1'], '50 – 99 DT' => (int) $r['b2'], '100 – 199 DT' => (int) $r['b3'], '200 DT et +' => (int) $r['b4']];
    }

    public function topLocations(int $limit = 5): array
    {
        $stmt = $this->db->prepare('SELECT localisation, COUNT(*) AS n FROM annonce GROUP BY localisation ORDER BY n DESC, localisation LIMIT :l');
        $stmt->bindValue(':l', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Langues parlées les plus proposées (spoken_languages est un tableau JSON). @return array<string,int> */
    public function languages(): array
    {
        $count = [];
        foreach ($this->db->query('SELECT spoken_languages FROM annonce')->fetchAll(PDO::FETCH_COLUMN) as $json) {
            foreach ((array) json_decode((string) $json, true) as $lang) {
                $count[(string) $lang] = ($count[(string) $lang] ?? 0) + 1;
            }
        }
        arsort($count);
        return $count;
    }
}
