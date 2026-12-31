-- Base existante : supprime les doublons des profils et itinéraires, puis ajoute de nouveaux contenus.
-- Le site l'exécute tout seul UNE fois (modules/travel/config/Database.php) : rien à importer à la main.
SET NAMES utf8mb4;
USE tuniquest;

-- Doublon = même titre, même région, même durée (itinéraire) ; même libellé et mêmes centres d'intérêt (profil). On garde le plus ancien.
UPDATE trip t JOIN preference p ON p.id = t.preference_id
JOIN (SELECT MIN(id) AS keep_id, label, interests FROM preference GROUP BY label, interests) k
  ON k.label = p.label AND k.interests = p.interests
SET t.preference_id = k.keep_id;

INSERT IGNORE INTO preference_favorite (user_id, preference_id)
SELECT f.user_id, k.keep_id FROM preference_favorite f JOIN preference p ON p.id = f.preference_id
JOIN (SELECT MIN(id) AS keep_id, label, interests FROM preference GROUP BY label, interests) k
  ON k.label = p.label AND k.interests = p.interests;

DELETE p FROM preference p JOIN preference k
  ON k.label = p.label AND k.interests = p.interests AND k.id < p.id;

DELETE t FROM trip t JOIN trip k
  ON k.title = t.title AND k.duration = t.duration AND k.region = t.region AND k.id < t.id;

INSERT INTO preference (label, default_budget, interests, language)
SELECT n.* FROM (
  SELECT 'Famille & Plages' AS label, 700.00 AS default_budget, 'Plages, Détente, Djerba' AS interests, 'fr' AS language
  UNION ALL SELECT 'Saveurs & Artisanat', 450.00, 'Gastronomie, Poterie, Olive', 'fr'
  UNION ALL SELECT 'Nature & Randonnée', 500.00, 'Forêt, Montagne, Randonnée', 'fr'
  UNION ALL SELECT 'Faune & Oiseaux', 350.00, 'Ichkeul, Flamants roses, Lac', 'fr'
  UNION ALL SELECT 'Mer & Pêche', 400.00, 'Kerkennah, Bateau, Poisson', 'fr'
  UNION ALL SELECT 'Villages berbères', 550.00, 'Guermassa, Matmata, Randonnée', 'fr'
  UNION ALL SELECT 'Festivals & Musique', 450.00, 'Concert, El Jem, Soirée', 'fr'
) AS n
WHERE NOT EXISTS (SELECT 1 FROM preference p WHERE p.label = n.label);

INSERT INTO trip (preference_id, title, duration, region, stops)
SELECT p.id, n.title, n.duration, n.region, n.stops FROM (
  SELECT 'Famille & Plages' AS label, 'Djerba en famille' AS title, 4 AS duration, 'Djerba' AS region, 'Jour 1 : Houmt Souk et son marché\nJour 2 : Plage de Sidi Mahres\nJour 3 : Guellala, village des potiers\nJour 4 : Île aux Flamants roses' AS stops
  UNION ALL SELECT 'Famille & Plages', 'Ribats et plages du Sahel', 3, 'Sousse / Monastir', 'Jour 1 : Médina et Ribat de Sousse\nJour 2 : Plage de Port El Kantaoui\nJour 3 : Ribat de Monastir'
  UNION ALL SELECT 'Saveurs & Artisanat', 'Saveurs du Cap Bon', 2, 'Nabeul', 'Jour 1 : Atelier de poterie à Nabeul\nJour 2 : Cuisine du marché et huile d’olive à Hammamet'
  UNION ALL SELECT 'Nature & Randonnée', 'Le nord vert à pied', 3, 'Tabarka / Aïn Draham', 'Jour 1 : Les Aiguilles de Tabarka\nJour 2 : Forêt de Kroumirie, Aïn Draham\nJour 3 : Dunes et sentiers de Bizerte'
  UNION ALL SELECT 'City Break Tunis', 'Week-end à Tunis', 2, 'Grand Tunis', 'Jour 1 : Médina de Tunis et musée du Bardo\nJour 2 : Carthage et Sidi Bou Saïd'
  UNION ALL SELECT 'Faune & Oiseaux', 'Ichkeul, le lac aux flamants roses', 2, 'Bizerte', 'Jour 1 : Parc national de l’Ichkeul et ses oiseaux\nJour 2 : Vieux port de Bizerte'
  UNION ALL SELECT 'Mer & Pêche', 'Kerkennah avec les pêcheurs', 3, 'Sfax', 'Jour 1 : Traversée en bateau vers Kerkennah\nJour 2 : Pêche à la charfia\nJour 3 : Poisson grillé et baignade'
  UNION ALL SELECT 'Villages berbères', 'Villages berbères du Sud', 4, 'Tataouine', 'Jour 1 : Maisons troglodytes de Matmata\nJour 2 : Village perché de Guermassa\nJour 3 : Chenini et ses ksour\nJour 4 : Marché aux épices de Médenine'
  UNION ALL SELECT 'Festivals & Musique', 'El Jem, un soir de concert', 2, 'Mahdia', 'Jour 1 : Amphithéâtre et concert à El Jem\nJour 2 : Médina de Mahdia'
) AS n
JOIN (SELECT label, MIN(id) AS id FROM preference GROUP BY label) AS p ON p.label = n.label
WHERE NOT EXISTS (SELECT 1 FROM trip t WHERE t.title = n.title);
