-- Base tuniquest existante : ajoute le module Défis & Récompenses (ne supprime aucune donnée).
SET NAMES utf8mb4;
USE tuniquest;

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
