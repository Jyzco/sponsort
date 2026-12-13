-- MariaDB dump 10.19  Distrib 10.4.28-MariaDB, for osx10.10 (x86_64)
--
-- Host: 127.0.0.1    Database: sponsort_db
-- ------------------------------------------------------
-- Server version	10.4.28-MariaDB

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

-- Current Database: `sponsort_db`

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `sponsort_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `sponsort_db`;

-- Table structure for table `company`

DROP TABLE IF EXISTS `company`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `company` (
  `user_id` bigint(20) unsigned NOT NULL,
  `role` varchar(10) NOT NULL DEFAULT 'COMPANY',
  `name` varchar(150) NOT NULL,
  `industry_id` bigint(20) unsigned NOT NULL,
  `description` varchar(2000) NOT NULL,
  `location` varchar(100) NOT NULL,
  `logo_ref` varchar(500) DEFAULT NULL,
  `website` varchar(500) DEFAULT NULL,
  `social_media` varchar(500) DEFAULT NULL,
  `pic_name` varchar(150) DEFAULT NULL,
  `pic_contact` varchar(150) DEFAULT NULL,
  `show_contact` tinyint(1) NOT NULL DEFAULT 0,
  `avatar_color` varchar(20) NOT NULL DEFAULT 'green',
  PRIMARY KEY (`user_id`),
  KEY `ix_company_industry_location` (`industry_id`,`location`),
  KEY `fk_company_user_role` (`user_id`,`role`),
  CONSTRAINT `fk_company_industry` FOREIGN KEY (`industry_id`) REFERENCES `industry` (`industry_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_company_user_role` FOREIGN KEY (`user_id`, `role`) REFERENCES `user_account` (`user_id`, `role`) ON UPDATE CASCADE,
  CONSTRAINT `ck_company_role` CHECK (`role` = 'COMPANY')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `company`

LOCK TABLES `company` WRITE;
/*!40000 ALTER TABLE `company` DISABLE KEYS */;
INSERT INTO `company` VALUES (5,'COMPANY','Verdant Labs',1,'Perusahaan teknologi hijau dan produk gaya hidup berkelanjutan yang aktif mendanai event edukasi, konferensi komunitas, dan program CSR generasi muda.','Jakarta',NULL,'https://verdantlabs.id','@verdantlabs.id','Nadia Kusuma (Brand Partnership)','partnerships@verdant.id',1,'green'),(6,'COMPANY','Aurora Creative Group',3,'Grup merek lifestyle dan media kreatif yang berfokus pada aktivasi seni, pameran, serta festival anak muda di kota besar Indonesia.','Jakarta',NULL,'https://auroracreative.id','@auroracreative.id','Kevin Halim','brand@aurora.id',1,'purple'),(7,'COMPANY','Orbit Digital',2,'Perusahaan platform cloud dan AI developer tools yang mendukung kompetisi teknologi, hackathon kampus, serta pengembangan talenta digital nasional.','Bandung',NULL,'https://orbitdigital.id','@orbitdigital.id','Salsa Azzahra','devrel@orbit.id',1,'blue'),(8,'COMPANY','Soluna Foods',4,'Produsen makanan dan minuman sehat berbahan lokal untuk segmen mahasiswa dan keluarga aktif, saat ini menunggu verifikasi Admin.','Surabaya',NULL,'https://solunafoods.id','@solunafoods.id','Arman Wijaya','marketing@solunafoods.id',0,'orange');
/*!40000 ALTER TABLE `company` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `company_interest`

DROP TABLE IF EXISTS `company_interest`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `company_interest` (
  `company_id` bigint(20) unsigned NOT NULL,
  `interest_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`company_id`,`interest_id`),
  KEY `ix_ci_interest` (`interest_id`,`company_id`),
  CONSTRAINT `fk_ci_company` FOREIGN KEY (`company_id`) REFERENCES `company` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ci_interest` FOREIGN KEY (`interest_id`) REFERENCES `sponsorship_interest` (`interest_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `company_interest`

