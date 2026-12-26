-- Hotels et restaurants reels du Grand Tunis. Ouvrez le site une fois AVANT d'importer ce fichier.
-- ATTENTION : prix, stocks et code promo FICTIFS (demonstration).
SET NAMES utf8mb4;
USE `yalladev_db`;

INSERT INTO hotels (name, city, stars, description)
SELECT * FROM (
    SELECT 'The Residence Tunis' AS name, 'Gammarth' AS city, 5 AS stars, 'Hôtel face au golfe de Tunis, avec golf et piscines.' AS description
    UNION ALL SELECT 'Dar El Jeld Hôtel & Spa', 'Tunis', 5, 'Demeure tunisienne de la médina, avec spa et restaurant.'
    UNION ALL SELECT 'Mövenpick Hotel du Lac Tunis', 'Tunis', NULL, 'Hôtel avec vue sur le lac, spa et salle de sport.'
    UNION ALL SELECT 'Mövenpick Hotel Gammarth Tunis', 'Gammarth', NULL, 'Hôtel avec plage privée, piscines et spa.'
) t WHERE NOT EXISTS (SELECT 1 FROM hotels h WHERE h.name = t.name);

INSERT INTO restaurants (name, city, cuisine, address, description)
SELECT * FROM (
    SELECT 'Dar El Jeld' AS name, 'Tunis' AS city, 'Tunisienne' AS cuisine, '5-10 Rue Dar El Jeld' AS address, 'Restaurant traditionnel au coeur de la médina.' AS description
    UNION ALL SELECT 'Dar Belhadj', 'Tunis', 'Tunisienne', '17 Rue Tamis, La Kasbah', 'Table traditionnelle près des souks de la médina.'
    UNION ALL SELECT 'Fondouk El Attarine', 'Tunis', 'Tunisienne', '9 bis Souk El Attarine', 'Cuisine tunisienne raffinée dans les souks.'
    UNION ALL SELECT 'Au Bon Vieux Temps', 'Sidi Bou Said', 'Méditerranéenne', '56 Rue Hedi Zarrouk', 'Terrasse avec vue sur la baie de Tunis.'
    UNION ALL SELECT 'Le Golfe', 'La Marsa', 'Poisson et fruits de mer', '5 Rue El Arbi Zarrouk', 'Restaurant de poisson à La Marsa.'
) t WHERE NOT EXISTS (SELECT 1 FROM restaurants r WHERE r.name = t.name);

INSERT INTO resources (name, description, type, total_qty, price, image_url, status, hotel_id)
SELECT CONCAT('Chambre double - ', h.name), 'Chambre pour deux personnes (prix de démonstration).',
       'Hébergement / Hôtel', 5, 200.00, '', 'Disponible', h.id
FROM hotels h WHERE h.city IN ('Tunis', 'Gammarth') AND NOT EXISTS (SELECT 1 FROM resources r WHERE r.hotel_id = h.id);

INSERT INTO resources (name, description, type, total_qty, price, image_url, status, restaurant_id)
SELECT CONCAT('Table 2 personnes - ', t.name), 'Acompte de réservation (montant de démonstration).',
       'Restaurant / Table', 8, 20.00, '', 'Disponible', t.id
FROM restaurants t WHERE NOT EXISTS (SELECT 1 FROM resources r WHERE r.restaurant_id = t.id);

INSERT IGNORE INTO promo_codes (code, percent, expires_on, max_uses, active)
VALUES ('TUNIS20', 20, DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 100, 1);
