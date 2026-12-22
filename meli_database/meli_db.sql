  -- phpMyAdmin SQL Dump
  -- version 5.2.1
  -- https://www.phpmyadmin.net/
  --
  -- Host: 127.0.0.1
  -- Generation Time: Dec 21, 2026 at 10:54 AM
  -- Server version: 10.4.32-MariaDB
  -- PHP Version: 8.2.12
  
 -- Implemented by Melkha 102678
 
  SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
  START TRANSACTION;
  SET time_zone = "+00:00";


  /*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
  /*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
  /*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
  /*!40101 SET NAMES utf8mb4 */;

  --
  -- Database: `meli_db`
  --

  -- --------------------------------------------------------

  --
  -- Table structure for table `admin_audit_logs`
  --

  CREATE TABLE `admin_audit_logs` (
    `audit_id` int(10) UNSIGNED NOT NULL,
    `admin_id` int(10) UNSIGNED NOT NULL,
    `target_type` varchar(30) NOT NULL,
    `target_id` int(10) UNSIGNED NOT NULL,
    `action_type` varchar(40) NOT NULL,
    `old_value` varchar(255) DEFAULT NULL,
    `new_value` varchar(255) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp()
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

  --
  -- Dumping data for table `admin_audit_logs`
  --

  INSERT INTO `admin_audit_logs` (`audit_id`, `admin_id`, `target_type`, `target_id`, `action_type`, `old_value`, `new_value`, `created_at`) VALUES
  (1, 1, 'categories', 1, 'CREATE_CATEGORY', NULL, 'Iban Ngepan & Attire (attire)', '2026-12-09 04:38:12');

  -- --------------------------------------------------------

  --
  -- Table structure for table `carts`
  --

  CREATE TABLE `carts` (
    `cart_id` int(10) UNSIGNED NOT NULL,
    `user_id` int(10) UNSIGNED DEFAULT NULL,
    `session_id` varchar(128) NOT NULL,
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

  -- --------------------------------------------------------

  --
  -- Table structure for table `cart_items`
  --

  CREATE TABLE `cart_items` (
    `cart_item_id` int(10) UNSIGNED NOT NULL,
    `cart_id` int(10) UNSIGNED NOT NULL,
    `variant_id` int(10) UNSIGNED NOT NULL,
    `order_type` enum('rental','buy') NOT NULL,
    `quantity` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
    `rental_start_date` date DEFAULT NULL,
    `rental_end_date` date DEFAULT NULL,
    `added_at` timestamp NOT NULL DEFAULT current_timestamp()
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

  -- --------------------------------------------------------

  --
  -- Table structure for table `categories`
  --

  CREATE TABLE `categories` (
    `category_id` int(10) UNSIGNED NOT NULL,
    `category_name` varchar(100) NOT NULL,
    `category_type` enum('attire','craft','accessory','hybrid') NOT NULL DEFAULT 'hybrid',
    `description` varchar(500) DEFAULT NULL,
    `category_status` tinyint(1) NOT NULL DEFAULT 1,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

  --
  -- Dumping data for table `categories`
  --

  INSERT INTO `categories` (`category_id`, `category_name`, `category_type`, `description`, `category_status`, `created_at`, `updated_at`) VALUES
  (1, 'Iban Ngepan & Attire', 'attire', 'Traditional Iban ceremonial attire including Ngepan Indu, Marik Empang, and silver belts.', 1, '2026-12-09 04:38:12', '2026-12-09 04:38:12'),
  (2, 'Orang Ulu Ta\'a & Lavung', 'attire', 'Beaded Orang Ulu skirts (Ta\'a), velvet vests, and hornbill-feathered headgear.', 1, '2026-12-09 04:38:12', '2026-12-09 04:38:12'),
  (3, 'Bidayuh Traditional Attire', 'attire', 'Bidayuh ceremonial ensembles with striped woven skirts, brass coils, and beadwork.', 1, '2026-12-09 04:38:12', '2026-12-09 04:38:12'),
  (4, 'Sarawak Malay Songket & Keringkam', 'hybrid', 'Handwoven Sarawak Songket and gold-threaded Selendang Keringkam for rental or purchase.', 1, '2026-12-09 04:38:12', '2026-12-09 04:38:12'),
  (5, 'Pua Kumbu & Woven Textiles', 'craft', 'Authentic hand-dyed and backstrap-loomed Iban Pua Kumbu wall hangings and runners.', 1, '2026-12-09 04:38:12', '2026-12-09 04:38:12'),
  (6, 'Beadwork & Rattan Crafts', 'craft', 'Handmade Orang Ulu bead necklaces, Bidayuh tambok baskets, and woven rattan decor.', 1, '2026-12-09 04:38:12', '2026-12-09 04:38:12'),
  (7, 'Traditional Textiles', 'craft', 'Traditional Sarawak textiles and woven fabric products', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (8, 'Traditional Beadwork', 'craft', 'Traditional Sarawak beadwork and accessories', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (9, 'Rattan and Woven Crafts', 'craft', 'Traditional rattan and woven handicrafts', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (10, 'Wood Carvings', 'craft', 'Traditional Borneo wooden carvings and souvenirs', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06');

  -- --------------------------------------------------------

  --
  -- Table structure for table `orders`
  --

  CREATE TABLE `orders` (
    `order_id` int(10) UNSIGNED NOT NULL,
    `user_id` int(10) UNSIGNED NOT NULL,
    `order_number` varchar(30) NOT NULL,
    `order_status` enum('Cart','Pending Payment','Confirmed Processing','Completed','Cancelled','Failed') NOT NULL DEFAULT 'Pending Payment',
    `subtotal_amount` decimal(9,2) NOT NULL DEFAULT 0.00,
    `total_deposit` decimal(9,2) NOT NULL DEFAULT 0.00,
    `saved_shipping_address` varchar(300) NOT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

  --
  -- Dumping data for table `orders`
  --

  INSERT INTO `orders` (`order_id`, `user_id`, `order_number`, `order_status`, `subtotal_amount`, `total_deposit`, `saved_shipping_address`, `created_at`, `updated_at`) VALUES
  (1, 2, 'MELI-20261208-0001', 'Confirmed Processing', 375.00, 150.00, 'Dayang Nurul Aina, No. 28, Lorong Desa Ilmu 4, 94300 Kota Samarahan, Sarawak', '2026-12-09 04:38:12', '2026-12-09 04:38:12');

  -- --------------------------------------------------------

  --
  -- Table structure for table `order_items`
  --

  CREATE TABLE `order_items` (
    `order_item_id` int(10) UNSIGNED NOT NULL,
    `order_id` int(10) UNSIGNED NOT NULL,
    `variant_id` int(10) UNSIGNED NOT NULL,
    `order_type` enum('rental','buy') NOT NULL,
    `saved_product_name` varchar(100) NOT NULL,
    `saved_size` varchar(20) NOT NULL,
    `saved_unit_price` decimal(7,2) NOT NULL,
    `saved_deposit` decimal(7,2) NOT NULL DEFAULT 0.00,
    `quantity` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
    `line_total` decimal(9,2) NOT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

  --
  -- Dumping data for table `order_items`
  --

  INSERT INTO `order_items` (`order_item_id`, `order_id`, `variant_id`, `order_type`, `saved_product_name`, `saved_size`, `saved_unit_price`, `saved_deposit`, `quantity`, `line_total`) VALUES
  (1, 1, 2, 'rental', 'Ngepan Indu Iban Full Ceremonial Set', 'M', 120.00, 150.00, 1, 240.00),
  (2, 1, 10, 'buy', 'Orang Ulu Geometric Beaded Statement Necklace', 'One Size', 135.00, 0.00, 1, 135.00);

  -- --------------------------------------------------------

  --
  -- Table structure for table `payments`
  --

  CREATE TABLE `payments` (
    `payment_id` int(10) UNSIGNED NOT NULL,
    `order_id` int(10) UNSIGNED NOT NULL,
    `payment_method` enum('FPX Online Banking','DuitNow QR','Card','E-Wallet') NOT NULL,
    `amount_paid` decimal(9,2) NOT NULL,
    `payment_status` enum('Pending','Paid','Failed','Refunded') NOT NULL DEFAULT 'Pending',
    `transaction_reference` varchar(80) NOT NULL,
    `paid_at` timestamp NULL DEFAULT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

  --
  -- Dumping data for table `payments`
  --

  INSERT INTO `payments` (`payment_id`, `order_id`, `payment_method`, `amount_paid`, `payment_status`, `transaction_reference`, `paid_at`) VALUES
  (1, 1, 'FPX Online Banking', 525.00, 'Paid', 'FPX-MELI-88492011', '2026-12-09 04:38:12');

  -- --------------------------------------------------------

  --
  -- Table structure for table `products`
  --

  CREATE TABLE `products` (
    `product_id` int(10) UNSIGNED NOT NULL,
    `category_id` int(10) UNSIGNED NOT NULL,
    `product_name` varchar(100) NOT NULL,
    `product_type` enum('rental','retail','both') NOT NULL DEFAULT 'both',
    `material_details` varchar(255) DEFAULT NULL,
    `description` varchar(1000) DEFAULT NULL,
    `selling_price` decimal(7,2) DEFAULT NULL,
    `daily_rental_price` decimal(7,2) DEFAULT NULL,
    `security_deposit` decimal(7,2) NOT NULL DEFAULT 0.00,
    `image_path` varchar(255) DEFAULT 'assets/images/placeholder.jpg',
    `availability_status` tinyint(1) NOT NULL DEFAULT 1,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
  ) ;

  --
  -- Dumping data for table `products`
  --

  INSERT INTO `products` (`product_id`, `category_id`, `product_name`, `product_type`, `material_details`, `description`, `selling_price`, `daily_rental_price`, `security_deposit`, `image_path`, `availability_status`, `created_at`, `updated_at`) VALUES
  (1, 1, 'Ngepan Indu Iban Full Ceremonial Set', 'rental', 'Handwoven Kain Kebat, Marik Empang bead collar, Lampit silver belt, Sugu Tinggi headdress', 'Complete Iban women ceremonial attire for Gawai, weddings, and cultural events.', NULL, 120.00, 150.00, 'assets/images/products/ngepan_indu.jpg', 0, '2026-12-09 04:38:12', '2026-12-14 13:17:07'),
  (2, 2, 'Orang Ulu Beaded Ta\'a & Sapai Set', 'rental', 'Black velvet with glass seed bead motifs and hornbill feather Lavung', 'Intricately beaded Kenyah/Kayan ceremonial skirt and vest ensemble.', NULL, 110.00, 140.00, 'assets/images/products/orang_ulu_taa.jpg', 0, '2026-12-09 04:38:12', '2026-12-14 13:17:07'),
  (3, 3, 'Bidayuh Jagoi Ceremonial Ensemble', 'rental', 'Handwoven cotton Jomuh skirt, velvet blouse, and brass Porih coils', 'Traditional Bidayuh festive attire crafted with authentic red, black, and yellow trim.', NULL, 95.00, 120.00, 'assets/images/products/bidayuh_set.jpg', 0, '2026-12-09 04:38:12', '2026-12-14 13:17:07'),
  (4, 4, 'Selendang Keringkam Sarawak (Gold Thread)', 'both', 'Fine silk voile embroidered with gold-plated Keringkam ribbon', 'Heritage Sarawak Malay gold-embroidered headscarf available for event rental or heirloom purchase.', 850.00, 75.00, 100.00, 'assets/images/products/keringkam.jpg', 0, '2026-12-09 04:38:12', '2026-12-14 13:17:07'),
  (5, 5, 'Authentic Pua Kumbu Ceremonial Tapestry', 'retail', '100% hand-spun cotton with natural engkudu root dye', 'Traditional Iban ikat textile woven by master weavers in Kapit.', 420.00, NULL, 0.00, 'assets/images/products/pua_kumbu.jpg', 0, '2026-12-09 04:38:12', '2026-12-14 13:17:07'),
  (6, 6, 'Orang Ulu Geometric Beaded Statement Necklace', 'retail', 'Japanese glass seed beads on woven nylon cord', 'Hand-strung Lun Bawang and Kelabit geometric beadwork necklace.', 135.00, NULL, 0.00, 'assets/images/products/bead_necklace.jpg', 0, '2026-12-09 04:38:12', '2026-12-14 13:17:07'),
  (7, 6, 'Handwoven Bidayuh Tambok Basket', 'retail', 'Natural split rattan and bamboo bark', 'Traditional cylindrical Sarawakian carrying basket with intricate geometric plaiting.', 95.00, NULL, 0.00, 'assets/images/products/tambok_basket.jpg', 0, '2026-12-09 04:38:12', '2026-12-14 13:17:07'),
  (8, 9, 'Woven Rattan Storage Box', 'retail', 'Natural rattan', 'A woven storage box for organising household items.', 85.00, NULL, 0.00, 'assets/images/products/woven-rattan-storage-box.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (9, 9, 'Rattan Coaster Set', 'retail', 'Natural rattan', 'A handmade set of woven rattan coasters.', 30.00, NULL, 0.00, 'assets/images/products/rattan-coaster-set.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (10, 9, 'Bemban Woven Mat', 'retail', 'Natural bemban plant fibres', 'A traditional woven mat made using bemban-inspired weaving techniques.', 90.00, NULL, 0.00, 'assets/images/products/bemban-woven-mat.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (11, 9, 'Traditional Rattan Basket', 'retail', 'Natural rattan', 'A traditional woven basket suitable for storage and decoration.', 75.00, NULL, 0.00, 'assets/images/products/traditional-rattan-basket.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (12, 9, 'Penan Woven Handbag', 'retail', 'Natural rattan and woven fibres', 'A handmade handbag inspired by traditional Penan weaving.', 110.00, NULL, 0.00, 'assets/images/products/penan-woven-handbag.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (13, 8, 'Marik Empang Beaded Collar', 'retail', 'Glass beads and thread', 'A traditional-inspired decorative beaded collar.', 130.00, NULL, 0.00, 'assets/images/products/marik-empang-beaded-collar.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (14, 8, 'Orang Ulu Beaded Handbag', 'retail', 'Beads and woven fabric', 'A decorative handbag featuring Orang Ulu-inspired beadwork.', 160.00, NULL, 0.00, 'assets/images/products/orang-ulu-beaded-handbag.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (15, 8, 'Sarawak Beaded Earrings', 'retail', 'Glass beads and metal fittings', 'Lightweight earrings featuring traditional Sarawak-inspired beadwork.', 45.00, NULL, 0.00, 'assets/images/products/sarawak-beaded-earrings.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (16, 8, 'Traditional Beaded Bracelet', 'retail', 'Glass beads and thread', 'A decorative bracelet featuring traditional colourful bead patterns.', 35.00, NULL, 0.00, 'assets/images/products/traditional-beaded-bracelet.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (17, 8, 'Orang Ulu Beaded Necklace', 'retail', 'Glass beads and thread', 'A handmade necklace inspired by traditional Orang Ulu beadwork.', 95.00, NULL, 0.00, 'assets/images/products/orang-ulu-beaded-necklace.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (18, 7, 'Pua Kumbu Cushion Cover', 'retail', 'Woven textile fabric', 'A decorative cushion cover featuring Pua Kumbu-inspired patterns.', 85.00, NULL, 0.00, 'assets/images/products/pua-kumbu-cushion-cover.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (19, 7, 'Keringkam Embroidered Scarf', 'retail', 'Fabric with decorative embroidery', 'A traditional-inspired scarf featuring intricate Keringkam-style embroidery.', 150.00, NULL, 0.00, 'assets/images/products/keringkam-embroidered-scarf.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (20, 7, 'Songket Sarawak Shawl', 'retail', 'Songket woven fabric', 'A decorative Sarawak songket shawl featuring traditional woven patterns.', 180.00, NULL, 0.00, 'assets/images/products/songket-sarawak-shawl.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (21, 7, 'Pua Kumbu Table Runner', 'retail', 'Handwoven traditional textile', 'A traditional-inspired woven table runner for home decoration.', 120.00, NULL, 0.00, 'assets/images/products/pua-kumbu-table-runner.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (22, 7, 'Pua Kumbu Wall Hanging', 'retail', 'Handwoven traditional textile', 'A decorative wall hanging inspired by traditional Iban Pua Kumbu weaving.', 250.00, NULL, 0.00, 'assets/images/products/pua-kumbu-wall-hanging.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (23, 10, 'Borneo Motif Wooden Keychain', 'retail', 'Carved wood', 'A small wooden keychain featuring traditional Borneo-inspired motifs.', 18.00, NULL, 0.00, 'assets/images/products/borneo-motif-wooden-keychain.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (24, 10, 'Traditional Wooden Sape Miniature', 'both', 'Carved wood', 'A miniature decorative representation of the traditional Sape instrument.', 100.00, 38.00, 0.00, 'assets/images/products/traditional-wooden-sape-miniature.jpg', 1, '2026-12-14 13:17:06', '2026-12-21 09:40:58'),
  (25, 10, 'Orang Ulu Wooden Wall Panel', 'retail', 'Carved wood', 'A decorative wooden wall panel featuring Orang Ulu-inspired motifs.', 220.00, NULL, 0.00, 'assets/images/products/orang-ulu-wooden-wall-panel.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (26, 10, 'Miniature Terabai Shield', 'retail', 'Carved wood', 'A miniature decorative piece inspired by the traditional Terabai shield.', 95.00, NULL, 0.00, 'assets/images/products/miniature-terabai-shield.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06'),
  (27, 10, 'Wooden Hornbill Sculpture', 'retail', 'Carved wood', 'A decorative wooden sculpture inspired by the Borneo hornbill.', 180.00, NULL, 0.00, 'assets/images/products/wooden-hornbill-sculpture.jpg', 1, '2026-12-14 13:17:06', '2026-12-14 13:17:06');

  -- --------------------------------------------------------

  --
  -- Table structure for table `product_variants`
  --

  CREATE TABLE `product_variants` (
    `variant_id` int(10) UNSIGNED NOT NULL,
    `product_id` int(10) UNSIGNED NOT NULL,
    `item_code` varchar(50) NOT NULL,
    `size_label` varchar(20) NOT NULL DEFAULT 'One Size',
    `stock_quantity` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
    `stock_category` enum('rental','retail') NOT NULL,
    `variant_status` tinyint(1) NOT NULL DEFAULT 1
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

  --
  -- Dumping data for table `product_variants`
  --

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
  (11, 7, 'BDY-TMB-OS-RTL', 'One Size', 8, 'retail', 1),
  (12, 8, 'MELI-RW-005', 'One Size', 8, 'retail', 1),
  (13, 9, 'MELI-RW-004', 'One Size', 15, 'retail', 1),
  (14, 10, 'MELI-RW-003', 'One Size', 6, 'retail', 1),
  (15, 11, 'MELI-RW-002', 'One Size', 8, 'retail', 1),
  (16, 12, 'MELI-RW-001', 'One Size', 7, 'retail', 1),
  (17, 13, 'MELI-BW-005', 'One Size', 6, 'retail', 1),
  (18, 14, 'MELI-BW-004', 'One Size', 5, 'retail', 1),
  (19, 15, 'MELI-BW-003', 'One Size', 10, 'retail', 1),
  (20, 16, 'MELI-BW-002', 'One Size', 12, 'retail', 1),
  (21, 17, 'MELI-BW-001', 'One Size', 8, 'retail', 1),
  (22, 18, 'MELI-TX-005', 'One Size', 10, 'retail', 1),
  (23, 19, 'MELI-TX-004', 'One Size', 7, 'retail', 1),
  (24, 20, 'MELI-TX-003', 'One Size', 6, 'retail', 1),
  (25, 21, 'MELI-TX-002', 'One Size', 8, 'retail', 1),
  (26, 22, 'MELI-TX-001', 'One Size', 5, 'retail', 1),
  (27, 23, 'MELI-WC-005', 'One Size', 20, 'retail', 1),
  (28, 24, 'MELI-WC-004', 'One Size', 6, 'retail', 1),
  (29, 25, 'MELI-WC-003', 'One Size', 4, 'retail', 1),
  (30, 26, 'MELI-WC-002', 'One Size', 7, 'retail', 1),
  (31, 27, 'MELI-WC-001', 'One Size', 5, 'retail', 1);

  -- --------------------------------------------------------

  --
  -- Table structure for table `rental_bookings`
  --

  CREATE TABLE `rental_bookings` (
    `booking_id` int(10) UNSIGNED NOT NULL,
    `order_item_id` int(10) UNSIGNED NOT NULL,
    `rental_start_date` date NOT NULL,
    `rental_end_date` date NOT NULL,
    `buffer_end_date` date NOT NULL,
    `booking_status` enum('Reserved','Dispatched','Active','Returned','Overdue') NOT NULL DEFAULT 'Reserved',
    `penalty_fee` decimal(7,2) NOT NULL DEFAULT 0.00,
    `returned_at` timestamp NULL DEFAULT NULL
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

  --
  -- Dumping data for table `rental_bookings`
  --

  INSERT INTO `rental_bookings` (`booking_id`, `order_item_id`, `rental_start_date`, `rental_end_date`, `buffer_end_date`, `booking_status`, `penalty_fee`, `returned_at`) VALUES
  (1, 1, '2026-12-12', '2026-12-13', '2026-12-16', 'Reserved', 0.00, NULL);

  -- --------------------------------------------------------

  --
  -- Table structure for table `users`
  --

  CREATE TABLE `users` (
    `user_id` int(10) UNSIGNED NOT NULL,
    `full_name` varchar(100) NOT NULL,
    `email` varchar(100) NOT NULL,
    `contact_number` varchar(20) NOT NULL,
    `delivery_address` varchar(200) NOT NULL,
    `postcode` char(5) NOT NULL,
    `city` varchar(80) NOT NULL,
    `state` varchar(60) NOT NULL,
    `password` varchar(255) NOT NULL,
    `role` enum('member','admin') NOT NULL DEFAULT 'member',
    `account_status` tinyint(1) NOT NULL DEFAULT 1,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp()
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

  --
  -- Dumping data for table `users`
  --

INSERT INTO `users` (`user_id`, `full_name`, `email`, `contact_number`, `delivery_address`, `postcode`, `city`, `state`, `password`, `role`, `account_status`, `created_at`) VALUES
(1, 'Meli Store Admin', 'admin@meli.my', '082-550101', 'Lot 14, Jalan Main Bazaar', '93000', 'Kuching', 'Sarawak', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, '2026-12-09 04:38:12'),
(2, 'Dayang Nurul Aina', 'member@meli.my', '013-8124490', 'No. 28, Lorong Desa Ilmu 4', '94300', 'Kota Samarahan', 'Sarawak', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'member', 1, '2026-12-09 04:38:12');

  --
  -- Indexes for dumped tables
  --

  --
  -- Indexes for table `admin_audit_logs`
  --
  ALTER TABLE `admin_audit_logs`
    ADD PRIMARY KEY (`audit_id`),
    ADD KEY `idx_audit_admin` (`admin_id`);

  --
  -- Indexes for table `carts`
  --
  ALTER TABLE `carts`
    ADD PRIMARY KEY (`cart_id`),
    ADD UNIQUE KEY `uk_carts_session` (`session_id`),
    ADD UNIQUE KEY `uk_carts_user` (`user_id`);

  --
  -- Indexes for table `cart_items`
  --
  ALTER TABLE `cart_items`
    ADD PRIMARY KEY (`cart_item_id`),
    ADD KEY `idx_cart_items_cart` (`cart_id`),
    ADD KEY `idx_cart_items_variant` (`variant_id`);

  --
  -- Indexes for table `categories`
  --
  ALTER TABLE `categories`
    ADD PRIMARY KEY (`category_id`),
    ADD UNIQUE KEY `uk_categories_name` (`category_name`);

  --
  -- Indexes for table `orders`
  --
  ALTER TABLE `orders`
    ADD PRIMARY KEY (`order_id`),
    ADD UNIQUE KEY `uk_orders_number` (`order_number`),
    ADD KEY `idx_orders_user` (`user_id`);

  --
  -- Indexes for table `order_items`
  --
  ALTER TABLE `order_items`
    ADD PRIMARY KEY (`order_item_id`),
    ADD KEY `idx_order_items_order` (`order_id`),
    ADD KEY `idx_order_items_variant` (`variant_id`);

  --
  -- Indexes for table `payments`
  --
  ALTER TABLE `payments`
    ADD PRIMARY KEY (`payment_id`),
    ADD UNIQUE KEY `uk_payments_order` (`order_id`),
    ADD UNIQUE KEY `uk_payments_tx_ref` (`transaction_reference`);

  --
  -- Indexes for table `products`
  --
  ALTER TABLE `products`
    ADD PRIMARY KEY (`product_id`),
    ADD KEY `idx_products_category` (`category_id`);

  --
  -- Indexes for table `product_variants`
  --
  ALTER TABLE `product_variants`
    ADD PRIMARY KEY (`variant_id`),
    ADD UNIQUE KEY `uk_variants_item_code` (`item_code`),
    ADD KEY `idx_variants_product` (`product_id`);

  --
  -- Indexes for table `rental_bookings`
  --
  ALTER TABLE `rental_bookings`
    ADD PRIMARY KEY (`booking_id`),
    ADD UNIQUE KEY `uk_bookings_order_item` (`order_item_id`);

  --
  -- Indexes for table `users`
  --
  ALTER TABLE `users`
    ADD PRIMARY KEY (`user_id`),
    ADD UNIQUE KEY `uk_users_email` (`email`);

  --
  -- AUTO_INCREMENT for dumped tables
  --

  --
  -- AUTO_INCREMENT for table `admin_audit_logs`
  --
  ALTER TABLE `admin_audit_logs`
    MODIFY `audit_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

  --
  -- AUTO_INCREMENT for table `carts`
  --
  ALTER TABLE `carts`
    MODIFY `cart_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

  --
  -- AUTO_INCREMENT for table `cart_items`
  --
  ALTER TABLE `cart_items`
    MODIFY `cart_item_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

  --
  -- AUTO_INCREMENT for table `categories`
  --
  ALTER TABLE `categories`
    MODIFY `category_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

  --
  -- AUTO_INCREMENT for table `orders`
  --
  ALTER TABLE `orders`
    MODIFY `order_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

  --
  -- AUTO_INCREMENT for table `order_items`
  --
  ALTER TABLE `order_items`
    MODIFY `order_item_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

  --
  -- AUTO_INCREMENT for table `payments`
  --
  ALTER TABLE `payments`
    MODIFY `payment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

  --
  -- AUTO_INCREMENT for table `products`
  --
 ALTER TABLE `products`
  MODIFY `product_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

  --
  -- AUTO_INCREMENT for table `product_variants`
  --
  ALTER TABLE `product_variants`
    MODIFY `variant_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

  --
  -- AUTO_INCREMENT for table `rental_bookings`
  --
  ALTER TABLE `rental_bookings`
    MODIFY `booking_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

  --
  -- AUTO_INCREMENT for table `users`
  --
  ALTER TABLE `users`
    MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

  --
  -- Constraints for dumped tables
  --

  --
  -- Constraints for table `admin_audit_logs`
  --
  ALTER TABLE `admin_audit_logs`
    ADD CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

  --
  -- Constraints for table `carts`
  --
  ALTER TABLE `carts`
    ADD CONSTRAINT `fk_carts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE;

  --
  -- Constraints for table `cart_items`
  --
  ALTER TABLE `cart_items`
    ADD CONSTRAINT `fk_cart_items_cart` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`cart_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    ADD CONSTRAINT `fk_cart_items_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`variant_id`) ON UPDATE CASCADE;

  --
  -- Constraints for table `orders`
  --
  ALTER TABLE `orders`
    ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

  --
  -- Constraints for table `order_items`
  --
  ALTER TABLE `order_items`
    ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    ADD CONSTRAINT `fk_order_items_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`variant_id`) ON UPDATE CASCADE;

  --
  -- Constraints for table `payments`
  --
  ALTER TABLE `payments`
    ADD CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE;

  --
  -- Constraints for table `products`
  --
  ALTER TABLE `products`
    ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON UPDATE CASCADE;

  --
  -- Constraints for table `product_variants`
  --
  ALTER TABLE `product_variants`
    ADD CONSTRAINT `fk_variants_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE;

  --
  -- Constraints for table `rental_bookings`
  --
  ALTER TABLE `rental_bookings`
    ADD CONSTRAINT `fk_bookings_order_item` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`order_item_id`) ON DELETE CASCADE ON UPDATE CASCADE;
  COMMIT;

  /*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
  /*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
  /*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
