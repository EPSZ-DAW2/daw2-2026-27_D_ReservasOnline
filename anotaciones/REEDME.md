# Documentación de Base de Datos: Negocio y Catálogo

Todas las tablas están definidas en singular y todas las claves se componen de la misma forma: `id_` + nombre de la tabla de la que es clave.
- **`slug`** se utiliza para las URL sin necesidad de mostrar el id ni otros datos (ej. en `sector` aparecería `salones-belleza` en la URL y no el `id_sector`).
- Los atributos que son **`UK`** (*Unique Key*) son aquellos que no pueden estar repetidos.
- Los atributos que son **`IDX`** (*Index*) facilitan la búsqueda por ese campo al usar filtros.
- Los atributos de tipo **`TINYINT(1)`** solo aceptan `0` o `1`, siendo `1` el `true` y `0` el `false`.

---

## 1. `usuario`
Representa a los usuarios registrados en la plataforma.

| Atributo | Tipo de Dato | Nulo | Clave | Descripción |
| :--- | :--- | :---: | :---: | :--- |
| `id_usuario` | `INT UNSIGNED` | NO | PK | Id único del usuario. |
| `nombre` | `VARCHAR(100)` | NO | - | Nombre completo. |
| `email` | `VARCHAR(150)` | NO | UK | Correo electrónico. |
| `password` | `VARCHAR(255)` | NO | Contraseña del usuario para el inicio de sesión. |

---

## 2. `sector`
Define la clasificación de los negocios mediante una estructura jerárquica de árbol (categorías padre y subcategorías hijas).

| Atributo | Tipo de Dato | Nulo | Clave | Descripción |
| :--- | :--- | :---: | :---: | :--- |
| `id_sector` | `INT UNSIGNED` | NO | PK | Id único del sector. |
| `id_sector_padre` | `INT UNSIGNED` | SÍ | FK | Referencia a `sector.id_sector`. Es `NULL` si se trata de un sector raíz. |
| `nombre` | `VARCHAR(100)` | NO | - | Nombre visible del sector. |
| `slug` | `VARCHAR(120)` | NO | UK | Id normalizado para URLs y filtrado. |
| `descripcion` | `TEXT` | SÍ | - | Descripción. |

---

## 3. `etiqueta`
Almacena palabras clave utilizadas para alimentar la nube de etiquetas de la portada y los filtros de búsqueda avanzada.

| Atributo | Tipo de Dato | Nulo | Clave | Descripción |
| :--- | :--- | :---: | :---: | :--- |
| `id_etiqueta` | `INT UNSIGNED` | NO | PK | Id único de la etiqueta. |
| `nombre` | `VARCHAR(60)` | NO | - | Texto visible de la etiqueta. |
| `slug` | `VARCHAR(80)` | NO | UK | Id normalizado para URLs y filtrado. |

---

## 4. `negocio`
Entidad central del catálogo. Representa cualquier establecimiento.

| Atributo | Tipo de Dato | Nulo | Clave | Descripción |
| :--- | :--- | :---: | :---: | :--- |
| `id_negocio` | `INT UNSIGNED` | NO | PK | Id único del negocio. |
| `id_usuario_gestor` | `INT UNSIGNED` | NO | FK | Referencia a `usuario.id_usuario` (propietario). |
| `id_sector` | `INT UNSIGNED` | NO | FK | Referencia a `sector.id_sector` al que pertenece el negocio. |
| `nombre` | `VARCHAR(150)` | NO | - | Nombre del establecimiento. |
| `slug` | `VARCHAR(170)` | NO | UK | Id normalizado para URLs y filtrado. |
| `descripcion` | `TEXT` | SÍ | - | Descripción. |
| `direccion` | `VARCHAR(255)` | NO | - | Dirección postal física del local. |
| `ciudad` | `VARCHAR(100)` | NO | IDX | Localidad o municipio. |
| `codigo_postal` | `VARCHAR(15)` | SÍ | - | Código postal de la ubicación. |
| `telefono` | `VARCHAR(25)` | SÍ | - | Teléfono de atención al cliente. |
| `email_contacto` | `VARCHAR(150)` | SÍ | - | Correo electrónico del negocio. |
| `margen_cancelacion` | `INT UNSIGNED` | NO | - | Horas mínimas requeridas para cancelar con reembolso de fianza. |
| `activo` | `TINYINT(1)` | NO | - | Indica si el negocio acepta reservas (`1` = activo, `0` = inactivo). |
| `fecha_creacion` | `DATETIME` | NO | - | Fecha y hora de alta del negocio en el sistema. |

