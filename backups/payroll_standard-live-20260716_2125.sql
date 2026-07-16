/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.14-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: payroll_standard
-- ------------------------------------------------------
-- Server version	10.11.14-MariaDB-0ubuntu0.24.04.1

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `agencies`
--

DROP TABLE IF EXISTS `agencies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `agencies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `agency_code` varchar(20) DEFAULT NULL,
  `building_id` int(11) NOT NULL,
  `name` varchar(160) NOT NULL,
  `category` varchar(50) DEFAULT NULL,
  `contact_person` varchar(120) DEFAULT NULL,
  `contact_number` varchar(60) DEFAULT NULL,
  `agency_rate` decimal(10,4) NOT NULL DEFAULT 0.0000,
  `tax_setting_id` int(11) DEFAULT NULL,
  `tax_include_subtotal` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `contract_end_date` date DEFAULT NULL,
  `contract_path` varchar(255) DEFAULT NULL,
  `contract_original_name` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_agencies_agency_code` (`agency_code`),
  KEY `fk_agency_building` (`building_id`),
  KEY `idx_agencies_contract_end_date` (`contract_end_date`),
  CONSTRAINT `fk_agency_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `agencies`
--

LOCK TABLES `agencies` WRITE;
/*!40000 ALTER TABLE `agencies` DISABLE KEYS */;
INSERT INTO `agencies` VALUES
(1,'AGY-001',2,'GLOCKE','security','','',15.0000,1,0,1,'2026-12-31',NULL,NULL,'2026-07-08 15:20:10','2026-07-13 05:09:27'),
(2,'AGY-002',1,'GRANDIOSE','security','Ms. Sophia Marquez','09129503316',15.0000,1,0,1,'2026-12-31','/assets/uploads/agencies/agency_2_contract_6a55c65dacc49604274964.pdf','Nepo Mall_Contract.pdf','2026-07-09 01:35:30','2026-07-14 05:17:17'),
(3,'AGY-003',3,'BANTAYAN','security','','',15.0000,1,0,1,'2026-12-31',NULL,NULL,'2026-07-09 01:37:13','2026-07-09 01:37:13'),
(4,'AGY-004',4,'CCS','housekeeping','','',15.0000,1,1,1,'2026-12-31',NULL,NULL,'2026-07-15 14:38:40','2026-07-15 14:38:40');
/*!40000 ALTER TABLE `agencies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `agency_buildings`
--

DROP TABLE IF EXISTS `agency_buildings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `agency_buildings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `agency_id` int(11) NOT NULL,
  `building_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_agency_building` (`agency_id`,`building_id`),
  KEY `idx_ab_building` (`building_id`),
  CONSTRAINT `fk_ab_agency` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ab_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2059 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `agency_buildings`
--

LOCK TABLES `agency_buildings` WRITE;
/*!40000 ALTER TABLE `agency_buildings` DISABLE KEYS */;
INSERT INTO `agency_buildings` VALUES
(164,3,3,'2026-07-09 01:37:13'),
(306,1,2,'2026-07-13 05:09:27'),
(738,2,1,'2026-07-14 05:17:17'),
(1081,4,4,'2026-07-15 14:38:40');
/*!40000 ALTER TABLE `agency_buildings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `agency_contract_files`
--

DROP TABLE IF EXISTS `agency_contract_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `agency_contract_files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `agency_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `contract_end_date` date DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_agency_contract_files_agency` (`agency_id`),
  KEY `idx_agency_contract_files_uploaded_by` (`uploaded_by`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `agency_contract_files`
--

LOCK TABLES `agency_contract_files` WRITE;
/*!40000 ALTER TABLE `agency_contract_files` DISABLE KEYS */;
INSERT INTO `agency_contract_files` VALUES
(1,2,'/assets/uploads/agencies/agency_2_contract_6a55c65dacc49604274964.pdf','Nepo Mall_Contract.pdf','pdf','2026-12-31',1,'2026-07-14 05:17:17');
/*!40000 ALTER TABLE `agency_contract_files` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `app_migrations`
--

DROP TABLE IF EXISTS `app_migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `app_migrations` (
  `migration_key` varchar(190) NOT NULL,
  `applied_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`migration_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `app_migrations`
--

LOCK TABLES `app_migrations` WRITE;
/*!40000 ALTER TABLE `app_migrations` DISABLE KEYS */;
INSERT INTO `app_migrations` VALUES
('separate_schedule_attendance_approvals_v2','2026-07-16 08:29:04');
/*!40000 ALTER TABLE `app_migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attendance_approvals`
--

DROP TABLE IF EXISTS `attendance_approvals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `attendance_approvals` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `agency_id` int(11) NOT NULL,
  `building_id` int(11) NOT NULL DEFAULT 0,
  `workflow_type` varchar(20) NOT NULL DEFAULT 'attendance',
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
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `operation_approval_remarks` text DEFAULT NULL,
  `final_approval_remarks` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_attendance_approvals_workflow_scope` (`agency_id`,`building_id`,`workflow_type`,`period_start`,`period_end`),
  KEY `idx_attendance_approvals_building` (`building_id`),
  KEY `idx_attendance_approvals_status` (`status`),
  KEY `idx_attendance_approvals_generated_by` (`generated_by`),
  KEY `idx_attendance_approvals_submitted_by` (`submitted_by`),
  KEY `idx_attendance_approvals_operation_approved_by` (`operation_approved_by`),
  KEY `idx_attendance_approvals_bu_head_approved_by` (`bu_head_approved_by`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendance_approvals`
--

LOCK TABLES `attendance_approvals` WRITE;
/*!40000 ALTER TABLE `attendance_approvals` DISABLE KEYS */;
INSERT INTO `attendance_approvals` VALUES
(5,2,1,'schedule','2026-07-16','2026-07-31','bu_head_approved',6,'2026-07-15 14:08:57',6,'2026-07-15 14:14:51',7,'2026-07-15 16:01:20',8,'2026-07-15 16:28:38',NULL,NULL,NULL,'Schedule reviewed and verified. All employee shifts, and deployment details are correct.','Schedule reviewed and verified. All employee shifts, and deployment details are correct.','2026-07-15 14:08:57','2026-07-15 16:28:38'),
(6,2,1,'attendance','2026-07-15','2026-07-17','draft',1,'2026-07-16 21:18:42',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-16 21:18:42','2026-07-16 21:18:42');
/*!40000 ALTER TABLE `attendance_approvals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attendance_logs`
--

DROP TABLE IF EXISTS `attendance_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `attendance_logs` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `biometrics_uid` varchar(30) NOT NULL,
  `log_time` datetime NOT NULL,
  `device_ip` varchar(60) DEFAULT NULL,
  `device_id` int(11) DEFAULT NULL,
  `device_building_id` int(11) DEFAULT NULL,
  `scheduled_building_id` int(11) DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `validation_status` varchar(40) NOT NULL DEFAULT 'pending',
  `validation_reason` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_log` (`device_ip`,`biometrics_uid`,`log_time`),
  KEY `idx_log_time` (`log_time`),
  KEY `idx_attendance_logs_device` (`device_id`),
  KEY `idx_attendance_logs_device_building` (`device_building_id`),
  KEY `idx_attendance_logs_scheduled_building` (`scheduled_building_id`),
  KEY `idx_attendance_logs_employee_time` (`employee_id`,`log_time`),
  KEY `idx_attendance_logs_validation` (`validation_status`,`log_time`),
  CONSTRAINT `fk_attendance_logs_device` FOREIGN KEY (`device_id`) REFERENCES `biometrics_devices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_attendance_logs_device_building` FOREIGN KEY (`device_building_id`) REFERENCES `buildings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_attendance_logs_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_attendance_logs_scheduled_building` FOREIGN KEY (`scheduled_building_id`) REFERENCES `buildings` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=758 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendance_logs`
--

LOCK TABLES `attendance_logs` WRITE;
/*!40000 ALTER TABLE `attendance_logs` DISABLE KEYS */;
INSERT INTO `attendance_logs` VALUES
(1,'28','2026-07-14 21:01:41','192.168.0.233',1,1,NULL,6,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(2,'29','2026-07-14 22:11:06','192.168.0.233',1,1,NULL,21,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(3,'18','2026-07-15 06:27:01','192.168.0.233',1,1,NULL,16,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(4,'19','2026-07-15 06:27:15','192.168.0.233',1,1,NULL,23,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(5,'14','2026-07-15 06:27:57','192.168.0.233',1,1,NULL,20,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(6,'20','2026-07-15 06:28:05','192.168.0.233',1,1,NULL,9,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(7,'11','2026-07-15 06:58:54','192.168.0.233',1,1,NULL,17,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(8,'7','2026-07-15 07:08:05','192.168.0.233',1,1,NULL,1,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(9,'13','2026-07-15 09:20:53','192.168.0.233',1,1,NULL,22,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(10,'21','2026-07-15 18:04:00','192.168.0.233',1,1,NULL,4,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(11,'21','2026-07-15 18:05:34','192.168.0.233',1,1,NULL,4,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(12,'28','2026-07-15 18:18:49','192.168.0.233',1,1,NULL,6,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(13,'9','2026-07-15 18:20:45','192.168.0.233',1,1,NULL,11,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(14,'7','2026-07-15 18:22:24','192.168.0.233',1,1,NULL,1,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(15,'24','2026-07-15 18:22:32','192.168.0.233',1,1,NULL,13,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(16,'19','2026-07-15 18:57:29','192.168.0.233',1,1,NULL,23,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(17,'18','2026-07-15 19:00:04','192.168.0.233',1,1,NULL,16,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(18,'14','2026-07-15 19:00:11','192.168.0.233',1,1,NULL,20,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(19,'20','2026-07-15 19:05:38','192.168.0.233',1,1,NULL,9,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(20,'20','2026-07-15 19:05:46','192.168.0.233',1,1,NULL,9,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(21,'31','2026-07-15 20:02:10','192.168.0.233',1,1,NULL,8,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(22,'33','2026-07-15 20:04:07','192.168.0.233',1,1,NULL,14,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(23,'30','2026-07-15 20:58:43','192.168.0.233',1,1,NULL,3,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(24,'13','2026-07-15 20:58:53','192.168.0.233',1,1,NULL,22,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(25,'32','2026-07-15 21:00:02','192.168.0.233',1,1,NULL,18,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(26,'32','2026-07-15 21:00:11','192.168.0.233',1,1,NULL,18,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(27,'25','2026-07-15 21:02:51','192.168.0.233',1,1,NULL,5,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(28,'29','2026-07-15 22:09:39','192.168.0.233',1,1,NULL,21,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(29,'20','2026-07-16 06:28:26','192.168.0.233',1,1,1,9,'valid',NULL,'2026-07-16 15:53:49'),
(30,'14','2026-07-16 06:28:38','192.168.0.233',1,1,1,20,'valid',NULL,'2026-07-16 15:53:49'),
(31,'31','2026-07-16 06:28:47','192.168.0.233',1,1,1,8,'valid',NULL,'2026-07-16 15:53:49'),
(32,'26','2026-07-16 06:31:22','192.168.0.233',1,1,1,10,'valid',NULL,'2026-07-16 15:53:49'),
(33,'30','2026-07-16 06:44:54','192.168.0.233',1,1,1,3,'valid',NULL,'2026-07-16 15:53:49'),
(34,'28','2026-07-16 07:00:06','192.168.0.233',1,1,1,6,'outside_schedule','Outside approved schedule.','2026-07-16 15:53:49'),
(35,'9','2026-07-16 07:00:11','192.168.0.233',1,1,NULL,11,'no_schedule','No approved duty schedule found for this date.','2026-07-16 15:53:49'),
(36,'7','2026-07-16 07:02:00','192.168.0.233',1,1,1,1,'outside_schedule','Outside approved schedule.','2026-07-16 15:53:49'),
(37,'24','2026-07-16 07:02:19','192.168.0.233',1,1,1,13,'outside_schedule','Outside approved schedule.','2026-07-16 15:53:49'),
(38,'33','2026-07-16 07:15:22','192.168.0.233',1,1,1,14,'valid',NULL,'2026-07-16 15:53:49'),
(39,'12','2026-07-16 07:19:53','192.168.0.233',1,1,1,19,'valid',NULL,'2026-07-16 15:53:49'),
(40,'15','2026-07-16 07:30:41','192.168.0.233',1,1,1,24,'valid',NULL,'2026-07-16 15:53:49'),
(41,'27','2026-07-16 07:45:09','192.168.0.233',1,1,1,12,'valid',NULL,'2026-07-16 15:53:49'),
(42,'8','2026-07-16 07:47:36','192.168.0.233',1,1,1,2,'valid',NULL,'2026-07-16 15:53:49'),
(43,'17','2026-07-16 08:27:34','192.168.0.233',1,1,1,27,'valid',NULL,'2026-07-16 15:53:49'),
(44,'16','2026-07-16 08:45:48','192.168.0.233',1,1,1,25,'valid',NULL,'2026-07-16 15:53:49'),
(45,'16','2026-07-16 08:45:49','192.168.0.233',1,1,1,25,'valid',NULL,'2026-07-16 15:53:49'),
(46,'32','2026-07-16 08:52:16','192.168.0.233',1,1,1,18,'valid',NULL,'2026-07-16 15:53:49'),
(47,'13','2026-07-16 09:09:34','192.168.0.233',1,1,1,22,'valid',NULL,'2026-07-16 15:53:49'),
(48,'21','2026-07-16 09:15:34','192.168.0.233',1,1,1,4,'valid',NULL,'2026-07-16 15:53:49'),
(49,'18','2026-07-16 09:19:37','192.168.0.233',1,1,1,16,'valid',NULL,'2026-07-16 15:53:49'),
(50,'23','2026-07-16 09:19:45','192.168.0.233',1,1,1,7,'valid',NULL,'2026-07-16 15:53:49'),
(151,'28','2026-07-16 18:21:32','192.168.0.233',1,1,1,6,'valid',NULL,'2026-07-16 21:18:42'),
(152,'24','2026-07-16 18:22:35','192.168.0.233',1,1,1,13,'valid',NULL,'2026-07-16 21:18:42'),
(153,'19','2026-07-16 18:23:33','192.168.0.233',1,1,1,23,'valid',NULL,'2026-07-16 21:18:42'),
(154,'7','2026-07-16 18:23:42','192.168.0.233',1,1,1,1,'valid',NULL,'2026-07-16 21:18:42'),
(155,'10','2026-07-16 18:24:21','192.168.0.233',1,1,1,15,'valid',NULL,'2026-07-16 21:18:42'),
(156,'31','2026-07-16 19:00:05','192.168.0.233',1,1,1,8,'valid',NULL,'2026-07-16 21:18:42'),
(157,'14','2026-07-16 19:00:39','192.168.0.233',1,1,1,20,'valid',NULL,'2026-07-16 21:18:42'),
(158,'14','2026-07-16 19:00:42','192.168.0.233',1,1,1,20,'valid',NULL,'2026-07-16 21:18:42'),
(159,'26','2026-07-16 19:01:49','192.168.0.233',1,1,1,10,'valid',NULL,'2026-07-16 21:18:42'),
(160,'20','2026-07-16 19:04:14','192.168.0.233',1,1,1,9,'valid',NULL,'2026-07-16 21:18:42'),
(161,'30','2026-07-16 19:05:15','192.168.0.233',1,1,1,3,'valid',NULL,'2026-07-16 21:18:42'),
(162,'8','2026-07-16 20:00:04','192.168.0.233',1,1,1,2,'valid',NULL,'2026-07-16 21:18:42'),
(163,'18','2026-07-16 20:02:20','192.168.0.233',1,1,1,16,'valid',NULL,'2026-07-16 21:18:42'),
(164,'15','2026-07-16 20:04:57','192.168.0.233',1,1,1,24,'valid',NULL,'2026-07-16 21:18:42'),
(165,'27','2026-07-16 20:09:45','192.168.0.233',1,1,1,12,'valid',NULL,'2026-07-16 21:18:42'),
(166,'22','2026-07-16 20:46:44','192.168.0.233',1,1,1,26,'valid',NULL,'2026-07-16 21:18:42'),
(167,'33','2026-07-16 21:00:04','192.168.0.233',1,1,1,14,'valid',NULL,'2026-07-16 21:18:42'),
(168,'16','2026-07-16 21:00:10','192.168.0.233',1,1,1,25,'valid',NULL,'2026-07-16 21:18:42'),
(169,'17','2026-07-16 21:00:18','192.168.0.233',1,1,1,27,'valid',NULL,'2026-07-16 21:18:42'),
(170,'21','2026-07-16 21:00:28','192.168.0.233',1,1,1,4,'valid',NULL,'2026-07-16 21:18:42'),
(171,'13','2026-07-16 21:01:20','192.168.0.233',1,1,1,22,'valid',NULL,'2026-07-16 21:18:42'),
(172,'23','2026-07-16 21:02:31','192.168.0.233',1,1,1,7,'valid',NULL,'2026-07-16 21:18:42'),
(173,'32','2026-07-16 21:05:44','192.168.0.233',1,1,1,18,'valid',NULL,'2026-07-16 21:18:42');
/*!40000 ALTER TABLE `attendance_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=667 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES
(1,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-08 21:34:41'),
(2,1,'password_change','User changed password after first login\nUsername: JDNSI_system_admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-08 21:34:58'),
(3,1,'update','User updated\nUser ID: 1\nEmail: lpdcabe@gmail.com\nUsername: JDNSI_system_admin\nRole: admin\nAgency ID: NULL\nBuilding ID: NULL\nBuilding IDs: NULL','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-08 21:35:46'),
(4,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-08 23:14:37'),
(5,1,'logout','User logged out\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-09 00:00:07'),
(6,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-09 00:00:38'),
(7,1,'create','User created\nUser ID: 2\nEmail: cabelance2@gmail.com\nUsername: JDNSI_operation\nRole: operation\nAgency ID: NULL\nBuilding ID: 1\nBuilding IDs: 1,2','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-09 00:01:03'),
(8,1,'logout','User logged out\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-09 00:01:08'),
(9,2,'login','User logged in\nUsername: JDNSI_operation\nRole: operation','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-09 00:01:22'),
(10,2,'password_change','User changed password after first login\nUsername: JDNSI_operation','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','2026-07-09 00:01:32'),
(11,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:03:25'),
(12,1,'logout','User logged out\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:16:21'),
(13,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:16:30'),
(14,1,'create','User created\nUser ID: 3\nEmail: cabelance30@gmail.com\nUsername: JDNSI_finance\nRole: finance\nAgency ID: NULL\nBuilding ID: 1\nBuilding IDs: 1,2','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:24:36'),
(15,1,'create','User created\nUser ID: 4\nEmail: cabelance32@gmail.com\nUsername: JDNSI_supervisor\nRole: finance_supervisor\nAgency ID: NULL\nBuilding ID: 1\nBuilding IDs: 1,2','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:25:07'),
(16,1,'logout','User logged out\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:25:13'),
(17,3,'login','User logged in\nUsername: JDNSI_finance\nRole: finance','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:25:24'),
(18,3,'password_change','User changed password after first login\nUsername: JDNSI_finance','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:25:38'),
(19,3,'Tax Settings Submitted','Tax Name: Default\nDescription: \nVAT Rate: 0.12\nWithholding Rate: 0.02\nNotes: Default Tax','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:26:05'),
(20,3,'Payroll Multiplier Profile Submitted','Action: create\nName: Default\nDescription: \nRegular: 1\nRegular OT: 1.25\nHoliday: 1\nHoliday OT: 2.6\nSpecial Holiday: 1.3\nSpecial Holiday OT: 1.69\nSunday: 1.3\nSunday OT: 1.69\nNight Diff: 0.1','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:27:40'),
(21,3,'logout','User logged out\nUsername: JDNSI_finance\nRole: finance','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:27:53'),
(22,4,'login_failed','Failed login attempt\nUsername: JDNSI_supervisor','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:28:03'),
(23,4,'login','User logged in\nUsername: JDNSI_supervisor\nRole: finance_supervisor','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:28:16'),
(24,4,'password_change','User changed password after first login\nUsername: JDNSI_supervisor','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:28:26'),
(25,4,'Payroll Multiplier Profile Approved','Request ID: 1\nAction: create\nName: Default','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:31:14'),
(26,4,'Tax Settings Approved','Request ID: 1\nAction: create\nTax Name: Default','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:31:24'),
(27,3,'login','User logged in\nUsername: JDNSI_finance\nRole: finance','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:31:50'),
(28,4,'logout','User logged out\nUsername: JDNSI_supervisor\nRole: finance_supervisor','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:34:23'),
(29,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:34:26'),
(30,1,'logout','User logged out\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:37:45'),
(31,3,'login','User logged in\nUsername: JDNSI_finance\nRole: finance','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:39:06'),
(32,3,'Position Submitted','Action: create\nPosition: Plain Guard\nRates Description: \nMonthly Salary: 32000\nMonthly No. of Days: 26\nDaily Rate: 1230.77\nHourly Rate: 153.85\nMultiplier Profile ID: 1','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:39:18'),
(33,3,'logout','User logged out\nUsername: JDNSI_finance\nRole: finance','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:39:26'),
(34,4,'login','User logged in\nUsername: JDNSI_supervisor\nRole: finance_supervisor','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:39:45'),
(35,4,'Position Approved','Request ID: 1\nAction: create\nPosition: Plain Guard','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 09:39:50'),
(36,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Mobile Safari/537.36','2026-07-09 09:49:32'),
(37,3,'logout','User logged out\nUsername: JDNSI_finance\nRole: finance','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 10:00:14'),
(38,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 10:00:16'),
(39,1,'create','User created\nUser ID: 5\nEmail: NULL\nUsername: glocke\nRole: agency\nAgency ID: 1\nBuilding ID: NULL\nBuilding IDs: NULL','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 10:00:59'),
(40,1,'logout','User logged out\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 10:01:05'),
(41,5,'login','User logged in\nUsername: glocke\nRole: agency','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 10:01:22'),
(42,5,'password_change','User changed password after first login\nUsername: glocke','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 10:01:32'),
(43,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Mobile Safari/537.36','2026-07-09 10:56:19'),
(44,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-09 15:59:04'),
(45,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-10 10:41:18'),
(46,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-11 22:54:30'),
(47,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 12:58:16'),
(48,1,'create','Biometrics Device Created\nDevice ID: 1\nBuilding ID: 1\nDevice Name: Admin 2\nModel: K40\nIP: 192.168.0.233:4370\nEnrollment Device: No','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 13:10:49'),
(49,1,'create','Biometrics Device Created\nDevice ID: 2\nBuilding ID: 1\nDevice Name: Admin 1\nModel: K40\nIP: 192.168.0.234:4370\nEnrollment Device: No','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 13:13:37'),
(50,1,'Biometrics Admin Lock Failed','Device ID: 1\nDevice Name: Admin 2\nAdmin ID: ADM-001\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 13:44:27'),
(51,1,'Biometrics Admin Lock Failed','Device ID: 1\nDevice Name: Admin 2\nAdmin ID: ADM-001\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 13:44:41'),
(52,1,'Biometrics Admin Unlock Failed','Device ID: 1\nDevice Name: Admin 2\nIP: 192.168.0.233:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 13:47:21'),
(53,1,'Biometrics Admin Unlock Failed','Device ID: 1\nDevice Name: Admin 2\nIP: 192.168.0.233:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 13:49:18'),
(54,1,'Biometrics Admin Unlock Failed','Device ID: 1\nDevice Name: Admin 2\nIP: 192.168.0.233:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 14:00:22'),
(55,1,'Biometrics Admin Unlock Failed','Device ID: 1\nDevice Name: Admin 2\nIP: 192.168.0.233:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 14:20:53'),
(56,1,'Biometrics Admin Unlock Failed','Device ID: 1\nDevice Name: Admin 2\nIP: 192.168.0.233:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 14:23:09'),
(57,1,'Biometrics Admin Unlock Failed','Device ID: 1\nDevice Name: Admin 2\nIP: 192.168.0.233:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 14:25:47'),
(58,1,'Biometrics Admin Unlock Failed','Device ID: 1\nDevice Name: Admin 2\nIP: 192.168.0.233:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 14:30:23'),
(59,1,'Biometrics Admin Unlock Failed','Device ID: 1\nDevice Name: Admin 2\nIP: 192.168.0.233:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 14:40:52'),
(60,1,'Biometrics Admin Unlock Failed','Device ID: 1\nDevice Name: Admin 2\nIP: 192.168.0.233:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 14:42:05'),
(61,1,'Biometrics Admin Unlock Failed','Device ID: 1\nDevice Name: Admin 2\nIP: 192.168.0.233:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 14:46:13'),
(62,1,'update','Biometrics Device Updated\nDevice ID: 1\nBuilding ID: 1\nDevice Name: Admin 2\nModel: K40\nIP: 192.168.0.233:4372\nEnrollment Device: No','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 14:53:39'),
(63,1,'update','Biometrics Device Updated\nDevice ID: 1\nBuilding ID: 1\nDevice Name: Admin 2\nModel: K40\nIP: 27.110.197.44:4372\nEnrollment Device: No','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 14:54:01'),
(64,1,'Biometrics Admin Unlock Failed','Device ID: 1\nDevice Name: Admin 2\nIP: 27.110.197.44:4372\nError: Unable to reach the ZKTeco device on TCP port 4372. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection refused','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 14:55:23'),
(65,1,'update','Biometrics Device Updated\nDevice ID: 1\nBuilding ID: 1\nDevice Name: Admin 2\nModel: K40\nIP: 161.49.158.180:4372\nEnrollment Device: No','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 14:56:51'),
(66,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 15:57:05'),
(67,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:00:12'),
(68,1,'Biometrics Admin Unlock Failed','Device ID: 1\nDevice Name: Admin 2\nIP: 27.110.197.44:4372\nError: Unable to reach the ZKTeco device on TCP port 4372. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection refused','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:13:35'),
(69,1,'create','Biometrics Device Created\nDevice ID: 3\nBuilding ID: 4\nDevice Name: 4th Floor\nModel: K40\nIP: 192.168.2.242:4370\nEnrollment Device: Yes','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:20:49'),
(70,1,'update','Biometrics Device Updated\nDevice ID: 2\nBuilding ID: 1\nDevice Name: Admin 1\nModel: K40\nIP: 192.168.0.234:4370\nEnrollment Device: Yes','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:21:12'),
(71,1,'Biometrics Admin Unlock Failed','Device ID: 3\nDevice Name: 4th Floor\nIP: 192.168.2.242:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:22:14'),
(72,1,'Biometrics Admin Unlock Failed','Device ID: 3\nDevice Name: 4th Floor\nIP: 192.168.2.242:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:22:28'),
(73,1,'update','Biometrics Device Updated\nDevice ID: 3\nBuilding ID: 4\nDevice Name: 4th Floor\nModel: K40\nIP: 161.49.158.180:4370\nEnrollment Device: Yes','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:25:35'),
(74,1,'Biometrics Admin Unlock Failed','Device ID: 3\nDevice Name: 4th Floor\nIP: 161.49.158.180:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:25:44'),
(75,1,'Biometrics Admin Lock Failed','Device ID: 1\nDevice Name: Admin 2\nAdmin ID: ADM-001\nError: Unable to reach the ZKTeco device on TCP port 4372. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection refused','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:46:06'),
(76,1,'Biometrics Admin Lock Failed','Device ID: 1\nDevice Name: Admin 2\nAdmin ID: ADM-001\nError: Unable to reach the ZKTeco device on TCP port 4372. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection refused','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:46:16'),
(77,1,'Biometrics Admin Unlock Failed','Device ID: 3\nDevice Name: 4th Floor\nIP: 161.49.158.180:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:46:28'),
(78,1,'Biometrics Admin Unlock Failed','Device ID: 3\nDevice Name: 4th Floor\nIP: 161.49.158.180:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:46:40'),
(79,1,'Biometrics Admin Unlock Failed','Device ID: 1\nDevice Name: Admin 2\nIP: 27.110.197.44:4372\nError: Unable to reach the ZKTeco device on TCP port 4372. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection refused','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:49:05'),
(80,1,'Biometrics Admin Unlock Failed','Device ID: 3\nDevice Name: 4th Floor\nIP: 161.49.158.180:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:49:14'),
(81,1,'update','Biometrics Device Updated\nDevice ID: 1\nBuilding ID: 1\nDevice Name: Admin 2\nModel: K40\nIP: 192.168.0.233:4370\nEnrollment Device: No','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:56:05'),
(82,1,'Biometrics Admin Unlocked','Device ID: 1\nDevice Name: Admin 2\nIP: 192.168.0.233:4370\nDevice Time: 2026-07-13 16:55:32\nConnection: php-socket-library-tcp','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:56:11'),
(83,1,'Biometrics Admin Locked','Device ID: 1\nDevice Name: Admin 2\nAdmin ID: ADM-001\nDevice UID: 65000\nDevice Time: 2026-07-13 16:55:44\nConnection: php-socket-library-tcp','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:56:23'),
(84,1,'update','Biometrics Device Updated\nDevice ID: 3\nBuilding ID: 4\nDevice Name: 4th Floor\nModel: K40\nIP: 192.168.2.242:4370\nEnrollment Device: Yes','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:57:09'),
(85,1,'Biometrics Admin Unlocked','Device ID: 1\nDevice Name: Admin 2\nIP: 192.168.0.233:4370\nDevice Time: 2026-07-13 16:57:10\nConnection: php-socket-library-tcp','175.176.10.250','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:57:49'),
(86,1,'Biometrics Admin Locked','Device ID: 1\nDevice Name: Admin 2\nAdmin ID: ADM-001\nDevice UID: 65000\nDevice Time: 2026-07-13 16:57:20\nConnection: php-socket-library-tcp','175.176.10.250','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 16:57:59'),
(87,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','136.158.209.74','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Mobile Safari/537.36','2026-07-13 17:41:38'),
(88,1,'Biometrics Admin Unlock Failed','Device ID: 3\nDevice Name: 4th Floor\nIP: 192.168.2.242:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','136.158.209.74','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Mobile Safari/537.36','2026-07-13 17:42:03'),
(89,1,'Biometrics Admin Unlock Failed','Device ID: 3\nDevice Name: 4th Floor\nIP: 192.168.2.242:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','136.158.209.74','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Mobile Safari/537.36','2026-07-13 17:42:32'),
(90,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 19:16:46'),
(91,1,'Biometrics Admin Unlocked','Device ID: 1\nDevice Name: Admin 2\nIP: 192.168.0.233:4370\nDevice Time: 2026-07-13 19:16:35\nConnection: php-socket-library-tcp','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-13 19:17:14'),
(92,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Mobile Safari/537.36','2026-07-14 00:50:29'),
(93,1,'Biometrics Admin Lock Failed','Device ID: 3\nDevice Name: 4th Floor\nAdmin ID: ADM-001\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','111.125.105.40','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Mobile Safari/537.36','2026-07-14 00:50:51'),
(94,1,'Biometrics Admin Lock Failed','Device ID: 1\nDevice Name: Admin 2\nAdmin ID: ADM-001\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','111.125.105.40','Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Mobile Safari/537.36','2026-07-14 00:51:13'),
(95,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 08:24:53'),
(96,1,'create','User created\nUser ID: 6\nEmail: grandiosesec@yahoo.com.ph\nUsername: grandiose\nRole: agency\nAgency ID: 2\nBuilding ID: NULL\nBuilding IDs: NULL','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 08:26:21'),
(97,1,'update','User updated\nUser ID: 2\nEmail: cabelance2@gmail.com\nUsername: JDNSI_head\nRole: security_head\nAgency ID: NULL\nBuilding ID: 1\nBuilding IDs: 1,2,3,4','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 08:27:10'),
(98,6,'login','User logged in\nUsername: grandiose\nRole: agency','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 08:30:37'),
(99,1,'Biometrics Admin Unlock Failed','Device ID: 3\nDevice Name: 4th Floor\nIP: 192.168.2.242:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 08:32:26'),
(100,1,'Biometrics Admin Unlocked','Device ID: 1\nDevice Name: Admin 2\nIP: 192.168.0.233:4370\nDevice Time: 2026-07-14 08:31:56\nConnection: php-socket-library-tcp','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 08:32:35'),
(101,1,'Biometrics Admin Locked','Device ID: 1\nDevice Name: Admin 2\nAdmin ID: ADM-001\nDevice UID: 65000\nDevice Time: 2026-07-14 08:32:04\nConnection: php-socket-library-tcp','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 08:32:43'),
(102,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 10:50:18'),
(103,1,'update','User updated\nUser ID: 6\nEmail: grandiosesec@yahoo.com.ph\nUsername: sophia\nRole: agency\nAgency ID: 2\nBuilding ID: NULL\nBuilding IDs: NULL','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 10:52:45'),
(104,1,'update','User updated\nUser ID: 6\nEmail: grandiosesec@yahoo.com.ph\nUsername: Sophia Marquez\nRole: agency\nAgency ID: 2\nBuilding ID: NULL\nBuilding IDs: NULL','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 10:52:56'),
(105,1,'logout','User logged out\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 10:53:03'),
(106,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 10:53:04'),
(107,6,'login','User logged in\nUsername: Sophia Marquez\nRole: agency','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 13:08:50'),
(108,6,'password_change','User changed password after first login\nUsername: Sophia Marquez','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 13:10:09'),
(109,3,'login','User logged in\nUsername: JDNSI_finance\nRole: finance','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 13:54:30'),
(110,3,'Position Submitted','Action: create\nAgency ID: 2\nPosition: Officer-In-Charge\nRates Description: \nMonthly Salary: 43158.25\nMonthly No. of Days: 26\nDaily Rate: 1659.93\nHourly Rate: 207.49\nMultiplier Profile ID: 1','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 13:56:28'),
(111,3,'Position Submitted','Action: create\nAgency ID: 2\nPosition: Shift-In-Charge\nRates Description: \nMonthly Salary: 36253.74\nMonthly No. of Days: 26\nDaily Rate: 1394.37\nHourly Rate: 174.3\nMultiplier Profile ID: 1','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 13:57:01'),
(112,3,'Position Submitted','Action: create\nAgency ID: 2\nPosition: Shift-In-Charge-2\nRates Description: \nMonthly Salary: 38170.74\nMonthly No. of Days: 26\nDaily Rate: 1468.11\nHourly Rate: 183.51\nMultiplier Profile ID: 1','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 13:58:39'),
(113,4,'login','User logged in\nUsername: JDNSI_supervisor\nRole: finance_supervisor','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 13:59:38'),
(114,4,'Position Approved','Request ID: 4\nAction: create\nPosition: Shift-In-Charge-2','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 14:00:48'),
(115,4,'Position Approved','Request ID: 3\nAction: create\nPosition: Shift-In-Charge','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 14:00:52'),
(116,4,'Position Approved','Request ID: 2\nAction: create\nPosition: Officer-In-Charge','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 14:01:02'),
(117,3,'Position Submitted','Action: create\nAgency ID: 2\nPosition: Team Leader\nRates Description: \nMonthly Salary: 35611.07\nMonthly No. of Days: 26\nDaily Rate: 1369.66\nHourly Rate: 171.21\nMultiplier Profile ID: 1','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 14:03:45'),
(118,3,'logout','User logged out\nUsername: JDNSI_finance\nRole: finance','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 15:07:47'),
(119,4,'logout','User logged out\nUsername: JDNSI_supervisor\nRole: finance_supervisor','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 15:11:09'),
(120,3,'login','User logged in\nUsername: JDNSI_finance\nRole: finance','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 15:18:08'),
(121,4,'login','User logged in\nUsername: JDNSI_supervisor\nRole: finance_supervisor','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 15:18:15'),
(122,3,'Position Submitted','Action: create\nAgency ID: 2\nPosition: Security Guard\nRates Description: \nMonthly Salary: 37982.75\nMonthly No. of Days: 26\nDaily Rate: 1460.88\nHourly Rate: 182.61\nMultiplier Profile ID: 1','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 15:20:29'),
(123,3,'Position Submitted','Action: create\nAgency ID: 2\nPosition: Security Guard-2\nRates Description: \nMonthly Salary: 31954.75\nMonthly No. of Days: 26\nDaily Rate: 1229.03\nHourly Rate: 153.63\nMultiplier Profile ID: 1','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 15:21:27'),
(124,3,'Position Submitted','Action: create\nAgency ID: 2\nPosition: Security Guard-3\nRates Description: \nMonthly Salary: 34968.67\nMonthly No. of Days: 26\nDaily Rate: 1344.95\nHourly Rate: 168.12\nMultiplier Profile ID: 1','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 15:21:49'),
(125,3,'Position Submitted','Action: create\nAgency ID: 2\nPosition: Security Guard-4\nRates Description: \nMonthly Salary: 36885.94\nMonthly No. of Days: 26\nDaily Rate: 1418.69\nHourly Rate: 177.34\nMultiplier Profile ID: 1','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 15:22:10'),
(126,3,'Position Submitted','Action: create\nAgency ID: 2\nPosition: Security Guard-5\nRates Description: \nMonthly Salary: 40704.79\nMonthly No. of Days: 26\nDaily Rate: 1565.57\nHourly Rate: 195.7\nMultiplier Profile ID: 1','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 15:22:31'),
(127,4,'Position Approved','Request ID: 10\nAction: create\nPosition: Security Guard-5','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 15:23:37'),
(128,4,'Position Approved','Request ID: 9\nAction: create\nPosition: Security Guard-4','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 15:23:44'),
(129,4,'Position Approved','Request ID: 8\nAction: create\nPosition: Security Guard-3','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 15:23:49'),
(130,4,'Position Approved','Request ID: 7\nAction: create\nPosition: Security Guard-2','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 15:23:55'),
(131,4,'Position Approved','Request ID: 6\nAction: create\nPosition: Security Guard','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 15:24:00'),
(132,4,'Position Approved','Request ID: 5\nAction: create\nPosition: Team Leader','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 15:24:11'),
(133,3,'Position Submitted','Action: update\nAgency ID: 2\nPosition: Shift-In-Charge\nRates Description: \nMonthly Salary: 36253.47\nMonthly No. of Days: 26\nDaily Rate: 1394.36\nHourly Rate: 174.3\nMultiplier Profile ID: 1','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 16:02:48'),
(134,4,'Position Approved','Request ID: 11\nAction: update\nPosition: Shift-In-Charge','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 16:03:05'),
(135,6,'create','Manpower Bulk Imported\nSystem Record ID: 1\nEmployee Number: EMP-001\nEmployee ID: 1517\nName: RENNAN ACOSTA\nPosition: Security Guard-4\nAgency ID: 2\nDaily Rate: 1418.69\nHourly Rate: 177.3363\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(136,6,'create','Manpower Bulk Imported\nSystem Record ID: 2\nEmployee Number: EMP-002\nEmployee ID: 1532\nName: CELSO AGUILAR\nPosition: Security Guard-3\nAgency ID: 2\nDaily Rate: 1344.9488\nHourly Rate: 168.1186\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(137,6,'create','Manpower Bulk Imported\nSystem Record ID: 3\nEmployee Number: EMP-003\nEmployee ID: 5283\nName: JOJIE ANDOL\nPosition: Security Guard-3\nAgency ID: 2\nDaily Rate: 1344.9488\nHourly Rate: 168.1186\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(138,6,'create','Manpower Bulk Imported\nSystem Record ID: 4\nEmployee Number: EMP-004\nEmployee ID: 5802\nName: AMANAH BARAO\nPosition: Security Guard-2\nAgency ID: 2\nDaily Rate: 1229.0288\nHourly Rate: 153.6286\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(139,6,'create','Manpower Bulk Imported\nSystem Record ID: 5\nEmployee Number: EMP-005\nEmployee ID: 3717\nName: JOSEPH BUSTAMANTE\nPosition: Security Guard-3\nAgency ID: 2\nDaily Rate: 1344.9488\nHourly Rate: 168.1186\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(140,6,'create','Manpower Bulk Imported\nSystem Record ID: 6\nEmployee Number: EMP-006\nEmployee ID: 5167\nName: FREDY CACHERO\nPosition: Security Guard-4\nAgency ID: 2\nDaily Rate: 1418.69\nHourly Rate: 177.3363\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(141,6,'create','Manpower Bulk Imported\nSystem Record ID: 7\nEmployee Number: EMP-007\nEmployee ID: 6398\nName: JOHN WILSON CASTRO\nPosition: Security Guard-2\nAgency ID: 2\nDaily Rate: 1229.0288\nHourly Rate: 153.6286\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(142,6,'create','Manpower Bulk Imported\nSystem Record ID: 8\nEmployee Number: EMP-008\nEmployee ID: 4779\nName: MARIBEL DE GUZMAN\nPosition: Security Guard-3\nAgency ID: 2\nDaily Rate: 1344.9488\nHourly Rate: 168.1186\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(143,6,'create','Manpower Bulk Imported\nSystem Record ID: 9\nEmployee Number: EMP-009\nEmployee ID: 6508\nName: ERIES JOHN ENVERZO\nPosition: Security Guard-3\nAgency ID: 2\nDaily Rate: 1344.9488\nHourly Rate: 168.1186\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(144,6,'create','Manpower Bulk Imported\nSystem Record ID: 10\nEmployee Number: EMP-010\nEmployee ID: 1562\nName: MARILYN ESTADO\nPosition: Security Guard-3\nAgency ID: 2\nDaily Rate: 1344.9488\nHourly Rate: 168.1186\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(145,6,'create','Manpower Bulk Imported\nSystem Record ID: 11\nEmployee Number: EMP-011\nEmployee ID: 1786\nName: ROWENA GALLEGO\nPosition: Security Guard-3\nAgency ID: 2\nDaily Rate: 1344.9488\nHourly Rate: 168.1186\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(146,6,'create','Manpower Bulk Imported\nSystem Record ID: 12\nEmployee Number: EMP-012\nEmployee ID: 2450\nName: JOSIE GOMEZ\nPosition: Security Guard-3\nAgency ID: 2\nDaily Rate: 1344.9488\nHourly Rate: 168.1186\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(147,6,'create','Manpower Bulk Imported\nSystem Record ID: 13\nEmployee Number: EMP-013\nEmployee ID: 2326\nName: IVAN GUARDIANO\nPosition: Security Guard-4\nAgency ID: 2\nDaily Rate: 1418.69\nHourly Rate: 177.3363\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(148,6,'create','Manpower Bulk Imported\nSystem Record ID: 14\nEmployee Number: EMP-014\nEmployee ID: 6381\nName: JAYR LABASAN\nPosition: Security Guard\nAgency ID: 2\nDaily Rate: 1460.875\nHourly Rate: 182.6094\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(149,6,'create','Manpower Bulk Imported\nSystem Record ID: 15\nEmployee Number: EMP-015\nEmployee ID: 3449\nName: JESUS LLAGUNO\nPosition: Security Guard-4\nAgency ID: 2\nDaily Rate: 1418.69\nHourly Rate: 177.3363\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(150,6,'create','Manpower Bulk Imported\nSystem Record ID: 16\nEmployee Number: EMP-016\nEmployee ID: 3778\nName: REGIE MALACAO\nPosition: Security Guard-2\nAgency ID: 2\nDaily Rate: 1229.0288\nHourly Rate: 153.6286\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(151,6,'create','Manpower Bulk Imported\nSystem Record ID: 17\nEmployee Number: EMP-017\nEmployee ID: 4618\nName: MIKE MANOG\nPosition: Security Guard-3\nAgency ID: 2\nDaily Rate: 1344.9488\nHourly Rate: 168.1186\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(152,6,'create','Manpower Bulk Imported\nSystem Record ID: 18\nEmployee Number: EMP-018\nEmployee ID: 1533\nName: FIDEL OBEDA\nPosition: Security Guard-3\nAgency ID: 2\nDaily Rate: 1344.9488\nHourly Rate: 168.1186\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(153,6,'create','Manpower Bulk Imported\nSystem Record ID: 19\nEmployee Number: EMP-019\nEmployee ID: 5719\nName: RONALDO POTOT\nPosition: Security Guard-3\nAgency ID: 2\nDaily Rate: 1344.9488\nHourly Rate: 168.1186\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(154,6,'create','Manpower Bulk Imported\nSystem Record ID: 20\nEmployee Number: EMP-020\nEmployee ID: 4874\nName: JOEL SOYA\nPosition: Security Guard-3\nAgency ID: 2\nDaily Rate: 1344.9488\nHourly Rate: 168.1186\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(155,6,'create','Manpower Bulk Imported\nSystem Record ID: 21\nEmployee Number: EMP-021\nEmployee ID: 6527\nName: DENNIS VESAGAS\nPosition: Security Guard-5\nAgency ID: 2\nDaily Rate: 1565.5688\nHourly Rate: 195.6961\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(156,6,'create','Manpower Bulk Imported\nSystem Record ID: 22\nEmployee Number: EMP-022\nEmployee ID: 3987\nName: MARK RONN WASQUIN\nPosition: Security Guard-2\nAgency ID: 2\nDaily Rate: 1229.0288\nHourly Rate: 153.6286\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(157,6,'create','Manpower Bulk Imported\nSystem Record ID: 23\nEmployee Number: EMP-023\nEmployee ID: 1929\nName: MARY JANE YABUT\nPosition: Security Guard-4\nAgency ID: 2\nDaily Rate: 1418.69\nHourly Rate: 177.3363\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(158,6,'create','Manpower Bulk Imported\nSystem Record ID: 24\nEmployee Number: EMP-024\nEmployee ID: 6388\nName: RUBEN ALIPIO\nPosition: Officer-In-Charge\nAgency ID: 2\nDaily Rate: 1659.9327\nHourly Rate: 207.4916\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(159,6,'create','Manpower Bulk Imported\nSystem Record ID: 25\nEmployee Number: EMP-025\nEmployee ID: 6509\nName: MICHAEL BRYAN ARCO\nPosition: Shift-In-Charge\nAgency ID: 2\nDaily Rate: 1394.3642\nHourly Rate: 174.2955\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(160,6,'create','Manpower Bulk Imported\nSystem Record ID: 26\nEmployee Number: EMP-026\nEmployee ID: 1657\nName: MICHAEL CORCUERA\nPosition: Shift-In-Charge-2\nAgency ID: 2\nDaily Rate: 1468.1054\nHourly Rate: 183.5132\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(161,6,'create','Manpower Bulk Imported\nSystem Record ID: 27\nEmployee Number: EMP-027\nEmployee ID: 1563\nName: ROBERTO MORALES\nPosition: Team Leader\nAgency ID: 2\nDaily Rate: 1369.6565\nHourly Rate: 171.2071\nBiometrics UID: NULL\nSource File: manpower_bulk_template.xlsx','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 17:29:58'),
(162,1,'update','Biometrics Device Updated\nDevice ID: 1\nBuilding ID: 1\nDevice Name: Admin 2\nModel: K40\nIP: 192.168.0.233:4370\nEnrollment Device: Yes','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 18:38:56'),
(163,1,'Biometrics Admin Unlocked','Device ID: 1\nDevice Name: Admin 2\nIP: 192.168.0.233:4370\nDevice Time: 2026-07-14 18:39:15\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 18:39:55'),
(164,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 1\nUID: 7\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 18:40:43\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 18:41:27'),
(165,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 2\nUID: 8\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 18:42:15\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 18:42:59'),
(166,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 11\nUID: 9\nUID Source: manual\nFinger: 3\nDevice Time: 2026-07-14 18:43:54\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 18:44:39'),
(167,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 15\nUID: 10\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 18:46:06\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 18:46:51'),
(168,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 17\nUID: 11\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 18:47:45\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 18:48:30'),
(169,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 19\nUID: 12\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 18:50:08\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 18:50:53'),
(170,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 18\nUID: 2\nUID Source: lowest_free_uid\nFinger: 6\nDevice Time: 2026-07-14 18:51:30\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 18:52:17'),
(171,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 22\nUID: 13\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 18:54:13\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 18:54:59'),
(172,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 22\nUID: 13\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 18:55:53\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 18:56:42'),
(173,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 20\nUID: 14\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 18:57:57\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 18:58:44'),
(174,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 24\nUID: 15\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 19:00:07\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:00:54'),
(175,1,'Biometrics Remote Enrollment Failed','Device ID: 1\nEmployee ID: 24\nUID: 15\nFinger: 6\nError: The device rejected the remote enrollment command.','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:01:04'),
(176,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 25\nUID: 16\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 19:01:41\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:02:29'),
(177,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 27\nUID: 17\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 19:03:09\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:03:56'),
(178,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 16\nUID: 18\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 19:04:29\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:05:16'),
(179,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 23\nUID: 19\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 19:07:12\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:08:00'),
(180,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 9\nUID: 20\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 19:08:25\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:09:13'),
(181,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 4\nUID: 21\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 19:12:02\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:12:50'),
(182,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 26\nUID: 22\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 19:13:57\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:14:46'),
(183,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 7\nUID: 23\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 19:17:47\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:18:36'),
(184,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 13\nUID: 24\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 19:19:30\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:20:19'),
(185,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 5\nUID: 25\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 19:21:14\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:22:03'),
(186,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 10\nUID: 26\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 19:22:45\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:23:34'),
(187,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 12\nUID: 27\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 19:24:58\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:25:47'),
(188,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 6\nUID: 28\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 19:28:36\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:29:25'),
(189,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 21\nUID: 29\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 19:30:00\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:30:50'),
(190,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 3\nUID: 30\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 19:31:15\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:32:05'),
(191,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 8\nUID: 31\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-14 19:32:34\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-14 19:33:23'),
(192,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 10:58:37'),
(193,6,'login','User logged in\nUsername: Sophia Marquez\nRole: agency','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 13:14:59'),
(194,6,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(195,6,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 9\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(196,6,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(197,6,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 29\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(198,6,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 1\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(199,6,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 2\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(200,6,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(201,6,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 9\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(202,6,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(203,6,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 29\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(204,6,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 1\nRestored Name: Lance Cabe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(205,6,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 2\nRestored Name: John Doe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(206,6,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(207,6,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 9\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(208,6,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(209,6,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 29\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(210,6,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(211,6,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 9\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(212,6,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(213,6,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 29\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(214,6,'Employee Scheduling Imported','Files: timekeeping_schedule_template.xlsx\nCreated: 367\nUpdated: 0\nSkipped: 0\nImported OT Rows Synced: 367\nAgency Filter: 2\nFrom Date: 2026-07-16\nTo Date: 2026-07-31\n--- Warnings ---\nRow 2: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 3: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 4: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 5: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 6: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 7: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 8: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 9: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 10: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 11: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 12: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 13: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 14: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 15: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 16: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 17: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 18: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 19: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 20: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 21: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 22: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 23: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 24: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 25: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 26: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 27: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 28: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 29: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 30: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 31: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 32: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 33: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 34: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 35: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 36: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 37: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 38: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 39: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 40: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 41: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 42: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 43: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 44: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 45: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 46: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 47: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 48: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 49: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 50: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 51: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 52: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 53: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 54: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 55: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 56: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 57: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 58: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 59: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 60: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 61: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 62: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 63: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 64: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 65: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 66: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 67: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 68: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 69: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 70: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 71: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 72: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 73: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 74: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 75: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 76: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 77: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 78: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 79: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 80: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 81: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 82: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 83: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 84: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 85: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 86: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 87: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 88: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 89: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 90: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 91: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 92: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 93: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 94: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 95: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 96: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 97: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 98: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 99: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 100: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 101: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 102: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 103: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 104: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 105: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 106: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 107: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 108: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 109: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 110: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 111: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 112: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 113: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 114: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 115: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 116: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 117: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 118: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 119: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 120: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 121: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 122: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 123: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 124: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 125: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 126: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 127: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 128: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 129: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 130: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 131: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 132: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 133: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 134: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 135: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 136: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 137: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 138: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 139: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 140: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 141: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 142: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 143: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 144: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 145: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 146: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 147: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 148: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 149: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 150: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 151: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 152: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 153: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 154: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 155: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 156: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 157: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 158: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 159: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 160: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 161: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 162: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 163: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 164: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 165: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 166: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 167: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 168: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 169: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 170: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 171: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 172: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 173: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 174: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 175: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 176: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 177: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 178: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 179: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 180: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 181: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 182: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 183: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 184: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 185: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 186: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 187: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 188: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 189: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 190: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 191: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 192: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 193: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 194: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 195: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 196: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 197: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 198: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 199: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 200: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 201: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 202: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 203: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 204: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 205: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 206: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 207: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 208: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 209: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 210: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 211: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 212: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 213: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 214: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 215: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 216: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 217: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 218: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 219: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 220: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 221: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 222: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 223: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 224: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 225: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 226: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 227: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 228: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 229: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 230: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 231: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 232: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 233: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 234: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 235: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 236: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 237: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 238: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 239: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 240: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 241: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 242: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 243: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 244: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 245: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 246: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 247: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 248: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 249: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 250: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 251: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 252: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 253: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 254: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 255: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 256: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 257: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 258: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 259: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 260: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 261: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 262: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 263: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 264: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 265: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 266: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 267: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 268: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 269: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 270: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 271: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 272: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 273: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 274: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 275: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 276: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 277: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 278: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 279: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 280: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 281: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 282: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 283: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 284: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 285: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 286: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 287: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 288: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 289: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 290: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 291: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 292: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 293: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 294: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 295: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 296: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 297: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 298: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 299: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 300: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 301: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 302: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 303: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 304: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 305: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 306: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 307: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 308: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 309: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 310: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 311: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 312: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 313: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 314: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 315: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 316: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 317: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 318: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 319: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 320: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 321: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 322: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 323: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 324: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 325: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 326: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 327: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 328: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 329: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 330: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 331: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 332: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 333: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 334: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 335: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 336: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 337: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 338: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 339: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 340: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 341: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 342: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 343: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 344: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 345: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 346: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 347: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 348: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 349: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 350: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 351: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 352: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 353: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 354: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 355: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 356: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 357: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 358: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 359: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 360: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 361: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 362: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 363: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 364: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 365: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 366: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 367: Security schedule longer than 8 hours was split into regular duty and overtime.\nRow 368: Security schedule longer than 8 hours was split into regular duty and overtime.\n--- OT Details ---\nRow 2 (2026-07-16): OT request #1\nRow 3 (2026-07-17): OT request #2\nRow 4 (2026-07-18): OT request #3\nRow 5 (2026-07-19): OT request #4\nRow 6 (2026-07-20): OT request #5\nRow 7 (2026-07-21): OT request #6\nRow 8 (2026-07-22): OT request #7\nRow 9 (2026-07-23): OT request #8\nRow 10 (2026-07-25): OT request #9\nRow 11 (2026-07-26): OT request #10\nRow 12 (2026-07-27): OT request #11\nRow 13 (2026-07-29): OT request #12\nRow 14 (2026-07-30): OT request #13\nRow 15 (2026-07-31): OT request #14\nRow 16 (2026-07-16): OT request #15\nRow 17 (2026-07-17): OT request #16\nRow 18 (2026-07-18): OT request #17\nRow 19 (2026-07-19): OT request #18\nRow 20 (2026-07-21): OT request #19\nRow 21 (2026-07-22): OT request #20\nRow 22 (2026-07-23): OT request #21\nRow 23 (2026-07-24): OT request #22\nRow 24 (2026-07-25): OT request #23\nRow 25 (2026-07-26): OT request #24\nRow 26 (2026-07-27): OT request #25\nRow 27 (2026-07-28): OT request #26\nRow 28 (2026-07-29): OT request #27\nRow 29 (2026-07-30): OT request #28\nRow 30 (2026-07-16): OT request #29\nRow 31 (2026-07-17): OT request #30\nRow 32 (2026-07-18): OT request #31\nRow 33 (2026-07-20): OT request #32\nRow 34 (2026-07-21): OT request #33\nRow 35 (2026-07-22): OT request #34\nRow 36 (2026-07-23): OT request #35\nRow 37 (2026-07-24): OT request #36\nRow 38 (2026-07-25): OT request #37\nRow 39 (2026-07-26): OT request #38\nRow 40 (2026-07-27): OT request #39\nRow 41 (2026-07-28): OT request #40\nRow 42 (2026-07-29): OT request #41\nRow 43 (2026-07-30): OT request #42\nRow 44 (2026-07-31): OT request #43\nRow 45 (2026-07-16): OT request #44\nRow 46 (2026-07-17): OT request #45\nRow 47 (2026-07-18): OT request #46\nRow 48 (2026-07-19): OT request #47\nRow 49 (2026-07-20): OT request #48\nRow 50 (2026-07-21): OT request #49\nRow 51 (2026-07-22): OT request #50\nRow 52 (2026-07-23): OT request #51\nRow 53 (2026-07-24): OT request #52\nRow 54 (2026-07-25): OT request #53\nRow 55 (2026-07-26): OT request #54\nRow 56 (2026-07-27): OT request #55\nRow 57 (2026-07-28): OT request #56\nRow 58 (2026-07-30): OT request #57\nRow 59 (2026-07-31): OT request #58\nRow 60 (2026-07-16): OT request #59\nRow 61 (2026-07-17): OT request #60\nRow 62 (2026-07-18): OT request #61\nRow 63 (2026-07-19): OT request #62\nRow 64 (2026-07-20): OT request #63\nRow 65 (2026-07-21): OT request #64\nRow 66 (2026-07-22): OT request #65\nRow 67 (2026-07-23): OT request #66\nRow 68 (2026-07-25): OT request #67\nRow 69 (2026-07-26): OT request #68\nRow 70 (2026-07-27): OT request #69\nRow 71 (2026-07-28): OT request #70\nRow 72 (2026-07-29): OT request #71\nRow 73 (2026-07-30): OT request #72\nRow 74 (2026-07-31): OT request #73\nRow 75 (2026-07-16): OT request #74\nRow 76 (2026-07-17): OT request #75\nRow 77 (2026-07-18): OT request #76\nRow 78 (2026-07-19): OT request #77\nRow 79 (2026-07-20): OT request #78\nRow 80 (2026-07-21): OT request #79\nRow 81 (2026-07-23): OT request #80\nRow 82 (2026-07-24): OT request #81\nRow 83 (2026-07-25): OT request #82\nRow 84 (2026-07-26): OT request #83\nRow 85 (2026-07-27): OT request #84\nRow 86 (2026-07-29): OT request #85\nRow 87 (2026-07-30): OT request #86\nRow 88 (2026-07-31): OT request #87\nRow 89 (2026-07-31): OT request #88\nRow 90 (2026-07-16): OT request #89\nRow 91 (2026-07-17): OT request #90\nRow 92 (2026-07-18): OT request #91\nRow 93 (2026-07-19): OT request #92\nRow 94 (2026-07-20): OT request #93\nRow 95 (2026-07-21): OT request #94\nRow 96 (2026-07-22): OT request #95\nRow 97 (2026-07-23): OT request #96\nRow 98 (2026-07-24): OT request #97\nRow 99 (2026-07-25): OT request #98\nRow 100 (2026-07-26): OT request #99\nRow 101 (2026-07-27): OT request #100\nRow 102 (2026-07-28): OT request #101\nRow 103 (2026-07-29): OT request #102\nRow 104 (2026-07-31): OT request #103\nRow 105 (2026-07-16): OT request #104\nRow 106 (2026-07-17): OT request #105\nRow 107 (2026-07-18): OT request #106\nRow 108 (2026-07-19): OT request #107\nRow 109 (2026-07-20): OT request #108\nRow 110 (2026-07-21): OT request #109\nRow 111 (2026-07-23): OT request #110\nRow 112 (2026-07-24): OT request #111\nRow 113 (2026-07-25): OT request #112\nRow 114 (2026-07-26): OT request #113\nRow 115 (2026-07-27): OT request #114\nRow 116 (2026-07-28): OT request #115\nRow 117 (2026-07-29): OT request #116\nRow 118 (2026-07-30): OT request #117\nRow 119 (2026-07-31): OT request #118\nRow 120 (2026-07-16): OT request #119\nRow 121 (2026-07-18): OT request #120\nRow 122 (2026-07-19): OT request #121\nRow 123 (2026-07-20): OT request #122\nRow 124 (2026-07-21): OT request #123\nRow 125 (2026-07-22): OT request #124\nRow 126 (2026-07-23): OT request #125\nRow 127 (2026-07-24): OT request #126\nRow 128 (2026-07-25): OT request #127\nRow 129 (2026-07-26): OT request #128\nRow 130 (2026-07-27): OT request #129\nRow 131 (2026-07-28): OT request #130\nRow 132 (2026-07-29): OT request #131\nRow 133 (2026-07-30): OT request #132\nRow 134 (2026-07-31): OT request #133\nRow 135 (2026-07-16): OT request #134\nRow 136 (2026-07-17): OT request #135\nRow 137 (2026-07-18): OT request #136\nRow 138 (2026-07-19): OT request #137\nRow 139 (2026-07-20): OT request #138\nRow 140 (2026-07-21): OT request #139\nRow 141 (2026-07-22): OT request #140\nRow 142 (2026-07-24): OT request #141\nRow 143 (2026-07-25): OT request #142\nRow 144 (2026-07-26): OT request #143\nRow 145 (2026-07-27): OT request #144\nRow 146 (2026-07-28): OT request #145\nRow 147 (2026-07-29): OT request #146\nRow 148 (2026-07-30): OT request #147\nRow 149 (2026-07-31): OT request #148\nRow 150 (2026-07-16): OT request #149\nRow 151 (2026-07-17): OT request #150\nRow 152 (2026-07-18): OT request #151\nRow 153 (2026-07-21): OT request #152\nRow 154 (2026-07-22): OT request #153\nRow 155 (2026-07-23): OT request #154\nRow 156 (2026-07-24): OT request #155\nRow 157 (2026-07-25): OT request #156\nRow 158 (2026-07-26): OT request #157\nRow 159 (2026-07-27): OT request #158\nRow 160 (2026-07-28): OT request #159\nRow 161 (2026-07-29): OT request #160\nRow 162 (2026-07-30): OT request #161\nRow 163 (2026-07-31): OT request #162\nRow 164 (2026-07-16): OT request #163\nRow 165 (2026-07-17): OT request #164\nRow 166 (2026-07-18): OT request #165\nRow 167 (2026-07-19): OT request #166\nRow 168 (2026-07-20): OT request #167\nRow 169 (2026-07-22): OT request #168\nRow 170 (2026-07-23): OT request #169\nRow 171 (2026-07-24): OT request #170\nRow 172 (2026-07-25): OT request #171\nRow 173 (2026-07-26): OT request #172\nRow 174 (2026-07-27): OT request #173\nRow 175 (2026-07-28): OT request #174\nRow 176 (2026-07-29): OT request #175\nRow 177 (2026-07-30): OT request #176\nRow 178 (2026-07-31): OT request #177\nRow 179 (2026-07-17): OT request #178\nRow 180 (2026-07-18): OT request #179\nRow 181 (2026-07-19): OT request #180\nRow 182 (2026-07-20): OT request #181\nRow 183 (2026-07-21): OT request #182\nRow 184 (2026-07-22): OT request #183\nRow 185 (2026-07-23): OT request #184\nRow 186 (2026-07-24): OT request #185\nRow 187 (2026-07-25): OT request #186\nRow 188 (2026-07-26): OT request #187\nRow 189 (2026-07-27): OT request #188\nRow 190 (2026-07-28): OT request #189\nRow 191 (2026-07-29): OT request #190\nRow 192 (2026-07-30): OT request #191\nRow 193 (2026-07-31): OT request #192\nRow 194 (2026-07-16): OT request #193\nRow 195 (2026-07-19): OT request #194\nRow 196 (2026-07-20): OT request #195\nRow 197 (2026-07-21): OT request #196\nRow 198 (2026-07-22): OT request #197\nRow 199 (2026-07-23): OT request #198\nRow 200 (2026-07-24): OT request #199\nRow 201 (2026-07-25): OT request #200\nRow 202 (2026-07-26): OT request #201\nRow 203 (2026-07-27): OT request #202\nRow 204 (2026-07-28): OT request #203\nRow 205 (2026-07-29): OT request #204\nRow 206 (2026-07-30): OT request #205\nRow 207 (2026-07-31): OT request #206\nRow 208 (2026-07-16): OT request #207\nRow 209 (2026-07-17): OT request #208\nRow 210 (2026-07-18): OT request #209\nRow 211 (2026-07-19): OT request #210\nRow 212 (2026-07-20): OT request #211\nRow 213 (2026-07-22): OT request #212\nRow 214 (2026-07-23): OT request #213\nRow 215 (2026-07-24): OT request #214\nRow 216 (2026-07-25): OT request #215\nRow 217 (2026-07-27): OT request #216\nRow 218 (2026-07-28): OT request #217\nRow 219 (2026-07-29): OT request #218\nRow 220 (2026-07-30): OT request #219\nRow 221 (2026-07-31): OT request #220\nRow 222 (2026-07-16): OT request #221\nRow 223 (2026-07-17): OT request #222\nRow 224 (2026-07-18): OT request #223\nRow 225 (2026-07-19): OT request #224\nRow 226 (2026-07-20): OT request #225\nRow 227 (2026-07-21): OT request #226\nRow 228 (2026-07-22): OT request #227\nRow 229 (2026-07-23): OT request #228\nRow 230 (2026-07-24): OT request #229\nRow 231 (2026-07-26): OT request #230\nRow 232 (2026-07-27): OT request #231\nRow 233 (2026-07-28): OT request #232\nRow 234 (2026-07-29): OT request #233\nRow 235 (2026-07-30): OT request #234\nRow 236 (2026-07-31): OT request #235\nRow 237 (2026-07-16): OT request #236\nRow 238 (2026-07-17): OT request #237\nRow 239 (2026-07-18): OT request #238\nRow 240 (2026-07-19): OT request #239\nRow 241 (2026-07-20): OT request #240\nRow 242 (2026-07-21): OT request #241\nRow 243 (2026-07-22): OT request #242\nRow 244 (2026-07-23): OT request #243\nRow 245 (2026-07-24): OT request #244\nRow 246 (2026-07-25): OT request #245\nRow 247 (2026-07-26): OT request #246\nRow 248 (2026-07-27): OT request #247\nRow 249 (2026-07-28): OT request #248\nRow 250 (2026-07-30): OT request #249\nRow 251 (2026-07-31): OT request #250\nRow 252 (2026-07-16): OT request #251\nRow 253 (2026-07-17): OT request #252\nRow 254 (2026-07-18): OT request #253\nRow 255 (2026-07-19): OT request #254\nRow 256 (2026-07-20): OT request #255\nRow 257 (2026-07-21): OT request #256\nRow 258 (2026-07-22): OT request #257\nRow 259 (2026-07-23): OT request #258\nRow 260 (2026-07-24): OT request #259\nRow 261 (2026-07-25): OT request #260\nRow 262 (2026-07-26): OT request #261\nRow 263 (2026-07-28): OT request #262\nRow 264 (2026-07-29): OT request #263\nRow 265 (2026-07-30): OT request #264\nRow 266 (2026-07-31): OT request #265\nRow 267 (2026-07-31): OT request #266\nRow 268 (2026-07-16): OT request #267\nRow 269 (2026-07-17): OT request #268\nRow 270 (2026-07-18): OT request #269\nRow 271 (2026-07-19): OT request #270\nRow 272 (2026-07-20): OT request #271\nRow 273 (2026-07-21): OT request #272\nRow 274 (2026-07-22): OT request #273\nRow 275 (2026-07-23): OT request #274\nRow 276 (2026-07-24): OT request #275\nRow 277 (2026-07-25): OT request #276\nRow 278 (2026-07-26): OT request #277\nRow 279 (2026-07-27): OT request #278\nRow 280 (2026-07-28): OT request #279\nRow 281 (2026-07-29): OT request #280\nRow 282 (2026-07-31): OT request #281\nRow 283 (2026-07-16): OT request #282\nRow 284 (2026-07-17): OT request #283\nRow 285 (2026-07-18): OT request #284\nRow 286 (2026-07-19): OT request #285\nRow 287 (2026-07-20): OT request #286\nRow 288 (2026-07-21): OT request #287\nRow 289 (2026-07-22): OT request #288\nRow 290 (2026-07-23): OT request #289\nRow 291 (2026-07-24): OT request #290\nRow 292 (2026-07-25): OT request #291\nRow 293 (2026-07-27): OT request #292\nRow 294 (2026-07-28): OT request #293\nRow 295 (2026-07-29): OT request #294\nRow 296 (2026-07-30): OT request #295\nRow 297 (2026-07-31): OT request #296\nRow 298 (2026-07-16): OT request #297\nRow 299 (2026-07-17): OT request #298\nRow 300 (2026-07-18): OT request #299\nRow 301 (2026-07-19): OT request #300\nRow 302 (2026-07-20): OT request #301\nRow 303 (2026-07-21): OT request #302\nRow 304 (2026-07-23): OT request #303\nRow 305 (2026-07-24): OT request #304\nRow 306 (2026-07-26): OT request #305\nRow 307 (2026-07-27): OT request #306\nRow 308 (2026-07-28): OT request #307\nRow 309 (2026-07-29): OT request #308\nRow 310 (2026-07-30): OT request #309\nRow 311 (2026-07-31): OT request #310\nRow 312 (2026-07-16): OT request #311\nRow 313 (2026-07-17): OT request #312\nRow 314 (2026-07-18): OT request #313\nRow 315 (2026-07-19): OT request #314\nRow 316 (2026-07-20): OT request #315\nRow 317 (2026-07-21): OT request #316\nRow 318 (2026-07-22): OT request #317\nRow 319 (2026-07-23): OT request #318\nRow 320 (2026-07-24): OT request #319\nRow 321 (2026-07-25): OT request #320\nRow 322 (2026-07-26): OT request #321\nRow 323 (2026-07-28): OT request #322\nRow 324 (2026-07-29): OT request #323\nRow 325 (2026-07-30): OT request #324\nRow 326 (2026-07-17): OT request #325\nRow 327 (2026-07-18): OT request #326\nRow 328 (2026-07-19): OT request #327\nRow 329 (2026-07-20): OT request #328\nRow 330 (2026-07-21): OT request #329\nRow 331 (2026-07-22): OT request #330\nRow 332 (2026-07-23): OT request #331\nRow 333 (2026-07-24): OT request #332\nRow 334 (2026-07-25): OT request #333\nRow 335 (2026-07-26): OT request #334\nRow 336 (2026-07-27): OT request #335\nRow 337 (2026-07-28): OT request #336\nRow 338 (2026-07-29): OT request #337\nRow 339 (2026-07-30): OT request #338\nRow 340 (2026-07-16): OT request #339\nRow 341 (2026-07-17): OT request #340\nRow 342 (2026-07-19): OT request #341\nRow 343 (2026-07-20): OT request #342\nRow 344 (2026-07-21): OT request #343\nRow 345 (2026-07-22): OT request #344\nRow 346 (2026-07-23): OT request #345\nRow 347 (2026-07-24): OT request #346\nRow 348 (2026-07-25): OT request #347\nRow 349 (2026-07-26): OT request #348\nRow 350 (2026-07-27): OT request #349\nRow 351 (2026-07-28): OT request #350\nRow 352 (2026-07-29): OT request #351\nRow 353 (2026-07-30): OT request #352\nRow 354 (2026-07-31): OT request #353\nRow 355 (2026-07-16): OT request #354\nRow 356 (2026-07-17): OT request #355\nRow 357 (2026-07-18): OT request #356\nRow 358 (2026-07-19): OT request #357\nRow 359 (2026-07-20): OT request #358\nRow 360 (2026-07-21): OT request #359\nRow 361 (2026-07-22): OT request #360\nRow 362 (2026-07-24): OT request #361\nRow 363 (2026-07-25): OT request #362\nRow 364 (2026-07-26): OT request #363\nRow 365 (2026-07-27): OT request #364\nRow 366 (2026-07-28): OT request #365\nRow 367 (2026-07-29): OT request #366\nRow 368 (2026-07-30): OT request #367\nApproval Periods Reset: 0\nApproved Day-Off Swaps Reapplied: 0\nK40 Duty Devices Checked: 2\nK40 Duty Access Blocked: 0\nK40 Duty Access Restored: 0\nK40 Warning Names Applied: 0\nK40 Names Restored: 0\nK40 Duty Refresh Failed Actions: 20\nK40 Duty Refresh Skipped: 0','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:08:57'),
(215,6,'Attendance Submitted by Agency','Agency ID: 2\nBuilding ID: 1\nRange: 2026-07-16 to 2026-07-31\nTimesheets: 0\nSchedule Rows: 367','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 14:14:51'),
(216,1,'create','User created\nUser ID: 7\nEmail: pdimabuyu2@gmail.com\nUsername: sechead\nRole: security_head\nAgency ID: NULL\nBuilding ID: 1\nBuilding IDs: 1,2,3,4','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 15:20:38'),
(217,7,'login','User logged in\nUsername: sechead\nRole: security_head','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 15:26:43'),
(218,7,'password_change','User changed password after first login\nUsername: sechead','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 15:26:56'),
(219,7,'Attendance Approved by Security Head','Agency ID: 2\nBuilding ID: 1\nRange: 2026-07-16 to 2026-07-31\nImported OT Auto-Approved: 367\nRemarks: Schedule reviewed and verified. All employee shifts, and deployment details are correct.','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 16:01:21'),
(220,2,'login_failed','Failed login attempt\nUsername: JDNSI_head','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 16:23:54'),
(221,2,'login_failed','Failed login attempt\nUsername: JDNSI_head','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 16:24:29'),
(222,1,'create','User created\nUser ID: 8\nEmail: cabelance20@gmail.com\nUsername: JDNSI_BUHEAD\nRole: bu_head\nAgency ID: NULL\nBuilding ID: 1\nBuilding IDs: 1','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 16:26:19'),
(223,8,'login_failed','Failed login attempt\nUsername: JDNSI_BUHEAD','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 16:26:36'),
(224,8,'login_failed','Failed login attempt\nUsername: JDNSI_BUHEAD','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 16:26:49'),
(225,8,'login_failed','Failed login attempt\nUsername: JDNSI_BUHEAD','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 16:26:55'),
(226,1,'update','User updated\nUser ID: 8\nEmail: cabelance20@gmail.com\nUsername: JDNSI_BUHEAD\nRole: bu_head\nAgency ID: NULL\nBuilding ID: 1\nBuilding IDs: 1','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 16:27:05'),
(227,8,'login_failed','Failed login attempt\nUsername: JDNSI_BUHEAD','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 16:27:12'),
(228,8,'login','User logged in\nUsername: JDNSI_BUHEAD\nRole: bu_head','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 16:27:32'),
(229,8,'password_change','User changed password after first login\nUsername: JDNSI_BUHEAD','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 16:27:49'),
(230,8,'Schedule Approved by BU Head','Agency ID: 2\nBuilding ID: 1\nRange: 2026-07-16 to 2026-07-31\nImported OT Auto-Approved: 367\nRemarks: Schedule reviewed and verified. All employee shifts, and deployment details are correct.','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 16:28:38'),
(231,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 18\nUID: 32\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-15 16:48:42\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 16:49:32'),
(232,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 14\nUID: 33\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-15 16:50:14\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 16:51:05'),
(233,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 14\nUID: 33\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-15 16:50:29\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 16:51:20'),
(234,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 14\nUID: 33\nUID Source: manual\nFinger: 6\nDevice Time: 2026-07-15 16:53:00\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 16:53:51'),
(235,1,'Biometrics Remote Enrollment Started','Device ID: 1\nDevice Name: Admin 2\nEmployee ID: 14\nUID: 33\nUID Source: manual\nFinger: 5\nDevice Time: 2026-07-15 16:54:21\nConnection: php-socket-library-tcp','27.110.197.44','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 16:55:12'),
(236,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 20:00:46'),
(237,1,'Biometrics Admin Locked','Device ID: 1\nDevice Name: Admin 2\nAdmin ID: ADM-001\nDevice UID: 65000\nDevice Time: 2026-07-15 20:06:24\nConnection: php-socket-library-tcp','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 20:07:08'),
(238,7,'login','User logged in\nUsername: sechead\nRole: security_head','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-15 22:03:42'),
(239,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 08:31:11'),
(240,1,'logout','User logged out\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 10:13:48'),
(241,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 10:13:55'),
(242,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 14:29:03'),
(243,1,'update','User updated\nUser ID: 5\nEmail: reginefercol17@gmail.com\nUsername: Regine Fercol\nRole: agency\nAgency ID: 1\nBuilding ID: NULL\nBuilding IDs: NULL','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 14:30:48'),
(244,1,'create','User created\nUser ID: 9\nEmail: glocke_2002@yahoo.com\nUsername: Gemmabel Guerra\nRole: agency\nAgency ID: 1\nBuilding ID: NULL\nBuilding IDs: NULL','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 14:32:44'),
(245,1,'create','User created\nUser ID: 10\nEmail: rlynreyes.glocke@gmail.com\nUsername: Rlyn Reyes\nRole: agency\nAgency ID: 1\nBuilding ID: NULL\nBuilding IDs: NULL','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 14:33:14'),
(246,1,'create','User created\nUser ID: 11\nEmail: chelbasilio05@yahoo.com\nUsername: Raichel Bulanadi\nRole: agency\nAgency ID: 3\nBuilding ID: NULL\nBuilding IDs: NULL','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 14:33:52'),
(247,1,'create','User created\nUser ID: 12\nEmail: gssc003042011@gmail.com\nUsername: Nicole Demate\nRole: agency\nAgency ID: 2\nBuilding ID: NULL\nBuilding IDs: NULL','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 14:50:05'),
(248,1,'create','User created\nUser ID: 13\nEmail: bantayansf@yahoo.com\nUsername: Josefina Paminna\nRole: agency\nAgency ID: 3\nBuilding ID: NULL\nBuilding IDs: NULL','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 14:53:23'),
(249,1,'logout','User logged out\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 15:05:24'),
(250,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 15:07:11'),
(251,1,'Biometrics Admin Unlock Failed','Device ID: 3\nDevice Name: 4th Floor\nIP: 192.168.2.242:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 15:08:08'),
(252,1,'Biometrics Admin Unlock Failed','Device ID: 3\nDevice Name: 4th Floor\nIP: 192.168.2.242:4370\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 15:08:25'),
(253,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:02:28'),
(254,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:02:28'),
(255,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:02:28'),
(256,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:02:28'),
(257,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:02:41'),
(258,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:02:41'),
(259,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:02:41'),
(260,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:02:41'),
(261,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:02:55'),
(262,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:02:55'),
(263,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:02:55'),
(264,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:02:55'),
(265,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:03:08'),
(266,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:03:08'),
(267,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:03:08'),
(268,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:03:08'),
(269,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:03:32'),
(270,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:03:32'),
(271,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:03:32'),
(272,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:03:32'),
(273,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:03:56'),
(274,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:03:56'),
(275,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:03:56'),
(276,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:03:56'),
(277,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:04:10'),
(278,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:04:10'),
(279,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:04:10'),
(280,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:04:10'),
(281,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:04:23'),
(282,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:04:23'),
(283,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:04:23'),
(284,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:04:23'),
(285,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:04:37'),
(286,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:04:37'),
(287,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:04:37'),
(288,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:04:37'),
(289,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:04:55'),
(290,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:04:55'),
(291,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:04:55'),
(292,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:04:55'),
(293,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:05:08'),
(294,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:05:08'),
(295,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:05:08'),
(296,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:05:08'),
(297,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:05:22'),
(298,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:05:22'),
(299,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:05:22'),
(300,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:05:22'),
(301,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:05:35'),
(302,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:05:35'),
(303,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:05:35'),
(304,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:05:35'),
(305,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:05:49'),
(306,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:05:49'),
(307,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:05:49'),
(308,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:05:49'),
(309,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:06:02'),
(310,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:06:02'),
(311,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:06:02'),
(312,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:06:02'),
(313,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:06:16'),
(314,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:06:16'),
(315,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:06:16'),
(316,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:06:16'),
(317,1,'Attendance Realtime Enrollment Push','Scope: All active devices\nBuilding ID: 1\nSource Device ID: 1\nReplicated Writes: 0\nFailed Writes: 0\nDevice Failures: 2\nMessage: Admin 2 enrollment push completed. Scope: all active devices. Push date: 2026-07-16. Target devices: 2. Eligible employees: 27. Replicated writes: 0. Failed writes: 0. Device failures: 2. Skipped unassigned: 7. Skipped conflicts: 0. Skipped no templates: 0. Skipped no targets: 0. Invalid users: 0.','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:16:10'),
(318,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:16:10'),
(319,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:16:10'),
(320,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:16:10'),
(321,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:16:10'),
(322,1,'Attendance Realtime Enrollment Push','Scope: All active devices\nBuilding ID: 1\nSource Device ID: 1\nReplicated Writes: 0\nFailed Writes: 0\nDevice Failures: 2\nMessage: Admin 2 enrollment push completed. Scope: all active devices. Push date: 2026-07-16. Target devices: 2. Eligible employees: 27. Replicated writes: 0. Failed writes: 0. Device failures: 2. Skipped unassigned: 7. Skipped conflicts: 0. Skipped no templates: 0. Skipped no targets: 0. Invalid users: 0.','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:26:10'),
(323,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:26:10'),
(324,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:26:10'),
(325,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:26:10'),
(326,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:26:10'),
(327,1,'Attendance Realtime Enrollment Push','Scope: All active devices\nBuilding ID: 1\nSource Device ID: 1\nReplicated Writes: 0\nFailed Writes: 0\nDevice Failures: 2\nMessage: Admin 2 enrollment push completed. Scope: all active devices. Push date: 2026-07-16. Target devices: 2. Eligible employees: 27. Replicated writes: 0. Failed writes: 0. Device failures: 2. Skipped unassigned: 7. Skipped conflicts: 0. Skipped no templates: 0. Skipped no targets: 0. Invalid users: 0.','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:36:30'),
(328,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:36:30'),
(329,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:36:30'),
(330,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:36:30'),
(331,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','161.49.158.180','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 16:36:30'),
(332,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:23:49'),
(333,6,'login','User logged in\nUsername: Sophia Marquez\nRole: agency','120.28.81.114','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:24:05'),
(334,1,'logout','User logged out\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:27:17'),
(335,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:30:47'),
(336,1,'Attendance Realtime Enrollment Push','Scope: All active devices\nBuilding ID: 1\nSource Device ID: 1\nReplicated Writes: 0\nFailed Writes: 0\nDevice Failures: 2\nMessage: Admin 2 enrollment push completed. Scope: all active devices. Push date: 2026-07-16. Target devices: 2. Eligible employees: 27. Replicated writes: 0. Failed writes: 0. Device failures: 2. Skipped unassigned: 7. Skipped conflicts: 0. Skipped no templates: 0. Skipped no targets: 0. Invalid users: 0.','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:33:51'),
(337,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:33:51'),
(338,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:33:51'),
(339,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:33:51'),
(340,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:33:51'),
(341,1,'Attendance Realtime Enrollment Push','Scope: All active devices\nBuilding ID: 1\nSource Device ID: 1\nReplicated Writes: 0\nFailed Writes: 0\nDevice Failures: 2\nMessage: Admin 2 enrollment push completed. Scope: all active devices. Push date: 2026-07-16. Target devices: 2. Eligible employees: 27. Replicated writes: 0. Failed writes: 0. Device failures: 2. Skipped unassigned: 7. Skipped conflicts: 0. Skipped no templates: 0. Skipped no targets: 0. Invalid users: 0.','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:44:02'),
(342,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:44:02'),
(343,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:44:02'),
(344,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:44:02'),
(345,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:44:02'),
(346,1,'Attendance Realtime Enrollment Push','Scope: All active devices\nBuilding ID: 1\nSource Device ID: 1\nReplicated Writes: 0\nFailed Writes: 0\nDevice Failures: 2\nMessage: Admin 2 enrollment push completed. Scope: all active devices. Push date: 2026-07-16. Target devices: 2. Eligible employees: 27. Replicated writes: 0. Failed writes: 0. Device failures: 2. Skipped unassigned: 7. Skipped conflicts: 0. Skipped no templates: 0. Skipped no targets: 0. Invalid users: 0.','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:54:14'),
(347,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:54:14'),
(348,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:54:14'),
(349,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:54:14'),
(350,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:54:14'),
(351,1,'logout','User logged out\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:56:47'),
(352,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 17:59:39'),
(353,1,'Attendance Realtime Enrollment Push','Scope: All active devices\nBuilding ID: 1\nSource Device ID: 1\nReplicated Writes: 0\nFailed Writes: 0\nDevice Failures: 2\nMessage: Admin 2 enrollment push completed. Scope: all active devices. Push date: 2026-07-16. Target devices: 2. Eligible employees: 27. Replicated writes: 0. Failed writes: 0. Device failures: 2. Skipped unassigned: 7. Skipped conflicts: 0. Skipped no templates: 0. Skipped no targets: 0. Invalid users: 0.','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:09:39'),
(354,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:09:39'),
(355,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:09:39'),
(356,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:09:39'),
(357,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:09:39'),
(358,1,'Attendance Realtime Enrollment Push','Scope: All active devices\nBuilding ID: 1\nSource Device ID: 1\nReplicated Writes: 0\nFailed Writes: 0\nDevice Failures: 2\nMessage: Admin 2 enrollment push completed. Scope: all active devices. Push date: 2026-07-16. Target devices: 2. Eligible employees: 27. Replicated writes: 0. Failed writes: 0. Device failures: 2. Skipped unassigned: 7. Skipped conflicts: 0. Skipped no templates: 0. Skipped no targets: 0. Invalid users: 0.','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:19:50'),
(359,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:19:50'),
(360,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:19:50'),
(361,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:19:50'),
(362,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:19:50'),
(363,1,'Attendance Realtime Enrollment Push','Scope: All active devices\nBuilding ID: 1\nSource Device ID: 1\nReplicated Writes: 0\nFailed Writes: 0\nDevice Failures: 2\nMessage: Admin 2 enrollment push completed. Scope: all active devices. Push date: 2026-07-16. Target devices: 2. Eligible employees: 27. Replicated writes: 0. Failed writes: 0. Device failures: 2. Skipped unassigned: 7. Skipped conflicts: 0. Skipped no templates: 0. Skipped no targets: 0. Invalid users: 0.','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:30:08'),
(364,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:30:08'),
(365,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:30:08'),
(366,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:30:08'),
(367,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:30:08'),
(368,1,'Attendance Realtime Enrollment Push','Scope: All active devices\nBuilding ID: 1\nSource Device ID: 1\nReplicated Writes: 0\nFailed Writes: 0\nDevice Failures: 2\nMessage: Admin 2 enrollment push completed. Scope: all active devices. Push date: 2026-07-16. Target devices: 2. Eligible employees: 27. Replicated writes: 0. Failed writes: 0. Device failures: 2. Skipped unassigned: 7. Skipped conflicts: 0. Skipped no templates: 0. Skipped no targets: 0. Invalid users: 0.','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:40:30'),
(369,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:40:30'),
(370,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:40:30'),
(371,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:40:30'),
(372,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:40:30'),
(373,3,'login','User logged in\nUsername: JDNSI_finance\nRole: finance','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:42:45'),
(374,1,'Attendance Realtime Enrollment Push','Scope: All active devices\nBuilding ID: 1\nSource Device ID: 1\nReplicated Writes: 0\nFailed Writes: 0\nDevice Failures: 2\nMessage: Admin 2 enrollment push completed. Scope: all active devices. Push date: 2026-07-16. Target devices: 2. Eligible employees: 27. Replicated writes: 0. Failed writes: 0. Device failures: 2. Skipped unassigned: 7. Skipped conflicts: 0. Skipped no templates: 0. Skipped no targets: 0. Invalid users: 0.','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:50:57'),
(375,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:50:57'),
(376,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:50:57'),
(377,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:50:57'),
(378,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 18:50:57'),
(379,1,'logout','User logged out\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 19:06:28'),
(380,1,'Attendance Realtime Enrollment Push','Scope: All active devices\nBuilding ID: 1\nSource Device ID: 1\nReplicated Writes: 0\nFailed Writes: 0\nDevice Failures: 2\nMessage: Admin 2 enrollment push completed. Scope: all active devices. Push date: 2026-07-16. Target devices: 2. Eligible employees: 27. Replicated writes: 0. Failed writes: 0. Device failures: 2. Skipped unassigned: 7. Skipped conflicts: 0. Skipped no templates: 0. Skipped no targets: 0. Invalid users: 0.','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 19:10:12'),
(381,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 19:10:12'),
(382,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 19:10:12'),
(383,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 19:10:12'),
(384,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 19:10:12'),
(385,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 19:28:42'),
(386,1,'logout','User logged out\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 19:28:46'),
(387,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 19:33:48'),
(388,1,'Attendance Realtime Enrollment Push','Scope: All active devices\nBuilding ID: 1\nSource Device ID: 1\nReplicated Writes: 0\nFailed Writes: 0\nDevice Failures: 2\nMessage: Admin 2 enrollment push completed. Scope: all active devices. Push date: 2026-07-16. Target devices: 2. Eligible employees: 27. Replicated writes: 0. Failed writes: 0. Device failures: 2. Skipped unassigned: 7. Skipped conflicts: 0. Skipped no templates: 0. Skipped no targets: 0. Invalid users: 0.','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 19:38:57'),
(389,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 19:38:57'),
(390,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 19:38:57'),
(391,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 19:38:57'),
(392,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 19:38:57'),
(393,1,'login','User logged in\nUsername: JDNSI_system_admin\nRole: admin','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 20:48:29'),
(394,1,'Biometrics Admin Unlocked','Device ID: 1\nDevice Name: Admin 2\nIP: 192.168.0.233:4370\nDevice Time: 2026-07-16 20:53:27\nConnection: php-socket-library-tcp','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 20:54:09'),
(395,1,'Biometrics Admin Locked','Device ID: 1\nDevice Name: Admin 2\nAdmin ID: ADM-001\nDevice UID: 65000\nDevice Time: 2026-07-16 20:53:43\nConnection: php-socket-library-tcp','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 20:54:27'),
(396,1,'Attendance Realtime Enrollment Push','Scope: All active devices\nBuilding ID: 1\nSource Device ID: 1\nReplicated Writes: 0\nFailed Writes: 0\nDevice Failures: 2\nMessage: Admin 2 enrollment push completed. Scope: all active devices. Push date: 2026-07-16. Target devices: 2. Eligible employees: 27. Replicated writes: 0. Failed writes: 0. Device failures: 2. Skipped unassigned: 7. Skipped conflicts: 0. Skipped no templates: 0. Skipped no targets: 0. Invalid users: 0.','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 20:58:50'),
(397,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 20:58:50'),
(398,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 20:58:50'),
(399,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 20:58:50'),
(400,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 20:58:50'),
(401,1,'Attendance Realtime Enrollment Push','Scope: All active devices\nBuilding ID: 1\nSource Device ID: 1\nReplicated Writes: 0\nFailed Writes: 0\nDevice Failures: 2\nMessage: Admin 2 enrollment push completed. Scope: all active devices. Push date: 2026-07-16. Target devices: 2. Eligible employees: 27. Replicated writes: 0. Failed writes: 0. Device failures: 2. Skipped unassigned: 7. Skipped conflicts: 0. Skipped no templates: 0. Skipped no targets: 0. Invalid users: 0.','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:09:39'),
(403,1,'Attendance K40 Access Block Failed','Device ID: 2\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:09:39'),
(404,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:09:39'),
(405,1,'Attendance K40 Warning Name Failed','Device ID: 2\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:09:39'),
(406,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:30'),
(407,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:30'),
(408,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 1\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:30'),
(409,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 2\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:30'),
(410,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:30'),
(411,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:30'),
(412,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 1\nRestored Name: Lance Cabe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:30'),
(413,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 2\nRestored Name: John Doe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:30'),
(414,1,'Attendance Realtime Sync','Device: 192.168.0.233:4370\nDevice ID: 1\nFetched: 73\nInserted: 23\nRemapped Existing: 0\nDuplicates/Skipped: 50\nUnmapped UIDs: 0\nValidation: realtime timesheet refresh\nDevice Time: 2026-07-16 21:17:56\nServer Time: 2026-07-16 21:18:42\nClock Drift Minutes: 0\nLatest Device Log: 2026-07-16 21:05:44','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:42'),
(415,1,'Attendance Realtime Timesheets Generated','Agency ID: 2\nRange: 2026-07-15 to 2026-07-17\nGenerated: 41\nEmployees: 27','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:42'),
(416,1,'Attendance Realtime Enrollment Push Failed','Scope: All active devices\nBuilding ID: 4\nSource Device ID: 3\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(417,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 7\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(418,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(419,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 28\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(420,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 22\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(421,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 24\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(422,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 10\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(423,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(424,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 12\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(425,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 19\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(426,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 7\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(427,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(428,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 28\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(429,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 22\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(430,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 24\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(431,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 10\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(432,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(433,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 12\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(434,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 19\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:18:47'),
(435,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:02'),
(436,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:02'),
(437,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 1\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:02'),
(438,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 2\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:02'),
(439,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:02'),
(440,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:02'),
(441,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 1\nRestored Name: Lance Cabe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:02'),
(442,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 2\nRestored Name: John Doe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:02'),
(443,1,'Attendance Realtime Enrollment Push Failed','Scope: All active devices\nBuilding ID: 4\nSource Device ID: 3\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(444,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 7\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(445,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(446,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 28\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(447,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 22\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(448,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 24\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(449,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 10\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(450,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(451,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 12\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(452,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 19\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(453,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 7\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(454,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(455,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 28\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(456,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 22\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(457,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 24\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(458,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 10\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(459,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(460,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 12\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(461,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 19\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:20'),
(462,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:35'),
(463,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:35'),
(464,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 1\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:35'),
(465,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 2\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:35'),
(466,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:35'),
(467,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:35'),
(468,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 1\nRestored Name: Lance Cabe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:35'),
(469,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 2\nRestored Name: John Doe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:35'),
(470,1,'Attendance Realtime Enrollment Push Failed','Scope: All active devices\nBuilding ID: 4\nSource Device ID: 3\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(471,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 7\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(472,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(473,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 28\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(474,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 22\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(475,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 24\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(476,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 10\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(477,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(478,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 12\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(479,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 19\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(480,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 7\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(481,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(482,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 28\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(483,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 22\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(484,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 24\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(485,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 10\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(486,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(487,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 12\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(488,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 19\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:19:52'),
(489,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:20:07'),
(490,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:20:07'),
(491,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 1\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:20:07'),
(492,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 2\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:20:07'),
(493,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:20:07'),
(494,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:20:07'),
(495,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 1\nRestored Name: Lance Cabe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:20:07'),
(496,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 2\nRestored Name: John Doe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:20:07'),
(497,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:37'),
(498,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:37'),
(499,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 1\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:37'),
(500,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 2\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:37'),
(501,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:37'),
(502,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:37'),
(503,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 1\nRestored Name: Lance Cabe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:37'),
(504,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 2\nRestored Name: John Doe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:37'),
(505,1,'Attendance Realtime Enrollment Push Failed','Scope: All active devices\nBuilding ID: 4\nSource Device ID: 3\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(506,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 7\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(507,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(508,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 28\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(509,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 22\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(510,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 24\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(511,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 10\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(512,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(513,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 12\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(514,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 19\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(515,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 7\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(516,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(517,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 28\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(518,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 22\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(519,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 24\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(520,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 10\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(521,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(522,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 12\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(523,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 19\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:21:53'),
(524,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:09'),
(525,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:09'),
(526,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 1\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:09'),
(527,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 2\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:09'),
(528,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:09'),
(529,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:09'),
(530,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 1\nRestored Name: Lance Cabe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:09'),
(531,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 2\nRestored Name: John Doe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:09'),
(532,1,'Attendance Realtime Enrollment Push Failed','Scope: All active devices\nBuilding ID: 4\nSource Device ID: 3\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(533,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 7\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(534,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(535,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 28\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(536,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 22\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(537,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 24\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(538,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 10\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(539,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(540,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 12\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(541,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 19\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(542,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 7\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(543,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(544,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 28\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(545,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 22\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(546,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 24\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(547,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 10\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(548,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(549,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 12\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(550,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 19\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:27'),
(551,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:35'),
(552,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:35'),
(553,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 1\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:35'),
(554,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 2\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:35'),
(555,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:35'),
(556,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:35'),
(557,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 1\nRestored Name: Lance Cabe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:35'),
(558,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 2\nRestored Name: John Doe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:35'),
(559,1,'Attendance Realtime Enrollment Push Failed','Scope: All active devices\nBuilding ID: 4\nSource Device ID: 3\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(560,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 7\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(561,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(562,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 28\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(563,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 22\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(564,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 24\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(565,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 10\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(566,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(567,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 12\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(568,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 19\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(569,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 7\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(570,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(571,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 28\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(572,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 22\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(573,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 24\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(574,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 10\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(575,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(576,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 12\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(577,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 19\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:22:53'),
(578,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:09'),
(579,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:09'),
(580,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 1\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:09'),
(581,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 2\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:09'),
(582,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:09'),
(583,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:09'),
(584,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 1\nRestored Name: Lance Cabe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:09'),
(585,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 2\nRestored Name: John Doe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:09'),
(586,1,'Attendance Realtime Enrollment Push Failed','Scope: All active devices\nBuilding ID: 4\nSource Device ID: 3\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(587,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 7\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(588,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(589,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 28\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(590,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 22\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(591,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 24\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(592,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 10\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(593,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(594,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 12\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(595,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 19\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(596,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 7\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(597,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(598,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 28\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(599,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 22\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(600,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 24\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(601,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 10\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(602,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(603,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 12\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(604,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 19\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:26'),
(605,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:42'),
(606,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:42'),
(607,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 1\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:42'),
(608,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 2\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:42'),
(609,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:42'),
(610,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:42'),
(611,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 1\nRestored Name: Lance Cabe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:42'),
(612,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 2\nRestored Name: John Doe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:42'),
(613,1,'Attendance Realtime Enrollment Push Failed','Scope: All active devices\nBuilding ID: 4\nSource Device ID: 3\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(614,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 7\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(615,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(616,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 28\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(617,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 22\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(618,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 24\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(619,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 10\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(620,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(621,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 12\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(622,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 19\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(623,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 7\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(624,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(625,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 28\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(626,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 22\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(627,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 24\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(628,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 10\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(629,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(630,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 12\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(631,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 19\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:23:59'),
(632,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:16'),
(633,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:16'),
(634,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 1\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:16'),
(635,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 2\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:16'),
(636,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:16'),
(637,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:16'),
(638,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 1\nRestored Name: Lance Cabe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:16'),
(639,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 2\nRestored Name: John Doe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:16'),
(640,1,'Attendance Realtime Enrollment Push Failed','Scope: All active devices\nBuilding ID: 4\nSource Device ID: 3\nError: Unable to reach the ZKTeco device on TCP port 4370. Check the device power, LAN/WAN route, MikroTik port forwarding, and firewall rules. Socket error: Connection timed out','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(641,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 7\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(642,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(643,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 28\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(644,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 22\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(645,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 24\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(646,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 10\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(647,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(648,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 12\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(649,1,'Attendance K40 Access Block Failed','Device ID: 3\nDevice User ID: 19\nReason: wrong_building\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(650,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 7\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(651,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(652,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 28\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(653,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 22\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(654,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 24\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(655,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 10\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(656,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(657,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 12\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(658,1,'Attendance K40 Warning Name Failed','Device ID: 3\nDevice User ID: 19\nWarning Name: NO BUILDING\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:24:33'),
(659,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 25\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:25:23'),
(660,1,'Attendance K40 Access Block Failed','Device ID: 1\nDevice User ID: 11\nReason: no_duty\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:25:23'),
(661,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 1\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:25:23'),
(662,1,'Attendance K40 Access Restore Failed','Device ID: 1\nDevice User ID: 2\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:25:23'),
(663,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 25\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:25:23'),
(664,1,'Attendance K40 Warning Name Failed','Device ID: 1\nDevice User ID: 11\nWarning Name: NO DUTY\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:25:23'),
(665,1,'Attendance K40 Name Restore Failed','Device ID: 1\nDevice User ID: 1\nRestored Name: Lance Cabe\nError: 32-bit Windows PowerShell was not found: C:\\Windows\\SysWOW64\\WindowsPowerShell\\v1.0\\powershell.exe','111.125.105.40','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36','2026-07-16 21:25:23');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `biometrics_devices`
--

DROP TABLE IF EXISTS `biometrics_devices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `biometrics_devices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_biometrics_devices_ip_port` (`ip_address`,`port`),
  KEY `idx_biometrics_devices_building` (`building_id`),
  KEY `idx_biometrics_devices_active` (`is_active`),
  CONSTRAINT `fk_biometrics_devices_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `biometrics_devices`
--

LOCK TABLES `biometrics_devices` WRITE;
/*!40000 ALTER TABLE `biometrics_devices` DISABLE KEYS */;
INSERT INTO `biometrics_devices` VALUES
(1,1,'Admin 2','K40','192.168.0.233',4370,'PAS4254500192',NULL,1,1,'2026-07-13 05:10:49','2026-07-16 16:02:27'),
(2,1,'Admin 1','K40','192.168.0.234',4370,'PAS4254500187',NULL,1,0,'2026-07-13 05:13:37','2026-07-14 18:38:56'),
(3,4,'4th Floor','K40','192.168.2.242',4370,'WKY0102578237',NULL,1,1,'2026-07-13 08:20:49','2026-07-13 08:57:09');
/*!40000 ALTER TABLE `biometrics_devices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `buildings`
--

DROP TABLE IF EXISTS `buildings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `buildings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `building_code` varchar(20) NOT NULL,
  `name` varchar(120) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `holiday_group_id` int(11) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_building_code` (`building_code`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `buildings`
--

LOCK TABLES `buildings` WRITE;
/*!40000 ALTER TABLE `buildings` DISABLE KEYS */;
INSERT INTO `buildings` VALUES
(1,'BLDG-001','Nepo Mall Angeles','',1,1,'2026-07-08 15:16:55',NULL),
(2,'BLDG-002','Newpoint','',1,1,'2026-07-08 15:17:04',NULL),
(3,'BLDG-003','Nepo Mall Jaen','',2,1,'2026-07-09 01:36:52',NULL),
(4,'BLDG-004','eNtec1','',1,1,'2026-07-13 05:07:57',NULL);
/*!40000 ALTER TABLE `buildings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `change_dayoff_requests`
--

DROP TABLE IF EXISTS `change_dayoff_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `change_dayoff_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_employee_id` (`employee_id`),
  KEY `idx_agency_id` (`agency_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `change_dayoff_requests`
--

LOCK TABLES `change_dayoff_requests` WRITE;
/*!40000 ALTER TABLE `change_dayoff_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `change_dayoff_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `companies`
--

DROP TABLE IF EXISTS `companies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `companies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_code` varchar(20) NOT NULL,
  `name` varchar(160) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_company_code` (`company_code`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `companies`
--

LOCK TABLES `companies` WRITE;
/*!40000 ALTER TABLE `companies` DISABLE KEYS */;
INSERT INTO `companies` VALUES
(1,'COMP-001','Juan D. Nepomuceno Sons, Inc.',1,'2026-07-08 15:17:58',NULL),
(2,'COMP-002','Borealis Corporation',1,'2026-07-09 01:36:18',NULL);
/*!40000 ALTER TABLE `companies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `company_buildings`
--

DROP TABLE IF EXISTS `company_buildings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_buildings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `company_id` int(11) NOT NULL,
  `building_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_company_building` (`company_id`,`building_id`),
  KEY `idx_cb_company` (`company_id`),
  KEY `idx_cb_building` (`building_id`),
  CONSTRAINT `fk_cb_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cb_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `company_buildings`
--

LOCK TABLES `company_buildings` WRITE;
/*!40000 ALTER TABLE `company_buildings` DISABLE KEYS */;
INSERT INTO `company_buildings` VALUES
(3,2,3,'2026-07-09 01:37:32'),
(4,1,4,'2026-07-15 14:42:02'),
(5,1,2,'2026-07-15 14:42:02'),
(6,1,1,'2026-07-15 14:42:02');
/*!40000 ALTER TABLE `company_buildings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_biometrics`
--

DROP TABLE IF EXISTS `employee_biometrics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_biometrics` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `device_id` int(11) NOT NULL,
  `biometrics_uid` varchar(30) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_employee_biometrics_device_uid` (`device_id`,`biometrics_uid`),
  UNIQUE KEY `uniq_employee_biometrics_employee_device` (`employee_id`,`device_id`),
  KEY `idx_employee_biometrics_employee` (`employee_id`),
  KEY `idx_employee_biometrics_device` (`device_id`),
  KEY `idx_employee_biometrics_active` (`is_active`),
  CONSTRAINT `fk_employee_biometrics_device` FOREIGN KEY (`device_id`) REFERENCES `biometrics_devices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_employee_biometrics_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2421 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_biometrics`
--

LOCK TABLES `employee_biometrics` WRITE;
/*!40000 ALTER TABLE `employee_biometrics` DISABLE KEYS */;
INSERT INTO `employee_biometrics` VALUES
(2340,1,3,'7',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2341,1,1,'7',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2342,1,2,'7',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2343,22,3,'13',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2344,22,1,'13',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2345,22,2,'13',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2346,2,3,'8',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2347,2,1,'8',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2348,2,2,'8',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2349,11,3,'9',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2350,11,1,'9',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2351,11,2,'9',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2352,15,3,'10',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2353,15,1,'10',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2354,15,2,'10',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2355,17,3,'11',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2356,17,1,'11',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2357,17,2,'11',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2358,19,3,'12',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2359,19,1,'12',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2360,19,2,'12',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2361,20,3,'14',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2362,20,1,'14',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2363,20,2,'14',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2364,24,3,'15',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2365,24,1,'15',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2366,24,2,'15',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2367,25,3,'16',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2368,25,1,'16',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2369,25,2,'16',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2370,27,3,'17',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2371,27,1,'17',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2372,27,2,'17',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2373,16,3,'18',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2374,16,1,'18',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2375,16,2,'18',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2376,23,3,'19',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2377,23,1,'19',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2378,23,2,'19',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2379,9,3,'20',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2380,9,1,'20',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2381,9,2,'20',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2382,4,3,'21',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2383,4,1,'21',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2384,4,2,'21',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2385,26,3,'22',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2386,26,1,'22',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2387,26,2,'22',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2388,7,3,'23',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2389,7,1,'23',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2390,7,2,'23',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2391,13,3,'24',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2392,13,1,'24',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2393,13,2,'24',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2394,5,3,'25',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2395,5,1,'25',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2396,5,2,'25',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2397,10,3,'26',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2398,10,1,'26',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2399,10,2,'26',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2400,12,3,'27',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2401,12,1,'27',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2402,12,2,'27',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2403,6,3,'28',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2404,6,1,'28',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2405,6,2,'28',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2406,21,3,'29',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2407,21,1,'29',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2408,21,2,'29',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2409,3,3,'30',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2410,3,1,'30',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2411,3,2,'30',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2412,8,3,'31',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2413,8,1,'31',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2414,8,2,'31',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2415,18,3,'32',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2416,18,1,'32',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2417,18,2,'32',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2418,14,3,'33',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2419,14,1,'33',1,'2026-07-16 21:09:31','2026-07-16 21:09:31'),
(2420,14,2,'33',1,'2026-07-16 21:09:31','2026-07-16 21:09:31');
/*!40000 ALTER TABLE `employee_biometrics` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_files`
--

DROP TABLE IF EXISTS `employee_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `original_name` varchar(255) DEFAULT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_employee_files_employee` (`employee_id`),
  KEY `idx_employee_files_uploaded_by` (`uploaded_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_files`
--

LOCK TABLES `employee_files` WRITE;
/*!40000 ALTER TABLE `employee_files` DISABLE KEYS */;
/*!40000 ALTER TABLE `employee_files` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_schedules`
--

DROP TABLE IF EXISTS `employee_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_schedules` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `remarks` text DEFAULT NULL,
  `reliever_request_id` int(11) DEFAULT NULL,
  `reliever_employee_id` int(11) DEFAULT NULL,
  `reliever_name` varchar(255) DEFAULT NULL,
  `reliever_contact` varchar(255) DEFAULT NULL,
  `reliever_approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_employee_schedule_date` (`employee_id`,`work_date`),
  KEY `idx_employee_schedules_agency_date` (`agency_id`,`work_date`),
  KEY `idx_employee_schedules_building` (`building_id`),
  CONSTRAINT `fk_employee_schedules_agency` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_employee_schedules_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_employee_schedules_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1102 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_schedules`
--

LOCK TABLES `employee_schedules` WRITE;
/*!40000 ALTER TABLE `employee_schedules` DISABLE KEYS */;
INSERT INTO `employee_schedules` VALUES
(1,2,1,'2026-07-16','2026-07-31',1,'2026-07-16','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(2,2,1,'2026-07-16','2026-07-31',1,'2026-07-17','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(3,2,1,'2026-07-16','2026-07-31',1,'2026-07-18','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(4,2,1,'2026-07-16','2026-07-31',1,'2026-07-19','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(5,2,1,'2026-07-16','2026-07-31',1,'2026-07-20','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(6,2,1,'2026-07-16','2026-07-31',1,'2026-07-21','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(7,2,1,'2026-07-16','2026-07-31',1,'2026-07-22','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(8,2,1,'2026-07-16','2026-07-31',1,'2026-07-23','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(9,2,1,'2026-07-16','2026-07-31',1,'2026-07-25','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(10,2,1,'2026-07-16','2026-07-31',1,'2026-07-26','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(11,2,1,'2026-07-16','2026-07-31',1,'2026-07-27','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(12,2,1,'2026-07-16','2026-07-31',1,'2026-07-29','10:00:00','18:00:00',NULL,NULL,'18:00:00','20:00:00','GATE 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(13,2,1,'2026-07-16','2026-07-31',1,'2026-07-30','10:00:00','18:00:00',NULL,NULL,'18:00:00','20:00:00','GATE 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(14,2,1,'2026-07-16','2026-07-31',1,'2026-07-31','10:00:00','18:00:00',NULL,NULL,'18:00:00','20:00:00','GATE 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(15,2,1,'2026-07-16','2026-07-31',2,'2026-07-16','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','ALPHA 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(16,2,1,'2026-07-16','2026-07-31',2,'2026-07-17','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','ALPHA 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(17,2,1,'2026-07-16','2026-07-31',2,'2026-07-18','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','ALPHA 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(18,2,1,'2026-07-16','2026-07-31',2,'2026-07-19','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','ALPHA 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(19,2,1,'2026-07-16','2026-07-31',2,'2026-07-21','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','ALPHA 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(20,2,1,'2026-07-16','2026-07-31',2,'2026-07-22','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','ALPHA 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(21,2,1,'2026-07-16','2026-07-31',2,'2026-07-23','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','ALPHA 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(22,2,1,'2026-07-16','2026-07-31',2,'2026-07-24','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','ALPHA 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(23,2,1,'2026-07-16','2026-07-31',2,'2026-07-25','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','ALPHA 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(24,2,1,'2026-07-16','2026-07-31',2,'2026-07-26','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','ALPHA 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(25,2,1,'2026-07-16','2026-07-31',2,'2026-07-27','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','ALPHA 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(26,2,1,'2026-07-16','2026-07-31',2,'2026-07-28','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','ALPHA 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(27,2,1,'2026-07-16','2026-07-31',2,'2026-07-29','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','ALPHA 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(28,2,1,'2026-07-16','2026-07-31',2,'2026-07-30','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','ALPHA 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(29,2,1,'2026-07-16','2026-07-31',24,'2026-07-16','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','OFFICER IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(30,2,1,'2026-07-16','2026-07-31',24,'2026-07-17','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','OFFICER IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(31,2,1,'2026-07-16','2026-07-31',24,'2026-07-18','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','OFFICER IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(32,2,1,'2026-07-16','2026-07-31',24,'2026-07-20','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','OFFICER IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(33,2,1,'2026-07-16','2026-07-31',24,'2026-07-21','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','OFFICER IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(34,2,1,'2026-07-16','2026-07-31',24,'2026-07-22','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','OFFICER IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(35,2,1,'2026-07-16','2026-07-31',24,'2026-07-23','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','OFFICER IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(36,2,1,'2026-07-16','2026-07-31',24,'2026-07-24','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','OFFICER IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(37,2,1,'2026-07-16','2026-07-31',24,'2026-07-25','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','OFFICER IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(38,2,1,'2026-07-16','2026-07-31',24,'2026-07-26','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','OFFICER IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(39,2,1,'2026-07-16','2026-07-31',24,'2026-07-27','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','OFFICER IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(40,2,1,'2026-07-16','2026-07-31',24,'2026-07-28','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','OFFICER IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(41,2,1,'2026-07-16','2026-07-31',24,'2026-07-29','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','OFFICER IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(42,2,1,'2026-07-16','2026-07-31',24,'2026-07-30','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','OFFICER IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(43,2,1,'2026-07-16','2026-07-31',24,'2026-07-31','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','OFFICER IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(44,2,1,'2026-07-16','2026-07-31',3,'2026-07-16','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(45,2,1,'2026-07-16','2026-07-31',3,'2026-07-17','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(46,2,1,'2026-07-16','2026-07-31',3,'2026-07-18','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(47,2,1,'2026-07-16','2026-07-31',3,'2026-07-19','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(48,2,1,'2026-07-16','2026-07-31',3,'2026-07-20','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(49,2,1,'2026-07-16','2026-07-31',3,'2026-07-21','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(50,2,1,'2026-07-16','2026-07-31',3,'2026-07-22','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(51,2,1,'2026-07-16','2026-07-31',3,'2026-07-23','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(52,2,1,'2026-07-16','2026-07-31',3,'2026-07-24','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(53,2,1,'2026-07-16','2026-07-31',3,'2026-07-25','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(54,2,1,'2026-07-16','2026-07-31',3,'2026-07-26','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(55,2,1,'2026-07-16','2026-07-31',3,'2026-07-27','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(56,2,1,'2026-07-16','2026-07-31',3,'2026-07-28','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(57,2,1,'2026-07-16','2026-07-31',3,'2026-07-30','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(58,2,1,'2026-07-16','2026-07-31',3,'2026-07-31','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(59,2,1,'2026-07-16','2026-07-31',25,'2026-07-16','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(60,2,1,'2026-07-16','2026-07-31',25,'2026-07-17','21:00:00','05:00:00',NULL,NULL,'05:00:00','09:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(61,2,1,'2026-07-16','2026-07-31',25,'2026-07-18','21:00:00','05:00:00',NULL,NULL,'05:00:00','09:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(62,2,1,'2026-07-16','2026-07-31',25,'2026-07-19','21:00:00','05:00:00',NULL,NULL,'05:00:00','09:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(63,2,1,'2026-07-16','2026-07-31',25,'2026-07-20','21:00:00','05:00:00',NULL,NULL,'05:00:00','09:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(64,2,1,'2026-07-16','2026-07-31',25,'2026-07-21','21:00:00','05:00:00',NULL,NULL,'05:00:00','09:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(65,2,1,'2026-07-16','2026-07-31',25,'2026-07-22','21:00:00','05:00:00',NULL,NULL,'05:00:00','09:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(66,2,1,'2026-07-16','2026-07-31',25,'2026-07-23','21:00:00','05:00:00',NULL,NULL,'05:00:00','09:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(67,2,1,'2026-07-16','2026-07-31',25,'2026-07-25','21:00:00','05:00:00',NULL,NULL,'05:00:00','09:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(68,2,1,'2026-07-16','2026-07-31',25,'2026-07-26','21:00:00','05:00:00',NULL,NULL,'05:00:00','09:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(69,2,1,'2026-07-16','2026-07-31',25,'2026-07-27','21:00:00','05:00:00',NULL,NULL,'05:00:00','09:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(70,2,1,'2026-07-16','2026-07-31',25,'2026-07-28','21:00:00','05:00:00',NULL,NULL,'05:00:00','09:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(71,2,1,'2026-07-16','2026-07-31',25,'2026-07-29','21:00:00','05:00:00',NULL,NULL,'05:00:00','09:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(72,2,1,'2026-07-16','2026-07-31',25,'2026-07-30','21:00:00','05:00:00',NULL,NULL,'05:00:00','09:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(73,2,1,'2026-07-16','2026-07-31',25,'2026-07-31','21:00:00','05:00:00',NULL,NULL,'05:00:00','09:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(74,2,1,'2026-07-16','2026-07-31',4,'2026-07-16','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','ALPHA 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(75,2,1,'2026-07-16','2026-07-31',4,'2026-07-17','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','ALPHA 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(76,2,1,'2026-07-16','2026-07-31',4,'2026-07-18','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','ALPHA 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(77,2,1,'2026-07-16','2026-07-31',4,'2026-07-19','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','ALPHA 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(78,2,1,'2026-07-16','2026-07-31',4,'2026-07-20','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','ALPHA 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(79,2,1,'2026-07-16','2026-07-31',4,'2026-07-21','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','ALPHA 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(80,2,1,'2026-07-16','2026-07-31',4,'2026-07-23','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','ALPHA 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(81,2,1,'2026-07-16','2026-07-31',4,'2026-07-24','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','ALPHA 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(82,2,1,'2026-07-16','2026-07-31',4,'2026-07-25','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','ALPHA 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(83,2,1,'2026-07-16','2026-07-31',4,'2026-07-26','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','ALPHA 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(84,2,1,'2026-07-16','2026-07-31',4,'2026-07-27','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','ALPHA 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(85,2,1,'2026-07-16','2026-07-31',4,'2026-07-29','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','ALPHA 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(86,2,1,'2026-07-16','2026-07-31',4,'2026-07-30','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','ALPHA 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(87,2,1,'2026-07-16','2026-07-31',4,'2026-07-31','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(88,2,1,'2026-07-16','2026-07-31',5,'2026-07-31','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(89,2,1,'2026-07-16','2026-07-31',6,'2026-07-16','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(90,2,1,'2026-07-16','2026-07-31',6,'2026-07-17','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(91,2,1,'2026-07-16','2026-07-31',6,'2026-07-18','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(92,2,1,'2026-07-16','2026-07-31',6,'2026-07-19','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(93,2,1,'2026-07-16','2026-07-31',6,'2026-07-20','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(94,2,1,'2026-07-16','2026-07-31',6,'2026-07-21','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(95,2,1,'2026-07-16','2026-07-31',6,'2026-07-22','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(96,2,1,'2026-07-16','2026-07-31',6,'2026-07-23','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(97,2,1,'2026-07-16','2026-07-31',6,'2026-07-24','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(98,2,1,'2026-07-16','2026-07-31',6,'2026-07-25','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(99,2,1,'2026-07-16','2026-07-31',6,'2026-07-26','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(100,2,1,'2026-07-16','2026-07-31',6,'2026-07-27','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(101,2,1,'2026-07-16','2026-07-31',6,'2026-07-28','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(102,2,1,'2026-07-16','2026-07-31',6,'2026-07-29','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(103,2,1,'2026-07-16','2026-07-31',6,'2026-07-31','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','RAMBO',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(104,2,1,'2026-07-16','2026-07-31',7,'2026-07-16','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(105,2,1,'2026-07-16','2026-07-31',7,'2026-07-17','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(106,2,1,'2026-07-16','2026-07-31',7,'2026-07-18','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(107,2,1,'2026-07-16','2026-07-31',7,'2026-07-19','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(108,2,1,'2026-07-16','2026-07-31',7,'2026-07-20','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(109,2,1,'2026-07-16','2026-07-31',7,'2026-07-21','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(110,2,1,'2026-07-16','2026-07-31',7,'2026-07-23','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(111,2,1,'2026-07-16','2026-07-31',7,'2026-07-24','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(112,2,1,'2026-07-16','2026-07-31',7,'2026-07-25','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(113,2,1,'2026-07-16','2026-07-31',7,'2026-07-26','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(114,2,1,'2026-07-16','2026-07-31',7,'2026-07-27','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(115,2,1,'2026-07-16','2026-07-31',7,'2026-07-28','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(116,2,1,'2026-07-16','2026-07-31',7,'2026-07-29','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(117,2,1,'2026-07-16','2026-07-31',7,'2026-07-30','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(118,2,1,'2026-07-16','2026-07-31',7,'2026-07-31','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(119,2,1,'2026-07-16','2026-07-31',26,'2026-07-16','21:00:00','05:00:00',NULL,NULL,'05:00:00','09:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(120,2,1,'2026-07-16','2026-07-31',26,'2026-07-18','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(121,2,1,'2026-07-16','2026-07-31',26,'2026-07-19','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(122,2,1,'2026-07-16','2026-07-31',26,'2026-07-20','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(123,2,1,'2026-07-16','2026-07-31',26,'2026-07-21','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(124,2,1,'2026-07-16','2026-07-31',26,'2026-07-22','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(125,2,1,'2026-07-16','2026-07-31',26,'2026-07-23','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(126,2,1,'2026-07-16','2026-07-31',26,'2026-07-24','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(127,2,1,'2026-07-16','2026-07-31',26,'2026-07-25','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(128,2,1,'2026-07-16','2026-07-31',26,'2026-07-26','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(129,2,1,'2026-07-16','2026-07-31',26,'2026-07-27','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(130,2,1,'2026-07-16','2026-07-31',26,'2026-07-28','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(131,2,1,'2026-07-16','2026-07-31',26,'2026-07-29','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(132,2,1,'2026-07-16','2026-07-31',26,'2026-07-30','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(133,2,1,'2026-07-16','2026-07-31',26,'2026-07-31','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(134,2,1,'2026-07-16','2026-07-31',8,'2026-07-16','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','GATE 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(135,2,1,'2026-07-16','2026-07-31',8,'2026-07-17','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','GATE 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(136,2,1,'2026-07-16','2026-07-31',8,'2026-07-18','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','GATE 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(137,2,1,'2026-07-16','2026-07-31',8,'2026-07-19','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','GATE 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(138,2,1,'2026-07-16','2026-07-31',8,'2026-07-20','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','GATE 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(139,2,1,'2026-07-16','2026-07-31',8,'2026-07-21','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','GATE 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(140,2,1,'2026-07-16','2026-07-31',8,'2026-07-22','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','GATE 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(141,2,1,'2026-07-16','2026-07-31',8,'2026-07-24','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','GATE 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(142,2,1,'2026-07-16','2026-07-31',8,'2026-07-25','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','GATE 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(143,2,1,'2026-07-16','2026-07-31',8,'2026-07-26','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','GATE 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(144,2,1,'2026-07-16','2026-07-31',8,'2026-07-27','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','GATE 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(145,2,1,'2026-07-16','2026-07-31',8,'2026-07-28','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','GATE 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(146,2,1,'2026-07-16','2026-07-31',8,'2026-07-29','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','GATE 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(147,2,1,'2026-07-16','2026-07-31',8,'2026-07-30','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','GATE 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(148,2,1,'2026-07-16','2026-07-31',8,'2026-07-31','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','GATE 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(149,2,1,'2026-07-16','2026-07-31',9,'2026-07-16','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(150,2,1,'2026-07-16','2026-07-31',9,'2026-07-17','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','BACKDOOR',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(151,2,1,'2026-07-16','2026-07-31',9,'2026-07-18','10:00:00','18:00:00',NULL,NULL,'18:00:00','22:00:00','FIESTA COURT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(152,2,1,'2026-07-16','2026-07-31',9,'2026-07-21','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(153,2,1,'2026-07-16','2026-07-31',9,'2026-07-22','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','ALPHA 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(154,2,1,'2026-07-16','2026-07-31',9,'2026-07-23','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','GATE 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(155,2,1,'2026-07-16','2026-07-31',9,'2026-07-24','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','RAMBO',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(156,2,1,'2026-07-16','2026-07-31',9,'2026-07-25','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','RAMBO',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(157,2,1,'2026-07-16','2026-07-31',9,'2026-07-26','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(158,2,1,'2026-07-16','2026-07-31',9,'2026-07-27','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(159,2,1,'2026-07-16','2026-07-31',9,'2026-07-28','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','ALPHA 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(160,2,1,'2026-07-16','2026-07-31',9,'2026-07-29','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(161,2,1,'2026-07-16','2026-07-31',9,'2026-07-30','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','RAMBO',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(162,2,1,'2026-07-16','2026-07-31',9,'2026-07-31','08:00:00','16:00:00',NULL,NULL,'16:00:00','22:00:00','MAGIC',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(163,2,1,'2026-07-16','2026-07-31',10,'2026-07-16','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(164,2,1,'2026-07-16','2026-07-31',10,'2026-07-17','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(165,2,1,'2026-07-16','2026-07-31',10,'2026-07-18','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(166,2,1,'2026-07-16','2026-07-31',10,'2026-07-19','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(167,2,1,'2026-07-16','2026-07-31',10,'2026-07-20','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(168,2,1,'2026-07-16','2026-07-31',10,'2026-07-22','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(169,2,1,'2026-07-16','2026-07-31',10,'2026-07-23','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(170,2,1,'2026-07-16','2026-07-31',10,'2026-07-24','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(171,2,1,'2026-07-16','2026-07-31',10,'2026-07-25','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(172,2,1,'2026-07-16','2026-07-31',10,'2026-07-26','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(173,2,1,'2026-07-16','2026-07-31',10,'2026-07-27','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(174,2,1,'2026-07-16','2026-07-31',10,'2026-07-28','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(175,2,1,'2026-07-16','2026-07-31',10,'2026-07-29','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(176,2,1,'2026-07-16','2026-07-31',10,'2026-07-30','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(177,2,1,'2026-07-16','2026-07-31',10,'2026-07-31','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(178,2,1,'2026-07-16','2026-07-31',11,'2026-07-17','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(179,2,1,'2026-07-16','2026-07-31',11,'2026-07-18','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(180,2,1,'2026-07-16','2026-07-31',11,'2026-07-19','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(181,2,1,'2026-07-16','2026-07-31',11,'2026-07-20','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(182,2,1,'2026-07-16','2026-07-31',11,'2026-07-21','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(183,2,1,'2026-07-16','2026-07-31',11,'2026-07-22','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(184,2,1,'2026-07-16','2026-07-31',11,'2026-07-23','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(185,2,1,'2026-07-16','2026-07-31',11,'2026-07-24','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(186,2,1,'2026-07-16','2026-07-31',11,'2026-07-25','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(187,2,1,'2026-07-16','2026-07-31',11,'2026-07-26','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(188,2,1,'2026-07-16','2026-07-31',11,'2026-07-27','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(189,2,1,'2026-07-16','2026-07-31',11,'2026-07-28','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(190,2,1,'2026-07-16','2026-07-31',11,'2026-07-29','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(191,2,1,'2026-07-16','2026-07-31',11,'2026-07-30','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(192,2,1,'2026-07-16','2026-07-31',11,'2026-07-31','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(193,2,1,'2026-07-16','2026-07-31',12,'2026-07-16','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','BACKDOOR',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(194,2,1,'2026-07-16','2026-07-31',12,'2026-07-19','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','BACKDOOR',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(195,2,1,'2026-07-16','2026-07-31',12,'2026-07-20','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','BACKDOOR',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(196,2,1,'2026-07-16','2026-07-31',12,'2026-07-21','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','BACKDOOR',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(197,2,1,'2026-07-16','2026-07-31',12,'2026-07-22','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','BACKDOOR',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(198,2,1,'2026-07-16','2026-07-31',12,'2026-07-23','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','BACKDOOR',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(199,2,1,'2026-07-16','2026-07-31',12,'2026-07-24','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','BACKDOOR',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(200,2,1,'2026-07-16','2026-07-31',12,'2026-07-25','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','BACKDOOR',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(201,2,1,'2026-07-16','2026-07-31',12,'2026-07-26','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','BACKDOOR',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(202,2,1,'2026-07-16','2026-07-31',12,'2026-07-27','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','BACKDOOR',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(203,2,1,'2026-07-16','2026-07-31',12,'2026-07-28','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','BACKDOOR',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(204,2,1,'2026-07-16','2026-07-31',12,'2026-07-29','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','BACKDOOR',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(205,2,1,'2026-07-16','2026-07-31',12,'2026-07-30','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','BACKDOOR',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(206,2,1,'2026-07-16','2026-07-31',12,'2026-07-31','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','BACKDOOR',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(207,2,1,'2026-07-16','2026-07-31',13,'2026-07-16','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ROVING NIGHT SHIFT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(208,2,1,'2026-07-16','2026-07-31',13,'2026-07-17','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ROVING NIGHT SHIFT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(209,2,1,'2026-07-16','2026-07-31',13,'2026-07-18','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ROVING NIGHT SHIFT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(210,2,1,'2026-07-16','2026-07-31',13,'2026-07-19','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ROVING NIGHT SHIFT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(211,2,1,'2026-07-16','2026-07-31',13,'2026-07-20','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ROVING NIGHT SHIFT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(212,2,1,'2026-07-16','2026-07-31',13,'2026-07-22','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ROVING NIGHT SHIFT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(213,2,1,'2026-07-16','2026-07-31',13,'2026-07-23','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ROVING NIGHT SHIFT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(214,2,1,'2026-07-16','2026-07-31',13,'2026-07-24','21:00:00','05:00:00',NULL,NULL,'05:00:00','09:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(215,2,1,'2026-07-16','2026-07-31',13,'2026-07-25','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ROVING NIGHT SHIFT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(216,2,1,'2026-07-16','2026-07-31',13,'2026-07-27','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ROVING NIGHT SHIFT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(217,2,1,'2026-07-16','2026-07-31',13,'2026-07-28','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ROVING NIGHT SHIFT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(218,2,1,'2026-07-16','2026-07-31',13,'2026-07-29','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ROVING NIGHT SHIFT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(219,2,1,'2026-07-16','2026-07-31',13,'2026-07-30','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ROVING NIGHT SHIFT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(220,2,1,'2026-07-16','2026-07-31',13,'2026-07-31','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ROVING NIGHT SHIFT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(221,2,1,'2026-07-16','2026-07-31',14,'2026-07-16','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','RAMBO',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(222,2,1,'2026-07-16','2026-07-31',14,'2026-07-17','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','RAMBO',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(223,2,1,'2026-07-16','2026-07-31',14,'2026-07-18','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','RAMBO',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(224,2,1,'2026-07-16','2026-07-31',14,'2026-07-19','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','RAMBO',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(225,2,1,'2026-07-16','2026-07-31',14,'2026-07-20','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','RAMBO',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(226,2,1,'2026-07-16','2026-07-31',14,'2026-07-21','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','RAMBO',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(227,2,1,'2026-07-16','2026-07-31',14,'2026-07-22','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','RAMBO',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(228,2,1,'2026-07-16','2026-07-31',14,'2026-07-23','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','RAMBO',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(229,2,1,'2026-07-16','2026-07-31',14,'2026-07-24','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(230,2,1,'2026-07-16','2026-07-31',14,'2026-07-26','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','RAMBO',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(231,2,1,'2026-07-16','2026-07-31',14,'2026-07-27','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','RAMBO',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(232,2,1,'2026-07-16','2026-07-31',14,'2026-07-28','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','RAMBO',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(233,2,1,'2026-07-16','2026-07-31',14,'2026-07-29','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','RAMBO',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(234,2,1,'2026-07-16','2026-07-31',14,'2026-07-30','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(235,2,1,'2026-07-16','2026-07-31',14,'2026-07-31','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(236,2,1,'2026-07-16','2026-07-31',15,'2026-07-16','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(237,2,1,'2026-07-16','2026-07-31',15,'2026-07-17','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(238,2,1,'2026-07-16','2026-07-31',15,'2026-07-18','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(239,2,1,'2026-07-16','2026-07-31',15,'2026-07-19','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(240,2,1,'2026-07-16','2026-07-31',15,'2026-07-20','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(241,2,1,'2026-07-16','2026-07-31',15,'2026-07-21','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(242,2,1,'2026-07-16','2026-07-31',15,'2026-07-22','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(243,2,1,'2026-07-16','2026-07-31',15,'2026-07-23','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(244,2,1,'2026-07-16','2026-07-31',15,'2026-07-24','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(245,2,1,'2026-07-16','2026-07-31',15,'2026-07-25','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(246,2,1,'2026-07-16','2026-07-31',15,'2026-07-26','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(247,2,1,'2026-07-16','2026-07-31',15,'2026-07-27','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(248,2,1,'2026-07-16','2026-07-31',15,'2026-07-28','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(249,2,1,'2026-07-16','2026-07-31',15,'2026-07-30','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(250,2,1,'2026-07-16','2026-07-31',15,'2026-07-31','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(251,2,1,'2026-07-16','2026-07-31',16,'2026-07-16','10:00:00','18:00:00',NULL,NULL,'18:00:00','20:00:00','GATE 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(252,2,1,'2026-07-16','2026-07-31',16,'2026-07-17','10:00:00','18:00:00',NULL,NULL,'18:00:00','20:00:00','GATE 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(253,2,1,'2026-07-16','2026-07-31',16,'2026-07-18','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(254,2,1,'2026-07-16','2026-07-31',16,'2026-07-19','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(255,2,1,'2026-07-16','2026-07-31',16,'2026-07-20','10:00:00','18:00:00',NULL,NULL,'18:00:00','20:00:00','GATE 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(256,2,1,'2026-07-16','2026-07-31',16,'2026-07-21','10:00:00','18:00:00',NULL,NULL,'18:00:00','20:00:00','GATE 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(257,2,1,'2026-07-16','2026-07-31',16,'2026-07-22','10:00:00','18:00:00',NULL,NULL,'18:00:00','20:00:00','GATE 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(258,2,1,'2026-07-16','2026-07-31',16,'2026-07-23','10:00:00','18:00:00',NULL,NULL,'18:00:00','20:00:00','GATE 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(259,2,1,'2026-07-16','2026-07-31',16,'2026-07-24','10:00:00','18:00:00',NULL,NULL,'18:00:00','20:00:00','GATE 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(260,2,1,'2026-07-16','2026-07-31',16,'2026-07-25','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','GATE 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(261,2,1,'2026-07-16','2026-07-31',16,'2026-07-26','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ROVING NIGHT SHIFT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(262,2,1,'2026-07-16','2026-07-31',16,'2026-07-28','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(263,2,1,'2026-07-16','2026-07-31',16,'2026-07-29','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(264,2,1,'2026-07-16','2026-07-31',16,'2026-07-30','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(265,2,1,'2026-07-16','2026-07-31',16,'2026-07-31','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(266,2,1,'2026-07-16','2026-07-31',17,'2026-07-31','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','ROVING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(267,2,1,'2026-07-16','2026-07-31',27,'2026-07-16','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','TEAM LEADER',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(268,2,1,'2026-07-16','2026-07-31',27,'2026-07-17','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(269,2,1,'2026-07-16','2026-07-31',27,'2026-07-18','09:30:00','17:30:00',NULL,NULL,'17:30:00','21:30:00','TEAM LEADER',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(270,2,1,'2026-07-16','2026-07-31',27,'2026-07-19','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','SHIFT IN CHARGE',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(271,2,1,'2026-07-16','2026-07-31',27,'2026-07-20','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','TEAM LEADER',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(272,2,1,'2026-07-16','2026-07-31',27,'2026-07-21','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','TEAM LEADER',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(273,2,1,'2026-07-16','2026-07-31',27,'2026-07-22','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','TEAM LEADER',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(274,2,1,'2026-07-16','2026-07-31',27,'2026-07-23','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','TEAM LEADER',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(275,2,1,'2026-07-16','2026-07-31',27,'2026-07-24','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','TEAM LEADER',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(276,2,1,'2026-07-16','2026-07-31',27,'2026-07-25','09:30:00','17:30:00',NULL,NULL,'17:30:00','21:30:00','TEAM LEADER',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(277,2,1,'2026-07-16','2026-07-31',27,'2026-07-26','09:30:00','17:30:00',NULL,NULL,'17:30:00','21:30:00','TEAM LEADER',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(278,2,1,'2026-07-16','2026-07-31',27,'2026-07-27','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','TEAM LEADER',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(279,2,1,'2026-07-16','2026-07-31',27,'2026-07-28','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','TEAM LEADER',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(280,2,1,'2026-07-16','2026-07-31',27,'2026-07-29','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','TEAM LEADER',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(281,2,1,'2026-07-16','2026-07-31',27,'2026-07-31','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','TEAM LEADER',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(282,2,1,'2026-07-16','2026-07-31',18,'2026-07-16','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','ROVING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(283,2,1,'2026-07-16','2026-07-31',18,'2026-07-17','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','TEAM LEADER',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(284,2,1,'2026-07-16','2026-07-31',18,'2026-07-18','09:00:00','17:00:00',NULL,NULL,'17:00:00','22:00:00','ROVING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(285,2,1,'2026-07-16','2026-07-31',18,'2026-07-19','09:30:00','17:30:00',NULL,NULL,'17:30:00','21:30:00','TEAM LEADER',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(286,2,1,'2026-07-16','2026-07-31',18,'2026-07-20','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','ALPHA 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(287,2,1,'2026-07-16','2026-07-31',18,'2026-07-21','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','ROVING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(288,2,1,'2026-07-16','2026-07-31',18,'2026-07-22','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','ROVING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(289,2,1,'2026-07-16','2026-07-31',18,'2026-07-23','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','ROVING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(290,2,1,'2026-07-16','2026-07-31',18,'2026-07-24','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','ROVING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(291,2,1,'2026-07-16','2026-07-31',18,'2026-07-25','09:00:00','17:00:00',NULL,NULL,'17:00:00','22:00:00','ROVING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(292,2,1,'2026-07-16','2026-07-31',18,'2026-07-27','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','ROVING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(293,2,1,'2026-07-16','2026-07-31',18,'2026-07-28','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','ROVING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(294,2,1,'2026-07-16','2026-07-31',18,'2026-07-29','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','ROVING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(295,2,1,'2026-07-16','2026-07-31',18,'2026-07-30','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','TEAM LEADER',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(296,2,1,'2026-07-16','2026-07-31',18,'2026-07-31','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','ALPHA 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(297,2,1,'2026-07-16','2026-07-31',19,'2026-07-16','08:00:00','16:00:00',NULL,NULL,'16:00:00','22:00:00','MAGIC',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(298,2,1,'2026-07-16','2026-07-31',19,'2026-07-17','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','ROVING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(299,2,1,'2026-07-16','2026-07-31',19,'2026-07-18','08:00:00','16:00:00',NULL,NULL,'16:00:00','21:00:00','BACKDOOR',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(300,2,1,'2026-07-16','2026-07-31',19,'2026-07-19','09:00:00','17:00:00',NULL,NULL,'17:00:00','22:00:00','ROVING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(301,2,1,'2026-07-16','2026-07-31',19,'2026-07-20','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','ROVING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(302,2,1,'2026-07-16','2026-07-31',19,'2026-07-21','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ROVING NIGHT SHIFT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(303,2,1,'2026-07-16','2026-07-31',19,'2026-07-23','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(304,2,1,'2026-07-16','2026-07-31',19,'2026-07-24','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ROVING NIGHT SHIFT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(305,2,1,'2026-07-16','2026-07-31',19,'2026-07-26','09:00:00','17:00:00',NULL,NULL,'17:00:00','22:00:00','ROVING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(306,2,1,'2026-07-16','2026-07-31',19,'2026-07-27','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','GATE 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(307,2,1,'2026-07-16','2026-07-31',19,'2026-07-28','08:00:00','16:00:00',NULL,NULL,'16:00:00','20:00:00','GATE 3',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(308,2,1,'2026-07-16','2026-07-31',19,'2026-07-29','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 2',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(309,2,1,'2026-07-16','2026-07-31',19,'2026-07-30','09:00:00','17:00:00',NULL,NULL,'17:00:00','21:00:00','ROVING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(310,2,1,'2026-07-16','2026-07-31',19,'2026-07-31','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','ALPHA 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(311,2,1,'2026-07-16','2026-07-31',20,'2026-07-16','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(312,2,1,'2026-07-16','2026-07-31',20,'2026-07-17','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(313,2,1,'2026-07-16','2026-07-31',20,'2026-07-18','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(314,2,1,'2026-07-16','2026-07-31',20,'2026-07-19','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(315,2,1,'2026-07-16','2026-07-31',20,'2026-07-20','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(316,2,1,'2026-07-16','2026-07-31',20,'2026-07-21','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(317,2,1,'2026-07-16','2026-07-31',20,'2026-07-22','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(318,2,1,'2026-07-16','2026-07-31',20,'2026-07-23','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(319,2,1,'2026-07-16','2026-07-31',20,'2026-07-24','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(320,2,1,'2026-07-16','2026-07-31',20,'2026-07-25','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(321,2,1,'2026-07-16','2026-07-31',20,'2026-07-26','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(322,2,1,'2026-07-16','2026-07-31',20,'2026-07-28','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(323,2,1,'2026-07-16','2026-07-31',20,'2026-07-29','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(324,2,1,'2026-07-16','2026-07-31',20,'2026-07-30','07:00:00','15:00:00',NULL,NULL,'15:00:00','19:00:00','PARKING 1',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(325,2,1,'2026-07-16','2026-07-31',21,'2026-07-17','08:00:00','16:00:00',NULL,NULL,'16:00:00','22:00:00','MAGIC',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(326,2,1,'2026-07-16','2026-07-31',21,'2026-07-18','08:00:00','16:00:00',NULL,NULL,'16:00:00','22:00:00','MAGIC',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(327,2,1,'2026-07-16','2026-07-31',21,'2026-07-19','08:00:00','16:00:00',NULL,NULL,'16:00:00','22:00:00','MAGIC',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(328,2,1,'2026-07-16','2026-07-31',21,'2026-07-20','08:00:00','16:00:00',NULL,NULL,'16:00:00','22:00:00','MAGIC',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(329,2,1,'2026-07-16','2026-07-31',21,'2026-07-21','08:00:00','16:00:00',NULL,NULL,'16:00:00','22:00:00','MAGIC',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(330,2,1,'2026-07-16','2026-07-31',21,'2026-07-22','08:00:00','16:00:00',NULL,NULL,'16:00:00','22:00:00','MAGIC',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(331,2,1,'2026-07-16','2026-07-31',21,'2026-07-23','08:00:00','16:00:00',NULL,NULL,'16:00:00','22:00:00','MAGIC',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(332,2,1,'2026-07-16','2026-07-31',21,'2026-07-24','08:00:00','16:00:00',NULL,NULL,'16:00:00','22:00:00','MAGIC',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(333,2,1,'2026-07-16','2026-07-31',21,'2026-07-25','08:00:00','16:00:00',NULL,NULL,'16:00:00','22:00:00','MAGIC',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(334,2,1,'2026-07-16','2026-07-31',21,'2026-07-26','08:00:00','16:00:00',NULL,NULL,'16:00:00','22:00:00','MAGIC',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(335,2,1,'2026-07-16','2026-07-31',21,'2026-07-27','08:00:00','16:00:00',NULL,NULL,'16:00:00','22:00:00','MAGIC',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(336,2,1,'2026-07-16','2026-07-31',21,'2026-07-28','08:00:00','16:00:00',NULL,NULL,'16:00:00','22:00:00','MAGIC',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(337,2,1,'2026-07-16','2026-07-31',21,'2026-07-29','08:00:00','16:00:00',NULL,NULL,'16:00:00','22:00:00','MAGIC',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(338,2,1,'2026-07-16','2026-07-31',21,'2026-07-30','08:00:00','16:00:00',NULL,NULL,'16:00:00','22:00:00','MAGIC',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(339,2,1,'2026-07-16','2026-07-31',22,'2026-07-16','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','FIESTA COURT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(340,2,1,'2026-07-16','2026-07-31',22,'2026-07-17','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','FIESTA COURT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(341,2,1,'2026-07-16','2026-07-31',22,'2026-07-19','10:00:00','18:00:00',NULL,NULL,'18:00:00','22:00:00','FIESTA COURT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(342,2,1,'2026-07-16','2026-07-31',22,'2026-07-20','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','FIESTA COURT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(343,2,1,'2026-07-16','2026-07-31',22,'2026-07-21','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','FIESTA COURT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(344,2,1,'2026-07-16','2026-07-31',22,'2026-07-22','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','FIESTA COURT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(345,2,1,'2026-07-16','2026-07-31',22,'2026-07-23','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','FIESTA COURT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(346,2,1,'2026-07-16','2026-07-31',22,'2026-07-24','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','FIESTA COURT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(347,2,1,'2026-07-16','2026-07-31',22,'2026-07-25','10:00:00','18:00:00',NULL,NULL,'18:00:00','22:00:00','FIESTA COURT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(348,2,1,'2026-07-16','2026-07-31',22,'2026-07-26','10:00:00','18:00:00',NULL,NULL,'18:00:00','22:00:00','FIESTA COURT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(349,2,1,'2026-07-16','2026-07-31',22,'2026-07-27','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','FIESTA COURT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(350,2,1,'2026-07-16','2026-07-31',22,'2026-07-28','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','FIESTA COURT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(351,2,1,'2026-07-16','2026-07-31',22,'2026-07-29','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','FIESTA COURT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(352,2,1,'2026-07-16','2026-07-31',22,'2026-07-30','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','FIESTA COURT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(353,2,1,'2026-07-16','2026-07-31',22,'2026-07-31','10:00:00','18:00:00',NULL,NULL,'18:00:00','21:00:00','FIESTA COURT',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(354,2,1,'2026-07-16','2026-07-31',23,'2026-07-16','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(355,2,1,'2026-07-16','2026-07-31',23,'2026-07-17','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(356,2,1,'2026-07-16','2026-07-31',23,'2026-07-18','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(357,2,1,'2026-07-16','2026-07-31',23,'2026-07-19','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(358,2,1,'2026-07-16','2026-07-31',23,'2026-07-20','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(359,2,1,'2026-07-16','2026-07-31',23,'2026-07-21','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(360,2,1,'2026-07-16','2026-07-31',23,'2026-07-22','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(361,2,1,'2026-07-16','2026-07-31',23,'2026-07-24','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(362,2,1,'2026-07-16','2026-07-31',23,'2026-07-25','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(363,2,1,'2026-07-16','2026-07-31',23,'2026-07-26','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(364,2,1,'2026-07-16','2026-07-31',23,'2026-07-27','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(365,2,1,'2026-07-16','2026-07-31',23,'2026-07-28','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(366,2,1,'2026-07-16','2026-07-31',23,'2026-07-29','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(367,2,1,'2026-07-16','2026-07-31',23,'2026-07-30','19:00:00','03:00:00',NULL,NULL,'03:00:00','07:00:00','ACCESS',NULL,NULL,NULL,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 16:28:38');
/*!40000 ALTER TABLE `employee_schedules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employees`
--

DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `employees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `agency_id` int(11) NOT NULL,
  `employee_no` varchar(50) DEFAULT NULL,
  `agency_employee_id` varchar(100) DEFAULT NULL,
  `first_name` varchar(120) NOT NULL,
  `last_name` varchar(120) NOT NULL,
  `position` varchar(120) DEFAULT NULL,
  `daily_rate` decimal(18,13) NOT NULL,
  `hourly_rate` decimal(18,13) NOT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `biometrics_uid` varchar(30) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_emp_bio` (`agency_id`,`biometrics_uid`),
  KEY `idx_emp_agency` (`agency_id`),
  CONSTRAINT `fk_employee_agency` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employees`
--

LOCK TABLES `employees` WRITE;
/*!40000 ALTER TABLE `employees` DISABLE KEYS */;
INSERT INTO `employees` VALUES
(1,2,'EMP-001','1517','RENNAN','ACOSTA','Security Guard-4',1418.6900000000000,177.3363000000000,NULL,'7','active','2026-07-14 17:29:58','2026-07-14 18:41:27'),
(2,2,'EMP-002','1532','CELSO','AGUILAR','Security Guard-3',1344.9488000000000,168.1186000000000,NULL,'8','active','2026-07-14 17:29:58','2026-07-14 18:42:59'),
(3,2,'EMP-003','5283','JOJIE','ANDOL','Security Guard-3',1344.9488000000000,168.1186000000000,NULL,'30','active','2026-07-14 17:29:58','2026-07-14 19:32:05'),
(4,2,'EMP-004','5802','AMANAH','BARAO','Security Guard-2',1229.0288000000000,153.6286000000000,NULL,'21','active','2026-07-14 17:29:58','2026-07-14 19:12:50'),
(5,2,'EMP-005','3717','JOSEPH','BUSTAMANTE','Security Guard-3',1344.9488000000000,168.1186000000000,NULL,'25','active','2026-07-14 17:29:58','2026-07-14 19:22:03'),
(6,2,'EMP-006','5167','FREDY','CACHERO','Security Guard-4',1418.6900000000000,177.3363000000000,NULL,'28','active','2026-07-14 17:29:58','2026-07-14 19:29:25'),
(7,2,'EMP-007','6398','JOHN WILSON','CASTRO','Security Guard-2',1229.0288000000000,153.6286000000000,NULL,'23','active','2026-07-14 17:29:58','2026-07-14 19:18:36'),
(8,2,'EMP-008','4779','MARIBEL','DE GUZMAN','Security Guard-3',1344.9488000000000,168.1186000000000,NULL,'31','active','2026-07-14 17:29:58','2026-07-14 19:33:23'),
(9,2,'EMP-009','6508','ERIES JOHN','ENVERZO','Security Guard-3',1344.9488000000000,168.1186000000000,NULL,'20','active','2026-07-14 17:29:58','2026-07-14 19:09:13'),
(10,2,'EMP-010','1562','MARILYN','ESTADO','Security Guard-3',1344.9488000000000,168.1186000000000,NULL,'26','active','2026-07-14 17:29:58','2026-07-14 19:23:34'),
(11,2,'EMP-011','1786','ROWENA','GALLEGO','Security Guard-3',1344.9488000000000,168.1186000000000,NULL,'9','active','2026-07-14 17:29:58','2026-07-14 18:44:39'),
(12,2,'EMP-012','2450','JOSIE','GOMEZ','Security Guard-3',1344.9488000000000,168.1186000000000,NULL,'27','active','2026-07-14 17:29:58','2026-07-14 19:25:47'),
(13,2,'EMP-013','2326','IVAN','GUARDIANO','Security Guard-4',1418.6900000000000,177.3363000000000,NULL,'24','active','2026-07-14 17:29:58','2026-07-14 19:20:19'),
(14,2,'EMP-014','6381','JAYR','LABASAN','Security Guard',1460.8750000000000,182.6094000000000,NULL,'33','active','2026-07-14 17:29:58','2026-07-15 16:51:05'),
(15,2,'EMP-015','3449','JESUS','LLAGUNO','Security Guard-4',1418.6900000000000,177.3363000000000,NULL,'10','active','2026-07-14 17:29:58','2026-07-14 18:46:51'),
(16,2,'EMP-016','3778','REGIE','MALACAO','Security Guard-2',1229.0288000000000,153.6286000000000,NULL,'18','active','2026-07-14 17:29:58','2026-07-14 19:05:16'),
(17,2,'EMP-017','4618','MIKE','MANOG','Security Guard-3',1344.9488000000000,168.1186000000000,NULL,'11','active','2026-07-14 17:29:58','2026-07-14 18:48:30'),
(18,2,'EMP-018','1533','FIDEL','OBEDA','Security Guard-3',1344.9488000000000,168.1186000000000,NULL,'32','active','2026-07-14 17:29:58','2026-07-15 16:49:32'),
(19,2,'EMP-019','5719','RONALDO','POTOT','Security Guard-3',1344.9488000000000,168.1186000000000,NULL,'12','active','2026-07-14 17:29:58','2026-07-14 18:50:53'),
(20,2,'EMP-020','4874','JOEL','SOYA','Security Guard-3',1344.9488000000000,168.1186000000000,NULL,'14','active','2026-07-14 17:29:58','2026-07-14 18:58:44'),
(21,2,'EMP-021','6527','DENNIS','VESAGAS','Security Guard-5',1565.5688000000000,195.6961000000000,NULL,'29','active','2026-07-14 17:29:58','2026-07-14 19:30:50'),
(22,2,'EMP-022','3987','MARK RONN','WASQUIN','Security Guard-2',1229.0288000000000,153.6286000000000,NULL,'13','active','2026-07-14 17:29:58','2026-07-14 18:54:59'),
(23,2,'EMP-023','1929','MARY JANE','YABUT','Security Guard-4',1418.6900000000000,177.3363000000000,NULL,'19','active','2026-07-14 17:29:58','2026-07-14 19:08:00'),
(24,2,'EMP-024','6388','RUBEN','ALIPIO','Officer-In-Charge',1659.9327000000000,207.4916000000000,NULL,'15','active','2026-07-14 17:29:58','2026-07-14 19:00:54'),
(25,2,'EMP-025','6509','MICHAEL BRYAN','ARCO','Shift-In-Charge',1394.3642000000000,174.2955000000000,NULL,'16','active','2026-07-14 17:29:58','2026-07-14 19:02:29'),
(26,2,'EMP-026','1657','MICHAEL','CORCUERA','Shift-In-Charge-2',1468.1054000000000,183.5132000000000,NULL,'22','active','2026-07-14 17:29:58','2026-07-14 19:14:46'),
(27,2,'EMP-027','1563','ROBERTO','MORALES','Team Leader',1369.6565000000000,171.2071000000000,NULL,'17','active','2026-07-14 17:29:58','2026-07-14 19:03:56');
/*!40000 ALTER TABLE `employees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `holiday_groups`
--

DROP TABLE IF EXISTS `holiday_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `holiday_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_holiday_groups_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `holiday_groups`
--

LOCK TABLES `holiday_groups` WRITE;
/*!40000 ALTER TABLE `holiday_groups` DISABLE KEYS */;
INSERT INTO `holiday_groups` VALUES
(1,'Angeles Holiday 2026',1,'2026-07-08 13:35:05','2026-07-08 15:15:16'),
(2,'Jaen Holiday 2026',1,'2026-07-09 01:36:38','2026-07-09 01:36:38');
/*!40000 ALTER TABLE `holiday_groups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `holidays`
--

DROP TABLE IF EXISTS `holidays`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `holidays` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `holiday_group_id` int(11) NOT NULL DEFAULT 1,
  `holiday_code` varchar(20) DEFAULT NULL,
  `holiday_date` date NOT NULL,
  `name` varchar(200) NOT NULL,
  `type` enum('regular','special') NOT NULL DEFAULT 'regular',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_holiday_group_date` (`holiday_group_id`,`holiday_date`),
  UNIQUE KEY `uniq_holiday_code` (`holiday_code`),
  KEY `idx_holidays_group` (`holiday_group_id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `holidays`
--

LOCK TABLES `holidays` WRITE;
/*!40000 ALTER TABLE `holidays` DISABLE KEYS */;
INSERT INTO `holidays` VALUES
(1,1,'HLDY-001','2026-01-01','New Year\'s Day','regular',1,'2026-07-08 15:15:03',NULL),
(2,1,'HLDY-002','2026-04-09','Araw ng Kagitingan','regular',1,'2026-07-08 15:15:03',NULL),
(3,1,'HLDY-003','2026-05-01','Labor Day','regular',1,'2026-07-08 15:15:03',NULL),
(4,1,'HLDY-004','2026-06-12','Independence Day','regular',1,'2026-07-08 15:15:03',NULL),
(5,1,'HLDY-005','2026-08-31','National Heroes Day','regular',1,'2026-07-08 15:15:03',NULL),
(6,1,'HLDY-006','2026-11-30','Bonifacio Day','regular',1,'2026-07-08 15:15:03',NULL),
(7,1,'HLDY-007','2026-12-25','Christmas Day','regular',1,'2026-07-08 15:15:03',NULL),
(8,1,'HLDY-008','2026-12-30','Rizal Day','regular',1,'2026-07-08 15:15:03',NULL),
(9,2,'HLDY-009','2026-01-01','New Year\'s Day','regular',1,'2026-07-09 01:36:38',NULL),
(10,2,'HLDY-010','2026-04-09','Araw ng Kagitingan','regular',1,'2026-07-09 01:36:38',NULL),
(11,2,'HLDY-011','2026-05-01','Labor Day','regular',1,'2026-07-09 01:36:38',NULL),
(12,2,'HLDY-012','2026-06-12','Independence Day','regular',1,'2026-07-09 01:36:38',NULL),
(13,2,'HLDY-013','2026-08-31','National Heroes Day','regular',1,'2026-07-09 01:36:38',NULL),
(14,2,'HLDY-014','2026-11-30','Bonifacio Day','regular',1,'2026-07-09 01:36:38',NULL),
(15,2,'HLDY-015','2026-12-25','Christmas Day','regular',1,'2026-07-09 01:36:38',NULL),
(16,2,'HLDY-016','2026-12-30','Rizal Day','regular',1,'2026-07-09 01:36:38',NULL);
/*!40000 ALTER TABLE `holidays` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `manpower_posting_requests`
--

DROP TABLE IF EXISTS `manpower_posting_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `manpower_posting_requests` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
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
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_mpr_submitted_by` (`submitted_by`),
  KEY `idx_mpr_agency_status` (`agency_id`,`status`),
  KEY `idx_mpr_approved_employee` (`approved_employee_id`),
  CONSTRAINT `fk_mpr_submitted_by` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `manpower_posting_requests`
--

LOCK TABLES `manpower_posting_requests` WRITE;
/*!40000 ALTER TABLE `manpower_posting_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `manpower_posting_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `manpower_schedule_proposals`
--

DROP TABLE IF EXISTS `manpower_schedule_proposals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
  `status` enum('draft','submitted','operation_approved','approved','rejected') NOT NULL DEFAULT 'draft',
  `requested_by` int(11) DEFAULT NULL,
  `requested_at` datetime DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `operation_reviewed_by` int(11) DEFAULT NULL,
  `operation_reviewed_at` datetime DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  KEY `fk_msp_requested_by` (`requested_by`),
  CONSTRAINT `fk_msp_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `manpower_schedule_proposals`
--

LOCK TABLES `manpower_schedule_proposals` WRITE;
/*!40000 ALTER TABLE `manpower_schedule_proposals` DISABLE KEYS */;
/*!40000 ALTER TABLE `manpower_schedule_proposals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_user_state` (`user_id`,`is_archived`,`is_read`,`created_at`),
  KEY `idx_notifications_actor` (`actor_user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES
(1,4,3,'tax_settings_submitted','Tax Change Waiting for Approval','Finance submitted tax change #1: Default.','/taxes',0,0,NULL,NULL,'2026-07-09 01:26:05','2026-07-09 01:26:05'),
(2,4,3,'payroll_rate_submitted','Payroll Rate Waiting for Approval','Finance submitted multiplier request #1: Default.','/rates',0,0,NULL,NULL,'2026-07-09 01:27:40','2026-07-09 01:27:40'),
(3,3,4,'payroll_rate_approved','Payroll Rate Approved','Finance Supervisor approved multiplier request #1: Default.','/rates',0,0,NULL,NULL,'2026-07-09 01:31:14','2026-07-09 01:31:14'),
(4,3,4,'tax_settings_approved','Tax Change Approved','Finance Supervisor approved tax request #1: Default.','/taxes',0,0,NULL,NULL,'2026-07-09 01:31:24','2026-07-09 01:31:24'),
(5,4,3,'payroll_position_submitted','Position Waiting for Approval','Finance submitted position request #1: Plain Guard.','/position',0,0,NULL,NULL,'2026-07-09 01:39:18','2026-07-09 01:39:18'),
(6,3,4,'payroll_position_approved','Position Approved','Finance Supervisor approved position request #1: Plain Guard.','/position',0,0,NULL,NULL,'2026-07-09 01:39:50','2026-07-09 01:39:50'),
(7,4,3,'payroll_position_submitted','Position Waiting for Approval','Finance submitted position request #2: Officer-In-Charge.','/position',0,0,NULL,NULL,'2026-07-14 13:56:28','2026-07-14 13:56:28'),
(8,4,3,'payroll_position_submitted','Position Waiting for Approval','Finance submitted position request #3: Shift-In-Charge.','/position',0,0,NULL,NULL,'2026-07-14 13:57:01','2026-07-14 13:57:01'),
(9,4,3,'payroll_position_submitted','Position Waiting for Approval','Finance submitted position request #4: Shift-In-Charge-2.','/position',0,0,NULL,NULL,'2026-07-14 13:58:39','2026-07-14 13:58:39'),
(10,3,4,'payroll_position_approved','Position Approved','Finance Supervisor approved position request #4: Shift-In-Charge-2.','/position',0,0,NULL,NULL,'2026-07-14 14:00:48','2026-07-14 14:00:48'),
(11,6,4,'payroll_position_updated','Position / Designation Updated','A position/designation update was approved: Shift-In-Charge-2.','/position',0,0,NULL,NULL,'2026-07-14 14:00:50','2026-07-14 14:00:50'),
(12,3,4,'payroll_position_approved','Position Approved','Finance Supervisor approved position request #3: Shift-In-Charge.','/position',0,0,NULL,NULL,'2026-07-14 14:00:52','2026-07-14 14:00:52'),
(13,6,4,'payroll_position_updated','Position / Designation Updated','A position/designation update was approved: Shift-In-Charge.','/position',0,0,NULL,NULL,'2026-07-14 14:00:55','2026-07-14 14:00:55'),
(14,3,4,'payroll_position_approved','Position Approved','Finance Supervisor approved position request #2: Officer-In-Charge.','/position',0,0,NULL,NULL,'2026-07-14 14:01:02','2026-07-14 14:01:02'),
(15,6,4,'payroll_position_updated','Position / Designation Updated','A position/designation update was approved: Officer-In-Charge.','/position',0,0,NULL,NULL,'2026-07-14 14:01:05','2026-07-14 14:01:05'),
(16,4,3,'payroll_position_submitted','Position Waiting for Approval','Finance submitted position request #5: Team Leader.','/position',0,0,NULL,NULL,'2026-07-14 14:03:45','2026-07-14 14:03:45'),
(17,4,3,'payroll_position_submitted','Position Waiting for Approval','Finance submitted position request #6: Security Guard.','/position',0,0,NULL,NULL,'2026-07-14 15:20:29','2026-07-14 15:20:29'),
(18,4,3,'payroll_position_submitted','Position Waiting for Approval','Finance submitted position request #7: Security Guard-2.','/position',0,0,NULL,NULL,'2026-07-14 15:21:27','2026-07-14 15:21:27'),
(19,4,3,'payroll_position_submitted','Position Waiting for Approval','Finance submitted position request #8: Security Guard-3.','/position',0,0,NULL,NULL,'2026-07-14 15:21:49','2026-07-14 15:21:49'),
(20,4,3,'payroll_position_submitted','Position Waiting for Approval','Finance submitted position request #9: Security Guard-4.','/position',0,0,NULL,NULL,'2026-07-14 15:22:10','2026-07-14 15:22:10'),
(21,4,3,'payroll_position_submitted','Position Waiting for Approval','Finance submitted position request #10: Security Guard-5.','/position',0,0,NULL,NULL,'2026-07-14 15:22:31','2026-07-14 15:22:31'),
(22,3,4,'payroll_position_approved','Position Approved','Finance Supervisor approved position request #10: Security Guard-5.','/position',0,0,NULL,NULL,'2026-07-14 15:23:37','2026-07-14 15:23:37'),
(23,6,4,'payroll_position_updated','Position / Designation Updated','A position/designation update was approved: Security Guard-5.','/position',0,0,NULL,NULL,'2026-07-14 15:23:41','2026-07-14 15:23:41'),
(24,3,4,'payroll_position_approved','Position Approved','Finance Supervisor approved position request #9: Security Guard-4.','/position',0,0,NULL,NULL,'2026-07-14 15:23:44','2026-07-14 15:23:44'),
(25,6,4,'payroll_position_updated','Position / Designation Updated','A position/designation update was approved: Security Guard-4.','/position',0,0,NULL,NULL,'2026-07-14 15:23:46','2026-07-14 15:23:46'),
(26,3,4,'payroll_position_approved','Position Approved','Finance Supervisor approved position request #8: Security Guard-3.','/position',0,0,NULL,NULL,'2026-07-14 15:23:49','2026-07-14 15:23:49'),
(27,6,4,'payroll_position_updated','Position / Designation Updated','A position/designation update was approved: Security Guard-3.','/position',0,0,NULL,NULL,'2026-07-14 15:23:52','2026-07-14 15:23:52'),
(28,3,4,'payroll_position_approved','Position Approved','Finance Supervisor approved position request #7: Security Guard-2.','/position',0,0,NULL,NULL,'2026-07-14 15:23:55','2026-07-14 15:23:55'),
(29,6,4,'payroll_position_updated','Position / Designation Updated','A position/designation update was approved: Security Guard-2.','/position',0,0,NULL,NULL,'2026-07-14 15:23:57','2026-07-14 15:23:57'),
(30,3,4,'payroll_position_approved','Position Approved','Finance Supervisor approved position request #6: Security Guard.','/position',0,0,NULL,NULL,'2026-07-14 15:24:00','2026-07-14 15:24:00'),
(31,6,4,'payroll_position_updated','Position / Designation Updated','A position/designation update was approved: Security Guard.','/position',0,0,NULL,NULL,'2026-07-14 15:24:02','2026-07-14 15:24:02'),
(32,3,4,'payroll_position_approved','Position Approved','Finance Supervisor approved position request #5: Team Leader.','/position',0,0,NULL,NULL,'2026-07-14 15:24:11','2026-07-14 15:24:11'),
(33,6,4,'payroll_position_updated','Position / Designation Updated','A position/designation update was approved: Team Leader.','/position',0,0,NULL,NULL,'2026-07-14 15:24:13','2026-07-14 15:24:13'),
(34,4,3,'payroll_position_submitted','Position Waiting for Approval','Finance submitted position request #11: Shift-In-Charge.','/position',0,0,NULL,NULL,'2026-07-14 16:02:48','2026-07-14 16:02:48'),
(35,3,4,'payroll_position_approved','Position Approved','Finance Supervisor approved position request #11: Shift-In-Charge.','/position',0,0,NULL,NULL,'2026-07-14 16:03:05','2026-07-14 16:03:05'),
(36,6,4,'payroll_position_updated','Position / Designation Updated','A position/designation update was approved: Shift-In-Charge.','/position',0,0,NULL,NULL,'2026-07-14 16:03:07','2026-07-14 16:03:07'),
(37,1,6,'overtime_schedule_routed','Scheduled Overtime Waiting for Review','367 schedule-based overtime requests for 2026-07-16 to 2026-07-31 are waiting for BU Head review.','/attendance/overtime',0,0,NULL,NULL,'2026-07-15 14:08:57','2026-07-15 14:08:57'),
(38,1,6,'attendance_submitted','Schedule Period Submitted','Agency #2, building #1, schedule period 2026-07-16 to 2026-07-31 was submitted for BU Operation review.','/timekeeping',0,0,NULL,NULL,'2026-07-15 14:14:51','2026-07-15 14:14:51'),
(39,1,7,'schedule_approved','Schedule Period Approved','Schedule period for agency #2, building #1, from 2026-07-16 to 2026-07-31 is final approved and ready for payroll preparation.','/timekeeping',0,0,NULL,NULL,'2026-07-15 16:01:21','2026-07-15 16:01:21'),
(40,3,7,'schedule_approved','Schedule Period Approved','Schedule period for agency #2, building #1, from 2026-07-16 to 2026-07-31 is final approved and ready for payroll preparation.','/timekeeping',0,0,NULL,NULL,'2026-07-15 16:01:21','2026-07-15 16:01:21'),
(41,6,7,'schedule_approved','Schedule Period Approved','Schedule period for agency #2, building #1, from 2026-07-16 to 2026-07-31 is final approved and ready for payroll preparation.','/timekeeping',0,0,NULL,NULL,'2026-07-15 16:01:21','2026-07-15 16:01:21'),
(42,1,8,'schedule_approved','Schedule Period Approved','Schedule period for agency #2, building #1, from 2026-07-16 to 2026-07-31 is final approved and ready for payroll preparation.','/timekeeping',0,0,NULL,NULL,'2026-07-15 16:28:38','2026-07-15 16:28:38'),
(43,3,8,'schedule_approved','Schedule Period Approved','Schedule period for agency #2, building #1, from 2026-07-16 to 2026-07-31 is final approved and ready for payroll preparation.','/timekeeping',0,0,NULL,NULL,'2026-07-15 16:28:38','2026-07-15 16:28:38'),
(44,6,8,'schedule_approved','Schedule Period Approved','Schedule period for agency #2, building #1, from 2026-07-16 to 2026-07-31 is final approved and ready for payroll preparation.','/timekeeping',0,0,NULL,NULL,'2026-07-15 16:28:38','2026-07-15 16:28:38');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `overtime_requests`
--

DROP TABLE IF EXISTS `overtime_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `overtime_requests` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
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
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ot_timesheet` (`timesheet_id`),
  KEY `idx_ot_agency_date` (`agency_id`,`work_date`),
  KEY `idx_ot_employee_date` (`employee_id`,`work_date`)
) ENGINE=InnoDB AUTO_INCREMENT=368 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `overtime_requests`
--

LOCK TABLES `overtime_requests` WRITE;
/*!40000 ALTER TABLE `overtime_requests` DISABLE KEYS */;
INSERT INTO `overtime_requests` VALUES
(1,-1876917780,1,2,'2026-07-16','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(2,-416829058,1,2,'2026-07-17','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(3,-2288472851,1,2,'2026-07-18','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(4,-4284507013,1,2,'2026-07-19','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(5,-2911996130,1,2,'2026-07-20','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(6,-3667310708,1,2,'2026-07-21','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(7,-1134553550,1,2,'2026-07-22','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(8,-882432344,1,2,'2026-07-23','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(9,-3724246125,1,2,'2026-07-25','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(10,-1156722135,1,2,'2026-07-26','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(11,-871701825,1,2,'2026-07-27','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(12,-3561828422,1,2,'2026-07-29','18:00:00','20:00:00','Imported from scheduling template',120,120,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(13,-3028990371,1,2,'2026-07-30','18:00:00','20:00:00','Imported from scheduling template',120,120,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(14,-3280832821,1,2,'2026-07-31','18:00:00','20:00:00','Imported from scheduling template',120,120,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(15,-406957284,2,2,'2026-07-16','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(16,-1866898546,2,2,'2026-07-17','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(17,-4294541795,2,2,'2026-07-18','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(18,-2298392949,2,2,'2026-07-19','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(19,-2903009924,2,2,'2026-07-21','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(20,-872495934,2,2,'2026-07-22','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(21,-1124469672,2,2,'2026-07-23','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(22,-3714227723,2,2,'2026-07-24','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(23,-2858790557,2,2,'2026-07-25','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(24,-862781223,2,2,'2026-07-26','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(25,-1147916209,2,2,'2026-07-27','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(26,-3570717216,2,2,'2026-07-28','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(27,-2748572342,2,2,'2026-07-29','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(28,-3272895315,2,2,'2026-07-30','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(29,-2880923190,24,2,'2026-07-16','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(30,-3702544032,24,2,'2026-07-17','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(31,-1276070705,24,2,'2026-07-18','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(32,-1777963200,24,2,'2026-07-20','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(33,-520003670,24,2,'2026-07-21','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(34,-2281173484,24,2,'2026-07-22','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(35,-4042310010,24,2,'2026-07-23','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(36,-1855214809,24,2,'2026-07-24','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(37,-429089871,24,2,'2026-07-25','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(38,-2157590005,24,2,'2026-07-26','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(39,-4154262883,24,2,'2026-07-27','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(40,-1730287858,24,2,'2026-07-28','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(41,-270870628,24,2,'2026-07-29','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(42,-1893900673,24,2,'2026-07-30','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(43,-132485399,24,2,'2026-07-31','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(44,-2212814987,3,2,'2026-07-16','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(45,-4108570653,3,2,'2026-07-17','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(46,-1683803532,3,2,'2026-07-18','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(47,-324795674,3,2,'2026-07-19','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(48,-1101665917,3,2,'2026-07-20','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(49,-917317355,3,2,'2026-07-21','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(50,-2946791249,3,2,'2026-07-22','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(51,-3634579399,3,2,'2026-07-23','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(52,-1187500644,3,2,'2026-07-24','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(53,-834724594,3,2,'2026-07-25','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(54,-2831790920,3,2,'2026-07-26','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(55,-3754853342,3,2,'2026-07-27','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(56,-1332846159,3,2,'2026-07-28','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(57,-1488004924,3,2,'2026-07-30','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(58,-800462762,3,2,'2026-07-31','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(59,-806496857,25,2,'2026-07-16','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(60,-1192565455,25,2,'2026-07-17','05:00:00','09:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(61,-3618244446,25,2,'2026-07-18','05:00:00','09:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(62,-2695706568,25,2,'2026-07-19','05:00:00','09:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(63,-4066172079,25,2,'2026-07-20','05:00:00','09:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(64,-2237393977,25,2,'2026-07-21','05:00:00','09:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(65,-475184515,25,2,'2026-07-22','05:00:00','09:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(66,-1800768789,25,2,'2026-07-23','05:00:00','09:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(67,-2184587296,25,2,'2026-07-25','05:00:00','09:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(68,-457144730,25,2,'2026-07-26','05:00:00','09:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(69,-1815628044,25,2,'2026-07-27','05:00:00','09:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(70,-4236727453,25,2,'2026-07-28','05:00:00','09:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(71,-2340447243,25,2,'2026-07-29','05:00:00','09:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(72,-3947359726,25,2,'2026-07-30','05:00:00','09:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(73,-2621496696,25,2,'2026-07-31','05:00:00','09:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(74,-4152101124,4,2,'2026-07-16','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(75,-2155559314,4,2,'2026-07-17','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(76,-281289731,4,2,'2026-07-18','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(77,-1740838037,4,2,'2026-07-19','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(78,-892534770,4,2,'2026-07-20','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(79,-1110822756,4,2,'2026-07-21','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(80,-2889592392,4,2,'2026-07-23','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(81,-845102059,4,2,'2026-07-24','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(82,-1163398013,4,2,'2026-07-25','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(83,-3696319175,4,2,'2026-07-26','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(84,-2874567249,4,2,'2026-07-27','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(85,-1290684246,4,2,'2026-07-29','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(86,-740937395,4,2,'2026-07-30','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(87,-1529806373,4,2,'2026-07-31','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(88,-3230380618,5,2,'2026-07-31','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(89,-457676699,6,2,'2026-07-16','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(90,-1816176397,6,2,'2026-07-17','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(91,-4244617884,6,2,'2026-07-18','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(92,-2348321290,6,2,'2026-07-19','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(93,-3641270637,6,2,'2026-07-20','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(94,-2920174075,6,2,'2026-07-21','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(95,-923205697,6,2,'2026-07-22','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(96,-1073754327,6,2,'2026-07-23','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(97,-3731137908,6,2,'2026-07-24','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(98,-2841875938,6,2,'2026-07-25','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(99,-812303448,6,2,'2026-07-26','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(100,-1198388430,6,2,'2026-07-27','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(101,-3620923743,6,2,'2026-07-28','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(102,-2698369481,6,2,'2026-07-29','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(103,-3071631546,6,2,'2026-07-31','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(104,-2162351092,7,2,'2026-07-16','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(105,-4159040354,7,2,'2026-07-17','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(106,-1734014707,7,2,'2026-07-18','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(107,-274581093,7,2,'2026-07-19','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(108,-1118579970,7,2,'2026-07-20','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(109,-900406676,7,2,'2026-07-21','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(110,-3685055672,7,2,'2026-07-23','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(111,-1170336027,7,2,'2026-07-24','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(112,-851892621,7,2,'2026-07-25','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(113,-2882504759,7,2,'2026-07-26','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(114,-3704141985,7,2,'2026-07-27','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(115,-1282909488,7,2,'2026-07-28','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(116,-997234086,7,2,'2026-07-29','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(117,-1538726979,7,2,'2026-07-30','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(118,-749743317,7,2,'2026-07-31','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(119,-1200421033,26,2,'2026-07-16','05:00:00','09:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(120,-2687817134,26,2,'2026-07-18','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(121,-3610502456,26,2,'2026-07-19','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(122,-2244087391,26,2,'2026-07-20','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(123,-4073012937,26,2,'2026-07-21','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(124,-1808559987,26,2,'2026-07-22','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(125,-483090405,26,2,'2026-07-23','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(126,-2192558662,26,2,'2026-07-24','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(127,-4121492176,26,2,'2026-07-25','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(128,-1822534506,26,2,'2026-07-26','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(129,-463903740,26,2,'2026-07-27','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(130,-2333705837,26,2,'2026-07-28','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(131,-4229871355,26,2,'2026-07-29','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(132,-2631483166,26,2,'2026-07-30','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(133,-3957198728,26,2,'2026-07-31','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(134,-4067837061,8,2,'2026-07-16','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(135,-2238805011,8,2,'2026-07-17','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(136,-365848962,8,2,'2026-07-18','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(137,-1657362708,8,2,'2026-07-19','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(138,-809022067,8,2,'2026-07-20','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(139,-1195344613,8,2,'2026-07-21','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(140,-3728135007,8,2,'2026-07-22','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(141,-928347754,8,2,'2026-07-24','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(142,-1079133948,8,2,'2026-07-25','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(143,-3646625606,8,2,'2026-07-26','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(144,-2925275088,8,2,'2026-07-27','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(145,-1055078977,8,2,'2026-07-28','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(146,-1239681751,8,2,'2026-07-29','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(147,-690193202,8,2,'2026-07-30','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(148,-1579463588,8,2,'2026-07-31','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(149,-1775438058,9,2,'2026-07-16','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(150,-517224572,9,2,'2026-07-17','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(151,-2389386733,9,2,'2026-07-18','18:00:00','22:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(152,-3701132938,9,2,'2026-07-21','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(153,-1167302448,9,2,'2026-07-22','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(154,-848605094,9,2,'2026-07-23','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(155,-2901424645,9,2,'2026-07-24','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(156,-3690400403,9,2,'2026-07-25','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(157,-1123965737,9,2,'2026-07-26','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(158,-905538495,9,2,'2026-07-27','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(159,-2772858414,9,2,'2026-07-28','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(160,-3527493304,9,2,'2026-07-29','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(161,-2995179357,9,2,'2026-07-30','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(162,-3313631179,9,2,'2026-07-31','16:00:00','22:00:00','Imported from scheduling template',360,360,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(163,-360395143,10,2,'2026-07-16','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(164,-1652293905,10,2,'2026-07-17','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(165,-4072873088,10,2,'2026-07-18','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(166,-2244226070,10,2,'2026-07-19','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(167,-3610625905,10,2,'2026-07-20','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(168,-960210525,10,2,'2026-07-22','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(169,-1312593611,10,2,'2026-07-23','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(170,-3495428968,10,2,'2026-07-24','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(171,-2808034302,10,2,'2026-07-25','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(172,-1045848644,10,2,'2026-07-26','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(173,-1230066386,10,2,'2026-07-27','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(174,-3656273731,10,2,'2026-07-28','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(175,-2934538197,10,2,'2026-07-29','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(176,-3459184176,10,2,'2026-07-30','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(177,-3106522790,10,2,'2026-07-31','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(178,-4191767934,11,2,'2026-07-17','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(179,-1768313071,11,2,'2026-07-18','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(180,-509698169,11,2,'2026-07-19','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(181,-1284541214,11,2,'2026-07-20','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(182,-999799688,11,2,'2026-07-21','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(183,-2728323634,11,2,'2026-07-22','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(184,-3583629988,11,2,'2026-07-23','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(185,-1274892039,11,2,'2026-07-24','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(186,-1023049617,11,2,'2026-07-25','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(187,-2784177707,11,2,'2026-07-26','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(188,-3539214013,11,2,'2026-07-27','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(189,-1112212268,11,2,'2026-07-28','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(190,-894186426,11,2,'2026-07-29','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(191,-1435220575,11,2,'2026-07-30','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(192,-579635913,11,2,'2026-07-31','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(193,-4181765912,12,2,'2026-07-16','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(194,-1778365065,12,2,'2026-07-19','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(195,-990796270,12,2,'2026-07-20','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(196,-1275685240,12,2,'2026-07-21','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(197,-3573561538,12,2,'2026-07-22','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(198,-2718369876,12,2,'2026-07-23','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(199,-1013161463,12,2,'2026-07-24','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(200,-1264889185,12,2,'2026-07-25','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(201,-3530423515,12,2,'2026-07-26','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(202,-2775239757,12,2,'2026-07-27','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(203,-903205340,12,2,'2026-07-28','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(204,-1121116490,12,2,'2026-07-29','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(205,-571828399,12,2,'2026-07-30','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(206,-1427265593,12,2,'2026-07-31','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(207,-1659233143,13,2,'2026-07-16','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(208,-367186913,13,2,'2026-07-17','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(209,-2237517424,13,2,'2026-07-18','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(210,-4066049766,13,2,'2026-07-19','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(211,-2695566721,13,2,'2026-07-20','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(212,-1319466157,13,2,'2026-07-22','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(213,-966935611,13,2,'2026-07-23','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(214,-2814824856,13,2,'2026-07-24','05:00:00','09:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(215,-3502366990,13,2,'2026-07-25','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(216,-1053786146,13,2,'2026-07-27','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(217,-2926615987,13,2,'2026-07-28','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(218,-3648498981,13,2,'2026-07-29','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(219,-3115328704,13,2,'2026-07-30','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(220,-3468104790,13,2,'2026-07-31','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(221,-377293560,14,2,'2026-07-16','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(222,-1635400302,14,2,'2026-07-17','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(223,-4056229887,14,2,'2026-07-18','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(224,-2260866921,14,2,'2026-07-19','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(225,-3560176654,14,2,'2026-07-20','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(226,-2738146456,14,2,'2026-07-21','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(227,-977116450,14,2,'2026-07-22','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(228,-1295691188,14,2,'2026-07-23','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(229,-3546167319,14,2,'2026-07-24','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(230,-1028675899,14,2,'2026-07-26','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(231,-1247242669,14,2,'2026-07-27','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(232,-3672667196,14,2,'2026-07-28','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(233,-2918139050,14,2,'2026-07-29','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(234,-3442003279,14,2,'2026-07-30','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(235,-3123707353,14,2,'2026-07-31','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(236,-2379761303,15,2,'2026-07-16','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(237,-4208948737,15,2,'2026-07-17','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(238,-1784703888,15,2,'2026-07-18','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(239,-493312774,15,2,'2026-07-19','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(240,-1335275617,15,2,'2026-07-20','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(241,-949059831,15,2,'2026-07-21','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(242,-2711146829,15,2,'2026-07-22','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(243,-3600802267,15,2,'2026-07-23','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(244,-1224438904,15,2,'2026-07-24','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(245,-1073497326,15,2,'2026-07-25','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(246,-2801079636,15,2,'2026-07-26','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(247,-3522307522,15,2,'2026-07-27','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(248,-1095579731,15,2,'2026-07-28','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(249,-1452114208,15,2,'2026-07-30','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(250,-562737590,15,2,'2026-07-31','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(251,-4198929511,16,2,'2026-07-16','18:00:00','20:00:00','Imported from scheduling template',120,120,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(252,-2369889521,16,2,'2026-07-17','18:00:00','20:00:00','Imported from scheduling template',120,120,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(253,-503232864,16,2,'2026-07-18','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(254,-1794738678,16,2,'2026-07-19','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(255,-940073617,16,2,'2026-07-20','18:00:00','20:00:00','Imported from scheduling template',120,120,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(256,-1326404103,16,2,'2026-07-21','18:00:00','20:00:00','Imported from scheduling template',120,120,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(257,-3590718397,16,2,'2026-07-22','18:00:00','20:00:00','Imported from scheduling template',120,120,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(258,-2701210411,16,2,'2026-07-23','18:00:00','20:00:00','Imported from scheduling template',120,120,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(259,-1063626376,16,2,'2026-07-24','18:00:00','20:00:00','Imported from scheduling template',120,120,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(260,-1214420510,16,2,'2026-07-25','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(261,-3513501604,16,2,'2026-07-26','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(262,-919857827,16,2,'2026-07-28','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(263,-1104468533,16,2,'2026-07-29','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(264,-554914768,16,2,'2026-07-30','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(265,-1444176710,16,2,'2026-07-31','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(266,-3450941225,17,2,'2026-07-31','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(267,-3693720774,27,2,'2026-07-16','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(268,-2871952464,27,2,'2026-07-17','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(269,-999397825,27,2,'2026-07-18','17:30:00','21:30:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(270,-1284942167,27,2,'2026-07-19','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(271,-510083632,27,2,'2026-07-20','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(272,-1767928486,27,2,'2026-07-21','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(273,-4033422108,27,2,'2026-07-22','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(274,-2272138122,27,2,'2026-07-23','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(275,-420120105,27,2,'2026-07-24','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(276,-1846392511,27,2,'2026-07-25','17:30:00','21:30:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(277,-4144293637,27,2,'2026-07-26','17:30:00','21:30:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(278,-2147735443,27,2,'2026-07-27','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(279,-280807938,27,2,'2026-07-28','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(280,-1740372628,27,2,'2026-07-29','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(281,-1887126503,27,2,'2026-07-31','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(282,-326584185,18,2,'2026-07-16','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(283,-1685092335,18,2,'2026-07-17','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(284,-4107233918,18,2,'2026-07-18','17:00:00','22:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(285,-2210945768,18,2,'2026-07-19','17:30:00','21:30:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(286,-3510219151,18,2,'2026-07-20','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(287,-2789114137,18,2,'2026-07-21','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(288,-1060622499,18,2,'2026-07-22','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(289,-1211162677,18,2,'2026-07-23','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(290,-3595859350,18,2,'2026-07-24','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(291,-2706588928,18,2,'2026-07-25','17:00:00','22:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(292,-1331504172,18,2,'2026-07-27','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(293,-3756145085,18,2,'2026-07-28','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(294,-2833582379,18,2,'2026-07-29','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(295,-3357704398,18,2,'2026-07-30','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(296,-3206918232,18,2,'2026-07-31','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(297,-2295466774,19,2,'2026-07-16','16:00:00','22:00:00','Imported from scheduling template',360,360,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(298,-4292164480,19,2,'2026-07-17','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(299,-1869227537,19,2,'2026-07-18','16:00:00','21:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(300,-409802375,19,2,'2026-07-19','17:00:00','22:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(301,-1251802592,19,2,'2026-07-20','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(302,-1033620854,19,2,'2026-07-21','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(303,-3549801562,19,2,'2026-07-23','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(304,-1307654649,19,2,'2026-07-24','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(305,-2751420629,19,2,'2026-07-26','17:00:00','22:00:00','Imported from scheduling template',300,300,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(306,-3573049411,19,2,'2026-07-27','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(307,-1145533906,19,2,'2026-07-28','16:00:00','20:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(308,-859850052,19,2,'2026-07-29','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(309,-1401408673,19,2,'2026-07-30','17:00:00','21:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(310,-612432951,19,2,'2026-07-31','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(311,-2830196041,20,2,'2026-07-16','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(312,-3753274847,20,2,'2026-07-17','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(313,-1326018638,20,2,'2026-07-18','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(314,-940458200,20,2,'2026-07-19','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(315,-1795140543,20,2,'2026-07-20','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(316,-502831913,20,2,'2026-07-21','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(317,-2230438547,20,2,'2026-07-22','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(318,-4093049349,20,2,'2026-07-23','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(319,-1838313382,20,2,'2026-07-24','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(320,-445996848,20,2,'2026-07-25','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(321,-2208042634,20,2,'2026-07-26','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(322,-1680089997,20,2,'2026-07-28','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(323,-321065755,20,2,'2026-07-29','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(324,-1944361726,20,2,'2026-07-30','15:00:00','19:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(325,-1142104496,21,2,'2026-07-17','16:00:00','22:00:00','Imported from scheduling template',360,360,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(326,-3568057377,21,2,'2026-07-18','16:00:00','22:00:00','Imported from scheduling template',360,360,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(327,-2745896119,21,2,'2026-07-19','16:00:00','22:00:00','Imported from scheduling template',360,360,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(328,-4049266640,21,2,'2026-07-20','16:00:00','22:00:00','Imported from scheduling template',360,360,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(329,-2254296902,21,2,'2026-07-21','16:00:00','22:00:00','Imported from scheduling template',360,360,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(330,-525633276,21,2,'2026-07-22','16:00:00','22:00:00','Imported from scheduling template',360,360,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(331,-1750316650,21,2,'2026-07-23','16:00:00','22:00:00','Imported from scheduling template',360,360,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(332,-4130808777,21,2,'2026-07-24','16:00:00','22:00:00','Imported from scheduling template',360,360,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(333,-2167411551,21,2,'2026-07-25','16:00:00','22:00:00','Imported from scheduling template',360,360,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(334,-406405861,21,2,'2026-07-26','16:00:00','22:00:00','Imported from scheduling template',360,360,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(335,-1866363507,21,2,'2026-07-27','16:00:00','22:00:00','Imported from scheduling template',360,360,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(336,-4286672866,21,2,'2026-07-28','16:00:00','22:00:00','Imported from scheduling template',360,360,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(337,-2290507636,21,2,'2026-07-29','16:00:00','22:00:00','Imported from scheduling template',360,360,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(338,-3896628881,21,2,'2026-07-30','16:00:00','22:00:00','Imported from scheduling template',360,360,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(339,-1149944790,22,2,'2026-07-16','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(340,-864940864,22,2,'2026-07-17','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(341,-3560300103,22,2,'2026-07-19','18:00:00','22:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(342,-2261005600,22,2,'2026-07-20','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(343,-4056090038,22,2,'2026-07-21','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(344,-1758090252,22,2,'2026-07-22','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(345,-533554330,22,2,'2026-07-23','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(346,-2175398201,22,2,'2026-07-24','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(347,-4138647983,22,2,'2026-07-25','18:00:00','22:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(348,-1873252373,22,2,'2026-07-26','18:00:00','22:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(349,-413180035,22,2,'2026-07-27','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(350,-2283781394,22,2,'2026-07-28','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(351,-4279799172,22,2,'2026-07-29','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(352,-2682192993,22,2,'2026-07-30','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(353,-3906483447,22,2,'2026-07-31','18:00:00','21:00:00','Imported from scheduling template',180,180,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(354,-3744436153,23,2,'2026-07-16','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(355,-2821242671,23,2,'2026-07-17','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(356,-949461694,23,2,'2026-07-18','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(357,-1334874664,23,2,'2026-07-19','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(358,-492927311,23,2,'2026-07-20','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(359,-1785088473,23,2,'2026-07-21','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(360,-4084144227,23,2,'2026-07-22','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(361,-437042518,23,2,'2026-07-24','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(362,-1829473728,23,2,'2026-07-25','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(363,-4093828218,23,2,'2026-07-26','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(364,-2198203628,23,2,'2026-07-27','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(365,-331018621,23,2,'2026-07-28','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(366,-1690157547,23,2,'2026-07-29','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38'),
(367,-75122702,23,2,'2026-07-30','03:00:00','07:00:00','Imported from scheduling template',240,240,'approved',8,'2026-07-15 16:28:38','Approved with schedule period. Schedule reviewed and verified. All employee shifts, and deployment details are correct.',0,'2026-07-15 14:08:57','2026-07-15 16:28:38');
/*!40000 ALTER TABLE `overtime_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll_approvals`
--

DROP TABLE IF EXISTS `payroll_approvals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
  `bu_head_received_at` datetime DEFAULT NULL,
  PRIMARY KEY (`payroll_run_id`),
  KEY `fk_pa_sub` (`submitted_by`),
  KEY `fk_pa_ag` (`agency_received_by`),
  KEY `fk_pa_fin` (`finance_ack_by`),
  KEY `fk_pa_fin2` (`finalized_by`),
  KEY `fk_pa_bu_head` (`bu_head_received_by`),
  KEY `fk_pa_operation` (`operation_approved_by`),
  CONSTRAINT `fk_pa_ag` FOREIGN KEY (`agency_received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pa_bu_head` FOREIGN KEY (`bu_head_received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pa_fin` FOREIGN KEY (`finance_ack_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pa_fin2` FOREIGN KEY (`finalized_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pa_operation` FOREIGN KEY (`operation_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pa_run` FOREIGN KEY (`payroll_run_id`) REFERENCES `payroll_runs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pa_sub` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_approvals`
--

LOCK TABLES `payroll_approvals` WRITE;
/*!40000 ALTER TABLE `payroll_approvals` DISABLE KEYS */;
/*!40000 ALTER TABLE `payroll_approvals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll_items`
--

DROP TABLE IF EXISTS `payroll_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payroll_items` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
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
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pi_run` (`payroll_run_id`),
  KEY `fk_pi_emp` (`employee_id`),
  CONSTRAINT `fk_pi_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  CONSTRAINT `fk_pi_run` FOREIGN KEY (`payroll_run_id`) REFERENCES `payroll_runs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_items`
--

LOCK TABLES `payroll_items` WRITE;
/*!40000 ALTER TABLE `payroll_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `payroll_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll_multiplier_profile_requests`
--

DROP TABLE IF EXISTS `payroll_multiplier_profile_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payroll_multiplier_profile_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `target_profile_id` int(11) DEFAULT NULL,
  `action` varchar(20) NOT NULL DEFAULT 'create',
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
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `submitted_by` int(11) DEFAULT NULL,
  `submitted_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pmpr_status` (`status`),
  KEY `idx_pmpr_target` (`target_profile_id`),
  KEY `idx_pmpr_submitted_by` (`submitted_by`),
  KEY `idx_pmpr_reviewed_by` (`reviewed_by`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_multiplier_profile_requests`
--

LOCK TABLES `payroll_multiplier_profile_requests` WRITE;
/*!40000 ALTER TABLE `payroll_multiplier_profile_requests` DISABLE KEYS */;
INSERT INTO `payroll_multiplier_profile_requests` VALUES
(1,NULL,'create','Default',NULL,1.0000,1.2500,1.0000,2.6000,1.3000,1.6900,1.3000,1.6900,0.1000,'approved',3,'2026-07-09 01:27:40',4,'2026-07-09 01:31:14',NULL,'2026-07-09 01:27:40','2026-07-09 01:31:14');
/*!40000 ALTER TABLE `payroll_multiplier_profile_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll_multiplier_profiles`
--

DROP TABLE IF EXISTS `payroll_multiplier_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payroll_multiplier_profiles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_payroll_multiplier_profiles_name` (`name`),
  KEY `idx_payroll_multiplier_profiles_active` (`is_active`),
  KEY `fk_pmp_created_by` (`created_by`),
  KEY `fk_pmp_updated_by` (`updated_by`),
  CONSTRAINT `fk_pmp_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pmp_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_multiplier_profiles`
--

LOCK TABLES `payroll_multiplier_profiles` WRITE;
/*!40000 ALTER TABLE `payroll_multiplier_profiles` DISABLE KEYS */;
INSERT INTO `payroll_multiplier_profiles` VALUES
(1,'Default',NULL,1.0000,1.2500,1.0000,2.6000,1.3000,1.6900,1.3000,1.6900,0.1000,1,3,4,'2026-07-09 01:31:14','2026-07-09 01:31:14');
/*!40000 ALTER TABLE `payroll_multiplier_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll_position_requests`
--

DROP TABLE IF EXISTS `payroll_position_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payroll_position_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `target_position_id` int(11) DEFAULT NULL,
  `agency_id` int(11) DEFAULT NULL,
  `action` varchar(20) NOT NULL DEFAULT 'create',
  `position_name` varchar(160) NOT NULL,
  `rates_description` varchar(255) DEFAULT NULL,
  `monthly_salary` decimal(12,2) NOT NULL DEFAULT 0.00,
  `monthly_no_of_days` decimal(10,2) NOT NULL DEFAULT 0.00,
  `daily_rate` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `hourly_rate` decimal(12,4) NOT NULL DEFAULT 0.0000,
  `multiplier_profile_id` int(11) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `submitted_by` int(11) DEFAULT NULL,
  `submitted_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ppr_status` (`status`),
  KEY `idx_ppr_target` (`target_position_id`),
  KEY `idx_ppr_submitted_by` (`submitted_by`),
  KEY `idx_ppr_reviewed_by` (`reviewed_by`),
  KEY `idx_ppr_multiplier` (`multiplier_profile_id`),
  KEY `idx_ppr_agency` (`agency_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_position_requests`
--

LOCK TABLES `payroll_position_requests` WRITE;
/*!40000 ALTER TABLE `payroll_position_requests` DISABLE KEYS */;
INSERT INTO `payroll_position_requests` VALUES
(1,NULL,NULL,'create','Plain Guard',NULL,32000.00,26.00,1230.7692,153.8462,1,'approved',3,'2026-07-09 01:39:18',4,'2026-07-09 01:39:50',NULL,'2026-07-09 01:39:18','2026-07-09 01:39:50'),
(2,NULL,2,'create','Officer-In-Charge',NULL,43158.25,26.00,1659.9327,207.4916,1,'approved',3,'2026-07-14 13:56:28',4,'2026-07-14 14:01:02',NULL,'2026-07-14 13:56:28','2026-07-14 14:01:02'),
(3,NULL,2,'create','Shift-In-Charge',NULL,36253.74,26.00,1394.3746,174.2968,1,'approved',3,'2026-07-14 13:57:01',4,'2026-07-14 14:00:52',NULL,'2026-07-14 13:57:01','2026-07-14 14:00:52'),
(4,NULL,2,'create','Shift-In-Charge-2',NULL,38170.74,26.00,1468.1054,183.5132,1,'approved',3,'2026-07-14 13:58:39',4,'2026-07-14 14:00:48',NULL,'2026-07-14 13:58:39','2026-07-14 14:00:48'),
(5,NULL,2,'create','Team Leader',NULL,35611.07,26.00,1369.6565,171.2071,1,'approved',3,'2026-07-14 14:03:45',4,'2026-07-14 15:24:11',NULL,'2026-07-14 14:03:45','2026-07-14 15:24:11'),
(6,NULL,2,'create','Security Guard',NULL,37982.75,26.00,1460.8750,182.6094,1,'approved',3,'2026-07-14 15:20:29',4,'2026-07-14 15:24:00',NULL,'2026-07-14 15:20:29','2026-07-14 15:24:00'),
(7,NULL,2,'create','Security Guard-2',NULL,31954.75,26.00,1229.0288,153.6286,1,'approved',3,'2026-07-14 15:21:27',4,'2026-07-14 15:23:55',NULL,'2026-07-14 15:21:27','2026-07-14 15:23:55'),
(8,NULL,2,'create','Security Guard-3',NULL,34968.67,26.00,1344.9488,168.1186,1,'approved',3,'2026-07-14 15:21:49',4,'2026-07-14 15:23:49',NULL,'2026-07-14 15:21:49','2026-07-14 15:23:49'),
(9,NULL,2,'create','Security Guard-4',NULL,36885.94,26.00,1418.6900,177.3363,1,'approved',3,'2026-07-14 15:22:10',4,'2026-07-14 15:23:44',NULL,'2026-07-14 15:22:10','2026-07-14 15:23:44'),
(10,NULL,2,'create','Security Guard-5',NULL,40704.79,26.00,1565.5688,195.6961,1,'approved',3,'2026-07-14 15:22:31',4,'2026-07-14 15:23:37',NULL,'2026-07-14 15:22:31','2026-07-14 15:23:37'),
(11,3,2,'update','Shift-In-Charge',NULL,36253.47,26.00,1394.3642,174.2955,1,'approved',3,'2026-07-14 16:02:48',4,'2026-07-14 16:03:05',NULL,'2026-07-14 16:02:48','2026-07-14 16:03:05');
/*!40000 ALTER TABLE `payroll_position_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll_positions`
--

DROP TABLE IF EXISTS `payroll_positions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payroll_positions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `agency_id` int(11) DEFAULT NULL,
  `position_name` varchar(120) NOT NULL,
  `rates_description` varchar(255) DEFAULT NULL,
  `monthly_salary` decimal(12,2) NOT NULL,
  `monthly_no_of_days` decimal(10,2) NOT NULL,
  `daily_rate` decimal(18,13) NOT NULL,
  `hourly_rate` decimal(18,13) NOT NULL,
  `multiplier_profile_id` int(11) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_payroll_positions_name` (`position_name`),
  KEY `idx_payroll_positions_active` (`is_active`),
  KEY `fk_pp_multiplier_profile` (`multiplier_profile_id`),
  KEY `fk_pp_created_by` (`created_by`),
  KEY `fk_pp_updated_by` (`updated_by`),
  KEY `idx_payroll_positions_agency` (`agency_id`),
  CONSTRAINT `fk_pp_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pp_multiplier_profile` FOREIGN KEY (`multiplier_profile_id`) REFERENCES `payroll_multiplier_profiles` (`id`),
  CONSTRAINT `fk_pp_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_positions`
--

LOCK TABLES `payroll_positions` WRITE;
/*!40000 ALTER TABLE `payroll_positions` DISABLE KEYS */;
INSERT INTO `payroll_positions` VALUES
(1,NULL,'Plain Guard',NULL,32000.00,26.00,1230.7692000000000,153.8462000000000,1,1,3,4,'2026-07-09 01:39:50','2026-07-09 01:39:50'),
(2,2,'Shift-In-Charge-2',NULL,38170.74,26.00,1468.1054000000000,183.5132000000000,1,1,3,4,'2026-07-14 14:00:48','2026-07-14 14:00:48'),
(3,2,'Shift-In-Charge',NULL,36253.74,26.00,1394.3746000000000,174.2968000000000,1,0,3,4,'2026-07-14 14:00:52','2026-07-14 16:03:05'),
(4,2,'Officer-In-Charge',NULL,43158.25,26.00,1659.9327000000000,207.4916000000000,1,1,3,4,'2026-07-14 14:01:02','2026-07-14 14:01:02'),
(5,2,'Security Guard-5',NULL,40704.79,26.00,1565.5688000000000,195.6961000000000,1,1,3,4,'2026-07-14 15:23:37','2026-07-14 15:23:37'),
(6,2,'Security Guard-4',NULL,36885.94,26.00,1418.6900000000000,177.3363000000000,1,1,3,4,'2026-07-14 15:23:44','2026-07-14 15:23:44'),
(7,2,'Security Guard-3',NULL,34968.67,26.00,1344.9488000000000,168.1186000000000,1,1,3,4,'2026-07-14 15:23:49','2026-07-14 15:23:49'),
(8,2,'Security Guard-2',NULL,31954.75,26.00,1229.0288000000000,153.6286000000000,1,1,3,4,'2026-07-14 15:23:55','2026-07-14 15:23:55'),
(9,2,'Security Guard',NULL,37982.75,26.00,1460.8750000000000,182.6094000000000,1,1,3,4,'2026-07-14 15:24:00','2026-07-14 15:24:00'),
(10,2,'Team Leader',NULL,35611.07,26.00,1369.6565000000000,171.2071000000000,1,1,3,4,'2026-07-14 15:24:11','2026-07-14 15:24:11'),
(11,2,'Shift-In-Charge',NULL,36253.47,26.00,1394.3642000000000,174.2955000000000,1,1,3,4,'2026-07-14 16:03:05','2026-07-14 16:03:05');
/*!40000 ALTER TABLE `payroll_positions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll_runs`
--

DROP TABLE IF EXISTS `payroll_runs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payroll_runs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `agency_id` int(11) NOT NULL,
  `building_id` int(11) NOT NULL,
  `cutoff_start` date NOT NULL,
  `cutoff_end` date NOT NULL,
  `status` enum('draft','agency_submitted','operation_approved','finance_approved','bu_head_approved','treasury_released') NOT NULL DEFAULT 'draft',
  `locked_at` datetime DEFAULT NULL,
  `locked_by` int(11) DEFAULT NULL,
  `invoice_path` varchar(255) DEFAULT NULL,
  `invoice_original_name` varchar(255) DEFAULT NULL,
  `invoice_uploaded_by` int(11) DEFAULT NULL,
  `invoice_uploaded_at` datetime DEFAULT NULL,
  `payment_proof_path` varchar(255) DEFAULT NULL,
  `payment_proof_original_name` varchar(255) DEFAULT NULL,
  `payment_uploaded_by` int(11) DEFAULT NULL,
  `payment_uploaded_at` datetime DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `deactivated_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_payroll_run_agency_building_cutoff` (`agency_id`,`building_id`,`cutoff_start`,`cutoff_end`),
  KEY `idx_pr_agency` (`agency_id`),
  KEY `idx_pr_building` (`building_id`),
  KEY `fk_pr_user` (`created_by`),
  KEY `fk_pr_locked_by` (`locked_by`),
  KEY `idx_payroll_runs_status` (`status`),
  CONSTRAINT `fk_pr_agency` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`),
  CONSTRAINT `fk_pr_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`),
  CONSTRAINT `fk_pr_locked_by` FOREIGN KEY (`locked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pr_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_runs`
--

LOCK TABLES `payroll_runs` WRITE;
/*!40000 ALTER TABLE `payroll_runs` DISABLE KEYS */;
/*!40000 ALTER TABLE `payroll_runs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reliever_posting_requests`
--

DROP TABLE IF EXISTS `reliever_posting_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reliever_posting_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_id` int(11) NOT NULL,
  `reliever_employee_id` int(11) DEFAULT NULL,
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
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_employee_id` (`employee_id`),
  KEY `idx_agency_id` (`agency_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reliever_posting_requests`
--

LOCK TABLES `reliever_posting_requests` WRITE;
/*!40000 ALTER TABLE `reliever_posting_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `reliever_posting_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tax_setting_requests`
--

DROP TABLE IF EXISTS `tax_setting_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tax_setting_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `target_tax_setting_id` int(11) DEFAULT NULL,
  `action` varchar(20) NOT NULL DEFAULT 'create',
  `name` varchar(120) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `vat_rate` decimal(10,4) NOT NULL DEFAULT 0.0000,
  `withholding_rate` decimal(10,4) NOT NULL DEFAULT 0.0000,
  `notes` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `submitted_by` int(11) DEFAULT NULL,
  `submitted_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tax_setting_requests_status` (`status`),
  KEY `idx_tax_setting_requests_target` (`target_tax_setting_id`),
  KEY `idx_tax_setting_requests_submitted_by` (`submitted_by`),
  KEY `idx_tax_setting_requests_reviewed_by` (`reviewed_by`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tax_setting_requests`
--

LOCK TABLES `tax_setting_requests` WRITE;
/*!40000 ALTER TABLE `tax_setting_requests` DISABLE KEYS */;
INSERT INTO `tax_setting_requests` VALUES
(1,NULL,'create','Default',NULL,0.1200,0.0200,'Default Tax','approved',3,'2026-07-09 01:26:05',4,'2026-07-09 01:31:24',NULL,'2026-07-09 01:26:05','2026-07-09 01:31:24');
/*!40000 ALTER TABLE `tax_setting_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tax_settings`
--

DROP TABLE IF EXISTS `tax_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tax_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(120) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `vat_rate` decimal(10,4) NOT NULL DEFAULT 0.0000,
  `withholding_rate` decimal(10,4) NOT NULL DEFAULT 0.0000,
  `notes` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tax_settings_active` (`is_active`),
  KEY `idx_tax_settings_updated_by` (`updated_by`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tax_settings`
--

LOCK TABLES `tax_settings` WRITE;
/*!40000 ALTER TABLE `tax_settings` DISABLE KEYS */;
INSERT INTO `tax_settings` VALUES
(1,'Default',NULL,0.1200,0.0200,'Default Tax',1,4,'2026-07-09 01:31:24','2026-07-09 01:31:24');
/*!40000 ALTER TABLE `tax_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `timesheets`
--

DROP TABLE IF EXISTS `timesheets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `timesheets` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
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
  `minutes_regular_nd` int(11) NOT NULL DEFAULT 0,
  `minutes_ot_nd` int(11) NOT NULL DEFAULT 0,
  `raw_minutes_regular_nd` int(11) NOT NULL DEFAULT 0,
  `raw_minutes_ot_nd` int(11) NOT NULL DEFAULT 0,
  `is_rest_day` tinyint(1) NOT NULL DEFAULT 0,
  `holiday_type` enum('regular','special') DEFAULT NULL,
  `validation_status` varchar(40) NOT NULL DEFAULT 'valid',
  `validation_reason` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_timesheet` (`employee_id`,`work_date`),
  KEY `idx_ts_date` (`work_date`),
  KEY `idx_ts_building_date` (`building_id`,`work_date`),
  KEY `idx_ts_validation` (`validation_status`,`work_date`),
  CONSTRAINT `fk_ts_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ts_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `timesheets`
--

LOCK TABLES `timesheets` WRITE;
/*!40000 ALTER TABLE `timesheets` DISABLE KEYS */;
INSERT INTO `timesheets` VALUES
(1,6,1,'2026-07-14','2026-07-14 21:01:41','2026-07-14 21:01:41',0,0,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 16:10:16'),
(2,21,1,'2026-07-14','2026-07-14 22:11:06','2026-07-14 22:11:06',0,0,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 16:10:16'),
(3,1,1,'2026-07-15','2026-07-15 07:08:05','2026-07-15 18:22:24',674,674,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(4,3,1,'2026-07-15','2026-07-15 20:58:43','2026-07-15 20:58:43',0,0,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(5,4,1,'2026-07-15','2026-07-15 18:04:00','2026-07-15 18:05:34',1,1,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(6,5,1,'2026-07-15','2026-07-15 21:02:51','2026-07-15 21:02:51',0,0,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(7,6,1,'2026-07-15','2026-07-15 18:18:49','2026-07-15 18:18:49',0,0,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(8,8,1,'2026-07-15','2026-07-15 20:02:10','2026-07-15 20:02:10',0,0,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(9,9,1,'2026-07-15','2026-07-15 06:28:05','2026-07-15 19:05:46',757,757,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(10,11,1,'2026-07-15','2026-07-15 18:20:45','2026-07-15 18:20:45',0,0,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(11,13,1,'2026-07-15','2026-07-15 18:22:32','2026-07-15 18:22:32',0,0,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(12,14,1,'2026-07-15','2026-07-15 20:04:07','2026-07-15 20:04:07',0,0,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(13,16,1,'2026-07-15','2026-07-15 06:27:01','2026-07-15 19:00:04',753,753,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(14,17,1,'2026-07-15','2026-07-15 06:58:54','2026-07-15 06:58:54',0,0,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(15,18,1,'2026-07-15','2026-07-15 21:00:02','2026-07-15 21:00:11',0,0,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(16,20,1,'2026-07-15','2026-07-15 06:27:57','2026-07-15 19:00:11',753,753,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(17,21,1,'2026-07-15','2026-07-15 22:09:39','2026-07-15 22:09:39',0,0,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(18,22,1,'2026-07-15','2026-07-15 09:20:53','2026-07-15 20:58:53',698,698,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(19,23,1,'2026-07-15','2026-07-15 06:27:15','2026-07-15 18:57:29',750,750,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(20,1,1,'2026-07-16','2026-07-16 18:23:42',NULL,0,0,0,0,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(21,2,1,'2026-07-16','2026-07-16 07:47:36','2026-07-16 20:00:04',0,0,0,480,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(22,3,1,'2026-07-16','2026-07-16 06:44:54','2026-07-16 19:05:15',0,0,0,480,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(23,4,1,'2026-07-16','2026-07-16 09:15:34','2026-07-16 21:00:28',0,0,0,480,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(24,6,1,'2026-07-16','2026-07-16 18:21:32',NULL,0,0,0,0,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(25,7,1,'2026-07-16','2026-07-16 09:19:45','2026-07-16 21:02:31',0,0,0,480,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(26,8,1,'2026-07-16','2026-07-16 06:28:47','2026-07-16 19:00:05',0,0,0,480,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(27,9,1,'2026-07-16','2026-07-16 06:28:26','2026-07-16 19:04:14',0,0,0,480,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(28,10,1,'2026-07-16','2026-07-16 06:31:22','2026-07-16 19:01:49',0,0,0,480,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(29,11,1,'2026-07-16','2026-07-16 07:00:11','2026-07-16 07:00:11',0,0,0,0,0,0,0,0,0,0,0,1,NULL,'no_schedule','No approved duty schedule found for this date.','2026-07-16 16:10:16','2026-07-16 21:18:42'),
(30,12,1,'2026-07-16','2026-07-16 07:45:09','2026-07-16 20:09:45',0,0,0,480,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(31,13,1,'2026-07-16','2026-07-16 18:22:35',NULL,0,0,0,0,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(32,14,1,'2026-07-16','2026-07-16 07:15:22','2026-07-16 21:00:04',0,0,0,480,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(33,16,1,'2026-07-16','2026-07-16 09:19:37','2026-07-16 20:02:20',0,0,0,480,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(34,18,1,'2026-07-16','2026-07-16 08:52:16','2026-07-16 21:05:44',0,0,0,480,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(35,19,1,'2026-07-16','2026-07-16 07:19:53','2026-07-16 07:19:53',0,0,0,480,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(36,20,1,'2026-07-16','2026-07-16 06:28:38','2026-07-16 19:00:42',0,0,0,480,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(37,22,1,'2026-07-16','2026-07-16 09:09:34','2026-07-16 21:01:20',0,0,0,480,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(38,24,1,'2026-07-16','2026-07-16 07:30:41','2026-07-16 20:04:57',0,0,0,480,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(39,25,1,'2026-07-16','2026-07-16 08:45:48','2026-07-16 21:00:10',0,0,0,480,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(40,27,1,'2026-07-16','2026-07-16 08:27:34','2026-07-16 21:00:18',0,0,0,480,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 16:10:16','2026-07-16 21:18:42'),
(41,15,1,'2026-07-16','2026-07-16 18:24:21',NULL,0,0,0,0,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 21:18:42','2026-07-16 21:18:42'),
(42,23,1,'2026-07-16','2026-07-16 18:23:33',NULL,0,0,0,0,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 21:18:42','2026-07-16 21:18:42'),
(43,26,1,'2026-07-16','2026-07-16 20:46:44',NULL,0,0,0,0,0,0,0,0,0,0,0,0,NULL,'valid',NULL,'2026-07-16 21:18:42','2026-07-16 21:18:42');
/*!40000 ALTER TABLE `timesheets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_buildings`
--

DROP TABLE IF EXISTS `user_buildings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_buildings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `building_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_building` (`user_id`,`building_id`),
  KEY `idx_ub_user` (`user_id`),
  KEY `idx_ub_building` (`building_id`),
  CONSTRAINT `fk_ub_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ub_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_buildings`
--

LOCK TABLES `user_buildings` WRITE;
/*!40000 ALTER TABLE `user_buildings` DISABLE KEYS */;
INSERT INTO `user_buildings` VALUES
(3,3,1,'2026-07-09 01:24:36'),
(4,3,2,'2026-07-09 01:24:36'),
(5,4,1,'2026-07-09 01:25:07'),
(6,4,2,'2026-07-09 01:25:07'),
(7,2,1,'2026-07-14 00:27:10'),
(8,2,2,'2026-07-14 00:27:10'),
(9,2,3,'2026-07-14 00:27:10'),
(10,2,4,'2026-07-14 00:27:10'),
(11,7,1,'2026-07-15 15:20:38'),
(12,7,2,'2026-07-15 15:20:38'),
(13,7,3,'2026-07-15 15:20:38'),
(14,7,4,'2026-07-15 15:20:38'),
(16,8,1,'2026-07-15 16:27:05');
/*!40000 ALTER TABLE `user_buildings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_code` varchar(20) DEFAULT NULL,
  `name` varchar(160) NOT NULL,
  `username` varchar(80) NOT NULL,
  `email` varchar(160) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `role` enum('admin','operation','agency','finance','bu_head','treasury','finance_supervisor','security_head') NOT NULL,
  `agency_id` int(11) DEFAULT NULL,
  `building_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `deactivated_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `uniq_users_user_code` (`user_code`),
  KEY `fk_user_agency` (`agency_id`),
  KEY `idx_users_building_id` (`building_id`),
  KEY `idx_users_inactive_cleanup` (`is_active`,`deactivated_at`),
  CONSTRAINT `fk_user_agency` FOREIGN KEY (`agency_id`) REFERENCES `agencies` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_users_building` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'USR-001','System Admin','JDNSI_system_admin','lpdcabe@gmail.com','$2y$10$5jsrbTJHyE5ISEMEK3Mzb.SWbjlQOUga0JWaTAovSTiaMq.Tj4x7.',0,'admin',NULL,NULL,1,NULL,'2026-07-08 13:33:51','2026-07-08 13:35:46'),
(2,'USR-002','Lance Cabe','JDNSI_head','cabelance2@gmail.com','$2y$10$3iY9pEck3wD2O0MD3X37G.3F6HBpW.luOUdQFe1Z7z6m8P4sy8mA.',0,'security_head',NULL,1,1,NULL,'2026-07-08 16:01:03','2026-07-14 00:27:10'),
(3,'USR-003','JDNSI_finance','JDNSI_finance','cabelance30@gmail.com','$2y$10$zCnW.dz8COVHDs9cDqtdjumPhl3YAV0AUNob2qjOEmYp7BqkmN4MG',0,'finance',NULL,1,1,NULL,'2026-07-09 01:24:36','2026-07-09 01:25:38'),
(4,'USR-004','JDNSI_supervisor','JDNSI_supervisor','cabelance32@gmail.com','$2y$10$7re5vPP856BCcoBlfrHgA.zG3NM6UUmiBawoEYZ44b5F.gnDG98FK',0,'finance_supervisor',NULL,1,1,NULL,'2026-07-09 01:25:07','2026-07-09 01:28:26'),
(5,'USR-005','Ms. Regine Fercol','Regine Fercol','reginefercol17@gmail.com','$2y$10$OJRn8vX9hiIWXSlXEUdH2eGidpMlSJ91V0wb7bYP1GDYeqO6QAR96',1,'agency',1,NULL,1,NULL,'2026-07-09 02:00:59','2026-07-16 14:30:48'),
(6,'USR-006','Ms. Sophia Marquez','Sophia Marquez','grandiosesec@yahoo.com.ph','$2y$10$zfBFVVac/mkDGnktRXB4luBIkIA9zd/m1ZMq7u1HDdTl8tXTgCNYO',0,'agency',2,NULL,1,NULL,'2026-07-14 00:26:21','2026-07-14 05:10:09'),
(7,'USR-007','sechead','sechead','pdimabuyu2@gmail.com','$2y$10$JX/bP7ocxhkCE1wX4SDbLukF2WIHwhS8ZiquqEcWwrEfvZddblqS2',0,'security_head',NULL,1,1,NULL,'2026-07-15 15:20:38','2026-07-15 15:26:56'),
(8,'USR-008','JDNSI_BUHEAD','JDNSI_BUHEAD','cabelance20@gmail.com','$2y$10$nVbIq6sbx.cW5dU09hPFceA7zKWN7s.12OvKaziyOaf9r4REaaB3W',0,'bu_head',NULL,1,1,NULL,'2026-07-15 16:26:19','2026-07-15 16:27:49'),
(9,'USR-009','Gemmabel Guerra','Gemmabel Guerra','glocke_2002@yahoo.com','$2y$10$yMA2Zfj7/IIwHQ4nvKsTY.qsiCDBlKqxpLaEwrYUAcy2HcyEp1jam',1,'agency',1,NULL,1,NULL,'2026-07-16 14:32:44',NULL),
(10,'USR-010','Rlyn Reyes','Rlyn Reyes','rlynreyes.glocke@gmail.com','$2y$10$vhn2QzonH1oGJjj2GivOu.hxJwlfha5XaVvr9EigmPqZm42s.j6zy',1,'agency',1,NULL,1,NULL,'2026-07-16 14:33:14',NULL),
(11,'USR-011','Raichel Bulanadi','Raichel Bulanadi','chelbasilio05@yahoo.com','$2y$10$WE.1Veh5fk6fonlYwuc3s.ibuFBWb22cGPOKxE3.wttipAOA4/tFy',1,'agency',3,NULL,1,NULL,'2026-07-16 14:33:52',NULL),
(12,'USR-012','Nicole Demate','Nicole Demate','gssc003042011@gmail.com','$2y$10$2gY8/1iCWoNzvnrf.aADpuJC7KmRnfw/rgez0zAgdX86T6jLODsXO',1,'agency',2,NULL,1,NULL,'2026-07-16 14:50:05',NULL),
(13,'USR-013','Josefina Paminna','Josefina Paminna','bantayansf@yahoo.com','$2y$10$Ayu9SyV/bZc3O4/3U4ijCeFtYvNQGGAQ1t4AOpQ1CrXhWq9o9ZNau',1,'agency',3,NULL,1,NULL,'2026-07-16 14:53:23',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'payroll_standard'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-07-16 21:25:31
