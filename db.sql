-- ============================================
-- Nuit Royale - Complete Database Schema
-- MySQL 5.7+ | InnoDB | utf8mb4
-- Party Management System
-- ============================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- ============================================
-- CREATE DATABASE
-- ============================================
CREATE DATABASE IF NOT EXISTS `nuit_royale_db` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `nuit_royale_db`;

-- ============================================
-- TABLE: users
-- Stores all system users (admins and super admin)
-- ============================================
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `username` VARCHAR(50) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('super_admin', 'admin') DEFAULT 'admin',
    `is_locked` TINYINT(1) DEFAULT 0,
    `failed_attempts` INT DEFAULT 0,
    `locked_until` DATETIME NULL,
    `last_login` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `username_unique` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: permissions
-- Stores granular permissions for admin users
-- ============================================
DROP TABLE IF EXISTS `permissions`;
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

-- ============================================
-- TABLE: tickets
-- Stores all generated event tickets
-- ============================================
DROP TABLE IF EXISTS `tickets`;
CREATE TABLE `tickets` (
    `id` CHAR(36) NOT NULL,
    `generated_by` INT NOT NULL,
    `buyer_name` VARCHAR(100) NOT NULL,
    `gender` ENUM('male', 'female') NOT NULL,
    `price` INT NOT NULL,
    `scanned` TINYINT(1) DEFAULT 0,
    `scanned_at` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_generated_by` (`generated_by`),
    INDEX `idx_scanned` (`scanned`),
    INDEX `idx_created_at` (`created_at`),
    FOREIGN KEY (`generated_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: stands
-- Stores event stands/bars
-- ============================================
DROP TABLE IF EXISTS `stands`;
CREATE TABLE `stands` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `description` TEXT NULL,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: products
-- Stores products for each stand
-- ============================================
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `stand_id` INT NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `price` INT NOT NULL,
    `quantity` INT DEFAULT 0,
    `photo_path` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_stand_id` (`stand_id`),
    INDEX `idx_quantity` (`quantity`),
    FOREIGN KEY (`stand_id`) REFERENCES `stands`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: sales
-- Records all product sales from stands
-- ============================================
DROP TABLE IF EXISTS `sales`;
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
    INDEX `idx_product_id` (`product_id`),
    INDEX `idx_sold_by` (`sold_by`),
    INDEX `idx_voided` (`voided`),
    INDEX `idx_created_at` (`created_at`),
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`sold_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: ticket_payments
-- Tracks money handed over by admins from ticket sales
-- ============================================
DROP TABLE IF EXISTS `ticket_payments`;
CREATE TABLE `ticket_payments` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `amount` INT NOT NULL,
    `recorded_by` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_created_at` (`created_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`recorded_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: contributions
-- Tracks committee contributions toward party costs
-- Target: 45,000 XAF per admin
-- ============================================
DROP TABLE IF EXISTS `contributions`;
CREATE TABLE `contributions` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `amount` INT NOT NULL,
    `recorded_by` INT NOT NULL,
    `note` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_created_at` (`created_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`recorded_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: expenses
-- Tracks all party expenses
-- ============================================
DROP TABLE IF EXISTS `expenses`;
CREATE TABLE `expenses` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `label` VARCHAR(200) NOT NULL,
    `amount` INT NOT NULL,
    `added_by` INT NOT NULL,
    `note` VARCHAR(500) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_added_by` (`added_by`),
    INDEX `idx_created_at` (`created_at`),
    FOREIGN KEY (`added_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: audit_log (optional - for tracking actions)
-- ============================================
DROP TABLE IF EXISTS `audit_log`;
CREATE TABLE `audit_log` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `user_id` INT NOT NULL,
    `action` VARCHAR(100) NOT NULL,
    `details` TEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_action` (`action`),
    INDEX `idx_created_at` (`created_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INSERT SUPER ADMIN
-- Username: yaaf
-- IMPORTANT: Replace the password hash with your own!
-- To generate a bcrypt hash, run:
-- php -r "echo password_hash('YOUR_PASSWORD', PASSWORD_BCRYPT);"
-- ============================================
INSERT INTO `users` (
    `name`, 
    `username`, 
    `password_hash`, 
    `role`, 
    `is_locked`, 
    `failed_attempts`
) VALUES (
    'Yaaf',
    'yaaf',
    '$2y$10$REPLACE_THIS_WITH_REAL_BCRYPT_HASH',
    'super_admin',
    0,
    0
);

-- ============================================
-- INSERT SAMPLE DATA (for testing/demo)
-- Comment out these inserts for production
-- ============================================

-- Sample stands
INSERT INTO `stands` (`id`, `name`, `description`, `is_active`) VALUES
(1, 'Main Bar', 'Beers, wines, and cocktails', 1),
(2, 'Food Corner', 'Hot dogs, burgers, pizza', 1),
(3, 'VIP Lounge', 'Premium drinks only', 1);

-- Sample products for Main Bar
INSERT INTO `products` (`stand_id`, `name`, `price`, `quantity`) VALUES
(1, 'Local Beer', 1500, 200),
(1, 'Imported Beer', 2500, 100),
(1, 'Red Wine', 4000, 50),
(1, 'White Wine', 4000, 50),
(1, 'Cocktail', 3500, 80),
(1, 'Soft Drink', 1000, 150),
(1, 'Water', 500, 200);

-- Sample products for Food Corner
INSERT INTO `products` (`stand_id`, `name`, `price`, `quantity`) VALUES
(2, 'Hot Dog', 2000, 60),
(2, 'Burger', 3500, 40),
(2, 'Pizza Slice', 2500, 80),
(2, 'French Fries', 1500, 100),
(2, 'Spring Rolls', 1500, 50);

-- Sample products for VIP Lounge
INSERT INTO `products` (`stand_id`, `name`, `price`, `quantity`) VALUES
(3, 'Champagne', 25000, 20),
(3, 'Premium Whiskey', 15000, 30),
(3, 'Premium Vodka', 12000, 30),
(3, 'Cigar', 5000, 25);

-- ============================================
-- CREATE USEFUL VIEWS
-- ============================================

-- View: Ticket sales summary by seller
DROP VIEW IF EXISTS `view_ticket_summary`;
CREATE VIEW `view_ticket_summary` AS
SELECT 
    u.id AS user_id,
    u.name AS seller_name,
    COUNT(t.id) AS tickets_sold,
    COALESCE(SUM(t.price), 0) AS total_revenue,
    COALESCE(SUM(tp.amount), 0) AS amount_handed_over,
    COALESCE(SUM(t.price), 0) - COALESCE(SUM(tp.amount), 0) AS balance
FROM users u
LEFT JOIN tickets t ON t.generated_by = u.id
LEFT JOIN ticket_payments tp ON tp.user_id = u.id
WHERE u.role IN ('admin', 'super_admin')
GROUP BY u.id, u.name;

-- View: Stand sales summary
DROP VIEW IF EXISTS `view_stand_sales_summary`;
CREATE VIEW `view_stand_sales_summary` AS
SELECT 
    s.id AS stand_id,
    s.name AS stand_name,
    COUNT(sa.id) AS total_transactions,
    SUM(sa.quantity) AS total_items_sold,
    COALESCE(SUM(sa.total_price), 0) AS total_revenue
FROM stands s
LEFT JOIN products p ON p.stand_id = s.id
LEFT JOIN sales sa ON sa.product_id = p.id AND sa.voided = 0
GROUP BY s.id, s.name;

-- View: Contribution status per admin
DROP VIEW IF EXISTS `view_contribution_status`;
CREATE VIEW `view_contribution_status` AS
SELECT 
    u.id AS user_id,
    u.name AS admin_name,
    COALESCE(SUM(c.amount), 0) AS total_paid,
    45000 AS target_amount,
    45000 - COALESCE(SUM(c.amount), 0) AS remaining,
    CASE 
        WHEN COALESCE(SUM(c.amount), 0) >= 45000 THEN 'Complete'
        ELSE 'Pending'
    END AS status
FROM users u
LEFT JOIN contributions c ON c.user_id = u.id
WHERE u.role IN ('admin', 'super_admin')
GROUP BY u.id, u.name;

-- View: Daily financial summary
DROP VIEW IF EXISTS `view_daily_finance`;
CREATE VIEW `view_daily_finance` AS
SELECT 
    DATE(created_at) AS date,
    'Ticket Revenue' AS type,
    COALESCE(SUM(price), 0) AS amount
FROM tickets
GROUP BY DATE(created_at)
UNION ALL
SELECT 
    DATE(created_at) AS date,
    'Stand Revenue' AS type,
    COALESCE(SUM(total_price), 0) AS amount
FROM sales
WHERE voided = 0
GROUP BY DATE(created_at)
UNION ALL
SELECT 
    DATE(created_at) AS date,
    'Contributions' AS type,
    COALESCE(SUM(amount), 0) AS amount
FROM contributions
GROUP BY DATE(created_at)
UNION ALL
SELECT 
    DATE(created_at) AS date,
    'Expenses' AS type,
    COALESCE(SUM(amount), 0) AS amount
FROM expenses
GROUP BY DATE(created_at);

-- ============================================
-- INDEXES FOR PERFORMANCE
-- ============================================

-- Additional indexes for common queries
CREATE INDEX idx_tickets_created_at_price ON tickets(created_at, price);
CREATE INDEX idx_sales_created_at_total ON sales(created_at, total_price);
CREATE INDEX idx_contributions_user_amount ON contributions(user_id, amount);
CREATE INDEX idx_ticket_payments_user_amount ON ticket_payments(user_id, amount);

-- ============================================
-- STORED PROCEDURE: Get complete financial report
-- ============================================
DROP PROCEDURE IF EXISTS `sp_get_financial_report`;
DELIMITER //
CREATE PROCEDURE `sp_get_financial_report`()
BEGIN
    -- Ticket revenue
    SELECT COALESCE(SUM(price), 0) INTO @ticket_revenue FROM tickets;
    
    -- Stand revenue
    SELECT COALESCE(SUM(total_price), 0) INTO @stand_revenue FROM sales WHERE voided = 0;
    
    -- Total revenue
    SET @total_revenue = @ticket_revenue + @stand_revenue;
    
    -- Total contributions
    SELECT COALESCE(SUM(amount), 0) INTO @total_contributions FROM contributions;
    
    -- Total cash in
    SET @total_cash_in = @total_revenue + @total_contributions;
    
    -- Total expenses
    SELECT COALESCE(SUM(amount), 0) INTO @total_expenses FROM expenses;
    
    -- Net available
    SET @net_available = @total_cash_in - @total_expenses;
    
    -- Return summary
    SELECT 
        @ticket_revenue AS ticket_revenue,
        @stand_revenue AS stand_revenue,
        @total_revenue AS total_revenue,
        @total_contributions AS total_contributions,
        @total_cash_in AS total_cash_in,
        @total_expenses AS total_expenses,
        @net_available AS net_available;
END//
DELIMITER ;

-- ============================================
-- STORED PROCEDURE: Get profit split
-- ============================================
DROP PROCEDURE IF EXISTS `sp_get_profit_split`;
DELIMITER //
CREATE PROCEDURE `sp_get_profit_split`()
BEGIN
    SELECT 
        u.id,
        u.name,
        COALESCE(SUM(c.amount), 0) AS total_paid
    FROM users u
    LEFT JOIN contributions c ON c.user_id = u.id
    WHERE u.role IN ('admin', 'super_admin')
    GROUP BY u.id, u.name;
END//
DELIMITER ;

-- ============================================
-- TRIGGER: Update product stock after sale
-- ============================================
DROP TRIGGER IF EXISTS `trg_after_sale_insert`;
DELIMITER //
CREATE TRIGGER `trg_after_sale_insert`
AFTER INSERT ON `sales`
FOR EACH ROW
BEGIN
    -- Stock is already decremented in the atomic transaction
    -- This trigger logs the action for auditing
    INSERT INTO audit_log (user_id, action, details, ip_address)
    VALUES (NEW.sold_by, 'SALE_MADE', CONCAT('Product ID: ', NEW.product_id, ', Quantity: ', NEW.quantity, ', Total: ', NEW.total_price), USER());
END//
DELIMITER ;

-- ============================================
-- TRIGGER: Log ticket generation
-- ============================================
DROP TRIGGER IF EXISTS `trg_after_ticket_insert`;
DELIMITER //
CREATE TRIGGER `trg_after_ticket_insert`
AFTER INSERT ON `tickets`
FOR EACH ROW
BEGIN
    INSERT INTO audit_log (user_id, action, details, ip_address)
    VALUES (NEW.generated_by, 'TICKET_GENERATED', CONCAT('Ticket ID: ', NEW.id, ', Buyer: ', NEW.buyer_name, ', Price: ', NEW.price), USER());
END//
DELIMITER ;

-- ============================================
-- INITIALIZE AUDIT LOG FOR SUPER ADMIN
-- ============================================
INSERT INTO audit_log (user_id, action, details, ip_address)
SELECT id, 'SYSTEM_INITIALIZED', 'Database schema created and initialized', '127.0.0.1'
FROM users WHERE username = 'yaaf' LIMIT 1;

-- ============================================
-- END OF SCHEMA
-- ============================================

-- Instructions for deployment:
-- 1. Replace the bcrypt hash for super admin password
-- 2. Import this file: mysql -u root -p nuit_royale_db < nuit_royale.sql
-- 3. Update config.php with your database credentials
-- 4. Test login with username: yaaf and your chosen password