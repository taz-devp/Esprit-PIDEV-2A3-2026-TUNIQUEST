
CREATE DATABASE IF NOT EXISTS `yalladev_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `yalladev_db`;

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
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


INSERT IGNORE INTO `users` (`full_name`, `email`, `password_hash`, `role`, `is_active`, `two_fa_enabled`, `company`)
VALUES ('Administrateur TUNIQUEST', 'admin@tuniquest.tn', '$2y$10$DRzbdZ/ZIFvyyv2dnrjHYODyuHjxNa05N1Elz0ptHaqO7uLQLmLZa', 'admin', 1, 0, 'TUNIQUEST');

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
