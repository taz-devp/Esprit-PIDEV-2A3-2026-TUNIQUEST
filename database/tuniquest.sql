-- TuniQuest : base unique. Importer ce fichier dans phpMyAdmin (il recrée la base 'tuniquest').
SET NAMES utf8mb4;
DROP DATABASE IF EXISTS tuniquest;
CREATE DATABASE tuniquest CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE tuniquest;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(30) DEFAULT NULL,
    `role` VARCHAR(30) DEFAULT 'user',
    `is_active` TINYINT(1) DEFAULT 1,
    `two_fa_enabled` TINYINT(1) DEFAULT 0,
    `two_fa_code` VARCHAR(10) DEFAULT NULL,
    `job_title` VARCHAR(100) DEFAULT NULL,
    `company` VARCHAR(100) DEFAULT 'Yalla Dev',
    `bio` TEXT DEFAULT NULL,
    `reset_token` VARCHAR(100) DEFAULT NULL,
    `reset_expires_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `username` VARCHAR(150) AS (`full_name`) VIRTUAL,   -- utilisé par le module Avis
    `password` VARCHAR(1) AS ('') VIRTUAL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;



CREATE TABLE IF NOT EXISTS `user_history` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `action` VARCHAR(100) NOT NULL,
    `details` TEXT NOT NULL,
    `ip_address` VARCHAR(45) DEFAULT '127.0.0.1',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `resources` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `type` VARCHAR(100) NOT NULL,
    `total_qty` INT NOT NULL DEFAULT 1,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 50.00,
    `image_url` VARCHAR(255) DEFAULT NULL,
    `status` VARCHAR(50) NOT NULL DEFAULT 'Disponible',
    `hotel_id` INT DEFAULT NULL,
    `restaurant_id` INT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `reservations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `resource_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `reservation_date` DATE NOT NULL,
    `start_date` DATETIME NOT NULL,
    `end_date` DATETIME NOT NULL,
    `expire_at` DATETIME NOT NULL,
    `admin_message` VARCHAR(255) DEFAULT NULL,
    `amount` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `paid_at` DATETIME DEFAULT NULL,
    `payment_ref` VARCHAR(40) DEFAULT NULL,
    `gateway_ref` VARCHAR(40) DEFAULT NULL,
    `gateway_url` VARCHAR(255) DEFAULT NULL,
    `pay_attempts` INT NOT NULL DEFAULT 0,
    `promo_code` VARCHAR(30) DEFAULT NULL,
    `discount_percent` INT NOT NULL DEFAULT 0,
    `quantity` INT NOT NULL DEFAULT 1,
    `status` VARCHAR(50) NOT NULL DEFAULT 'En attente',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_res_resource` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_res_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


