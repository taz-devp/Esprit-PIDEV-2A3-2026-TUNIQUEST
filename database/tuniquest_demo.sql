-- TuniQuest : base de DÉMONSTRATION (personnes, prix et avis fictifs).
-- Elle est séparée de la base normale : importer ce fichier recrée seulement `tuniquest_demo`.
-- Les dates sont calculées à partir du jour de l'import : réimportez-la le matin de la présentation.
SET NAMES utf8mb4;
DROP DATABASE IF EXISTS tuniquest_demo;
CREATE DATABASE tuniquest_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE tuniquest_demo;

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

-- ===================== DONNÉES DE DÉMONSTRATION =====================

-- Colonnes créées d'habitude par le site au premier lancement
ALTER TABLE reservations ADD COLUMN ticket_token CHAR(32) NULL, ADD COLUMN checked_in_at DATETIME NULL;
CREATE TABLE login_attempts (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(150) NOT NULL, ip VARCHAR(45) NOT NULL, created_at DATETIME NOT NULL, KEY idx_login (email, ip, created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE tq_updates (name VARCHAR(60) PRIMARY KEY, done_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO tq_updates VALUES ('contenu-voyages-2', NOW());

-- Comptes (personnes fictives). Mot de passe : User@1234
INSERT INTO users (id, full_name, email, password_hash, phone, role, is_active, job_title, company, bio, created_at) VALUES
(5, 'Yasmine Trabelsi', 'yasmine.trabelsi@example.tn', '$2y$10$18Q2z1TXmfsc6jojEIb6V.0HX5FGDlRa7zdDg9vdgRZJc/wtejRi.', '+216 20 000 005', 'user', 1, 'Étudiante en architecture', NULL, NULL, CURDATE() - INTERVAL 171 DAY + INTERVAL 665 MINUTE),
(6, 'Karim Jebali', 'karim.jebali@example.tn', '$2y$10$18Q2z1TXmfsc6jojEIb6V.0HX5FGDlRa7zdDg9vdgRZJc/wtejRi.', '+216 20 000 006', 'user', 1, 'Photographe', NULL, NULL, CURDATE() - INTERVAL 160 DAY + INTERVAL 666 MINUTE),
(7, 'Ines Bouazizi', 'ines.bouazizi@example.tn', '$2y$10$18Q2z1TXmfsc6jojEIb6V.0HX5FGDlRa7zdDg9vdgRZJc/wtejRi.', '+216 20 000 007', 'user', 1, 'Enseignante', NULL, NULL, CURDATE() - INTERVAL 148 DAY + INTERVAL 667 MINUTE),
(8, 'Mehdi Chaabane', 'mehdi.chaabane@example.tn', '$2y$10$18Q2z1TXmfsc6jojEIb6V.0HX5FGDlRa7zdDg9vdgRZJc/wtejRi.', '+216 20 000 008', 'user', 1, 'Ingénieur', NULL, NULL, CURDATE() - INTERVAL 131 DAY + INTERVAL 668 MINUTE),
(9, 'Salma Khelifi', 'salma.khelifi@example.tn', '$2y$10$18Q2z1TXmfsc6jojEIb6V.0HX5FGDlRa7zdDg9vdgRZJc/wtejRi.', '+216 20 000 009', 'user', 1, 'Journaliste', NULL, NULL, CURDATE() - INTERVAL 118 DAY + INTERVAL 669 MINUTE),
(10, 'Walid Mansouri', 'walid.mansouri@example.tn', '$2y$10$18Q2z1TXmfsc6jojEIb6V.0HX5FGDlRa7zdDg9vdgRZJc/wtejRi.', '+216 20 000 010', 'user', 1, 'Commercial', NULL, NULL, CURDATE() - INTERVAL 97 DAY + INTERVAL 670 MINUTE),
(11, 'Nour Hamdi', 'nour.hamdi@example.tn', '$2y$10$18Q2z1TXmfsc6jojEIb6V.0HX5FGDlRa7zdDg9vdgRZJc/wtejRi.', '+216 20 000 011', 'user', 1, 'Étudiante en tourisme', NULL, NULL, CURDATE() - INTERVAL 84 DAY + INTERVAL 671 MINUTE),
(12, 'Claire Dubois', 'claire.dubois@example.tn', '$2y$10$18Q2z1TXmfsc6jojEIb6V.0HX5FGDlRa7zdDg9vdgRZJc/wtejRi.', '+216 20 000 012', 'user', 1, 'Consultante', NULL, NULL, CURDATE() - INTERVAL 66 DAY + INTERVAL 672 MINUTE),
(13, 'Omar Gharsalli', 'omar.gharsalli@example.tn', '$2y$10$18Q2z1TXmfsc6jojEIb6V.0HX5FGDlRa7zdDg9vdgRZJc/wtejRi.', '+216 20 000 013', 'user', 1, 'Développeur', NULL, NULL, CURDATE() - INTERVAL 52 DAY + INTERVAL 673 MINUTE),
(14, 'Emma Wilson', 'emma.wilson@example.tn', '$2y$10$18Q2z1TXmfsc6jojEIb6V.0HX5FGDlRa7zdDg9vdgRZJc/wtejRi.', '+216 20 000 014', 'user', 1, 'Graphiste', NULL, NULL, CURDATE() - INTERVAL 38 DAY + INTERVAL 674 MINUTE),
(15, 'Rania Sassi', 'rania.sassi@example.tn', '$2y$10$18Q2z1TXmfsc6jojEIb6V.0HX5FGDlRa7zdDg9vdgRZJc/wtejRi.', '+216 20 000 015', 'user', 1, 'Infirmière', NULL, NULL, CURDATE() - INTERVAL 19 DAY + INTERVAL 675 MINUTE),
(16, 'Hatem Zouari', 'hatem.zouari@example.tn', '$2y$10$18Q2z1TXmfsc6jojEIb6V.0HX5FGDlRa7zdDg9vdgRZJc/wtejRi.', '+216 20 000 016', 'user', 0, 'Retraité', NULL, NULL, CURDATE() - INTERVAL 8 DAY + INTERVAL 676 MINUTE),
(17, 'Festivals du Sud', 'festivals@tuniquest.tn', '$2y$10$PXYnvkyt2VI.H21qR2g/be6ZY.UNpfw3Ge8NnR.HibMp5vb3PtxWu', '+216 75 000 017', 'organisateur', 1, 'Organisatrice', 'Festivals du Sud', NULL, CURDATE() - INTERVAL 140 DAY + INTERVAL 540 MINUTE);

UPDATE users SET created_at = CURDATE() - INTERVAL 178 DAY + INTERVAL 540 MINUTE WHERE id IN (1, 2);
UPDATE users SET created_at = CURDATE() - INTERVAL 165 DAY + INTERVAL 840 MINUTE, phone = '+216 20 000 003', job_title = 'Voyageuse', bio = 'Passionnée de patrimoine et de randonnée.', full_name = 'Leila Ben Amor' WHERE id = 3;
UPDATE users SET created_at = CURDATE() - INTERVAL 125 DAY + INTERVAL 960 MINUTE, phone = '+216 20 000 004', job_title = 'Guide de montagne' WHERE id = 4;

-- Prix et photos des ressources (montants de démonstration)
UPDATE resources SET price = 75, image_url = '' WHERE id = 1;
UPDATE resources SET price = 180, image_url = '' WHERE id = 2;
UPDATE resources SET price = 90, image_url = '' WHERE id = 3;
UPDATE resources SET price = 120, image_url = '' WHERE id = 4;
UPDATE resources SET price = 35, image_url = '' WHERE id = 5;
UPDATE resources SET price = 320, image_url = '' WHERE id = 6;
UPDATE resources SET price = 380, image_url = '' WHERE id = 7;
UPDATE resources SET price = 260, image_url = '' WHERE id = 8;
UPDATE resources SET price = 290, image_url = '' WHERE id = 9;
INSERT INTO resources (id, name, description, type, total_qty, price, image_url, status) VALUES
(40, 'Kayak de mer à Tabarka', 'Kayak deux places avec gilets, le long des Aiguilles.', 'Équipement Outdoor', 6, 45, '', 'Disponible'),
(41, 'Minibus 8 places avec chauffeur', 'Transport à la journée dans toute la Tunisie.', 'Véhicule / Transport', 2, 350, '', 'Disponible'),
(42, 'Vélo électrique à Djerba', 'Vélo avec casque et antivol, à la journée.', 'Véhicule / Transport', 10, 55, '', 'Disponible');

UPDATE resources SET status = 'Indisponible' WHERE id = 4;
INSERT INTO promo_codes (code, percent, expires_on, max_uses, active) VALUES
('BIENVENUE10', 10, CURDATE() + INTERVAL 120 DAY, 200, 1),
('ETE25', 25, CURDATE() - INTERVAL 60 DAY, 50, 1),
('DESERT15', 15, CURDATE() + INTERVAL 45 DAY, 30, 1),
('ANCIEN30', 30, CURDATE() + INTERVAL 90 DAY, 20, 0);


-- Destinations, points d'intérêt et favoris
INSERT INTO destination (id, nom, pays, description, prix_moyen, image) VALUES
(5, 'Tozeur', 'Tunisie', 'Palmeraie, architecture de briques et portes du Sahara.', 400, 'public/images/photos/oasis.jpg'),
(6, 'Tunis', 'Tunisie', 'Médina classée à l’UNESCO, musée du Bardo et quartiers animés.', 280, 'public/images/photos/medina.jpg'),
(7, 'Tataouine', 'Tunisie', 'Villages berbères perchés et ksour du Sud.', 320, 'public/images/photos/berbere.jpg');

INSERT INTO point_interet (nom, type, description, adresse, prix_entree, id_destination) VALUES
('Médina de Bizerte', 'Monument', 'Ruelles autour du vieux port et de la kasbah.', 'Bizerte', 0, 1),
('Parc de l’Ichkeul', 'Nature', 'Lac et montagne, refuge des oiseaux migrateurs.', 'Route de l’Ichkeul', 5, 1),
('Houmt Souk', 'Monument', 'Marché, fondouks et ruelles blanches.', 'Centre de Houmt Souk', 0, 2),
('Guellala', 'Musée', 'Village des potiers et son musée des traditions.', 'Guellala', 7, 2),
('Médina de Sousse', 'Monument', 'Remparts et souks classés à l’UNESCO.', 'Sousse', 0, 3),
('Fort génois', 'Monument', 'Forteresse face à la mer.', 'Île de Tabarka', 3, 4),
('Chott El Jérid', 'Nature', 'Grand lac salé aux couleurs changeantes.', 'Route de Kébili', 0, 5),
('Oasis de Chebika', 'Nature', 'Cascade et palmiers au pied de la montagne.', 'Chebika', 0, 5),
('Musée du Bardo', 'Musée', 'Grande collection de mosaïques romaines.', 'Le Bardo', 13, 6),
('Médina de Tunis', 'Monument', 'Souks, palais et mosquée Zitouna.', 'Tunis', 0, 6),
('Chenini', 'Monument', 'Village berbère construit dans la montagne.', 'Chenini', 0, 7),
('Ksar Ouled Soltane', 'Monument', 'Greniers fortifiés sur plusieurs étages.', 'Tataouine', 0, 7);

INSERT INTO preference_favorite (user_id, preference_id, created_at) VALUES
(3, 1, CURDATE() - INTERVAL 21 DAY + INTERVAL 720 MINUTE),
(3, 2, CURDATE() - INTERVAL 10 DAY + INTERVAL 720 MINUTE),
(3, 6, CURDATE() - INTERVAL 26 DAY + INTERVAL 720 MINUTE),
(4, 6, CURDATE() - INTERVAL 4 DAY + INTERVAL 720 MINUTE),
(4, 2, CURDATE() - INTERVAL 5 DAY + INTERVAL 720 MINUTE),
(5, 1, CURDATE() - INTERVAL 35 DAY + INTERVAL 720 MINUTE),
(5, 10, CURDATE() - INTERVAL 7 DAY + INTERVAL 720 MINUTE),
(6, 2, CURDATE() - INTERVAL 24 DAY + INTERVAL 720 MINUTE),
(6, 9, CURDATE() - INTERVAL 4 DAY + INTERVAL 720 MINUTE),
(7, 4, CURDATE() - INTERVAL 33 DAY + INTERVAL 720 MINUTE),
(7, 1, CURDATE() - INTERVAL 14 DAY + INTERVAL 720 MINUTE),
(8, 2, CURDATE() - INTERVAL 3 DAY + INTERVAL 720 MINUTE),
(8, 6, CURDATE() - INTERVAL 6 DAY + INTERVAL 720 MINUTE),
(9, 10, CURDATE() - INTERVAL 28 DAY + INTERVAL 720 MINUTE),
(9, 3, CURDATE() - INTERVAL 27 DAY + INTERVAL 720 MINUTE),
(10, 8, CURDATE() - INTERVAL 5 DAY + INTERVAL 720 MINUTE),
(11, 2, CURDATE() - INTERVAL 16 DAY + INTERVAL 720 MINUTE),
(11, 5, CURDATE() - INTERVAL 6 DAY + INTERVAL 720 MINUTE),
(12, 1, CURDATE() - INTERVAL 28 DAY + INTERVAL 720 MINUTE),
(12, 5, CURDATE() - INTERVAL 4 DAY + INTERVAL 720 MINUTE),
(12, 9, CURDATE() - INTERVAL 8 DAY + INTERVAL 720 MINUTE),
(13, 2, CURDATE() - INTERVAL 15 DAY + INTERVAL 720 MINUTE),
(14, 3, CURDATE() - INTERVAL 4 DAY + INTERVAL 720 MINUTE),
(14, 9, CURDATE() - INTERVAL 26 DAY + INTERVAL 720 MINUTE),
(15, 4, CURDATE() - INTERVAL 1 DAY + INTERVAL 720 MINUTE),
(15, 2, CURDATE() - INTERVAL 4 DAY + INTERVAL 720 MINUTE);


-- Services : une annonce en attente de modération, une déjà terminée
INSERT INTO annonce (id_annonce, titre, description, prix, date_debut, date_fin, localisation, id_categorie, nom_partageur, spoken_languages, telephone_professionnel, email_professionnel, statut, note_moderation, user_id, capacite) VALUES
(7, 'Séjour en dar traditionnel à Djerba', 'Chambre dans une maison blanche avec patio, près de Houmt Souk.', 150, CURDATE() - INTERVAL 20 DAY, CURDATE() + INTERVAL 80 DAY, 'Djerba', 1, 'Habib Aloui', '["Arabe","Français"]', '+216 75 000 001', 'contact@example.tn', 'publiee', NULL, 17, 6),
(8, 'Balade à cheval sur la plage', 'Une heure de balade au coucher du soleil, débutants acceptés.', 65, CURDATE() - INTERVAL 15 DAY, CURDATE() + INTERVAL 70 DAY, 'Hammamet', 2, 'Asma Riahi', '["Arabe","Français","Anglais"]', '+216 72 000 002', 'contact@example.tn', 'publiee', NULL, 17, 8),
(9, 'Atelier de tissage berbère', 'Apprenez à tisser un petit tapis avec une artisane.', 55, CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 60 DAY, 'Tataouine', 3, 'Mabrouka Dhifi', '["Arabe"]', '+216 75 000 003', 'contact@example.tn', 'publiee', NULL, 17, 5),
(10, 'Location de jet-ski', 'Location à l’heure. Appelez vite, offre incroyable !!!', 90, CURDATE() + INTERVAL 2 DAY, CURDATE() + INTERVAL 50 DAY, 'Sousse', 2, 'Nizar Ayari', '["Français"]', '+216 73 000 004', 'contact@example.tn', 'en_attente', 'Texte promotionnel à vérifier', 10, 4);


-- Événements : à venir, gratuit, complet et passés
INSERT INTO evenements (id, titre, description, date_debut, date_fin, lieu, capacite_max, organisateur_id, categories) VALUES
(3, 'Nuit du patrimoine à El Jem', 'Concert dans l’amphithéâtre éclairé aux bougies.', CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE, CURDATE() + INTERVAL 15 DAY + INTERVAL 1380 MINUTE, 'El Jem', 150, 17, JSON_ARRAY(JSON_OBJECT('id',6,'nom','Gradins','prix',35,'quantite',100,'vente_debut',DATE_FORMAT(CURDATE() - INTERVAL 30 DAY + INTERVAL 600 MINUTE,'%Y-%m-%d %H:%i:%s'),'vente_fin',DATE_FORMAT(CURDATE() + INTERVAL 14 DAY + INTERVAL 600 MINUTE,'%Y-%m-%d %H:%i:%s')), JSON_OBJECT('id',7,'nom','Carré or','prix',80,'quantite',50,'vente_debut',DATE_FORMAT(CURDATE() - INTERVAL 30 DAY + INTERVAL 600 MINUTE,'%Y-%m-%d %H:%i:%s'),'vente_fin',DATE_FORMAT(CURDATE() + INTERVAL 14 DAY + INTERVAL 600 MINUTE,'%Y-%m-%d %H:%i:%s')))),
(4, 'Randonnée solidaire en Kroumirie', 'Marche guidée de 8 km et nettoyage des sentiers. Gratuit.', CURDATE() + INTERVAL 9 DAY + INTERVAL 480 MINUTE, CURDATE() + INTERVAL 9 DAY + INTERVAL 840 MINUTE, 'Aïn Draham', 40, 2, NULL),
(5, 'Atelier photo dans la médina', 'Balade photo avec un professionnel, petit groupe.', CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE, CURDATE() + INTERVAL 6 DAY + INTERVAL 720 MINUTE, 'Tunis', 6, 17, JSON_ARRAY(JSON_OBJECT('id',8,'nom','Participant','prix',25,'quantite',6,'vente_debut',DATE_FORMAT(CURDATE() - INTERVAL 20 DAY + INTERVAL 600 MINUTE,'%Y-%m-%d %H:%i:%s'),'vente_fin',DATE_FORMAT(CURDATE() + INTERVAL 5 DAY + INTERVAL 600 MINUTE,'%Y-%m-%d %H:%i:%s')))),
(6, 'Festival des oasis', 'Musique et traditions des oasis pendant deux jours.', CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE, CURDATE() - INTERVAL 34 DAY + INTERVAL 1380 MINUTE, 'Tozeur', 200, 17, JSON_ARRAY(JSON_OBJECT('id',9,'nom','Pass 2 jours','prix',60,'quantite',200,'vente_debut',DATE_FORMAT(CURDATE() - INTERVAL 80 DAY + INTERVAL 600 MINUTE,'%Y-%m-%d %H:%i:%s'),'vente_fin',DATE_FORMAT(CURDATE() - INTERVAL 36 DAY + INTERVAL 600 MINUTE,'%Y-%m-%d %H:%i:%s')))),
(7, 'Marché des artisans', 'Poterie, tissage et cuivre des régions.', CURDATE() - INTERVAL 70 DAY + INTERVAL 540 MINUTE, CURDATE() - INTERVAL 70 DAY + INTERVAL 1080 MINUTE, 'Nabeul', 120, 2, NULL);


-- Réservations de ressources sur six mois

-- Billets d'événements : payés en ligne, sur place, à encaisser, gratuits, liste d'attente
INSERT INTO resources (id, name, description, type, total_qty, price, image_url, status, event_id) VALUES
(51, 'Billet : Festival de Jazz', 'Billet d''événement', 'Événement', 10, 0, '', 'Disponible', 1),
(53, 'Billet : Nuit du patrimoine à El Jem', 'Billet d''événement', 'Événement', 150, 0, '', 'Disponible', 3),
(55, 'Billet : Atelier photo dans la médina', 'Billet d''événement', 'Événement', 6, 0, '', 'Disponible', 5),
(56, 'Billet : Festival des oasis', 'Billet d''événement', 'Événement', 200, 0, '', 'Disponible', 6);

INSERT INTO event_registration (id, user_id, event_id, ticket_category_id, prix_paye, code_billet, date_inscription, statut, mode_paiement, encaisse_le) VALUES
(1, 3, 6, 9, 60, 'FEST-8CDADC4C', CURDATE() - INTERVAL 50 DAY + INTERVAL 956 MINUTE, 'confirmee', NULL, NULL),
(2, 5, 6, 9, 60, 'FEST-5B754E51', CURDATE() - INTERVAL 48 DAY + INTERVAL 864 MINUTE, 'confirmee', NULL, NULL),
(3, 6, 6, 9, 60, 'FEST-78E2F264', CURDATE() - INTERVAL 47 DAY + INTERVAL 950 MINUTE, 'confirmee', 'sur_place', CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE),
(4, 8, 6, 9, 60, 'FEST-76C19ACE', CURDATE() - INTERVAL 46 DAY + INTERVAL 605 MINUTE, 'confirmee', NULL, NULL),
(5, 9, 6, 9, 60, 'FEST-416BEF4B', CURDATE() - INTERVAL 44 DAY + INTERVAL 852 MINUTE, 'confirmee', NULL, NULL),
(6, 12, 6, 9, 60, 'FEST-21D78ED4', CURDATE() - INTERVAL 41 DAY + INTERVAL 599 MINUTE, 'confirmee', 'sur_place', CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE),
(7, 13, 6, 9, 60, 'FEST-6F89264F', CURDATE() - INTERVAL 40 DAY + INTERVAL 829 MINUTE, 'confirmee', NULL, NULL),
(8, 4, 7, NULL, 0, 'FEST-52A0F948', CURDATE() - INTERVAL 80 DAY + INTERVAL 606 MINUTE, 'confirmee', NULL, NULL),
(9, 7, 7, NULL, 0, 'FEST-734F83AE', CURDATE() - INTERVAL 78 DAY + INTERVAL 730 MINUTE, 'confirmee', NULL, NULL),
(10, 9, 7, NULL, 0, 'FEST-18B69C64', CURDATE() - INTERVAL 76 DAY + INTERVAL 766 MINUTE, 'confirmee', NULL, NULL),
(11, 3, 7, NULL, 0, 'FEST-73031F67', CURDATE() - INTERVAL 75 DAY + INTERVAL 648 MINUTE, 'confirmee', NULL, NULL),
(12, 3, 3, 7, 80, 'FEST-5480DC39', CURDATE() - INTERVAL 8 DAY + INTERVAL 1136 MINUTE, 'confirmee', NULL, NULL),
(13, 5, 3, 6, 35, 'FEST-61BD2B5F', CURDATE() - INTERVAL 12 DAY + INTERVAL 1189 MINUTE, 'confirmee', NULL, NULL),
(14, 8, 3, 6, 35, 'FEST-A62BCE19', CURDATE() - INTERVAL 11 DAY + INTERVAL 845 MINUTE, 'confirmee', 'sur_place', NULL),
(15, 11, 3, 6, 35, 'FEST-C48D2AE8', CURDATE() - INTERVAL 9 DAY + INTERVAL 803 MINUTE, 'confirmee', NULL, NULL),
(16, 12, 3, 7, 80, 'FEST-46159591', CURDATE() - INTERVAL 7 DAY + INTERVAL 1099 MINUTE, 'confirmee', NULL, NULL),
(17, 13, 3, 6, 35, 'FEST-BB8723D3', CURDATE() - INTERVAL 5 DAY + INTERVAL 790 MINUTE, 'confirmee', 'sur_place', NULL),
(18, 14, 3, 6, 35, 'FEST-C94C8286', CURDATE() - INTERVAL 2 DAY + INTERVAL 739 MINUTE, 'confirmee', NULL, NULL),
(19, 3, 4, NULL, 0, 'FEST-D71BA82F', CURDATE() - INTERVAL 6 DAY + INTERVAL 1088 MINUTE, 'confirmee', NULL, NULL),
(20, 4, 4, NULL, 0, 'FEST-DEE6A63C', CURDATE() - INTERVAL 10 DAY + INTERVAL 678 MINUTE, 'confirmee', NULL, NULL),
(21, 6, 4, NULL, 0, 'FEST-620E6686', CURDATE() - INTERVAL 8 DAY + INTERVAL 1068 MINUTE, 'confirmee', NULL, NULL),
(22, 7, 4, NULL, 0, 'FEST-9002B6D0', CURDATE() - INTERVAL 5 DAY + INTERVAL 1186 MINUTE, 'confirmee', NULL, NULL),
(23, 11, 4, NULL, 0, 'FEST-8B5AB931', CURDATE() - INTERVAL 3 DAY + INTERVAL 1211 MINUTE, 'confirmee', NULL, NULL),
(24, 15, 4, NULL, 0, 'FEST-BD0E3A34', CURDATE() - INTERVAL 2 DAY + INTERVAL 889 MINUTE, 'confirmee', NULL, NULL),
(25, 5, 5, 8, 25, 'FEST-FF2AAF43', CURDATE() - INTERVAL 15 DAY + INTERVAL 1056 MINUTE, 'confirmee', NULL, NULL),
(26, 6, 5, 8, 25, 'FEST-E21F5C7F', CURDATE() - INTERVAL 14 DAY + INTERVAL 1256 MINUTE, 'confirmee', NULL, NULL),
(27, 9, 5, 8, 25, 'FEST-2219EC06', CURDATE() - INTERVAL 13 DAY + INTERVAL 551 MINUTE, 'confirmee', NULL, NULL),
(28, 12, 5, 8, 25, 'FEST-9E8489B0', CURDATE() - INTERVAL 10 DAY + INTERVAL 864 MINUTE, 'confirmee', NULL, NULL),
(29, 14, 5, 8, 25, 'FEST-5E59C7A8', CURDATE() - INTERVAL 7 DAY + INTERVAL 545 MINUTE, 'confirmee', NULL, NULL),
(30, 15, 5, 8, 25, 'FEST-06225985', CURDATE() - INTERVAL 4 DAY + INTERVAL 549 MINUTE, 'confirmee', NULL, NULL),
(31, 3, 5, 8, 25, 'FEST-90FEF33E', CURDATE() - INTERVAL 3 DAY + INTERVAL 1065 MINUTE, 'en_attente', NULL, NULL),
(32, 13, 5, 8, 25, 'FEST-F2C3FF57', CURDATE() - INTERVAL 2 DAY + INTERVAL 928 MINUTE, 'en_attente', NULL, NULL),
(33, 3, 1, 1, 50, 'FEST-13628BEF', CURDATE() - INTERVAL 1 DAY + INTERVAL 779 MINUTE, 'confirmee', 'sur_place', NULL),
(34, 4, 1, 1, 50, 'FEST-8500F17F', CURDATE() - INTERVAL 1 DAY + INTERVAL 1178 MINUTE, 'confirmee', NULL, NULL);

INSERT INTO reservations (id, resource_id, user_id, reservation_date, start_date, end_date, expire_at, admin_message, amount, paid_at, payment_ref, promo_code, discount_percent, quantity, status, registration_id, ticket_token, checked_in_at, created_at) VALUES
(1, 1, 3, CURDATE() - INTERVAL 158 DAY, CURDATE() - INTERVAL 146 DAY + INTERVAL 1020 MINUTE, CURDATE() - INTERVAL 146 DAY + INTERVAL 1020 MINUTE + INTERVAL 16 HOUR, CURDATE() - INTERVAL 146 DAY + INTERVAL 1020 MINUTE + INTERVAL 16 HOUR, NULL, 150.0, CURDATE() - INTERVAL 158 DAY + INTERVAL 518 MINUTE, 'TQ-49D43953', NULL, 0, 2, 'Confirmée', NULL, '6b3216fdaeeb975729fae923d5a4fd12', CURDATE() - INTERVAL 146 DAY + INTERVAL 1030 MINUTE, CURDATE() - INTERVAL 158 DAY + INTERVAL 515 MINUTE),
(2, 7, 3, CURDATE() - INTERVAL 120 DAY, CURDATE() - INTERVAL 111 DAY + INTERVAL 840 MINUTE, CURDATE() - INTERVAL 111 DAY + INTERVAL 840 MINUTE + INTERVAL 46 HOUR, CURDATE() - INTERVAL 111 DAY + INTERVAL 840 MINUTE + INTERVAL 46 HOUR, NULL, 285.0, CURDATE() - INTERVAL 120 DAY + INTERVAL 1238 MINUTE, 'TQ-AABFE228', 'ETE25', 25, 1, 'Confirmée', NULL, 'f219e9cb0eb53f16947ccf25ec84d8db', CURDATE() - INTERVAL 111 DAY + INTERVAL 850 MINUTE, CURDATE() - INTERVAL 120 DAY + INTERVAL 1235 MINUTE),
(3, 13, 3, CURDATE() - INTERVAL 88 DAY, CURDATE() - INTERVAL 85 DAY + INTERVAL 1200 MINUTE, CURDATE() - INTERVAL 85 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 85 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'Confirmée', NULL, 'c74254770f58904dba41ecccc3fc1626', CURDATE() - INTERVAL 85 DAY + INTERVAL 1210 MINUTE, CURDATE() - INTERVAL 88 DAY + INTERVAL 1136 MINUTE),
(4, 2, 3, CURDATE() - INTERVAL 61 DAY, CURDATE() - INTERVAL 55 DAY + INTERVAL 540 MINUTE, CURDATE() - INTERVAL 55 DAY + INTERVAL 540 MINUTE + INTERVAL 5 HOUR, CURDATE() - INTERVAL 55 DAY + INTERVAL 540 MINUTE + INTERVAL 5 HOUR, NULL, 180.0, NULL, NULL, NULL, 0, 1, 'Annulée', NULL, NULL, NULL, CURDATE() - INTERVAL 61 DAY + INTERVAL 910 MINUTE),
(5, 9, 3, CURDATE() - INTERVAL 45 DAY, CURDATE() - INTERVAL 31 DAY + INTERVAL 840 MINUTE, CURDATE() - INTERVAL 31 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, CURDATE() - INTERVAL 31 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, 'Hôtel complet à ces dates, désolé.', 290.0, NULL, NULL, NULL, 0, 1, 'Refusée', NULL, NULL, NULL, CURDATE() - INTERVAL 45 DAY + INTERVAL 561 MINUTE),
(6, 5, 3, CURDATE() - INTERVAL 30 DAY, CURDATE() - INTERVAL 25 DAY + INTERVAL 480 MINUTE, CURDATE() - INTERVAL 25 DAY + INTERVAL 480 MINUTE + INTERVAL 9 HOUR, CURDATE() - INTERVAL 25 DAY + INTERVAL 480 MINUTE + INTERVAL 9 HOUR, NULL, 56.0, CURDATE() - INTERVAL 30 DAY + INTERVAL 1026 MINUTE, 'TQ-3043B026', 'TUNIS20', 20, 2, 'Confirmée', NULL, 'c48bbf33feff9243a8f506b40928b5b7', CURDATE() - INTERVAL 25 DAY + INTERVAL 490 MINUTE, CURDATE() - INTERVAL 30 DAY + INTERVAL 1023 MINUTE),
(7, 3, 3, CURDATE() - INTERVAL 16 DAY, CURDATE() - INTERVAL 14 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 14 DAY + INTERVAL 600 MINUTE + INTERVAL 3 HOUR, CURDATE() - INTERVAL 16 DAY + INTERVAL 999 MINUTE, 'Paiement non effectué dans les 5 minutes : la place a été libérée.', 90.0, NULL, NULL, NULL, 0, 1, 'Expirée', NULL, NULL, NULL, CURDATE() - INTERVAL 16 DAY + INTERVAL 994 MINUTE),
(8, 6, 3, CURDATE() - INTERVAL 4 DAY, CURDATE() + INTERVAL 12 DAY + INTERVAL 840 MINUTE, CURDATE() + INTERVAL 12 DAY + INTERVAL 840 MINUTE + INTERVAL 46 HOUR, CURDATE() + INTERVAL 12 DAY + INTERVAL 840 MINUTE + INTERVAL 46 HOUR, NULL, 288.0, CURDATE() - INTERVAL 4 DAY + INTERVAL 1235 MINUTE, 'TQ-A767C76F', 'BIENVENUE10', 10, 1, 'Confirmée', NULL, 'b008f86bebb2737f6a6f0fb23c6f5da2', NULL, CURDATE() - INTERVAL 4 DAY + INTERVAL 1232 MINUTE),
(9, 15, 3, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 5 DAY + INTERVAL 1200 MINUTE, CURDATE() + INTERVAL 5 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, CURDATE() + INTERVAL 5 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 1, 'Confirmée', NULL, 'cec255404e4fb440034d6608697a8d41', NULL, CURDATE() - INTERVAL 2 DAY + INTERVAL 1246 MINUTE),
(10, 14, 3, CURDATE() - INTERVAL 0 DAY, CURDATE() + INTERVAL 5 DAY + INTERVAL 780 MINUTE, CURDATE() + INTERVAL 5 DAY + INTERVAL 780 MINUTE + INTERVAL 2 HOUR, NOW() + INTERVAL 3 DAY, NULL, 0.0, NULL, NULL, NULL, 0, 1, 'En attente', NULL, NULL, NULL, CURDATE() - INTERVAL 0 DAY + INTERVAL 5 MINUTE),
(11, 15, 7, CURDATE() - INTERVAL 147 DAY, CURDATE() - INTERVAL 130 DAY + INTERVAL 1200 MINUTE, CURDATE() - INTERVAL 130 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 130 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 3, 'Annulée', NULL, NULL, NULL, CURDATE() - INTERVAL 147 DAY + INTERVAL 633 MINUTE),
(12, 22, 11, CURDATE() - INTERVAL 69 DAY, CURDATE() - INTERVAL 63 DAY + INTERVAL 840 MINUTE, CURDATE() - INTERVAL 63 DAY + INTERVAL 840 MINUTE + INTERVAL 3 HOUR, CURDATE() - INTERVAL 63 DAY + INTERVAL 840 MINUTE + INTERVAL 3 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 1, 'Confirmée', NULL, '31af3176813e02ea68ef786e4d3cea27', CURDATE() - INTERVAL 63 DAY + INTERVAL 850 MINUTE, CURDATE() - INTERVAL 69 DAY + INTERVAL 939 MINUTE),
(13, 20, 7, CURDATE() - INTERVAL 55 DAY, CURDATE() - INTERVAL 45 DAY + INTERVAL 1020 MINUTE, CURDATE() - INTERVAL 45 DAY + INTERVAL 1020 MINUTE + INTERVAL 3 HOUR, CURDATE() - INTERVAL 45 DAY + INTERVAL 1020 MINUTE + INTERVAL 3 HOUR, 'Créneau déjà réservé par un groupe.', 0.0, NULL, NULL, NULL, 0, 1, 'Refusée', NULL, NULL, NULL, CURDATE() - INTERVAL 55 DAY + INTERVAL 1122 MINUTE),
(14, 2, 8, CURDATE() - INTERVAL 44 DAY, CURDATE() - INTERVAL 29 DAY + INTERVAL 540 MINUTE, CURDATE() - INTERVAL 29 DAY + INTERVAL 540 MINUTE + INTERVAL 3 HOUR, CURDATE() - INTERVAL 29 DAY + INTERVAL 540 MINUTE + INTERVAL 3 HOUR, NULL, 360.0, CURDATE() - INTERVAL 44 DAY + INTERVAL 1277 MINUTE, 'TQ-5DCAD6BA', NULL, 0, 2, 'Confirmée', NULL, '2b0aee0ca923732881584d8c4fa2815d', CURDATE() - INTERVAL 29 DAY + INTERVAL 550 MINUTE, CURDATE() - INTERVAL 44 DAY + INTERVAL 1274 MINUTE),
(15, 1, 6, CURDATE() - INTERVAL 147 DAY, CURDATE() - INTERVAL 144 DAY + INTERVAL 1020 MINUTE, CURDATE() - INTERVAL 144 DAY + INTERVAL 1020 MINUTE + INTERVAL 6 HOUR, CURDATE() - INTERVAL 144 DAY + INTERVAL 1020 MINUTE + INTERVAL 6 HOUR, NULL, 75.0, CURDATE() - INTERVAL 147 DAY + INTERVAL 572 MINUTE, 'TQ-0AD84173', NULL, 0, 1, 'Confirmée', NULL, '581569969e58b081006f7e3dfc967a64', CURDATE() - INTERVAL 144 DAY + INTERVAL 1030 MINUTE, CURDATE() - INTERVAL 147 DAY + INTERVAL 569 MINUTE),
(16, 1, 9, CURDATE() - INTERVAL 51 DAY, CURDATE() - INTERVAL 46 DAY + INTERVAL 480 MINUTE, CURDATE() - INTERVAL 46 DAY + INTERVAL 480 MINUTE + INTERVAL 3 HOUR, CURDATE() - INTERVAL 46 DAY + INTERVAL 480 MINUTE + INTERVAL 3 HOUR, NULL, 150.0, CURDATE() - INTERVAL 51 DAY + INTERVAL 585 MINUTE, 'TQ-C9791E55', NULL, 0, 2, 'Confirmée', NULL, '8e08baa7196b50ac2f86702824c1c099', CURDATE() - INTERVAL 46 DAY + INTERVAL 490 MINUTE, CURDATE() - INTERVAL 51 DAY + INTERVAL 582 MINUTE),
(17, 15, 4, CURDATE() - INTERVAL 92 DAY, CURDATE() - INTERVAL 75 DAY + INTERVAL 780 MINUTE, CURDATE() - INTERVAL 75 DAY + INTERVAL 780 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 75 DAY + INTERVAL 780 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 3, 'Confirmée', NULL, 'f4941d4072014b3ce107f80e222f8287', CURDATE() - INTERVAL 75 DAY + INTERVAL 790 MINUTE, CURDATE() - INTERVAL 92 DAY + INTERVAL 826 MINUTE),
(18, 5, 5, CURDATE() - INTERVAL 112 DAY, CURDATE() - INTERVAL 97 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 97 DAY + INTERVAL 600 MINUTE + INTERVAL 8 HOUR, CURDATE() - INTERVAL 97 DAY + INTERVAL 600 MINUTE + INTERVAL 8 HOUR, NULL, 59.5, CURDATE() - INTERVAL 112 DAY + INTERVAL 1124 MINUTE, 'TQ-624A8940', 'DESERT15', 15, 2, 'Confirmée', NULL, 'f1f836f99eee3692f09e2e8c662248b4', NULL, CURDATE() - INTERVAL 112 DAY + INTERVAL 1121 MINUTE),
(19, 13, 9, CURDATE() - INTERVAL 86 DAY, CURDATE() - INTERVAL 77 DAY + INTERVAL 720 MINUTE, CURDATE() - INTERVAL 77 DAY + INTERVAL 720 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 77 DAY + INTERVAL 720 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 1, 'Confirmée', NULL, '050fec94dbca3a0aac36098b2cc2bd81', CURDATE() - INTERVAL 77 DAY + INTERVAL 730 MINUTE, CURDATE() - INTERVAL 86 DAY + INTERVAL 925 MINUTE),
(20, 23, 4, CURDATE() - INTERVAL 31 DAY, CURDATE() - INTERVAL 21 DAY + INTERVAL 900 MINUTE, CURDATE() - INTERVAL 21 DAY + INTERVAL 900 MINUTE + INTERVAL 4 HOUR, CURDATE() - INTERVAL 21 DAY + INTERVAL 900 MINUTE + INTERVAL 4 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'Confirmée', NULL, 'bd0c621de49f145fda9988c79fc35526', CURDATE() - INTERVAL 21 DAY + INTERVAL 910 MINUTE, CURDATE() - INTERVAL 31 DAY + INTERVAL 792 MINUTE),
(21, 14, 11, CURDATE() - INTERVAL 67 DAY, CURDATE() - INTERVAL 59 DAY + INTERVAL 1200 MINUTE, CURDATE() - INTERVAL 59 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 59 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, 'Créneau déjà réservé par un groupe.', 0.0, NULL, NULL, NULL, 0, 2, 'Refusée', NULL, NULL, NULL, CURDATE() - INTERVAL 67 DAY + INTERVAL 972 MINUTE),
(22, 6, 6, CURDATE() - INTERVAL 26 DAY, CURDATE() - INTERVAL 8 DAY + INTERVAL 840 MINUTE, CURDATE() - INTERVAL 8 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, CURDATE() - INTERVAL 8 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, NULL, 320.0, CURDATE() - INTERVAL 26 DAY + INTERVAL 1239 MINUTE, 'TQ-60DCD6C8', NULL, 0, 1, 'Confirmée', NULL, 'a1f8b46287cced9041dff02cee737443', CURDATE() - INTERVAL 8 DAY + INTERVAL 850 MINUTE, CURDATE() - INTERVAL 26 DAY + INTERVAL 1236 MINUTE),
(23, 2, 6, CURDATE() - INTERVAL 157 DAY, CURDATE() - INTERVAL 139 DAY + INTERVAL 1020 MINUTE, CURDATE() - INTERVAL 139 DAY + INTERVAL 1020 MINUTE + INTERVAL 3 HOUR, CURDATE() - INTERVAL 139 DAY + INTERVAL 1020 MINUTE + INTERVAL 3 HOUR, NULL, 180.0, CURDATE() - INTERVAL 157 DAY + INTERVAL 524 MINUTE, 'TQ-948D3329', NULL, 0, 1, 'Confirmée', NULL, '6c87009e8a7f770d9106fd287db7f1ad', CURDATE() - INTERVAL 139 DAY + INTERVAL 1030 MINUTE, CURDATE() - INTERVAL 157 DAY + INTERVAL 521 MINUTE),
(24, 3, 10, CURDATE() - INTERVAL 44 DAY, CURDATE() - INTERVAL 43 DAY + INTERVAL 1020 MINUTE, CURDATE() - INTERVAL 43 DAY + INTERVAL 1020 MINUTE + INTERVAL 6 HOUR, CURDATE() - INTERVAL 43 DAY + INTERVAL 1020 MINUTE + INTERVAL 6 HOUR, NULL, 270.0, CURDATE() - INTERVAL 44 DAY + INTERVAL 682 MINUTE, 'TQ-67E7893F', NULL, 0, 3, 'Confirmée', NULL, '57fd14c1604d115cea325a65e19cbae5', CURDATE() - INTERVAL 43 DAY + INTERVAL 1030 MINUTE, CURDATE() - INTERVAL 44 DAY + INTERVAL 679 MINUTE),
(25, 5, 5, CURDATE() - INTERVAL 9 DAY, CURDATE() - INTERVAL 6 DAY + INTERVAL 540 MINUTE, CURDATE() - INTERVAL 6 DAY + INTERVAL 540 MINUTE + INTERVAL 8 HOUR, CURDATE() - INTERVAL 9 DAY + INTERVAL 689 MINUTE, 'Paiement non effectué dans les 5 minutes : la place a été libérée.', 28.0, NULL, NULL, 'TUNIS20', 20, 1, 'Expirée', NULL, NULL, NULL, CURDATE() - INTERVAL 9 DAY + INTERVAL 684 MINUTE),
(26, 23, 8, CURDATE() - INTERVAL 43 DAY, CURDATE() - INTERVAL 29 DAY + INTERVAL 480 MINUTE, CURDATE() - INTERVAL 29 DAY + INTERVAL 480 MINUTE + INTERVAL 3 HOUR, CURDATE() - INTERVAL 29 DAY + INTERVAL 480 MINUTE + INTERVAL 3 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 1, 'Confirmée', NULL, 'abf0d7c1c1e21862ab8a18a8902073fe', CURDATE() - INTERVAL 29 DAY + INTERVAL 490 MINUTE, CURDATE() - INTERVAL 43 DAY + INTERVAL 912 MINUTE),
(27, 23, 6, CURDATE() - INTERVAL 160 DAY, CURDATE() - INTERVAL 151 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 151 DAY + INTERVAL 600 MINUTE + INTERVAL 8 HOUR, CURDATE() - INTERVAL 151 DAY + INTERVAL 600 MINUTE + INTERVAL 8 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'Confirmée', NULL, '947aaeb26c57d21fa5d328263dfe574d', CURDATE() - INTERVAL 151 DAY + INTERVAL 610 MINUTE, CURDATE() - INTERVAL 160 DAY + INTERVAL 1259 MINUTE),
(28, 21, 7, CURDATE() - INTERVAL 60 DAY, CURDATE() - INTERVAL 42 DAY + INTERVAL 1020 MINUTE, CURDATE() - INTERVAL 42 DAY + INTERVAL 1020 MINUTE + INTERVAL 3 HOUR, CURDATE() - INTERVAL 42 DAY + INTERVAL 1020 MINUTE + INTERVAL 3 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'Confirmée', NULL, 'b886e7577496a2c8773e130f7eb19731', CURDATE() - INTERVAL 42 DAY + INTERVAL 1030 MINUTE, CURDATE() - INTERVAL 60 DAY + INTERVAL 1037 MINUTE),
(29, 3, 13, CURDATE() - INTERVAL 19 DAY, CURDATE() - INTERVAL 16 DAY + INTERVAL 540 MINUTE, CURDATE() - INTERVAL 16 DAY + INTERVAL 540 MINUTE + INTERVAL 4 HOUR, CURDATE() - INTERVAL 16 DAY + INTERVAL 540 MINUTE + INTERVAL 4 HOUR, NULL, 153.0, CURDATE() - INTERVAL 19 DAY + INTERVAL 489 MINUTE, 'TQ-B61BA416', 'DESERT15', 15, 2, 'Confirmée', NULL, '8160adb59261ff2d3c425c8d99d19bdd', CURDATE() - INTERVAL 16 DAY + INTERVAL 550 MINUTE, CURDATE() - INTERVAL 19 DAY + INTERVAL 486 MINUTE),
(30, 17, 9, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 6 DAY + INTERVAL 1200 MINUTE, CURDATE() + INTERVAL 6 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, CURDATE() + INTERVAL 6 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 1, 'Confirmée', NULL, '5d32cbe54014c2b54b95523cf6941fa1', NULL, CURDATE() - INTERVAL 1 DAY + INTERVAL 897 MINUTE),
(31, 8, 9, CURDATE() - INTERVAL 87 DAY, CURDATE() - INTERVAL 84 DAY + INTERVAL 840 MINUTE, CURDATE() - INTERVAL 84 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, CURDATE() - INTERVAL 84 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, 'Créneau déjà réservé par un groupe.', 208.0, NULL, NULL, 'TUNIS20', 20, 1, 'Refusée', NULL, NULL, NULL, CURDATE() - INTERVAL 87 DAY + INTERVAL 640 MINUTE),
(32, 16, 5, CURDATE() - INTERVAL 123 DAY, CURDATE() - INTERVAL 110 DAY + INTERVAL 1200 MINUTE, CURDATE() - INTERVAL 110 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 110 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'Annulée', NULL, NULL, NULL, CURDATE() - INTERVAL 123 DAY + INTERVAL 662 MINUTE),
(33, 3, 12, CURDATE() - INTERVAL 50 DAY, CURDATE() - INTERVAL 37 DAY + INTERVAL 540 MINUTE, CURDATE() - INTERVAL 37 DAY + INTERVAL 540 MINUTE + INTERVAL 3 HOUR, CURDATE() - INTERVAL 37 DAY + INTERVAL 540 MINUTE + INTERVAL 3 HOUR, NULL, 90.0, CURDATE() - INTERVAL 50 DAY + INTERVAL 1311 MINUTE, 'TQ-1A3CE9D9', NULL, 0, 1, 'Confirmée', NULL, '7dcbee500fe7ee5fc324bdb2e1142a21', CURDATE() - INTERVAL 37 DAY + INTERVAL 550 MINUTE, CURDATE() - INTERVAL 50 DAY + INTERVAL 1308 MINUTE),
(34, 17, 7, CURDATE() - INTERVAL 116 DAY, CURDATE() - INTERVAL 111 DAY + INTERVAL 720 MINUTE, CURDATE() - INTERVAL 111 DAY + INTERVAL 720 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 111 DAY + INTERVAL 720 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 3, 'Annulée', NULL, NULL, NULL, CURDATE() - INTERVAL 116 DAY + INTERVAL 1267 MINUTE),
(35, 6, 11, CURDATE() - INTERVAL 19 DAY, CURDATE() - INTERVAL 13 DAY + INTERVAL 840 MINUTE, CURDATE() - INTERVAL 13 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, CURDATE() - INTERVAL 13 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, NULL, 288.0, CURDATE() - INTERVAL 19 DAY + INTERVAL 596 MINUTE, 'TQ-B85A8E48', 'BIENVENUE10', 10, 1, 'Confirmée', NULL, 'f687ab165c58ac5831be38cb8cb4ba2e', CURDATE() - INTERVAL 13 DAY + INTERVAL 850 MINUTE, CURDATE() - INTERVAL 19 DAY + INTERVAL 593 MINUTE),
(36, 21, 13, CURDATE() - INTERVAL 24 DAY, CURDATE() - INTERVAL 22 DAY + INTERVAL 540 MINUTE, CURDATE() - INTERVAL 22 DAY + INTERVAL 540 MINUTE + INTERVAL 6 HOUR, CURDATE() - INTERVAL 22 DAY + INTERVAL 540 MINUTE + INTERVAL 6 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 3, 'Confirmée', NULL, '01749ddb14f71010b93b7d946bf54074', CURDATE() - INTERVAL 22 DAY + INTERVAL 550 MINUTE, CURDATE() - INTERVAL 24 DAY + INTERVAL 826 MINUTE),
(37, 17, 5, CURDATE() - INTERVAL 58 DAY, CURDATE() - INTERVAL 53 DAY + INTERVAL 1260 MINUTE, CURDATE() - INTERVAL 53 DAY + INTERVAL 1260 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 53 DAY + INTERVAL 1260 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'Annulée', NULL, NULL, NULL, CURDATE() - INTERVAL 58 DAY + INTERVAL 483 MINUTE),
(38, 7, 8, CURDATE() - INTERVAL 95 DAY, CURDATE() - INTERVAL 80 DAY + INTERVAL 840 MINUTE, CURDATE() - INTERVAL 80 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, CURDATE() - INTERVAL 80 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, NULL, 304.0, CURDATE() - INTERVAL 95 DAY + INTERVAL 673 MINUTE, 'TQ-0110C575', 'TUNIS20', 20, 1, 'Confirmée', NULL, '13064d6d59291f0cde2e5738713a818d', CURDATE() - INTERVAL 80 DAY + INTERVAL 850 MINUTE, CURDATE() - INTERVAL 95 DAY + INTERVAL 670 MINUTE),
(39, 5, 8, CURDATE() - INTERVAL 103 DAY, CURDATE() - INTERVAL 93 DAY + INTERVAL 900 MINUTE, CURDATE() - INTERVAL 93 DAY + INTERVAL 900 MINUTE + INTERVAL 4 HOUR, CURDATE() - INTERVAL 93 DAY + INTERVAL 900 MINUTE + INTERVAL 4 HOUR, NULL, 105.0, CURDATE() - INTERVAL 103 DAY + INTERVAL 716 MINUTE, 'TQ-65A6CA7C', NULL, 0, 3, 'Confirmée', NULL, 'ff00d796c25410335b400141212b62c3', CURDATE() - INTERVAL 93 DAY + INTERVAL 910 MINUTE, CURDATE() - INTERVAL 103 DAY + INTERVAL 713 MINUTE),
(40, 2, 7, CURDATE() - INTERVAL 26 DAY, CURDATE() - INTERVAL 24 DAY + INTERVAL 480 MINUTE, CURDATE() - INTERVAL 24 DAY + INTERVAL 480 MINUTE + INTERVAL 3 HOUR, CURDATE() - INTERVAL 24 DAY + INTERVAL 480 MINUTE + INTERVAL 3 HOUR, NULL, 360.0, NULL, NULL, NULL, 0, 2, 'Annulée', NULL, NULL, NULL, CURDATE() - INTERVAL 26 DAY + INTERVAL 590 MINUTE),
(41, 6, 5, CURDATE() - INTERVAL 117 DAY, CURDATE() - INTERVAL 106 DAY + INTERVAL 840 MINUTE, CURDATE() - INTERVAL 106 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, CURDATE() - INTERVAL 106 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, NULL, 320.0, CURDATE() - INTERVAL 117 DAY + INTERVAL 779 MINUTE, 'TQ-91BAF90D', NULL, 0, 1, 'Confirmée', NULL, '0d3bf16295d06910bf3f5fb85967f532', NULL, CURDATE() - INTERVAL 117 DAY + INTERVAL 779 MINUTE),
(42, 23, 12, CURDATE() - INTERVAL 65 DAY, CURDATE() - INTERVAL 61 DAY + INTERVAL 900 MINUTE, CURDATE() - INTERVAL 61 DAY + INTERVAL 900 MINUTE + INTERVAL 6 HOUR, CURDATE() - INTERVAL 61 DAY + INTERVAL 900 MINUTE + INTERVAL 6 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'Confirmée', NULL, 'd0b698d5c7e41ba4ea5ee874ae768944', CURDATE() - INTERVAL 61 DAY + INTERVAL 910 MINUTE, CURDATE() - INTERVAL 65 DAY + INTERVAL 1145 MINUTE),
(43, 16, 5, CURDATE() - INTERVAL 165 DAY, CURDATE() - INTERVAL 148 DAY + INTERVAL 1140 MINUTE, CURDATE() - INTERVAL 148 DAY + INTERVAL 1140 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 148 DAY + INTERVAL 1140 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'Confirmée', NULL, '3536c4499d863386ce10cd79e048c07d', CURDATE() - INTERVAL 148 DAY + INTERVAL 1150 MINUTE, CURDATE() - INTERVAL 165 DAY + INTERVAL 766 MINUTE),
(44, 21, 8, CURDATE() - INTERVAL 106 DAY, CURDATE() - INTERVAL 92 DAY + INTERVAL 1020 MINUTE, CURDATE() - INTERVAL 92 DAY + INTERVAL 1020 MINUTE + INTERVAL 4 HOUR, CURDATE() - INTERVAL 92 DAY + INTERVAL 1020 MINUTE + INTERVAL 4 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 3, 'Confirmée', NULL, '3eda83d7c58dfe0d5a0cf318656b3e6f', CURDATE() - INTERVAL 92 DAY + INTERVAL 1030 MINUTE, CURDATE() - INTERVAL 106 DAY + INTERVAL 1091 MINUTE),
(45, 13, 9, CURDATE() - INTERVAL 69 DAY, CURDATE() - INTERVAL 58 DAY + INTERVAL 1200 MINUTE, CURDATE() - INTERVAL 58 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 58 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'Confirmée', NULL, 'c3b188cc102ddb8379c7ce65426f74bd', CURDATE() - INTERVAL 58 DAY + INTERVAL 1210 MINUTE, CURDATE() - INTERVAL 69 DAY + INTERVAL 1091 MINUTE),
(46, 22, 8, CURDATE() - INTERVAL 62 DAY, CURDATE() - INTERVAL 44 DAY + INTERVAL 900 MINUTE, CURDATE() - INTERVAL 44 DAY + INTERVAL 900 MINUTE + INTERVAL 4 HOUR, CURDATE() - INTERVAL 44 DAY + INTERVAL 900 MINUTE + INTERVAL 4 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'Confirmée', NULL, '8c8d5f08b79affd2b49c12a4b0062983', CURDATE() - INTERVAL 44 DAY + INTERVAL 910 MINUTE, CURDATE() - INTERVAL 62 DAY + INTERVAL 1274 MINUTE),
(47, 3, 7, CURDATE() - INTERVAL 82 DAY, CURDATE() - INTERVAL 67 DAY + INTERVAL 540 MINUTE, CURDATE() - INTERVAL 67 DAY + INTERVAL 540 MINUTE + INTERVAL 4 HOUR, CURDATE() - INTERVAL 67 DAY + INTERVAL 540 MINUTE + INTERVAL 4 HOUR, NULL, 153.0, CURDATE() - INTERVAL 82 DAY + INTERVAL 1079 MINUTE, 'TQ-296F62E3', 'DESERT15', 15, 2, 'Confirmée', NULL, '38d74ff1fe4f7f505aef9ebdd25b001a', CURDATE() - INTERVAL 67 DAY + INTERVAL 550 MINUTE, CURDATE() - INTERVAL 82 DAY + INTERVAL 1077 MINUTE),
(48, 13, 5, CURDATE() - INTERVAL 128 DAY, CURDATE() - INTERVAL 112 DAY + INTERVAL 1200 MINUTE, CURDATE() - INTERVAL 112 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 112 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 1, 'Confirmée', NULL, '4a3baf69dad8199bfca8b6f3a6a9421c', NULL, CURDATE() - INTERVAL 128 DAY + INTERVAL 1166 MINUTE),
(49, 14, 7, CURDATE() - INTERVAL 110 DAY, CURDATE() - INTERVAL 108 DAY + INTERVAL 1200 MINUTE, CURDATE() - INTERVAL 108 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 108 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 1, 'Confirmée', NULL, 'f1c4261e5351d30b49895d1a0d1f13dc', NULL, CURDATE() - INTERVAL 110 DAY + INTERVAL 1318 MINUTE),
(50, 20, 4, CURDATE() - INTERVAL 58 DAY, CURDATE() - INTERVAL 45 DAY + INTERVAL 840 MINUTE, CURDATE() - INTERVAL 45 DAY + INTERVAL 840 MINUTE + INTERVAL 4 HOUR, CURDATE() - INTERVAL 45 DAY + INTERVAL 840 MINUTE + INTERVAL 4 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'Confirmée', NULL, 'f640d0032634f087e51b429fe8110102', CURDATE() - INTERVAL 45 DAY + INTERVAL 850 MINUTE, CURDATE() - INTERVAL 58 DAY + INTERVAL 581 MINUTE),
(51, 21, 8, CURDATE() - INTERVAL 48 DAY, CURDATE() - INTERVAL 42 DAY + INTERVAL 1020 MINUTE, CURDATE() - INTERVAL 42 DAY + INTERVAL 1020 MINUTE + INTERVAL 8 HOUR, CURDATE() - INTERVAL 42 DAY + INTERVAL 1020 MINUTE + INTERVAL 8 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'Confirmée', NULL, 'ef543b5dfce8a981a049d7ccc7e90a88', CURDATE() - INTERVAL 42 DAY + INTERVAL 1030 MINUTE, CURDATE() - INTERVAL 48 DAY + INTERVAL 1066 MINUTE),
(52, 6, 4, CURDATE() - INTERVAL 54 DAY, CURDATE() - INTERVAL 49 DAY + INTERVAL 840 MINUTE, CURDATE() - INTERVAL 49 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, CURDATE() - INTERVAL 49 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, NULL, 272.0, NULL, NULL, 'DESERT15', 15, 1, 'Annulée', NULL, NULL, NULL, CURDATE() - INTERVAL 54 DAY + INTERVAL 617 MINUTE),
(53, 7, 5, CURDATE() - INTERVAL 165 DAY, CURDATE() - INTERVAL 147 DAY + INTERVAL 840 MINUTE, CURDATE() - INTERVAL 147 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, CURDATE() - INTERVAL 147 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, NULL, 304.0, CURDATE() - INTERVAL 165 DAY + INTERVAL 855 MINUTE, 'TQ-791CE680', 'TUNIS20', 20, 1, 'Confirmée', NULL, 'ce2b27c8af6666259bbc471fb3be24a0', CURDATE() - INTERVAL 147 DAY + INTERVAL 850 MINUTE, CURDATE() - INTERVAL 165 DAY + INTERVAL 852 MINUTE),
(54, 16, 12, CURDATE() - INTERVAL 41 DAY, CURDATE() - INTERVAL 40 DAY + INTERVAL 720 MINUTE, CURDATE() - INTERVAL 40 DAY + INTERVAL 720 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 40 DAY + INTERVAL 720 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 3, 'Confirmée', NULL, '88d3e481a65c2011bef2c328a72c5e5b', CURDATE() - INTERVAL 40 DAY + INTERVAL 730 MINUTE, CURDATE() - INTERVAL 41 DAY + INTERVAL 1033 MINUTE),
(55, 3, 5, CURDATE() - INTERVAL 163 DAY, CURDATE() - INTERVAL 161 DAY + INTERVAL 540 MINUTE, CURDATE() - INTERVAL 161 DAY + INTERVAL 540 MINUTE + INTERVAL 6 HOUR, CURDATE() - INTERVAL 161 DAY + INTERVAL 540 MINUTE + INTERVAL 6 HOUR, NULL, 270.0, CURDATE() - INTERVAL 163 DAY + INTERVAL 499 MINUTE, 'TQ-F134A069', NULL, 0, 3, 'Confirmée', NULL, 'e3fab8c3bfc5e740e61572b4e3c02eaa', CURDATE() - INTERVAL 161 DAY + INTERVAL 550 MINUTE, CURDATE() - INTERVAL 163 DAY + INTERVAL 496 MINUTE),
(56, 2, 8, CURDATE() - INTERVAL 131 DAY, CURDATE() - INTERVAL 119 DAY + INTERVAL 540 MINUTE, CURDATE() - INTERVAL 119 DAY + INTERVAL 540 MINUTE + INTERVAL 6 HOUR, CURDATE() - INTERVAL 119 DAY + INTERVAL 540 MINUTE + INTERVAL 6 HOUR, NULL, 180.0, CURDATE() - INTERVAL 131 DAY + INTERVAL 1019 MINUTE, 'TQ-4E48DD74', NULL, 0, 1, 'Confirmée', NULL, '089a58f3aef3416f9386bd8773c9d519', CURDATE() - INTERVAL 119 DAY + INTERVAL 550 MINUTE, CURDATE() - INTERVAL 131 DAY + INTERVAL 1016 MINUTE),
(57, 1, 14, CURDATE() - INTERVAL 13 DAY, CURDATE() + INTERVAL 2 DAY + INTERVAL 1020 MINUTE, CURDATE() + INTERVAL 2 DAY + INTERVAL 1020 MINUTE + INTERVAL 6 HOUR, CURDATE() + INTERVAL 2 DAY + INTERVAL 1020 MINUTE + INTERVAL 6 HOUR, NULL, 150.0, CURDATE() - INTERVAL 13 DAY + INTERVAL 981 MINUTE, 'TQ-5BD1D685', NULL, 0, 2, 'Confirmée', NULL, '4575622f856469602d1ba9f20df4875b', NULL, CURDATE() - INTERVAL 13 DAY + INTERVAL 978 MINUTE),
(58, 7, 15, CURDATE() - INTERVAL 2 DAY, CURDATE() - INTERVAL 1 DAY + INTERVAL 840 MINUTE, CURDATE() - INTERVAL 1 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, CURDATE() - INTERVAL 1 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, NULL, 380.0, CURDATE() - INTERVAL 2 DAY + INTERVAL 550 MINUTE, 'TQ-B7AC193F', NULL, 0, 1, 'Confirmée', NULL, 'e04072755398003680e7e3b35183ef83', CURDATE() - INTERVAL 1 DAY + INTERVAL 850 MINUTE, CURDATE() - INTERVAL 2 DAY + INTERVAL 547 MINUTE),
(59, 2, 10, CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 8 DAY + INTERVAL 840 MINUTE, CURDATE() + INTERVAL 8 DAY + INTERVAL 840 MINUTE + INTERVAL 4 HOUR, CURDATE() + INTERVAL 8 DAY + INTERVAL 840 MINUTE + INTERVAL 4 HOUR, NULL, 162.0, NULL, NULL, 'BIENVENUE10', 10, 1, 'Annulée', NULL, NULL, NULL, CURDATE() - INTERVAL 10 DAY + INTERVAL 1165 MINUTE),
(60, 17, 4, CURDATE() - INTERVAL 15 DAY, CURDATE() - INTERVAL 2 DAY + INTERVAL 1260 MINUTE, CURDATE() - INTERVAL 2 DAY + INTERVAL 1260 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 2 DAY + INTERVAL 1260 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 3, 'Confirmée', NULL, 'bac7adac1a4b7d0b352ad6074dce1118', CURDATE() - INTERVAL 2 DAY + INTERVAL 1270 MINUTE, CURDATE() - INTERVAL 15 DAY + INTERVAL 843 MINUTE),
(61, 17, 6, CURDATE() - INTERVAL 152 DAY, CURDATE() - INTERVAL 134 DAY + INTERVAL 720 MINUTE, CURDATE() - INTERVAL 134 DAY + INTERVAL 720 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 134 DAY + INTERVAL 720 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'Confirmée', NULL, '71939b53182e4e349d98729e7c6be9ff', CURDATE() - INTERVAL 134 DAY + INTERVAL 730 MINUTE, CURDATE() - INTERVAL 152 DAY + INTERVAL 507 MINUTE),
(62, 5, 5, CURDATE() - INTERVAL 130 DAY, CURDATE() - INTERVAL 119 DAY + INTERVAL 540 MINUTE, CURDATE() - INTERVAL 119 DAY + INTERVAL 540 MINUTE + INTERVAL 4 HOUR, CURDATE() - INTERVAL 119 DAY + INTERVAL 540 MINUTE + INTERVAL 4 HOUR, NULL, 56.0, CURDATE() - INTERVAL 130 DAY + INTERVAL 793 MINUTE, 'TQ-7AAF8969', 'TUNIS20', 20, 2, 'Confirmée', NULL, '1052be1ceb374dab4683f84d30d3fc4d', CURDATE() - INTERVAL 119 DAY + INTERVAL 550 MINUTE, CURDATE() - INTERVAL 130 DAY + INTERVAL 790 MINUTE),
(63, 24, 6, CURDATE() - INTERVAL 137 DAY, CURDATE() - INTERVAL 133 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 133 DAY + INTERVAL 600 MINUTE + INTERVAL 8 HOUR, CURDATE() - INTERVAL 133 DAY + INTERVAL 600 MINUTE + INTERVAL 8 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'Confirmée', NULL, 'cca0fce9594dc72aa7a6d0018f99ddce', CURDATE() - INTERVAL 133 DAY + INTERVAL 610 MINUTE, CURDATE() - INTERVAL 137 DAY + INTERVAL 742 MINUTE),
(64, 20, 13, CURDATE() - INTERVAL 43 DAY, CURDATE() - INTERVAL 31 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 31 DAY + INTERVAL 600 MINUTE + INTERVAL 3 HOUR, CURDATE() - INTERVAL 31 DAY + INTERVAL 600 MINUTE + INTERVAL 3 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 3, 'Confirmée', NULL, 'c46dfcea25bab29539ad5966d513b1d0', CURDATE() - INTERVAL 31 DAY + INTERVAL 610 MINUTE, CURDATE() - INTERVAL 43 DAY + INTERVAL 863 MINUTE),
(65, 21, 6, CURDATE() - INTERVAL 124 DAY, CURDATE() - INTERVAL 106 DAY + INTERVAL 480 MINUTE, CURDATE() - INTERVAL 106 DAY + INTERVAL 480 MINUTE + INTERVAL 6 HOUR, CURDATE() - INTERVAL 106 DAY + INTERVAL 480 MINUTE + INTERVAL 6 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 1, 'Confirmée', NULL, '65f846d34530325fed10a47b851832b6', CURDATE() - INTERVAL 106 DAY + INTERVAL 490 MINUTE, CURDATE() - INTERVAL 124 DAY + INTERVAL 1081 MINUTE),
(66, 1, 10, CURDATE() - INTERVAL 58 DAY, CURDATE() - INTERVAL 56 DAY + INTERVAL 540 MINUTE, CURDATE() - INTERVAL 56 DAY + INTERVAL 540 MINUTE + INTERVAL 8 HOUR, CURDATE() - INTERVAL 56 DAY + INTERVAL 540 MINUTE + INTERVAL 8 HOUR, NULL, 75.0, CURDATE() - INTERVAL 58 DAY + INTERVAL 678 MINUTE, 'TQ-7155A0E9', NULL, 0, 1, 'Confirmée', NULL, 'd8f27c7d9cf07255bc509cb3acac23db', NULL, CURDATE() - INTERVAL 58 DAY + INTERVAL 675 MINUTE),
(67, 3, 10, CURDATE() - INTERVAL 77 DAY, CURDATE() - INTERVAL 62 DAY + INTERVAL 540 MINUTE, CURDATE() - INTERVAL 62 DAY + INTERVAL 540 MINUTE + INTERVAL 6 HOUR, CURDATE() - INTERVAL 62 DAY + INTERVAL 540 MINUTE + INTERVAL 6 HOUR, NULL, 90.0, CURDATE() - INTERVAL 77 DAY + INTERVAL 834 MINUTE, 'TQ-4742684E', NULL, 0, 1, 'Confirmée', NULL, 'e75bb6cc69f67e48eb7c64328c0490c2', CURDATE() - INTERVAL 62 DAY + INTERVAL 550 MINUTE, CURDATE() - INTERVAL 77 DAY + INTERVAL 831 MINUTE),
(68, 6, 5, CURDATE() - INTERVAL 104 DAY, CURDATE() - INTERVAL 97 DAY + INTERVAL 840 MINUTE, CURDATE() - INTERVAL 97 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, CURDATE() - INTERVAL 97 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, NULL, 320.0, CURDATE() - INTERVAL 104 DAY + INTERVAL 834 MINUTE, 'TQ-96292794', NULL, 0, 1, 'Confirmée', NULL, 'c9bce4850bbd0e7cb3593871c15d694c', NULL, CURDATE() - INTERVAL 104 DAY + INTERVAL 831 MINUTE),
(69, 6, 8, CURDATE() - INTERVAL 113 DAY, CURDATE() - INTERVAL 107 DAY + INTERVAL 840 MINUTE, CURDATE() - INTERVAL 107 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, CURDATE() - INTERVAL 107 DAY + INTERVAL 840 MINUTE + INTERVAL 22 HOUR, NULL, 320.0, CURDATE() - INTERVAL 113 DAY + INTERVAL 1176 MINUTE, 'TQ-8DB03911', NULL, 0, 1, 'Confirmée', NULL, '731a6b2dc782bdeae16d4f6185578715', CURDATE() - INTERVAL 107 DAY + INTERVAL 850 MINUTE, CURDATE() - INTERVAL 113 DAY + INTERVAL 1173 MINUTE),
(70, 2, 10, CURDATE() - INTERVAL 43 DAY, CURDATE() - INTERVAL 36 DAY + INTERVAL 900 MINUTE, CURDATE() - INTERVAL 36 DAY + INTERVAL 900 MINUTE + INTERVAL 6 HOUR, CURDATE() - INTERVAL 36 DAY + INTERVAL 900 MINUTE + INTERVAL 6 HOUR, NULL, 324.0, CURDATE() - INTERVAL 43 DAY + INTERVAL 1158 MINUTE, 'TQ-0E4B9447', 'BIENVENUE10', 10, 2, 'Confirmée', NULL, 'a3d54ec6390bf61189639e35aeeb9521', CURDATE() - INTERVAL 36 DAY + INTERVAL 910 MINUTE, CURDATE() - INTERVAL 43 DAY + INTERVAL 1155 MINUTE),
(71, 2, 11, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 10 DAY + INTERVAL 900 MINUTE, CURDATE() + INTERVAL 10 DAY + INTERVAL 900 MINUTE + INTERVAL 6 HOUR, CURDATE() + INTERVAL 10 DAY + INTERVAL 900 MINUTE + INTERVAL 6 HOUR, NULL, 360.0, CURDATE() - INTERVAL 1 DAY + INTERVAL 1237 MINUTE, 'TQ-A0B29872', NULL, 0, 2, 'Confirmée', NULL, '400c49b5539ac5ba7b4b87113c16fdf5', NULL, CURDATE() - INTERVAL 1 DAY + INTERVAL 1234 MINUTE),
(72, 2, 5, CURDATE() - INTERVAL 169 DAY, CURDATE() - INTERVAL 161 DAY + INTERVAL 540 MINUTE, CURDATE() - INTERVAL 161 DAY + INTERVAL 540 MINUTE + INTERVAL 4 HOUR, CURDATE() - INTERVAL 161 DAY + INTERVAL 540 MINUTE + INTERVAL 4 HOUR, NULL, 360.0, CURDATE() - INTERVAL 169 DAY + INTERVAL 1291 MINUTE, 'TQ-F66B01D4', NULL, 0, 2, 'Confirmée', NULL, '921da2e055c90eb6f2aed4c21a9dbf49', CURDATE() - INTERVAL 161 DAY + INTERVAL 550 MINUTE, CURDATE() - INTERVAL 169 DAY + INTERVAL 1288 MINUTE),
(73, 17, 7, CURDATE() - INTERVAL 140 DAY, CURDATE() - INTERVAL 139 DAY + INTERVAL 780 MINUTE, CURDATE() - INTERVAL 139 DAY + INTERVAL 780 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 139 DAY + INTERVAL 780 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'Confirmée', NULL, 'bdb7ec83756378368f7e732d2e433ec5', CURDATE() - INTERVAL 139 DAY + INTERVAL 790 MINUTE, CURDATE() - INTERVAL 140 DAY + INTERVAL 642 MINUTE),
(74, 15, 5, CURDATE() - INTERVAL 163 DAY, CURDATE() - INTERVAL 147 DAY + INTERVAL 720 MINUTE, CURDATE() - INTERVAL 147 DAY + INTERVAL 720 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 147 DAY + INTERVAL 720 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 3, 'Confirmée', NULL, 'b106e934d263b5ba0837bbf1b3ba3178', NULL, CURDATE() - INTERVAL 163 DAY + INTERVAL 663 MINUTE),
(75, 1, 11, CURDATE() - INTERVAL 42 DAY, CURDATE() - INTERVAL 27 DAY + INTERVAL 480 MINUTE, CURDATE() - INTERVAL 27 DAY + INTERVAL 480 MINUTE + INTERVAL 3 HOUR, CURDATE() - INTERVAL 27 DAY + INTERVAL 480 MINUTE + INTERVAL 3 HOUR, NULL, 63.75, CURDATE() - INTERVAL 42 DAY + INTERVAL 638 MINUTE, 'TQ-9C488E00', 'DESERT15', 15, 1, 'Confirmée', NULL, 'a4ff1125cf5ec72ba694165beaecba0a', CURDATE() - INTERVAL 27 DAY + INTERVAL 490 MINUTE, CURDATE() - INTERVAL 42 DAY + INTERVAL 635 MINUTE),
(76, 5, 9, CURDATE() - INTERVAL 82 DAY, CURDATE() - INTERVAL 81 DAY + INTERVAL 540 MINUTE, CURDATE() - INTERVAL 81 DAY + INTERVAL 540 MINUTE + INTERVAL 8 HOUR, CURDATE() - INTERVAL 81 DAY + INTERVAL 540 MINUTE + INTERVAL 8 HOUR, NULL, 105.0, NULL, NULL, NULL, 0, 3, 'Annulée', NULL, NULL, NULL, CURDATE() - INTERVAL 82 DAY + INTERVAL 1182 MINUTE),
(77, 5, 10, CURDATE() - INTERVAL 13 DAY, CURDATE() - INTERVAL 10 DAY + INTERVAL 840 MINUTE, CURDATE() - INTERVAL 10 DAY + INTERVAL 840 MINUTE + INTERVAL 6 HOUR, CURDATE() - INTERVAL 10 DAY + INTERVAL 840 MINUTE + INTERVAL 6 HOUR, NULL, 84.0, CURDATE() - INTERVAL 13 DAY + INTERVAL 647 MINUTE, 'TQ-136D3B97', 'TUNIS20', 20, 3, 'Confirmée', NULL, '429ab7bca1aafb77b4460ecec9524998', CURDATE() - INTERVAL 10 DAY + INTERVAL 850 MINUTE, CURDATE() - INTERVAL 13 DAY + INTERVAL 644 MINUTE),
(78, 20, 8, CURDATE() - INTERVAL 111 DAY, CURDATE() - INTERVAL 100 DAY + INTERVAL 480 MINUTE, CURDATE() - INTERVAL 100 DAY + INTERVAL 480 MINUTE + INTERVAL 4 HOUR, CURDATE() - INTERVAL 100 DAY + INTERVAL 480 MINUTE + INTERVAL 4 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 1, 'Confirmée', NULL, 'bebd2fa5880587061ce6936714122a40', CURDATE() - INTERVAL 100 DAY + INTERVAL 490 MINUTE, CURDATE() - INTERVAL 111 DAY + INTERVAL 757 MINUTE),
(79, 17, 12, CURDATE() - INTERVAL 18 DAY, CURDATE() - INTERVAL 17 DAY + INTERVAL 1260 MINUTE, CURDATE() - INTERVAL 17 DAY + INTERVAL 1260 MINUTE + INTERVAL 2 HOUR, CURDATE() - INTERVAL 17 DAY + INTERVAL 1260 MINUTE + INTERVAL 2 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 1, 'Confirmée', NULL, '0fca51d12afc8e00aa1da5204642bbdb', CURDATE() - INTERVAL 17 DAY + INTERVAL 1270 MINUTE, CURDATE() - INTERVAL 18 DAY + INTERVAL 835 MINUTE),
(80, 20, 6, CURDATE() - INTERVAL 74 DAY, CURDATE() - INTERVAL 63 DAY + INTERVAL 540 MINUTE, CURDATE() - INTERVAL 63 DAY + INTERVAL 540 MINUTE + INTERVAL 6 HOUR, CURDATE() - INTERVAL 63 DAY + INTERVAL 540 MINUTE + INTERVAL 6 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'Annulée', NULL, NULL, NULL, CURDATE() - INTERVAL 74 DAY + INTERVAL 1241 MINUTE),
(81, 21, 12, CURDATE() - INTERVAL 35 DAY, CURDATE() - INTERVAL 20 DAY + INTERVAL 840 MINUTE, CURDATE() - INTERVAL 20 DAY + INTERVAL 840 MINUTE + INTERVAL 6 HOUR, CURDATE() - INTERVAL 20 DAY + INTERVAL 840 MINUTE + INTERVAL 6 HOUR, NULL, 0.0, NULL, NULL, NULL, 0, 3, 'Confirmée', NULL, '0f3b47c20431658b4550b7ef6bce6a03', CURDATE() - INTERVAL 20 DAY + INTERVAL 850 MINUTE, CURDATE() - INTERVAL 35 DAY + INTERVAL 616 MINUTE),
(82, 2, 4, CURDATE() - INTERVAL 98 DAY, CURDATE() - INTERVAL 85 DAY + INTERVAL 900 MINUTE, CURDATE() - INTERVAL 85 DAY + INTERVAL 900 MINUTE + INTERVAL 6 HOUR, CURDATE() - INTERVAL 85 DAY + INTERVAL 900 MINUTE + INTERVAL 6 HOUR, NULL, 540.0, CURDATE() - INTERVAL 98 DAY + INTERVAL 885 MINUTE, 'TQ-70808D77', NULL, 0, 3, 'Confirmée', NULL, 'b6ad89f65f84992a0f75ae616b1e5d49', CURDATE() - INTERVAL 85 DAY + INTERVAL 910 MINUTE, CURDATE() - INTERVAL 98 DAY + INTERVAL 882 MINUTE),
(83, 2, 4, CURDATE() - INTERVAL 103 DAY, CURDATE() - INTERVAL 102 DAY + INTERVAL 540 MINUTE, CURDATE() - INTERVAL 102 DAY + INTERVAL 540 MINUTE + INTERVAL 6 HOUR, CURDATE() - INTERVAL 102 DAY + INTERVAL 540 MINUTE + INTERVAL 6 HOUR, NULL, 360.0, CURDATE() - INTERVAL 103 DAY + INTERVAL 946 MINUTE, 'TQ-C2DACA17', NULL, 0, 2, 'Confirmée', NULL, '60147d301a233f4d05743bf2b6728508', CURDATE() - INTERVAL 102 DAY + INTERVAL 550 MINUTE, CURDATE() - INTERVAL 103 DAY + INTERVAL 943 MINUTE),
(84, 3, 4, CURDATE() - INTERVAL 29 DAY, CURDATE() - INTERVAL 12 DAY + INTERVAL 480 MINUTE, CURDATE() - INTERVAL 12 DAY + INTERVAL 480 MINUTE + INTERVAL 8 HOUR, CURDATE() - INTERVAL 12 DAY + INTERVAL 480 MINUTE + INTERVAL 8 HOUR, NULL, 180.0, NULL, NULL, NULL, 0, 2, 'Annulée', NULL, NULL, NULL, CURDATE() - INTERVAL 29 DAY + INTERVAL 1142 MINUTE),
(85, 22, 5, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 5 DAY + INTERVAL 600 MINUTE, CURDATE() + INTERVAL 5 DAY + INTERVAL 600 MINUTE + INTERVAL 2 HOUR, NOW() + INTERVAL 3 DAY, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'En attente', NULL, NULL, NULL, CURDATE() - INTERVAL 1 DAY + INTERVAL 1109 MINUTE),
(86, 16, 8, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 3 DAY + INTERVAL 1200 MINUTE, CURDATE() + INTERVAL 3 DAY + INTERVAL 1200 MINUTE + INTERVAL 2 HOUR, NOW() + INTERVAL 3 DAY, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'En attente', NULL, NULL, NULL, CURDATE() - INTERVAL 1 DAY + INTERVAL 978 MINUTE),
(87, 23, 12, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 8 DAY + INTERVAL 660 MINUTE, CURDATE() + INTERVAL 8 DAY + INTERVAL 660 MINUTE + INTERVAL 2 HOUR, NOW() + INTERVAL 3 DAY, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'En attente', NULL, NULL, NULL, CURDATE() - INTERVAL 1 DAY + INTERVAL 981 MINUTE),
(88, 24, 14, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 23 DAY + INTERVAL 540 MINUTE, CURDATE() + INTERVAL 23 DAY + INTERVAL 540 MINUTE + INTERVAL 2 HOUR, NOW() + INTERVAL 3 DAY, NULL, 0.0, NULL, NULL, NULL, 0, 2, 'En attente', NULL, NULL, NULL, CURDATE() - INTERVAL 1 DAY + INTERVAL 1166 MINUTE),
(89, 56, 3, CURDATE() - INTERVAL 50 DAY, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE + INTERVAL 30 HOUR, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE + INTERVAL 30 HOUR, NULL, 60, CURDATE() - INTERVAL 50 DAY + INTERVAL 894 MINUTE, 'TQ-4078C763', NULL, 0, 1, 'Confirmée', 1, '211caeae0ffac7cb2c8a2788fbf742b6', CURDATE() - INTERVAL 35 DAY + INTERVAL 1030 MINUTE, CURDATE() - INTERVAL 50 DAY + INTERVAL 891 MINUTE),
(90, 56, 5, CURDATE() - INTERVAL 48 DAY, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE + INTERVAL 30 HOUR, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE + INTERVAL 30 HOUR, NULL, 60, CURDATE() - INTERVAL 48 DAY + INTERVAL 836 MINUTE, 'TQ-D3D48C3B', NULL, 0, 1, 'Confirmée', 2, 'b9e28c9e3ef5404bf7bac806081598a8', CURDATE() - INTERVAL 35 DAY + INTERVAL 1030 MINUTE, CURDATE() - INTERVAL 48 DAY + INTERVAL 833 MINUTE),
(91, 56, 6, CURDATE() - INTERVAL 47 DAY, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE + INTERVAL 30 HOUR, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE + INTERVAL 30 HOUR, NULL, 60, CURDATE() - INTERVAL 47 DAY + INTERVAL 762 MINUTE, 'SP-B1ECB19D', NULL, 0, 1, 'Confirmée', 3, 'd8b7c46b26a22eccdf03eeddf52ecf40', CURDATE() - INTERVAL 35 DAY + INTERVAL 1030 MINUTE, CURDATE() - INTERVAL 47 DAY + INTERVAL 759 MINUTE),
(92, 56, 8, CURDATE() - INTERVAL 46 DAY, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE + INTERVAL 30 HOUR, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE + INTERVAL 30 HOUR, NULL, 60, CURDATE() - INTERVAL 46 DAY + INTERVAL 717 MINUTE, 'TQ-203F26E1', NULL, 0, 1, 'Confirmée', 4, '6af1d4d14aa605882ac89cd1997cd896', CURDATE() - INTERVAL 35 DAY + INTERVAL 1030 MINUTE, CURDATE() - INTERVAL 46 DAY + INTERVAL 714 MINUTE),
(93, 56, 9, CURDATE() - INTERVAL 44 DAY, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE + INTERVAL 30 HOUR, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE + INTERVAL 30 HOUR, NULL, 60, CURDATE() - INTERVAL 44 DAY + INTERVAL 959 MINUTE, 'TQ-1A02DA18', NULL, 0, 1, 'Confirmée', 5, '7e966ece6615d3142f505f7965463e36', CURDATE() - INTERVAL 35 DAY + INTERVAL 1030 MINUTE, CURDATE() - INTERVAL 44 DAY + INTERVAL 958 MINUTE),
(94, 56, 12, CURDATE() - INTERVAL 41 DAY, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE + INTERVAL 30 HOUR, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE + INTERVAL 30 HOUR, NULL, 60, CURDATE() - INTERVAL 41 DAY + INTERVAL 1151 MINUTE, 'SP-15E97A49', NULL, 0, 1, 'Confirmée', 6, '8a647c1ac49726e45dac31b3629fb0f2', CURDATE() - INTERVAL 35 DAY + INTERVAL 1030 MINUTE, CURDATE() - INTERVAL 41 DAY + INTERVAL 1148 MINUTE),
(95, 56, 13, CURDATE() - INTERVAL 40 DAY, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE + INTERVAL 30 HOUR, CURDATE() - INTERVAL 35 DAY + INTERVAL 1020 MINUTE + INTERVAL 30 HOUR, NULL, 60, CURDATE() - INTERVAL 40 DAY + INTERVAL 1257 MINUTE, 'TQ-79130B64', NULL, 0, 1, 'Confirmée', 7, '915abef7ab5392e335ce1113d4db2b5b', CURDATE() - INTERVAL 35 DAY + INTERVAL 1030 MINUTE, CURDATE() - INTERVAL 40 DAY + INTERVAL 1254 MINUTE),
(96, 53, 3, CURDATE() - INTERVAL 8 DAY, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE + INTERVAL 3 HOUR, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE + INTERVAL 3 HOUR, NULL, 80, CURDATE() - INTERVAL 8 DAY + INTERVAL 548 MINUTE, 'TQ-677172A3', NULL, 0, 1, 'Confirmée', 12, '1659a2e50add127454b4667a20f1fa22', NULL, CURDATE() - INTERVAL 8 DAY + INTERVAL 545 MINUTE),
(97, 53, 5, CURDATE() - INTERVAL 12 DAY, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE + INTERVAL 3 HOUR, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE + INTERVAL 3 HOUR, NULL, 35, CURDATE() - INTERVAL 12 DAY + INTERVAL 1174 MINUTE, 'TQ-4891E5DC', NULL, 0, 1, 'Confirmée', 13, '9328776e7f1ccacc27ad909f03fdd9e4', NULL, CURDATE() - INTERVAL 12 DAY + INTERVAL 1171 MINUTE),
(98, 53, 8, CURDATE() - INTERVAL 11 DAY, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE + INTERVAL 3 HOUR, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE + INTERVAL 3 HOUR, NULL, 35, NULL, NULL, NULL, 0, 1, 'Confirmée', 14, 'ed7361c5c8a4b57bc9fa65c00537e8b3', NULL, CURDATE() - INTERVAL 11 DAY + INTERVAL 731 MINUTE),
(99, 53, 11, CURDATE() - INTERVAL 9 DAY, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE + INTERVAL 3 HOUR, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE + INTERVAL 3 HOUR, NULL, 35, CURDATE() - INTERVAL 9 DAY + INTERVAL 765 MINUTE, 'TQ-C1FFB013', NULL, 0, 1, 'Confirmée', 15, 'ce94e1af408461c58790dd2cfb8a5f1b', NULL, CURDATE() - INTERVAL 9 DAY + INTERVAL 762 MINUTE),
(100, 53, 12, CURDATE() - INTERVAL 7 DAY, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE + INTERVAL 3 HOUR, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE + INTERVAL 3 HOUR, NULL, 80, CURDATE() - INTERVAL 7 DAY + INTERVAL 892 MINUTE, 'TQ-B589F6AE', NULL, 0, 1, 'Confirmée', 16, 'c38bcacf836ed5a148fd28cbc938e019', NULL, CURDATE() - INTERVAL 7 DAY + INTERVAL 889 MINUTE),
(101, 53, 13, CURDATE() - INTERVAL 5 DAY, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE + INTERVAL 3 HOUR, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE + INTERVAL 3 HOUR, NULL, 35, NULL, NULL, NULL, 0, 1, 'Confirmée', 17, '3ccaccfab54d946a2d207dc684477391', NULL, CURDATE() - INTERVAL 5 DAY + INTERVAL 1091 MINUTE),
(102, 53, 14, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE + INTERVAL 3 HOUR, CURDATE() + INTERVAL 15 DAY + INTERVAL 1200 MINUTE + INTERVAL 3 HOUR, NULL, 35, CURDATE() - INTERVAL 2 DAY + INTERVAL 566 MINUTE, 'TQ-2B023A60', NULL, 0, 1, 'Confirmée', 18, 'e4e81e11e3f79aa766907508db2823cc', NULL, CURDATE() - INTERVAL 2 DAY + INTERVAL 563 MINUTE),
(103, 55, 5, CURDATE() - INTERVAL 15 DAY, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE + INTERVAL 3 HOUR, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE + INTERVAL 3 HOUR, NULL, 25, CURDATE() - INTERVAL 15 DAY + INTERVAL 755 MINUTE, 'TQ-C6B8068D', NULL, 0, 1, 'Confirmée', 25, 'c5d44036c002e162aaef6076bc3346ee', NULL, CURDATE() - INTERVAL 15 DAY + INTERVAL 752 MINUTE),
(104, 55, 6, CURDATE() - INTERVAL 14 DAY, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE + INTERVAL 3 HOUR, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE + INTERVAL 3 HOUR, NULL, 25, CURDATE() - INTERVAL 14 DAY + INTERVAL 941 MINUTE, 'TQ-43FC2770', NULL, 0, 1, 'Confirmée', 26, 'c7173601e1c771d814e0f33545a3c020', NULL, CURDATE() - INTERVAL 14 DAY + INTERVAL 938 MINUTE),
(105, 55, 9, CURDATE() - INTERVAL 13 DAY, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE + INTERVAL 3 HOUR, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE + INTERVAL 3 HOUR, NULL, 25, CURDATE() - INTERVAL 13 DAY + INTERVAL 1295 MINUTE, 'TQ-E636D32B', NULL, 0, 1, 'Confirmée', 27, '32732b89994fa6022136ced620104d15', NULL, CURDATE() - INTERVAL 13 DAY + INTERVAL 1292 MINUTE),
(106, 55, 12, CURDATE() - INTERVAL 10 DAY, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE + INTERVAL 3 HOUR, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE + INTERVAL 3 HOUR, NULL, 25, CURDATE() - INTERVAL 10 DAY + INTERVAL 553 MINUTE, 'TQ-E5FA870D', NULL, 0, 1, 'Confirmée', 28, '0a7ba07a2531adab23e5617d266908d3', NULL, CURDATE() - INTERVAL 10 DAY + INTERVAL 550 MINUTE),
(107, 55, 14, CURDATE() - INTERVAL 7 DAY, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE + INTERVAL 3 HOUR, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE + INTERVAL 3 HOUR, NULL, 25, CURDATE() - INTERVAL 7 DAY + INTERVAL 1198 MINUTE, 'TQ-68422C92', NULL, 0, 1, 'Confirmée', 29, '2202b243f8e5389cd5e3eaa60c736ba8', NULL, CURDATE() - INTERVAL 7 DAY + INTERVAL 1195 MINUTE),
(108, 55, 15, CURDATE() - INTERVAL 4 DAY, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE + INTERVAL 3 HOUR, CURDATE() + INTERVAL 6 DAY + INTERVAL 540 MINUTE + INTERVAL 3 HOUR, NULL, 25, CURDATE() - INTERVAL 4 DAY + INTERVAL 909 MINUTE, 'TQ-1C827129', NULL, 0, 1, 'Confirmée', 30, '084bb54b8bb53759c0767cb7f8013cb7', NULL, CURDATE() - INTERVAL 4 DAY + INTERVAL 906 MINUTE),
(109, 51, 3, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 10 DAY + INTERVAL 1200 MINUTE, CURDATE() + INTERVAL 10 DAY + INTERVAL 1200 MINUTE + INTERVAL 4 HOUR, CURDATE() + INTERVAL 10 DAY + INTERVAL 1200 MINUTE + INTERVAL 4 HOUR, NULL, 50, NULL, NULL, NULL, 0, 1, 'Confirmée', 33, '127f6c31d175a632f8ee42ea368b23ff', NULL, CURDATE() - INTERVAL 1 DAY + INTERVAL 815 MINUTE),
(110, 51, 4, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 10 DAY + INTERVAL 1200 MINUTE, CURDATE() + INTERVAL 10 DAY + INTERVAL 1200 MINUTE + INTERVAL 4 HOUR, CURDATE() + INTERVAL 10 DAY + INTERVAL 1200 MINUTE + INTERVAL 4 HOUR, NULL, 50, CURDATE() - INTERVAL 1 DAY + INTERVAL 644 MINUTE, 'TQ-B4CA1B57', NULL, 0, 1, 'Confirmée', 34, '0e2e619e469a62c050bf72fbf666f69e', NULL, CURDATE() - INTERVAL 1 DAY + INTERVAL 641 MINUTE);


-- Avis, signalements et modération
INSERT INTO reviews (review_id, user_id, experience_id, rating, commentaire, status, flagged, flag_reason, created_at) VALUES
(1, 3, 62, 5, 'Ambiance magique dans la palmeraie, je reviendrai.', 'visible', 0, NULL, CURDATE() - INTERVAL 30 DAY + INTERVAL 1080 MINUTE),
(2, 3, 13, 4, 'Très bel accueil et chambre calme.', 'visible', 0, NULL, CURDATE() - INTERVAL 28 DAY + INTERVAL 1080 MINUTE),
(3, 3, 14, 5, 'Cuisine tunisienne raffinée, service attentif.', 'visible', 0, NULL, CURDATE() - INTERVAL 60 DAY + INTERVAL 1080 MINUTE),
(4, 4, 51, 5, 'Montée superbe, guide très compétent.', 'visible', 0, NULL, CURDATE() - INTERVAL 40 DAY + INTERVAL 1080 MINUTE),
(5, 5, 21, 5, 'Coucher de soleil inoubliable sur les dunes.', 'visible', 0, NULL, CURDATE() - INTERVAL 55 DAY + INTERVAL 1080 MINUTE),
(6, 5, 62, 4, 'Belle programmation, un peu d’attente à l’entrée.', 'visible', 0, NULL, CURDATE() - INTERVAL 31 DAY + INTERVAL 1080 MINUTE),
(7, 6, 62, 5, 'Des lumières parfaites pour la photo.', 'visible', 0, NULL, CURDATE() - INTERVAL 32 DAY + INTERVAL 1080 MINUTE),
(8, 6, 44, 4, 'La vue sur la baie vaut le détour.', 'visible', 0, NULL, CURDATE() - INTERVAL 47 DAY + INTERVAL 1080 MINUTE),
(9, 7, 41, 5, 'Une cheffe passionnée, on apprend beaucoup.', 'visible', 0, NULL, CURDATE() - INTERVAL 36 DAY + INTERVAL 1080 MINUTE),
(10, 8, 21, 4, 'Très bonne journée, prévoir de l’eau.', 'visible', 0, NULL, CURDATE() - INTERVAL 50 DAY + INTERVAL 1080 MINUTE),
(11, 8, 14, 4, 'Belle adresse dans la médina.', 'visible', 0, NULL, CURDATE() - INTERVAL 22 DAY + INTERVAL 1080 MINUTE),
(12, 9, 62, 3, 'Bon festival mais parking difficile.', 'visible', 0, NULL, CURDATE() - INTERVAL 29 DAY + INTERVAL 1080 MINUTE),
(13, 9, 11, 5, 'Petit-déjeuner sur la terrasse avec vue sur la mer.', 'visible', 0, NULL, CURDATE() - INTERVAL 44 DAY + INTERVAL 1080 MINUTE),
(14, 10, 54, 4, 'Poisson très frais, terrasse agréable.', 'visible', 0, NULL, CURDATE() - INTERVAL 26 DAY + INTERVAL 1080 MINUTE),
(15, 11, 13, 5, 'Séjour parfait face à la mer.', 'visible', 0, NULL, CURDATE() - INTERVAL 18 DAY + INTERVAL 1080 MINUTE),
(16, 12, 13, 3, 'Bel hôtel, mais le wifi est lent.', 'visible', 0, NULL, CURDATE() - INTERVAL 15 DAY + INTERVAL 1080 MINUTE),
(17, 12, 14, 5, 'Le meilleur couscous de mon voyage.', 'visible', 0, NULL, CURDATE() - INTERVAL 14 DAY + INTERVAL 1080 MINUTE),
(18, 12, 41, 4, 'Atelier convivial, bonnes explications.', 'visible', 0, NULL, CURDATE() - INTERVAL 12 DAY + INTERVAL 1080 MINUTE),
(19, 13, 62, 4, 'Très bonne organisation.', 'visible', 0, NULL, CURDATE() - INTERVAL 27 DAY + INTERVAL 1080 MINUTE),
(20, 14, 11, 4, 'Quartier superbe et hôte sympathique.', 'visible', 0, NULL, CURDATE() - INTERVAL 9 DAY + INTERVAL 1080 MINUTE),
(21, 15, 81, 5, 'Balade au coucher du soleil, cheval très calme.', 'visible', 0, NULL, CURDATE() - INTERVAL 6 DAY + INTERVAL 1080 MINUTE),
(22, 10, 23, 1, 'Appelez-moi pour des chambres moins chères ailleurs.', 'hidden', 0, NULL, CURDATE() - INTERVAL 11 DAY + INTERVAL 1080 MINUTE),
(23, 13, 33, 2, 'Service trop long, c’est une arnaque.', 'visible', 1, 'Mot interdit : arnaque', CURDATE() - INTERVAL 10 DAY + INTERVAL 1080 MINUTE),
(24, 14, 43, 2, 'Je n’y suis jamais allé mais ça a l’air cher.', 'visible', 0, NULL, CURDATE() - INTERVAL 7 DAY + INTERVAL 1080 MINUTE);

INSERT INTO review_reports (review_id, user_id, reason, category, status, created_at) VALUES
(22, 3, 'Publicité pour un autre hôtel.', 'spam', 'accepted', CURDATE() - INTERVAL 9 DAY + INTERVAL 540 MINUTE),
(23, 8, 'Propos exagérés sur l’établissement.', 'offensive', 'pending', CURDATE() - INTERVAL 4 DAY + INTERVAL 900 MINUTE),
(24, 3, 'La personne dit ne pas y être allée.', 'fake', 'pending', CURDATE() - INTERVAL 2 DAY + INTERVAL 660 MINUTE),
(12, 6, 'Hors sujet : il parle du parking.', 'off_topic', 'rejected', CURDATE() - INTERVAL 20 DAY + INTERVAL 960 MINUTE),
(16, 9, 'Avis trop court pour être utile.', 'other', 'pending', CURDATE() - INTERVAL 1 DAY + INTERVAL 600 MINUTE);


-- Défis, preuves et récompenses
INSERT INTO challenges (id, titre, description, date_debut, date_fin, points, statut, created_at) VALUES
(4, 'Goûter trois plats régionaux', 'Partagez vos trois plats préférés du voyage.', CURDATE() - INTERVAL 25 DAY, CURDATE() + INTERVAL 30 DAY, 120, 'Actif', CURDATE() - INTERVAL 26 DAY + INTERVAL 600 MINUTE),
(5, 'Randonner en Kroumirie', 'Marchez au moins 5 km dans la forêt d’Aïn Draham.', CURDATE() - INTERVAL 40 DAY, CURDATE() + INTERVAL 12 DAY, 200, 'Actif', CURDATE() - INTERVAL 41 DAY + INTERVAL 600 MINUTE),
(6, 'Été des plages propres', 'Ramassez les déchets sur une plage et montrez le résultat.', CURDATE() - INTERVAL 150 DAY, CURDATE() - INTERVAL 95 DAY, 250, 'Actif', CURDATE() - INTERVAL 152 DAY + INTERVAL 600 MINUTE),
(7, 'Rencontrer un artisan', 'Visitez un atelier et racontez son métier.', CURDATE() - INTERVAL 90 DAY, CURDATE() - INTERVAL 20 DAY, 100, 'Actif', CURDATE() - INTERVAL 91 DAY + INTERVAL 600 MINUTE);

INSERT INTO rewards (id, nom, description, points_requis, type) VALUES
(4, 'Bon de 30 TND', 'À utiliser sur une réservation.', 300, 'Réduction'),
(5, 'Badge Écocitoyen', 'Pour les voyageurs qui protègent la nature.', 100, 'Badge');

INSERT INTO challenge_participations (challenge_id, user_id, statut, preuve, photo, points, commentaire, created_at, updated_at) VALUES
(6, 3, 'Validé', 'Deux heures de ramassage sur la plage de Sidi Mahres avec ma sœur.', 'public/images/photos/plage.jpg', 250, NULL, CURDATE() - INTERVAL 143 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 140 DAY + INTERVAL 1020 MINUTE),
(7, 3, 'Validé', 'Rencontre avec un potier de Guellala, il travaille depuis 40 ans.', 'public/images/photos/poterie.jpg', 100, NULL, CURDATE() - INTERVAL 61 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 60 DAY + INTERVAL 1020 MINUTE),
(1, 3, 'En attente', 'Visite des souks et de la mosquée Zitouna.', 'public/images/photos/medina.jpg', 0, NULL, CURDATE() - INTERVAL 3 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 2 DAY + INTERVAL 1020 MINUTE),
(4, 3, 'Refusé', 'J’ai goûté un couscous.', 'public/images/photos/couscous.jpg', 0, 'Il manque deux plats, renvoyez votre preuve.', CURDATE() - INTERVAL 10 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 9 DAY + INTERVAL 1020 MINUTE),
(5, 3, 'En cours', NULL, NULL, 0, NULL, CURDATE() - INTERVAL 6 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 5 DAY + INTERVAL 1020 MINUTE),
(6, 4, 'Validé', 'Plage de Bizerte nettoyée avec un groupe.', 'public/images/photos/plage.jpg', 250, NULL, CURDATE() - INTERVAL 133 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 130 DAY + INTERVAL 1020 MINUTE),
(5, 4, 'Validé', '12 km entre Aïn Draham et Beni M’Tir.', 'public/images/photos/foret.jpg', 200, NULL, CURDATE() - INTERVAL 21 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 20 DAY + INTERVAL 1020 MINUTE),
(4, 5, 'Validé', 'Brik, couscous au poisson et mloukhia.', 'public/images/photos/epices.jpg', 120, NULL, CURDATE() - INTERVAL 13 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 12 DAY + INTERVAL 1020 MINUTE),
(7, 5, 'Validé', 'Atelier de tissage à Kairouan.', 'public/images/photos/poterie.jpg', 100, NULL, CURDATE() - INTERVAL 56 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 55 DAY + INTERVAL 1020 MINUTE),
(1, 6, 'En attente', 'Série de photos au lever du jour.', 'public/images/photos/medina.jpg', 0, NULL, CURDATE() - INTERVAL 2 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 1 DAY + INTERVAL 1020 MINUTE),
(5, 6, 'Validé', 'Sentier des crêtes sous la pluie.', 'public/images/photos/trek.jpg', 200, NULL, CURDATE() - INTERVAL 19 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 18 DAY + INTERVAL 1020 MINUTE),
(1, 7, 'En cours', NULL, NULL, 0, NULL, CURDATE() - INTERVAL 4 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 3 DAY + INTERVAL 1020 MINUTE),
(4, 8, 'En attente', 'Lablabi, ojja et bambalouni.', 'public/images/photos/legumes.jpg', 0, NULL, CURDATE() - INTERVAL 4 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 3 DAY + INTERVAL 1020 MINUTE),
(6, 9, 'Validé', 'Plage de La Marsa.', 'public/images/photos/plage.jpg', 250, NULL, CURDATE() - INTERVAL 128 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 125 DAY + INTERVAL 1020 MINUTE),
(7, 9, 'Refusé', 'Visite rapide.', NULL, 0, 'Racontez le métier de l’artisan.', CURDATE() - INTERVAL 51 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 50 DAY + INTERVAL 1020 MINUTE),
(4, 11, 'En cours', NULL, NULL, 0, NULL, CURDATE() - INTERVAL 5 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 4 DAY + INTERVAL 1020 MINUTE),
(5, 12, 'En attente', 'Randonnée de 7 km avec un guide local.', 'public/images/photos/nature.jpg', 0, NULL, CURDATE() - INTERVAL 2 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 1 DAY + INTERVAL 1020 MINUTE),
(1, 12, 'Validé', 'La médina, la Kasbah et Dar Ben Abdallah.', 'public/images/photos/musee.jpg', 150, NULL, CURDATE() - INTERVAL 4 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 3 DAY + INTERVAL 1020 MINUTE),
(4, 13, 'Validé', 'Trois plats du Sud à Tataouine.', 'public/images/photos/couscous.jpg', 120, NULL, CURDATE() - INTERVAL 9 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 8 DAY + INTERVAL 1020 MINUTE),
(1, 14, 'En cours', NULL, NULL, 0, NULL, CURDATE() - INTERVAL 3 DAY + INTERVAL 600 MINUTE, CURDATE() - INTERVAL 2 DAY + INTERVAL 1020 MINUTE);

INSERT INTO reward_claims (reward_id, user_id, points, code, statut, created_at) VALUES
(3, 3, 80, 'TQ-87A1D5AD', 'Remis', CURDATE() - INTERVAL 110 DAY + INTERVAL 720 MINUTE),
(1, 3, 150, 'TQ-0B57048E', 'À retirer', CURDATE() - INTERVAL 6 DAY + INTERVAL 720 MINUTE),
(4, 4, 300, 'TQ-FC48738D', 'À retirer', CURDATE() - INTERVAL 4 DAY + INTERVAL 900 MINUTE),
(5, 5, 100, 'TQ-444A157D', 'Remis', CURDATE() - INTERVAL 30 DAY + INTERVAL 540 MINUTE),
(3, 9, 80, 'TQ-52ED8748', 'Remis', CURDATE() - INTERVAL 100 DAY + INTERVAL 600 MINUTE),
(1, 6, 150, 'TQ-D31D3092', 'À retirer', CURDATE() - INTERVAL 2 DAY + INTERVAL 1080 MINUTE);


-- Messages de contact et historique
INSERT INTO contact_messages (user_id, name, email, subject, message, created_at) VALUES
(3, 'Leila Ben Amor', 'user@tuniquest.tn', 'Modifier ma réservation', 'Bonjour, puis-je décaler mon arrivée à Gammarth d’un jour ?', CURDATE() - INTERVAL 3 DAY + INTERVAL 600 MINUTE),
(NULL, 'Lucas Martin', 'lucas.martin@example.com', 'Groupe de 15 personnes', 'Bonjour, organisez-vous des circuits dans le Sud pour un groupe ?', CURDATE() - INTERVAL 12 DAY + INTERVAL 960 MINUTE),
(12, 'Claire Dubois', 'claire.dubois@example.tn', 'Facture', 'Bonjour, pouvez-vous m’envoyer la facture de mon séjour ?', CURDATE() - INTERVAL 20 DAY + INTERVAL 540 MINUTE);

INSERT INTO user_history (user_id, action, details, created_at) VALUES
(3, 'REGISTER', 'Création du compte', CURDATE() - INTERVAL 165 DAY + INTERVAL 840 MINUTE),
(3, 'PAYMENT', 'Paiement de 285.00 TND accepté (réf TQ-DEMO0002) pour la réservation #2', CURDATE() - INTERVAL 120 DAY + INTERVAL 900 MINUTE),
(1, 'RESERVATION_REJECT', 'Réservation #5 refusée', CURDATE() - INTERVAL 44 DAY + INTERVAL 600 MINUTE),
(3, 'RESERVATION_REFUSED', 'Votre réservation #5 a été refusée', CURDATE() - INTERVAL 44 DAY + INTERVAL 600 MINUTE),
(3, 'UPDATE_PROFILE', 'Mise à jour profil et identité professionnelle', CURDATE() - INTERVAL 40 DAY + INTERVAL 1080 MINUTE),
(1, 'RESTAURANT_UPDATE', 'Restaurant #4 modifié', CURDATE() - INTERVAL 12 DAY + INTERVAL 900 MINUTE),
(1, 'PROMO_SAVE', 'Code promo DESERT15 enregistré', CURDATE() - INTERVAL 10 DAY + INTERVAL 660 MINUTE),
(17, 'LOGIN', 'Connexion réussie', CURDATE() - INTERVAL 5 DAY + INTERVAL 600 MINUTE),
(3, 'PAYMENT', 'Paiement de 288.00 TND accepté (réf TQ-DEMO0008) pour la réservation #8', CURDATE() - INTERVAL 4 DAY + INTERVAL 720 MINUTE),
(1, 'LOGIN', 'Connexion réussie', CURDATE() - INTERVAL 3 DAY + INTERVAL 480 MINUTE),
(1, 'RESERVATION_APPROVE', 'Réservation #1 acceptée', CURDATE() - INTERVAL 3 DAY + INTERVAL 540 MINUTE),
(2, 'LOGIN', 'Connexion réussie', CURDATE() - INTERVAL 2 DAY + INTERVAL 600 MINUTE),
(3, 'LOGIN', 'Connexion réussie', CURDATE() - INTERVAL 2 DAY + INTERVAL 1140 MINUTE),
(1, 'LOGIN', 'Connexion réussie', CURDATE() - INTERVAL 1 DAY + INTERVAL 540 MINUTE);

UPDATE reservations SET payment_ref = 'TQ-DEMO0002' WHERE id = 2;
UPDATE reservations SET payment_ref = 'TQ-DEMO0008' WHERE id = 8;
