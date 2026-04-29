-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 28, 2026 at 07:10 PM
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
(7, 'AGY-003', 2, 'CCS', 'SYSTEM', '00000000000', 0.1500, '2026-03-28 19:09:57', '2026-04-22 19:12:49'),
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
(5, 2, 2, '2026-04-20 14:45:29'),
(7, 8, 5, '2026-04-20 14:45:29'),
(8, 9, 5, '2026-04-20 14:45:29'),
(181, 7, 2, '2026-04-22 19:12:49'),
(182, 7, 3, '2026-04-22 19:12:49'),
(183, 7, 4, '2026-04-22 19:12:49');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_approvals`
--

CREATE TABLE `attendance_approvals` (
  `id` bigint(20) NOT NULL,
  `agency_id` int(11) NOT NULL,
  `building_id` int(11) NOT NULL DEFAULT 0,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `status` enum('draft','agency_submitted','bu_head_approved') NOT NULL DEFAULT 'draft',
  `generated_by` int(11) DEFAULT NULL,
  `generated_at` datetime DEFAULT NULL,
  `submitted_by` int(11) DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `operation_approved_by` int(11) DEFAULT NULL,
  `operation_approved_at` datetime DEFAULT NULL,
  `bu_head_approved_by` int(11) DEFAULT NULL,
  `bu_head_approved_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_approvals`
--

INSERT INTO `attendance_approvals` (`id`, `agency_id`, `building_id`, `period_start`, `period_end`, `status`, `generated_by`, `generated_at`, `submitted_by`, `submitted_at`, `operation_approved_by`, `operation_approved_at`, `bu_head_approved_by`, `bu_head_approved_at`, `created_at`, `updated_at`) VALUES
(1, 7, 2, '2026-04-01', '2026-04-30', 'bu_head_approved', 15, '2026-04-29 01:09:28', 15, '2026-04-29 01:09:35', 2, '2026-04-29 01:09:48', 13, '2026-04-29 01:09:58', '2026-04-29 01:09:28', '2026-04-29 01:09:58');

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
(543, 15, 'Employee Scheduling Imported', 'Files: timekeeping_schedule_template1.xlsx, timekeeping_schedule_template.xlsx\nCreated: 60\nUpdated: 0\nSkipped: 0\nImported OT Rows Synced: 29\nAgency Filter: 7\nFrom Date: 2026-04-01\nTo Date: 2026-04-30\n--- Skipped Rows Detail ---\nRow 2: Sub-header row (duty labels), skipped.\nRow 33: Empty row, skipped.\nRow 34: Empty row, skipped.\nRow 35: Empty row, skipped.\nRow 36: Empty row, skipped.\nRow 37: Empty row, skipped.\nRow 38: Empty row, skipped.\nRow 39: Empty row, skipped.\nRow 40: Empty row, skipped.\nRow 41: Empty row, skipped.\nRow 42: Empty row, skipped.\nRow 43: Empty row, skipped.\nRow 44: Empty row, skipped.\nRow 45: Empty row, skipped.\nRow 46: Empty row, skipped.\nRow 47: Empty row, skipped.\nRow 48: Empty row, skipped.\nRow 49: Empty row, skipped.\nRow 50: Empty row, skipped.\nRow 51: Empty row, skipped.\nRow 52: Empty row, skipped.\nRow 53: Empty row, skipped.\nRow 54: Empty row, skipped.\nRow 55: Empty row, skipped.\nRow 56: Empty row, skipped.\nRow 57: Empty row, skipped.\nRow 58: Empty row, skipped.\nRow 59: Empty row, skipped.\nRow 60: Empty row, skipped.\nRow 61: Empty row, skipped.\nRow 62: Empty row, skipped.\nRow 63: Empty row, skipped.\nRow 64: Empty row, skipped.\nRow 65: Empty row, skipped.\nRow 66: Empty row, skipped.\nRow 67: Empty row, skipped.\nRow 68: Empty row, skipped.\nRow 69: Empty row, skipped.\nRow 70: Empty row, skipped.\nRow 71: Empty row, skipped.\nRow 72: Empty row, skipped.\nRow 73: Empty row, skipped.\nRow 74: Empty row, skipped.\nRow 75: Empty row, skipped.\nRow 76: Empty row, skipped.\nRow 77: Empty row, skipped.\nRow 78: Empty row, skipped.\nRow 79: Empty row, skipped.\nRow 80: Empty row, skipped.\nRow 81: Empty row, skipped.\nRow 82: Empty row, skipped.\nRow 83: Empty row, skipped.\nRow 84: Empty row, skipped.\nRow 85: Empty row, skipped.\nRow 86: Empty row, skipped.\nRow 87: Empty row, skipped.\nRow 88: Empty row, skipped.\nRow 89: Empty row, skipped.\nRow 90: Empty row, skipped.\nRow 91: Empty row, skipped.\nRow 92: Empty row, skipped.\nRow 93: Empty row, skipped.\nRow 94: Empty row, skipped.\nRow 95: Empty row, skipped.\nRow 96: Empty row, skipped.\nRow 97: Empty row, skipped.\nRow 98: Empty row, skipped.\nRow 99: Empty row, skipped.\nRow 100: Empty row, skipped.\nRow 101: Empty row, skipped.\nRow 102: Empty row, skipped.\nRow 103: Empty row, skipped.\nRow 104: Empty row, skipped.\nRow 105: Empty row, skipped.\nRow 106: Empty row, skipped.\nRow 107: Empty row, skipped.\nRow 108: Empty row, skipped.\nRow 109: Empty row, skipped.\nRow 110: Empty row, skipped.\nRow 111: Empty row, skipped.\nRow 112: Empty row, skipped.\nRow 113: Empty row, skipped.\nRow 114: Empty row, skipped.\nRow 115: Empty row, skipped.\nRow 116: Empty row, skipped.\nRow 117: Empty row, skipped.\nRow 118: Empty row, skipped.\nRow 119: Empty row, skipped.\nRow 120: Empty row, skipped.\nRow 121: Empty row, skipped.\nRow 122: Empty row, skipped.\nRow 123: Empty row, skipped.\nRow 124: Empty row, skipped.\nRow 125: Empty row, skipped.\nRow 126: Empty row, skipped.\nRow 127: Empty row, skipped.\nRow 128: Empty row, skipped.\nRow 129: Empty row, skipped.\nRow 130: Empty row, skipped.\nRow 131: Empty row, skipped.\nRow 132: Empty row, skipped.\nRow 133: Empty row, skipped.\nRow 134: Empty row, skipped.\nRow 135: Empty row, skipped.\nRow 136: Empty row, skipped.\nRow 137: Empty row, skipped.\nRow 138: Empty row, skipped.\nRow 139: Empty row, skipped.\nRow 140: Empty row, skipped.\nRow 141: Empty row, skipped.\nRow 142: Empty row, skipped.\nRow 143: Empty row, skipped.\nRow 144: Empty row, skipped.\nRow 145: Empty row, skipped.\nRow 146: Empty row, skipped.\nRow 147: Empty row, skipped.\nRow 148: Empty row, skipped.\nRow 149: Empty row, skipped.\nRow 150: Empty row, skipped.\nRow 151: Empty row, skipped.\nRow 152: Empty row, skipped.\nRow 153: Empty row, skipped.\nRow 154: Empty row, skipped.\nRow 155: Empty row, skipped.\nRow 156: Empty row, skipped.\nRow 157: Empty row, skipped.\nRow 158: Empty row, skipped.\nRow 159: Empty row, skipped.\nRow 160: Empty row, skipped.\nRow 161: Empty row, skipped.\nRow 162: Empty row, skipped.\nRow 163: Empty row, skipped.\nRow 164: Empty row, skipped.\nRow 165: Empty row, skipped.\nRow 166: Empty row, skipped.\nRow 167: Empty row, skipped.\nRow 168: Empty row, skipped.\nRow 169: Empty row, skipped.\nRow 170: Empty row, skipped.\nRow 171: Empty row, skipped.\nRow 172: Empty row, skipped.\nRow 173: Empty row, skipped.\nRow 174: Empty row, skipped.\nRow 175: Empty row, skipped.\nRow 176: Empty row, skipped.\nRow 177: Empty row, skipped.\nRow 178: Empty row, skipped.\nRow 179: Empty row, skipped.\nRow 180: Empty row, skipped.\nRow 181: Empty row, skipped.\nRow 182: Empty row, skipped.\nRow 183: Empty row, skipped.\nRow 184: Empty row, skipped.\nRow 185: Empty row, skipped.\nRow 186: Empty row, skipped.\nRow 187: Empty row, skipped.\nRow 188: Empty row, skipped.\nRow 189: Empty row, skipped.\nRow 190: Empty row, skipped.\nRow 191: Empty row, skipped.\nRow 192: Empty row, skipped.\nRow 193: Empty row, skipped.\nRow 194: Empty row, skipped.\nRow 195: Empty row, skipped.\nRow 196: Empty row, skipped.\nRow 197: Empty row, skipped.\nRow 198: Empty row, skipped.\nRow 199: Empty row, skipped.\nRow 200: Empty row, skipped.\nRow 2: Sub-header row (duty labels), skipped.\nRow 33: Empty row, skipped.\nRow 34: Empty row, skipped.\nRow 35: Empty row, skipped.\nRow 36: Empty row, skipped.\nRow 37: Empty row, skipped.\nRow 38: Empty row, skipped.\nRow 39: Empty row, skipped.\nRow 40: Empty row, skipped.\nRow 41: Empty row, skipped.\nRow 42: Empty row, skipped.\nRow 43: Empty row, skipped.\nRow 44: Empty row, skipped.\nRow 45: Empty row, skipped.\nRow 46: Empty row, skipped.\nRow 47: Empty row, skipped.\nRow 48: Empty row, skipped.\nRow 49: Empty row, skipped.\nRow 50: Empty row, skipped.\nRow 51: Empty row, skipped.\nRow 52: Empty row, skipped.\nRow 53: Empty row, skipped.\nRow 54: Empty row, skipped.\nRow 55: Empty row, skipped.\nRow 56: Empty row, skipped.\nRow 57: Empty row, skipped.\nRow 58: Empty row, skipped.\nRow 59: Empty row, skipped.\nRow 60: Empty row, skipped.\nRow 61: Empty row, skipped.\nRow 62: Empty row, skipped.\nRow 63: Empty row, skipped.\nRow 64: Empty row, skipped.\nRow 65: Empty row, skipped.\nRow 66: Empty row, skipped.\nRow 67: Empty row, skipped.\nRow 68: Empty row, skipped.\nRow 69: Empty row, skipped.\nRow 70: Empty row, skipped.\nRow 71: Empty row, skipped.\nRow 72: Empty row, skipped.\nRow 73: Empty row, skipped.\nRow 74: Empty row, skipped.\nRow 75: Empty row, skipped.\nRow 76: Empty row, skipped.\nRow 77: Empty row, skipped.\nRow 78: Empty row, skipped.\nRow 79: Empty row, skipped.\nRow 80: Empty row, skipped.\nRow 81: Empty row, skipped.\nRow 82: Empty row, skipped.\nRow 83: Empty row, skipped.\nRow 84: Empty row, skipped.\nRow 85: Empty row, skipped.\nRow 86: Empty row, skipped.\nRow 87: Empty row, skipped.\nRow 88: Empty row, skipped.\nRow 89: Empty row, skipped.\nRow 90: Empty row, skipped.\nRow 91: Empty row, skipped.\nRow 92: Empty row, skipped.\nRow 93: Empty row, skipped.\nRow 94: Empty row, skipped.\nRow 95: Empty row, skipped.\nRow 96: Empty row, skipped.\nRow 97: Empty row, skipped.\nRow 98: Empty row, skipped.\nRow 99: Empty row, skipped.\nRow 100: Empty row, skipped.\nRow 101: Empty row, skipped.\nRow 102: Empty row, skipped.\nRow 103: Empty row, skipped.\nRow 104: Empty row, skipped.\nRow 105: Empty row, skipped.\nRow 106: Empty row, skipped.\nRow 107: Empty row, skipped.\nRow 108: Empty row, skipped.\nRow 109: Empty row, skipped.\nRow 110: Empty row, skipped.\nRow 111: Empty row, skipped.\nRow 112: Empty row, skipped.\nRow 113: Empty row, skipped.\nRow 114: Empty row, skipped.\nRow 115: Empty row, skipped.\nRow 116: Empty row, skipped.\nRow 117: Empty row, skipped.\nRow 118: Empty row, skipped.\nRow 119: Empty row, skipped.\nRow 120: Empty row, skipped.\nRow 121: Empty row, skipped.\nRow 122: Empty row, skipped.\nRow 123: Empty row, skipped.\nRow 124: Empty row, skipped.\nRow 125: Empty row, skipped.\nRow 126: Empty row, skipped.\nRow 127: Empty row, skipped.\nRow 128: Empty row, skipped.\nRow 129: Empty row, skipped.\nRow 130: Empty row, skipped.\nRow 131: Empty row, skipped.\nRow 132: Empty row, skipped.\nRow 133: Empty row, skipped.\nRow 134: Empty row, skipped.\nRow 135: Empty row, skipped.\nRow 136: Empty row, skipped.\nRow 137: Empty row, skipped.\nRow 138: Empty row, skipped.\nRow 139: Empty row, skipped.\nRow 140: Empty row, skipped.\nRow 141: Empty row, skipped.\nRow 142: Empty row, skipped.\nRow 143: Empty row, skipped.\nRow 144: Empty row, skipped.\nRow 145: Empty row, skipped.\nRow 146: Empty row, skipped.\nRow 147: Empty row, skipped.\nRow 148: Empty row, skipped.\nRow 149: Empty row, skipped.\nRow 150: Empty row, skipped.\nRow 151: Empty row, skipped.\nRow 152: Empty row, skipped.\nRow 153: Empty row, skipped.\nRow 154: Empty row, skipped.\nRow 155: Empty row, skipped.\nRow 156: Empty row, skipped.\nRow 157: Empty row, skipped.\nRow 158: Empty row, skipped.\nRow 159: Empty row, skipped.\nRow 160: Empty row, skipped.\nRow 161: Empty row, skipped.\nRow 162: Empty row, skipped.\nRow 163: Empty row, skipped.\nRow 164: Empty row, skipped.\nRow 165: Empty row, skipped.\nRow 166: Empty row, skipped.\nRow 167: Empty row, skipped.\nRow 168: Empty row, skipped.\nRow 169: Empty row, skipped.\nRow 170: Empty row, skipped.\nRow 171: Empty row, skipped.\nRow 172: Empty row, skipped.\nRow 173: Empty row, skipped.\nRow 174: Empty row, skipped.\nRow 175: Empty row, skipped.\nRow 176: Empty row, skipped.\nRow 177: Empty row, skipped.\nRow 178: Empty row, skipped.\nRow 179: Empty row, skipped.\nRow 180: Empty row, skipped.\nRow 181: Empty row, skipped.\nRow 182: Empty row, skipped.\nRow 183: Empty row, skipped.\nRow 184: Empty row, skipped.\nRow 185: Empty row, skipped.\nRow 186: Empty row, skipped.\nRow 187: Empty row, skipped.\nRow 188: Empty row, skipped.\nRow 189: Empty row, skipped.\nRow 190: Empty row, skipped.\nRow 191: Empty row, skipped.\nRow 192: Empty row, skipped.\nRow 193: Empty row, skipped.\nRow 194: Empty row, skipped.\nRow 195: Empty row, skipped.\nRow 196: Empty row, skipped.\nRow 197: Empty row, skipped.\nRow 198: Empty row, skipped.\nRow 199: Empty row, skipped.\nRow 200: Empty row, skipped.\n--- Warnings ---\nRow 3: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 4: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 5: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 6: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 7: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 8: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 9: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 10: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 11: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 12: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 13: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 14: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 15: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 16: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 17: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 18: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 19: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 20: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 21: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 22: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 23: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 24: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 25: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 26: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 27: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 28: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 29: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 30: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 31: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 32: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 3: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 5: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 6: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 7: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 8: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 9: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 10: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 11: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 12: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 13: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 14: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 15: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 16: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 17: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 18: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 19: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 20: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 21: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 22: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 23: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 24: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 25: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 26: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 27: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 28: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 29: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 30: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 31: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 32: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\n--- OT Details ---\nRow 4 (2026-04-02): OT request #234\nRow 11 (2026-04-09): OT request #235\nRow 17 (2026-04-15): OT request #236\nRow 22 (2026-04-20): OT request #237\nRow 3 (2026-04-01): OT request #238\nRow 4 (2026-04-02): OT request #239\nRow 5 (2026-04-03): OT request #240\nRow 6 (2026-04-04): OT request #241\nRow 7 (2026-04-05): OT request #242\nRow 9 (2026-04-07): OT request #243\nRow 10 (2026-04-08): OT request #244\nRow 11 (2026-04-09): OT request #245\nRow 12 (2026-04-10): OT request #246\nRow 13 (2026-04-11): OT request #247\nRow 15 (2026-04-13): OT request #248\nRow 16 (2026-04-14): OT request #249\nRow 17 (2026-04-15): OT request #250\nRow 18 (2026-04-16): OT request #251\nRow 19 (2026-04-17): OT request #252\nRow 21 (2026-04-19): OT request #253\nRow 22 (2026-04-20): OT request #254\nRow 23 (2026-04-21): OT request #255\nRow 24 (2026-04-22): OT request #256\nRow 25 (2026-04-23): OT request #257\nRow 27 (2026-04-25): OT request #258\nRow 28 (2026-04-26): OT request #259\nRow 29 (2026-04-27): OT request #260\nRow 30 (2026-04-28): OT request #261\nRow 31 (2026-04-29): OT request #262\nApproval Periods Reset: 0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-28 23:55:16'),
(544, 15, 'Attendance Submitted by Agency', 'Agency ID: 7\nRange: 2026-04-01 to 2026-04-30\nTimesheets: 0\nSchedule Rows: 60', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-28 23:55:21'),
(545, 2, 'Attendance Realtime Enrollment Push Failed', 'Scope: All active devices\nBuilding ID: 4\nSource Device ID: 1\nError: PHP sockets extension is not enabled.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-28 23:55:28'),
(546, 2, 'Schedule Period Approved by BU Operation', 'Agency ID: 7\nRange: 2026-04-01 to 2026-04-30\nRemarks: sample approval by bu operation', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-28 23:55:39'),
(547, 13, 'login', 'User logged in\nUsername: buhead\nRole: bu_head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-28 23:55:52'),
(548, 13, 'Schedule Period Final Approved by BU Head', 'Agency ID: 7\nRange: 2026-04-01 to 2026-04-30\nImported OT Auto-Approved: 29\nRemarks: sample approval by bu head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-28 23:56:10'),
(549, 15, 'Employee Scheduling Imported', 'Files: timekeeping_schedule_template1.xlsx, timekeeping_schedule_template.xlsx\nCreated: 60\nUpdated: 0\nSkipped: 0\nImported OT Rows Synced: 29\nAgency Filter: 7\nFrom Date: 2026-04-01\nTo Date: 2026-04-30\n--- Skipped Rows Detail ---\nRow 2: Sub-header row (duty labels), skipped.\nRow 33: Empty row, skipped.\nRow 34: Empty row, skipped.\nRow 35: Empty row, skipped.\nRow 36: Empty row, skipped.\nRow 37: Empty row, skipped.\nRow 38: Empty row, skipped.\nRow 39: Empty row, skipped.\nRow 40: Empty row, skipped.\nRow 41: Empty row, skipped.\nRow 42: Empty row, skipped.\nRow 43: Empty row, skipped.\nRow 44: Empty row, skipped.\nRow 45: Empty row, skipped.\nRow 46: Empty row, skipped.\nRow 47: Empty row, skipped.\nRow 48: Empty row, skipped.\nRow 49: Empty row, skipped.\nRow 50: Empty row, skipped.\nRow 51: Empty row, skipped.\nRow 52: Empty row, skipped.\nRow 53: Empty row, skipped.\nRow 54: Empty row, skipped.\nRow 55: Empty row, skipped.\nRow 56: Empty row, skipped.\nRow 57: Empty row, skipped.\nRow 58: Empty row, skipped.\nRow 59: Empty row, skipped.\nRow 60: Empty row, skipped.\nRow 61: Empty row, skipped.\nRow 62: Empty row, skipped.\nRow 63: Empty row, skipped.\nRow 64: Empty row, skipped.\nRow 65: Empty row, skipped.\nRow 66: Empty row, skipped.\nRow 67: Empty row, skipped.\nRow 68: Empty row, skipped.\nRow 69: Empty row, skipped.\nRow 70: Empty row, skipped.\nRow 71: Empty row, skipped.\nRow 72: Empty row, skipped.\nRow 73: Empty row, skipped.\nRow 74: Empty row, skipped.\nRow 75: Empty row, skipped.\nRow 76: Empty row, skipped.\nRow 77: Empty row, skipped.\nRow 78: Empty row, skipped.\nRow 79: Empty row, skipped.\nRow 80: Empty row, skipped.\nRow 81: Empty row, skipped.\nRow 82: Empty row, skipped.\nRow 83: Empty row, skipped.\nRow 84: Empty row, skipped.\nRow 85: Empty row, skipped.\nRow 86: Empty row, skipped.\nRow 87: Empty row, skipped.\nRow 88: Empty row, skipped.\nRow 89: Empty row, skipped.\nRow 90: Empty row, skipped.\nRow 91: Empty row, skipped.\nRow 92: Empty row, skipped.\nRow 93: Empty row, skipped.\nRow 94: Empty row, skipped.\nRow 95: Empty row, skipped.\nRow 96: Empty row, skipped.\nRow 97: Empty row, skipped.\nRow 98: Empty row, skipped.\nRow 99: Empty row, skipped.\nRow 100: Empty row, skipped.\nRow 101: Empty row, skipped.\nRow 102: Empty row, skipped.\nRow 103: Empty row, skipped.\nRow 104: Empty row, skipped.\nRow 105: Empty row, skipped.\nRow 106: Empty row, skipped.\nRow 107: Empty row, skipped.\nRow 108: Empty row, skipped.\nRow 109: Empty row, skipped.\nRow 110: Empty row, skipped.\nRow 111: Empty row, skipped.\nRow 112: Empty row, skipped.\nRow 113: Empty row, skipped.\nRow 114: Empty row, skipped.\nRow 115: Empty row, skipped.\nRow 116: Empty row, skipped.\nRow 117: Empty row, skipped.\nRow 118: Empty row, skipped.\nRow 119: Empty row, skipped.\nRow 120: Empty row, skipped.\nRow 121: Empty row, skipped.\nRow 122: Empty row, skipped.\nRow 123: Empty row, skipped.\nRow 124: Empty row, skipped.\nRow 125: Empty row, skipped.\nRow 126: Empty row, skipped.\nRow 127: Empty row, skipped.\nRow 128: Empty row, skipped.\nRow 129: Empty row, skipped.\nRow 130: Empty row, skipped.\nRow 131: Empty row, skipped.\nRow 132: Empty row, skipped.\nRow 133: Empty row, skipped.\nRow 134: Empty row, skipped.\nRow 135: Empty row, skipped.\nRow 136: Empty row, skipped.\nRow 137: Empty row, skipped.\nRow 138: Empty row, skipped.\nRow 139: Empty row, skipped.\nRow 140: Empty row, skipped.\nRow 141: Empty row, skipped.\nRow 142: Empty row, skipped.\nRow 143: Empty row, skipped.\nRow 144: Empty row, skipped.\nRow 145: Empty row, skipped.\nRow 146: Empty row, skipped.\nRow 147: Empty row, skipped.\nRow 148: Empty row, skipped.\nRow 149: Empty row, skipped.\nRow 150: Empty row, skipped.\nRow 151: Empty row, skipped.\nRow 152: Empty row, skipped.\nRow 153: Empty row, skipped.\nRow 154: Empty row, skipped.\nRow 155: Empty row, skipped.\nRow 156: Empty row, skipped.\nRow 157: Empty row, skipped.\nRow 158: Empty row, skipped.\nRow 159: Empty row, skipped.\nRow 160: Empty row, skipped.\nRow 161: Empty row, skipped.\nRow 162: Empty row, skipped.\nRow 163: Empty row, skipped.\nRow 164: Empty row, skipped.\nRow 165: Empty row, skipped.\nRow 166: Empty row, skipped.\nRow 167: Empty row, skipped.\nRow 168: Empty row, skipped.\nRow 169: Empty row, skipped.\nRow 170: Empty row, skipped.\nRow 171: Empty row, skipped.\nRow 172: Empty row, skipped.\nRow 173: Empty row, skipped.\nRow 174: Empty row, skipped.\nRow 175: Empty row, skipped.\nRow 176: Empty row, skipped.\nRow 177: Empty row, skipped.\nRow 178: Empty row, skipped.\nRow 179: Empty row, skipped.\nRow 180: Empty row, skipped.\nRow 181: Empty row, skipped.\nRow 182: Empty row, skipped.\nRow 183: Empty row, skipped.\nRow 184: Empty row, skipped.\nRow 185: Empty row, skipped.\nRow 186: Empty row, skipped.\nRow 187: Empty row, skipped.\nRow 188: Empty row, skipped.\nRow 189: Empty row, skipped.\nRow 190: Empty row, skipped.\nRow 191: Empty row, skipped.\nRow 192: Empty row, skipped.\nRow 193: Empty row, skipped.\nRow 194: Empty row, skipped.\nRow 195: Empty row, skipped.\nRow 196: Empty row, skipped.\nRow 197: Empty row, skipped.\nRow 198: Empty row, skipped.\nRow 199: Empty row, skipped.\nRow 200: Empty row, skipped.\nRow 2: Sub-header row (duty labels), skipped.\nRow 33: Empty row, skipped.\nRow 34: Empty row, skipped.\nRow 35: Empty row, skipped.\nRow 36: Empty row, skipped.\nRow 37: Empty row, skipped.\nRow 38: Empty row, skipped.\nRow 39: Empty row, skipped.\nRow 40: Empty row, skipped.\nRow 41: Empty row, skipped.\nRow 42: Empty row, skipped.\nRow 43: Empty row, skipped.\nRow 44: Empty row, skipped.\nRow 45: Empty row, skipped.\nRow 46: Empty row, skipped.\nRow 47: Empty row, skipped.\nRow 48: Empty row, skipped.\nRow 49: Empty row, skipped.\nRow 50: Empty row, skipped.\nRow 51: Empty row, skipped.\nRow 52: Empty row, skipped.\nRow 53: Empty row, skipped.\nRow 54: Empty row, skipped.\nRow 55: Empty row, skipped.\nRow 56: Empty row, skipped.\nRow 57: Empty row, skipped.\nRow 58: Empty row, skipped.\nRow 59: Empty row, skipped.\nRow 60: Empty row, skipped.\nRow 61: Empty row, skipped.\nRow 62: Empty row, skipped.\nRow 63: Empty row, skipped.\nRow 64: Empty row, skipped.\nRow 65: Empty row, skipped.\nRow 66: Empty row, skipped.\nRow 67: Empty row, skipped.\nRow 68: Empty row, skipped.\nRow 69: Empty row, skipped.\nRow 70: Empty row, skipped.\nRow 71: Empty row, skipped.\nRow 72: Empty row, skipped.\nRow 73: Empty row, skipped.\nRow 74: Empty row, skipped.\nRow 75: Empty row, skipped.\nRow 76: Empty row, skipped.\nRow 77: Empty row, skipped.\nRow 78: Empty row, skipped.\nRow 79: Empty row, skipped.\nRow 80: Empty row, skipped.\nRow 81: Empty row, skipped.\nRow 82: Empty row, skipped.\nRow 83: Empty row, skipped.\nRow 84: Empty row, skipped.\nRow 85: Empty row, skipped.\nRow 86: Empty row, skipped.\nRow 87: Empty row, skipped.\nRow 88: Empty row, skipped.\nRow 89: Empty row, skipped.\nRow 90: Empty row, skipped.\nRow 91: Empty row, skipped.\nRow 92: Empty row, skipped.\nRow 93: Empty row, skipped.\nRow 94: Empty row, skipped.\nRow 95: Empty row, skipped.\nRow 96: Empty row, skipped.\nRow 97: Empty row, skipped.\nRow 98: Empty row, skipped.\nRow 99: Empty row, skipped.\nRow 100: Empty row, skipped.\nRow 101: Empty row, skipped.\nRow 102: Empty row, skipped.\nRow 103: Empty row, skipped.\nRow 104: Empty row, skipped.\nRow 105: Empty row, skipped.\nRow 106: Empty row, skipped.\nRow 107: Empty row, skipped.\nRow 108: Empty row, skipped.\nRow 109: Empty row, skipped.\nRow 110: Empty row, skipped.\nRow 111: Empty row, skipped.\nRow 112: Empty row, skipped.\nRow 113: Empty row, skipped.\nRow 114: Empty row, skipped.\nRow 115: Empty row, skipped.\nRow 116: Empty row, skipped.\nRow 117: Empty row, skipped.\nRow 118: Empty row, skipped.\nRow 119: Empty row, skipped.\nRow 120: Empty row, skipped.\nRow 121: Empty row, skipped.\nRow 122: Empty row, skipped.\nRow 123: Empty row, skipped.\nRow 124: Empty row, skipped.\nRow 125: Empty row, skipped.\nRow 126: Empty row, skipped.\nRow 127: Empty row, skipped.\nRow 128: Empty row, skipped.\nRow 129: Empty row, skipped.\nRow 130: Empty row, skipped.\nRow 131: Empty row, skipped.\nRow 132: Empty row, skipped.\nRow 133: Empty row, skipped.\nRow 134: Empty row, skipped.\nRow 135: Empty row, skipped.\nRow 136: Empty row, skipped.\nRow 137: Empty row, skipped.\nRow 138: Empty row, skipped.\nRow 139: Empty row, skipped.\nRow 140: Empty row, skipped.\nRow 141: Empty row, skipped.\nRow 142: Empty row, skipped.\nRow 143: Empty row, skipped.\nRow 144: Empty row, skipped.\nRow 145: Empty row, skipped.\nRow 146: Empty row, skipped.\nRow 147: Empty row, skipped.\nRow 148: Empty row, skipped.\nRow 149: Empty row, skipped.\nRow 150: Empty row, skipped.\nRow 151: Empty row, skipped.\nRow 152: Empty row, skipped.\nRow 153: Empty row, skipped.\nRow 154: Empty row, skipped.\nRow 155: Empty row, skipped.\nRow 156: Empty row, skipped.\nRow 157: Empty row, skipped.\nRow 158: Empty row, skipped.\nRow 159: Empty row, skipped.\nRow 160: Empty row, skipped.\nRow 161: Empty row, skipped.\nRow 162: Empty row, skipped.\nRow 163: Empty row, skipped.\nRow 164: Empty row, skipped.\nRow 165: Empty row, skipped.\nRow 166: Empty row, skipped.\nRow 167: Empty row, skipped.\nRow 168: Empty row, skipped.\nRow 169: Empty row, skipped.\nRow 170: Empty row, skipped.\nRow 171: Empty row, skipped.\nRow 172: Empty row, skipped.\nRow 173: Empty row, skipped.\nRow 174: Empty row, skipped.\nRow 175: Empty row, skipped.\nRow 176: Empty row, skipped.\nRow 177: Empty row, skipped.\nRow 178: Empty row, skipped.\nRow 179: Empty row, skipped.\nRow 180: Empty row, skipped.\nRow 181: Empty row, skipped.\nRow 182: Empty row, skipped.\nRow 183: Empty row, skipped.\nRow 184: Empty row, skipped.\nRow 185: Empty row, skipped.\nRow 186: Empty row, skipped.\nRow 187: Empty row, skipped.\nRow 188: Empty row, skipped.\nRow 189: Empty row, skipped.\nRow 190: Empty row, skipped.\nRow 191: Empty row, skipped.\nRow 192: Empty row, skipped.\nRow 193: Empty row, skipped.\nRow 194: Empty row, skipped.\nRow 195: Empty row, skipped.\nRow 196: Empty row, skipped.\nRow 197: Empty row, skipped.\nRow 198: Empty row, skipped.\nRow 199: Empty row, skipped.\nRow 200: Empty row, skipped.\n--- Warnings ---\nRow 3: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 4: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 5: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 6: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 7: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 8: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 9: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 10: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 11: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 12: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 13: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 14: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 15: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 16: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 17: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 18: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 19: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 20: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 21: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 22: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 23: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 24: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 25: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 26: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 27: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 28: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 29: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 30: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 31: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 32: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 3: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 5: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 6: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 7: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 8: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 9: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 10: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 11: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 12: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 13: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 14: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 15: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 16: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 17: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 18: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 19: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 20: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 21: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 22: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 23: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 24: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 25: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 26: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 27: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 28: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 29: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 30: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 31: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\nRow 32: Imported schedule building \'Head Office\' differs from employee home building \'Nepo Mart JCS\'.\n--- OT Details ---\nRow 4 (2026-04-02): OT request #1\nRow 11 (2026-04-09): OT request #2\nRow 17 (2026-04-15): OT request #3\nRow 22 (2026-04-20): OT request #4\nRow 3 (2026-04-01): OT request #5\nRow 4 (2026-04-02): OT request #6\nRow 5 (2026-04-03): OT request #7\nRow 6 (2026-04-04): OT request #8\nRow 7 (2026-04-05): OT request #9\nRow 9 (2026-04-07): OT request #10\nRow 10 (2026-04-08): OT request #11\nRow 11 (2026-04-09): OT request #12\nRow 12 (2026-04-10): OT request #13\nRow 13 (2026-04-11): OT request #14\nRow 15 (2026-04-13): OT request #15\nRow 16 (2026-04-14): OT request #16\nRow 17 (2026-04-15): OT request #17\nRow 18 (2026-04-16): OT request #18\nRow 19 (2026-04-17): OT request #19\nRow 21 (2026-04-19): OT request #20\nRow 22 (2026-04-20): OT request #21\nRow 23 (2026-04-21): OT request #22\nRow 24 (2026-04-22): OT request #23\nRow 25 (2026-04-23): OT request #24\nRow 27 (2026-04-25): OT request #25\nRow 28 (2026-04-26): OT request #26\nRow 29 (2026-04-27): OT request #27\nRow 30 (2026-04-28): OT request #28\nRow 31 (2026-04-29): OT request #29\nApproval Periods Reset: 0\nApproved Day-Off Swaps Reapplied: 0', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-29 01:09:28'),
(550, 15, 'Attendance Submitted by Agency', 'Agency ID: 7\nRange: 2026-04-01 to 2026-04-30\nTimesheets: 0\nSchedule Rows: 60', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-29 01:09:35'),
(551, 2, 'Attendance Realtime Enrollment Push Failed', 'Scope: All active devices\nBuilding ID: 4\nSource Device ID: 1\nError: PHP sockets extension is not enabled.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-29 01:09:37'),
(552, 2, 'Schedule Period Approved by BU Operation', 'Agency ID: 7\nRange: 2026-04-01 to 2026-04-30\nRemarks: sample approval by bu operation', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-29 01:09:48'),
(553, 13, 'Schedule Period Final Approved by BU Head', 'Agency ID: 7\nRange: 2026-04-01 to 2026-04-30\nImported OT Auto-Approved: 29\nRemarks: sample approval by bu head', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36', '2026-04-29 01:09:58');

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
(1, 4, 'Main Entrance', 'K40', '192.168.100.65', 4370, NULL, NULL, 1, 1, '2026-04-15 02:08:44', '2026-04-18 16:33:26'),
(2, 2, 'Nepo Mart JCS Entrance', 'K40', '192.168.100.66', 4370, NULL, NULL, 1, 1, '2026-04-15 02:08:44', '2026-04-28 22:24:15');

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
  `current_rest_date` date DEFAULT NULL,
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
  `photo_path` varchar(255) DEFAULT NULL,
  `biometrics_uid` varchar(30) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `agency_id`, `employee_no`, `first_name`, `last_name`, `position`, `daily_rate`, `hourly_rate`, `photo_path`, `biometrics_uid`, `status`, `created_at`, `updated_at`) VALUES
(57, 7, 'EMP-001', 'Lance', 'Cabe', 'Team Leader', 1923.0800000000000, 240.3800000000000, NULL, '1', 'active', '2026-04-13 08:48:51', '2026-04-15 22:56:22'),
(58, 7, 'EMP-002', 'John', 'Doe', 'Janitorial', 1346.1500000000000, 168.2700000000000, NULL, '2', 'active', '2026-04-15 21:25:11', '2026-04-15 21:35:54'),
(59, 7, 'EMP-003', 'Anna', 'Smith', 'Janitorial', 1346.1500000000000, 168.2700000000000, NULL, '3', 'active', '2026-04-15 21:51:25', '2026-04-15 22:50:59'),
(74, 7, 'EMP-004', 'Kevin', 'Flores', 'Janitorial', 1346.1538461538000, 168.2692307692300, NULL, '4', 'active', '2026-04-20 16:45:26', NULL);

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
(29, 74, 1, '4', 1, '2026-04-22 19:12:49', '2026-04-22 19:12:49'),
(30, 59, 1, '3', 1, '2026-04-22 19:12:49', '2026-04-22 19:12:49'),
(31, 58, 1, '2', 1, '2026-04-22 19:12:49', '2026-04-22 19:12:49'),
(32, 57, 1, '1', 1, '2026-04-22 19:12:49', '2026-04-22 19:12:49'),
(33, 58, 2, '2', 1, '2026-04-22 19:12:49', '2026-04-22 19:12:49');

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
  `reliever_request_id` int(11) DEFAULT NULL,
  `reliever_name` varchar(255) DEFAULT NULL,
  `reliever_contact` varchar(255) DEFAULT NULL,
  `reliever_approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee_schedules`
--

INSERT INTO `employee_schedules` (`id`, `agency_id`, `building_id`, `pc_from`, `pc_to`, `employee_id`, `work_date`, `first_duty_in`, `first_duty_out`, `second_duty_in`, `second_duty_out`, `overtime_in`, `overtime_out`, `reliever_request_id`, `reliever_name`, `reliever_contact`, `reliever_approved_at`, `created_at`, `updated_at`) VALUES
(1, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-01', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(2, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-02', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(3, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-03', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(4, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-04', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(5, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-05', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(6, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-06', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(7, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-07', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(8, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-08', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(9, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-09', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(10, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-10', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(11, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-11', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(12, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-12', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(13, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-13', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(14, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-14', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(15, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-15', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(16, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-16', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(17, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-17', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(18, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-18', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(19, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-19', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(20, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-20', '08:00:00', '12:00:00', '13:00:00', '17:00:00', '17:00:00', '19:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(21, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-21', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(22, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-22', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(23, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-23', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(24, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-24', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(25, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-25', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(26, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-26', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(27, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-27', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(28, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-28', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(29, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-29', '08:00:00', '12:00:00', '13:00:00', '17:00:00', NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(30, 7, 4, '2026-04-01', '2026-04-30', 57, '2026-04-30', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(31, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-01', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(32, 7, 2, '2026-04-01', '2026-04-30', 58, '2026-04-02', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(33, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-03', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(34, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-04', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(35, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-05', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(36, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-06', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(37, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-07', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(38, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-08', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(39, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-09', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(40, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-10', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(41, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-11', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(42, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-12', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(43, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-13', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(44, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-14', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(45, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-15', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(46, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-16', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(47, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-17', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(48, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-18', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(49, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-19', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(50, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-20', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(51, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-21', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(52, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-22', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(53, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-23', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(54, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-24', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(55, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-25', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(56, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-26', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(57, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-27', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(58, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-28', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(59, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-29', '19:00:00', NULL, NULL, '03:00:00', '03:00:00', '07:00:00', NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(60, 7, 4, '2026-04-01', '2026-04-30', 58, '2026-04-30', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28');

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
  `status` enum('pending_operation','pending_bu_head','approved','rejected') NOT NULL DEFAULT 'pending_operation',
  `submitted_by` int(11) DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `operation_reviewed_by` int(11) DEFAULT NULL,
  `operation_reviewed_at` datetime DEFAULT NULL,
  `bu_head_reviewed_by` int(11) DEFAULT NULL,
  `bu_head_reviewed_at` datetime DEFAULT NULL,
  `approved_employee_id` int(11) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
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
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `actor_user_id` int(11) DEFAULT NULL,
  `type` varchar(80) NOT NULL DEFAULT 'general',
  `title` varchar(255) NOT NULL,
  `message` text DEFAULT NULL,
  `link_url` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `actor_user_id`, `type`, `title`, `message`, `link_url`, `is_read`, `is_archived`, `read_at`, `archived_at`, `created_at`, `updated_at`) VALUES
(1, 1, 15, 'dayoff_requested', 'Change Day-off Submitted', 'Lance Cabe requested a day-off swap from Apr 30, 2026 (Thu) to Apr 28, 2026 (Tue).', '/attendance/dayoff?status=pending&agency_id=7', 0, 0, NULL, NULL, '2026-04-27 15:01:12', '2026-04-27 15:01:12'),
(2, 13, 15, 'dayoff_requested', 'Change Day-off Submitted', 'Lance Cabe requested a day-off swap from Apr 30, 2026 (Thu) to Apr 28, 2026 (Tue).', '/attendance/dayoff?status=pending&agency_id=7', 0, 0, NULL, NULL, '2026-04-27 15:01:12', '2026-04-27 15:01:12'),
(3, 1, 15, 'overtime_requested', 'Overtime Request Submitted', 'Lance Cabe has a new overtime request for 2026-04-29.', '/attendance/overtime?status=pending_bu_head&agency_id=7', 0, 0, NULL, NULL, '2026-04-27 15:02:22', '2026-04-27 15:02:22'),
(4, 13, 15, 'overtime_requested', 'Overtime Request Submitted', 'Lance Cabe has a new overtime request for 2026-04-29.', '/attendance/overtime?status=pending_bu_head&agency_id=7', 0, 0, NULL, NULL, '2026-04-27 15:02:22', '2026-04-27 15:02:22'),
(5, 1, 13, 'overtime_approved', 'Overtime Approved', 'Overtime request #116 for 2026-04-29 was approved and can move into payroll.', '/attendance/overtime?status=approved&agency_id=7', 0, 0, NULL, NULL, '2026-04-27 15:05:41', '2026-04-27 15:05:41'),
(6, 4, 13, 'overtime_approved', 'Overtime Approved', 'Overtime request #116 for 2026-04-29 was approved and can move into payroll.', '/attendance/overtime?status=approved&agency_id=7', 0, 0, NULL, NULL, '2026-04-27 15:05:41', '2026-04-27 15:05:41'),
(7, 15, 13, 'overtime_approved', 'Overtime Approved', 'Overtime request #116 for 2026-04-29 was approved and can move into payroll.', '/attendance/overtime?status=approved&agency_id=7', 0, 0, NULL, NULL, '2026-04-27 15:05:41', '2026-04-27 15:05:41'),
(8, 1, 13, 'dayoff_approved', 'Change Day-off Approved', 'Day-off swap request #2 was approved for Apr 28, 2026 (Tue).', '/attendance/dayoff?status=approved&agency_id=7', 0, 0, NULL, NULL, '2026-04-27 15:06:57', '2026-04-27 15:06:57'),
(9, 15, 13, 'dayoff_approved', 'Change Day-off Approved', 'Day-off swap request #2 was approved for Apr 28, 2026 (Tue).', '/attendance/dayoff?status=approved&agency_id=7', 0, 0, NULL, NULL, '2026-04-27 15:06:57', '2026-04-27 15:06:57'),
(10, 1, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '4 schedule-based overtime requests for 2026-05-02 to 2026-05-20 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-05-02&to=2026-05-20', 0, 0, NULL, NULL, '2026-04-27 15:40:57', '2026-04-27 15:40:57'),
(11, 13, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '4 schedule-based overtime requests for 2026-05-02 to 2026-05-20 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-05-02&to=2026-05-20', 0, 0, NULL, NULL, '2026-04-27 15:40:57', '2026-04-27 15:40:57'),
(12, 1, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '25 schedule-based overtime requests for 2026-04-01 to 2026-04-29 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-04-01&to=2026-04-29', 0, 0, NULL, NULL, '2026-04-27 15:41:04', '2026-04-27 15:41:04'),
(13, 13, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '25 schedule-based overtime requests for 2026-04-01 to 2026-04-29 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-04-01&to=2026-04-29', 0, 0, NULL, NULL, '2026-04-27 15:41:04', '2026-04-27 15:41:04'),
(14, 1, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-04-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-27 15:42:19', '2026-04-27 15:42:19'),
(15, 2, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-04-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-27 15:42:19', '2026-04-27 15:42:19'),
(16, 13, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-04-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-27 15:42:19', '2026-04-27 15:42:19'),
(17, 1, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-27 15:43:32', '2026-04-27 15:43:32'),
(18, 13, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-27 15:43:32', '2026-04-27 15:43:32'),
(19, 15, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-27 15:43:32', '2026-04-27 15:43:32'),
(20, 1, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-27 15:44:05', '2026-04-27 15:44:05'),
(21, 4, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-27 15:44:05', '2026-04-27 15:44:05'),
(22, 15, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-27 15:44:05', '2026-04-27 15:44:05'),
(23, 1, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '4 schedule-based overtime requests for 2026-05-02 to 2026-05-20 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-05-02&to=2026-05-20', 0, 0, NULL, NULL, '2026-04-27 23:31:21', '2026-04-27 23:31:21'),
(24, 13, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '4 schedule-based overtime requests for 2026-05-02 to 2026-05-20 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-05-02&to=2026-05-20', 0, 0, NULL, NULL, '2026-04-27 23:31:21', '2026-04-27 23:31:21'),
(25, 1, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '25 schedule-based overtime requests for 2026-04-01 to 2026-04-29 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-04-01&to=2026-04-29', 0, 0, NULL, NULL, '2026-04-27 23:31:42', '2026-04-27 23:31:42'),
(26, 13, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '25 schedule-based overtime requests for 2026-04-01 to 2026-04-29 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-04-01&to=2026-04-29', 0, 0, NULL, NULL, '2026-04-27 23:31:42', '2026-04-27 23:31:42'),
(27, 1, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '29 schedule-based overtime requests for 2026-04-01 to 2026-05-20 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-04-01&to=2026-05-20', 0, 0, NULL, NULL, '2026-04-27 23:41:22', '2026-04-27 23:41:22'),
(28, 13, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '29 schedule-based overtime requests for 2026-04-01 to 2026-05-20 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-04-01&to=2026-05-20', 0, 0, NULL, NULL, '2026-04-27 23:41:22', '2026-04-27 23:41:22'),
(29, 1, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-05-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-27 23:42:35', '2026-04-27 23:42:35'),
(30, 2, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-05-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-27 23:42:35', '2026-04-27 23:42:35'),
(31, 13, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-05-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-27 23:42:35', '2026-04-27 23:42:35'),
(32, 1, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-27 23:48:39', '2026-04-27 23:48:39'),
(33, 13, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-27 23:48:39', '2026-04-27 23:48:39'),
(34, 15, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-27 23:48:39', '2026-04-27 23:48:39'),
(35, 1, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-27 23:48:52', '2026-04-27 23:48:52'),
(36, 4, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-27 23:48:52', '2026-04-27 23:48:52'),
(37, 15, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-27 23:48:52', '2026-04-27 23:48:52'),
(38, 1, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '29 schedule-based overtime requests for 2026-04-01 to 2026-05-20 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-04-01&to=2026-05-20', 0, 0, NULL, NULL, '2026-04-28 00:23:46', '2026-04-28 00:23:46'),
(39, 13, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '29 schedule-based overtime requests for 2026-04-01 to 2026-05-20 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-04-01&to=2026-05-20', 0, 0, NULL, NULL, '2026-04-28 00:23:46', '2026-04-28 00:23:46'),
(40, 1, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-05-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:23:50', '2026-04-28 00:23:50'),
(41, 2, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-05-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:23:50', '2026-04-28 00:23:50'),
(42, 13, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-05-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:23:50', '2026-04-28 00:23:50'),
(43, 1, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:24:08', '2026-04-28 00:24:08'),
(44, 13, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:24:08', '2026-04-28 00:24:08'),
(45, 15, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:24:08', '2026-04-28 00:24:08'),
(46, 1, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:24:19', '2026-04-28 00:24:19'),
(47, 4, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:24:19', '2026-04-28 00:24:19'),
(48, 15, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:24:19', '2026-04-28 00:24:19'),
(49, 1, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '4 schedule-based overtime requests for 2026-05-02 to 2026-05-20 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-05-02&to=2026-05-20', 0, 0, NULL, NULL, '2026-04-28 00:43:30', '2026-04-28 00:43:30'),
(50, 13, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '4 schedule-based overtime requests for 2026-05-02 to 2026-05-20 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-05-02&to=2026-05-20', 0, 0, NULL, NULL, '2026-04-28 00:43:30', '2026-04-28 00:43:30'),
(51, 1, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '29 schedule-based overtime requests for 2026-04-01 to 2026-05-20 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-04-01&to=2026-05-20', 0, 0, NULL, NULL, '2026-04-28 00:44:24', '2026-04-28 00:44:24'),
(52, 13, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '29 schedule-based overtime requests for 2026-04-01 to 2026-05-20 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-04-01&to=2026-05-20', 0, 0, NULL, NULL, '2026-04-28 00:44:24', '2026-04-28 00:44:24'),
(53, 1, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-05-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:44:40', '2026-04-28 00:44:40'),
(54, 2, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-05-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:44:40', '2026-04-28 00:44:40'),
(55, 13, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-05-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:44:40', '2026-04-28 00:44:40'),
(56, 1, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:44:53', '2026-04-28 00:44:53'),
(57, 13, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:44:53', '2026-04-28 00:44:53'),
(58, 15, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:44:53', '2026-04-28 00:44:53'),
(59, 1, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:45:03', '2026-04-28 00:45:03'),
(60, 4, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:45:03', '2026-04-28 00:45:03'),
(61, 15, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-05-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-05-30', 0, 0, NULL, NULL, '2026-04-28 00:45:03', '2026-04-28 00:45:03'),
(62, 1, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '29 schedule-based overtime requests for 2026-04-01 to 2026-04-29 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-04-01&to=2026-04-29', 0, 0, NULL, NULL, '2026-04-28 19:42:25', '2026-04-28 19:42:25'),
(63, 13, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '29 schedule-based overtime requests for 2026-04-01 to 2026-04-29 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-04-01&to=2026-04-29', 0, 0, NULL, NULL, '2026-04-28 19:42:25', '2026-04-28 19:42:25'),
(64, 1, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-04-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 19:42:31', '2026-04-28 19:42:31'),
(65, 2, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-04-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 19:42:31', '2026-04-28 19:42:31'),
(66, 13, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-04-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 19:42:31', '2026-04-28 19:42:31'),
(67, 1, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 19:43:11', '2026-04-28 19:43:11'),
(68, 13, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 19:43:11', '2026-04-28 19:43:11'),
(69, 15, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 19:43:11', '2026-04-28 19:43:11'),
(70, 1, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 19:43:24', '2026-04-28 19:43:24'),
(71, 4, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 19:43:24', '2026-04-28 19:43:24'),
(72, 15, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 19:43:24', '2026-04-28 19:43:24'),
(73, 1, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '29 schedule-based overtime requests for 2026-04-01 to 2026-04-29 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-04-01&to=2026-04-29', 0, 0, NULL, NULL, '2026-04-28 23:55:16', '2026-04-28 23:55:16'),
(74, 13, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '29 schedule-based overtime requests for 2026-04-01 to 2026-04-29 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-04-01&to=2026-04-29', 0, 0, NULL, NULL, '2026-04-28 23:55:16', '2026-04-28 23:55:16'),
(75, 1, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-04-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 23:55:21', '2026-04-28 23:55:21'),
(76, 2, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-04-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 23:55:21', '2026-04-28 23:55:21'),
(77, 13, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-04-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 23:55:21', '2026-04-28 23:55:21'),
(78, 1, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 23:55:39', '2026-04-28 23:55:39'),
(79, 13, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 23:55:39', '2026-04-28 23:55:39'),
(80, 15, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 23:55:39', '2026-04-28 23:55:39'),
(81, 1, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 23:56:10', '2026-04-28 23:56:10'),
(82, 4, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 23:56:10', '2026-04-28 23:56:10'),
(83, 15, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-28 23:56:10', '2026-04-28 23:56:10'),
(84, 1, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '29 schedule-based overtime requests for 2026-04-01 to 2026-04-29 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-04-01&to=2026-04-29', 0, 0, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(85, 13, 15, 'overtime_schedule_routed', 'Scheduled Overtime Waiting for Review', '29 schedule-based overtime requests for 2026-04-01 to 2026-04-29 are waiting for BU Head review.', '/attendance/overtime?status=pending_bu_head&agency_id=7&from=2026-04-01&to=2026-04-29', 0, 0, NULL, NULL, '2026-04-29 01:09:28', '2026-04-29 01:09:28'),
(86, 1, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-04-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-29 01:09:35', '2026-04-29 01:09:35'),
(87, 2, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-04-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-29 01:09:35', '2026-04-29 01:09:35'),
(88, 13, 15, 'attendance_submitted', 'Attendance Submitted', 'Attendance for agency #7 from 2026-04-01 to 2026-04-30 was submitted for review.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-29 01:09:35', '2026-04-29 01:09:35'),
(89, 1, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-29 01:09:48', '2026-04-29 01:09:48'),
(90, 13, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-29 01:09:48', '2026-04-29 01:09:48'),
(91, 15, 2, 'attendance_operation_approved', 'Schedule Period Approved by BU Operation', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was approved by BU Operation and forwarded to BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-29 01:09:48', '2026-04-29 01:09:48'),
(92, 1, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-29 01:09:58', '2026-04-29 01:09:58'),
(93, 4, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-29 01:09:58', '2026-04-29 01:09:58'),
(94, 15, 13, 'attendance_final_approved', 'Schedule Period Final Approved', 'Agency #7 schedule period 2026-04-01 to 2026-04-30 was fully approved by BU Head.', '/attendance?agency_id=7&from=2026-04-01&to=2026-04-30', 0, 0, NULL, NULL, '2026-04-29 01:09:58', '2026-04-29 01:09:58');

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
(1, -2652788387, 57, 7, '2026-04-02', '17:00:00', '19:00:00', 'Imported from scheduling template', 120, 120, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(2, -164400939, 57, 7, '2026-04-09', '17:00:00', '19:00:00', 'Imported from scheduling template', 120, 120, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(3, -425849409, 57, 7, '2026-04-15', '17:00:00', '19:00:00', 'Imported from scheduling template', 120, 120, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(4, -1109808397, 57, 7, '2026-04-20', '17:00:00', '19:00:00', 'Imported from scheduling template', 120, 120, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(5, -1971558504, 58, 7, '2026-04-01', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(6, -3968518610, 58, 7, '2026-04-02', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(7, -2609772868, 58, 7, '2026-04-03', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(8, -99183847, 58, 7, '2026-04-04', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(9, -1928223857, 58, 7, '2026-04-05', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(10, -2631941469, 58, 7, '2026-04-07', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(11, -207560908, 58, 7, '2026-04-08', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(12, -2069368922, 58, 7, '2026-04-09', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(13, -463444415, 58, 7, '2026-04-10', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(14, -1821944105, 58, 7, '2026-04-11', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(15, -2190919685, 58, 7, '2026-04-13', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(16, -485645734, 58, 7, '2026-04-14', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(17, -1811246384, 58, 7, '2026-04-15', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(18, -4076616842, 58, 7, '2026-04-16', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(19, -2247822364, 58, 7, '2026-04-17', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(20, -1648566555, 58, 7, '2026-04-19', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(21, -817023612, 58, 7, '2026-04-20', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(22, -1203108586, 58, 7, '2026-04-21', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(23, -3736906576, 58, 7, '2026-04-22', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(24, -2847644614, 58, 7, '2026-04-23', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(25, -1087913715, 58, 7, '2026-04-25', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(26, -3654381385, 58, 7, '2026-04-26', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(27, -2933284831, 58, 7, '2026-04-27', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(28, -1047085646, 58, 7, '2026-04-28', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58'),
(29, -1231975128, 58, 7, '2026-04-29', '03:00:00', '07:00:00', 'Imported from scheduling template', 240, 240, 'approved', 13, '2026-04-29 01:09:58', 'Approved with schedule period. sample approval by bu head', 0, '2026-04-29 01:09:28', '2026-04-29 01:09:58');

-- --------------------------------------------------------

--
-- Table structure for table `payroll_approvals`
--

CREATE TABLE `payroll_approvals` (
  `payroll_run_id` int(11) NOT NULL,
  `submitted_by` int(11) DEFAULT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `operation_approved_by` int(11) DEFAULT NULL,
  `operation_approved_at` datetime DEFAULT NULL,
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
  `building_id` int(11) NOT NULL,
  `cutoff_start` date NOT NULL,
  `cutoff_end` date NOT NULL,
  `status` enum('draft','agency_submitted','operation_approved','finance_approved','bu_head_approved','treasury_released') NOT NULL DEFAULT 'draft',
  `locked_at` datetime DEFAULT NULL,
  `locked_by` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `deactivated_at` datetime DEFAULT NULL,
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
  `email` varchar(160) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `role` enum('admin','operation','agency','finance','bu_head','treasury') NOT NULL,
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

INSERT INTO `users` (`id`, `user_code`, `name`, `username`, `email`, `password_hash`, `must_change_password`, `role`, `agency_id`, `building_id`, `is_active`, `deactivated_at`, `created_at`, `updated_at`) VALUES
(1, 'USR-001', 'Admin', 'admin', NULL, '$2y$10$Zn5OzyRPcUo/YlajIQtqQOpDhdsuCu3uvk60zUFA5B.sx2sEpljn2', 0, 'admin', NULL, NULL, 1, NULL, '2026-02-15 00:31:47', NULL),
(2, 'USR-002', 'Operation', 'operation', NULL, '$2y$10$KBsPMcr6ZVQ1ta.mKK/f/uV0JMPxtyszQ3xwabU.AYog0kW.LOnku', 0, 'operation', NULL, 4, 1, NULL, '2026-02-15 00:31:47', NULL),
(4, 'USR-003', 'Finance', 'finance', NULL, '$2y$10$aegePiNAqT/Oj9uNRJZfJelAdD8hL.cmUK48n8ch78x25VJkieS.i', 0, 'finance', NULL, 4, 1, NULL, '2026-02-15 00:31:47', NULL),
(8, 'USR-004', 'glocke', 'GLOCKE', NULL, '$2y$10$4oKku2N6BEsh/jV0AFfnx.ipo5kE.7IKke6xN6w6RRq0xlq3JQKZC', 0, 'agency', 2, NULL, 1, NULL, '2026-03-01 13:42:27', NULL),
(13, 'USR-005', 'bu head', 'buhead', NULL, '$2y$10$YbnWrG3jtuEq88XLDeT32OmuvnOjeV0kni8xWN6PGuDwbAaJdslJW', 0, 'bu_head', NULL, 4, 1, NULL, '2026-03-25 09:50:19', NULL),
(14, 'USR-006', 'Treasury', 'treasury', NULL, '$2y$10$TKLyIp/PCqOicPfL6duB5eFJP/tn3MWrz7wiHgFSyKR3bm9szU2KW', 0, 'treasury', NULL, 4, 1, NULL, '2026-03-29 00:41:42', NULL),
(15, 'USR-007', 'ccs', 'CCS', NULL, '$2y$10$aH6MGur5F5x5nwCkiM7nXOFXTOy60FJWtV16jKFHou4muiMPrcLyG', 0, 'agency', 7, NULL, 1, NULL, '2026-04-11 11:59:51', NULL),
(16, 'USR-008', 'grandiose', 'grandiose', NULL, '$2y$10$uQs2e6XIOyU3wRh3DpgRWO4Ai41y3XRDEsC4YFdmBZAiRguP.PDvO', 1, 'agency', 8, NULL, 1, NULL, '2026-04-13 01:15:47', '2026-04-17 10:40:59'),
(20, 'USR-009', 'buheadj', 'buheadj', NULL, '$2y$10$AdqlGGV3Zx9RvYqKAi41y.OaQ3uWBe5NSc4VPOkA6Xv59fo9xEyCy', 0, 'bu_head', NULL, 9, 1, NULL, '2026-04-17 14:59:59', '2026-04-17 15:00:37');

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
-- Indexes for table `attendance_approvals`
--
ALTER TABLE `attendance_approvals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_attendance_approvals_scope` (`agency_id`,`building_id`,`period_start`,`period_end`),
  ADD KEY `idx_attendance_approvals_building` (`building_id`),
  ADD KEY `idx_attendance_approvals_status` (`status`),
  ADD KEY `idx_attendance_approvals_generated_by` (`generated_by`),
  ADD KEY `idx_attendance_approvals_submitted_by` (`submitted_by`),
  ADD KEY `idx_attendance_approvals_operation_approved_by` (`operation_approved_by`),
  ADD KEY `idx_attendance_approvals_bu_head_approved_by` (`bu_head_approved_by`);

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
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifications_user_state` (`user_id`,`is_archived`,`is_read`,`created_at`),
  ADD KEY `idx_notifications_actor` (`actor_user_id`);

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
  ADD KEY `fk_pa_operation` (`operation_approved_by`);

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
  ADD UNIQUE KEY `uniq_payroll_run_agency_building_cutoff` (`agency_id`,`building_id`,`cutoff_start`,`cutoff_end`),
  ADD KEY `idx_pr_agency` (`agency_id`),
  ADD KEY `idx_pr_building` (`building_id`),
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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2408;

--
-- AUTO_INCREMENT for table `attendance_approvals`
--
ALTER TABLE `attendance_approvals`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=554;

--
-- AUTO_INCREMENT for table `biometrics_devices`
--
ALTER TABLE `biometrics_devices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `buildings`
--
ALTER TABLE `buildings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=75;

--
-- AUTO_INCREMENT for table `employee_biometrics`
--
ALTER TABLE `employee_biometrics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `employee_schedules`
--
ALTER TABLE `employee_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=90;

--
-- AUTO_INCREMENT for table `holidays`
--
ALTER TABLE `holidays`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `manpower_posting_requests`
--
ALTER TABLE `manpower_posting_requests`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=95;

--
-- AUTO_INCREMENT for table `overtime_requests`
--
ALTER TABLE `overtime_requests`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `payroll_items`
--
ALTER TABLE `payroll_items`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=228;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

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
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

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
  ADD CONSTRAINT `fk_cb_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`);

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
  ADD CONSTRAINT `fk_pa_operation` FOREIGN KEY (`operation_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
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
  ADD CONSTRAINT `fk_pr_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`),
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
