-- PK DCS database baseline: schema plus seed data.
--
-- Complete as of every migration in database/migrations, through 20261221_revision_template_releases.sql.
-- Import into an EMPTY utf8mb4 database (MariaDB 10.4+ or MySQL); there are no
-- DROP statements, so importing into a populated database fails instead of
-- overwriting it. Do NOT run the migrations after importing this file: they are
-- only for databases created from an older baseline.
--
-- Seed data: roles, permissions and their grants, workflows, settings, default
-- categories, sample accounts and sample records. Create your own administrator
-- with tools/create_admin.php and review or remove the sample accounts before
-- any real use.
--
-- Regenerate when a migration is added: see "Rebuild the baseline" in readme.md.
-- tools/tests/schema_baseline.php fails when this file is behind the migrations.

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
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `access_grants` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` bigint(20) unsigned DEFAULT NULL,
  `domain` varchar(10) NOT NULL,
  `document_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `granted_by` bigint(20) unsigned NOT NULL,
  `granted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `revoked_by` bigint(20) unsigned DEFAULT NULL,
  `reason` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'access_granted',
  `version` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `request_id` (`request_id`),
  KEY `user_id` (`user_id`),
  KEY `granted_by` (`granted_by`),
  KEY `revoked_by` (`revoked_by`),
  KEY `access_check` (`domain`,`document_id`,`user_id`,`status`,`expires_at`),
  CONSTRAINT `access_grants_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`),
  CONSTRAINT `access_grants_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `access_grants_ibfk_3` FOREIGN KEY (`granted_by`) REFERENCES `users` (`id`),
  CONSTRAINT `access_grants_ibfk_4` FOREIGN KEY (`revoked_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `access_grants` DISABLE KEYS */;
/*!40000 ALTER TABLE `access_grants` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `areas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `active` tinyint(4) NOT NULL DEFAULT 1,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `areas` DISABLE KEYS */;
INSERT INTO `areas` (`id`, `name`, `active`, `version`, `created_at`, `updated_at`) VALUES (1,'ADMIN OFFICE',1,2,'2026-10-16 06:09:01','2026-10-16 06:15:42'),(2,'PRODUCTION OFFICE',1,2,'2026-10-16 06:11:02','2026-10-16 06:16:14'),(3,'MAINTENANCE OFFICE',1,2,'2026-10-16 06:14:17','2026-10-16 06:15:59');
/*!40000 ALTER TABLE `areas` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `asset_specifics` (
  `asset_id` bigint(20) unsigned NOT NULL,
  `specific_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`asset_id`,`specific_id`),
  KEY `idx_asset_specifics_specific` (`specific_id`),
  CONSTRAINT `asset_specifics_asset_fk` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `asset_specifics_specific_fk` FOREIGN KEY (`specific_id`) REFERENCES `specifics` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `asset_specifics` DISABLE KEYS */;
INSERT INTO `asset_specifics` (`asset_id`, `specific_id`, `created_at`) VALUES (1,7,'2026-10-16 06:19:54'),(2,7,'2026-10-16 06:20:12'),(3,7,'2026-10-16 06:20:35'),(4,6,'2026-10-16 06:21:00'),(5,1,'2026-10-16 06:21:26');
/*!40000 ALTER TABLE `asset_specifics` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `asset_number` varchar(100) NOT NULL,
  `active` tinyint(4) NOT NULL DEFAULT 1,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `asset_number` (`asset_number`),
  KEY `asset_lookup` (`active`,`asset_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `assets` DISABLE KEYS */;
INSERT INTO `assets` (`id`, `asset_number`, `active`, `version`, `created_at`, `updated_at`) VALUES (1,'0012-0000424500008',1,1,'2026-10-16 06:19:54','2026-10-16 06:19:54'),(2,'012-0000424500001',1,1,'2026-10-16 06:20:12','2026-10-16 06:20:12'),(3,'012-0000424500002',1,1,'2026-10-16 06:20:35','2026-10-16 06:20:35'),(4,'PK - PNK - 00106947',1,1,'2026-10-16 06:21:00','2026-10-16 06:21:00'),(5,'PK-PNK-00106945',1,1,'2026-10-16 06:21:26','2026-10-16 06:21:26');
/*!40000 ALTER TABLE `assets` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assignments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `softcopy_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `assigned_by` bigint(20) unsigned NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `active` tinyint(4) NOT NULL DEFAULT 1,
  `version` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `assigned_document` (`softcopy_id`,`user_id`),
  KEY `user_id` (`user_id`),
  KEY `assigned_by` (`assigned_by`),
  CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`softcopy_id`) REFERENCES `softcopy_documents` (`id`),
  CONSTRAINT `assignments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `assignments_ibfk_3` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `assignments` DISABLE KEYS */;
/*!40000 ALTER TABLE `assignments` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `folder_name` varchar(150) NOT NULL,
  `category_type` varchar(20) NOT NULL DEFAULT 'pattern',
  `code_pattern` varchar(150) DEFAULT 'DOC-001',
  `description` text DEFAULT NULL,
  `active` tinyint(4) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned NOT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `category_code_pattern` (`code_pattern`),
  KEY `parent_id` (`parent_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `categories_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `categories_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` (`id`, `parent_id`, `name`, `folder_name`, `category_type`, `code_pattern`, `description`, `active`, `created_by`, `version`, `created_at`, `updated_at`) VALUES (1,NULL,'Uncategorized','Uncategorized','pattern','DOC-1-001','Uncategorized',1,2,1,'2026-10-16 05:47:05','2026-10-16 05:47:05');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `disposals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` bigint(20) unsigned DEFAULT NULL,
  `domain` varchar(10) NOT NULL,
  `document_id` bigint(20) unsigned NOT NULL,
  `previous_status` varchar(30) NOT NULL,
  `previous_state` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`previous_state`)),
  `disposal_action` varchar(20) NOT NULL,
  `remarks` text NOT NULL,
  `disposed_by` bigint(20) unsigned NOT NULL,
  `disposed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `request_id` (`request_id`),
  KEY `disposed_by` (`disposed_by`),
  CONSTRAINT `disposals_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`),
  CONSTRAINT `disposals_ibfk_2` FOREIGN KEY (`disposed_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `disposals` DISABLE KEYS */;
INSERT INTO `disposals` (`id`, `request_id`, `domain`, `document_id`, `previous_status`, `previous_state`, `disposal_action`, `remarks`, `disposed_by`, `disposed_at`) VALUES (1,NULL,'hardcopy',2,'active','{\"id\":\"2\",\"title\":\"ccccccccccccccccccccc\",\"area_id\":\"1\",\"specific_id\":\"1\",\"asset_id\":\"5\",\"location_id\":\"1\",\"sequence_number\":\"cccccccccc\",\"retention_enabled\":\"0\",\"retention_start_date\":null,\"retention_end_date\":null,\"holder_id\":\"2\",\"status\":\"active\",\"previous_status\":null,\"created_by\":\"2\",\"creation_source\":\"direct\",\"creation_reason\":\"\",\"source_request_id\":null,\"version\":\"1\",\"created_at\":\"2026-10-16 14:51:04\",\"updated_at\":\"2026-10-16 14:51:04\"}','shred','Shred',2,'2026-10-16 06:51:35'),(2,5,'hardcopy',3,'active','{\"id\":\"3\",\"title\":\"cccccccccccc\",\"area_id\":\"1\",\"specific_id\":\"1\",\"asset_id\":\"5\",\"location_id\":\"1\",\"sequence_number\":\"cccccc\",\"retention_enabled\":\"0\",\"retention_start_date\":null,\"retention_end_date\":null,\"holder_id\":\"6\",\"status\":\"active\",\"previous_status\":null,\"created_by\":\"6\",\"creation_source\":\"request\",\"creation_reason\":\"cccccc\",\"source_request_id\":\"4\",\"version\":\"1\",\"created_at\":\"2026-10-16 14:52:59\",\"updated_at\":\"2026-10-16 14:52:59\"}','shred','Shred',6,'2026-10-16 06:55:14');
/*!40000 ALTER TABLE `disposals` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `external_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `folder_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `active` tinyint(4) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned NOT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `external_categories_parent` (`parent_id`),
  KEY `external_categories_active_name` (`active`,`name`),
  KEY `external_categories_creator_fk` (`created_by`),
  CONSTRAINT `external_categories_creator_fk` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `external_categories_parent_fk` FOREIGN KEY (`parent_id`) REFERENCES `external_categories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `external_categories` DISABLE KEYS */;
INSERT INTO `external_categories` (`id`, `parent_id`, `name`, `folder_name`, `description`, `active`, `created_by`, `version`, `created_at`, `updated_at`) VALUES (1,NULL,'Uncategorized','Uncategorized','Uncategorized external documents',1,2,1,'2026-10-16 05:47:05','2026-10-16 05:47:05');
/*!40000 ALTER TABLE `external_categories` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `external_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `document_number` varchar(150) DEFAULT NULL,
  `subsidiary_id` bigint(20) unsigned DEFAULT NULL,
  `description` varchar(2000) NOT NULL DEFAULT '',
  `category_id` bigint(20) unsigned NOT NULL DEFAULT 1,
  `current_revision_id` bigint(20) unsigned DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `created_by` bigint(20) unsigned NOT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `external_documents_number` (`document_number`),
  KEY `external_documents_subsidiary` (`subsidiary_id`),
  KEY `external_documents_category` (`category_id`),
  KEY `external_documents_creator_status` (`created_by`,`status`),
  KEY `external_documents_current_revision` (`current_revision_id`),
  CONSTRAINT `external_documents_category_fk` FOREIGN KEY (`category_id`) REFERENCES `external_categories` (`id`),
  CONSTRAINT `external_documents_creator_fk` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `external_documents_current_revision_fk` FOREIGN KEY (`current_revision_id`) REFERENCES `external_revisions` (`id`),
  CONSTRAINT `external_documents_subsidiary_fk` FOREIGN KEY (`subsidiary_id`) REFERENCES `subsidiaries` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `external_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `external_documents` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `external_revision_files` (
  `revision_id` bigint(20) unsigned NOT NULL,
  `file_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`revision_id`,`file_id`),
  UNIQUE KEY `external_revision_file_attachment` (`file_id`),
  CONSTRAINT `external_revision_files_file_fk` FOREIGN KEY (`file_id`) REFERENCES `files` (`id`),
  CONSTRAINT `external_revision_files_revision_fk` FOREIGN KEY (`revision_id`) REFERENCES `external_revisions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `external_revision_files` DISABLE KEYS */;
/*!40000 ALTER TABLE `external_revision_files` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `external_revisions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `document_id` bigint(20) unsigned NOT NULL,
  `revision_number` int(10) unsigned NOT NULL,
  `revision_level` varchar(30) NOT NULL,
  `description` varchar(2000) NOT NULL DEFAULT '',
  `file_id` bigint(20) unsigned NOT NULL,
  `uploaded_by` bigint(20) unsigned NOT NULL,
  `approved_by` bigint(20) unsigned NOT NULL,
  `approved_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `external_revision_number` (`document_id`,`revision_number`),
  UNIQUE KEY `external_revision_file` (`file_id`),
  KEY `external_revision_uploaded_by` (`uploaded_by`),
  KEY `external_revision_approved_by` (`approved_by`),
  CONSTRAINT `external_revisions_approved_by_fk` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`),
  CONSTRAINT `external_revisions_document_fk` FOREIGN KEY (`document_id`) REFERENCES `external_documents` (`id`),
  CONSTRAINT `external_revisions_file_fk` FOREIGN KEY (`file_id`) REFERENCES `files` (`id`),
  CONSTRAINT `external_revisions_uploaded_by_fk` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `external_revisions` DISABLE KEYS */;
/*!40000 ALTER TABLE `external_revisions` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `files` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `original_name` varchar(255) NOT NULL,
  `storage_name` varchar(100) NOT NULL,
  `size` bigint(20) unsigned NOT NULL,
  `mime_type` varchar(150) NOT NULL,
  `fingerprint` char(64) NOT NULL,
  `extension` varchar(10) NOT NULL,
  `purpose` varchar(30) NOT NULL DEFAULT 'upload',
  `domain` varchar(10) DEFAULT NULL,
  `document_id` bigint(20) unsigned DEFAULT NULL,
  `uploaded_by` bigint(20) unsigned NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `stage` varchar(20) NOT NULL DEFAULT 'proposed',
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `lock_request_id` bigint(20) unsigned DEFAULT NULL,
  `source_file_id` bigint(20) unsigned DEFAULT NULL,
  `finalized_by` bigint(20) unsigned DEFAULT NULL,
  `finalized_at` datetime DEFAULT NULL,
  `locked_by` bigint(20) unsigned DEFAULT NULL,
  `locked_at` datetime DEFAULT NULL,
  `rejected_by` bigint(20) unsigned DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `storage_name` (`storage_name`),
  KEY `uploaded_by` (`uploaded_by`),
  KEY `approved_by` (`approved_by`),
  KEY `files_locked_request` (`lock_request_id`),
  KEY `rejected_by` (`rejected_by`),
  KEY `document_files` (`domain`,`document_id`,`status`),
  KEY `files_source_file` (`source_file_id`),
  CONSTRAINT `files_ibfk_1` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`),
  CONSTRAINT `files_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`),
  CONSTRAINT `files_ibfk_3` FOREIGN KEY (`rejected_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `files` DISABLE KEYS */;
INSERT INTO `files` (`id`, `original_name`, `storage_name`, `size`, `mime_type`, `fingerprint`, `extension`, `purpose`, `domain`, `document_id`, `uploaded_by`, `status`, `stage`, `approved_by`, `approved_at`, `lock_request_id`, `source_file_id`, `finalized_by`, `finalized_at`, `locked_by`, `locked_at`, `rejected_by`, `rejected_at`, `rejection_reason`, `version`, `created_at`) VALUES (1,'Get_Started_With_Smallpdf _2_.pdf','185a3def4468ab0645e3f2fefa66cad38451559f34ca74ed61b54ebe9d9d5388',69173,'application/pdf','abce4555988c34a8f924b1d8c1e7ede8e0b18e8565e7aaf5fca2374e3d8b6707','pdf','creation','softcopy',1,6,'approved','final',6,'2026-10-16 07:50:08',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-10-16 05:48:51'),(2,'Get_Started_With_Smallpdf _2_.pdf','13cb10a587d5e5943144867d1ff9db3de0c67f34177e8aaa3925f4891942d496',69173,'application/pdf','abce4555988c34a8f924b1d8c1e7ede8e0b18e8565e7aaf5fca2374e3d8b6707','pdf','creation','softcopy',2,4,'approved','final',4,'2026-10-16 08:39:18',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-10-16 06:39:18');
/*!40000 ALTER TABLE `files` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hardcopy_borrow_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `borrow_id` bigint(20) unsigned NOT NULL,
  `hardcopy_id` bigint(20) unsigned NOT NULL,
  `borrowed_area_id` bigint(20) unsigned DEFAULT NULL,
  `borrowed_specific_id` bigint(20) unsigned DEFAULT NULL,
  `borrowed_asset_id` bigint(20) unsigned DEFAULT NULL,
  `borrowed_location_id` bigint(20) unsigned DEFAULT NULL,
  `returned_at` datetime DEFAULT NULL,
  `returned_location_id` bigint(20) unsigned DEFAULT NULL,
  `returned_by_name` varchar(190) DEFAULT NULL,
  `return_confirmed_by` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hardcopy_borrow_document_unique` (`borrow_id`,`hardcopy_id`),
  KEY `hardcopy_borrow_document_hardcopy` (`hardcopy_id`),
  KEY `hardcopy_borrow_return_confirmer` (`return_confirmed_by`),
  CONSTRAINT `hardcopy_borrow_document_borrow_fk` FOREIGN KEY (`borrow_id`) REFERENCES `hardcopy_borrows` (`id`),
  CONSTRAINT `hardcopy_borrow_document_hardcopy_fk` FOREIGN KEY (`hardcopy_id`) REFERENCES `hardcopy_documents` (`id`),
  CONSTRAINT `hardcopy_borrow_return_confirmer_fk` FOREIGN KEY (`return_confirmed_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `hardcopy_borrow_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `hardcopy_borrow_documents` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hardcopy_borrows` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` bigint(20) unsigned NOT NULL,
  `borrower_name` varchar(190) NOT NULL,
  `subsidiary_name` varchar(190) DEFAULT NULL,
  `borrowed_on` date NOT NULL,
  `due_on` date DEFAULT NULL,
  `duration_days` int(10) unsigned DEFAULT NULL,
  `approved_by` bigint(20) unsigned NOT NULL,
  `returned_at` datetime DEFAULT NULL,
  `returned_by` bigint(20) unsigned DEFAULT NULL,
  `returned_by_name` varchar(190) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'borrowed',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hardcopy_borrows_request` (`request_id`),
  KEY `hardcopy_borrows_borrower` (`borrower_name`),
  KEY `hardcopy_borrows_approved_by_fk` (`approved_by`),
  KEY `hardcopy_borrows_returned_by_fk` (`returned_by`),
  CONSTRAINT `hardcopy_borrows_approved_by_fk` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`),
  CONSTRAINT `hardcopy_borrows_request_fk` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`),
  CONSTRAINT `hardcopy_borrows_returned_by_fk` FOREIGN KEY (`returned_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `hardcopy_borrows` DISABLE KEYS */;
/*!40000 ALTER TABLE `hardcopy_borrows` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hardcopy_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `area_id` bigint(20) unsigned DEFAULT NULL,
  `specific_id` bigint(20) unsigned DEFAULT NULL,
  `asset_id` bigint(20) unsigned DEFAULT NULL,
  `location_id` bigint(20) unsigned DEFAULT NULL,
  `sequence_number` varchar(100) DEFAULT NULL,
  `retention_enabled` tinyint(4) NOT NULL DEFAULT 0,
  `retention_start_date` date DEFAULT NULL,
  `retention_end_date` date DEFAULT NULL,
  `holder_id` bigint(20) unsigned NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `previous_status` varchar(30) DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `creation_source` varchar(20) NOT NULL,
  `creation_reason` text NOT NULL,
  `source_request_id` bigint(20) unsigned DEFAULT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_hardcopy_documents_location` (`location_id`),
  KEY `area_id` (`area_id`),
  KEY `specific_id` (`specific_id`),
  KEY `asset_id` (`asset_id`),
  KEY `holder_id` (`holder_id`),
  KEY `created_by` (`created_by`),
  KEY `hardcopy_status` (`status`,`title`),
  CONSTRAINT `hardcopy_documents_ibfk_1` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`),
  CONSTRAINT `hardcopy_documents_ibfk_2` FOREIGN KEY (`specific_id`) REFERENCES `specifics` (`id`),
  CONSTRAINT `hardcopy_documents_ibfk_3` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `hardcopy_documents_ibfk_4` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`),
  CONSTRAINT `hardcopy_documents_ibfk_5` FOREIGN KEY (`holder_id`) REFERENCES `users` (`id`),
  CONSTRAINT `hardcopy_documents_ibfk_6` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `hardcopy_documents` DISABLE KEYS */;
INSERT INTO `hardcopy_documents` (`id`, `title`, `area_id`, `specific_id`, `asset_id`, `location_id`, `sequence_number`, `retention_enabled`, `retention_start_date`, `retention_end_date`, `holder_id`, `status`, `previous_status`, `created_by`, `creation_source`, `creation_reason`, `source_request_id`, `version`, `created_at`, `updated_at`) VALUES (1,'TRANSFORMER MONITORING',1,1,5,2,'1',1,'2026-10-16','2028-06-16',6,'active',NULL,6,'request','TRANSFORMER MONITORING',2,1,'2026-10-16 06:33:25','2026-12-01 01:55:07'),(2,'ccccccccccccccccccccc',1,1,5,1,'cccccccccc',0,NULL,NULL,2,'disposed','active',2,'direct','',NULL,2,'2026-10-16 06:51:04','2026-10-16 06:51:35'),(3,'cccccccccccc',1,1,5,NULL,'cccccc',0,NULL,NULL,6,'disposed','active',6,'request','cccccc',4,2,'2026-10-16 06:52:59','2026-10-16 06:55:14');
/*!40000 ALTER TABLE `hardcopy_documents` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `locations` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `area_id` bigint(20) unsigned DEFAULT NULL,
  `specific_id` bigint(20) unsigned DEFAULT NULL,
  `asset_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `sequence_number` int(10) unsigned NOT NULL,
  `active` tinyint(4) NOT NULL DEFAULT 1,
  `archive_date` date DEFAULT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_locations_specific_sequence` (`specific_id`,`sequence_number`),
  KEY `location_hierarchy` (`active`,`asset_id`,`specific_id`,`area_id`),
  KEY `area_id` (`area_id`),
  KEY `specific_id` (`specific_id`),
  KEY `asset_id` (`asset_id`),
  CONSTRAINT `locations_ibfk_1` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`),
  CONSTRAINT `locations_ibfk_2` FOREIGN KEY (`specific_id`) REFERENCES `specifics` (`id`),
  CONSTRAINT `locations_ibfk_3` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `locations` DISABLE KEYS */;
INSERT INTO `locations` (`id`, `area_id`, `specific_id`, `asset_id`, `name`, `sequence_number`, `active`, `archive_date`, `version`, `created_at`, `updated_at`) VALUES (1,1,1,5,'A',1,1,NULL,1,'2026-10-16 06:22:04','2026-10-16 06:22:04'),(2,1,1,5,'AA',2,1,NULL,1,'2026-10-16 06:22:19','2026-10-16 06:22:19'),(3,3,3,NULL,'B',3,1,NULL,1,'2026-10-16 06:22:41','2026-10-16 06:22:41'),(4,2,2,NULL,'BB',4,1,NULL,1,'2026-10-16 06:22:59','2026-10-16 06:22:59'),(5,2,2,NULL,'C',5,1,NULL,1,'2026-10-16 06:23:15','2026-10-16 06:23:15');
/*!40000 ALTER TABLE `locations` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_attempts` (
  `attempt_key` char(64) NOT NULL,
  `failures` int(11) NOT NULL DEFAULT 0,
  `window_started` datetime NOT NULL,
  PRIMARY KEY (`attempt_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `request_id` bigint(20) unsigned DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `request_id` (`request_id`),
  KEY `inbox` (`user_id`,`read_at`,`created_at`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `organization_members` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `manager_id` int(10) unsigned DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `job_title` varchar(150) NOT NULL,
  `department` varchar(120) NOT NULL,
  `photo` mediumblob DEFAULT NULL,
  `photo_key` char(16) CHARACTER SET ascii COLLATE ascii_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `org_reports` (`manager_id`,`sort_order`,`id`),
  CONSTRAINT `org_manager` FOREIGN KEY (`manager_id`) REFERENCES `organization_members` (`id`),
  CONSTRAINT `org_required` CHECK (char_length(trim(`name`)) > 0 and char_length(trim(`job_title`)) > 0 and char_length(trim(`department`)) > 0 and `sort_order` > 0),
  CONSTRAINT `org_photo` CHECK (`photo` is null and `photo_key` is null or `photo` is not null and `photo_key` is not null and octet_length(`photo`) between 1 and 262144)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `organization_members` DISABLE KEYS */;
/*!40000 ALTER TABLE `organization_members` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `module_key` varchar(60) NOT NULL,
  `module_label` varchar(100) NOT NULL,
  `action_key` varchar(60) NOT NULL,
  `action_label` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `capability` (`module_key`,`action_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` (`id`, `name`, `module_key`, `module_label`, `action_key`, `action_label`, `description`, `version`) VALUES (1,'Users: View','users','Users','view','View','Allows view operations for users.',1),(2,'Users: Add','users','Users','add','Add','Allows add operations for users.',1),(3,'Users: Edit','users','Users','edit','Edit','Allows edit operations for users.',1),(4,'Users: Delete','users','Users','delete','Delete','Allows delete operations for users.',1),(5,'Roles: View','roles','Roles','view','View','Allows view operations for roles.',1),(6,'Roles: Add','roles','Roles','add','Add','Allows add operations for roles.',1),(7,'Roles: Edit','roles','Roles','edit','Edit','Allows edit operations for roles.',1),(8,'Roles: Delete','roles','Roles','delete','Delete','Allows delete operations for roles.',1),(9,'Permissions: View','permissions','Permissions','view','View','Allows view operations for permissions.',1),(10,'Permissions: Add','permissions','Permissions','add','Add','Allows add operations for permissions.',1),(11,'Permissions: Edit','permissions','Permissions','edit','Edit','Allows edit operations for permissions.',1),(12,'Permissions: Delete','permissions','Permissions','delete','Delete','Allows delete operations for permissions.',1),(13,'Areas: View','areas','Areas','view','View','Allows view operations for areas.',1),(14,'Areas: Add','areas','Areas','add','Add','Allows add operations for areas.',1),(15,'Areas: Edit','areas','Areas','edit','Edit','Allows edit operations for areas.',1),(16,'Areas: Delete','areas','Areas','delete','Delete','Allows delete operations for areas.',1),(17,'Specifics: View','specifics','Specifics','view','View','Allows view operations for specifics.',1),(18,'Specifics: Add','specifics','Specifics','add','Add','Allows add operations for specifics.',1),(19,'Specifics: Edit','specifics','Specifics','edit','Edit','Allows edit operations for specifics.',1),(20,'Specifics: Delete','specifics','Specifics','delete','Delete','Allows delete operations for specifics.',1),(21,'Assets: View','assets','Assets','view','View','Allows view operations for assets.',1),(22,'Assets: Add','assets','Assets','add','Add','Allows add operations for assets.',1),(23,'Assets: Edit','assets','Assets','edit','Edit','Allows edit operations for assets.',1),(24,'Assets: Delete','assets','Assets','delete','Delete','Allows delete operations for assets.',1),(25,'Locations: View','locations','Locations','view','View','Allows view operations for locations.',1),(26,'Locations: Add','locations','Locations','add','Add','Allows add operations for locations.',1),(27,'Locations: Edit','locations','Locations','edit','Edit','Allows edit operations for locations.',1),(28,'Locations: Delete','locations','Locations','delete','Delete','Allows delete operations for locations.',1),(29,'Categories: View','categories','Categories','view','View','Allows view operations for categories.',1),(30,'Categories: Add','categories','Categories','add','Add','Allows add operations for categories.',1),(31,'Categories: Edit','categories','Categories','edit','Edit','Allows edit operations for categories.',1),(32,'Categories: Delete','categories','Categories','delete','Delete','Allows delete operations for categories.',1),(33,'Dashboard: View','dashboard','Dashboard','view','View','Allows view operations for dashboard.',1),(34,'Softcopy: View','softcopy','Softcopy','view','View','Allows view operations for softcopy.',1),(35,'Softcopy: Request','softcopy','Softcopy','request','Request','Allows request operations for softcopy.',1),(36,'Softcopy: Direct','softcopy','Softcopy','direct','Direct','Allows direct operations for softcopy.',1),(37,'Hardcopy: View','hardcopy','Hardcopy','view','View','Allows view operations for hardcopy.',1),(38,'Hardcopy: Request','hardcopy','Hardcopy','request','Request','Allows request operations for hardcopy.',1),(39,'Hardcopy: Direct','hardcopy','Hardcopy','direct','Direct','Allows direct operations for hardcopy.',1),(40,'Documents: Access All','documents','Documents','access_all','Access All','Allows access_all operations for documents.',1),(41,'Documents: View Assigned','documents','Documents','view_assigned','View Assigned','Allows view_assigned operations for documents.',1),(42,'Documents: View Granted','documents','Documents','view_granted','View Granted','Allows view_granted operations for documents.',1),(43,'Documents: View All','documents','Documents','view_all','View All','Allows view_all operations for documents.',1),(44,'Documents: Request Catalog','documents','Documents','request_catalog','Request Catalog','Allows request_catalog operations for documents.',1),(45,'Files: View','files','Files','view','View','Allows view operations for files.',1),(46,'Files: View All','files','Files','view_all','View All','Allows view_all operations for files.',1),(47,'Files: Upload','files','Files','upload','Upload','Allows upload operations for files.',1),(48,'Files: Approve','files','Files','approve','Approve','Allows approve operations for files.',1),(49,'Files: Generate','files','Files','generate','Generate','Allows generate operations for files.',1),(50,'Requests: View','requests','Requests','view','View','Allows view operations for requests.',1),(51,'Requests: Add','requests','Requests','add','Add','Allows add operations for requests.',1),(52,'Requests: Edit','requests','Requests','edit','Edit','Allows edit operations for requests.',1),(53,'Requests: Submit','requests','Requests','submit','Submit','Allows submit operations for requests.',1),(54,'Requests: Cancel','requests','Requests','cancel','Cancel','Allows cancel operations for requests.',1),(55,'Requests: Manage','requests','Requests','manage','Manage','Allows manage operations for requests.',1),(56,'Requests: View All','requests','Requests','view_all','View All','Allows view_all operations for requests.',1),(57,'Workflows: View','workflows','Workflows','view','View','Allows view operations for workflows.',1),(58,'Workflows: Edit','workflows','Workflows','edit','Edit','Allows edit operations for workflows.',1),(59,'Workflows: Reassign','workflows','Workflows','reassign','Reassign','Allows reassign operations for workflows.',1),(60,'Transfer: View','transfer','Transfer','view','View','Allows view operations for transfer.',1),(61,'Transfer: View All','transfer','Transfer','view_all','View All','Allows view_all operations for transfer.',1),(62,'Transfer: Request','transfer','Transfer','request','Request','Allows request operations for transfer.',1),(63,'Transfer: Manage','transfer','Transfer','manage','Manage','Allows manage operations for transfer.',1),(64,'Transfer: Direct','transfer','Transfer','direct','Direct','Allows direct operations for transfer.',1),(65,'Access: View','access','Access','view','View','Allows view operations for access.',1),(66,'Access: View All','access','Access','view_all','View All','Allows view_all operations for access.',1),(67,'Access: Request','access','Access','request','Request','Allows request operations for access.',1),(68,'Access: Revoke','access','Access','revoke','Revoke','Allows revoke operations for access.',1),(69,'Access: Manage','access','Access','manage','Manage','Allows manage operations for access.',1),(70,'Access: Direct','access','Access','direct','Direct','Allows direct operations for access.',1),(71,'Assignment: View','assignment','Assignment','view','View','Allows view operations for assignment.',1),(72,'Assignment: View All','assignment','Assignment','view_all','View All','Allows view_all operations for assignment.',1),(73,'Assignment: Request','assignment','Assignment','request','Request','Allows request operations for assignment.',1),(74,'Assignment: Manage','assignment','Assignment','manage','Manage','Allows manage operations for assignment.',1),(75,'Assignment: Direct','assignment','Assignment','direct','Direct','Allows direct operations for assignment.',1),(76,'Disposal: View','disposal','Disposal','view','View','Allows view operations for disposal.',1),(77,'Disposal: View All','disposal','Disposal','view_all','View All','Allows view_all operations for disposal.',1),(78,'Disposal: Request','disposal','Disposal','request','Request','Allows request operations for disposal.',1),(79,'Disposal: Direct','disposal','Disposal','direct','Direct','Allows direct operations for disposal.',1),(80,'Notifications: View','notifications','Notifications','view','View','Allows view operations for notifications.',1),(81,'Notifications: Edit','notifications','Notifications','edit','Edit','Allows edit operations for notifications.',1),(82,'Activity Logs: View','audit','Activity Logs','view','View','View activity logs, IP addresses and changes to records.',1),(84,'Settings: View','settings','Settings','view','View','Allows view operations for settings.',1),(85,'Settings: Edit','settings','Settings','edit','Edit','Allows edit operations for settings.',1),(86,'Files: History','files','Files','history','File History','View controlled file revision history within authorized documents.',1),(87,'Files: Print','files','Files','print','Print','Print the current approved file within authorized documents.',1),(88,'Files: Download','files','Files','download','Download','Download the current approved file within authorized documents.',1),(89,'External Documents: View','external_documents','External Documents','view','View','Allows view operations for external documents.',1),(90,'External Documents: Request','external_documents','External Documents','request','Request','Allows create and revision request operations for external documents.',1),(91,'External Documents: Direct','external_documents','External Documents','direct','Direct','Allows direct registration operations for external documents.',1),(92,'External Categories: View','external_categories','External Categories','view','View','Allows view operations for external categories.',1),(93,'External Categories: Add','external_categories','External Categories','add','Add','Allows add operations for external categories.',1),(94,'External Categories: Edit','external_categories','External Categories','edit','Edit','Allows edit operations for external categories.',1),(95,'External Categories: Delete','external_categories','External Categories','delete','Delete','Allows delete operations for external categories.',1),(96,'Subsidiaries: View','subsidiaries','Subsidiaries','view','View','Allows view operations for subsidiaries.',1),(97,'Subsidiaries: Add','subsidiaries','Subsidiaries','add','Add','Allows add operations for subsidiaries.',1),(98,'Subsidiaries: Edit','subsidiaries','Subsidiaries','edit','Edit','Allows edit operations for subsidiaries.',1),(99,'Subsidiaries: Delete','subsidiaries','Subsidiaries','delete','Delete','Allows delete operations for subsidiaries.',1),(100,'Scanned Documents: View','scanned_documents','Scanned Documents','view','View','View scanned records within document access.',1),(101,'Scanned Documents: Request','scanned_documents','Scanned Documents','request','Upload','Request registration of scanned documents.',1),(102,'Scanned Documents: Update','scanned_documents','Scanned Documents','edit','Request Update','Request changes, subject to DCO approval.',1),(103,'Scanned Documents: Delete','scanned_documents','Scanned Documents','delete','Request Deletion','Request deletion, subject to DCO approval.',1),(104,'Scanned Categories: Request','scanned_categories','Scanned Categories','request','Request Category','Request root or nested folders, subject to DCO approval.',1),(105,'Scanned Categories: View','scanned_categories','Scanned Categories','view','View','View scanned category folders in Master Data.',1),(106,'Scanned Categories: Create','scanned_categories','Scanned Categories','add','Create','Create approved root or nested scanned folders in Master Data.',1),(107,'Scanned Categories: Edit','scanned_categories','Scanned Categories','edit','Edit','Rename or move scanned folders in Master Data.',1),(108,'Scanned Categories: Allocate','scanned_categories','Scanned Categories','allocate','Allocate to Users','Allocate scanned folders to users for upload selection.',1),(109,'Softcopy: Request Template for Revision','softcopy','Softcopy','request_revision_template','Request Template for Revision','Request and download a DCO-approved editable revision template for an existing softcopy document.',1),(116,'Files: Download Locked Files','files','Files','download_locked','Download Locked Files','Download the original editable copy of a file after it has been locked by Plant Manager approval. Without this, locked files are read-only preview only.',1),(117,'Documents: Hard Delete','documents','Documents','hard_delete','Hard Delete','Permanently delete a disposed document, its files and related records. This cannot be undone.',1),(137,'Scanned Documents: Dispose','scanned_documents','Scanned Documents','dispose','Dispose','Dispose of active scanned documents directly, with a recorded reason.',1);
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `request_notification_receipts` (
  `user_id` bigint(20) unsigned NOT NULL,
  `request_id` bigint(20) unsigned NOT NULL,
  `seen_updated_at` datetime NOT NULL,
  PRIMARY KEY (`user_id`,`request_id`),
  KEY `idx_request_notification_receipt_request` (`request_id`),
  CONSTRAINT `fk_request_notification_receipt_request` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_request_notification_receipt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `request_notification_receipts` DISABLE KEYS */;
INSERT INTO `request_notification_receipts` (`user_id`, `request_id`, `seen_updated_at`) VALUES (6,1,'2026-10-16 13:50:08'),(6,2,'2026-10-16 14:33:25'),(6,3,'2026-10-16 14:46:20'),(6,4,'2026-10-16 14:52:59'),(6,5,'2026-10-16 14:55:14');
/*!40000 ALTER TABLE `request_notification_receipts` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(50) NOT NULL,
  `type` varchar(50) NOT NULL,
  `softcopy_id` bigint(20) unsigned DEFAULT NULL,
  `hardcopy_id` bigint(20) unsigned DEFAULT NULL,
  `requested_by` bigint(20) unsigned NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`payload`)),
  `workflow_version_id` bigint(20) unsigned DEFAULT NULL,
  `snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`snapshot`)),
  `current_node` varchar(50) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'draft',
  `result` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`result`)),
  `version` int(11) NOT NULL DEFAULT 1,
  `submitted_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`),
  KEY `softcopy_id` (`softcopy_id`),
  KEY `hardcopy_id` (`hardcopy_id`),
  KEY `requested_by` (`requested_by`),
  KEY `request_queue` (`status`,`type`,`requested_by`),
  KEY `request_workflow_version` (`workflow_version_id`,`status`),
  CONSTRAINT `requests_ibfk_1` FOREIGN KEY (`softcopy_id`) REFERENCES `softcopy_documents` (`id`),
  CONSTRAINT `requests_ibfk_2` FOREIGN KEY (`hardcopy_id`) REFERENCES `hardcopy_documents` (`id`),
  CONSTRAINT `requests_ibfk_3` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  CONSTRAINT `requests_ibfk_4` FOREIGN KEY (`workflow_version_id`) REFERENCES `workflow_versions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `requests` DISABLE KEYS */;
INSERT INTO `requests` (`id`, `reference`, `type`, `softcopy_id`, `hardcopy_id`, `requested_by`, `payload`, `workflow_version_id`, `snapshot`, `current_node`, `status`, `result`, `version`, `submitted_at`, `completed_at`, `created_at`, `updated_at`) VALUES (1,'REQ-20261016-13C2C991A9','softcopy_create',1,NULL,6,'{\"subject\":\"New Policy\",\"remarks\":\"New Policy sa Handwashing\",\"title\":\"Handwashing Policy\",\"document_number\":\"policy-00001\",\"series_number\":\"1\",\"category_id\":1,\"recipient_id\":0,\"expires_at\":\"\",\"destination_location_id\":0,\"destination_area_id\":0,\"destination_specific_id\":0,\"destination_asset_id\":0,\"new_revision_level\":\"\",\"effective_date\":\"\",\"date_received\":\"2026-10-16\",\"date_released\":\"\",\"page_number\":1,\"document_domain\":\"softcopy\",\"disposal_reason\":\"\",\"disposal_other\":\"\",\"area_id\":0,\"specific_id\":0,\"asset_id\":0,\"location_id\":0,\"sequence_number\":\"\",\"holder_id\":0,\"retention_enabled\":0,\"retention_start_date\":\"\",\"retention_end_date\":\"\",\"creation_reason\":\"\",\"controlled_file_id\":1}',10,'{\"steps\":[{\"key\":\"step_1\",\"name\":\"Requester Confirmation\",\"approver\":{\"type\":\"requester\",\"value\":null,\"label\":\"Requester account\"}}]}',NULL,'completed','{\"document_id\":1,\"file_id\":1,\"revision_id\":1}',4,'2026-10-16 07:49:46','2026-10-16 07:50:08','2026-10-16 05:48:51','2026-10-16 05:50:08'),(2,'REQ-20261016-750F22AA12','hardcopy_create',NULL,1,6,'{\"subject\":\"TRANSFORMER MONITORING\",\"remarks\":\"\",\"title\":\"TRANSFORMER MONITORING\",\"document_number\":\"\",\"series_number\":\"\",\"category_id\":0,\"recipient_id\":0,\"expires_at\":\"\",\"destination_location_id\":0,\"destination_area_id\":0,\"destination_specific_id\":0,\"destination_asset_id\":0,\"new_revision_level\":\"\",\"effective_date\":\"\",\"date_received\":\"2026-10-16\",\"date_released\":\"\",\"page_number\":1,\"document_domain\":\"softcopy\",\"disposal_reason\":\"\",\"disposal_other\":\"\",\"area_id\":3,\"specific_id\":3,\"asset_id\":null,\"location_id\":3,\"sequence_number\":null,\"holder_id\":6,\"retention_enabled\":1,\"retention_start_date\":\"2026-10-16\",\"retention_end_date\":\"2028-06-16\",\"creation_reason\":\"TRANSFORMER MONITORING\"}',14,'{\"steps\":[{\"key\":\"step_1\",\"name\":\"Plant Manager Review & Approval\",\"approver\":{\"type\":\"role\",\"value\":3,\"label\":\"Plant Manager\"}},{\"key\":\"step_2\",\"name\":\"Document Control Officer Review & Approval\",\"approver\":{\"type\":\"role\",\"value\":2,\"label\":\"Document Control Officer\"}}]}',NULL,'completed','{\"document_id\":1}',2,'2026-10-16 08:27:40','2026-10-16 08:33:25','2026-10-16 06:27:28','2026-10-16 06:33:25'),(3,'REQ-20261016-52DA278E12','transfer',NULL,1,6,'{\"subject\":\"Transfer: TRANSFORMER MONITORING\",\"remarks\":\"dbfhdsbdhd\",\"title\":\"\",\"document_number\":\"\",\"series_number\":\"\",\"category_id\":0,\"recipient_id\":6,\"expires_at\":\"\",\"destination_location_id\":2,\"destination_area_id\":1,\"destination_specific_id\":1,\"destination_asset_id\":5,\"new_revision_level\":\"\",\"effective_date\":\"\",\"date_received\":\"2026-10-16\",\"date_released\":\"\",\"page_number\":1,\"document_domain\":\"softcopy\",\"disposal_reason\":\"\",\"disposal_other\":\"\",\"area_id\":0,\"specific_id\":0,\"asset_id\":0,\"location_id\":0,\"sequence_number\":\"\",\"holder_id\":0,\"retention_enabled\":0,\"retention_start_date\":\"\",\"retention_end_date\":\"\",\"creation_reason\":\"\"}',19,'{\"steps\":[{\"key\":\"step_1\",\"name\":\"Plant Manager  Approval\",\"approver\":{\"type\":\"role\",\"value\":3,\"label\":\"Plant Manager\"}},{\"key\":\"step_2\",\"name\":\"Document Control Officer Approval\",\"approver\":{\"type\":\"role\",\"value\":2,\"label\":\"Document Control Officer\"}},{\"key\":\"step_3\",\"name\":\"Requester Confirmation\",\"approver\":{\"type\":\"requester\",\"value\":null,\"label\":\"Requester account\"}}]}',NULL,'completed','{\"transfer_id\":1}',2,'2026-10-16 08:42:38','2026-10-16 08:46:20','2026-10-16 06:42:13','2026-10-16 06:46:20'),(4,'REQ-20261016-94705577E4','hardcopy_create',NULL,3,6,'{\"subject\":\"ccccccccccccccccccccccccccccc\",\"remarks\":\"\",\"title\":\"cccccccccccc\",\"document_number\":\"\",\"series_number\":\"\",\"category_id\":0,\"recipient_id\":0,\"expires_at\":\"\",\"destination_location_id\":0,\"destination_area_id\":0,\"destination_specific_id\":0,\"destination_asset_id\":0,\"new_revision_level\":\"\",\"effective_date\":\"\",\"date_received\":\"2026-10-16\",\"date_released\":\"\",\"page_number\":1,\"document_domain\":\"softcopy\",\"disposal_reason\":\"\",\"disposal_other\":\"\",\"area_id\":1,\"specific_id\":1,\"asset_id\":5,\"location_id\":1,\"sequence_number\":\"cccccc\",\"holder_id\":6,\"retention_enabled\":0,\"retention_start_date\":null,\"retention_end_date\":null,\"creation_reason\":\"cccccc\"}',14,'{\"steps\":[{\"key\":\"step_1\",\"name\":\"Plant Manager Review & Approval\",\"approver\":{\"type\":\"role\",\"value\":3,\"label\":\"Plant Manager\"}},{\"key\":\"step_2\",\"name\":\"Document Control Officer Review & Approval\",\"approver\":{\"type\":\"role\",\"value\":2,\"label\":\"Document Control Officer\"}}]}',NULL,'completed','{\"document_id\":3}',2,'2026-10-16 08:52:22','2026-10-16 08:52:59','2026-10-16 06:52:17','2026-10-16 06:52:59'),(5,'REQ-20261016-DB3863291E','disposal',NULL,3,6,'{\"subject\":\"xdcxxxxxxxxxxxxxdxz\",\"remarks\":\"dxczc zz\",\"title\":\"\",\"document_number\":\"\",\"series_number\":\"\",\"category_id\":0,\"recipient_id\":0,\"expires_at\":\"\",\"destination_location_id\":0,\"destination_area_id\":0,\"destination_specific_id\":0,\"destination_asset_id\":0,\"new_revision_level\":\"\",\"effective_date\":\"\",\"date_received\":\"2026-10-16\",\"date_released\":\"\",\"page_number\":1,\"document_domain\":\"softcopy\",\"disposal_reason\":\"shred\",\"disposal_other\":\"\",\"area_id\":0,\"specific_id\":0,\"asset_id\":0,\"location_id\":0,\"sequence_number\":\"\",\"holder_id\":0,\"retention_enabled\":0,\"retention_start_date\":\"\",\"retention_end_date\":\"\",\"creation_reason\":\"\",\"disposal_description\":\"Shred\"}',13,'{\"steps\":[{\"key\":\"step_1\",\"name\":\"Plant Manager Approval\",\"approver\":{\"type\":\"role\",\"value\":3,\"label\":\"Plant Manager\"}},{\"key\":\"step_2\",\"name\":\"Document Control Officer\",\"approver\":{\"type\":\"role\",\"value\":2,\"label\":\"Document Control Officer\"}},{\"key\":\"step_3\",\"name\":\"Requester Confirmation\",\"approver\":{\"type\":\"requester\",\"value\":null,\"label\":\"Requester account\"}}]}',NULL,'completed','{\"disposal\":\"recorded\"}',2,'2026-10-16 08:53:52','2026-10-16 08:55:14','2026-10-16 06:53:49','2026-10-16 06:55:14');
/*!40000 ALTER TABLE `requests` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `revision_artifacts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `revision_id` bigint(20) unsigned NOT NULL,
  `artifact_type` varchar(20) NOT NULL,
  `file_id` bigint(20) unsigned NOT NULL,
  `source_fingerprint` char(64) NOT NULL,
  `generator_version` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `file_id` (`file_id`),
  UNIQUE KEY `artifact_source` (`revision_id`,`artifact_type`,`source_fingerprint`),
  CONSTRAINT `revision_artifacts_ibfk_1` FOREIGN KEY (`revision_id`) REFERENCES `softcopy_revisions` (`id`),
  CONSTRAINT `revision_artifacts_ibfk_2` FOREIGN KEY (`file_id`) REFERENCES `files` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `revision_artifacts` DISABLE KEYS */;
/*!40000 ALTER TABLE `revision_artifacts` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `revision_template_releases` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `document_id` bigint(20) unsigned NOT NULL,
  `revision_id` bigint(20) unsigned NOT NULL,
  `requester_id` bigint(20) unsigned NOT NULL,
  `request_id` bigint(20) unsigned DEFAULT NULL,
  `file_id` bigint(20) unsigned NOT NULL,
  `uploaded_by` bigint(20) unsigned NOT NULL,
  `expires_at` datetime NOT NULL,
  `downloaded_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `revision_template_release_revision` (`revision_id`),
  UNIQUE KEY `revision_template_release_file` (`file_id`),
  KEY `revision_template_release_requester` (`requester_id`,`downloaded_at`,`expires_at`),
  KEY `revision_template_release_document_fk` (`document_id`),
  KEY `revision_template_release_request_fk` (`request_id`),
  KEY `revision_template_release_uploader_fk` (`uploaded_by`),
  CONSTRAINT `revision_template_release_document_fk` FOREIGN KEY (`document_id`) REFERENCES `softcopy_documents` (`id`) ON DELETE CASCADE,
  CONSTRAINT `revision_template_release_file_fk` FOREIGN KEY (`file_id`) REFERENCES `files` (`id`),
  CONSTRAINT `revision_template_release_request_fk` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `revision_template_release_requester_fk` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`),
  CONSTRAINT `revision_template_release_revision_fk` FOREIGN KEY (`revision_id`) REFERENCES `softcopy_revisions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `revision_template_release_uploader_fk` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `revision_template_releases` DISABLE KEYS */;
/*!40000 ALTER TABLE `revision_template_releases` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_permissions` (
  `role_id` bigint(20) unsigned NOT NULL,
  `permission_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `permission_id` (`permission_id`),
  CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
  CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES (1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(1,8),(1,9),(1,10),(1,11),(1,12),(1,13),(1,14),(1,15),(1,16),(1,17),(1,18),(1,19),(1,20),(1,21),(1,22),(1,23),(1,24),(1,25),(1,26),(1,27),(1,28),(1,29),(1,30),(1,31),(1,32),(1,33),(1,34),(1,35),(1,36),(1,37),(1,38),(1,39),(1,40),(1,41),(1,42),(1,43),(1,44),(1,45),(1,46),(1,47),(1,48),(1,49),(1,50),(1,51),(1,52),(1,53),(1,54),(1,55),(1,56),(1,57),(1,58),(1,59),(1,60),(1,61),(1,62),(1,63),(1,64),(1,65),(1,66),(1,67),(1,68),(1,69),(1,70),(1,71),(1,72),(1,73),(1,74),(1,75),(1,76),(1,77),(1,78),(1,79),(1,80),(1,81),(1,82),(1,84),(1,85),(1,86),(1,87),(1,89),(1,90),(1,91),(1,92),(1,93),(1,94),(1,95),(1,96),(1,97),(1,98),(1,99),(1,100),(1,101),(1,104),(1,109),(2,13),(2,14),(2,15),(2,16),(2,17),(2,18),(2,19),(2,20),(2,21),(2,22),(2,23),(2,24),(2,25),(2,26),(2,27),(2,28),(2,29),(2,30),(2,31),(2,32),(2,33),(2,34),(2,35),(2,36),(2,37),(2,38),(2,39),(2,40),(2,41),(2,42),(2,44),(2,45),(2,47),(2,48),(2,49),(2,50),(2,51),(2,52),(2,53),(2,54),(2,55),(2,56),(2,60),(2,62),(2,63),(2,64),(2,65),(2,67),(2,68),(2,69),(2,70),(2,71),(2,73),(2,74),(2,75),(2,76),(2,78),(2,79),(2,80),(2,81),(2,82),(2,86),(2,87),(2,88),(2,89),(2,90),(2,91),(2,92),(2,93),(2,94),(2,95),(2,96),(2,97),(2,98),(2,99),(2,100),(2,101),(2,104),(2,105),(2,106),(2,107),(2,108),(2,109),(2,116),(3,29),(3,33),(3,34),(3,35),(3,37),(3,38),(3,40),(3,41),(3,42),(3,44),(3,45),(3,47),(3,50),(3,51),(3,52),(3,53),(3,54),(3,56),(3,60),(3,62),(3,65),(3,67),(3,71),(3,73),(3,76),(3,78),(3,80),(3,81),(3,86),(3,87),(3,89),(3,90),(3,92),(3,96),(3,100),(3,101),(3,104),(3,109),(4,29),(4,33),(4,34),(4,37),(4,40),(4,45),(4,46),(4,50),(4,56),(4,60),(4,61),(4,65),(4,66),(4,71),(4,72),(4,76),(4,77),(4,80),(4,81),(4,82),(4,86),(4,87),(4,89),(4,92),(4,96),(4,100),(5,29),(5,33),(5,34),(5,35),(5,37),(5,38),(5,41),(5,42),(5,44),(5,45),(5,47),(5,50),(5,51),(5,52),(5,53),(5,54),(5,60),(5,62),(5,65),(5,67),(5,71),(5,73),(5,76),(5,78),(5,80),(5,81),(5,86),(5,87),(5,89),(5,90),(5,92),(5,96),(5,100),(5,101),(5,104),(5,109);
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `active` tinyint(4) NOT NULL DEFAULT 1,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` (`id`, `name`, `active`, `version`, `created_at`, `updated_at`) VALUES (1,'Administrator',1,1,'2026-10-08 01:51:10','2026-10-08 01:51:10'),(2,'Document Control Officer',1,1,'2026-10-08 01:51:10','2026-10-08 01:51:10'),(3,'Plant Manager',1,1,'2026-10-08 01:51:10','2026-10-08 01:51:10'),(4,'Internal Auditor',1,1,'2026-10-08 01:51:10','2026-10-08 01:51:10'),(5,'Staff',1,1,'2026-10-08 01:51:10','2026-10-08 01:51:10');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `scanned_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` bigint(20) unsigned DEFAULT NULL,
  `parent_scope` bigint(20) unsigned GENERATED ALWAYS AS (coalesce(`parent_id`,0)) STORED,
  `name` varchar(150) NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `approved_by` bigint(20) unsigned NOT NULL,
  `request_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `version` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `scanned_category_request` (`request_id`),
  UNIQUE KEY `scanned_category_sibling` (`parent_scope`,`name`),
  KEY `scanned_category_parent` (`parent_id`),
  KEY `created_by` (`created_by`),
  KEY `approved_by` (`approved_by`),
  CONSTRAINT `scanned_categories_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `scanned_categories` (`id`),
  CONSTRAINT `scanned_categories_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `scanned_categories_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`),
  CONSTRAINT `scanned_categories_ibfk_4` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `scanned_categories` DISABLE KEYS */;
/*!40000 ALTER TABLE `scanned_categories` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `scanned_category_allocations` (
  `category_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `allocated_by` bigint(20) unsigned NOT NULL,
  `allocated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`category_id`,`user_id`),
  KEY `scanned_allocation_user` (`user_id`),
  KEY `allocated_by` (`allocated_by`),
  CONSTRAINT `scanned_category_allocations_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `scanned_categories` (`id`),
  CONSTRAINT `scanned_category_allocations_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `scanned_category_allocations_ibfk_3` FOREIGN KEY (`allocated_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `scanned_category_allocations` DISABLE KEYS */;
/*!40000 ALTER TABLE `scanned_category_allocations` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `scanned_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` varchar(2000) NOT NULL DEFAULT '',
  `category_id` bigint(20) unsigned NOT NULL,
  `retention_start_date` date NOT NULL,
  `retention_end_date` date NOT NULL,
  `scan_due_date` date DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `version` int(11) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned NOT NULL,
  `approved_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `scanned_owner_status` (`created_by`,`status`),
  KEY `scanned_retention` (`status`,`retention_end_date`),
  KEY `category_id` (`category_id`),
  KEY `approved_by` (`approved_by`),
  CONSTRAINT `scanned_documents_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `scanned_categories` (`id`),
  CONSTRAINT `scanned_documents_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `scanned_documents_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `scanned_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `scanned_documents` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `schema_migrations` (
  `version` int(11) NOT NULL,
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `schema_migrations` DISABLE KEYS */;
/*!40000 ALTER TABLE `schema_migrations` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(80) NOT NULL,
  `value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`value`)),
  `version` int(11) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` (`id`, `setting_key`, `value`, `version`, `updated_at`) VALUES (1,'appearance','{\"theme_scope\":\"global\",\"color_mode\":\"system\",\"color_theme\":\"default\",\"styling_enabled\":false}',1,'2026-10-08 01:51:10'),(2,'system_information.contact','{}',1,'2026-12-15 04:08:56'),(3,'system_information.about','{}',1,'2026-12-15 04:08:56'),(4,'system_information.user-guide','{}',1,'2026-12-15 04:08:56'),(5,'system_information.dfd','{}',1,'2026-12-15 04:08:56'),(6,'system_information.login','{\"system_name\":\"PK Document Control\",\"system_subtitle\":\"PK Document Control System\",\"system_description\":\"Find records, track requests and review documents.\"}',1,'2026-12-21 03:17:52');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `softcopy_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `document_number` varchar(100) NOT NULL,
  `series_number` varchar(100) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `category_id` bigint(20) unsigned NOT NULL,
  `current_revision_id` bigint(20) unsigned DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'active',
  `previous_status` varchar(30) DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `creation_source` varchar(20) NOT NULL,
  `creation_reason` text NOT NULL,
  `source_request_id` bigint(20) unsigned DEFAULT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `document_series` (`document_number`,`series_number`),
  KEY `document_number` (`document_number`),
  KEY `category_id` (`category_id`),
  KEY `created_by` (`created_by`),
  KEY `softcopy_status` (`status`,`title`),
  KEY `current_revision_fk` (`current_revision_id`),
  CONSTRAINT `current_revision_fk` FOREIGN KEY (`current_revision_id`) REFERENCES `softcopy_revisions` (`id`),
  CONSTRAINT `softcopy_documents_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `softcopy_documents_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `softcopy_documents` DISABLE KEYS */;
INSERT INTO `softcopy_documents` (`id`, `document_number`, `series_number`, `title`, `category_id`, `current_revision_id`, `status`, `previous_status`, `created_by`, `creation_source`, `creation_reason`, `source_request_id`, `version`, `created_at`, `updated_at`) VALUES (1,'policy-00001','1','Handwashing Policy',1,1,'active',NULL,6,'request','New Policy sa Handwashing',1,1,'2026-10-16 05:50:08','2026-10-16 05:50:08'),(2,'ppms-001','1','Egg Releasing Form',1,2,'active',NULL,4,'direct','New softcopy Document',NULL,1,'2026-10-16 06:39:18','2026-10-16 06:39:18');
/*!40000 ALTER TABLE `softcopy_documents` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `softcopy_revisions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `document_id` bigint(20) unsigned NOT NULL,
  `revision_number` int(10) unsigned NOT NULL,
  `reason` text NOT NULL,
  `effective_date` date NOT NULL,
  `page_number` int(10) unsigned NOT NULL,
  `series_number` varchar(100) DEFAULT NULL,
  `document_title` varchar(255) NOT NULL,
  `previous_revision_level` varchar(30) DEFAULT NULL,
  `new_revision_level` varchar(30) NOT NULL,
  `previous_effective_date` date DEFAULT NULL,
  `new_effective_date` date NOT NULL,
  `date_received` date NOT NULL,
  `date_released` date NOT NULL,
  `approval_date` date NOT NULL,
  `file_id` bigint(20) unsigned NOT NULL,
  `uploaded_by` bigint(20) unsigned NOT NULL,
  `approved_by` bigint(20) unsigned NOT NULL,
  `approved_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `file_id` (`file_id`),
  UNIQUE KEY `revision_per_document` (`document_id`,`revision_number`),
  KEY `uploaded_by` (`uploaded_by`),
  KEY `approved_by` (`approved_by`),
  CONSTRAINT `softcopy_revisions_ibfk_1` FOREIGN KEY (`document_id`) REFERENCES `softcopy_documents` (`id`),
  CONSTRAINT `softcopy_revisions_ibfk_2` FOREIGN KEY (`file_id`) REFERENCES `files` (`id`),
  CONSTRAINT `softcopy_revisions_ibfk_3` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`),
  CONSTRAINT `softcopy_revisions_ibfk_4` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `softcopy_revisions` DISABLE KEYS */;
INSERT INTO `softcopy_revisions` (`id`, `document_id`, `revision_number`, `reason`, `effective_date`, `page_number`, `series_number`, `document_title`, `previous_revision_level`, `new_revision_level`, `previous_effective_date`, `new_effective_date`, `date_received`, `date_released`, `approval_date`, `file_id`, `uploaded_by`, `approved_by`, `approved_at`, `created_at`) VALUES (1,1,1,'New Policy sa Handwashing','2026-10-16',1,'1','Handwashing Policy',NULL,'00',NULL,'2026-10-16','2026-10-16','2026-10-16','2026-10-16',1,6,6,'2026-10-16 05:50:08','2026-10-16 05:50:08'),(2,2,1,'New softcopy Document','2026-10-16',1,'1','Egg Releasing Form',NULL,'00',NULL,'2026-10-16','2026-10-16','2026-10-16','2026-10-16',2,4,4,'2026-10-16 06:39:18','2026-10-16 06:39:18');
/*!40000 ALTER TABLE `softcopy_revisions` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `softcopy_signatory_references` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `softcopy_id` bigint(20) unsigned NOT NULL,
  `revision_id` bigint(20) unsigned NOT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 1,
  `signatory_title` varchar(150) NOT NULL,
  `signatory_full_name` varchar(150) NOT NULL,
  `signatory_position` varchar(150) NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ssr_revision` (`revision_id`,`sort_order`),
  KEY `ssr_softcopy` (`softcopy_id`),
  KEY `ssr_title` (`signatory_title`),
  KEY `ssr_full_name` (`signatory_full_name`),
  KEY `ssr_position` (`signatory_position`),
  KEY `ssr_created_by` (`created_by`),
  CONSTRAINT `ssr_created_by_fk` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `ssr_revision_fk` FOREIGN KEY (`revision_id`) REFERENCES `softcopy_revisions` (`id`),
  CONSTRAINT `ssr_softcopy_fk` FOREIGN KEY (`softcopy_id`) REFERENCES `softcopy_documents` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `softcopy_signatory_references` DISABLE KEYS */;
/*!40000 ALTER TABLE `softcopy_signatory_references` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `specifics` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `area_id` bigint(20) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `active` tinyint(4) NOT NULL DEFAULT 1,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `specific_name` (`area_id`,`name`),
  KEY `specific_lookup` (`active`,`area_id`,`name`),
  CONSTRAINT `specifics_ibfk_1` FOREIGN KEY (`area_id`) REFERENCES `areas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `specifics` DISABLE KEYS */;
INSERT INTO `specifics` (`id`, `area_id`, `name`, `active`, `version`, `created_at`, `updated_at`) VALUES (1,1,'AP/AR/PAYROLL\'S FILE ORGANIZER',1,1,'2026-10-16 06:16:27','2026-10-16 06:16:27'),(2,2,'AT THE BACK OF QA\'S TABLE',1,1,'2026-10-16 06:16:55','2026-10-16 06:16:55'),(3,3,'MAINTENANCE MOBILE CABINET',1,1,'2026-10-16 06:17:17','2026-10-16 06:17:17'),(4,1,'PM\'S FILE ORGANIZER',1,1,'2026-10-16 06:17:47','2026-10-16 06:17:47'),(5,1,'PM\'S MOBILE CABINET 01',1,1,'2026-10-16 06:18:06','2026-10-16 06:18:06'),(6,2,'IN FRONT GSD MOBILE CABINET',1,1,'2026-10-16 06:18:44','2026-10-16 06:18:44'),(7,1,'BACK OFFICE STORAGE',1,1,'2026-10-16 06:19:28','2026-10-16 06:19:28');
/*!40000 ALTER TABLE `specifics` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `status_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `domain` varchar(10) NOT NULL,
  `document_id` bigint(20) unsigned NOT NULL,
  `previous_status` varchar(30) NOT NULL,
  `new_status` varchar(30) NOT NULL,
  `action` varchar(60) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `lifecycle` (`domain`,`document_id`,`created_at`),
  CONSTRAINT `status_history_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `status_history` DISABLE KEYS */;
INSERT INTO `status_history` (`id`, `domain`, `document_id`, `previous_status`, `new_status`, `action`, `user_id`, `remarks`, `created_at`) VALUES (1,'softcopy',2,'new','active','direct_create',4,'','2026-10-16 06:39:18'),(2,'hardcopy',2,'','active','direct_create',2,'','2026-10-16 06:51:04'),(3,'hardcopy',2,'active','disposed','direct_dispose',2,'Shred','2026-10-16 06:51:35'),(4,'hardcopy',3,'active','disposed','disposed',6,'Shred','2026-10-16 06:55:14');
/*!40000 ALTER TABLE `status_history` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subsidiaries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `active` tinyint(4) NOT NULL DEFAULT 1,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `subsidiaries_active_name` (`active`,`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `subsidiaries` DISABLE KEYS */;
/*!40000 ALTER TABLE `subsidiaries` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `task_notification_receipts` (
  `user_id` bigint(20) unsigned NOT NULL,
  `step_id` bigint(20) unsigned NOT NULL,
  `activation` int(11) NOT NULL,
  `shown_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`step_id`,`activation`),
  KEY `idx_task_receipt_step` (`step_id`),
  CONSTRAINT `fk_task_receipt_step` FOREIGN KEY (`step_id`) REFERENCES `workflow_steps` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_task_receipt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `task_notification_receipts` DISABLE KEYS */;
INSERT INTO `task_notification_receipts` (`user_id`, `step_id`, `activation`, `shown_at`) VALUES (3,3,1,'2026-10-16 14:30:40'),(3,3,2,'2026-10-16 14:32:14'),(3,5,1,'2026-10-16 14:44:33'),(3,8,1,'2026-10-16 14:52:39'),(3,10,1,'2026-10-16 14:54:12'),(4,4,2,'2026-10-16 14:31:32'),(4,4,3,'2026-10-16 14:32:37'),(4,6,2,'2026-10-16 14:44:45'),(4,9,2,'2026-10-16 14:52:56'),(4,11,2,'2026-10-16 14:54:30'),(6,7,2,'2026-10-16 14:45:12'),(6,12,2,'2026-10-16 14:54:56');
/*!40000 ALTER TABLE `task_notification_receipts` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transfers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` bigint(20) unsigned DEFAULT NULL,
  `hardcopy_id` bigint(20) unsigned NOT NULL,
  `origin` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`origin`)),
  `destination` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`destination`)),
  `current_holder_id` bigint(20) unsigned NOT NULL,
  `recipient_id` bigint(20) unsigned NOT NULL,
  `document_copy_number` varchar(100) NOT NULL,
  `reason` text NOT NULL,
  `comments` text DEFAULT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'for_transfer',
  `recipient_status` varchar(20) NOT NULL DEFAULT 'pending',
  `transferred_by` bigint(20) unsigned DEFAULT NULL,
  `transferred_at` datetime DEFAULT NULL,
  `accepted_by` bigint(20) unsigned DEFAULT NULL,
  `accepted_at` datetime DEFAULT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `request_id` (`request_id`),
  KEY `hardcopy_id` (`hardcopy_id`),
  KEY `current_holder_id` (`current_holder_id`),
  KEY `recipient_id` (`recipient_id`),
  KEY `transferred_by` (`transferred_by`),
  KEY `accepted_by` (`accepted_by`),
  KEY `transfer_queue` (`status`,`recipient_id`),
  CONSTRAINT `transfers_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`),
  CONSTRAINT `transfers_ibfk_2` FOREIGN KEY (`hardcopy_id`) REFERENCES `hardcopy_documents` (`id`),
  CONSTRAINT `transfers_ibfk_3` FOREIGN KEY (`current_holder_id`) REFERENCES `users` (`id`),
  CONSTRAINT `transfers_ibfk_4` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`),
  CONSTRAINT `transfers_ibfk_5` FOREIGN KEY (`transferred_by`) REFERENCES `users` (`id`),
  CONSTRAINT `transfers_ibfk_6` FOREIGN KEY (`accepted_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `transfers` DISABLE KEYS */;
INSERT INTO `transfers` (`id`, `request_id`, `hardcopy_id`, `origin`, `destination`, `current_holder_id`, `recipient_id`, `document_copy_number`, `reason`, `comments`, `status`, `recipient_status`, `transferred_by`, `transferred_at`, `accepted_by`, `accepted_at`, `version`, `created_at`) VALUES (1,3,1,'{\"id\":\"1\",\"title\":\"TRANSFORMER MONITORING\",\"area_id\":\"3\",\"specific_id\":\"3\",\"asset_id\":null,\"location_id\":\"3\",\"sequence_number\":null,\"retention_enabled\":\"1\",\"retention_start_date\":\"2026-10-16\",\"retention_end_date\":\"2028-06-16\",\"holder_id\":\"6\",\"status\":\"active\",\"previous_status\":null,\"created_by\":\"6\",\"creation_source\":\"request\",\"creation_reason\":\"TRANSFORMER MONITORING\",\"source_request_id\":\"2\",\"version\":\"1\",\"created_at\":\"2026-10-16 14:33:25\",\"updated_at\":\"2026-10-16 14:33:25\"}','{\"area_id\":\"1\",\"specific_id\":\"1\",\"asset_id\":\"5\",\"location_id\":\"2\",\"recipient_id\":6}',6,6,'','dbfhdsbdhd',NULL,'accepted','accepted',6,'2026-10-16 08:46:13',6,'2026-10-16 08:46:20',1,'2026-10-16 06:45:37');
/*!40000 ALTER TABLE `transfers` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_roles` (
  `user_id` bigint(20) unsigned NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`role_id`),
  KEY `idx_user_roles_role` (`role_id`),
  CONSTRAINT `fk_user_roles_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
  CONSTRAINT `fk_user_roles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `user_roles` DISABLE KEYS */;
INSERT INTO `user_roles` (`user_id`, `role_id`, `assigned_at`) VALUES (2,1,'2026-12-01 01:55:04'),(3,3,'2026-12-01 01:55:04'),(4,2,'2026-12-01 01:55:04'),(5,5,'2026-12-01 01:55:04'),(6,5,'2026-12-01 01:55:04');
/*!40000 ALTER TABLE `user_roles` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(80) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) NOT NULL,
  `position_title` varchar(150) NOT NULL,
  `role_id` bigint(20) unsigned NOT NULL,
  `leader_id` bigint(20) unsigned DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `require_password_change` tinyint(4) NOT NULL DEFAULT 1,
  `session_version` int(11) NOT NULL DEFAULT 1,
  `active` tinyint(4) NOT NULL DEFAULT 1,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `role_id` (`role_id`),
  KEY `leader_id` (`leader_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`),
  CONSTRAINT `users_ibfk_2` FOREIGN KEY (`leader_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` (`id`, `username`, `first_name`, `middle_name`, `last_name`, `position_title`, `role_id`, `leader_id`, `password_hash`, `require_password_change`, `session_version`, `active`, `version`, `created_at`, `updated_at`) VALUES (2,'curibjp','John Paul',NULL,'Curib','System Programmer I',1,NULL,'$2y$10$ecbhsSik6gzW.NyV4Nh1g.HGZkoNV.JVrI2vJADpCvLkITfwPfOE2',0,1,1,1,'2026-10-16 05:33:19','2026-10-16 05:33:19'),(3,'plant_manager','Plant',NULL,'Manager','Plant Manager',3,NULL,'$2y$10$VLhmlfv8NQ6D5Sf76V2st.94hxVjYZoVN9NQICnxAlwq5TJwg5WJC',0,2,1,1,'2026-10-16 05:37:39','2026-10-16 05:38:08'),(4,'dco','Document','Control','Officer','Document Control Officer',2,NULL,'$2y$10$RNp/jIHlyLA9bmbYjJCfQ.3YNVA26CsRJ6S8fLj276shkZNWbG41.',0,2,1,1,'2026-10-16 05:39:14','2026-10-16 05:39:52'),(5,'admin_staff_1','Admin','Staff','I','Accounting Clerk 1',5,NULL,'$2y$10$61fHc8XUbfq/7xmyem9SFewMApWurr7BIoUF0V9hei7Uu45iuS8uK',0,2,1,1,'2026-10-16 05:41:40','2026-10-16 05:42:23'),(6,'production_staff_1','Production','Staff','I','Service Staff III',5,5,'$2y$10$t/Ux4kBtsCjY7fC66AAx6.5wR/f62tdSpIsBC64X7lV8QiT4xY/yq',0,3,1,2,'2026-10-16 05:43:47','2026-10-16 05:45:03');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `workflow_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` bigint(20) unsigned NOT NULL,
  `step_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `user_name` varchar(255) NOT NULL,
  `position_title` varchar(150) NOT NULL,
  `before_state` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`before_state`)),
  `after_state` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`after_state`)),
  `comments` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `step_id` (`step_id`),
  KEY `user_id` (`user_id`),
  KEY `request_history` (`request_id`,`created_at`,`id`),
  CONSTRAINT `workflow_history_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`),
  CONSTRAINT `workflow_history_ibfk_2` FOREIGN KEY (`step_id`) REFERENCES `workflow_steps` (`id`),
  CONSTRAINT `workflow_history_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `workflow_history` DISABLE KEYS */;
INSERT INTO `workflow_history` (`id`, `request_id`, `step_id`, `action`, `user_id`, `user_name`, `position_title`, `before_state`, `after_state`, `comments`, `created_at`) VALUES (1,1,NULL,'submitted',6,'Production I','Service Staff III',NULL,NULL,NULL,'2026-10-16 05:49:25'),(2,1,1,'returned',6,'Production I','Service Staff III',NULL,NULL,'','2026-10-16 05:49:36'),(3,1,NULL,'submitted',6,'Production I','Service Staff III',NULL,NULL,NULL,'2026-10-16 05:49:46'),(4,1,2,'approved',6,'Production I','Service Staff III',NULL,NULL,'','2026-10-16 05:50:08'),(5,2,NULL,'submitted',6,'Production I','Service Staff III',NULL,NULL,NULL,'2026-10-16 06:27:40'),(6,2,3,'approved',3,'Plant Manager','Plant Manager',NULL,NULL,'','2026-10-16 06:30:59'),(7,2,4,'returned',4,'Document Officer','Document Control Officer',NULL,NULL,'','2026-10-16 06:31:59'),(8,2,3,'approved',3,'Plant Manager','Plant Manager',NULL,NULL,'','2026-10-16 06:32:27'),(9,2,4,'approved',4,'Document Officer','Document Control Officer',NULL,NULL,'','2026-10-16 06:33:25'),(10,3,NULL,'submitted',6,'Production I','Service Staff III',NULL,NULL,NULL,'2026-10-16 06:42:38'),(11,3,5,'approved',3,'Plant Manager','Plant Manager',NULL,NULL,'','2026-10-16 06:44:37'),(12,3,6,'approved',4,'Document Officer','Document Control Officer',NULL,NULL,'','2026-10-16 06:45:03'),(13,3,7,'approved',6,'Production I','Service Staff III',NULL,NULL,'','2026-10-16 06:45:37'),(14,3,NULL,'transfer_accepted',6,'Production I','Service Staff III',NULL,NULL,'Physical document received by its intended recipient.','2026-10-16 06:46:20'),(15,4,NULL,'submitted',6,'Production I','Service Staff III',NULL,NULL,NULL,'2026-10-16 06:52:22'),(16,4,8,'approved',3,'Plant Manager','Plant Manager',NULL,NULL,'','2026-10-16 06:52:42'),(17,4,9,'approved',4,'Document Officer','Document Control Officer',NULL,NULL,'','2026-10-16 06:52:59'),(18,5,NULL,'submitted',6,'Production I','Service Staff III',NULL,NULL,NULL,'2026-10-16 06:53:52'),(19,5,10,'approved',3,'Plant Manager','Plant Manager',NULL,NULL,'','2026-10-16 06:54:19'),(20,5,11,'approved',4,'Document Officer','Document Control Officer',NULL,NULL,'','2026-10-16 06:54:45'),(21,5,12,'approved',6,'Production I','Service Staff III',NULL,NULL,'','2026-10-16 06:55:14');
/*!40000 ALTER TABLE `workflow_history` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `workflow_steps` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `request_id` bigint(20) unsigned NOT NULL,
  `node_key` varchar(50) NOT NULL,
  `label` varchar(120) NOT NULL,
  `assignment` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`assignment`)),
  `candidates` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`candidates`)),
  `assigned_user_id` bigint(20) unsigned DEFAULT NULL,
  `assigned_name` varchar(255) DEFAULT NULL,
  `assigned_position` varchar(150) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `decision` varchar(20) DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `acting_user_id` bigint(20) unsigned DEFAULT NULL,
  `acting_name` varchar(255) DEFAULT NULL,
  `acting_position` varchar(150) DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `acted_at` datetime DEFAULT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `assigned_user_id` (`assigned_user_id`),
  KEY `acting_user_id` (`acting_user_id`),
  KEY `pending_steps` (`status`,`request_id`),
  KEY `request_steps` (`request_id`,`id`,`status`,`decision`),
  CONSTRAINT `workflow_steps_ibfk_1` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`),
  CONSTRAINT `workflow_steps_ibfk_2` FOREIGN KEY (`assigned_user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `workflow_steps_ibfk_3` FOREIGN KEY (`acting_user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `workflow_steps` DISABLE KEYS */;
INSERT INTO `workflow_steps` (`id`, `request_id`, `node_key`, `label`, `assignment`, `candidates`, `assigned_user_id`, `assigned_name`, `assigned_position`, `status`, `decision`, `comments`, `acting_user_id`, `acting_name`, `acting_position`, `assigned_at`, `acted_at`, `version`) VALUES (1,1,'step_1','Requester Confirmation','{\"type\":\"requester\",\"value\":null,\"label\":\"Requester account\"}','[]',6,'Production I','Service Staff III','returned','returned','',6,'Production I','Service Staff III','2026-10-16 05:49:25','2026-10-16 07:49:36',1),(2,1,'step_1','Requester Confirmation','{\"type\":\"requester\",\"value\":null,\"label\":\"Requester account\"}','[]',6,'Production I','Service Staff III','approved','approved','',6,'Production I','Service Staff III','2026-10-16 05:49:46','2026-10-16 07:50:08',1),(3,2,'step_1','Plant Manager Review & Approval','{\"type\":\"role\",\"value\":3,\"label\":\"Plant Manager\"}','[]',NULL,NULL,NULL,'approved','approved','',3,'Plant Manager','Plant Manager','2026-10-16 06:27:40','2026-10-16 08:32:27',2),(4,2,'step_2','Document Control Officer Review & Approval','{\"type\":\"role\",\"value\":2,\"label\":\"Document Control Officer\"}','[]',NULL,NULL,NULL,'approved','approved','',4,'Document Officer','Document Control Officer','2026-10-16 06:27:40','2026-10-16 08:33:25',3),(5,3,'step_1','Plant Manager  Approval','{\"type\":\"role\",\"value\":3,\"label\":\"Plant Manager\"}','[]',NULL,NULL,NULL,'approved','approved','',3,'Plant Manager','Plant Manager','2026-10-16 06:42:38','2026-10-16 08:44:37',1),(6,3,'step_2','Document Control Officer Approval','{\"type\":\"role\",\"value\":2,\"label\":\"Document Control Officer\"}','[]',NULL,NULL,NULL,'approved','approved','',4,'Document Officer','Document Control Officer','2026-10-16 06:42:38','2026-10-16 08:45:03',2),(7,3,'step_3','Requester Confirmation','{\"type\":\"requester\",\"value\":null,\"label\":\"Requester account\"}','[]',6,'Production I','Service Staff III','approved','approved','',6,'Production I','Service Staff III','2026-10-16 06:42:38','2026-10-16 08:45:37',2),(8,4,'step_1','Plant Manager Review & Approval','{\"type\":\"role\",\"value\":3,\"label\":\"Plant Manager\"}','[]',NULL,NULL,NULL,'approved','approved','',3,'Plant Manager','Plant Manager','2026-10-16 06:52:22','2026-10-16 08:52:42',1),(9,4,'step_2','Document Control Officer Review & Approval','{\"type\":\"role\",\"value\":2,\"label\":\"Document Control Officer\"}','[]',NULL,NULL,NULL,'approved','approved','',4,'Document Officer','Document Control Officer','2026-10-16 06:52:22','2026-10-16 08:52:59',2),(10,5,'step_1','Plant Manager Approval','{\"type\":\"role\",\"value\":3,\"label\":\"Plant Manager\"}','[]',NULL,NULL,NULL,'approved','approved','',3,'Plant Manager','Plant Manager','2026-10-16 06:53:52','2026-10-16 08:54:19',1),(11,5,'step_2','Document Control Officer','{\"type\":\"role\",\"value\":2,\"label\":\"Document Control Officer\"}','[]',NULL,NULL,NULL,'approved','approved','',4,'Document Officer','Document Control Officer','2026-10-16 06:53:52','2026-10-16 08:54:45',2),(12,5,'step_3','Requester Confirmation','{\"type\":\"requester\",\"value\":null,\"label\":\"Requester account\"}','[]',6,'Production I','Service Staff III','approved','approved','',6,'Production I','Service Staff III','2026-10-16 06:53:52','2026-10-16 08:55:14',2);
/*!40000 ALTER TABLE `workflow_steps` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `workflow_versions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `workflow_id` bigint(20) unsigned NOT NULL,
  `version_number` int(10) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `is_default` tinyint(4) NOT NULL DEFAULT 0,
  `graph` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`graph`)),
  `created_by` bigint(20) unsigned NOT NULL,
  `published_at` datetime DEFAULT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `workflow_version` (`workflow_id`,`version_number`),
  KEY `created_by` (`created_by`),
  KEY `publication` (`workflow_id`,`status`,`is_default`),
  KEY `draft_workflow` (`workflow_id`,`status`,`version_number`),
  CONSTRAINT `workflow_versions_ibfk_1` FOREIGN KEY (`workflow_id`) REFERENCES `workflows` (`id`),
  CONSTRAINT `workflow_versions_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `workflow_versions` DISABLE KEYS */;
INSERT INTO `workflow_versions` (`id`, `workflow_id`, `version_number`, `status`, `is_default`, `graph`, `created_by`, `published_at`, `version`, `created_at`) VALUES (10,10,1,'published',0,'{\"steps\":[{\"key\":\"step_1\",\"name\":\"Requester Confirmation\",\"approver\":{\"type\":\"requester\",\"value\":null,\"label\":\"Requester account\"}}]}',2,'2026-10-16 07:46:34',1,'2026-10-16 05:46:14'),(11,17,1,'published',1,'{\"steps\":[{\"key\":\"step_1\",\"name\":\"Plant Manager Approval\",\"approver\":{\"type\":\"role\",\"value\":3,\"label\":\"Plant Manager\"}},{\"key\":\"step_2\",\"name\":\"Document Control Officer\",\"approver\":{\"type\":\"role\",\"value\":2,\"label\":\"Document Control Officer\"}},{\"key\":\"step_3\",\"name\":\"Requester Confirmation\",\"approver\":{\"type\":\"requester\",\"value\":null,\"label\":\"Requester account\"}}]}',2,'2026-10-16 07:54:45',1,'2026-10-16 05:52:40'),(12,16,1,'published',1,'{\"steps\":[{\"key\":\"step_1\",\"name\":\"Plant Manager Approval\",\"approver\":{\"type\":\"role\",\"value\":3,\"label\":\"Plant Manager\"}},{\"key\":\"step_2\",\"name\":\"Document Control Officer\",\"approver\":{\"type\":\"role\",\"value\":2,\"label\":\"Document Control Officer\"}},{\"key\":\"step_3\",\"name\":\"Requester Approval\",\"approver\":{\"type\":\"requester_leader\",\"value\":null,\"label\":\"Requester\'s leader\"}}]}',2,'2026-10-16 07:56:21',1,'2026-10-16 05:54:54'),(13,18,1,'published',1,'{\"steps\":[{\"key\":\"step_1\",\"name\":\"Plant Manager Approval\",\"approver\":{\"type\":\"role\",\"value\":3,\"label\":\"Plant Manager\"}},{\"key\":\"step_2\",\"name\":\"Document Control Officer\",\"approver\":{\"type\":\"role\",\"value\":2,\"label\":\"Document Control Officer\"}},{\"key\":\"step_3\",\"name\":\"Requester Confirmation\",\"approver\":{\"type\":\"requester\",\"value\":null,\"label\":\"Requester account\"}}]}',2,'2026-10-16 07:58:07',1,'2026-10-16 05:56:32'),(14,13,1,'published',1,'{\"steps\":[{\"key\":\"step_1\",\"name\":\"Plant Manager Review & Approval\",\"approver\":{\"type\":\"role\",\"value\":3,\"label\":\"Plant Manager\"}},{\"key\":\"step_2\",\"name\":\"Document Control Officer Review & Approval\",\"approver\":{\"type\":\"role\",\"value\":2,\"label\":\"Document Control Officer\"}}]}',2,'2026-10-16 07:59:59',1,'2026-10-16 05:58:21'),(15,14,1,'published',1,'{\"steps\":[{\"key\":\"step_1\",\"name\":\"Plant Manager Review & Approval\",\"approver\":{\"type\":\"role\",\"value\":3,\"label\":\"Plant Manager\"}},{\"key\":\"step_2\",\"name\":\"Document Control Officer Review & Approval\",\"approver\":{\"type\":\"role\",\"value\":2,\"label\":\"Document Control Officer\"}}]}',2,'2026-10-16 08:01:02',1,'2026-10-16 06:00:20'),(16,12,1,'published',1,'{\"steps\":[{\"key\":\"step_1\",\"name\":\"Noted By\",\"approver\":{\"type\":\"requester_leader\",\"value\":null,\"label\":\"Requester\'s leader\"}},{\"key\":\"step_2\",\"name\":\"Plant Manager Review & Approval\",\"approver\":{\"type\":\"role\",\"value\":3,\"label\":\"Plant Manager\"}},{\"key\":\"step_3\",\"name\":\"Document Control Officer Review & Approval\",\"approver\":{\"type\":\"role\",\"value\":2,\"label\":\"Document Control Officer\"}}]}',2,'2026-10-16 08:02:24',1,'2026-10-16 06:01:14'),(17,10,2,'published',1,'{\"steps\": [{\"key\": \"step_1\", \"name\": \"Noted By\", \"approver\": {\"type\": \"requester_leader\", \"value\": null, \"label\": \"Requester\'s leader\"}}, {\"key\": \"step_2\", \"name\": \"Plant Manager Review & Approval\", \"approver\": {\"type\": \"role\", \"value\": 3, \"label\": \"Plant Manager\"}}, {\"key\": \"step_3\", \"name\": \"Document Control Officer Review & Approval\", \"approver\": {\"type\": \"role\", \"value\": 2, \"label\": \"Document Control Officer\"}}], \"document_lock_step_key\": \"step_2\", \"finalize_step_key\": \"step_3\"}',2,'2026-10-16 08:04:34',1,'2026-10-16 06:03:41'),(18,11,1,'published',1,'{\"steps\": [{\"key\": \"step_1\", \"name\": \"Noted By\", \"approver\": {\"type\": \"requester_leader\", \"value\": null, \"label\": \"Requester\'s leader\"}}, {\"key\": \"step_2\", \"name\": \"Plant Manager Review & Approval\", \"approver\": {\"type\": \"role\", \"value\": 3, \"label\": \"Plant Manager\"}}, {\"key\": \"step_3\", \"name\": \"Document Control Officer Review & Approval\", \"approver\": {\"type\": \"role\", \"value\": 2, \"label\": \"Document Control Officer\"}}], \"document_lock_step_key\": \"step_2\", \"finalize_step_key\": \"step_3\"}',2,'2026-10-16 08:05:56',1,'2026-10-16 06:04:49'),(19,15,1,'published',1,'{\"steps\":[{\"key\":\"step_1\",\"name\":\"Plant Manager  Approval\",\"approver\":{\"type\":\"role\",\"value\":3,\"label\":\"Plant Manager\"}},{\"key\":\"step_2\",\"name\":\"Document Control Officer Approval\",\"approver\":{\"type\":\"role\",\"value\":2,\"label\":\"Document Control Officer\"}},{\"key\":\"step_3\",\"name\":\"Requester Confirmation\",\"approver\":{\"type\":\"requester\",\"value\":null,\"label\":\"Requester account\"}}]}',2,'2026-10-16 08:07:49',1,'2026-10-16 06:06:08'),(20,19,1,'published',1,'{\"steps\": [{\"key\": \"step_1\", \"name\": \"Noted By\", \"approver\": {\"type\": \"requester_leader\", \"value\": null, \"label\": \"Requester\'s leader\"}}, {\"key\": \"step_2\", \"name\": \"Plant Manager Review & Approval\", \"approver\": {\"type\": \"role\", \"value\": 3, \"label\": \"Plant Manager\"}}, {\"key\": \"step_3\", \"name\": \"Document Control Officer Review & Approval\", \"approver\": {\"type\": \"role\", \"value\": 2, \"label\": \"Document Control Officer\"}}], \"document_lock_step_key\": \"step_2\"}',2,'2026-11-04 00:00:00',1,'2026-11-04 00:00:00'),(21,20,1,'published',1,'{\"steps\": [{\"key\": \"step_1\", \"name\": \"Noted By\", \"approver\": {\"type\": \"requester_leader\", \"value\": null, \"label\": \"Requester\'s leader\"}}, {\"key\": \"step_2\", \"name\": \"Plant Manager Approval\", \"approver\": {\"type\": \"role\", \"value\": 3, \"label\": \"Plant Manager\"}}, {\"key\": \"step_3\", \"name\": \"Document Control Officer\", \"approver\": {\"type\": \"role\", \"value\": 2, \"label\": \"Document Control Officer\"}}], \"document_lock_step_key\": \"step_2\"}',2,'2026-11-04 00:00:00',1,'2026-11-04 00:00:00'),(22,25,1,'published',1,'{\"steps\": [{\"key\": \"step_1\", \"name\": \"DCO Review and Approval\", \"approver\": {\"type\": \"role\", \"value\": 2, \"label\": \"Document Control Officer\"}}]}',2,'2026-12-01 01:55:03',1,'2026-12-01 01:55:03'),(23,26,1,'published',1,'{\"steps\": [{\"key\": \"step_1\", \"name\": \"DCO Review and Approval\", \"approver\": {\"type\": \"role\", \"value\": 2, \"label\": \"Document Control Officer\"}}]}',2,'2026-12-01 01:55:03',1,'2026-12-01 01:55:03'),(24,27,1,'published',1,'{\"steps\": [{\"key\": \"step_1\", \"name\": \"DCO Review and Approval\", \"approver\": {\"type\": \"role\", \"value\": 2, \"label\": \"Document Control Officer\"}}]}',2,'2026-12-01 01:55:03',1,'2026-12-01 01:55:03'),(25,28,1,'published',1,'{\"steps\": [{\"key\": \"step_1\", \"name\": \"DCO Review and Approval\", \"approver\": {\"type\": \"role\", \"value\": 2, \"label\": \"Document Control Officer\"}}]}',2,'2026-12-01 01:55:03',1,'2026-12-01 01:55:03'),(29,32,1,'published',1,'{\"steps\": [{\"key\": \"step_1\", \"name\": \"DCO Review and Approval\", \"approver\": {\"type\": \"role\", \"value\": 2, \"label\": \"Document Control Officer\"}}]}',2,'2026-12-01 01:55:03',1,'2026-12-01 01:55:03'),(30,33,1,'published',1,'{\"steps\": [{\"key\": \"step_1\", \"name\": \"DCO Review and Approval\", \"approver\": {\"type\": \"role\", \"value\": 2, \"label\": \"Document Control Officer\"}}]}',2,'2026-12-21 11:17:52',1,'2026-12-21 03:17:52'),(31,34,1,'published',1,'{\"steps\": [{\"key\": \"step_1\", \"name\": \"Confirm Physical Return\", \"approver\": {\"type\": \"role\", \"value\": 2, \"label\": \"Document Control Officer\"}}]}',2,'2026-12-21 11:17:52',1,'2026-12-21 03:17:52');
/*!40000 ALTER TABLE `workflow_versions` ENABLE KEYS */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `workflows` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `workflow_key` varchar(80) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `request_type` varchar(50) NOT NULL,
  `active` tinyint(4) NOT NULL DEFAULT 0,
  `active_request_type` varchar(50) GENERATED ALWAYS AS (case when `active` = 1 then `request_type` else NULL end) STORED,
  `created_by` bigint(20) unsigned NOT NULL,
  `version` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `workflow_key` (`workflow_key`),
  UNIQUE KEY `one_active_workflow` (`active_request_type`),
  KEY `workflow_type` (`request_type`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `workflows_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `workflows` DISABLE KEYS */;
INSERT INTO `workflows` (`id`, `workflow_key`, `name`, `description`, `request_type`, `active`, `active_request_type`, `created_by`, `version`, `created_at`, `updated_at`) VALUES (10,'softcopy_create','Softcopy Request',NULL,'softcopy_create',1,'softcopy_create',2,1,'2026-10-16 05:45:41','2026-10-16 05:45:41'),(11,'softcopy_revise','Softcopy Request',NULL,'softcopy_revise',1,'softcopy_revise',2,1,'2026-10-16 05:45:41','2026-10-16 05:45:41'),(12,'softcopy_cancel','Softcopy Request',NULL,'softcopy_cancel',0,NULL,2,1,'2026-10-12 02:45:00','2026-10-12 02:45:00'),(13,'hardcopy_create','Hardcopy Request',NULL,'hardcopy_create',1,'hardcopy_create',2,1,'2026-10-16 05:45:41','2026-10-16 05:45:41'),(14,'hardcopy_update','Hardcopy Request',NULL,'hardcopy_update',1,'hardcopy_update',2,1,'2026-10-16 05:45:41','2026-10-16 05:45:41'),(15,'transfer','Hardcopy Transfer Request',NULL,'transfer',1,'transfer',2,1,'2026-10-16 05:45:41','2026-10-16 05:45:41'),(16,'assignment','Document Assignment Request',NULL,'assignment',1,'assignment',2,1,'2026-10-16 05:45:41','2026-10-16 05:45:41'),(17,'access','Document Access Request',NULL,'access',1,'access',2,1,'2026-10-16 05:45:41','2026-10-16 05:45:41'),(18,'disposal','Disposal Request',NULL,'disposal',1,'disposal',2,1,'2026-10-16 05:45:41','2026-10-16 05:45:41'),(19,'external_create','External Document Request',NULL,'external_create',1,'external_create',2,1,'2026-11-04 00:00:00','2026-11-04 00:00:00'),(20,'external_revise','External Document Request',NULL,'external_revise',1,'external_revise',2,1,'2026-11-04 00:00:00','2026-11-04 00:00:00'),(25,'scanned_create','Scanned Document Upload','Requires final Document Control Officer approval.','scanned_create',1,'scanned_create',2,1,'2026-12-01 01:55:03','2026-12-01 01:55:03'),(26,'scanned_update','Scanned Document Update','Requires final Document Control Officer approval.','scanned_update',1,'scanned_update',2,1,'2026-12-01 01:55:03','2026-12-01 01:55:03'),(27,'scanned_delete','Scanned Document Deletion','Requires final Document Control Officer approval.','scanned_delete',1,'scanned_delete',2,1,'2026-12-01 01:55:03','2026-12-01 01:55:03'),(28,'scanned_category_create','Scanned Category Approval','Requires final Document Control Officer approval.','scanned_category_create',1,'scanned_category_create',2,1,'2026-12-01 01:55:03','2026-12-01 01:55:03'),(32,'softcopy_revision_template','Request Template for Revision','Document Control approves and provides an editable template in the final step.','softcopy_revision_template',1,'softcopy_revision_template',2,1,'2026-12-01 01:55:03','2026-12-01 01:55:03'),(33,'hardcopy_borrow','External Hardcopy Borrow','DCO review and approval for lending hardcopy documents to an external borrower.','hardcopy_borrow',1,'hardcopy_borrow',2,1,'2026-12-21 03:17:52','2026-12-21 03:17:52'),(34,'hardcopy_return','External Hardcopy Return','Configured step 1 confirms each physical hardcopy has returned to its recorded location.','hardcopy_return',1,'hardcopy_return',2,1,'2026-12-21 03:17:52','2026-12-21 03:17:52');
/*!40000 ALTER TABLE `workflows` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

