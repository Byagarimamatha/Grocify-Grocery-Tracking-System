-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Jul 11, 2025 at 03:50 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `grocify`
--

-- --------------------------------------------------------

--
-- Table structure for table `groceries`
--

CREATE TABLE `groceries` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `unit` varchar(20) NOT NULL,
  `current_quantity` float NOT NULL DEFAULT 0,
  `low_limit` float NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `groceries`
--

INSERT INTO `groceries` (`id`, `user_id`, `name`, `unit`, `current_quantity`, `low_limit`, `created_at`) VALUES
(1, 1, 'Tomatoes', 'kg', 4, 0.5, '2025-07-11 16:46:00'),
(2, 1, 'Potatoes', 'pieces', 10, 2, '2025-07-11 16:47:58'),
(4, 1, 'Heritage Milk', 'litre', 0.1, 1, '2025-07-11 17:06:20'),
(5, 2, 'Egg', 'pieces', 8, 3, '2025-07-11 19:12:05');

-- --------------------------------------------------------

--
-- Table structure for table `grocery_logs`
--

CREATE TABLE `grocery_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `grocery_id` int(11) NOT NULL,
  `action` enum('edit','usage','delete') NOT NULL,
  `previous_quantity` float DEFAULT NULL,
  `new_quantity` float DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `log_time` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `grocery_logs`
--

INSERT INTO `grocery_logs` (`id`, `user_id`, `grocery_id`, `action`, `previous_quantity`, `new_quantity`, `remarks`, `log_time`) VALUES
(1, 1, 1, 'edit', 0, 5, 'Bought 5kg (initial)', '2025-07-11 16:46:00'),
(2, 1, 1, 'usage', 5, 4, 'Used 1 kg', '2025-07-11 16:46:31'),
(3, 1, 1, 'edit', 4, 3, 'Used 1 kg', '2025-07-11 16:46:51'),
(4, 1, 1, 'edit', 3, 4, 'Bought 1 kg', '2025-07-11 16:46:59'),
(5, 1, 1, 'edit', 4, 4, 'Updated grocery details', '2025-07-11 16:47:18'),
(6, 1, 2, 'edit', 0, 10, 'Bought 10pieces (initial)', '2025-07-11 16:47:58'),
(7, 1, 3, 'edit', 0, 1, 'Bought 1litre (initial)', '2025-07-11 16:59:51'),
(8, 1, 4, 'edit', 0, 1, 'Bought 1litre (initial)', '2025-07-11 17:06:20'),
(9, 1, 4, 'usage', 1, 0.7, 'Used 0.3 litre', '2025-07-11 17:06:52'),
(10, 1, 4, 'usage', 0.7, 0.6, 'Used 0.1 litre', '2025-07-11 17:07:16'),
(11, 1, 4, 'usage', 0.6, 0.5, 'Used 0.1 litre', '2025-07-11 17:07:33'),
(12, 1, 4, 'edit', 0.5, 1, 'Bought 0.5 litre', '2025-07-11 17:07:48'),
(13, 1, 4, 'usage', 1, 0.5, 'Used 0.5 litre', '2025-07-11 17:30:09'),
(14, 1, 4, 'edit', 0.5, 0.7, 'Bought 0.2 litre', '2025-07-11 17:31:43'),
(15, 2, 5, 'edit', 0, 8, 'Bought 8pieces (initial)', '2025-07-11 19:12:05'),
(16, 2, 5, 'edit', 8, 7, 'Used 1 pieces', '2025-07-11 19:12:19'),
(17, 2, 5, 'usage', 7, 6, 'Used 1 pieces', '2025-07-11 19:12:22'),
(18, 2, 5, 'edit', 6, 8, 'Bought 2 pieces', '2025-07-11 19:12:42'),
(19, 1, 4, 'edit', 0.7, 10, 'Bought 9.3 litre', '2025-07-11 19:17:40'),
(20, 1, 4, 'edit', 10, 10, 'Updated grocery details', '2025-07-11 19:18:10'),
(21, 1, 4, 'edit', 10, 11, 'Bought 1 litre', '2025-07-11 19:18:22'),
(22, 1, 4, 'usage', 11, 4, 'Used 7 litre', '2025-07-11 19:18:35'),
(23, 1, 4, 'edit', 4, 9.8, 'Bought 5.8 litre', '2025-07-11 19:18:49'),
(24, 1, 4, 'edit', 9.8, 10, 'Bought 0.2 litre', '2025-07-11 19:19:09'),
(25, 1, 4, 'edit', 10, 10, 'Updated grocery details', '2025-07-11 19:19:18'),
(26, 1, 4, 'usage', 10, 1.1, 'Used 8.9 litre', '2025-07-11 19:19:28'),
(27, 1, 4, 'usage', 1.1, 0.1, 'Used 1 litre', '2025-07-11 19:19:43');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password` text NOT NULL,
  `otp` varchar(6) DEFAULT NULL,
  `otp_expiry` datetime DEFAULT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password`, `otp`, `otp_expiry`, `is_verified`, `created_at`) VALUES
(1, 'Nithya', 'nithyapriya411@gmail.com', '9059444273', '$2y$10$Nx7KYBwBOpgvKsRRkeD4F.yZNNjZ7SwjEyiB/MhE67QlBbH0klQ0O', NULL, NULL, 1, '2025-07-09 23:25:52'),
(2, 'Niveditha', 'bandarinivedhitha@gmail.com', '9059444173', '$2y$10$5ipRO.7RXZwtHA2s96o55ejyahPInY38TavtmPUxm9BPL/BY8WMKO', NULL, NULL, 1, '2025-07-11 18:56:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `groceries`
--
ALTER TABLE `groceries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`,`name`);

--
-- Indexes for table `grocery_logs`
--
ALTER TABLE `grocery_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `phone` (`phone`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `groceries`
--
ALTER TABLE `groceries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `grocery_logs`
--
ALTER TABLE `grocery_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `groceries`
--
ALTER TABLE `groceries`
  ADD CONSTRAINT `groceries_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