LOCK TABLES `company_interest` WRITE;
/*!40000 ALTER TABLE `company_interest` DISABLE KEYS */;
INSERT INTO `company_interest` VALUES (5,1),(5,2),(5,3),(5,6),(6,3),(6,5),(6,8),(7,1),(7,2),(7,4),(8,3),(8,5),(8,7);
/*!40000 ALTER TABLE `company_interest` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `company_objective`

DROP TABLE IF EXISTS `company_objective`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `company_objective` (
  `company_id` bigint(20) unsigned NOT NULL,
  `objective_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`company_id`,`objective_id`),
  KEY `ix_co_objective` (`objective_id`,`company_id`),
  CONSTRAINT `fk_co_company` FOREIGN KEY (`company_id`) REFERENCES `company` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_co_objective` FOREIGN KEY (`objective_id`) REFERENCES `sponsorship_objective` (`objective_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `company_objective`

LOCK TABLES `company_objective` WRITE;
/*!40000 ALTER TABLE `company_objective` DISABLE KEYS */;
INSERT INTO `company_objective` VALUES (5,1),(5,2),(5,3),(6,1),(6,4),(7,3),(7,5),(7,6),(8,1),(8,4);
/*!40000 ALTER TABLE `company_objective` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `conversation`

DROP TABLE IF EXISTS `conversation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `conversation` (
  `conversation_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint(20) unsigned NOT NULL,
  `company_id` bigint(20) unsigned NOT NULL,
  `source` enum('INTEREST','PROPOSAL') NOT NULL,
  `proposal_id` bigint(20) unsigned DEFAULT NULL,
  `state` enum('OPEN','CLOSED') NOT NULL DEFAULT 'OPEN',
  `open_interest_key` varchar(64) GENERATED ALWAYS AS (if(`source` = 'INTEREST' and `state` = 'OPEN',concat(`event_id`,':',`company_id`),NULL)) STORED,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `closed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`conversation_id`),
  UNIQUE KEY `uk_conv_proposal` (`proposal_id`),
  UNIQUE KEY `ux_conv_open_interest` (`open_interest_key`),
  KEY `ix_conv_company` (`company_id`,`state`),
  KEY `ix_conv_event` (`event_id`,`state`),
  CONSTRAINT `fk_conv_company` FOREIGN KEY (`company_id`) REFERENCES `company` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_conv_event` FOREIGN KEY (`event_id`) REFERENCES `event` (`event_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_conv_proposal` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`proposal_id`) ON UPDATE CASCADE,
  CONSTRAINT `ck_conv_source` CHECK (`source` = 'PROPOSAL' = (`proposal_id` is not null)),
  CONSTRAINT `ck_conv_closed` CHECK (`state` = 'CLOSED' = (`closed_at` is not null))
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `conversation`

LOCK TABLES `conversation` WRITE;
/*!40000 ALTER TABLE `conversation` DISABLE KEYS */;
INSERT INTO `conversation` VALUES (1,1,5,'INTEREST',NULL,'OPEN','1:5','2026-12-01 10:00:00',NULL),(2,2,5,'PROPOSAL',2,'OPEN',NULL,'2026-11-19 14:20:00',NULL),(3,5,5,'PROPOSAL',3,'OPEN',NULL,'2026-10-26 10:00:00',NULL),(4,4,7,'PROPOSAL',4,'OPEN',NULL,'2026-11-23 09:45:00',NULL),(5,1,6,'PROPOSAL',5,'CLOSED',NULL,'2026-11-11 15:00:00','2026-11-13 10:05:00'),(6,3,5,'PROPOSAL',6,'OPEN',NULL,'2026-11-28 11:00:00',NULL);
/*!40000 ALTER TABLE `conversation` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `eo_event_category`

DROP TABLE IF EXISTS `eo_event_category`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eo_event_category` (
  `eo_id` bigint(20) unsigned NOT NULL,
  `category_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`eo_id`,`category_id`),
  KEY `fk_eec_cat` (`category_id`),
  CONSTRAINT `fk_eec_cat` FOREIGN KEY (`category_id`) REFERENCES `event_category` (`category_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_eec_eo` FOREIGN KEY (`eo_id`) REFERENCES `event_organizer` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `eo_event_category`

LOCK TABLES `eo_event_category` WRITE;
/*!40000 ALTER TABLE `eo_event_category` DISABLE KEYS */;
INSERT INTO `eo_event_category` VALUES (2,1),(2,2),(2,4),(2,5),(3,1),(3,2),(3,3),(4,2),(4,4),(4,6);
/*!40000 ALTER TABLE `eo_event_category` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `eo_target_audience`

DROP TABLE IF EXISTS `eo_target_audience`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `eo_target_audience` (
  `eo_id` bigint(20) unsigned NOT NULL,
  `audience_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`eo_id`,`audience_id`),
  KEY `fk_eta_aud` (`audience_id`),
  CONSTRAINT `fk_eta_aud` FOREIGN KEY (`audience_id`) REFERENCES `target_audience` (`audience_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_eta_eo` FOREIGN KEY (`eo_id`) REFERENCES `event_organizer` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `eo_target_audience`

LOCK TABLES `eo_target_audience` WRITE;
/*!40000 ALTER TABLE `eo_target_audience` DISABLE KEYS */;
INSERT INTO `eo_target_audience` VALUES (2,1),(2,2),(2,3),(3,1),(3,2),(3,6),(4,3),(4,4),(4,6);
/*!40000 ALTER TABLE `eo_target_audience` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `event`

DROP TABLE IF EXISTS `event`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `event` (
  `event_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `eo_id` bigint(20) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `location` varchar(100) NOT NULL,
  `description` varchar(2000) NOT NULL,
  `sponsorship_mode` enum('SINGLE','AGGREGATE') NOT NULL DEFAULT 'AGGREGATE',
  `funding_target` bigint(20) unsigned NOT NULL DEFAULT 0,
  `estimated_attendees` int(10) unsigned NOT NULL DEFAULT 0,
  `sponsorship_type` varchar(255) DEFAULT NULL,
  `benefits` varchar(2000) DEFAULT NULL,
  `requirements` varchar(2000) DEFAULT NULL,
  `event_criteria` varchar(2000) DEFAULT NULL,
  `sdg_goal` varchar(100) NOT NULL DEFAULT 'SDG 8: Decent Work & Economic Growth',
  `event_status` enum('DRAFT','PUBLISHED','CLOSED') NOT NULL DEFAULT 'PUBLISHED',
  `pic_name` varchar(150) DEFAULT NULL,
  `pic_contact` varchar(150) DEFAULT NULL,
  `show_contact` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`event_id`),
  KEY `ix_event_location_start` (`location`,`start_date`),
  KEY `ix_event_eo` (`eo_id`),
  CONSTRAINT `fk_event_eo` FOREIGN KEY (`eo_id`) REFERENCES `event_organizer` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `ck_event_dates` CHECK (`end_date` >= `start_date`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `event`

LOCK TABLES `event` WRITE;
/*!40000 ALTER TABLE `event` DISABLE KEYS */;
INSERT INTO `event` VALUES (1,2,'Nusantara Creative & Green Economy Summit 2027','2027-02-18','2027-02-19','Jakarta','Konferensi dua hari yang mempertemukan 1.200 mahasiswa, kreator muda, dan pemimpin industri hijau untuk membahas ekonomi kreatif, inovasi berkelanjutan, dan peluang karier masa depan.','AGGREGATE',85000000,1200,'Dana Tunai & Co-Branding Booth','Logo utama pada panggung & seluruh materi publikasi, booth aktivasi eksklusif 3x3m, sesi keynote 15 menit, akses database peserta opt-in, serta laporan dampak acara.','Proposal kemitraan atau komitmen minimal paket Silver (IDR 15 Juta), materi visual brand format vektor (SVG/AI) H-14.','Brand selaras dengan isu keberlanjutan, edukasi, teknologi, atau pemberdayaan talenta muda.','SDG 8: Decent Work & Economic Growth','PUBLISHED','Raka Pratama','0812-8800-1122',1,'2026-12-06 21:37:45'),(2,2,'Campus Startup & Career Expo Jakarta 2027','2027-03-14','2027-03-15','Jakarta','Pameran karier, pitching startup mahasiswa, dan workshop kesiapan kerja bersama 40+ perusahaan mitra untuk menjembatani talenta muda ke dunia kerja layak.','AGGREGATE',60000000,900,'Main Sponsor / Booth Rekrutmen / Workshop Partner','Booth rekrutmen strategis, sesi company profile & hiring talk, penayangan video brand di main stage, serta promosi di 15 BEM kampus Jabodetabek.','Menyediakan materi presentasi atau lowongan magang/kerja bagi mahasiswa tingkat akhir.','Terbuka untuk perusahaan teknologi, fintech, FMCG, dan konsultan karier.','SDG 8: Decent Work & Economic Growth','PUBLISHED','Raka Pratama','0812-8800-1122',1,'2026-12-06 21:37:45'),(3,2,'EcoYouth Packaging & Circular Workshop','2027-04-08','2027-04-08','Bandung','Workshop intensif desain kemasan ramah lingkungan dan ekonomi sirkular untuk 250 pelaku UMKM kreatif dan mahasiswa desain produk.','SINGLE',25000000,250,'Exclusive Single Title Sponsor','Hak penamaan eksklusif acara (Presented by Brand), distribusi produk sampel ke seluruh peserta, liputan media komunitas, dan dokumentasi video profesional.','Sponsor tunggal berkomitmen penuh terhadap pendanaan workshop dan materi praktik peserta.','Diutamakan brand dengan komitmen Sustainability / ESG / Material ramah lingkungan.','SDG 12: Responsible Consumption & Production','PUBLISHED','Alya Putri','0812-9900-4455',0,'2026-12-06 21:37:45'),(4,3,'Bandung AI & Civic Hackathon 2027','2027-03-27','2027-03-29','Bandung','Kompetisi hackathon 48 jam bagi 400 developer dan mahasiswa untuk membangun solusi digital bagi layanan publik, edukasi, dan efisiensi energi.','AGGREGATE',95000000,400,'Cloud Credits, Dana Hadiah & Tech Mentoring','Branding pada sertifikat & website hackathon, API/SDK challenge track khusus brand, juri tamu dari tim engineering sponsor, serta talent scouting pemenang.','Menyediakan minimal 1 mentor teknis atau paket hadiah kategori tantangan.','Perusahaan teknologi, cloud, telekomunikasi, atau perbankan digital.','SDG 4: Quality Education','PUBLISHED','Dina Kartika','0813-7700-3344',1,'2026-12-06 21:37:45'),(5,4,'Semarang UMKM Digital & Partnership Festival','2027-04-22','2027-04-24','Semarang','Festival tiga hari yang menghubungkan 80 UMKM lokal Jawa Tengah dengan mentor bisnis, platform digital, dan mitra korporasi untuk memperluas pasar berkelanjutan.','AGGREGATE',50000000,1500,'Dana Tunai & Dukungan Logistik Acara','Tenancy booth produk, logo pada seluruh gapura dan photobooth festival, serta sesi kurasi produk unggulan bersama mitra korporasi.','Mendukung inisiatif pemberdayaan UMKM atau literasi keuangan daerah.','Terbuka untuk sektor perbankan, fintech, FMCG, dan logistik.','SDG 17: Partnerships for the Goals','PUBLISHED','Bima Nugraha','0815-6600-5566',1,'2026-12-06 21:37:45'),(6,2,'Zero-Waste Campus Music & Art Showcase','2027-05-16','2027-05-16','Yogyakarta','Draft showcase musik indie dan pameran instalasi daur ulang yang mengusung konsep zero-waste event management bagi komunitas kreatif Yogyakarta.','AGGREGATE',45000000,700,'Stage Sponsor & Activation Booth','Branding panggung utama, aktivasi produk di area festival, serta kampanye media sosial bersama 10 kreator lokal.','Mendukung prinsip pengelolaan sampah acara bebas plastik sekali pakai.','Lifestyle, F&B sehat, dan brand berkelanjutan.','SDG 12: Responsible Consumption & Production','DRAFT','Raka Pratama','0812-8800-1122',0,'2026-12-06 21:37:45');
/*!40000 ALTER TABLE `event` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `event_category`

DROP TABLE IF EXISTS `event_category`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `event_category` (
  `category_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uk_category_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `event_category`

LOCK TABLES `event_category` WRITE;
/*!40000 ALTER TABLE `event_category` DISABLE KEYS */;
INSERT INTO `event_category` VALUES (1,'Seminar',1),(2,'Workshop',1),(3,'Competition',1),(4,'Community Event',1),(5,'Festival',1),(6,'Exhibition',1),(7,'Sports Event',1),(8,'Concert & Art',1);
/*!40000 ALTER TABLE `event_category` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `event_event_category`

DROP TABLE IF EXISTS `event_event_category`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `event_event_category` (
  `event_id` bigint(20) unsigned NOT NULL,
  `category_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`event_id`,`category_id`),
  KEY `ix_eec_category` (`category_id`,`event_id`),
  CONSTRAINT `fk_evcat_cat` FOREIGN KEY (`category_id`) REFERENCES `event_category` (`category_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_evcat_event` FOREIGN KEY (`event_id`) REFERENCES `event` (`event_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `event_event_category`

LOCK TABLES `event_event_category` WRITE;
/*!40000 ALTER TABLE `event_event_category` DISABLE KEYS */;
INSERT INTO `event_event_category` VALUES (1,1),(1,2),(1,4),(2,1),(2,6),(3,2),(3,4),(4,2),(4,3),(5,4),(5,5),(5,6),(6,5),(6,8);
/*!40000 ALTER TABLE `event_event_category` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `event_organizer`

DROP TABLE IF EXISTS `event_organizer`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `event_organizer` (
  `user_id` bigint(20) unsigned NOT NULL,
  `role` varchar(10) NOT NULL DEFAULT 'EO',
  `name` varchar(150) NOT NULL,
  `organization_type_id` bigint(20) unsigned NOT NULL,
  `description` varchar(2000) NOT NULL,
  `location` varchar(100) NOT NULL,
  `logo_ref` varchar(500) DEFAULT NULL,
  `website` varchar(500) DEFAULT NULL,
  `social_media` varchar(500) DEFAULT NULL,
  `pic_name` varchar(150) DEFAULT NULL,
  `pic_contact` varchar(150) DEFAULT NULL,
  `show_contact` tinyint(1) NOT NULL DEFAULT 0,
  `avatar_color` varchar(20) NOT NULL DEFAULT 'blue',
  PRIMARY KEY (`user_id`),
  KEY `fk_eo_user_role` (`user_id`,`role`),
  KEY `fk_eo_org_type` (`organization_type_id`),
  CONSTRAINT `fk_eo_org_type` FOREIGN KEY (`organization_type_id`) REFERENCES `organization_type` (`organization_type_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_eo_user_role` FOREIGN KEY (`user_id`, `role`) REFERENCES `user_account` (`user_id`, `role`) ON UPDATE CASCADE,
  CONSTRAINT `ck_eo_role` CHECK (`role` = 'EO')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `event_organizer`

LOCK TABLES `event_organizer` WRITE;
/*!40000 ALTER TABLE `event_organizer` DISABLE KEYS */;
INSERT INTO `event_organizer` VALUES (2,'EO','Northstar Collective',1,'Komunitas kreatif lintas kampus dan profesional muda yang menghadirkan konferensi, workshop, dan kolaborasi berdampak di sektor industri kreatif serta ekonomi berkelanjutan.','Jakarta',NULL,'https://northstar.id','@northstar.id','Raka Pratama (Partnership Lead)','0812-8800-1122',1,'blue'),(3,'EO','PixelForge Community',2,'Komunitas pengembang teknologi, desainer produk, dan penyelenggara hackathon serta workshop AI terapan untuk mahasiswa dan talenta digital Indonesia.','Bandung',NULL,'https://pixelforge.id','@pixelforge.id','Dina Kartika','0813-7700-3344',1,'purple'),(4,'EO','Civic Makers Semarang',4,'Penggerak inisiatif sosial, literasi digital UMKM, dan festival komunitas berkelanjutan di Jawa Tengah.','Semarang',NULL,'https://civicmakers.id','@civicmakers.smg','Bima Nugraha','0815-6600-5566',0,'green');
/*!40000 ALTER TABLE `event_organizer` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `event_target_audience`

DROP TABLE IF EXISTS `event_target_audience`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `event_target_audience` (
  `event_id` bigint(20) unsigned NOT NULL,
  `audience_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`event_id`,`audience_id`),
  KEY `ix_eta_audience` (`audience_id`,`event_id`),
  CONSTRAINT `fk_evaud_aud` FOREIGN KEY (`audience_id`) REFERENCES `target_audience` (`audience_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_evaud_event` FOREIGN KEY (`event_id`) REFERENCES `event` (`event_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `event_target_audience`

LOCK TABLES `event_target_audience` WRITE;
/*!40000 ALTER TABLE `event_target_audience` DISABLE KEYS */;
INSERT INTO `event_target_audience` VALUES (1,1),(1,2),(1,3),(2,1),(2,2),(3,1),(3,6),(4,1),(4,2),(4,6),(5,3),(5,4),(5,6),(6,1),(6,4);
/*!40000 ALTER TABLE `event_target_audience` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `industry`

DROP TABLE IF EXISTS `industry`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `industry` (
  `industry_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`industry_id`),
  UNIQUE KEY `uk_industry_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `industry`

LOCK TABLES `industry` WRITE;
/*!40000 ALTER TABLE `industry` DISABLE KEYS */;
INSERT INTO `industry` VALUES (1,'Sustainability & Green Tech',1),(2,'Technology & Software',1),(3,'Lifestyle & Creative',1),(4,'FMCG (Food & Beverage)',1),(5,'Finance & Fintech',1),(6,'Education & EdTech',1),(7,'Healthcare & Wellness',1),(8,'Telecommunications & Media',1);
/*!40000 ALTER TABLE `industry` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `message`

DROP TABLE IF EXISTS `message`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `message` (
  `message_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` bigint(20) unsigned NOT NULL,
  `sender_id` bigint(20) unsigned NOT NULL,
  `body` text NOT NULL,
  `sent_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`message_id`),
  KEY `ix_msg_conv_time` (`conversation_id`,`sent_at`),
  KEY `fk_msg_sender` (`sender_id`),
  CONSTRAINT `fk_msg_conv` FOREIGN KEY (`conversation_id`) REFERENCES `conversation` (`conversation_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `user_account` (`user_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `message`

LOCK TABLES `message` WRITE;
/*!40000 ALTER TABLE `message` DISABLE KEYS */;
INSERT INTO `message` VALUES (1,1,5,'enc:v1:AOy7yivE+kL0W8o5V/11t37ypayIu0aLxNAF1kal7qyvJTqLFPJHXtq7VBc8OrZLAvxX1tF9YtC0w8A9ZMpByK5pdkzNLZzQsKjhr4YGXvTEHyWCg2kD3FFy449xTDRx23W0nMmWoAOo++rW9y16kcz+LCrdHfZU7JnwtXSEYkV4b6t5UAvawkNryCboXnajR4sMhzvfQhIqvvMdVzukZCiyNx//7J22pr9qSaEZPHm/I75Mhn5dQPWKgyHvgOD1uM/+rM5pa4nIXo+5','2026-12-01 10:01:00'),(2,1,2,'enc:v1:9G8fUBmMHhVBBDr9tWL2xc/tJYPS1WjACYICBDZnrabojd/efnwdkVDjjXMk7unn2BfFm44A95HxDqlBzB60DRGhYBvRw4bYdDh7lMzfz07XrxXGhqQ8oZxtn3xdXUehVE/dTN2MXUzcb5ctj62JCjYBqDkULH/PwzWC+O+7ahJ7x7oqTbawvgJUR3TssOPMIpcVSXMNbzV0ApuEEeUE4y0sBs4KJV89hEnf4Ky9JZW0YAwTVhwGV47/ZwIRv3cSshtXIcfDpQ==','2026-12-05 10:20:00'),(3,2,5,'enc:v1:QX04cvtDE+ye/iyuu1oar2j5W7h+JkxhyuSUeahS7WJ8kBPvVwLpF4D80Lag9meg+xUP13E1qRynzjUvgvG73Xx92w4UE8BBUEs185i1ayA3u1arEoXDuwB/mL68Ngf/s8FMYTi7Rp4949xmOnBvQtjKCS1xS+xnImQtL/NoiAuGNrDksgDsgfygofGhxhs5lmeVTnpf3PgvRZuBxMlfHVHBj9qhCAIQVoAcdSG4TWxPA4k=','2026-11-21 11:15:00'),(4,2,2,'enc:v1:NEyalABW+P2lRqHhI4ZGuT/VT7AqHqao3fJCYR2MLImtzUp83TJqgt6aVr/PuqbRTsBS1Vn5/PvDLXHZm13HO07jJnEEw56d9YU1UyZBR84Pow7qVqJ054gQe6jKN9QEU75xtw3Lxp8hYTuNky0BjQlWq+rfss9Dr14ML4XMxr+HV3ECbFxB8NW+jFfVYDcutNI5oYyxPgNLIbXe','2026-11-21 13:05:00'),(5,3,5,'enc:v1:sx7AC9uRJSGmmFsFFhAmVA2x5W8x9rX/FxAajI9sOGONbEg24rCBPdd0EgYmyk7rmd6BrFfLwCkqRPGNnIbRvNeQY9O2HeQcYQK5zEFA60nBoEO/+SGnaIK2Ehi7iXY1msQJ873YuidaLOVkBvmPjQ1uXw4=','2026-10-26 10:30:00'),(6,4,7,'enc:v1:f0bQXdlDvGQMj4QZ6rHpU9lkraTz1Gx8UvUYUbPcbAzOnMZD69atWD7qtcLA+Ayz7yJVQMdd5WStsuTw29JT+JEQo76yRHFkbleKAWX2Kbc/Kgd8OZE8WrOkN13FX7rcentI12+289lHMMpl0ovbm9jwWMLdNBN5P3M/RuN4uT3WzM7sOUsUXqW7Osfp7MYl8biAi0mWgKDPiR4t4ukRC50=','2026-11-25 16:40:00'),(7,5,6,'enc:v1:vcP/lOfFuf3ialheRUuSji2gowuX+jvuB753eWpUW5CGLiRqU5scM5wyJPeIC26NVBFU8AGhKB0FG5JroZN+IXtna3lC18u5OOAO20OFDi34cCmhr2pqZmuWbLLGIaE=','2026-11-13 10:04:00'),(8,6,5,'enc:v1:GD033ZhLv+2Qm7rT4gLDPO/Ygwfyzror//eFGaEXpRDA4TDXBM3ZhH6Tw3r2MYHr86d+pw7yN1v1hNY1vGFamRrHYvLcaU1K/E9LsEmHd1KWbKWSiwGb9fNSNCsIep8Cgit23bD0ddRIeSYt5vNDB+Jfq4U1Ej6N6voEe40XdzkrlLcTGdmK73qc','2026-11-30 15:05:00');
/*!40000 ALTER TABLE `message` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `notification`

DROP TABLE IF EXISTS `notification`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notification` (
  `notification_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `recipient_id` bigint(20) unsigned NOT NULL,
  `type` enum('INTEREST_RECEIVED','PROPOSAL_RECEIVED','PROPOSAL_RESPONDED','PARTNER_APPROVAL_REQUEST') NOT NULL,
  `conversation_id` bigint(20) unsigned DEFAULT NULL,
  `proposal_id` bigint(20) unsigned DEFAULT NULL,
  `message_text` varchar(500) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  KEY `ix_notif_unread` (`recipient_id`,`is_read`,`created_at`),
  KEY `fk_notif_conv` (`conversation_id`),
  KEY `fk_notif_prop` (`proposal_id`),
  CONSTRAINT `fk_notif_conv` FOREIGN KEY (`conversation_id`) REFERENCES `conversation` (`conversation_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notif_prop` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`proposal_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_notif_recipient` FOREIGN KEY (`recipient_id`) REFERENCES `user_account` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `ck_notification_arc` CHECK (`conversation_id` is not null and `proposal_id` is null or `conversation_id` is null and `proposal_id` is not null)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `notification`

LOCK TABLES `notification` WRITE;
/*!40000 ALTER TABLE `notification` DISABLE KEYS */;
INSERT INTO `notification` VALUES (1,2,'INTEREST_RECEIVED',1,NULL,'Verdant Labs menyatakan tertarik pada Nusantara Creative & Green Economy Summit 2027.',0,'2026-12-06 21:37:45'),(2,5,'PROPOSAL_RECEIVED',NULL,1,'Northstar Collective mengirimkan proposal untuk Nusantara Creative & Green Economy Summit 2027.',0,'2026-12-06 21:37:45'),(3,2,'PROPOSAL_RESPONDED',NULL,2,'Verdant Labs menyetujui (ACCEPTED) proposal Campus Startup & Career Expo Jakarta 2027.',1,'2026-12-06 21:37:45'),(4,2,'PARTNER_APPROVAL_REQUEST',NULL,6,'Verdant Labs mengundang Northstar Collective tampil di section Partner Kami (EcoYouth Workshop).',0,'2026-12-06 21:37:45'),(5,2,'PROPOSAL_RESPONDED',NULL,5,'Aurora Creative Group menolak proposal Nusantara Creative & Green Economy Summit 2027.',0,'2026-12-06 21:37:45'),(6,3,'PROPOSAL_RESPONDED',NULL,4,'Orbit Digital menyetujui (ACCEPTED) proposal Bandung AI & Civic Hackathon 2027.',0,'2026-12-06 21:37:45');
/*!40000 ALTER TABLE `notification` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `organization_type`

DROP TABLE IF EXISTS `organization_type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `organization_type` (
  `organization_type_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`organization_type_id`),
  UNIQUE KEY `uk_org_type_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `organization_type`

LOCK TABLES `organization_type` WRITE;
/*!40000 ALTER TABLE `organization_type` DISABLE KEYS */;
INSERT INTO `organization_type` VALUES (1,'Creative Community',1),(2,'Technology Community',1),(3,'Student Organization / BEM',1),(4,'Community Organizer',1),(5,'Campus Event Committee',1),(6,'Sports & Esports Club',1),(7,'Non-Profit / Social Impact NGO',1);
/*!40000 ALTER TABLE `organization_type` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `partner_display_approval`

DROP TABLE IF EXISTS `partner_display_approval`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `partner_display_approval` (
  `proposal_id` bigint(20) unsigned NOT NULL,
  `status` enum('PENDING','APPROVED','DECLINED') NOT NULL DEFAULT 'PENDING',
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `decided_at` datetime DEFAULT NULL,
  PRIMARY KEY (`proposal_id`),
  CONSTRAINT `fk_pda_proposal` FOREIGN KEY (`proposal_id`) REFERENCES `proposal` (`proposal_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `partner_display_approval`

LOCK TABLES `partner_display_approval` WRITE;
/*!40000 ALTER TABLE `partner_display_approval` DISABLE KEYS */;
INSERT INTO `partner_display_approval` VALUES (2,'APPROVED','2026-11-21 11:10:00','2026-11-21 14:00:00'),(4,'APPROVED','2026-11-25 16:30:00','2026-11-26 09:00:00'),(6,'PENDING','2026-11-30 15:00:00',NULL);
/*!40000 ALTER TABLE `partner_display_approval` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `proposal`

DROP TABLE IF EXISTS `proposal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `proposal` (
  `proposal_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` bigint(20) unsigned NOT NULL,
  `company_id` bigint(20) unsigned NOT NULL,
  `requested_amount` bigint(20) unsigned NOT NULL DEFAULT 0,
  `proposal_message` varchar(2000) DEFAULT NULL,
  `status` enum('NEW','IN_REVIEW','ACCEPTED','REJECTED') NOT NULL DEFAULT 'NEW',
  `document_ref` varchar(500) NOT NULL,
  `document_name` varchar(255) NOT NULL,
  `sent_at` datetime NOT NULL DEFAULT current_timestamp(),
  `opened_at` datetime DEFAULT NULL,
  `responded_at` datetime DEFAULT NULL,
  `response_reason_id` bigint(20) unsigned DEFAULT NULL,
  `response_note` varchar(2000) DEFAULT NULL,
  PRIMARY KEY (`proposal_id`),
  KEY `ix_proposal_company_status` (`company_id`,`status`),
  KEY `ix_proposal_event` (`event_id`),
  KEY `ix_proposal_inreview` (`status`,`opened_at`),
  KEY `fk_prop_reason` (`response_reason_id`),
  CONSTRAINT `fk_prop_company` FOREIGN KEY (`company_id`) REFERENCES `company` (`user_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_prop_event` FOREIGN KEY (`event_id`) REFERENCES `event` (`event_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_prop_reason` FOREIGN KEY (`response_reason_id`) REFERENCES `response_reason` (`reason_id`) ON UPDATE CASCADE,
  CONSTRAINT `ck_proposal_lifecycle` CHECK (`status` = 'NEW' and `opened_at` is null and `responded_at` is null or `status` = 'IN_REVIEW' and `opened_at` is not null and `responded_at` is null or `status` in ('ACCEPTED','REJECTED') and `opened_at` is not null and `responded_at` is not null),
  CONSTRAINT `ck_proposal_reject_reason` CHECK (`status` <> 'REJECTED' or `response_reason_id` is not null)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `proposal`

LOCK TABLES `proposal` WRITE;
/*!40000 ALTER TABLE `proposal` DISABLE KEYS */;
INSERT INTO `proposal` VALUES (1,1,5,30000000,'Halo tim Verdant Labs, kami mengajukan kolaborasi paket Gold untuk Nusantara Creative & Green Economy Summit 2027 yang sangat selaras dengan fokus sustainability Anda.','NEW','proposal-nusantara-summit-verdant.pdf','Proposal_Nusantara_Green_Summit_2027.pdf','2026-12-05 10:15:00',NULL,NULL,NULL,NULL),(2,2,5,25000000,'Kami mengundang Verdant Labs sebagai Sponsor Utama Booth Rekrutmen pada Campus Startup & Career Expo Jakarta 2027.','ACCEPTED','proposal-career-expo-verdant.pdf','Proposal_Campus_Career_Expo_2027.pdf','2026-11-18 09:00:00','2026-11-19 14:20:00','2026-11-21 11:10:00',1,'Sangat relevan dengan program perekrutan talenta hijau & CSR kampus Verdant Labs.'),(3,5,5,18000000,'Penawaran kemitraan festival UMKM ramah lingkungan di Semarang dengan eksposur 1.500 pengunjung.','IN_REVIEW','proposal-semarang-umkm-verdant.pdf','Proposal_Semarang_UMKM_Festival.pdf','2026-10-25 08:30:00','2026-10-26 10:00:00',NULL,NULL,NULL),(4,4,7,40000000,'Mengajak Orbit Digital menjadi Track Partner dan penyedia kredit cloud untuk 400 peserta Bandung AI & Civic Hackathon 2027.','ACCEPTED','proposal-bandung-hackathon-orbit.pdf','Proposal_Bandung_AI_Hackathon_2027.pdf','2026-11-22 13:00:00','2026-11-23 09:45:00','2026-11-25 16:30:00',2,'Target audiens developer & mahasiswa sesuai dengan program Orbit Developer Relations.'),(5,1,6,35000000,'Penawaran co-branding stage lifestyle & sustainability untuk Aurora Creative Group.','REJECTED','proposal-nusantara-aurora.pdf','Proposal_Nusantara_Aurora.pdf','2026-11-10 11:00:00','2026-11-11 15:00:00','2026-11-13 10:05:00',9,'Jadwal Q1 berbenturan dengan agenda aktivasi festival tahunan Aurora Creative Group.'),(6,3,5,25000000,'Penawaran Title Sponsor tunggal untuk EcoYouth Packaging & Circular Workshop di Bandung.','ACCEPTED','proposal-ecoyouth-verdant.pdf','Proposal_EcoYouth_Circular_Workshop.pdf','2026-11-28 09:00:00','2026-11-28 11:00:00','2026-11-30 15:00:00',4,'Selaras dengan visi ekonomi sirkular Verdant Labs.');
/*!40000 ALTER TABLE `proposal` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `response_reason`

DROP TABLE IF EXISTS `response_reason`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `response_reason` (
  `reason_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reason_type` enum('ACCEPT','REJECT') NOT NULL,
  `label` varchar(255) NOT NULL,
  `requires_note` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`reason_id`),
  UNIQUE KEY `uk_reason_type_label` (`reason_type`,`label`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `response_reason`

LOCK TABLES `response_reason` WRITE;
/*!40000 ALTER TABLE `response_reason` DISABLE KEYS */;
INSERT INTO `response_reason` VALUES (1,'ACCEPT','Relevant to CSR/social impact program',0,1),(2,'ACCEPT','Target audience matches market',0,1),(3,'ACCEPT','Sponsorship benefits suitable',0,1),(4,'ACCEPT','Aligns with company goals',0,1),(5,'ACCEPT','Other',0,1),(6,'REJECT','Funding too high',0,1),(7,'REJECT','Sponsorship benefits not suitable',0,1),(8,'REJECT','Event not relevant',0,1),(9,'REJECT','Timing not suitable',0,1),(10,'REJECT','Other',1,1);
/*!40000 ALTER TABLE `response_reason` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `saved_company`

DROP TABLE IF EXISTS `saved_company`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `saved_company` (
  `eo_id` bigint(20) unsigned NOT NULL,
  `company_id` bigint(20) unsigned NOT NULL,
  `saved_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`eo_id`,`company_id`),
  KEY `fk_sc_company` (`company_id`),
  CONSTRAINT `fk_sc_company` FOREIGN KEY (`company_id`) REFERENCES `company` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_sc_eo` FOREIGN KEY (`eo_id`) REFERENCES `event_organizer` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `saved_company`

LOCK TABLES `saved_company` WRITE;
/*!40000 ALTER TABLE `saved_company` DISABLE KEYS */;
INSERT INTO `saved_company` VALUES (2,5,'2026-11-15 10:00:00'),(2,7,'2026-11-20 11:00:00'),(3,7,'2026-11-21 08:00:00');
/*!40000 ALTER TABLE `saved_company` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `saved_event`

DROP TABLE IF EXISTS `saved_event`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `saved_event` (
  `company_id` bigint(20) unsigned NOT NULL,
  `event_id` bigint(20) unsigned NOT NULL,
  `saved_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`company_id`,`event_id`),
  KEY `fk_se_event` (`event_id`),
  CONSTRAINT `fk_se_company` FOREIGN KEY (`company_id`) REFERENCES `company` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_se_event` FOREIGN KEY (`event_id`) REFERENCES `event` (`event_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `saved_event`

LOCK TABLES `saved_event` WRITE;
/*!40000 ALTER TABLE `saved_event` DISABLE KEYS */;
INSERT INTO `saved_event` VALUES (5,1,'2026-12-01 09:50:00'),(5,4,'2026-12-02 14:00:00'),(7,2,'2026-12-03 11:00:00');
/*!40000 ALTER TABLE `saved_event` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `sponsorship_interest`

DROP TABLE IF EXISTS `sponsorship_interest`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sponsorship_interest` (
  `interest_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`interest_id`),
  UNIQUE KEY `uk_interest_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `sponsorship_interest`

LOCK TABLES `sponsorship_interest` WRITE;
/*!40000 ALTER TABLE `sponsorship_interest` DISABLE KEYS */;
INSERT INTO `sponsorship_interest` VALUES (1,'Seminar & Conference',1),(2,'Workshop & Bootcamp',1),(3,'Community Event',1),(4,'Competition & Hackathon',1),(5,'Festival & Exhibition',1),(6,'Sustainability & CSR Summit',1),(7,'Sports & Wellness',1),(8,'Campus Activation',1);
/*!40000 ALTER TABLE `sponsorship_interest` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `sponsorship_objective`

DROP TABLE IF EXISTS `sponsorship_objective`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sponsorship_objective` (
  `objective_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`objective_id`),
  UNIQUE KEY `uk_objective_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `sponsorship_objective`

LOCK TABLES `sponsorship_objective` WRITE;
/*!40000 ALTER TABLE `sponsorship_objective` DISABLE KEYS */;
INSERT INTO `sponsorship_objective` VALUES (1,'Brand Awareness',1),(2,'CSR / TJSL Impact',1),(3,'Community Engagement',1),(4,'Product Sampling & Activation',1),(5,'Lead Generation',1),(6,'Talent Acquisition & Employer Branding',1);
/*!40000 ALTER TABLE `sponsorship_objective` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `target_audience`

DROP TABLE IF EXISTS `target_audience`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `target_audience` (
  `audience_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`audience_id`),
  UNIQUE KEY `uk_audience_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `target_audience`

LOCK TABLES `target_audience` WRITE;
/*!40000 ALTER TABLE `target_audience` DISABLE KEYS */;
INSERT INTO `target_audience` VALUES (1,'Mahasiswa',1),(2,'Profesional Muda',1),(3,'Komunitas',1),(4,'Masyarakat Umum',1),(5,'Pelajar SMA/SMK',1),(6,'UMKM & Startup Founder',1);
/*!40000 ALTER TABLE `target_audience` ENABLE KEYS */;
UNLOCK TABLES;

