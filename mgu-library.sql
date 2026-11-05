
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

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `mgu_library` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `mgu_library`;
DROP TABLE IF EXISTS `admin_password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin_password_reset_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) NOT NULL,
  `selector` varchar(32) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `request_ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_admin_password_reset_selector` (`selector`),
  KEY `idx_admin_password_reset_admin` (`admin_id`),
  KEY `idx_admin_password_reset_expires` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `admin_password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `admin_password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `admin_password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `token_expiry` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES (1,'admin@gmail.com','rijumg256@gmail.com','$2y$10$6zacF6RlRiJNS2nR1E8CXOeBLSW4lKOhnXY0KtnkCKpnbr6vo6cu2',NULL,NULL);
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `calendar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `calendar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `type` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `calendar` WRITE;
/*!40000 ALTER TABLE `calendar` DISABLE KEYS */;
/*!40000 ALTER TABLE `calendar` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `calendar_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `calendar_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` date NOT NULL,
  `event_time` time NOT NULL,
  `location` varchar(255) NOT NULL,
  `image` varchar(255) NOT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `calendar_events` WRITE;
/*!40000 ALTER TABLE `calendar_events` DISABLE KEYS */;
INSERT INTO `calendar_events` VALUES (1,'Digital Literacy Programme for PhD Scholars','A focused academic support programme covering scholarly communication, reference management, literature review strategies, research networking, and responsible academic writing for doctoral scholars.','2025-05-26','10:00:00','MGU Library Seminar Hall','img/poster.png',1),(2,'Digital Literacy Programme for PhD Scholars - Day 2','Continuation of the digital literacy programme with sessions on citation tools, research discovery, and academic integrity support services available through the library.','2025-05-27','10:00:00','MGU Library Seminar Hall','img/poster.png',0),(3,'Onam Celebration at University Library','A cultural gathering hosted at the University Library featuring community participation and celebrations within the library campus.','2025-08-29','11:00:00','University Library, Priyadarsini Hills','img/events/68b19a15df3e4_onam-1.jpg',1),(4,'Research Support Orientation on Writing Tools and Databases','An orientation session introducing plagiarism support, citation databases, Grammarly Premium, QuillBot Premium, and digital research services available through the MGU Library.','2025-09-18','02:30:00','Research Support Desk, University Library','img/services/68b15eadc767e_research.jpeg',1);
/*!40000 ALTER TABLE `calendar_events` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `collection_stats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `collection_stats` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `description` varchar(255) NOT NULL,
  `number` varchar(50) NOT NULL,
  `show_on_homepage` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = Show on homepage counter',
  `homepage_icon` varchar(50) DEFAULT NULL COMMENT 'FontAwesome icon for homepage',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `collection_stats` WRITE;
/*!40000 ALTER TABLE `collection_stats` DISABLE KEYS */;
INSERT INTO `collection_stats` VALUES (1,'Books Collection','134313',1,'fa-book'),(2,'E-Books Available','8076',1,'fa-tablet'),(3,'Bound Journals','9356',1,'fa-file-text-o'),(4,'Theses Collection','3852',1,'fa-graduation-cap'),(5,'Popular magazines','29',0,NULL),(6,'Online Journal Archives','320',0,NULL),(7,'Online Databases','02',0,NULL),(8,'E-Journal collection (ONOS)','13000+',0,NULL),(9,'CD/DVD','392',0,NULL);
/*!40000 ALTER TABLE `collection_stats` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contact_messages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(190) NOT NULL,
  `department` varchar(150) DEFAULT NULL,
  `library_number` varchar(100) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `reply_subject` varchar(255) DEFAULT NULL,
  `reply_message` text DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `contact_messages` WRITE;
/*!40000 ALTER TABLE `contact_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `contact_messages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `downloads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `downloads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category` varchar(100) NOT NULL,
  `name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(20) NOT NULL,
  `file_size` varchar(20) NOT NULL,
  `date` date NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `downloads` WRITE;
/*!40000 ALTER TABLE `downloads` DISABLE KEYS */;
INSERT INTO `downloads` VALUES (1,'Membership Forms','Library Membership Application Form','downloads/application-for-membership-new.pdf','PDF','Ready','2026-03-01');
/*!40000 ALTER TABLE `downloads` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `image` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `event_date` date DEFAULT NULL,
  `event_time` time DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `features`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `features` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `link_url` varchar(255) NOT NULL,
  `image` varchar(255) NOT NULL COMMENT 'Path to background image',
  `icon` varchar(50) NOT NULL COMMENT 'FontAwesome icon (e.g., fa-calendar)',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `features` WRITE;
/*!40000 ALTER TABLE `features` DISABLE KEYS */;
INSERT INTO `features` VALUES (1,'Calendar','Stay updated with important dates, events, and schedules for the university library and campus activities.','calendar.php','img/cal.jpg','fa-calendar'),(2,'Gallery','Browse our curated gallery featuring library events, facilities, and memorable moments from campus life.','gallery.php','img/gal.jpg','fa-image'),(3,'360° Virtual Tour','Experience the library virtually—explore our spaces and resources from anywhere, anytime.','#','img/360.jpg','fa-vr-cardboard');
/*!40000 ALTER TABLE `features` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `gallery`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gallery` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `album_id` int(11) DEFAULT NULL,
  `image_path` varchar(255) NOT NULL,
  `caption` varchar(255) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `gallery` WRITE;
/*!40000 ALTER TABLE `gallery` DISABLE KEYS */;
INSERT INTO `gallery` VALUES (1,1,'img/img13.jpg','Reading Rooms','2025-08-20 18:40:25'),(7,3,'img/gallery/69c4df7d68bff_68a7632b5744d_onam-1.jpg','Onam','2026-03-26 07:25:49'),(8,2,'img/gallery/69c4dfa65cae6_calendar1.jpg','','2026-03-26 07:26:30'),(9,2,'img/gallery/69c4dfbede864_gal.jpg','','2026-03-26 07:26:54'),(10,2,'img/gallery/69c4dfc6998ab_img3.jpg','','2026-03-26 07:27:02'),(11,2,'img/gallery/69c4dfd3185ed_img4.jpg','','2026-03-26 07:27:15'),(12,2,'img/gallery/69c4dfdf03502_img5.jpg','','2026-03-26 07:27:27'),(13,2,'img/gallery/69c4dfe6b65f3_img6.jpg','','2026-03-26 07:27:34'),(14,2,'img/gallery/69c4dfede33d2_img12.jpg','','2026-03-26 07:27:41'),(15,2,'img/gallery/69c4dff6eac27_img13.jpg','','2026-03-26 07:27:50'),(16,2,'img/gallery/69c4dfffbe2e1_img14.jpg','','2026-03-26 07:27:59'),(17,2,'img/gallery/69c4e00b793e4_img15.jpg','','2026-03-26 07:28:11'),(18,2,'img/gallery/69c4e012b68db_img17.jpg','','2026-03-26 07:28:18'),(19,2,'img/gallery/69c4e01c75043_img22.jpg','','2026-03-26 07:28:28'),(20,2,'img/gallery/69c4e0252eb99_img30.jpg','','2026-03-26 07:28:37'),(21,2,'img/gallery/69c4e0392bd9a_img31.jpg','','2026-03-26 07:28:57'),(22,2,'img/gallery/69c4e043102e2_img33.jpg','','2026-03-26 07:29:07'),(23,2,'img/gallery/69c4e04b97094_img33.jpg','','2026-03-26 07:29:15'),(24,2,'img/gallery/69c4e056b63e2_img36.jpg','','2026-03-26 07:29:26'),(25,2,'img/gallery/69c4e0649a563_IMG_9270.jpg','','2026-03-26 07:29:40'),(26,1,'img/gallery/69c4e07ae6c8d_abut-img.jpg','','2026-03-26 07:30:02'),(27,1,'img/gallery/69c4e081c222a_gal.jpg','','2026-03-26 07:30:09'),(28,1,'img/gallery/69c4e087dcf32_garden1.jpg','','2026-03-26 07:30:15'),(30,1,'img/gallery/69c4e09b1749f_img7.jpg','','2026-03-26 07:30:35'),(31,1,'img/gallery/69c4e0a3172c1_img13.jpg','','2026-03-26 07:30:43'),(32,1,'img/gallery/69c4e0a9eb31c_img16.jpg','','2026-03-26 07:30:49'),(33,1,'img/gallery/69c4e0b1ba519_img19.jpg','','2026-03-26 07:30:57'),(35,1,'img/gallery/69c4e0c003c90_img21.jpg','','2026-03-26 07:31:12'),(36,1,'img/gallery/69c4e0cb2c914_img23.jpg','','2026-03-26 07:31:23'),(37,1,'img/gallery/69c4e0df1b250_img24.jpg','','2026-03-26 07:31:43'),(39,1,'img/gallery/69c4e0f2dad7c_IMG_9265.jpg','','2026-03-26 07:32:02'),(40,1,'img/gallery/69c4e0fb43aab_infinity1.jpg','','2026-03-26 07:32:11'),(41,1,'img/gallery/69c4e103238c8_lib3.png','','2026-03-26 07:32:19'),(42,3,'img/gallery/69c4e1516464c_68a7632b5744d_onam-1.jpg','','2026-03-26 07:33:37'),(43,3,'img/gallery/69c4e15ab5a4b_poster.png','','2026-03-26 07:33:46');
/*!40000 ALTER TABLE `gallery` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `gallery_albums`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gallery_albums` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `cover_image` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `gallery_albums` WRITE;
/*!40000 ALTER TABLE `gallery_albums` DISABLE KEYS */;
INSERT INTO `gallery_albums` VALUES (1,'Library Spaces','Find your perfect space to study, create, and collaborate.','img/img13.jpg'),(2,'Library Facilities','Photos of our computer labs, and resources.','img/img15.jpg'),(3,'Special Events','Moments from workshops, seminars, and celebrations.','img/infinity.jpg');
/*!40000 ALTER TABLE `gallery_albums` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `grammarly_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `grammarly_applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `department` varchar(200) NOT NULL,
  `institution` varchar(200) NOT NULL,
  `programme` varchar(120) NOT NULL,
  `address` text NOT NULL,
  `mobile` varchar(20) NOT NULL,
  `membership` varchar(100) NOT NULL,
  `signature` varchar(255) NOT NULL,
  `recommendation` varchar(255) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `grammarly_applications` WRITE;
/*!40000 ALTER TABLE `grammarly_applications` DISABLE KEYS */;
/*!40000 ALTER TABLE `grammarly_applications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `quillbot_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quillbot_applications` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `department` varchar(255) NOT NULL,
  `institution` varchar(255) NOT NULL,
  `research_centre` varchar(255) NOT NULL,
  `address` text NOT NULL,
  `email` varchar(190) NOT NULL,
  `mobile` varchar(40) NOT NULL,
  `membership` varchar(100) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `quillbot_status_created_idx` (`status`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `library_hours`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `library_hours` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `day_range` varchar(255) NOT NULL,
  `timing` varchar(255) NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `show_on_banner` tinyint(1) NOT NULL DEFAULT 1,
  `show_on_hours` tinyint(1) NOT NULL DEFAULT 1,
  `show_on_contact` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `library_hours` WRITE;
/*!40000 ALTER TABLE `library_hours` DISABLE KEYS */;
INSERT INTO `library_hours` VALUES (1,'Monday - Friday','8:30 AM - 12:00 AM','Reference section assistance available during working hours.',1),(2,'Saturday','10:00 AM - 5:00 PM','Core circulation and reference services available.',2),(3,'Sunday & Holidays','Closed','The library remains closed on Sundays and notified holidays.',3);
/*!40000 ALTER TABLE `library_hours` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `library_membership`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `library_membership` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category` varchar(100) NOT NULL,
  `membership_type` varchar(100) NOT NULL,
  `name` varchar(150) NOT NULL,
  `dob` date DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `qualification` varchar(150) DEFAULT NULL,
  `course` varchar(150) DEFAULT NULL,
  `institution` varchar(200) DEFAULT NULL,
  `institutional_address` text DEFAULT NULL,
  `communication_address` text DEFAULT NULL,
  `purpose_of_membership` text DEFAULT NULL,
  `permanent_address` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `guardian` varchar(150) DEFAULT NULL,
  `blood_group` varchar(10) DEFAULT NULL,
  `transaction_id` varchar(100) NOT NULL,
  `recommendation` varchar(255) DEFAULT NULL,
  `photo` varchar(255) NOT NULL,
  `signature` varchar(255) NOT NULL,
  `place` varchar(100) DEFAULT NULL,
  `date_applied` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(20) DEFAULT 'Pending',
  `membership_card_number` varchar(80) DEFAULT NULL,
  `koha_cardnumber` varchar(80) DEFAULT NULL,
  `koha_patron_id` int(11) DEFAULT NULL,
  `koha_no_due_status` varchar(30) DEFAULT NULL,
  `koha_due_amount` decimal(10,2) DEFAULT NULL,
  `koha_active_checkouts` int(11) DEFAULT NULL,
  `koha_verified_at` datetime DEFAULT NULL,
  `koha_verification_json` longtext DEFAULT NULL,
  `koha_csv_exported_at` datetime DEFAULT NULL,
  `membership_confirmed_at` datetime DEFAULT NULL,
  `receipt_mailed_at` datetime DEFAULT NULL,
  `submission_mailed_at` datetime DEFAULT NULL,
  `approval_mailed_at` datetime DEFAULT NULL,
  `last_mail_type` varchar(40) DEFAULT NULL,
  `last_mail_error` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `library_membership` WRITE;
/*!40000 ALTER TABLE `library_membership` DISABLE KEYS */;
/*!40000 ALTER TABLE `library_membership` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `manual_pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `manual_pages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `keywords` varchar(255) DEFAULT NULL,
  `url` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `manual_pages` WRITE;
/*!40000 ALTER TABLE `manual_pages` DISABLE KEYS */;
INSERT INTO `manual_pages` VALUES (1,'Plagiarism Check','Information on the plagiarism check service offered by the library using Turnitin and Urkund.','plagiarism, turnitin, urkund, check','plagiarism_check.php'),(2,'Grammarly Premium','Access to Grammarly Premium for students and research scholars to improve writing.','grammarly, premium, writing, grammar','grammarly_premium.php'),(3,'QuillBot Premium','Details on using QuillBot Premium for paraphrasing and summarizing research papers.','quillbot, premium, paraphrasing','quillbot_premium.php'),(4,'Citation Databases','Links to citation databases like Scopus, Web of Science, and Google Scholar.','scopus, web of science, citations','citation_databases.php'),(5,'ONOS','Online Theses and Synopsis submission portal for MGU.','onos, thesis, synopsis','onos.php'),(6,'Subscribed Databases','List of all subscribed e-databases available through the library.','databases, journals, subscribed','subscribed-databases.php'),(7,'Subscribed E-Books','Find all e-book collections subscribed to by the MGU Library.','e-books, books, subscribed','subscribed-e-books.php');
/*!40000 ALTER TABLE `manual_pages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `news`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `news` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `image` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `news` WRITE;
/*!40000 ALTER TABLE `news` DISABLE KEYS */;
INSERT INTO `news` VALUES (1,'Research Support Services Available Through MGU Library','MGU Library offers coordinated research support services including plagiarism guidance, citation support, access to writing tools, and help in locating scholarly resources for students, scholars, and faculty members.','img/blog/68e27f4aa90b1_research.jpeg','2026-03-19 04:30:00'),(2,'Online Library Membership Application Now Available','Applicants can now access membership details, download the official membership form, and submit online applications for permanent and temporary library membership through the website.','img/lib3.png','2026-03-12 04:30:00'),(3,'Digital Access to OPAC, Theses, Databases, and Open Resources','The library website brings together key discovery services such as OPAC, MGU Theses, DELNET, subscribed databases, and open resources to support academic search and research workflows.','img/gallery1.jpg','2026-03-05 04:30:00');
/*!40000 ALTER TABLE `news` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `menu_location` varchar(50) DEFAULT NULL,
  `menu_order` int(11) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `pages` WRITE;
/*!40000 ALTER TABLE `pages` DISABLE KEYS */;
INSERT INTO `pages` VALUES (1,'about','About the MGU Library','<p>The Mahatma Gandhi University Library is situated on the University\'s main campus at Priyadarsini Hills, Athirampuzha, and serves as the central academic information hub of the University. Since its establishment in 1989, the Library has steadily developed its collections, services, and digital systems to support teaching, learning, and advanced research across disciplines.</p><p>The Library and Information System of Mahatma Gandhi University includes the University Central Library together with the libraries of the Schools and Departments of the University. The Central Library plays a leading role in building access to books, theses, journals, databases, and scholarly tools required by students, faculty members, researchers, and staff.</p><p>MGU Library has consistently adopted modern library practices, including automation, digital discovery tools, and networked resource sharing. The Library is associated with national knowledge networks and supports access to subscribed electronic resources, open repositories, academic databases, and institutional research outputs through its digital services ecosystem.</p><p>The Library also provides focused research support services such as plagiarism guidance, citation support, access to scholarly writing tools, and orientation on digital resources. Alongside its print and electronic collections, the Library aims to offer a welcoming academic environment for reading, reference consultation, collaborative learning, and independent research.</p><p>With its expanding collections, trained staff, and user-oriented services, Mahatma Gandhi University Library continues to strengthen its role as a dependable knowledge centre for the University community.</p>'),(2,'vision-mission','Vision & Mission','<div class=\"row\"><div class=\"col-lg-6 mb-4\"><h2>Our Vision</h2><p>To develop the Mahatma Gandhi University Library as a vibrant centre of knowledge, research support, digital access, and scholarly engagement for the academic community.</p></div><div class=\"col-lg-6 mb-4\"><h2>Our Mission</h2><p>To provide high-quality information resources, responsive library services, and inclusive learning spaces that support the teaching, research, and extension activities of the University.</p></div></div><div class=\"row mt-3\"><div class=\"col-lg-12\"><h3>Core Commitments</h3><ul><li>To strengthen access to print, digital, and open-access scholarly resources.</li><li>To support research integrity, academic writing, and information literacy.</li><li>To maintain efficient, user-friendly, and technology-enabled library services.</li><li>To preserve and promote the scholarly output of Mahatma Gandhi University.</li></ul></div></div>'),(3,'library-rules','Library Rules','<h2>General Rules</h2><p>The following rules are intended to maintain a safe, quiet, and academically productive environment for all users of the Mahatma Gandhi University Library.</p><ul><li>Silence and proper decorum shall be maintained in all reading and reference areas.</li><li>Users shall carry their institutional identification or valid membership details while using the Library.</li><li>Books, journals, furniture, equipment, and digital access facilities shall be handled with care.</li><li>Mobile phones shall be kept on silent mode inside the Library premises.</li><li>Food, beverages, and any activity that may disturb other users are not permitted inside the Library.</li><li>Borrowed items that are lost or damaged shall be replaced or settled in accordance with Library rules.</li><li>The instructions of the University Librarian and Library staff shall be followed for the proper use of facilities and services.</li></ul><h3>Membership and Use</h3><ul><li>Library membership and borrowing privileges are governed by the regulations applicable to each approved user category.</li><li>Access to selected services, databases, and digital tools may be subject to eligibility, institutional approval, or payment of prescribed charges.</li><li>The Library reserves the right to suspend or restrict access in cases of misuse of resources or violation of Library rules.</li></ul>'),(4,'membership','Library Membership','<h3>General Library Membership</h3><p>Membership of the library is primarily open to...</p><h3>Graduate Membership</h3><p>This membership is open to graduates...</p>'),(5,'plagiarism','Research Integrity: Plagiarism Checking Services',''),(6,'grammarly','Grammarly Premium',''),(7,'quillbot','QuillBot Premium Access',''),(8,'research-support','Research Support','{\"banner_title\":\"Research Support\",\"intro_kicker\":\"MGU Library Support Desk\",\"intro_heading\":\"Detailed academic support for research, writing, originality, and citation work\",\"intro_text\":\"The library supports students, scholars, and faculty throughout the research lifecycle with focused services for plagiarism awareness, research discovery, citation help, and academic writing tools.\",\"contact_heading\":\"Need help from the library?\",\"contact_text\":\"Use the support pages below or reach the library for assistance with research queries, manuscript preparation, and academic resource guidance.\",\"contact_email\":\"library@mgu.ac.in\",\"contact_phone\":\"+91 0481 273 3244\",\"contact_hours\":\"Monday - Friday: 8:30 AM - 12:00 AM | Saturday: 10:00 AM - 5:00 PM\",\"contact_button_text\":\"Contact the Library\",\"tools_heading\":\"Support services and scholarly tools\",\"tools_text\":\"Every major research support page is available here directly, so users can move quickly without searching through the navigation again.\",\"workflow_heading\":\"Simple support workflow for users\",\"additional_heading\":\"Additional research support areas\",\"additional_text\":\"These sections highlight other kinds of library support and can be expanded later from the admin panel.\"}');
/*!40000 ALTER TABLE `pages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `quick_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quick_links` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL,
  `icon` varchar(50) NOT NULL COMMENT 'FontAwesome icon (e.g., fa-info-circle)',
  `link_url` varchar(255) NOT NULL,
  `display_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `quick_links` WRITE;
/*!40000 ALTER TABLE `quick_links` DISABLE KEYS */;
INSERT INTO `quick_links` VALUES (1,'About Library','fa-info-circle','about.php',1),(2,'Our Services','fa-concierge-bell','services.php',2),(3,'E-Resources','fa-globe','resources.php',3),(4,'Research Support','fa-flask','research-support.php',4),(5,'Events Calendar','fa-calendar-alt','calendar.php',5),(6,'Photo Gallery','fa-images','gallery.php',6),(7,'Downloads','fa-download','downloads.php',7),(8,'Contact Us','fa-envelope','contact.php',8);
/*!40000 ALTER TABLE `quick_links` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `research_support`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `research_support` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `icon` varchar(100) DEFAULT 'biotech',
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `research_support` WRITE;
/*!40000 ALTER TABLE `research_support` DISABLE KEYS */;
/*!40000 ALTER TABLE `research_support` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `resources`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `resources` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `link_url` varchar(255) NOT NULL,
  `link_text` varchar(100) DEFAULT 'Access Resource',
  `category` varchar(100) NOT NULL DEFAULT 'E-Resources',
  `icon` varchar(100) DEFAULT 'book',
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `resources` WRITE;
/*!40000 ALTER TABLE `resources` DISABLE KEYS */;
INSERT INTO `resources` VALUES (2,'Empire Online','Access to Empire Online database.','subscribed-databases.php','View Database Details','Subscribed Databases','book',0,'2025-10-28 07:24:21'),(3,'IEEE DataPort','Access to IEEE DataPort.','subscribed-databases.php','View Database Details','Subscribed Databases','book',0,'2025-10-28 07:24:21'),(4,'Cambridge University Press','E-Books from Cambridge University Press.','subscribed-e-books.php','View E-Books','Subscribed E-Books','book',0,'2025-10-28 07:24:21'),(5,'Springer','E-Books from Springer.','subscribed-e-books.php','View E-Books','Subscribed E-Books','book',0,'2025-10-28 07:24:21'),(6,'Taylor & Francis','E-Books from Taylor & Francis.','subscribed-e-books.php','View E-Books','Subscribed E-Books','book',0,'2025-10-28 07:24:21'),(7,'Cambridge University Press','Journal archives from Cambridge University Press.','online-journal-archives.php','View Journal Archives','Journal Archives','book',0,'2025-10-28 07:24:21'),(8,'Sage Publishers','Journal archives from Sage Publishers.','online-journal-archives.php','View Journal Archives','Journal Archives','book',0,'2025-10-28 07:24:21'),(9,'Academic Journals','Open access Academic Journals.','open-resources.php','View Open Resources','Open Resources','book',0,'2025-10-28 07:24:21'),(10,'Internet Archive','Digital library of Internet sites and other cultural artifacts.','open-resources.php','View Open Resources','Open Resources','book',0,'2025-10-28 07:24:21'),(11,'Mahatma Gandhi University Online Theses Library','Access the MGU Theses collection.','mgu-theses.php','Open Thesis Access','MGU Theses','book',0,'2025-10-28 07:24:21'),(12,'Developing Library network','Access to DELNET resources.','http://delnet.nic.in/','Open DELNET','DELNET','book',0,'2025-10-28 07:24:21');
/*!40000 ALTER TABLE `resources` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `services` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `image` varchar(255) NOT NULL DEFAULT 'img/b1.jpg',
  `icon` varchar(100) NOT NULL COMMENT 'e.g., autorenew, help_outline',
  `link_text` varchar(100) NOT NULL,
  `link_url` varchar(255) NOT NULL,
  `display_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` VALUES (1,'Library Membership and Circulation','Get guidance on membership categories, caution deposit, circulation support, and application procedures for permanent and temporary membership.','img/lib2.jpg','badge','View Membership Details','membership.php',1),(2,'Research Support and Plagiarism Guidance','Receive support for plagiarism workflows, scholarly writing tools, research discovery, citation help, and manuscript preparation.','img/services/68b15eadc767e_research.jpeg','biotech','Open Research Support','research-support.php',2),(3,'E-Resources and Database Access','Reach subscribed databases, e-books, journal archives, open resources, and major digital knowledge gateways through the library website.','img/lib3.png','menu_book','Browse Resources','resources.php',3),(4,'OPAC and Thesis Discovery','Search the library catalogue, browse thesis repositories, and connect with digital research collections supported by the University Library.','img/o1.jpg','travel_explore','Open Discovery Tools','resources.php',4),(5,'Reading and Reference Support','Use the library\'s reading areas, reference collections, and staff assistance for focused academic work and on-site consultation.','img/lib.jpg','local_library','Visit the Library','about.php',5);
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `systems`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `systems` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `image` varchar(255) NOT NULL,
  `link_url` varchar(255) NOT NULL,
  `display_order` int(11) NOT NULL DEFAULT 0,
  `show_on_homepage` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `systems` WRITE;
/*!40000 ALTER TABLE `systems` DISABLE KEYS */;
INSERT INTO `systems` VALUES (1,'OPAC','Explore a world of knowledge with OPAC — search books by author, title, or subject and access regional language collections anytime!','img/o1.jpg','http://mgucat.mgu.ac.in',1,1),(2,'MGU Theses Archive','Access a rich repository of MGU research — browse and download theses and dissertations from scholars across disciplines.','img/oo2.jpg','https://www.mgutheses.in/',2,1),(3,'MGU e-Theses @ INFLIBNET','Discover a national digital reservoir of MGU theses through Shodhganga – a gateway to research excellence and scholarly contributions.','img/o4.jpg','https://library.mgu.ac.in/393-2/',3,1),(4,'MGU Official Portal','Visit the official Mahatma Gandhi University website for updates on academics, admissions, research, and campus life.','img/o6.jpg','https://www.mgu.ac.in/',4,1),(10,'DELNET','Use DELNET to explore union catalogues, networked library resources, and inter-library support services connected with academic libraries across India.','img/o2.jpg','http://delnet.nic.in/',5,1);
/*!40000 ALTER TABLE `systems` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `team`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `team` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `image` varchar(255) NOT NULL,
  `display_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `team` WRITE;
/*!40000 ALTER TABLE `team` DISABLE KEYS */;
INSERT INTO `team` VALUES (1,'Dr. K. T. Varkey','University Librarian','img/librarian.webp',1),(5,'Smt. Been K. G.','Assistant Librarian','img/team/68b15ce053ccd_user1.jpg',2),(6,'Sri G. Sreekumar','Assistant Librarian','img/team/68b15d223dfaf_user1.jpg',3),(7,'Smt. Mini P. V.','Library Assistant','img/team/68b15d5493ea4_user1.jpg',4);
/*!40000 ALTER TABLE `team` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `new_arrivals`;
CREATE TABLE `new_arrivals` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL DEFAULT '',
  `publisher` varchar(255) NOT NULL DEFAULT '',
  `isbn` varchar(50) NOT NULL DEFAULT '',
  `description` text DEFAULT NULL,
  `image_path` varchar(255) NOT NULL DEFAULT '',
  `catalogue_url` varchar(500) NOT NULL DEFAULT '',
  `arrival_date` date DEFAULT NULL,
  `display_order` int NOT NULL DEFAULT 0,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_new_arrivals_display` (`is_visible`,`display_order`,`arrival_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO `new_arrivals` (`title`, `author`, `publisher`, `description`, `image_path`, `catalogue_url`, `display_order`) VALUES
('പുസ്തകങ്ങളെ പ്രണയിക്കുന്നവർക്കും കഥികാനവർക്കും', 'ജെ. പ്രകാശ്', '', 'A Malayalam literary work for readers who love books and stories.', 'img/new-arrivals/67409.jpeg', 'https://mgucat.mgu.ac.in/', 1),
('ഇന്ത്യൻ റെയിൻബോ: ഒരു പട്ടാളക്കാരിയുടെ ഓർമ്മക്കുറിപ്പുകൾ', 'ലഫ്റ്റനന്റ് കേണൽ ഡോ. സോണിയ ചെറിയാൻ', 'Mathrubhumi Books', 'A retired Indian Army officer recalls her experiences of service, travel and life in the forces.', 'img/new-arrivals/67412.jpg', 'https://mgucat.mgu.ac.in/', 2),
('General Studies 2026: Paper 2', '', 'McGraw Hill', 'CSAT preparation for Civil Services and State Services examinations, covering comprehension, reasoning, data interpretation and more.', 'img/new-arrivals/67508.jpg', 'https://mgucat.mgu.ac.in/', 3),
('Gods, Guns and Missionaries: The Making of the Modern Hindu Identity', 'Manu S. Pillai', '', 'An exploration of the forces that shaped modern Hindu identity.', 'img/new-arrivals/67510.jpg', 'https://mgucat.mgu.ac.in/', 4),
('The Golden Road: How Ancient India Transformed the World', 'William Dalrymple', 'Bloomsbury', 'A history of ancient India’s influence on the wider world through ideas, trade and culture.', 'img/new-arrivals/67542.jpeg', 'https://mgucat.mgu.ac.in/', 5),
('Trust', 'Hernan Diaz', '', 'A Booker Prize-winning novel that examines wealth, power, truth and competing versions of a story.', 'img/new-arrivals/67549.jpeg', 'https://mgucat.mgu.ac.in/', 6),
('Artificial Intelligence in Forensic Science', 'Kavita Saini; Swaroop S. S.; Mahipal Singh Sanchika; Naveen Kumar (eds.)', 'CRC Press', 'An introduction to emerging artificial-intelligence applications in crime and criminal investigation systems.', 'img/new-arrivals/67553.jpg', 'https://mgucat.mgu.ac.in/', 7),
('Game-Based Approaches in Physical Education: International Applications', 'Cláudio Farias; Shane Pill; Linda Griffin (eds.)', 'Routledge', 'International perspectives on using games as a teaching and learning approach in physical education.', 'img/new-arrivals/67613.jpg', 'https://mgucat.mgu.ac.in/', 8),
('അനന്തപുരിയും ഏടുപുറങ്ങളും', 'ഡോ. എം. കെ. ജോർജുകുട്ടി', '', 'A Malayalam study of places, heritage and cultural memory.', 'img/new-arrivals/67620.jpg', 'https://mgucat.mgu.ac.in/', 9),
('Developing an Outstanding Curriculum', 'Jayne Bartlett; Emma Housden', 'David Fulton Books', 'Practical guidance for designing a coherent, engaging and effective curriculum.', 'img/new-arrivals/67701.jpeg', 'https://mgucat.mgu.ac.in/', 10),
('Case Study Research in the Digital Age', 'John R. Gallagher', 'Routledge', 'A guide to carrying out case-study research in digitally connected contexts.', 'img/new-arrivals/67703.jpg', 'https://mgucat.mgu.ac.in/', 11),
('Ecosocial Work in Community Practice: Embracing Ecosocial Worldviews and Promoting Sustainability', 'Komalsingh Rambaree; Meredith C. E. Powers; Richard J. Smith (eds.)', 'Routledge', 'Community-practice perspectives that connect social work, ecological thinking and sustainability.', 'img/new-arrivals/67709.jpg', 'https://mgucat.mgu.ac.in/', 12),
('Essentials of Geomorphology', 'Randall Schaeztl; Richard Marston', '', 'An introduction to landforms and the physical processes that shape Earth’s surface.', 'img/new-arrivals/67734.jpeg', 'https://mgucat.mgu.ac.in/', 13),
('Emotional AI and Human-AI Interactions in Social Networking', 'Muskan Garg; Deepika Koundal (eds.)', 'Academic Press', 'An examination of emotional artificial intelligence and human-AI interaction in social-networking environments.', 'img/new-arrivals/67746.jpeg', 'https://mgucat.mgu.ac.in/', 14),
('Carbon-Based Nanomaterials: Synthesis, Agricultural, Biomedical, and Environmental Interventions', 'Archana (Joshi) Bachheti; Rakkan Kumar Bachheti; Azamal Husen (eds.)', 'Springer', 'Research on carbon-based nanomaterials and their agricultural, biomedical and environmental applications.', 'img/new-arrivals/67756.jpeg', 'https://mgucat.mgu.ac.in/', 15),
('Digital Constitutionalism: The Role of Internet Bills of Rights', 'Edoardo Celeste', '', 'An analysis of internet bills of rights and their role in protecting rights in the digital sphere.', 'img/new-arrivals/67782.jpg', 'https://mgucat.mgu.ac.in/', 16),
('Dyslexia in Higher Education: Anxiety and Coping Skills', 'Amanda T. Abbott-Jones', '', 'A guide to understanding dyslexia in higher education, with attention to anxiety and coping skills.', 'img/new-arrivals/67820.jpeg', 'https://mgucat.mgu.ac.in/', 17);
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
