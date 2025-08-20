-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mer. 20 août 2025 à 16:23
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `rentaldb`
--

-- --------------------------------------------------------

--
-- Structure de la table `administrators`
--

CREATE TABLE `administrators` (
  `admin_id` int(11) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `administrators`
--

INSERT INTO `administrators` (`admin_id`, `first_name`, `last_name`, `address`, `phone`, `email`, `username`, `password`, `role`) VALUES
(5, 'admin', 'admin', 'algeria', '01234356789', 'admin@E-TRUCK.com', 'admin', '$2y$10$4j5VVT5r497hYC/r.CM0MeUBh6/119YoN8OZIqSvGpqUSIUBFtCN6', 'Admin');

-- --------------------------------------------------------

--
-- Structure de la table `customers`
--

CREATE TABLE `customers` (
  `customer_id` int(11) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `registration_date` date DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `gender` enum('M','F') DEFAULT NULL,
  `driver_license_number` varchar(50) DEFAULT NULL,
  `license_document` varchar(255) DEFAULT NULL,
  `license_expiry_date` date DEFAULT NULL,
  `status` enum('Accepted','Pending','Blocked') DEFAULT 'Pending',
  `identity_document` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `customers`
--

INSERT INTO `customers` (`customer_id`, `first_name`, `last_name`, `address`, `phone`, `email`, `username`, `password`, `registration_date`, `birth_date`, `gender`, `driver_license_number`, `license_document`, `license_expiry_date`, `status`, `identity_document`) VALUES
(1, 'Mohamed', 'Berrazi', 'Chnoun Ali, Algiers', '077468464', 'aimenberrazi@gmail.com', 'mira_s', '$2y$10$X1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0u1v2w3x4y5z6', '2024-10-03', '1990-05-15', 'M', 'DZ123456', '../Uploads/permis/license_mohamed_berrazi.pdf', '2026-05-15', 'Accepted', '../Uploads/identity/mohamed_berrazi.pdf'),
(2, 'Yacine', 'Bensalah', 'Alger Centre', '0550123456', 'yacine.bensalah@gmail.com', 'yacine', '$2y$10$X1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0u1v2w3x4y5z6', '2024-03-15', '1985-08-22', 'M', 'DZ789123', '../Uploads/permis/license_yacine_bensalah.pdf', '2025-08-22', 'Accepted', '../Uploads/identity/yacine_bensalah.pdf'),
(4, 'Nassim', 'Bouzidi', 'El Harrach, Algiers', '0774123011', 'nassim.bouzidi@outlook.com', 'nassim_bz', '$2y$10$X1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0u1v2w3x4y5z6', '2024-02-20', '1988-11-30', 'M', 'DZ456789', '../Uploads/permis/license_nassim_bouzidi.pdf', '2027-11-30', 'Accepted', '../Uploads/identity/nassim_bouzidi.pdf'),
(5, 'Lina', 'Maachou', 'Hydra, Algiers', '0556987412', 'lina.maachou@gail.com', 'lina_24', '$2y$10$X1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0u1v2w3x4y5z6', '2024-04-01', '1995-07-25', 'F', 'DZ987654', '../Uploads/permis/license_lina_maachou.pdf', '2026-07-25', 'Accepted', '../Uploads/identity/lina_maachou.pdf'),
(7, 'papa', 'papa', 'bouhnifia', '1234567890', 'papa@gmail.com', 'papa', '$2y$10$i7Tcr11fLMkaZRewtJSbnu5GM2/.muepVzTBIl0S60cf0XQCq3WWq', '2025-05-10', '2005-03-30', 'M', 'DZ123789', 'Uploads/permis/license_papa.pdf', '2026-05-30', 'Accepted', 'Uploads/identity/identity_681f6bffca66b-Université  de Mascara - Mustapha Stambouli (1).png'),
(8, 'rrrrrrrrrr', 'eeeeeeee', 'rrrrrrr', '66666666666', 'ddddddd@bbbbb.dd', 'yacineer', '$2y$10$ItumnIPoKvCM/SRbZF1nvOdtUtUeitwO92aOLIbC0TGPo3SB0U7/O', '2025-05-11', '2002-06-20', 'M', '55555555', '../Uploads/permis/license_6820c3d8d50b6.jpg', '2025-05-29', 'Accepted', '../Uploads/identity/identity_6820c3d8d4dc4.jpg'),
(10, 'kkkkkkk', 'kkkkkk', 'kkkkk', '0000000000', 'aimen@gmail.com', 'yacineeyy', 'Pass1234.', '2025-05-09', '2005-05-01', NULL, '3333333333333333', NULL, '2028-05-03', 'Accepted', ''),
(11, 'xxx', 'xxx', 'la rue 55', '0665496154', 'xxx@gmail.com', 'xxx', '$2y$10$3PygSC3gT/vrUeBEHg.2VOkD3d6/uI83r9DdilcZqX96xq1M2Dc9y', '2025-05-21', '2005-01-19', 'F', NULL, NULL, NULL, 'Accepted', '../Uploads/identity/identity_682cffa0e8763-kkk.pdf');

-- --------------------------------------------------------

--
-- Structure de la table `drivers`
--

CREATE TABLE `drivers` (
  `driver_id` int(11) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `license_number` varchar(50) NOT NULL,
  `registration_date` date DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `gender` enum('M','F') DEFAULT NULL,
  `license_type` varchar(50) DEFAULT NULL,
  `availability` enum('Available','Unavailable') DEFAULT 'Available',
  `experience_years` int(11) DEFAULT NULL,
  `assigned_vehicle_id` int(11) DEFAULT NULL,
  `verification_status` enum('Pending','Verified','Rejected') DEFAULT 'Pending',
  `license_document` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `drivers`
--

INSERT INTO `drivers` (`driver_id`, `first_name`, `last_name`, `address`, `phone`, `email`, `username`, `password`, `license_number`, `registration_date`, `birth_date`, `gender`, `license_type`, `availability`, `experience_years`, `assigned_vehicle_id`, `verification_status`, `license_document`) VALUES
(1, 'Ismail', 'Zidane', 'La Rue 55, Algiers', '0665496154', 'ismail.zidane@gmail.com', 'ismail_z', '$2y$10$4U7AesqvRP2pb8mnvBgre.VHtO35Lzbbd/wnIr2EsuY4ywau44eUW', 'DZ654321', '2025-04-25', '1990-03-29', 'M', 'Heavy Vehicle', 'Available', 5, NULL, 'Verified', '/MEMOIRE/Chauffeur/Uploads/licenses/license_68221d8288e0a_f6b33915afe6bb3adad68e50995fa678 - Copy (3).jpg'),
(2, 'Billel', 'Bentekhici', 'Haye Ben Chenin, Mascara', '0696243519', 'billel22bibo@gmail.com', 'billel_b', '$2y$10$mFERGLGWWDQY05k2ykFLa.vitgclGh7at6d9K2I9/pg/SJmNVIAvy', 'DZ987654', '2025-04-25', '1995-02-24', 'M', 'Light Vehicle', 'Available', 3, NULL, 'Verified', '/MEMOIRE/Chauffeur/Uploads/licenses/license_68221f615d1ad_f6b33915afe6bb3adad68e50995fa678 - Copy.jpg'),
(3, 'Aimen', 'Berraz', 'Chnoun Ali, Algiers', '0795394067', 'aimenberraz@gmail.com', 'aimen_b', '$2y$10$1GudodzvcvztXm3yc1jSk.6wnBeGHVB9eyvZ8EFf0e0JtCJhYIu1a', 'Verified', '2025-04-28', '2025-05-13', 'M', 'k', 'Unavailable', 4, NULL, 'Verified', '/MEMOIRE/Chauffeur/Uploads/licenses/license_68221f79249ef_f6b33915afe6bb3adad68e50995fa678 - Copy (3).jpg'),
(9, 'Aimen', 'Berraz', 'CHNOUN ALI, belahkdar ali 01', '0795394067', 'aimenberaz@gmail.com', 'yacineeyth', '$2y$10$f6sLoXYHIgeFiwGFr7wOGOY1VISpNDLT21dB09.wM1CPS1ya1aHL6', '88888888888888', '2025-05-15', '2005-04-05', 'M', NULL, 'Available', NULL, NULL, 'Verified', 'Uploads/licenses/driver_license_682520b95e249-del.jpg'),
(10, 'aaa', 'aaa', 'aaa', '1234567891', 'aaa@gmail.com', 'user8', '$2y$10$.cDvZbkfJLKK8ufHDVUPbeCb0rPDLlXE/qzQBntyGQ9aj6wUcvUiy', '12345676', '2025-05-21', '2005-04-06', 'F', NULL, 'Available', NULL, NULL, 'Pending', 'Uploads/licenses/driver_license_682da058b3fd9-Document2.pdf');

-- --------------------------------------------------------

--
-- Structure de la table `favorites`
--

CREATE TABLE `favorites` (
  `favorite_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `date_added` date DEFAULT curdate()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `favorites`
--

INSERT INTO `favorites` (`favorite_id`, `customer_id`, `vehicle_id`, `date_added`) VALUES
(7, 11, 14, '2025-05-21');

-- --------------------------------------------------------

--
-- Structure de la table `invoices`
--

CREATE TABLE `invoices` (
  `invoice_id` int(11) NOT NULL,
  `rental_id` int(11) DEFAULT NULL,
  `payment_id` int(11) DEFAULT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `taxes` decimal(10,2) DEFAULT NULL,
  `due_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `invoices`
--

INSERT INTO `invoices` (`invoice_id`, `rental_id`, `payment_id`, `total_amount`, `taxes`, `due_date`) VALUES
(1, 1, 1, 6000.00, 600.00, '2025-03-20'),
(2, 4, 2, 4400.00, 440.00, '2025-05-05'),
(3, 6, 3, 825.00, 82.50, '2025-05-10');

-- --------------------------------------------------------

--
-- Structure de la table `issues`
--

CREATE TABLE `issues` (
  `issue_id` int(11) NOT NULL,
  `rental_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `reported_date` date DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `solution` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `issues`
--

INSERT INTO `issues` (`issue_id`, `rental_id`, `description`, `reported_date`, `status`, `solution`) VALUES
(1, 1, 'Vehicle tire puncture', '2025-03-16', 'Resolved', 'Tire replaced');

-- --------------------------------------------------------

--
-- Structure de la table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `delivery_type` enum('push','email','sms','in_app') NOT NULL DEFAULT 'in_app',
  `sent_date` datetime DEFAULT NULL,
  `status` enum('pending','sent','delivered','failed') DEFAULT 'pending',
  `admin_id` int(11) NOT NULL DEFAULT 1,
  `delivery_time` datetime DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `type` varchar(50) NOT NULL DEFAULT 'info'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `owners`
--

CREATE TABLE `owners` (
  `owner_id` int(11) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `registration_date` date DEFAULT NULL,
  `identity_document` varchar(255) DEFAULT NULL,
  `commercial_document` varchar(255) DEFAULT NULL,
  `bank_account` varchar(100) DEFAULT NULL,
  `verification_status` enum('Pending','Verified','Rejected') DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `owners`
--

INSERT INTO `owners` (`owner_id`, `first_name`, `last_name`, `address`, `phone`, `email`, `username`, `password`, `registration_date`, `identity_document`, `commercial_document`, `bank_account`, `verification_status`) VALUES
(1, 'Mohamed', 'Berrazi', 'Chnoun Ali, Algiers', '077468464', 'aimenberrazi@gmail.com', 'mira_rrrs', '$2y$10$X1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0u1v2w3x4y5z6', '2024-10-03', '../Uploads/documents/identity_mohamed_berrazi.pdf', '../Uploads/documents/commercial_mohamed_berrazi.pdf', 'DZ1234567890', 'Verified'),
(2, 'Nassim', 'Mebarki', 'Tizi Ouzou', '0669876543', 'nassim.mebarki@dz.com', 'nassim_meb', '$2y$10$X1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0u1v2w3x4y5z6', '2024-01-02', '../Uploads/documents/identity_nassim_mebarki.pdf', '../Uploads/documents/commercial_nassim_mebarki.pdf', 'DZ0987654321', 'Verified'),
(3, 'Yasmine', 'Zemirli', 'Oran Centre', '0771122334', 'yasmine.z@dzmail.dz', 'yas_z', '$2y$10$X1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0u1v2w3x4y5z6', '2024-01-03', '../Uploads/documents/identity_yasmine_zemirli.pdf', '../Uploads/documents/commercial_yasmine_zemirli.pdf', 'DZ1122334455', 'Verified'),
(5, 'aimen', 'berraz', 'CHNOUN ALI, belahkdar ali 01', '0795394067', 'asewadasewad@gmail.com', 'yacinee', '$2y$10$BSJaVsr6MkvSeWHawsB.w.p4r86iBeg/1II.jvu2uMBH7JUAzWfjO', '2025-05-10', 'Uploads/identity/identity_document_681fbe4cafe0d-f6b33915afe6bb3adad68e50995fa678.jpg', 'Uploads/documents/commercial_document_681fbe4cb07fb-f6b33915afe6bb3adad68e50995fa678.jpg', '88888888888888', 'Verified'),
(7, 'aimen', 'berraz', 'CHNOUN ALI, belahkdar ali 01', '0795394067', 'asewadewad@gmail.com', 'yacineey', '$2y$10$LFUTz8z2/aW5VXOx6Twac.gx/ZYogxRHlIkMy.QYPkO/tPJpH7JwS', '2025-05-12', 'Uploads/identity/identity_document_682204cbd38bd-f6b33915afe6bb3adad68e50995fa678 - Copy (3).jpg', 'Uploads/documents/commercial_document_682204cbd46e0-f6b33915afe6bb3adad68e50995fa678 - Copy (3).jpg', '88888888888888', 'Verified'),
(8, 'kkkkkk', 'kkkkkkk', 'kkkkkkkk', '6666666666666', 'kkkkkkkkk@kkkkk.dg', 'yacineeys', '$2y$10$vJAHwfqOYqS1BQjgweMWfO4B.r6j1hYQBY2oSEzX6x1kL0Kmcd9G2', '2025-05-12', '/MEMOIRE/owner/Uploads/identity/identity_1747076658_cddfc8bb69bc7067.jpg', '/MEMOIRE/owner/Uploads/documents/commercial_1747076658_8c28fd6fb99f436e.jpg', '666666666', 'Verified'),
(9, 'owner01', 'owner01', 'la rue 55', '0665496154', 'owner01@gmail.com', 'owner01', '$2y$10$8h4fem0BpoqtAYCie5x2c.L/Ms/nGo/lnLfg94MMrT2q7WHQs59fi', '2025-05-21', 'Uploads/identity/identity_document_682d050344557-kkk.pdf', 'Uploads/documents/commercial_document_682d050344d1f-kkk.pdf', NULL, 'Pending');

-- --------------------------------------------------------

--
-- Structure de la table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `rental_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `method` varchar(50) DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `payments`
--

INSERT INTO `payments` (`payment_id`, `rental_id`, `amount`, `method`, `payment_date`, `status`) VALUES
(1, 1, 6000.00, 'Credit Card', '2025-05-13', 'Pending'),
(2, 4, 4400.00, 'Credit Card', '2025-05-05', 'Completed'),
(3, 4, 825.00, 'Bank Transfer', '2025-05-29', 'Completed'),
(4, 13, 5555.00, 'bbbbbbb', '2025-05-17', 'Completed'),
(5, 12, 5555.00, 'bbbbbbb', '2025-05-17', 'Completed');

-- --------------------------------------------------------

--
-- Structure de la table `rentals`
--

CREATE TABLE `rentals` (
  `rental_id` int(11) NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `vehicle_id` int(11) DEFAULT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `status` enum('Pending','Confirmed','Active','Completed','Cancelled','Declined','On Hold') NOT NULL,
  `total_price` decimal(10,2) DEFAULT NULL,
  `promotion_id` int(11) DEFAULT NULL,
  `completed_by` enum('owner','client','both') DEFAULT 'both'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `rentals`
--

INSERT INTO `rentals` (`rental_id`, `start_date`, `end_date`, `customer_id`, `vehicle_id`, `driver_id`, `status`, `total_price`, `promotion_id`, `completed_by`) VALUES
(1, '2025-03-15', '2025-03-20', 1, NULL, 1, 'Completed', 6000.00, 1, 'both'),
(2, '2025-03-16', '2025-03-18', 2, NULL, 2, 'Pending', 4500.00, NULL, 'both'),
(3, '2025-05-15', '2025-05-20', 1, NULL, NULL, 'Pending', 7500.00, NULL, 'both'),
(4, '2025-06-10', '2025-06-19', 5, NULL, 1, 'Completed', 6600.00, NULL, 'both'),
(6, '2025-05-22', '2025-05-25', 7, NULL, 1, 'Confirmed', 3300.00, NULL, 'both'),
(7, '2025-05-10', '2025-05-13', 7, NULL, NULL, 'Active', 3600.00, NULL, 'both'),
(8, '2025-05-01', '2025-05-05', 7, NULL, 2, 'Completed', 4400.00, NULL, 'both'),
(9, '2025-05-22', '2025-05-25', 7, 16, NULL, 'Pending', 2400.00, NULL, 'both'),
(10, '2025-05-18', '2025-05-20', 7, NULL, NULL, 'Declined', 2200.00, NULL, 'both'),
(11, '2025-05-25', '2025-05-28', 7, NULL, 1, 'On Hold', 3600.00, NULL, 'both'),
(12, '2025-05-07', '2025-05-21', 4, NULL, 3, 'Confirmed', 33333.00, 3333, 'owner'),
(13, '2025-05-07', '2025-05-21', 5, NULL, 9, 'Completed', 33333.00, 3333, 'both'),
(15, '2025-05-07', '2025-05-31', 5, NULL, 9, 'Completed', 33333.00, 3333, 'both'),
(16, '2025-05-07', '2025-05-31', 10, NULL, 1, 'Completed', 33333.00, 3333, 'both'),
(17, '2025-06-16', '2025-06-20', 7, 16, 9, 'Pending', 36000.00, NULL, 'both');

-- --------------------------------------------------------

--
-- Structure de la table `reviews`
--

CREATE TABLE `reviews` (
  `review_id` int(11) NOT NULL,
  `rental_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `rating` int(11) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `review_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `reviews`
--

INSERT INTO `reviews` (`review_id`, `rental_id`, `customer_id`, `rating`, `comment`, `review_date`) VALUES
(1, 1, 1, 4, 'Great vehicle, good service', '2025-03-21'),
(2, 4, 7, 5, 'Excellent service, the vehicle was clean and reliable!', '2025-05-06'),
(3, 8, 7, 4, 'good vehicule', '2025-05-10');

-- --------------------------------------------------------

--
-- Structure de la table `user_types`
--

CREATE TABLE `user_types` (
  `user_type_id` int(11) NOT NULL,
  `notification_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `owner_id` int(11) DEFAULT NULL,
  `driver_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `user_types`
--

INSERT INTO `user_types` (`user_type_id`, `notification_id`, `customer_id`, `owner_id`, `driver_id`) VALUES
(1, NULL, 1, NULL, NULL),
(2, NULL, 7, NULL, NULL),
(3, NULL, 7, NULL, NULL),
(4, NULL, 7, NULL, NULL),
(5, NULL, 2, NULL, NULL),
(6, NULL, 5, NULL, NULL),
(7, NULL, NULL, 5, NULL),
(8, NULL, NULL, NULL, 3),
(9, NULL, NULL, NULL, NULL),
(10, NULL, NULL, NULL, NULL),
(11, NULL, NULL, 1, NULL),
(12, NULL, NULL, 1, NULL),
(13, NULL, NULL, 1, NULL),
(14, NULL, NULL, 5, NULL),
(15, NULL, NULL, 5, NULL),
(16, NULL, NULL, 5, NULL),
(17, NULL, NULL, 1, NULL),
(18, NULL, NULL, NULL, NULL),
(19, NULL, NULL, NULL, NULL),
(20, NULL, NULL, NULL, NULL),
(21, NULL, NULL, NULL, NULL),
(22, NULL, NULL, 5, NULL),
(23, NULL, NULL, 5, NULL),
(24, NULL, NULL, NULL, NULL),
(25, NULL, NULL, 5, NULL),
(26, NULL, NULL, 5, NULL),
(27, NULL, NULL, NULL, 3),
(28, NULL, NULL, NULL, 3),
(29, NULL, NULL, NULL, 3),
(30, NULL, NULL, NULL, 3),
(31, NULL, 10, NULL, NULL),
(32, NULL, NULL, 3, NULL),
(33, NULL, NULL, 3, NULL),
(34, NULL, NULL, 7, NULL),
(35, NULL, NULL, 7, NULL),
(37, NULL, NULL, 7, NULL),
(38, NULL, NULL, NULL, 9),
(39, NULL, NULL, NULL, 9),
(40, NULL, NULL, 3, NULL),
(41, NULL, 11, NULL, NULL),
(42, NULL, NULL, 2, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `vehicles`
--

CREATE TABLE `vehicles` (
  `vehicle_id` int(11) NOT NULL,
  `brand` varchar(50) DEFAULT NULL,
  `model` varchar(50) DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `license_plate` varchar(20) DEFAULT NULL,
  `type` enum('Utility Vehicle','Pickup','Medium Truck','Bus','Refrigerated Vehicle','Heavy Duty Vehicle','Agricultural Vehicle') DEFAULT NULL,
  `owner_id` int(11) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `available_without_driver` tinyint(1) DEFAULT 1,
  `vehicle_document` varchar(255) DEFAULT NULL,
  `insurance_document` varchar(255) DEFAULT NULL,
  `location` enum('Mascara','Oran','Sidi Bel Abbes') DEFAULT NULL,
  `daily_rate` decimal(10,2) DEFAULT 0.00,
  `weight` decimal(10,2) DEFAULT NULL,
  `verification_status` enum('Pending','Verified','Rejected') NOT NULL DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `vehicles`
--

INSERT INTO `vehicles` (`vehicle_id`, `brand`, `model`, `year`, `license_plate`, `type`, `owner_id`, `color`, `status`, `description`, `available_without_driver`, `vehicle_document`, `insurance_document`, `location`, `daily_rate`, `weight`, `verification_status`) VALUES
(12, 'Toyota', 'Corolla', 2023, 'DZ-123-AB', 'Utility Vehicle', 1, 'Black', 'Available', 'Good condition, suitable for city driving.', 1, '../Uploads/vehicule/vehicle_doc_1747782693.pdf', '../Uploads/vehicule/insurance_doc_1747782693.pdf', 'Mascara', 5000.00, 1200.00, 'Verified'),
(13, 'toyota', 'hilyx', 2022, 'DZ-456-CD', 'Pickup', 2, 'Blue', 'Available', 'Well-maintained pickup truck.', 1, '../Uploads/vehicule/vehicle_doc_1747782459.pdf', '../Uploads/vehicule/insurance_doc_1747782459.pdf', 'Oran', 4500.00, 1500.00, 'Verified'),
(14, 'Ford', 'Transit', 2021, 'DZ-789-EF', 'Medium Truck', 3, 'White', 'Available', 'Used for transporting goods.', 1, '../Uploads/vehicule/vehicle_doc_1747781733.pdf', '../Uploads/vehicule/insurance_doc_1747781733.pdf', 'Mascara', 7000.00, 3000.00, 'Verified'),
(15, 'Mercedes', 'Sprinter', 2024, 'DZ-101-GH', 'Bus', 1, 'Silver', 'Available', 'Spacious bus for group transportation.', 1, '../Uploads/vehicule/vehicle_doc_1747782103.pdf', '../Uploads/vehicule/insurance_doc_1747782103.pdf', 'Mascara', 9000.00, 4000.00, 'Verified'),
(16, 'Hyundai', 'iLoad', 2020, 'DZ-112-IJ', 'Refrigerated Vehicle', 2, 'Green', 'Available', 'Ideal for transporting cold items.', 1, '../Uploads/vehicule/vehicle_doc_1747781883.pdf', '../Uploads/vehicule/insurance_doc_1747781883.pdf', 'Mascara', 8000.00, 3500.00, 'Verified'),
(17, 'Volvo', 'FH16', 2019, 'DZ-131-KL', 'Heavy Duty Vehicle', 3, 'Red', 'Rented', 'Used for heavy transport and logistics.', 0, '../Uploads/vehicles/fh16_vehicle.pdf', '../Uploads/vehicles/fh16_insurance.pdf', 'Oran', 12000.00, 8000.00, 'Rejected'),
(18, 'Kia', 'Sportage', 2023, 'DZ-141-MN', 'Utility Vehicle', 1, 'Gray', 'Available', 'Modern SUV with great features.', 1, '../Uploads/vehicule/vehicle_doc_1747781993.pdf', '../Uploads/vehicule/insurance_doc_1747781993.pdf', 'Oran', 6000.00, 1600.00, 'Verified');

-- --------------------------------------------------------

--
-- Structure de la table `vehicle_images`
--

CREATE TABLE `vehicle_images` (
  `image_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `image` varchar(255) NOT NULL,
  `is_primary` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `vehicle_images`
--

INSERT INTO `vehicle_images` (`image_id`, `vehicle_id`, `image`, `is_primary`) VALUES
(21, 14, '../Uploads/vehicule/vehicle_img_1747781733_0.png', 1),
(22, 14, '../Uploads/vehicule/vehicle_img_1747781733_1.png', 0),
(23, 14, '../Uploads/vehicule/vehicle_img_1747781733_2.png', 0),
(24, 16, '../Uploads/vehicule/vehicle_img_1747781883_0.png', 1),
(25, 16, '../Uploads/vehicule/vehicle_img_1747781883_1.png', 0),
(26, 16, '../Uploads/vehicule/vehicle_img_1747781883_2.png', 0),
(27, 18, '../Uploads/vehicule/vehicle_img_1747781993_0.png', 1),
(28, 18, '../Uploads/vehicule/vehicle_img_1747781993_1.png', 0),
(29, 18, '../Uploads/vehicule/vehicle_img_1747781993_2.png', 0),
(30, 15, '../Uploads/vehicule/vehicle_img_1747782103_0.png', 1),
(31, 15, '../Uploads/vehicule/vehicle_img_1747782103_1.png', 0),
(32, 15, '../Uploads/vehicule/vehicle_img_1747782103_2.png', 0),
(33, 13, '../Uploads/vehicule/vehicle_img_1747782459_0.png', 1),
(34, 13, '../Uploads/vehicule/vehicle_img_1747782459_1.png', 0),
(35, 13, '../Uploads/vehicule/vehicle_img_1747782459_2.png', 0),
(36, 12, '../Uploads/vehicule/vehicle_img_1747782693_0.png', 1),
(37, 12, '../Uploads/vehicule/vehicle_img_1747782693_1.png', 0),
(38, 12, '../Uploads/vehicule/vehicle_img_1747782693_2.png', 0);

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `administrators`
--
ALTER TABLE `administrators`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Index pour la table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `drivers`
--
ALTER TABLE `drivers`
  ADD PRIMARY KEY (`driver_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `assigned_vehicle_id` (`assigned_vehicle_id`);

--
-- Index pour la table `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`favorite_id`),
  ADD UNIQUE KEY `unique_favorite` (`customer_id`,`vehicle_id`),
  ADD KEY `vehicle_id` (`vehicle_id`);

--
-- Index pour la table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`invoice_id`),
  ADD KEY `rental_id` (`rental_id`),
  ADD KEY `payment_id` (`payment_id`);

--
-- Index pour la table `issues`
--
ALTER TABLE `issues`
  ADD PRIMARY KEY (`issue_id`),
  ADD KEY `rental_id` (`rental_id`);

--
-- Index pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `fk_notifications_admin_id` (`admin_id`),
  ADD KEY `idx_sent_date` (`sent_date`);

--
-- Index pour la table `owners`
--
ALTER TABLE `owners`
  ADD PRIMARY KEY (`owner_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `rental_id` (`rental_id`);

--
-- Index pour la table `rentals`
--
ALTER TABLE `rentals`
  ADD PRIMARY KEY (`rental_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `vehicle_id` (`vehicle_id`),
  ADD KEY `driver_id` (`driver_id`),
  ADD KEY `promotion_id` (`promotion_id`);

--
-- Index pour la table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `rental_id` (`rental_id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Index pour la table `user_types`
--
ALTER TABLE `user_types`
  ADD PRIMARY KEY (`user_type_id`),
  ADD KEY `notification_id` (`notification_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `owner_id` (`owner_id`),
  ADD KEY `driver_id` (`driver_id`);

--
-- Index pour la table `vehicles`
--
ALTER TABLE `vehicles`
  ADD PRIMARY KEY (`vehicle_id`),
  ADD KEY `owner_id` (`owner_id`);

--
-- Index pour la table `vehicle_images`
--
ALTER TABLE `vehicle_images`
  ADD PRIMARY KEY (`image_id`),
  ADD KEY `vehicle_id` (`vehicle_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `administrators`
--
ALTER TABLE `administrators`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `customers`
--
ALTER TABLE `customers`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `drivers`
--
ALTER TABLE `drivers`
  MODIFY `driver_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `favorites`
--
ALTER TABLE `favorites`
  MODIFY `favorite_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `invoice_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `issues`
--
ALTER TABLE `issues`
  MODIFY `issue_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT pour la table `owners`
--
ALTER TABLE `owners`
  MODIFY `owner_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT pour la table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `rentals`
--
ALTER TABLE `rentals`
  MODIFY `rental_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT pour la table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `review_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `user_types`
--
ALTER TABLE `user_types`
  MODIFY `user_type_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT pour la table `vehicles`
--
ALTER TABLE `vehicles`
  MODIFY `vehicle_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT pour la table `vehicle_images`
--
ALTER TABLE `vehicle_images`
  MODIFY `image_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `drivers`
--
ALTER TABLE `drivers`
  ADD CONSTRAINT `drivers_ibfk_1` FOREIGN KEY (`assigned_vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `favorites`
--
ALTER TABLE `favorites`
  ADD CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favorites_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`rental_id`) REFERENCES `rentals` (`rental_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `invoices_ibfk_2` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`payment_id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `issues`
--
ALTER TABLE `issues`
  ADD CONSTRAINT `issues_ibfk_1` FOREIGN KEY (`rental_id`) REFERENCES `rentals` (`rental_id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_admin_id` FOREIGN KEY (`admin_id`) REFERENCES `administrators` (`admin_id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`rental_id`) REFERENCES `rentals` (`rental_id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `rentals`
--
ALTER TABLE `rentals`
  ADD CONSTRAINT `rentals_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `rentals_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `rentals_ibfk_3` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`driver_id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`rental_id`) REFERENCES `rentals` (`rental_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `user_types`
--
ALTER TABLE `user_types`
  ADD CONSTRAINT `user_types_ibfk_1` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`notification_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `user_types_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `user_types_ibfk_3` FOREIGN KEY (`owner_id`) REFERENCES `owners` (`owner_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `user_types_ibfk_4` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`driver_id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `vehicles`
--
ALTER TABLE `vehicles`
  ADD CONSTRAINT `vehicles_ibfk_1` FOREIGN KEY (`owner_id`) REFERENCES `owners` (`owner_id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `vehicle_images`
--
ALTER TABLE `vehicle_images`
  ADD CONSTRAINT `vehicle_images_ibfk_1` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
