# Documentación de Base de Datos: Plataforma de Reservas, Catálogo y Eventos

Base de datos: **`daw2_2627_D_reservas`** (codificación `utf8mb4` / `utf8mb4_unicode_ci`).

Todas las tablas están definidas en singular y todas las claves se componen de la misma forma: `id_` + nombre de la tabla de la que es clave.

- **`slug`** se utiliza para las URL sin necesidad de mostrar el id ni otros datos (ej. en `sector` aparecería `salones-belleza` en la URL y no el `id_sector`).
- Los atributos que son **`UK`** (_Unique Key_) son aquellos que no pueden estar repetidos.
- Los atributos que son **`IDX`** (_Index_) facilitan la búsqueda por ese campo al usar filtros.
- Los atributos de tipo **`TINYINT(1)`** solo aceptan `0` o `1`, siendo `1` el `true` y `0` el `false`.

---

## 1. `usuario`

Representa a los usuarios registrados en la plataforma (clientes, gestores de negocio, administradores y patrocinadores).

| Atributo         | Tipo de Dato   | Nulo | Clave | Descripción                                                                            |
| :--------------- | :------------- | :--: | :---: | :------------------------------------------------------------------------------------- |
| `id_usuario`     | `INT UNSIGNED` |  NO  |  PK   | Id único del usuario (`AUTO_INCREMENT`).                                               |
| `nombre`         | `VARCHAR(100)` |  NO  |   -   | Nombre de pila.                                                                        |
| `apellidos`      | `VARCHAR(255)` |  SÍ  |   -   | Apellidos del usuario (`DEFAULT NULL`).                                                |
| `email`          | `VARCHAR(150)` |  NO  |  UK   | Correo electrónico (`uk_usuario_email`).                                               |
| `telefono`       | `VARCHAR(25)`  |  SÍ  |   -   | Teléfono de contacto.                                                                  |
| `fecha_creacion` | `DATETIME`     |  NO  |   -   | Fecha de creación automática (`DEFAULT CURRENT_TIMESTAMP`).                            |
| `rol`            | `ENUM`         |  NO  |   -   | Tipo: `'cliente'`, `'gestor'`, `'admin'`, `'patrocinador'` (`DEFAULT 'cliente'`).      |
| `password`       | `VARCHAR(255)` |  NO  |   -   | Contraseña encriptada del usuario.                                                     |
| `username`       | `VARCHAR(100)` |  NO  |   -   | Nombre de usuario para inicio de sesión.                                               |

---

## 2. `sector`

Define la clasificación de los negocios mediante una estructura jerárquica de árbol (categorías padre y subcategorías hijas).

| Atributo          | Tipo de Dato   | Nulo | Clave | Descripción                                                               |
| :---------------- | :------------- | :--: | :---: | :------------------------------------------------------------------------ |
| `id_sector`       | `INT UNSIGNED` |  NO  |  PK   | Id único del sector (`AUTO_INCREMENT`).                                   |
| `id_sector_padre` | `INT UNSIGNED` |  SÍ  | FK, IDX | Referencia a `sector.id_sector`. Es `NULL` si se trata de un sector raíz. |
| `nombre`          | `VARCHAR(100)` |  NO  |   -   | Nombre visible del sector.                                                |
| `slug`            | `VARCHAR(120)` |  NO  |  UK   | Id normalizado para URLs y filtrado (`uk_sector_slug`).                   |
| `descripcion`     | `TEXT`         |  SÍ  |   -   | Descripción.                                                              |

---

## 3. `etiqueta`

Almacena palabras clave utilizadas para alimentar la nube de etiquetas de la portada y los filtros de búsqueda avanzada.

| Atributo      | Tipo de Dato   | Nulo | Clave | Descripción                                                                              |
| :------------ | :------------- | :--: | :---: | :--------------------------------------------------------------------------------------- |
| `id_etiqueta` | `INT UNSIGNED` |  NO  |  PK   | Id único de la etiqueta (`AUTO_INCREMENT`).                                              |
| `nombre`      | `VARCHAR(50)`  |  NO  |  UK   | Texto visible de la etiqueta (`uk_etiqueta_nombre`).                                     |
| `descripcion` | `VARCHAR(255)` |  SÍ  |   -   | Descripción breve de la etiqueta.                                                        |
| `revisada`    | `TINYINT(1)`   |  NO  |   -   | Indica si la etiqueta ha sido validada por moderación (`1` = sí, `0` = no, `DEFAULT 0`). |

---

## 4. `negocio`

Entidad central del catálogo. Representa cualquier establecimiento.

| Atributo             | Tipo de Dato   | Nulo | Clave | Descripción                                                                       |
| :------------------- | :------------- | :--: | :---: | :-------------------------------------------------------------------------------- |
| `id_negocio`         | `INT UNSIGNED` |  NO  |  PK   | Id único del negocio (`AUTO_INCREMENT`).                                          |
| `id_usuario_gestor`  | `INT UNSIGNED` |  NO  | FK, IDX | Referencia a `usuario.id_usuario` (propietario).                                  |
| `id_sector`          | `INT UNSIGNED` |  NO  | FK, IDX | Referencia a `sector.id_sector` al que pertenece el negocio.                      |
| `nombre`             | `VARCHAR(150)` |  NO  |   -   | Nombre del establecimiento.                                                       |
| `slug`               | `VARCHAR(170)` |  NO  |  UK   | Id normalizado para URLs y filtrado (`uk_negocio_slug`).                          |
| `descripcion`        | `TEXT`         |  SÍ  |   -   | Descripción.                                                                      |
| `direccion`          | `VARCHAR(255)` |  NO  |   -   | Dirección postal física del local.                                                |
| `ciudad`             | `VARCHAR(100)` |  NO  |  IDX  | Localidad o municipio.                                                            |
| `codigo_postal`      | `VARCHAR(15)`  |  SÍ  |   -   | Código postal de la ubicación.                                                    |
| `telefono`           | `VARCHAR(25)`  |  SÍ  |   -   | Teléfono de atención al cliente.                                                  |
| `email_contacto`     | `VARCHAR(150)` |  SÍ  |   -   | Correo electrónico del negocio.                                                   |
| `margen_cancelacion` | `INT UNSIGNED` |  NO  |   -   | Horas mínimas de antelación para reembolso de fianza (`DEFAULT 24`).              |
| `activo`             | `TINYINT(1)`   |  NO  |   -   | Indica si el negocio acepta reservas (`1` = activo, `0` = inactivo, `DEFAULT 1`). |
| `fecha_creacion`     | `DATETIME`     |  NO  |   -   | Fecha y hora de alta del negocio (`DEFAULT CURRENT_TIMESTAMP`).                   |

