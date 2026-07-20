-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Jul 20, 2026 at 01:33 PM
-- Server version: 8.4.7
-- PHP Version: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `zag_members`
--

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

DROP TABLE IF EXISTS `announcements`;
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `audience` enum('All','Members','Homecell Pastors','Pastors') DEFAULT 'All',
  `status` enum('Published','Draft') DEFAULT 'Published',
  `published_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `action` varchar(255) NOT NULL,
  `description` text,
  `details` text,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=190 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `description`, `details`, `ip_address`, `created_at`) VALUES
(1, 2, 'Member Registration', NULL, 'New member registered via system', NULL, '2026-06-11 15:23:43'),
(2, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-06-26 22:58:03'),
(3, 2, 'Member Transfer', NULL, 'Member ID 2 transferred from Homecell 2 to 3', NULL, '2026-06-26 23:13:25'),
(4, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-06-27 18:57:22'),
(5, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-06-27 20:25:57'),
(6, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-06-27 22:25:15'),
(7, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-06-29 08:16:18'),
(8, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-06-29 11:13:37'),
(9, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-06-29 11:46:16'),
(10, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-06-29 19:32:19'),
(11, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-07-01 10:41:41'),
(12, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-07-01 11:57:42'),
(13, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-07-01 15:39:52'),
(14, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-07-01 19:07:00'),
(15, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-07-02 02:15:20'),
(16, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-07-04 13:30:54'),
(17, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-07-05 21:15:07'),
(18, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-07-12 22:26:13'),
(19, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-07-13 13:10:17'),
(20, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-07-13 14:13:14'),
(21, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-07-13 19:35:54'),
(22, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-07-15 06:54:51'),
(23, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-07-17 10:20:11'),
(24, 2, 'DISAPPROVE_MEMBER', 'Disapproved member ID 18', NULL, '::1', '2026-07-17 22:53:55'),
(25, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-17 22:58:42'),
(26, 2, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-17 22:59:56'),
(27, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-17 23:00:24'),
(28, 2, 'PROMOTE_MEMBER', 'Promoted member ID 18 to role 3', NULL, '::1', '2026-07-17 23:01:50'),
(29, 2, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-17 23:03:33'),
(30, 22, 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard', NULL, '::1', '2026-07-17 23:03:38'),
(31, 22, 'CREATE_FAMILY', 'Created family: Mhone Family', NULL, '::1', '2026-07-17 23:05:27'),
(32, 22, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-17 23:05:55'),
(33, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-17 23:06:03'),
(34, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-17 23:20:47'),
(35, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-17 23:22:57'),
(36, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-17 23:23:30'),
(37, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-17 23:24:18'),
(38, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-17 23:27:18'),
(39, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-17 23:28:48'),
(40, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-17 23:34:57'),
(41, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-17 23:37:00'),
(42, 2, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-17 23:37:30'),
(43, 22, 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard', NULL, '::1', '2026-07-17 23:37:40'),
(44, 22, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-17 23:43:43'),
(45, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-17 23:43:53'),
(46, 2, 'PROMOTE_MEMBER', 'Promoted member ID 18 to role 2', NULL, '::1', '2026-07-17 23:44:43'),
(47, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-17 23:49:45'),
(48, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 00:12:08'),
(49, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 00:12:39'),
(50, 2, 'EXPORT_MEMBERS', 'Exported member list to PDF', NULL, '::1', '2026-07-18 00:15:08'),
(51, 2, 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard', NULL, '::1', '2026-07-18 00:15:49'),
(52, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 10:40:24'),
(53, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 12:09:19'),
(54, 2, 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard', NULL, '::1', '2026-07-18 12:10:17'),
(55, 2, 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard', NULL, '::1', '2026-07-18 12:10:56'),
(56, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 12:14:12'),
(57, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 12:14:32'),
(58, 2, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-18 12:14:52'),
(59, 22, 'VIEW_PASTOR_DASHBOARD', 'Church pastor viewed dashboard', NULL, '::1', '2026-07-18 12:15:00'),
(60, 22, 'VIEW_PASTOR_REPORTS', 'Viewed pastor reports page', NULL, '::1', '2026-07-18 12:15:51'),
(61, 22, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-18 12:16:36'),
(62, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 12:24:54'),
(63, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 12:24:59'),
(64, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 12:30:02'),
(65, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 12:57:29'),
(66, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 12:57:30'),
(67, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 12:57:31'),
(68, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 12:57:31'),
(69, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 12:57:31'),
(70, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 12:57:31'),
(71, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 12:57:34'),
(72, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 12:57:38'),
(73, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 13:00:37'),
(74, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 13:00:51'),
(75, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 13:00:52'),
(76, 2, 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard', NULL, '::1', '2026-07-18 13:00:55'),
(77, 2, 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard', NULL, '::1', '2026-07-18 13:00:55'),
(78, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 13:00:58'),
(79, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 13:00:58'),
(80, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 13:00:59'),
(81, 2, 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard', NULL, '::1', '2026-07-18 13:00:59'),
(82, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 13:01:03'),
(83, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 13:01:04'),
(84, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 13:01:29'),
(85, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 13:04:17'),
(86, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 13:04:26'),
(87, 2, 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard', NULL, '::1', '2026-07-18 13:21:13'),
(88, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 13:28:23'),
(89, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 13:28:46'),
(90, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 13:45:02'),
(91, 2, 'PROMOTE_MEMBER', 'Promoted member ID 18 to role 3', NULL, '::1', '2026-07-18 13:45:46'),
(92, 2, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-18 13:46:21'),
(93, 22, 'VIEW_HOMECELL_DASHBOARD', 'Homecell pastor viewed dashboard', NULL, '::1', '2026-07-18 13:53:29'),
(94, 22, 'VIEW_HOMECELL_DASHBOARD', 'Homecell pastor viewed dashboard', NULL, '::1', '2026-07-18 13:53:47'),
(95, 22, 'VIEW_HOMECELL_DASHBOARD', 'Homecell pastor viewed dashboard', NULL, '::1', '2026-07-18 13:54:17'),
(96, 22, 'VIEW_HOMECELL_DASHBOARD', 'Homecell pastor viewed dashboard', NULL, '::1', '2026-07-18 13:54:57'),
(97, 22, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-18 13:55:14'),
(98, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 13:55:27'),
(99, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 13:56:20'),
(100, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 13:57:04'),
(101, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 14:04:21'),
(102, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 14:07:39'),
(103, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 14:08:58'),
(104, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 14:09:08'),
(105, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 14:09:10'),
(106, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 14:09:13'),
(107, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 14:09:16'),
(108, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 14:09:33'),
(109, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 14:10:25'),
(110, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 14:11:28'),
(111, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 14:14:28'),
(112, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 14:16:34'),
(113, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 14:16:54'),
(114, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 14:18:25'),
(115, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-18 14:18:29'),
(116, 2, 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard', NULL, '::1', '2026-07-18 14:24:25'),
(117, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 07:19:41'),
(118, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 07:19:52'),
(119, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 07:19:54'),
(120, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 07:19:56'),
(121, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 07:20:00'),
(122, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 07:20:05'),
(123, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 07:20:08'),
(124, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 07:20:13'),
(125, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 07:22:21'),
(126, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 07:22:34'),
(127, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 08:35:56'),
(128, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 08:37:02'),
(129, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 08:37:57'),
(130, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 08:38:13'),
(131, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 08:38:18'),
(132, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 08:38:30'),
(133, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 08:44:24'),
(134, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 08:44:53'),
(135, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 08:45:02'),
(136, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 08:45:03'),
(137, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 08:45:20'),
(138, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 08:45:59'),
(139, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 08:46:05'),
(140, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 16:28:22'),
(141, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 16:28:38'),
(142, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 16:34:51'),
(143, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 16:38:54'),
(144, 2, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-19 16:39:05'),
(145, 22, 'VIEW_HOMECELL_DASHBOARD', 'Homecell pastor viewed dashboard', NULL, '::1', '2026-07-19 16:39:16'),
(146, 22, 'VIEW_HOMECELL_DASHBOARD', 'Homecell pastor viewed dashboard', NULL, '::1', '2026-07-19 16:39:34'),
(147, 22, 'VIEW_HOMECELL_DASHBOARD', 'Homecell pastor viewed dashboard', NULL, '::1', '2026-07-19 16:39:40'),
(148, 22, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-19 16:39:57'),
(149, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 16:40:07'),
(150, 2, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-19 16:44:55'),
(151, 22, 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard', NULL, '::1', '2026-07-19 16:45:01'),
(152, 22, 'EDIT_FAMILY', 'Updated family ID 1', NULL, '::1', '2026-07-19 16:48:54'),
(153, 22, 'CREATE_FAMILY', 'Created family: Mhone', NULL, '::1', '2026-07-19 16:50:05'),
(154, 22, 'REMOVE_FAMILY_MEMBER', 'Removed member ID 1 from family ID 1', NULL, '::1', '2026-07-19 16:50:17'),
(155, 22, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-19 16:50:31'),
(156, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 16:50:41'),
(157, 2, 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard', NULL, '::1', '2026-07-19 16:53:18'),
(158, 2, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-19 16:53:43'),
(159, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-07-19 16:57:14'),
(160, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 16:57:28'),
(161, 2, 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard', NULL, '::1', '2026-07-19 17:00:34'),
(162, 2, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-19 17:00:50'),
(163, 22, 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard', NULL, '::1', '2026-07-19 17:00:57'),
(164, 22, 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard', NULL, '::1', '2026-07-19 17:01:59'),
(165, 22, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-19 17:02:03'),
(166, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 17:02:20'),
(167, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 17:42:03'),
(168, 2, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-19 17:43:52'),
(169, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 18:26:00'),
(170, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-19 18:34:13'),
(171, 2, 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard', NULL, '::1', '2026-07-19 18:35:00'),
(172, 2, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-19 18:37:25'),
(173, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-20 07:49:56'),
(174, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-20 08:28:01'),
(175, 2, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-20 08:29:04'),
(176, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-20 08:32:08'),
(177, 2, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-20 08:32:39'),
(178, 22, 'VIEW_MEMBER_DASHBOARD', 'Member accessed dashboard', NULL, '::1', '2026-07-20 08:32:46'),
(179, 22, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-20 08:45:57'),
(180, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-20 08:46:07'),
(181, 2, 'DELETE_FAMILY', 'Deleted family ID 1', NULL, '::1', '2026-07-20 08:48:05'),
(182, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-20 08:48:13'),
(183, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-20 08:48:19'),
(184, 2, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-20 08:49:53'),
(185, 0, 'Member Registration', NULL, 'New member registered and awaiting approval', NULL, '2026-07-20 09:06:15'),
(186, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-20 09:06:36'),
(187, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-20 09:08:02'),
(188, 2, 'LOGOUT', 'User logged out', NULL, '::1', '2026-07-20 09:08:44'),
(189, 2, 'VIEW_DASHBOARD', 'Viewed admin dashboard', NULL, '::1', '2026-07-20 10:05:38');

-- --------------------------------------------------------

--
-- Table structure for table `families`
--

DROP TABLE IF EXISTS `families`;
CREATE TABLE IF NOT EXISTS `families` (
  `id` int NOT NULL AUTO_INCREMENT,
  `family_name` varchar(255) NOT NULL,
  `homecell_id` int DEFAULT NULL,
  `created_by` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  KEY `idx_families_homecell` (`homecell_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `families`
