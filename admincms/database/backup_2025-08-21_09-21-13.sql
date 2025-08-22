mysqldump: [Warning] Using a password on the command line interface can be insecure.
-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: localhost    Database: sauti_yetu_foundation
-- ------------------------------------------------------
-- Server version	8.4.3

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
-- Table structure for table `about_page`
--

DROP TABLE IF EXISTS `about_page`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `about_page` (
  `id` int NOT NULL AUTO_INCREMENT,
  `page_title` varchar(255) NOT NULL,
  `header_title` varchar(255) NOT NULL,
  `header_content` text NOT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `about_page`
--

LOCK TABLES `about_page` WRITE;
/*!40000 ALTER TABLE `about_page` DISABLE KEYS */;
INSERT INTO `about_page` VALUES (1,'About Us - Sauti Yetu Foundation','Welcome & Let\'s Build a Better World, Together','<strong>Sauti Yetu Foundation</strong> Is A Non-Governmental Organization (NGO) That Supports People With Special Needs, Especially Children And Women With Disabilities. We Are Committed To Fighting Violence Against Children And Women With Special Needs, Providing Support To Those Affected, And Ensuring They Are Protected And Have Access To Justice. Our Foundation Also Provides Educational Support To Empower People With Disabilities, Children, And Women With Special Needs, Helping Them Access Learning Opportunities And Fostering Inclusion In Education. We Believe That Everyone, Regardless Of Their Disability, Should Have Equal Opportunities To Learn And Grow. <br><br>In Addition, We Offer Health And Wellness Programs To Improve The Physical And Mental Well-Being Of People With Disabilities, Children, And Women With Special Needs. These Programs Help Individuals Lead Healthier, More Independent Lives. We Also Work Through Community Engagement, Raising Awareness About The Needs Of People With Special Needs And Promoting Inclusion In Society. We Advocate For The Rights Of People With Disabilities, Ensuring They Are Treated With Respect And Have Access To The Resources They Need. At Sauti Yetu Foundation, We Are Dedicated To Empowering People With Disabilities And Advocating For Their Rights, Helping Them Live Fulfilling Lives With Dignity And Opportunity.','2025-08-18 13:50:43');
/*!40000 ALTER TABLE `about_page` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `about_section`
--

DROP TABLE IF EXISTS `about_section`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `about_section` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL,
  `content` text NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `button_text` varchar(50) DEFAULT 'Learn More',
  `button_link` varchar(255) DEFAULT 'about-us.php',
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `about_section`
--

LOCK TABLES `about_section` WRITE;
/*!40000 ALTER TABLE `about_section` DISABLE KEYS */;
INSERT INTO `about_section` VALUES (1,'Our Work Promise','Sauti Yetu Foundation is an organization that helps people with special needs. We also fight against violence against children and women with special needs. We work together with communities and other organizations to make a difference. We believe that everyone deserves to be treated with respect and dignity, no matter their abilities.','panashe.jpg','Learn More','about-us.php','2025-08-18 13:50:43');
/*!40000 ALTER TABLE `about_section` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `admin_users`
--

DROP TABLE IF EXISTS `admin_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin_users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `last_login` timestamp NULL DEFAULT NULL,
  `login_count` int DEFAULT '0',
  `password_changed_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `must_change_password` tinyint(1) DEFAULT '0',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_username` (`username`),
  KEY `idx_email` (`email`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin_users`
--

LOCK TABLES `admin_users` WRITE;
/*!40000 ALTER TABLE `admin_users` DISABLE KEYS */;
INSERT INTO `admin_users` VALUES (1,'admin','admin@sautiyetu.org','$2y$10$dYmaSmosQTQ6f20cjDOSq.Ob1gP0b7aNbObeU6GA3.4NbbXxkm04m','Admin','User',NULL,NULL,'active','2025-08-21 06:57:55',19,'2025-08-18 16:46:52',0,NULL,'2025-08-18 16:46:52','2025-08-21 06:57:55'),(2,'kamboyceo','kamboyceo@gmail.com','$2y$10$Ryg.t5Hm3KzOU9u9UQ59X.rCgG2WFpzBm5IARmDmws8PWNJNpqkwK','TG','Kambi','',NULL,'active',NULL,0,'2025-08-19 08:04:14',0,NULL,'2025-08-19 08:04:14','2025-08-21 06:58:31'),(3,'superadmin','superadmin@sautiyetu.org','$2y$10$EfRiNVH7tNZSvzQDbozPbeMFNYdNtCnKZVuNFImU.ThZUFfzICHr.','Super','Administrator',NULL,NULL,'active','2025-08-21 05:14:56',5,'2025-08-20 12:09:45',0,NULL,'2025-08-20 12:09:45','2025-08-21 05:14:56');
/*!40000 ALTER TABLE `admin_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `auto_backup_settings`
--

DROP TABLE IF EXISTS `auto_backup_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `auto_backup_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `is_enabled` tinyint(1) DEFAULT '1',
  `backup_frequency` enum('daily','weekly','monthly') DEFAULT 'weekly',
  `backup_time` time DEFAULT '02:00:00',
  `max_backups_keep` int DEFAULT '10',
  `last_backup_at` timestamp NULL DEFAULT NULL,
  `next_backup_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `auto_backup_settings`
--

LOCK TABLES `auto_backup_settings` WRITE;
/*!40000 ALTER TABLE `auto_backup_settings` DISABLE KEYS */;
INSERT INTO `auto_backup_settings` VALUES (1,1,'weekly','02:00:00',10,NULL,NULL,'2025-08-18 17:24:40','2025-08-18 17:24:40');
/*!40000 ALTER TABLE `auto_backup_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `backup_logs`
--

DROP TABLE IF EXISTS `backup_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `backup_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `backup_type` enum('manual','auto','restore') DEFAULT 'manual',
  `backup_file` varchar(255) DEFAULT NULL,
  `file_size` int DEFAULT NULL,
  `backup_status` enum('success','failed','in_progress') DEFAULT 'in_progress',
  `error_message` text,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  KEY `idx_status` (`backup_status`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `backup_logs_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `backup_logs`
--

LOCK TABLES `backup_logs` WRITE;
/*!40000 ALTER TABLE `backup_logs` DISABLE KEYS */;
INSERT INTO `backup_logs` VALUES (1,'manual','backup_2025-08-19_07-06-21.sql',79071,'success',NULL,1,'2025-08-19 07:06:21','2025-08-19 07:06:21'),(2,'manual','backup_2025-08-21_06-17-00.sql',86525,'success','',1,'2025-08-21 06:17:01','2025-08-21 06:17:01');
/*!40000 ALTER TABLE `backup_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contact_info`
--

DROP TABLE IF EXISTS `contact_info`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contact_info` (
  `id` int NOT NULL AUTO_INCREMENT,
  `type` enum('phone','email','address','whatsapp','office_hours','social') NOT NULL,
  `label` varchar(100) NOT NULL,
  `value` text NOT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `display_order` int DEFAULT '0',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_info`
--

LOCK TABLES `contact_info` WRITE;
/*!40000 ALTER TABLE `contact_info` DISABLE KEYS */;
INSERT INTO `contact_info` VALUES (1,'phone','Phone Number','+255 622 606 041','fa-phone',1,1,'2025-08-18 13:50:44'),(2,'whatsapp','WhatsApp','+255716632555','fa-brands fa-whatsapp',2,1,'2025-08-18 13:50:44'),(3,'email','Email Address','sautiyetufoundation@gmail.com','fa-envelope',3,1,'2025-08-18 13:50:44'),(4,'address','Office Location','Dodoma, Tanzania','fa-map-marker-alt',4,1,'2025-08-18 13:50:44'),(5,'office_hours','Office Hours','Monday - Friday: 8:00 AM - 5:00 PM','fa-clock',5,1,'2025-08-18 13:50:44'),(6,'social','Follow Us','Instagram & YouTube','fa-share-alt',6,1,'2025-08-18 13:50:44');
/*!40000 ALTER TABLE `contact_info` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contact_messages`
--

DROP TABLE IF EXISTS `contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contact_messages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `status` enum('unread','read','replied','archived') DEFAULT 'unread',
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `admin_notes` text,
  `replied_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_messages`
--

LOCK TABLES `contact_messages` WRITE;
/*!40000 ALTER TABLE `contact_messages` DISABLE KEYS */;
INSERT INTO `contact_messages` VALUES (1,'Test User','test@example.com','123-456-7890','Test Message','This is a test message to verify the contact system is working properly.','read','medium',NULL,NULL,'2025-08-18 14:02:45','2025-08-18 14:03:47');
/*!40000 ALTER TABLE `contact_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contact_notifications`
--

DROP TABLE IF EXISTS `contact_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contact_notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `contact_message_id` int DEFAULT NULL,
  `notification_type` enum('new_message','status_change','reply_sent') NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `read_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `contact_message_id` (`contact_message_id`),
  KEY `idx_is_read` (`is_read`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `contact_notifications_ibfk_1` FOREIGN KEY (`contact_message_id`) REFERENCES `contact_messages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_notifications`
--

LOCK TABLES `contact_notifications` WRITE;
/*!40000 ALTER TABLE `contact_notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `contact_notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contact_page`
--

DROP TABLE IF EXISTS `contact_page`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contact_page` (
  `id` int NOT NULL AUTO_INCREMENT,
  `page_title` varchar(255) NOT NULL,
  `header_title` varchar(255) NOT NULL,
  `contact_title` varchar(255) NOT NULL,
  `contact_description` text NOT NULL,
  `form_title` varchar(255) NOT NULL,
  `map_embed_url` text NOT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_page`
--

LOCK TABLES `contact_page` WRITE;
/*!40000 ALTER TABLE `contact_page` DISABLE KEYS */;
INSERT INTO `contact_page` VALUES (1,'Contact Us - Sauti Yetu Foundation','Contact Us','Feel free to contact And reach us!','We would love to hear from you. Feel free to reach out using the details below.','Send a Message','https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d126933.91310196498!2d35.69074685080568!3d-6.172941265081298!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x184de55feeaa7ec9%3A0x8040bf1262e19cee!2sDodoma!5e0!3m2!1sen!2stz!4v1746103100105!5m2!1sen!2stz','2025-08-18 13:50:44');
/*!40000 ALTER TABLE `contact_page` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contact_replies`
--

DROP TABLE IF EXISTS `contact_replies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contact_replies` (
  `id` int NOT NULL AUTO_INCREMENT,
  `message_id` int NOT NULL,
  `reply_subject` varchar(255) NOT NULL,
  `reply_message` text NOT NULL,
  `reply_to_email` varchar(255) NOT NULL,
  `reply_to_name` varchar(255) NOT NULL,
  `sent_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `admin_notes` text,
  PRIMARY KEY (`id`),
  KEY `message_id` (`message_id`),
  CONSTRAINT `contact_replies_ibfk_1` FOREIGN KEY (`message_id`) REFERENCES `contact_messages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_replies`
--

LOCK TABLES `contact_replies` WRITE;
/*!40000 ALTER TABLE `contact_replies` DISABLE KEYS */;
/*!40000 ALTER TABLE `contact_replies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cta_section`
--

DROP TABLE IF EXISTS `cta_section`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cta_section` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `subtitle` varchar(255) NOT NULL,
  `button_text` varchar(50) NOT NULL,
  `button_link` varchar(255) NOT NULL,
  `background_image` varchar(255) NOT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cta_section`
--

LOCK TABLES `cta_section` WRITE;
/*!40000 ALTER TABLE `cta_section` DISABLE KEYS */;
INSERT INTO `cta_section` VALUES (1,'Get Involved With Sauti Yetu Foundation','Let\'s Join Together For Charity','Join Us Now','contact.php','cta-background.jpg','2025-08-18 13:50:44');
/*!40000 ALTER TABLE `cta_section` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `donation_bank_info`
--

DROP TABLE IF EXISTS `donation_bank_info`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `donation_bank_info` (
  `id` int NOT NULL AUTO_INCREMENT,
  `bank_name` varchar(100) DEFAULT NULL,
  `account_number` varchar(50) DEFAULT NULL,
  `account_name` varchar(100) DEFAULT NULL,
  `bank_logo` varchar(255) DEFAULT NULL,
  `branch_info` text,
  `swift_code` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `donation_bank_info`
--

LOCK TABLES `donation_bank_info` WRITE;
/*!40000 ALTER TABLE `donation_bank_info` DISABLE KEYS */;
INSERT INTO `donation_bank_info` VALUES (1,'NMB Bank','51710082625','Sauti Yetu Foundation','assets/images/nmb.jpeg','All NMB Bank branches nationwide',NULL,1,'2025-08-18 15:48:59','2025-08-18 15:48:59');
/*!40000 ALTER TABLE `donation_bank_info` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `donation_content`
--

DROP TABLE IF EXISTS `donation_content`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `donation_content` (
  `id` int NOT NULL AUTO_INCREMENT,
  `section_name` varchar(50) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `content` text,
  `image_url` varchar(255) DEFAULT NULL,
  `button_text` varchar(100) DEFAULT NULL,
  `button_link` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `sort_order` int DEFAULT '0',
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_section` (`section_name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `donation_content`
--

LOCK TABLES `donation_content` WRITE;
/*!40000 ALTER TABLE `donation_content` DISABLE KEYS */;
INSERT INTO `donation_content` VALUES (1,'hero','Make a Difference Today','Your donation helps us transform lives and build stronger communities','<p>Your Donations To Sauti Yetu Foundation Will Help Transform The Lives Of People With Special Needs. These Funds Will Provide Access To Education, Healthcare, And Empowerment Programs For Children, Women, And Individuals With Disabilities. Your Support Will Foster Inclusion, Giving Them The Tools To Achieve Independence And Live Dignified Lives. With Your Contributions, We Can Advocate For Their Rights And Create A More Inclusive Society.</p><p>Every Donation, No Matter The Size, Makes A Significant Difference.</p><p>Together, We Can Build A Better Future, Offering Hope And Opportunities To Those Who Need It Most. Thank You For Your Generosity.</p>','assets/images/smile.jpg','Learn More','#impact',1,1,'Donate to Sauti Yetu Foundation | Make a Difference','Support our mission to transform communities through education, healthcare, and empowerment programs.','2025-08-18 15:48:59','2025-08-19 06:56:24'),(2,'bank_section','Donate Funds','Direct Bank Transfer','You can make direct donations to our bank account using the details below or through mobile money services.','assets/images/nmb.jpeg',NULL,NULL,1,2,NULL,NULL,'2025-08-18 15:48:59','2025-08-18 15:48:59'),(3,'mobile_section','Mobile Money Donations','HOW TO DONATE USING MOBILE NETWORKS','Choose your preferred mobile money provider and follow the simple steps to make your donation.',NULL,NULL,NULL,1,3,NULL,NULL,'2025-08-18 15:48:59','2025-08-18 15:48:59'),(4,'impact_section','Your Impact','See how your donations are making a difference','Since our founding, we have been able to achieve remarkable milestones thanks to generous donors like you.','assets/images/teach.jpg','View Programs','programs.php',1,4,NULL,NULL,'2025-08-18 15:48:59','2025-08-18 15:48:59'),(5,'cta_section','Ready to Make a Difference?','Join thousands of donors supporting our mission','Your donation today will help us continue providing essential services and creating opportunities for those who need them most.',NULL,'Contact Us','contact.php',1,5,NULL,NULL,'2025-08-18 15:48:59','2025-08-18 15:48:59');
/*!40000 ALTER TABLE `donation_content` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `donation_methods`
--

DROP TABLE IF EXISTS `donation_methods`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `donation_methods` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `display_name` varchar(50) NOT NULL,
  `description` varchar(100) NOT NULL DEFAULT 'Jinsi Ya Kulipia',
  `instructions` text NOT NULL,
  `css_class` varchar(50) NOT NULL,
  `display_order` int DEFAULT '0',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `method_name` varchar(50) DEFAULT NULL,
  `account_number` varchar(50) DEFAULT NULL,
  `sort_order` int DEFAULT '0',
  `card_class` varchar(50) DEFAULT NULL,
  `color_class` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `donation_methods`
--

LOCK TABLES `donation_methods` WRITE;
/*!40000 ALTER TABLE `donation_methods` DISABLE KEYS */;
INSERT INTO `donation_methods` VALUES (1,'mpesa','M-Pesa','Jinsi Ya Kulipia','1. Dial *150*00#\r\n2. Select 1 > Send Money\r\n3. Select 3 > To Bank\r\n4. Select 2 > NMB\r\n5. Select 1> Enter Reference\r\n6. Account No. 51710082625\r\n7. Enter Amount\r\n8. Enter PIN\r\n9. Press 1 To Accept','m-pesa',1,1,'2025-08-18 13:50:44','M-Pesa','',0,'d-front','m-pesa'),(2,'tigo','Mixx by Yas','Jinsi Ya Kulipia','1. Dial *150*01#\r\n2. Select 5 > Payments\r\n3. Select 4 > Pay to Bank\r\n4. Select 1 > NMB\r\n5. Enter Account No. 51710082625\r\n6. Enter Amount\r\n7. Enter PIN\r\n8. Press 1 To Confirm','d-front1',2,1,'2025-08-18 13:50:44','Mixx by Yas','51710082625',0,'','tigo'),(3,'halopesa','Halo Pesa','Jinsi Ya Kulipia','1. Dial *150*88#\r\n2. Select 1 > Send Money\r\n3. Select 7 > Financial Services\r\n4. Select 2 > Send To Bank\r\n5. Select 0 > Next | 2 > NMB\r\n6. Account No. 51710082625\r\n7. Enter Amount\r\n8. Enter PIN\r\n9. Press 1 To Confirm','halo',3,1,'2025-08-18 13:50:44','Halo Pesa','51710082625',0,'d-front2','halopesa'),(4,'airtel','Airtel Money','Jinsi Ya Kulipia','1. Dial *150*60#\r\n2. Select 1 > Send Money\r\n3. Select 4 > Send To Bank\r\n4. Select 1 > NMB\r\n5. Account No. 51710082625\r\n6. Enter Amount\r\n7. Enter PIN\r\n8. Press 1 To Accept','airtel',4,1,'2025-08-18 13:50:44','Airtel Money','',0,'d-front3','airtel');
/*!40000 ALTER TABLE `donation_methods` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `donation_page`
--

DROP TABLE IF EXISTS `donation_page`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `donation_page` (
  `id` int NOT NULL AUTO_INCREMENT,
  `page_title` varchar(255) NOT NULL DEFAULT 'Support Sauti Yetu Foundation',
  `header_title` varchar(255) NOT NULL DEFAULT 'Support Sauti Yetu Foundation',
  `main_heading` text NOT NULL,
  `main_description` text NOT NULL,
  `bank_heading` varchar(255) NOT NULL DEFAULT 'Donate Funds',
  `bank_details` text NOT NULL,
  `bank_image` varchar(255) NOT NULL DEFAULT 'nmb.jpeg',
  `mobile_heading` varchar(255) NOT NULL DEFAULT 'HOW TO DONATE USING MOBILE NETWORKS',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `donation_page`
--

LOCK TABLES `donation_page` WRITE;
/*!40000 ALTER TABLE `donation_page` DISABLE KEYS */;
INSERT INTO `donation_page` VALUES (1,'Support Sauti Yetu Foundation','Support Sauti Yetu Foundation','We work to help people with special needs live independently and participate fully in their communities','Your Donations To Sauti Yetu Foundation Will Help Transform The Lives Of People With Special Needs. These Funds Will Provide Access To Education, Healthcare, And Empowerment Programs For Children, Women, And Individuals With Disabilities. Your Support Will Foster Inclusion, Giving Them The Tools To Achieve Independence And Live Dignified Lives. With Your Contributions, We Can Advocate For Their Rights And Create A More Inclusive Society. Every Donation, No Matter The Size, Makes A Significant Difference. Together, We Can Build A Better Future, Offering Hope And Opportunities To Those Who Need It Most. Thank You For Your Generosity.','Donate Funds','NMB Bank\n51710082625\nSauti Yetu Foundation','nmb.jpeg','HOW TO DONATE USING MOBILE NETWORKS','2025-08-18 13:50:44','2025-08-18 13:50:44');
/*!40000 ALTER TABLE `donation_page` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `donation_page_content`
--

DROP TABLE IF EXISTS `donation_page_content`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `donation_page_content` (
  `id` int NOT NULL AUTO_INCREMENT,
  `content_section` varchar(50) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `content` text,
  `image_url` varchar(255) DEFAULT NULL,
  `button_text` varchar(100) DEFAULT NULL,
  `button_link` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `sort_order` int DEFAULT '0',
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_section` (`content_section`),
  KEY `idx_active` (`is_active`),
  KEY `idx_order` (`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `donation_page_content`
--

LOCK TABLES `donation_page_content` WRITE;
/*!40000 ALTER TABLE `donation_page_content` DISABLE KEYS */;
INSERT INTO `donation_page_content` VALUES (1,'hero','Make a Difference Today','Your donation helps us transform lives and build stronger communities','Every contribution, no matter the size, creates lasting impact. Join us in our mission to provide education, healthcare, and opportunities to those who need it most.','assets/images/smile.jpg','Donate Now','#donation-form',1,1,'Donate to Sauti Yetu Foundation | Make a Difference','Support our mission to transform communities through education, healthcare, and empowerment programs. Every donation counts.','2025-08-18 14:52:10','2025-08-18 15:04:17'),(2,'impact','Your Impact','See how your donations are making a difference','Since our founding, we have been able to achieve remarkable milestones thanks to generous donors like you. Here are some of the ways your contributions have helped:','assets/images/teach.jpg','View Full Impact Report','/programs.php',1,2,NULL,NULL,'2025-08-18 14:52:10','2025-08-18 15:04:17'),(3,'methods','Ways to Donate','Choose your preferred donation method','We offer multiple secure and convenient ways for you to support our cause. Select the option that works best for you.',NULL,NULL,NULL,1,3,NULL,NULL,'2025-08-18 14:52:10','2025-08-18 14:52:10'),(4,'testimonials','Donor Stories','Hear from our community','Read what other donors and beneficiaries have to say about the impact of our work and why they choose to support our mission.',NULL,'Read More Stories','/testimonials.php',1,4,NULL,NULL,'2025-08-18 14:52:10','2025-08-18 14:52:10'),(5,'transparency','Financial Transparency','How we use your donations','We believe in complete transparency. See exactly how your donations are being used to maximize impact in our communities.','assets/images/bill.jpg','View Financial Reports','/reports.php',1,5,NULL,NULL,'2025-08-18 14:52:10','2025-08-18 15:04:17'),(6,'cta','Ready to Make a Difference?','Join thousands of donors supporting our mission','Your donation today will help us continue providing essential services and creating opportunities for those who need them most.',NULL,'Donate Now','#donation-form',1,6,NULL,NULL,'2025-08-18 14:52:10','2025-08-18 14:52:10');
/*!40000 ALTER TABLE `donation_page_content` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `donation_page_settings`
--

DROP TABLE IF EXISTS `donation_page_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `donation_page_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text,
  `setting_type` enum('text','number','boolean','json','color') DEFAULT 'text',
  `description` text,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `donation_page_settings`
--

LOCK TABLES `donation_page_settings` WRITE;
/*!40000 ALTER TABLE `donation_page_settings` DISABLE KEYS */;
INSERT INTO `donation_page_settings` VALUES (1,'currency_symbol','TSH','text','Currency symbol for displaying amounts',1,'2025-08-18 16:01:02','2025-08-18 16:01:02'),(2,'show_statistics','1','boolean','Whether to show donation statistics section',1,'2025-08-18 16:01:02','2025-08-18 16:01:02'),(3,'statistics_period_days','365','number','Number of days to calculate statistics for',1,'2025-08-18 16:01:02','2025-08-18 16:01:02'),(4,'hero_default_image','assets/images/smile.jpg','text','Default hero background image',1,'2025-08-18 16:01:02','2025-08-18 16:01:02'),(5,'cta_default_image','assets/images/bill.jpg','text','Default CTA background image',1,'2025-08-18 16:01:02','2025-08-18 16:01:02'),(6,'enable_mobile_payments','1','boolean','Enable mobile payment methods section',1,'2025-08-18 16:01:02','2025-08-18 16:01:02');
/*!40000 ALTER TABLE `donation_page_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `donation_settings`
--

DROP TABLE IF EXISTS `donation_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `donation_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text,
  `setting_type` enum('text','textarea','number','boolean','url','email') DEFAULT 'text',
  `setting_group` varchar(50) DEFAULT 'general',
  `display_name` varchar(255) NOT NULL,
  `description` text,
  `sort_order` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `idx_group` (`setting_group`),
  KEY `idx_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `donation_settings`
--

LOCK TABLES `donation_settings` WRITE;
/*!40000 ALTER TABLE `donation_settings` DISABLE KEYS */;
INSERT INTO `donation_settings` VALUES (1,'donation_enabled','1','boolean','general','Enable Donations','Allow donations on the website',1,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(2,'min_donation_amount','1000','number','general','Minimum Donation Amount (TZS)','Minimum amount users can donate',2,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(3,'max_donation_amount','10000000','number','general','Maximum Donation Amount (TZS)','Maximum amount users can donate',3,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(4,'default_currency','TZS','text','general','Default Currency','Default currency for donations',4,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(5,'donation_goal','5000000','number','general','Current Campaign Goal (TZS)','Target amount for current campaign',5,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(6,'mpesa_enabled','1','boolean','payment','Enable M-Pesa','Allow M-Pesa payments',1,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(7,'mpesa_business_shortcode','174379','text','payment','M-Pesa Business Shortcode','Your M-Pesa business shortcode',2,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(8,'mpesa_passkey','','text','payment','M-Pesa Passkey','M-Pesa API passkey',3,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(9,'airtel_enabled','1','boolean','payment','Enable Airtel Money','Allow Airtel Money payments',4,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(10,'bank_transfer_enabled','1','boolean','payment','Enable Bank Transfer','Allow bank transfer donations',5,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(11,'bank_name','CRDB Bank','text','bank','Bank Name','Primary bank for donations',1,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(12,'account_name','Sauti Yetu Foundation','text','bank','Account Name','Bank account holder name',2,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(13,'account_number','01J1234567890','text','bank','Account Number','Bank account number',3,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(14,'swift_code','CORUTZTZ','text','bank','SWIFT Code','Bank SWIFT code for international transfers',4,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(15,'donation_notification_email','donations@sautiyetu.org','email','notifications','Notification Email','Email to receive donation notifications',1,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(16,'send_donor_receipt','1','boolean','notifications','Send Receipt to Donors','Automatically send receipt emails to donors',2,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(17,'send_admin_notification','1','boolean','notifications','Send Admin Notifications','Send notification emails to administrators',3,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(18,'donation_page_title','Support Our Cause','text','content','Donation Page Title','Main title on donation page',1,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(19,'donation_page_subtitle','Your donation helps us make a difference in the community','text','content','Donation Page Subtitle','Subtitle text on donation page',2,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(20,'donation_description','Every contribution matters and helps us continue our mission to support education, healthcare, and community development.','textarea','content','Donation Description','Main description text',3,'2025-08-18 14:41:07','2025-08-18 14:41:07'),(21,'thank_you_message','Thank you for your generous donation! Your support makes a real difference.','textarea','content','Thank You Message','Message shown after successful donation',4,'2025-08-18 14:41:07','2025-08-18 14:41:07');
/*!40000 ALTER TABLE `donation_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `donations`
--

DROP TABLE IF EXISTS `donations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `donations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `donor_name` varchar(255) NOT NULL,
  `donor_email` varchar(255) DEFAULT NULL,
  `donor_phone` varchar(20) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `currency` varchar(10) DEFAULT 'TZS',
  `payment_method` varchar(50) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `purpose` varchar(255) DEFAULT NULL,
  `notes` text,
  `status` enum('pending','completed','failed','refunded') DEFAULT 'pending',
  `is_anonymous` tinyint(1) DEFAULT '0',
  `donation_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_donation_date` (`donation_date`),
  KEY `idx_amount` (`amount`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `donations`
--

LOCK TABLES `donations` WRITE;
/*!40000 ALTER TABLE `donations` DISABLE KEYS */;
/*!40000 ALTER TABLE `donations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `events` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `location` varchar(255) NOT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) DEFAULT '0',
  `registration_link` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `events`
--

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES (1,'Annual Charity Gala','Join us for our biggest fundraising event of the year with special guests and performances','Dar es Salaam Serena Hotel','2025-11-15 18:00:00','2025-11-15 23:00:00','gala.jpg',1,'https://example.com/register/gala','2025-08-18 13:50:44','2025-08-18 13:50:44'),(2,'Community Awareness Day','A day of workshops and activities to raise awareness about disabilities','Uhuru Park, Dodoma','2025-09-05 09:00:00','2025-09-05 16:00:00','awareness-day.jpg',0,'https://example.com/register/awareness','2025-08-18 13:50:44','2025-08-18 13:50:44'),(3,'Volunteer Training Workshop','Training session for new volunteers joining our programs','Sauti Yetu Foundation HQ, Dar es Salaam','2025-08-20 10:00:00','2025-08-21 16:00:00','volunteer-training.jpg',1,NULL,'2025-08-18 13:50:44','2025-08-18 13:50:44');
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gallery_images`
--

DROP TABLE IF EXISTS `gallery_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `gallery_images` (
  `id` int NOT NULL AUTO_INCREMENT,
  `image_path` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text,
  `category` varchar(100) DEFAULT NULL,
  `display_order` int DEFAULT '0',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gallery_images`
--

LOCK TABLES `gallery_images` WRITE;
/*!40000 ALTER TABLE `gallery_images` DISABLE KEYS */;
INSERT INTO `gallery_images` VALUES (1,'gallery/1.jpg','Community Outreach','Our team visiting local communities to raise awareness','community',1,1,'2025-08-18 13:50:44'),(2,'gallery/2.jpg','Education Program','Children participating in our inclusive education program','education',2,1,'2025-08-18 13:50:44'),(3,'gallery/3.jpg','Awareness Event','Public event promoting disability rights','events',3,1,'2025-08-18 13:50:44'),(4,'gallery/4.webp','Volunteer Training','Training session for new volunteers','volunteers',4,1,'2025-08-18 13:50:44'),(5,'gallery/6.jpg','School Visit','Distributing learning materials to students','education',5,1,'2025-08-18 13:50:44'),(6,'gallery/7.jpg','Health Camp','Free health checkup camp for people with disabilities','health',6,1,'2025-08-18 13:50:44'),(7,'gallery/8.JPG','Workshop','Skill development workshop for women with disabilities','workshop',7,1,'2025-08-18 13:50:44'),(8,'gallery/10.jpg','Fundraiser','Annual charity gala dinner','events',8,1,'2025-08-18 13:50:44'),(9,'gallery/15.jpg','Advocacy Meeting','Meeting with government officials about disability rights','advocacy',9,1,'2025-08-18 13:50:44');
/*!40000 ALTER TABLE `gallery_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gallery_page`
--

DROP TABLE IF EXISTS `gallery_page`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `gallery_page` (
  `id` int NOT NULL AUTO_INCREMENT,
  `page_title` varchar(255) NOT NULL,
  `header_title` varchar(255) NOT NULL,
  `header_content` text NOT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gallery_page`
--

LOCK TABLES `gallery_page` WRITE;
/*!40000 ALTER TABLE `gallery_page` DISABLE KEYS */;
INSERT INTO `gallery_page` VALUES (1,'Gallery - Sauti Yetu Foundation','Witness Our Work Towards a More Inclusive Society','At <strong>Sauti Yetu Foundation,</strong> we are committed to building inclusive communities, empowering individuals, and combating violence against children and women with disabilities. We invite you to witness our ongoing efforts through the images in this gallery, showcasing the positive impact we are making in the lives of those who need it most. From educational support to advocacy and community engagement, <br>our work is focused on creating equal opportunities and promoting dignity for all.<br> Explore Our gallery to see how we are making a difference and join us in our mission to create a more inclusive world.','2025-08-18 13:50:44');
/*!40000 ALTER TABLE `gallery_page` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mission_sections`
--

DROP TABLE IF EXISTS `mission_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mission_sections` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL,
  `content` text NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `display_order` int DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mission_sections`
--

LOCK TABLES `mission_sections` WRITE;
/*!40000 ALTER TABLE `mission_sections` DISABLE KEYS */;
INSERT INTO `mission_sections` VALUES (1,'Our Mission','Our mission is to empower communities by supporting individuals with special needs, fostering inclusivity, self-reliance, and equal opportunities, and building a society where everyone can thrive independently.','iwaria.jpg',1),(2,'Our Vision','Our vision is to create an inclusive society that values individuals with special needs, fostering understanding, compassion, and equal opportunities for a supportive, caring community where everyone can thrive.','anna.jpg',2),(3,'Our Plan','Our plan aims to empower individuals through vocational training, enhance advocacy and community engagement, and expand support services to foster growth, self-reliance, and positive change in communities.','albin.webp',3);
/*!40000 ALTER TABLE `mission_sections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `news`
--

DROP TABLE IF EXISTS `news`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `news` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `excerpt` text,
  `image_path` varchar(255) NOT NULL,
  `category_id` int DEFAULT NULL,
  `publish_date` date NOT NULL,
  `is_published` tinyint(1) DEFAULT '1',
  `is_featured` tinyint(1) DEFAULT '0',
  `read_more_link` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_news_title_pubdate` (`title`,`publish_date`),
  KEY `fk_news_category` (`category_id`),
  CONSTRAINT `fk_news_category` FOREIGN KEY (`category_id`) REFERENCES `news_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `news`
--

LOCK TABLES `news` WRITE;
/*!40000 ALTER TABLE `news` DISABLE KEYS */;
INSERT INTO `news` VALUES (1,'A visit To Nishike Mkono Institute in Tanzania','Earlier on this day leaders in Sauti Yetu Foundation\'s Kasulu sub-office in Kigoma Region, made a visit to Nishike Mkono Foundation in Tanzania, where they made an agreement to collaborate on social activities through various development interventions such as Education, Health and Environment implemented through both Organizations.','Leaders visited Nishike Mkono Foundation to collaborate on social activities','gallery/1.jpg',NULL,'2025-04-22',1,1,'https://instagram.com','2025-08-18 13:50:43','2025-08-18 13:50:44'),(2,'Women With Disabilities Engaging In Women\'s Forums','Tanzanian women\'s communities have been urged to engage and trust women with disabilities in various processes to fight for gender equality.','Women with disabilities participating in gender equality forums','iwaria.jpg',NULL,'2025-03-08',1,1,'https://instagram.com','2025-08-18 13:50:43','2025-08-19 07:42:52'),(3,'Joining Nation In Abeid Karume Death Commemoration','Sauti Yetu Foundation Participated in the commemoration of the anniversary of the death of Abeid Aman Karume, the First President of the revolutionary government of Zanzibar, for performing acts of compassion for children with special needs who are students of Hombolo Primary School in the pool by distributing auxiliary equipment including wheelchairs, food, drinks and hygiene kits','Participation in Abeid Karume death commemoration','gallery/3.jpg',NULL,'2025-04-07',1,1,'https://instagram.com','2025-08-18 13:50:43','2025-08-18 13:50:44'),(4,'Article title is here','another content','this is content','news_1755762967_68a6d11705c52.png',NULL,'2025-08-21',0,0,'','2025-08-21 07:56:07','2025-08-21 07:58:58');
/*!40000 ALTER TABLE `news` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `news_categories`
--

DROP TABLE IF EXISTS `news_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `news_categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `news_categories`
--

LOCK TABLES `news_categories` WRITE;
/*!40000 ALTER TABLE `news_categories` DISABLE KEYS */;
INSERT INTO `news_categories` VALUES (1,'Community Outreach','community-outreach','News about community engagement and outreach programs',1,'2025-08-18 17:33:16','2025-08-18 17:33:16'),(2,'Health & Wellness','health-wellness','Updates on health and wellness initiatives',1,'2025-08-18 17:33:16','2025-08-18 17:33:16'),(3,'Education','education','Educational programs and initiatives',1,'2025-08-18 17:33:16','2025-08-18 17:33:16'),(4,'Events','events','Upcoming and past events',1,'2025-08-18 17:33:16','2025-08-18 17:33:16'),(5,'Partnerships','partnerships','News about collaborations and partnerships',1,'2025-08-18 17:33:16','2025-08-18 17:33:16'),(6,'General News','general-news','General foundation news and updates',1,'2025-08-18 17:33:16','2025-08-18 17:33:16'),(11,'Success Stories','success-stories','Stories of impact and success',1,'2025-08-21 08:03:17','2025-08-21 08:03:17'),(12,'Community','community','Community engagement and outreach',1,'2025-08-21 08:03:17','2025-08-21 08:03:17'),(13,'Announcements','announcements','Important announcements and notices',1,'2025-08-21 08:03:17','2025-08-21 08:03:17');
/*!40000 ALTER TABLE `news_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `news_page`
--

DROP TABLE IF EXISTS `news_page`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `news_page` (
  `id` int NOT NULL AUTO_INCREMENT,
  `page_title` varchar(255) NOT NULL,
  `header_title` varchar(255) NOT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `news_page`
--

LOCK TABLES `news_page` WRITE;
/*!40000 ALTER TABLE `news_page` DISABLE KEYS */;
INSERT INTO `news_page` VALUES (1,'Sauti Yetu Foundation - News & Events','Discover the impactful work we\'re doing in our community','2025-08-18 13:50:44');
/*!40000 ALTER TABLE `news_page` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pages`
--

DROP TABLE IF EXISTS `pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `slug` varchar(100) NOT NULL,
  `page_title` varchar(255) DEFAULT NULL,
  `header_title` varchar(255) DEFAULT NULL,
  `header_content` text,
  `image_path` varchar(255) DEFAULT '',
  `button_text` varchar(50) DEFAULT '',
  `button_link` varchar(255) DEFAULT '',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pages`
--

LOCK TABLES `pages` WRITE;
/*!40000 ALTER TABLE `pages` DISABLE KEYS */;
INSERT INTO `pages` VALUES (1,'about','About Us - Sauti Yetu Foundation','Welcome & Let\'s Build a Better World, Together','<strong>Sauti Yetu Foundation</strong> Is A Non-Governmental Organization (NGO) That Supports People With Special Needs, Especially Children And Women With Disabilities. We Are Committed To Fighting Violence Against Children And Women With Special Needs, Providing Support To Those Affected, And Ensuring They Are Protected And Have Access To Justice. Our Foundation Also Provides Educational Support To Empower People With Disabilities, Children, And Women With Special Needs, Helping Them Access Learning Opportunities And Fostering Inclusion In Education. We Believe That Everyone, Regardless Of Their Disability, Should Have Equal Opportunities To Learn And Grow. <br><br>In Addition, We Offer Health And Wellness Programs To Improve The Physical And Mental Well-Being Of People With Disabilities, Children, And Women With Special Needs. These Programs Help Individuals Lead Healthier, More Independent Lives. We Also Work Through Community Engagement, Raising Awareness About The Needs Of People With Special Needs And Promoting Inclusion In Society. We Advocate For The Rights Of People With Disabilities, Ensuring They Are Treated With Respect And Have Access To The Resources They Need. At Sauti Yetu Foundation, We Are Dedicated To Empowering People With Disabilities And Advocating For Their Rights, Helping Them Live Fulfilling Lives With Dignity And Opportunity.','panashe.jpg','Learn More','about-us.php','2025-08-18 13:50:44','2025-08-18 13:50:44');
/*!40000 ALTER TABLE `pages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `display_name` varchar(255) NOT NULL,
  `description` text,
  `module` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'dashboard.view','View Dashboard','Access to main dashboard','dashboard','2025-08-18 16:46:52','2025-08-18 16:46:52'),(2,'users.view','View Users','View user list and details','users','2025-08-18 16:46:52','2025-08-18 16:46:52'),(3,'users.create','Create Users','Create new users','users','2025-08-18 16:46:52','2025-08-18 16:46:52'),(4,'users.edit','Edit Users','Edit existing users','users','2025-08-18 16:46:52','2025-08-18 16:46:52'),(5,'users.delete','Delete Users','Delete users','users','2025-08-18 16:46:52','2025-08-18 16:46:52'),(6,'roles.view','View Roles','View roles and permissions','users','2025-08-18 16:46:52','2025-08-18 16:46:52'),(7,'roles.manage','Manage Roles','Create and edit roles','users','2025-08-18 16:46:52','2025-08-18 16:46:52'),(8,'news.view','View News','View news articles','content','2025-08-18 16:46:52','2025-08-18 16:46:52'),(9,'news.create','Create News','Create new articles','content','2025-08-18 16:46:52','2025-08-18 16:46:52'),(10,'news.edit','Edit News','Edit existing articles','content','2025-08-18 16:46:52','2025-08-18 16:46:52'),(11,'news.delete','Delete News','Delete articles','content','2025-08-18 16:46:52','2025-08-18 16:46:52'),(12,'programs.view','View Programs','View programs/services','content','2025-08-18 16:46:52','2025-08-18 16:46:52'),(13,'programs.edit','Edit Programs','Edit programs/services','content','2025-08-18 16:46:52','2025-08-18 16:46:52'),(14,'team.view','View Team','View team members','content','2025-08-18 16:46:52','2025-08-18 16:46:52'),(15,'team.edit','Edit Team','Edit team information','content','2025-08-18 16:46:52','2025-08-18 16:46:52'),(16,'gallery.view','View Gallery','View gallery images','content','2025-08-18 16:46:52','2025-08-18 16:46:52'),(17,'gallery.edit','Edit Gallery','Edit gallery content','content','2025-08-18 16:46:52','2025-08-18 16:46:52'),(18,'contacts.view','View Contacts','View contact messages','communications','2025-08-18 16:46:52','2025-08-18 16:46:52'),(19,'contacts.reply','Reply Contacts','Reply to messages','communications','2025-08-18 16:46:52','2025-08-18 16:46:52'),(20,'donations.view','View Donations','View donation records','finance','2025-08-18 16:46:52','2025-08-18 16:46:52'),(21,'donations.manage','Manage Donations','Manage donation settings','finance','2025-08-18 16:46:52','2025-08-18 16:46:52'),(22,'settings.view','View Settings','View system settings','system','2025-08-18 16:46:52','2025-08-18 16:46:52'),(23,'settings.edit','Edit Settings','Edit system settings','system','2025-08-18 16:46:52','2025-08-18 16:46:52'),(24,'backup.view','View Backups','View backup system and backup files','system','2025-08-20 13:20:53','2025-08-20 13:20:53'),(25,'backup.create','Create Backups','Create database backups','system','2025-08-20 13:20:53','2025-08-20 13:20:53'),(26,'backup.delete','Delete Backups','Delete backup files','system','2025-08-20 13:20:53','2025-08-20 13:20:53'),(27,'backup.restore','Restore Backups','Restore database from backups','system','2025-08-20 13:20:53','2025-08-20 13:20:53');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `programs_page`
--

DROP TABLE IF EXISTS `programs_page`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `programs_page` (
  `id` int NOT NULL AUTO_INCREMENT,
  `page_title` varchar(255) NOT NULL,
  `header_title` varchar(255) NOT NULL,
  `header_content` text NOT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `programs_page`
--

LOCK TABLES `programs_page` WRITE;
/*!40000 ALTER TABLE `programs_page` DISABLE KEYS */;
INSERT INTO `programs_page` VALUES (1,'Sauti Yetu Foundation - Programs','Our Comprehensive Programs For a Better Tomorrow','At <strong>Sauti Yetu Foundation,</strong> we are committed to supporting people with special needs in Tanzania through a range of impactful programs. Our Educational Support services aim to provide inclusive learning environments, access to learning materials, and tailored support for students with disabilities. In the area of Health and Wellness, we offer access to essential healthcare services, therapy, and mental health support. Through Community Engagement, we raise awareness and promote inclusion by working with families, schools, and local leaders. Our Advocacy and Legal Aid programs empower individuals to understand their rights and seek justice, while promoting policies that protect and uplift people with special needs. We also provide Employment Assistance by offering skills training, job placement services, and support for workplace inclusion.<br> These programs are designed to create equal opportunities, enhance independence, and build a more inclusive society for all.','2025-08-18 13:50:44');
/*!40000 ALTER TABLE `programs_page` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_permissions`
--

DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_permissions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `role_id` int NOT NULL,
  `permission_id` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_role_permission` (`role_id`,`permission_id`),
  KEY `permission_id` (`permission_id`),
  CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=183 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_permissions`
--

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
INSERT INTO `role_permissions` VALUES (1,1,19,'2025-08-18 16:46:52'),(2,1,18,'2025-08-18 16:46:52'),(3,1,1,'2025-08-18 16:46:52'),(4,1,21,'2025-08-18 16:46:52'),(5,1,20,'2025-08-18 16:46:52'),(6,1,17,'2025-08-18 16:46:52'),(7,1,16,'2025-08-18 16:46:52'),(8,1,9,'2025-08-18 16:46:52'),(9,1,11,'2025-08-18 16:46:52'),(10,1,10,'2025-08-18 16:46:52'),(11,1,8,'2025-08-18 16:46:52'),(12,1,13,'2025-08-18 16:46:52'),(13,1,12,'2025-08-18 16:46:52'),(14,1,7,'2025-08-18 16:46:52'),(15,1,6,'2025-08-18 16:46:52'),(16,1,23,'2025-08-18 16:46:52'),(17,1,22,'2025-08-18 16:46:52'),(18,1,15,'2025-08-18 16:46:52'),(19,1,14,'2025-08-18 16:46:52'),(20,1,3,'2025-08-18 16:46:52'),(21,1,5,'2025-08-18 16:46:52'),(22,1,4,'2025-08-18 16:46:52'),(23,1,2,'2025-08-18 16:46:52'),(24,2,1,'2025-08-18 16:46:52'),(25,2,2,'2025-08-18 16:46:52'),(26,2,3,'2025-08-18 16:46:52'),(27,2,4,'2025-08-18 16:46:52'),(28,2,9,'2025-08-18 16:46:52'),(29,2,11,'2025-08-18 16:46:52'),(30,2,10,'2025-08-18 16:46:52'),(31,2,8,'2025-08-18 16:46:52'),(32,2,13,'2025-08-18 16:46:52'),(33,2,12,'2025-08-18 16:46:52'),(34,2,15,'2025-08-18 16:46:52'),(35,2,14,'2025-08-18 16:46:52'),(36,2,17,'2025-08-18 16:46:52'),(37,2,16,'2025-08-18 16:46:52'),(38,2,19,'2025-08-18 16:46:52'),(39,2,18,'2025-08-18 16:46:52'),(40,2,21,'2025-08-18 16:46:52'),(41,2,20,'2025-08-18 16:46:52'),(42,2,22,'2025-08-18 16:46:52'),(43,3,1,'2025-08-18 16:46:52'),(44,3,9,'2025-08-18 16:46:52'),(45,3,11,'2025-08-18 16:46:52'),(46,3,10,'2025-08-18 16:46:52'),(47,3,8,'2025-08-18 16:46:52'),(48,3,12,'2025-08-18 16:46:52'),(49,3,13,'2025-08-18 16:46:52'),(50,3,15,'2025-08-18 16:46:52'),(51,3,14,'2025-08-18 16:46:52'),(52,3,17,'2025-08-18 16:46:52'),(53,3,16,'2025-08-18 16:46:52'),(54,3,18,'2025-08-18 16:46:52'),(55,4,1,'2025-08-18 16:46:52'),(56,4,8,'2025-08-18 16:46:52'),(57,4,10,'2025-08-18 16:46:52'),(58,4,19,'2025-08-18 16:46:52'),(59,4,18,'2025-08-18 16:46:52'),(60,4,16,'2025-08-18 16:46:52'),(61,5,1,'2025-08-18 16:46:52'),(62,5,8,'2025-08-18 16:46:52'),(63,5,12,'2025-08-18 16:46:52'),(64,5,14,'2025-08-18 16:46:52'),(65,5,16,'2025-08-18 16:46:52'),(66,5,18,'2025-08-18 16:46:52'),(67,5,20,'2025-08-18 16:46:52'),(68,1,24,'2025-08-20 13:20:53'),(69,1,25,'2025-08-20 13:20:53'),(70,1,26,'2025-08-20 13:20:53'),(71,1,27,'2025-08-20 13:20:53'),(72,2,24,'2025-08-20 13:30:42'),(73,2,25,'2025-08-20 13:30:42'),(74,2,23,'2025-08-20 13:33:38'),(156,6,19,'2025-08-21 05:53:05'),(157,6,18,'2025-08-21 05:53:05'),(158,6,9,'2025-08-21 05:53:05'),(159,6,11,'2025-08-21 05:53:05'),(160,6,17,'2025-08-21 05:53:05'),(161,6,10,'2025-08-21 05:53:05'),(162,6,13,'2025-08-21 05:53:05'),(163,6,15,'2025-08-21 05:53:05'),(164,6,16,'2025-08-21 05:53:05'),(165,6,8,'2025-08-21 05:53:05'),(166,6,12,'2025-08-21 05:53:05'),(167,6,14,'2025-08-21 05:53:05'),(168,6,1,'2025-08-21 05:53:05'),(169,6,21,'2025-08-21 05:53:05'),(170,6,20,'2025-08-21 05:53:05'),(171,6,25,'2025-08-21 05:53:05'),(172,6,26,'2025-08-21 05:53:05'),(173,6,23,'2025-08-21 05:53:05'),(174,6,27,'2025-08-21 05:53:05'),(175,6,24,'2025-08-21 05:53:05'),(176,6,22,'2025-08-21 05:53:05'),(177,6,3,'2025-08-21 05:53:05'),(178,6,5,'2025-08-21 05:53:05'),(179,6,4,'2025-08-21 05:53:05'),(180,6,7,'2025-08-21 05:53:05'),(181,6,6,'2025-08-21 05:53:05'),(182,6,2,'2025-08-21 05:53:05');
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `display_name` varchar(100) NOT NULL,
  `description` text,
  `is_system` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'super_admin','Super Administrator','Full system access',1,'2025-08-18 16:46:52','2025-08-18 16:46:52'),(2,'admin','Administrator','General administrative access',1,'2025-08-18 16:46:52','2025-08-18 16:46:52'),(3,'editor','Content Editor','Content management access',1,'2025-08-18 16:46:52','2025-08-18 16:46:52'),(4,'moderator','Moderator','Basic content and communication access',1,'2025-08-18 16:46:52','2025-08-18 16:46:52'),(5,'viewer','Viewer','Read-only access',1,'2025-08-18 16:46:52','2025-08-18 16:46:52'),(6,'dave','mini','mini admin',0,'2025-08-21 05:43:58','2025-08-21 05:45:09');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `services`
--

DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `services` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `icon_class` varchar(50) NOT NULL,
  `display_order` int DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `services`
--

LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` VALUES (1,'Educational Support','We provide educational support to empower people with disabilities, children, and women with special needs, fostering inclusion and opportunities.','fa-solid fa-user-graduate',1),(2,'Health And Wellness','We empower people with disabilities, children, and women with special needs through dedicated health and wellness programs.','fa-solid fa-user-doctor',2),(3,'Community Engagement','We support people with disabilities, children, and women with special needs through community engagement, and advocating for their rights.','fa-solid fa-wheelchair',3),(4,'Advocacy And Legal Aid','Our organization empowers people with disabilities, children, and women with special needs by ensuring their rights are protected and fostering equality.','fa-solid fa-scale-balanced',4),(5,'Employment Assistance','Sauti Yetu Foundation empowers people with disabilities, children, and women with special needs through tailored employment assistance programs, fostering inclusion.','fa-solid fa-user-tie',5),(6,'Collaboration','Sauti Yetu Foundation builds impactful partnerships to empower people with disabilities, children, and women with special needs through tailored support.','fa-regular fa-handshake',6);
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(255) NOT NULL,
  `setting_value` text,
  `description` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'site_name','Sautiyetu Foundation','Website name','2025-08-20 13:33:08','2025-08-20 13:33:08'),(2,'site_email','info@sautiyetufoundation.org','Contact email','2025-08-20 13:33:08','2025-08-20 13:33:08'),(3,'site_phone','+1234567890','Contact phone','2025-08-20 13:33:08','2025-08-20 13:33:08'),(4,'maintenance_mode','0','Maintenance mode (0=off, 1=on)','2025-08-20 13:33:08','2025-08-20 13:33:08'),(5,'backup_retention_days','30','Number of days to keep backups','2025-08-20 13:33:08','2025-08-20 13:33:08');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_settings`
--

DROP TABLE IF EXISTS `site_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` longtext,
  `setting_type` enum('text','textarea','number','email','url','color','file','boolean') DEFAULT 'text',
  `category` varchar(50) DEFAULT 'general',
  `display_name` varchar(255) NOT NULL,
  `description` text,
  `is_required` tinyint(1) DEFAULT '0',
  `sort_order` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `idx_category` (`category`),
  KEY `idx_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_settings`
--

LOCK TABLES `site_settings` WRITE;
/*!40000 ALTER TABLE `site_settings` DISABLE KEYS */;
INSERT INTO `site_settings` VALUES (1,'site_name','Sauti Yetu Foundation','text','general','Site Name','The name of your organization/website',1,1,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(2,'site_tagline','Empowering Communities, Transforming Lives','text','general','Site Tagline','A brief description or slogan for your site',0,2,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(3,'site_description','Sauti Yetu Foundation is dedicated to empowering communities through education, healthcare, and sustainable development programs.','textarea','general','Site Description','Full description of your organization for SEO and about pages',0,3,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(4,'admin_email','admin@sautiyetu.org','email','general','Admin Email','Primary email address for admin notifications',1,4,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(5,'contact_email','info@sautiyetu.org','email','general','Contact Email','Public contact email address',1,5,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(6,'site_phone','+254 700 000 000','text','general','Contact Phone','Primary phone number',0,6,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(7,'site_address','Dododma, Tanzania','textarea','general','Organization Address','Physical address of your organization',0,7,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(8,'primary_color','#667eea','color','branding','Primary Color','Main brand color used across the website',0,10,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(9,'secondary_color','#764ba2','color','branding','Secondary Color','Secondary brand color for accents',0,11,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(10,'logo_url','1755760386_sylogo1.png','file','branding','Logo URL','Path to your organization logo',0,12,'2025-08-18 17:20:21','2025-08-21 07:13:06'),(11,'favicon_url','1755760533_sylogo1.png','file','branding','Favicon URL','Path to your site favicon',0,13,'2025-08-18 17:20:21','2025-08-21 07:15:33'),(12,'facebook_url','','url','social','Facebook URL','Your Facebook page URL',0,20,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(13,'twitter_url','','url','social','Twitter URL','Your Twitter profile URL',0,21,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(14,'instagram_url','','url','social','Instagram URL','Your Instagram profile URL',0,22,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(15,'linkedin_url','','url','social','LinkedIn URL','Your LinkedIn page URL',0,23,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(16,'youtube_url','','url','social','YouTube URL','Your YouTube channel URL',0,24,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(17,'smtp_host','','text','email','SMTP Host','Email server hostname',0,30,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(18,'smtp_port','587','number','email','SMTP Port','Email server port (usually 587 or 465)',0,31,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(19,'smtp_username','','text','email','SMTP Username','Email server username',0,32,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(20,'smtp_password','','text','email','SMTP Password','Email server password',0,33,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(21,'smtp_encryption','tls','text','email','SMTP Encryption','Email encryption type (tls/ssl)',0,34,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(22,'meta_keywords','foundation, charity, community, Kenya, development','textarea','seo','Meta Keywords','Default keywords for SEO',0,40,'2025-08-18 17:20:21','2025-08-21 07:17:27'),(23,'google_analytics_id','','text','seo','Google Analytics ID','Google Analytics tracking ID',0,41,'2025-08-18 17:20:22','2025-08-21 07:17:27'),(24,'facebook_pixel_id','','text','seo','Facebook Pixel ID','Facebook Pixel tracking ID',0,42,'2025-08-18 17:20:22','2025-08-21 07:17:27'),(25,'enable_recaptcha','false','boolean','security','Enable reCAPTCHA','Enable Google reCAPTCHA on contact forms',0,50,'2025-08-18 17:20:22','2025-08-21 07:17:27'),(26,'recaptcha_site_key','','text','security','reCAPTCHA Site Key','Google reCAPTCHA site key',0,51,'2025-08-18 17:20:22','2025-08-21 07:17:27'),(27,'recaptcha_secret_key','','text','security','reCAPTCHA Secret Key','Google reCAPTCHA secret key',0,52,'2025-08-18 17:20:22','2025-08-21 07:17:27'),(28,'enable_donations','true','boolean','features','Enable Donations','Show donation functionality on website',0,60,'2025-08-18 17:20:22','2025-08-21 07:17:27'),(29,'enable_newsletter','true','boolean','features','Enable Newsletter','Show newsletter signup forms',0,61,'2025-08-18 17:20:22','2025-08-21 07:17:27'),(30,'enable_contact_form','true','boolean','features','Enable Contact Form','Show contact forms',0,62,'2025-08-18 17:20:22','2025-08-21 07:17:27'),(31,'maintenance_mode','false','boolean','features','Maintenance Mode','Put website in maintenance mode',0,63,'2025-08-18 17:20:22','2025-08-21 07:17:27');
/*!40000 ALTER TABLE `site_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sliders`
--

DROP TABLE IF EXISTS `sliders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sliders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `image_path` varchar(255) NOT NULL,
  `title` varchar(100) NOT NULL,
  `subtitle` varchar(255) NOT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  `display_order` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sliders`
--

LOCK TABLES `sliders` WRITE;
/*!40000 ALTER TABLE `sliders` DISABLE KEYS */;
INSERT INTO `sliders` VALUES (1,'gallery/1.jpg','Let\'s Build The Better World Together','Sisi Ndio Sauti Yao',1,1,'2025-08-18 13:50:43'),(2,'gallery/2.jpg','Let\'s Bring Hope To Children','Sisi Ndio Sauti Yao',1,2,'2025-08-18 13:50:43');
/*!40000 ALTER TABLE `sliders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `statistics`
--

DROP TABLE IF EXISTS `statistics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `statistics` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `value` int NOT NULL,
  `suffix` varchar(10) DEFAULT '+',
  `description` varchar(100) NOT NULL,
  `display_order` int DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `statistics`
--

LOCK TABLES `statistics` WRITE;
/*!40000 ALTER TABLE `statistics` DISABLE KEYS */;
INSERT INTO `statistics` VALUES (1,'Students',5000,'+','Students',1),(2,'Schools',200,'+','Schools',2),(3,'Individuals',3000,'+','Individuals',3),(4,'Families',2000,'+','Families',4);
/*!40000 ALTER TABLE `statistics` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_members`
--

DROP TABLE IF EXISTS `team_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_members` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `position` varchar(255) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `bio` text,
  `department` varchar(100) DEFAULT NULL,
  `display_order` int DEFAULT '0',
  `is_active` tinyint(1) DEFAULT '1',
  `facebook_url` varchar(255) DEFAULT NULL,
  `instagram_url` varchar(255) DEFAULT NULL,
  `linkedin_url` varchar(255) DEFAULT NULL,
  `twitter_url` varchar(255) DEFAULT NULL,
  `youtube_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_members`
--

LOCK TABLES `team_members` WRITE;
/*!40000 ALTER TABLE `team_members` DISABLE KEYS */;
INSERT INTO `team_members` VALUES (1,'Hon. Hajjat Riziki','Org. Chairperson','mheshimiwa.jpg',NULL,'leadership',1,1,'#','https://www.instagram.com/sautiyetufoundation?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==',NULL,NULL,'https://youtube.com/@sautiyetutv8889?si=q_daZKMy4vfrOEBg','2025-08-18 13:50:44'),(2,'Mathew Kiondo','Board Chairperson','Mathew Kiondo.jpg',NULL,'leadership',2,1,'#','https://www.instagram.com/sautiyetufoundation?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==',NULL,NULL,'https://youtube.com/@sautiyetutv8889?si=q_daZKMy4vfrOEBg','2025-08-18 13:50:44'),(3,'Issa Kambi','Director','director1.jpg',NULL,'leadership',3,1,'#','https://www.instagram.com/sautiyetufoundation?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==',NULL,NULL,'https://youtube.com/@sautiyetutv8889?si=q_daZKMy4vfrOEBg','2025-08-18 13:50:44'),(4,'Tatu Hussein','Field Officer','Tatu Hussein Mwangu.jpg',NULL,'leadership',4,1,'#','https://www.instagram.com/sautiyetufoundation?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==',NULL,NULL,'https://youtube.com/@sautiyetutv8889?si=q_daZKMy4vfrOEBg','2025-08-18 13:50:44'),(5,'Raphael Mabula','Human Resources','RAPHAEL  MABULA  PHILIPO.jpg',NULL,'management',5,1,'#','https://www.instagram.com/sautiyetufoundation?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==',NULL,NULL,'https://youtube.com/@sautiyetutv8889?si=q_daZKMy4vfrOEBg','2025-08-18 13:50:44'),(6,'Brent Charles','Finance Manager','Brent mwenezi Charles.jpg',NULL,'management',6,1,'#','https://www.instagram.com/sautiyetufoundation?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==',NULL,NULL,'https://youtube.com/@sautiyetutv8889?si=q_daZKMy4vfrOEBg','2025-08-18 13:50:44'),(7,'Abdallah Bakari','Advocacy Manager','Abdallah Bakari.jpg',NULL,'management',7,1,'#','https://www.instagram.com/sautiyetufoundation?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==',NULL,NULL,'https://youtube.com/@sautiyetutv8889?si=q_daZKMy4vfrOEBg','2025-08-18 13:50:44'),(8,'Imman Hussein','Livelihood Manager','Imman Hussein.jpg',NULL,'management',8,1,'#','https://www.instagram.com/sautiyetufoundation?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==',NULL,NULL,'https://youtube.com/@sautiyetutv8889?si=q_daZKMy4vfrOEBg','2025-08-18 13:50:44'),(9,'Behasnat Mussa','Secretary','BEHASNAT MUSSA.jpg',NULL,'staff',9,1,'#','https://www.instagram.com/sautiyetufoundation?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==',NULL,NULL,'https://youtube.com/@sautiyetutv8889?si=q_daZKMy4vfrOEBg','2025-08-18 13:50:44'),(10,'Mussa Ramadhan','Public Relation Officer','MUSSA RAMADHAN.png',NULL,'staff',10,1,'#','https://www.instagram.com/sautiyetufoundation?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==',NULL,NULL,'https://youtube.com/@sautiyetutv8889?si=q_daZKMy4vfrOEBg','2025-08-18 13:50:44'),(11,'Kambi Seleman','Public Relation Officer','Kambi.jpg',NULL,'staff',11,1,'#','https://www.instagram.com/sautiyetufoundation?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==',NULL,NULL,'https://youtube.com/@sautiyetutv8889?si=q_daZKMy4vfrOEBg','2025-08-18 13:50:44');
/*!40000 ALTER TABLE `team_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `team_page`
--

DROP TABLE IF EXISTS `team_page`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `team_page` (
  `id` int NOT NULL AUTO_INCREMENT,
  `page_title` varchar(255) NOT NULL,
  `header_title` varchar(255) NOT NULL,
  `header_content` text NOT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `team_page`
--

LOCK TABLES `team_page` WRITE;
/*!40000 ALTER TABLE `team_page` DISABLE KEYS */;
INSERT INTO `team_page` VALUES (1,'Sauti Yetu Foundation - Our Team','The People Behind Our Mission','Our team brings a wealth of experience and dedication to every program we offer. We are passionate about supporting individuals with special needs and ensuring they receive the care, respect, and opportunities they deserve. With strong expertise in areas like education, health, legal aid, and employment support, we work closely with communities to provide practical solutions that make a real difference. Our commitment goes beyond service delivery, we advocate for the rights and inclusion of people with special needs in all aspects of life, helping to build a society where everyone is valued and empowered to reach their full potential.','2025-08-18 13:50:44');
/*!40000 ALTER TABLE `team_page` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_roles`
--

DROP TABLE IF EXISTS `user_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_roles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `role_id` int NOT NULL,
  `assigned_by` int DEFAULT NULL,
  `assigned_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_role` (`user_id`,`role_id`),
  KEY `role_id` (`role_id`),
  KEY `assigned_by` (`assigned_by`),
  CONSTRAINT `user_roles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_roles_ibfk_2` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_roles_ibfk_3` FOREIGN KEY (`assigned_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_roles`
--

LOCK TABLES `user_roles` WRITE;
/*!40000 ALTER TABLE `user_roles` DISABLE KEYS */;
INSERT INTO `user_roles` VALUES (3,1,2,NULL,'2025-08-20 12:09:45'),(4,3,1,NULL,'2025-08-20 12:09:45');
/*!40000 ALTER TABLE `user_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `role` enum('admin','editor','viewer') DEFAULT 'viewer',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'sauti_yetu_foundation'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-08-21 12:21:14
