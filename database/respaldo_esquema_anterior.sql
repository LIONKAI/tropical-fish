-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: localhost    Database: tropical_fish_db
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
-- Table structure for table `bajas_peces`
--

DROP TABLE IF EXISTS `bajas_peces`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bajas_peces` (
  `id_baja` int NOT NULL AUTO_INCREMENT,
  `id_lote` int NOT NULL,
  `fecha_baja` date NOT NULL,
  `cantidad` int NOT NULL DEFAULT '1',
  `motivo` enum('muerte_natural','enfermedad','tratamiento','otro') DEFAULT 'muerte_natural',
  `observaciones` text,
  PRIMARY KEY (`id_baja`),
  KEY `fk_baja_lote` (`id_lote`),
  CONSTRAINT `fk_baja_lote` FOREIGN KEY (`id_lote`) REFERENCES `lotes_peces` (`id_lote`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bajas_peces`
--

LOCK TABLES `bajas_peces` WRITE;
/*!40000 ALTER TABLE `bajas_peces` DISABLE KEYS */;
INSERT INTO `bajas_peces` VALUES (1,1,'2026-08-16',3,'muerte_natural','Estrés post-transporte'),(2,1,'2026-08-17',2,'enfermedad','Se aplicó tratamiento al resto del lote'),(3,3,'2026-08-29',3,'muerte_natural','Estrés de transporte');
/*!40000 ALTER TABLE `bajas_peces` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-10-19 20:17:09
