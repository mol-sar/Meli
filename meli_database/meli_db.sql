-- ============================================================================
-- Meli E-Commerce Database Schema & Seed Data
-- Platform: Sarawakian Traditional Attire Rental & Handmade Crafts Store
-- Engine: MySQL 8.0+ / MariaDB 10.4+ (InnoDB, utf8mb4)
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+08:00";

CREATE DATABASE IF NOT EXISTS `meli_db`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `meli_db`;

-- Drop child tables first if re-importing
DROP TABLE IF EXISTS `admin_audit_logs`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `rental_bookings`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `cart_items`;
DROP TABLE IF EXISTS `carts`;
DROP TABLE IF EXISTS `product_variants`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

-- ============================================================================
-- 1. USERS (Members & Admins)
-- ============================================================================
CREATE TABLE `users` (
  `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `contact_number` VARCHAR(20) NOT NULL,
  `delivery_address` VARCHAR(200) NOT NULL,
  `postcode` CHAR(5) NOT NULL,
  `city` VARCHAR(80) NOT NULL,
  `state` VARCHAR(60) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('member', 'admin') NOT NULL DEFAULT 'member',
  `account_status` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uk_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. CATEGORIES (Sarawak Attire, Accessories & Handmade Crafts)
-- ============================================================================
CREATE TABLE `categories` (
  `category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_name` VARCHAR(100) NOT NULL,
  `category_type` ENUM('attire', 'craft', 'accessory', 'hybrid') NOT NULL DEFAULT 'hybrid',
  `description` VARCHAR(500) DEFAULT NULL,
  `category_status` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uk_categories_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. PRODUCTS (Catalog Entries)
-- ============================================================================
CREATE TABLE `products` (
  `product_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `product_name` VARCHAR(100) NOT NULL,
  `product_type` ENUM('rental', 'retail', 'both') NOT NULL DEFAULT 'both',
  `material_details` VARCHAR(255) DEFAULT NULL,
  `description` VARCHAR(1000) DEFAULT NULL,
  `selling_price` DECIMAL(7,2) DEFAULT NULL,
  `daily_rental_price` DECIMAL(7,2) DEFAULT NULL,
  `security_deposit` DECIMAL(7,2) NOT NULL DEFAULT 0.00,
  `image_path` VARCHAR(255) DEFAULT 'assets/images/placeholder.jpg',
  `availability_status` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`product_id`),
  KEY `idx_products_category` (`category_id`),
  CONSTRAINT `fk_products_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. PRODUCT VARIANTS (Sizes & Separate Rental vs. Retail Stock Pools)
-- ============================================================================
CREATE TABLE `product_variants` (
  `variant_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `item_code` VARCHAR(50) NOT NULL,
  `size_label` VARCHAR(20) NOT NULL DEFAULT 'One Size',
  `stock_quantity` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `stock_category` ENUM('rental', 'retail') NOT NULL,
  `variant_status` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`variant_id`),
  UNIQUE KEY `uk_variants_item_code` (`item_code`),
  KEY `idx_variants_product` (`product_id`),
  CONSTRAINT `fk_variants_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. CARTS (Active Shopping Carts for Guests & Members)
-- ============================================================================
CREATE TABLE `carts` (
  `cart_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `session_id` VARCHAR(128) NOT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`cart_id`),
  UNIQUE KEY `uk_carts_session` (`session_id`),
  UNIQUE KEY `uk_carts_user` (`user_id`),
  CONSTRAINT `fk_carts_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON UPDATE CASCADE
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. CART ITEMS (Selected Items, Quantities & Requested Rental Dates)
-- ============================================================================
CREATE TABLE `cart_items` (
  `cart_item_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cart_id` INT UNSIGNED NOT NULL,
  `variant_id` INT UNSIGNED NOT NULL,
  `order_type` ENUM('rental', 'buy') NOT NULL,
  `quantity` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `rental_start_date` DATE DEFAULT NULL,
  `rental_end_date` DATE DEFAULT NULL,
  `added_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cart_item_id`),
  KEY `idx_cart_items_cart` (`cart_id`),
  KEY `idx_cart_items_variant` (`variant_id`),
  CONSTRAINT `fk_cart_items_cart`
    FOREIGN KEY (`cart_id`) REFERENCES `carts` (`cart_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_cart_items_variant`
    FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`variant_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. ORDERS (Order Lifecycle & Totals)