-- Table structure for table `user_account`

DROP TABLE IF EXISTS `user_account`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_account` (
  `user_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(254) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` varchar(10) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `verification_status` enum('PENDING','VERIFIED','REJECTED') NOT NULL DEFAULT 'PENDING',
  `verified_by_admin_id` bigint(20) unsigned DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `rejection_reason` varchar(500) DEFAULT NULL,
  `display_name` varchar(150) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `ux_user_email` (`email`),
  UNIQUE KEY `uk_user_id_role` (`user_id`,`role`),
  KEY `fk_user_verified_by` (`verified_by_admin_id`),
  CONSTRAINT `fk_user_verified_by` FOREIGN KEY (`verified_by_admin_id`) REFERENCES `user_account` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `ck_user_role` CHECK (`role` in ('COMPANY','EO','ADMIN')),
  CONSTRAINT `ck_user_email_at` CHECK (`email` like '%@%')
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Dumping data for table `user_account`

LOCK TABLES `user_account` WRITE;
/*!40000 ALTER TABLE `user_account` DISABLE KEYS */;
INSERT INTO `user_account` VALUES (1,'admin@sponsort.id','$2y$12$N0NF7oZ1E3sAS17cEoRJ..zd5u64tzbRd0yZw4dsN.Y4srkNCWGXe','ADMIN',1,'VERIFIED',NULL,'2026-10-01 08:00:00',NULL,'Tim Verifikasi SponSort','2026-12-06 21:37:45'),(2,'eo@northstar.id','$2y$12$N0NF7oZ1E3sAS17cEoRJ..zd5u64tzbRd0yZw4dsN.Y4srkNCWGXe','EO',1,'VERIFIED',1,'2026-10-02 09:00:00',NULL,NULL,'2026-12-06 21:37:45'),(3,'eo@pixelforge.id','$2y$12$N0NF7oZ1E3sAS17cEoRJ..zd5u64tzbRd0yZw4dsN.Y4srkNCWGXe','EO',1,'VERIFIED',1,'2026-10-03 10:00:00',NULL,NULL,'2026-12-06 21:37:45'),(4,'eo@civicmakers.id','$2y$12$N0NF7oZ1E3sAS17cEoRJ..zd5u64tzbRd0yZw4dsN.Y4srkNCWGXe','EO',1,'VERIFIED',1,'2026-10-04 11:00:00',NULL,NULL,'2026-12-06 21:37:45'),(5,'company@verdant.id','$2y$12$N0NF7oZ1E3sAS17cEoRJ..zd5u64tzbRd0yZw4dsN.Y4srkNCWGXe','COMPANY',1,'VERIFIED',1,'2026-10-02 09:30:00',NULL,NULL,'2026-12-06 21:37:45'),(6,'company@aurora.id','$2y$12$N0NF7oZ1E3sAS17cEoRJ..zd5u64tzbRd0yZw4dsN.Y4srkNCWGXe','COMPANY',1,'VERIFIED',1,'2026-10-03 10:30:00',NULL,NULL,'2026-12-06 21:37:45'),(7,'company@orbit.id','$2y$12$N0NF7oZ1E3sAS17cEoRJ..zd5u64tzbRd0yZw4dsN.Y4srkNCWGXe','COMPANY',1,'VERIFIED',1,'2026-10-04 11:30:00',NULL,NULL,'2026-12-06 21:37:45'),(8,'company@solunafoods.id','$2y$12$N0NF7oZ1E3sAS17cEoRJ..zd5u64tzbRd0yZw4dsN.Y4srkNCWGXe','COMPANY',1,'PENDING',NULL,NULL,NULL,NULL,'2026-12-06 21:37:45');
/*!40000 ALTER TABLE `user_account` ENABLE KEYS */;
UNLOCK TABLES;

-- Temporary table structure for view `v_company_discovery`

DROP TABLE IF EXISTS `v_company_discovery`;
/*!50001 DROP VIEW IF EXISTS `v_company_discovery`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_company_discovery` AS SELECT
 1 AS `company_id`,
  1 AS `name`,
  1 AS `industry_id`,
  1 AS `industry`,
  1 AS `description`,
  1 AS `location`,
  1 AS `logo_ref`,
  1 AS `website`,
  1 AS `social_media`,
  1 AS `pic_name`,
  1 AS `pic_contact`,
  1 AS `show_contact`,
  1 AS `avatar_color`,
  1 AS `verification_status` */;
