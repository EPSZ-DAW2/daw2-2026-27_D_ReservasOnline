-- MySQL dump 10.13  Distrib 8.0.46, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: daw2_2627_d_reservas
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
-- Dumping data for table `anuncio`
--

LOCK TABLES `anuncio` WRITE;
/*!40000 ALTER TABLE `anuncio` DISABLE KEYS */;
INSERT INTO `anuncio` VALUES (1,2,'Especial Menú Navidad','Reserva tu comida de empresa en El Olivo con 10% de descuento.','/img/anuncios/navidad_olivo.jpg',10,1,1,2,NULL,'2026-12-01 00:00:00','2026-12-31 23:59:59'),(2,3,'Renueva tu look este invierno','20% en tu primera sesión de coloración balayage.','/img/anuncios/balayage_promo.jpg',5,1,2,4,NULL,'2026-12-05 00:00:00','2027-01-31 23:59:59'),(3,4,'Asiste gratis al Meetup Fullstack','Últimas plazas disponibles en Espacio Crea Coworking.','/img/anuncios/meetup_banner.jpg',8,1,3,5,3,'2026-12-15 00:00:00','2027-01-14 18:00:00'),(4,7,'Equipamiento deportivo profesional','Descuentos exclusivos para clientes de clínicas asociadas.','/img/anuncios/deporte_pro.jpg',3,1,NULL,6,NULL,'2026-12-10 00:00:00','2027-03-01 23:59:59'),(5,8,'Cata de Vinos Exclusiva','No te pierdas nuestra cata guiada del 22 de diciembre.','/img/anuncios/cata_banner.jpg',7,1,1,NULL,1,'2026-12-01 00:00:00','2026-12-22 19:00:00');
/*!40000 ALTER TABLE `anuncio` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `asistente_evento`
--

LOCK TABLES `asistente_evento` WRITE;
/*!40000 ALTER TABLE `asistente_evento` DISABLE KEYS */;
INSERT INTO `asistente_evento` VALUES (1,1,5,'QR-EVT1-USR5-001',2,6,'2026-12-16 19:05:00',0),(2,2,6,'QR-EVT2-USR6-002',1,NULL,'2026-12-12 10:00:00',1),(3,3,7,'QR-EVT3-USR7-003',1,NULL,'2026-12-14 15:30:00',1),(4,4,8,'QR-EVT4-USR8-004',2,NULL,'2026-12-17 11:20:00',0),(5,5,5,'QR-EVT5-USR5-005',1,NULL,'2026-12-18 09:00:00',0);
/*!40000 ALTER TABLE `asistente_evento` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `comentario`
--

LOCK TABLES `comentario` WRITE;
/*!40000 ALTER TABLE `comentario` DISABLE KEYS */;
INSERT INTO `comentario` VALUES (1,1,1,5,NULL,5,'Comida espectacular y trato inmejorable en la terraza.',0,NULL,0,NULL,'2026-12-16 12:00:00'),(2,1,NULL,2,1,NULL,'¡Muchas gracias Miguel! Nos alegra que disfrutases del menú.',0,NULL,0,NULL,'2026-12-16 15:30:00'),(3,3,3,7,NULL,4,'El aula es muy cómoda y el proyector se ve genial.',0,NULL,0,NULL,'2026-12-11 10:00:00'),(4,2,NULL,6,NULL,5,'Ana es una profesional de diez, me encantó el corte.',0,NULL,0,NULL,'2026-12-14 19:20:00'),(5,4,4,5,NULL,2,'Me costó bastante gestionar la cancelación por la web.',1,'2026-12-15 09:00:00',0,NULL,'2026-12-14 20:00:00'),(6,5,NULL,8,NULL,1,'Comentario con lenguaje inapropiado y spam comercial.',4,'2026-12-10 11:00:00',1,'Incumplimiento de normas de comunidad','2026-12-10 10:00:00');
/*!40000 ALTER TABLE `comentario` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `configuracion`
--

LOCK TABLES `configuracion` WRITE;
/*!40000 ALTER TABLE `configuracion` DISABLE KEYS */;
INSERT INTO `configuracion` VALUES (1,'nombre_sitio','ReservaFácil DAW'),(2,'email_soporte','soporte@reservafacil.es'),(3,'moneda_defecto','EUR'),(4,'horas_recordatorio_reserva','24'),(5,'max_denuncias_bloqueo','3'),(6,'elementos_por_pagina','10');
/*!40000 ALTER TABLE `configuracion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `etiqueta`
--

LOCK TABLES `etiqueta` WRITE;
/*!40000 ALTER TABLE `etiqueta` DISABLE KEYS */;
INSERT INTO `etiqueta` VALUES (1,'Terraza','Dispone de espacio exterior habilitado',1),(2,'Pet Friendly','Se admiten mascotas en el establecimiento',1),(3,'WiFi Gratis','Conexión a internet inalámbrica gratuita para clientes',1),(4,'Accesible','Adaptado para personas con movilidad reducida',1),(5,'Opciones Veganas','Carta o productos aptos para dieta vegana',1),(6,'Parking Cercano','Aparcamiento público o privado a menos de 200m',0);
/*!40000 ALTER TABLE `etiqueta` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `evento`
--

LOCK TABLES `evento` WRITE;
/*!40000 ALTER TABLE `evento` DISABLE KEYS */;
INSERT INTO `evento` VALUES (1,1,'Cata de Vinos de la Rioja','cata-vinos-rioja-2026','Cata guiada por sumiller con maridaje de tapas.','2026-12-22 19:30:00','2026-12-22 22:00:00',30,25.00,'/img/eventos/cata_vinos.jpg',1),(2,2,'Taller de Peinados de Fiesta','taller-peinados-fiesta','Aprende recogidos fáciles para estas navidades.','2026-12-20 17:00:00','2026-12-20 19:30:00',15,18.00,'/img/eventos/taller_peinados.jpg',1),(3,3,'Meetup Desarrollo Web Fullstack','meetup-dev-web-2026','Charlas técnicas y networking para programadores.','2027-01-14 18:00:00','2027-01-14 21:00:00',50,0.00,'/img/eventos/meetup_web.jpg',1),(4,4,'Showcooking de Ramen Artesanal','showcooking-ramen-artesanal','Elaboración en directo del caldo y los fideos.','2027-01-20 20:00:00','2027-01-20 22:30:00',20,35.00,'/img/eventos/ramen_show.jpg',1),(5,5,'Seminario de Prevención de Lesiones','seminario-prevencion-lesiones','Consejos prácticos para corredores y deportistas.','2027-02-05 18:30:00','2027-02-05 20:30:00',25,10.00,'/img/eventos/fisio_seminario.jpg',1);
/*!40000 ALTER TABLE `evento` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `excepcion_calendario`
--

LOCK TABLES `excepcion_calendario` WRITE;
/*!40000 ALTER TABLE `excepcion_calendario` DISABLE KEYS */;
INSERT INTO `excepcion_calendario` VALUES (1,1,'2026-12-25',1,NULL,NULL,'Festivo de Navidad'),(2,1,'2026-12-24',0,'12:00:00','17:00:00','Horario especial de Nochebuena'),(3,2,'2027-01-01',1,NULL,NULL,'Año Nuevo'),(4,3,'2026-12-31',0,'08:30:00','14:00:00','Cierre anticipado Fin de Año'),(5,5,'2026-12-26',1,NULL,NULL,'Descanso del personal');
/*!40000 ALTER TABLE `excepcion_calendario` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `horario_semanal`
--

LOCK TABLES `horario_semanal` WRITE;
/*!40000 ALTER TABLE `horario_semanal` DISABLE KEYS */;
INSERT INTO `horario_semanal` VALUES (1,1,NULL,2,'13:00:00','23:30:00'),(2,1,NULL,3,'13:00:00','23:30:00'),(3,1,1,5,'13:00:00','23:59:00'),(4,2,3,1,'09:30:00','20:00:00'),(5,3,4,1,'08:30:00','21:00:00'),(6,4,NULL,6,'12:30:00','23:00:00'),(7,5,6,4,'09:00:00','19:30:00');
/*!40000 ALTER TABLE `horario_semanal` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `incidencia`
--

LOCK TABLES `incidencia` WRITE;
/*!40000 ALTER TABLE `incidencia` DISABLE KEYS */;
INSERT INTO `incidencia` VALUES (1,'2026-12-15 11:05:00','A','Aviso de mantenimiento programado del servidor el domingo.',NULL,2,1,NULL,NULL,'2026-12-15 12:00:00',NULL),(2,'2026-12-15 11:10:00','N','Se ha registrado una nueva reserva en su negocio.',5,2,1,1,NULL,'2026-12-15 11:30:00',NULL),(3,'2026-12-19 14:00:00','R','Recordatorio: tiene una reserva mañana a las 14:00.',NULL,5,1,1,NULL,NULL,NULL),(4,'2026-12-10 11:00:00','D','Denuncia recibida por posible spam en reseña.',6,NULL,5,NULL,6,'2026-12-10 11:30:00','2026-12-10 12:00:00'),(5,'2026-12-14 10:00:00','C','Consulta sobre disponibilidad para grupo de 20 personas.',7,4,3,NULL,NULL,'2026-12-14 12:15:00',NULL),(6,'2026-12-10 12:05:00','B','Comentario bloqueado automáticamente tras revisión.',1,8,5,NULL,6,NULL,'2026-12-10 12:05:00');
/*!40000 ALTER TABLE `incidencia` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `lista_espera`
--

LOCK TABLES `lista_espera` WRITE;
/*!40000 ALTER TABLE `lista_espera` DISABLE KEYS */;
INSERT INTO `lista_espera` VALUES (1,5,1,1,'2026-12-26','20:30 - 22:30',2,'2026-12-15 18:00:00','activa'),(2,6,2,3,'2026-12-21','10:00 - 13:00',1,'2026-12-12 09:30:00','notificada'),(3,7,3,4,'2026-12-10','09:00 - 17:00',15,'2026-11-28 11:00:00','convertida'),(4,8,4,5,'2026-12-01','21:00 - 22:30',2,'2026-11-20 14:15:00','expirada'),(5,6,1,1,'2026-12-27','13:30 - 15:30',4,'2026-12-17 10:00:00','activa');
/*!40000 ALTER TABLE `lista_espera` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `log`
--

LOCK TABLES `log` WRITE;
/*!40000 ALTER TABLE `log` DISABLE KEYS */;
INSERT INTO `log` VALUES (1,'2026-12-18 08:00:00','I','Auth','Inicio de sesión correcto del usuario admin_sys.'),(2,'2026-12-18 08:15:22','D','Reservas','Consultando disponibilidad para negocio ID 1 en fecha 2026-12-20.'),(3,'2026-12-18 09:05:10','A','Notificaciones','Cola de correos con ligero retraso de 2 minutos.'),(4,'2026-12-18 09:30:45','E','PasarelaPago','Error de conexión timeout con PayPal en TXN_PP_44006.'),(5,'2026-12-18 10:00:00','I','Sistema','Copia de seguridad diaria completada con éxito.');
/*!40000 ALTER TABLE `log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `negocio`
--

LOCK TABLES `negocio` WRITE;
/*!40000 ALTER TABLE `negocio` DISABLE KEYS */;
INSERT INTO `negocio` VALUES (1,2,2,'Restaurante El Olivo','restaurante-el-olivo','Cocina mediterránea tradicional con terraza climatizada.','Calle Mayor 45','Madrid','28013','911234567','reservas@elolivo.es',24,1,'2026-01-18 10:00:00'),(2,3,4,'Salón Estilo Urbano','salon-estilo-urbano','Especialistas en corte moderno, balayage y cuidado capilar.','Avenida de la Constitución 12','Valencia','46002','961234567','hola@estilourbano.es',12,1,'2026-01-25 11:30:00'),(3,4,5,'Espacio Crea Coworking','espacio-crea-coworking','Salas de reuniones equipadas y aulas para formación.','Calle Balmes 120','Barcelona','08008','931234567','info@espaciocrea.es',48,1,'2026-02-05 09:00:00'),(4,2,7,'Sakura Ramen & Sushi','sakura-ramen-sushi','Auténtica experiencia japonesa en el centro de la ciudad.','Calle Serrano 88','Madrid','28006','912345678','contacto@sakuraramen.es',24,1,'2026-02-12 13:00:00'),(5,3,6,'Clínica FisioVital','clinica-fisiovital','Fisioterapia deportiva, osteopatía y rehabilitación.','Calle Sierpes 30','Sevilla','41004','954123456','citas@fisiovital.es',24,1,'2026-02-20 10:45:00');
/*!40000 ALTER TABLE `negocio` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `negocio_etiqueta`
--

LOCK TABLES `negocio_etiqueta` WRITE;
/*!40000 ALTER TABLE `negocio_etiqueta` DISABLE KEYS */;
INSERT INTO `negocio_etiqueta` VALUES (1,1,1),(2,1,4),(3,1,5),(4,2,2),(5,2,3),(6,3,3),(7,3,4),(8,4,5);
/*!40000 ALTER TABLE `negocio_etiqueta` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `notificacion`
--

LOCK TABLES `notificacion` WRITE;
/*!40000 ALTER TABLE `notificacion` DISABLE KEYS */;
INSERT INTO `notificacion` VALUES (1,5,1,'confirmacion_reserva','Confirmación de tu reserva en El Olivo','Tu reserva RES-2026-0001 ha sido confirmada.','2026-12-15 11:00:00','2026-12-15 11:00:05','enviada','2026-12-15 11:00:00'),(2,5,1,'recordatorio_previo','Recordatorio: reserva mañana','Te esperamos mañana a las 14:00 en Restaurante El Olivo.','2026-12-19 14:00:00',NULL,'pendiente','2026-12-15 11:00:00'),(3,5,4,'cancelacion','Cancelación de reserva RES-2026-0004','Hemos procesado la cancelación de tu reserva.','2026-12-13 18:05:00',NULL,'fallida','2026-12-13 18:00:00'),(4,6,2,'modificacion','Cambio de horario en tu cita','Tu cita en Salón Estilo Urbano ha sido ajustada.','2026-12-18 10:00:00',NULL,'cancelada','2026-12-17 17:00:00'),(5,7,3,'confirmacion_reserva','Reserva de Aula Magna confirmada','Tu reserva RES-2026-0003 está lista.','2026-12-01 09:20:00','2026-12-01 09:20:10','enviada','2026-12-01 09:15:00');
/*!40000 ALTER TABLE `notificacion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `pago`
--

LOCK TABLES `pago` WRITE;
/*!40000 ALTER TABLE `pago` DISABLE KEYS */;
INSERT INTO `pago` VALUES (1,1,'tarjeta','fianza',15.00,'EUR','TXN_STR_99001','pagado','2026-12-15 11:00:00'),(2,2,'paypal','fianza',20.00,'EUR','TXN_PP_88002','pendiente','2026-12-17 16:30:00'),(3,3,'tarjeta','total',220.00,'EUR','TXN_STR_77003','pagado','2026-12-01 09:15:00'),(4,4,'otro','fianza',10.00,'EUR','TXN_BIZ_66004','reembolsado_total','2026-12-10 12:00:00'),(5,5,'tarjeta','total',42.00,'EUR','TXN_STR_55005','reembolsado_parcial','2026-12-09 14:20:00'),(6,NULL,'paypal','total',25.00,'EUR','TXN_PP_44006','fallido','2026-12-16 19:00:00');
/*!40000 ALTER TABLE `pago` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `patrocinador`
--

LOCK TABLES `patrocinador` WRITE;
/*!40000 ALTER TABLE `patrocinador` DISABLE KEYS */;
INSERT INTO `patrocinador` VALUES (2,'B12345678','Grupo Gastronómico Sol S.L.','910111222','https://gruposol.es','2026-01-16 10:00:00'),(3,'B87654321','Estética Avanzada Norte S.L.','910333444','https://esteticanorte.es','2026-01-21 11:00:00'),(4,'B11223344','Coworking Innova Madrid S.A.','910555666','https://innovamadrid.es','2026-02-02 09:30:00'),(7,'A99887766','Distribuciones Deportivas Pro S.A.','910777888','https://deportespro.es','2026-03-02 12:00:00'),(8,'B55443322','Eventos y Cultura Levante S.L.','960111222','https://eventoscultura.es','2026-03-06 10:15:00');
/*!40000 ALTER TABLE `patrocinador` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `recurso`
--

LOCK TABLES `recurso` WRITE;
/*!40000 ALTER TABLE `recurso` DISABLE KEYS */;
INSERT INTO `recurso` VALUES (1,1,'Mesa 1 Terraza','mesa',4,'Mesa exterior junto al jardín',1),(2,1,'Mesa 5 Salón Interior','mesa',6,'Mesa amplia para grupos en salón climatizado',1),(3,2,'Estilista Ana','profesional',1,'Especialista en coloración y cortes',1),(4,3,'Aula Magna 2','aula',25,'Equipada con pizarra digital y proyector 4K',1),(5,3,'Sala de Juntas Cristal','sala',8,'Ideal para reuniones ejecutivas y videoconferencias',1),(6,5,'Camilla y Láser Alta Potencia','equipamiento',1,'Box 2 equipado para rehabilitación deportiva',1);
/*!40000 ALTER TABLE `recurso` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `recurso_servicio`
--

LOCK TABLES `recurso_servicio` WRITE;
/*!40000 ALTER TABLE `recurso_servicio` DISABLE KEYS */;
INSERT INTO `recurso_servicio` VALUES (1,1),(2,1),(3,2),(3,3),(4,4),(6,6);
/*!40000 ALTER TABLE `recurso_servicio` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `reserva`
--

LOCK TABLES `reserva` WRITE;
/*!40000 ALTER TABLE `reserva` DISABLE KEYS */;
INSERT INTO `reserva` VALUES (1,'RES-2026-0001',5,1,1,1,'2026-12-20 14:00:00','2026-12-20 16:00:00',2,'es','Mesa cerca de la estufa por favor.',1,NULL,NULL,1,5),(2,'RES-2026-0002',6,2,3,3,'2026-12-19 10:00:00','2026-12-19 12:30:00',1,'es','Llevo el pelo teñido de hace 3 meses.',0,NULL,NULL,0,6),(3,'RES-2026-0003',7,3,4,4,'2026-12-10 09:00:00','2026-12-10 17:00:00',15,'es','Necesitamos adaptador HDMI.',2,NULL,NULL,1,7),(4,'RES-2026-0004',5,4,5,NULL,'2026-12-15 21:00:00','2026-12-15 22:30:00',2,'es','Sin alergias.',3,'2026-12-13 18:00:00','Imprevisto laboral',0,5),(5,'RES-2026-0005',6,5,6,6,'2026-12-12 11:00:00','2026-12-12 12:00:00',1,'es','Dolor en el hombro derecho.',4,'2026-12-11 09:00:00','Baja médica del especialista',0,3),(6,'RES-2026-0006',8,1,1,2,'2026-12-05 21:00:00','2026-12-05 23:00:00',4,'en','Allergic to nuts.',5,NULL,NULL,1,8);
/*!40000 ALTER TABLE `reserva` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `sector`
--

LOCK TABLES `sector` WRITE;
/*!40000 ALTER TABLE `sector` DISABLE KEYS */;
INSERT INTO `sector` VALUES (1,NULL,'Restauración','restauracion','Bares, cafeterías y restaurantes'),(2,1,'Cocina Mediterránea','cocina-mediterranea','Arroces, tapas y producto local'),(3,NULL,'Belleza y Bienestar','belleza-bienestar','Peluquerías, centros de estética y spas'),(4,3,'Peluquería','peluqueria','Corte, coloración y tratamientos capilares'),(5,NULL,'Formación y Coworking','formacion-coworking','Aulas, salas de reuniones y espacios de trabajo'),(6,NULL,'Salud y Deporte','salud-deporte','Fisioterapia, entrenadores y pistas deportivas'),(7,1,'Cocina Asiática','cocina-asiatica','Sushi, ramen y fusión oriental');
/*!40000 ALTER TABLE `sector` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `seguimiento`
--

LOCK TABLES `seguimiento` WRITE;
/*!40000 ALTER TABLE `seguimiento` DISABLE KEYS */;
INSERT INTO `seguimiento` VALUES (1,5,1,NULL,NULL,'2026-12-10 10:00:00'),(2,6,NULL,4,NULL,'2026-12-11 12:30:00'),(3,7,3,NULL,3,'2026-12-12 16:45:00'),(4,8,NULL,2,NULL,'2026-12-14 09:15:00'),(5,5,NULL,NULL,1,'2026-12-15 20:00:00');
/*!40000 ALTER TABLE `seguimiento` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `servicio`
--

LOCK TABLES `servicio` WRITE;
/*!40000 ALTER TABLE `servicio` DISABLE KEYS */;
INSERT INTO `servicio` VALUES (1,1,'Menú Degustación Mediterráneo','Cinco platos con maridaje opcional.',120,45.00,1,15.00,1),(2,2,'Corte y Peinado','Incluye lavado con masaje capilar y secado.',45,28.00,0,0.00,1),(3,2,'Coloración Balayage','Técnica de iluminación natural con matiz.',150,95.00,1,20.00,1),(4,3,'Alquiler Aula Día Completo','Uso de aula equipada de 9:00 a 18:00.',480,220.00,1,50.00,1),(5,4,'Mesa Omakase','Selección del chef de 12 piezas de sushi y ramen.',90,52.00,1,10.00,1),(6,5,'Sesión Fisioterapia 1h','Evaluación manual y tratamiento específico.',60,42.00,0,0.00,1);
/*!40000 ALTER TABLE `servicio` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `usuario`
--

LOCK TABLES `usuario` WRITE;
/*!40000 ALTER TABLE `usuario` DISABLE KEYS */;
INSERT INTO `usuario` VALUES (1,'Admin','Sistema Principal','admin@reservafacil.es','600000001','2026-01-10 09:00:00','admin','Admin','Admin'),(2,'Laura','Martínez Gómez','laura.gestor@ejemplo.es','611111111','2026-01-15 10:30:00','gestor','Laura','Laura'),(3,'Carlos','Ruiz Sánchez','carlos.gestor@ejemplo.es','622222222','2026-01-20 11:15:00','gestor','Carlos','Carlos'),(4,'Elena','Navarro Pérez','elena.gestor@ejemplo.es','633333333','2026-02-01 12:00:00','gestor','Elena','Elena'),(5,'Miguel','Torres Díaz','miguel.cliente@ejemplo.es','644444444','2026-02-10 16:45:00','cliente','Miguel','Miguel'),(6,'Sofía','López Herrera','sofia.cliente@ejemplo.es','655555555','2026-02-14 18:20:00','cliente','Sofia','Sofia'),(7,'Javier','Moreno Castro','javier.cliente@ejemplo.es','666666666','2026-03-01 09:10:00','cliente','Javier','Javier'),(8,'Lucía','Fernández Gil','lucia.patrocinador@ejemplo.es','677777777','2026-03-05 14:00:00','patrocinador','Lucia','Lucia');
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

-- Dump completed on 2026-12-18 11:41:23
