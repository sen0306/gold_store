-- Gold Store tables. Made from the real database with:
--   mysqldump -u root --no-data --skip-add-drop-table --skip-comments --skip-dump-date gold_store
-- (AUTO_INCREMENT counters removed). It has no DROP TABLE, so running it on a database
-- that already has these tables stops with an error instead of deleting anything.
-- New computer: see "Setting up on a new computer" in CODE_NOTES.txt.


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
CREATE TABLE `benefit` (
  `tier_id` int(11) NOT NULL,
  `discount_percent` decimal(5,2) NOT NULL,
  PRIMARY KEY (`tier_id`),
  CONSTRAINT `benefit_ibfk_1` FOREIGN KEY (`tier_id`) REFERENCES `tier` (`tier_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `branch` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `branch_id` varchar(10) NOT NULL,
  `branch_name` varchar(255) NOT NULL,
  `type_id` int(11) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_delete` tinyint(1) NOT NULL DEFAULT 0,
  `markup_percent` decimal(5,2) NOT NULL,
  `buy_discount_percent` decimal(5,2) NOT NULL DEFAULT 5.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `branch_id` (`branch_id`),
  UNIQUE KEY `branch_name` (`branch_name`),
  KEY `type_id` (`type_id`),
  CONSTRAINT `branch_ibfk_1` FOREIGN KEY (`type_id`) REFERENCES `branch_type` (`type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `branch_type` (
  `type_id` int(11) NOT NULL AUTO_INCREMENT,
  `type_name` varchar(10) NOT NULL,
  PRIMARY KEY (`type_id`),
  UNIQUE KEY `type_name` (`type_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `history` (
  `history_id` int(11) NOT NULL AUTO_INCREMENT,
  `publish_id` int(11) NOT NULL,
  `UID` char(14) NOT NULL,
  `buy_rate` decimal(10,2) NOT NULL,
  `sell_rate` decimal(10,2) NOT NULL,
  `branch_id` varchar(10) NOT NULL,
  `published_at` datetime NOT NULL,
  `purity_id` int(11) NOT NULL,
  `markup_percent` decimal(5,2) NOT NULL,
  PRIMARY KEY (`history_id`),
  KEY `publish_id` (`publish_id`),
  KEY `UID` (`UID`),
  KEY `branch_id` (`branch_id`),
  KEY `purity_id` (`purity_id`),
  CONSTRAINT `history_ibfk_1` FOREIGN KEY (`publish_id`) REFERENCES `publish` (`publish_id`),
  CONSTRAINT `history_ibfk_2` FOREIGN KEY (`UID`) REFERENCES `user` (`UID`),
  CONSTRAINT `history_ibfk_3` FOREIGN KEY (`branch_id`) REFERENCES `branch` (`branch_id`),
  CONSTRAINT `history_ibfk_4` FOREIGN KEY (`purity_id`) REFERENCES `purity` (`purity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product` (
  `product_code` int(11) NOT NULL AUTO_INCREMENT,
  `product_type` varchar(10) NOT NULL,
  `product_name` varchar(60) NOT NULL,
  `weight` decimal(10,2) NOT NULL,
  `purity_id` int(11) NOT NULL,
  `product_sku` varchar(255) NOT NULL,
  PRIMARY KEY (`product_code`),
  UNIQUE KEY `product_sku` (`product_sku`),
  UNIQUE KEY `product_type` (`product_type`,`weight`,`purity_id`),
  KEY `purity_id` (`purity_id`),
  CONSTRAINT `product_ibfk_1` FOREIGN KEY (`purity_id`) REFERENCES `purity` (`purity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `publish` (
  `publish_id` int(11) NOT NULL AUTO_INCREMENT,
  `published_at` datetime NOT NULL DEFAULT current_timestamp(),
  `UID` char(14) NOT NULL,
  `buy_rate` decimal(10,2) NOT NULL,
  `sell_rate` decimal(10,2) NOT NULL,
  `branch_id` varchar(10) NOT NULL,
  `purity_id` int(11) NOT NULL,
  `markup_percent` decimal(5,2) NOT NULL,
  PRIMARY KEY (`publish_id`),
  UNIQUE KEY `branch_id` (`branch_id`,`purity_id`),
  KEY `UID` (`UID`),
  KEY `purity_id` (`purity_id`),
  CONSTRAINT `publish_ibfk_1` FOREIGN KEY (`UID`) REFERENCES `user` (`UID`),
  CONSTRAINT `publish_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `branch` (`branch_id`),
  CONSTRAINT `publish_ibfk_3` FOREIGN KEY (`purity_id`) REFERENCES `purity` (`purity_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purity` (
  `purity_id` int(11) NOT NULL AUTO_INCREMENT,
  `purity_name` varchar(10) NOT NULL,
  `karat` int(11) NOT NULL,
  `purity_percent` decimal(5,2) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`purity_id`),
  UNIQUE KEY `purity_name` (`purity_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role` (
  `role_id` int(11) NOT NULL AUTO_INCREMENT,
  `role_name` varchar(10) NOT NULL,
  `role_key` char(14) NOT NULL,
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `role_name` (`role_name`),
  UNIQUE KEY `role_key` (`role_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spot_price` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `spot_price` decimal(10,2) NOT NULL,
  `created_by` char(14) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `spot_price_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `user` (`UID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subscribe` (
  `subscribe_id` int(11) NOT NULL AUTO_INCREMENT,
  `branch_id` varchar(10) NOT NULL,
  `purity_id` int(11) NOT NULL,
  `publish_id` int(11) NOT NULL,
  `buy_rate` decimal(10,2) NOT NULL,
  `sell_rate` decimal(10,2) NOT NULL,
  `published_at` datetime NOT NULL,
  `subscribed_at` datetime NOT NULL,
  `UID` char(14) NOT NULL,
  PRIMARY KEY (`subscribe_id`),
  KEY `branch_time` (`branch_id`,`subscribed_at`),
  KEY `purity_id` (`purity_id`),
  KEY `publish_id` (`publish_id`),
  KEY `UID` (`UID`),
  CONSTRAINT `subscribe_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branch` (`branch_id`),
  CONSTRAINT `subscribe_ibfk_2` FOREIGN KEY (`purity_id`) REFERENCES `purity` (`purity_id`),
  CONSTRAINT `subscribe_ibfk_3` FOREIGN KEY (`publish_id`) REFERENCES `publish` (`publish_id`),
  CONSTRAINT `subscribe_ibfk_4` FOREIGN KEY (`UID`) REFERENCES `user` (`UID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tier` (
  `tier_id` int(11) NOT NULL AUTO_INCREMENT,
  `tier_name` varchar(10) NOT NULL,
  PRIMARY KEY (`tier_id`),
  UNIQUE KEY `tier_name` (`tier_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `password_hash` char(60) NOT NULL,
  `UID` char(14) NOT NULL,
  `is_active` timestamp NULL DEFAULT NULL,
  `is_delete` timestamp NULL DEFAULT NULL,
  `activation_string` char(64) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `UID` (`UID`),
  UNIQUE KEY `activation_string` (`activation_string`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_profile` (
  `uid` char(14) NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `tier_id` int(11) DEFAULT NULL,
  `branch_id` varchar(10) DEFAULT NULL,
  `staff_code` varchar(10) DEFAULT NULL,
  `role_key` char(14) NOT NULL,
  PRIMARY KEY (`uid`),
  UNIQUE KEY `staff_code` (`staff_code`),
  KEY `tier_id` (`tier_id`),
  KEY `branch_id` (`branch_id`),
  KEY `role_key` (`role_key`),
  CONSTRAINT `user_profile_ibfk_1` FOREIGN KEY (`uid`) REFERENCES `user` (`UID`),
  CONSTRAINT `user_profile_ibfk_2` FOREIGN KEY (`tier_id`) REFERENCES `tier` (`tier_id`),
  CONSTRAINT `user_profile_ibfk_3` FOREIGN KEY (`branch_id`) REFERENCES `branch` (`branch_id`),
  CONSTRAINT `user_profile_ibfk_4` FOREIGN KEY (`role_key`) REFERENCES `role` (`role_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

