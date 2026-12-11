-- MySQL dump 10.13  Distrib 8.4.13, for Linux (x86_64)
--
-- Host: localhost    Database: bcms
-- ------------------------------------------------------
-- Server version	8.4.13-0ubuntu0.26.04.1

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admins` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'အသုံးပြုသူအမည်',
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'အီးမေးလ်',
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'လုံခြုံစွာ Hash လုပ်ထားသော စကားဝှက်',
  `full_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'အမည်အပြည့်အစုံ',
  `is_active` tinyint(1) NOT NULL DEFAULT '1' COMMENT 'အသုံးပြုခွင့်အခြေအနေ',
  `last_login_at` datetime DEFAULT NULL COMMENT 'နောက်ဆုံးဝင်ရောက်ချိန်',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admins`
--

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES (1,'admin','admin123@gmail.com','$2y$12$5335fCKfrP9Q7E1hDqBjYOHHhU/sv/bSftRQNCAQQXDAcCtGMwNc2','admin',1,'2026-12-10 03:46:52','2026-12-01 04:25:10','2026-12-10 03:46:52');
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attachments`
--

DROP TABLE IF EXISTS `attachments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `attachments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `inspection_id` bigint unsigned DEFAULT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'မူရင်းဖိုင်အမည်',
  `stored_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'သိမ်းဆည်းထားသောဖိုင်အမည်',
  `file_path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ဖိုင်တည်နေရာ',
  `file_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ဖိုင်အမျိုးအစား',
  `file_size` bigint unsigned NOT NULL COMMENT 'ဖိုင်အရွယ်အစား',
  `description` text COLLATE utf8mb4_unicode_ci COMMENT 'ဖိုင်အကြောင်းအရာ',
  `uploaded_by` bigint unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_attachment_admin` (`uploaded_by`),
  KEY `idx_attachment_project` (`project_id`),
  KEY `idx_attachments_inspection_id` (`inspection_id`),
  CONSTRAINT `fk_attachment_admin` FOREIGN KEY (`uploaded_by`) REFERENCES `admins` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_attachment_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_attachments_inspection` FOREIGN KEY (`inspection_id`) REFERENCES `site_inspections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attachments`
--

LOCK TABLES `attachments` WRITE;
/*!40000 ALTER TABLE `attachments` DISABLE KEYS */;
INSERT INTO `attachments` VALUES (2,7,6,'Screenshot 2026-06-30 211700.png','1aa27d7d238bc7d5be4d39ef9b558126.png','uploads/documents/1aa27d7d238bc7d5be4d39ef9b558126.png','image/png',67302,NULL,1,'2026-12-10 04:46:40');
/*!40000 ALTER TABLE `attachments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` bigint unsigned DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'လုပ်ဆောင်မှုအမျိုးအစား',
  `entity_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'သက်ဆိုင်ရာအချက်အလက်အမျိုးအစား',
  `entity_id` bigint unsigned DEFAULT NULL COMMENT 'သက်ဆိုင်ရာ Record ID',
  `old_values` json DEFAULT NULL COMMENT 'အရင်တန်ဖိုးများ',
  `new_values` json DEFAULT NULL COMMENT 'ပြောင်းလဲထားသောတန်ဖိုးများ',
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_admin` (`admin_id`),
  KEY `idx_audit_entity` (`entity_type`,`entity_id`),
  KEY `idx_audit_created` (`created_at`),
  CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `data_reviews`
--

DROP TABLE IF EXISTS `data_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `data_reviews` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `review_status` enum('pending','under_review','needs_correction','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `review_notes` text COLLATE utf8mb4_unicode_ci COMMENT 'စစ်ဆေးချက်နှင့် မှတ်ချက်',
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_review_admin` (`reviewed_by`),
  KEY `idx_review_project` (`project_id`),
  KEY `idx_review_status` (`review_status`),
  CONSTRAINT `fk_review_admin` FOREIGN KEY (`reviewed_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_review_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `data_reviews`
--

LOCK TABLES `data_reviews` WRITE;
/*!40000 ALTER TABLE `data_reviews` DISABLE KEYS */;
INSERT INTO `data_reviews` VALUES (2,7,'approved',NULL,1,'2026-12-10 05:11:36','2026-12-10 05:09:52'),(3,6,'approved',NULL,1,'2026-12-10 05:17:23','2026-12-10 05:15:58'),(4,5,'under_review',NULL,1,'2026-12-10 05:25:52','2026-12-10 05:25:52'),(5,4,'needs_correction',NULL,1,'2026-12-10 05:26:31','2026-12-10 05:26:31'),(6,3,'approved',NULL,1,'2026-12-10 05:27:36','2026-12-10 05:27:10');
/*!40000 ALTER TABLE `data_reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `decisions`
--

DROP TABLE IF EXISTS `decisions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `decisions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `decision_title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ဆုံးဖြတ်ချက်အမည်',
  `identified_issue` text COLLATE utf8mb4_unicode_ci COMMENT 'တွေ့ရှိသောပြဿနာ',
  `analysis` text COLLATE utf8mb4_unicode_ci COMMENT 'သုံးသပ်ချက်',
  `decision_description` text COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ဆုံးဖြတ်ချက်အသေးစိတ်',
  `action_plan` text COLLATE utf8mb4_unicode_ci COMMENT 'ဆောင်ရွက်ရန်အစီအစဉ်',
  `priority` enum('low','medium','high','critical') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'medium',
  `decision_date` date NOT NULL,
  `follow_up_date` date DEFAULT NULL,
  `decision_status` enum('open','in_progress','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `outcome` text COLLATE utf8mb4_unicode_ci COMMENT 'ဆောင်ရွက်မှုရလဒ်',
  `created_by` bigint unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_decision_admin` (`created_by`),
  KEY `idx_decision_project` (`project_id`),
  KEY `idx_decision_status` (`decision_status`),
  KEY `idx_decision_followup` (`follow_up_date`),
  CONSTRAINT `fk_decision_admin` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_decision_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `decisions`
--

LOCK TABLES `decisions` WRITE;
/*!40000 ALTER TABLE `decisions` DISABLE KEYS */;
INSERT INTO `decisions` VALUES (2,6,'coin',NULL,NULL,'ci=oin',NULL,'medium','2026-12-10','2026-12-19','completed',NULL,1,'2026-12-10 05:18:20','2026-12-10 05:51:45');
/*!40000 ALTER TABLE `decisions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `progress_records`
--

DROP TABLE IF EXISTS `progress_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `progress_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `progress_date` date NOT NULL COMMENT 'တိုးတက်မှုမှတ်တမ်းရက်စွဲ',
  `progress_percentage` decimal(5,2) NOT NULL COMMENT 'ပြီးစီးမှုရာခိုင်နှုန်း',
  `progress_description` text COLLATE utf8mb4_unicode_ci COMMENT 'တိုးတက်မှုအသေးစိတ်',
  `progress_remarks` text COLLATE utf8mb4_unicode_ci COMMENT 'မှတ်ချက်',
  `created_by` bigint unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_progress_admin` (`created_by`),
  KEY `idx_progress_project_date` (`project_id`,`progress_date`),
  CONSTRAINT `fk_progress_admin` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_progress_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_progress_percentage` CHECK ((`progress_percentage` between 0 and 100))
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `progress_records`
--

LOCK TABLES `progress_records` WRITE;
/*!40000 ALTER TABLE `progress_records` DISABLE KEYS */;
INSERT INTO `progress_records` VALUES (2,7,'2026-12-10',0.16,'Foundation excavation work has been completed. Site preparation and soil leveling have been carried out. Foundation construction work is currently in progress.','Construction work is progressing according to the initial project plan. Regular site inspections are recommended to monitor construction quality and progress.',1,'2026-12-10 04:43:41'),(3,6,'2026-12-10',0.31,NULL,NULL,1,'2026-12-10 05:14:35'),(4,3,'2026-12-10',0.53,NULL,NULL,1,'2026-12-10 05:28:55');
/*!40000 ALTER TABLE `progress_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_budgets`
--

DROP TABLE IF EXISTS `project_budgets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_budgets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `approval_order` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'အတည်ပြုမိန့်',
  `estimated_cost_millions` decimal(18,2) NOT NULL DEFAULT '0.00' COMMENT 'ခန့်မှန်းကုန်ကျစရိတ် ကျပ်သန်း',
  `work_value` decimal(18,2) NOT NULL DEFAULT '0.00' COMMENT 'လုပ်ငန်းတန်ဖိုး',
  `budget_type` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ဘဏ္ဍာငွေအမျိုးအစား',
  `fund_type` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ရန်ပုံငွေအမျိုးအစား',
  `tender_system` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'လုပ်ငန်းဆောင်ရွက်သည့်စနစ်',
  `compliance_checked` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'လုပ်ထုံးလုပ်နည်းနှင့်အညီ စစ်ဆေးပြီးမှု',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `proposed_fund` decimal(18,2) DEFAULT NULL,
  `approved_amount_millions` decimal(18,2) DEFAULT NULL,
  `funding_organization` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fund_title` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `returned_to_department` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `project_id` (`project_id`),
  KEY `idx_budget_type` (`budget_type`),
  KEY `idx_fund_type` (`fund_type`),
  CONSTRAINT `fk_budget_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_budget_estimated_cost` CHECK ((`estimated_cost_millions` >= 0)),
  CONSTRAINT `chk_budget_work_value` CHECK ((`work_value` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_budgets`
--

LOCK TABLES `project_budgets` WRITE;
/*!40000 ALTER TABLE `project_budgets` DISABLE KEYS */;
INSERT INTO `project_budgets` VALUES (2,7,NULL,0.00,5000000.00,'ငွေလုံးငွေရင်းအသုံးစရိတ်','နိုင်ငံတော်ဘတ်ဂျက်','အခြား',0,'2026-12-10 04:32:06','2026-12-10 04:32:06',5000000.00,4500000.00,'Ministry of construction','နိုင်ငံတော်ဘတ်ဂျက်',0);
/*!40000 ALTER TABLE `project_budgets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_developers`
--

DROP TABLE IF EXISTS `project_developers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_developers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `developer_type` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ဆောင်ရွက်မှုပုံစံ',
  `developer_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ဆောင်ရွက်သည့်အဖွဲ့အမည်',
  `pic_name` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'တာဝန်ခံအမည်',
  `pic_position` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'တာဝန်ခံရာထူး',
  `pic_address` text COLLATE utf8mb4_unicode_ci COMMENT 'တာဝန်ခံလိပ်စာ',
  `pic_phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'တာဝန်ခံဖုန်း',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `pic_email` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `project_id` (`project_id`),
  KEY `idx_developer_name` (`developer_name`),
  CONSTRAINT `fk_developer_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_developers`
--

LOCK TABLES `project_developers` WRITE;
/*!40000 ALTER TABLE `project_developers` DISABLE KEYS */;
INSERT INTO `project_developers` VALUES (2,7,'အခြား','Department of Building . Ministry of Construction','Aung Aung','Project Manager','Zabuthiri township , Nay Pyi Taw, Myanmar','09123456789','2026-12-10 04:32:06','2026-12-10 04:32:06','test@example.com');
/*!40000 ALTER TABLE `project_developers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `projects`
--

DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `projects` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'လုပ်ငန်းကုဒ်',
  `project_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'လုပ်ငန်းအမည်',
  `work_category` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'လုပ်ငန်းအမျိုးအစား',
  `construction_type` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'အဆောက်အဦအမျိုးအစား',
  `engineering_type` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'အင်ဂျင်နီယာအမျိုးအစား',
  `building_count` int unsigned NOT NULL DEFAULT '1' COMMENT 'အဆောက်အဦအရေအတွက်',
  `floors` int unsigned DEFAULT NULL COMMENT 'အထပ်အရေအတွက်',
  `area_size` decimal(15,2) DEFAULT NULL COMMENT 'အကျယ်အဝန်း',
  `area_unit` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'အကျယ်အဝန်းယူနစ်',
  `building_style` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'အဆောက်အဦပုံစံ',
  `ministry_org` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ဆောင်ရွက်သည့်အဖွဲ့အစည်း',
  `executing_body` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'အကောင်အထည်ဖော်သည့်အဖွဲ့',
  `fiscal_year` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ဘဏ္ဍာနှစ်',
  `completion_percentage` decimal(5,2) NOT NULL DEFAULT '0.00' COMMENT 'လုပ်ငန်းပြီးစီးမှုရာခိုင်နှုန်း',
  `location` text COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'လုပ်ငန်းတည်နေရာ',
  `longitude` decimal(11,8) DEFAULT NULL COMMENT 'Longitude',
  `latitude` decimal(10,8) DEFAULT NULL COMMENT 'Latitude',
  `remarks` text COLLATE utf8mb4_unicode_ci COMMENT 'မှတ်ချက်',
  `project_status` enum('planned','ongoing','completed','on_hold','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'planned' COMMENT 'လုပ်ငန်းအခြေအနေ',
  `workflow_status` enum('collect_store','refine','report_analyze','make_decision') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'collect_store',
  `created_by` bigint unsigned NOT NULL COMMENT 'ဖန်တီးသူ',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `state_region` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `district` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `township` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `town` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `village` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foundation_type` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `project_width` decimal(12,2) DEFAULT NULL,
  `project_length` decimal(12,2) DEFAULT NULL,
  `project_height` decimal(12,2) DEFAULT NULL,
  `floor_height` decimal(12,2) DEFAULT NULL,
  `room_layout` text COLLATE utf8mb4_unicode_ci,
  `awarding_ministry` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `awarding_department` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `project_code` (`project_code`),
  KEY `fk_projects_admin` (`created_by`),
  KEY `idx_project_name` (`project_name`),
  KEY `idx_project_status` (`project_status`),
  KEY `idx_project_fiscal_year` (`fiscal_year`),
  KEY `idx_project_workflow` (`workflow_status`),
  CONSTRAINT `fk_projects_admin` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_project_completion` CHECK ((`completion_percentage` between 0 and 100)),
  CONSTRAINT `chk_project_latitude` CHECK (((`latitude` is null) or (`latitude` between -(90) and 90))),
  CONSTRAINT `chk_project_longitude` CHECK (((`longitude` is null) or (`longitude` between -(180) and 180)))
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `projects`
--

LOCK TABLES `projects` WRITE;
/*!40000 ALTER TABLE `projects` DISABLE KEYS */;
INSERT INTO `projects` VALUES (2,'TEST-MAP-001','Yangon Government Office Building','Public Building','Reinforced Concrete',NULL,1,NULL,NULL,NULL,NULL,'Demo Ministry',NULL,'2026-2027',0.00,'Yangon, Myanmar - Demo Location',96.19510000,16.86610000,NULL,'planned','collect_store',1,'2026-12-08 14:08:08','2026-12-08 14:08:08','Yangon Region',NULL,'Bahan',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(3,'TEST-MAP-002','Naypyidaw Public Hospital Building','Public Building','Reinforced Concrete',NULL,1,NULL,NULL,NULL,NULL,'Demo Ministry',NULL,'2026-2027',0.53,'Naypyidaw, Myanmar - Demo Location',96.07850000,19.76330000,NULL,'planned','report_analyze',1,'2026-12-08 14:08:08','2026-12-10 05:28:55','Naypyidaw Union Territory',NULL,'Zabuthiri',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(4,'TEST-MAP-003','Mandalay Education Building','Educational Building','Reinforced Concrete',NULL,1,NULL,NULL,NULL,NULL,'Demo Ministry',NULL,'2026-2027',0.00,'Mandalay, Myanmar - Demo Location',96.08910000,21.95880000,NULL,'planned','refine',1,'2026-12-08 14:08:08','2026-12-10 05:26:13','Mandalay Region',NULL,'Chanayethazan',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(5,'TEST-MAP-004','Bago Township Office Building','Public Building','Reinforced Concrete',NULL,1,NULL,NULL,NULL,NULL,'Demo Ministry',NULL,'2026-2027',0.00,'Bago, Myanmar - Demo Location',96.47970000,17.33670000,NULL,'planned','refine',1,'2026-12-08 14:08:08','2026-12-10 05:23:27','Bago Region',NULL,'Bago',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(6,'TEST-MAP-005','Taunggyi Community Building','Community Building','Reinforced Concrete',NULL,1,NULL,NULL,NULL,NULL,'Demo Ministry',NULL,'2026-2027',0.31,'Taunggyi, Myanmar - Demo Location',97.03780000,20.78920000,NULL,'planned','make_decision',1,'2026-12-08 14:08:08','2026-12-10 05:17:35','Shan State',NULL,'Taunggyi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(7,'BCMS-TEST-001','Nay Pyi daw Office Building','ရုံးအဆောက်အဦ','အသစ်ဆောက်လုပ်ခြင်း',NULL,1,NULL,NULL,NULL,NULL,'Department of Building, Ministry of Construction',NULL,'၂၀၂၆/၂၇',0.16,'နေပြည်တော်ပြည်ထောင်စုနယ်မြေ, zabuthiri, zabuthiri, nay pyi taw, zabuthiri',96.07850000,19.76330000,'Test project for BCMS system functionality and construction project workflow testing.','planned','report_analyze',1,'2026-12-10 04:32:06','2026-12-10 05:11:41','နေပြည်တော်ပြည်ထောင်စုနယ်မြေ','zabuthiri','zabuthiri','nay pyi taw','zabuthiri',NULL,NULL,NULL,NULL,NULL,NULL,'ဆောက်လုပ်ရေးဝန်ကြီးဌာန','Department of Building',NULL,NULL);
/*!40000 ALTER TABLE `projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_inspections`
--

DROP TABLE IF EXISTS `site_inspections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_inspections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `inspection_date` date NOT NULL,
  `inspector_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `inspection_status` enum('pending','completed','needs_attention') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `general_notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_inspection_project` (`project_id`),
  KEY `idx_inspection_date` (`inspection_date`),
  KEY `fk_inspection_admin` (`created_by`),
  CONSTRAINT `fk_inspection_admin` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_inspection_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_inspections`
--

LOCK TABLES `site_inspections` WRITE;
/*!40000 ALTER TABLE `site_inspections` DISABLE KEYS */;
INSERT INTO `site_inspections` VALUES (6,7,'2026-12-10','Aung Aung','pending','The construction site was inspected to assess the current site conditions and foundation preparation. Foundation excavation has been completed, and soil leveling work has been carried out. Further inspection is required to ensure construction quality and site safety.',1,'2026-12-10 04:46:40',NULL),(7,6,'2026-12-10','Muu Yar','pending',NULL,1,'2026-12-10 05:15:30',NULL);
/*!40000 ALTER TABLE `site_inspections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_observations`
--

DROP TABLE IF EXISTS `site_observations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_observations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `inspection_id` bigint unsigned NOT NULL,
  `observation_type` enum('site_condition','issue','finding') COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `recommendation` text COLLATE utf8mb4_unicode_ci,
  `resolution_status` enum('open','in_progress','resolved') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_observation_inspection` (`inspection_id`),
  KEY `idx_observation_status` (`resolution_status`),
  CONSTRAINT `fk_observation_inspection` FOREIGN KEY (`inspection_id`) REFERENCES `site_inspections` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_observations`
--

LOCK TABLES `site_observations` WRITE;
/*!40000 ALTER TABLE `site_observations` DISABLE KEYS */;
INSERT INTO `site_observations` VALUES (6,6,'site_condition','Uneven Soil Level in Foundation Area','During the site inspection, uneven soil levels were observed in some areas of the foundation site. Additional soil leveling and compaction work are required before proceeding with the next construction stage.',NULL,'open','2026-12-10 04:46:40',NULL),(7,7,'finding','Uneven Soil Level in Foundation Area','During the site inspection, uneven soil levels were observed in some areas of the foundation site. Additional soil leveling and compaction work are required before proceeding with the next construction stage.',NULL,'in_progress','2026-12-10 05:15:30',NULL);
/*!40000 ALTER TABLE `site_observations` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-10  7:22:27
