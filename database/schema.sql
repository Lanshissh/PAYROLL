-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 11, 2026 at 07:57 PM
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
  `admin_rate` decimal(10,4) NOT NULL DEFAULT 0.0000,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `agencies`
--

INSERT INTO `agencies` (`id`, `agency_code`, `building_id`, `name`, `contact_person`, `contact_number`, `admin_rate`, `created_at`, `updated_at`) VALUES
(2, 'AGY-002', 2, 'GLOCKE', 'LISPU', '09613305280', 0.1500, '2026-02-17 01:46:38', NULL),
(7, 'AGY-TEST-PAY', 4, 'CCS', 'SYSTEM', '00000000000', 0.1500, '2026-03-28 19:09:57', NULL);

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
(4, 7, '2026-03-28', '2026-03-28', 'operator_approved', 1, '2026-03-28 23:39:06', 1, '2026-03-28 23:39:09', 1, '2026-03-28 23:39:12', '2026-03-28 23:39:06', '2026-03-28 23:39:12'),
(7, 7, '2026-04-01', '2026-04-11', 'draft', 1, '2026-04-11 22:48:57', NULL, NULL, NULL, NULL, '2026-04-11 22:48:57', '2026-04-11 22:48:57');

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
(1, NULL, 'login_failed', 'Username: admin@company.com', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/146.0.0.0 Safari/537.36', '2026-03-20 09:21:39');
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
(5, 'NEPOMALLANGE-5', 'Nepo Mall Angeles', '', '2026-04-11 12:08:02', NULL),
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
(1, 'JUANDN', 'Juan D. Nepomuceno Sons, Inc.', '2026-04-11 11:54:03', NULL),
(3, 'TGNREA', 'TGN Realty Corporation', '2026-04-11 17:40:44', NULL),
(4, 'BOREAL', 'Borealis Corporation', '2026-04-11 17:41:00', NULL),
(5, 'WESPAN', 'Wespan Development Corporation', '2026-04-11 17:41:14', NULL);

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
(9, 5, 11, '2026-04-11 17:41:14'),
(10, 1, 5, '2026-04-11 17:41:46'),
(11, 1, 4, '2026-04-11 17:41:46'),
(12, 1, 3, '2026-04-11 17:41:46'),
(13, 1, 2, '2026-04-11 17:41:46'),
(14, 1, 1, '2026-04-11 17:41:46');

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
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `agency_id`, `employee_no`, `first_name`, `last_name`, `position`, `daily_rate`, `hourly_rate`, `biometrics_uid`, `status`, `created_at`, `updated_at`) VALUES
(47, 7, 'EMP001', 'Juan', 'Dela Cruz', 'Janitorial', 1346.15, 168.27, '1', 'active', '2026-03-28 19:09:57', '2026-04-12 01:06:49'),
(48, 7, 'EMP002', 'REG_OT', 'TEST', 'Guard', 1541.67, 192.71, '2', 'active', '2026-03-28 19:09:57', NULL),
(49, 7, 'EMP003', 'HOLIDAY', 'TEST', 'Guard', 1541.67, 192.71, '3', 'active', '2026-03-28 19:09:57', NULL),
(50, 7, 'EMP004', 'HOLIDAY_OT', 'TEST', 'Guard', 1541.67, 192.71, '4', 'active', '2026-03-28 19:09:57', NULL),
(51, 7, 'EMP005', 'SPECIAL', 'TEST', 'Guard', 1541.67, 192.71, 'TEST-EMP005', 'active', '2026-03-28 19:09:57', NULL),
(52, 7, 'EMP006', 'SPECIAL_OT', 'TEST', 'Guard', 1541.67, 192.71, 'TEST-EMP006', 'active', '2026-03-28 19:09:57', NULL),
(53, 7, 'EMP007', 'SUNDAY', 'TEST', 'Guard', 1541.67, 192.71, 'TEST-EMP007', 'active', '2026-03-28 19:09:57', NULL),
(54, 7, 'EMP008', 'SUNDAY_OT', 'TEST', 'Guard', 1541.67, 192.71, 'TEST-EMP008', 'active', '2026-03-28 19:09:57', NULL),
(55, 7, 'EMP009', 'ND_ONLY', 'TEST', 'Guard', 1541.67, 192.71, 'TEST-EMP009', 'active', '2026-03-28 19:09:57', NULL),
(56, 7, 'EMP010', 'MIXED_ALL', 'TEST', 'Guard', 1541.67, 192.71, 'TEST-EMP010', 'active', '2026-03-28 19:09:57', NULL);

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
(1, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-01', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(2, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-02', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(3, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-03', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(4, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-04', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(5, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-05', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(6, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-06', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(7, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-07', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(8, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-08', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(9, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-09', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(10, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-10', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(11, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-11', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(12, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-12', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(13, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-13', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(14, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-14', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(15, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-15', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(16, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-16', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(17, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-17', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(18, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-18', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(19, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-19', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(20, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-20', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(21, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-21', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(22, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-22', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(23, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-23', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(24, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-24', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(25, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-25', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(26, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-26', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(27, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-27', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(28, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-28', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(29, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-29', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-12 01:07:07', '2026-04-12 01:31:48'),
(30, 7, 4, '2026-01-01', '2026-01-30', 47, '2026-01-30', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', '2026-04-12 01:07:07', '2026-04-12 01:31:48');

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
(2, 'Custom', 'this is a custom rate', 1.0000, 1.3000, 1.0000, 2.7000, 1.3000, 1.6900, 1.3000, 1.6900, 0.2000, 1, 1, '2026-04-11 19:03:49', '2026-04-11 19:03:49');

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
  `daily_rate` decimal(12,2) NOT NULL,
  `hourly_rate` decimal(12,2) NOT NULL,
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
(1, 'DC', 'DC', 40000.00, 24.00, 1666.67, 208.33, 1, 1, 1, '2026-04-11 17:28:57', '2026-04-11 19:01:37'),
(2, 'Security Guard', 'Security Guard', 33000.00, 26.00, 1269.23, 158.65, 1, 1, 1, '2026-04-11 18:18:00', '2026-04-11 19:01:44'),
(3, 'SIC', 'SIC', 35000.00, 24.00, 1458.33, 182.29, 1, 1, 1, '2026-04-11 18:30:34', '2026-04-11 19:01:41'),
(4, 'Supervisor', 'Supervisor', 45000.00, 26.00, 1730.77, 216.35, 1, 1, 1, '2026-04-11 18:30:50', '2026-04-11 19:01:47'),
(5, 'Team Leader', 'Team Leader', 50000.00, 26.00, 1923.08, 240.38, 1, 1, 1, '2026-04-11 18:31:04', '2026-04-11 18:31:04'),
(6, 'Janitorial', 'Janitorial', 35000.00, 26.00, 1346.15, 168.27, 1, 1, 1, '2026-04-11 18:31:16', '2026-04-11 19:01:34'),
(9, 'DC2', 'DC', 35000.00, 24.00, 1458.33, 182.29, 1, 1, 1, '2026-04-11 19:01:27', '2026-04-11 19:01:27');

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
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=233;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `company_buildings`
--
ALTER TABLE `company_buildings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT for table `employee_schedules`
--
ALTER TABLE `employee_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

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
-- AUTO_INCREMENT for table `payroll_multiplier_profiles`
--
ALTER TABLE `payroll_multiplier_profiles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `payroll_positions`
--
ALTER TABLE `payroll_positions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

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
