-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 23, 2026 at 07:58 PM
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
-- Database: `supermarket_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `category_name`) VALUES
(1, 'Groceries'),
(2, 'Toiletries'),
(3, 'Drinks'),
(4, 'Bakery');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `barcode` varchar(50) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `product_image` varchar(255) DEFAULT 'default.png',
  `category_id` int(11) DEFAULT NULL,
  `cost_price` decimal(10,2) NOT NULL,
  `selling_price` decimal(10,2) NOT NULL,
  `stock_quantity` int(11) DEFAULT 0,
  `reorder_level` int(11) DEFAULT 5,
  `expiry_date` date DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `barcode`, `product_name`, `product_image`, `category_id`, `cost_price`, `selling_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `is_active`) VALUES
(1, '6186000077014', 'Butter', 'default.png', 1, 50.00, 55.00, 0, 0, NULL, 0),
(2, '8710447180655', 'Men Sure', 'default.png', 1, 50.00, 67.00, 0, 0, '2028-07-26', 0),
(4, '6186000077015', 'Millo', '6186000077015_1779528929.png', 3, 21.00, 25.00, 27, 10, '2026-10-08', 1),
(5, '6186000077017', 'Margrine', 'default.png', 2, 62.00, 68.00, 0, 0, '2026-05-23', 0);

-- --------------------------------------------------------

--
-- Table structure for table `restock_history`
--