SET character_set_client = @saved_cs_client;

-- Temporary table structure for view `v_company_partner_kami`

DROP TABLE IF EXISTS `v_company_partner_kami`;
/*!50001 DROP VIEW IF EXISTS `v_company_partner_kami`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_company_partner_kami` AS SELECT
 1 AS `company_id`,
  1 AS `eo_id`,
  1 AS `eo_name`,
  1 AS `logo_ref`,
  1 AS `avatar_color`,
  1 AS `eo_location`,
  1 AS `event_id`,
  1 AS `event_name`,
  1 AS `decided_at` */;
SET character_set_client = @saved_cs_client;

-- Temporary table structure for view `v_eo_public_profile`

DROP TABLE IF EXISTS `v_eo_public_profile`;
/*!50001 DROP VIEW IF EXISTS `v_eo_public_profile`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_eo_public_profile` AS SELECT
 1 AS `eo_id`,
  1 AS `name`,
  1 AS `organization_type_id`,
  1 AS `organization_type`,
  1 AS `description`,
  1 AS `location`,
  1 AS `logo_ref`,
  1 AS `website`,
  1 AS `social_media`,
  1 AS `pic_name`,
  1 AS `pic_contact`,
  1 AS `show_contact`,
  1 AS `avatar_color`,
  1 AS `verification_status` */;
