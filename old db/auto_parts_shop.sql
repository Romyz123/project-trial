-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 28, 2025 at 12:34 AM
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
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `buyer_id`, `seller_id`, `status`, `subtotal`, `shipping_method`, `shipping_fee`, `total`, `shipping_tracking`, `shipping_address`, `created_at`) VALUES
(1, 2, 0, 'pending', 399.00, 'Standard', 0.00, 399.00, NULL, 'manila', '2025-08-26 09:19:39'),
(2, 2, 4, 'shipped', 3500.00, 'Standard', 0.00, 3500.00, NULL, 'the university of manila', '2025-08-26 09:28:24'),
(3, 2, 0, 'pending', 1499.00, 'Standard', 0.00, 1499.00, NULL, 'manila', '2025-08-26 17:13:39'),
(4, 2, 4, 'pending', 3500.00, 'Standard', 0.00, 3500.00, NULL, 'Quezon city', '2025-08-26 17:14:07'),
(5, 2, 4, 'pending', 3500.00, 'Standard', 0.00, 3500.00, NULL, 'mANILA', '2025-08-26 17:15:12'),
(6, 2, 4, 'pending', 3500.00, 'Standard', 0.00, 3500.00, NULL, 'MANILA', '2025-08-26 17:15:47'),
(7, 2, 4, 'pending', 3500.00, 'Standard', 0.00, 3500.00, NULL, 'manila', '2025-08-26 17:17:35'),
(8, 2, 4, 'packed', 3500.00, 'Standard', 0.00, 3500.00, 'qw43424232423', 'manila', '2025-08-26 17:22:11'),
(9, 2, 0, 'pending', 399.00, 'Standard', 0.00, 399.00, NULL, 'eyy tondo', '2025-08-26 17:45:52');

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
(9, 9, 2, 'ENG-0002', 'Oil Filter - VTEC', 1, 399.00);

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
(3, 1, '39e0d85d8a6bab789cc0092fada1658567a36c22e971b9a3e46dfaf757887e74', '2025-08-25 16:22:47', '2025-08-25 15:23:01', '2025-08-25 07:22:47');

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
(1, NULL, 'BRK-0001', 'Front Brake Pads', 1, NULL, 1499.00, 11, 'approved', 1, '2025-08-25 08:03:36', '2025-08-26 17:13:39'),
(2, NULL, 'ENG-0002', 'Oil Filter - VTEC', 2, NULL, 399.00, 28, 'approved', 1, '2025-08-25 08:03:36', '2025-08-26 17:45:52'),
(3, 4, 'HOOD-001', 'HOOD', 1, 'ITS A HOOD', 3500.00, 1234, 'pending', 1, '2025-08-25 11:52:52', NULL),
(4, 4, 'HOOD-002', 'HOOD', 1, 'ITS A HOOD', 3500.00, 1234, 'pending', 1, '2025-08-25 11:53:05', NULL),
(5, 4, 'HOOD-005', 'HOOD', 1, 'ITS A HOOD', 3500.00, 1234, 'pending', 1, '2025-08-25 11:54:02', NULL),
(7, 4, 'SKU-99745D3A', 'HOOD', 1, 'ITS A HOOD', 3500.00, 1234, 'pending', 1, '2025-08-25 12:09:56', NULL),
(9, 4, 'SKU-1E56977F', 'bunot', 1, '', 67000.00, 5, 'pending', 1, '2025-08-25 12:21:57', NULL),
(12, 4, 'SKU-09C22B61', 'eyy', 1, 'trial eyy', 3500.00, 294, 'approved', 1, '2025-08-25 23:17:55', '2025-08-26 17:22:11'),
(13, 4, 'SKU-DC0A3783', 'HOOD2', 3, 'eyy', 44.00, 23423, 'pending', 1, '2025-08-25 23:20:36', '2025-08-26 14:32:08');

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
(2, 13, '/rico/public/uploads/4986e15c27a92e8d.jpg', 1);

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
(6, 4, 'J& T', 200.00, 1);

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
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `role_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Site Admin', 'admin@example.com', '09171234567', '$2y$10$cvA62J69UutpcFJtn/hd0O6fJF3KxSfyGHXWnD9g5qtn6vNne4dl2', 1, 1, '2025-08-25 05:55:54', '2025-08-25 07:23:01'),
(2, 'agatha fransisco', 'chrisvaleza33@gmail.com', '0955441202', '$2y$10$aD31SsuWFUQ0ZV2E9r1OnuGzSuiyWBj.rbpU1FCevszskDmUiQyha', 4, 1, '2025-08-25 06:49:29', '2025-08-25 06:53:50'),
(3, 'cayde', 'chrisvaleza2@gmail.com', '', '$2y$10$XWJKPz5zDvnzr3YtEIXcnOKSBaXeXWs3YiKvNpIDKGqL.y6uvH8Ym', 2, 1, '2025-08-25 08:57:39', NULL),
(4, 'khristine Garcia', 'bitedynamites@gmail.com', '', '$2y$10$od3qzKE35nLTvMdusZUzn.IF2tObgFffuq96JknIuxtAjPZps9OJi', 3, 1, '2025-08-25 11:23:58', NULL);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `seller_shipping_methods`
--
ALTER TABLE `seller_shipping_methods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `shipping_methods`
--
ALTER TABLE `shipping_methods`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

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
