-- sql/test_data.sql
-- Données de TEST (à ne pas utiliser en production ni dans le projet final).
-- Base : member7 (la même que pour la tâche précédente). À exécuter AVANT sql/reviews.sql.
--
-- 1) Table `users` du workshop (créée seulement si elle n'existe pas déjà)
-- 2) 3 comptes de test (INSERT IGNORE : pas d'erreur si ils existent déjà)
-- 3) Table `experiences` de TEST qui remplace celle du module Marketplace (autre membre)

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Mot de passe : User@1234 pour prestataire1 et prestataire2, Admin@1234 pour admin
INSERT IGNORE INTO users (username, email, password, role) VALUES
('prestataire1', 'prestataire1@test.tn', '$2y$10$H9NUTIG2tIbWRRl4DhcQ6OSsB4J6f746hQ6g25RPSHHBy58WLEwTu', 'user'),
('prestataire2', 'prestataire2@test.tn', '$2y$10$H9NUTIG2tIbWRRl4DhcQ6OSsB4J6f746hQ6g25RPSHHBy58WLEwTu', 'user'),
('admin', 'admin@test.tn', '$2y$10$LQqlN1vgKtH7as/HVGdKSetnAhrqnD3qJqBZoXtRhgutkSGR8h3Iq', 'admin');

-- Troisième compte "user" pour tester la règle des 3 signalements
INSERT IGNORE INTO users (username, email, password, role) VALUES
('touriste3', 'touriste3@test.tn', '$2y$10$H9NUTIG2tIbWRRl4DhcQ6OSsB4J6f746hQ6g25RPSHHBy58WLEwTu', 'user');

-- Table experiences de TEST (colonnes d'après le croquis du module Marketplace)
CREATE TABLE IF NOT EXISTS experiences (
    id_experience INT AUTO_INCREMENT PRIMARY KEY,
    localisation  VARCHAR(100) NOT NULL,
    prix          DECIMAL(8,2) NOT NULL,
    date_debut    DATE NOT NULL,
    date_fin      DATE NOT NULL
) ENGINE=InnoDB;

INSERT INTO experiences (localisation, prix, date_debut, date_fin)
SELECT * FROM (
    SELECT 'Médina de Tunis - visite guidée' AS localisation, 45.00 AS prix, '2026-12-01' AS date_debut, '2026-12-31' AS date_fin
    UNION ALL SELECT 'Désert de Douz - nuit sous les étoiles', 180.00, '2026-12-01', '2027-03-31'
    UNION ALL SELECT 'Sidi Bou Said - atelier de poterie', 60.00, '2026-12-05', '2027-01-31'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM experiences);