CREATE TABLE `restock_history` (
  `id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `quantity_added` int(11) DEFAULT NULL,
  `old_quantity` int(11) DEFAULT NULL,
  `new_quantity` int(11) DEFAULT NULL,
  `date_added` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `restock_history`
--

INSERT INTO `restock_history` (`id`, `product_id`, `quantity_added`, `old_quantity`, `new_quantity`, `date_added`) VALUES
(1, 1, 25, -4, 21, '2026-05-22 11:39:48'),
(2, 2, 1, 49, 50, '2026-05-22 13:07:15'),
(3, 1, 1, 19, 20, '2026-05-22 13:07:15'),
(4, 1, 6, 2, 8, '2026-05-22 14:12:17'),
(5, 1, 1, 14, 15, '2026-05-23 09:41:12');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `payment_method` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `total_amount`, `payment_method`, `created_at`) VALUES
(1, 55.00, 'CASH', '2026-05-22 09:56:40'),
(2, 165.00, 'CASH', '2026-05-22 09:57:17'),
(3, 122.00, 'CASH', '2026-05-22 11:55:10'),
(4, 55.00, 'CASH', '2026-05-22 11:56:21'),
(5, NULL, 'CASH', '2026-05-22 13:55:51'),
(6, NULL, 'CASH', '2026-05-22 13:55:53'),
(7, NULL, 'CASH', '2026-05-22 13:55:58'),
(8, NULL, 'CASH', '2026-05-22 13:55:59'),
(9, NULL, 'CASH', '2026-05-22 13:55:59'),
(10, NULL, 'CASH', '2026-05-22 13:56:04'),
(11, NULL, 'CASH', '2026-05-22 13:56:05'),
(12, NULL, 'CASH', '2026-05-22 14:06:33'),
(13, NULL, 'CASH', '2026-05-22 14:06:34'),
(14, NULL, 'CASH', '2026-05-22 14:06:34'),
(15, NULL, 'CASH', '2026-05-22 14:06:35'),
(16, NULL, 'CASH', '2026-05-22 14:06:35'),
(17, NULL, 'CASH', '2026-05-22 14:06:35'),
(18, NULL, 'CASH', '2026-05-22 14:06:35'),
(19, NULL, 'CASH', '2026-05-22 14:06:35'),
(20, NULL, 'CASH', '2026-05-22 14:06:36'),
(21, NULL, 'CASH', '2026-05-22 14:06:36'),
(22, 55.00, 'CASH', '2026-05-22 14:10:01'),
(23, 1194.00, 'CASH', '2026-05-22 14:10:39'),
(24, 330.00, 'CASH', '2026-05-22 14:20:55'),
(25, 67.00, 'CASH', '2026-05-22 15:50:56'),
(26, 287.00, 'CASH', '2026-05-22 15:59:22'),
(27, 232.00, 'MOMO', '2026-05-22 19:10:53'),
(28, 4455.00, 'CASH', '2026-05-23 09:27:03'),
(29, 383.00, 'MOMO', '2026-05-23 11:08:59'),
(30, 680.00, 'CASH', '2026-05-23 17:27:47'),
(31, 1273.00, 'CASH', '2026-05-23 17:29:37'),
(32, 770.00, 'CASH', '2026-05-23 17:32:26');

-- --------------------------------------------------------

--
-- Table structure for table `sale_items`
--

CREATE TABLE `sale_items` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `cost_price` decimal(10,2) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `unit_price` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sale_items`
--

INSERT INTO `sale_items` (`id`, `sale_id`, `product_id`, `cost_price`, `quantity`, `unit_price`) VALUES
(1, 1, 1, 50.00, 1, 55.00),
(2, 2, 1, 50.00, 3, 55.00),
(3, 3, 2, 50.00, 1, 67.00),
(4, 3, 1, 50.00, 1, 55.00),
(5, 4, 1, 50.00, 1, 55.00),
(6, 5, 1, 50.00, 1, NULL),
(7, 6, 1, 50.00, 1, NULL),
(8, 7, 1, 50.00, 1, NULL),
(9, 8, 1, 50.00, 1, NULL),
(10, 9, 1, 50.00, 1, NULL),
(11, 10, 1, 50.00, 2, NULL),
(12, 11, 1, 50.00, 2, NULL),
(13, 12, 1, 50.00, 1, NULL),
(14, 12, 2, 50.00, 1, NULL),
(15, 13, 1, 50.00, 1, NULL),
(16, 13, 2, 50.00, 1, NULL),
(17, 14, 1, 50.00, 1, NULL),
(18, 14, 2, 50.00, 1, NULL),
(19, 15, 1, 50.00, 1, NULL),
(20, 15, 2, 50.00, 1, NULL),
(21, 16, 1, 50.00, 1, NULL),
(22, 16, 2, 50.00, 1, NULL),
(23, 17, 1, 50.00, 1, NULL),
(24, 17, 2, 50.00, 1, NULL),
(25, 18, 1, 50.00, 1, NULL),
(26, 18, 2, 50.00, 1, NULL),
(27, 19, 1, 50.00, 1, NULL),
(28, 19, 2, 50.00, 1, NULL),
(29, 20, 1, 50.00, 1, NULL),
(30, 20, 2, 50.00, 1, NULL),
(31, 21, 1, 50.00, 1, NULL),
(32, 21, 2, 50.00, 1, NULL),
(33, 22, 1, NULL, 1, 55.00),
(34, 23, 2, NULL, 17, 67.00),
(35, 23, 1, NULL, 1, 55.00),
(36, 24, 1, NULL, 6, 55.00),
(37, 25, 2, NULL, 1, 67.00),
(38, 26, 1, NULL, 4, 55.00),
(39, 26, 2, NULL, 1, 67.00),
(40, 27, 1, NULL, 3, 55.00),
(41, 27, 2, NULL, 1, 67.00),
(42, 28, 1, NULL, 81, 55.00),
(43, 29, 1, NULL, 1, 55.00),
(44, 29, 2, NULL, 1, 67.00),
(45, 29, 4, NULL, 5, 25.00),
(46, 29, 5, NULL, 2, 68.00),
(47, 30, 5, NULL, 10, 68.00),
(48, 31, 2, NULL, 19, 67.00),
(49, 32, 1, NULL, 14, 55.00);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','staff') DEFAULT 'staff',
  `full_name` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `full_name`, `created_at`) VALUES
(6, 'admin', '$2y$10$M8fuAAWGhQS6XDCYoIXlBOjuhac2nB.WoPt0DRgUhwfusUlFn8T4y', 'admin', 'KwikMart Admin', '2026-05-21 17:19:33');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `barcode` (`barcode`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `restock_history`
--
ALTER TABLE `restock_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `restock_history`
--
ALTER TABLE `restock_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

--
-- Constraints for table `restock_history`
--
ALTER TABLE `restock_history`
  ADD CONSTRAINT `restock_history_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);

--
-- Constraints for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `sale_items_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `sale_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