INSERT INTO `resources` (`name`, `description`, `type`, `total_qty`, `image_url`, `status`) VALUES
('Pack Bivouac Désert Douz', 'Tente nomade équipée, tapis et lanterne solaire pour nuitée dans les dunes.', 'Équipement Camping', 12, 'https://images.unsplash.com/photo-1509316785289-025f5b846b35?w=600&q=80', 'Disponible'),
('Quad 4x4 Excursion Sahara', 'Quad tout-terrain avec casque et équipement de sécurité pour circuit guidé.', 'Véhicule / Transport', 6, 'https://images.unsplash.com/photo-1558981403-c5f9899a28bc?w=600&q=80', 'Disponible'),
('Guide Local Certifié - Médina de Tunis', 'Accompagnateur culturel francophone/anglophone pour visite historique (demi-journée).', 'Guide Touristique', 4, 'https://images.unsplash.com/photo-1539020140153-e479b8c22e70?w=600&q=80', 'Disponible'),
('Pass VIP Maison d''Hôtes Sidi Bou Saïd', 'Accès terrasse panoramique, petit-déjeuner traditionnel et espace détente.', 'Hébergement / Espace', 8, 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600&q=80', 'Disponible'),
('Kit Randonnée Kroumirie & Ain Draham', 'Bâtons de marche, sac à dos technique, gourde filtrante et carte topographique.', 'Équipement Outdoor', 15, 'https://images.unsplash.com/photo-1551632811-561732d1e306?w=600&q=80', 'Disponible');



CREATE TABLE IF NOT EXISTS `contact_messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL,
    `name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS hotels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    city VARCHAR(100) NOT NULL,
    stars TINYINT NULL,
    address VARCHAR(255) NOT NULL DEFAULT '',
    phone VARCHAR(30) NOT NULL DEFAULT '',
    website VARCHAR(255) NOT NULL DEFAULT '',
    description TEXT NOT NULL,
    image_url VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS restaurants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    city VARCHAR(100) NOT NULL,
    cuisine VARCHAR(100) NOT NULL DEFAULT '',
    address VARCHAR(255) NOT NULL DEFAULT '',
    phone VARCHAR(30) NOT NULL DEFAULT '',
    website VARCHAR(255) NOT NULL DEFAULT '',
    description TEXT NOT NULL,
    image_url VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS promo_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    percent TINYINT NOT NULL,
    expires_on DATE NOT NULL,
    max_uses INT NOT NULL DEFAULT 100,
    active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO users (id, full_name, email, password_hash, role, company) VALUES
 (1,'Administrateur TuniQuest','admin@tuniquest.tn','$2y$10$xXdU9.ugBaK2G6Zz4.evd.kRrWZR6hM6XxLhUOZu6yWKVqUBEtvee','admin','TuniQuest'),
 (2,'Organisateur Demo','orga@tuniquest.tn','$2y$10$PXYnvkyt2VI.H21qR2g/be6ZY.UNpfw3Ge8NnR.HibMp5vb3PtxWu','organisateur','TuniQuest'),
 (3,'Voyageur Demo','user@tuniquest.tn','$2y$10$18Q2z1TXmfsc6jojEIb6V.0HX5FGDlRa7zdDg9vdgRZJc/wtejRi.','user','TuniQuest'),
 (4,'Sami Demo','sami@tuniquest.tn','$2y$10$rXdyO/yZgiE9R5PNcQ1YlODeEYqzG/HPGJfRt89Xa4vB/oKu7bKha','user','TuniQuest');

CREATE TABLE evenements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(150) NOT NULL,
  description TEXT,
  date_debut DATETIME NOT NULL,
  date_fin DATETIME NOT NULL,
  lieu VARCHAR(150) NOT NULL,
  capacite_max INT NOT NULL,
  organisateur_id INT NOT NULL,
  categories LONGTEXT NULL, -- catégories de billets (tableau JSON)
  FOREIGN KEY (organisateur_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE event_registration (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  event_id INT NOT NULL,
  ticket_category_id INT NULL,
  prix_paye DECIMAL(8,2) NOT NULL DEFAULT 0,
  code_billet VARCHAR(20) NOT NULL UNIQUE,
  date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
  statut ENUM('en_attente','confirmee') NOT NULL DEFAULT 'confirmee',
  UNIQUE (user_id, event_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (event_id) REFERENCES evenements(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Mots de passe des comptes de test : voir README.md

INSERT INTO evenements (titre, description, date_debut, date_fin, lieu, capacite_max, organisateur_id) VALUES
('Festival de Jazz', 'Trois soirées de jazz en plein air.', NOW() + INTERVAL 10 DAY, NOW() + INTERVAL 10 DAY + INTERVAL 4 HOUR, 'Carthage', 10, 2),
('Salon du Livre',   'Rencontres avec les auteurs.',        NOW() + INTERVAL 20 DAY, NOW() + INTERVAL 20 DAY + INTERVAL 6 HOUR, 'Tunis', 100, 2);

UPDATE evenements SET categories = JSON_ARRAY(
  JSON_OBJECT('id',1,'nom','First Release','prix',50,'quantite',2,'vente_debut',DATE_FORMAT(NOW() + INTERVAL -2 DAY,'%Y-%m-%d %H:%i:%s'),'vente_fin',DATE_FORMAT(NOW() + INTERVAL 3 DAY,'%Y-%m-%d %H:%i:%s')),
  JSON_OBJECT('id',2,'nom','Second Release','prix',70,'quantite',4,'vente_debut',DATE_FORMAT(NOW() + INTERVAL 3 DAY,'%Y-%m-%d %H:%i:%s'),'vente_fin',DATE_FORMAT(NOW() + INTERVAL 6 DAY,'%Y-%m-%d %H:%i:%s')),
  JSON_OBJECT('id',3,'nom','Last Release','prix',90,'quantite',4,'vente_debut',DATE_FORMAT(NOW() + INTERVAL 6 DAY,'%Y-%m-%d %H:%i:%s'),'vente_fin',DATE_FORMAT(NOW() + INTERVAL 9 DAY,'%Y-%m-%d %H:%i:%s'))
) WHERE id = 1;
UPDATE evenements SET categories = JSON_ARRAY(
  JSON_OBJECT('id',4,'nom','Standard','prix',10,'quantite',80,'vente_debut',DATE_FORMAT(NOW() + INTERVAL -1 DAY,'%Y-%m-%d %H:%i:%s'),'vente_fin',DATE_FORMAT(NOW() + INTERVAL 19 DAY,'%Y-%m-%d %H:%i:%s')),
  JSON_OBJECT('id',5,'nom','Pass VIP','prix',30,'quantite',20,'vente_debut',DATE_FORMAT(NOW() + INTERVAL -1 DAY,'%Y-%m-%d %H:%i:%s'),'vente_fin',DATE_FORMAT(NOW() + INTERVAL 19 DAY,'%Y-%m-%d %H:%i:%s'))
) WHERE id = 2;

CREATE TABLE categorie (
  id_categorie  INT AUTO_INCREMENT PRIMARY KEY,
  nom_categorie VARCHAR(100) NOT NULL UNIQUE,
  description   TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE annonce (
  id_annonce   INT AUTO_INCREMENT PRIMARY KEY,
  titre        VARCHAR(150) NOT NULL,
  description  TEXT NOT NULL,
  prix         DECIMAL(10,2) NOT NULL,
  date_debut   DATE NOT NULL,
  date_fin     DATE NOT NULL,
  localisation VARCHAR(150) NOT NULL,
  id_categorie INT NOT NULL,
  nom_partageur VARCHAR(120) NOT NULL,
  spoken_languages TEXT NOT NULL,
  telephone_professionnel VARCHAR(25) NOT NULL,
  email_professionnel VARCHAR(190) NOT NULL,
  statut VARCHAR(12) NOT NULL DEFAULT 'publiee',          -- modération : publiee | en_attente
  note_moderation VARCHAR(255) NULL,
  user_id INT NULL,                                        -- propriétaire (compte unique)                      -- raisons de la détection automatique
  CONSTRAINT fk_annonce_categorie FOREIGN KEY (id_categorie)
    REFERENCES categorie (id_categorie) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

INSERT INTO categorie (nom_categorie, description) VALUES
 ('Hébergement', 'Maisons d''hôtes, hôtels et séjours chez l''habitant.'),
 ('Activités', 'Excursions, sports et expériences en plein air.'),
 ('Artisanat', 'Ateliers et produits des artisans locaux.'),
 ('Gastronomie', 'Cours de cuisine, dégustations et repas traditionnels.');

INSERT INTO annonce (titre, description, prix, date_debut, date_fin, localisation, id_categorie, nom_partageur, spoken_languages, telephone_professionnel, email_professionnel) VALUES
 ('Nuit dans une maison d''hôtes à Sidi Bou Saïd', 'Chambre avec vue sur la mer, petit-déjeuner tunisien inclus et terrasse privée.', 180.00, CURDATE() + INTERVAL 3 DAY, CURDATE() + INTERVAL 60 DAY, 'Sidi Bou Saïd', 1, 'Ahmed Ben Ali', '["Arabe","Français"]', '+216 71 000 000', 'contact@example.tn'),
 ('Excursion en 4x4 dans le désert de Douz', 'Journée complète avec guide local, déjeuner sous la tente et coucher de soleil sur les dunes.', 220.00, CURDATE() + INTERVAL 10 DAY, CURDATE() + INTERVAL 90 DAY, 'Douz', 2, 'Sami Trabelsi', '["Arabe","Français","English"]', '+216 72 000 000', 'sami@example.tn'),
 ('Atelier de poterie à Nabeul', 'Initiation à la poterie traditionnelle avec un artisan, repartez avec votre création.', 60.00, CURDATE() - INTERVAL 5 DAY, CURDATE() + INTERVAL 30 DAY, 'Nabeul', 3, 'Amira Mansour', '["Arabe","Français"]', '+216 73 000 000', 'amira@example.tn'),
 ('Cours de cuisine : couscous et brik', 'Préparez un repas tunisien complet avec une cheffe locale et dégustez-le ensemble.', 95.50, CURDATE() + INTERVAL 1 DAY, CURDATE() + INTERVAL 45 DAY, 'Tunis - Médina', 4, 'Nour Ben Salem', '["Arabe","Français","English"]', '+216 71 111 111', 'nour@example.tn'),
 ('Randonnée au Mont Chambi', 'Randonnée guidée d''une demi-journée au sommet le plus haut du pays.', 70.00, CURDATE() + INTERVAL 20 DAY, CURDATE() + INTERVAL 40 DAY, 'Kasserine', 2, 'Youssef Gharbi', '["Arabe","Français"]', '+216 77 000 000', 'youssef@example.tn'),
 ('Dégustation d''huile d''olive (offre terminée)', 'Visite d''un moulin et dégustation d''huiles d''olive de la région.', 40.00, CURDATE() - INTERVAL 30 DAY, CURDATE() - INTERVAL 2 DAY, 'Sfax', 4, 'Hichem Jaziri', '["Arabe","Français"]', '+216 74 000 000', 'hichem@example.tn');

-- sql/reviews.sql
-- Module 4 : Review + Review_Report (relation 1 Review -> N Review_Reports)
-- À exécuter dans phpMyAdmin (base member7, onglet SQL).
--
-- Les clés étrangères vers `users` et `experiences` (modules des autres membres) ne sont
-- volontairement PAS créées ici (elles ont causé l'erreur 1005 la dernière fois).
-- Seule la clé étrangère INTERNE au module (review_reports -> reviews) est créée.
-- La colonne `status` de `reviews` est un ajout par rapport au croquis : elle permet de
-- masquer une review quand un signalement est accepté (règle métier R6).

CREATE TABLE IF NOT EXISTS reviews (
    review_id     INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    experience_id INT NOT NULL,
    rating        TINYINT NOT NULL,
    commentaire   VARCHAR(500) NOT NULL,
    photo         VARCHAR(255) NULL,                                  -- nom du fichier (dossier uploads/reviews/), facultatif
    status        ENUM('visible', 'hidden') NOT NULL DEFAULT 'visible',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review_user_experience (user_id, experience_id),   -- R1 : 1 review / user / expérience
    INDEX idx_review_experience (experience_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS review_reports (
    report_id  INT AUTO_INCREMENT PRIMARY KEY,
    review_id  INT NOT NULL,
    user_id    INT NOT NULL,                                          -- l'utilisateur qui signale
    reason     VARCHAR(255) NOT NULL,
    status     ENUM('pending', 'accepted', 'rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_report_review_user (review_id, user_id),            -- R4 : 1 signalement / user / review
    CONSTRAINT fk_report_review FOREIGN KEY (review_id)
        REFERENCES reviews(review_id) ON DELETE CASCADE
) ENGINE=InnoDB;
-- sql/reviews_advanced.sql
-- Module 4 : fonctionnalités avancées (à exécuter UNE SEULE FOIS, après reviews.sql et reviews_add_photo.sql)
--   * Modération automatique : une review contenant un mot interdit est marquée "à vérifier"
--   * Catégorie de signalement (spam, offensive, fake, off_topic, other)
-- Si phpMyAdmin répond "Duplicate column name", c'est que ce script a déjà été exécuté : rien à refaire.

ALTER TABLE reviews
    ADD COLUMN flagged     TINYINT(1)   NOT NULL DEFAULT 0 AFTER status,
    ADD COLUMN flag_reason VARCHAR(100) NULL AFTER flagged;

ALTER TABLE review_reports
    ADD COLUMN category ENUM('spam', 'offensive', 'fake', 'off_topic', 'other') NOT NULL DEFAULT 'other' AFTER reason;


-- Vue utilisée par le module Avis : tout ce qu'on peut noter.
-- id_experience = id d'origine x 10 + type (1 annonce, 2 événement, 3 hôtel, 4 restaurant)
CREATE VIEW experiences AS
  SELECT id_annonce*10+1 AS id_experience, CONCAT('Service : ', titre) AS localisation, prix FROM annonce WHERE statut = 'publiee'
  UNION ALL SELECT id*10+2, CONCAT('Événement : ', titre), 0 FROM evenements
  UNION ALL SELECT id*10+3, CONCAT('Hôtel : ', name), 0 FROM hotels
  UNION ALL SELECT id*10+4, CONCAT('Restaurant : ', name), 0 FROM restaurants;

CREATE VIEW ev_users AS SELECT id, full_name AS nom, email, password_hash AS mot_de_passe, role FROM users;

-- Suppression d'un élément => ses avis sont supprimés
CREATE TRIGGER trg_annonce_reviews AFTER DELETE ON annonce FOR EACH ROW DELETE FROM reviews WHERE experience_id = OLD.id_annonce*10+1;
CREATE TRIGGER trg_event_reviews AFTER DELETE ON evenements FOR EACH ROW DELETE FROM reviews WHERE experience_id = OLD.id*10+2;
CREATE TRIGGER trg_hotel_reviews AFTER DELETE ON hotels FOR EACH ROW DELETE FROM reviews WHERE experience_id = OLD.id*10+3;
CREATE TRIGGER trg_resto_reviews AFTER DELETE ON restaurants FOR EACH ROW DELETE FROM reviews WHERE experience_id = OLD.id*10+4;

-- Hotels et restaurants reels du Grand Tunis. Ouvrez le site une fois AVANT d'importer ce fichier.
-- ATTENTION : prix, stocks et code promo FICTIFS (demonstration).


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

-- ===== Réservation intégrée : services, événements, restaurants =====
ALTER TABLE annonce ADD COLUMN capacite INT NOT NULL DEFAULT 10;
UPDATE annonce SET user_id = 2 WHERE user_id IS NULL;   -- services de démo : à l'organisateur

ALTER TABLE resources
  ADD COLUMN annonce_id INT NULL UNIQUE,
  ADD COLUMN event_id INT NULL UNIQUE,
  ADD CONSTRAINT fk_res_annonce FOREIGN KEY (annonce_id) REFERENCES annonce(id_annonce) ON DELETE CASCADE,
  ADD CONSTRAINT fk_res_event FOREIGN KEY (event_id) REFERENCES evenements(id) ON DELETE CASCADE;
ALTER TABLE reservations ADD COLUMN registration_id INT NULL;
ALTER TABLE event_registration MODIFY statut ENUM('en_attente','confirmee','a_payer') NOT NULL DEFAULT 'confirmee';

-- chaque service a sa ressource réservable, toujours gratuite
CREATE TRIGGER trg_service_add AFTER INSERT ON annonce FOR EACH ROW
  INSERT INTO resources (name, description, type, total_qty, price, image_url, status, annonce_id)
  VALUES (NEW.titre, NEW.description, 'Service', NEW.capacite, 0, '', IF(NEW.statut='publiee','Disponible','Indisponible'), NEW.id_annonce);
CREATE TRIGGER trg_service_upd AFTER UPDATE ON annonce FOR EACH ROW
  UPDATE resources SET name = NEW.titre, description = NEW.description, total_qty = NEW.capacite,
         status = IF(NEW.statut='publiee','Disponible','Indisponible') WHERE annonce_id = NEW.id_annonce;
INSERT INTO resources (name, description, type, total_qty, price, image_url, status, annonce_id)
  SELECT titre, description, 'Service', capacite, 0, '', IF(statut='publiee','Disponible','Indisponible'), id_annonce FROM annonce;

UPDATE resources SET price = 0, description = 'Réservation de table gratuite.' WHERE restaurant_id IS NOT NULL;

-- ===== Modules Destinations et Planification =====
CREATE TABLE IF NOT EXISTS destination (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(150) NOT NULL,
  pays VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  prix_moyen DECIMAL(10,2) NOT NULL,
  image VARCHAR(255) NOT NULL DEFAULT '',
  UNIQUE KEY uq_destination (nom, pays)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS point_interet (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(150) NOT NULL,
  type VARCHAR(50) NOT NULL,
  description TEXT NOT NULL,
  adresse VARCHAR(255) NOT NULL DEFAULT '',
  prix_entree DECIMAL(10,2) NOT NULL DEFAULT 0,
  id_destination INT NOT NULL,
  FOREIGN KEY (id_destination) REFERENCES destination(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS preference (
  id INT AUTO_INCREMENT PRIMARY KEY,
  label VARCHAR(150) NOT NULL,
  default_budget DECIMAL(10,2) NOT NULL DEFAULT 0,
  interests TEXT NOT NULL,
  language VARCHAR(10) NOT NULL DEFAULT 'fr'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS trip (
  id INT AUTO_INCREMENT PRIMARY KEY,
  preference_id INT NOT NULL,
  title VARCHAR(150) NOT NULL,
  duration INT NOT NULL,
  region VARCHAR(150) NOT NULL,
  stops TEXT NOT NULL,
  FOREIGN KEY (preference_id) REFERENCES preference(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS preference_favorite (
  user_id INT NOT NULL,
  preference_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, preference_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (preference_id) REFERENCES preference(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO preference (label, default_budget, interests, language) VALUES
('Culture & Détente', 500.00, 'Plages, Médina, Gastronomie', 'fr'),
('Aventure Sahara',   800.00, 'Désert, Oasis, Randonnée',    'fr'),
('City Break Tunis',  300.00, 'Musées, Carthage, Sidi Bou Saïd', 'en');

INSERT INTO trip (preference_id, title, duration, region, stops) VALUES
(1, 'Circuit Nord & Côtes',    3, 'Nord / Tunis', "Jour 1 : Tunis & Médina\nJour 2 : Carthage & Sidi Bou Saïd\nJour 3 : Bizerte & Cap Blanc"),
(2, 'Évasion Désert & Oasis',  5, 'Sud / Tozeur', "Jour 1 : Tozeur & Médina\nJour 2 : Oasis de Chebika\nJour 3 : Chott El Jérid\nJour 4 : Douz & Dunes\nJour 5 : Matmata");

INSERT INTO destination (id, nom, pays, description, prix_moyen, image) VALUES
(1,'Bizerte','Tunisie','Vieux port, corniche et plages au nord du pays.',250,'public/images/destinations/bizerte.jpg'),
(2,'Djerba','Tunisie','Île aux plages de sable fin et aux villages blanchis à la chaux.',450,'public/images/destinations/djerba.jpg'),
(3,'Sousse','Tunisie','Médina classée, ribat et longues plages du Sahel.',350,'public/images/destinations/sousse.jpg'),
(4,'Tabarka','Tunisie','Côte de corail entre mer et montagnes.',300,'public/images/destinations/tabarka.jpg');

INSERT INTO point_interet (nom, type, description, adresse, prix_entree, id_destination) VALUES
('Vieux Port','Monument','Port historique de la ville.','Bizerte centre',0,1),
('Plage de Sidi Mahres','Plage','Grande plage de l’île.','Djerba',0,2),
('Ribat de Sousse','Monument','Forteresse dominant la médina.','Médina de Sousse',8,3),
('Les Aiguilles','Nature','Formations rocheuses au bord de la mer.','Tabarka',0,4);

-- ===== Module Défis & Récompenses =====
CREATE TABLE IF NOT EXISTS challenges (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(150) NOT NULL,
  description TEXT,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  points INT NOT NULL DEFAULT 0,
  statut ENUM('Actif','Inactif') NOT NULL DEFAULT 'Actif',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rewards (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(150) NOT NULL,
  description TEXT,
  points_requis INT NOT NULL DEFAULT 0,
  type VARCHAR(60) NOT NULL DEFAULT 'Autre',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS challenge_participations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  challenge_id INT NOT NULL,
  user_id INT NOT NULL,
  statut ENUM('En cours','En attente','Validé','Refusé') NOT NULL DEFAULT 'En cours',
  preuve VARCHAR(500) NULL,
  photo VARCHAR(255) NULL,
  points INT NOT NULL DEFAULT 0,
  commentaire VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_participation (challenge_id, user_id),
  CONSTRAINT fk_part_challenge FOREIGN KEY (challenge_id) REFERENCES challenges (id),
  CONSTRAINT fk_part_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reward_claims (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reward_id INT NOT NULL,
  user_id INT NOT NULL,
  points INT NOT NULL,
  code VARCHAR(20) NOT NULL UNIQUE,
  statut ENUM('À retirer','Remis') NOT NULL DEFAULT 'À retirer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_claim_reward FOREIGN KEY (reward_id) REFERENCES rewards (id),
  CONSTRAINT fk_claim_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Exemples : ajoutés seulement si la table est vide
INSERT INTO challenges (titre, description, date_debut, date_fin, points, statut)
SELECT * FROM (
  SELECT 'Explorer la médina' AS titre, 'Découvrez les ruelles et monuments de la médina.' AS description, CURDATE() - INTERVAL 5 DAY AS date_debut, CURDATE() + INTERVAL 20 DAY AS date_fin, 150 AS points, 'Actif' AS statut
  UNION ALL SELECT 'Photo du patrimoine', 'Prenez une photo d''un lieu historique et partagez votre découverte.', CURDATE() + INTERVAL 3 DAY, CURDATE() + INTERVAL 35 DAY, 80, 'Actif'
  UNION ALL SELECT 'Visite écoresponsable', 'Explorez une destination en respectant la nature.', CURDATE(), CURDATE() + INTERVAL 15 DAY, 100, 'Inactif'
) AS exemples
WHERE NOT EXISTS (SELECT 1 FROM challenges);

INSERT INTO rewards (nom, description, points_requis, type)
SELECT * FROM (
  SELECT 'Visite guidée' AS nom, 'Une visite guidée offerte.' AS description, 150 AS points_requis, 'Activité' AS type
  UNION ALL SELECT 'Souvenir local', 'Un souvenir artisanal de la destination.', 250, 'Produit'
  UNION ALL SELECT 'Badge Explorateur', 'Badge numérique pour votre profil.', 80, 'Badge'
) AS exemples
WHERE NOT EXISTS (SELECT 1 FROM rewards);

-- ===== Profils et itinéraires supplémentaires =====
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

-- Paiement sur place des événements, comptes Google et Facebook
ALTER TABLE event_registration ADD COLUMN mode_paiement VARCHAR(10) NULL, ADD COLUMN encaisse_le DATETIME NULL;
ALTER TABLE users ADD COLUMN google_id VARCHAR(64) NULL UNIQUE, ADD COLUMN facebook_id VARCHAR(64) NULL UNIQUE;
