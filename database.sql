-- Base de données du projet (nom utilisé dans config/database.php : "session")
CREATE DATABASE IF NOT EXISTS session CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE session;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    -- Membre 3 : authentification à 2 facteurs
    two_factor_secret VARCHAR(64) NULL,
    two_factor_enabled TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Si la table "users" existe déjà (sans 2FA), exécutez seulement ceci :
-- ALTER TABLE users
--   ADD two_factor_secret VARCHAR(64) NULL,
--   ADD two_factor_enabled TINYINT(1) NOT NULL DEFAULT 0;