---

## 5. `negocio_etiqueta`

Tabla intermedia para unir los id de `negocio` y `etiqueta` (`N:M`).

| Atributo              | Tipo de Dato   | Nulo | Clave  | Descripción                                                       |
| :-------------------- | :------------- | :--: | :----: | :---------------------------------------------------------------- |
| `id_negocio_etiqueta` | `INT UNSIGNED` |  NO  |   PK   | Id único de la asociación (`AUTO_INCREMENT`).                     |
| `id_negocio`          | `INT UNSIGNED` |  NO  | FK, UK | Referencia a `negocio.id_negocio` (única junto a `id_etiqueta`).  |
| `id_etiqueta`         | `INT UNSIGNED` |  NO  | FK, UK | Referencia a `etiqueta.id_etiqueta` (única junto a `id_negocio`). |

---

## 6. `recurso`

Modela las unidades reservables o de capacidad dentro de cada negocio, adaptándose según el sector.

| Atributo      | Tipo de Dato   | Nulo | Clave | Descripción                                                                       |
| :------------ | :------------- | :--: | :---: | :-------------------------------------------------------------------------------- |
| `id_recurso`  | `INT UNSIGNED` |  NO  |  PK   | Id único del recurso (`AUTO_INCREMENT`).                                          |
| `id_negocio`  | `INT UNSIGNED` |  NO  | FK, IDX | Referencia a `negocio.id_negocio` al que pertenece el recurso.                    |
| `nombre`      | `VARCHAR(120)` |  NO  |   -   | Nombre identificador (ej. Mesa 4 Terraza, Estilista Laura, Aula 2).               |
| `tipo`        | `ENUM`         |  NO  |   -   | Tipo de recurso: `'mesa'`, `'profesional'`, `'aula'`, `'sala'`, `'equipamiento'`. |
| `capacidad`   | `INT UNSIGNED` |  NO  |   -   | Aforo máximo simultáneo de este recurso (`DEFAULT 1`).                            |
| `descripcion` | `VARCHAR(255)` |  SÍ  |   -   | Descripción.                                                                      |
| `activo`      | `TINYINT(1)`   |  NO  |   -   | Indica si el recurso está operativo (`DEFAULT 1`).                                |

---

## 7. `servicio`

Representa las prestaciones o citas periódicas que ofrece un negocio dentro de su horario habitual (ej. _Corte de pelo_, _Reserva de mesa_, _Clase de cerámica_).

| Atributo           | Tipo de Dato    | Nulo | Clave | Descripción                                                        |
| :----------------- | :-------------- | :--: | :---: | :----------------------------------------------------------------- |
| `id_servicio`      | `INT UNSIGNED`  |  NO  |  PK   | Id único del servicio (`AUTO_INCREMENT`).                          |
| `id_negocio`       | `INT UNSIGNED`  |  NO  | FK, IDX | Referencia a `negocio.id_negocio` que ofrece el servicio.          |
| `nombre`           | `VARCHAR(150)`  |  NO  |   -   | Nombre comercial del servicio.                                     |
| `descripcion`      | `TEXT`          |  SÍ  |   -   | Descripción.                                                       |
| `duracion_minutos` | `INT UNSIGNED`  |  NO  |   -   | Tiempo que ocupa cada reserva en el calendario (`DEFAULT 60`).     |
| `precio`           | `DECIMAL(10,2)` |  NO  |   -   | Coste total del servicio (`DEFAULT 0.00`).                         |
| `requiere_fianza`  | `TINYINT(1)`    |  NO  |   -   | Indica si exige depósito previo (`DEFAULT 0`).                     |
| `importe_fianza`   | `DECIMAL(10,2)` |  NO  |   -   | Cantidad económica exigida como fianza o señal (`DEFAULT 0.00`).   |
| `activo`           | `TINYINT(1)`    |  NO  |   -   | Indica si el servicio está operativo (`DEFAULT 1`).                |

---

## 8. `recurso_servicio`

Tabla intermedia para unir los id de `recurso` y `servicio` (`N:M`).

| Atributo      | Tipo de Dato   | Nulo | Clave  | Descripción                          |
| :------------ | :------------- | :--: | :----: | :----------------------------------- |
| `id_recurso`  | `INT UNSIGNED` |  NO  | PK, FK | Referencia a `recurso.id_recurso`.   |
| `id_servicio` | `INT UNSIGNED` |  NO  | PK, FK | Referencia a `servicio.id_servicio`. |

---

## 9. `evento`

Modela actividades con fecha y hora cerrada, venta de entradas y control estricto de aforo global.

| Atributo         | Tipo de Dato    | Nulo | Clave | Descripción                                                              |
| :--------------- | :-------------- | :--: | :---: | :----------------------------------------------------------------------- |
| `id_evento`      | `INT UNSIGNED`  |  NO  |  PK   | Id único del evento (`AUTO_INCREMENT`).                                  |
| `id_negocio`     | `INT UNSIGNED`  |  NO  | FK, IDX | Referencia a `negocio.id_negocio` organizador.                           |
| `titulo`         | `VARCHAR(180)`  |  NO  |   -   | Nombre oficial del evento.                                               |
| `slug`           | `VARCHAR(200)`  |  NO  |  UK   | Id normalizado para URLs y filtrado (`uk_evento_slug`).                  |
| `descripcion`    | `TEXT`          |  SÍ  |   -   | Descripción.                                                             |
| `fecha_inicio`   | `DATETIME`      |  NO  |  IDX  | Fecha y hora exacta de comienzo (índice compuesto con `fecha_fin`).      |
| `fecha_fin`      | `DATETIME`      |  NO  |  IDX  | Fecha y hora exacta de finalización (índice compuesto con `fecha_inicio`). |
| `aforo_total`    | `INT UNSIGNED`  |  NO  |   -   | Número máximo de entradas o plazas disponibles.                          |
| `precio_entrada` | `DECIMAL(10,2)` |  NO  |   -   | Precio por entrada (`DEFAULT 0.00`).                                     |
| `cartel_url`     | `VARCHAR(255)`  |  SÍ  |   -   | Ruta o URL de la imagen promocional/cartel del evento.                   |
| `activo`         | `TINYINT(1)`    |  NO  |   -   | Indica si el evento está publicado y admite inscripciones (`DEFAULT 1`). |

