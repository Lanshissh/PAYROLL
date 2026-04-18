-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 18, 2026 at 10:33 AM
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
  `agency_rate` decimal(10,4) NOT NULL DEFAULT 0.0000,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `agencies`
--

INSERT INTO `agencies` (`id`, `agency_code`, `building_id`, `name`, `contact_person`, `contact_number`, `agency_rate`, `created_at`, `updated_at`) VALUES
(2, 'AGY-002', 2, 'GLOCKE', 'LISPU', '09613305280', 0.1500, '2026-02-17 01:46:38', NULL),
(7, 'AGY-003', 4, 'CCS', 'SYSTEM', '00000000000', 0.1500, '2026-03-28 19:09:57', NULL),
(8, 'AGY-004', 5, 'GRANDIOSE', 'SYSTEM', '00000000000', 0.1500, '2026-04-13 01:15:20', NULL),
(9, 'AGY-001', 5, 'ALL AROUND', '', '', 0.1500, '2026-04-15 23:07:23', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `agency_buildings`
--

CREATE TABLE `agency_buildings` (
  `id` int(11) NOT NULL,
  `agency_id` int(11) NOT NULL,
  `building_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `agency_buildings`
--

INSERT INTO `agency_buildings` (`id`, `agency_id`, `building_id`, `created_at`) VALUES
(1, 2, 2, '2026-02-17 01:46:38'),
(2, 7, 4, '2026-03-28 19:09:57'),
(3, 8, 5, '2026-04-13 01:15:20'),
(4, 9, 5, '2026-04-15 23:07:23');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_approvals`
--

CREATE TABLE `attendance_approvals` (
  `id` bigint(20) NOT NULL,
  `agency_id` int(11) NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `status` enum('draft','agency_submitted','bu_head_approved') NOT NULL DEFAULT 'draft',
  `generated_by` int(11) DEFAULT NULL,
  `generated_at` datetime DEFAULT NULL,
  `submitted_by` int(11) DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `bu_head_approved_by` int(11) DEFAULT NULL,
  `bu_head_approved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_approvals`
--

INSERT INTO `attendance_approvals` (`id`, `agency_id`, `period_start`, `period_end`, `status`, `generated_by`, `generated_at`, `submitted_by`, `submitted_at`, `bu_head_approved_by`, `bu_head_approved_at`, `created_at`, `updated_at`) VALUES
(0, 7, '2026-04-01', '2026-04-15', 'draft', 1, '2026-04-15 20:45:52', NULL, NULL, NULL, NULL, '2026-04-15 20:45:52', NULL),
(0, 7, '2026-05-02', '2026-05-30', 'draft', 15, '2026-04-15 22:12:52', NULL, NULL, NULL, NULL, '2026-04-15 22:12:52', '2026-04-15 22:12:52'),
(0, 7, '2026-05-01', '2026-05-30', 'draft', 15, '2026-04-15 22:21:49', NULL, NULL, NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(0, 7, '2026-04-01', '2026-04-15', 'draft', 1, '2026-04-15 22:46:28', NULL, NULL, NULL, NULL, '2026-04-15 22:46:28', '2026-04-15 22:46:28'),
(0, 7, '2026-04-01', '2026-04-15', 'draft', 1, '2026-04-15 22:46:33', NULL, NULL, NULL, NULL, '2026-04-15 22:46:33', '2026-04-15 22:46:33');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_logs`
--

CREATE TABLE `attendance_logs` (
  `id` bigint(20) NOT NULL,
  `biometrics_uid` varchar(30) NOT NULL,
  `log_time` datetime NOT NULL,
  `device_ip` varchar(60) DEFAULT NULL,
  `device_id` int(11) DEFAULT NULL,
  `device_building_id` int(11) DEFAULT NULL,
  `scheduled_building_id` int(11) DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `validation_status` varchar(40) NOT NULL DEFAULT 'pending',
  `validation_reason` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
(397, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 10:39:42'),
(398, 1, 'update', 'User updated\nUser ID: 16\nUsername: grandiose\nRole: agency\nAgency ID: 8\nBuilding ID: NULL\nBuilding IDs: NULL', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 10:40:59'),
(399, 1, 'logout', 'User logged out\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 14:59:19'),
(400, 13, 'login', 'User logged in\nUsername: buhead\nRole: bu_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 14:59:21'),
(401, 13, 'logout', 'User logged out\nUsername: buhead\nRole: bu_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 14:59:27'),
(402, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 14:59:32'),
(403, 1, 'create', 'User created\nUser ID: 20\nUsername: buheadj\nRole: bu_head\nAgency ID: NULL\nBuilding ID: 9\nBuilding IDs: 9,10', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 14:59:59'),
(404, 1, 'logout', 'User logged out\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 15:00:03'),
(405, 20, 'login', 'User logged in\nUsername: buheadj\nRole: bu_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 15:00:06'),
(406, 20, 'password_change', 'User changed password after first login\nUsername: buheadj', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 15:00:37'),
(407, 20, 'logout', 'User logged out\nUsername: buheadj\nRole: bu_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 15:00:43'),
(408, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 15:00:50'),
(409, 1, 'Payroll Export CSV', 'Run ID: 42\nAgency ID: 8', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 17:28:05'),
(410, 1, 'Payslip Viewed', 'Run ID: 40\nEmployee ID: 67\nAgency ID: 2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 17:54:52'),
(411, 1, 'Payslip Viewed', 'Run ID: 40\nEmployee ID: 66\nAgency ID: 2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 17:56:48'),
(412, 1, 'Payslip Viewed', 'Run ID: 40\nEmployee ID: 66\nAgency ID: 2', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 17:58:49'),
(413, 1, 'Payroll Export CSV', 'Run ID: 42\nAgency ID: 8', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 17:59:19'),
(414, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-17 22:14:35'),
(415, 1, 'update', 'Biometrics Device Updated\nDevice ID: 1\nBuilding ID: 4\nDevice Name: Main Entrance\nModel: K40\nIP: 192.168.100.65:4370', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-18 16:33:26');

-- --------------------------------------------------------

--
-- Table structure for table `biometrics_devices`
--

CREATE TABLE `biometrics_devices` (
  `id` int(11) NOT NULL,
  `building_id` int(11) NOT NULL,
  `device_name` varchar(120) NOT NULL,
  `device_model` varchar(60) NOT NULL DEFAULT 'K40',
  `ip_address` varchar(60) NOT NULL,
  `port` int(11) NOT NULL DEFAULT 4370,
  `serial_number` varchar(120) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_enrollment_device` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `biometrics_devices`
--

INSERT INTO `biometrics_devices` (`id`, `building_id`, `device_name`, `device_model`, `ip_address`, `port`, `serial_number`, `notes`, `is_active`, `is_enrollment_device`, `created_at`, `updated_at`) VALUES
(1, 4, 'Main Entrance', 'K40', '192.168.100.65', 4370, NULL, NULL, 1, 1, '2026-04-15 02:08:44', '2026-04-18 16:33:26');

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
(4, 'BLDG-004', 'Head Office', '', '2026-03-28 19:09:57', NULL),
(5, 'BLDG-005', 'Nepo Mall Angeles', '', '2026-04-11 12:08:02', NULL),
(8, 'BLDG-006', 'Nepo Mart TCS', '', '2026-04-11 12:12:07', NULL),
(9, 'BLDG-007', 'Nepo Mall Dagupan', '', '2026-04-11 12:12:25', NULL),
(10, 'BLDG-008', 'Nepo Mall Jaen', '', '2026-04-11 12:12:30', NULL),
(11, 'BLDG-009', 'Nepo Mart Alaminos', '', '2026-04-11 12:12:39', NULL);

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

--
-- Dumping data for table `change_dayoff_requests`
--

INSERT INTO `change_dayoff_requests` (`id`, `employee_id`, `agency_id`, `current_rest_days`, `requested_rest_days`, `effective_date`, `reason`, `status`, `remarks`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`) VALUES
(1, 57, 7, 'Saturday', 'Sunday', '2026-04-20', 'Personal request', 'pending', NULL, NULL, NULL, '2026-04-15 20:46:03', '2026-04-15 20:46:03');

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
(1, 'COMP-001', 'Juan D. Nepomuceno Sons, Inc.', '2026-04-11 11:54:03', NULL),
(3, 'COMP-002', 'TGN Realty Corporation', '2026-04-11 17:40:44', NULL),
(4, 'COMP-003', 'Borealis Corporation', '2026-04-11 17:41:00', NULL),
(6, 'COMP-004', 'Nepo Mart Alaminos', '2026-04-15 02:01:06', NULL);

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
(6, 3, 8, '2026-04-11 17:40:44'),
(7, 4, 10, '2026-04-11 17:41:00'),
(8, 4, 9, '2026-04-11 17:41:00'),
(10, 1, 5, '2026-04-11 17:41:46'),
(11, 1, 4, '2026-04-11 17:41:46'),
(12, 1, 3, '2026-04-11 17:41:46'),
(13, 1, 2, '2026-04-11 17:41:46'),
(14, 1, 1, '2026-04-11 17:41:46'),
(15, 6, 11, '2026-04-15 02:01:06');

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
  `daily_rate` decimal(18,13) NOT NULL,
  `hourly_rate` decimal(18,13) NOT NULL,
  `biometrics_uid` varchar(30) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `agency_id`, `employee_no`, `first_name`, `last_name`, `position`, `daily_rate`, `hourly_rate`, `biometrics_uid`, `status`, `created_at`, `updated_at`) VALUES
(57, 7, 'EMP-001', 'Lance', 'Cabe', 'Team Leader', 1923.0800000000000, 240.3800000000000, '1', 'active', '2026-04-13 08:48:51', '2026-04-15 22:56:22'),
(58, 7, 'EMP-002', 'John', 'Doe', 'Janitorial', 1346.1500000000000, 168.2700000000000, '2', 'active', '2026-04-15 21:25:11', '2026-04-15 21:35:54'),
(59, 7, 'EMP-003', 'Anna', 'Smith', 'Janitorial', 1346.1500000000000, 168.2700000000000, '3', 'active', '2026-04-15 21:51:25', '2026-04-15 22:50:59'),
(60, 7, 'EMP-004', 'Leo', 'Garcia', 'Supervisor', 1730.7700000000000, 216.3500000000000, '4', 'active', '2026-04-15 22:50:14', '2026-04-15 22:56:00'),
(65, 2, 'EMP-005', 'Maria', 'Lopez', 'Security Guard', 1269.2307692307692, 158.6538461538462, '5', 'active', '2026-04-16 11:19:29', '2026-04-16 11:19:29'),
(66, 2, 'EMP-006', 'Ramon', 'Dela Cruz', 'Janitorial', 1346.1538461538462, 168.2692307692308, '6', 'active', '2026-04-16 11:19:29', '2026-04-16 11:19:29'),
(67, 2, 'EMP-007', 'Carla', 'Mendoza', 'Supervisor', 1730.7692307692308, 216.3461538461538, '7', 'active', '2026-04-16 11:19:29', '2026-04-16 11:19:29'),
(68, 8, 'EMP-008', 'Joshua', 'Aquino', 'Security Guard', 1269.2307692307692, 158.6538461538462, '8', 'active', '2026-04-16 11:19:29', '2026-04-16 11:19:29'),
(69, 8, 'EMP-009', 'Liza', 'Torres', 'Janitorial', 1346.1538461538462, 168.2692307692308, '9', 'active', '2026-04-16 11:19:29', '2026-04-16 11:19:29'),
(70, 8, 'EMP-010', 'Miguel', 'Ramos', 'Team Leader', 1923.0769230769231, 240.3846153846154, '10', 'active', '2026-04-16 11:19:29', '2026-04-16 11:19:29'),
(71, 9, 'EMP-011', 'Grace', 'Villanueva', 'Janitorial', 1346.1538461538462, 168.2692307692308, '11', 'active', '2026-04-16 11:19:29', '2026-04-16 11:19:29'),
(72, 9, 'EMP-012', 'Patrick', 'Lim', 'Security Guard', 1269.2307692307692, 158.6538461538462, '12', 'active', '2026-04-16 11:19:29', '2026-04-16 11:19:29'),
(73, 9, 'EMP-013', 'Sofia', 'Navarro', 'Supervisor', 1730.7692307692308, 216.3461538461538, '13', 'active', '2026-04-16 11:19:29', '2026-04-16 11:19:29');

-- --------------------------------------------------------

--
-- Table structure for table `employee_biometrics`
--

CREATE TABLE `employee_biometrics` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `device_id` int(11) NOT NULL,
  `biometrics_uid` varchar(30) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee_biometrics`
--

INSERT INTO `employee_biometrics` (`id`, `employee_id`, `device_id`, `biometrics_uid`, `is_active`, `created_at`, `updated_at`) VALUES
(4, 58, 1, '2', 1, '2026-04-15 21:35:54', '2026-04-15 21:35:54'),
(6, 59, 1, '3', 1, '2026-04-15 22:50:59', '2026-04-15 22:50:59'),
(7, 60, 1, '4', 1, '2026-04-15 22:56:00', '2026-04-15 22:56:00'),
(8, 57, 1, '1', 1, '2026-04-15 22:56:22', '2026-04-15 22:56:22');

-- --------------------------------------------------------

--
-- Table structure for table `employee_schedules`
--

CREATE TABLE `employee_schedules` (
  `id` int(11) NOT NULL,
  `agency_id` int(11) NOT NULL,
  `building_id` int(11) DEFAULT NULL,
  `pc_from` date DEFAULT NULL,
  `pc_to` date DEFAULT NULL,
  `employee_id` int(11) NOT NULL,
  `work_date` date NOT NULL,
  `first_duty_in` time DEFAULT NULL,
  `first_duty_out` time DEFAULT NULL,
  `second_duty_in` time DEFAULT NULL,
  `second_duty_out` time DEFAULT NULL,
  `overtime_in` time DEFAULT NULL,
  `overtime_out` time DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee_schedules`
--

INSERT INTO `employee_schedules` (`id`, `agency_id`, `building_id`, `pc_from`, `pc_to`, `employee_id`, `work_date`, `first_duty_in`, `first_duty_out`, `second_duty_in`, `second_duty_out`, `overtime_in`, `overtime_out`, `created_at`, `updated_at`) VALUES
(292, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-01', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(293, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-02', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(294, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-03', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(295, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-04', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(296, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-05', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(297, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-06', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(298, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-07', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(299, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-08', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(300, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-09', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(301, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-10', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(302, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-11', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(303, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-12', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(304, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-13', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(305, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-14', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(306, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-15', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(307, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-16', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(308, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-17', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(309, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-18', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(310, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-19', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(311, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-20', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(312, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-21', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(313, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-22', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(314, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-23', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(315, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-24', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(316, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-25', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(317, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-26', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(318, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-27', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(319, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-28', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(320, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-29', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(321, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-30', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(348, 7, 2, '2026-05-01', '2026-05-30', 59, '2026-05-01', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(349, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-02', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(350, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-03', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(351, 7, 2, '2026-05-01', '2026-05-30', 59, '2026-05-04', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(352, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-05', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(353, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-06', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(354, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-07', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(355, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-08', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(356, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-09', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(357, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-10', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(358, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-11', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(359, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-12', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(360, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-13', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(361, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-14', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(362, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-15', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(363, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-16', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(364, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-17', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(365, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-18', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(366, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-19', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(367, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-20', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(368, 7, 2, '2026-05-01', '2026-05-30', 59, '2026-05-21', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(369, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-22', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(370, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-23', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(371, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-24', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(372, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-25', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(373, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-26', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(374, 7, 2, '2026-05-01', '2026-05-30', 59, '2026-05-27', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(375, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-28', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(376, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-29', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(377, 7, 4, '2026-05-01', '2026-05-30', 59, '2026-05-30', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-15 22:21:49', '2026-04-15 22:21:49');

-- --------------------------------------------------------

--
-- Table structure for table `holidays`
--

CREATE TABLE `holidays` (
  `id` int(11) NOT NULL,
  `holiday_code` varchar(20) DEFAULT NULL,
  `holiday_date` date NOT NULL,
  `name` varchar(200) NOT NULL,
  `type` enum('regular','special') NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `holidays`
--

INSERT INTO `holidays` (`id`, `holiday_code`, `holiday_date`, `name`, `type`, `created_at`, `updated_at`) VALUES
(1, 'HLDY-001', '2026-02-17', 'Chinese New Year', 'special', '2026-02-17 22:59:21', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `leaves`
--

CREATE TABLE `leaves` (
  `id` int(11) NOT NULL,
  `leave_code` varchar(20) DEFAULT NULL,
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

--
-- Dumping data for table `leaves`
--

INSERT INTO `leaves` (`id`, `leave_code`, `employee_id`, `start_date`, `end_date`, `leave_type`, `reason`, `status`, `acted_by`, `acted_at`, `created_at`, `updated_at`) VALUES
(2, 'LV-001', 57, '2026-04-14', '2026-04-17', 'sick', 'Malagnat', 'pending', NULL, NULL, '2026-04-14 21:26:12', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `manpower_posting_requests`
--

CREATE TABLE `manpower_posting_requests` (
  `id` bigint(20) NOT NULL,
  `agency_id` int(11) NOT NULL,
  `first_name` varchar(120) NOT NULL,
  `last_name` varchar(120) NOT NULL,
  `position` varchar(120) NOT NULL,
  `daily_rate` decimal(12,2) NOT NULL DEFAULT 0.00,
  `hourly_rate` decimal(12,2) NOT NULL DEFAULT 0.00,
  `biometrics_uid` varchar(30) DEFAULT NULL,
  `status` enum('pending_operator','pending_bu_head','approved','rejected') NOT NULL DEFAULT 'pending_operator',
  `submitted_by` int(11) DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `operator_reviewed_by` int(11) DEFAULT NULL,
  `operator_reviewed_at` datetime DEFAULT NULL,
  `bu_head_reviewed_by` int(11) DEFAULT NULL,
  `bu_head_reviewed_at` datetime DEFAULT NULL,
  `approved_employee_id` int(11) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `manpower_posting_requests`
--

INSERT INTO `manpower_posting_requests` (`id`, `agency_id`, `first_name`, `last_name`, `position`, `daily_rate`, `hourly_rate`, `biometrics_uid`, `status`, `submitted_by`, `submitted_at`, `operator_reviewed_by`, `operator_reviewed_at`, `bu_head_reviewed_by`, `bu_head_reviewed_at`, `approved_employee_id`, `remarks`, `created_at`, `updated_at`) VALUES
(1, 7, 'John', 'Doe', 'Security Guard', 500.00, 62.50, 'BIO-1001', 'approved', 15, '2026-04-15 20:45:47', 2, '2026-04-15 21:20:34', 13, '2026-04-15 21:25:11', 58, 'Anna Smith is approved for CCS', '2026-04-15 20:45:47', '2026-04-15 21:25:11'),
(2, 7, 'Anna', 'Smith', 'Janitorial', 450.00, 56.25, NULL, 'approved', NULL, NULL, 2, '2026-04-15 21:20:34', 13, '2026-04-15 21:51:25', 59, 'Anna Smith approved in ccs', '2026-04-15 20:46:42', '2026-04-15 21:51:25'),
(3, 7, 'Leo', 'Garcia', 'Supervisor', 800.00, 100.00, NULL, 'approved', NULL, NULL, 2, '2026-04-15 21:20:34', 13, '2026-04-15 22:50:14', 60, 'sample approved by the BU HEAD', '2026-04-15 20:46:42', '2026-04-15 22:50:14');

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
  `requested_by` int(11) DEFAULT NULL,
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
(59, -2652788387, 57, 7, '2026-04-02', '17:00:00', '19:00:00', 'Imported from scheduling template', 120, 0, 'pending_bu_head', NULL, NULL, 'Imported from scheduling template', 0, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(60, -2004743062, 57, 7, '2026-04-04', '17:00:00', '19:00:00', 'Imported from scheduling template', 120, 0, 'pending_bu_head', NULL, NULL, 'Imported from scheduling template', 0, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(61, -164400939, 57, 7, '2026-04-09', '17:00:00', '19:00:00', 'Imported from scheduling template', 120, 0, 'pending_bu_head', NULL, NULL, 'Imported from scheduling template', 0, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(62, -4151284589, 57, 7, '2026-04-17', '17:00:00', '19:00:00', 'Imported from scheduling template', 120, 0, 'pending_bu_head', NULL, NULL, 'Imported from scheduling template', 0, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(63, -1109808397, 57, 7, '2026-04-20', '17:00:00', '19:00:00', 'Imported from scheduling template', 120, 0, 'pending_bu_head', NULL, NULL, 'Imported from scheduling template', 0, '2026-04-13 09:34:26', '2026-04-13 09:34:26'),
(68, -3482575576, 59, 7, '2026-05-02', '17:00:00', '19:00:00', 'Imported from scheduling template', 120, 0, 'pending_bu_head', NULL, NULL, 'Imported from scheduling template', 0, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(69, -653281261, 59, 7, '2026-05-04', '17:00:00', '19:00:00', 'Imported from scheduling template', 120, 0, 'pending_bu_head', NULL, NULL, 'Imported from scheduling template', 0, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(70, -793119686, 59, 7, '2026-05-08', '17:00:00', '19:00:00', 'Imported from scheduling template', 120, 0, 'pending_bu_head', NULL, NULL, 'Imported from scheduling template', 0, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(71, -2799838998, 59, 7, '2026-05-17', '17:00:00', '19:00:00', 'Imported from scheduling template', 120, 0, 'pending_bu_head', NULL, NULL, 'Imported from scheduling template', 0, '2026-04-15 22:21:49', '2026-04-15 22:21:49'),
(72, -2325917900, 59, 7, '2026-05-23', '17:00:00', '19:00:00', 'Imported from scheduling template', 120, 0, 'pending_bu_head', NULL, NULL, 'Imported from scheduling template', 0, '2026-04-15 22:21:49', '2026-04-15 22:21:49');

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
(28, 15, '2026-01-16 10:00:00', 2, '2026-01-17 10:00:00', 15, '2026-01-17 16:30:00', 4, '2026-01-18 11:00:00', 14, '2026-01-20 15:00:00', 13, '2026-01-19 13:30:00'),
(29, 15, '2026-02-01 10:00:00', 2, '2026-02-02 10:00:00', NULL, NULL, 4, '2026-02-03 11:00:00', NULL, NULL, 13, '2026-02-04 14:30:00'),
(30, 15, '2026-02-15 10:00:00', 2, '2026-02-16 10:00:00', NULL, NULL, 4, '2026-02-18 11:30:00', NULL, NULL, NULL, NULL),
(31, 15, '2026-03-01 10:00:00', 2, '2026-03-03 10:45:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(32, 15, '2026-03-17 10:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(33, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(40, 8, '2026-05-16 10:00:00', 2, '2026-05-17 10:00:00', 8, '2026-05-17 16:00:00', 4, '2026-05-18 11:00:00', 14, '2026-05-20 15:00:00', 13, '2026-05-19 13:30:00'),
(41, 8, '2026-06-01 10:00:00', 2, '2026-06-02 10:00:00', NULL, NULL, 4, '2026-06-03 11:00:00', NULL, NULL, NULL, NULL),
(42, 16, '2026-06-16 10:00:00', 2, '2026-06-17 10:00:00', NULL, NULL, 4, '2026-06-18 11:00:00', NULL, NULL, 13, '2026-06-19 13:30:00'),
(43, 16, '2026-07-01 10:00:00', 2, '2026-07-03 10:30:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(44, NULL, '2026-07-17 10:00:00', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(45, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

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
(146, 28, 57, 12, 98.00, 15, 0, 120, 60, 23076.96, 600.95, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 24.04, 23701.95, 3555.29, 27257.24, 23076.96, 0.00, 600.95, 24.04, -50.00, 27207.24, '2026-01-16 09:05:00'),
(147, 28, 58, 11, 91.00, 20, 15, 180, 120, 14807.65, 631.01, 0.00, 0.00, 0.00, 0.00, 1750.01, 284.38, 33.65, 17506.70, 2626.01, 20132.71, 16557.66, 0.00, 915.39, 33.65, -120.00, 20012.71, '2026-01-16 09:05:00'),
(148, 28, 59, 12, 100.00, 0, 0, 240, 180, 16153.80, 841.35, 2692.32, 875.00, 0.00, 0.00, 0.00, 0.00, 50.48, 20612.95, 3091.94, 23704.89, 16153.80, 2692.32, 1716.35, 50.48, 150.00, 23854.89, '2026-01-16 09:05:00'),
(149, 28, 60, 10, 81.00, 30, 20, 60, 0, 17307.70, 270.44, 0.00, 0.00, 2250.04, 548.45, 0.00, 0.00, 0.00, 20376.63, 3056.49, 23433.12, 17307.70, 2250.04, 818.89, 0.00, -85.00, 23348.12, '2026-01-16 09:05:00'),
(150, 29, 57, 12, 98.00, 15, 0, 120, 60, 22153.88, 576.91, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 23.08, 22753.87, 3413.08, 26166.95, 22153.88, 0.00, 576.91, 23.08, -50.00, 26116.95, '2026-02-01 09:05:00'),
(151, 29, 58, 11, 91.00, 20, 15, 180, 120, 14215.34, 605.77, 0.00, 0.00, 0.00, 0.00, 1680.01, 273.00, 32.31, 16806.43, 2520.96, 19327.39, 15895.35, 0.00, 878.77, 32.31, -120.00, 19207.39, '2026-02-01 09:05:00'),
(152, 29, 59, 12, 100.00, 0, 0, 240, 180, 15507.65, 807.70, 2584.63, 840.00, 0.00, 0.00, 0.00, 0.00, 48.46, 19788.44, 2968.27, 22756.71, 15507.65, 2584.63, 1647.70, 48.46, 150.00, 22906.71, '2026-02-01 09:05:00'),
(153, 29, 60, 10, 81.00, 30, 20, 60, 0, 16615.39, 259.62, 0.00, 0.00, 2160.04, 526.51, 0.00, 0.00, 0.00, 19561.56, 2934.23, 22495.79, 16615.39, 2160.04, 786.13, 0.00, -85.00, 22410.79, '2026-02-01 09:05:00'),
(154, 30, 57, 12, 98.00, 15, 0, 120, 60, 23538.50, 612.97, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 24.52, 24175.99, 3626.40, 27802.39, 23538.50, 0.00, 612.97, 24.52, -50.00, 27752.39, '2026-02-15 09:05:00'),
(155, 30, 58, 11, 91.00, 20, 15, 180, 120, 15103.80, 643.63, 0.00, 0.00, 0.00, 0.00, 1785.01, 290.06, 34.33, 17856.83, 2678.52, 20535.35, 16888.81, 0.00, 933.69, 34.33, -120.00, 20415.35, '2026-02-15 09:05:00'),
(156, 30, 59, 12, 100.00, 0, 0, 240, 180, 16476.88, 858.18, 2746.17, 892.50, 0.00, 0.00, 0.00, 0.00, 51.49, 21025.22, 3153.78, 24179.00, 16476.88, 2746.17, 1750.68, 51.49, 150.00, 24329.00, '2026-02-15 09:05:00'),
(157, 30, 60, 10, 81.00, 30, 20, 60, 0, 17653.85, 275.85, 0.00, 0.00, 2295.04, 559.42, 0.00, 0.00, 0.00, 20784.16, 3117.62, 23901.78, 17653.85, 2295.04, 835.27, 0.00, -85.00, 23816.78, '2026-02-15 09:05:00'),
(158, 31, 57, 12, 98.00, 15, 0, 120, 60, 22615.42, 588.93, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 23.56, 23227.91, 3484.19, 26712.10, 22615.42, 0.00, 588.93, 23.56, -50.00, 26662.10, '2026-03-01 09:05:00'),
(159, 31, 58, 11, 91.00, 20, 15, 180, 120, 14511.50, 618.39, 0.00, 0.00, 0.00, 0.00, 1715.01, 278.69, 32.98, 17156.57, 2573.49, 19730.06, 16226.51, 0.00, 897.08, 32.98, -120.00, 19610.06, '2026-03-01 09:05:00'),
(160, 31, 59, 12, 100.00, 0, 0, 240, 180, 15830.72, 824.52, 2638.47, 857.50, 0.00, 0.00, 0.00, 0.00, 49.47, 20200.68, 3030.10, 23230.78, 15830.72, 2638.47, 1682.02, 49.47, 150.00, 23380.78, '2026-03-01 09:05:00'),
(161, 31, 60, 10, 81.00, 30, 20, 60, 0, 16961.55, 265.03, 0.00, 0.00, 2205.04, 537.48, 0.00, 0.00, 0.00, 19969.10, 2995.37, 22964.47, 16961.55, 2205.04, 802.51, 0.00, -85.00, 22879.47, '2026-03-01 09:05:00'),
(162, 32, 57, 12, 98.00, 15, 0, 120, 60, 24230.81, 631.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 25.24, 24887.05, 3733.06, 28620.11, 24230.81, 0.00, 631.00, 25.24, -50.00, 28570.11, '2026-03-16 09:05:00'),
(163, 32, 58, 11, 91.00, 20, 15, 180, 120, 15548.03, 662.56, 0.00, 0.00, 0.00, 0.00, 1837.51, 298.60, 35.34, 18382.04, 2757.31, 21139.35, 17385.54, 0.00, 961.16, 35.34, -120.00, 21019.35, '2026-03-16 09:05:00'),
(164, 32, 59, 12, 100.00, 0, 0, 240, 180, 16961.49, 883.42, 2826.94, 918.75, 0.00, 0.00, 0.00, 0.00, 53.01, 21643.61, 3246.54, 24890.15, 16961.49, 2826.94, 1802.17, 53.01, 150.00, 25040.15, '2026-03-16 09:05:00'),
(165, 32, 60, 10, 81.00, 30, 20, 60, 0, 18173.09, 283.96, 0.00, 0.00, 2362.54, 575.87, 0.00, 0.00, 0.00, 21395.46, 3209.32, 24604.78, 18173.09, 2362.54, 859.83, 0.00, -85.00, 24519.78, '2026-03-16 09:05:00'),
(166, 33, 57, 12, 98.00, 15, 0, 120, 60, 21692.34, 564.89, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 22.60, 22279.83, 3341.97, 25621.80, 21692.34, 0.00, 564.89, 22.60, -50.00, 25571.80, '2026-04-16 09:05:00'),
(167, 33, 58, 11, 91.00, 20, 15, 180, 120, 13919.19, 593.15, 0.00, 0.00, 0.00, 0.00, 1645.01, 267.31, 31.63, 16456.29, 2468.44, 18924.73, 15564.20, 0.00, 860.46, 31.63, -120.00, 18804.73, '2026-04-16 09:05:00'),
(168, 33, 59, 12, 100.00, 0, 0, 240, 180, 15184.57, 790.87, 2530.78, 822.50, 0.00, 0.00, 0.00, 0.00, 47.45, 19376.17, 2906.43, 22282.60, 15184.57, 2530.78, 1613.37, 47.45, 150.00, 22432.60, '2026-04-16 09:05:00'),
(169, 33, 60, 10, 81.00, 30, 20, 60, 0, 16269.24, 254.21, 0.00, 0.00, 2115.04, 515.54, 0.00, 0.00, 0.00, 19154.03, 2873.10, 22027.13, 16269.24, 2115.04, 769.75, 0.00, -85.00, 21942.13, '2026-04-16 09:05:00'),
(208, 40, 65, 12, 99.00, 5, 0, 180, 90, 16296.92, 636.60, 1358.08, 441.38, 0.00, 0.00, 0.00, 0.00, 25.46, 18758.44, 2813.77, 21572.21, 16296.92, 1358.08, 1077.98, 25.46, 75.00, 21647.21, '2026-05-16 09:05:00'),
(209, 41, 65, 12, 99.00, 5, 0, 180, 90, 15078.46, 589.00, 1256.54, 408.38, 0.00, 0.00, 0.00, 0.00, 23.56, 17355.94, 2603.39, 19959.33, 15078.46, 1256.54, 997.38, 23.56, 75.00, 20034.33, '2026-06-01 09:05:00'),
(210, 40, 66, 11, 89.50, 10, 15, 90, 30, 15844.23, 337.59, 0.00, 0.00, 1872.50, 304.28, 0.00, 0.00, 9.00, 18367.60, 2755.14, 21122.74, 15844.23, 1872.50, 641.87, 9.00, -60.00, 21062.74, '2026-05-16 09:05:00'),
(211, 41, 66, 11, 89.50, 10, 15, 90, 30, 14659.62, 312.35, 0.00, 0.00, 1732.50, 281.53, 0.00, 0.00, 8.33, 16994.33, 2549.15, 19543.48, 14659.62, 1732.50, 593.88, 8.33, -60.00, 19483.48, '2026-06-01 09:05:00'),
(212, 40, 67, 12, 100.00, 0, 0, 240, 120, 22223.08, 1157.45, 0.00, 0.00, 0.00, 0.00, 2407.50, 586.83, 46.30, 26421.16, 3963.17, 30384.33, 24630.58, 0.00, 1744.28, 46.30, 125.00, 30509.33, '2026-05-16 09:05:00'),
(213, 41, 67, 12, 100.00, 0, 0, 240, 120, 20561.54, 1070.91, 0.00, 0.00, 0.00, 0.00, 2227.50, 542.95, 42.84, 24445.74, 3666.86, 28112.60, 22789.04, 0.00, 1613.86, 42.84, 125.00, 28237.60, '2026-06-01 09:05:00'),
(214, 42, 68, 12, 98.50, 0, 0, 150, 60, 17058.46, 555.29, 2843.08, 462.00, 0.00, 0.00, 0.00, 0.00, 17.77, 20936.60, 3140.49, 24077.09, 17058.46, 2843.08, 1017.29, 17.77, 100.00, 24177.09, '2026-06-16 09:05:00'),
(215, 43, 68, 12, 98.50, 0, 0, 150, 60, 15687.69, 510.67, 2614.62, 424.88, 0.00, 0.00, 0.00, 0.00, 16.34, 19254.20, 2888.13, 22142.33, 15687.69, 2614.62, 935.55, 16.34, 100.00, 22242.33, '2026-07-01 09:05:00'),
(216, 42, 69, 11, 90.00, 20, 10, 120, 45, 16584.62, 471.15, 0.00, 0.00, 1960.00, 159.25, 0.00, 0.00, 14.13, 19189.15, 2878.37, 22067.52, 16584.62, 1960.00, 630.40, 14.13, -80.00, 21987.52, '2026-06-16 09:05:00'),
(217, 43, 69, 11, 90.00, 20, 10, 120, 45, 15251.92, 433.29, 0.00, 0.00, 1802.50, 146.45, 0.00, 0.00, 13.00, 17647.16, 2647.07, 20294.23, 15251.92, 1802.50, 579.74, 13.00, -80.00, 20214.23, '2026-07-01 09:05:00'),
(218, 42, 70, 12, 99.50, 10, 0, 210, 150, 25846.15, 1177.88, 0.00, 0.00, 0.00, 0.00, 2800.00, 910.00, 67.31, 30801.34, 4620.20, 35421.54, 28646.15, 0.00, 2087.88, 67.31, 150.00, 35571.54, '2026-06-16 09:05:00'),
(219, 43, 70, 12, 99.50, 10, 0, 210, 150, 23769.23, 1083.23, 0.00, 0.00, 0.00, 0.00, 2575.00, 836.88, 61.90, 28326.24, 4248.94, 32575.18, 26344.23, 0.00, 1920.11, 61.90, 150.00, 32725.18, '2026-07-01 09:05:00'),
(220, 44, 71, 10, 81.00, 30, 20, 60, 30, 12788.46, 199.82, 0.00, 0.00, 1662.50, 270.16, 0.00, 0.00, 7.99, 14928.93, 2239.34, 17168.27, 12788.46, 1662.50, 469.98, 7.99, -100.00, 17068.27, '2026-07-16 09:05:00'),
(221, 45, 71, 10, 81.00, 30, 20, 60, 30, 13596.15, 212.44, 0.00, 0.00, 1767.50, 287.22, 0.00, 0.00, 8.50, 15871.81, 2380.77, 18252.58, 13596.15, 1767.50, 499.66, 8.50, -100.00, 18152.58, '2026-08-01 09:05:00'),
(222, 44, 72, 11, 91.00, 15, 0, 180, 90, 13263.46, 565.20, 1205.77, 391.88, 0.00, 0.00, 0.00, 0.00, 22.61, 15448.92, 2317.34, 17766.26, 13263.46, 1205.77, 957.08, 22.61, 50.00, 17816.26, '2026-07-16 09:05:00'),
(223, 45, 72, 11, 91.00, 15, 0, 180, 90, 14101.15, 600.90, 1281.92, 416.63, 0.00, 0.00, 0.00, 0.00, 24.04, 16424.64, 2463.70, 18888.34, 14101.15, 1281.92, 1017.53, 24.04, 50.00, 18938.34, '2026-08-01 09:05:00'),
(224, 44, 73, 12, 100.00, 0, 0, 240, 120, 19730.77, 1027.64, 0.00, 0.00, 0.00, 0.00, 2137.50, 347.34, 41.11, 23284.36, 3492.65, 26777.01, 21868.27, 0.00, 1374.98, 41.11, 125.00, 26902.01, '2026-07-16 09:05:00'),
(225, 45, 73, 12, 100.00, 0, 0, 240, 120, 20976.92, 1092.55, 0.00, 0.00, 0.00, 0.00, 2272.50, 369.28, 43.70, 24754.95, 3713.24, 28468.19, 23249.42, 0.00, 1461.83, 43.70, 125.00, 28593.19, '2026-08-01 09:05:00');

-- --------------------------------------------------------

--
-- Table structure for table `payroll_multiplier_profiles`
--

CREATE TABLE `payroll_multiplier_profiles` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `regular` decimal(10,4) NOT NULL,
  `regular_ot` decimal(10,4) NOT NULL,
  `holiday` decimal(10,4) NOT NULL,
  `holiday_ot` decimal(10,4) NOT NULL,
  `special_holiday` decimal(10,4) NOT NULL,
  `special_holiday_ot` decimal(10,4) NOT NULL,
  `sunday` decimal(10,4) NOT NULL,
  `sunday_ot` decimal(10,4) NOT NULL,
  `ot_night_diff` decimal(10,4) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payroll_multiplier_profiles`
--

INSERT INTO `payroll_multiplier_profiles` (`id`, `name`, `description`, `regular`, `regular_ot`, `holiday`, `holiday_ot`, `special_holiday`, `special_holiday_ot`, `sunday`, `sunday_ot`, `ot_night_diff`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 'Default', NULL, 1.0000, 1.2500, 1.0000, 2.6000, 1.3000, 1.6900, 1.3000, 1.6900, 0.1000, 1, 1, '2026-04-11 17:28:29', '2026-04-11 17:28:29'),
(2, 'Custom', 'this is a custom rate', 1.0000, 1.4000, 1.0000, 2.7000, 1.3000, 1.6900, 1.3000, 1.6900, 0.2000, 1, 1, '2026-04-11 19:03:49', '2026-04-12 12:47:12');

-- --------------------------------------------------------

--
-- Table structure for table `payroll_positions`
--

CREATE TABLE `payroll_positions` (
  `id` int(11) NOT NULL,
  `position_name` varchar(120) NOT NULL,
  `rates_description` varchar(255) DEFAULT NULL,
  `monthly_salary` decimal(12,2) NOT NULL,
  `monthly_no_of_days` decimal(10,2) NOT NULL,
  `daily_rate` decimal(18,13) NOT NULL,
  `hourly_rate` decimal(18,13) NOT NULL,
  `multiplier_profile_id` int(11) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payroll_positions`
--

INSERT INTO `payroll_positions` (`id`, `position_name`, `rates_description`, `monthly_salary`, `monthly_no_of_days`, `daily_rate`, `hourly_rate`, `multiplier_profile_id`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 'DC', 'DC', 40000.00, 24.00, 1666.6666666666667, 208.3333333333333, 1, 1, 1, '2026-04-11 17:28:57', '2026-04-13 01:27:26'),
(2, 'Security Guard', 'Security Guard', 33000.00, 26.00, 1269.2307692307692, 158.6538461538462, 1, 1, 1, '2026-04-11 18:18:00', '2026-04-11 19:01:44'),
(3, 'SIC', 'SIC', 35000.00, 24.00, 1458.3333333333333, 182.2916666666667, 1, 1, 1, '2026-04-11 18:30:34', '2026-04-11 19:01:41'),
(4, 'Supervisor', 'Supervisor', 45000.00, 26.00, 1730.7692307692308, 216.3461538461538, 1, 1, 1, '2026-04-11 18:30:50', '2026-04-11 19:01:47'),
(5, 'Team Leader', 'Team Leader', 50000.00, 26.00, 1923.0769230769231, 240.3846153846154, 1, 1, 1, '2026-04-11 18:31:04', '2026-04-11 18:31:04'),
(6, 'Janitorial', 'Janitorial', 35000.00, 26.00, 1346.1538461538462, 168.2692307692308, 1, 1, 1, '2026-04-11 18:31:16', '2026-04-11 19:01:34'),
(9, 'DC2', 'DC', 35000.00, 24.00, 1458.3333333333333, 182.2916666666667, 1, 1, 1, '2026-04-11 19:01:27', '2026-04-11 19:01:27'),
(10, 'DC3', 'DC1', 42000.00, 24.00, 1750.0000000000000, 218.7500000000000, 1, 1, 1, '2026-04-13 01:36:29', '2026-04-13 01:36:29');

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
  `created_by` int(11) DEFAULT NULL,
  `deactivated_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payroll_runs`
--

INSERT INTO `payroll_runs` (`id`, `agency_id`, `cutoff_start`, `cutoff_end`, `status`, `locked_at`, `locked_by`, `created_by`, `deactivated_at`, `created_at`, `updated_at`) VALUES
(28, 7, '2026-01-01', '2026-01-15', 'treasury_released', '2026-01-20 15:00:00', 14, 1, NULL, '2026-01-16 09:00:00', '2026-01-20 15:00:00'),
(29, 7, '2026-01-16', '2026-01-31', 'bu_head_approved', NULL, NULL, 1, NULL, '2026-02-01 09:00:00', '2026-02-04 14:30:00'),
(30, 7, '2026-02-01', '2026-02-14', 'finance_approved', NULL, NULL, 1, NULL, '2026-02-15 09:00:00', '2026-02-18 11:30:00'),
(31, 7, '2026-02-15', '2026-02-28', 'operator_approved', NULL, NULL, 1, NULL, '2026-03-01 09:00:00', '2026-03-03 10:45:00'),
(32, 7, '2026-03-01', '2026-03-15', 'agency_submitted', NULL, NULL, 1, NULL, '2026-03-16 09:00:00', '2026-03-17 10:00:00'),
(33, 7, '2026-04-01', '2026-04-15', 'draft', NULL, NULL, 1, NULL, '2026-04-16 09:00:00', '2026-04-16 09:00:00'),
(40, 2, '2026-05-01', '2026-05-15', 'treasury_released', '2026-05-20 15:00:00', 14, 1, NULL, '2026-05-16 09:00:00', '2026-05-20 15:00:00'),
(41, 2, '2026-05-16', '2026-05-31', 'finance_approved', NULL, NULL, 1, NULL, '2026-06-01 09:00:00', '2026-06-03 11:00:00'),
(42, 8, '2026-06-01', '2026-06-15', 'bu_head_approved', NULL, NULL, 1, NULL, '2026-06-16 09:00:00', '2026-06-19 13:30:00'),
(43, 8, '2026-06-16', '2026-06-30', 'operator_approved', NULL, NULL, 1, NULL, '2026-07-01 09:00:00', '2026-07-03 10:30:00'),
(44, 9, '2026-07-01', '2026-07-15', 'agency_submitted', NULL, NULL, 1, NULL, '2026-07-16 09:00:00', '2026-07-17 10:00:00'),
(45, 9, '2026-07-16', '2026-07-31', 'draft', NULL, NULL, 1, NULL, '2026-08-01 09:00:00', '2026-08-01 09:00:00');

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

--
-- Dumping data for table `reliever_posting_requests`
--

INSERT INTO `reliever_posting_requests` (`id`, `employee_id`, `agency_id`, `duty_date`, `reliever_name`, `reliever_contact`, `reason`, `status`, `remarks`, `reviewed_by`, `reviewed_at`, `created_at`, `updated_at`) VALUES
(1, 57, 7, '2026-04-18', 'Mark Reliever', '09123456789', 'Employee on leave', 'pending', NULL, NULL, NULL, '2026-04-15 20:45:58', '2026-04-15 20:45:58'),
(2, 57, 7, '2026-04-21', 'Reliever A', '09999999999', 'Sick leave', 'pending', NULL, NULL, NULL, '2026-04-15 20:46:42', '2026-04-15 20:46:42'),
(3, 57, 7, '2026-04-22', 'Reliever B', '09888888888', 'Emergency', 'pending', NULL, NULL, NULL, '2026-04-15 20:46:42', '2026-04-15 20:46:42');

-- --------------------------------------------------------

--
-- Table structure for table `tax_settings`
--

CREATE TABLE `tax_settings` (
  `id` int(11) NOT NULL,
  `name` varchar(120) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `vat_rate` decimal(10,4) NOT NULL DEFAULT 0.0000,
  `withholding_rate` decimal(10,4) NOT NULL DEFAULT 0.0000,
  `notes` varchar(255) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tax_settings`
--

INSERT INTO `tax_settings` (`id`, `name`, `description`, `vat_rate`, `withholding_rate`, `notes`, `updated_by`, `created_at`, `updated_at`) VALUES
(3, 'TAX RATES', 'S-PH', 0.1200, 0.0200, NULL, 1, '2026-04-15 00:47:26', '2026-04-15 00:47:26');

-- --------------------------------------------------------

--
-- Table structure for table `timesheets`
--

CREATE TABLE `timesheets` (
  `id` bigint(20) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `building_id` int(11) DEFAULT NULL,
  `work_date` date NOT NULL,
  `time_in` datetime DEFAULT NULL,
  `time_out` datetime DEFAULT NULL,
  `minutes_worked` int(11) NOT NULL DEFAULT 0,
  `raw_minutes_worked` int(11) NOT NULL DEFAULT 0,
  `minutes_late` int(11) NOT NULL DEFAULT 0,
  `minutes_ut` int(11) NOT NULL DEFAULT 0,
  `minutes_ot` int(11) NOT NULL DEFAULT 0,
  `raw_minutes_ot` int(11) NOT NULL DEFAULT 0,
  `minutes_nd` int(11) NOT NULL DEFAULT 0,
  `is_rest_day` tinyint(1) NOT NULL DEFAULT 0,
  `holiday_type` enum('regular','special') DEFAULT NULL,
  `validation_status` varchar(40) NOT NULL DEFAULT 'valid',
  `validation_reason` varchar(255) DEFAULT NULL,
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
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `role` enum('admin','operator','agency','finance','bu_head','treasury') NOT NULL,
  `agency_id` int(11) DEFAULT NULL,
  `building_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `deactivated_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `user_code`, `name`, `username`, `password_hash`, `must_change_password`, `role`, `agency_id`, `building_id`, `is_active`, `deactivated_at`, `created_at`, `updated_at`) VALUES
(1, 'USR-001', 'Admin', 'admin', '$2y$10$Zn5OzyRPcUo/YlajIQtqQOpDhdsuCu3uvk60zUFA5B.sx2sEpljn2', 0, 'admin', NULL, NULL, 1, NULL, '2026-02-15 00:31:47', NULL),
(2, 'USR-002', 'Operator', 'operator', '$2y$10$KBsPMcr6ZVQ1ta.mKK/f/uV0JMPxtyszQ3xwabU.AYog0kW.LOnku', 0, 'operator', NULL, 4, 1, NULL, '2026-02-15 00:31:47', NULL),
(4, 'USR-003', 'Finance', 'finance', '$2y$10$aegePiNAqT/Oj9uNRJZfJelAdD8hL.cmUK48n8ch78x25VJkieS.i', 0, 'finance', NULL, 4, 1, NULL, '2026-02-15 00:31:47', NULL),
(8, 'USR-004', 'glocke', 'GLOCKE', '$2y$10$4oKku2N6BEsh/jV0AFfnx.ipo5kE.7IKke6xN6w6RRq0xlq3JQKZC', 0, 'agency', 2, NULL, 1, NULL, '2026-03-01 13:42:27', NULL),
(13, 'USR-005', 'bu head', 'buhead', '$2y$10$YbnWrG3jtuEq88XLDeT32OmuvnOjeV0kni8xWN6PGuDwbAaJdslJW', 0, 'bu_head', NULL, 4, 1, NULL, '2026-03-25 09:50:19', NULL),
(14, 'USR-006', 'Treasury', 'treasury', '$2y$10$TKLyIp/PCqOicPfL6duB5eFJP/tn3MWrz7wiHgFSyKR3bm9szU2KW', 0, 'treasury', NULL, 4, 1, NULL, '2026-03-29 00:41:42', NULL),
(15, 'USR-007', 'ccs', 'CCS', '$2y$10$aH6MGur5F5x5nwCkiM7nXOFXTOy60FJWtV16jKFHou4muiMPrcLyG', 0, 'agency', 7, NULL, 1, NULL, '2026-04-11 11:59:51', NULL),
(16, 'USR-008', 'grandiose', 'grandiose', '$2y$10$uQs2e6XIOyU3wRh3DpgRWO4Ai41y3XRDEsC4YFdmBZAiRguP.PDvO', 1, 'agency', 8, NULL, 1, NULL, '2026-04-13 01:15:47', '2026-04-17 10:40:59'),
(18, NULL, 'John Doe', 'EMP-002', '$2y$10$9bUr8ZBhEs36XAVXkc8II.Rf5R71l1Y08i/bGFnkOtT9kAsdM7IGu', 0, '', 7, NULL, 1, NULL, '2026-04-15 21:25:11', NULL),
(20, 'USR-009', 'buheadj', 'buheadj', '$2y$10$AdqlGGV3Zx9RvYqKAi41y.OaQ3uWBe5NSc4VPOkA6Xv59fo9xEyCy', 0, 'bu_head', NULL, 9, 1, NULL, '2026-04-17 14:59:59', '2026-04-17 15:00:37');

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
(12, 4, 4, '2026-03-28 20:33:13'),
(15, 14, 4, '2026-03-29 00:41:42'),
(21, 13, 4, '2026-04-12 21:04:32'),
(22, 2, 4, '2026-04-15 14:44:58'),
(33, 2, 2, '2026-04-16 11:23:15'),
(34, 2, 5, '2026-04-16 11:23:15'),
(35, 4, 2, '2026-04-16 11:23:15'),
(36, 4, 5, '2026-04-16 11:23:15'),
(37, 13, 2, '2026-04-16 11:23:15'),
(38, 13, 5, '2026-04-16 11:23:15'),
(39, 14, 2, '2026-04-16 11:23:15'),
(40, 14, 5, '2026-04-16 11:23:15'),
(41, 20, 9, '2026-04-17 14:59:59'),
(42, 20, 10, '2026-04-17 14:59:59');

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
-- Indexes for table `agency_buildings`
--
ALTER TABLE `agency_buildings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_agency_building` (`agency_id`,`building_id`),
  ADD KEY `idx_ab_building` (`building_id`);

--
-- Indexes for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_log` (`device_ip`,`biometrics_uid`,`log_time`),
  ADD KEY `idx_log_time` (`log_time`),
  ADD KEY `idx_attendance_logs_device` (`device_id`),
  ADD KEY `idx_attendance_logs_device_building` (`device_building_id`),
  ADD KEY `idx_attendance_logs_scheduled_building` (`scheduled_building_id`),
  ADD KEY `idx_attendance_logs_employee_time` (`employee_id`,`log_time`),
  ADD KEY `idx_attendance_logs_validation` (`validation_status`,`log_time`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `biometrics_devices`
--
ALTER TABLE `biometrics_devices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_biometrics_devices_ip_port` (`ip_address`,`port`),
  ADD KEY `idx_biometrics_devices_building` (`building_id`),
  ADD KEY `idx_biometrics_devices_active` (`is_active`);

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
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_company_code` (`company_code`);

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
-- Indexes for table `employee_biometrics`
--
ALTER TABLE `employee_biometrics`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_employee_biometrics_device_uid` (`device_id`,`biometrics_uid`),
  ADD UNIQUE KEY `uniq_employee_biometrics_employee_device` (`employee_id`,`device_id`),
  ADD KEY `idx_employee_biometrics_employee` (`employee_id`),
  ADD KEY `idx_employee_biometrics_device` (`device_id`),
  ADD KEY `idx_employee_biometrics_active` (`is_active`);

--
-- Indexes for table `employee_schedules`
--
ALTER TABLE `employee_schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_employee_schedule_date` (`employee_id`,`work_date`),
  ADD KEY `idx_employee_schedules_agency_date` (`agency_id`,`work_date`),
  ADD KEY `idx_employee_schedules_building` (`building_id`);

--
-- Indexes for table `holidays`
--
ALTER TABLE `holidays`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `holiday_date` (`holiday_date`),
  ADD UNIQUE KEY `uniq_holiday_code` (`holiday_code`);

--
-- Indexes for table `leaves`
--
ALTER TABLE `leaves`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_leave_code` (`leave_code`),
  ADD KEY `idx_leave_emp` (`employee_id`),
  ADD KEY `fk_leave_user` (`acted_by`);

--
-- Indexes for table `manpower_posting_requests`
--
ALTER TABLE `manpower_posting_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_mpr_submitted_by` (`submitted_by`),
  ADD KEY `idx_mpr_agency_status` (`agency_id`,`status`),
  ADD KEY `idx_mpr_approved_employee` (`approved_employee_id`);

--
-- Indexes for table `manpower_schedule_proposals`
--
ALTER TABLE `manpower_schedule_proposals`
  ADD KEY `fk_msp_requested_by` (`requested_by`);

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
-- Indexes for table `payroll_multiplier_profiles`
--
ALTER TABLE `payroll_multiplier_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_payroll_multiplier_profiles_name` (`name`),
  ADD KEY `fk_pmp_created_by` (`created_by`),
  ADD KEY `fk_pmp_updated_by` (`updated_by`);

--
-- Indexes for table `payroll_positions`
--
ALTER TABLE `payroll_positions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_payroll_positions_name` (`position_name`),
  ADD KEY `fk_pp_multiplier_profile` (`multiplier_profile_id`),
  ADD KEY `fk_pp_created_by` (`created_by`),
  ADD KEY `fk_pp_updated_by` (`updated_by`);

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
-- Indexes for table `tax_settings`
--
ALTER TABLE `tax_settings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tax_settings_updated_by` (`updated_by`);

--
-- Indexes for table `timesheets`
--
ALTER TABLE `timesheets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_timesheet` (`employee_id`,`work_date`),
  ADD KEY `idx_ts_date` (`work_date`),
  ADD KEY `idx_ts_building_date` (`building_id`,`work_date`),
  ADD KEY `idx_ts_validation` (`validation_status`,`work_date`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `uniq_users_user_code` (`user_code`),
  ADD KEY `fk_user_agency` (`agency_id`),
  ADD KEY `idx_users_building_id` (`building_id`),
  ADD KEY `idx_users_inactive_cleanup` (`is_active`,`deactivated_at`);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `agency_buildings`
--
ALTER TABLE `agency_buildings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=223;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=416;

--
-- AUTO_INCREMENT for table `biometrics_devices`
--
ALTER TABLE `biometrics_devices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `buildings`
--
ALTER TABLE `buildings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `change_dayoff_requests`
--
ALTER TABLE `change_dayoff_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `companies`
--
ALTER TABLE `companies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `company_buildings`
--
ALTER TABLE `company_buildings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=74;

--
-- AUTO_INCREMENT for table `employee_biometrics`
--
ALTER TABLE `employee_biometrics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `employee_schedules`
--
ALTER TABLE `employee_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=378;

--
-- AUTO_INCREMENT for table `holidays`
--
ALTER TABLE `holidays`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `leaves`
--
ALTER TABLE `leaves`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `manpower_posting_requests`
--
ALTER TABLE `manpower_posting_requests`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `overtime_requests`
--
ALTER TABLE `overtime_requests`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=73;

--
-- AUTO_INCREMENT for table `payroll_items`
--
ALTER TABLE `payroll_items`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=226;

--
-- AUTO_INCREMENT for table `payroll_multiplier_profiles`
--
ALTER TABLE `payroll_multiplier_profiles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `payroll_positions`
--
ALTER TABLE `payroll_positions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `payroll_runs`
--
ALTER TABLE `payroll_runs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `reliever_posting_requests`
--
ALTER TABLE `reliever_posting_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `tax_settings`
--
ALTER TABLE `tax_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `timesheets`
--
ALTER TABLE `timesheets`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `user_buildings`
--
ALTER TABLE `user_buildings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `agencies`
--
ALTER TABLE `agencies`
  ADD CONSTRAINT `fk_agency_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`);

--
-- Constraints for table `agency_buildings`
--
ALTER TABLE `agency_buildings`
  ADD CONSTRAINT `fk_ab_agency` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ab_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD CONSTRAINT `fk_attendance_logs_device` FOREIGN KEY (`device_id`) REFERENCES `biometrics_devices` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_attendance_logs_device_building` FOREIGN KEY (`device_building_id`) REFERENCES `buildings` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_attendance_logs_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_attendance_logs_scheduled_building` FOREIGN KEY (`scheduled_building_id`) REFERENCES `buildings` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `biometrics_devices`
--
ALTER TABLE `biometrics_devices`
  ADD CONSTRAINT `fk_biometrics_devices_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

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
-- Constraints for table `employee_biometrics`
--
ALTER TABLE `employee_biometrics`
  ADD CONSTRAINT `fk_employee_biometrics_device` FOREIGN KEY (`device_id`) REFERENCES `biometrics_devices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_employee_biometrics_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employee_schedules`
--
ALTER TABLE `employee_schedules`
  ADD CONSTRAINT `fk_employee_schedules_agency` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_employee_schedules_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_employee_schedules_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `leaves`
--
ALTER TABLE `leaves`
  ADD CONSTRAINT `fk_leave_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_leave_user` FOREIGN KEY (`acted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `manpower_posting_requests`
--
ALTER TABLE `manpower_posting_requests`
  ADD CONSTRAINT `fk_mpr_submitted_by` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `manpower_schedule_proposals`
--
ALTER TABLE `manpower_schedule_proposals`
  ADD CONSTRAINT `fk_msp_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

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
-- Constraints for table `payroll_multiplier_profiles`
--
ALTER TABLE `payroll_multiplier_profiles`
  ADD CONSTRAINT `fk_pmp_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pmp_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payroll_positions`
--
ALTER TABLE `payroll_positions`
  ADD CONSTRAINT `fk_pp_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pp_multiplier_profile` FOREIGN KEY (`multiplier_profile_id`) REFERENCES `payroll_multiplier_profiles` (`id`),
  ADD CONSTRAINT `fk_pp_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payroll_runs`
--
ALTER TABLE `payroll_runs`
  ADD CONSTRAINT `fk_pr_agency` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`),
  ADD CONSTRAINT `fk_pr_locked_by` FOREIGN KEY (`locked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_pr_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `timesheets`
--
ALTER TABLE `timesheets`
  ADD CONSTRAINT `fk_ts_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE SET NULL,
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
