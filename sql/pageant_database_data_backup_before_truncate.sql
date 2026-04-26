-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: pageant_database
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Dumping data for table `contestants`
--

LOCK TABLES `contestants` WRITE;
/*!40000 ALTER TABLE `contestants` DISABLE KEYS */;
INSERT INTO `contestants` VALUES (1,1,1,'Angela Marie Santos','Angel',21,'Manila City',NULL,NULL,NULL,NULL,NULL,'2026-03-26 01:40:29'),(2,1,2,'Bianca Louise Reyes','Bia',22,'Quezon City',NULL,NULL,NULL,NULL,NULL,'2026-03-26 01:41:42'),(3,1,3,'Carla Denise Villanueva','Carla',20,'Cebu City',NULL,NULL,NULL,NULL,NULL,'2026-03-26 01:42:42'),(4,1,4,'Danielle Rose Cruz','Dani',23,'Davao City',NULL,NULL,NULL,NULL,NULL,'2026-03-26 01:43:18'),(5,1,5,'Erica Joy Mendoza','Eri',21,'Baguio City',NULL,NULL,NULL,NULL,NULL,'2026-03-26 01:43:56'),(6,2,1,'dsfs','s3',3,'dsfa',NULL,NULL,NULL,NULL,NULL,'2026-03-27 01:25:01'),(7,2,3,'dsfd','dsf',3,'sfdf',NULL,NULL,NULL,NULL,NULL,'2026-03-27 01:25:06'),(8,3,1,'fasdfads','asdfasf',3,'asfaf',NULL,NULL,NULL,NULL,NULL,'2026-03-27 02:30:31'),(9,3,2,'fadsf','asf',3,'fsaf',NULL,NULL,NULL,NULL,NULL,'2026-03-27 02:30:43'),(10,4,1,'g','dg',3,'fgs',NULL,NULL,NULL,NULL,NULL,'2026-03-27 03:22:14'),(11,4,2,'gsdfg','dfg',4,'dsfg',NULL,NULL,NULL,NULL,NULL,'2026-03-27 03:22:20'),(12,5,1,'sdfafax','asaea',32,'sdf',NULL,NULL,NULL,NULL,NULL,'2026-03-28 09:15:03'),(13,5,2,'asdfadsf','sadfea',32,'asdfadf',NULL,NULL,NULL,NULL,NULL,'2026-03-28 09:15:09'),(14,6,1,'fdasf','sdfsad',32,'sadfads','uploads/contestants/contestant_69d50c22d7b935.68028134.jpg','sdfadsf','sfdadssd','fdsaf','asdfadsf','2026-04-07 13:52:34'),(15,6,2,'dsfad','sdfdsaf',23,'sdfads','uploads/contestants/contestant_69d50c36046fc9.04221733.jpg','sdfa','sdfadsf','gsda','sdfad','2026-04-07 13:52:54'),(16,8,1,'dfafadsf','qwe',32,'qwe',NULL,'sdfdas','qwe','sfda','sdfasdf','2026-04-22 12:47:37'),(18,8,2,'sdaf','sdfa',32,'sdf',NULL,'sfa','sfda','sfad','sdfa','2026-04-22 12:48:20');
/*!40000 ALTER TABLE `contestants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `criteria`
--

LOCK TABLES `criteria` WRITE;
/*!40000 ALTER TABLE `criteria` DISABLE KEYS */;
INSERT INTO `criteria` VALUES (1,1,'Production Number',30.00),(2,1,'Swimwear',30.00),(3,1,'Evening Gown',40.00),(4,2,'Beauty',50.00),(5,2,'Brain (Q&A)',50.00),(6,3,'fsdafa',100.00),(7,4,'adfasdfa',100.00),(8,5,'adsfaedf',100.00),(9,6,'afdsfase',100.00),(10,7,'fasdfae',100.00),(11,8,'afasdfeas',100.00),(12,9,'sadfeasdf',100.00),(13,10,'dfgsdfg',100.00),(14,11,'beauty',100.00),(15,12,'brain',100.00);
/*!40000 ALTER TABLE `criteria` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `final_results`
--

LOCK TABLES `final_results` WRITE;
/*!40000 ALTER TABLE `final_results` DISABLE KEYS */;
/*!40000 ALTER TABLE `final_results` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `judge_assignments`
--

LOCK TABLES `judge_assignments` WRITE;
/*!40000 ALTER TABLE `judge_assignments` DISABLE KEYS */;
INSERT INTO `judge_assignments` VALUES (1,2,1,'2026-03-26 02:49:10'),(3,3,1,'2026-03-26 02:50:43'),(4,4,1,'2026-03-26 03:01:07'),(5,5,2,'2026-03-27 01:25:17'),(8,7,3,'2026-03-27 02:31:09'),(9,8,3,'2026-03-27 02:31:32'),(10,9,4,'2026-03-27 03:23:27'),(11,7,5,'2026-03-28 09:15:32'),(12,10,6,'2026-04-07 13:53:52'),(14,12,7,'2026-04-08 05:32:30'),(15,14,8,'2026-04-22 12:49:13');
/*!40000 ALTER TABLE `judge_assignments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `judge_scores`
--

LOCK TABLES `judge_scores` WRITE;
/*!40000 ALTER TABLE `judge_scores` DISABLE KEYS */;
INSERT INTO `judge_scores` VALUES (1,1,1,1,1,2,9.00,'2026-03-26 03:32:43'),(2,1,1,2,1,2,7.00,'2026-03-26 03:32:43'),(3,1,1,3,1,2,8.00,'2026-03-26 03:32:43'),(4,1,1,1,2,2,10.00,'2026-03-26 03:33:06'),(5,1,1,2,2,2,8.00,'2026-03-26 03:33:06'),(6,1,1,3,2,2,6.00,'2026-03-26 03:33:06'),(7,1,1,1,3,2,8.00,'2026-03-26 03:33:15'),(8,1,1,2,3,2,8.00,'2026-03-26 03:33:15'),(9,1,1,3,3,2,8.00,'2026-03-26 03:33:15'),(10,1,1,1,4,2,8.00,'2026-03-26 03:33:27'),(11,1,1,2,4,2,5.00,'2026-03-26 03:33:27'),(12,1,1,3,4,2,5.00,'2026-03-26 03:33:27'),(13,1,1,1,5,2,5.00,'2026-03-26 03:33:45'),(14,1,1,2,5,2,6.00,'2026-03-26 03:33:45'),(15,1,1,3,5,2,6.00,'2026-03-26 03:33:45'),(16,1,2,4,1,2,7.00,'2026-03-26 05:19:24'),(17,1,2,5,1,2,9.00,'2026-03-26 05:19:24'),(18,1,2,4,2,2,8.00,'2026-03-26 05:19:32'),(19,1,2,5,2,2,9.00,'2026-03-26 05:19:32'),(20,1,2,4,3,2,8.00,'2026-03-26 05:19:40'),(21,1,2,5,3,2,8.00,'2026-03-26 05:19:40'),(22,1,2,4,4,2,9.00,'2026-03-26 05:19:49'),(23,1,2,5,4,2,9.00,'2026-03-26 05:19:49'),(24,1,2,4,5,2,10.00,'2026-03-26 05:20:00'),(25,1,2,5,5,2,10.00,'2026-03-26 05:20:00'),(26,1,1,1,1,3,8.00,'2026-03-26 05:23:31'),(27,1,1,2,1,3,7.00,'2026-03-26 05:23:31'),(28,1,1,3,1,3,8.00,'2026-03-26 05:23:31'),(29,1,1,1,2,3,9.00,'2026-03-26 05:23:39'),(30,1,1,2,2,3,7.00,'2026-03-26 05:23:39'),(31,1,1,3,2,3,8.00,'2026-03-26 05:23:39'),(32,1,1,1,3,3,9.00,'2026-03-26 05:23:44'),(33,1,1,2,3,3,8.00,'2026-03-26 05:23:44'),(34,1,1,3,3,3,9.00,'2026-03-26 05:23:44'),(35,1,1,1,4,3,9.00,'2026-03-26 05:23:49'),(36,1,1,2,4,3,9.00,'2026-03-26 05:23:49'),(37,1,1,3,4,3,9.00,'2026-03-26 05:23:49'),(38,1,1,1,5,3,9.00,'2026-03-26 05:24:01'),(39,1,1,2,5,3,8.00,'2026-03-26 05:24:01'),(40,1,1,3,5,3,8.00,'2026-03-26 05:24:01'),(41,1,2,4,1,3,8.00,'2026-03-26 05:27:56'),(42,1,2,5,1,3,9.00,'2026-03-26 05:27:56'),(43,1,2,4,2,3,9.00,'2026-03-26 05:28:03'),(44,1,2,5,2,3,8.00,'2026-03-26 05:28:03'),(45,1,2,4,3,3,7.00,'2026-03-26 05:28:13'),(46,1,2,5,3,3,7.00,'2026-03-26 05:28:13'),(47,1,2,4,4,3,8.00,'2026-03-26 05:28:17'),(48,1,2,5,4,3,8.00,'2026-03-26 05:28:17'),(49,1,2,4,5,3,8.00,'2026-03-26 05:28:24'),(50,1,2,5,5,3,8.00,'2026-03-26 05:28:24'),(51,1,1,1,1,4,8.00,'2026-03-26 05:29:20'),(52,1,1,2,1,4,7.00,'2026-03-26 05:29:20'),(53,1,1,3,1,4,6.00,'2026-03-26 05:29:20'),(54,1,1,1,2,4,6.00,'2026-03-26 05:29:25'),(55,1,1,2,2,4,6.00,'2026-03-26 05:29:25'),(56,1,1,3,2,4,5.00,'2026-03-26 05:29:25'),(57,1,1,1,3,4,7.00,'2026-03-26 05:29:29'),(58,1,1,2,3,4,7.00,'2026-03-26 05:29:29'),(59,1,1,3,3,4,7.00,'2026-03-26 05:29:29'),(60,1,1,1,4,4,8.00,'2026-03-26 05:29:35'),(61,1,1,2,4,4,8.00,'2026-03-26 05:29:35'),(62,1,1,3,4,4,8.00,'2026-03-26 05:29:35'),(63,1,1,1,5,4,9.00,'2026-03-26 05:29:39'),(64,1,1,2,5,4,8.00,'2026-03-26 05:29:39'),(65,1,1,3,5,4,7.00,'2026-03-26 05:29:39'),(66,1,2,4,1,4,3.00,'2026-03-26 05:31:42'),(67,1,2,5,1,4,4.00,'2026-03-26 05:31:42'),(68,1,2,4,3,4,5.00,'2026-03-26 05:31:50'),(69,1,2,5,3,4,6.00,'2026-03-26 05:31:50'),(70,1,2,4,2,4,6.00,'2026-03-26 05:31:57'),(71,1,2,5,2,4,6.00,'2026-03-26 05:31:57'),(72,1,2,4,4,4,6.00,'2026-03-26 05:32:02'),(73,1,2,5,4,4,6.00,'2026-03-26 05:32:02'),(74,1,2,4,5,4,4.00,'2026-03-26 05:32:06'),(75,1,2,5,5,4,5.00,'2026-03-26 05:32:06'),(76,3,4,7,8,8,10.00,'2026-03-27 02:36:08'),(77,3,4,7,9,8,9.00,'2026-03-27 02:36:12'),(78,3,4,7,8,7,9.00,'2026-03-27 02:39:27'),(79,3,4,7,9,7,8.00,'2026-03-27 02:39:36'),(80,3,5,8,8,7,6.77,'2026-03-27 02:45:33'),(81,3,5,8,9,7,7.70,'2026-03-27 02:45:41'),(82,3,5,8,8,8,9.50,'2026-03-27 02:57:29'),(83,3,5,8,9,8,2.20,'2026-03-27 02:57:38'),(84,4,6,9,10,9,8.00,'2026-03-27 03:25:11'),(85,4,6,9,11,9,10.00,'2026-03-27 03:25:21'),(86,4,7,10,10,9,7.00,'2026-03-27 03:26:08'),(87,4,7,10,11,9,7.90,'2026-03-27 03:26:15'),(88,5,8,11,12,7,7.40,'2026-03-30 12:08:29'),(89,5,8,11,13,7,6.60,'2026-03-30 12:08:43'),(90,5,9,12,12,7,10.00,'2026-04-09 08:17:09'),(91,8,11,14,16,14,4.60,'2026-04-22 12:54:50'),(92,8,11,14,18,14,7.80,'2026-04-22 12:55:41'),(93,8,12,15,16,14,9.00,'2026-04-22 13:03:58'),(94,8,12,15,18,14,8.00,'2026-04-22 13:04:15');
/*!40000 ALTER TABLE `judge_scores` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `organizer_notifications`
--

LOCK TABLES `organizer_notifications` WRITE;
/*!40000 ALTER TABLE `organizer_notifications` DISABLE KEYS */;
INSERT INTO `organizer_notifications` VALUES (1,13,'setup','Finish setting up qwer','This pageant still needs contestants, judges, rounds, criteria before judging can run smoothly.','../html/pageant-dashboard.php?pageant_id=8','setup_incomplete_8',1,NULL,'2026-04-22 12:45:55'),(3,13,'publication','Publication is available for qwer','Your pageant is finished. You can now publish the final results from the pageant dashboard.','../html/pageant-dashboard.php?pageant_id=8','publication_available_8',1,'2026-04-22 21:11:19','2026-04-22 13:11:14'),(4,13,'certificate','Certificates generated for qwer','Your judge certificate PDFs are ready and the certificate links were sent to your Gmail.','../certificates/pageant-8/gsdfesa.pdf','certificates_generated_8_20260422151359',1,NULL,'2026-04-22 13:13:59');
/*!40000 ALTER TABLE `organizer_notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `organizer_password_reset_requests`
--

LOCK TABLES `organizer_password_reset_requests` WRITE;
/*!40000 ALTER TABLE `organizer_password_reset_requests` DISABLE KEYS */;
INSERT INTO `organizer_password_reset_requests` VALUES (1,13,'carmie','lorencebanos16@gmail.com','kay bati kog nawng','completed','last nani','2026-04-22 13:16:18','2026-04-22 21:17:32'),(2,13,'carmie','lorencebanos16@gmail.com','ehe','completed','','2026-04-22 13:37:18','2026-04-22 21:38:15');
/*!40000 ALTER TABLE `organizer_password_reset_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `otp_codes`
--

LOCK TABLES `otp_codes` WRITE;
/*!40000 ALTER TABLE `otp_codes` DISABLE KEYS */;
/*!40000 ALTER TABLE `otp_codes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `pageant_status`
--

LOCK TABLES `pageant_status` WRITE;
/*!40000 ALTER TABLE `pageant_status` DISABLE KEYS */;
INSERT INTO `pageant_status` VALUES (1,1,'completed',NULL,'2026-03-26 05:35:50'),(2,2,'completed',NULL,'2026-03-27 01:44:27'),(3,3,'stopped',5,'2026-03-27 02:57:38'),(4,4,'completed',7,'2026-03-27 07:04:16'),(5,5,'stopped',9,'2026-04-09 09:44:22'),(6,8,'completed',12,'2026-04-22 13:11:14');
/*!40000 ALTER TABLE `pageant_status` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `pageants`
--

LOCK TABLES `pageants` WRITE;
/*!40000 ALTER TABLE `pageants` DISABLE KEYS */;
INSERT INTO `pageants` VALUES (1,'Miss Lumina Festival 2026','2026-03-27','18:00:00',' Grand City Convention Center, Manila','Miss Lumina Festival 2026 is a prestigious cultural pageant celebrating beauty, intelligence, and community pride. The event showcases talented contestants representing different regions, highlighting elegance, confidence, and advocacy for social causes. This year’s theme focuses on empowerment and cultural heritage.\r\n','uploads/1774488990_images (2).jfif',1,'2026-03-26 01:36:30',1,'2026-03-26 13:35:57','{\"148.00\":[5,2]}',0),(2,'missjfjskdgfh','2026-03-28','09:25:00','fasdfea','fadfe','uploads/1774574679_large_Capture_21d71efb80.png',1,'2026-03-27 01:24:39',0,NULL,NULL,1),(3,'asdfasdfafaef','2026-04-01','10:32:00','sdafeasd','sdafeadfae','uploads/1774578618_6914816082b923c8cecb5fd4_3a2b3e2b31603bb361de0981d41c11fcf6e47c02.jpeg',1,'2026-03-27 02:30:18',0,NULL,NULL,1),(4,'afdsfajgntts','2026-04-23','01:22:00','sdafeasd','dgsdrg',NULL,1,'2026-03-27 03:22:05',0,NULL,NULL,1),(5,'samplee1','2026-03-29','17:16:00','fdsfeasdf','sdfafdsf','uploads/1774689292_large_Capture_21d71efb80.png',1,'2026-03-28 09:14:53',0,NULL,NULL,1),(6,'markie','2026-04-14','21:54:00','dasfas','adsfaae','uploads/1775569916_659075285_1447706163481063_7829652660397671787_n.jpg',1,'2026-04-07 13:51:56',0,NULL,NULL,1),(7,'sample','2026-04-10','22:03:00','svdadsf','fdsfsaffav','uploads/1775570420_660288175_1447705690147777_2398549605761345740_n.jpg',1,'2026-04-07 14:00:20',0,NULL,NULL,0),(8,'qwer','2026-04-23','22:45:00','1234','qewr','uploads/1776861955_0824d8de-ebad-4d7f-91bf-cf2fb5763a08.jpg',13,'2026-04-22 12:45:55',1,'2026-04-22 21:14:47','{\"0.00\":[16,18]}',0);
/*!40000 ALTER TABLE `pageants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `round_results`
--

LOCK TABLES `round_results` WRITE;
/*!40000 ALTER TABLE `round_results` DISABLE KEYS */;
/*!40000 ALTER TABLE `round_results` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `rounds`
--

LOCK TABLES `rounds` WRITE;
/*!40000 ALTER TABLE `rounds` DISABLE KEYS */;
INSERT INTO `rounds` VALUES (1,1,'Round 1',1,'2026-03-26 03:01:21',0,NULL),(2,1,'Round 2',2,'2026-03-26 03:04:30',0,NULL),(3,2,'Round 1',1,'2026-03-27 01:30:20',0,NULL),(4,3,'Round 1',1,'2026-03-27 02:31:43',0,NULL),(5,3,'Round 2',2,'2026-03-27 02:31:53',0,NULL),(6,4,'Round 1',1,'2026-03-27 03:24:18',0,NULL),(7,4,'Round 2',2,'2026-03-27 03:24:26',0,NULL),(8,5,'Round 1',1,'2026-03-28 09:15:53',0,NULL),(9,5,'Round 2',2,'2026-03-28 09:16:04',0,NULL),(10,6,'Round 1',1,'2026-04-07 13:54:16',0,NULL),(11,8,'Round 1',1,'2026-04-22 12:49:38',0,NULL),(12,8,'Round 2',2,'2026-04-22 12:50:09',0,NULL);
/*!40000 ALTER TABLE `rounds` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'geraldbanos','banosgerald@gmail.com','organizer',NULL,'2026-03-26 01:18:17',1,1,0),(2,'Michael Anthony Rivera','michael.rivera@gmail.com','judge','$2y$10$TqDXsMoq5PkMezMfGAZxBOX0Cmvm.ysduMxLGSvV.XhApDo5cRy56','2026-03-26 02:49:10',1,1,0),(3,'Sophia Claire Mendoza','sophia.mendoza@gmail.com','judge','$2y$10$Mz6lsyKMRJlYobR8pGW/tOqGXo7JHhoz623Gc6uvHjt6FajGVlsg6','2026-03-26 02:50:01',1,1,0),(4,'Daniel Joseph Cruz','daniel.cruz@gmail.com','judge','$2y$10$bbVSrNSLc9BC8BlIUqAbo.YTrb/atgEXUD/WJ5aV2aDJ2cjtKnbJy','2026-03-26 03:01:07',1,1,0),(5,'sdfsdf','fsdfe@gmail.com','judge','$2y$10$GdF7J2tAzdMOsSbxrYau8e2ybCKfmv.HA7lT1Ph7q4MI7A8D/8v16','2026-03-27 01:25:17',1,1,0),(6,'dsfadsfea@gmail.com','d@gmail.com','judge','$2y$10$beuXH6LM429KXAiH0XGlkO544Z8b9jHl8zJv2Ne3vUKK3joCnH1je','2026-03-27 01:30:04',1,1,0),(7,'1','1@gmail.com','judge','$2y$10$ZpySaRqC6bk0zu16ZC/peenlCLeNDT5zlMHU8OrOIWQ.u3LCCJiVW','2026-03-27 02:31:09',1,1,0),(8,'2','2@gmail.com','judge','$2y$10$a3bA/KSsVQl1M1DWyAi1teY4vXaJormlu1vhxjfHv8sHptAoEqeLq','2026-03-27 02:31:32',1,1,0),(9,'3@gmail.com','3@gmail.com','judge','$2y$10$jZ9MLaFYMvM8Wr5k9A/.re9/BuTuCSxmBgZi0noZOw8tgjko4L4aW','2026-03-27 03:23:27',1,1,0),(10,'markie','judges1@gmail.com','judge','$2y$10$BpR7al62OmZZuLkBcbs5qeffsJuD0wglqSPFSkMLrQQmbIKbrT8zu','2026-04-07 13:53:52',1,1,0),(11,'try','','judge','$2y$10$Mem2wEsu5ycrGfD14seqIOZRrPmENlCukYRnvGRUUb7G2WXSSZYpO','2026-04-08 05:32:09',1,1,0),(12,'tru','tru@gmail.com','judge','$2y$10$dxUJfFPSvYQxK0Z3Nvt4h.DuguIQm7doAi.XiSPEPHwBzfLD0zgqe','2026-04-08 05:32:30',1,1,0),(13,'carmie','lorencebanos16@gmail.com','organizer','$2y$10$tzR7RlId13FKK/yWpA1cU.SVb1Pqbz8ks3.KfwwX4Eb78EtL3JsSu','2026-04-22 12:24:35',1,1,0),(14,'gsdfesa','trying@gmail.com','judge','$2y$10$WT/HnpuMQfO.rXEiX1XUI..gcOMZpmirnouA59wJS1eE66O731QKS','2026-04-22 12:49:13',1,1,0);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-04-23  9:13:54
