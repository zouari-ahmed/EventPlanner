-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: eventplanner
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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
-- Table structure for table `categorie`
--

DROP TABLE IF EXISTS `categorie`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categorie` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(255) NOT NULL,
  `description` longtext DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categorie`
--

LOCK TABLES `categorie` WRITE;
/*!40000 ALTER TABLE `categorie` DISABLE KEYS */;
INSERT INTO `categorie` VALUES (2,'Conférence','Interventions d\'experts sur un thème, ouvertes à tous les étudiants'),(3,'Atelier','Séances pratiques en petits groupes pour apprendre un outil ou une technique.'),(4,'Compétition','Concours et hackathons entre étudiants ou équipes.'),(5,'Formation','Cycles de formation certifiante sur plusieurs séances.');
/*!40000 ALTER TABLE `categorie` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `doctrine_migration_versions`
--

DROP TABLE IF EXISTS `doctrine_migration_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `doctrine_migration_versions` (
  `version` varchar(191) NOT NULL,
  `executed_at` datetime DEFAULT NULL,
  `execution_time` int(11) DEFAULT NULL,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `doctrine_migration_versions`
--

LOCK TABLES `doctrine_migration_versions` WRITE;
/*!40000 ALTER TABLE `doctrine_migration_versions` DISABLE KEYS */;
INSERT INTO `doctrine_migration_versions` VALUES ('DoctrineMigrations\\Version20261130200803','2026-11-30 21:14:17',870),('DoctrineMigrations\\Version20261201213739','2026-12-01 22:38:45',159),('DoctrineMigrations\\Version20261202184635','2026-12-02 19:47:14',29);
/*!40000 ALTER TABLE `doctrine_migration_versions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `evenement`
--

DROP TABLE IF EXISTS `evenement`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evenement` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `titre` varchar(255) NOT NULL,
  `description` longtext NOT NULL,
  `date_debut` datetime NOT NULL,
  `date_fin` datetime NOT NULL,
  `lieu` varchar(255) NOT NULL,
  `capacite_max` int(11) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `categorie_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `IDX_B26681EBCF5E72D` (`categorie_id`),
  CONSTRAINT `FK_B26681EBCF5E72D` FOREIGN KEY (`categorie_id`) REFERENCES `categorie` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `evenement`
--

LOCK TABLES `evenement` WRITE;
/*!40000 ALTER TABLE `evenement` DISABLE KEYS */;
INSERT INTO `evenement` VALUES (2,'Conférence IA et Business','Une conférence sur l\'impact de l\'intelligence artificielle dans les entreprises tunisiennes, animée par des experts du secteur. Ouverte à tous les étudiants de l\'ISAAS.','2026-12-08 10:00:00','2026-12-08 12:00:00','Amphi A, ISAAS Sfax',50,'product-school-djicd7b-lle-unsplash-6b0f1913e9c4d.jpg','2026-12-01 19:59:31',2),(3,'Atelier Symfony pour débutants','Atelier pratique pour découvrir le framework Symfony : création d\'un projet, routes, contrôleurs, Twig et Doctrine. Apportez votre ordinateur portable.','2026-12-15 15:00:00','2026-12-15 19:00:00','Salle Informatique 2, ISAAS Sfax',2,'thisisengineering-h4cllkv3pqw-unsplash-6b0f1e6bf38b4.jpg','2026-12-01 20:13:40',3),(4,'Hackathon E-Business 2027','48 heures pour imaginer et développer une solution e-business innovante en équipe de 4. Prix pour les 3 meilleures équipes. Mentors et repas offerts.','2026-12-02 22:15:00','2026-12-02 23:00:00','Hall principal, ISAAS Sfax',30,'product-school-xzkk5xt8xrk-unsplash-6b0f1e91b7e71.jpg','2026-12-01 20:18:49',4),(5,'Conférence Cybersécurité : protéger son entreprise','Un expert en sécurité informatique présente les attaques les plus fréquentes contre les PME tunisiennes (phishing, rançongiciels) et les bonnes pratiques pour s\'en protéger.','2026-12-10 09:30:00','2026-12-10 11:30:00','Amphi B, ISAAS Sfax',80,NULL,'2026-12-03 10:53:02',2),(6,'Conférence : le e-commerce en Tunisie','Retour d\'expérience de fondateurs de boutiques en ligne tunisiennes : paiement électronique, logistique, marketing digital et réseaux sociaux.','2027-01-14 14:00:00','2027-01-14 16:00:00','Amphi A, ISAAS Sfax',60,NULL,'2026-12-03 10:53:02',2),(7,'Atelier Git et GitHub','Apprenez à versionner votre code : commit, branches, fusion et travail en équipe sur GitHub. Apportez votre ordinateur portable.','2026-12-12 14:00:00','2026-12-12 17:00:00','Labo 2, ISAAS Sfax',20,NULL,'2026-12-03 10:53:02',3),(8,'Atelier Power BI : tableaux de bord','Construire un tableau de bord interactif à partir de données de ventes : import, nettoyage, graphiques et indicateurs clés.','2027-01-20 09:00:00','2027-01-20 12:00:00','Salle Informatique 1, ISAAS Sfax',25,NULL,'2026-12-03 10:53:02',3),(9,'Concours de programmation ISAAS','Résolvez un maximum d\'exercices d\'algorithmique en 3 heures, seul ou en binôme. Classement en direct et prix pour les 3 premiers.','2026-12-19 09:00:00','2026-12-19 12:00:00','Salle Informatique 2, ISAAS Sfax',40,NULL,'2026-12-03 10:53:02',4),(10,'Formation certifiante : Marketing digital','Cycle de 4 séances : stratégie digitale, référencement (SEO), publicité sur les réseaux sociaux et analyse des résultats. Attestation à la fin du cycle.','2027-02-03 15:00:00','2027-02-03 18:00:00','Salle 12, ISAAS Sfax',30,NULL,'2026-12-03 10:53:02',5);
/*!40000 ALTER TABLE `evenement` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inscription`
--

DROP TABLE IF EXISTS `inscription`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inscription` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom_participant` varchar(255) NOT NULL,
  `date_inscription` datetime NOT NULL,
  `statut` varchar(20) NOT NULL,
  `email_participant` varchar(255) NOT NULL,
  `evenement_id` int(11) NOT NULL,
  `token` varchar(32) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_5E90F6D65F37A13B` (`token`),
  KEY `IDX_5E90F6D6FD02F13` (`evenement_id`),
  CONSTRAINT `FK_5E90F6D6FD02F13` FOREIGN KEY (`evenement_id`) REFERENCES `evenement` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inscription`
--

LOCK TABLES `inscription` WRITE;
/*!40000 ALTER TABLE `inscription` DISABLE KEYS */;
INSERT INTO `inscription` VALUES (1,'sarra gharbi','2026-12-01 21:08:53','CONFIRME','abcsarra@isaas.tn',3,NULL),(2,'Sarra G.','2026-12-01 21:09:49','ANNULE','sarra@isaas.tn',3,NULL),(3,'Sarra Test','2026-12-01 21:11:56','ANNULE','sarra@isaas.tn',3,NULL),(4,'ahmedz','2026-12-01 21:50:06','CONFIRME','xcarra@isaas.tn',2,NULL),(5,'fatma','2026-12-01 22:19:53','CONFIRME','oosra@isaas.tn',2,NULL),(6,'ali','2026-12-01 22:21:39','CONFIRME','kioe@isaas.tn',3,NULL),(7,'ture','2026-12-01 22:44:37','CONFIRME','moiuy@isaas.tn',2,'be9a5c6ecbd347a48533c76473706b6e'),(8,'cscc','2026-12-01 22:47:05','CONFIRME','rra@isaas.tn',4,'2d0ce835258beec5150d7db7acbccfe7'),(9,'ahmedzouari','2026-12-01 22:49:34','CONFIRME','ahmedzouari208@gmail.com',4,'9871100652d275daa115a91af25b2d45'),(10,'ahmed zouari','2026-12-02 15:56:23','CONFIRME','ahmedzouari208@gmail.com',2,'29f04647268671d9f978f9842e6c0182');
/*!40000 ALTER TABLE `inscription` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `messenger_messages`
--

DROP TABLE IF EXISTS `messenger_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `messenger_messages` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `body` longtext NOT NULL,
  `headers` longtext NOT NULL,
  `queue_name` varchar(190) NOT NULL,
  `created_at` datetime NOT NULL,
  `available_at` datetime NOT NULL,
  `delivered_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750` (`queue_name`,`available_at`,`delivered_at`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messenger_messages`
--

LOCK TABLES `messenger_messages` WRITE;
/*!40000 ALTER TABLE `messenger_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `messenger_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user`
--

DROP TABLE IF EXISTS `user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(180) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `roles` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`roles`)),
  `password` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `UNIQ_IDENTIFIER_EMAIL` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user`
--

LOCK TABLES `user` WRITE;
/*!40000 ALTER TABLE `user` DISABLE KEYS */;
INSERT INTO `user` VALUES (2,'admin@isaas.tn','Organisateur ISAAS','[\"ROLE_ADMIN\"]','$2y$13$Yv2mxWGdKJEg9jjop008/OoNnJ2bRoMXeoOP0zZTdzLpCCFqxLQky');
/*!40000 ALTER TABLE `user` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-03 10:55:17