SET character_set_client = @saved_cs_client;

-- Temporary table structure for view `v_event_discovery`

DROP TABLE IF EXISTS `v_event_discovery`;
/*!50001 DROP VIEW IF EXISTS `v_event_discovery`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_event_discovery` AS SELECT
 1 AS `event_id`,
  1 AS `eo_id`,
  1 AS `name`,
  1 AS `start_date`,
  1 AS `end_date`,
  1 AS `location`,
  1 AS `description`,
  1 AS `sponsorship_mode`,
  1 AS `funding_target`,
  1 AS `estimated_attendees`,
  1 AS `sponsorship_type`,
  1 AS `benefits`,
  1 AS `requirements`,
  1 AS `event_criteria`,
  1 AS `sdg_goal`,
  1 AS `event_status`,
  1 AS `pic_name`,
  1 AS `pic_contact`,
  1 AS `show_contact`,
  1 AS `created_at`,
  1 AS `eo_name`,
  1 AS `organization_type`,
  1 AS `eo_location`,
  1 AS `eo_avatar_color`,
  1 AS `eo_logo_ref`,
  1 AS `eo_verification_status` */;
SET character_set_client = @saved_cs_client;

-- Temporary table structure for view `v_proposal_summary`

DROP TABLE IF EXISTS `v_proposal_summary`;
/*!50001 DROP VIEW IF EXISTS `v_proposal_summary`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_proposal_summary` AS SELECT
 1 AS `company_id`,
  1 AS `eo_id`,
  1 AS `status`,
  1 AS `total_count` */;
