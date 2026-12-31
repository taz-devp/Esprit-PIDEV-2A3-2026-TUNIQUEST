-- Base tuniquest existante : importer UNE SEULE FOIS (ne supprime aucune donnée).
SET NAMES utf8mb4;
USE tuniquest;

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
