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
-- Table structure for table `evento`
--

DROP TABLE IF EXISTS `evento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `evento` (
  `id_evento` int unsigned NOT NULL AUTO_INCREMENT,
  `id_negocio` int unsigned NOT NULL,
  `titulo` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `fecha_inicio` datetime NOT NULL,
  `fecha_fin` datetime NOT NULL,
  `aforo_total` int unsigned NOT NULL,
  `precio_entrada` decimal(10,2) NOT NULL DEFAULT '0.00',
  `cartel_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_evento`),
  UNIQUE KEY `uk_evento_slug` (`slug`),
  KEY `idx_evento_negocio` (`id_negocio`),
  KEY `idx_evento_fechas` (`fecha_inicio`,`fecha_fin`),
  CONSTRAINT `fk_evento_negocio` FOREIGN KEY (`id_negocio`) REFERENCES `negocio` (`id_negocio`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `excepcion_calendario`
--

DROP TABLE IF EXISTS `excepcion_calendario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `excepcion_calendario` (
  `id_excepcion_calendario` int unsigned NOT NULL AUTO_INCREMENT,
  `id_negocio` int unsigned NOT NULL,
  `fecha` date NOT NULL,
  `cerrado` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1=Cerrado todo el día, 0=Horario especial',
  `hora_apertura_especial` time DEFAULT NULL,
  `hora_cierre_especial` time DEFAULT NULL,
  `motivo` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_excepcion_calendario`),
  KEY `idx_excepcion_fecha` (`id_negocio`,`fecha`),
  CONSTRAINT `fk_excepcion_negocio` FOREIGN KEY (`id_negocio`) REFERENCES `negocio` (`id_negocio`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `horario_semanal`
--

DROP TABLE IF EXISTS `horario_semanal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `horario_semanal` (
  `id_horario_semanal` int unsigned NOT NULL AUTO_INCREMENT,
  `id_negocio` int unsigned NOT NULL,
  `dia_semana` tinyint unsigned NOT NULL COMMENT '1=Lunes, 2=Martes ... 7=Domingo',
  `hora_apertura` time NOT NULL,
  `hora_cierre` time NOT NULL,
  PRIMARY KEY (`id_horario_semanal`),
  KEY `idx_horario_busqueda` (`id_negocio`,`dia_semana`),
  CONSTRAINT `fk_horario_negocio` FOREIGN KEY (`id_negocio`) REFERENCES `negocio` (`id_negocio`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `negocio`
--

DROP TABLE IF EXISTS `negocio`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `negocio` (
  `id_negocio` int unsigned NOT NULL AUTO_INCREMENT,
  `id_usuario_gestor` int unsigned NOT NULL,
  `id_sector` int unsigned NOT NULL,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(170) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `direccion` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ciudad` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `codigo_postal` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_contacto` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `margen_cancelacion` int unsigned NOT NULL DEFAULT '24' COMMENT 'Horas mínimas de antelación para reembolso de fianza',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_negocio`),
  UNIQUE KEY `uk_negocio_slug` (`slug`),
  KEY `idx_negocio_gestor` (`id_usuario_gestor`),
  KEY `idx_negocio_sector` (`id_sector`),
  KEY `idx_negocio_ciudad` (`ciudad`),
  CONSTRAINT `fk_negocio_gestor` FOREIGN KEY (`id_usuario_gestor`) REFERENCES `usuario` (`id_usuario`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_negocio_sector` FOREIGN KEY (`id_sector`) REFERENCES `sector` (`id_sector`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `recurso`
--

DROP TABLE IF EXISTS `recurso`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `recurso` (
  `id_recurso` int unsigned NOT NULL AUTO_INCREMENT,
  `id_negocio` int unsigned NOT NULL,
  `nombre` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Ej: Mesa 4 Terraza, Estilista Laura, Aula 2',
  `tipo` enum('mesa','profesional','aula','sala','equipamiento') COLLATE utf8mb4_unicode_ci NOT NULL,
  `capacidad` int unsigned NOT NULL DEFAULT '1' COMMENT 'Aforo máximo simultáneo de este recurso',
  `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_recurso`),
  KEY `idx_recurso_negocio` (`id_negocio`),
  CONSTRAINT `fk_recurso_negocio` FOREIGN KEY (`id_negocio`) REFERENCES `negocio` (`id_negocio`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `recurso_servicio`
--

DROP TABLE IF EXISTS `recurso_servicio`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `recurso_servicio` (
  `id_recurso` int unsigned NOT NULL,
  `id_servicio` int unsigned NOT NULL,
  PRIMARY KEY (`id_recurso`,`id_servicio`),
  KEY `idx_rs_servicio` (`id_servicio`),
  CONSTRAINT `fk_rs_recurso` FOREIGN KEY (`id_recurso`) REFERENCES `recurso` (`id_recurso`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rs_servicio` FOREIGN KEY (`id_servicio`) REFERENCES `servicio` (`id_servicio`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sector`
--

DROP TABLE IF EXISTS `sector`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sector` (
  `id_sector` int unsigned NOT NULL AUTO_INCREMENT,
  `id_sector_padre` int unsigned DEFAULT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id_sector`),
  UNIQUE KEY `uk_sector_slug` (`slug`),
  KEY `idx_sector_padre` (`id_sector_padre`),
  CONSTRAINT `fk_sector_padre` FOREIGN KEY (`id_sector_padre`) REFERENCES `sector` (`id_sector`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `servicio`
--

DROP TABLE IF EXISTS `servicio`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `servicio` (
  `id_servicio` int unsigned NOT NULL AUTO_INCREMENT,
  `id_negocio` int unsigned NOT NULL,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `duracion_minutos` int unsigned NOT NULL DEFAULT '60',
  `precio` decimal(10,2) NOT NULL DEFAULT '0.00',
  `requiere_fianza` tinyint(1) NOT NULL DEFAULT '0',
  `importe_fianza` decimal(10,2) NOT NULL DEFAULT '0.00',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_servicio`),
  KEY `idx_servicio_negocio` (`id_negocio`),
  CONSTRAINT `fk_servicio_negocio` FOREIGN KEY (`id_negocio`) REFERENCES `negocio` (`id_negocio`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `usuario`
--

DROP TABLE IF EXISTS `usuario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuario` (
  `id_usuario` int unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `uk_usuario_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-03 18:07:39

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
-- Table structure for table `evento`
--

DROP TABLE IF EXISTS `evento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `evento` (
  `id_evento` int unsigned NOT NULL AUTO_INCREMENT,
  `id_negocio` int unsigned NOT NULL,
  `titulo` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `fecha_inicio` datetime NOT NULL,
  `fecha_fin` datetime NOT NULL,
  `aforo_total` int unsigned NOT NULL,
  `precio_entrada` decimal(10,2) NOT NULL DEFAULT '0.00',
  `cartel_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_evento`),
  UNIQUE KEY `uk_evento_slug` (`slug`),
  KEY `idx_evento_negocio` (`id_negocio`),
  KEY `idx_evento_fechas` (`fecha_inicio`,`fecha_fin`),
  CONSTRAINT `fk_evento_negocio` FOREIGN KEY (`id_negocio`) REFERENCES `negocio` (`id_negocio`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `excepcion_calendario`
--

DROP TABLE IF EXISTS `excepcion_calendario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `excepcion_calendario` (
  `id_excepcion_calendario` int unsigned NOT NULL AUTO_INCREMENT,
  `id_negocio` int unsigned NOT NULL,
  `fecha` date NOT NULL,
  `cerrado` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1=Cerrado todo el día, 0=Horario especial',
  `hora_apertura_especial` time DEFAULT NULL,
  `hora_cierre_especial` time DEFAULT NULL,
  `motivo` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_excepcion_calendario`),
  KEY `idx_excepcion_fecha` (`id_negocio`,`fecha`),
  CONSTRAINT `fk_excepcion_negocio` FOREIGN KEY (`id_negocio`) REFERENCES `negocio` (`id_negocio`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `horario_semanal`
--

DROP TABLE IF EXISTS `horario_semanal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `horario_semanal` (
  `id_horario_semanal` int unsigned NOT NULL AUTO_INCREMENT,
  `id_negocio` int unsigned NOT NULL,
  `dia_semana` tinyint unsigned NOT NULL COMMENT '1=Lunes, 2=Martes ... 7=Domingo',
  `hora_apertura` time NOT NULL,
  `hora_cierre` time NOT NULL,
  PRIMARY KEY (`id_horario_semanal`),
  KEY `idx_horario_busqueda` (`id_negocio`,`dia_semana`),
  CONSTRAINT `fk_horario_negocio` FOREIGN KEY (`id_negocio`) REFERENCES `negocio` (`id_negocio`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `negocio`
--

DROP TABLE IF EXISTS `negocio`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `negocio` (
  `id_negocio` int unsigned NOT NULL AUTO_INCREMENT,
  `id_usuario_gestor` int unsigned NOT NULL,
  `id_sector` int unsigned NOT NULL,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(170) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `direccion` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ciudad` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `codigo_postal` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_contacto` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `margen_cancelacion` int unsigned NOT NULL DEFAULT '24' COMMENT 'Horas mínimas de antelación para reembolso de fianza',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_negocio`),
  UNIQUE KEY `uk_negocio_slug` (`slug`),
  KEY `idx_negocio_gestor` (`id_usuario_gestor`),
  KEY `idx_negocio_sector` (`id_sector`),
  KEY `idx_negocio_ciudad` (`ciudad`),
  CONSTRAINT `fk_negocio_gestor` FOREIGN KEY (`id_usuario_gestor`) REFERENCES `usuario` (`id_usuario`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_negocio_sector` FOREIGN KEY (`id_sector`) REFERENCES `sector` (`id_sector`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `recurso`
--

DROP TABLE IF EXISTS `recurso`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `recurso` (
  `id_recurso` int unsigned NOT NULL AUTO_INCREMENT,
  `id_negocio` int unsigned NOT NULL,
  `nombre` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Ej: Mesa 4 Terraza, Estilista Laura, Aula 2',
  `tipo` enum('mesa','profesional','aula','sala','equipamiento') COLLATE utf8mb4_unicode_ci NOT NULL,
  `capacidad` int unsigned NOT NULL DEFAULT '1' COMMENT 'Aforo máximo simultáneo de este recurso',
  `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_recurso`),
  KEY `idx_recurso_negocio` (`id_negocio`),
  CONSTRAINT `fk_recurso_negocio` FOREIGN KEY (`id_negocio`) REFERENCES `negocio` (`id_negocio`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `recurso_servicio`
--

DROP TABLE IF EXISTS `recurso_servicio`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `recurso_servicio` (
  `id_recurso` int unsigned NOT NULL,
  `id_servicio` int unsigned NOT NULL,
  PRIMARY KEY (`id_recurso`,`id_servicio`),
  KEY `idx_rs_servicio` (`id_servicio`),
  CONSTRAINT `fk_rs_recurso` FOREIGN KEY (`id_recurso`) REFERENCES `recurso` (`id_recurso`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rs_servicio` FOREIGN KEY (`id_servicio`) REFERENCES `servicio` (`id_servicio`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sector`
--

DROP TABLE IF EXISTS `sector`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sector` (
  `id_sector` int unsigned NOT NULL AUTO_INCREMENT,
  `id_sector_padre` int unsigned DEFAULT NULL,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id_sector`),
  UNIQUE KEY `uk_sector_slug` (`slug`),
  KEY `idx_sector_padre` (`id_sector_padre`),
  CONSTRAINT `fk_sector_padre` FOREIGN KEY (`id_sector_padre`) REFERENCES `sector` (`id_sector`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `servicio`
--

DROP TABLE IF EXISTS `servicio`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `servicio` (
  `id_servicio` int unsigned NOT NULL AUTO_INCREMENT,
  `id_negocio` int unsigned NOT NULL,
  `nombre` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `duracion_minutos` int unsigned NOT NULL DEFAULT '60',
  `precio` decimal(10,2) NOT NULL DEFAULT '0.00',
  `requiere_fianza` tinyint(1) NOT NULL DEFAULT '0',
  `importe_fianza` decimal(10,2) NOT NULL DEFAULT '0.00',
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_servicio`),
  KEY `idx_servicio_negocio` (`id_negocio`),
  CONSTRAINT `fk_servicio_negocio` FOREIGN KEY (`id_negocio`) REFERENCES `negocio` (`id_negocio`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `usuario`
--

DROP TABLE IF EXISTS `usuario`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuario` (
  `id_usuario` int unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `uk_usuario_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-03 18:07:39


-- Ampliacion de las tablas 

-- 1. Tabla etiqueta
CREATE TABLE `etiqueta` (
  `id_etiqueta` int unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `revisada` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_etiqueta`),
  UNIQUE KEY `uk_etiqueta_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabla intermedia negocio_etiqueta
CREATE TABLE `negocio_etiqueta` (
  `id_negocio_etiqueta` int unsigned NOT NULL AUTO_INCREMENT,
  `id_negocio` int unsigned NOT NULL,
  `id_etiqueta` int unsigned NOT NULL,
  PRIMARY KEY (`id_negocio_etiqueta`),
  UNIQUE KEY `uk_negocio_etiqueta` (`id_negocio`,`id_etiqueta`),
  KEY `idx_ne_etiqueta` (`id_etiqueta`),
  CONSTRAINT `fk_ne_negocio` FOREIGN KEY (`id_negocio`) REFERENCES `negocio` (`id_negocio`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ne_etiqueta` FOREIGN KEY (`id_etiqueta`) REFERENCES `etiqueta` (`id_etiqueta`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabla reserva
CREATE TABLE `reserva` (
  `id_reserva` int unsigned NOT NULL AUTO_INCREMENT,
  `codigo_localizador` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_usuario` int unsigned NOT NULL,
  `id_negocio` int unsigned NOT NULL,
  `id_servicio` int unsigned NOT NULL,
  `id_recurso` int unsigned DEFAULT NULL,
  `fecha_hora_inicio` datetime NOT NULL,
  `fecha_hora_fin` datetime NOT NULL,
  `num_plazas` int unsigned NOT NULL DEFAULT '1',
  `idioma_cliente` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'es',
  `notas_cliente` text COLLATE utf8mb4_unicode_ci,
  `estado` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '0:Pendiente, 1:Confirmada, 2:Completada, 3:Cancelada_Usuario, 4:Cancelada_Negocio, 5:No_Show',
  `fecha_cancelacion` datetime DEFAULT NULL,
  `motivo_cancelacion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recordatorio_enviado` tinyint(1) NOT NULL DEFAULT '0',
  `registro_usuario` int unsigned NOT NULL,
  PRIMARY KEY (`id_reserva`),
  UNIQUE KEY `uk_reserva_localizador` (`codigo_localizador`),
  KEY `idx_reserva_usuario` (`id_usuario`),
  KEY `idx_reserva_negocio_fechas` (`id_negocio`,`fecha_hora_inicio`,`fecha_hora_fin`),
  KEY `idx_reserva_servicio` (`id_servicio`),
  KEY `idx_reserva_recurso` (`id_recurso`),
  KEY `idx_reserva_registro` (`registro_usuario`),
  CONSTRAINT `fk_reserva_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_reserva_negocio` FOREIGN KEY (`id_negocio`) REFERENCES `negocio` (`id_negocio`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_reserva_servicio` FOREIGN KEY (`id_servicio`) REFERENCES `servicio` (`id_servicio`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_reserva_recurso` FOREIGN KEY (`id_recurso`) REFERENCES `recurso` (`id_recurso`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_reserva_registro` FOREIGN KEY (`registro_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE RESTRICT ON UPDATE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabla pago
CREATE TABLE `pago` (
  `id_pago` int unsigned NOT NULL AUTO_INCREMENT,
  `id_reserva` int unsigned DEFAULT NULL COMMENT 'NULL si el pago corresponde a una entrada de evento',
  `metodo_pago` enum('tarjeta','paypal','otro') COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_cobro` enum('total','fianza') COLLATE utf8mb4_unicode_ci NOT NULL,
  `importe` decimal(10,2) NOT NULL,
  `moneda` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'EUR',
  `referencia_pasarela` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado_pago` enum('pendiente','pagado','reembolsado_parcial','reembolsado_total','fallido') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente',
  `fecha_hora` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pago`),
  KEY `idx_pago_reserva` (`id_reserva`),
  KEY `idx_pago_referencia` (`referencia_pasarela`),
  CONSTRAINT `fk_pago_reserva` FOREIGN KEY (`id_reserva`) REFERENCES `reserva` (`id_reserva`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabla lista_espera
CREATE TABLE `lista_espera` (
  `id_lista_espera` int unsigned NOT NULL AUTO_INCREMENT,
  `id_usuario` int unsigned NOT NULL,
  `id_negocio` int unsigned NOT NULL,
  `id_servicio` int unsigned NOT NULL,
  `fecha_deseada` date NOT NULL,
  `franja_horaria` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `num_plazas` int unsigned NOT NULL DEFAULT '1',
  `fecha_alta` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `estado` enum('activa','notificada','convertida','expirada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'activa',
  PRIMARY KEY (`id_lista_espera`),
  KEY `idx_le_usuario` (`id_usuario`),
  KEY `idx_le_negocio_fecha` (`id_negocio`,`fecha_deseada`),
  KEY `idx_le_servicio` (`id_servicio`),
  CONSTRAINT `fk_le_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_le_negocio` FOREIGN KEY (`id_negocio`) REFERENCES `negocio` (`id_negocio`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_le_servicio` FOREIGN KEY (`id_servicio`) REFERENCES `servicio` (`id_servicio`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabla asistente_evento
CREATE TABLE `asistente_evento` (
  `id_asistente_evento` int unsigned NOT NULL AUTO_INCREMENT,
  `id_evento` int unsigned NOT NULL,
  `id_usuario` int unsigned NOT NULL,
  `codigo_entrada_qr` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `num_entradas` int unsigned NOT NULL DEFAULT '1',
  `id_pago` int unsigned DEFAULT NULL,
  `fecha_inscripcion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `asistencia_confirmada` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_asistente_evento`),
  UNIQUE KEY `uk_asistente_qr` (`codigo_entrada_qr`),
  KEY `idx_ae_evento` (`id_evento`),
  KEY `idx_ae_usuario` (`id_usuario`),
  KEY `idx_ae_pago` (`id_pago`),
  CONSTRAINT `fk_ae_evento` FOREIGN KEY (`id_evento`) REFERENCES `evento` (`id_evento`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ae_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_ae_pago` FOREIGN KEY (`id_pago`) REFERENCES `pago` (`id_pago`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabla comentario
CREATE TABLE `comentario` (
  `id_comentario` int unsigned NOT NULL AUTO_INCREMENT,
  `id_negocio` int unsigned NOT NULL,
  `id_reserva` int unsigned DEFAULT NULL,
  `id_usuario` int unsigned NOT NULL,
  `id_comentario_padre` int unsigned DEFAULT NULL,
  `puntuacion` tinyint unsigned DEFAULT NULL COMMENT '1 a 5; NULL si es respuesta a otro comentario',
  `texto` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `num_denuncias` int unsigned NOT NULL DEFAULT '0',
  `fecha_primera_denuncia` datetime DEFAULT NULL,
  `bloqueado` tinyint(1) NOT NULL DEFAULT '0',
  `motivo_bloqueo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_comentario`),
  KEY `idx_com_negocio` (`id_negocio`),
  KEY `idx_com_reserva` (`id_reserva`),
  KEY `idx_com_usuario` (`id_usuario`),
  KEY `idx_com_padre` (`id_comentario_padre`),
  CONSTRAINT `fk_com_negocio` FOREIGN KEY (`id_negocio`) REFERENCES `negocio` (`id_negocio`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_com_reserva` FOREIGN KEY (`id_reserva`) REFERENCES `reserva` (`id_reserva`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_com_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_com_padre` FOREIGN KEY (`id_comentario_padre`) REFERENCES `comentario` (`id_comentario`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_com_puntuacion` CHECK (`puntuacion` IS NULL OR (`puntuacion` BETWEEN 1 AND 5))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabla seguimiento
CREATE TABLE `seguimiento` (
  `id_seguimiento` int unsigned NOT NULL AUTO_INCREMENT,
  `id_usuario` int unsigned NOT NULL,
  `id_negocio` int unsigned DEFAULT NULL,
  `id_sector` int unsigned DEFAULT NULL,
  `id_evento` int unsigned DEFAULT NULL,
  `fecha_hora` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_seguimiento`),
  KEY `idx_seg_usuario` (`id_usuario`),
  KEY `idx_seg_negocio` (`id_negocio`),
  KEY `idx_seg_sector` (`id_sector`),
  KEY `idx_seg_evento` (`id_evento`),
  CONSTRAINT `fk_seg_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_seg_negocio` FOREIGN KEY (`id_negocio`) REFERENCES `negocio` (`id_negocio`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_seg_sector` FOREIGN KEY (`id_sector`) REFERENCES `sector` (`id_sector`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_seg_evento` FOREIGN KEY (`id_evento`) REFERENCES `evento` (`id_evento`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabla incidencia
CREATE TABLE `incidencia` (
  `id_incidencia` int unsigned NOT NULL AUTO_INCREMENT,
  `fecha_hora` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `clase` enum('A','N','R','D','C','B') COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'A:Aviso, N:Notificación, R:Recordatorio, D:Denuncia, C:Consulta, B:Bloqueo',
  `texto` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_usuario_origen` int unsigned DEFAULT NULL COMMENT 'NULL si lo genera el sistema',
  `id_usuario_destino` int unsigned DEFAULT NULL COMMENT 'NULL si va a la cola de moderación',
  `id_negocio` int unsigned DEFAULT NULL,
  `id_reserva` int unsigned DEFAULT NULL,
  `id_comentario` int unsigned DEFAULT NULL,
  `fecha_lectura` datetime DEFAULT NULL,
  `fecha_aceptacion_moderador` datetime DEFAULT NULL,
  PRIMARY KEY (`id_incidencia`),
  KEY `idx_inc_clase_fecha` (`clase`,`fecha_hora`),
  KEY `idx_inc_usuario_origen` (`id_usuario_origen`),
  KEY `idx_inc_usuario_destino` (`id_usuario_destino`),
  KEY `idx_inc_negocio` (`id_negocio`),
  KEY `idx_inc_reserva` (`id_reserva`),
  KEY `idx_inc_comentario` (`id_comentario`),
  CONSTRAINT `fk_inc_usuario_origen` FOREIGN KEY (`id_usuario_origen`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_inc_usuario_destino` FOREIGN KEY (`id_usuario_destino`) REFERENCES `usuario` (`id_usuario`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_inc_negocio` FOREIGN KEY (`id_negocio`) REFERENCES `negocio` (`id_negocio`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_inc_reserva` FOREIGN KEY (`id_reserva`) REFERENCES `reserva` (`id_reserva`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_inc_comentario` FOREIGN KEY (`id_comentario`) REFERENCES `comentario` (`id_comentario`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Tabla patrocinador
CREATE TABLE `patrocinador` (
  `id_patrocinador` int unsigned NOT NULL COMMENT 'Mismo ID que id_usuario (relación 1:1)',
  `nif_cif` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `razon_social` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono_comercial` varchar(25) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `web_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_alta` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_patrocinador`),
  UNIQUE KEY `uk_patrocinador_nif` (`nif_cif`),
  CONSTRAINT `fk_patrocinador_usuario` FOREIGN KEY (`id_patrocinador`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Tabla anuncio
CREATE TABLE `anuncio` (
  `id_anuncio` int unsigned NOT NULL AUTO_INCREMENT,
  `id_patrocinador` int unsigned NOT NULL,
  `titulo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `imagen` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prioridad` int NOT NULL DEFAULT '0',
  `visible` tinyint(1) NOT NULL DEFAULT '1',
  `id_negocio` int unsigned DEFAULT NULL,
  `id_sector` int unsigned DEFAULT NULL,
  `id_evento` int unsigned DEFAULT NULL,
  `fecha_inicio` datetime NOT NULL,
  `fecha_fin` datetime NOT NULL,
  PRIMARY KEY (`id_anuncio`),
  KEY `idx_anuncio_patrocinador` (`id_patrocinador`),
  KEY `idx_anuncio_vigencia` (`visible`,`fecha_inicio`,`fecha_fin`),
  KEY `idx_anuncio_negocio` (`id_negocio`),
  KEY `idx_anuncio_sector` (`id_sector`),
  KEY `idx_anuncio_evento` (`id_evento`),
  CONSTRAINT `fk_anuncio_patrocinador` FOREIGN KEY (`id_patrocinador`) REFERENCES `patrocinador` (`id_patrocinador`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_anuncio_negocio` FOREIGN KEY (`id_negocio`) REFERENCES `negocio` (`id_negocio`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_anuncio_sector` FOREIGN KEY (`id_sector`) REFERENCES `sector` (`id_sector`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_anuncio_evento` FOREIGN KEY (`id_evento`) REFERENCES `evento` (`id_evento`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_anuncio_fechas` CHECK (`fecha_fin` >= `fecha_inicio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Tabla configuracion
CREATE TABLE `configuracion` (
  `id_configuracion` int unsigned NOT NULL AUTO_INCREMENT,
  `variable` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_configuracion`),
  UNIQUE KEY `uk_configuracion_variable` (`variable`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Tabla log
CREATE TABLE `log` (
  `id_log` int unsigned NOT NULL AUTO_INCREMENT,
  `fecha_hora` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `nivel` enum('E','A','I','D') COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'E:Error, A:Aviso, I:Información, D:Depuración',
  `modulo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `texto` text COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_log`),
  KEY `idx_log_fecha_nivel` (`fecha_hora`,`nivel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;