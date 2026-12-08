-- Base de données du module Marketplace (Annonce <-> Catégorie)
CREATE DATABASE IF NOT EXISTS Marketplace_test;
USE Marketplace_test; 

DROP TABLE IF EXISTS annonce;
DROP TABLE IF EXISTS categorie;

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