SET character_set_client = @saved_cs_client;

-- Temporary table structure for view `v_reminder_candidates`

DROP TABLE IF EXISTS `v_reminder_candidates`;
/*!50001 DROP VIEW IF EXISTS `v_reminder_candidates`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_reminder_candidates` AS SELECT
 1 AS `proposal_id`,
  1 AS `event_id`,
  1 AS `company_id`,
  1 AS `eo_id`,
  1 AS `event_name`,
  1 AS `company_name`,
  1 AS `eo_name`,
  1 AS `opened_at`,
  1 AS `days_in_review` */;
SET character_set_client = @saved_cs_client;

-- Dumping events for database 'sponsort_db'

-- Dumping routines for database 'sponsort_db'

-- Current Database: `sponsort_db`

USE `sponsort_db`;

-- Final view structure for view `v_company_discovery`

/*!50001 DROP VIEW IF EXISTS `v_company_discovery`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_company_discovery` AS select `c`.`user_id` AS `company_id`,`c`.`name` AS `name`,`i`.`industry_id` AS `industry_id`,`i`.`name` AS `industry`,`c`.`description` AS `description`,`c`.`location` AS `location`,`c`.`logo_ref` AS `logo_ref`,`c`.`website` AS `website`,`c`.`social_media` AS `social_media`,case when `c`.`show_contact` = 1 then `c`.`pic_name` else NULL end AS `pic_name`,case when `c`.`show_contact` = 1 then `c`.`pic_contact` else NULL end AS `pic_contact`,`c`.`show_contact` AS `show_contact`,`c`.`avatar_color` AS `avatar_color`,`u`.`verification_status` AS `verification_status` from ((`company` `c` join `industry` `i` on(`i`.`industry_id` = `c`.`industry_id`)) join `user_account` `u` on(`u`.`user_id` = `c`.`user_id` and `u`.`is_active` = 1)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

-- Final view structure for view `v_company_partner_kami`

/*!50001 DROP VIEW IF EXISTS `v_company_partner_kami`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_company_partner_kami` AS select distinct `p`.`company_id` AS `company_id`,`eo`.`user_id` AS `eo_id`,`eo`.`name` AS `eo_name`,`eo`.`logo_ref` AS `logo_ref`,`eo`.`avatar_color` AS `avatar_color`,`eo`.`location` AS `eo_location`,`e`.`event_id` AS `event_id`,`e`.`name` AS `event_name`,`a`.`decided_at` AS `decided_at` from (((`partner_display_approval` `a` join `proposal` `p` on(`p`.`proposal_id` = `a`.`proposal_id` and `p`.`status` = 'ACCEPTED')) join `event` `e` on(`e`.`event_id` = `p`.`event_id`)) join `event_organizer` `eo` on(`eo`.`user_id` = `e`.`eo_id`)) where `a`.`status` = 'APPROVED' */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

