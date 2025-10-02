-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 15, 2025 at 12:38 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `auto_parts_shop`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`) VALUES
(1, 'Brake System'),
(2, 'Engine'),
(3, 'Suspension');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(120) NOT NULL,
  `body` varchar(500) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `buyer_id` int(10) UNSIGNED NOT NULL,
  `seller_id` int(10) UNSIGNED NOT NULL,
  `status` enum('pending','confirmed','packed','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `shipping_method` varchar(100) DEFAULT NULL,
  `shipping_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `shipping_tracking` varchar(100) DEFAULT NULL,
  `shipping_address` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `payment_method` enum('COD','Bank') NOT NULL DEFAULT 'COD',
  `payment_ref` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `buyer_id`, `seller_id`, `status`, `subtotal`, `shipping_method`, `shipping_fee`, `total`, `shipping_tracking`, `shipping_address`, `created_at`, `payment_method`, `payment_ref`) VALUES
(1, 2, 0, 'pending', 399.00, 'Standard', 0.00, 399.00, NULL, 'manila', '2025-08-26 09:19:39', 'COD', NULL),
(2, 2, 4, 'shipped', 3500.00, 'Standard', 0.00, 3500.00, NULL, 'the university of manila', '2025-08-26 09:28:24', 'COD', NULL),
(3, 2, 0, 'pending', 1499.00, 'Standard', 0.00, 1499.00, NULL, 'manila', '2025-08-26 17:13:39', 'COD', NULL),
(4, 2, 4, 'pending', 3500.00, 'Standard', 0.00, 3500.00, NULL, 'Quezon city', '2025-08-26 17:14:07', 'COD', NULL),
(5, 2, 4, 'pending', 3500.00, 'Standard', 0.00, 3500.00, NULL, 'mANILA', '2025-08-26 17:15:12', 'COD', NULL),
(6, 2, 4, 'pending', 3500.00, 'Standard', 0.00, 3500.00, NULL, 'MANILA', '2025-08-26 17:15:47', 'COD', NULL),
(7, 2, 4, 'pending', 3500.00, 'Standard', 0.00, 3500.00, NULL, 'manila', '2025-08-26 17:17:35', 'COD', NULL),
(8, 2, 4, 'packed', 3500.00, 'Standard', 0.00, 3500.00, 'qw43424232423', 'manila', '2025-08-26 17:22:11', 'COD', NULL),
(9, 2, 0, 'pending', 399.00, 'Standard', 0.00, 399.00, NULL, 'eyy tondo', '2025-08-26 17:45:52', 'COD', NULL),
(10, 2, 0, 'pending', 1499.00, 'Standard', 0.00, 1499.00, NULL, 'red sea', '2025-08-30 15:53:57', 'COD', NULL),
(11, 2, 0, 'pending', 1499.00, 'Standard', 0.00, 1499.00, NULL, 'manila', '2025-08-31 11:01:01', 'COD', NULL),
(12, 2, 4, 'pending', 3500.00, 'J& T', 200.00, 3700.00, 'qw43424232423', 'manila', '2025-08-31 11:18:09', 'Bank', 'pauWHD;AHWDLhddwdwadAW'),
(13, 5, 4, 'pending', 3500.00, 'J& T', 200.00, 3700.00, 'qw43424232423', 'sss qc', '2025-08-31 13:23:55', 'Bank', 'pauWHD;AHWDLhddwdwadAW'),
(14, 5, 4, 'delivered', 67000.00, 'HOOD', 400.00, 67400.00, '2312324344335442', 'manila tondo', '2025-08-31 15:27:14', 'COD', NULL),
(15, 5, 0, 'cancelled', 1499.00, 'Standard', 0.00, 1499.00, NULL, 'tondo j', '2025-08-31 18:15:29', 'COD', NULL),
(16, 2, 4, 'pending', 1499.00, 'J& T', 200.00, 1699.00, NULL, 'wonderland', '2025-09-07 22:10:14', 'Bank', NULL),
(17, 5, 4, 'pending', 3500.00, 'HOOD', 400.00, 3900.00, NULL, 'adADad manila', '2025-09-14 15:52:30', '', ';iyhliuhli');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `sku` varchar(64) DEFAULT NULL,
  `name` varchar(120) DEFAULT NULL,
  `qty` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `sku`, `name`, `qty`, `price`) VALUES
