CREATE DATABASE IF NOT EXISTS events_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE events_db;

DROP TABLE IF EXISTS event_registration;
DROP TABLE IF EXISTS ticket_category;
DROP TABLE IF EXISTS event;
DROP TABLE IF EXISTS user;

CREATE TABLE user (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  mot_de_passe VARCHAR(255) NOT NULL,
  role ENUM('admin','organisateur','participant') NOT NULL DEFAULT 'participant'
) ENGINE=InnoDB;

CREATE TABLE event (
  id INT AUTO_INCREMENT PRIMARY KEY,
  titre VARCHAR(150) NOT NULL,
  description TEXT,
  date_debut DATETIME NOT NULL,
  date_fin DATETIME NOT NULL,
  lieu VARCHAR(150) NOT NULL,
  capacite_max INT NOT NULL,
  organisateur_id INT NOT NULL,
  FOREIGN KEY (organisateur_id) REFERENCES user(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Catégories de billets : First Release, Second Release, Last Release, VIP...
CREATE TABLE ticket_category (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  nom VARCHAR(100) NOT NULL,
  prix DECIMAL(8,2) NOT NULL DEFAULT 0,
  quantite INT NOT NULL,
  vente_debut DATETIME NOT NULL,
  vente_fin DATETIME NOT NULL,
  FOREIGN KEY (event_id) REFERENCES event(id) ON DELETE CASCADE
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
  FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE,
  FOREIGN KEY (event_id) REFERENCES event(id) ON DELETE CASCADE,
  FOREIGN KEY (ticket_category_id) REFERENCES ticket_category(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Mot de passe de tous les comptes de test : password
INSERT INTO user (nom, email, mot_de_passe, role) VALUES
('Admin',        'admin@test.com', '$2y$10$SWqqFPM0T.IKJ1nmjRCnDOvc0evYWgByy3KpIclvrHh0dWfTVnRCy', 'admin'),
('Organisateur', 'orga@test.com',  '$2y$10$SWqqFPM0T.IKJ1nmjRCnDOvc0evYWgByy3KpIclvrHh0dWfTVnRCy', 'organisateur'),
('Participant',  'user@test.com',  '$2y$10$SWqqFPM0T.IKJ1nmjRCnDOvc0evYWgByy3KpIclvrHh0dWfTVnRCy', 'participant');

INSERT INTO event (titre, description, date_debut, date_fin, lieu, capacite_max, organisateur_id) VALUES
('Festival de Jazz', 'Trois soirées de jazz en plein air.', NOW() + INTERVAL 10 DAY, NOW() + INTERVAL 10 DAY + INTERVAL 4 HOUR, 'Carthage', 10, 2),
('Salon du Livre',   'Rencontres avec les auteurs.',        NOW() + INTERVAL 20 DAY, NOW() + INTERVAL 20 DAY + INTERVAL 6 HOUR, 'Tunis', 100, 2);

INSERT INTO ticket_category (event_id, nom, prix, quantite, vente_debut, vente_fin) VALUES
(1, 'First Release',  50.00, 2, NOW() - INTERVAL 2 DAY, NOW() + INTERVAL 3 DAY),
(1, 'Second Release', 70.00, 4, NOW() + INTERVAL 3 DAY, NOW() + INTERVAL 6 DAY),
(1, 'Last Release',   90.00, 4, NOW() + INTERVAL 6 DAY, NOW() + INTERVAL 9 DAY),
(2, 'Standard',       10.00, 80, NOW() - INTERVAL 1 DAY, NOW() + INTERVAL 19 DAY),
(2, 'Pass VIP',       30.00, 20, NOW() - INTERVAL 1 DAY, NOW() + INTERVAL 19 DAY);