-- Final view structure for view `v_eo_public_profile`

/*!50001 DROP VIEW IF EXISTS `v_eo_public_profile`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_eo_public_profile` AS select `eo`.`user_id` AS `eo_id`,`eo`.`name` AS `name`,`ot`.`organization_type_id` AS `organization_type_id`,`ot`.`name` AS `organization_type`,`eo`.`description` AS `description`,`eo`.`location` AS `location`,`eo`.`logo_ref` AS `logo_ref`,`eo`.`website` AS `website`,`eo`.`social_media` AS `social_media`,case when `eo`.`show_contact` = 1 then `eo`.`pic_name` else NULL end AS `pic_name`,case when `eo`.`show_contact` = 1 then `eo`.`pic_contact` else NULL end AS `pic_contact`,`eo`.`show_contact` AS `show_contact`,`eo`.`avatar_color` AS `avatar_color`,`u`.`verification_status` AS `verification_status` from ((`event_organizer` `eo` join `organization_type` `ot` on(`ot`.`organization_type_id` = `eo`.`organization_type_id`)) join `user_account` `u` on(`u`.`user_id` = `eo`.`user_id` and `u`.`is_active` = 1)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

-- Final view structure for view `v_event_discovery`

/*!50001 DROP VIEW IF EXISTS `v_event_discovery`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_event_discovery` AS select `e`.`event_id` AS `event_id`,`e`.`eo_id` AS `eo_id`,`e`.`name` AS `name`,`e`.`start_date` AS `start_date`,`e`.`end_date` AS `end_date`,`e`.`location` AS `location`,`e`.`description` AS `description`,`e`.`sponsorship_mode` AS `sponsorship_mode`,`e`.`funding_target` AS `funding_target`,`e`.`estimated_attendees` AS `estimated_attendees`,`e`.`sponsorship_type` AS `sponsorship_type`,`e`.`benefits` AS `benefits`,`e`.`requirements` AS `requirements`,`e`.`event_criteria` AS `event_criteria`,`e`.`sdg_goal` AS `sdg_goal`,`e`.`event_status` AS `event_status`,case when `e`.`show_contact` = 1 then `e`.`pic_name` else NULL end AS `pic_name`,case when `e`.`show_contact` = 1 then `e`.`pic_contact` else NULL end AS `pic_contact`,`e`.`show_contact` AS `show_contact`,`e`.`created_at` AS `created_at`,`eo`.`name` AS `eo_name`,`ot`.`name` AS `organization_type`,`eo`.`location` AS `eo_location`,`eo`.`avatar_color` AS `eo_avatar_color`,`eo`.`logo_ref` AS `eo_logo_ref`,`u`.`verification_status` AS `eo_verification_status` from (((`event` `e` join `event_organizer` `eo` on(`eo`.`user_id` = `e`.`eo_id`)) join `organization_type` `ot` on(`ot`.`organization_type_id` = `eo`.`organization_type_id`)) join `user_account` `u` on(`u`.`user_id` = `eo`.`user_id` and `u`.`is_active` = 1)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

-- Final view structure for view `v_proposal_summary`

/*!50001 DROP VIEW IF EXISTS `v_proposal_summary`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_proposal_summary` AS select `p`.`company_id` AS `company_id`,`e`.`eo_id` AS `eo_id`,`p`.`status` AS `status`,count(0) AS `total_count` from (`proposal` `p` join `event` `e` on(`e`.`event_id` = `p`.`event_id`)) group by `p`.`company_id`,`e`.`eo_id`,`p`.`status` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_reminder_candidates`
--

/*!50001 DROP VIEW IF EXISTS `v_reminder_candidates`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_reminder_candidates` AS select `p`.`proposal_id` AS `proposal_id`,`p`.`event_id` AS `event_id`,`p`.`company_id` AS `company_id`,`e`.`eo_id` AS `eo_id`,`e`.`name` AS `event_name`,`c`.`name` AS `company_name`,`eo`.`name` AS `eo_name`,`p`.`opened_at` AS `opened_at`,timestampdiff(DAY,`p`.`opened_at`,current_timestamp()) AS `days_in_review` from (((`proposal` `p` join `event` `e` on(`e`.`event_id` = `p`.`event_id`)) join `company` `c` on(`c`.`user_id` = `p`.`company_id`)) join `event_organizer` `eo` on(`eo`.`user_id` = `e`.`eo_id`)) where `p`.`status` = 'IN_REVIEW' and `p`.`opened_at` < current_timestamp() - interval 30 day */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-06 21:37:54