--

INSERT INTO `families` (`id`, `family_name`, `homecell_id`, `created_by`, `created_at`, `updated_at`) VALUES
(2, 'Mhone', 2, 22, '2026-07-19 16:50:05', '2026-07-19 16:50:05');

-- --------------------------------------------------------

--
-- Table structure for table `family`
--

DROP TABLE IF EXISTS `family`;
CREATE TABLE IF NOT EXISTS `family` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `family_name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `family_members`
--

DROP TABLE IF EXISTS `family_members`;
CREATE TABLE IF NOT EXISTS `family_members` (
  `id` int NOT NULL AUTO_INCREMENT,
  `family_id` int NOT NULL,
  `member_id` int NOT NULL,
  `relationship_role` varchar(50) NOT NULL,
  `is_beneficiary` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_family_member` (`family_id`,`member_id`),
  KEY `idx_family_members_member` (`member_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `family_members`
--

INSERT INTO `family_members` (`id`, `family_id`, `member_id`, `relationship_role`, `is_beneficiary`, `created_at`) VALUES
(3, 2, 18, 'Creator', 0, '2026-07-19 16:50:05'),
(4, 2, 1, 'Father', 0, '2026-07-19 16:50:05');

-- --------------------------------------------------------

--
-- Table structure for table `family_relationships`
--

DROP TABLE IF EXISTS `family_relationships`;
CREATE TABLE IF NOT EXISTS `family_relationships` (
  `id` int NOT NULL AUTO_INCREMENT,
  `parent_member_id` int NOT NULL,
  `child_member_id` int NOT NULL,
  `relationship` enum('Father','Mother') NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `parent_member_id` (`parent_member_id`,`child_member_id`,`relationship`),
  KEY `child_member_id` (`child_member_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `homecells`
--

DROP TABLE IF EXISTS `homecells`;
CREATE TABLE IF NOT EXISTS `homecells` (
  `id` int NOT NULL AUTO_INCREMENT,
  `homecell_name` varchar(100) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `meeting_place` varchar(255) DEFAULT NULL,
  `pastor_id` int DEFAULT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `homecells`
--

INSERT INTO `homecells` (`id`, `homecell_name`, `location`, `meeting_place`, `pastor_id`, `status`, `created_at`) VALUES
(2, 'Mpunga', NULL, NULL, 22, 'Active', '2026-06-26 19:51:34'),
(3, 'Likangala', NULL, NULL, 20, 'Active', '2026-06-26 22:17:57'),
(4, 'Matawale', NULL, NULL, NULL, 'Active', '2026-06-29 12:29:04'),
(5, 'Mapale', NULL, NULL, NULL, 'Active', '2026-06-29 12:29:17'),
(6, 'Police', NULL, NULL, 16, 'Active', '2026-06-29 12:29:24'),
(7, 'Jerusalem', NULL, NULL, NULL, 'Active', '2026-06-29 12:29:27'),
(8, 'Mulunguzi', NULL, NULL, NULL, 'Active', '2026-06-29 12:29:32'),
(9, 'Old-nice', NULL, NULL, NULL, 'Active', '2026-06-29 12:29:39'),
(10, 'Mtiya', NULL, NULL, NULL, 'Active', '2026-06-29 12:29:46');

-- --------------------------------------------------------

--
-- Table structure for table `members`
--

DROP TABLE IF EXISTS `members`;
CREATE TABLE IF NOT EXISTS `members` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `member_number` varchar(20) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `date_of_birth` date NOT NULL,
  `marital_status` enum('Single','Married','Widowed','Divorced') DEFAULT 'Single',
  `spouse_member_id` int DEFAULT NULL,
  `current_residence` varchar(255) NOT NULL,
  `home_of_origin` varchar(255) NOT NULL,
  `occupation` varchar(150) DEFAULT NULL,
  `workplace` varchar(255) DEFAULT NULL,
  `beneficiaries_count` int DEFAULT '0',
  `profile_photo` varchar(255) DEFAULT NULL,
  `homecell_id` int NOT NULL,
  `ministry_id` int DEFAULT NULL,
  `family_id` int DEFAULT NULL,
  `approved_by` int DEFAULT NULL,
  `disapproved_by` int DEFAULT NULL,
  `disapproved_at` datetime DEFAULT NULL,
  `disapproval_reason` text,
  `approved_at` datetime DEFAULT NULL,
  `status` enum('Pending','Active','Transferred','Deceased','Inactive','Disapproved','Rejected') DEFAULT 'Pending',
  `date_joined` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `member_number` (`member_number`),
  KEY `spouse_member_id` (`spouse_member_id`),
  KEY `homecell_id` (`homecell_id`),
  KEY `approved_by` (`approved_by`),
  KEY `email` (`email`),
  KEY `phone` (`phone`),
  KEY `idx_members_homecell` (`homecell_id`),
  KEY `idx_members_status` (`status`),
  KEY `idx_members_user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `members`
--

INSERT INTO `members` (`id`, `user_id`, `email`, `phone`, `password_hash`, `member_number`, `full_name`, `gender`, `date_of_birth`, `marital_status`, `spouse_member_id`, `current_residence`, `home_of_origin`, `occupation`, `workplace`, `beneficiaries_count`, `profile_photo`, `homecell_id`, `ministry_id`, `family_id`, `approved_by`, `disapproved_by`, `disapproved_at`, `disapproval_reason`, `approved_at`, `status`, `date_joined`, `created_at`, `updated_at`) VALUES
(1, 2, NULL, NULL, NULL, 'ZAG000002', 'Leonard Mhone', 'Male', '1988-11-05', 'Married', NULL, '3 Miles', 'Nkhatabay', 'Business', NULL, 3, 'zag_6a2ad1883d9b4.jpg', 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Active', '2026-06-11', '2026-06-11 15:23:43', '2026-06-26 20:15:37'),
(10, 12, 'gospelkajawo8@gmail.com', '+265993631485', '$2y$10$n3aTuLKSj16hSIXHG6qj0u0jh96WDjt6wUgIJCkU3AkQ8AH0MCRtu', 'ZAG000003', 'Gospel Kajawo', 'Male', '1997-02-02', 'Single', NULL, 'Blantyre', 'zomba', 'IT and Digital assistant officer', 'NBS Bank', 0, 'zag_6a42c804e0840.jpg', 10, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Active', NULL, '2026-06-29 19:32:19', '2026-06-29 19:50:29'),
(11, 13, 'bpindani69@gmail.com', '0999606142', '$2y$10$wY28FUyis9cU1gz0VFf8T.UQkKpz3MElMh9sOVhIa7GfbtwL502pC', 'ZAG000004', 'Bitmon Kachingwe Pindani', 'Male', '1969-03-12', 'Married', NULL, 'Likangala', 'Ntcheu', 'Psychometrics', 'MANEB', 2, 'zag_6a44ee7d65d8c.jpg', 3, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Active', NULL, '2026-07-01 10:41:41', '2026-07-01 10:47:29'),
(12, 14, 'ssisyah2026@gmail.com', '0884156666', '$2y$10$EwNG6vD6reUeHlrpNUCYweDibLRB38LC0DbK8pvAk0YrhQQ4ES1gG', 'ZAG000005', 'Symon Sisya', 'Male', '1968-10-10', 'Married', NULL, 'Zomba', 'Salima', 'Clergy', 'Malawi Assemblies of God', 5, 'zag_6a44fcf6e3966.jpg', 10, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Active', NULL, '2026-07-01 11:57:42', '2026-07-01 14:47:04'),
(13, 15, 'rnankuyu@gmail.com', '0991378921', '$2y$10$oIK2UIXPLwsa6050uwZ7Ruk8Y636jVLN1DDzDSdYcOYIcIhB9kOJG', 'ZAG000006', 'Regina Nankuyu', 'Female', '1977-09-08', 'Married', NULL, 'Mulunguzi', 'Ntcheu', 'HR', 'Zomba City Council', 4, 'zag_6a45347dec039.jpg', 8, NULL, NULL, 2, NULL, NULL, NULL, '2026-07-01 11:09:48', 'Active', NULL, '2026-07-01 15:39:52', '2026-07-01 18:09:48'),
(14, 16, 'wisemanmalema@yahoo.com', '0999945404', '$2y$10$rX3VcozTsBgzvnOeEd.chuAnJWBGAbxbeVQ9aWjAcqVpP/lhKkrZ6', 'ZAG000007', 'Wiseman Malema', 'Male', '1975-01-11', 'Married', NULL, 'Police lines', 'Karonga', 'Police officer', 'Zomba', 2, NULL, 6, NULL, NULL, 2, NULL, NULL, NULL, '2026-07-01 12:32:57', 'Active', NULL, '2026-07-01 19:07:00', '2026-07-01 19:32:57'),
(15, 17, 'paulchipeni7@gmail.com', '0982130800', '$2y$10$MjYaZiKjVDvETEeYqBgpwObBoDNmEiz56yPkYO93EyQ7f4i/7XweG', 'ZAG000008', 'Paul Chipeni', 'Male', '2000-01-09', 'Married', NULL, 'police college', 'ntchisi', 'Airtel money and TNM mpamba agent', 'zomba city', 3, 'zag_6a45c9012ce2f.png', 6, NULL, NULL, 16, NULL, NULL, NULL, '2026-07-02 08:28:30', 'Active', NULL, '2026-07-02 02:15:20', '2026-07-02 15:28:30'),
(16, 18, 'cchiwaula76@gmail.com', '0888852899', '$2y$10$slVZo81IAtlsr46fbIUSPO7QxOwDh5aIJPwR6YAmeQIznlz.f41Ya', 'ZAG000009', 'Charles Chiwaula', 'Male', '1963-07-13', 'Married', NULL, 'Zomba', 'Ntcheu', 'Designer', 'Maneb', 1, 'zag_6a490a8962f5a.jpg', 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Active', NULL, '2026-07-04 13:30:54', '2026-07-04 13:33:47'),
(17, 19, 'thandizojosiahmchs@gmail.com', '+265991214478', '$2y$10$OR2i1NrTVEjVSNygN2I8ZefqOpXwYdf2Y/9AWBrr50b9MRtihoAJ.', 'ZAG000010', 'Thandizo David Josiah', 'Male', '1990-12-18', 'Married', NULL, 'Ndola', 'Liwonde', 'Optometrist', 'ZCH MOH', 4, 'zag_6a4ac91c80358.png', 7, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Active', NULL, '2026-07-05 21:15:07', '2026-07-06 14:21:36'),
(18, 22, 'destinymhone91@gmail.com', '0883693369', '$2y$10$5UEstPC7XZRzob2Q0cYnduFRS6aG0MmoUS1kWiyIrfmSf8TlivsWW', 'ZAG000011', 'Destiny Mhone', 'Male', '2020-07-12', 'Single', NULL, '3 Miles, Zomba', 'Thyolo', 'Student', 'MAT ACADEMY', 0, NULL, 2, NULL, NULL, 2, NULL, NULL, NULL, '2026-07-18 00:56:33', 'Active', NULL, '2026-07-12 22:26:13', '2026-07-17 22:56:33'),
(19, NULL, 'noelchidothi24@gmail.com', '0881925374', '$2y$10$2Vw96xkADtIH5L9hfXmfU..Cq/NZiZ279xTBmtIRiIh0TF8HKEjHu', 'ZAG000012', 'Noel Chidothi', 'Male', '1994-07-24', 'Married', NULL, 'Ndola', 'Lilongwe', 'Business', 'Self', 2, NULL, 7, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Pending', NULL, '2026-07-13 13:10:17', '2026-07-13 13:10:17'),
(20, NULL, 'andrewkholowamw@gmail.com', '0884502877', '$2y$10$XoHyFBNjRBm/xogyTYSqie754qJIrAmiQTNgT9TVi4mwEHPFo3teW', 'ZAG000013', 'Andrew Kholowa', 'Male', '1998-10-11', 'Married', NULL, 'Ndola', 'Chinamwali, Zomba', 'Employed', 'MRA', 1, NULL, 4, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Pending', NULL, '2026-07-13 14:13:14', '2026-07-13 14:13:14'),
(21, NULL, 'onzeoliver5@gmail.com', '+265884096552', '$2y$10$MStnMlsOA6n/EmfL5CsNuuoQwnfDAVjUeMQY8HZsC9XOPsrA.Ay/W', 'ZAG000014', 'Oliver Jeremani', 'Male', '1987-05-25', 'Married', NULL, 'Ndola', 'Zomba', '', 'UNIMA', 2, NULL, 7, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Pending', NULL, '2026-07-13 19:35:54', '2026-07-13 19:35:54'),
(22, 20, 'chikumbutsokaliza@gmail.com', '0882016596', '$2y$10$/IEwQPXmgDeb9hpP09dCC.geovQH7M1MU7LtJH834Nroz61VQqj36', 'ZAG000015', 'Chikumbutso Kaliza', 'Male', '1994-12-21', 'Married', NULL, 'Zomba', 'Ntchisi', 'Customer Relations Officer', 'Ufulu finance ltd', 7, NULL, 3, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Active', NULL, '2026-07-15 06:54:51', '2026-07-15 11:58:10'),
(23, 21, 'jjchunga.chunga@gmail.com', '0995623818', '$2y$10$s6UFxHlYvf6tC91O3Xud2OWmCnESH124kTbGdOMF1SjtezUEYmn4G', 'ZAG000016', 'Josepj J. Chunga', 'Male', '1982-05-12', 'Married', NULL, 'Matawale', 'Dowa', 'Academic', 'University of Malawi', 5, NULL, 4, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Active', NULL, '2026-07-17 10:20:11', '2026-07-17 10:23:19'),
(24, NULL, 'magangabrenda04@gmail.com', '0881756169', '$2y$10$vaLlgSlcglL5V81p3Y0jdenWYjvj.ZkJHG6XUaYBwT1Qt6nRRNNoq', 'ZAG000017', 'Brenda Maganga', 'Female', '1992-04-14', 'Married', NULL, '3 Miles', 'Thyolo', 'Nurse', 'Zomba Central Hospital', 1, 'zag_6a5d01856f466.webp', 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Pending', NULL, '2026-07-19 16:57:14', '2026-07-19 16:57:14'),
(25, NULL, 'rhemamhone@gmail.com', '0881610633', '$2y$10$Z2RYbppsuzTY5MguFYIyOe5ZdKjvfeS4o9myv7keOW4DxgmjtLI.i', 'ZAG000018', 'Rhema Mhone', 'Female', '2023-07-12', 'Single', NULL, '3 Miles', 'Thyolo', 'Student', 'MAT Academy', 0, 'zag_6a5de163c5715.jpg', 2, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Pending', NULL, '2026-07-20 09:06:15', '2026-07-20 09:06:15');

-- --------------------------------------------------------

--
-- Table structure for table `member_children`
--

DROP TABLE IF EXISTS `member_children`;
CREATE TABLE IF NOT EXISTS `member_children` (
  `id` int NOT NULL AUTO_INCREMENT,
  `member_id` int NOT NULL,
  `child_member_id` int DEFAULT NULL,
  `child_name` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `member_id` (`member_id`),
  KEY `child_member_id` (`child_member_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `member_ministries`
--

DROP TABLE IF EXISTS `member_ministries`;
CREATE TABLE IF NOT EXISTS `member_ministries` (
  `id` int NOT NULL AUTO_INCREMENT,
  `member_id` int NOT NULL,
  `ministry_id` int NOT NULL,
  `assigned_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_member_ministry` (`member_id`,`ministry_id`),
  KEY `ministry_id` (`ministry_id`)
) ENGINE=MyISAM AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `member_ministries`
--

INSERT INTO `member_ministries` (`id`, `member_id`, `ministry_id`, `assigned_at`) VALUES
(2, 1, 3, '2026-06-26 20:15:37'),
(3, 2, 2, '2026-06-26 22:54:42'),
(5, 3, 2, '2026-06-26 23:18:26'),
(8, 4, 1, '2026-06-27 19:53:56'),
(9, 5, 2, '2026-06-27 20:25:57'),
(10, 6, 1, '2026-06-27 22:25:15'),
(11, 7, 1, '2026-06-29 08:16:18'),
(12, 8, 2, '2026-06-29 11:13:37'),
(13, 9, 2, '2026-06-29 11:46:16'),
(14, 10, 5, '2026-06-29 19:32:19'),
(15, 11, 3, '2026-07-01 10:41:41'),
(16, 12, 3, '2026-07-01 11:57:42'),
(17, 13, 1, '2026-07-01 15:39:52'),
(18, 14, 3, '2026-07-01 19:07:00'),
(19, 15, 5, '2026-07-02 02:15:20'),
(20, 16, 3, '2026-07-04 13:30:54'),
(21, 17, 2, '2026-07-05 21:15:07'),
(22, 18, 2, '2026-07-12 22:26:13'),
(23, 19, 3, '2026-07-13 13:10:17'),
(24, 20, 3, '2026-07-13 14:13:14'),
(25, 21, 3, '2026-07-13 19:35:54'),
(26, 22, 3, '2026-07-15 06:54:51'),
(27, 23, 3, '2026-07-17 10:20:11'),
(28, 24, 1, '2026-07-19 16:57:14'),
(29, 24, 6, '2026-07-19 16:57:14'),
(30, 25, 2, '2026-07-20 09:06:15');

-- --------------------------------------------------------

--
-- Table structure for table `member_positions`
--

DROP TABLE IF EXISTS `member_positions`;
CREATE TABLE IF NOT EXISTS `member_positions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `member_id` int NOT NULL,
  `position_id` int NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `member_id` (`member_id`),
  KEY `position_id` (`position_id`)
) ENGINE=MyISAM AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `member_positions`
--

INSERT INTO `member_positions` (`id`, `member_id`, `position_id`, `start_date`, `end_date`, `is_active`, `created_at`) VALUES
(1, 1, 1, NULL, NULL, 1, '2026-06-11 15:23:43'),
(2, 10, 5, NULL, NULL, 1, '2026-06-29 19:32:19'),
(3, 11, 1, NULL, NULL, 1, '2026-07-01 10:41:41'),
(4, 12, 6, NULL, NULL, 1, '2026-07-01 11:57:42'),
(5, 13, 6, NULL, NULL, 1, '2026-07-01 15:39:52'),
(6, 14, 1, NULL, NULL, 1, '2026-07-01 19:07:00'),
(7, 16, 4, NULL, NULL, 1, '2026-07-04 13:30:54'),
(8, 17, 1, NULL, NULL, 1, '2026-07-05 21:15:07'),
(9, 19, 2, NULL, NULL, 1, '2026-07-13 13:10:17'),
(10, 22, 6, NULL, NULL, 1, '2026-07-15 06:54:51'),
(11, 23, 1, NULL, NULL, 1, '2026-07-17 10:20:11');

-- --------------------------------------------------------

--
-- Table structure for table `member_relationships`
--

DROP TABLE IF EXISTS `member_relationships`;
CREATE TABLE IF NOT EXISTS `member_relationships` (
  `id` int NOT NULL AUTO_INCREMENT,
  `member_id` int NOT NULL,
  `related_member_id` int NOT NULL,
  `relationship` enum('spouse','child','parent') NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `member_relationships`
--

INSERT INTO `member_relationships` (`id`, `member_id`, `related_member_id`, `relationship`, `created_at`) VALUES
(1, 1, 2, 'child', '2026-06-26 23:07:47'),
(2, 1, 4, 'spouse', '2026-06-27 19:25:07'),
(3, 4, 1, 'spouse', '2026-06-27 19:25:07'),
(4, 1, 5, 'child', '2026-06-27 21:13:51'),
(5, 1, 6, 'spouse', '2026-06-29 07:56:33'),
(6, 6, 1, 'spouse', '2026-06-29 07:56:33'),
(7, 1, 7, 'spouse', '2026-06-29 08:23:24'),
(8, 7, 1, 'spouse', '2026-06-29 08:23:24'),
(9, 23, 1, 'parent', '2026-07-17 10:58:33'),
(10, 23, 20, 'child', '2026-07-17 11:02:31'),
(11, 23, 17, 'child', '2026-07-17 11:02:55');

-- --------------------------------------------------------

--
-- Table structure for table `member_transfers`
--

DROP TABLE IF EXISTS `member_transfers`;
CREATE TABLE IF NOT EXISTS `member_transfers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `member_id` int NOT NULL,
  `from_homecell_id` int DEFAULT NULL,
  `to_homecell_id` int NOT NULL,
  `reason` text,
  `transferred_by` int NOT NULL,
  `transferred_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `member_transfers`
--

INSERT INTO `member_transfers` (`id`, `member_id`, `from_homecell_id`, `to_homecell_id`, `reason`, `transferred_by`, `transferred_at`) VALUES
(1, 2, 2, 3, '', 2, '2026-06-26 23:13:25');

-- --------------------------------------------------------

--
-- Table structure for table `ministries`
--

DROP TABLE IF EXISTS `ministries`;
CREATE TABLE IF NOT EXISTS `ministries` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ministry_name` varchar(100) NOT NULL,
  `description` text,
  `ministry_type` varchar(20) NOT NULL DEFAULT 'other',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `leader_id` int DEFAULT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `ministry_name` (`ministry_name`)
) ENGINE=MyISAM AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `ministries`
--

INSERT INTO `ministries` (`id`, `ministry_name`, `description`, `ministry_type`, `created_at`, `leader_id`, `status`) VALUES
(1, 'OMC', 'For all Women', 'core', '2026-06-11 09:55:11', NULL, 'Active'),
(2, 'Children', 'For All Children', 'core', '2026-06-11 09:55:11', NULL, 'Active'),
(3, 'Men', 'For all Men', 'core', '2026-06-11 09:55:11', NULL, 'Active'),
(5, 'Youth', 'For boys and girls before young adults and after Children Ministry', 'core', '2026-06-11 09:55:11', NULL, 'Active'),
(6, 'Young Couples', 'For families below 10 years in marriage', 'other', '2026-06-27 20:12:19', NULL, 'Active'),
(7, 'Royal Ranger', 'An elective ministry inside Children Ministry', 'other', '2026-07-17 23:13:10', NULL, 'Active'),
(8, 'Young Adults', 'Those between Youth and Men', 'other', '2026-07-17 23:13:46', NULL, 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `role_id` int DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `homecell_id` int DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text,
  `link` varchar(255) DEFAULT NULL,
  `actor` varchar(150) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `role_id`, `user_id`, `homecell_id`, `title`, `message`, `link`, `actor`, `is_read`, `created_at`) VALUES
(1, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Destiny Mhone has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=3', 'destinymhone@gmail.com', 1, '2026-06-26 22:58:05'),
(2, 3, NULL, 2, 'New member registration awaiting approval', 'Member Destiny Mhone has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=3', 'destinymhone@gmail.com', 0, '2026-06-26 22:58:05'),
(3, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Brenda Maganga Mhone has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=4', 'magangabrenda04@gmail.com', 1, '2026-06-27 18:57:22'),
(4, 3, NULL, 2, 'New member registration awaiting approval', 'Member Brenda Maganga Mhone has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=4', 'magangabrenda04@gmail.com', 0, '2026-06-27 18:57:39'),
(5, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Destiny Mhone has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=5', 'destinymhone9@gmail.com', 1, '2026-06-27 20:25:57'),
(6, 3, NULL, 2, 'New member registration awaiting approval', 'Member Destiny Mhone has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=5', 'destinymhone9@gmail.com', 0, '2026-06-27 20:25:57'),
(7, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Brenda Maganga Mhone has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=6', 'magangabrenda04@gmail.com', 1, '2026-06-27 22:25:15'),
(8, 3, NULL, 2, 'New member registration awaiting approval', 'Member Brenda Maganga Mhone has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=6', 'magangabrenda04@gmail.com', 0, '2026-06-27 22:25:15'),
(9, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Brenda Maganga Mhone has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=7', 'magangabrenda04@gmail.com', 1, '2026-06-29 08:16:18'),
(10, 3, NULL, 2, 'New member registration awaiting approval', 'Member Brenda Maganga Mhone has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=7', 'magangabrenda04@gmail.com', 0, '2026-06-29 08:16:19'),
(11, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Destiny Mhone has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=8', 'destinymhone91@gmail.com', 1, '2026-06-29 11:13:37'),
(12, 3, NULL, 2, 'New member registration awaiting approval', 'Member Destiny Mhone has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=8', 'destinymhone91@gmail.com', 0, '2026-06-29 11:13:37'),
(13, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Rhema Mhone has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=9', 'itecictesolutions@gmail.com', 1, '2026-06-29 11:46:16'),
(14, 3, NULL, 2, 'New member registration awaiting approval', 'Member Rhema Mhone has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=9', 'itecictesolutions@gmail.com', 0, '2026-06-29 11:46:17'),
(15, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Gospel Kajawo has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=10', 'gospelkajawo8@gmail.com', 1, '2026-06-29 19:32:19'),
(16, 3, NULL, 10, 'New member registration awaiting approval', 'Member Gospel Kajawo has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=10', 'gospelkajawo8@gmail.com', 0, '2026-06-29 19:32:19'),
(17, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Bitmon Kachingwe Pindani has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=11', 'bpindani69@gmail.com', 1, '2026-07-01 10:41:41'),
(18, 3, NULL, 3, 'New member registration awaiting approval', 'Member Bitmon Kachingwe Pindani has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=11', 'bpindani69@gmail.com', 0, '2026-07-01 10:41:41'),
(19, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Symon Sisya has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=12', 'ssisyah2026@gmail.com', 1, '2026-07-01 11:57:42'),
(20, 3, NULL, 10, 'New member registration awaiting approval', 'Member Symon Sisya has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=12', 'ssisyah2026@gmail.com', 0, '2026-07-01 11:57:42'),
(21, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Regina Nankuyu has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=13', 'rnankuyu@gmail.com', 1, '2026-07-01 15:39:52'),
(22, 3, NULL, 8, 'New member registration awaiting approval', 'Member Regina Nankuyu has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=13', 'rnankuyu@gmail.com', 0, '2026-07-01 15:39:52'),
(23, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Wiseman Malema has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=14', 'wisemanmalema@yahoo.com', 1, '2026-07-01 19:07:00'),
(24, 3, NULL, 6, 'New member registration awaiting approval', 'Member Wiseman Malema has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=14', 'wisemanmalema@yahoo.com', 0, '2026-07-01 19:07:00'),
(25, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Paul Chipeni has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=15', 'paulchipeni7@gmail.com', 1, '2026-07-02 02:15:20'),
(26, 3, NULL, 6, 'New member registration awaiting approval', 'Member Paul Chipeni has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=15', 'paulchipeni7@gmail.com', 0, '2026-07-02 02:15:20'),
(27, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Charles Chiwaula has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=16', 'cchiwaula76@gmail.com', 1, '2026-07-04 13:30:54'),
(28, 3, NULL, 2, 'New member registration awaiting approval', 'Member Charles Chiwaula has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=16', 'cchiwaula76@gmail.com', 0, '2026-07-04 13:30:54'),
(29, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Thandizo David Josiah has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=17', 'thandizojosiahmchs@gmail.com', 1, '2026-07-05 21:15:07'),
(30, 3, NULL, 7, 'New member registration awaiting approval', 'Member Thandizo David Josiah has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=17', 'thandizojosiahmchs@gmail.com', 0, '2026-07-05 21:15:07'),
(31, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Destiny Mhone has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=18', 'destinymhone91@gmail.com', 1, '2026-07-12 22:26:13'),
(32, 3, NULL, 2, 'New member registration awaiting approval', 'Member Destiny Mhone has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=18', 'destinymhone91@gmail.com', 0, '2026-07-12 22:26:13'),
(33, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Noel Chidothi has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=19', 'noelchidothi24@gmail.com', 1, '2026-07-13 13:10:17'),
(34, 3, NULL, 7, 'New member registration awaiting approval', 'Member Noel Chidothi has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=19', 'noelchidothi24@gmail.com', 0, '2026-07-13 13:10:17'),
(35, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Andrew Kholowa has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=20', 'andrewkholowamw@gmail.com', 1, '2026-07-13 14:13:14'),
(36, 3, NULL, 4, 'New member registration awaiting approval', 'Member Andrew Kholowa has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=20', 'andrewkholowamw@gmail.com', 0, '2026-07-13 14:13:14'),
(37, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Oliver Jeremani has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=21', 'onzeoliver5@gmail.com', 1, '2026-07-13 19:35:54'),
(38, 3, NULL, 7, 'New member registration awaiting approval', 'Member Oliver Jeremani has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=21', 'onzeoliver5@gmail.com', 0, '2026-07-13 19:35:54'),
(39, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Chikumbutso Kaliza has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=22', 'chikumbutsokaliza@gmail.com', 1, '2026-07-15 06:54:51'),
(40, 3, NULL, 3, 'New member registration awaiting approval', 'Member Chikumbutso Kaliza has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=22', 'chikumbutsokaliza@gmail.com', 0, '2026-07-15 06:54:51'),
(41, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Josepj J. Chunga has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=23', 'jjchunga.chunga@gmail.com', 1, '2026-07-17 10:20:11'),
(42, 3, NULL, 4, 'New member registration awaiting approval', 'Member Josepj J. Chunga has registered and is awaiting approval.', 'https://zombaassemblies.ct.ws/admin/member-profile.php?id=23', 'jjchunga.chunga@gmail.com', 0, '2026-07-17 10:20:11'),
(43, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Brenda Maganga has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=24', 'magangabrenda04@gmail.com', 1, '2026-07-19 16:57:14'),
(44, 3, NULL, 2, 'New member registration awaiting approval', 'Member Brenda Maganga has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=24', 'magangabrenda04@gmail.com', 0, '2026-07-19 16:57:14'),
(45, 1, NULL, NULL, 'New member registration awaiting approval', 'Member Rhema Mhone has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=25', 'rhemamhone@gmail.com', 0, '2026-07-20 09:06:15'),
(46, 3, NULL, 2, 'New member registration awaiting approval', 'Member Rhema Mhone has registered and is awaiting approval.', 'http://localhost/ZAG-CMMS/admin/member-profile.php?id=25', 'rhemamhone@gmail.com', 0, '2026-07-20 09:06:15');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `token`, `expires_at`, `created_at`) VALUES
(1, 21, '2eae026ecf974664f0fd7e9cdf6161e5bcdda173c9d3e91380b091d3f2d414eb', '2026-07-17 14:23:49', '2026-07-17 10:23:49');

-- --------------------------------------------------------

--
-- Table structure for table `positions`
--

DROP TABLE IF EXISTS `positions`;
CREATE TABLE IF NOT EXISTS `positions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `position_name` varchar(100) NOT NULL,
  `description` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `position_name` (`position_name`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `positions`
--

INSERT INTO `positions` (`id`, `position_name`, `description`, `created_at`) VALUES
(1, 'Elder', NULL, '2026-06-11 09:56:27'),
(2, 'Deacon', NULL, '2026-06-11 09:56:27'),
(3, 'Treasurer', NULL, '2026-06-11 09:56:27'),
(4, 'Secretary', NULL, '2026-06-11 09:56:27'),
(5, 'Ministry Leader', 'Someone who is leading a certain ministry like OMC, Youth etc', '2026-06-11 09:56:27'),
(6, 'Homecell Pastor', NULL, '2026-06-11 09:56:27');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
CREATE TABLE IF NOT EXISTS `roles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `role_name` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `role_name` (`role_name`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `role_name`, `created_at`) VALUES
(1, 'Administrator', '2026-06-11 09:52:29'),
(2, 'Church Pastor', '2026-06-11 09:52:29'),
(3, 'Homecell Pastor', '2026-06-11 09:52:29'),
(4, 'Member', '2026-06-11 09:52:29');

-- --------------------------------------------------------

--
-- Table structure for table `transfers`
--

DROP TABLE IF EXISTS `transfers`;
CREATE TABLE IF NOT EXISTS `transfers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `member_id` int NOT NULL,
  `from_homecell_id` int NOT NULL,
  `to_homecell_id` int NOT NULL,
  `transfer_date` date NOT NULL,
  `status` enum('Pending','Completed','Rejected') DEFAULT 'Pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `member_id` (`member_id`),
  KEY `from_homecell_id` (`from_homecell_id`),
  KEY `to_homecell_id` (`to_homecell_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `role_id` int NOT NULL DEFAULT '4',
  `full_name` varchar(150) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email_verified` tinyint(1) DEFAULT '0',
  `failed_attempts` int DEFAULT '0',
  `locked_until` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `profile_photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `last_activity` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `phone` (`phone`),
  KEY `role_id` (`role_id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `role_id`, `full_name`, `email`, `phone`, `password`, `email_verified`, `failed_attempts`, `locked_until`, `last_login`, `status`, `profile_photo`, `created_at`, `updated_at`, `last_activity`) VALUES
(2, 1, '', 'leonardjmhone@gmail.com', '0992919716', '$2y$10$Ix/ajvdZr.tDNE12WPql0.IYxJ2J7ENWeQN9K/6EVHq.QTGPRcNri', 0, 0, NULL, '2026-07-20 12:05:38', 'Active', NULL, '2026-06-11 15:23:43', '2026-07-20 10:05:38', NULL),
(12, 4, 'Gospel Kajawo', 'gospelkajawo8@gmail.com', '+265993631485', '$2y$10$n3aTuLKSj16hSIXHG6qj0u0jh96WDjt6wUgIJCkU3AkQ8AH0MCRtu', 0, 0, NULL, NULL, 'Active', NULL, '2026-06-29 19:50:29', '2026-06-29 19:59:12', NULL),
(13, 1, 'Bitmon Kachingwe Pindani', 'bpindani69@gmail.com', '0999606142', '$2y$10$wY28FUyis9cU1gz0VFf8T.UQkKpz3MElMh9sOVhIa7GfbtwL502pC', 0, 0, NULL, NULL, 'Active', NULL, '2026-07-01 10:47:29', '2026-07-17 10:25:08', NULL),
(14, 1, 'Symon Sisya', 'ssisyah2026@gmail.com', '0884156666', '$2y$10$EwNG6vD6reUeHlrpNUCYweDibLRB38LC0DbK8pvAk0YrhQQ4ES1gG', 0, 0, NULL, NULL, 'Active', NULL, '2026-07-01 14:47:04', '2026-07-01 14:47:30', NULL),
(15, 4, 'Regina Nankuyu', 'rnankuyu@gmail.com', '0991378921', '$2y$10$oIK2UIXPLwsa6050uwZ7Ruk8Y636jVLN1DDzDSdYcOYIcIhB9kOJG', 0, 0, NULL, NULL, 'Active', NULL, '2026-07-01 18:09:48', '2026-07-01 18:09:48', NULL),
(16, 3, 'Wiseman Malema', 'wisemanmalema@yahoo.com', '0999945404', '$2y$10$IlmyjNXXhgth1EV9WKSd4u8fARtODqiPzZW9fo12j/QD5JzMDtWBq', 0, 0, NULL, '2026-07-12 07:53:21', 'Active', NULL, '2026-07-01 19:32:57', '2026-07-12 14:53:21', NULL),
(17, 4, 'Paul Chipeni', 'paulchipeni7@gmail.com', '0982130800', '$2y$10$MjYaZiKjVDvETEeYqBgpwObBoDNmEiz56yPkYO93EyQ7f4i/7XweG', 0, 0, NULL, NULL, 'Active', NULL, '2026-07-02 15:28:30', '2026-07-02 15:28:30', NULL),
(18, 4, 'Charles Chiwaula', 'cchiwaula76@gmail.com', '0888852899', '$2y$10$slVZo81IAtlsr46fbIUSPO7QxOwDh5aIJPwR6YAmeQIznlz.f41Ya', 0, 0, NULL, NULL, 'Active', NULL, '2026-07-04 13:33:47', '2026-07-04 13:33:47', NULL),
(19, 4, 'Thandizo David Josiah', 'thandizojosiahmchs@gmail.com', '+265991214478', '$2y$10$OR2i1NrTVEjVSNygN2I8ZefqOpXwYdf2Y/9AWBrr50b9MRtihoAJ.', 0, 0, NULL, NULL, 'Active', NULL, '2026-07-06 14:21:36', '2026-07-06 14:21:36', NULL),
(20, 3, 'Chikumbutso Kaliza', 'chikumbutsokaliza@gmail.com', '0882016596', '$2y$10$/IEwQPXmgDeb9hpP09dCC.geovQH7M1MU7LtJH834Nroz61VQqj36', 0, 0, NULL, NULL, 'Active', NULL, '2026-07-15 11:58:10', '2026-07-15 12:31:08', NULL),
(21, 1, 'Josepj J. Chunga', 'jjchunga.chunga@gmail.com', '0995623818', '$2y$10$uS3YyIAlUACIK6tCCwv76eA9ETPczNBtrPXkcS/gL8y1i03KnHZge', 0, 0, NULL, '2026-07-17 03:30:44', 'Active', NULL, '2026-07-17 10:23:19', '2026-07-17 10:30:44', NULL),
(22, 4, 'Destiny Mhone', 'destinymhone91@gmail.com', '0883693369', '$2y$10$YWRTodfBwvEO90Xoc8lhJuMRATY2FG/jq8J3n70Y83/en.kdWKrz6', 0, 0, NULL, '2026-07-20 10:32:46', 'Active', NULL, '2026-07-17 22:56:33', '2026-07-20 08:32:46', NULL);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `families`
--
ALTER TABLE `families`
  ADD CONSTRAINT `families_ibfk_1` FOREIGN KEY (`homecell_id`) REFERENCES `homecells` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `families_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `family_members`
--
ALTER TABLE `family_members`
  ADD CONSTRAINT `family_members_ibfk_1` FOREIGN KEY (`family_id`) REFERENCES `families` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `family_members_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
