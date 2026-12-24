-- Base de données du module TouriQuest (Challenges et récompenses)
CREATE DATABASE IF NOT EXISTS tourisme_challenges CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tourisme_challenges;

-- Table Challenge : un défi touristique et les points qu'il rapporte.
CREATE TABLE IF NOT EXISTS challenges (
 id INT AUTO_INCREMENT PRIMARY KEY,
 titre VARCHAR(150) NOT NULL,
 description TEXT,
 date_debut DATE NOT NULL,
 date_fin DATE NOT NULL,
 points INT NOT NULL DEFAULT 0,
 statut ENUM('Actif','Inactif') NOT NULL DEFAULT 'Actif',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table Récompense : récompense accessible selon les points requis.
CREATE TABLE IF NOT EXISTS rewards (
 id INT AUTO_INCREMENT PRIMARY KEY,
 nom VARCHAR(150) NOT NULL,
 description TEXT,
 points_requis INT NOT NULL DEFAULT 0,
 type VARCHAR(60) NOT NULL DEFAULT 'Autre',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Quelques exemples pour tester le site. Supprimez-les si vous ne les voulez pas.
INSERT INTO challenges (titre,description,date_debut,date_fin,points,statut) VALUES
('Explorer la médina','Découvrez les ruelles et monuments de la médina.', '2026-12-01','2027-01-15',150,'Actif'),
('Photo du patrimoine','Prenez une photo d’un lieu historique et partagez votre découverte.', '2026-12-01','2027-02-01',80,'Actif'),
('Visite écoresponsable','Explorez une destination en respectant la nature.', '2026-12-01','2027-01-10',100,'Inactif');
INSERT INTO rewards (nom,description,points_requis,type) VALUES
('Visite guidée','Une visite guidée offerte.',150,'Activité'),
('Souvenir local','Un souvenir artisanal de la destination.',250,'Produit'),
('Badge Explorateur','Badge numérique pour votre profil.',80,'Badge');
