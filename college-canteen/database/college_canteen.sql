-- =====================================================================
-- CampusBite - College Canteen Management System
-- Complete MySQL Database Schema & Sample Data (XAMPP / phpMyAdmin Ready)
-- =====================================================================
-- How to import in phpMyAdmin:
-- 1. Open http://localhost/phpmyadmin
-- 2. Click the "Import" tab at the top
-- 3. Choose this file (database/college_canteen.sql)
-- 4. Click "Go" / "Import"
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `college_canteen_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `college_canteen_db`;

-- Drop existing tables in safe reverse dependency order (for clean re-import)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `food_items`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. USERS TABLE (Stores both Students and Admin accounts)
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `student_id` VARCHAR(30) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('student', 'admin') NOT NULL DEFAULT 'student',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. CATEGORIES TABLE (Managed by Admin)
-- ---------------------------------------------------------------------
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(60) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. FOOD ITEMS TABLE (Canteen Menu)
-- ---------------------------------------------------------------------
CREATE TABLE `food_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `image` VARCHAR(255) DEFAULT 'default-food.svg',
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `prep_time_min` INT UNSIGNED NOT NULL DEFAULT 10,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_food_category` (`category_id`),
  KEY `idx_food_available` (`is_available`),
  CONSTRAINT `fk_food_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. ORDERS TABLE (One row per placed student order)
-- ---------------------------------------------------------------------
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_code` VARCHAR(20) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `status` ENUM('Pending', 'Preparing', 'Ready', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_code` (`order_code`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_status` (`status`),
  KEY `idx_orders_created` (`created_at`),
  CONSTRAINT `fk_orders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. ORDER ITEMS TABLE (Individual dishes inside each order)
--    Stores food_name & unit_price snapshots so past reports never break
--    if an admin edits prices or deletes an old dish later.
-- ---------------------------------------------------------------------
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `food_item_id` INT UNSIGNED DEFAULT NULL,
  `food_name` VARCHAR(120) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  KEY `idx_order_items_food` (`food_item_id`),
  CONSTRAINT `fk_order_items_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_order_items_food`
    FOREIGN KEY (`food_item_id`) REFERENCES `food_items` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- SAMPLE DATA (Demo Users, Categories, Menu Items, Orders)
-- =====================================================================
-- Demo Logins:
--   Admin   : admin@campusbite.edu   / admin123
--   Student : student@campusbite.edu / student123
--   Student : sita@campusbite.edu    / student123
-- =====================================================================

INSERT INTO `users` (`id`, `full_name`, `email`, `student_id`, `phone`, `password`, `role`) VALUES
(1, 'Canteen Admin', 'admin@campusbite.edu', NULL, '9800000001', '$2y$10$rMyzufvhL/S2BcPFKd3V6Ojcak80uK3fRy70sqPsSyW6ud3SYl3gS', 'admin'),
(2, 'Aarav Sharma', 'student@campusbite.edu', 'BCA-2081-01', '9841000002', '$2y$10$RtO5L4R.Br94EjCBUStc..HrgaY3l5yk5a/xGZEEZEw6OsM52/Zra', 'student'),
(3, 'Sita Rai', 'sita@campusbite.edu', 'BCA-2081-14', '9841000003', '$2y$10$GCbZ8/IQOmy6q05Z2SDI2OyrhioFqv/CDjv6Kxcxy9F8UDmIa38r.', 'student');

INSERT INTO `categories` (`id`, `name`, `description`) VALUES
(1, 'Snacks', 'Hot and crispy break-time favorites'),
(2, 'Fast Food', 'Freshly prepared noodles, burgers and quick bites'),
(3, 'Meals', 'Filling lunch plates and hearty rice bowls'),
(4, 'Drinks', 'Freshly brewed tea, iced coffee and cool refreshers');

INSERT INTO `food_items` (`id`, `category_id`, `name`, `description`, `price`, `image`, `is_available`, `is_featured`, `prep_time_min`) VALUES
(1, 1, 'Steamed Veg Momo', 'Soft handmade dumplings stuffed with spiced cabbage, carrot and herbs, served with roasted tomato achar.', 120.00, 'veg-momo.jpg', 1, 1, 12),
(2, 2, 'Chicken Chowmein', 'Wok-tossed noodles with tender chicken strips, crisp seasonal vegetables and house soy-garlic seasoning.', 160.00, 'chicken-chowmein.jpg', 1, 1, 10),
(3, 4, 'Masala Chiya', 'Traditional Nepali milk tea brewed slowly with ginger, cardamom, cloves and fresh tea leaves.', 30.00, 'masala-chiya.jpg', 1, 1, 4),
(4, 1, 'Crispy Samosa Chaat', 'Golden spiced potato samosas topped with tangy chickpea curry, yogurt drizzle, mint chutney and onions.', 80.00, 'samosa-plate.jpg', 1, 1, 6),
(5, 3, 'Veg Fried Rice', 'Aromatic basmati rice stir-fried with green peas, sweet corn, bell peppers and light soy sauce.', 140.00, 'veg-fried-rice.jpg', 1, 0, 10),
(6, 2, 'Crispy Chicken Burger', 'Crunchy fried chicken fillet with fresh lettuce, tomato slices and creamy herb mayo in a toasted bun.', 180.00, 'chicken-burger.jpg', 1, 0, 12);

-- Sample Orders (Spread across recent days so Admin Sales & Order History look rich)
INSERT INTO `orders` (`id`, `order_code`, `user_id`, `total_amount`, `status`, `notes`, `created_at`) VALUES
(1, 'CB-1001', 2, 270.00, 'Completed', 'Extra tomato achar please.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(2, 'CB-1002', 3, 270.00, 'Completed', 'Less spicy chowmein.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, 'CB-1003', 2, 320.00, 'Completed', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 'CB-1004', 3, 220.00, 'Ready', 'No onions on the chaat.', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(5, 'CB-1005', 2, 180.00, 'Preparing', 'Extra tissue please.', DATE_SUB(NOW(), INTERVAL 25 MINUTE)),
(6, 'CB-1006', 3, 150.00, 'Pending', 'Serve tea hot.', DATE_SUB(NOW(), INTERVAL 5 MINUTE));

INSERT INTO `order_items` (`order_id`, `food_item_id`, `food_name`, `quantity`, `unit_price`) VALUES
(1, 1, 'Steamed Veg Momo', 2, 120.00),
(1, 3, 'Masala Chiya', 1, 30.00),
(2, 2, 'Chicken Chowmein', 1, 160.00),
(2, 4, 'Crispy Samosa Chaat', 1, 80.00),
(2, 3, 'Masala Chiya', 1, 30.00),
(3, 5, 'Veg Fried Rice', 1, 140.00),
(3, 6, 'Crispy Chicken Burger', 1, 180.00),
(4, 4, 'Crispy Samosa Chaat', 1, 80.00),
(4, 5, 'Veg Fried Rice', 1, 140.00),
(5, 6, 'Crispy Chicken Burger', 1, 180.00),
(6, 1, 'Steamed Veg Momo', 1, 120.00),
(6, 3, 'Masala Chiya', 1, 30.00);