---

## 10. `horario_semanal`

Horarios habituales de apertura de un negocio (y opcionalmente de un recurso concreto).

| Atributo             | Tipo de Dato       | Nulo | Clave | Descripción                                                                |
| :------------------- | :----------------- | :--: | :---: | :------------------------------------------------------------------------- |
| `id_horario_semanal` | `INT UNSIGNED`     |  NO  |  PK   | Id único de la franja horaria (`AUTO_INCREMENT`).                          |
| `id_negocio`         | `INT UNSIGNED`     |  NO  | FK, IDX | Referencia a `negocio.id_negocio` (índice compuesto con `dia_semana`).     |
| `id_recurso`         | `INT UNSIGNED`     |  SÍ  | FK, IDX | Referencia opcional a `recurso.id_recurso` (`DEFAULT NULL`).               |
| `dia_semana`         | `TINYINT UNSIGNED` |  NO  |  IDX  | Día de la semana (`1` = Lunes, `2` = Martes ... `7` = Domingo).            |
| `hora_apertura`      | `TIME`             |  NO  |   -   | Hora de inicio del turno (ej. `09:30:00`).                                 |
| `hora_cierre`        | `TIME`             |  NO  |   -   | Hora de finalización del turno (ej. `14:00:00`).                           |

---

## 11. `excepcion_calendario`

Almacena alteraciones puntuales sobre el horario semanal estándar, como días festivos, vacaciones, bajas de profesionales o aperturas en horario especial.

| Atributo                  | Tipo de Dato   | Nulo | Clave | Descripción                                                                      |
| :------------------------ | :------------- | :--: | :---: | :------------------------------------------------------------------------------- |
| `id_excepcion_calendario` | `INT UNSIGNED` |  NO  |  PK   | Identificador único de la excepción (`AUTO_INCREMENT`).                          |
| `id_negocio`              | `INT UNSIGNED` |  NO  | FK, IDX | Referencia a `negocio.id_negocio` (índice compuesto con `fecha`).                |
| `fecha`                   | `DATE`         |  NO  |  IDX  | Fecha concreta en la que aplica la excepción.                                    |
| `cerrado`                 | `TINYINT(1)`   |  NO  |   -   | `1` = cerrado todo el día; `0` = horario especial (`DEFAULT 1`).                 |
| `hora_apertura_especial`  | `TIME`         |  SÍ  |   -   | Nueva hora de apertura (solo aplica cuando `cerrado = 0`).                       |
| `hora_cierre_especial`    | `TIME`         |  SÍ  |   -   | Nueva hora de cierre (solo aplica cuando `cerrado = 0`).                         |
| `motivo`                  | `VARCHAR(200)` |  SÍ  |   -   | Justificación visible o interna (ej. _Festivo local_, _Vacaciones_).             |

---

## 12. `reserva`

Registra las citas y reservas de servicios efectuadas por los usuarios en un negocio y recurso concreto.

| Atributo               | Tipo de Dato       | Nulo | Clave | Descripción                                                                                                                  |
| :--------------------- | :----------------- | :--: | :---: | :--------------------------------------------------------------------------------------------------------------------------- |
| `id_reserva`           | `INT UNSIGNED`     |  NO  |  PK   | Id único de la reserva (`AUTO_INCREMENT`).                                                                                   |
| `codigo_localizador`   | `VARCHAR(20)`      |  NO  |  UK   | Código alfanumérico único de identificación (`uk_reserva_localizador`).                                                      |
| `id_usuario`           | `INT UNSIGNED`     |  NO  | FK, IDX | Referencia a `usuario.id_usuario` (cliente titular).                                                                         |
| `id_negocio`           | `INT UNSIGNED`     |  NO  | FK, IDX | Referencia a `negocio.id_negocio` donde se realiza la reserva.                                                               |
| `id_servicio`          | `INT UNSIGNED`     |  NO  | FK, IDX | Referencia a `servicio.id_servicio` contratado.                                                                              |
| `id_recurso`           | `INT UNSIGNED`     |  SÍ  | FK, IDX | Referencia opcional a `recurso.id_recurso` asignado (`DEFAULT NULL`).                                                        |
| `fecha_hora_inicio`    | `DATETIME`         |  NO  |  IDX  | Fecha y hora de inicio de la reserva.                                                                                        |
| `fecha_hora_fin`       | `DATETIME`         |  NO  |  IDX  | Fecha y hora de finalización prevista.                                                                                       |
| `num_plazas`           | `INT UNSIGNED`     |  NO  |   -   | Número de asistentes o plazas reservadas (`DEFAULT 1`).                                                                      |
| `idioma_cliente`       | `VARCHAR(10)`      |  NO  |   -   | Código de idioma preferido del cliente (`DEFAULT 'es'`).                                                                     |
| `notas_cliente`        | `TEXT`             |  SÍ  |   -   | Observaciones o peticiones especiales del cliente.                                                                           |
| `estado`               | `TINYINT UNSIGNED` |  NO  |   -   | `0`: Pendiente, `1`: Confirmada, `2`: Completada, `3`: Cancelada_Usuario, `4`: Cancelada_Negocio, `5`: No_Show (`DEFAULT 0`). |
| `fecha_cancelacion`    | `DATETIME`         |  SÍ  |   -   | Fecha y hora en que se produjo la cancelación, si aplica.                                                                    |
| `motivo_cancelacion`   | `VARCHAR(255)`     |  SÍ  |   -   | Causa registrada de la cancelación.                                                                                          |
| `recordatorio_enviado` | `TINYINT(1)`       |  NO  |   -   | Indica si ya se notificó el recordatorio previo (`1` = sí, `0` = no, `DEFAULT 0`).                                           |
| `registro_usuario`     | `INT UNSIGNED`     |  NO  | FK, IDX | Referencia a `usuario.id_usuario` que grabó la reserva en el sistema.                                                        |

---

## 13. `pago`

Gestiona las transacciones económicas asociadas tanto a fianzas/pagos de reservas como a la compra de entradas de eventos.

