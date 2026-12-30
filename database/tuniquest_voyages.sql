-- TuniQuest Voyages : base de la version « Itinéraires et Préférences ».
-- Le site importe ce fichier tout seul au premier lancement. Pour repartir de zéro : importez-le dans phpMyAdmin.
SET NAMES utf8mb4;
DROP DATABASE IF EXISTS tuniquest_voyages;
CREATE DATABASE tuniquest_voyages CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE tuniquest_voyages;

-- ===== Comptes et contact =====
CREATE TABLE `users` (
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
    `company` VARCHAR(100) DEFAULT NULL,
    `bio` TEXT DEFAULT NULL,
    `reset_token` VARCHAR(100) DEFAULT NULL,
    `reset_expires_at` DATETIME DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `user_history` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `action` VARCHAR(100) NOT NULL,
    `details` TEXT NOT NULL,
    `ip_address` VARCHAR(45) DEFAULT '127.0.0.1',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_login (email, ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `contact_messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL,
    `name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===== Voyages =====
CREATE TABLE preference (
  id INT AUTO_INCREMENT PRIMARY KEY,
  label VARCHAR(150) NOT NULL,
  default_budget DECIMAL(10,2) NOT NULL DEFAULT 0,
  interests TEXT NOT NULL,
  language VARCHAR(10) NOT NULL DEFAULT 'fr'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE trip (
  id INT AUTO_INCREMENT PRIMARY KEY,
  preference_id INT NOT NULL,
  title VARCHAR(150) NOT NULL,
  duration INT NOT NULL,
  region VARCHAR(150) NOT NULL,
  stops TEXT NOT NULL,
  FOREIGN KEY (preference_id) REFERENCES preference(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE preference_favorite (
  user_id INT NOT NULL,
  preference_id INT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, preference_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (preference_id) REFERENCES preference(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE destination (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(150) NOT NULL,
  pays VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  prix_moyen DECIMAL(10,2) NOT NULL,
  image VARCHAR(255) NOT NULL DEFAULT '',
  UNIQUE KEY uq_destination (nom, pays)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE point_interet (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(150) NOT NULL,
  type VARCHAR(50) NOT NULL,
  description TEXT NOT NULL,
  adresse VARCHAR(255) NOT NULL DEFAULT '',
  prix_entree DECIMAL(10,2) NOT NULL DEFAULT 0,
  id_destination INT NOT NULL,
  FOREIGN KEY (id_destination) REFERENCES destination(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===== Contenu de départ =====
-- admin@tuniquest.tn : Admin@1234 ; les autres comptes : User@1234
INSERT INTO users (id, full_name, email, password_hash, role, company) VALUES
(1, 'Administrateur TuniQuest', 'admin@tuniquest.tn', '$2y$10$xXdU9.ugBaK2G6Zz4.evd.kRrWZR6hM6XxLhUOZu6yWKVqUBEtvee', 'admin', 'TuniQuest'),
(2, 'Voyageur Demo', 'user@tuniquest.tn', '$2y$10$18Q2z1TXmfsc6jojEIb6V.0HX5FGDlRa7zdDg9vdgRZJc/wtejRi.', 'user', 'TuniQuest'),
(3, 'Sami Demo', 'sami@tuniquest.tn', '$2y$10$rXdyO/yZgiE9R5PNcQ1YlODeEYqzG/HPGJfRt89Xa4vB/oKu7bKha', 'user', 'TuniQuest');

INSERT INTO preference (id, label, default_budget, interests, language) VALUES
(1, 'Culture & Détente', 500.00, 'Plages, Médina, Gastronomie', 'fr'),
(2, 'Aventure Sahara', 800.00, 'Désert, Oasis, Randonnée', 'fr'),
(3, 'City Break Tunis', 300.00, 'Musées, Carthage, Sidi Bou Saïd', 'en'),
(4, 'Famille & Plages', 700.00, 'Plages, Détente, Djerba', 'fr'),
(5, 'Saveurs & Artisanat', 450.00, 'Gastronomie, Poterie, Olive', 'fr'),
(6, 'Nature & Randonnée', 500.00, 'Forêt, Montagne, Randonnée', 'fr'),
(7, 'Faune & Oiseaux', 350.00, 'Ichkeul, Flamants roses, Lac', 'fr'),
(8, 'Mer & Pêche', 400.00, 'Kerkennah, Bateau, Poisson', 'fr'),
(9, 'Villages berbères', 550.00, 'Guermassa, Matmata, Randonnée', 'fr'),
(10, 'Festivals & Musique', 450.00, 'Concert, El Jem, Soirée', 'fr');

INSERT INTO trip (preference_id, title, duration, region, stops) VALUES
(1, 'Circuit Nord & Côtes', 3, 'Nord / Tunis', 'Jour 1 : Tunis & Médina\nJour 2 : Carthage & Sidi Bou Saïd\nJour 3 : Bizerte & Cap Blanc'),
(2, 'Évasion Désert & Oasis', 5, 'Sud / Tozeur', 'Jour 1 : Tozeur & Médina\nJour 2 : Oasis de Chebika\nJour 3 : Chott El Jérid\nJour 4 : Douz & Dunes\nJour 5 : Matmata'),
(4, 'Djerba en famille', 4, 'Djerba', 'Jour 1 : Houmt Souk et son marché\nJour 2 : Plage de Sidi Mahres\nJour 3 : Guellala, village des potiers\nJour 4 : Île aux Flamants roses'),
(4, 'Ribats et plages du Sahel', 3, 'Sousse / Monastir', 'Jour 1 : Médina et Ribat de Sousse\nJour 2 : Plage de Port El Kantaoui\nJour 3 : Ribat de Monastir'),
(5, 'Saveurs du Cap Bon', 2, 'Nabeul', 'Jour 1 : Atelier de poterie à Nabeul\nJour 2 : Cuisine du marché et huile d’olive à Hammamet'),
(6, 'Le nord vert à pied', 3, 'Tabarka / Aïn Draham', 'Jour 1 : Les Aiguilles de Tabarka\nJour 2 : Forêt de Kroumirie, Aïn Draham\nJour 3 : Dunes et sentiers de Bizerte'),
(3, 'Week-end à Tunis', 2, 'Grand Tunis', 'Jour 1 : Médina de Tunis et musée du Bardo\nJour 2 : Carthage et Sidi Bou Saïd'),
(7, 'Ichkeul, le lac aux flamants roses', 2, 'Bizerte', 'Jour 1 : Parc national de l’Ichkeul et ses oiseaux\nJour 2 : Vieux port de Bizerte'),
(8, 'Kerkennah avec les pêcheurs', 3, 'Sfax', 'Jour 1 : Traversée en bateau vers Kerkennah\nJour 2 : Pêche à la charfia\nJour 3 : Poisson grillé et baignade'),
(9, 'Villages berbères du Sud', 4, 'Tataouine', 'Jour 1 : Maisons troglodytes de Matmata\nJour 2 : Village perché de Guermassa\nJour 3 : Chenini et ses ksour\nJour 4 : Marché aux épices de Médenine'),
(10, 'El Jem, un soir de concert', 2, 'Mahdia', 'Jour 1 : Amphithéâtre et concert à El Jem\nJour 2 : Médina de Mahdia');

INSERT INTO destination (id, nom, pays, description, prix_moyen, image) VALUES
(1, 'Bizerte', 'Tunisie', 'Vieux port, corniche et plages au nord du pays.', 250.00, 'public/images/destinations/bizerte.jpg'),
(2, 'Djerba', 'Tunisie', 'Île aux plages de sable fin et aux villages blanchis à la chaux.', 450.00, 'public/images/destinations/djerba.jpg'),
(3, 'Sousse', 'Tunisie', 'Médina classée, ribat et longues plages du Sahel.', 350.00, 'public/images/destinations/sousse.jpg'),
(4, 'Tabarka', 'Tunisie', 'Côte de corail entre mer et montagnes.', 300.00, 'public/images/destinations/tabarka.jpg');

INSERT INTO point_interet (nom, type, description, adresse, prix_entree, id_destination) VALUES
('Vieux Port', 'Monument', 'Port historique de la ville.', 'Bizerte centre', 0.00, 1),
('Plage de Sidi Mahres', 'Plage', 'Grande plage de l’île.', 'Djerba', 0.00, 2),
('Ribat de Sousse', 'Monument', 'Forteresse dominant la médina.', 'Médina de Sousse', 8.00, 3),
('Les Aiguilles', 'Nature', 'Formations rocheuses au bord de la mer.', 'Tabarka', 0.00, 4);