(1, 1, 2, 'ENG-0002', 'Oil Filter - VTEC', 1, 399.00),
(2, 2, 12, 'SKU-09C22B61', 'eyy', 1, 3500.00),
(3, 3, 1, 'BRK-0001', 'Front Brake Pads', 1, 1499.00),
(4, 4, 12, 'SKU-09C22B61', 'eyy', 1, 3500.00),
(5, 5, 12, 'SKU-09C22B61', 'eyy', 1, 3500.00),
(6, 6, 12, 'SKU-09C22B61', 'eyy', 1, 3500.00),
(7, 7, 12, 'SKU-09C22B61', 'eyy', 1, 3500.00),
(8, 8, 12, 'SKU-09C22B61', 'eyy', 1, 3500.00),
(9, 9, 2, 'ENG-0002', 'Oil Filter - VTEC', 1, 399.00),
(10, 10, 1, 'BRK-0001', 'Front Brake Pads', 1, 1499.00),
(11, 11, 1, 'BRK-0001', 'Front Brake Pads', 1, 1499.00),
(12, 12, 12, 'SKU-09C22B61', 'eyy', 1, 3500.00),
(13, 13, 12, 'SKU-09C22B61', 'eyy', 1, 3500.00),
(14, 14, 9, 'SKU-1E56977F', 'bunot', 1, 67000.00),
(15, 15, 1, 'BRK-0001', 'Front Brake Pads', 1, 1499.00),
(16, 16, 1, 'BRK-0001', 'Front Brake Pads', 1, 1499.00),
(17, 17, 12, 'SKU-09C22B61', 'eyy', 1, 3500.00);

-- --------------------------------------------------------

--
-- Table structure for table `order_messages`
--