---

## 5. `negocio_etiqueta`
Tabla intermedia para unir los id de `negocio` y `etiqueta` (`N:M`).

| Atributo | Tipo de Dato | Nulo | Clave | Descripción |
| :--- | :--- | :---: | :---: | :--- |
| `id_negocio` | `INT UNSIGNED` | NO | PK, FK | Referencia a `negocio.id_negocio`. |
| `id_etiqueta` | `INT UNSIGNED` | NO | PK, FK | Referencia a `etiqueta.id_etiqueta`. |

---

## 6. `recurso`
Modela las unidades reservables o de capacidad dentro de cada negocio, adaptándose según el sector.

| Atributo | Tipo de Dato | Nulo | Clave | Descripción |
| :--- | :--- | :---: | :---: | :--- |
| `id_recurso` | `INT UNSIGNED` | NO | PK | Id único del recurso. |
| `id_negocio` | `INT UNSIGNED` | NO | FK | Referencia a `negocio.id_negocio` al que pertenece el recurso. |
| `id_recurso` | `INT UNSIGNED` | NO | FK | Referencia a `recurso.id_recurso`. |
| `nombre` | `VARCHAR(120)` | NO | - | Nombre identificador (ej. Mesa 4). |
| `tipo` | `ENUM` | NO | - | Tipo de recurso: `'mesa'`, `'profesional'`, `'aula'`, `'sala'`, `'equipamiento'` (ampliable). |
| `capacidad` | `INT UNSIGNED` | NO | - | Aforo máximo que admite el recurso (ej. `4` comensales). |
| `descripcion` | `VARCHAR(255)` | SÍ | - | Descripción. |
| `activo` | `TINYINT(1)` | NO | - | Indica si el recurso está operativo. |

---

## 7. `servicio`
Representa las prestaciones o citas periódicas que ofrece un negocio dentro de su horario habitual (ej. *Corte de pelo*, *Reserva de mesa*, *Clase de cerámica*).

| Atributo | Tipo de Dato | Nulo | Clave | Descripción |
| :--- | :--- | :---: | :---: | :--- |
| `id_servicio` | `INT UNSIGNED` | NO | PK | Id único del servicio. |
| `id_negocio` | `INT UNSIGNED` | NO | FK | Referencia a `negocio.id_negocio` que ofrece el servicio. |
| `nombre` | `VARCHAR(150)` | NO | - | Nombre comercial del servicio. |
| `descripcion` | `TEXT` | SÍ | - | Descripción. |
| `duracion_minutos` | `INT UNSIGNED` | NO | - | Tiempo que ocupa cada reserva en el calendario (por defecto `60`). |
| `precio` | `DECIMAL(10,2)` | NO | - | Coste total del servicio. |
| `requiere_fianza` | `TINYINT(1)` | NO | - | Indica si exige depósito previo. |
| `importe_fianza` | `DECIMAL(10,2)` | NO | - | Cantidad económica exigida en concepto de fianza o señal. |
| `activo` | `TINYINT(1)` | NO | - | Indica si el servicio está operativo. |

---

## 8. `recurso_servicio`
Tabla intermedia para unir los id de `recurso` y `servicio` (`N:M`).

| Atributo | Tipo de Dato | Nulo | Clave | Descripción |
| :--- | :--- | :---: | :---: | :--- |
| `id_recurso` | `INT UNSIGNED` | NO | PK, FK | Referencia a `recurso.id_recurso`. |
| `id_servicio` | `INT UNSIGNED` | NO | PK, FK | Referencia a `servicio.id_servicio`. |

---

## 9. `evento`
Modela actividades con fecha y hora cerrada, venta de entradas y control estricto de aforo global.

| Atributo | Tipo de Dato | Nulo | Clave | Descripción |
| :--- | :--- | :---: | :---: | :--- |
| `id_evento` | `INT UNSIGNED` | NO | PK | Id único del evento. |
| `id_negocio` | `INT UNSIGNED` | NO | FK | Referencia a `negocio.id_negocio` organizador. |
| `titulo` | `VARCHAR(180)` | NO | - | Nombre oficial del evento. |
| `slug` | `VARCHAR(200)` | NO | UK | Id normalizado para URLs y filtrado. |
| `descripcion` | `TEXT` | SÍ | - | Descripción. |
| `fecha_inicio` | `DATETIME` | NO | IDX | Fecha y hora exacta de comienzo. |
| `fecha_fin` | `DATETIME` | NO | IDX | Fecha y hora exacta de finalización. |
| `aforo_total` | `INT UNSIGNED` | NO | - | Número máximo de entradas o plazas disponibles. |
| `precio_entrada` | `DECIMAL(10,2)` | NO | - | Precio por entrada. |
| `cartel_url` | `VARCHAR(255)` | SÍ | - | Ruta o URL de la imagen promocional/cartel del evento. |
| `activo` | `TINYINT(1)` | NO | - | Indica si el evento está publicado y admite inscripciones. |

