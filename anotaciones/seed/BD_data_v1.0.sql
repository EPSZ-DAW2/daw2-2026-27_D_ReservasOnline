-- MySQL dump 10.13  Distrib 8.0.46, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: daw2_2627_d_xxxxx
-- ------------------------------------------------------
-- Server version	8.0.46

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Dumping data for table `evento`
--

LOCK TABLES `evento` WRITE;
/*!40000 ALTER TABLE `evento` DISABLE KEYS */;
INSERT INTO `evento` VALUES (1,4,'Noche de Jazz en Directo','noche-jazz-directo',NULL,'2026-12-15 21:30:00','2026-12-16 00:00:00',150,18.00,NULL,1);
/*!40000 ALTER TABLE `evento` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `excepcion_calendario`
--

LOCK TABLES `excepcion_calendario` WRITE;
/*!40000 ALTER TABLE `excepcion_calendario` DISABLE KEYS */;
/*!40000 ALTER TABLE `excepcion_calendario` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `horario_semanal`
--

LOCK TABLES `horario_semanal` WRITE;
/*!40000 ALTER TABLE `horario_semanal` DISABLE KEYS */;
INSERT INTO `horario_semanal` VALUES (1,1,5,'13:00:00','16:00:00'),(2,1,5,'20:30:00','23:30:00'),(3,2,5,'10:00:00','20:00:00');
/*!40000 ALTER TABLE `horario_semanal` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `negocio`
--

LOCK TABLES `negocio` WRITE;
/*!40000 ALTER TABLE `negocio` DISABLE KEYS */;
INSERT INTO `negocio` VALUES (1,1,2,'Asador Atlántica','asador-atlantica',NULL,'Calle Real 12','A Coruña',NULL,NULL,NULL,12,1,'2026-12-01 21:53:59'),(2,1,4,'Estudio Peluquería Norte','estudio-peluqueria-norte',NULL,'Av. Finisterre 45','A Coruña',NULL,NULL,NULL,24,1,'2026-12-01 21:53:59'),(3,1,6,'Taller Cerámica Barro','taller-ceramica-barro',NULL,'Rúa Nova 8','Santiago',NULL,NULL,NULL,48,1,'2026-12-01 21:53:59'),(4,1,7,'Sala Horizonte','sala-horizonte',NULL,'Polígono Grela s/n','A Coruña',NULL,NULL,NULL,72,1,'2026-12-01 21:53:59');
/*!40000 ALTER TABLE `negocio` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `recurso`
--

LOCK TABLES `recurso` WRITE;
/*!40000 ALTER TABLE `recurso` DISABLE KEYS */;
INSERT INTO `recurso` VALUES (1,1,'Mesa 1 Interior','mesa',4,NULL,1),(2,1,'Mesa 2 Terraza','mesa',6,NULL,1),(3,2,'Estilista Ana','profesional',1,NULL,1),(4,3,'Aula Torno Principal','aula',12,NULL,1),(5,4,'Auditorio Principal','sala',150,NULL,1);
/*!40000 ALTER TABLE `recurso` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `recurso_servicio`
--

LOCK TABLES `recurso_servicio` WRITE;
/*!40000 ALTER TABLE `recurso_servicio` DISABLE KEYS */;
INSERT INTO `recurso_servicio` VALUES (1,1),(2,1),(3,2),(4,3);
/*!40000 ALTER TABLE `recurso_servicio` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `sector`
--

LOCK TABLES `sector` WRITE;
/*!40000 ALTER TABLE `sector` DISABLE KEYS */;
INSERT INTO `sector` VALUES (1,NULL,'Gastronomía','gastronomia',NULL),(2,1,'Restaurantes','restaurantes',NULL),(3,NULL,'Belleza y Bienestar','belleza-bienestar',NULL),(4,3,'Salones de Belleza','salones-belleza',NULL),(5,NULL,'Formación y Ocio','formacion-ocio',NULL),(6,5,'Talleres y Clases','talleres-clases',NULL),(7,5,'Eventos y Espectáculos','eventos-espectaculos',NULL);
/*!40000 ALTER TABLE `sector` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `servicio`
--

LOCK TABLES `servicio` WRITE;
/*!40000 ALTER TABLE `servicio` DISABLE KEYS */;
INSERT INTO `servicio` VALUES (1,1,'Reserva Comida / Cena',NULL,90,0.00,1,15.00,1),(2,2,'Corte y Peinado',NULL,45,25.00,0,0.00,1),(3,3,'Iniciación al Torno (Sesión única)',NULL,120,35.00,1,10.00,1);
/*!40000 ALTER TABLE `servicio` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `usuario`
--

LOCK TABLES `usuario` WRITE;
/*!40000 ALTER TABLE `usuario` DISABLE KEYS */;
INSERT INTO `usuario` VALUES (1,'Gestor Demo','gestor@demo.com');
/*!40000 ALTER TABLE `usuario` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-03 18:07:58
