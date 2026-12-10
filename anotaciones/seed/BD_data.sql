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
-- ============================================================================
-- Usuarios extra para pruebas (cliente y patrocinador) y excepción de calendario
-- ============================================================================
INSERT INTO `usuario` (`id_usuario`, `nombre`, `email`) VALUES
(2, 'Laura Cliente', 'laura@cliente.com'),
(3, 'Empresa Patrocinadora SL', 'contacto@patrocinador.com');

INSERT INTO `excepcion_calendario` (`id_negocio`, `fecha`, `cerrado`, `hora_apertura_especial`, `hora_cierre_especial`, `motivo`) VALUES
(1, '2026-12-25', 1, NULL, NULL, 'Cerrado por Navidad'),
(2, '2026-12-24', 0, '09:30:00', '14:00:00', 'Horario especial de Nochebuena');

-- ============================================================================
--  Etiquetas y relación negocio_etiqueta
-- ============================================================================
INSERT INTO `etiqueta` (`id_etiqueta`, `nombre`, `descripcion`, `revisada`) VALUES
(1, 'Terraza', 'Dispone de espacio exterior', 1),
(2, 'Acceso PMR', 'Adaptado para personas con movilidad reducida', 1),
(3, 'Música en vivo', 'Actuaciones y conciertos en directo', 1),
(4, 'Pet Friendly', 'Se admiten mascotas', 1);

INSERT INTO `negocio_etiqueta` (`id_negocio`, `id_etiqueta`) VALUES
(1, 1), -- Asador Atlántica -> Terraza
(1, 2), -- Asador Atlántica -> Acceso PMR
(2, 4), -- Estudio Peluquería Norte -> Pet Friendly
(4, 3); -- Sala Horizonte -> Música en vivo

-- ============================================================================
-- Reservas
-- ============================================================================
INSERT INTO `reserva` (
  `id_reserva`, `codigo_localizador`, `id_usuario`, `id_negocio`, `id_servicio`, `id_recurso`,
  `fecha_hora_inicio`, `fecha_hora_fin`, `num_plazas`, `idioma_cliente`, `notas_cliente`,
  `estado`, `fecha_cancelacion`, `motivo_cancelacion`, `recordatorio_enviado`, `registro_usuario`
) VALUES
(1, 'RES-2026-0001', 2, 1, 1, 2, '2026-12-18 21:00:00', '2026-12-18 22:30:00', 4, 'es', 'Mesa cerca de la estufa si es posible', 1, NULL, NULL, 0, 2),
(2, 'RES-2026-0002', 2, 2, 2, 3, '2026-12-19 11:00:00', '2026-12-19 11:45:00', 1, 'es', NULL, 2, NULL, NULL, 1, 2);

-- ============================================================================
--  Pagos (1 de fianza de reserva + 1 de entrada de evento)
-- ============================================================================
INSERT INTO `pago` (
  `id_pago`, `id_reserva`, `metodo_pago`, `tipo_cobro`, `importe`, `moneda`,
  `referencia_pasarela`, `estado_pago`, `fecha_hora`
) VALUES
(1, 1, 'tarjeta', 'fianza', 15.00, 'EUR', 'STRIPE_CH_0001', 'pagado', '2026-12-08 18:10:00'),
(2, NULL, 'paypal', 'total', 36.00, 'EUR', 'PAYPAL_TX_0002', 'pagado', '2026-12-08 18:15:00');

-- ============================================================================
-- Lista de espera
-- ============================================================================
INSERT INTO `lista_espera` (
  `id_usuario`, `id_negocio`, `id_servicio`, `fecha_deseada`, `franja_horaria`, `num_plazas`, `estado`
) VALUES
(2, 3, 3, '2026-12-20', '17:00 - 19:00', 2, 'activa');

-- ============================================================================
--  Asistente / Entrada de evento
-- ============================================================================
INSERT INTO `asistente_evento` (
  `id_evento`, `id_usuario`, `codigo_entrada_qr`, `num_entradas`, `id_pago`, `asistencia_confirmada`
) VALUES
(1, 2, 'QR-JAZZ-2026-998877', 2, 2, 0);

