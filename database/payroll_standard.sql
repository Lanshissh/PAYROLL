-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 27, 2026 at 05:43 PM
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
(2, 'AGY-002', 2, 'GLOCKE', 'LISPU', '09613305280', '2026-02-17 01:46:38', NULL);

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
(1, '1', '2026-03-04 09:12:48', '192.168.0.216', '2026-03-04 16:14:33'),
(2, '1', '2026-03-04 09:26:47', '192.168.0.216', '2026-03-04 16:14:33'),
(3, '1', '2026-03-04 09:44:18', '192.168.0.216', '2026-03-04 16:14:33'),
(4, '1', '2026-03-04 09:57:29', '192.168.0.216', '2026-03-04 16:14:33'),
(5, '1', '2026-03-04 10:29:18', '192.168.0.216', '2026-03-04 16:14:33'),
(6, '1', '2026-03-04 11:03:40', '192.168.0.216', '2026-03-04 16:14:33'),
(7, '1', '2026-03-04 11:16:01', '192.168.0.216', '2026-03-04 16:14:33'),
(8, '1', '2026-03-04 11:35:05', '192.168.0.216', '2026-03-04 16:14:33'),
(9, '1', '2026-03-04 11:50:15', '192.168.0.216', '2026-03-04 16:14:33'),
(10, '1', '2026-03-04 13:19:37', '192.168.0.216', '2026-03-04 16:14:33'),
(11, '1', '2026-03-04 13:36:58', '192.168.0.216', '2026-03-04 16:14:33'),
(12, '1', '2026-03-04 13:40:04', '192.168.0.216', '2026-03-04 16:14:33'),
(13, '1', '2026-03-04 13:55:21', '192.168.0.216', '2026-03-04 16:14:33'),
(14, '1', '2026-03-04 14:00:06', '192.168.0.216', '2026-03-04 16:14:33'),
(15, '1', '2026-03-04 14:03:00', '192.168.0.216', '2026-03-04 16:14:33'),
(16, '1', '2026-03-04 14:15:17', '192.168.0.216', '2026-03-04 16:14:33'),
(17, '1', '2026-03-04 14:27:58', '192.168.0.216', '2026-03-04 16:14:33'),
(18, '1', '2026-03-04 14:33:05', '192.168.0.216', '2026-03-04 16:14:33'),
(19, '1', '2026-03-04 14:58:48', '192.168.0.216', '2026-03-04 16:14:33'),
(20, '1', '2026-03-04 15:24:30', '192.168.0.216', '2026-03-04 16:14:33'),
(21, '1', '2026-03-04 15:48:24', '192.168.0.216', '2026-03-04 16:14:33'),
(22, '2', '2026-03-04 15:50:33', '192.168.0.216', '2026-03-04 16:14:33'),
(45, '1', '2026-03-04 16:16:06', '192.168.0.216', '2026-03-04 16:16:43'),
(69, '1', '2026-03-04 16:20:02', '192.168.0.216', '2026-03-04 16:23:17'),
(70, '1', '2026-03-04 16:21:30', '192.168.0.216', '2026-03-04 16:23:17');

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
(114, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-27 22:43:49');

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
(1, 'BLDG-001', 'Main Building', 'Sample address', '2026-02-15 00:31:47', NULL),
(2, 'BLDG-002', 'Nepo Mall', 'Angeles', '2026-02-17 01:46:07', NULL),
(3, 'BLDG-003', 'eNtec1', '', '2026-02-18 16:32:57', NULL);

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
(5, 2, 'EMP-003', 'Sample', 'Guard', 'Guard', 80.00, 800.00, '123', '08:00', '17:00', '1', 'active', '2026-02-26 01:21:25', NULL),
(6, 2, 'EMP-004', 'Lance', 'Cabe', 'Guard', 800.00, 80.00, '0231', '08:00', '17:00', '1', 'active', '2026-02-26 01:38:49', NULL);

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
  `status` enum('pending','approved','declined') NOT NULL DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `needs_recheck` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payroll_approvals`
--

CREATE TABLE `payroll_approvals` (
  `payroll_run_id` int(11) NOT NULL,
  `submitted_by` int(11) DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `agency_received_by` int(11) DEFAULT NULL,
  `agency_received_at` datetime DEFAULT NULL,
  `finance_ack_by` int(11) DEFAULT NULL,
  `finance_ack_at` datetime DEFAULT NULL,
  `finalized_by` int(11) DEFAULT NULL,
  `finalized_at` datetime DEFAULT NULL,
  `bu_head_received_by` int(11) DEFAULT NULL,
  `bu_head_received_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `base_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `holiday_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `ot_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `nd_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `adjustments` decimal(12,2) NOT NULL DEFAULT 0.00,
  `gross_pay` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payroll_runs`
--

CREATE TABLE `payroll_runs` (
  `id` int(11) NOT NULL,
  `agency_id` int(11) NOT NULL,
  `cutoff_start` date NOT NULL,
  `cutoff_end` date NOT NULL,
  `status` enum('draft','agency_submitted','finance_approved','bu_head_approved','treasury_released') NOT NULL DEFAULT 'draft',
  `locked_at` datetime DEFAULT NULL,
  `locked_by` int(11) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `role` enum('admin','operator','agency','finance','employee','bu_head','treasury') NOT NULL,
  `agency_id` int(11) DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `building_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `user_code`, `name`, `username`, `password_hash`, `role`, `agency_id`, `employee_id`, `building_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'USR-001', 'Admin', 'admin', '$2y$10$Zn5OzyRPcUo/YlajIQtqQOpDhdsuCu3uvk60zUFA5B.sx2sEpljn2', 'admin', NULL, NULL, NULL, 1, '2026-02-15 00:31:47', NULL),
(2, 'USR-002', 'Operator', 'operator', '$2y$10$qC2KdbEVNXUqqjfhUN7z1OUaYIbLxjMEM7tDb6il40DKR7b0/FIUO', 'operator', NULL, NULL, 2, 1, '2026-02-15 00:31:47', NULL),
(4, 'USR-004', 'Finance', 'finance', '$2y$10$lrLQWhXrX3aaDO1LfwQFvOefGW2ZF5B.PpjfMYiY6HmAQtxNBrZsi', 'finance', NULL, NULL, 1, 1, '2026-02-15 00:31:47', NULL),
(6, 'USR-005', 'Sample Guard', 'EMP-003', '$2y$10$uJO63Kxx/a9MrXXIlwPr7.NpfGx0as5Di/HVo.7CKaTGpEJfIxWZq', 'employee', 2, 5, NULL, 1, '2026-02-26 01:21:25', NULL),
(7, 'USR-006', 'Lance Cabe', 'EMP-004', '$2y$10$lzZBo3aNC0BF5NriJ6mEXu22sjzddpUgXaucdglPUqZefps94GaKW', 'employee', 2, 6, NULL, 1, '2026-02-26 01:38:49', NULL),
(8, 'USR-007', 'cabelance30@gmail.com', 'GLOCKE', '$2y$10$P/oQyU12.k59X79mn0YSxe8fNBzwvQ.xV/zIU.xDpTiJhLxChiW/y', 'agency', 2, NULL, 2, 1, '2026-03-01 13:42:27', NULL),
(13, NULL, 'bu head', 'buhead', '$2y$10$NjBnvUPaeuKawIyFm6xACeqldaM2Up2xRK9xjkWsMWhxqWutyv4ty', 'bu_head', NULL, NULL, 2, 1, '2026-03-25 09:50:19', NULL);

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
(3, 4, 1, '2026-03-25 09:32:47'),
(4, 4, 2, '2026-03-25 09:32:47'),
(5, 2, 2, '2026-03-25 09:32:58'),
(6, 2, 3, '2026-03-25 09:32:58'),
(8, 13, 2, '2026-03-25 11:10:02');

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
  ADD KEY `fk_pa_bu_head` (`bu_head_received_by`);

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
  ADD KEY `idx_pr_agency` (`agency_id`),
  ADD KEY `fk_pr_user` (`created_by`),
  ADD KEY `fk_pr_locked_by` (`locked_by`);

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
  ADD KEY `idx_users_building_id` (`building_id`),
  ADD KEY `idx_users_employee_id` (`employee_id`);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `attendance_corrections`
--
ALTER TABLE `attendance_corrections`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=115;

--
-- AUTO_INCREMENT for table `buildings`
--
ALTER TABLE `buildings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `change_dayoff_requests`
--
ALTER TABLE `change_dayoff_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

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
-- AUTO_INCREMENT for table `overtime_requests`
--
ALTER TABLE `overtime_requests`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payroll_items`
--
ALTER TABLE `payroll_items`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payroll_runs`
--
ALTER TABLE `payroll_runs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reliever_posting_requests`
--
ALTER TABLE `reliever_posting_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `timesheets`
--
ALTER TABLE `timesheets`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `user_buildings`
--
ALTER TABLE `user_buildings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `agencies`
--
ALTER TABLE `agencies`
  ADD CONSTRAINT `fk_agency_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`);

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
-- Constraints for table `payroll_approvals`
--
ALTER TABLE `payroll_approvals`
  ADD CONSTRAINT `fk_pa_ag` FOREIGN KEY (`agency_received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pa_bu_head` FOREIGN KEY (`bu_head_received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pa_fin` FOREIGN KEY (`finance_ack_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pa_fin2` FOREIGN KEY (`finalized_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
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
  ADD CONSTRAINT `fk_users_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_users_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL;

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
