-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 11, 2026 at 06:14 AM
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
-- Database: `payroll_standard`
--

-- --------------------------------------------------------

--
-- Table structure for table `agencies`
--

CREATE TABLE `agencies` (
  `id` int(11) NOT NULL,
  `agency_code` varchar(20) DEFAULT NULL,
  `building_id` int(11) NOT NULL,
  `name` varchar(160) NOT NULL,
  `contact_person` varchar(120) DEFAULT NULL,
  `contact_number` varchar(60) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `agencies`
--

INSERT INTO `agencies` (`id`, `agency_code`, `building_id`, `name`, `contact_person`, `contact_number`, `created_at`, `updated_at`) VALUES
(2, 'AGY-002', 2, 'GLOCKE', 'LISPU', '09613305280', '2026-02-17 01:46:38', NULL),
(7, 'AGY-TEST-PAY', 4, 'CCS', 'SYSTEM', '00000000000', '2026-03-28 19:09:57', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `attendance_approvals`
--

CREATE TABLE `attendance_approvals` (
  `id` bigint(20) NOT NULL,
  `agency_id` int(11) NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `status` enum('draft','agency_submitted','operator_approved') NOT NULL DEFAULT 'draft',
  `generated_by` int(11) DEFAULT NULL,
  `generated_at` datetime DEFAULT NULL,
  `submitted_by` int(11) DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `operator_approved_by` int(11) DEFAULT NULL,
  `operator_approved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_approvals`
--

INSERT INTO `attendance_approvals` (`id`, `agency_id`, `period_start`, `period_end`, `status`, `generated_by`, `generated_at`, `submitted_by`, `submitted_at`, `operator_approved_by`, `operator_approved_at`, `created_at`, `updated_at`) VALUES
(1, 7, '2026-03-01', '2026-03-04', 'operator_approved', 1, '2026-03-28 23:32:15', 1, '2026-03-28 23:32:32', 1, '2026-03-28 23:35:30', '2026-03-28 23:32:15', '2026-03-28 23:35:30'),
(4, 7, '2026-03-28', '2026-03-28', 'operator_approved', 1, '2026-03-28 23:39:06', 1, '2026-03-28 23:39:09', 1, '2026-03-28 23:39:12', '2026-03-28 23:39:06', '2026-03-28 23:39:12');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_corrections`
--

CREATE TABLE `attendance_corrections` (
  `id` bigint(20) NOT NULL,
  `timesheet_id` bigint(20) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `work_date` date NOT NULL,
  `original_time_in` datetime DEFAULT NULL,
  `original_time_out` datetime DEFAULT NULL,
  `proposed_time_in` datetime DEFAULT NULL,
  `proposed_time_out` datetime DEFAULT NULL,
  `corrected_time_in` datetime DEFAULT NULL,
  `corrected_time_out` datetime DEFAULT NULL,
  `applied_minutes_worked` int(11) NOT NULL DEFAULT 0,
  `applied_minutes_late` int(11) NOT NULL DEFAULT 0,
  `applied_minutes_ut` int(11) NOT NULL DEFAULT 0,
  `applied_minutes_ot` int(11) NOT NULL DEFAULT 0,
  `applied_minutes_nd` int(11) NOT NULL DEFAULT 0,
  `reason` text NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `requested_by` int(11) NOT NULL,
  `requested_at` datetime NOT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `decision_notes` text DEFAULT NULL,
  `applied_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attendance_logs`
--

CREATE TABLE `attendance_logs` (
  `id` bigint(20) NOT NULL,
  `biometrics_uid` varchar(30) NOT NULL,
  `log_time` datetime NOT NULL,
  `device_ip` varchar(60) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_logs`
--

INSERT INTO `attendance_logs` (`id`, `biometrics_uid`, `log_time`, `device_ip`, `created_at`) VALUES
(71, '1', '2026-03-04 09:12:48', '192.168.100.22', '2026-03-28 23:06:09'),
(72, '1', '2026-03-04 09:26:47', '192.168.100.22', '2026-03-28 23:06:09'),
(73, '1', '2026-03-04 09:44:18', '192.168.100.22', '2026-03-28 23:06:09'),
(74, '1', '2026-03-04 09:57:29', '192.168.100.22', '2026-03-28 23:06:09'),
(75, '1', '2026-03-04 10:29:18', '192.168.100.22', '2026-03-28 23:06:09'),
(76, '1', '2026-03-04 11:03:40', '192.168.100.22', '2026-03-28 23:06:09'),
(77, '1', '2026-03-04 11:16:01', '192.168.100.22', '2026-03-28 23:06:09'),
(78, '1', '2026-03-04 11:35:05', '192.168.100.22', '2026-03-28 23:06:09'),
(79, '1', '2026-03-04 11:50:15', '192.168.100.22', '2026-03-28 23:06:09'),
(80, '1', '2026-03-04 13:19:37', '192.168.100.22', '2026-03-28 23:06:09'),
(81, '1', '2026-03-04 13:36:58', '192.168.100.22', '2026-03-28 23:06:09'),
(82, '1', '2026-03-04 13:40:04', '192.168.100.22', '2026-03-28 23:06:09'),
(83, '1', '2026-03-04 13:55:21', '192.168.100.22', '2026-03-28 23:06:09'),
(84, '1', '2026-03-04 14:00:06', '192.168.100.22', '2026-03-28 23:06:09'),
(85, '1', '2026-03-04 14:03:00', '192.168.100.22', '2026-03-28 23:06:09'),
(86, '1', '2026-03-04 14:15:17', '192.168.100.22', '2026-03-28 23:06:09'),
(87, '1', '2026-03-04 14:27:58', '192.168.100.22', '2026-03-28 23:06:09'),
(88, '1', '2026-03-04 14:33:05', '192.168.100.22', '2026-03-28 23:06:09'),
(89, '1', '2026-03-04 14:58:48', '192.168.100.22', '2026-03-28 23:06:09'),
(90, '1', '2026-03-04 15:24:30', '192.168.100.22', '2026-03-28 23:06:09'),
(91, '1', '2026-03-04 15:48:24', '192.168.100.22', '2026-03-28 23:06:09'),
(92, '2', '2026-03-04 15:50:33', '192.168.100.22', '2026-03-28 23:06:09'),
(93, '1', '2026-03-04 16:16:06', '192.168.100.22', '2026-03-28 23:06:09'),
(94, '1', '2026-03-04 16:20:02', '192.168.100.22', '2026-03-28 23:06:09'),
(95, '1', '2026-03-04 16:21:30', '192.168.100.22', '2026-03-28 23:06:09'),
(96, '1', '2026-03-04 16:23:24', '192.168.100.22', '2026-03-28 23:06:09'),
(97, '1', '2026-03-04 16:32:34', '192.168.100.22', '2026-03-28 23:06:09'),
(98, '1', '2026-03-04 17:24:22', '192.168.100.22', '2026-03-28 23:06:09'),
(99, '1', '2026-03-04 17:49:52', '192.168.100.22', '2026-03-28 23:06:09'),
(100, '3', '2026-03-04 23:47:21', '192.168.100.22', '2026-03-28 23:06:09'),
(101, '1', '2026-03-04 23:48:07', '192.168.100.22', '2026-03-28 23:06:09'),
(102, '1', '2026-03-12 10:29:09', '192.168.100.22', '2026-03-28 23:06:09'),
(103, '4', '2026-03-12 10:30:24', '192.168.100.22', '2026-03-28 23:06:09'),
(104, '4', '2026-03-12 10:34:32', '192.168.100.22', '2026-03-28 23:06:09'),
(105, '1', '2026-03-12 13:40:41', '192.168.100.22', '2026-03-28 23:06:09'),
(106, '4', '2026-03-12 13:41:21', '192.168.100.22', '2026-03-28 23:06:09'),
(107, '1', '2026-03-12 13:42:43', '192.168.100.22', '2026-03-28 23:06:09'),
(108, '1', '2026-03-20 16:16:45', '192.168.100.22', '2026-03-28 23:06:09'),
(109, '1', '2026-03-28 22:06:30', '192.168.100.22', '2026-03-28 23:06:09'),
(110, '1', '2026-03-28 22:07:34', '192.168.100.22', '2026-03-28 23:06:09'),
(111, '1', '2026-03-28 22:12:23', '192.168.100.22', '2026-03-28 23:06:09'),
(112, '4', '2026-03-28 22:47:23', '192.168.100.22', '2026-03-28 23:06:09'),
(113, '1', '2026-03-28 22:48:01', '192.168.100.22', '2026-03-28 23:06:09'),
(114, '4', '2026-03-28 22:50:53', '192.168.100.22', '2026-03-28 23:06:09'),
(115, '1', '2026-03-28 22:52:33', '192.168.100.22', '2026-03-28 23:06:09'),
(116, '4', '2026-03-28 22:52:48', '192.168.100.22', '2026-03-28 23:06:09'),
(117, '1', '2026-03-28 22:53:33', '192.168.100.22', '2026-03-28 23:06:09'),
(165, '1', '2026-03-29 10:25:36', '192.168.100.22', '2026-03-29 13:47:18'),
(166, '1', '2026-03-29 10:28:17', '192.168.100.22', '2026-03-29 13:47:18'),
(167, '1', '2026-03-29 10:29:24', '192.168.100.22', '2026-03-29 13:47:18'),
(168, '4', '2026-03-29 10:29:26', '192.168.100.22', '2026-03-29 13:47:18'),
(169, '1', '2026-03-29 13:46:44', '192.168.100.22', '2026-03-29 13:47:18'),
(222, '4', '2026-03-29 13:53:06', '192.168.100.22', '2026-03-29 13:53:23');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, NULL, 'login_failed', 'Username: admin@company.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-20 09:21:39'),
(88, NULL, 'login_failed', 'Username: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-20 09:26:29'),
(89, NULL, 'login_failed', 'Username: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-20 09:26:35'),
(90, NULL, 'login_failed', 'Username: admin@company.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-20 09:26:43'),
(91, NULL, 'login_failed', 'Username: admin@company.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-20 09:26:56'),
(92, NULL, 'login_failed', 'Username: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-20 09:35:02'),
(93, NULL, 'login_failed', 'Username: admin@company.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-20 09:35:09'),
(94, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-20 09:35:53'),
(95, 1, 'logout', 'User logged out\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-20 12:13:04'),
(96, NULL, 'login_failed', 'Username: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-20 12:31:02'),
(97, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-20 12:31:09'),
(98, 1, 'logout', 'User logged out\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-20 12:58:56'),
(99, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-20 12:59:03'),
(100, 1, 'login_failed', 'Failed login attempt\nUsername: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 18:35:48'),
(101, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 18:36:01'),
(102, 1, 'deactivate', 'User Deactivated\nUser ID: 8\nUsername: GLOCKE\nRole: agency', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 22:28:47'),
(103, 1, 'activate', 'User Activated\nUser ID: 8\nUsername: GLOCKE\nRole: agency', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 23:06:33'),
(104, 1, 'Timesheets Generated', 'Agency ID: 2\nRange: 2026-03-01 to 2026-03-24\nGenerated: 0\nEmployees: 2\nOT Synced: 0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-24 23:33:03'),
(105, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 09:31:51'),
(106, 1, 'update', 'User updated\nUser ID: 4\nUsername: finance\nRole: finance\nAgency ID: NULL\nBuilding ID: 1\nBuilding IDs: 1,2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 09:32:47'),
(107, 1, 'update', 'User updated\nUser ID: 2\nUsername: operator\nRole: operator\nAgency ID: NULL\nBuilding ID: 2\nBuilding IDs: 2,3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 09:32:58'),
(108, 1, 'create', 'User created\nUser ID: 13\nUsername: buhead\nRole: bu_head\nAgency ID: NULL\nBuilding ID: 2\nBuilding IDs: 2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 09:50:19'),
(109, 1, 'logout', 'User logged out\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 09:51:00'),
(110, 13, 'login', 'User logged in\nUsername: buhead\nRole: bu_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 09:51:08'),
(111, 13, 'logout', 'User logged out\nUsername: buhead\nRole: bu_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 09:51:19'),
(112, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 09:51:25'),
(113, 1, 'update', 'User updated\nUser ID: 13\nUsername: buhead\nRole: bu_head\nAgency ID: NULL\nBuilding ID: 2\nBuilding IDs: 2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-25 11:10:02'),
(114, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-27 22:43:49'),
(115, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 14:32:49'),
(116, 1, 'Payroll Run Created', 'Run ID: 2\nAgency ID: 7\nCutoff: 2026-03-01 to 2026-03-04', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 19:11:24'),
(117, 1, 'Payroll Export CSV', 'Run ID: 2\nAgency ID: 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 19:29:18'),
(118, 1, 'Payroll Submitted by Agency', 'Run ID: 2\nAgency ID: 7\nCutoff: 2026-03-01 to 2026-03-04', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:31:18'),
(119, 1, 'logout', 'User logged out\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:31:41'),
(120, 2, 'login_failed', 'Failed login attempt\nUsername: operator', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:31:49'),
(121, 2, 'login_failed', 'Failed login attempt\nUsername: operator', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:31:57'),
(122, 2, 'login_failed', 'Failed login attempt\nUsername: operator', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:32:05'),
(123, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:32:08'),
(124, 1, 'update', 'User updated\nUser ID: 2\nUsername: operator\nRole: operator\nAgency ID: NULL\nBuilding ID: 2\nBuilding IDs: 2,3', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:32:23'),
(125, 1, 'logout', 'User logged out\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:32:28'),
(126, 2, 'login', 'User logged in\nUsername: operator\nRole: operator', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:32:34'),
(127, 2, 'logout', 'User logged out\nUsername: operator\nRole: operator', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:32:45'),
(128, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:32:54'),
(129, 1, 'update', 'User updated\nUser ID: 2\nUsername: operator\nRole: operator\nAgency ID: NULL\nBuilding ID: 4\nBuilding IDs: 4', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:33:07'),
(130, 1, 'update', 'User updated\nUser ID: 4\nUsername: finance\nRole: finance\nAgency ID: NULL\nBuilding ID: 4\nBuilding IDs: 4', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:33:13'),
(131, 1, 'logout', 'User logged out\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:34:33'),
(132, 2, 'login_failed', 'Failed login attempt\nUsername: operator', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:34:43'),
(133, 2, 'login_failed', 'Failed login attempt\nUsername: operator', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:34:49'),
(134, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:34:56'),
(135, 1, 'update', 'User updated\nUser ID: 2\nUsername: operator\nRole: operator\nAgency ID: NULL\nBuilding ID: 4\nBuilding IDs: 4', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:35:09'),
(136, 1, 'logout', 'User logged out\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:35:12'),
(137, 2, 'login', 'User logged in\nUsername: operator\nRole: operator', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:35:17'),
(138, 2, 'logout', 'User logged out\nUsername: operator\nRole: operator', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:41:26'),
(139, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 20:41:29'),
(140, 1, 'deactivate', 'User Deactivated\nUser ID: 6\nUsername: EMP-003\nRole: employee', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 21:07:02'),
(141, 1, 'deactivate', 'User Deactivated\nUser ID: 7\nUsername: EMP-004\nRole: employee', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 21:07:03'),
(142, 1, 'Attendance Sync', 'Device: 192.168.100.22:4370\nInserted: 0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 22:05:44'),
(143, 1, 'Attendance Sync', 'Device: 192.168.100.22:4370\nInserted: 0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 22:06:55'),
(144, 1, 'Attendance Sync', 'Device: 192.168.100.22:4370\nInserted: 0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 22:07:21'),
(145, 1, 'Attendance Sync', 'Device: 192.168.100.22:4370\nInserted: 0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 22:12:58'),
(146, 1, 'Attendance Sync', 'Device: 192.168.100.22:4370\nInserted: 0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 22:46:35'),
(147, 1, 'Attendance Sync', 'Device: 192.168.100.22:4370\nInserted: 0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 22:48:26'),
(148, 1, 'Attendance Sync', 'Device: 192.168.100.22:4370\nInserted: 0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 22:51:16'),
(149, 1, 'Attendance Sync', 'Device: 192.168.100.22:4370\nInserted: 0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 22:53:12'),
(150, 1, 'Attendance Sync', 'Device: 192.168.100.22:4370\nInserted: 0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 22:53:56'),
(151, 1, 'Attendance Sync', 'Device: 192.168.100.22:4370\nInserted: 0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 22:54:22'),
(152, 1, 'Attendance Sync', 'Device: 192.168.100.22:4370\nInserted: 47', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 23:06:09'),
(153, 1, 'Timesheets Generated', 'Agency ID: 7\nRange: 2026-03-01 to 2026-03-04\nGenerated: 1\nEmployees: 10\nOT Synced: 9', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 23:32:15'),
(154, 1, 'Attendance Submitted by Agency', 'Agency ID: 7\nRange: 2026-03-01 to 2026-03-04\nTimesheets: 14', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 23:32:32'),
(155, 1, 'Attendance Approved by Operator', 'Agency ID: 7\nRange: 2026-03-01 to 2026-03-04', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 23:35:30'),
(156, 1, 'Payroll Approved by Operator', 'Run ID: 2\nAgency ID: 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 23:35:54'),
(157, 1, 'Payroll Approved by Finance', 'Run ID: 2\nAgency ID: 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 23:35:56'),
(158, 1, 'Payroll Approved by BU Head', 'Run ID: 2\nAgency ID: 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 23:35:58'),
(159, 1, 'Payroll Released by Treasury', 'Run ID: 2\nAgency ID: 7\nCutoff: 2026-03-01 to 2026-03-04', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 23:36:01'),
(160, 1, 'Timesheets Generated', 'Agency ID: 7\nRange: 2026-03-28 to 2026-03-28\nGenerated: 2\nEmployees: 10\nOT Synced: 2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 23:39:06'),
(161, 1, 'Attendance Submitted by Agency', 'Agency ID: 7\nRange: 2026-03-28 to 2026-03-28\nTimesheets: 2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 23:39:09'),
(162, 1, 'Attendance Approved by Operator', 'Agency ID: 7\nRange: 2026-03-28 to 2026-03-28', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 23:39:12'),
(163, 1, 'Payroll Run Created', 'Run ID: 3\nAgency ID: 7\nCutoff: 2026-03-28 to 2026-03-28\nAttendance Status: operator_approved', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-28 23:39:27'),
(164, 1, 'update', 'User updated\nUser ID: 13\nUsername: buhead\nRole: bu_head\nAgency ID: NULL\nBuilding ID: 4\nBuilding IDs: 4', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:39:52'),
(165, 1, 'logout', 'User logged out\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:39:56'),
(166, 13, 'login', 'User logged in\nUsername: buhead\nRole: bu_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:40:02'),
(167, 13, 'Overtime Approved', 'OT ID: 11\nTimesheet ID: 16\nEmployee ID: 50\nDate: 2026-03-28\nMinutes OT: 353\nRemarks: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:40:32'),
(168, 13, 'Overtime Approved', 'OT ID: 10\nTimesheet ID: 15\nEmployee ID: 47\nDate: 2026-03-28\nMinutes OT: 354\nRemarks: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:40:35'),
(169, 13, 'Overtime Approved', 'OT ID: 9\nTimesheet ID: 14\nEmployee ID: 47\nDate: 2026-03-04\nMinutes OT: 408\nRemarks: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:40:36'),
(170, 13, 'Overtime Approved', 'OT ID: 8\nTimesheet ID: 13\nEmployee ID: 56\nDate: 2026-03-04\nMinutes OT: 120\nRemarks: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:40:36'),
(171, 13, 'Overtime Approved', 'OT ID: 7\nTimesheet ID: 12\nEmployee ID: 56\nDate: 2026-03-03\nMinutes OT: 120\nRemarks: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:40:37'),
(172, 13, 'Overtime Approved', 'OT ID: 6\nTimesheet ID: 11\nEmployee ID: 56\nDate: 2026-03-02\nMinutes OT: 120\nRemarks: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:40:37'),
(173, 13, 'Overtime Approved', 'OT ID: 5\nTimesheet ID: 10\nEmployee ID: 56\nDate: 2026-03-01\nMinutes OT: 120\nRemarks: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:40:38'),
(174, 13, 'Overtime Approved', 'OT ID: 4\nTimesheet ID: 8\nEmployee ID: 54\nDate: 2026-03-01\nMinutes OT: 120\nRemarks: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:40:38'),
(175, 13, 'Overtime Approved', 'OT ID: 3\nTimesheet ID: 6\nEmployee ID: 52\nDate: 2026-03-01\nMinutes OT: 120\nRemarks: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:40:38'),
(176, 13, 'Overtime Approved', 'OT ID: 2\nTimesheet ID: 4\nEmployee ID: 50\nDate: 2026-03-01\nMinutes OT: 120\nRemarks: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:40:39'),
(177, 13, 'Overtime Approved', 'OT ID: 1\nTimesheet ID: 2\nEmployee ID: 48\nDate: 2026-03-01\nMinutes OT: 120\nRemarks: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:40:39'),
(178, 13, 'logout', 'User logged out\nUsername: buhead\nRole: bu_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:41:16'),
(179, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:41:19'),
(180, 1, 'create', 'User created\nUser ID: 14\nUsername: treasury\nRole: treasury\nAgency ID: NULL\nBuilding ID: 4\nBuilding IDs: 4', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:41:42'),
(181, 1, 'logout', 'User logged out\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:41:46'),
(182, 14, 'login', 'User logged in\nUsername: treasury\nRole: treasury', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 00:41:54'),
(183, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 10:28:48'),
(184, 1, 'Attendance Sync Failed', 'Device: 192.168.100.22:4370\nError: Call to undefined function socket_create()', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 10:29:03'),
(185, 1, 'Attendance Sync Failed', 'Device: 192.168.100.22:4370\nError: Call to undefined function socket_create()', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 10:29:58'),
(186, 1, 'Attendance Sync Failed', 'Device: 192.168.100.22:4370\nError: Call to undefined function socket_create()', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 10:37:53'),
(187, 1, 'Attendance Sync Failed', 'Device: 192.168.100.22:4370\nError: Call to undefined function socket_create()', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 10:46:52'),
(188, 1, 'Attendance Sync Failed', 'Device: 192.168.100.22:4370\nError: Call to undefined function socket_create()', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 10:49:14'),
(189, 1, 'Attendance Sync Failed', 'Device: 192.168.100.22:4370\nError: Call to undefined function socket_create()', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 10:56:44'),
(190, 1, 'Attendance Sync Failed', 'Device: 192.168.100.22:4370\nError: Call to undefined function socket_create()', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 11:05:47'),
(191, 1, 'Attendance Sync Failed', 'Device: 192.168.100.22:4370\nError: Call to undefined function socket_create()', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 11:05:54'),
(192, 1, 'Attendance Sync Failed', 'Device: 192.168.100.22:4370\nError: Call to undefined function socket_create()', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 11:06:25'),
(193, 1, 'Attendance Sync Failed', 'Device: 192.168.100.22:4370\nError: Call to undefined function each()', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 11:09:06'),
(194, 1, 'Attendance Sync Failed', 'Device: 192.168.100.22:4370\nError: Unable to connect to device 192.168.100.22:4370', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 11:27:01'),
(195, 1, 'Attendance Sync Failed', 'Device: 192.168.100.22:4370\nError: Unable to connect to device 192.168.100.22:4370 [library ping=down; tcp test=10060 A connection attempt failed because the connected party did not properly respond after a period of time, or established connection failed because connected host has failed to respond]', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 11:34:23'),
(196, 1, 'Attendance Sync Failed', 'Device: 192.168.100.22:4370\nError: Python sync script not found: C:\\xampp\\htdocs\\JDN-PAYROLL\\app/storage/zk_py_sync.py', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 11:42:12'),
(197, 1, 'Attendance Sync Failed', 'Device: 192.168.100.22:4370\nError: ZKNetworkError: [WinError 10054] An existing connection was forcibly closed by the remote host', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 11:42:40'),
(198, 1, 'Attendance Sync', 'Device: 192.168.100.22:4370\nFetched: 52\nInserted: 5\nDuplicates/Skipped: 47\nDevice Time: 2026-03-29 13:47:08\nServer Time: 2026-03-29 13:47:18\nClock Drift Minutes: 0\nLatest Device Log: 2026-03-29 13:46:44', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 13:47:18'),
(199, 1, 'Attendance Sync', 'Device: 192.168.100.22:4370\nFetched: 53\nInserted: 1\nDuplicates/Skipped: 52\nDevice Time: 2026-03-29 13:53:12\nServer Time: 2026-03-29 13:53:23\nClock Drift Minutes: 0\nLatest Device Log: 2026-03-29 13:53:06', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-29 13:53:23'),
(200, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-04-01 01:29:40'),
(201, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-04-01 14:44:45'),
(202, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-09 23:16:50'),
(203, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-10 09:40:26'),
(204, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-10 16:21:55'),
(205, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-11 11:23:02'),
(206, 1, 'create', 'User created\nUser ID: 15\nUsername: CCS\nRole: agency\nAgency ID: 7\nBuilding ID: NULL\nBuilding IDs: NULL', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-11 11:59:51');

-- --------------------------------------------------------

--
-- Table structure for table `buildings`
--

CREATE TABLE `buildings` (
  `id` int(11) NOT NULL,
  `building_code` varchar(20) NOT NULL,
  `name` varchar(120) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `buildings`
--

INSERT INTO `buildings` (`id`, `building_code`, `name`, `address`, `created_at`, `updated_at`) VALUES
(1, 'BLDG-001', 'NewPoint', '', '2026-02-15 00:31:47', NULL),
(2, 'BLDG-002', 'Nepo Mart JCS', '', '2026-02-17 01:46:07', NULL),
(3, 'BLDG-003', 'eNtec1', '', '2026-02-18 16:32:57', NULL),
(4, 'BLDG-TEST-PAY', 'Head Office', '', '2026-03-28 19:09:57', NULL),
(5, '', 'Nepo Mall', '', '2026-04-11 12:08:02', NULL),
(8, 'NEPOMARTTCS-20260411', 'Nepo Mart TCS', '', '2026-04-11 12:12:07', NULL),
(9, 'NEPOMALLDAGU-2026041', 'Nepo Mall Dagupan', '', '2026-04-11 12:12:25', NULL),
(10, 'NEPOMALLJAEN-2026041', 'Nepo Mall Jaen', '', '2026-04-11 12:12:30', NULL),
(11, 'NEPOMARTALAM-2026041', 'Nepo Mart Alaminos', '', '2026-04-11 12:12:39', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `change_dayoff_requests`
--

CREATE TABLE `change_dayoff_requests` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `agency_id` int(11) NOT NULL,
  `current_rest_days` varchar(255) DEFAULT NULL,
  `requested_rest_days` varchar(255) NOT NULL,
  `effective_date` date NOT NULL,
  `reason` text NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'pending',
  `remarks` text DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `companies`
--

CREATE TABLE `companies` (
  `id` int(11) NOT NULL,
  `company_code` varchar(20) NOT NULL,
  `name` varchar(160) NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `companies`
--

INSERT INTO `companies` (`id`, `company_code`, `name`, `created_at`, `updated_at`) VALUES
(1, 'JUANDN', 'Juan D. Nepomuceno Sons, Inc.', '2026-04-11 11:54:03', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `company_buildings`
--

CREATE TABLE `company_buildings` (
  `id` int(11) NOT NULL,
  `company_id` int(11) NOT NULL,
  `building_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `company_buildings`
--

INSERT INTO `company_buildings` (`id`, `company_id`, `building_id`, `created_at`) VALUES
(1, 1, 4, '2026-04-11 11:54:03'),
(2, 1, 3, '2026-04-11 11:54:03'),
(3, 1, 2, '2026-04-11 11:54:03'),
(4, 1, 1, '2026-04-11 11:54:03');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `agency_id` int(11) NOT NULL,
  `employee_no` varchar(50) DEFAULT NULL,
  `first_name` varchar(120) NOT NULL,
  `last_name` varchar(120) NOT NULL,
  `position` varchar(120) DEFAULT NULL,
  `daily_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `hourly_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `biometrics_uid` varchar(30) DEFAULT NULL,
  `shift_start` char(5) NOT NULL DEFAULT '08:00',
  `shift_end` char(5) NOT NULL DEFAULT '17:00',
  `rest_days` varchar(20) NOT NULL DEFAULT '0',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `agency_id`, `employee_no`, `first_name`, `last_name`, `position`, `daily_rate`, `hourly_rate`, `biometrics_uid`, `shift_start`, `shift_end`, `rest_days`, `status`, `created_at`, `updated_at`) VALUES
(47, 7, 'EMP001', 'REGULAR_ONLY', 'TEST', 'Guard', 1541.67, 192.71, '1', '08:00', '17:00', '0', 'active', '2026-03-28 19:09:57', NULL),
(48, 7, 'EMP002', 'REG_OT', 'TEST', 'Guard', 1541.67, 192.71, '2', '08:00', '17:00', '0', 'active', '2026-03-28 19:09:57', NULL),
(49, 7, 'EMP003', 'HOLIDAY', 'TEST', 'Guard', 1541.67, 192.71, '3', '08:00', '17:00', '0', 'active', '2026-03-28 19:09:57', NULL),
(50, 7, 'EMP004', 'HOLIDAY_OT', 'TEST', 'Guard', 1541.67, 192.71, '4', '08:00', '17:00', '0', 'active', '2026-03-28 19:09:57', NULL),
(51, 7, 'EMP005', 'SPECIAL', 'TEST', 'Guard', 1541.67, 192.71, 'TEST-EMP005', '08:00', '17:00', '0', 'active', '2026-03-28 19:09:57', NULL),
(52, 7, 'EMP006', 'SPECIAL_OT', 'TEST', 'Guard', 1541.67, 192.71, 'TEST-EMP006', '08:00', '17:00', '0', 'active', '2026-03-28 19:09:57', NULL),
(53, 7, 'EMP007', 'SUNDAY', 'TEST', 'Guard', 1541.67, 192.71, 'TEST-EMP007', '08:00', '17:00', '1', 'active', '2026-03-28 19:09:57', NULL),
(54, 7, 'EMP008', 'SUNDAY_OT', 'TEST', 'Guard', 1541.67, 192.71, 'TEST-EMP008', '08:00', '17:00', '1', 'active', '2026-03-28 19:09:57', NULL),
(55, 7, 'EMP009', 'ND_ONLY', 'TEST', 'Guard', 1541.67, 192.71, 'TEST-EMP009', '22:00', '06:00', '0', 'active', '2026-03-28 19:09:57', NULL),
(56, 7, 'EMP010', 'MIXED_ALL', 'TEST', 'Guard', 1541.67, 192.71, 'TEST-EMP010', '08:00', '17:00', '1', 'active', '2026-03-28 19:09:57', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `holidays`
--

CREATE TABLE `holidays` (
  `id` int(11) NOT NULL,
  `holiday_date` date NOT NULL,
  `name` varchar(200) NOT NULL,
  `type` enum('regular','special') NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `holidays`
--

INSERT INTO `holidays` (`id`, `holiday_date`, `name`, `type`, `created_at`, `updated_at`) VALUES
(1, '2026-02-17', 'Chinese New Year', 'special', '2026-02-17 22:59:21', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `leaves`
--

CREATE TABLE `leaves` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `leave_type` varchar(40) NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `acted_by` int(11) DEFAULT NULL,
  `acted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `manpower_schedule_proposals`
--

CREATE TABLE `manpower_schedule_proposals` (
  `id` bigint(20) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `agency_id` int(11) NOT NULL,
  `current_position` varchar(120) DEFAULT NULL,
  `proposed_position` varchar(120) DEFAULT NULL,
  `current_shift_start` char(5) DEFAULT NULL,
  `proposed_shift_start` char(5) DEFAULT NULL,
  `current_shift_end` char(5) DEFAULT NULL,
  `proposed_shift_end` char(5) DEFAULT NULL,
  `current_rest_days` varchar(20) DEFAULT NULL,
  `proposed_rest_days` varchar(20) DEFAULT NULL,
  `effective_date` date DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('draft','submitted','approved','rejected') NOT NULL DEFAULT 'draft',
  `requested_by` int(11) NOT NULL,
  `requested_at` datetime DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `overtime_requests`
--

CREATE TABLE `overtime_requests` (
  `id` bigint(20) NOT NULL,
  `timesheet_id` bigint(20) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `agency_id` int(11) NOT NULL,
  `work_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `minutes_ot` int(11) NOT NULL DEFAULT 0,
  `approved_minutes` int(11) NOT NULL DEFAULT 0,
  `status` enum('pending','pending_bu_head','approved','declined') NOT NULL DEFAULT 'pending_bu_head',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `needs_recheck` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `overtime_requests`
--

INSERT INTO `overtime_requests` (`id`, `timesheet_id`, `employee_id`, `agency_id`, `work_date`, `start_time`, `end_time`, `reason`, `minutes_ot`, `approved_minutes`, `status`, `reviewed_by`, `reviewed_at`, `remarks`, `needs_recheck`, `created_at`, `updated_at`) VALUES
(1, 2, 48, 7, '2026-03-01', NULL, NULL, NULL, 120, 120, 'approved', 13, '2026-03-29 00:40:39', '', 0, '2026-03-28 23:32:15', '2026-03-29 00:40:39'),
(2, 4, 50, 7, '2026-03-01', NULL, NULL, NULL, 120, 120, 'approved', 13, '2026-03-29 00:40:39', '', 0, '2026-03-28 23:32:15', '2026-03-29 00:40:39'),
(3, 6, 52, 7, '2026-03-01', NULL, NULL, NULL, 120, 120, 'approved', 13, '2026-03-29 00:40:38', '', 0, '2026-03-28 23:32:15', '2026-03-29 00:40:38'),
(4, 8, 54, 7, '2026-03-01', NULL, NULL, NULL, 120, 120, 'approved', 13, '2026-03-29 00:40:38', '', 0, '2026-03-28 23:32:15', '2026-03-29 00:40:38'),
(5, 10, 56, 7, '2026-03-01', NULL, NULL, NULL, 120, 120, 'approved', 13, '2026-03-29 00:40:38', '', 0, '2026-03-28 23:32:15', '2026-03-29 00:40:38'),
(6, 11, 56, 7, '2026-03-02', NULL, NULL, NULL, 120, 120, 'approved', 13, '2026-03-29 00:40:37', '', 0, '2026-03-28 23:32:15', '2026-03-29 00:40:37'),
(7, 12, 56, 7, '2026-03-03', NULL, NULL, NULL, 120, 120, 'approved', 13, '2026-03-29 00:40:37', '', 0, '2026-03-28 23:32:15', '2026-03-29 00:40:37'),
(8, 13, 56, 7, '2026-03-04', NULL, NULL, NULL, 120, 120, 'approved', 13, '2026-03-29 00:40:36', '', 0, '2026-03-28 23:32:15', '2026-03-29 00:40:36'),
(9, 14, 47, 7, '2026-03-04', NULL, NULL, NULL, 408, 408, 'approved', 13, '2026-03-29 00:40:36', '', 0, '2026-03-28 23:32:15', '2026-03-29 00:40:36'),
(10, 15, 47, 7, '2026-03-28', NULL, NULL, NULL, 354, 354, 'approved', 13, '2026-03-29 00:40:35', '', 0, '2026-03-28 23:39:06', '2026-03-29 00:40:35'),
(11, 16, 50, 7, '2026-03-28', NULL, NULL, NULL, 353, 353, 'approved', 13, '2026-03-29 00:40:32', '', 0, '2026-03-28 23:39:06', '2026-03-29 00:40:32');

-- --------------------------------------------------------

--
-- Table structure for table `payroll_approvals`
--

CREATE TABLE `payroll_approvals` (
  `payroll_run_id` int(11) NOT NULL,
  `submitted_by` int(11) DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `operator_approved_by` int(11) DEFAULT NULL,
  `operator_approved_at` datetime DEFAULT NULL,
  `agency_received_by` int(11) DEFAULT NULL,
  `agency_received_at` datetime DEFAULT NULL,
  `finance_ack_by` int(11) DEFAULT NULL,
  `finance_ack_at` datetime DEFAULT NULL,
  `finalized_by` int(11) DEFAULT NULL,
  `finalized_at` datetime DEFAULT NULL,
  `bu_head_received_by` int(11) DEFAULT NULL,
  `bu_head_received_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payroll_approvals`
--

INSERT INTO `payroll_approvals` (`payroll_run_id`, `submitted_by`, `submitted_at`, `operator_approved_by`, `operator_approved_at`, `agency_received_by`, `agency_received_at`, `finance_ack_by`, `finance_ack_at`, `finalized_by`, `finalized_at`, `bu_head_received_by`, `bu_head_received_at`) VALUES
(2, 1, '2026-03-28 20:31:18', 1, '2026-03-28 23:35:54', NULL, NULL, 1, '2026-03-28 23:35:56', 1, '2026-03-28 23:36:01', 1, '2026-03-28 23:35:58'),
(3, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `payroll_items`
--

CREATE TABLE `payroll_items` (
  `id` bigint(20) NOT NULL,
  `payroll_run_id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `days_present` int(11) NOT NULL DEFAULT 0,
  `hours_worked` decimal(10,2) NOT NULL DEFAULT 0.00,
  `late_minutes` int(11) NOT NULL DEFAULT 0,
  `ut_minutes` int(11) NOT NULL DEFAULT 0,
  `ot_minutes` int(11) NOT NULL DEFAULT 0,
  `nd_minutes` int(11) NOT NULL DEFAULT 0,
  `regular_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `regular_ot_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `regular_holiday_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `regular_holiday_ot_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `special_holiday_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `special_holiday_ot_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `sunday_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `sunday_ot_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `night_diff_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `subtotal_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `admin_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `base_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `holiday_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `ot_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `nd_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `adjustments` decimal(12,2) NOT NULL DEFAULT 0.00,
  `gross_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payroll_items`
--

INSERT INTO `payroll_items` (`id`, `payroll_run_id`, `employee_id`, `days_present`, `hours_worked`, `late_minutes`, `ut_minutes`, `ot_minutes`, `nd_minutes`, `regular_pay`, `regular_ot_pay`, `regular_holiday_pay`, `regular_holiday_ot_pay`, `special_holiday_pay`, `special_holiday_ot_pay`, `sunday_pay`, `sunday_ot_pay`, `night_diff_pay`, `subtotal_pay`, `admin_fee`, `total_amount`, `base_pay`, `holiday_pay`, `ot_pay`, `nd_pay`, `adjustments`, `gross_pay`, `created_at`) VALUES
(2, 2, 47, 1, 104.00, 0, 0, 0, 0, 18500.04, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 18500.04, 2775.01, 21275.05, 18500.04, 0.00, 0.00, 0.00, 0.00, 21275.05, '2026-03-28 19:11:24'),
(3, 2, 48, 1, 8.00, 0, 0, 0, 0, 1156.26, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 1156.26, 173.44, 1329.70, 1156.26, 0.00, 0.00, 0.00, 0.00, 1329.70, '2026-03-28 19:11:24'),
(4, 2, 49, 1, 8.00, 0, 0, 0, 0, 0.00, 0.00, 1541.68, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 1541.68, 231.25, 1772.93, 0.00, 1541.68, 0.00, 0.00, 0.00, 1772.93, '2026-03-28 19:11:24'),
(5, 2, 50, 1, 8.00, 0, 0, 0, 0, 0.00, 0.00, 1156.26, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 1156.26, 173.44, 1329.70, 0.00, 1156.26, 0.00, 0.00, 0.00, 1329.70, '2026-03-28 19:11:24'),
(6, 2, 51, 1, 8.00, 0, 0, 0, 0, 0.00, 0.00, 0.00, 0.00, 2004.18, 0.00, 0.00, 0.00, 0.00, 2004.18, 300.63, 2304.81, 0.00, 2004.18, 0.00, 0.00, 0.00, 2304.81, '2026-03-28 19:11:24'),
(7, 2, 52, 1, 8.00, 0, 0, 0, 0, 0.00, 0.00, 0.00, 0.00, 1503.14, 0.00, 0.00, 0.00, 0.00, 1503.14, 225.47, 1728.61, 0.00, 1503.14, 0.00, 0.00, 0.00, 1728.61, '2026-03-28 19:11:24'),
(8, 2, 53, 1, 8.00, 0, 0, 0, 0, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 2004.18, 0.00, 0.00, 2004.18, 300.63, 2304.81, 2004.18, 0.00, 0.00, 0.00, 0.00, 2304.81, '2026-03-28 19:11:24'),
(9, 2, 54, 1, 8.00, 0, 0, 0, 0, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 1503.14, 0.00, 0.00, 1503.14, 225.47, 1728.61, 1503.14, 0.00, 0.00, 0.00, 0.00, 1728.61, '2026-03-28 19:11:24'),
(10, 2, 55, 1, 8.00, 0, 0, 0, 240, 1541.68, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 77.08, 1618.76, 242.81, 1861.57, 1541.68, 0.00, 0.00, 77.08, 0.00, 1861.57, '2026-03-28 19:11:24'),
(11, 2, 56, 4, 32.00, 0, 0, 0, 120, 1156.26, 0.00, 1156.26, 0.00, 1503.14, 0.00, 1503.14, 0.00, 38.54, 5357.34, 803.60, 6160.94, 2659.40, 2659.40, 0.00, 38.54, 0.00, 6160.94, '2026-03-28 19:11:24'),
(12, 3, 47, 1, 0.78, 847, 0, 0, 47, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 15.10, 15.10, 2.27, 17.37, 0.00, 0.00, 0.00, 15.10, -2720.42, -2703.05, '2026-03-28 23:39:27'),
(13, 3, 48, 0, 0.00, 0, 0, 0, 0, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-03-28 23:39:27'),
(14, 3, 49, 0, 0.00, 0, 0, 0, 0, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-03-28 23:39:27'),
(15, 3, 50, 1, 0.08, 887, 0, 0, 5, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 1.61, 1.61, 0.24, 1.85, 0.00, 0.00, 0.00, 1.61, -2848.90, -2847.05, '2026-03-28 23:39:27'),
(16, 3, 51, 0, 0.00, 0, 0, 0, 0, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-03-28 23:39:27'),
(17, 3, 52, 0, 0.00, 0, 0, 0, 0, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-03-28 23:39:27'),
(18, 3, 53, 0, 0.00, 0, 0, 0, 0, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-03-28 23:39:27'),
(19, 3, 54, 0, 0.00, 0, 0, 0, 0, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-03-28 23:39:27'),
(20, 3, 55, 0, 0.00, 0, 0, 0, 0, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-03-28 23:39:27'),
(21, 3, 56, 0, 0.00, 0, 0, 0, 0, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, '2026-03-28 23:39:27');

-- --------------------------------------------------------

--
-- Table structure for table `payroll_runs`
--

CREATE TABLE `payroll_runs` (
  `id` int(11) NOT NULL,
  `agency_id` int(11) NOT NULL,
  `cutoff_start` date NOT NULL,
  `cutoff_end` date NOT NULL,
  `status` enum('draft','agency_submitted','operator_approved','finance_approved','bu_head_approved','treasury_released') NOT NULL DEFAULT 'draft',
  `locked_at` datetime DEFAULT NULL,
  `locked_by` int(11) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payroll_runs`
--

INSERT INTO `payroll_runs` (`id`, `agency_id`, `cutoff_start`, `cutoff_end`, `status`, `locked_at`, `locked_by`, `created_by`, `created_at`, `updated_at`) VALUES
(2, 7, '2026-03-01', '2026-03-04', 'treasury_released', NULL, NULL, 1, '2026-03-28 19:11:24', '2026-03-28 23:36:01'),
(3, 7, '2026-03-28', '2026-03-28', 'draft', NULL, NULL, 1, '2026-03-28 23:39:27', '2026-03-28 23:39:27');

-- --------------------------------------------------------

--
-- Table structure for table `reliever_posting_requests`
--

CREATE TABLE `reliever_posting_requests` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `agency_id` int(11) NOT NULL,
  `duty_date` date NOT NULL,
  `reliever_name` varchar(255) NOT NULL,
  `reliever_contact` varchar(255) NOT NULL,
  `reason` text NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'pending',
  `remarks` text DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `timesheets`
--

CREATE TABLE `timesheets` (
  `id` bigint(20) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `work_date` date NOT NULL,
  `time_in` datetime DEFAULT NULL,
  `time_out` datetime DEFAULT NULL,
  `minutes_worked` int(11) NOT NULL DEFAULT 0,
  `minutes_late` int(11) NOT NULL DEFAULT 0,
  `minutes_ut` int(11) NOT NULL DEFAULT 0,
  `minutes_ot` int(11) NOT NULL DEFAULT 0,
  `minutes_nd` int(11) NOT NULL DEFAULT 0,
  `is_rest_day` tinyint(1) NOT NULL DEFAULT 0,
  `holiday_type` enum('regular','special') DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `timesheets`
--

INSERT INTO `timesheets` (`id`, `employee_id`, `work_date`, `time_in`, `time_out`, `minutes_worked`, `minutes_late`, `minutes_ut`, `minutes_ot`, `minutes_nd`, `is_rest_day`, `holiday_type`, `created_at`, `updated_at`) VALUES
(1, 47, '2026-03-01', NULL, NULL, 6240, 0, 0, 0, 0, 0, NULL, '2026-03-28 19:09:57', NULL),
(2, 48, '2026-03-01', NULL, NULL, 480, 0, 0, 120, 0, 0, NULL, '2026-03-28 19:09:57', NULL),
(3, 49, '2026-03-01', NULL, NULL, 480, 0, 0, 0, 0, 0, 'regular', '2026-03-28 19:09:57', NULL),
(4, 50, '2026-03-01', NULL, NULL, 480, 0, 0, 120, 0, 0, 'regular', '2026-03-28 19:09:57', NULL),
(5, 51, '2026-03-01', NULL, NULL, 480, 0, 0, 0, 0, 0, 'special', '2026-03-28 19:09:57', NULL),
(6, 52, '2026-03-01', NULL, NULL, 480, 0, 0, 120, 0, 0, 'special', '2026-03-28 19:09:57', NULL),
(7, 53, '2026-03-01', NULL, NULL, 480, 0, 0, 0, 0, 1, NULL, '2026-03-28 19:09:57', NULL),
(8, 54, '2026-03-01', NULL, NULL, 480, 0, 0, 120, 0, 1, NULL, '2026-03-28 19:09:57', NULL),
(9, 55, '2026-03-01', NULL, NULL, 480, 0, 0, 0, 240, 0, NULL, '2026-03-28 19:09:57', NULL),
(10, 56, '2026-03-01', NULL, NULL, 480, 0, 0, 120, 120, 0, NULL, '2026-03-28 19:09:57', NULL),
(11, 56, '2026-03-02', NULL, NULL, 480, 0, 0, 120, 0, 0, 'regular', '2026-03-28 19:09:57', NULL),
(12, 56, '2026-03-03', NULL, NULL, 480, 0, 0, 120, 0, 0, 'special', '2026-03-28 19:09:57', NULL),
(13, 56, '2026-03-04', NULL, NULL, 480, 0, 0, 120, 0, 1, NULL, '2026-03-28 19:09:57', NULL),
(14, 47, '2026-03-04', '2026-03-04 09:12:48', '2026-03-04 23:48:07', 875, 73, 0, 408, 107, 0, NULL, '2026-03-28 23:32:15', '2026-03-28 23:32:15'),
(15, 47, '2026-03-28', '2026-03-28 22:06:30', '2026-03-28 22:53:33', 47, 847, 0, 354, 47, 0, NULL, '2026-03-28 23:39:06', '2026-03-28 23:39:06'),
(16, 50, '2026-03-28', '2026-03-28 22:47:23', '2026-03-28 22:52:48', 5, 887, 0, 353, 5, 0, NULL, '2026-03-28 23:39:06', '2026-03-28 23:39:06');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `user_code` varchar(20) DEFAULT NULL,
  `name` varchar(160) NOT NULL,
  `username` varchar(80) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','operator','agency','finance','bu_head','treasury') NOT NULL,
  `agency_id` int(11) DEFAULT NULL,
  `building_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `user_code`, `name`, `username`, `password_hash`, `role`, `agency_id`, `building_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'USR-001', 'Admin', 'admin', '$2y$10$Zn5OzyRPcUo/YlajIQtqQOpDhdsuCu3uvk60zUFA5B.sx2sEpljn2', 'admin', NULL, NULL, 1, '2026-02-15 00:31:47', NULL),
(2, 'USR-002', 'Operator', 'operator', '$2y$10$TbHYLo21WHHVE1QzutHzvuQ9R1gJ1rZ36dWIWzGEbSrywO5xg4bzm', 'operator', NULL, 4, 1, '2026-02-15 00:31:47', NULL),
(4, 'USR-004', 'Finance', 'finance', '$2y$10$aegePiNAqT/Oj9uNRJZfJelAdD8hL.cmUK48n8ch78x25VJkieS.i', 'finance', NULL, 4, 1, '2026-02-15 00:31:47', NULL),
(8, 'USR-007', 'cabelance30@gmail.com', 'GLOCKE', '$2y$10$P/oQyU12.k59X79mn0YSxe8fNBzwvQ.xV/zIU.xDpTiJhLxChiW/y', 'agency', 2, 2, 1, '2026-03-01 13:42:27', NULL),
(13, NULL, 'bu head', 'buhead', '$2y$10$H7BH9OZhxkeItOTEdgg/iOBZXIVHjQjDY3h9CGTWYiphWPX6AiIhe', 'bu_head', NULL, 4, 1, '2026-03-25 09:50:19', NULL),
(14, NULL, 'Treasury', 'treasury', '$2y$10$TKLyIp/PCqOicPfL6duB5eFJP/tn3MWrz7wiHgFSyKR3bm9szU2KW', 'treasury', NULL, 4, 1, '2026-03-29 00:41:42', NULL),
(15, NULL, 'ccs', 'CCS', '$2y$10$aH6MGur5F5x5nwCkiM7nXOFXTOy60FJWtV16jKFHou4muiMPrcLyG', 'agency', 7, NULL, 1, '2026-04-11 11:59:51', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_buildings`
--

CREATE TABLE `user_buildings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `building_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_buildings`
--

INSERT INTO `user_buildings` (`id`, `user_id`, `building_id`, `created_at`) VALUES
(2, 8, 2, '2026-03-24 22:08:37'),
(12, 4, 4, '2026-03-28 20:33:13'),
(13, 2, 4, '2026-03-28 20:35:09'),
(14, 13, 4, '2026-03-29 00:39:52'),
(15, 14, 4, '2026-03-29 00:41:42');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `agencies`
--
ALTER TABLE `agencies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_agencies_agency_code` (`agency_code`),
  ADD KEY `fk_agency_building` (`building_id`);

--
-- Indexes for table `attendance_approvals`
--
ALTER TABLE `attendance_approvals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_attendance_approval_period` (`agency_id`,`period_start`,`period_end`),
  ADD KEY `idx_attendance_approval_status` (`status`),
  ADD KEY `idx_attendance_approval_agency` (`agency_id`),
  ADD KEY `fk_aa_generated_by` (`generated_by`),
  ADD KEY `fk_aa_submitted_by` (`submitted_by`),
  ADD KEY `fk_aa_operator_by` (`operator_approved_by`);

--
-- Indexes for table `attendance_corrections`
--
ALTER TABLE `attendance_corrections`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ac_date` (`work_date`),
  ADD KEY `idx_ac_status` (`status`),
  ADD KEY `idx_ac_timesheet` (`timesheet_id`),
  ADD KEY `idx_ac_employee` (`employee_id`),
  ADD KEY `idx_ac_requested_by` (`requested_by`),
  ADD KEY `idx_ac_reviewed_by` (`reviewed_by`);

--
-- Indexes for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_log` (`biometrics_uid`,`log_time`),
  ADD KEY `idx_log_time` (`log_time`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `buildings`
--
ALTER TABLE `buildings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_building_code` (`building_code`);

--
-- Indexes for table `change_dayoff_requests`
--
ALTER TABLE `change_dayoff_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_employee_id` (`employee_id`),
  ADD KEY `idx_agency_id` (`agency_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `companies`
--
ALTER TABLE `companies`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `company_buildings`
--
ALTER TABLE `company_buildings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_company_building` (`company_id`,`building_id`),
  ADD KEY `idx_cb_company` (`company_id`),
  ADD KEY `idx_cb_building` (`building_id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_emp_bio` (`agency_id`,`biometrics_uid`),
  ADD KEY `idx_emp_agency` (`agency_id`);

--
-- Indexes for table `holidays`
--
ALTER TABLE `holidays`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `holiday_date` (`holiday_date`);

--
-- Indexes for table `leaves`
--
ALTER TABLE `leaves`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_leave_emp` (`employee_id`),
  ADD KEY `fk_leave_user` (`acted_by`);

--
-- Indexes for table `manpower_schedule_proposals`
--
ALTER TABLE `manpower_schedule_proposals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_msp_employee` (`employee_id`),
  ADD KEY `idx_msp_agency` (`agency_id`),
  ADD KEY `idx_msp_status` (`status`),
  ADD KEY `idx_msp_requested_by` (`requested_by`),
  ADD KEY `idx_msp_reviewed_by` (`reviewed_by`);

--
-- Indexes for table `overtime_requests`
--
ALTER TABLE `overtime_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_ot_timesheet` (`timesheet_id`),
  ADD KEY `idx_ot_agency_date` (`agency_id`,`work_date`),
  ADD KEY `idx_ot_employee_date` (`employee_id`,`work_date`);

--
-- Indexes for table `payroll_approvals`
--
ALTER TABLE `payroll_approvals`
  ADD PRIMARY KEY (`payroll_run_id`),
  ADD KEY `fk_pa_sub` (`submitted_by`),
  ADD KEY `fk_pa_ag` (`agency_received_by`),
  ADD KEY `fk_pa_fin` (`finance_ack_by`),
  ADD KEY `fk_pa_fin2` (`finalized_by`),
  ADD KEY `fk_pa_bu_head` (`bu_head_received_by`),
  ADD KEY `fk_pa_operator` (`operator_approved_by`);

--
-- Indexes for table `payroll_items`
--
ALTER TABLE `payroll_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_pi_run` (`payroll_run_id`),
  ADD KEY `fk_pi_emp` (`employee_id`);

--
-- Indexes for table `payroll_runs`
--
ALTER TABLE `payroll_runs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_payroll_run_agency_cutoff` (`agency_id`,`cutoff_start`,`cutoff_end`),
  ADD KEY `idx_pr_agency` (`agency_id`),
  ADD KEY `fk_pr_user` (`created_by`),
  ADD KEY `fk_pr_locked_by` (`locked_by`),
  ADD KEY `idx_payroll_runs_status` (`status`);

--
-- Indexes for table `reliever_posting_requests`
--
ALTER TABLE `reliever_posting_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_employee_id` (`employee_id`),
  ADD KEY `idx_agency_id` (`agency_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `timesheets`
--
ALTER TABLE `timesheets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_timesheet` (`employee_id`,`work_date`),
  ADD KEY `idx_ts_date` (`work_date`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `uniq_users_user_code` (`user_code`),
  ADD KEY `fk_user_agency` (`agency_id`),
  ADD KEY `idx_users_building_id` (`building_id`);

--
-- Indexes for table `user_buildings`
--
ALTER TABLE `user_buildings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_user_building` (`user_id`,`building_id`),
  ADD KEY `idx_ub_user` (`user_id`),
  ADD KEY `idx_ub_building` (`building_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `agencies`
--
ALTER TABLE `agencies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `attendance_approvals`
--
ALTER TABLE `attendance_approvals`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `attendance_corrections`
--
ALTER TABLE `attendance_corrections`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=223;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=207;

--
-- AUTO_INCREMENT for table `buildings`
--
ALTER TABLE `buildings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `change_dayoff_requests`
--
ALTER TABLE `change_dayoff_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `companies`
--
ALTER TABLE `companies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `company_buildings`
--
ALTER TABLE `company_buildings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT for table `holidays`
--
ALTER TABLE `holidays`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `leaves`
--
ALTER TABLE `leaves`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `manpower_schedule_proposals`
--
ALTER TABLE `manpower_schedule_proposals`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `overtime_requests`
--
ALTER TABLE `overtime_requests`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `payroll_items`
--
ALTER TABLE `payroll_items`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `payroll_runs`
--
ALTER TABLE `payroll_runs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `reliever_posting_requests`
--
ALTER TABLE `reliever_posting_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `timesheets`
--
ALTER TABLE `timesheets`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `user_buildings`
--
ALTER TABLE `user_buildings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `agencies`
--
ALTER TABLE `agencies`
  ADD CONSTRAINT `fk_agency_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`);

--
-- Constraints for table `attendance_approvals`
--
ALTER TABLE `attendance_approvals`
  ADD CONSTRAINT `fk_aa_agency` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_aa_generated_by` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_aa_operator_by` FOREIGN KEY (`operator_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_aa_submitted_by` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `attendance_corrections`
--
ALTER TABLE `attendance_corrections`
  ADD CONSTRAINT `fk_ac_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ac_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_ac_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_ac_timesheet` FOREIGN KEY (`timesheet_id`) REFERENCES `timesheets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `company_buildings`
--
ALTER TABLE `company_buildings`
  ADD CONSTRAINT `fk_cb_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_cb_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `fk_employee_agency` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`);

--
-- Constraints for table `leaves`
--
ALTER TABLE `leaves`
  ADD CONSTRAINT `fk_leave_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_leave_user` FOREIGN KEY (`acted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `manpower_schedule_proposals`
--
ALTER TABLE `manpower_schedule_proposals`
  ADD CONSTRAINT `fk_msp_agency` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_msp_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_msp_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_msp_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payroll_approvals`
--
ALTER TABLE `payroll_approvals`
  ADD CONSTRAINT `fk_pa_ag` FOREIGN KEY (`agency_received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pa_bu_head` FOREIGN KEY (`bu_head_received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pa_fin` FOREIGN KEY (`finance_ack_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pa_fin2` FOREIGN KEY (`finalized_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pa_operator` FOREIGN KEY (`operator_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pa_run` FOREIGN KEY (`payroll_run_id`) REFERENCES `payroll_runs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pa_sub` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payroll_items`
--
ALTER TABLE `payroll_items`
  ADD CONSTRAINT `fk_pi_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  ADD CONSTRAINT `fk_pi_run` FOREIGN KEY (`payroll_run_id`) REFERENCES `payroll_runs` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payroll_runs`
--
ALTER TABLE `payroll_runs`
  ADD CONSTRAINT `fk_pr_agency` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`),
  ADD CONSTRAINT `fk_pr_locked_by` FOREIGN KEY (`locked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pr_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `timesheets`
--
ALTER TABLE `timesheets`
  ADD CONSTRAINT `fk_ts_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_user_agency` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_users_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `user_buildings`
--
ALTER TABLE `user_buildings`
  ADD CONSTRAINT `fk_ub_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ub_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
