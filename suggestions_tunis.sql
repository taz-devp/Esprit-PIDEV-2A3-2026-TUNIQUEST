-- Suggestions a ajouter (lieux de Tunis). Prix, stocks et etoiles non indiquees : FICTIFS (demonstration).
-- Ouvrez le site une fois, puis phpMyAdmin > yalladev_db > Importer. Ajoutez ensuite vos photos dans le back-office.
SET NAMES utf8mb4;
USE `yalladev_db`;

INSERT INTO resources (name, description, type, total_qty, price, image_url, status)
SELECT * FROM (
    SELECT 'Visite guidée de Carthage' AS n, 'Sites archéologiques avec un guide (billet d''entrée non compris).' AS d, 'Guide Touristique' AS t, 10 AS q, 60.00 AS p, '' AS i, 'Disponible' AS s
    UNION ALL SELECT 'Visite guidée du Musée du Bardo', 'Mosaïques et histoire de la Tunisie (billet non compris).', 'Guide Touristique', 10, 55.00, '', 'Disponible'
    UNION ALL SELECT 'Balade guidée à Sidi Bou Saïd', 'Ruelles bleues et blanches, vue sur le golfe.', 'Guide Touristique', 8, 40.00, '', 'Disponible'
    UNION ALL SELECT 'Atelier cuisine tunisienne', 'Préparation d''un repas traditionnel avec un chef.', 'Activité / Culture', 8, 90.00, '', 'Disponible'
    UNION ALL SELECT 'Balade en bateau dans le golfe de Tunis', 'Sortie en mer d''environ deux heures.', 'Activité / Mer', 12, 70.00, '', 'Disponible'
    UNION ALL SELECT 'Location vélo - La Marsa', 'Vélo et casque pour la journée.', 'Véhicule / Transport', 15, 25.00, '', 'Disponible'
) x WHERE NOT EXISTS (SELECT 1 FROM resources r WHERE r.name = x.n);

INSERT INTO hotels (name, city, stars, description)
SELECT * FROM (
    SELECT 'Four Seasons Hotel Tunis' AS n, 'Gammarth' AS c, 5 AS s, 'Hôtel en bord de mer à Gammarth.' AS d
    UNION ALL SELECT 'Dar Said', 'Sidi Bou Said', NULL, 'Maison d''hôtes de charme avec piscine et hammam.'
    UNION ALL SELECT 'La Villa Bleue', 'Sidi Bou Said', NULL, 'Hôtel de caractère à Sidi Bou Saïd.'
    UNION ALL SELECT 'Dar El Médina', 'Tunis', NULL, 'Maison traditionnelle dans la médina.'
    UNION ALL SELECT 'Tunis Marriott Hotel', 'Tunis', NULL, 'Hôtel moderne à Tunis.'
) x WHERE NOT EXISTS (SELECT 1 FROM hotels h WHERE h.name = x.n);

INSERT INTO restaurants (name, city, cuisine, address, description)
SELECT * FROM (
    SELECT 'Dar Zarrouk' AS n, 'Sidi Bou Said' AS c, 'Tunisienne' AS k, 'Rue Hedi Zarrouk' AS a, 'Table à Sidi Bou Saïd.' AS d
    UNION ALL SELECT 'La Falaise', 'La Marsa', 'Poisson et fruits de mer', 'Corniche de La Marsa', 'Restaurant sur la corniche.'
    UNION ALL SELECT 'Le Pirate', 'Sidi Bou Said', 'Méditerranéenne', 'Port de plaisance', 'Restaurant au port de Sidi Bou Saïd.'
    UNION ALL SELECT 'La Rambla', 'La Goulette', 'Tapas', '18 Avenue Roosevelt', 'Adresse à La Goulette.'
) x WHERE NOT EXISTS (SELECT 1 FROM restaurants t WHERE t.name = x.n);

INSERT INTO resources (name, description, type, total_qty, price, image_url, status, hotel_id)
SELECT CONCAT('Chambre double - ', h.name), 'Chambre pour deux personnes (prix de démonstration).', 'Hébergement / Hôtel', 5,
       CASE h.name WHEN 'Four Seasons Hotel Tunis' THEN 750 WHEN 'Tunis Marriott Hotel' THEN 390 WHEN 'Dar Said' THEN 330 WHEN 'La Villa Bleue' THEN 360 ELSE 260 END,
       '', 'Disponible', h.id
FROM hotels h WHERE h.name IN ('Four Seasons Hotel Tunis','Dar Said','La Villa Bleue','Dar El Médina','Tunis Marriott Hotel')
  AND NOT EXISTS (SELECT 1 FROM resources r WHERE r.hotel_id = h.id);

INSERT INTO resources (name, description, type, total_qty, price, image_url, status, restaurant_id)
SELECT CONCAT('Table 2 personnes - ', t.name), 'Acompte de réservation (montant de démonstration).', 'Restaurant / Table', 8,
       CASE t.name WHEN 'La Falaise' THEN 40 WHEN 'Le Pirate' THEN 35 WHEN 'Dar Zarrouk' THEN 30 ELSE 20 END, '', 'Disponible', t.id
FROM restaurants t WHERE t.name IN ('Dar Zarrouk','La Falaise','Le Pirate','La Rambla')
  AND NOT EXISTS (SELECT 1 FROM resources r WHERE r.restaurant_id = t.id);