CREATE TABLE `order_messages` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_messages`
--

INSERT INTO `order_messages` (`id`, `order_id`, `sender_id`, `body`, `created_at`) VALUES
(1, 16, 4, 'hello confirmation for the  order', '2025-09-07 22:15:22'),
(2, 15, 5, 'hi where is my order', '2025-09-14 08:49:11'),
(3, 14, 5, 'hi where is my order', '2025-09-14 08:50:02'),
(4, 16, 2, 'hi where is my order', '2025-09-14 08:51:52'),
(5, 16, 4, 'wala naaaa', '2025-09-14 08:57:11'),
(6, 16, 4, 'itfiytfjuytdfuytdytrsyershghfkjygkyjugkjgfkjfikyufjytfjtf', '2025-09-14 15:49:53'),
(7, 17, 4, 'heyyy', '2025-09-14 15:53:15'),
(8, 17, 5, 'miss you', '2025-09-14 16:14:06');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `token_hash`, `expires_at`, `used_at`, `created_at`) VALUES
(1, 2, 'f0b9bf6f656d913d33c4f7eee0e59d06fb1cc63763c1c3022863edf282e86f8f', '2025-08-25 15:50:51', NULL, '2025-08-25 06:50:51'),
(2, 2, 'af9ccb5ce3fe6083bf7803695cc51d963ce3135c2fbf03b9c4e3e0562a74fae2', '2025-08-25 15:52:05', '2025-08-25 14:53:50', '2025-08-25 06:52:05'),
(3, 1, '39e0d85d8a6bab789cc0092fada1658567a36c22e971b9a3e46dfaf757887e74', '2025-08-25 16:22:47', '2025-08-25 15:23:01', '2025-08-25 07:22:47'),
(4, 5, 'b83a0f779c68206e3951a218c36b244929cf00465a7f3979f5586bbfe08adae1', '2025-08-30 23:19:49', NULL, '2025-08-30 14:19:49'),
(5, 5, '690f1adb62494db3fdf2f64b2e8ca43b0caf6b9082d5b7d0df65ac3043c4acbd', '2025-09-01 00:22:23', NULL, '2025-08-31 15:22:23'),
(6, 5, '03c751fa8ae233809a3a33c32007acc34cddc1b3b98a42eb0b058035f736906d', '2025-09-01 04:17:34', NULL, '2025-08-31 19:17:34'),
(7, 5, '1bd5eb7f62ef329dce65b12b60452a92a3ee313d070b9a076c16f00915c51e55', '2025-09-01 04:21:09', NULL, '2025-08-31 19:21:09'),
(8, 5, 'bc4f94d763edf710159e8a7ad93ede080e47336476835af7f58e873c5358a94d', '2025-09-01 04:44:51', NULL, '2025-08-31 19:44:51'),
(9, 5, 'b10d8db738fb4ed31de9c8241ee551179553405960c0b6ec1b48fc5177ee8f29', '2025-09-01 04:45:17', NULL, '2025-08-31 19:45:17'),
(10, 5, '5f39eefedc969aa21ca78e24a734978625a3a99464c310d2aba02dfc179e8cc1', '2025-09-01 04:55:49', NULL, '2025-08-31 19:55:49'),
(11, 3, '27ce72a502f5ff68c43ac31933266f98b8f5d95090fa71e12522e6060323b34d', '2025-09-01 04:56:07', NULL, '2025-08-31 19:56:07'),
(12, 3, 'f01d3f91f43dc70f1bbdc42768dcc82f3598194b2326791ea1262b8acd50dbf7', '2025-09-01 05:00:25', NULL, '2025-08-31 20:00:25'),
(13, 3, '7a1f56114eb6df33c4e2292b2538fea44a8b841e581cbcf0d209485a84eb5202', '2025-09-01 05:01:01', NULL, '2025-08-31 20:01:01'),
(14, 3, 'a5476ed83f274792c62b7b1f1af1169edb0d8230b2ad8bc6b7fb101a376175de', '2025-09-01 05:18:02', NULL, '2025-08-31 20:18:02'),
(15, 3, '0cb62008c005992e7901754958d9779f5d5d64f7a9e6725f50392e9b08005a8a', '2025-09-01 05:19:27', NULL, '2025-08-31 20:19:27'),
(16, 2, '62a2e72c6d16cccccf811f4b7695a66913e12a5e15878ce24fd296730e376e46', '2025-09-01 05:20:30', NULL, '2025-08-31 20:20:30'),
(17, 2, 'd822d5d4d915613c8443f7b84c5b64f91aa26483cf6b8fd11b7684ffa4962353', '2025-09-01 05:21:39', NULL, '2025-08-31 20:21:39'),
(18, 2, '679dcd0709639cc8a85b1ec38a7a154f86cd3e0ad33be7432feefbbaae059c62', '2025-09-01 05:21:49', NULL, '2025-08-31 20:21:49'),
(19, 2, '9a2086e1f6ab7c57e01889ce3c0c74ae2890545de0fbdc39562083785f4b0f54', '2025-09-01 05:30:11', NULL, '2025-08-31 20:30:11'),
(20, 2, '45c74960ba4ad7c1a64402d5d4e7c86d2776b0b9eaa462ef05becd859cf41a07', '2025-09-01 05:36:17', NULL, '2025-08-31 20:36:17'),
(21, 2, '8aa553a18f9936d7841c5f8b149f1c16c9d3acca49b781f9989471452c28a3fd', '2025-09-01 05:36:30', NULL, '2025-08-31 20:36:30'),
(22, 2, 'b281184033de1877438427583cd0cf6f9ee580e526b9ff627e60c7bb26a5ac54', '2025-09-01 05:55:35', NULL, '2025-08-31 20:55:35'),
(23, 2, 'd4edd8453ab1a11f79837a6084c2356ad30a5b7874b8b2382d2cdafcfae8d863', '2025-09-01 05:59:34', NULL, '2025-08-31 20:59:34'),
(24, 2, '6ce873b20d2088d168ca89f1562b8e29254bcb2ca1f2490de47a258ff50aeab9', '2025-09-01 05:59:40', NULL, '2025-08-31 20:59:40'),
(25, 2, 'a8a585b48926e231ebf9c92d1a19b659116664bb441d0290fe75f84c2308bb4a', '2025-09-01 06:01:20', NULL, '2025-08-31 21:01:20'),
(26, 2, '307958513ed128077ae0c0eeb9c8ac875a885f83007888fbaf3c023cc06db1d3', '2025-09-01 06:26:59', NULL, '2025-08-31 21:26:59'),
(27, 2, 'e35fc675ae8fc6e34937d6e0c1e6b3bd6c917d9eeb878604adaf5766c792f93f', '2025-09-01 06:28:31', NULL, '2025-08-31 21:28:31'),
(28, 2, 'e0938c081d4a7a253a7df4c628d35580d8e6aac6b1e78750237bc56238186e5a', '2025-09-01 06:32:04', NULL, '2025-08-31 21:32:04'),
(29, 2, '406440dd9a4fd81453c3c3574d7d69d808e7f983981bb31d4bacba4d869b7a96', '2025-09-01 06:33:04', NULL, '2025-08-31 21:33:04'),
(30, 2, '35e9f6b5c6298f8f2b760847c021f00e89a176e195d3e9bd8c4f50c68534ebf7', '2025-09-01 06:33:08', NULL, '2025-08-31 21:33:08'),
(31, 2, 'd5f8b27e310b8a8ccc5380fb6c15058c0a5a606163106741e6b44528cb224cab', '2025-09-01 07:01:46', NULL, '2025-08-31 22:01:46'),
(32, 2, 'cbb01b52c599db0a5b4efcd223b18b9935da3c707d7eb6b7c34a7f9c48c07e41', '2025-09-01 07:03:41', NULL, '2025-08-31 22:03:41'),
(33, 2, '8e27d9ab1f4a93c93fec8d847f6433edbd4e837240b1737cc4cc22d5c7303ccc', '2025-09-01 07:03:47', NULL, '2025-08-31 22:03:47'),
(34, 2, '04815cf1dc7f1dd2710be718bf02c248130ebdae17b0f10651a7c3b8ca899dda', '2025-09-01 07:04:40', NULL, '2025-08-31 22:04:40'),
(35, 2, 'fd5d12b9b8016bf416ee136f3548bcb17c5e65010c7bfd7395e8a80f77a09c46', '2025-09-01 07:04:42', NULL, '2025-08-31 22:04:42'),
(36, 2, 'bc857010e7903828ed23bba4d82f50546ef2e00fa2a048cdfb5936580df019a2', '2025-09-01 07:08:25', NULL, '2025-08-31 22:08:25'),
(37, 2, 'dccd731e6c643ea13d417b77b0c99a064c1300efb3678056fee25f680cf11973', '2025-09-01 07:15:14', NULL, '2025-08-31 22:15:14'),
(38, 2, '2847802313416fde647dba313c673ad396ae2145093349d6b26ebc5121cc178a', '2025-09-01 07:15:21', NULL, '2025-08-31 22:15:21'),
(39, 2, '458ade8436bf4fe36b0bbe76de2a4992adaa1dd8d4d526b5615287364bff955a', '2025-09-01 07:20:00', NULL, '2025-08-31 22:20:00'),
(40, 2, '9031a081fdbac3136f2b03709a4e80882c0f6adf732f1a246c2d6c603dde402c', '2025-09-01 07:20:04', NULL, '2025-08-31 22:20:04'),
(41, 2, '3b6f8edacdd18839e173206d7b6c743840c3f28423619221afd0a32731c8d702', '2025-09-01 07:20:49', NULL, '2025-08-31 22:20:49'),
(42, 2, '40c65be18d31023924cb0fc529860ab727fb50394de7a3efc49b37bb84c04b8e', '2025-09-03 07:48:50', NULL, '2025-09-02 22:48:50'),
(43, 2, '81639b18073924c0a310baa1d768f7f03b13d438c18d4573bab7a34f28a32778', '2025-09-03 07:54:38', NULL, '2025-09-02 22:54:38'),
(44, 2, '462c8800821fdf34f427ddad32091388e4843456c0612c8cea23817a76837035', '2025-09-15 07:26:04', NULL, '2025-09-14 22:26:04'),
(45, 2, '4e3bd9bc75ea971889323760d46fbd96447f7f1fde517a201607411fe33f5c3f', '2025-09-15 07:26:47', NULL, '2025-09-14 22:26:47');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `seller_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sku` varchar(64) NOT NULL,
  `name` varchar(120) NOT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `seller_id`, `sku`, `name`, `category_id`, `description`, `price`, `stock`, `status`, `is_active`, `created_at`, `updated_at`) VALUES
(1, NULL, 'BRK-0001', 'Front Brake Pads', 1, NULL, 1499.00, 8, 'approved', 1, '2025-08-25 08:03:36', '2025-09-07 22:10:14'),
(2, NULL, 'ENG-0002', 'Oil Filter - VTEC', 2, NULL, 399.00, 28, 'approved', 1, '2025-08-25 08:03:36', '2025-08-26 17:45:52'),
(12, 4, 'SKU-09C22B61', 'eyy', 1, 'trial eyy', 3500.00, 291, 'approved', 1, '2025-08-25 23:17:55', '2025-09-14 15:52:30'),
(13, 4, 'SKU-DC0A3783', 'HOOD2', 3, 'eyy', 44.00, 23423, 'approved', 1, '2025-08-25 23:20:36', '2025-08-31 14:03:38'),
(14, 4, 'SKU-1AECA36C', 'Girly', 2, 'makina', 500000.00, 9, 'approved', 1, '2025-08-31 15:14:30', '2025-08-31 15:14:56'),
(15, 4, 'SKU-ABB62BCD', 'magic', 3, 'ewan', 3500.00, 555, 'rejected', 1, '2025-08-31 15:29:06', '2025-08-31 15:36:20');

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `url` varchar(255) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_images`
--

