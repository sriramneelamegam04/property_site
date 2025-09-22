-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 22, 2025 at 08:45 AM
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
-- Database: `qura_properties`
--

-- --------------------------------------------------------

--
-- Table structure for table `enquiries`
--

CREATE TABLE `enquiries` (
  `enquiry_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `property_id` int(10) UNSIGNED NOT NULL,
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `enquiries`
--

INSERT INTO `enquiries` (`enquiry_id`, `user_id`, `property_id`, `message`, `created_at`) VALUES
(1, 2, 3, 'I am interested in this property, please share more details.', '2025-09-20 05:25:29'),
(2, 2, 3, 'I am interested in this property, please share more details.', '2025-09-20 05:25:32'),
(3, 2, 3, 'I am interested in this property, please share more details.', '2025-09-20 05:25:35'),
(4, 2, 3, 'I am interested in this property, please share more details.', '2025-09-20 05:25:37'),
(5, 2, 3, 'I am interested in this property, please share more details.', '2025-09-20 05:25:40'),
(6, 2, 3, 'I am interested in this property, please share more details.', '2025-09-20 05:25:42'),
(7, 3, 3, 'I am interested in this property, please share more details.', '2025-09-20 05:42:51'),
(8, 3, 3, 'I am interested in this property, please share more details.', '2025-09-20 05:42:53'),
(9, 3, 3, 'I am interested in this property, please share more details.', '2025-09-20 05:42:55');

-- --------------------------------------------------------

--
-- Table structure for table `favourites`
--

CREATE TABLE `favourites` (
  `fav_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `property_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `plans`
--

CREATE TABLE `plans` (
  `plan_id` int(10) UNSIGNED NOT NULL,
  `plan_name` varchar(50) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration_days` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `plans`
--

INSERT INTO `plans` (`plan_id`, `plan_name`, `price`, `duration_days`) VALUES
(1, 'Monthly', 499.00, 30),
(2, 'Yearly', 4999.00, 365);

-- --------------------------------------------------------

--
-- Table structure for table `properties`
--

CREATE TABLE `properties` (
  `property_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `category_id` int(10) UNSIGNED DEFAULT NULL,
  `type_id` int(10) UNSIGNED DEFAULT NULL,
  `property_name` varchar(255) DEFAULT NULL,
  `property_address` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `beds` int(11) DEFAULT NULL,
  `baths` int(11) DEFAULT NULL,
  `sqft` decimal(10,2) DEFAULT NULL,
  `parking` int(11) DEFAULT NULL,
  `year_built` year(4) DEFAULT NULL,
  `ownership_details` text DEFAULT NULL,
  `amenities` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`amenities`)),
  `acres` decimal(10,2) DEFAULT NULL,
  `price` decimal(12,2) DEFAULT NULL,
  `property_thumbnail` varchar(255) DEFAULT NULL,
  `gallery_imgs` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`gallery_imgs`)),
  `property_documents` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`property_documents`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `properties`
--

INSERT INTO `properties` (`property_id`, `user_id`, `category_id`, `type_id`, `property_name`, `property_address`, `description`, `latitude`, `longitude`, `beds`, `baths`, `sqft`, `parking`, `year_built`, `ownership_details`, `amenities`, `acres`, `price`, `property_thumbnail`, `gallery_imgs`, `property_documents`, `created_at`) VALUES
(1, 1, 4, 2, NULL, '123 main street, karambakkudi', NULL, NULL, NULL, NULL, NULL, 5000.00, NULL, NULL, 'owned by karthick', '[\"parking,Elevator\"]', 1.50, NULL, NULL, '[]', '[]', '2025-09-15 10:58:36'),
(2, 1, 4, 2, 'summa entry', '123 main street, karambakkudi, pkdt', NULL, NULL, NULL, NULL, NULL, 5500.00, NULL, NULL, 'owned by yaaro', '[\"parking,Elevator, apprm onnumilla\"]', 20.00, NULL, NULL, '[]', '[]', '2025-09-15 11:19:22'),
(3, 1, 4, 2, 'validation', '123 main street, karambakkudi, pkdt', NULL, NULL, NULL, NULL, NULL, 5500.00, NULL, NULL, 'owned by yaaro', '[\"parking,Elevator, apprm onnumilla\"]', 20.00, NULL, 'uploads/1758113246_q ads logo.png', '[\"uploads\\/1758113246_screenshot 2025-05-25 130827.png\"]', '[\"uploads\\/1758113246_invoice_9.pdf\"]', '2025-09-17 12:47:26'),
(5, 1, 2, 2, 'beach House', 'Marina Road, Chennai', 'summmmmmmmaaaaa', NULL, NULL, NULL, NULL, 5500.00, NULL, NULL, 'owned by yaaro', '[\"parking,Elevator, apprm onnumilla\"]', 20.00, 1002010.00, 'uploads/68cab51078a85_q ads logo.png', '[\"uploads\\/68cab51078bf0_screenshot 2025-05-25 130827.png\"]', '[\"uploads\\/68cab51078ce1_invoice_9.pdf\"]', '2025-09-17 13:18:08');

-- --------------------------------------------------------

--
-- Table structure for table `property_categories`
--

CREATE TABLE `property_categories` (
  `category_id` int(10) UNSIGNED NOT NULL,
  `category_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `property_categories`
--

INSERT INTO `property_categories` (`category_id`, `category_name`) VALUES
(1, 'Home'),
(2, 'Land'),
(3, 'Plot'),
(4, 'Commercial Buildings'),
(5, 'Apartment'),
(6, 'Individual Home'),
(7, 'Villa');

-- --------------------------------------------------------

--
-- Table structure for table `property_files`
--

CREATE TABLE `property_files` (
  `file_id` int(10) UNSIGNED NOT NULL,
  `property_id` int(10) UNSIGNED NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` enum('image','document') NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `property_types`
--

CREATE TABLE `property_types` (
  `type_id` int(10) UNSIGNED NOT NULL,
  `type_name` enum('sale','rent','lease') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `property_types`
--

INSERT INTO `property_types` (`type_id`, `type_name`) VALUES
(1, 'sale'),
(2, 'rent'),
(3, 'lease');

-- --------------------------------------------------------

--
-- Table structure for table `property_views`
--

CREATE TABLE `property_views` (
  `view_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `property_id` int(10) UNSIGNED NOT NULL,
  `viewed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `property_views`
--

INSERT INTO `property_views` (`view_id`, `user_id`, `property_id`, `viewed_at`) VALUES
(1, 1, 1, '2025-09-15 11:01:36'),
(2, 1, 1, '2025-09-15 11:11:18'),
(3, 1, 1, '2025-09-15 11:11:20'),
(4, 1, 1, '2025-09-15 11:11:21'),
(5, 1, 2, '2025-09-15 11:19:36'),
(6, 1, 2, '2025-09-17 07:09:58');

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

CREATE TABLE `subscriptions` (
  `sub_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `plan_id` int(10) UNSIGNED NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('active','expired') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `amount` decimal(10,2) DEFAULT NULL,
  `payment_id` varchar(100) DEFAULT NULL,
  `order_id` varchar(100) DEFAULT NULL,
  `payment_status` enum('pending','success','failed') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subscriptions`
--

INSERT INTO `subscriptions` (`sub_id`, `user_id`, `plan_id`, `start_date`, `end_date`, `status`, `created_at`, `amount`, `payment_id`, `order_id`, `payment_status`) VALUES
(1, 2, 1, '2025-09-20', '2025-10-20', 'active', '2025-09-20 04:50:22', 499.00, NULL, 'order_RJjKLDXXJimuFh', 'pending'),
(2, 2, 1, '2025-09-20', '2025-10-20', '', '2025-09-20 04:57:22', 499.00, NULL, 'order_RJjRjgjtryCECI', ''),
(3, 2, 1, '2025-09-20', '2025-10-20', '', '2025-09-20 05:16:41', 499.00, NULL, 'order_RJjm8Qcx3uiQyW', ''),
(4, 3, 2, '0000-00-00', '0000-00-00', '', '2025-09-20 05:34:58', 4999.00, NULL, 'order_RJk5RzvHIrzx3J', ''),
(5, 3, 2, '0000-00-00', '0000-00-00', '', '2025-09-20 05:41:42', 4999.00, NULL, 'order_RJkCZkjM7d5jX3', 'pending'),
(6, 3, 2, '0000-00-00', '0000-00-00', '', '2025-09-20 05:41:45', 4999.00, NULL, 'order_RJkCcDdX9rZqFp', 'pending'),
(7, 3, 2, '0000-00-00', '0000-00-00', '', '2025-09-20 05:41:47', 4999.00, NULL, 'order_RJkCfEMPXNJx57', 'pending'),
(8, 3, 2, '0000-00-00', '0000-00-00', '', '2025-09-20 05:41:51', 4999.00, NULL, 'order_RJkCifRLlsOMlJ', 'failed'),
(9, 3, 2, '0000-00-00', '0000-00-00', '', '2025-09-22 05:17:57', 4999.00, NULL, 'order_RKWrdiJ6DhE9sR', 'pending');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `phone` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `email`, `password`, `role`, `created_at`, `phone`) VALUES
(1, 'qads', 'qads@gmail.com', '$2y$10$YpjdrpTF80yWht6UIizQdOPCYrSOgc0Ph88bsBmu4BU7EEzhZ9y8O', 'admin', '2025-09-15 06:17:41', '+919874563210'),
(2, 'razortest', 'razor@gmail.com', '$2y$10$7qjCp1iaponJqiBY088W0uR6xAOOxYPBl3lAawl7tGDVaDMn8q0HS', 'user', '2025-09-20 04:46:41', '+919003475669'),
(3, 'razortest1', 'razor1@gmail.com', '$2y$10$veIMf2CWD1T68PxcoU9MB.DFuzFltThRj8dBIQtbvaJir7fP9eIq.', 'user', '2025-09-20 05:33:42', '+919003475664');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `enquiries`
--
ALTER TABLE `enquiries`
  ADD PRIMARY KEY (`enquiry_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `property_id` (`property_id`);

--
-- Indexes for table `favourites`
--
ALTER TABLE `favourites`
  ADD PRIMARY KEY (`fav_id`),
  ADD UNIQUE KEY `user_id` (`user_id`,`property_id`),
  ADD KEY `property_id` (`property_id`);

--
-- Indexes for table `plans`
--
ALTER TABLE `plans`
  ADD PRIMARY KEY (`plan_id`);

--
-- Indexes for table `properties`
--
ALTER TABLE `properties`
  ADD PRIMARY KEY (`property_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `category_id` (`category_id`),
  ADD KEY `type_id` (`type_id`);

--
-- Indexes for table `property_categories`
--
ALTER TABLE `property_categories`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `property_files`
--
ALTER TABLE `property_files`
  ADD PRIMARY KEY (`file_id`),
  ADD KEY `property_id` (`property_id`);

--
-- Indexes for table `property_types`
--
ALTER TABLE `property_types`
  ADD PRIMARY KEY (`type_id`);

--
-- Indexes for table `property_views`
--
ALTER TABLE `property_views`
  ADD PRIMARY KEY (`view_id`),
  ADD KEY `property_id` (`property_id`);

--
-- Indexes for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`sub_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `plan_id` (`plan_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `phone` (`phone`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `enquiries`
--
ALTER TABLE `enquiries`
  MODIFY `enquiry_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `favourites`
--
ALTER TABLE `favourites`
  MODIFY `fav_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `plans`
--
ALTER TABLE `plans`
  MODIFY `plan_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `properties`
--
ALTER TABLE `properties`
  MODIFY `property_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `property_categories`
--
ALTER TABLE `property_categories`
  MODIFY `category_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `property_files`
--
ALTER TABLE `property_files`
  MODIFY `file_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `property_types`
--
ALTER TABLE `property_types`
  MODIFY `type_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `property_views`
--
ALTER TABLE `property_views`
  MODIFY `view_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `sub_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `enquiries`
--
ALTER TABLE `enquiries`
  ADD CONSTRAINT `enquiries_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `enquiries_ibfk_2` FOREIGN KEY (`property_id`) REFERENCES `properties` (`property_id`) ON DELETE CASCADE;

--
-- Constraints for table `favourites`
--
ALTER TABLE `favourites`
  ADD CONSTRAINT `favourites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favourites_ibfk_2` FOREIGN KEY (`property_id`) REFERENCES `properties` (`property_id`) ON DELETE CASCADE;

--
-- Constraints for table `properties`
--
ALTER TABLE `properties`
  ADD CONSTRAINT `properties_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `properties_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `property_categories` (`category_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `properties_ibfk_3` FOREIGN KEY (`type_id`) REFERENCES `property_types` (`type_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `property_files`
--
ALTER TABLE `property_files`
  ADD CONSTRAINT `property_files_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`property_id`) ON DELETE CASCADE;

--
-- Constraints for table `property_views`
--
ALTER TABLE `property_views`
  ADD CONSTRAINT `property_views_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`property_id`) ON DELETE CASCADE;

--
-- Constraints for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `subscriptions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `subscriptions_ibfk_2` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`plan_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