| Atributo              | Tipo de Dato    | Nulo | Clave | Descripción                                                                                                         |
| :-------------------- | :-------------- | :--: | :---: | :------------------------------------------------------------------------------------------------------------------ |
| `id_pago`             | `INT UNSIGNED`  |  NO  |  PK   | Id único del pago (`AUTO_INCREMENT`).                                                                               |
| `id_reserva`          | `INT UNSIGNED`  |  SÍ  | FK, IDX | Referencia a `reserva.id_reserva` (`NULL` si corresponde a entrada de evento).                                      |
| `metodo_pago`         | `ENUM`          |  NO  |   -   | Medio utilizado: `'tarjeta'`, `'paypal'`, `'otro'`.                                                                 |
| `tipo_cobro`          | `ENUM`          |  NO  |   -   | Modalidad del cobro: `'total'`, `'fianza'`.                                                                         |
| `importe`             | `DECIMAL(10,2)` |  NO  |   -   | Cantidad económica abonada.                                                                                         |
| `moneda`              | `CHAR(3)`       |  NO  |   -   | Código ISO de divisa (`DEFAULT 'EUR'`).                                                                             |
| `referencia_pasarela` | `VARCHAR(150)`  |  SÍ  |  IDX  | Identificador de transacción devuelto por la pasarela de pago.                                                      |
| `estado_pago`         | `ENUM`          |  NO  |   -   | Estado: `'pendiente'`, `'pagado'`, `'reembolsado_parcial'`, `'reembolsado_total'`, `'fallido'` (`DEFAULT 'pendiente'`). |
| `fecha_hora`          | `DATETIME`      |  NO  |   -   | Fecha y hora de registro de la operación (`DEFAULT CURRENT_TIMESTAMP`).                                             |

---

## 14. `lista_espera`

Almacena solicitudes de usuarios que desean obtener plaza cuando un servicio o franja horaria está completo.

| Atributo          | Tipo de Dato   | Nulo | Clave | Descripción                                                                                           |
| :---------------- | :------------- | :--: | :---: | :---------------------------------------------------------------------------------------------------- |
| `id_lista_espera` | `INT UNSIGNED` |  NO  |  PK   | Id único de la solicitud en lista de espera (`AUTO_INCREMENT`).                                       |
| `id_usuario`      | `INT UNSIGNED` |  NO  | FK, IDX | Referencia a `usuario.id_usuario` solicitante.                                                        |
| `id_negocio`      | `INT UNSIGNED` |  NO  | FK, IDX | Referencia a `negocio.id_negocio` (índice compuesto con `fecha_deseada`).                             |
| `id_servicio`     | `INT UNSIGNED` |  NO  | FK, IDX | Referencia a `servicio.id_servicio` deseado.                                                          |
| `fecha_deseada`   | `DATE`         |  NO  |  IDX  | Día solicitado por el usuario.                                                                        |
| `franja_horaria`  | `VARCHAR(50)`  |  SÍ  |   -   | Intervalo horario preferido (ej. `'17:00 - 19:00'`).                                                  |
| `num_plazas`      | `INT UNSIGNED` |  NO  |   -   | Número de plazas solicitadas (`DEFAULT 1`).                                                           |
| `fecha_alta`      | `DATETIME`     |  NO  |   -   | Fecha y hora de inscripción en la lista (`DEFAULT CURRENT_TIMESTAMP`).                                |
| `estado`          | `ENUM`         |  NO  |   -   | Estado de la solicitud: `'activa'`, `'notificada'`, `'convertida'`, `'expirada'` (`DEFAULT 'activa'`). |

---

## 15. `asistente_evento`

Registra las inscripciones y entradas emitidas para los eventos organizados en la plataforma.

| Atributo                | Tipo de Dato   | Nulo | Clave | Descripción                                                                     |
| :---------------------- | :------------- | :--: | :---: | :------------------------------------------------------------------------------ |
| `id_asistente_evento`   | `INT UNSIGNED` |  NO  |  PK   | Id único de la inscripción al evento (`AUTO_INCREMENT`).                        |
| `id_evento`             | `INT UNSIGNED` |  NO  | FK, IDX | Referencia a `evento.id_evento`.                                                |
| `id_usuario`            | `INT UNSIGNED` |  NO  | FK, IDX | Referencia a `usuario.id_usuario` asistente.                                    |
| `codigo_entrada_qr`     | `VARCHAR(100)` |  NO  |  UK   | Código único asociado al QR de acceso (`uk_asistente_qr`).                      |
| `num_entradas`          | `INT UNSIGNED` |  NO  |   -   | Cantidad de entradas adquiridas en la inscripción (`DEFAULT 1`).                |
| `id_pago`               | `INT UNSIGNED` |  SÍ  | FK, IDX | Referencia opcional a `pago.id_pago` (`NULL` si el evento es gratuito).         |
| `fecha_inscripcion`     | `DATETIME`     |  NO  |   -   | Fecha y hora en que se emitió la entrada (`DEFAULT CURRENT_TIMESTAMP`).         |
| `asistencia_confirmada` | `TINYINT(1)`   |  NO  |   -   | Indica si el acceso fue validado en puerta (`1` = sí, `0` = no, `DEFAULT 0`).   |

---

## 16. `comentario`

Almacena reseñas, puntuaciones y respuestas anidadas sobre los negocios de la plataforma. Incluye restricción `CHECK` (`chk_com_puntuacion`) para limitar `puntuacion` a valores entre `1` y `5` o `NULL`.

| Atributo                 | Tipo de Dato       | Nulo | Clave | Descripción                                                                      |
| :----------------------- | :----------------- | :--: | :---: | :------------------------------------------------------------------------------- |
| `id_comentario`          | `INT UNSIGNED`     |  NO  |  PK   | Id único del comentario (`AUTO_INCREMENT`).                                      |
| `id_negocio`             | `INT UNSIGNED`     |  NO  | FK, IDX | Referencia a `negocio.id_negocio` valorado.                                      |
| `id_reserva`             | `INT UNSIGNED`     |  SÍ  | FK, IDX | Referencia opcional a `reserva.id_reserva` verificada.                           |
| `id_usuario`             | `INT UNSIGNED`     |  NO  | FK, IDX | Referencia a `usuario.id_usuario` autor.                                         |
| `id_comentario_padre`    | `INT UNSIGNED`     |  SÍ  | FK, IDX | Referencia a `comentario.id_comentario` si es una respuesta (`NULL` si es raíz). |
| `puntuacion`             | `TINYINT UNSIGNED` |  SÍ  |   -   | Valoración del `1` al `5` (`NULL` si es respuesta a otro comentario).            |
| `texto`                  | `TEXT`             |  NO  |   -   | Contenido textual de la reseña o respuesta.                                      |
| `num_denuncias`          | `INT UNSIGNED`     |  NO  |   -   | Contador de reportes recibidos por moderación (`DEFAULT 0`).                     |
| `fecha_primera_denuncia` | `DATETIME`         |  SÍ  |   -   | Fecha y hora del primer reporte recibido.                                        |
| `bloqueado`              | `TINYINT(1)`       |  NO  |   -   | Indica si el comentario está oculto por moderación (`1` = bloqueado, `DEFAULT 0`). |
| `motivo_bloqueo`         | `VARCHAR(255)`     |  SÍ  |   -   | Justificación del bloqueo administrativo.                                        |
| `fecha_creacion`         | `DATETIME`         |  NO  |   -   | Fecha y hora de publicación (`DEFAULT CURRENT_TIMESTAMP`).                       |