---

## 10. `horario_semanal`
Horarios habituales de apertura de un negocio.

| Atributo | Tipo de Dato | Nulo | Clave | Descripción |
| :--- | :--- | :---: | :---: | :--- |
| `id_horario_semanal` | `INT UNSIGNED` | NO | PK | Id único de la franja horaria. |
| `id_negocio` | `INT UNSIGNED` | NO | FK | Referencia a `negocio.id_negocio`. |
| `dia_semana` | `TINYINT UNSIGNED` | NO | - | Día de la semana (`1` = Lunes, `2` = Martes ... `7` = Domingo). |
| `hora_apertura` | `TIME` | NO | - | Hora de inicio del turno (ej. `09:30:00`). |
| `hora_cierre` | `TIME` | NO | - | Hora de finalización del turno (ej. `14:00:00`). |

---

## 11. `excepcion_calendario`
Almacena alteraciones puntuales sobre el horario semanal estándar, como días festivos, vacaciones, bajas de profesionales o aperturas en horario especial.

| Atributo | Tipo de Dato | Nulo | Clave | Descripción |
| :--- | :--- | :---: | :---: | :--- |
| `id_excepcion_calendario` | `INT UNSIGNED` | NO | PK | Id único de la excepción. |
| `id_negocio` | `INT UNSIGNED` | NO | FK | Referencia a `negocio.id_negocio`. |
| `fecha` | `DATE` | NO | IDX | Fecha concreta en la que aplica la excepción. |
| `cerrado` | `TINYINT(1)` | NO | - | `1` = cierre completo ese día; `0` = apertura con horario especial. |
| `hora_apertura_especial` | `TIME` | SÍ | - | Nueva hora de apertura (solo aplica cuando `cerrado = 0`). |
| `hora_cierre_especial` | `TIME` | SÍ | - | Nueva hora de cierre (solo aplica cuando `cerrado = 0`). |
| `motivo` | `VARCHAR(200)` | SÍ | - | Justificación visible o interna (ej. *Festivo local*, *Vacaciones*). |

---

### Tabla `notificacion`

Almacena las confirmaciones y recordatorios automáticos enviados a los clientes sobre sus reservas.

| Columna | Tipo de dato | Nulo | Clave | Descripción |
| :--- | :--- | :--- | :--- |
| `id_notificacion` | `INT UNSIGNED` | NO | PK | Id único de la notificación. |
| `id_usuario` | `INT UNSIGNED` | NO | FK | Referencia a `usuario.id_usuario`. |
| `id_negocio` | `INT UNSIGNED` | NO | FK | Referencia a `negocio.id_negocio`. |
| `tipo` | `ENUM` | NO | - | Tipo de aviso: `'confirmacion_reserva'`, `'recordatorio_previo'`, `'cancelacion'`, `'modificacion'`. |
| `asunto` | `VARCHAR(180)` | NO | - | Cabecera de la notificación. |
| `mensaje` | `TEXT` | NO | - | Contenido completo del mensaje para el cliente. |
| `fecha_programada` | `DATETIME` | NO | - | Fecha y hora programada para su envío. |
| `fecha_envio` | `DATETIME` | SI | - | Fecha y hora real en la que se efectuó el envío. |
| `estado` | `ENUM` | NO | - | Estado del envío: `'pendiente'`, `'enviada'`, `'fallida'`, `'cancelada'`. (`DEFAULT 'pendiente'`) |
| `fecha_creacion` | `DATETIME` | NO | - | Fecha y hora de creación del registro. Se genera automáticamente|

## Diagrama Entidad-Relación (E-R)

```mermaid
erDiagram
    USUARIO {
        int id_usuario PK
        varchar nombre
        varchar email UK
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
        varchar nombre
        varchar slug UK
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
        int id_negocio PK
        int id_etiqueta PK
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
```