-- ============================================================================
--  Comentarios y valoraciones (comentario + respuesta del gestor)
-- ============================================================================
INSERT INTO `comentario` (
  `id_comentario`, `id_negocio`, `id_reserva`, `id_usuario`, `id_comentario_padre`,
  `puntuacion`, `texto`, `num_denuncias`, `bloqueado`
) VALUES
(1, 2, 2, 2, NULL, 5, 'Trato excelente por parte de Ana, repetiré seguro.', 0, 0),
(2, 2, NULL, 1, 1, NULL, '¡Muchas gracias Laura! Te esperamos en tu próxima visita.', 0, 0);

-- ============================================================================
--  Seguimientos
-- ============================================================================
INSERT INTO `seguimiento` (`id_usuario`, `id_negocio`, `id_sector`, `id_evento`) VALUES
(2, 1, NULL, NULL), -- Sigue a Asador Atlántica
(2, NULL, 6, NULL), -- Sigue el sector Talleres y Clases
(2, NULL, NULL, 1); -- Sigue el evento Noche de Jazz

-- ============================================================================
--  Incidencias / Avisos / Notificaciones
-- ============================================================================
INSERT INTO `incidencia` (
  `clase`, `texto`, `id_usuario_origen`, `id_usuario_destino`, `id_negocio`, `id_reserva`, `id_comentario`
) VALUES
('N', 'Tu reserva RES-2026-0001 en Asador Atlántica ha sido confirmada.', NULL, 2, 1, 1, NULL),
('C', '¿Disponéis de opciones sin gluten en la carta?', 2, 1, 1, NULL, NULL);

-- ============================================================================
--  Patrocinador y Anuncio
-- ============================================================================
INSERT INTO `patrocinador` (
  `id_patrocinador`, `nif_cif`, `razon_social`, `telefono_comercial`, `web_url`
) VALUES
(3, 'B12345678', 'Empresa Patrocinadora S.L.', '981000111', 'https://patrocinador.com');

INSERT INTO `anuncio` (
  `id_patrocinador`, `titulo`, `descripcion`, `imagen`, `prioridad`, `visible`,
  `id_negocio`, `id_sector`, `id_evento`, `fecha_inicio`, `fecha_fin`
) VALUES
(3, 'Especial Navidad en A Coruña', 'Descubre los mejores restaurantes y conciertos estas fiestas.', '/img/anuncios/navidad.jpg', 10, 1, NULL, 2, NULL, '2026-12-01 00:00:00', '2027-01-07 23:59:59'),
(3, 'No te pierdas la Noche de Jazz', 'Últimas entradas disponibles en Sala Horizonte.', '/img/anuncios/jazz.jpg', 5, 1, 4, NULL, 1, '2026-12-05 00:00:00', '2026-12-15 21:30:00');

-- ============================================================================
--  Configuraciones del sistema (pares variable / valor de tu enunciado)
-- ============================================================================
INSERT INTO `configuracion` (`variable`, `valor`) VALUES
('numero_elementos_portada', '12'),
('numero_lineas_pagina', '20'),
('minutos_bloqueo_carrito_reserva', '15'),
('horas_antelacion_recordatorio', '24'),
('numero_denuncias_bloqueo', '5'),
('numero_intentos_acceso', '5'),
('minutos_bloqueo_acceso', '30'),
('dias_borrado_avisos_leidos', '30'),
('dias_purga_logs', '90');

-- ============================================================================
--  Logs
-- ============================================================================
INSERT INTO `log` (`nivel`, `modulo`, `texto`) VALUES
('I', 'reservas', 'Reserva RES-2026-0001 creada correctamente por usuario 2.'),
('I', 'pagos', 'Pago STRIPE_CH_0001 confirmado (15.00 EUR).'),
('A', 'autenticacion', 'Intento de acceso fallido para el correo laura@cliente.com.');
