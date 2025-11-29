-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 22, 2025 at 02:55 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `elite_courier`
--

-- --------------------------------------------------------

--
-- Table structure for table `additional_services`
--

CREATE TABLE `additional_services` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(8,2) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `additional_services`
--

INSERT INTO `additional_services` (`id`, `name`, `description`, `price`, `is_active`, `created_at`) VALUES
(1, 'Insurance Coverage', 'Additional insurance for valuable items', 5.99, 1, '2025-11-22 01:24:07'),
(2, 'Signature Required', 'Signature confirmation upon delivery', 3.99, 1, '2025-11-22 01:24:07'),
(3, 'Fragile Handling', 'Special handling for fragile items', 7.99, 1, '2025-11-22 01:24:07');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subject` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `status` enum('new','read','replied') DEFAULT 'new',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `base_price` decimal(8,2) NOT NULL,
  `delivery_time` varchar(50) DEFAULT NULL,
  `max_weight` decimal(5,2) DEFAULT NULL,
  `features` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `name`, `description`, `base_price`, `delivery_time`, `max_weight`, `features`, `is_active`, `created_at`) VALUES
(1, 'Standard Delivery', '3-5 business days • Up to 50 lbs', 19.99, '3-5 business days', 50.00, 'Basic tracking, Standard handling', 1, '2025-11-22 01:24:07'),
(2, 'Express Delivery', '1-2 business days • Up to 100 lbs • Real-time tracking', 49.99, '1-2 business days', 100.00, 'Real-time tracking, Priority handling, Up to 100 lbs', 1, '2025-11-22 01:24:07'),
(3, 'Premium Delivery', 'Same-day delivery • Unlimited weight • 24/7 support', 99.99, 'Same day', 999.99, 'Same-day delivery, 24/7 support, Unlimited weight, Premium handling', 1, '2025-11-22 01:24:07');

-- --------------------------------------------------------

--
-- Table structure for table `shipments`
--

CREATE TABLE `shipments` (
  `id` int(11) NOT NULL,
  `tracking_number` varchar(20) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `sender_name` varchar(100) NOT NULL,
  `sender_email` varchar(100) NOT NULL,
  `sender_phone` varchar(20) NOT NULL,
  `sender_country` varchar(50) NOT NULL,
  `sender_city` varchar(50) NOT NULL,
  `sender_zip` varchar(20) NOT NULL,
  `sender_address` text NOT NULL,
  `receiver_name` varchar(100) NOT NULL,
  `receiver_email` varchar(100) NOT NULL,
  `receiver_phone` varchar(20) NOT NULL,
  `receiver_country` varchar(50) NOT NULL,
  `receiver_city` varchar(50) NOT NULL,
  `receiver_zip` varchar(20) NOT NULL,
  `receiver_address` text NOT NULL,
  `package_type` varchar(50) NOT NULL,
  `package_weight` decimal(5,2) NOT NULL,
  `package_length` int(11) NOT NULL,
  `package_width` int(11) NOT NULL,
  `package_height` int(11) NOT NULL,
  `package_description` text NOT NULL,
  `service_type` enum('standard','express','premium') NOT NULL,
  `insurance` tinyint(1) DEFAULT 0,
  `signature_required` tinyint(1) DEFAULT 0,
  `fragile_handling` tinyint(1) DEFAULT 0,
  `base_price` decimal(8,2) NOT NULL,
  `additional_services_price` decimal(8,2) DEFAULT 0.00,
  `total_price` decimal(8,2) NOT NULL,
  `status` enum('pending','in_transit','out_for_delivery','delivered','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shipments`
--

INSERT INTO `shipments` (`id`, `tracking_number`, `user_id`, `sender_name`, `sender_email`, `sender_phone`, `sender_country`, `sender_city`, `sender_zip`, `sender_address`, `receiver_name`, `receiver_email`, `receiver_phone`, `receiver_country`, `receiver_city`, `receiver_zip`, `receiver_address`, `package_type`, `package_weight`, `package_length`, `package_width`, `package_height`, `package_description`, `service_type`, `insurance`, `signature_required`, `fragile_handling`, `base_price`, `additional_services_price`, `total_price`, `status`, `created_at`, `updated_at`) VALUES
(1, 'EC123456789', NULL, 'John Anderson', 'john@example.com', '+1234567890', 'USA', 'New York', '10001', '123 Main Street', 'Sarah Williams', 'sarah@example.com', '+1987654321', 'USA', 'Los Angeles', '90001', '456 Sunset Blvd', 'Document', 0.50, 20, 15, 10, 'Important business documents', 'express', 0, 0, 0, 49.99, 0.00, 49.99, 'in_transit', '2025-11-22 01:24:07', '2025-11-22 01:24:07');

-- --------------------------------------------------------

--
-- Table structure for table `tracking_events`
--

CREATE TABLE `tracking_events` (
  `id` int(11) NOT NULL,
  `shipment_id` int(11) NOT NULL,
  `event_description` varchar(255) NOT NULL,
  `location` varchar(100) NOT NULL,
  `event_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tracking_events`
--

INSERT INTO `tracking_events` (`id`, `shipment_id`, `event_description`, `location`, `event_date`, `status`) VALUES
(1, 1, 'Package Received', 'New York Distribution Center', '2025-11-22 01:24:07', 'Package Received'),
(2, 1, 'In Transit', 'Chicago Hub', '2025-11-22 01:24:07', 'In Transit'),
(3, 1, 'Arrived at Destination', 'Los Angeles Center', '2025-11-22 01:24:07', 'Arrived at Destination'),
(4, 1, 'Out for Delivery', 'Los Angeles', '2025-11-22 01:24:07', 'Out for Delivery');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `country` varchar(50) DEFAULT NULL,
  `zip_code` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(64) DEFAULT NULL,
  `token_expiry` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `address`, `city`, `country`, `zip_code`, `created_at`, `updated_at`, `last_login`, `remember_token`, `token_expiry`) VALUES
(1, 'Demo User', 'demo@elitecourier.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1-800-123-4567', NULL, NULL, NULL, NULL, '2025-11-22 01:25:48', '2025-11-22 01:25:48', '2025-11-22 01:25:48', NULL, NULL),
(2, 'John Doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1-800-123-4568', NULL, NULL, NULL, NULL, '2025-11-22 01:25:48', '2025-11-22 01:25:48', '2025-11-22 01:25:48', NULL, NULL),
(3, 'Awan Sahab', 'awansahab2820@gmail.com', '$2y$10$Wa6lzOsDM/3wSivTiSnR9OYvFV6iKSE4c/9FzBn32gjK61fYVe8Q2', '03012820355', NULL, NULL, NULL, NULL, '2025-11-22 01:27:53', '2025-11-22 01:50:45', '2025-11-22 01:50:45', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `additional_services`
--
ALTER TABLE `additional_services`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `shipments`
--
ALTER TABLE `shipments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tracking_number` (`tracking_number`),
  ADD KEY `idx_tracking_number` (`tracking_number`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `tracking_events`
--
ALTER TABLE `tracking_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_shipment_id` (`shipment_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `additional_services`
--
ALTER TABLE `additional_services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `shipments`
--
ALTER TABLE `shipments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `tracking_events`
--
ALTER TABLE `tracking_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `shipments`
--
ALTER TABLE `shipments`
  ADD CONSTRAINT `shipments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `tracking_events`
--
ALTER TABLE `tracking_events`
  ADD CONSTRAINT `tracking_events_ibfk_1` FOREIGN KEY (`shipment_id`) REFERENCES `shipments` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
