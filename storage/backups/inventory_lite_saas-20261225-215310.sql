/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.19-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: inventory_lite_saas
-- ------------------------------------------------------
-- Server version	10.11.19-MariaDB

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
-- Table structure for table `accounts`
--

DROP TABLE IF EXISTS `accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `accounts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `name` varchar(120) NOT NULL,
  `type` enum('cash','bank','wallet') NOT NULL DEFAULT 'cash',
  `account_number` varchar(64) DEFAULT NULL,
  `bank_name` varchar(120) DEFAULT NULL,
  `opening_balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `current_balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_accounts_biz` (`business_id`),
  CONSTRAINT `fk_accounts_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accounts`
--

LOCK TABLES `accounts` WRITE;
/*!40000 ALTER TABLE `accounts` DISABLE KEYS */;
INSERT INTO `accounts` VALUES
(1,1,'Cash in Hand','cash',NULL,'Main Counter',45000.00,52400.00,1,'2026-12-25 19:56:25'),
(2,1,'Nabil Bank Current','bank','01201017500123','Nabil Bank Ltd.',185000.00,172500.00,1,'2026-12-25 19:56:25'),
(3,1,'eSewa Merchant Wallet','wallet','9841234567','eSewa',12000.00,18500.00,1,'2026-12-25 19:56:25'),
(4,1,'Khalti Merchant Wallet','wallet','9841234567','Khalti',8500.00,9600.00,1,'2026-12-25 19:56:25');
/*!40000 ALTER TABLE `accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `entity_type` varchar(48) NOT NULL,
  `entity_id` bigint(20) unsigned DEFAULT NULL,
  `entity_number` varchar(64) DEFAULT NULL,
  `action` enum('CREATE','UPDATE','DELETE','VOID','REVERSE','EXPORT','PAYMENT','STOCK') NOT NULL,
  `changes` text DEFAULT NULL,
  `performed_by` bigint(20) unsigned DEFAULT NULL,
  `performed_by_name` varchar(120) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_biz_created` (`business_id`,`created_at`),
  KEY `idx_audit_biz_entity` (`business_id`,`entity_type`),
  CONSTRAINT `fk_audit_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES
(1,1,'business',1,'HIMALAYAN-MART','CREATE','{\"note\":\"Demo workspace initialized with Nepal VAT & FY 2083\\/84 data\"}',1,'Aarav Shrestha','127.0.0.1','2026-12-25 19:21:53'),
(2,1,'sale',6,'SALE-83/84-0006','CREATE','{\"invoice\":\"INV-83\\/84-0006\",\"total\":169.5,\"paid\":169.5,\"due\":0,\"method\":\"cash\"}',1,'Aarav Shrestha','::1','2026-12-25 19:47:12'),
(3,1,'business',1,'logo','UPDATE','{\"uploaded\":\"assets\\/uploads\\/branding\\/biz1_logo_813a671d.jpg\"}',1,'Aarav Shrestha','::1','2026-12-25 20:37:59'),
(4,1,'business',1,'stamp','UPDATE','{\"uploaded\":\"assets\\/uploads\\/branding\\/biz1_stamp_59475116.jpg\"}',1,'Aarav Shrestha','::1','2026-12-25 20:38:08'),
(5,1,'business',1,'signature','UPDATE','{\"uploaded\":\"assets\\/uploads\\/branding\\/biz1_signature_7e9a4b92.png\"}',1,'Aarav Shrestha','::1','2026-12-25 20:38:34');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business_members`
--

DROP TABLE IF EXISTS `business_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `business_members` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `role` enum('owner','admin','staff','auditor') NOT NULL DEFAULT 'staff',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_member_business_user` (`business_id`,`user_id`),
  KEY `idx_member_user` (`user_id`),
  CONSTRAINT `fk_members_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_members_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business_members`
--

LOCK TABLES `business_members` WRITE;
/*!40000 ALTER TABLE `business_members` DISABLE KEYS */;
INSERT INTO `business_members` VALUES
(1,1,1,'owner','2026-12-25 19:21:53'),
(2,2,2,'owner','2026-12-25 19:53:31'),
(3,3,4,'owner','2026-12-25 20:06:14'),
(4,4,5,'owner','2026-12-25 20:06:14'),
(5,5,6,'owner','2026-12-25 20:06:15'),
(6,6,7,'owner','2026-12-25 21:21:50');
/*!40000 ALTER TABLE `business_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `businesses`
--

DROP TABLE IF EXISTS `businesses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `businesses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(160) NOT NULL,
  `owner_id` bigint(20) unsigned NOT NULL,
  `phone` varchar(32) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `tax_registration_type` enum('NONE','PAN','VAT') NOT NULL DEFAULT 'NONE',
  `pan_number` varchar(32) DEFAULT NULL,
  `vat_number` varchar(32) DEFAULT NULL,
  `vat_rate` decimal(5,2) NOT NULL DEFAULT 13.00,
  `currency` enum('NPR','USD','EUR','INR') NOT NULL DEFAULT 'NPR',
  `status` enum('active','suspended') NOT NULL DEFAULT 'active',
  `timezone` varchar(64) NOT NULL DEFAULT 'Asia/Kathmandu',
  `date_format` varchar(32) NOT NULL DEFAULT 'BS_AD',
  `invoice_footer` text DEFAULT NULL,
  `logo_url` varchar(255) DEFAULT NULL,
  `stamp_url` varchar(255) DEFAULT NULL,
  `signature_url` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_businesses_owner` (`owner_id`),
  CONSTRAINT `fk_businesses_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `businesses`
--

