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