INSERT INTO `product_images` (`id`, `product_id`, `url`, `is_primary`) VALUES
(1, 12, '/rico/public/uploads/44d580cc4f5dc1ec.jpg', 1),
(2, 13, '/rico/public/uploads/4986e15c27a92e8d.jpg', 1),
(3, 14, '/rico/public/uploads/6c85e56792531cfb.jpg', 1),
(4, 15, '/rico/public/uploads/96d554bec027c0c3.jpg', 1);

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `name` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`) VALUES
(1, 'admin'),
(4, 'customer'),
(2, 'manager'),
(3, 'seller');

-- --------------------------------------------------------

--
-- Table structure for table `seller_payment_qr`
--

CREATE TABLE `seller_payment_qr` (
  `id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `label` varchar(80) NOT NULL DEFAULT 'QR Payment',
  `qr_url` varchar(255) NOT NULL,
  `instructions` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `seller_payment_qr`
--

INSERT INTO `seller_payment_qr` (`id`, `seller_id`, `label`, `qr_url`, `instructions`, `is_active`, `updated_at`) VALUES
(1, 4, 'QR Payment', '/rico/public/uploads/cdf6797d7fc9abe6.jpg', 'gcash', 1, '2025-09-14 10:03:04');

-- --------------------------------------------------------