-- ============================================================================
CREATE TABLE `orders` (
  `order_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `order_number` VARCHAR(30) NOT NULL,
  `order_status` ENUM(
    'Cart',
    'Pending Payment',
    'Confirmed Processing',
    'Completed',
    'Cancelled',
    'Failed'
  ) NOT NULL DEFAULT 'Pending Payment',
  `subtotal_amount` DECIMAL(9,2) NOT NULL DEFAULT 0.00,
  `total_deposit` DECIMAL(9,2) NOT NULL DEFAULT 0.00,
  `saved_shipping_address` VARCHAR(300) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`),
  UNIQUE KEY `uk_orders_number` (`order_number`),
  KEY `idx_orders_user` (`user_id`),
  CONSTRAINT `fk_orders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 8. ORDER ITEMS (M:N Junction with Saved Price/Size/Deposit Snapshots)
-- ============================================================================
CREATE TABLE `order_items` (
  `order_item_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `variant_id` INT UNSIGNED NOT NULL,
  `order_type` ENUM('rental', 'buy') NOT NULL,
  `saved_product_name` VARCHAR(100) NOT NULL,
  `saved_size` VARCHAR(20) NOT NULL,
  `saved_unit_price` DECIMAL(7,2) NOT NULL,
  `saved_deposit` DECIMAL(7,2) NOT NULL DEFAULT 0.00,
  `quantity` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `line_total` DECIMAL(9,2) NOT NULL,
  PRIMARY KEY (`order_item_id`),
  KEY `idx_order_items_order` (`order_id`),
  KEY `idx_order_items_variant` (`variant_id`),
  CONSTRAINT `fk_order_items_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_order_items_variant`
    FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`variant_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 9. RENTAL BOOKINGS (Rental Window, 3-Day Buffer, Returns & Penalties)
-- ============================================================================
CREATE TABLE `rental_bookings` (
  `booking_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_item_id` INT UNSIGNED NOT NULL,
  `rental_start_date` DATE NOT NULL,
  `rental_end_date` DATE NOT NULL,
  `buffer_end_date` DATE NOT NULL,
  `booking_status` ENUM('Reserved', 'Dispatched', 'Active', 'Returned', 'Overdue') NOT NULL DEFAULT 'Reserved',
  `penalty_fee` DECIMAL(7,2) NOT NULL DEFAULT 0.00,
  `returned_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`booking_id`),
  UNIQUE KEY `uk_bookings_order_item` (`order_item_id`),
  CONSTRAINT `fk_bookings_order_item`
    FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`order_item_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 10. PAYMENTS (Dummy Checkout Payment Records)
-- ============================================================================
CREATE TABLE `payments` (
  `payment_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `payment_method` ENUM('FPX Online Banking', 'DuitNow QR', 'Card', 'E-Wallet') NOT NULL,
  `amount_paid` DECIMAL(9,2) NOT NULL,
  `payment_status` ENUM('Pending', 'Paid', 'Failed', 'Refunded') NOT NULL DEFAULT 'Pending',
  `transaction_reference` VARCHAR(80) NOT NULL,
  `paid_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`payment_id`),
  UNIQUE KEY `uk_payments_order` (`order_id`),
  UNIQUE KEY `uk_payments_tx_ref` (`transaction_reference`),
  CONSTRAINT `fk_payments_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 11. ADMIN AUDIT LOGS (Accountability Trail for Admin Edits)
