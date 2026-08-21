-- Nuit Royale Database Schema
-- MySQL 5.7+ | InnoDB | utf8mb4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- --------------------------------------------------------

CREATE DATABASE IF NOT EXISTS `nuit_royale_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `nuit_royale_db`;

-- --------------------------------------------------------

-- Table: users
CREATE TABLE `users` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `username` VARCHAR(50) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('super_admin','admin') DEFAULT 'admin',
    `is_locked` TINYINT(1) DEFAULT 0,
    `failed_attempts` INT DEFAULT 0,
    `locked_until` DATETIME NULL,
    `last_login` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `username_unique` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: permissions
CREATE TABLE `permissions` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `permission` VARCHAR(50) NOT NULL,
    `granted_by` INT NOT NULL,
    `granted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `user_permission_unique` (`user_id`, `permission`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`granted_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: tickets
CREATE TABLE `tickets` (
    `id` CHAR(36) NOT NULL,
    `generated_by` INT NOT NULL,
    `buyer_name` VARCHAR(100) NOT NULL,
    `gender` ENUM('male','female') NOT NULL,
    `price` INT NOT NULL,
    `scanned` TINYINT(1) DEFAULT 0,
    `scanned_at` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`generated_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: stands
CREATE TABLE `stands` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: products
CREATE TABLE `products` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `stand_id` INT NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `price` INT NOT NULL,
    `quantity` INT DEFAULT 0,
    `photo_path` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`stand_id`) REFERENCES `stands`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: sales
CREATE TABLE `sales` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `product_id` INT NOT NULL,
    `sold_by` INT NOT NULL,
    `quantity` INT NOT NULL,
    `unit_price` INT NOT NULL,
    `total_price` INT NOT NULL,
    `voided` TINYINT(1) DEFAULT 0,
    `void_reason` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`sold_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: ticket_payments
CREATE TABLE `ticket_payments` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `amount` INT NOT NULL,
    `recorded_by` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`recorded_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: contributions
CREATE TABLE `contributions` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `amount` INT NOT NULL,
    `recorded_by` INT NOT NULL,
    `note` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`recorded_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Table: expenses
CREATE TABLE `expenses` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `label` VARCHAR(200) NOT NULL,
    `amount` INT NOT NULL,
    `added_by` INT NOT NULL,
    `note` VARCHAR(500) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    FOREIGN KEY (`added_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

-- Insert Super Admin (username: yaaf)
-- IMPORTANT: Replace the password hash with your own using:
-- php -r "echo password_hash('yourpassword', PASSWORD_BCRYPT);"
INSERT INTO `users` (`name`, `username`, `password_hash`, `role`, `is_locked`, `failed_attempts`) VALUES
('Yaaf', 'yaaf', '$2y$10$REPLACE_THIS_WITH_REAL_BCRYPT_HASH', 'super_admin', 0, 0);

-- --------------------------------------------------------
-- Sample data for testing (optional)
-- Insert a test stand
INSERT INTO `stands` (`id`, `name`, `description`, `is_active`) VALUES
(1, 'Bar Principal', 'Boissons et cocktails', 1),
(2, 'Food Corner', 'Snacks et plats chauds', 1);

-- Insert sample products
INSERT INTO `products` (`stand_id`, `name`, `price`, `quantity`) VALUES
(1, 'Bière', 1500, 100),
(1, 'Cocktail', 3000, 50),
(2, 'Hot Dog', 2000, 30),
(2, 'Pizza', 5000, 20);