--
-- Table structure for table `seller_payouts`
--

CREATE TABLE `seller_payouts` (
  `id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `note` varchar(200) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `seller_payouts`
--

INSERT INTO `seller_payouts` (`id`, `seller_id`, `amount`, `note`, `created_at`) VALUES
(1, 4, 6700.00, 'bayad', '2025-08-31 15:34:59');

-- --------------------------------------------------------

--
-- Table structure for table `seller_shipping_methods`
--

CREATE TABLE `seller_shipping_methods` (
  `id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `seller_shipping_methods`
--

INSERT INTO `seller_shipping_methods` (`id`, `seller_id`, `name`, `fee`, `is_active`) VALUES
(1, 5, 'LBC', 150.00, 1),
(2, 5, 'J&T', 120.00, 1),
(3, 5, 'LBC', 150.00, 1),
(4, 5, 'J&T', 120.00, 1),
(5, 4, 'LBC', 500.00, 1),
(6, 4, 'J& T', 200.00, 1),
(7, 4, 'HOOD', 400.00, 1),
(8, 4, 'lallamove', 900.00, 1);

-- --------------------------------------------------------

--
-- Table structure for table `shipping_methods`
--

CREATE TABLE `shipping_methods` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `shipping_methods`
--

INSERT INTO `shipping_methods` (`id`, `name`) VALUES
(3, 'Grab Express'),
(2, 'J&T'),
(1, 'LBC');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `full_name` varchar(60) NOT NULL,
  `email` varchar(254) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role_id` tinyint(3) UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `default_address` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `role_id`, `is_active`, `created_at`, `updated_at`, `default_address`) VALUES
(1, 'Site Admin', 'admin@example.com', '09171234567', '$2y$10$cvA62J69UutpcFJtn/hd0O6fJF3KxSfyGHXWnD9g5qtn6vNne4dl2', 1, 1, '2025-08-25 05:55:54', '2025-08-25 07:23:01', NULL),
(2, 'agatha fransisco', 'chrisvaleza33@gmail.com', '0955441202', '$2y$10$SOv790SqENkv3O.S7OZJv.EpHRCnKKBHes6.QDVlGDWfn.2i9Na8W', 4, 1, '2025-08-25 06:49:29', '2025-08-31 14:49:14', 'wonderland'),
(3, 'cayde', 'chrisvaleza2@gmail.com', '', '$2y$10$XWJKPz5zDvnzr3YtEIXcnOKSBaXeXWs3YiKvNpIDKGqL.y6uvH8Ym', 2, 1, '2025-08-25 08:57:39', NULL, NULL),
(4, 'khristine Garcia', 'bitedynamites@gmail.com', '', '$2y$10$od3qzKE35nLTvMdusZUzn.IF2tObgFffuq96JknIuxtAjPZps9OJi', 3, 1, '2025-08-25 11:23:58', NULL, NULL),
(5, 'Johndeljaicten9@gmail.com', 'Johndeljaicten9@gmail.com', '+6395544140444', '$2y$10$Jj5I44XJMd6tJnnk0lebju/0Wp8XCKoeaHz54UxdAWnU/3ENEnCzq', 4, 1, '2025-08-30 14:19:27', '2025-08-31 15:23:37', 'tondo');

-- --------------------------------------------------------

--
-- Table structure for table `wallet_accounts`
--

CREATE TABLE `wallet_accounts` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `wallet_transactions`
--

CREATE TABLE `wallet_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `type` enum('credit','debit') NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `order_messages`
--
ALTER TABLE `order_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_created` (`order_id`,`created_at`),
  ADD KEY `idx_sender` (`sender_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_user_token` (`user_id`,`token_hash`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `seller_id` (`seller_id`);

--
-- Indexes for table `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `seller_payment_qr`
--
ALTER TABLE `seller_payment_qr`
  ADD PRIMARY KEY (`id`),
  ADD KEY `seller_id` (`seller_id`,`is_active`);

--
-- Indexes for table `seller_payouts`
--
ALTER TABLE `seller_payouts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `seller_shipping_methods`
--
ALTER TABLE `seller_shipping_methods`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `shipping_methods`
--
ALTER TABLE `shipping_methods`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `uniq_users_email` (`email`),
  ADD KEY `fk_users_role` (`role_id`);

--
-- Indexes for table `wallet_accounts`
--
ALTER TABLE `wallet_accounts`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `order_messages`
--
ALTER TABLE `order_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `seller_payment_qr`
--
ALTER TABLE `seller_payment_qr`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `seller_payouts`
--
ALTER TABLE `seller_payouts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `seller_shipping_methods`
--
ALTER TABLE `seller_shipping_methods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `shipping_methods`
--
ALTER TABLE `shipping_methods`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  ADD CONSTRAINT `products_ibfk_2` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);

--
-- Constraints for table `wallet_accounts`
--
ALTER TABLE `wallet_accounts`
  ADD CONSTRAINT `wallet_accounts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wallet_transactions`
--
ALTER TABLE `wallet_transactions`
  ADD CONSTRAINT `wallet_transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
