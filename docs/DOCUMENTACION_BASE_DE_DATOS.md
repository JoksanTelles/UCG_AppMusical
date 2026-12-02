# Documentación Técnica de Base de Datos y Catálogo Completo de Consultas — `UCG_AppMusical` (SoundSync)

Este documento constituye la referencia oficial de arquitectura de datos para **SoundSync (`UCG_AppMusical`)**: esquema relacional, diccionario de datos completo, integridad referencial `ON DELETE CASCADE`, indexación, normalización, inventario exhaustivo de **todas las consultas SQL** ejecutadas por la aplicación PHP y lineamientos de operación y mantenimiento.

---

## 1. Ficha Técnica General

| Propiedad | Valor |
| :--- | :--- |
| **Nombre del Esquema** | `UCG_AppMusical` |
| **SGBD Compatible** | MySQL 8.0+ / MariaDB 10.6+ |
| **Motor de Almacenamiento** | `InnoDB` (soporte de transacciones ACID y llaves foráneas) |
| **Juego de Caracteres** | `utf8mb4` (soporte completo Unicode, acentos y emojis de 4 bytes) |
| **Colación Oficial** | `utf8mb4_unicode_ci` (insensible a mayúsculas y acentos) |
| **Modo SQL de Sesión** | `ONLY_FULL_GROUP_BY, STRICT_TRANS_TABLES, NO_ZERO_IN_DATE, NO_ZERO_DATE, ERROR_FOR_DIVISION_BY_ZERO, NO_ENGINE_SUBSTITUTION` |
| **Ajuste de Sesión PDO** | `SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci` y `SET SESSION group_concat_max_len = 8192` |
| **Cantidad de Tablas** | **7 tablas** (5 entidades principales + 1 tabla transaccional + 1 tabla puente N:M) |
| **Script DDL Oficial** | `sql/database.sql` (solo estructura, sin sentencias de carga) |
| **Catálogo SQL de Referencia** | `sql/consultas.sql` (`Q01`–`Q15`) |
| **Conexión Backend** | `config/db.php` (PDO con `ATTR_EMULATE_PREPARES => false`, variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`) |

---

## 2. Diagrama Entidad-Relación (Modelo Relacional)

```mermaid
erDiagram
    generos {
        INT id_genero PK "AUTO_INCREMENT"
        VARCHAR(80) nombre UK "NOT NULL"
        VARCHAR(180) descripcion "NOT NULL"
        CHAR(7) color_hex "DEFAULT '#8B5CF6'"
    }

    artistas {
        INT id_artista PK "AUTO_INCREMENT"
        VARCHAR(150) nombre UK "NOT NULL"
        VARCHAR(100) pais_origen "NULL"
        DATE fecha_nacimiento "NOT NULL"
    }

    artistas_has_generos {
        INT artistas_id_artista PK,FK "ON DELETE CASCADE"
        INT generos_id_genero PK,FK "ON DELETE CASCADE"
    }

    albumes {
        INT id_album PK "AUTO_INCREMENT"
        VARCHAR(150) nombre "NOT NULL"
        DATE fecha_lanzamiento "NOT NULL"
        INT id_artista FK "ON DELETE CASCADE"
        VARCHAR(255) portada "NULL (ruta local o URL)"
    }

    canciones {
        INT id_cancion PK "AUTO_INCREMENT"
        VARCHAR(200) titulo "NOT NULL"
        TIME duracion "NOT NULL (HH:MM:SS)"
        INT id_album FK "ON DELETE CASCADE"
        INT generos_id_genero FK "ON DELETE CASCADE"
        VARCHAR(16) emoji "NULL (respaldo sin portada)"
        VARCHAR(255) audio_url "NULL (MP3 local o YouTube)"
    }

    usuarios {
        INT id_usuario PK "AUTO_INCREMENT"
        VARCHAR(45) nombre_usuario UK "NOT NULL"
    }

    historial_reproducciones {
        BIGINT id_reproduccion PK "AUTO_INCREMENT"
        INT id_cancion FK "ON DELETE CASCADE"
        DATETIME fecha_reproduccion "DEFAULT CURRENT_TIMESTAMP"
        TIME duracion_escuchada "NOT NULL (HH:MM:SS)"
        INT usuarios_id_usuario FK "ON DELETE CASCADE"
    }

    artistas ||--o{ artistas_has_generos : "pertenece a"
    generos ||--o{ artistas_has_generos : "clasifica a"
    artistas ||--o{ albumes : "publica"
    albumes ||--o{ canciones : "contiene"
    generos ||--o{ canciones : "categoriza"
    canciones ||--o{ historial_reproducciones : "es reproducida en"
    usuarios ||--o{ historial_reproducciones : "registra"
```

---

## 3. Diccionario de Datos (7 Tablas)

### 3.1 Tabla `generos`
Catálogo maestro de géneros musicales con metadatos descriptivos y color hexadecimal para visualizaciones gráficas.

| Columna | Tipo | Nulo | Default | Clave / Restricción | Descripción y Regla de Negocio |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `id_genero` | `INT` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` | Identificador único del género. |
| `nombre` | `VARCHAR(80)` | NO | — | `UNIQUE INDEX nombre` | Nombre único del género (ej. *Regional Mexicano*, *K-Pop*). |
| `descripcion` | `VARCHAR(180)` | NO | — | — | Descripción breve mostrada en tarjetas de exploración. |
| `color_hex` | `CHAR(7)` | NO | `'#8B5CF6'` | Validado en PHP (`^#[0-9A-F]{6}$`) | Color hexadecimal utilizado en badges y gráficas Canvas. |

### 3.2 Tabla `artistas`
Catálogo de intérpretes, bandas y solistas.

| Columna | Tipo | Nulo | Default | Clave / Restricción | Descripción y Regla de Negocio |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `id_artista` | `INT` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` | Identificador único del artista. |
| `nombre` | `VARCHAR(150)` | NO | — | `UNIQUE INDEX uq_artistas_nombre` | Nombre artístico único en el catálogo. |
| `pais_origen` | `VARCHAR(100)` | SÍ | `NULL` | `INDEX idx_artistas_pais` | País de origen (si es `NULL`, las vistas muestran `'Internacional'` o `'Otros'`). |
| `fecha_nacimiento` | `DATE` | NO | — | Formato `YYYY-MM-DD` | Fecha de nacimiento o debut de la agrupación. |

### 3.3 Tabla `artistas_has_generos` *(Tabla Puente N:M)*
Resuelve la relación muchos-a-muchos entre `artistas` y `generos` (un artista puede abarcar varios géneros y un género agrupa múltiples artistas). Administrada automáticamente desde `/admin/artistas` y `api/artists.php`.

| Columna | Tipo | Nulo | Default | Clave / Restricción | Descripción y Regla de Negocio |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `artistas_id_artista` | `INT` | NO | — | `PK (compuesta)`, `FK → artistas.id_artista` | Referencia al artista (`ON DELETE CASCADE ON UPDATE CASCADE`). |
| `generos_id_genero` | `INT` | NO | — | `PK (compuesta)`, `FK → generos.id_genero` | Referencia al género (`ON DELETE CASCADE ON UPDATE CASCADE`). |

### 3.4 Tabla `albumes`
Agrupación discográfica (álbumes de estudio, EPs o sencillos) perteneciente a un artista.

| Columna | Tipo | Nulo | Default | Clave / Restricción | Descripción y Regla de Negocio |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `id_album` | `INT` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` | Identificador único del álbum. |
| `nombre` | `VARCHAR(150)` | NO | — | — | Título del álbum o sencillo. |
| `fecha_lanzamiento` | `DATE` | NO | — | `INDEX idx_albumes_lanzamiento` | Fecha de lanzamiento (`YYYY-MM-DD`). Usada para detectar clásicos (`<= 2010-12-31`). |
| `id_artista` | `INT` | NO | — | `FK → artistas.id_artista` | Artista propietario del álbum (`ON DELETE CASCADE ON UPDATE CASCADE`). |
| `portada` | `VARCHAR(255)` | SÍ | `NULL` | — | Ruta local relativa (`uploads/covers/...`) o URL externa (`https://...`). |

### 3.5 Tabla `canciones`
Registro de cada pista del catálogo musical con su duración, clasificación y fuente de reproducción.

| Columna | Tipo | Nulo | Default | Clave / Restricción | Descripción y Regla de Negocio |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `id_cancion` | `INT` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` | Identificador único de la canción. |
| `titulo` | `VARCHAR(200)` | NO | — | `INDEX idx_canciones_titulo` | Título de la pista (se permiten homónimos entre distintos artistas). |
| `duracion` | `TIME` | NO | — | Formato `HH:MM:SS` | Duración oficial de la canción (convertida a segundos con `TIME_TO_SEC()`). |
| `id_album` | `INT` | NO | — | `FK → albumes.id_album` | Álbum al que pertenece (`ON DELETE CASCADE ON UPDATE CASCADE`). |
| `generos_id_genero` | `INT` | NO | — | `FK → generos.id_genero` | Género específico de la canción (`ON DELETE CASCADE ON UPDATE CASCADE`). |
| `emoji` | `VARCHAR(16)` | SÍ | `NULL` | — | Emoji decorativo opcional; se muestra como respaldo visual cuando `albumes.portada` es `NULL`. |
| `audio_url` | `VARCHAR(255)` | SÍ | `NULL` | — | Ruta local MP3 (`uploads/audio/...`), URL de audio o URL de YouTube (`youtu.be` / `youtube.com`). Si es `NULL`, usa modo simulado. |

### 3.6 Tabla `usuarios`
Perfiles que escuchan música y segmentan todas las vistas, estadísticas y el Wrapped.

| Columna | Tipo | Nulo | Default | Clave / Restricción | Descripción y Regla de Negocio |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `id_usuario` | `INT` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` | Identificador único del usuario. |
| `nombre_usuario` | `VARCHAR(45)` | NO | — | `UNIQUE INDEX uq_usuarios_nombre` | Alias único del usuario en la plataforma. |

### 3.7 Tabla `historial_reproducciones` *(Tabla Transaccional / Hechos)*
Registra cada evento de escucha con marca temporal y duración real reproducida. Es la tabla de mayor volumen y alimenta KPIs, rankings y gráficas temporales.

| Columna | Tipo | Nulo | Default | Clave / Restricción | Descripción y Regla de Negocio |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `id_reproduccion` | `BIGINT` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` | Identificador de 64 bits preparado para millones de eventos. |
| `id_cancion` | `INT` | NO | — | `FK → canciones.id_cancion` | Canción reproducida (`ON DELETE CASCADE ON UPDATE CASCADE`). |
| `fecha_reproduccion` | `DATETIME` | NO | `CURRENT_TIMESTAMP` | `INDEX idx_historial_fecha` | Fecha y hora exacta del inicio de la reproducción. |
| `duracion_escuchada` | `TIME` | NO | — | Formato `HH:MM:SS` | Tiempo realmente escuchado (actualizable vía `PATCH api/playback.php`). |
| `usuarios_id_usuario` | `INT` | NO | — | `FK → usuarios.id_usuario` | Usuario que escuchó la pista (`ON DELETE CASCADE ON UPDATE CASCADE`). |

---

## 4. Integridad Referencial y Matriz `ON DELETE CASCADE`

Todas las llaves foráneas (7 en total) aplican **`ON DELETE CASCADE ON UPDATE CASCADE`** para evitar registros huérfanos y garantizar consistencia transaccional directamente desde InnoDB.

| Restricción (`CONSTRAINT`) | Tabla Hija (FK) | Tabla Padre (PK) | Acción `ON DELETE` | Acción `ON UPDATE` |
| :--- | :--- | :--- | :---: | :---: |
| `fk_album_artista` | `albumes.id_artista` | `artistas.id_artista` | `CASCADE` | `CASCADE` |
| `fk_cancion_album` | `canciones.id_album` | `albumes.id_album` | `CASCADE` | `CASCADE` |
| `fk_canciones_generos1` | `canciones.generos_id_genero` | `generos.id_genero` | `CASCADE` | `CASCADE` |
| `fk_historial_cancion` | `historial_reproducciones.id_cancion` | `canciones.id_cancion` | `CASCADE` | `CASCADE` |
| `fk_historial_reproducciones_usuarios1` | `historial_reproducciones.usuarios_id_usuario` | `usuarios.id_usuario` | `CASCADE` | `CASCADE` |
| `fk_artistas_has_generos_artistas1` | `artistas_has_generos.artistas_id_artista` | `artistas.id_artista` | `CASCADE` | `CASCADE` |
| `fk_artistas_has_generos_generos1` | `artistas_has_generos.generos_id_genero` | `generos.id_genero` | `CASCADE` | `CASCADE` |

### Cadena de Propagación de Eliminación en Cascada

```mermaid
flowchart TD
    G["generos (DELETE)"] --> AHG["artistas_has_generos"]
    G --> C["canciones"]
    A["artistas (DELETE)"] --> AHG
    A --> AL["albumes"]
    AL --> C
    C --> H["historial_reproducciones"]
    U["usuarios (DELETE)"] --> H
```

### Matriz de Impacto Antes de Eliminar (Vista Previa en `api/admin.php?action=cascade_preview`)

| Al eliminar un registro de... | Tablas afectadas automáticamente en cascada |
| :--- | :--- |
| **`generos`** | `artistas_has_generos` → `canciones` → `historial_reproducciones` |
| **`artistas`** | `artistas_has_generos` → `albumes` → `canciones` → `historial_reproducciones` |
| **`albumes`** | `canciones` → `historial_reproducciones` |
| **`canciones`** | `historial_reproducciones` |
| **`usuarios`** | `historial_reproducciones` |
| **`historial_reproducciones`** | Ninguna (tabla hoja) |
| **`artistas_has_generos`** | Ninguna (tabla puente hoja) |

---

## 5. Estrategia de Indexación y Rendimiento

| Tabla | Índice | Tipo | Columnas | Consultas que acelera |
| :--- | :--- | :--- | :--- | :--- |
| `generos` | `PRIMARY`, `nombre` | PK / UQ | `id_genero`, `nombre` | Búsquedas por género, joins desde `canciones` y unicidad. |
| `artistas` | `PRIMARY`, `uq_artistas_nombre` | PK / UQ | `id_artista`, `nombre` | Buscador global, lookup exacto por nombre y unicidad. |
| `artistas` | `idx_artistas_pais` | INDEX | `pais_origen` | Agrupaciones por país en `api/stats.php` (Dona y tabla de países). |
| `albumes` | `fk_album_artista` | INDEX | `id_artista` | Joins `albumes ↔ artistas` y `ON DELETE CASCADE`. |
| `albumes` | `idx_albumes_lanzamiento` | INDEX | `fecha_lanzamiento` | Filtro de clásicos (`<= '2010-12-31'`) y ordenamiento cronológico. |
| `canciones` | `fk_cancion_album`, `fk_canciones_generos1_idx` | INDEX | `id_album`, `generos_id_genero` | Catálogo por álbum/género y eliminaciones en cascada. |
| `canciones` | `idx_canciones_titulo` | INDEX | `titulo` | Ordenamiento y búsqueda por título. |
| `usuarios` | `PRIMARY`, `uq_usuarios_nombre` | PK / UQ | `id_usuario`, `nombre_usuario` | Selector de usuario activo y validación de duplicados. |
| `historial_reproducciones` | `idx_historial_fecha` | INDEX | `fecha_reproduccion` | Filtros por rango de periodo (`2025`, `2026`, `2026-11`). |
| `historial_reproducciones` | `idx_historial_fecha_cancion` | **Compuesto** | `(fecha_reproduccion, id_cancion)` | Top 11 2026, Éxitos 2025, Top 10 canciones y Wrapped anual. |
| `historial_reproducciones` | `idx_historial_usuario_fecha` | **Compuesto** | `(usuarios_id_usuario, fecha_reproduccion)` | Todas las estadísticas y KPIs filtrados por `user_id` + periodo. |
| `artistas_has_generos` | `PRIMARY` + 2 FKs | PK / INDEX | `(artistas_id_artista, generos_id_genero)` | Consulta bidireccional de géneros por artista y artistas por género. |

> **Nota técnica sobre rangos de fecha**: Todas las consultas temporales usan rangos semiabiertos (`h.fecha_reproduccion >= '2026-01-01 00:00:00' AND h.fecha_reproduccion < '2027-01-01 00:00:00'`) en lugar de `YEAR(h.fecha_reproduccion) = 2026` en el `WHERE`, lo cual permite que MySQL aproveche los índices B-Tree (*SARGable queries*).

---

## 6. Normalización y Decisiones de Diseño

1. **Primera Forma Normal (1FN)**: Todos los atributos son atómicos (sin listas separadas por comas guardadas en columnas; los múltiples géneros de un artista se modelan en `artistas_has_generos`).
2. **Segunda Forma Normal (2FN)**: En la única tabla con llave primaria compuesta (`artistas_has_generos`), no existen atributos no clave con dependencia parcial.
3. **Tercera Forma Normal (3FN)**: No existen dependencias transitivas; por ejemplo, el país del artista vive únicamente en `artistas` (no duplicado en `albumes` ni `canciones`), y la portada vive únicamente en `albumes`.
4. **Decisiones arquitectónicas clave**:
   - **Género en `canciones` además de `artistas_has_generos`**: Un artista puede trabajar en múltiples géneros (ej. Pop Latino y Urbano), mientras que cada canción individual tiene un género principal exacto (`canciones.generos_id_genero`) para estadísticas sin ambigüedad ni conteos duplicados.
   - **Duración como `TIME`**: Se respeta el tipo `TIME` (`HH:MM:SS`) del modelo relacional oficial y se utiliza `TIME_TO_SEC()` para sumatorias en segundos/minutos/horas.
   - **Rutas en vez de `BLOB`**: `albumes.portada` y `canciones.audio_url` almacenan rutas relativas (`uploads/covers/...`, `uploads/audio/...`) o URLs externas/YouTube, evitando inflar el tamaño de la base de datos y permitiendo caché HTTP eficiente.
   - **`BIGINT` en `historial_reproducciones`**: Previene desbordamiento de enteros ante crecimiento continuo de escuchas.

---

## 7. Catálogo Exhaustivo de Consultas SQL de la Aplicación

A continuación se documentan **todas las consultas SQL reales** que ejecuta el backend PHP, agrupadas por archivo/módulo.

### 7.1 Utilidades Compartidas (`api/_helpers.php`)

| ID | Función PHP | Operación | Tablas | Descripción |
| :---: | :--- | :---: | :--- | :--- |
| **H01** | `fetchGenerosWithCounts()` | `SELECT` | `generos`, `canciones` | Lista todos los géneros con el conteo de canciones asociadas (`LEFT JOIN`). |
| **H02** | `fetchUsersWithStats()` | `SELECT` | `usuarios`, `historial_reproducciones` | Lista todos los usuarios con `total_reproducciones`, `horas_acumuladas` y `ultima_actividad`. |
| **H03** | `fetchHomeData()` — Top 11 | `SELECT` | `canciones`, `albumes`, `artistas`, `generos`, `historial_reproducciones` | Top 11 canciones más escuchadas en 2026 (con filtro opcional `:uid`). |
| **H04** | `fetchHomeData()` — Álbumes | `SELECT` | `albumes`, `artistas`, `canciones`, `historial_reproducciones` | Top 12 álbumes destacados ordenados por reproducciones (filtrable por `:uid`). |
| **H05** | `fetchHomeData()` — Éxitos 2025 | `SELECT` | `canciones`, `albumes`, `artistas`, `generos`, `historial_reproducciones` | Top 8 canciones más escuchadas durante 2025 (filtrable por `:uid`). |
| **H06** | `fetchHomeData()` — Clásicos y Homónimos | `SELECT` + CTE | `canciones`, `albumes`, `artistas`, `generos`, `historial_reproducciones` | Usa CTE `WITH homonimos` (`HAVING COUNT(*) > 1` sobre `LOWER(TRIM(titulo))`) combinado con `al.fecha_lanzamiento <= '2010-12-31'`, límite 9 (filtrable por `:uid`). |

### 7.2 Arranque e Inicio (`api/bootstrap.php` y `api/home.php`)

| ID | Endpoint | Método | Operación | Descripción |
| :---: | :--- | :---: | :---: | :--- |
| **B01** | `api/bootstrap.php` | `GET` | `SELECT` | Carga las primeras 50 canciones (`ORDER BY c.id_cancion ASC LIMIT 50`) con sus joins a `albumes`, `artistas` y `generos` para inicializar la cola del reproductor, además de invocar **H01**, **H02** y **H03–H06**. |
| **B02** | `api/home.php` | `GET` | `SELECT` | Recarga dinámicamente la vista Inicio (**H03–H06**) al cambiar el usuario activo (`?user_id=`). |

### 7.3 Buscador Global (`api/search.php`)

| ID | Endpoint | Método | Parámetros | Tablas | Descripción |
| :---: | :--- | :---: | :--- | :--- | :--- |
| **S01** | `api/search.php` | `GET` | `:q1..:q4`, `:uid?` | `canciones`, `albumes`, `artistas`, `generos`, `historial_reproducciones` | Busca hasta 30 canciones coincidentes por título, artista, álbum o género ordenadas por reproducciones. |
| **S02** | `api/search.php` | `GET` | `:q` | `artistas` | Busca hasta 15 artistas cuyo nombre coincida con `LIKE CONCAT('%', :q, '%')`. |
| **S03** | `api/search.php` | `GET` | `:q` | `albumes`, `artistas`, `canciones` | Busca hasta 15 álbumes con su artista y número de canciones. |
| **S04** | `api/search.php` | `GET` | `:q` | `generos` | Busca hasta 10 géneros coincidentes por nombre. |

### 7.4 Catálogo (`api/catalog.php`)

| ID | Endpoint | Método | Parámetros | Operación | Descripción |
| :---: | :--- | :---: | :--- | :---: | :--- |
| **C01** | `api/catalog.php` | `POST` | `:portada`, `:id_album` | `UPDATE` | Actualiza (o limpia con `NULL`) el campo `portada` de un álbum en `albumes`. |
| **C02** | `api/catalog.php?album_id=` | `GET` | `:id_album` | `SELECT` | Obtiene la cabecera del álbum + datos de su artista (`INNER JOIN artistas`). |
| **C03** | `api/catalog.php?album_id=` | `GET` | `:id_album`, `:uid?` | `SELECT` | Lista todas las canciones del álbum con conteo de reproducciones (filtrable por usuario). |
| **C04** | `api/catalog.php?genre_id=` | `GET` | `:id` | `SELECT` | Obtiene metadatos (`nombre`, `descripcion`, `color_hex`) de un género. |
| **C05** | `api/catalog.php?genre_id=` | `GET` | `:id_genero`, `:uid?` | `SELECT` | Lista todas las canciones pertenecientes a un género ordenadas por reproducciones. |
| **C06** | `api/catalog.php` | `GET` | — | `SELECT COUNT(*)` | 4 conteos rápidos (`albumes`, `artistas`, `generos`, `canciones`) para los KPIs de catálogo. |
| **C07** | `api/catalog.php` | `GET` | `:uid?` | `SELECT` | Listado completo de álbumes con conteo de pistas, reproducciones del usuario/globales y emoji de respaldo. |

### 7.5 Artistas (`api/artists.php`)

| ID | Endpoint | Método | Operación | Tablas | Descripción |
| :---: | :--- | :---: | :---: | :--- | :--- |
| **A01** | `api/artists.php?id=` | `GET` | `SELECT` | `artistas`, `albumes`, `canciones`, `historial_reproducciones` | Ficha agregada de un artista (álbumes, canciones, reproducciones y segundos escuchados). |
| **A02** | `api/artists.php?id=` | `GET` | `SELECT` | `artistas_has_generos`, `generos` | Obtiene la lista de géneros N:M asignados a ese artista. |
| **A03** | `api/artists.php?id=` | `GET` | `SELECT` | `canciones`, `albumes`, `artistas`, `generos`, `historial_reproducciones` | Lista todas las canciones del artista ordenadas por reproducciones (filtrable por `:uid`). |
| **A04** | `api/artists.php?nombre=` | `GET` | `SELECT` | `artistas` | Resuelve `id_artista` a partir del nombre exacto y ejecuta **A01–A03**. |
| **A05** | `api/artists.php` | `GET` | `SELECT` | `artistas`, `artistas_has_generos`, `generos`, `albumes`, `canciones`, `historial_reproducciones` | Directorio completo de artistas concatenando sus géneros con `GROUP_CONCAT(DISTINCT g.nombre ...)` y métricas de reproducciones. |
| **A06** | `api/artists.php` | `POST` | `INSERT` (Transacción) | `artistas`, `artistas_has_generos` | Inserta el artista (`INSERT INTO artistas`) y enlaza cada género recibido (`INSERT IGNORE INTO artistas_has_generos`) de forma atómica. |

### 7.6 Canciones (`api/songs.php`)

| ID | Endpoint | Método | Operación | Tablas | Descripción |
| :---: | :--- | :---: | :---: | :--- | :--- |
| **T01** | `api/songs.php` | `POST` | `INSERT` | `canciones` | Crea una nueva canción con `titulo`, `duracion`, `id_album`, `generos_id_genero`, `emoji` opcional y `audio_url` (MP3/YouTube). |
| **T02** | `api/songs.php?id=` | `GET` | `SELECT` | `canciones`, `albumes`, `artistas`, `generos`, `historial_reproducciones` | Ficha detallada de la canción con desglose condicional (`SUM(CASE WHEN ...)`) de escuchas en `2025`, `Ene–Oct 2026`, `Nov 2026` y tiempo total acumulado. |

### 7.7 Usuarios (`api/users.php`)

| ID | Endpoint | Método | Operación | Tablas | Descripción |
| :---: | :--- | :---: | :---: | :--- | :--- |
| **U01** | `api/users.php` | `GET` | `SELECT` | `usuarios`, `historial_reproducciones` | Delega en `fetchUsersWithStats()` (**H02**). |
| **U02** | `api/users.php` | `POST` | `INSERT` | `usuarios` | Crea un nuevo usuario (`INSERT INTO usuarios (nombre_usuario) VALUES (:nombre)`); captura `SQLSTATE 23000` para nombres duplicados. |

### 7.8 Reproducción en Tiempo Real (`api/playback.php`)

| ID | Endpoint | Método | Operación | Tablas | Descripción |
| :---: | :--- | :---: | :---: | :--- | :--- |
| **P01** | `api/playback.php` | `POST` | `SELECT` | `canciones`, `albumes`, `artistas`, `generos` | Verifica la existencia de `:id_cancion` y obtiene su `duracion_seg` y metadatos completos. |
| **P02** | `api/playback.php` | `POST` | `SELECT` | `usuarios` | Valida que `:uid` exista; si el usuario está en modo "Todos" (`0`), selecciona el primer `id_usuario` disponible como respaldo. |
| **P03** | `api/playback.php` | `POST` | `INSERT` | `historial_reproducciones` | Registra el evento de escucha con `NOW()`, `duracion_escuchada` inicial y `usuarios_id_usuario`. Devuelve `id_reproduccion`. |
| **P04** | `api/playback.php` | `PATCH` / `PUT` | `UPDATE` | `historial_reproducciones` | Actualiza `duracion_escuchada` con los segundos reales escuchados al pausar, cambiar o finalizar la canción. |

### 7.9 Estadísticas BDDR (`api/stats.php`)
Todas aceptan `?period=all|2025|2026|2026-11` (`:inicio`, `:fin`) y `?user_id=` (`:uid` opcional).

| ID | Bloque | Operación | Tablas | Técnica SQL destacada |
| :---: | :--- | :---: | :--- | :--- |
| **E01** | 6 KPIs Principales | `SELECT` + Subconsultas | `canciones`, `artistas`, `generos`, `historial_reproducciones` | Subconsultas escalares + `AVG(TIME_TO_SEC(duracion))` + `SUM(TIME_TO_SEC(duracion_escuchada))/3600`. |
| **E02** | Top 10 Canciones | `SELECT` | `historial_reproducciones`, `canciones`, `albumes`, `artistas` | `COUNT` + `SUM(TIME_TO_SEC(...))/60`, `LIMIT 10`. |
| **E03** | Top 10 Artistas | `SELECT` | `historial_reproducciones`, `canciones`, `albumes`, `artistas` | Reproducciones, horas y segundos acumulados, `LIMIT 10`. |
| **E04** | Reproducciones por Género | `SELECT` | `generos`, `canciones`, `historial_reproducciones` | `LEFT JOIN` con filtro temporal en el `ON` para incluir géneros con 0 reproducciones. |
| **E05** | Pico Real de Actividad | `SELECT` | `historial_reproducciones` | `YEAR()`, `MONTH()`, `DAYNAME()` agrupado para detectar mes y día de semana con mayor escucha (`LIMIT 1`). |
| **E06** | Dona Top 5 Países | `SELECT` + CTE + Window | `historial_reproducciones`, `canciones`, `albumes`, `artistas` | CTE `pais_totales` + función de ventana `SUM(reproducciones) OVER ()` para calcular porcentaje exacto. |
| **E07** | Evolución Mensual | `SELECT` | `historial_reproducciones` | `DATE_FORMAT(fecha_reproduccion, '%Y-%m')` agrupado por mes. |
| **E08** | Contexto Semestral (`2026-11`) | `SELECT` | `historial_reproducciones` | Consulta complementaria de `2026-06` a `2026-11` cuando el filtro es de un solo mes para graficar tendencia. |
| **E09** | 7 Canciones Menos Escuchadas | `SELECT` | `canciones`, `albumes`, `artistas`, `generos`, `historial_reproducciones` | `LEFT JOIN` + `ORDER BY reproducciones ASC` (incluye pistas con 0 escuchas). |
| **E10** | Artistas y Plays por País | `SELECT` | `artistas`, `albumes`, `canciones`, `historial_reproducciones` | `COUNT(DISTINCT a.id_artista)` y reproducciones por `pais_origen`, `LIMIT 8`. |

### 7.10 SoundSync Wrapped (`api/wrapped.php`)
Acepta `?year=2025|2026` y `?user_id=` opcional.

| ID | Slide | Operación | Tablas | Descripción |
| :---: | :--- | :---: | :--- | :--- |
| **W01** | Slide 1 — Top 5 Canciones | `SELECT` | `historial_reproducciones`, `canciones`, `albumes`, `artistas` | Top 5 pistas del año con portada/emoji y conteo. |
| **W02** | Slide 2 — Top 10 Artistas | `SELECT` | `historial_reproducciones`, `canciones`, `albumes`, `artistas` | Top 10 artistas del año. |
| **W03** | Slide 3a — Totales del Año | `SELECT` | `historial_reproducciones` | Total de reproducciones y minutos acumulados del año. |
| **W04** | Slide 3b — Top 2 Géneros | `SELECT` | `historial_reproducciones`, `canciones`, `generos` | Los 2 géneros dominantes del año. |

### 7.11 Módulo Administrador (`api/admin.php`)

| ID | Acción / Método | Operación | Tablas | Descripción |
| :---: | :--- | :---: | :--- | :--- |
| **M01** | `GET ?action=dashboard` | `SELECT` | Todas (7 tablas) | Conteo `COUNT(*)` de las 7 tablas, subconsultas de cobertura multimedia (portadas, MP3, YouTube, simuladas, artistas enlazados, horas totales), 8 últimas reproducciones, resumen por género (`COUNT(DISTINCT ...)`) y resumen por usuario (**H02**). |
| **M02** | `GET ?action=meta` | `SELECT` | `generos`, `artistas`, `albumes`, `canciones`, `usuarios` | 5 consultas de *lookup* (`id`, `label`) para poblar `<select>` y checkboxes de llaves foráneas en los formularios CRUD. |
| **M03** | `GET ?action=list&table=` | `SELECT` | Tabla seleccionada + joins de etiquetas | Paginación (`LIMIT :limit OFFSET :offset`), conteo filtrado y búsqueda multi-campo. En `artistas`, incluye `LEFT JOIN artistas_has_generos + generos` con `GROUP_CONCAT` de nombres e IDs (`generos_ids`). |
| **M04** | `GET ?action=cascade_preview` | `SELECT COUNT(*)` | Tablas hijas según entidad | Calcula exactamente cuántos registros dependientes se borrarán en cascada antes de confirmar el `DELETE`. |
| **M05** | `POST` (Crear registro) | `INSERT` (Transacción) | Tabla destino (`+ artistas_has_generos` si `table='artistas'`) | Inserta el registro validado. Si es `artistas`, ejecuta `syncArtistGenres()` (si no llegan géneros, asigna el primer género de `generos` por defecto). |
| **M06** | `PUT` (Editar registro) | `UPDATE` (Transacción) | Tabla destino (`+ artistas_has_generos` si `table='artistas'`) | Actualiza campos editables por llave primaria. Si es `artistas`, resincroniza `artistas_has_generos` (`DELETE` previos + `INSERT IGNORE` nuevos). |
| **M07** | `DELETE` (Eliminar registro) | `DELETE` | Tabla destino (+ cascada automática) | Ejecuta `DELETE FROM <table> WHERE <pk>` dejando que InnoDB aplique `ON DELETE CASCADE` y devuelve el conteo actualizado de todas las tablas. |

### 7.12 Correspondencia con el Catálogo `sql/consultas.sql`

| Consulta en `sql/consultas.sql` | Propósito | Equivalente en Backend PHP |
| :---: | :--- | :--- |
| `Q01` – `Q03` | Buscador global (canciones, artistas, álbumes) | `api/search.php` (**S01–S03**) |
| `Q04` – `Q06` | Vista Inicio (Top 11 2026, Éxitos 2025, Clásicos y Homónimos) | `api/_helpers.php` (**H03, H05, H06**) |
| `Q07` – `Q10` | Catálogo (álbumes, artistas con N:M, canciones por álbum y género) | `api/catalog.php`, `api/artists.php` (**C03, C05, C07, A05**) |
| `Q11` – `Q14` | Estadísticas BDDR (KPIs, Top 10 canciones, Top 10 artistas, Géneros) | `api/stats.php` (**E01–E04**) |
| `Q15` | Actividad por usuario | `api/_helpers.php` (**H02**) y `api/users.php` |

---

## 8. Seguridad, Transacciones, Mantenimiento y Respaldos

### 8.1 Seguridad en Capa de Datos
- **Prepared Statements nativos** (`PDO::ATTR_EMULATE_PREPARES => false`) en el 100% de las consultas parametrizadas.
- **Lista blanca de esquema en `api/admin.php`**: Ningún nombre de tabla o columna proviene directamente del usuario; todo se valida contra `getAdminSchema()` antes de armar `INSERT`/`UPDATE`/`DELETE`.
- **Protección de directorios internos**: `.htaccess` bloquea el acceso HTTP directo a `config/`, `modules/` y `sql/`.
- **Credenciales desacopladas**: `config/db.php` soporta variables de entorno (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`) para no exponer contraseñas de producción en el código fuente.

### 8.2 Control Transaccional
Las operaciones multi-tabla utilizan transacciones explícitas (`$pdo->beginTransaction()`, `$pdo->commit()`, `$pdo->rollBack()`):
- Creación de artista + enlace en `artistas_has_generos` (`api/artists.php` y `api/admin.php`).
- Edición de artista + resincronización de `artistas_has_generos` (`api/admin.php`).

### 8.3 Comandos Útiles de Administración y Respaldos

```bash
# 1. Crear el esquema limpio desde el repositorio (solo tablas e índices)
mysql -u root -p < sql/database.sql

# 2. Exportar únicamente la estructura DDL (para actualizar sql/database.sql sin INSERT INTO)
mysqldump -u root -p --no-data --routines --triggers UCG_AppMusical > sql/database.sql

# 3. Hacer respaldo completo local (estructura + datos, ignorado por .gitignore)
mysqldump -u root -p --single-transaction --routines --triggers UCG_AppMusical | gzip > backup_ucg_appmusical_$(date +%Y%m%d).sql.gz

# 4. Restaurar un respaldo comprimido
gunzip < backup_ucg_appmusical_20261130.sql.gz | mysql -u root -p UCG_AppMusical
```

### 8.4 Buenas Prácticas para Futuras Modificaciones del Esquema
1. **Mantén la colación uniforme**: toda nueva tabla o columna de texto debe crearse con `utf8mb4` y `utf8mb4_unicode_ci` para evitar errores `ERROR 1267` en joins o `LIKE`.
2. **Define siempre `ON DELETE` y `ON UPDATE` explícitos** en cada nueva llave foránea y actualiza `computeCascadeImpact()` en `api/admin.php` si agregas tablas dependientes.
3. **Al modificar `sql/database.sql`**, actualiza el esquema de `getAdminSchema()` en `api/admin.php` y el Diccionario de Datos de este documento para mantener sincronizados BD, backend y documentación.