LOCK TABLES `businesses` WRITE;
/*!40000 ALTER TABLE `businesses` DISABLE KEYS */;
INSERT INTO `businesses` VALUES
(1,'Himalayan Mart Pvt. Ltd.',1,'01-4422334','info@himalayanmart.com.np','New Baneshwor, Kathmandu, Nepal','VAT','601234567','601234567',13.00,'NPR','active','Asia/Kathmandu','BS_AD','Thank you for shopping with Himalayan Mart! Goods once sold cannot be returned without bill.',NULL,NULL,NULL,'2026-12-25 19:21:53','2026-12-25 20:45:12'),
(2,'Hostiva',2,'9762948720',NULL,'jamungachi','PAN','0564879',NULL,13.00,'NPR','active','Asia/Kathmandu','BS_AD',NULL,NULL,NULL,NULL,'2026-12-25 19:53:31','2026-12-25 19:53:31'),
(3,'Sagar Electronics',4,'9800000000','sagar@inventorylite.app','Sagar Electronics, Kathmandu, Nepal','NONE',NULL,NULL,13.00,'NPR','active','Asia/Kathmandu','BS_AD',NULL,NULL,NULL,NULL,'2026-12-25 20:06:14','2026-12-25 20:06:14'),
(4,'Mountain Cafe',5,'9800000000','tara@inventorylite.app','Mountain Cafe, Kathmandu, Nepal','NONE',NULL,NULL,13.00,'NPR','active','Asia/Kathmandu','BS_AD',NULL,NULL,NULL,NULL,'2026-12-25 20:06:14','2026-12-25 20:06:14'),
(5,'Prithvi Hardware',6,'9800000000','bibek@inventorylite.app','Prithvi Hardware, Kathmandu, Nepal','NONE',NULL,NULL,13.00,'NPR','active','Asia/Kathmandu','BS_AD',NULL,NULL,NULL,NULL,'2026-12-25 20:06:15','2026-12-25 20:06:15'),
(6,'Hostiva',7,'9762948720',NULL,'jamungachi','NONE',NULL,NULL,13.00,'NPR','active','Asia/Kathmandu','BS_AD',NULL,NULL,NULL,NULL,'2026-12-25 21:21:50','2026-12-25 21:21:50');
/*!40000 ALTER TABLE `businesses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_biz_name` (`business_id`,`name`),
  KEY `idx_categories_biz` (`business_id`),
  CONSTRAINT `fk_categories_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES
(1,1,'Groceries & Staples','Rice, dal, oil, flour and daily kitchen staples','2026-12-25 19:21:53','2026-12-25 19:21:53'),
(2,1,'Beverages & Tea','Nepali CTC tea, coffee, juices and cold drinks','2026-12-25 19:21:53','2026-12-25 19:21:53'),
(3,1,'Snacks & Instant Foods','Wai Wai, biscuits, chips and packaged snacks','2026-12-25 19:21:53','2026-12-25 19:21:53'),
(4,1,'Personal Care','Soaps, shampoos, toothpaste and hygiene essentials','2026-12-25 19:21:53','2026-12-25 19:21:53'),
(5,1,'Household','Detergents, dishwash and cleaning supplies','2026-12-25 19:21:53','2026-12-25 19:21:53');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `name` varchar(160) NOT NULL,
  `phone` varchar(32) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `pan_number` varchar(32) DEFAULT NULL,
  `total_due` decimal(14,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_customers_biz_name` (`business_id`,`name`),
  KEY `idx_customers_biz_due` (`business_id`,`total_due`),
  CONSTRAINT `fk_customers_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES
(1,1,'Sita Devi Karki','9851112233','sita.karki@gmail.com','Koteshwor, Kathmandu','302445511',4250.00,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(2,1,'Ramesh Bahadur Thapa','9849876543',NULL,'Baneshwor Height, Kathmandu',NULL,1850.00,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(3,1,'Bikash Gurung (Everest Cafe)','9801234567','everestcafe@gmail.com','Jhamsikhel, Lalitpur','609887766',8420.00,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(4,1,'Anita Maharjan','9813456789',NULL,'Patan Durbar Square, Lalitpur',NULL,0.00,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(5,1,'Walk-in / Cash Customer','9800000000',NULL,'Kathmandu',NULL,0.00,'2026-12-25 19:21:53','2026-12-25 19:21:53');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employees`
--

DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `employees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `name` varchar(140) NOT NULL,
  `designation` varchar(100) DEFAULT NULL,
  `phone` varchar(32) DEFAULT NULL,
  `pan_number` varchar(32) DEFAULT NULL,
  `basic_salary` decimal(14,2) NOT NULL DEFAULT 0.00,
  `allowance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `joined_date` date DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_emp_biz` (`business_id`),
  CONSTRAINT `fk_emp_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employees`
--

LOCK TABLES `employees` WRITE;
/*!40000 ALTER TABLE `employees` DISABLE KEYS */;
INSERT INTO `employees` VALUES
(1,1,'Prakash Adhikari','Store Manager','9841002233','109223344',28000.00,4000.00,'2025-04-14','active','2026-12-25 20:30:59'),
(2,1,'Sunita Lama','POS Cashier','9808112233','109556677',18000.00,2000.00,'2025-07-16','active','2026-12-25 20:30:59');
/*!40000 ALTER TABLE `employees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expenses`
--

DROP TABLE IF EXISTS `expenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `expenses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `category` varchar(80) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `amount` decimal(14,2) NOT NULL,
  `expense_date` date NOT NULL,
  `payment_method` enum('cash','eSewa','Khalti','bank_transfer','card','other') NOT NULL DEFAULT 'cash',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_expenses_biz_date` (`business_id`,`expense_date`),
  KEY `idx_expenses_biz_cat` (`business_id`,`category`),
  KEY `fk_expenses_user` (`created_by`),
  CONSTRAINT `fk_expenses_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_expenses_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expenses`
--

LOCK TABLES `expenses` WRITE;
/*!40000 ALTER TABLE `expenses` DISABLE KEYS */;
INSERT INTO `expenses` VALUES
(1,1,'Shop Rent (Poush)','Rent','Monthly ground floor shop rent - New Baneshwor',25000.00,'2026-12-15','bank_transfer',1,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(2,1,'NEA Electricity Bill','Utilities','Commercial meter electricity charges',3850.00,'2026-12-20','eSewa',1,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(3,1,'Delivery Tempo Fare','Transport','Kalimati to Baneshwor rice transport',1200.00,'2026-12-22','cash',1,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(4,1,'Internet (WorldLink)','Utilities','Monthly fiber broadband',1600.00,'2026-12-24','Khalti',1,'2026-12-25 19:21:53','2026-12-25 19:21:53');
/*!40000 ALTER TABLE `expenses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `financial_sequences`
--

DROP TABLE IF EXISTS `financial_sequences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `financial_sequences` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `document_type` enum('SALE','INVOICE','PURCHASE','SALES_RETURN','CREDIT_NOTE','DEBIT_NOTE','VOUCHER','QUOTATION') NOT NULL,
  `fiscal_year` varchar(16) NOT NULL,
  `next_number` int(10) unsigned NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_seq_biz_type_fy` (`business_id`,`document_type`,`fiscal_year`),
  CONSTRAINT `fk_seq_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `financial_sequences`
--

LOCK TABLES `financial_sequences` WRITE;
/*!40000 ALTER TABLE `financial_sequences` DISABLE KEYS */;
INSERT INTO `financial_sequences` VALUES
(1,1,'SALE','2083/84',7,'2026-12-25 19:21:53','2026-12-25 19:47:12'),
(2,1,'INVOICE','2083/84',7,'2026-12-25 19:21:53','2026-12-25 19:47:12'),
(3,1,'PURCHASE','2083/84',3,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(4,1,'SALES_RETURN','2083/84',1,'2026-12-25 19:21:53','2026-12-25 19:21:53');
/*!40000 ALTER TABLE `financial_sequences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `sale_id` bigint(20) unsigned NOT NULL,
  `invoice_number` varchar(48) NOT NULL,
  `fiscal_year` varchar(16) NOT NULL,
  `status` enum('ISSUED','LOCKED','VOIDED') NOT NULL DEFAULT 'ISSUED',
  `issue_date` datetime NOT NULL DEFAULT current_timestamp(),
  `due_date` date DEFAULT NULL,
  `voided_at` datetime DEFAULT NULL,
  `void_reason` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoices_biz_number` (`business_id`,`invoice_number`),
  UNIQUE KEY `uq_invoices_biz_sale` (`business_id`,`sale_id`),
  KEY `idx_invoices_biz_date` (`business_id`,`issue_date`),
  KEY `fk_invoices_sale` (`sale_id`),
  CONSTRAINT `fk_invoices_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_invoices_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES
(1,1,1,'INV-83/84-0001','2083/84','ISSUED','2026-12-19 11:30:00',NULL,NULL,NULL,'2026-12-25 19:21:53'),
(2,1,2,'INV-83/84-0002','2083/84','ISSUED','2026-12-20 11:30:00',NULL,NULL,NULL,'2026-12-25 19:21:53'),
(3,1,3,'INV-83/84-0003','2083/84','ISSUED','2026-12-22 11:30:00',NULL,NULL,NULL,'2026-12-25 19:21:53'),
(4,1,4,'INV-83/84-0004','2083/84','ISSUED','2026-12-23 11:30:00',NULL,NULL,NULL,'2026-12-25 19:21:53'),
(5,1,5,'INV-83/84-0005','2083/84','ISSUED','2026-12-25 11:30:00',NULL,NULL,NULL,'2026-12-25 19:21:53'),
(6,1,6,'INV-83/84-0006','2083/84','ISSUED','2026-12-25 19:47:12',NULL,NULL,NULL,'2026-12-25 19:47:12');
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `leads`
--

DROP TABLE IF EXISTS `leads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `leads` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type` enum('contact','subscribe') NOT NULL DEFAULT 'contact',
  `name` varchar(120) DEFAULT NULL,
  `email` varchar(191) NOT NULL,
  `phone` varchar(32) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `leads`
--

LOCK TABLES `leads` WRITE;
/*!40000 ALTER TABLE `leads` DISABLE KEYS */;
/*!40000 ALTER TABLE `leads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `office_documents`
--

DROP TABLE IF EXISTS `office_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `office_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `doc_type` enum('PROPOSAL','LETTERHEAD','MEMO') NOT NULL,
  `ref_number` varchar(64) DEFAULT NULL,
  `doc_date` date NOT NULL,
  `recipient` varchar(160) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `body` text NOT NULL,
  `signatory_name` varchar(120) DEFAULT NULL,
  `signatory_title` varchar(120) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_doc_biz_type` (`business_id`,`doc_type`),
  CONSTRAINT `fk_doc_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `office_documents`
--

LOCK TABLES `office_documents` WRITE;
/*!40000 ALTER TABLE `office_documents` DISABLE KEYS */;
INSERT INTO `office_documents` VALUES
(1,1,'PROPOSAL','PROP-83/84-01','2026-12-25','Everest Cafe & Bakery, Lalitpur','Bulk Grocery Supply Proposal','We are pleased to submit our wholesale supply proposal for monthly rice, cooking oil, tea, and packaged essentials with complimentary delivery inside Kathmandu Valley.\n\nPayment Terms: Net 15 days via eSewa, Bank Transfer, or Cash.','Aarav Shrestha','Managing Director',1,'2026-12-25 20:30:59'),
(2,1,'LETTERHEAD','LTR-83/84-01','2026-12-25','To Whom It May Concern','Account Verification & Business Reference','This is to certify that our organization maintains active PAN/VAT compliance and conducts regular wholesale and retail operations from New Baneshwor, Kathmandu.','Aarav Shrestha','Managing Director',1,'2026-12-25 20:30:59'),
(3,1,'MEMO','MEMO-83/84-01','2026-12-25','All Store Staff','Stock Count & Year-End Closing Notice','All staff are requested to complete the physical stock verification by the end of Poush 2083 and ensure every POS bill is properly recorded with customer details for Udhaar sales.','Aarav Shrestha','Managing Director',1,'2026-12-25 20:30:59');
/*!40000 ALTER TABLE `office_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `other_incomes`
--

DROP TABLE IF EXISTS `other_incomes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `other_incomes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `category` varchar(80) NOT NULL,
  `income_date` date NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `tds_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `vat_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('cash','eSewa','Khalti','bank_transfer','card','other') NOT NULL DEFAULT 'bank_transfer',
  `notes` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_incomes_biz_date` (`business_id`,`income_date`),
  CONSTRAINT `fk_incomes_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `other_incomes`
--

LOCK TABLES `other_incomes` WRITE;
/*!40000 ALTER TABLE `other_incomes` DISABLE KEYS */;
INSERT INTO `other_incomes` VALUES
(1,1,'Delivery Service Fee','Service Income','2026-12-22',3500.00,52.50,0.00,'eSewa','Home delivery charges collected',1,'2026-12-25 19:56:25');
/*!40000 ALTER TABLE `other_incomes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `sale_id` bigint(20) unsigned DEFAULT NULL,
  `amount` decimal(14,2) NOT NULL,
  `payment_method` enum('cash','eSewa','Khalti','bank_transfer','card','other') NOT NULL DEFAULT 'cash',
  `payment_date` datetime NOT NULL DEFAULT current_timestamp(),
  `reference_number` varchar(96) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `status` enum('POSTED','VOIDED') NOT NULL DEFAULT 'POSTED',
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_payments_biz_customer` (`business_id`,`customer_id`),
  KEY `idx_payments_biz_sale` (`business_id`,`sale_id`),
  KEY `idx_payments_biz_date` (`business_id`,`payment_date`),
  KEY `fk_payments_customer` (`customer_id`),
  KEY `fk_payments_sale` (`sale_id`),
  KEY `fk_payments_user` (`created_by`),
  CONSTRAINT `fk_payments_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_payments_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_payments_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_payments_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES
(1,1,3,1,8000.00,'bank_transfer','2026-12-19 11:30:00',NULL,'Payment for SALE-83/84-0001','POSTED',1,'2026-12-19 11:30:00'),
(2,1,1,2,650.00,'cash','2026-12-20 11:30:00',NULL,'Payment for SALE-83/84-0002','POSTED',1,'2026-12-20 11:30:00'),
(3,1,4,3,3175.30,'eSewa','2026-12-22 11:30:00',NULL,'Payment for SALE-83/84-0003','POSTED',1,'2026-12-22 11:30:00'),
(4,1,5,5,2192.20,'cash','2026-12-25 11:30:00',NULL,'Payment for SALE-83/84-0005','POSTED',1,'2026-12-25 11:30:00'),
(5,1,NULL,6,169.50,'cash','2026-12-25 19:47:12',NULL,'Payment for SALE-83/84-0006','POSTED',1,'2026-12-25 19:47:12');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll_runs`
--

DROP TABLE IF EXISTS `payroll_runs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payroll_runs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `employee_id` bigint(20) unsigned NOT NULL,
  `payroll_month` varchar(32) NOT NULL,
  `basic_salary` decimal(14,2) NOT NULL DEFAULT 0.00,
  `allowance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `tds_deduction` decimal(14,2) NOT NULL DEFAULT 0.00,
  `other_deduction` decimal(14,2) NOT NULL DEFAULT 0.00,
  `net_salary` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` enum('PENDING','PAID') NOT NULL DEFAULT 'PAID',
  `paid_date` date DEFAULT NULL,
  `payment_method` enum('cash','bank_transfer','eSewa','Khalti','other') NOT NULL DEFAULT 'bank_transfer',
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pay_biz` (`business_id`),
  KEY `fk_pay_emp` (`employee_id`),
  CONSTRAINT `fk_pay_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_runs`
--

LOCK TABLES `payroll_runs` WRITE;
/*!40000 ALTER TABLE `payroll_runs` DISABLE KEYS */;
INSERT INTO `payroll_runs` VALUES
(1,1,1,'Poush 2083',28000.00,4000.00,320.00,0.00,31680.00,'PAID','2026-12-25','bank_transfer',NULL,'2026-12-25 20:30:59');
/*!40000 ALTER TABLE `payroll_runs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `platform_actions`
--

DROP TABLE IF EXISTS `platform_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `platform_actions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `actor_user_id` bigint(20) unsigned DEFAULT NULL,
  `actor_name` varchar(120) DEFAULT NULL,
  `action` varchar(64) NOT NULL,
  `target_type` varchar(48) NOT NULL,
  `target_id` bigint(20) unsigned DEFAULT NULL,
  `target_name` varchar(160) DEFAULT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_platform_actions_created` (`created_at`),
  KEY `idx_platform_actions_target` (`target_type`,`target_id`),
  KEY `fk_platform_actions_actor` (`actor_user_id`),
  CONSTRAINT `fk_platform_actions_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `platform_actions`
--

LOCK TABLES `platform_actions` WRITE;
/*!40000 ALTER TABLE `platform_actions` DISABLE KEYS */;
INSERT INTO `platform_actions` VALUES
(1,3,'Platform Admin','subscription.update','business',4,'Mountain Cafe','{\"plan\":\"growth\",\"status\":\"active\",\"max_users\":5,\"max_products\":0}','127.0.0.1','2026-12-25 20:07:58'),
(2,3,'Platform Admin','subscription.update','business',4,'Mountain Cafe','{\"plan\":\"growth\",\"status\":\"active\",\"max_users\":5,\"max_products\":0}','127.0.0.1','2026-12-25 20:11:20'),
(3,3,'Platform Admin','tenant.impersonate','business',1,'Himalayan Mart Pvt. Ltd.',NULL,'127.0.0.1','2026-12-25 20:11:38'),
(4,3,'Platform Admin','tenant.exit_impersonation','business',1,'Himalayan Mart Pvt. Ltd.',NULL,'127.0.0.1','2026-12-25 20:11:39'),
(5,3,'Platform Admin','tenant.impersonate','business',5,'Prithvi Hardware',NULL,'::1','2026-12-25 20:12:14'),
(6,3,'Platform Admin','tenant.exit_impersonation','business',5,'Prithvi Hardware',NULL,'::1','2026-12-25 20:12:17'),
(7,3,'Platform Admin','user.role','user',5,'Tara Gurung','{\"platform_role\":\"customer\",\"previous\":\"customer\"}','::1','2026-12-25 20:24:09'),
(8,3,'Platform Admin','subscription.update','business',6,'Hostiva','{\"plan\":\"starter\",\"status\":\"trial\",\"max_users\":1,\"max_products\":0}','::1','2026-12-25 21:22:28');
/*!40000 ALTER TABLE `platform_actions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(160) NOT NULL,
  `sku` varchar(64) NOT NULL,
  `barcode` varchar(64) DEFAULT NULL,
  `unit` varchar(32) NOT NULL DEFAULT 'pcs',
  `purchase_price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(14,2) NOT NULL DEFAULT 0.00,
  `stock_quantity` decimal(14,3) NOT NULL DEFAULT 0.000,
  `low_stock_threshold` decimal(14,3) NOT NULL DEFAULT 5.000,
  `expiry_date` date DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_biz_sku` (`business_id`,`sku`),
  UNIQUE KEY `uq_products_biz_barcode` (`business_id`,`barcode`),
  KEY `idx_products_biz_name` (`business_id`,`name`),
  KEY `idx_products_biz_cat` (`business_id`,`category_id`),
  KEY `idx_products_biz_active` (`business_id`,`is_active`),
  KEY `fk_products_category` (`category_id`),
  CONSTRAINT `fk_products_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES
(1,1,1,'Thakali Basmati Rice 25kg','RICE-25KG','890100100001','bag',2650.00,3150.00,18.000,5.000,NULL,NULL,1,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(2,1,1,'Musuro Dal (Red Lentil) 1kg','DAL-1KG','890100100002','kg',165.00,210.00,42.000,10.000,NULL,NULL,1,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(3,1,1,'Dhara Mustard Oil 1L','OIL-1L','890100100003','ltr',285.00,340.00,26.000,8.000,NULL,NULL,1,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(4,1,1,'Gyan Chakki Atta 5kg','ATTA-5KG','890100100004','bag',390.00,460.00,4.000,8.000,NULL,NULL,1,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(5,1,2,'Tokla Gold Tea 500g','TEA-500G','890100100005','pkt',260.00,320.00,30.000,10.000,NULL,NULL,1,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(6,1,2,'Nescafe Classic Jar 100g','COF-100G','890100100006','pcs',440.00,530.00,14.000,5.000,NULL,NULL,1,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(7,1,2,'Real Mango Juice 1L','JUI-1L','890100100007','pcs',140.00,180.00,3.000,10.000,'2027-01-12',NULL,1,'2026-12-25 19:21:53','2026-12-25 19:56:25'),
(8,1,3,'Wai Wai Chicken Noodles (Carton)','WW-CTN','890100100008','ctn',590.00,680.00,22.000,6.000,NULL,NULL,1,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(9,1,3,'Nebico Glucose Biscuits 100g','BIS-100G','890100100009','pkt',22.00,30.00,85.000,20.000,'2026-12-21',NULL,1,'2026-12-25 19:21:53','2026-12-25 19:56:25'),
(10,1,4,'Dettol Original Soap 100g','DET-100G','890100100010','pcs',48.00,65.00,48.000,12.000,NULL,NULL,1,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(11,1,4,'Colgate Strong Teeth 150g','COL-150G','890100100011','pcs',115.00,150.00,1.000,8.000,NULL,NULL,1,'2026-12-25 19:21:53','2026-12-25 19:47:12'),
(12,1,5,'Surf Excel Matic 1kg','SURF-1KG','890100100012','pkt',260.00,320.00,15.000,5.000,NULL,NULL,1,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(13,3,NULL,'Sagar Electronics — Signature Item','ITEM-001',NULL,'pcs',100.00,150.00,25.000,5.000,NULL,NULL,1,'2026-12-25 20:06:14','2026-12-25 20:06:14'),
(14,4,NULL,'Mountain Cafe — Signature Item','ITEM-001',NULL,'pcs',100.00,150.00,25.000,5.000,NULL,NULL,1,'2026-12-25 20:06:14','2026-12-25 20:06:14'),
(15,5,NULL,'Prithvi Hardware — Signature Item','ITEM-001',NULL,'pcs',100.00,150.00,25.000,5.000,NULL,NULL,1,'2026-12-25 20:06:15','2026-12-25 20:06:15');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_items`
--

DROP TABLE IF EXISTS `purchase_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchase_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `purchase_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned DEFAULT NULL,
  `product_name_snapshot` varchar(160) NOT NULL,
  `quantity` decimal(14,3) NOT NULL,
  `purchase_price` decimal(14,2) NOT NULL,
  `total` decimal(14,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pi_biz_purchase` (`business_id`,`purchase_id`),
  KEY `fk_pi_purchase` (`purchase_id`),
  KEY `fk_pi_product` (`product_id`),
  CONSTRAINT `fk_pi_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pi_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pi_purchase` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_items`
--

LOCK TABLES `purchase_items` WRITE;
/*!40000 ALTER TABLE `purchase_items` DISABLE KEYS */;
INSERT INTO `purchase_items` VALUES
(1,1,1,1,'Thakali Basmati Rice 25kg',20.000,2650.00,53000.00);
/*!40000 ALTER TABLE `purchase_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchases`
--

DROP TABLE IF EXISTS `purchases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchases` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `supplier_id` bigint(20) unsigned NOT NULL,
  `purchase_number` varchar(48) NOT NULL,
  `supplier_invoice_number` varchar(64) DEFAULT NULL,
  `purchase_date` date NOT NULL,
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `vat_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `due_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('cash','eSewa','Khalti','bank_transfer','card','credit','other') NOT NULL DEFAULT 'cash',
  `status` enum('completed','pending','cancelled') NOT NULL DEFAULT 'completed',
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_purchases_biz_num` (`business_id`,`purchase_number`),
  KEY `idx_purchases_biz_supplier` (`business_id`,`supplier_id`),
  KEY `idx_purchases_biz_date` (`business_id`,`purchase_date`),
  KEY `fk_purchases_supplier` (`supplier_id`),
  KEY `fk_purchases_user` (`created_by`),
  CONSTRAINT `fk_purchases_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_purchases_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  CONSTRAINT `fk_purchases_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchases`
--

LOCK TABLES `purchases` WRITE;
/*!40000 ALTER TABLE `purchases` DISABLE KEYS */;
INSERT INTO `purchases` VALUES
(1,1,1,'PUR-83/84-0001','KWT-1029','2026-12-11',57522.12,0.00,7477.88,65000.00,50000.00,15000.00,'bank_transfer','completed',NULL,1,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(2,1,2,'PUR-83/84-0002','CG-8821','2026-12-18',37168.14,0.00,4831.86,42000.00,42000.00,0.00,'eSewa','completed',NULL,1,'2026-12-25 19:21:53','2026-12-25 19:21:53');
/*!40000 ALTER TABLE `purchases` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quotation_items`
--

DROP TABLE IF EXISTS `quotation_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `quotation_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `quotation_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned DEFAULT NULL,
  `product_name_snapshot` varchar(160) NOT NULL,
  `quantity` decimal(14,3) NOT NULL,
  `unit_price` decimal(14,2) NOT NULL,
  `total` decimal(14,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_qi_quote` (`quotation_id`),
  KEY `fk_qi_business` (`business_id`),
  CONSTRAINT `fk_qi_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_qi_quote` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quotation_items`
--

LOCK TABLES `quotation_items` WRITE;
/*!40000 ALTER TABLE `quotation_items` DISABLE KEYS */;
INSERT INTO `quotation_items` VALUES
(1,1,1,1,'Thakali Basmati Rice 25kg',5.000,3150.00,15750.00);
/*!40000 ALTER TABLE `quotation_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quotations`
--

DROP TABLE IF EXISTS `quotations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `quotations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `quotation_number` varchar(48) NOT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `quote_date` date NOT NULL,
  `valid_until` date DEFAULT NULL,
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `vat_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `vat_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` enum('DRAFT','SENT','ACCEPTED','CONVERTED','REJECTED') NOT NULL DEFAULT 'DRAFT',
  `converted_sale_id` bigint(20) unsigned DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_quotes_biz_num` (`business_id`,`quotation_number`),
  KEY `idx_quotes_biz` (`business_id`),
  KEY `fk_quotes_customer` (`customer_id`),
  CONSTRAINT `fk_quotes_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_quotes_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quotations`
--

LOCK TABLES `quotations` WRITE;
/*!40000 ALTER TABLE `quotations` DISABLE KEYS */;
INSERT INTO `quotations` VALUES
(1,1,'QT-83/84-0001',1,'2026-12-25','2027-01-09',15750.00,0.00,1,2047.50,17797.50,'SENT',NULL,'Bulk festive supply quotation',1,'2026-12-25 19:56:25');
/*!40000 ALTER TABLE `quotations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `recurring_transactions`
--

DROP TABLE IF EXISTS `recurring_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `recurring_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `type` enum('EXPENSE','INCOME') NOT NULL DEFAULT 'EXPENSE',
  `title` varchar(160) NOT NULL,
  `category` varchar(80) NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `frequency` enum('weekly','monthly','quarterly','yearly') NOT NULL DEFAULT 'monthly',
  `next_run_date` date NOT NULL,
  `last_run_date` date DEFAULT NULL,
  `payment_method` enum('cash','eSewa','Khalti','bank_transfer','card','other') NOT NULL DEFAULT 'bank_transfer',
  `notes` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rec_biz` (`business_id`),
  CONSTRAINT `fk_rec_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recurring_transactions`
--

LOCK TABLES `recurring_transactions` WRITE;
/*!40000 ALTER TABLE `recurring_transactions` DISABLE KEYS */;
INSERT INTO `recurring_transactions` VALUES
(1,1,'EXPENSE','Shop Rent (New Baneshwor)','Rent',25000.00,'monthly','2027-01-01',NULL,'bank_transfer','Monthly commercial lease',1,'2026-12-25 20:30:59'),
(2,1,'EXPENSE','WorldLink Fiber Internet','Utilities',1600.00,'monthly','2027-01-15',NULL,'eSewa','Store broadband plan',1,'2026-12-25 20:30:59'),
(3,1,'INCOME','Shelf Display Rebate','Other Income',4000.00,'quarterly','2027-02-01',NULL,'bank_transfer','Brand placement fee',1,'2026-12-25 20:30:59');
/*!40000 ALTER TABLE `recurring_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_announcements`
--

DROP TABLE IF EXISTS `saas_announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_announcements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(140) NOT NULL,
  `message` varchar(500) NOT NULL,
  `level` enum('info','success','warning') NOT NULL DEFAULT 'info',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_announcements`
--

LOCK TABLES `saas_announcements` WRITE;
/*!40000 ALTER TABLE `saas_announcements` DISABLE KEYS */;
INSERT INTO `saas_announcements` VALUES
(1,'Welcome to Inventory Lite SaaS v2','FY 2083/84 VAT schedules, Vouchers & Quotations are now live!','info',1,'2026-12-25 20:20:28');
/*!40000 ALTER TABLE `saas_announcements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_payments`
--

DROP TABLE IF EXISTS `saas_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `subscription_id` bigint(20) unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_method` enum('eSewa','Khalti','bank_transfer','cash','card','other') NOT NULL DEFAULT 'eSewa',
  `reference_number` varchar(96) DEFAULT NULL,
  `paid_at` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('paid','pending','refunded') NOT NULL DEFAULT 'paid',
  `notes` varchar(255) DEFAULT NULL,
  `recorded_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_saas_pay_biz` (`business_id`),
  KEY `fk_saas_pay_sub` (`subscription_id`),
  CONSTRAINT `fk_saas_pay_biz` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_saas_pay_sub` FOREIGN KEY (`subscription_id`) REFERENCES `saas_subscriptions` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_payments`
--

LOCK TABLES `saas_payments` WRITE;
/*!40000 ALTER TABLE `saas_payments` DISABLE KEYS */;
INSERT INTO `saas_payments` VALUES
(1,1,1,1499.00,'eSewa','ESW-SAAS-1001','2026-12-25 20:20:28','paid','Monthly subscription payment',3,'2026-12-25 20:20:28');
/*!40000 ALTER TABLE `saas_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_plans`
--

DROP TABLE IF EXISTS `saas_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_plans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `slug` varchar(64) NOT NULL,
  `price_monthly` decimal(12,2) NOT NULL DEFAULT 0.00,
  `price_yearly` decimal(12,2) NOT NULL DEFAULT 0.00,
  `max_users` int(10) unsigned NOT NULL DEFAULT 3,
  `max_products` int(10) unsigned NOT NULL DEFAULT 500,
  `max_businesses` int(10) unsigned NOT NULL DEFAULT 1,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_saas_plans_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_plans`
--

LOCK TABLES `saas_plans` WRITE;
/*!40000 ALTER TABLE `saas_plans` DISABLE KEYS */;
INSERT INTO `saas_plans` VALUES
(1,'Starter','starter',699.00,6990.00,2,500,1,'Single-counter retail & kirana shops',1,'2026-12-25 20:20:28'),
(2,'Business','business',1499.00,14990.00,5,5000,2,'Full VAT, purchasing, vouchers & team RBAC',1,'2026-12-25 20:20:28'),
(3,'Enterprise','enterprise',2999.00,29990.00,25,50000,10,'Multi-branch wholesale & priority support',1,'2026-12-25 20:20:28');
/*!40000 ALTER TABLE `saas_plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saas_subscriptions`
--

DROP TABLE IF EXISTS `saas_subscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saas_subscriptions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `plan_id` bigint(20) unsigned NOT NULL,
  `billing_cycle` enum('monthly','yearly') NOT NULL DEFAULT 'monthly',
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('trial','active','past_due','suspended','cancelled') NOT NULL DEFAULT 'trial',
  `starts_at` date NOT NULL,
  `ends_at` date NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_subs_biz` (`business_id`),
  KEY `idx_subs_status` (`status`),
  KEY `fk_subs_plan` (`plan_id`),
  CONSTRAINT `fk_subs_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_subs_plan` FOREIGN KEY (`plan_id`) REFERENCES `saas_plans` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saas_subscriptions`
--

LOCK TABLES `saas_subscriptions` WRITE;
/*!40000 ALTER TABLE `saas_subscriptions` DISABLE KEYS */;
INSERT INTO `saas_subscriptions` VALUES
(1,1,2,'monthly',1499.00,'active','2026-12-25','2027-01-24','Initial Business plan subscription','2026-12-25 20:20:28','2026-12-25 20:20:28');
/*!40000 ALTER TABLE `saas_subscriptions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sale_items`
--

DROP TABLE IF EXISTS `sale_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sale_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `sale_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned DEFAULT NULL,
  `product_name_snapshot` varchar(160) NOT NULL,
  `unit_snapshot` varchar(32) NOT NULL DEFAULT 'pcs',
  `quantity` decimal(14,3) NOT NULL,
  `unit_cost_snapshot` decimal(14,2) NOT NULL DEFAULT 0.00,
  `unit_price` decimal(14,2) NOT NULL,
  `discount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_si_biz_sale` (`business_id`,`sale_id`),
  KEY `idx_si_biz_product` (`business_id`,`product_id`),
  KEY `fk_si_sale` (`sale_id`),
  KEY `fk_si_product` (`product_id`),
  CONSTRAINT `fk_si_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_si_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_si_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sale_items`
--

LOCK TABLES `sale_items` WRITE;
/*!40000 ALTER TABLE `sale_items` DISABLE KEYS */;
INSERT INTO `sale_items` VALUES
(1,1,1,1,'Thakali Basmati Rice 25kg','bag',2.000,2650.00,3150.00,0.00,6300.00),
(2,1,1,3,'Dhara Mustard Oil 1L','ltr',4.000,285.00,340.00,0.00,1360.00),
(3,1,2,1,'Thakali Basmati Rice 25kg','bag',1.000,2650.00,3150.00,0.00,3150.00),
(4,1,2,2,'Musuro Dal (Red Lentil) 1kg','kg',3.000,165.00,210.00,0.00,630.00),
(5,1,2,5,'Tokla Gold Tea 500g','pkt',2.000,260.00,320.00,0.00,640.00),
(6,1,3,8,'Wai Wai Chicken Noodles (Carton)','ctn',2.000,590.00,680.00,0.00,1360.00),
(7,1,3,6,'Nescafe Classic Jar 100g','pcs',2.000,440.00,530.00,0.00,1060.00),
(8,1,3,10,'Dettol Original Soap 100g','pcs',6.000,48.00,65.00,0.00,390.00),
(9,1,4,4,'Gyan Chakki Atta 5kg','bag',2.000,390.00,460.00,0.00,920.00),
(10,1,4,12,'Surf Excel Matic 1kg','pkt',2.000,260.00,320.00,0.00,640.00),
(11,1,4,11,'Colgate Strong Teeth 150g','pcs',3.000,115.00,150.00,0.00,450.00),
(12,1,5,8,'Wai Wai Chicken Noodles (Carton)','ctn',1.000,590.00,680.00,0.00,680.00),
(13,1,5,5,'Tokla Gold Tea 500g','pkt',3.000,260.00,320.00,0.00,960.00),
(14,1,5,9,'Nebico Glucose Biscuits 100g','pkt',10.000,22.00,30.00,0.00,300.00),
(15,1,6,11,'Colgate Strong Teeth 150g','pcs',1.000,115.00,150.00,0.00,150.00);
/*!40000 ALTER TABLE `sale_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales`
--

DROP TABLE IF EXISTS `sales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `sale_number` varchar(48) NOT NULL,
  `fiscal_year` varchar(16) NOT NULL,
  `idempotency_key` varchar(96) DEFAULT NULL,
  `subtotal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount_type` enum('fixed','percentage') NOT NULL DEFAULT 'fixed',
  `discount_value` decimal(14,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `taxable_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `vat_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `vat_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `vat_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `paid_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `due_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `change_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('cash','eSewa','Khalti','bank_transfer','card','credit','full_udhaar','other') NOT NULL DEFAULT 'cash',
  `status` enum('completed','cancelled','refunded','partial_return','returned') NOT NULL DEFAULT 'completed',
  `notes` text DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancel_reason` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sales_biz_number` (`business_id`,`sale_number`),
  UNIQUE KEY `uq_sales_biz_idem` (`business_id`,`idempotency_key`),
  KEY `idx_sales_biz_customer` (`business_id`,`customer_id`),
  KEY `idx_sales_biz_status` (`business_id`,`status`),
  KEY `idx_sales_biz_created` (`business_id`,`created_at`),
  KEY `fk_sales_customer` (`customer_id`),
  KEY `fk_sales_user` (`created_by`),
  CONSTRAINT `fk_sales_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sales_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sales_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales`
--

LOCK TABLES `sales` WRITE;
/*!40000 ALTER TABLE `sales` DISABLE KEYS */;
INSERT INTO `sales` VALUES
(1,1,3,'SALE-83/84-0001','2083/84',NULL,7660.00,'fixed',0.00,0.00,7660.00,1,13.00,995.80,8655.80,8000.00,655.80,0.00,'bank_transfer','completed',NULL,NULL,NULL,NULL,1,'2026-12-19 11:30:00','2026-12-25 19:21:53'),
(2,1,1,'SALE-83/84-0002','2083/84',NULL,4420.00,'fixed',100.00,100.00,4320.00,1,13.00,561.60,4881.60,650.00,4231.60,0.00,'credit','completed',NULL,NULL,NULL,NULL,1,'2026-12-20 11:30:00','2026-12-25 19:21:53'),
(3,1,4,'SALE-83/84-0003','2083/84',NULL,2810.00,'fixed',0.00,0.00,2810.00,1,13.00,365.30,3175.30,3175.30,0.00,0.00,'eSewa','completed',NULL,NULL,NULL,NULL,1,'2026-12-22 11:30:00','2026-12-25 19:21:53'),
(4,1,2,'SALE-83/84-0004','2083/84',NULL,2010.00,'fixed',50.00,50.00,1960.00,0,0.00,0.00,1960.00,0.00,1960.00,0.00,'full_udhaar','completed',NULL,NULL,NULL,NULL,1,'2026-12-23 11:30:00','2026-12-25 19:21:53'),
(5,1,5,'SALE-83/84-0005','2083/84',NULL,1940.00,'fixed',0.00,0.00,1940.00,1,13.00,252.20,2192.20,2192.20,0.00,0.00,'cash','completed',NULL,NULL,NULL,NULL,1,'2026-12-25 11:30:00','2026-12-25 19:21:53'),
(6,1,NULL,'SALE-83/84-0006','2083/84','pos-1798207326762-9a6kfamz',150.00,'fixed',0.00,0.00,150.00,1,13.00,19.50,169.50,169.50,0.00,0.00,'cash','completed',NULL,NULL,NULL,NULL,1,'2026-12-25 19:47:12','2026-12-25 19:47:12');
/*!40000 ALTER TABLE `sales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_return_items`
--

DROP TABLE IF EXISTS `sales_return_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_return_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `sales_return_id` bigint(20) unsigned NOT NULL,
  `sale_item_id` bigint(20) unsigned DEFAULT NULL,
  `product_id` bigint(20) unsigned DEFAULT NULL,
  `product_name_snapshot` varchar(160) NOT NULL,
  `quantity` decimal(14,3) NOT NULL,
  `unit_price` decimal(14,2) NOT NULL,
  `total` decimal(14,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sri_return` (`sales_return_id`),
  KEY `fk_sri_business` (`business_id`),
  CONSTRAINT `fk_sri_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sri_return` FOREIGN KEY (`sales_return_id`) REFERENCES `sales_returns` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_return_items`
--

LOCK TABLES `sales_return_items` WRITE;
/*!40000 ALTER TABLE `sales_return_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `sales_return_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_returns`
--

DROP TABLE IF EXISTS `sales_returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_returns` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `return_number` varchar(48) NOT NULL,
  `sale_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `total_refund` decimal(14,2) NOT NULL DEFAULT 0.00,
  `refund_method` enum('cash','credit_adjustment','bank_transfer','digital_wallet','other') NOT NULL DEFAULT 'cash',
  `reason` varchar(255) NOT NULL,
  `return_date` datetime NOT NULL DEFAULT current_timestamp(),
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sr_biz_num` (`business_id`,`return_number`),
  KEY `idx_sr_biz_sale` (`business_id`,`sale_id`),
  KEY `fk_sr_sale` (`sale_id`),
  KEY `fk_sr_customer` (`customer_id`),
  KEY `fk_sr_user` (`created_by`),
  CONSTRAINT `fk_sr_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sr_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sr_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sr_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_returns`
--

LOCK TABLES `sales_returns` WRITE;
/*!40000 ALTER TABLE `sales_returns` DISABLE KEYS */;
/*!40000 ALTER TABLE `sales_returns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_movements`
--

DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_movements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `type` enum('stock_in','stock_out','adjustment') NOT NULL,
  `quantity` decimal(14,3) NOT NULL,
  `previous_quantity` decimal(14,3) NOT NULL,
  `new_quantity` decimal(14,3) NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `reference_type` varchar(40) DEFAULT NULL,
  `reference_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sm_biz_product` (`business_id`,`product_id`),
  KEY `idx_sm_biz_type` (`business_id`,`type`),
  KEY `idx_sm_biz_created` (`business_id`,`created_at`),
  KEY `fk_sm_product` (`product_id`),
  KEY `fk_sm_user` (`created_by`),
  CONSTRAINT `fk_sm_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sm_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sm_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_movements`
--

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
INSERT INTO `stock_movements` VALUES
(1,1,1,'stock_in',18.000,0.000,18.000,'Opening stock balance','opening',NULL,1,'2026-12-25 19:21:53'),
(2,1,2,'stock_in',42.000,0.000,42.000,'Opening stock balance','opening',NULL,1,'2026-12-25 19:21:53'),
(3,1,3,'stock_in',26.000,0.000,26.000,'Opening stock balance','opening',NULL,1,'2026-12-25 19:21:53'),
(4,1,4,'stock_in',4.000,0.000,4.000,'Opening stock balance','opening',NULL,1,'2026-12-25 19:21:53'),
(5,1,5,'stock_in',30.000,0.000,30.000,'Opening stock balance','opening',NULL,1,'2026-12-25 19:21:53'),
(6,1,6,'stock_in',14.000,0.000,14.000,'Opening stock balance','opening',NULL,1,'2026-12-25 19:21:53'),
(7,1,7,'stock_in',3.000,0.000,3.000,'Opening stock balance','opening',NULL,1,'2026-12-25 19:21:53'),
(8,1,8,'stock_in',22.000,0.000,22.000,'Opening stock balance','opening',NULL,1,'2026-12-25 19:21:53'),
(9,1,9,'stock_in',85.000,0.000,85.000,'Opening stock balance','opening',NULL,1,'2026-12-25 19:21:53'),
(10,1,10,'stock_in',48.000,0.000,48.000,'Opening stock balance','opening',NULL,1,'2026-12-25 19:21:53'),
(11,1,11,'stock_in',2.000,0.000,2.000,'Opening stock balance','opening',NULL,1,'2026-12-25 19:21:53'),
(12,1,12,'stock_in',15.000,0.000,15.000,'Opening stock balance','opening',NULL,1,'2026-12-25 19:21:53'),
(13,1,11,'stock_out',1.000,2.000,1.000,'Sold on SALE-83/84-0006','sale',6,1,'2026-12-25 19:47:12');
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `store_assets`
--

DROP TABLE IF EXISTS `store_assets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `store_assets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `name` varchar(160) NOT NULL,
  `serial_number` varchar(80) DEFAULT NULL,
  `category` varchar(80) DEFAULT NULL,
  `cost` decimal(14,2) NOT NULL DEFAULT 0.00,
  `purchase_date` date DEFAULT NULL,
  `status` enum('ACTIVE','MAINTENANCE','DISPOSED') NOT NULL DEFAULT 'ACTIVE',
  `notes` text DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_assets_biz` (`business_id`),
  KEY `fk_assets_user` (`created_by`),
  CONSTRAINT `fk_assets_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_assets_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `store_assets`
--

LOCK TABLES `store_assets` WRITE;
/*!40000 ALTER TABLE `store_assets` DISABLE KEYS */;
INSERT INTO `store_assets` VALUES
(1,1,'POS Thermal Printer 80mm','XPR-80-2026','IT Equipment',12500.00,'2026-09-26','ACTIVE',NULL,1,'2026-12-25 19:21:53'),
(2,1,'Barcode Scanner USB','BSC-9921','IT Equipment',4200.00,'2026-09-26','ACTIVE',NULL,1,'2026-12-25 19:21:53'),
(3,1,'Display Glass Rack (Set of 4)','RCK-004','Furniture',38000.00,'2026-08-27','ACTIVE',NULL,1,'2026-12-25 19:21:53');
/*!40000 ALTER TABLE `store_assets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscriptions`
--

DROP TABLE IF EXISTS `subscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `subscriptions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `plan` enum('trial','starter','growth','enterprise') NOT NULL DEFAULT 'trial',
  `status` enum('trial','active','past_due','suspended','cancelled') NOT NULL DEFAULT 'trial',
  `price_npr` decimal(12,2) NOT NULL DEFAULT 0.00,
  `max_users` int(10) unsigned NOT NULL DEFAULT 1,
  `max_products` int(10) unsigned NOT NULL DEFAULT 0,
  `payment_status` enum('unpaid','paid','refunded') NOT NULL DEFAULT 'unpaid',
  `trial_ends_at` datetime DEFAULT NULL,
  `current_period_start` date DEFAULT NULL,
  `current_period_end` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_subscription_business` (`business_id`),
  CONSTRAINT `fk_subscription_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscriptions`
--

LOCK TABLES `subscriptions` WRITE;
/*!40000 ALTER TABLE `subscriptions` DISABLE KEYS */;
INSERT INTO `subscriptions` VALUES
(1,1,'growth','active',1499.00,5,0,'unpaid',NULL,'2026-11-25','2027-01-24','2026-12-25 20:06:06','2026-12-25 20:06:14'),
(2,2,'trial','trial',0.00,1,0,'unpaid','2027-01-08 20:06:06','2026-11-25','2027-01-24','2026-12-25 20:06:06','2026-12-25 20:06:06'),
(3,3,'starter','active',699.00,1,0,'paid',NULL,'2026-11-25','2027-01-24','2026-12-25 20:06:14','2026-12-25 20:06:14'),
(4,4,'growth','active',1499.00,5,0,'unpaid',NULL,'2026-11-25','2027-01-24','2026-12-25 20:06:14','2026-12-25 20:11:20'),
(5,5,'starter','suspended',699.00,1,0,'paid',NULL,'2026-11-25','2027-01-24','2026-12-25 20:06:15','2026-12-25 20:06:15'),
(6,6,'starter','trial',699.00,1,0,'unpaid',NULL,'2026-12-25','2027-01-24','2026-12-25 21:22:28','2026-12-25 21:22:28');
/*!40000 ALTER TABLE `subscriptions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supplier_payments`
--

DROP TABLE IF EXISTS `supplier_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `supplier_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `supplier_id` bigint(20) unsigned NOT NULL,
  `purchase_id` bigint(20) unsigned DEFAULT NULL,
  `amount` decimal(14,2) NOT NULL,
  `payment_method` enum('cash','eSewa','Khalti','bank_transfer','card','other') NOT NULL DEFAULT 'cash',
  `payment_date` datetime NOT NULL DEFAULT current_timestamp(),
  `reference_number` varchar(96) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sp_biz_supplier` (`business_id`,`supplier_id`),
  KEY `fk_sp_supplier` (`supplier_id`),
  KEY `fk_sp_purchase` (`purchase_id`),
  KEY `fk_sp_user` (`created_by`),
  CONSTRAINT `fk_sp_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sp_purchase` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sp_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sp_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supplier_payments`
--

LOCK TABLES `supplier_payments` WRITE;
/*!40000 ALTER TABLE `supplier_payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `supplier_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `suppliers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `name` varchar(160) NOT NULL,
  `phone` varchar(32) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `pan_vat_number` varchar(32) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('active','archived') NOT NULL DEFAULT 'active',
  `total_purchases` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_paid` decimal(14,2) NOT NULL DEFAULT 0.00,
  `outstanding_payable` decimal(14,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_suppliers_biz_name` (`business_id`,`name`),
  CONSTRAINT `fk_suppliers_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suppliers`
--

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
INSERT INTO `suppliers` VALUES
(1,1,'Kalimati Wholesale Traders','01-4271122','orders@kalimatitraders.com.np','Kalimati, Kathmandu','600112233',NULL,'active',65000.00,50000.00,15000.00,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(2,1,'CG Foods Distributor KTM','01-5522331','sales@cgdistributor.com.np','Satdobato, Lalitpur','600445566',NULL,'active',42000.00,42000.00,0.00,'2026-12-25 19:21:53','2026-12-25 19:21:53'),
(3,1,'Everest FMCG Suppliers','01-4499008',NULL,'Chabahil, Kathmandu','600778899',NULL,'active',28500.00,20000.00,8500.00,'2026-12-25 19:21:53','2026-12-25 19:21:53');
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `email` varchar(191) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(32) DEFAULT NULL,
  `avatar_url` varchar(255) DEFAULT NULL,
  `account_status` enum('ACTIVE','BLOCKED') NOT NULL DEFAULT 'ACTIVE',
  `is_super_admin` tinyint(1) NOT NULL DEFAULT 0,
  `platform_role` enum('customer','admin') NOT NULL DEFAULT 'customer',
  `active_business_id` bigint(20) unsigned DEFAULT NULL,
  `onboarding_completed` tinyint(1) NOT NULL DEFAULT 0,
  `theme` enum('light','dark','system') NOT NULL DEFAULT 'light',
  `language` enum('en','ne') NOT NULL DEFAULT 'en',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'Aarav Shrestha','demo@inventorylite.app','$2y$12$cvBF9HXOln6y5nZKX.nx3uz3DQ7P/Ota2RbWI9w4nwP5LgBVvLg3O','9841234567',NULL,'ACTIVE',0,'customer',1,1,'light','en','2026-12-25 19:21:53','2026-12-25 21:16:21',NULL),
(2,'Mohit Stha','john@educore.com','$2y$12$OsaxzmTDfqLA38ueKdHnX.wEmSxFi6aDVqJEvtMyLgwxOs3zOUTCG','john@educore.com',NULL,'ACTIVE',0,'customer',2,1,'light','en','2026-12-25 19:53:22','2026-12-25 19:53:31',NULL),
(3,'Platform Admin','admin@inventorylite.app','$2y$12$BbVig.GGg7RGYb.CzFq/2.nmfnl2Qt/elfuAdHVxhQj8M3yGJF1Au','9800000000',NULL,'ACTIVE',1,'admin',NULL,1,'light','en','2026-12-25 20:06:06','2026-12-25 20:20:28',NULL),
(4,'Sagar Poudel','sagar@inventorylite.app','$2y$12$QSwanLPiKozwMbRkgaalaO9xLD6ND6sO6WK1o1jRARQVZbd0rwQeW','9800000000',NULL,'ACTIVE',0,'customer',NULL,1,'light','en','2026-12-25 20:06:14','2026-12-25 20:06:14',NULL),
(5,'Tara Gurung','tara@inventorylite.app','$2y$12$EpEIDIfme/u1WKgqBue4V.9XSZi/y4DA/H3OP5kBurxm.97dJbOgi','9800000000',NULL,'ACTIVE',0,'customer',NULL,1,'light','en','2026-12-25 20:06:14','2026-12-25 20:06:14',NULL),
(6,'Bibek Shah','bibek@inventorylite.app','$2y$12$Sa9IKj3LcXIF9hKF8AbIxOo5m0gi9.n/IzGshwCrJF5CPVox06eji','9800000000',NULL,'ACTIVE',0,'customer',NULL,1,'light','en','2026-12-25 20:06:15','2026-12-25 20:06:15',NULL),
(7,'Mohit Shrestha','mohitstha29@gmail.com','$2y$12$PKl1IYiM.I8E1H/gEtXDQu2W/KTt0JD9ZGmEkdzDqJEJigNn3RhLK','9762948720',NULL,'ACTIVE',0,'customer',6,1,'light','en','2026-12-25 21:20:44','2026-12-25 21:21:59',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vouchers`
--

DROP TABLE IF EXISTS `vouchers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `vouchers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_id` bigint(20) unsigned NOT NULL,
  `voucher_number` varchar(48) NOT NULL,
  `voucher_type` enum('PAYMENT','RECEIPT','JOURNAL','CONTRA') NOT NULL,
  `voucher_date` date NOT NULL,
  `account_id` bigint(20) unsigned DEFAULT NULL,
  `to_account_id` bigint(20) unsigned DEFAULT NULL,
  `party_name` varchar(160) DEFAULT NULL,
  `category` varchar(80) DEFAULT NULL,
  `amount` decimal(14,2) NOT NULL,
  `tds_amount` decimal(14,2) NOT NULL DEFAULT 0.00,
  `net_amount` decimal(14,2) NOT NULL,
  `reference_number` varchar(80) DEFAULT NULL,
  `narration` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vouchers_biz_num` (`business_id`,`voucher_number`),
  KEY `idx_vouchers_biz_type` (`business_id`,`voucher_type`),
  KEY `idx_vouchers_biz_date` (`business_id`,`voucher_date`),
  KEY `fk_vouchers_account` (`account_id`),
  KEY `fk_vouchers_to_account` (`to_account_id`),
  CONSTRAINT `fk_vouchers_account` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_vouchers_business` FOREIGN KEY (`business_id`) REFERENCES `businesses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vouchers_to_account` FOREIGN KEY (`to_account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vouchers`
--

LOCK TABLES `vouchers` WRITE;
/*!40000 ALTER TABLE `vouchers` DISABLE KEYS */;
INSERT INTO `vouchers` VALUES
(1,1,'VCH-83/84-0001','CONTRA','2026-12-19',1,2,'Internal Transfer','Bank Deposit',20000.00,0.00,20000.00,NULL,'Cash deposited to Nabil Bank',1,'2026-12-25 19:56:25'),
(2,1,'VCH-83/84-0002','PAYMENT','2026-12-21',2,NULL,'Building Landlord','Rent',25000.00,2500.00,22500.00,NULL,'Monthly rent with 10% TDS deducted',1,'2026-12-25 19:56:25'),
(3,1,'VCH-83/84-0003','RECEIPT','2026-12-23',1,NULL,'Scrap Carton Buyer','Other Income',1800.00,0.00,1800.00,NULL,'Cash received for empty packaging boxes',1,'2026-12-25 19:56:25');
/*!40000 ALTER TABLE `vouchers` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-25 21:53:11