-- Foto Event opsional (ditambahkan setelah ekspor ini, sama dengan database/migrations/2026-12-11_event_cover.sql)

ALTER TABLE `event`
  ADD COLUMN IF NOT EXISTS `cover_ref` VARCHAR(255) NULL COMMENT 'Foto Event opsional (assets/uploads/event-covers)' AFTER `description`;

CREATE OR REPLACE VIEW `v_event_discovery` AS
SELECT
  e.event_id,
  e.eo_id,
  e.name,
  e.start_date,
  e.end_date,
  e.location,
  e.description,
  e.cover_ref,
  e.sponsorship_mode,
  e.funding_target,
  e.estimated_attendees,
  e.sponsorship_type,
  e.benefits,
  e.requirements,
  e.event_criteria,
  e.sdg_goal,
  e.event_status,
  CASE WHEN e.show_contact = 1 THEN e.pic_name ELSE NULL END AS pic_name,
  CASE WHEN e.show_contact = 1 THEN e.pic_contact ELSE NULL END AS pic_contact,
  e.show_contact,
  e.created_at,
  eo.name AS eo_name,
  ot.name AS organization_type,
  eo.location AS eo_location,
  eo.avatar_color AS eo_avatar_color,
  eo.logo_ref AS eo_logo_ref,
  u.verification_status AS eo_verification_status
FROM `event` e
JOIN `event_organizer` eo ON eo.user_id = e.eo_id
JOIN `organization_type` ot ON ot.organization_type_id = eo.organization_type_id
JOIN `user_account` u ON u.user_id = eo.user_id AND u.is_active = 1;