---

## 17. `seguimiento`

Permite a los usuarios suscribirse a novedades de negocios, sectores o eventos concretos.

| Atributo         | Tipo de Dato   | Nulo | Clave | Descripción                                                              |
| :--------------- | :------------- | :--: | :---: | :----------------------------------------------------------------------- |
| `id_seguimiento` | `INT UNSIGNED` |  NO  |  PK   | Id único del seguimiento (`AUTO_INCREMENT`).                             |
| `id_usuario`     | `INT UNSIGNED` |  NO  | FK, IDX | Referencia a `usuario.id_usuario` seguidor.                              |
| `id_negocio`     | `INT UNSIGNED` |  SÍ  | FK, IDX | Referencia a `negocio.id_negocio` seguido (opcional).                    |
| `id_sector`      | `INT UNSIGNED` |  SÍ  | FK, IDX | Referencia a `sector.id_sector` seguido (opcional).                      |
| `id_evento`      | `INT UNSIGNED` |  SÍ  | FK, IDX | Referencia a `evento.id_evento` seguido (opcional).                      |
| `fecha_hora`     | `DATETIME`     |  NO  |   -   | Fecha y hora en que se activó el seguimiento (`DEFAULT CURRENT_TIMESTAMP`). |

---

## 18. `incidencia`

Centraliza avisos, notificaciones, recordatorios, denuncias, consultas y bloqueos entre usuarios, negocios y moderación.

| Atributo                     | Tipo de Dato   | Nulo | Clave | Descripción                                                                                                           |
| :--------------------------- | :------------- | :--: | :---: | :-------------------------------------------------------------------------------------------------------------------- |
| `id_incidencia`              | `INT UNSIGNED` |  NO  |  PK   | Id único de la incidencia o notificación (`AUTO_INCREMENT`).                                                          |
| `fecha_hora`                 | `DATETIME`     |  NO  |  IDX  | Fecha y hora de emisión (`DEFAULT CURRENT_TIMESTAMP`, índice compuesto con `clase`).                                  |
| `clase`                      | `ENUM`         |  NO  |  IDX  | Tipo: `'A'` (Aviso), `'N'` (Notificación), `'R'` (Recordatorio), `'D'` (Denuncia), `'C'` (Consulta), `'B'` (Bloqueo). |
| `texto`                      | `TEXT`         |  NO  |   -   | Contenido del mensaje o reporte.                                                                                      |
| `id_usuario_origen`          | `INT UNSIGNED` |  SÍ  | FK, IDX | Emisor (`NULL` si lo genera automáticamente el sistema).                                                              |
| `id_usuario_destino`         | `INT UNSIGNED` |  SÍ  | FK, IDX | Destinatario (`NULL` si va dirigido a la cola de moderación).                                                         |
| `id_negocio`                 | `INT UNSIGNED` |  SÍ  | FK, IDX | Referencia opcional a `negocio.id_negocio` relacionado.                                                               |
| `id_reserva`                 | `INT UNSIGNED` |  SÍ  | FK, IDX | Referencia opcional a `reserva.id_reserva` relacionada.                                                               |
| `id_comentario`              | `INT UNSIGNED` |  SÍ  | FK, IDX | Referencia opcional a `comentario.id_comentario` denunciado.                                                          |
| `fecha_lectura`              | `DATETIME`     |  SÍ  |   -   | Fecha y hora en que el destinatario leyó el aviso.                                                                    |
| `fecha_aceptacion_moderador` | `DATETIME`     |  SÍ  |   -   | Fecha y hora en que moderación resolvió o aceptó la incidencia.                                                       |

---

## 19. `patrocinador`

Amplía los datos fiscales y comerciales de aquellos usuarios habilitados para publicar campañas publicitarias (relación `1:1` con `usuario`).

| Atributo             | Tipo de Dato   | Nulo | Clave  | Descripción                                                           |
| :------------------- | :------------- | :--: | :----: | :-------------------------------------------------------------------- |
| `id_patrocinador`    | `INT UNSIGNED` |  NO  | PK, FK | Mismo valor que `usuario.id_usuario` (relación `1:1`).                |
| `nif_cif`            | `VARCHAR(20)`  |  NO  |   UK   | Identificador fiscal de la empresa o autónomo (`uk_patrocinador_nif`). |
| `razon_social`       | `VARCHAR(150)` |  NO  |   -    | Nombre fiscal o denominación comercial.                               |
| `telefono_comercial` | `VARCHAR(25)`  |  SÍ  |   -    | Teléfono de contacto comercial.                                       |
| `web_url`            | `VARCHAR(255)` |  SÍ  |   -    | Sitio web corporativo del patrocinador.                               |
| `fecha_alta`         | `DATETIME`     |  NO  |   -    | Fecha y hora de registro (`DEFAULT CURRENT_TIMESTAMP`).               |

---

## 20. `anuncio`

Gestiona los banners y promociones contratadas por los patrocinadores, con segmentación opcional por negocio, sector o evento. Incluye restricción `CHECK` (`chk_anuncio_fechas`: `fecha_fin >= fecha_inicio`).