-- ============================================================================
CREATE TABLE `admin_audit_logs` (
  `audit_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` INT UNSIGNED NOT NULL,
  `target_type` VARCHAR(30) NOT NULL,
  `target_id` INT UNSIGNED NOT NULL,
  `action_type` VARCHAR(40) NOT NULL,
  `old_value` VARCHAR(255) DEFAULT NULL,
  `new_value` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`audit_id`),
  KEY `idx_audit_admin` (`admin_id`),
  CONSTRAINT `fk_audit_admin`
    FOREIGN KEY (`admin_id`) REFERENCES `users` (`user_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA
-- ============================================================================

-- 1. Test Users (Password for both accounts: Meli@2026)
-- Generated with PHP password_hash('Meli@2026', PASSWORD_DEFAULT)
INSERT INTO `users` (`user_id`, `full_name`, `email`, `contact_number`, `delivery_address`, `postcode`, `city`, `state`, `password`, `role`, `account_status`) VALUES
(1, 'Meli Store Admin', 'admin@meli.my', '082-550101', 'Lot 14, Jalan Main Bazaar', '93000', 'Kuching', 'Sarawak', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
(2, 'Dayang Nurul Aina', 'member@meli.my', '013-8124490', 'No. 28, Lorong Desa Ilmu 4', '94300', 'Kota Samarahan', 'Sarawak', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member', 1);

-- 2. Categories
INSERT INTO `categories` (`category_id`, `category_name`, `category_type`, `description`, `category_status`) VALUES
(1, 'Iban Ngepan & Attire', 'attire', 'Traditional Iban ceremonial attire including Ngepan Indu, Marik Empang, and silver belts.', 1),
(2, 'Orang Ulu Ta''a & Lavung', 'attire', 'Beaded Orang Ulu skirts (Ta''a), velvet vests, and hornbill-feathered headgear.', 1),
(3, 'Bidayuh Traditional Attire', 'attire', 'Bidayuh ceremonial ensembles with striped woven skirts, brass coils, and beadwork.', 1),
(4, 'Sarawak Malay Songket & Keringkam', 'hybrid', 'Handwoven Sarawak Songket and gold-threaded Selendang Keringkam for rental or purchase.', 1),
(5, 'Pua Kumbu & Woven Textiles', 'craft', 'Authentic hand-dyed and backstrap-loomed Iban Pua Kumbu wall hangings and runners.', 1),
(6, 'Beadwork & Rattan Crafts', 'craft', 'Handmade Orang Ulu bead necklaces, Bidayuh tambok baskets, and woven rattan decor.', 1);

-- 3. Products
INSERT INTO `products` (`product_id`, `category_id`, `product_name`, `product_type`, `material_details`, `description`, `selling_price`, `daily_rental_price`, `security_deposit`, `image_path`, `availability_status`) VALUES
(1, 1, 'Ngepan Indu Iban Full Ceremonial Set', 'rental', 'Handwoven Kain Kebat, Marik Empang bead collar, Lampit silver belt, Sugu Tinggi headdress', 'Complete Iban women ceremonial attire for Gawai, weddings, and cultural events.', NULL, 120.00, 150.00, 'assets/images/products/ngepan_indu.jpg', 1),
(2, 2, 'Orang Ulu Beaded Ta''a & Sapai Set', 'rental', 'Black velvet with glass seed bead motifs and hornbill feather Lavung', 'Intricately beaded Kenyah/Kayan ceremonial skirt and vest ensemble.', NULL, 110.00, 140.00, 'assets/images/products/orang_ulu_taa.jpg', 1),
(3, 3, 'Bidayuh Jagoi Ceremonial Ensemble', 'rental', 'Handwoven cotton Jomuh skirt, velvet blouse, and brass Porih coils', 'Traditional Bidayuh festive attire crafted with authentic red, black, and yellow trim.', NULL, 95.00, 120.00, 'assets/images/products/bidayuh_set.jpg', 1),
(4, 4, 'Selendang Keringkam Sarawak (Gold Thread)', 'both', 'Fine silk voile embroidered with gold-plated Keringkam ribbon', 'Heritage Sarawak Malay gold-embroidered headscarf available for event rental or heirloom purchase.', 850.00, 75.00, 100.00, 'assets/images/products/keringkam.jpg', 1),
(5, 5, 'Authentic Pua Kumbu Ceremonial Tapestry', 'retail', '100% hand-spun cotton with natural engkudu root dye', 'Traditional Iban ikat textile woven by master weavers in Kapit.', 420.00, NULL, 0.00, 'assets/images/products/pua_kumbu.jpg', 1),
(6, 6, 'Orang Ulu Geometric Beaded Statement Necklace', 'retail', 'Japanese glass seed beads on woven nylon cord', 'Hand-strung Lun Bawang and Kelabit geometric beadwork necklace.', 135.00, NULL, 0.00, 'assets/images/products/bead_necklace.jpg', 1),
(7, 6, 'Handwoven Bidayuh Tambok Basket', 'retail', 'Natural split rattan and bamboo bark', 'Traditional cylindrical Sarawakian carrying basket with intricate geometric plaiting.', 95.00, NULL, 0.00, 'assets/images/products/tambok_basket.jpg', 1);

-- 4. Product Variants (Separating Rental vs. Retail Stock Pools & Sizes)
INSERT INTO `product_variants` (`variant_id`, `product_id`, `item_code`, `size_label`, `stock_quantity`, `stock_category`, `variant_status`) VALUES
(1, 1, 'NGP-IND-S-RNT', 'S', 2, 'rental', 1),
(2, 1, 'NGP-IND-M-RNT', 'M', 3, 'rental', 1),
(3, 1, 'NGP-IND-L-RNT', 'L', 2, 'rental', 1),
(4, 2, 'ULU-TAA-S-RNT', 'S', 2, 'rental', 1),
(5, 2, 'ULU-TAA-M-RNT', 'M', 2, 'rental', 1),
(6, 3, 'BDY-JAG-M-RNT', 'M', 3, 'rental', 1),
(7, 4, 'KRK-GLD-OS-RNT', 'One Size', 2, 'rental', 1),
(8, 4, 'KRK-GLD-OS-RTL', 'One Size', 4, 'retail', 1),
(9, 5, 'PUA-KMB-OS-RTL', 'One Size', 5, 'retail', 1),
(10, 6, 'ULU-NCK-OS-RTL', 'One Size', 10, 'retail', 1),
(11, 7, 'BDY-TMB-OS-RTL', 'One Size', 8, 'retail', 1);

-- 5. Sample Completed Order (1 Rental + 1 Retail Purchase)
INSERT INTO `orders` (`order_id`, `user_id`, `order_number`, `order_status`, `subtotal_amount`, `total_deposit`, `saved_shipping_address`) VALUES
(1, 2, 'MELI-20261208-0001', 'Confirmed Processing', 375.00, 150.00, 'Dayang Nurul Aina, No. 28, Lorong Desa Ilmu 4, 94300 Kota Samarahan, Sarawak');

INSERT INTO `order_items` (`order_item_id`, `order_id`, `variant_id`, `order_type`, `saved_product_name`, `saved_size`, `saved_unit_price`, `saved_deposit`, `quantity`, `line_total`) VALUES
(1, 1, 2, 'rental', 'Ngepan Indu Iban Full Ceremonial Set', 'M', 120.00, 150.00, 1, 240.00),
(2, 1, 10, 'buy', 'Orang Ulu Geometric Beaded Statement Necklace', 'One Size', 135.00, 0.00, 1, 135.00);

-- 2-day rental (Dec 12-13) + 3-day cleaning/courier turnaround buffer (until Dec 16)
INSERT INTO `rental_bookings` (`booking_id`, `order_item_id`, `rental_start_date`, `rental_end_date`, `buffer_end_date`, `booking_status`, `penalty_fee`) VALUES
(1, 1, '2026-12-12', '2026-12-13', '2026-12-16', 'Reserved', 0.00);

INSERT INTO `payments` (`payment_id`, `order_id`, `payment_method`, `amount_paid`, `payment_status`, `transaction_reference`, `paid_at`) VALUES
(1, 1, 'FPX Online Banking', 525.00, 'Paid', 'FPX-MELI-88492011', CURRENT_TIMESTAMP);

INSERT INTO `admin_audit_logs` (`audit_id`, `admin_id`, `target_type`, `target_id`, `action_type`, `old_value`, `new_value`) VALUES
(1, 1, 'categories', 1, 'CREATE_CATEGORY', NULL, 'Iban Ngepan & Attire (attire)');

COMMIT;