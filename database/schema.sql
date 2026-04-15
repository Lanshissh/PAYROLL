-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 14, 2026 at 08:21 PM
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

DROP TABLE IF EXISTS `agencies`;
CREATE TABLE IF NOT EXISTS `agencies` (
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
(8, 'AGY-004', 5, 'GRANDIOS', 'SYSTEM', '00000000000', 0.1500, '2026-04-13 01:15:20', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `attendance_approvals`
--

DROP TABLE IF EXISTS `attendance_approvals`;
CREATE TABLE IF NOT EXISTS `attendance_approvals` (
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

-- --------------------------------------------------------

--
-- Table structure for table `attendance_logs`
--

DROP TABLE IF EXISTS `attendance_logs`;
CREATE TABLE IF NOT EXISTS `attendance_logs` (
  `id` bigint(20) NOT NULL,
  `biometrics_uid` varchar(30) NOT NULL,
  `log_time` datetime NOT NULL,
  `device_ip` varchar(60) DEFAULT NULL,
  `device_id` int(11) DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE IF NOT EXISTS `audit_logs` (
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
(330, 13, 'logout', 'User logged out\nUsername: buhead\nRole: bu_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 08:47:25'),
(331, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 08:47:28'),
(332, 1, 'create', 'Employee Portal Account Auto-Created\nUser ID: 17\nUsername: EMP-001\nEmployee ID: 57\nEmployee No: EMP-001\nAgency ID: 7', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 08:48:51'),
(333, 1, 'create', 'Manpower Created\nEmployee ID: 57\nEmployee No: EMP-001\nName: Lance Cabe\nPosition: DC\nAgency ID: 7\nDaily Rate: 1666.67\nHourly Rate: 208.33\nBiometrics UID: 1', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 08:48:51'),
(334, 1, 'logout', 'User logged out\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 08:51:04'),
(335, 15, 'login', 'User logged in\nUsername: CCS\nRole: agency', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 08:51:07'),
(336, 15, 'Employee Scheduling Imported', 'File: timekeeping_schedule_template.xlsx\nCreated: 30\nUpdated: 0\nSkipped: 0\nOT Approvals Created/Updated: 5\nAgency Filter: 7\nFrom Date: 2026-04-01\nTo Date: 2026-04-30\n--- Skipped Rows Detail ---\nRow 2: Sub-header row (duty labels), skipped.\nRow 33: Empty row, skipped.\nRow 34: Empty row, skipped.\nRow 35: Empty row, skipped.\nRow 36: Empty row, skipped.\nRow 37: Empty row, skipped.\nRow 38: Empty row, skipped.\nRow 39: Empty row, skipped.\nRow 40: Empty row, skipped.\nRow 41: Empty row, skipped.\nRow 42: Empty row, skipped.\nRow 43: Empty row, skipped.\nRow 44: Empty row, skipped.\nRow 45: Empty row, skipped.\nRow 46: Empty row, skipped.\nRow 47: Empty row, skipped.\nRow 48: Empty row, skipped.\nRow 49: Empty row, skipped.\nRow 50: Empty row, skipped.\nRow 51: Empty row, skipped.\nRow 52: Empty row, skipped.\nRow 53: Empty row, skipped.\nRow 54: Empty row, skipped.\nRow 55: Empty row, skipped.\nRow 56: Empty row, skipped.\nRow 57: Empty row, skipped.\nRow 58: Empty row, skipped.\nRow 59: Empty row, skipped.\nRow 60: Empty row, skipped.\nRow 61: Empty row, skipped.\nRow 62: Empty row, skipped.\nRow 63: Empty row, skipped.\nRow 64: Empty row, skipped.\nRow 65: Empty row, skipped.\nRow 66: Empty row, skipped.\nRow 67: Empty row, skipped.\nRow 68: Empty row, skipped.\nRow 69: Empty row, skipped.\nRow 70: Empty row, skipped.\nRow 71: Empty row, skipped.\nRow 72: Empty row, skipped.\nRow 73: Empty row, skipped.\nRow 74: Empty row, skipped.\nRow 75: Empty row, skipped.\nRow 76: Empty row, skipped.\nRow 77: Empty row, skipped.\nRow 78: Empty row, skipped.\nRow 79: Empty row, skipped.\nRow 80: Empty row, skipped.\nRow 81: Empty row, skipped.\nRow 82: Empty row, skipped.\nRow 83: Empty row, skipped.\nRow 84: Empty row, skipped.\nRow 85: Empty row, skipped.\nRow 86: Empty row, skipped.\nRow 87: Empty row, skipped.\nRow 88: Empty row, skipped.\nRow 89: Empty row, skipped.\nRow 90: Empty row, skipped.\nRow 91: Empty row, skipped.\nRow 92: Empty row, skipped.\nRow 93: Empty row, skipped.\nRow 94: Empty row, skipped.\nRow 95: Empty row, skipped.\nRow 96: Empty row, skipped.\nRow 97: Empty row, skipped.\nRow 98: Empty row, skipped.\nRow 99: Empty row, skipped.\nRow 100: Empty row, skipped.\nRow 101: Empty row, skipped.\nRow 102: Empty row, skipped.\nRow 103: Empty row, skipped.\nRow 104: Empty row, skipped.\nRow 105: Empty row, skipped.\nRow 106: Empty row, skipped.\nRow 107: Empty row, skipped.\nRow 108: Empty row, skipped.\nRow 109: Empty row, skipped.\nRow 110: Empty row, skipped.\nRow 111: Empty row, skipped.\nRow 112: Empty row, skipped.\nRow 113: Empty row, skipped.\nRow 114: Empty row, skipped.\nRow 115: Empty row, skipped.\nRow 116: Empty row, skipped.\nRow 117: Empty row, skipped.\nRow 118: Empty row, skipped.\nRow 119: Empty row, skipped.\nRow 120: Empty row, skipped.\nRow 121: Empty row, skipped.\nRow 122: Empty row, skipped.\nRow 123: Empty row, skipped.\nRow 124: Empty row, skipped.\nRow 125: Empty row, skipped.\nRow 126: Empty row, skipped.\nRow 127: Empty row, skipped.\nRow 128: Empty row, skipped.\nRow 129: Empty row, skipped.\nRow 130: Empty row, skipped.\nRow 131: Empty row, skipped.\nRow 132: Empty row, skipped.\nRow 133: Empty row, skipped.\nRow 134: Empty row, skipped.\nRow 135: Empty row, skipped.\nRow 136: Empty row, skipped.\nRow 137: Empty row, skipped.\nRow 138: Empty row, skipped.\nRow 139: Empty row, skipped.\nRow 140: Empty row, skipped.\nRow 141: Empty row, skipped.\nRow 142: Empty row, skipped.\nRow 143: Empty row, skipped.\nRow 144: Empty row, skipped.\nRow 145: Empty row, skipped.\nRow 146: Empty row, skipped.\nRow 147: Empty row, skipped.\nRow 148: Empty row, skipped.\nRow 149: Empty row, skipped.\nRow 150: Empty row, skipped.\nRow 151: Empty row, skipped.\nRow 152: Empty row, skipped.\nRow 153: Empty row, skipped.\nRow 154: Empty row, skipped.\nRow 155: Empty row, skipped.\nRow 156: Empty row, skipped.\nRow 157: Empty row, skipped.\nRow 158: Empty row, skipped.\nRow 159: Empty row, skipped.\nRow 160: Empty row, skipped.\nRow 161: Empty row, skipped.\nRow 162: Empty row, skipped.\nRow 163: Empty row, skipped.\nRow 164: Empty row, skipped.\nRow 165: Empty row, skipped.\nRow 166: Empty row, skipped.\nRow 167: Empty row, skipped.\nRow 168: Empty row, skipped.\nRow 169: Empty row, skipped.\nRow 170: Empty row, skipped.\nRow 171: Empty row, skipped.\nRow 172: Empty row, skipped.\nRow 173: Empty row, skipped.\nRow 174: Empty row, skipped.\nRow 175: Empty row, skipped.\nRow 176: Empty row, skipped.\nRow 177: Empty row, skipped.\nRow 178: Empty row, skipped.\nRow 179: Empty row, skipped.\nRow 180: Empty row, skipped.\nRow 181: Empty row, skipped.\nRow 182: Empty row, skipped.\nRow 183: Empty row, skipped.\nRow 184: Empty row, skipped.\nRow 185: Empty row, skipped.\nRow 186: Empty row, skipped.\nRow 187: Empty row, skipped.\nRow 188: Empty row, skipped.\nRow 189: Empty row, skipped.\nRow 190: Empty row, skipped.\nRow 191: Empty row, skipped.\nRow 192: Empty row, skipped.\nRow 193: Empty row, skipped.\nRow 194: Empty row, skipped.\nRow 195: Empty row, skipped.\nRow 196: Empty row, skipped.\nRow 197: Empty row, skipped.\nRow 198: Empty row, skipped.\nRow 199: Empty row, skipped.\nRow 200: Empty row, skipped.\n--- OT Details ---\nRow 4 (2026-04-02): OT request #54\nRow 6 (2026-04-04): OT request #55\nRow 11 (2026-04-09): OT request #56\nRow 19 (2026-04-17): OT request #57\nRow 22 (2026-04-20): OT request #58', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 08:56:57'),
(337, 15, 'logout', 'User logged out\nUsername: CCS\nRole: agency', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 09:13:08'),
(338, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 09:17:33'),
(339, 1, 'logout', 'User logged out\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 09:30:43'),
(340, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 09:30:49'),
(341, 1, 'logout', 'User logged out\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 09:30:54'),
(342, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 09:32:33'),
(343, 1, 'logout', 'User logged out\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 09:33:01'),
(344, 13, 'login', 'User logged in\nUsername: buhead\nRole: bu_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 09:33:03'),
(345, 13, 'logout', 'User logged out\nUsername: buhead\nRole: bu_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 09:33:32'),
(346, 15, 'login', 'User logged in\nUsername: CCS\nRole: agency', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 09:33:35'),
(347, 15, 'Employee Scheduling Imported', 'File: timekeeping_schedule_template.xlsx\nCreated: 30\nUpdated: 0\nSkipped: 0\nOT Approvals Created/Updated: 5\nAgency Filter: 7\nFrom Date: 2026-04-01\nTo Date: 2026-04-30\n--- Skipped Rows Detail ---\nRow 2: Sub-header row (duty labels), skipped.\nRow 33: Empty row, skipped.\nRow 34: Empty row, skipped.\nRow 35: Empty row, skipped.\nRow 36: Empty row, skipped.\nRow 37: Empty row, skipped.\nRow 38: Empty row, skipped.\nRow 39: Empty row, skipped.\nRow 40: Empty row, skipped.\nRow 41: Empty row, skipped.\nRow 42: Empty row, skipped.\nRow 43: Empty row, skipped.\nRow 44: Empty row, skipped.\nRow 45: Empty row, skipped.\nRow 46: Empty row, skipped.\nRow 47: Empty row, skipped.\nRow 48: Empty row, skipped.\nRow 49: Empty row, skipped.\nRow 50: Empty row, skipped.\nRow 51: Empty row, skipped.\nRow 52: Empty row, skipped.\nRow 53: Empty row, skipped.\nRow 54: Empty row, skipped.\nRow 55: Empty row, skipped.\nRow 56: Empty row, skipped.\nRow 57: Empty row, skipped.\nRow 58: Empty row, skipped.\nRow 59: Empty row, skipped.\nRow 60: Empty row, skipped.\nRow 61: Empty row, skipped.\nRow 62: Empty row, skipped.\nRow 63: Empty row, skipped.\nRow 64: Empty row, skipped.\nRow 65: Empty row, skipped.\nRow 66: Empty row, skipped.\nRow 67: Empty row, skipped.\nRow 68: Empty row, skipped.\nRow 69: Empty row, skipped.\nRow 70: Empty row, skipped.\nRow 71: Empty row, skipped.\nRow 72: Empty row, skipped.\nRow 73: Empty row, skipped.\nRow 74: Empty row, skipped.\nRow 75: Empty row, skipped.\nRow 76: Empty row, skipped.\nRow 77: Empty row, skipped.\nRow 78: Empty row, skipped.\nRow 79: Empty row, skipped.\nRow 80: Empty row, skipped.\nRow 81: Empty row, skipped.\nRow 82: Empty row, skipped.\nRow 83: Empty row, skipped.\nRow 84: Empty row, skipped.\nRow 85: Empty row, skipped.\nRow 86: Empty row, skipped.\nRow 87: Empty row, skipped.\nRow 88: Empty row, skipped.\nRow 89: Empty row, skipped.\nRow 90: Empty row, skipped.\nRow 91: Empty row, skipped.\nRow 92: Empty row, skipped.\nRow 93: Empty row, skipped.\nRow 94: Empty row, skipped.\nRow 95: Empty row, skipped.\nRow 96: Empty row, skipped.\nRow 97: Empty row, skipped.\nRow 98: Empty row, skipped.\nRow 99: Empty row, skipped.\nRow 100: Empty row, skipped.\nRow 101: Empty row, skipped.\nRow 102: Empty row, skipped.\nRow 103: Empty row, skipped.\nRow 104: Empty row, skipped.\nRow 105: Empty row, skipped.\nRow 106: Empty row, skipped.\nRow 107: Empty row, skipped.\nRow 108: Empty row, skipped.\nRow 109: Empty row, skipped.\nRow 110: Empty row, skipped.\nRow 111: Empty row, skipped.\nRow 112: Empty row, skipped.\nRow 113: Empty row, skipped.\nRow 114: Empty row, skipped.\nRow 115: Empty row, skipped.\nRow 116: Empty row, skipped.\nRow 117: Empty row, skipped.\nRow 118: Empty row, skipped.\nRow 119: Empty row, skipped.\nRow 120: Empty row, skipped.\nRow 121: Empty row, skipped.\nRow 122: Empty row, skipped.\nRow 123: Empty row, skipped.\nRow 124: Empty row, skipped.\nRow 125: Empty row, skipped.\nRow 126: Empty row, skipped.\nRow 127: Empty row, skipped.\nRow 128: Empty row, skipped.\nRow 129: Empty row, skipped.\nRow 130: Empty row, skipped.\nRow 131: Empty row, skipped.\nRow 132: Empty row, skipped.\nRow 133: Empty row, skipped.\nRow 134: Empty row, skipped.\nRow 135: Empty row, skipped.\nRow 136: Empty row, skipped.\nRow 137: Empty row, skipped.\nRow 138: Empty row, skipped.\nRow 139: Empty row, skipped.\nRow 140: Empty row, skipped.\nRow 141: Empty row, skipped.\nRow 142: Empty row, skipped.\nRow 143: Empty row, skipped.\nRow 144: Empty row, skipped.\nRow 145: Empty row, skipped.\nRow 146: Empty row, skipped.\nRow 147: Empty row, skipped.\nRow 148: Empty row, skipped.\nRow 149: Empty row, skipped.\nRow 150: Empty row, skipped.\nRow 151: Empty row, skipped.\nRow 152: Empty row, skipped.\nRow 153: Empty row, skipped.\nRow 154: Empty row, skipped.\nRow 155: Empty row, skipped.\nRow 156: Empty row, skipped.\nRow 157: Empty row, skipped.\nRow 158: Empty row, skipped.\nRow 159: Empty row, skipped.\nRow 160: Empty row, skipped.\nRow 161: Empty row, skipped.\nRow 162: Empty row, skipped.\nRow 163: Empty row, skipped.\nRow 164: Empty row, skipped.\nRow 165: Empty row, skipped.\nRow 166: Empty row, skipped.\nRow 167: Empty row, skipped.\nRow 168: Empty row, skipped.\nRow 169: Empty row, skipped.\nRow 170: Empty row, skipped.\nRow 171: Empty row, skipped.\nRow 172: Empty row, skipped.\nRow 173: Empty row, skipped.\nRow 174: Empty row, skipped.\nRow 175: Empty row, skipped.\nRow 176: Empty row, skipped.\nRow 177: Empty row, skipped.\nRow 178: Empty row, skipped.\nRow 179: Empty row, skipped.\nRow 180: Empty row, skipped.\nRow 181: Empty row, skipped.\nRow 182: Empty row, skipped.\nRow 183: Empty row, skipped.\nRow 184: Empty row, skipped.\nRow 185: Empty row, skipped.\nRow 186: Empty row, skipped.\nRow 187: Empty row, skipped.\nRow 188: Empty row, skipped.\nRow 189: Empty row, skipped.\nRow 190: Empty row, skipped.\nRow 191: Empty row, skipped.\nRow 192: Empty row, skipped.\nRow 193: Empty row, skipped.\nRow 194: Empty row, skipped.\nRow 195: Empty row, skipped.\nRow 196: Empty row, skipped.\nRow 197: Empty row, skipped.\nRow 198: Empty row, skipped.\nRow 199: Empty row, skipped.\nRow 200: Empty row, skipped.\n--- OT Details ---\nRow 4 (2026-04-02): OT request #59\nRow 6 (2026-04-04): OT request #60\nRow 11 (2026-04-09): OT request #61\nRow 19 (2026-04-17): OT request #62\nRow 22 (2026-04-20): OT request #63', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 09:34:26'),
(348, 13, 'login', 'User logged in\nUsername: buhead\nRole: bu_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 09:34:37'),
(349, 15, 'logout', 'User logged out\nUsername: CCS\nRole: agency', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 09:37:47'),
(350, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 09:37:50'),
(351, 1, 'logout', 'User logged out\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 10:11:15'),
(352, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 10:12:06'),
(353, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-13 14:14:06'),
(354, 1, 'logout', 'User logged out\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-14 20:44:39'),
(355, 1, 'login', 'User logged in\nUsername: admin\nRole: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-14 20:47:17'),
(356, 1, 'Leave Filed For Employee', 'Leave ID: 2\nEmployee ID: 57\nType: sick\nStart: 2026-04-14\nEnd: 2026-04-17\nFiled By Role: admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-14 21:26:12'),
(357, 1, 'Tax Settings Saved', 'Tax Name: TAX RATES\nDescription: S-PH\nVAT Rate: 0.12\nWithholding Rate: 0.02\nNotes: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-15 00:42:06'),
(358, 1, 'Tax Settings Saved', 'Tax Name: TAX RATE\nDescription: S-PH\nVAT Rate: 12\nWithholding Rate: 2\nNotes: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-15 00:43:05'),
(359, 1, 'Tax Settings Saved', 'Tax Name: TAX RATES\nDescription: S-PH\nVAT Rate: 0.12\nWithholding Rate: 0.02\nNotes: ', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-15 00:47:26'),
(360, 1, 'create', 'Biometrics Device Created\nDevice ID: 1\nBuilding ID: 4\nDevice Name: Main Entrance\nModel: K40\nIP: 192.168.100.105:4370', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-15 02:08:44');

-- --------------------------------------------------------

--
-- Table structure for table `biometrics_devices`
--

DROP TABLE IF EXISTS `biometrics_devices`;
CREATE TABLE IF NOT EXISTS `biometrics_devices` (
  `id` int(11) NOT NULL,
  `building_id` int(11) NOT NULL,
  `device_name` varchar(120) NOT NULL,
  `device_model` varchar(60) NOT NULL DEFAULT 'K40',
  `ip_address` varchar(60) NOT NULL,
  `port` int(11) NOT NULL DEFAULT 4370,
  `serial_number` varchar(120) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `biometrics_devices`
--

INSERT INTO `biometrics_devices` (`id`, `building_id`, `device_name`, `device_model`, `ip_address`, `port`, `serial_number`, `notes`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 4, 'Main Entrance', 'K40', '192.168.100.105', 4370, NULL, NULL, 1, '2026-04-15 02:08:44', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `buildings`
--

DROP TABLE IF EXISTS `buildings`;
CREATE TABLE IF NOT EXISTS `buildings` (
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

DROP TABLE IF EXISTS `change_dayoff_requests`;
CREATE TABLE IF NOT EXISTS `change_dayoff_requests` (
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

DROP TABLE IF EXISTS `companies`;
CREATE TABLE IF NOT EXISTS `companies` (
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

DROP TABLE IF EXISTS `company_buildings`;
CREATE TABLE IF NOT EXISTS `company_buildings` (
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

DROP TABLE IF EXISTS `employees`;
CREATE TABLE IF NOT EXISTS `employees` (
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
(57, 7, 'EMP-001', 'Lance', 'Cabe', 'DC', 1666.6700000000000, 208.3300000000000, '1', 'active', '2026-04-13 08:48:51', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `employee_biometrics`
--

DROP TABLE IF EXISTS `employee_biometrics`;
CREATE TABLE IF NOT EXISTS `employee_biometrics` (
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
(1, 57, 1, '1', 1, '2026-04-15 02:08:44', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `employee_schedules`
--

DROP TABLE IF EXISTS `employee_schedules`;
CREATE TABLE IF NOT EXISTS `employee_schedules` (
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
(321, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-30', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, '2026-04-13 09:34:26', '2026-04-13 09:34:26');

-- --------------------------------------------------------

--
-- Table structure for table `holidays`
--

DROP TABLE IF EXISTS `holidays`;
CREATE TABLE IF NOT EXISTS `holidays` (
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

DROP TABLE IF EXISTS `leaves`;
CREATE TABLE IF NOT EXISTS `leaves` (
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
-- Table structure for table `manpower_schedule_proposals`
--

DROP TABLE IF EXISTS `manpower_schedule_proposals`;
CREATE TABLE IF NOT EXISTS `manpower_schedule_proposals` (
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
-- Table structure for table `manpower_posting_requests`
--

DROP TABLE IF EXISTS `manpower_posting_requests`;
CREATE TABLE IF NOT EXISTS `manpower_posting_requests` (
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

-- --------------------------------------------------------

--
-- Table structure for table `overtime_requests`
--

DROP TABLE IF EXISTS `overtime_requests`;
CREATE TABLE IF NOT EXISTS `overtime_requests` (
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
(63, -1109808397, 57, 7, '2026-04-20', '17:00:00', '19:00:00', 'Imported from scheduling template', 120, 0, 'pending_bu_head', NULL, NULL, 'Imported from scheduling template', 0, '2026-04-13 09:34:26', '2026-04-13 09:34:26');

-- --------------------------------------------------------

--
-- Table structure for table `payroll_approvals`
--

DROP TABLE IF EXISTS `payroll_approvals`;
CREATE TABLE IF NOT EXISTS `payroll_approvals` (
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

-- --------------------------------------------------------

--
-- Table structure for table `payroll_items`
--

DROP TABLE IF EXISTS `payroll_items`;
CREATE TABLE IF NOT EXISTS `payroll_items` (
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

-- --------------------------------------------------------

--
-- Table structure for table `payroll_multiplier_profiles`
--

DROP TABLE IF EXISTS `payroll_multiplier_profiles`;
CREATE TABLE IF NOT EXISTS `payroll_multiplier_profiles` (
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

DROP TABLE IF EXISTS `payroll_positions`;
CREATE TABLE IF NOT EXISTS `payroll_positions` (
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

DROP TABLE IF EXISTS `payroll_runs`;
CREATE TABLE IF NOT EXISTS `payroll_runs` (
  `id` int(11) NOT NULL,
  `agency_id` int(11) NOT NULL,
  `cutoff_start` date NOT NULL,
  `cutoff_end` date NOT NULL,
  `status` enum('draft','agency_submitted','operator_approved','finance_approved','bu_head_approved','treasury_released') NOT NULL DEFAULT 'draft',
  `locked_at` datetime DEFAULT NULL,
  `locked_by` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reliever_posting_requests`
--

DROP TABLE IF EXISTS `reliever_posting_requests`;
CREATE TABLE IF NOT EXISTS `reliever_posting_requests` (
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
-- Table structure for table `tax_settings`
--

DROP TABLE IF EXISTS `tax_settings`;
CREATE TABLE IF NOT EXISTS `tax_settings` (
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

DROP TABLE IF EXISTS `timesheets`;
CREATE TABLE IF NOT EXISTS `timesheets` (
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

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL,
  `user_code` varchar(20) DEFAULT NULL,
  `name` varchar(160) NOT NULL,
  `username` varchar(80) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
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

INSERT INTO `users` (`id`, `user_code`, `name`, `username`, `password_hash`, `role`, `agency_id`, `building_id`, `is_active`, `deactivated_at`, `created_at`, `updated_at`) VALUES
(1, 'USR-001', 'Admin', 'admin', '$2y$10$Zn5OzyRPcUo/YlajIQtqQOpDhdsuCu3uvk60zUFA5B.sx2sEpljn2', 'admin', NULL, NULL, 1, NULL, '2026-02-15 00:31:47', NULL),
(2, 'USR-002', 'Operator', 'operator', '$2y$10$TbHYLo21WHHVE1QzutHzvuQ9R1gJ1rZ36dWIWzGEbSrywO5xg4bzm', 'operator', NULL, 4, 1, NULL, '2026-02-15 00:31:47', NULL),
(4, 'USR-003', 'Finance', 'finance', '$2y$10$aegePiNAqT/Oj9uNRJZfJelAdD8hL.cmUK48n8ch78x25VJkieS.i', 'finance', NULL, 4, 1, NULL, '2026-02-15 00:31:47', NULL),
(8, 'USR-004', 'glocke', 'GLOCKE', '$2y$10$4oKku2N6BEsh/jV0AFfnx.ipo5kE.7IKke6xN6w6RRq0xlq3JQKZC', 'agency', 2, NULL, 1, NULL, '2026-03-01 13:42:27', NULL),
(13, 'USR-005', 'bu head', 'buhead', '$2y$10$YbnWrG3jtuEq88XLDeT32OmuvnOjeV0kni8xWN6PGuDwbAaJdslJW', 'bu_head', NULL, 4, 1, NULL, '2026-03-25 09:50:19', NULL),
(14, 'USR-006', 'Treasury', 'treasury', '$2y$10$TKLyIp/PCqOicPfL6duB5eFJP/tn3MWrz7wiHgFSyKR3bm9szU2KW', 'treasury', NULL, 4, 1, NULL, '2026-03-29 00:41:42', NULL),
(15, 'USR-007', 'ccs', 'CCS', '$2y$10$aH6MGur5F5x5nwCkiM7nXOFXTOy60FJWtV16jKFHou4muiMPrcLyG', 'agency', 7, NULL, 1, NULL, '2026-04-11 11:59:51', NULL),
(16, 'USR-008', 'grandios', 'grandios', '$2y$10$DdkRi2M/VzdGHfyvC8MPEu.wzmI9g.5ptTQ4gZKYH74eaFwyMRFxy', 'agency', 8, NULL, 1, NULL, '2026-04-13 01:15:47', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_buildings`
--

DROP TABLE IF EXISTS `user_buildings`;
CREATE TABLE IF NOT EXISTS `user_buildings` (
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
(13, 2, 4, '2026-03-28 20:35:09'),
(15, 14, 4, '2026-03-29 00:41:42'),
(21, 13, 4, '2026-04-12 21:04:32');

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
  ADD KEY `fk_aa_bu_head_by` (`bu_head_approved_by`);

--
-- Indexes for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_log` (`device_ip`,`biometrics_uid`,`log_time`),
  ADD KEY `idx_log_time` (`log_time`),
  ADD KEY `idx_attendance_logs_device` (`device_id`),
  ADD KEY `idx_attendance_logs_employee_time` (`employee_id`,`log_time`);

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
-- Indexes for table `manpower_posting_requests`
--
ALTER TABLE `manpower_posting_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_mpr_agency` (`agency_id`),
  ADD KEY `idx_mpr_status` (`status`),
  ADD KEY `idx_mpr_submitted_by` (`submitted_by`),
  ADD KEY `idx_mpr_operator_reviewed_by` (`operator_reviewed_by`),
  ADD KEY `idx_mpr_bu_head_reviewed_by` (`bu_head_reviewed_by`),
  ADD KEY `idx_mpr_approved_employee_id` (`approved_employee_id`);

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `attendance_approvals`
--
ALTER TABLE `attendance_approvals`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=223;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=361;

--
-- AUTO_INCREMENT for table `biometrics_devices`
--
ALTER TABLE `biometrics_devices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT for table `employee_biometrics`
--
ALTER TABLE `employee_biometrics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `employee_schedules`
--
ALTER TABLE `employee_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=322;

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
-- AUTO_INCREMENT for table `manpower_schedule_proposals`
--
ALTER TABLE `manpower_schedule_proposals`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `manpower_posting_requests`
--
ALTER TABLE `manpower_posting_requests`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `overtime_requests`
--
ALTER TABLE `overtime_requests`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=64;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `user_buildings`
--
ALTER TABLE `user_buildings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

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
  ADD CONSTRAINT `fk_aa_bu_head_by` FOREIGN KEY (`bu_head_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_aa_submitted_by` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD CONSTRAINT `fk_attendance_logs_device` FOREIGN KEY (`device_id`) REFERENCES `biometrics_devices` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_attendance_logs_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL;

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
-- Constraints for table `manpower_schedule_proposals`
--
ALTER TABLE `manpower_schedule_proposals`
  ADD CONSTRAINT `fk_msp_agency` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_msp_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_msp_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_msp_reviewed_by` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `manpower_posting_requests`
--
ALTER TABLE `manpower_posting_requests`
  ADD CONSTRAINT `fk_mpr_agency` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_mpr_submitted_by` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_mpr_operator_reviewed_by` FOREIGN KEY (`operator_reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_mpr_bu_head_reviewed_by` FOREIGN KEY (`bu_head_reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_mpr_approved_employee_id` FOREIGN KEY (`approved_employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL;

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