| Atributo          | Tipo de Dato   | Nulo | Clave | Descripción                                                                       |
| :---------------- | :------------- | :--: | :---: | :-------------------------------------------------------------------------------- |
| `id_anuncio`      | `INT UNSIGNED` |  NO  |  PK   | Id único del anuncio (`AUTO_INCREMENT`).                                          |
| `id_patrocinador` | `INT UNSIGNED` |  NO  | FK, IDX | Referencia a `patrocinador.id_patrocinador`.                                      |
| `titulo`          | `VARCHAR(100)` |  NO  |   -   | Titular principal del anuncio.                                                    |
| `descripcion`     | `TEXT`         |  NO  |   -   | Texto promocional del anuncio.                                                    |
| `imagen`          | `VARCHAR(255)` |  NO  |   -   | Ruta o URL de la creatividad gráfica.                                             |
| `prioridad`       | `INT`          |  NO  |   -   | Peso de ordenación para mostrar anuncios destacados (`DEFAULT 0`).                |
| `visible`         | `TINYINT(1)`   |  NO  |  IDX  | Control de publicación (`1` = visible, `0` = oculto, `DEFAULT 1`).                |
| `id_negocio`      | `INT UNSIGNED` |  SÍ  | FK, IDX | Segmentación opcional a un `negocio.id_negocio` concreto.                         |
| `id_sector`       | `INT UNSIGNED` |  SÍ  | FK, IDX | Segmentación opcional a un `sector.id_sector` concreto.                           |
| `id_evento`       | `INT UNSIGNED` |  SÍ  | FK, IDX | Segmentación opcional a un `evento.id_evento` concreto.                           |
| `fecha_inicio`    | `DATETIME`     |  NO  |  IDX  | Fecha y hora de inicio de vigencia (índice compuesto con `visible` y `fecha_fin`). |
| `fecha_fin`       | `DATETIME`     |  NO  |  IDX  | Fecha y hora de fin de vigencia (`>= fecha_inicio`).                              |

---

## 21. `configuracion`

Almacena pares clave/valor con los parámetros globales de funcionamiento de la aplicación.

| Atributo           | Tipo de Dato   | Nulo | Clave | Descripción                                                                   |
| :----------------- | :------------- | :--: | :---: | :---------------------------------------------------------------------------- |
| `id_configuracion` | `INT UNSIGNED` |  NO  |  PK   | Id único del parámetro de configuración (`AUTO_INCREMENT`).                   |
| `variable`         | `VARCHAR(100)` |  NO  |  UK   | Nombre identificador de la variable del sistema (`uk_configuracion_variable`). |
| `valor`            | `VARCHAR(255)` |  NO  |   -   | Valor asignado al parámetro.                                                  |

---

## 22. `log`

Registra trazas técnicas de auditoría, errores y eventos internos de la aplicación.

| Atributo     | Tipo de Dato   | Nulo | Clave | Descripción                                                                       |
| :----------- | :------------- | :--: | :---: | :-------------------------------------------------------------------------------- |
| `id_log`     | `INT UNSIGNED` |  NO  |  PK   | Id único del registro de log (`AUTO_INCREMENT`).                                  |
| `fecha_hora` | `DATETIME`     |  NO  |  IDX  | Marca temporal del evento (`DEFAULT CURRENT_TIMESTAMP`, índice con `nivel`).      |
| `nivel`      | `ENUM`         |  NO  |  IDX  | Severidad: `'E'` (Error), `'A'` (Aviso), `'I'` (Información), `'D'` (Depuración). |
| `modulo`     | `VARCHAR(100)` |  NO  |   -   | Componente o módulo de la aplicación que genera la traza.                         |
| `texto`      | `TEXT`         |  NO  |   -   | Mensaje detallado del evento registrado.                                          |

---

## 23. `notificacion`

Almacena las confirmaciones y recordatorios automáticos enviados a los clientes sobre sus reservas.

| Atributo           | Tipo de Dato   | Nulo | Clave | Descripción                                                                                                     |
| :----------------- | :------------- | :--: | :---: | :-------------------------------------------------------------------------------------------------------------- |
| `id_notificacion`  | `INT UNSIGNED` |  NO  |  PK   | Id único de la notificación (`AUTO_INCREMENT`).                                                                 |
| `id_usuario`       | `INT UNSIGNED` |  NO  | FK, IDX | Cliente que recibe la notificación (`usuario.id_usuario`).                                                      |
| `id_negocio`       | `INT UNSIGNED` |  NO  | FK, IDX | Negocio que origina la notificación (`negocio.id_negocio`).                                                     |
| `tipo`             | `ENUM`         |  NO  |   -   | Tipo de aviso: `'confirmacion_reserva'`, `'recordatorio_previo'`, `'cancelacion'`, `'modificacion'`.            |
| `asunto`           | `VARCHAR(180)` |  NO  |   -   | Cabecera de la notificación.                                                                                    |
| `mensaje`          | `TEXT`         |  NO  |   -   | Contenido completo del mensaje para el cliente.                                                                 |
| `fecha_programada` | `DATETIME`     |  NO  |  IDX  | Cuándo debe enviarse (índice compuesto con `estado`).                                                           |
| `fecha_envio`      | `DATETIME`     |  SÍ  |   -   | Momento real en el que se efectuó el envío.                                                                     |
| `estado`           | `ENUM`         |  NO  |  IDX  | Estado del envío: `'pendiente'`, `'enviada'`, `'fallida'`, `'cancelada'` (`DEFAULT 'pendiente'`).               |
| `fecha_creacion`   | `DATETIME`     |  NO  |   -   | Fecha y hora de creación automática (`DEFAULT CURRENT_TIMESTAMP`).                                              |

---

## Datos Iniciales Asignados (Carga de Prueba)

La base de datos cuenta con un juego de datos inicial previsto en las **23 tablas** (no incluido en el volcado de estructura `2026-12-11a_BD-Estructura.sql`) para validar todas las relaciones del sistema:

| Tabla                  | Registros Cargados | Resumen de Datos Asignados                                                                                                                                                                                                                                                                                                                  |
| :--------------------- | :----------------: | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `usuario`              |         3          | `1`: Gestor Demo (`gestor@demo.com`), `2`: Laura Cliente (`laura@cliente.com`), `3`: Empresa Patrocinadora SL (`contacto@patrocinador.com`).                                                                                                                                                                                                |
| `sector`               |         7          | 3 categorías raíz (`Gastronomía`, `Belleza y Bienestar`, `Formación y Ocio`) y 4 subcategorías (`Restaurantes`, `Salones de Belleza`, `Talleres y Clases`, `Eventos y Espectáculos`).                                                                                                                                                       |
| `etiqueta`             |         4          | `Terraza`, `Acceso PMR`, `Música en vivo` y `Pet Friendly` (todas revisadas).                                                                                                                                                                                                                                                               |
| `negocio`              |         4          | `Asador Atlántica` (A Coruña), `Estudio Peluquería Norte` (A Coruña), `Taller Cerámica Barro` (Santiago) y `Sala Horizonte` (A Coruña).                                                                                                                                                                                                     |
| `negocio_etiqueta`     |         4          | Asociaciones entre los negocios cargados y sus etiquetas correspondientes.                                                                                                                                                                                                                                                                  |
| `recurso`              |         5          | `Mesa 1 Interior`, `Mesa 2 Terraza`, `Estilista Ana`, `Aula Torno Principal` y `Auditorio Principal`.                                                                                                                                                                                                                                       |
| `servicio`             |         3          | `Reserva Comida / Cena` (fianza 15 €), `Corte y Peinado` (25 €) e `Iniciación al Torno` (35 €, fianza 10 €).                                                                                                                                                                                                                                |
| `recurso_servicio`     |         4          | Vinculación de mesas, estilista y aula con sus servicios correspondientes.                                                                                                                                                                                                                                                                  |
| `evento`               |         1          | `Noche de Jazz en Directo` en `Sala Horizonte` (aforo 150, entrada 18 €).                                                                                                                                                                                                                                                                   |
| `horario_semanal`      |         3          | Turnos de comida/cena para `Asador Atlántica` y jornada continua para `Estudio Peluquería Norte`.                                                                                                                                                                                                                                           |
| `excepcion_calendario` |         2          | Cierre completo el `2026-12-25` (Navidad) y horario especial el `2026-12-24` (Nochebuena).                                                                                                                                                                                                                                                  |
| `reserva`              |         2          | `RES-2026-0001` (Confirmada en Asador Atlántica) y `RES-2026-0002` (Completada en Estudio Peluquería Norte).                                                                                                                                                                                                                                |
| `pago`                 |         2          | Pago de fianza con tarjeta (`15.00 EUR`, `STRIPE_CH_0001`) y compra de entradas por PayPal (`36.00 EUR`, `PAYPAL_TX_0002`).                                                                                                                                                                                                                 |
| `lista_espera`         |         1          | Solicitud activa de `Laura Cliente` para `Taller Cerámica Barro`.                                                                                                                                                                                                                                                                           |
| `asistente_evento`     |         1          | 2 entradas emitidas con QR `QR-JAZZ-2026-998877` para `Noche de Jazz en Directo`.                                                                                                                                                                                                                                                           |
| `comentario`           |         2          | Reseña de 5 estrellas de `Laura Cliente` y respuesta oficial del gestor del negocio (`id_comentario_padre = 1`).                                                                                                                                                                                                                            |
| `seguimiento`          |         3          | Suscripciones de `Laura Cliente` a `Asador Atlántica`, al sector `Talleres y Clases` y al evento `Noche de Jazz`.                                                                                                                                                                                                                           |
| `incidencia`           |         2          | Notificación automática de confirmación de reserva (`N`) y consulta de cliente al negocio (`C`).                                                                                                                                                                                                                                            |
| `patrocinador`         |         1          | Perfil fiscal `Empresa Patrocinadora S.L.` (`NIF B12345678`) vinculado al usuario `3`.                                                                                                                                                                                                                                                      |
| `anuncio`              |         2          | Campaña `Especial Navidad en A Coruña` (segmentada por sector) y `No te pierdas la Noche de Jazz` (segmentada por negocio y evento).                                                                                                                                                                                                        |
| `configuracion`        |         9          | Parámetros globales: `numero_elementos_portada` (`12`), `numero_lineas_pagina` (`20`), `minutos_bloqueo_carrito_reserva` (`15`), `horas_antelacion_recordatorio` (`24`), `numero_denuncias_bloqueo` (`5`), `numero_intentos_acceso` (`5`), `minutos_bloqueo_acceso` (`30`), `dias_borrado_avisos_leidos` (`30`) y `dias_purga_logs` (`90`). |
| `log`                  |         3          | Trazas de información (`I`) en módulos `reservas` y `pagos`, y aviso (`A`) en `autenticacion`.                                                                                                                                                                                                                                              |
| `notificacion`         |         0          | _(Sin registros iniciales cargados)._                                                                                                                                                                                                                                                                                                       |

---

## Diagrama Entidad-Relación (E-R)

```mermaid
erDiagram
    USUARIO {
        int id_usuario PK
        varchar nombre
        varchar apellidos
        varchar email UK
        varchar telefono
        datetime fecha_creacion
        enum rol
        varchar password
        varchar username
    }

    SECTOR {
        int id_sector PK
        int id_sector_padre FK
        varchar nombre
        varchar slug UK
        text descripcion
    }

    ETIQUETA {
        int id_etiqueta PK
        varchar nombre UK
        varchar descripcion
        tinyint revisada
    }

    NEGOCIO {
        int id_negocio PK
        int id_usuario_gestor FK
        int id_sector FK
        varchar nombre
        varchar slug UK
        text descripcion
        varchar direccion
        varchar ciudad
        varchar codigo_postal
        varchar telefono
        varchar email_contacto
        int margen_cancelacion
        tinyint activo
        datetime fecha_creacion
    }

    NEGOCIO_ETIQUETA {
        int id_negocio_etiqueta PK
        int id_negocio FK
        int id_etiqueta FK
    }

    RECURSO {
        int id_recurso PK
        int id_negocio FK
        varchar nombre
        enum tipo
        int capacidad
        varchar descripcion
        tinyint activo
    }

    SERVICIO {
        int id_servicio PK
        int id_negocio FK
        varchar nombre
        text descripcion
        int duracion_minutos
        decimal precio
        tinyint requiere_fianza
        decimal importe_fianza
        tinyint activo
    }

    RECURSO_SERVICIO {
        int id_recurso PK
        int id_servicio PK
    }

    EVENTO {
        int id_evento PK
        int id_negocio FK
        varchar titulo
        varchar slug UK
        text descripcion
        datetime fecha_inicio
        datetime fecha_fin
        int aforo_total
        decimal precio_entrada
        varchar cartel_url
        tinyint activo
    }

    HORARIO_SEMANAL {
        int id_horario_semanal PK
        int id_negocio FK
        int id_recurso FK
        tinyint dia_semana
        time hora_apertura
        time hora_cierre
    }

    EXCEPCION_CALENDARIO {
        int id_excepcion_calendario PK
        int id_negocio FK
        date fecha
        tinyint cerrado
        time hora_apertura_especial
        time hora_cierre_especial
        varchar motivo
    }

    RESERVA {
        int id_reserva PK
        varchar codigo_localizador UK
        int id_usuario FK
        int id_negocio FK
        int id_servicio FK
        int id_recurso FK
        datetime fecha_hora_inicio
        datetime fecha_hora_fin
        int num_plazas
        varchar idioma_cliente
        text notas_cliente
        tinyint estado
        datetime fecha_cancelacion
        varchar motivo_cancelacion
        tinyint recordatorio_enviado
        int registro_usuario FK
    }

    PAGO {
        int id_pago PK
        int id_reserva FK
        enum metodo_pago
        enum tipo_cobro
        decimal importe
        char moneda
        varchar referencia_pasarela
        enum estado_pago
        datetime fecha_hora
    }

    LISTA_ESPERA {
        int id_lista_espera PK
        int id_usuario FK
        int id_negocio FK
        int id_servicio FK
        date fecha_deseada
        varchar franja_horaria
        int num_plazas
        datetime fecha_alta
        enum estado
    }

    ASISTENTE_EVENTO {
        int id_asistente_evento PK
        int id_evento FK
        int id_usuario FK
        varchar codigo_entrada_qr UK
        int num_entradas
        int id_pago FK
        datetime fecha_inscripcion
        tinyint asistencia_confirmada
    }

    COMENTARIO {
        int id_comentario PK
        int id_negocio FK
        int id_reserva FK
        int id_usuario FK
        int id_comentario_padre FK
        tinyint puntuacion
        text texto
        int num_denuncias
        datetime fecha_primera_denuncia
        tinyint bloqueado
        varchar motivo_bloqueo
        datetime fecha_creacion
    }

    SEGUIMIENTO {
        int id_seguimiento PK
        int id_usuario FK
        int id_negocio FK
        int id_sector FK
        int id_evento FK
        datetime fecha_hora
    }

    INCIDENCIA {
        int id_incidencia PK
        datetime fecha_hora
        enum clase
        text texto
        int id_usuario_origen FK
        int id_usuario_destino FK
        int id_negocio FK
        int id_reserva FK
        int id_comentario FK
        datetime fecha_lectura
        datetime fecha_aceptacion_moderador
    }

    PATROCINADOR {
        int id_patrocinador PK, FK
        varchar nif_cif UK
        varchar razon_social
        varchar telefono_comercial
        varchar web_url
        datetime fecha_alta
    }

    ANUNCIO {
        int id_anuncio PK
        int id_patrocinador FK
        varchar titulo
        text descripcion
        varchar imagen
        int prioridad
        tinyint visible
        int id_negocio FK
        int id_sector FK
        int id_evento FK
        datetime fecha_inicio
        datetime fecha_fin
    }

    CONFIGURACION {
        int id_configuracion PK
        varchar variable UK
        varchar valor
    }

    LOG {
        int id_log PK
        datetime fecha_hora
        enum nivel
        varchar modulo
        text texto
    }

    NOTIFICACION {
        int id_notificacion PK
        int id_usuario FK
        int id_negocio FK
        enum tipo
        varchar asunto
        text mensaje
        datetime fecha_programada
        datetime fecha_envio
        enum estado
        datetime fecha_creacion
    }

    SECTOR ||--o{ SECTOR : padre_de
    USUARIO ||--o{ NEGOCIO : gestiona
    SECTOR ||--o{ NEGOCIO : clasifica
    NEGOCIO ||--o{ NEGOCIO_ETIQUETA : tiene
    ETIQUETA ||--o{ NEGOCIO_ETIQUETA : etiqueta_a
    NEGOCIO ||--o{ RECURSO : dispone_de
    NEGOCIO ||--o{ SERVICIO : ofrece
    RECURSO ||--o{ RECURSO_SERVICIO : presta
    SERVICIO ||--o{ RECURSO_SERVICIO : realizado_por
    NEGOCIO ||--o{ EVENTO : organiza
    NEGOCIO ||--o{ HORARIO_SEMANAL : abre_en
    NEGOCIO ||--o{ EXCEPCION_CALENDARIO : altera

    USUARIO ||--o{ RESERVA : realiza
    USUARIO ||--o{ RESERVA : registra
    NEGOCIO ||--o{ RESERVA : recibe
    SERVICIO ||--o{ RESERVA : contratado_en
    RECURSO ||--o{ RESERVA : asignado_a

    RESERVA ||--o{ PAGO : genera
    USUARIO ||--o{ LISTA_ESPERA : solicita
    NEGOCIO ||--o{ LISTA_ESPERA : gestiona_espera
    SERVICIO ||--o{ LISTA_ESPERA : esperado_en

    EVENTO ||--o{ ASISTENTE_EVENTO : inscribe
    USUARIO ||--o{ ASISTENTE_EVENTO : asiste
    PAGO ||--o{ ASISTENTE_EVENTO : abona

    NEGOCIO ||--o{ COMENTARIO : recibe_resena
    RESERVA ||--o{ COMENTARIO : avala
    USUARIO ||--o{ COMENTARIO : escribe
    COMENTARIO ||--o{ COMENTARIO : responde_a

    USUARIO ||--o{ SEGUIMIENTO : sigue
    NEGOCIO ||--o{ SEGUIMIENTO : seguido_en
    SECTOR ||--o{ SEGUIMIENTO : seguido_en
    EVENTO ||--o{ SEGUIMIENTO : seguido_en

    USUARIO ||--o{ INCIDENCIA : origina
    USUARIO ||--o{ INCIDENCIA : recibe
    NEGOCIO ||--o{ INCIDENCIA : involucrado_en
    RESERVA ||--o{ INCIDENCIA : asociada_a
    COMENTARIO ||--o{ INCIDENCIA : reportado_en

    USUARIO ||--o| PATROCINADOR : es
    PATROCINADOR ||--o{ ANUNCIO : publica
    NEGOCIO ||--o{ ANUNCIO : promocionado_en
    SECTOR ||--o{ ANUNCIO : segmentado_en
    EVENTO ||--o{ ANUNCIO : promocionado_en

    USUARIO ||--o{ NOTIFICACION : recibe
    NEGOCIO ||--o{ NOTIFICACION : envia
    RECURSO |o--o{ HORARIO_SEMANAL : tiene_horario
