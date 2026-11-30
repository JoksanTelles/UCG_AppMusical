# Reporte Técnico de Base de Datos y Consultas SQL — SoundSync (`music.html`)

> **Alcance del análisis:** Análisis integral de la aplicación `NEW_APP/music.html` (**SoundSync v1.5.6**), enfocado estrictamente en la arquitectura de base de datos relacional y el catálogo completo de consultas SQL requeridas para que la aplicación sea **verdaderamente funcional** con su volumen real de datos.

---

## 1. Resumen Ejecutivo y Diagnóstico de la Aplicación

`music.html` implementa el prototipo frontend completo de **SoundSync**, una aplicación musical personal (monousuario) orientada a la gestión de catálogo depurado, listas de reproducción, reproducción con cola/favoritos/descargas offline, buscador global y un motor de analítica temporal (**Dashboard BDDR** + **SoundSync Wrapped** 2025 vs 2026).

### 1.1 Métricas Reales Detectadas en `music.html`

| Dimensión del Prototipo | Valor en `music.html` | Proyección Operativa Real |
| --- | ---: | --- |
| Géneros musicales (`GENEROS`) | 7 | 7 – 30+ |
| Artistas en catálogo (`ARTISTAS` + auto-registrados) | 102 *(17 son cadenas compuestas de colaboración)* | 300 – 1,000+ artistas atómicos |
| Álbumes distintos | 156 | 500 – 1,500+ |
| Canciones en memoria (`CORE_SONGS` + `EXTRA_PLAYLIST_TRACKS`) | 188 crudas → **186 depuradas** (2 duplicados exactos eliminados) | **1,950+ canciones** (suma real de `totalVideoCount` en las 13 playlists) |
| Playlists de usuario (`USER_PLAYLISTS`) | 13 | 13 – 100+ |
| Países de origen distintos | 12 | 20 – 60+ |
| Canciones con "Me gusta" (`liked`) | 41 | Dinámico (cientos) |
| Canciones descargadas (`downloaded`) | 184 | Dinámico (cientos / GB de caché) |
| Eventos de reproducción simulados | **10,913** *(5,229 en 2025; 3,413 Ene–Oct 2026; 2,271 Nov 2026)* | **100,000 – 500,000+ registros** en `historial_reproduccion` |

### 1.2 Qué Entra en la Base de Datos y Qué Se Excluye

Para mantener el diseño enfocado únicamente en lo que hace a la aplicación **verdaderamente funcional**:

#### Módulos que SÍ requieren respaldo en Base de Datos
1. **Catálogo musical normalizado:** géneros, artistas individuales, colaboraciones/remixes, álbumes y canciones (con duración, versión, descarga offline, estado "Me gusta" y metadatos para reproducción/caché).
2. **Biblioteca y Playlists:** gestión de playlists (`CREATE`, listar, ordenar), relación N:M canción-playlist, colecciones dinámicas (*Música que me gusta*, *Sin conexión*), seguimiento de artistas y alta manual de artistas.
3. **Buscador global e historial de búsqueda:** consultas sobre canciones, artistas, álbumes y playlists, más persistencia y limpieza de términos buscados recientemente.
4. **Historial de reproducciones:** registro transaccional de cada escucha con marca de tiempo (`DATETIME`) y segundos escuchados, permitiendo que el Top 11, éxitos de 2025, gráficas, tablas BDDR y Wrapped se calculen dinámicamente.
5. **Cálculo de caché offline:** derivado directamente del tamaño real de las canciones descargadas.

#### Elementos que NO requieren tablas en la Base de Datos (excluidos deliberadamente)
- **Subvistas académicas incrustadas** (*Diccionario de Datos*, *Modelo Relacional SVG*, *Consultas SQL estáticas*): son material didáctico estático de presentación, no datos operativos.
- **Secciones informativas de Ajustes** (*Política de privacidad*, *Términos de servicio*, *Comentarios*, versión `1.5.6`): contenido estático de interfaz.
- **Estado efímero del reproductor y UI** (`isPlaying`, `progressPercent` cada segundo, `isRepeat`, `isShuffle`, cola temporal en memoria, tema claro/oscuro, animaciones): pertenecen al estado del cliente (`localStorage` / estado de sesión).
- **Gestión multiusuario / autenticación / pagos:** `music.html` es una app personal monousuario sin cuentas ni login. *(Si en el futuro migrara a multiusuario, bastaría con añadir una tabla `usuario` y propagar `id_usuario` a `playlist`, `historial_reproduccion`, `historial_busqueda` y tablas puente de likes/seguidos).*
- **Banderas y contadores redundantes del prototipo JS** (`top11`, `fav2025`, `plays2025`, `plays2026Before`, `playsNov2026`, `totalVideoCount`, `classic`): en una BD real son **valores derivados** que deben calcularse mediante consultas sobre `historial_reproduccion`, `playlist_cancion` y `album.fecha_lanzamiento`.

---

## 2. Brechas Críticas del Esquema Embebido en `music.html`

El propio archivo `music.html` incluye una propuesta didáctica de 7 tablas (`cancion`, `artista`, `album`, `genero`, `historial_reproduccion`, `playlist`, `playlist_cancion`). Al contrastarla contra las funciones reales del código JavaScript, se detectan **7 limitaciones que impedirían que la app funcione realmente**:

| # | Brecha detectada en el esquema embebido | Impacto funcional en `music.html` | Solución aplicada en el diseño propuesto |
| :-: | --- | --- | --- |
| 1 | **Ausencia de `me_gusta`** en `cancion` | Rompe *Música que me gusta*, el contador `libLikedCount`, el botón 💜 del reproductor y el menú contextual. | Se añade `me_gusta TINYINT(1)` en `cancion`. |
| 2 | **Ausencia de `id_genero` en `artista`** | Rompe el formulario *Agregar Artista Manualmente* (`addArtistModal`), el directorio de artistas y la ficha de artistas nuevos sin canciones. | Se añade `id_genero_principal` (FK → `genero`) en `artista`. |
| 3 | **Colaboraciones almacenadas como texto compuesto** (`"Peso Pluma, Gabito Ballesteros & Junior H"`) | Fragmenta estadísticas (17 combinaciones aparecen como artistas distintos) e impide buscar/agrupar todas las canciones de un artista real. | Se incorpora la tabla puente **`cancion_artista` (N:M)** con `rol` y `orden_credito`. |
| 4 | **Sin diferenciación de remixes/versiones** | La sección *Versiones y remixes* (`s.remix`) no puede poblarse de forma confiable. | Se añade `tipo_version` (`ENUM`) en `cancion`. |
| 5 | **Sin persistencia de `historial_busqueda`** | Los chips de búsquedas recientes y el botón *Limpiar* se pierden al recargar. | Se añade la tabla **`historial_busqueda`**. |
| 6 | **Contadores y evolución mensual hardcodeados** | `timelineChart` usa valores fijos (`[310, 360, 420...]`) y `peakLabel` está quemado en texto. | Todas las métricas salen dinámicamente de `historial_reproduccion`. |
| 7 | **Tipos de datos subdimensionados e ineficientes** | `int(3)`/`int(5)` no escalan a 1,950+ canciones ni a cientos de miles de reproducciones; `TIME` obliga a `TIME_TO_SEC()` en cada agregación masiva; faltan índices y campos `audio_url` / `tamano_bytes`. | Uso de `SMALLINT/INT/BIGINT UNSIGNED`, duración y tiempo escuchado en segundos enteros, campos multimedia opcionales e índices compuestos. |

---

## 3. Arquitectura de Base de Datos Propuesta (9 Tablas en 3FN)

Motor objetivo recomendado: **MySQL 8.0+ / MariaDB 10.6+** (motor `InnoDB`, conjunto de caracteres `utf8mb4` para soportar correctamente tildes, caracteres coreanos/japoneses y emojis).

### 3.1 Diagrama Entidad-Relación (ER)

```mermaid
erDiagram
    genero ||--o{ artista : "genero_principal"
    genero ||--o{ cancion : "clasifica"
    artista ||--o{ album : "publica"
    album ||--o{ cancion : "contiene"
    cancion ||--|{ cancion_artista : "acredita"
    artista ||--o{ cancion_artista : "participa"
    playlist ||--o{ playlist_cancion : "agrupa"
    cancion ||--o{ playlist_cancion : "pertenece"
    cancion ||--o{ historial_reproduccion : "registra"

    genero {
        SMALLINT id_genero PK
        VARCHAR nombre UK
        VARCHAR descripcion
        CHAR color_hex
    }

    artista {
        INT id_artista PK
        VARCHAR nombre UK
        VARCHAR pais
        DATE fecha_nacimiento
        SMALLINT id_genero_principal FK
        TINYINT seguido
        DATETIME fecha_registro
    }

    album {
        INT id_album PK
        VARCHAR titulo
        DATE fecha_lanzamiento
        INT id_artista_principal FK
    }

    cancion {
        INT id_cancion PK
        VARCHAR titulo
        SMALLINT duracion_seg
        INT id_album FK
        SMALLINT id_genero FK
        ENUM tipo_version
        TINYINT me_gusta
        TINYINT descargada
        VARCHAR emoji
        VARCHAR audio_url
        INT tamano_bytes
        DATETIME fecha_agregado
    }

    cancion_artista {
        INT id_cancion PK,FK
        INT id_artista PK,FK
        ENUM rol
        TINYINT orden_credito
    }

    playlist {
        INT id_playlist PK
        VARCHAR nombre UK
        VARCHAR emoji
        VARCHAR gradiente_css
        DATE fecha_creacion
    }

    playlist_cancion {
        INT id_playlist PK,FK
        INT id_cancion PK,FK
        INT orden
        DATETIME fecha_agregado
    }

    historial_reproduccion {
        BIGINT id_reproduccion PK
        INT id_cancion FK
        DATETIME fecha_hora
        SMALLINT tiempo_escuchado_seg
        TINYINT completada
    }

    historial_busqueda {
        INT id_busqueda PK
        VARCHAR termino UK
        INT veces_buscado
        DATETIME ultima_busqueda
    }
```

### 3.2 Diccionario de Datos Funcional

#### 1. Tabla `genero`
Catálogo maestro de géneros musicales y color asociado a las visualizaciones.

| Columna | Tipo de dato | Restricciones | Uso funcional en la app |
| --- | --- | --- | --- |
| `id_genero` | `SMALLINT UNSIGNED` | `PK, AI, NN` | Identificador único del género |
| `nombre` | `VARCHAR(60)` | `NN, UQ` | Etiquetas en fichas, filtros, formulario de artista y gráficas |
| `descripcion` | `VARCHAR(180)` | `NN` | Descripción del género |
| `color_hex` | `CHAR(7)` | `NN, DEFAULT '#8B5CF6'` | Color de barra en `genreChart` |

#### 2. Tabla `artista`
Artistas individuales o bandas (sin concatenar colaboraciones).

| Columna | Tipo de dato | Restricciones | Uso funcional en la app |
| --- | --- | --- | --- |
| `id_artista` | `INT UNSIGNED` | `PK, AI, NN` | Identificador único del artista |
| `nombre` | `VARCHAR(100)` | `NN, UQ` | Búsqueda, fichas, rankings, Wrapped |
| `pais` | `VARCHAR(60)` | `NN` | Gráfica de dona (`countryChart`) y tabla por país |
| `fecha_nacimiento` | `DATE` | `NN` | Fecha de nacimiento o debut en ficha y modal alta |
| `id_genero_principal` | `SMALLINT UNSIGNED` | `FK (genero), NN` | Formulario `addArtistModal`, directorio y ficha de artista |
| `seguido` | `TINYINT(1)` | `NN, DEFAULT 0` | Contador `libArtistsCount`, filtro *Solo seguidos* y toggle seguir |
| `fecha_registro` | `DATETIME` | `NN, DEFAULT CURRENT_TIMESTAMP` | Trazabilidad de altas manuales |

#### 3. Tabla `album`
Álbumes, EPs, sencillos y bandas sonoras (OST).

| Columna | Tipo de dato | Restricciones | Uso funcional en la app |
| --- | --- | --- | --- |
| `id_album` | `INT UNSIGNED` | `PK, AI, NN` | Identificador único del álbum |
| `titulo` | `VARCHAR(120)` | `NN` | Portada del reproductor, búsqueda global y ficha de canción |
| `fecha_lanzamiento` | `DATE` | `NN` | Ficha de canción y criterio dinámico de *Clásicos inolvidables* |
| `id_artista_principal` | `INT UNSIGNED` | `FK (artista), NN` | Artista titular del lanzamiento (`UQ(titulo, id_artista_principal)`) |

#### 4. Tabla `cancion`
Entidad central del catálogo musical depurado.

| Columna | Tipo de dato | Restricciones | Uso funcional en la app |
| --- | --- | --- | --- |
| `id_cancion` | `INT UNSIGNED` | `PK, AI, NN` | Identificador único de la pista |
| `titulo` | `VARCHAR(120)` | `NN` | Reproductor, listas, buscador, detección de homónimos |
| `duracion_seg` | `SMALLINT UNSIGNED` | `NN, CHECK (> 0)` | Progreso del reproductor, formato `MM:SS`, cálculo de horas/promedio |
| `id_album` | `INT UNSIGNED` | `FK (album), NN` | Relación con álbum y fecha de lanzamiento |
| `id_genero` | `SMALLINT UNSIGNED` | `FK (genero), NN` | Clasificación musical y gráfica de géneros |
| `tipo_version` | `ENUM('original','remix','colaboracion','acustica','en_vivo')` | `NN, DEFAULT 'original'` | Sección *Versiones y remixes* y preservación de versiones alternativas |
| `me_gusta` | `TINYINT(1)` | `NN, DEFAULT 0` | Colección *Música que me gusta* y botón 💜 |
| `descargada` | `TINYINT(1)` | `NN, DEFAULT 0` | Colección *Sin conexión* y botón ⬇ |
| `emoji` | `VARCHAR(16)` | `NN, DEFAULT '🎵'` | Iconografía visual de tarjetas y reproductor |
| `audio_url` | `VARCHAR(255)` | `NULL` | Ruta o URL del archivo de audio para reproducción real |
| `tamano_bytes` | `INT UNSIGNED` | `NN, DEFAULT 0` | Peso del archivo descargado para cálculo real de caché en Ajustes |
| `fecha_agregado` | `DATETIME` | `NN, DEFAULT CURRENT_TIMESTAMP` | Auditoría e ingestas ordenadas |

#### 5. Tabla `cancion_artista` (N:M)
Resuelve colaboraciones y remixes sin fragmentar artistas ni violar 3FN.

| Columna | Tipo de dato | Restricciones | Uso funcional en la app |
| --- | --- | --- | --- |
| `id_cancion` | `INT UNSIGNED` | `PK, FK (cancion), NN` | Canción acreditada |
| `id_artista` | `INT UNSIGNED` | `PK, FK (artista), NN` | Artista participante |
| `rol` | `ENUM('principal','colaborador','remixer')` | `NN, DEFAULT 'principal'` | Distingue artista principal vs feat./remix |
| `orden_credito` | `TINYINT UNSIGNED` | `NN, DEFAULT 1` | Mantiene el orden de visualización (ej. `FloyyMenor, Ozuna & Anitta`) |

#### 6. Tabla `playlist`
Listas de reproducción creadas por el usuario (13 originales + nuevas).

| Columna | Tipo de dato | Restricciones | Uso funcional en la app |
| --- | --- | --- | --- |
| `id_playlist` | `INT UNSIGNED` | `PK, AI, NN` | Identificador único de la playlist |
| `nombre` | `VARCHAR(80)` | `NN, UQ` | Nombre visible en carrusel, biblioteca y buscador |
| `emoji` | `VARCHAR(16)` | `NN, DEFAULT '🎶'` | Icono de portada |
| `gradiente_css` | `VARCHAR(100)` | `NN` | Estilo de portada en carrusel/detalle |
| `fecha_creacion` | `DATE` | `NN` | Fecha de creación de la lista |

#### 7. Tabla `playlist_cancion` (N:M)
Permite que una misma canción pertenezca a múltiples playlists con posición definida.

| Columna | Tipo de dato | Restricciones | Uso funcional en la app |
| --- | --- | --- | --- |
| `id_playlist` | `INT UNSIGNED` | `PK, FK (playlist), NN` | Playlist destino |
| `id_cancion` | `INT UNSIGNED` | `PK, FK (cancion), NN` | Canción incluida (PK compuesta evita duplicar pista en la misma lista) |
| `orden` | `INT UNSIGNED` | `NN` | Posición secuencial de reproducción dentro de la playlist |
| `fecha_agregado` | `DATETIME` | `NN, DEFAULT CURRENT_TIMESTAMP` | Fecha en que se añadió a la lista |

#### 8. Tabla `historial_reproduccion`
Tabla transaccional de alto crecimiento; fuente única de verdad para estadísticas y Wrapped.

| Columna | Tipo de dato | Restricciones | Uso funcional en la app |
| --- | --- | --- | --- |
| `id_reproduccion` | `BIGINT UNSIGNED` | `PK, AI, NN` | Identificador escalable a millones de eventos |
| `id_cancion` | `INT UNSIGNED` | `FK (cancion), NN` | Canción reproducida |
| `fecha_hora` | `DATETIME` | `NN, DEFAULT CURRENT_TIMESTAMP` | Filtrado por año/mes, evolución temporal y pico de actividad |
| `tiempo_escuchado_seg` | `SMALLINT UNSIGNED` | `NN, DEFAULT 0` | Segundos reales escuchados (sumas de minutos y horas) |
| `completada` | `TINYINT(1)` | `NN, DEFAULT 1` | Permite diferenciar reproducciones completas de saltos rápidos |

#### 9. Tabla `historial_busqueda`
Persistencia de búsquedas recientes del encabezado global.

| Columna | Tipo de dato | Restricciones | Uso funcional en la app |
| --- | --- | --- | --- |
| `id_busqueda` | `INT UNSIGNED` | `PK, AI, NN` | Identificador del registro |
| `termino` | `VARCHAR(120)` | `NN, UQ` | Texto buscado (normalizado en minúsculas) |
| `veces_buscado` | `INT UNSIGNED` | `NN, DEFAULT 1` | Frecuencia de consulta |
| `ultima_busqueda` | `DATETIME` | `NN, DEFAULT CURRENT_TIMESTAMP` | Ordenamiento cronológico de los chips recientes |

> **Nota sobre la funcionalidad `Rewarded Ad` en Ajustes:** Si el temporizador de modo sin anuncios (`12h` → `24h`) debe validarse en backend y no solo en cliente, basta agregar una tabla auxiliar de una sola fila `preferencia_app (clave VARCHAR(40) PK, valor VARCHAR(255) NN, actualizado_en DATETIME NN)` para guardar `sin_anuncios_hasta` (ISO datetime) y opcionalmente `tema`.

---

## 4. Script DDL Completo (Creación e Indexación)

Este script crea la estructura optimizada para manejar miles de canciones y cientos de miles de eventos de reproducción con respuestas rápidas en filtros temporales y búsqueda textual.

```sql
CREATE DATABASE IF NOT EXISTS soundsync_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE soundsync_db;

-- 1. Géneros musicales
CREATE TABLE genero (
  id_genero   SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(60)  NOT NULL,
  descripcion VARCHAR(180) NOT NULL,
  color_hex   CHAR(7)      NOT NULL DEFAULT '#8B5CF6',
  CONSTRAINT uq_genero_nombre UNIQUE (nombre)
) ENGINE=InnoDB;

-- 2. Artistas (entidades atómicas)
CREATE TABLE artista (
  id_artista          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre              VARCHAR(100) NOT NULL,
  pais                VARCHAR(60)  NOT NULL,
  fecha_nacimiento    DATE         NOT NULL,
  id_genero_principal SMALLINT UNSIGNED NOT NULL,
  seguido             TINYINT(1)   NOT NULL DEFAULT 0,
  fecha_registro      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_artista_nombre UNIQUE (nombre),
  CONSTRAINT fk_artista_genero
    FOREIGN KEY (id_genero_principal) REFERENCES genero(id_genero)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_artista_pais (pais),
  INDEX idx_artista_seguido (seguido),
  FULLTEXT INDEX ft_artista_nombre (nombre)
) ENGINE=InnoDB;

-- 3. Álbumes
CREATE TABLE album (
  id_album             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo               VARCHAR(120) NOT NULL,
  fecha_lanzamiento    DATE         NOT NULL,
  id_artista_principal INT UNSIGNED NOT NULL,
  CONSTRAINT uq_album_titulo_artista UNIQUE (titulo, id_artista_principal),
  CONSTRAINT fk_album_artista
    FOREIGN KEY (id_artista_principal) REFERENCES artista(id_artista)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_album_lanzamiento (fecha_lanzamiento),
  FULLTEXT INDEX ft_album_titulo (titulo)
) ENGINE=InnoDB;

-- 4. Canciones
CREATE TABLE cancion (
  id_cancion     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titulo         VARCHAR(120)      NOT NULL,
  duracion_seg   SMALLINT UNSIGNED NOT NULL,
  id_album       INT UNSIGNED      NOT NULL,
  id_genero      SMALLINT UNSIGNED NOT NULL,
  tipo_version   ENUM('original','remix','colaboracion','acustica','en_vivo')
                 NOT NULL DEFAULT 'original',
  me_gusta       TINYINT(1)        NOT NULL DEFAULT 0,
  descargada     TINYINT(1)        NOT NULL DEFAULT 0,
  emoji          VARCHAR(16)       NOT NULL DEFAULT '🎵',
  audio_url      VARCHAR(255)      NULL,
  tamano_bytes   INT UNSIGNED      NOT NULL DEFAULT 0,
  fecha_agregado DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_cancion_duracion CHECK (duracion_seg > 0),
  CONSTRAINT uq_cancion_album_version UNIQUE (titulo, id_album, tipo_version),
  CONSTRAINT fk_cancion_album
    FOREIGN KEY (id_album) REFERENCES album(id_album)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_cancion_genero
    FOREIGN KEY (id_genero) REFERENCES genero(id_genero)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_cancion_titulo (titulo),
  INDEX idx_cancion_genero (id_genero),
  INDEX idx_cancion_liked (me_gusta),
  INDEX idx_cancion_downloaded (descargada),
  INDEX idx_cancion_version (tipo_version),
  FULLTEXT INDEX ft_cancion_titulo (titulo)
) ENGINE=InnoDB;

-- 5. Relación N:M Canción <-> Artistas (colaboraciones y remixes)
CREATE TABLE cancion_artista (
  id_cancion    INT UNSIGNED     NOT NULL,
  id_artista    INT UNSIGNED     NOT NULL,
  rol           ENUM('principal','colaborador','remixer') NOT NULL DEFAULT 'principal',
  orden_credito TINYINT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (id_cancion, id_artista),
  CONSTRAINT fk_ca_cancion
    FOREIGN KEY (id_cancion) REFERENCES cancion(id_cancion)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_ca_artista
    FOREIGN KEY (id_artista) REFERENCES artista(id_artista)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  INDEX idx_ca_artista (id_artista, rol)
) ENGINE=InnoDB;

-- 6. Playlists
CREATE TABLE playlist (
  id_playlist    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre         VARCHAR(80)  NOT NULL,
  emoji          VARCHAR(16)  NOT NULL DEFAULT '🎶',
  gradiente_css  VARCHAR(100) NOT NULL DEFAULT 'from-purple-500 via-fuchsia-600 to-indigo-900',
  fecha_creacion DATE         NOT NULL DEFAULT (CURRENT_DATE),
  CONSTRAINT uq_playlist_nombre UNIQUE (nombre)
) ENGINE=InnoDB;

-- 7. Relación N:M Playlist <-> Canciones
CREATE TABLE playlist_cancion (
  id_playlist    INT UNSIGNED NOT NULL,
  id_cancion     INT UNSIGNED NOT NULL,
  orden          INT UNSIGNED NOT NULL,
  fecha_agregado DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_playlist, id_cancion),
  CONSTRAINT fk_pc_playlist
    FOREIGN KEY (id_playlist) REFERENCES playlist(id_playlist)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_pc_cancion
    FOREIGN KEY (id_cancion) REFERENCES cancion(id_cancion)
    ON UPDATE CASCADE ON DELETE CASCADE,
  INDEX idx_pc_playlist_orden (id_playlist, orden),
  INDEX idx_pc_cancion (id_cancion)
) ENGINE=InnoDB;

-- 8. Historial transaccional de reproducciones (alto volumen)
CREATE TABLE historial_reproduccion (
  id_reproduccion      BIGINT UNSIGNED   AUTO_INCREMENT PRIMARY KEY,
  id_cancion           INT UNSIGNED      NOT NULL,
  fecha_hora           DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tiempo_escuchado_seg SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  completada           TINYINT(1)        NOT NULL DEFAULT 1,
  CONSTRAINT fk_hist_cancion
    FOREIGN KEY (id_cancion) REFERENCES cancion(id_cancion)
    ON UPDATE CASCADE ON DELETE CASCADE,
  -- Índices compuestos críticos para rangos temporales y agregaciones
  INDEX idx_hist_fecha_cancion (fecha_hora, id_cancion, tiempo_escuchado_seg),
  INDEX idx_hist_cancion_fecha (id_cancion, fecha_hora)
) ENGINE=InnoDB;

-- 9. Historial de búsquedas recientes
CREATE TABLE historial_busqueda (
  id_busqueda     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  termino         VARCHAR(120) NOT NULL,
  veces_buscado   INT UNSIGNED NOT NULL DEFAULT 1,
  ultima_busqueda DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_busqueda_termino UNIQUE (termino),
  INDEX idx_busqueda_fecha (ultima_busqueda DESC)
) ENGINE=InnoDB;
```

### 4.1 Vista Auxiliar Recomendada para Simplificar Consultas

Dado que múltiples pantallas (Inicio, Biblioteca, Buscador, Cola, Reproductor y Tablas) necesitan mostrar los créditos concatenados de artistas de cada canción (`"FloyyMenor, Ozuna & Anitta"`), definir una vista reutilizable evita repetir subconsultas `GROUP_CONCAT`:

```sql
CREATE OR REPLACE VIEW vw_cancion_catalogo AS
SELECT
  c.id_cancion,
  c.titulo,
  c.duracion_seg,
  c.tipo_version,
  c.me_gusta,
  c.descargada,
  c.emoji,
  c.audio_url,
  c.tamano_bytes,
  al.id_album,
  al.titulo            AS album_titulo,
  al.fecha_lanzamiento,
  g.id_genero,
  g.nombre             AS genero_nombre,
  g.color_hex          AS genero_color,
  GROUP_CONCAT(a.nombre ORDER BY ca.orden_credito SEPARATOR ' & ') AS artistas_credito,
  COUNT(ca.id_artista) AS total_artistas_acreditados
FROM cancion c
INNER JOIN album al          ON c.id_album = al.id_album
INNER JOIN genero g          ON c.id_genero = g.id_genero
INNER JOIN cancion_artista ca ON c.id_cancion = ca.id_cancion
INNER JOIN artista a         ON ca.id_artista = a.id_artista
GROUP BY
  c.id_cancion, c.titulo, c.duracion_seg, c.tipo_version,
  c.me_gusta, c.descargada, c.emoji, c.audio_url, c.tamano_bytes,
  al.id_album, al.titulo, al.fecha_lanzamiento,
  g.id_genero, g.nombre, g.color_hex;
```

---

## 5. Catálogo Completo de Consultas SQL Necesarias

Cada consulta está vinculada explícitamente a la función/componente de `music.html` que la dispara. Los parámetros dinámicos se expresan con sintaxis `:parametro` (compatible con consultas preparadas en cualquier backend).

> **Convención de rangos de fecha para el filtro de periodo (`setStatsPeriod`):**
> En lugar de aplicar `YEAR(h.fecha_hora) = 2026` (que **deshabilita el índice** sobre `fecha_hora`), todas las consultas analíticas usan rangos **SARGables** (`fecha_hora >= :fecha_inicio AND fecha_hora < :fecha_fin`):
> - `'all'` → `fecha_inicio = '2000-01-01 00:00:00'`, `fecha_fin = '2100-01-01 00:00:00'`
> - `'2025'` → `fecha_inicio = '2025-01-01 00:00:00'`, `fecha_fin = '2026-01-01 00:00:00'`
> - `'2026'` → `fecha_inicio = '2026-01-01 00:00:00'`, `fecha_fin = '2027-01-01 00:00:00'`
> - `'2026-11'` → `fecha_inicio = '2026-11-01 00:00:00'`, `fecha_fin = '2026-12-01 00:00:00'`

---

### Módulo A: Encabezado y Buscador Global

#### Q01 — Obtener historial de búsqueda reciente (`renderSearchHistoryChips`)
```sql
SELECT id_busqueda, termino, veces_buscado, ultima_busqueda
FROM historial_busqueda
ORDER BY ultima_busqueda DESC
LIMIT 10;
```

#### Q02 — Guardar o actualizar término en historial de búsqueda (`handleSearch` al confirmar búsqueda)
```sql
INSERT INTO historial_busqueda (termino, veces_buscado, ultima_busqueda)
VALUES (LOWER(TRIM(:termino)), 1, NOW())
ON DUPLICATE KEY UPDATE
  veces_buscado   = veces_buscado + 1,
  ultima_busqueda = NOW();
```

#### Q03 — Limpiar historial de búsqueda (`clearSearchHistory`)
```sql
DELETE FROM historial_busqueda;
```

#### Q04 — Búsqueda global de canciones (por título, artista, álbum o playlist) (`handleSearch`)
```sql
SELECT
  v.id_cancion,
  v.titulo,
  v.artistas_credito,
  v.album_titulo,
  v.duracion_seg,
  v.emoji,
  v.me_gusta,
  v.descargada,
  COUNT(h.id_reproduccion) AS total_reproducciones
FROM vw_cancion_catalogo v
LEFT JOIN historial_reproduccion h ON v.id_cancion = h.id_cancion
WHERE v.titulo           LIKE CONCAT('%', :q, '%')
   OR v.artistas_credito LIKE CONCAT('%', :q, '%')
   OR v.album_titulo     LIKE CONCAT('%', :q, '%')
   OR EXISTS (
     SELECT 1
     FROM playlist_cancion pc
     INNER JOIN playlist p ON pc.id_playlist = p.id_playlist
     WHERE pc.id_cancion = v.id_cancion
       AND p.nombre LIKE CONCAT('%', :q, '%')
   )
GROUP BY
  v.id_cancion, v.titulo, v.artistas_credito, v.album_titulo,
  v.duracion_seg, v.emoji, v.me_gusta, v.descargada
ORDER BY total_reproducciones DESC, v.titulo ASC
LIMIT 30;
```

#### Q05 — Búsqueda global de artistas (`handleSearch`)
```sql
SELECT id_artista, nombre, pais, seguido
FROM artista
WHERE nombre LIKE CONCAT('%', :q, '%')
ORDER BY seguido DESC, nombre ASC
LIMIT 15;
```

#### Q06 — Búsqueda global de playlists (`handleSearch`)
```sql
SELECT p.id_playlist, p.nombre, p.emoji, p.gradiente_css,
       COUNT(pc.id_cancion) AS total_canciones
FROM playlist p
LEFT JOIN playlist_cancion pc ON p.id_playlist = pc.id_playlist
WHERE p.nombre LIKE CONCAT('%', :q, '%')
GROUP BY p.id_playlist, p.nombre, p.emoji, p.gradiente_css
ORDER BY p.nombre ASC
LIMIT 15;
```

---

### Módulo B: Vista Inicio (`view-home`)

#### Q07 — "Escuchar ahora": Top 11 canciones más escuchadas en 2026 (`homeTop11Grid` / `playPlaylistById('top11')`)
```sql
SELECT
  v.id_cancion,
  v.titulo,
  v.artistas_credito,
  v.duracion_seg,
  v.emoji,
  v.descargada,
  v.me_gusta,
  COUNT(h.id_reproduccion) AS reproducciones_periodo
FROM vw_cancion_catalogo v
INNER JOIN historial_reproduccion h ON v.id_cancion = h.id_cancion
WHERE h.fecha_hora >= :fecha_inicio_2026
  AND h.fecha_hora <  :fecha_fin_2026
GROUP BY
  v.id_cancion, v.titulo, v.artistas_credito,
  v.duracion_seg, v.emoji, v.descargada, v.me_gusta
ORDER BY reproducciones_periodo DESC
LIMIT 11;
```

#### Q08 — Contadores de tarjetas especiales del carrusel (`homePlaylistsCarousel` y `renderLibrary`)
```sql
SELECT
  SUM(CASE WHEN me_gusta   = 1 THEN 1 ELSE 0 END) AS total_me_gusta,
  SUM(CASE WHEN descargada = 1 THEN 1 ELSE 0 END) AS total_sin_conexion,
  (SELECT COUNT(*) FROM artista WHERE seguido = 1) AS total_artistas_seguidos
FROM cancion;
```

#### Q09 — Carrusel de playlists del usuario con conteo real de canciones (`homePlaylistsCarousel`)
```sql
SELECT
  p.id_playlist,
  p.nombre,
  p.emoji,
  p.gradiente_css,
  p.fecha_creacion,
  COUNT(pc.id_cancion) AS total_canciones
FROM playlist p
LEFT JOIN playlist_cancion pc ON p.id_playlist = pc.id_playlist
GROUP BY p.id_playlist, p.nombre, p.emoji, p.gradiente_css, p.fecha_creacion
ORDER BY p.fecha_creacion DESC, p.id_playlist ASC;
```

#### Q10 — "Tus éxitos del año pasado (2025)" (`home2025Grid`)
```sql
SELECT
  v.id_cancion,
  v.titulo,
  v.artistas_credito,
  v.duracion_seg,
  v.emoji,
  v.descargada,
  COUNT(h.id_reproduccion) AS reproducciones_2025
FROM vw_cancion_catalogo v
INNER JOIN historial_reproduccion h ON v.id_cancion = h.id_cancion
WHERE h.fecha_hora >= '2025-01-01 00:00:00'
  AND h.fecha_hora <  '2026-01-01 00:00:00'
GROUP BY
  v.id_cancion, v.titulo, v.artistas_credito,
  v.duracion_seg, v.emoji, v.descargada
ORDER BY reproducciones_2025 DESC
LIMIT 8;
```

#### Q11 — "Versiones y remixes" (`homeRemixesGrid`)
```sql
SELECT
  v.id_cancion,
  v.titulo,
  v.artistas_credito,
  v.tipo_version,
  v.duracion_seg,
  v.emoji,
  v.descargada,
  COUNT(h.id_reproduccion) AS total_reproducciones
FROM vw_cancion_catalogo v
LEFT JOIN historial_reproduccion h ON v.id_cancion = h.id_cancion
WHERE v.tipo_version IN ('remix', 'colaboracion', 'acustica', 'en_vivo')
   OR v.total_artistas_acreditados > 1
GROUP BY
  v.id_cancion, v.titulo, v.artistas_credito, v.tipo_version,
  v.duracion_seg, v.emoji, v.descargada
ORDER BY total_reproducciones DESC
LIMIT 12;
```

#### Q12 — "Clásicos inolvidables & Homónimos" (`homeClassicsGrid`)
Identifica dinámicamente canciones con lanzamiento clásico (`<= 2010`) **y** títulos homónimos compartidos por distintos artistas (ej. *La Llorona*, *Stay*, *Deja Vu*, *Heaven*, *Loco*).
```sql
WITH homonimos AS (
  SELECT LOWER(TRIM(titulo)) AS titulo_norm
  FROM cancion
  GROUP BY LOWER(TRIM(titulo))
  HAVING COUNT(*) > 1
)
SELECT
  v.id_cancion,
  v.titulo,
  v.artistas_credito,
  v.fecha_lanzamiento,
  v.duracion_seg,
  v.emoji,
  v.descargada,
  CASE
    WHEN ho.titulo_norm IS NOT NULL THEN 'homonimo'
    ELSE 'clasico'
  END AS categoria_descubrimiento,
  COUNT(h.id_reproduccion) AS total_reproducciones
FROM vw_cancion_catalogo v
LEFT JOIN homonimos ho ON LOWER(TRIM(v.titulo)) = ho.titulo_norm
LEFT JOIN historial_reproduccion h ON v.id_cancion = h.id_cancion
WHERE v.fecha_lanzamiento <= '2010-12-31'
   OR ho.titulo_norm IS NOT NULL
GROUP BY
  v.id_cancion, v.titulo, v.artistas_credito, v.fecha_lanzamiento,
  v.duracion_seg, v.emoji, v.descargada, categoria_descubrimiento
ORDER BY total_reproducciones DESC
LIMIT 9;
```

---

### Módulo C: Vista Biblioteca, Playlists y Directorio de Artistas (`view-library`)

#### Q13 — Listar canciones de la colección "Música que me gusta" (`openCollectionDetail('liked')`)
```sql
SELECT
  v.id_cancion, v.titulo, v.artistas_credito, v.album_titulo,
  v.duracion_seg, v.emoji, v.me_gusta, v.descargada, v.audio_url
FROM vw_cancion_catalogo v
WHERE v.me_gusta = 1
ORDER BY v.titulo ASC;
```

#### Q14 — Listar canciones de la colección "Sin conexión" (`openCollectionDetail('offline')`)
```sql
SELECT
  v.id_cancion, v.titulo, v.artistas_credito, v.album_titulo,
  v.duracion_seg, v.emoji, v.me_gusta, v.descargada, v.audio_url, v.tamano_bytes
FROM vw_cancion_catalogo v
WHERE v.descargada = 1
ORDER BY v.titulo ASC;
```

#### Q15 — Obtener encabezado y canciones de una playlist específica (`openPlaylistDetail`)
```sql
-- 15a. Metadatos de la playlist
SELECT id_playlist, nombre, emoji, gradiente_css, fecha_creacion
FROM playlist
WHERE id_playlist = :id_playlist;

-- 15b. Lista ordenada de canciones de la playlist
SELECT
  pc.orden,
  v.id_cancion,
  v.titulo,
  v.artistas_credito,
  v.album_titulo,
  v.duracion_seg,
  v.emoji,
  v.me_gusta,
  v.descargada,
  v.audio_url
FROM playlist_cancion pc
INNER JOIN vw_cancion_catalogo v ON pc.id_cancion = v.id_cancion
WHERE pc.id_playlist = :id_playlist
ORDER BY pc.orden ASC;
```

#### Q16 — Crear nueva playlist (`createNewPlaylist`)
```sql
INSERT INTO playlist (nombre, emoji, gradiente_css, fecha_creacion)
VALUES (:nombre, COALESCE(:emoji, '🎶'),
        COALESCE(:gradiente_css, 'from-purple-500 via-fuchsia-600 to-indigo-900'),
        CURRENT_DATE);
```

#### Q17 — Añadir canción a una playlist evitando duplicados y asignando orden automático (`addSongToPlaylist`)
```sql
INSERT IGNORE INTO playlist_cancion (id_playlist, id_cancion, orden)
SELECT
  :id_playlist,
  :id_cancion,
  COALESCE(MAX(orden), 0) + 1
FROM playlist_cancion
WHERE id_playlist = :id_playlist;
```

#### Q18 — Quitar canción de una playlist *(operación CRUD complementaria)*
```sql
DELETE FROM playlist_cancion
WHERE id_playlist = :id_playlist
  AND id_cancion  = :id_cancion;
```

#### Q19 — Directorio de artistas con filtro "Solo seguidos" o "Todos" (`renderArtistsDirectory`)
```sql
SELECT
  a.id_artista,
  a.nombre,
  a.pais,
  a.fecha_nacimiento,
  a.seguido,
  g.nombre AS genero_principal,
  COUNT(DISTINCT ca.id_cancion) AS total_canciones
FROM artista a
INNER JOIN genero g ON a.id_genero_principal = g.id_genero
LEFT JOIN cancion_artista ca ON a.id_artista = ca.id_artista
WHERE (:solo_seguidos = 0 OR a.seguido = 1)
GROUP BY a.id_artista, a.nombre, a.pais, a.fecha_nacimiento, a.seguido, g.nombre
ORDER BY total_canciones DESC, a.nombre ASC;
```

#### Q20 — Alta manual de artista (`submitNewArtist`)
```sql
INSERT INTO artista (nombre, pais, fecha_nacimiento, id_genero_principal, seguido)
VALUES (:nombre, :pais, :fecha_nacimiento, :id_genero_principal, :seguido);
```

---

### Módulo D: Reproductor, Acciones de Pista y Fichas Relacionales

#### Q21 — Obtener datos completos de pista al reproducir (`playSong`)
```sql
SELECT
  v.id_cancion, v.titulo, v.artistas_credito, v.album_titulo,
  v.duracion_seg, v.emoji, v.me_gusta, v.descargada, v.audio_url
FROM vw_cancion_catalogo v
WHERE v.id_cancion = :id_cancion;
```

#### Q22 — Registrar inicio de reproducción en historial (`playSong`)
```sql
INSERT INTO historial_reproduccion (id_cancion, fecha_hora, tiempo_escuchado_seg, completada)
VALUES (:id_cancion, NOW(), :tiempo_escuchado_seg, :completada);
```

#### Q23 — Actualizar tiempo real escuchado al finalizar o cambiar pista (`playNextSong` / fin de pista)
```sql
UPDATE historial_reproduccion
SET tiempo_escuchado_seg = :segundos_reales,
    completada           = :completada
WHERE id_reproduccion = :id_reproduccion;
```

#### Q24 — Alternar "Me gusta" de una canción (`toggleLikeSong`)
```sql
UPDATE cancion
SET me_gusta = CASE WHEN me_gusta = 1 THEN 0 ELSE 1 END
WHERE id_cancion = :id_cancion;
```

#### Q25 — Alternar descarga "Sin conexión" de una canción (`toggleDownloadSong`)
```sql
UPDATE cancion
SET descargada   = :nuevo_estado_descarga,
    tamano_bytes = CASE WHEN :nuevo_estado_descarga = 1 THEN :tamano_bytes ELSE 0 END
WHERE id_cancion = :id_cancion;
```

#### Q26 — Alternar estado "Seguir artista" (`toggleFollowArtist`)
```sql
UPDATE artista
SET seguido = CASE WHEN seguido = 1 THEN 0 ELSE 1 END
WHERE id_artista = :id_artista;
```

#### Q27 — Ficha relacional detallada de una canción (`openSongDetailModal`)
Devuelve metadatos completos, playlists donde aparece, país del artista principal y el desglose exacto de reproducciones (total, 2025, Ene–Oct 2026, Nov 2026 y tiempo acumulado).
```sql
SELECT
  v.id_cancion,
  v.titulo,
  v.artistas_credito,
  v.album_titulo,
  v.fecha_lanzamiento,
  v.duracion_seg,
  v.genero_nombre,
  v.emoji,
  v.tipo_version,
  v.me_gusta,
  v.descargada,
  ap.pais AS pais_artista_principal,
  (
    SELECT GROUP_CONCAT(p.nombre ORDER BY p.nombre SEPARATOR ', ')
    FROM playlist_cancion pc
    INNER JOIN playlist p ON pc.id_playlist = p.id_playlist
    WHERE pc.id_cancion = v.id_cancion
  ) AS playlists_origen,
  COUNT(h.id_reproduccion) AS total_reproducciones,
  SUM(CASE WHEN h.fecha_hora >= '2025-01-01' AND h.fecha_hora < '2026-01-01' THEN 1 ELSE 0 END) AS repr_2025,
  SUM(CASE WHEN h.fecha_hora >= '2026-01-01' AND h.fecha_hora < '2026-11-01' THEN 1 ELSE 0 END) AS repr_ene_oct_2026,
  SUM(CASE WHEN h.fecha_hora >= '2026-11-01' AND h.fecha_hora < '2026-12-01' THEN 1 ELSE 0 END) AS repr_nov_2026,
  COALESCE(SUM(h.tiempo_escuchado_seg), 0) AS tiempo_total_seg
FROM vw_cancion_catalogo v
INNER JOIN album al   ON v.id_album = al.id_album
INNER JOIN artista ap ON al.id_artista_principal = ap.id_artista
LEFT JOIN historial_reproduccion h ON v.id_cancion = h.id_cancion
WHERE v.id_cancion = :id_cancion
GROUP BY
  v.id_cancion, v.titulo, v.artistas_credito, v.album_titulo,
  v.fecha_lanzamiento, v.duracion_seg, v.genero_nombre,
  v.emoji, v.tipo_version, v.me_gusta, v.descargada, ap.pais;
```

#### Q28 — Ficha relacional detallada de un artista (`openArtistModal`)
```sql
-- 28a. Encabezado y métricas agregadas del artista (incluyendo colaboraciones)
SELECT
  a.id_artista,
  a.nombre,
  a.pais,
  a.fecha_nacimiento,
  a.seguido,
  g.nombre AS genero_principal,
  COUNT(DISTINCT ca.id_cancion)            AS total_canciones,
  COUNT(h.id_reproduccion)                 AS total_reproducciones,
  COALESCE(SUM(h.tiempo_escuchado_seg), 0) AS tiempo_total_seg
FROM artista a
INNER JOIN genero g            ON a.id_genero_principal = g.id_genero
LEFT JOIN cancion_artista ca   ON a.id_artista = ca.id_artista
LEFT JOIN historial_reproduccion h ON ca.id_cancion = h.id_cancion
WHERE a.id_artista = :id_artista
GROUP BY a.id_artista, a.nombre, a.pais, a.fecha_nacimiento, a.seguido, g.nombre;

-- 28b. Canciones registradas del artista (como principal, colaborador o remixer)
SELECT
  v.id_cancion,
  v.titulo,
  v.artistas_credito,
  v.album_titulo,
  v.duracion_seg,
  v.emoji,
  v.descargada,
  ca.rol,
  COUNT(h.id_reproduccion) AS total_reproducciones
FROM cancion_artista ca
INNER JOIN vw_cancion_catalogo v   ON ca.id_cancion = v.id_cancion
LEFT JOIN historial_reproduccion h ON v.id_cancion = h.id_cancion
WHERE ca.id_artista = :id_artista
GROUP BY
  v.id_cancion, v.titulo, v.artistas_credito, v.album_titulo,
  v.duracion_seg, v.emoji, v.descargada, ca.rol
ORDER BY total_reproducciones DESC, v.titulo ASC;
```

---

### Módulo E: Regla de Deduplicación e Integridad de Catálogo (`deduplicateSongs`)

En `music.html`, la regla de negocio establece: **eliminar duplicados exactos (mismo título + mismo conjunto de artistas)**, pero **conservar** canciones homónimas de distintos artistas y remixes/colaboraciones.

#### Q29 — Auditoría y detección de duplicados exactos en catálogo
```sql
SELECT
  LOWER(TRIM(v.titulo))           AS titulo_norm,
  LOWER(TRIM(v.artistas_credito)) AS artistas_norm,
  COUNT(*)                        AS repeticiones,
  GROUP_CONCAT(v.id_cancion ORDER BY v.id_cancion) AS ids_duplicados
FROM vw_cancion_catalogo v
GROUP BY titulo_norm, artistas_norm
HAVING COUNT(*) > 1;
```

#### Q30 — Verificación previa antes de insertar una nueva canción (previene duplicado exacto)
```sql
SELECT v.id_cancion
FROM vw_cancion_catalogo v
WHERE LOWER(TRIM(v.titulo))           = LOWER(TRIM(:titulo_nuevo))
  AND LOWER(TRIM(v.artistas_credito)) = LOWER(TRIM(:artistas_credito_nuevo))
LIMIT 1;
```

---

### Módulo F: Vista Estadísticas BDDR — Dashboard Dinámico (`view-stats`)

Todas las consultas de este módulo aceptan el rango temporal `:fecha_inicio` y `:fecha_fin` del selector (`Todos`, `2025`, `2026`, `Nov 2026`).

#### Q31 — Los 6 KPIs principales del dashboard (`kpiGrid`)
```sql
SELECT
  (SELECT COUNT(*) FROM cancion)                                         AS total_canciones,
  (SELECT COUNT(*) FROM artista)                                         AS total_artistas,
  (SELECT COUNT(*) FROM genero)                                          AS total_generos,
  (SELECT ROUND(AVG(duracion_seg)) FROM cancion)                         AS duracion_promedio_seg,
  COUNT(h.id_reproduccion)                                               AS total_reproducciones,
  ROUND(COALESCE(SUM(h.tiempo_escuchado_seg), 0) / 3600, 1)              AS horas_acumuladas
FROM historial_reproduccion h
WHERE h.fecha_hora >= :fecha_inicio
  AND h.fecha_hora <  :fecha_fin;
```

#### Q32 — Tarjeta Destacada #1 y Tabla Top 10 Canciones Más Escuchadas (`highlightsGrid` + `tableTopSongs`)
```sql
SELECT
  v.id_cancion,
  v.titulo,
  v.artistas_credito,
  v.emoji,
  COUNT(h.id_reproduccion)                              AS reproducciones,
  ROUND(SUM(h.tiempo_escuchado_seg) / 60, 0)            AS minutos_acumulados
FROM historial_reproduccion h
INNER JOIN vw_cancion_catalogo v ON h.id_cancion = v.id_cancion
WHERE h.fecha_hora >= :fecha_inicio
  AND h.fecha_hora <  :fecha_fin
GROUP BY v.id_cancion, v.titulo, v.artistas_credito, v.emoji
ORDER BY reproducciones DESC, minutos_acumulados DESC
LIMIT 10;
```

#### Q33 — Tarjeta Destacada #2 y Tabla Top 10 Artistas Más Escuchados (`highlightsGrid` + `tableTopArtists`)
```sql
SELECT
  a.id_artista,
  a.nombre                                              AS artista,
  a.pais,
  COUNT(h.id_reproduccion)                              AS reproducciones,
  ROUND(SUM(h.tiempo_escuchado_seg) / 3600, 1)          AS horas_acumuladas,
  ROUND(SUM(h.tiempo_escuchado_seg) / 60, 0)            AS minutos_acumulados
FROM historial_reproduccion h
INNER JOIN cancion_artista ca ON h.id_cancion = ca.id_cancion
INNER JOIN artista a          ON ca.id_artista = a.id_artista
WHERE h.fecha_hora >= :fecha_inicio
  AND h.fecha_hora <  :fecha_fin
GROUP BY a.id_artista, a.nombre, a.pais
ORDER BY reproducciones DESC, horas_acumuladas DESC
LIMIT 10;
```

#### Q34 — Tarjeta Destacada #3 y Gráfica 1: Reproducciones por Género Musical (`highlightsGrid` + `genreChart`)
```sql
SELECT
  g.id_genero,
  g.nombre                                              AS genero,
  g.color_hex,
  COUNT(DISTINCT c.id_cancion)                          AS total_canciones_catalogo,
  COUNT(h.id_reproduccion)                              AS reproducciones,
  ROUND(COALESCE(SUM(h.tiempo_escuchado_seg), 0) / 60, 1) AS minutos_acumulados
FROM genero g
LEFT JOIN cancion c ON g.id_genero = c.id_genero
LEFT JOIN historial_reproduccion h
  ON c.id_cancion = h.id_cancion
 AND h.fecha_hora >= :fecha_inicio
 AND h.fecha_hora <  :fecha_fin
GROUP BY g.id_genero, g.nombre, g.color_hex
ORDER BY reproducciones DESC;
```

#### Q35 — Tarjeta Destacada #4: Pico Real de Actividad (Mes y Día de la semana) (`highlightsGrid`)
Sustituye el texto fijo `'Octubre 2025 • Sábado'` / `'Noviembre 2026 • Viernes'` del prototipo.
```sql
SELECT
  YEAR(h.fecha_hora)                             AS anio,
  MONTH(h.fecha_hora)                            AS mes_num,
  MONTHNAME(h.fecha_hora)                        AS mes_nombre,
  DAYNAME(h.fecha_hora)                          AS dia_semana,
  COUNT(*)                                       AS reproducciones,
  ROUND(SUM(h.tiempo_escuchado_seg) / 60, 1)     AS minutos_escuchados
FROM historial_reproduccion h
WHERE h.fecha_hora >= :fecha_inicio
  AND h.fecha_hora <  :fecha_fin
GROUP BY anio, mes_num, mes_nombre, dia_semana
ORDER BY reproducciones DESC
LIMIT 1;
```

#### Q36 — Gráfica 2 (Dona): Distribución Top 5 por País de Origen con Porcentaje (`countryChart`)
*(Se toma `ca.rol = 'principal'` o el artista titular del álbum para evitar doble conteo de una misma reproducción en colaboraciones multinacionales).*
```sql
WITH pais_totales AS (
  SELECT
    a.pais,
    COUNT(h.id_reproduccion) AS reproducciones
  FROM historial_reproduccion h
  INNER JOIN cancion c  ON h.id_cancion = c.id_cancion
  INNER JOIN album al   ON c.id_album = al.id_album
  INNER JOIN artista a  ON al.id_artista_principal = a.id_artista
  WHERE h.fecha_hora >= :fecha_inicio
    AND h.fecha_hora <  :fecha_fin
  GROUP BY a.pais
)
SELECT
  pais,
  reproducciones,
  ROUND(100.0 * reproducciones / NULLIF(SUM(reproducciones) OVER (), 0), 1) AS porcentaje
FROM pais_totales
ORDER BY reproducciones DESC
LIMIT 5;
```

#### Q37 — Gráfica 3 (Línea): Evolución Mensual de Escucha (`timelineChart`)
Reemplaza los arreglos estáticos `[310, 360, 420...]` del prototipo por datos reales agrupados por año-mes.
```sql
SELECT
  DATE_FORMAT(h.fecha_hora, '%Y-%m')         AS periodo_ym,
  YEAR(h.fecha_hora)                         AS anio,
  MONTH(h.fecha_hora)                        AS mes,
  COUNT(*)                                   AS reproducciones,
  ROUND(SUM(h.tiempo_escuchado_seg) / 60, 1) AS minutos_escuchados
FROM historial_reproduccion h
WHERE h.fecha_hora >= :fecha_inicio
  AND h.fecha_hora <  :fecha_fin
GROUP BY periodo_ym, anio, mes
ORDER BY periodo_ym ASC;
```

#### Q38 — Tabla 3: Canciones Menos Reproducidas (incluye 0 reproducciones con `LEFT JOIN`) (`tableLeastSongs`)
```sql
SELECT
  v.id_cancion,
  v.titulo,
  v.artistas_credito,
  (
    SELECT p.nombre
    FROM playlist_cancion pc
    INNER JOIN playlist p ON pc.id_playlist = p.id_playlist
    WHERE pc.id_cancion = v.id_cancion
    ORDER BY pc.fecha_agregado ASC
    LIMIT 1
  ) AS playlist_principal,
  COUNT(h.id_reproduccion) AS reproducciones
FROM vw_cancion_catalogo v
LEFT JOIN historial_reproduccion h
  ON v.id_cancion = h.id_cancion
 AND h.fecha_hora >= :fecha_inicio
 AND h.fecha_hora <  :fecha_fin
GROUP BY v.id_cancion, v.titulo, v.artistas_credito
ORDER BY reproducciones ASC, v.titulo ASC
LIMIT 7;
```

#### Q39 — Tabla 4: Cantidad de Artistas y Reproducciones por País de Origen (`tableCountries`)
Incluye países con artistas recién agregados manualmente aunque tengan 0 reproducciones.
```sql
SELECT
  a.pais,
  COUNT(DISTINCT a.id_artista) AS total_artistas,
  COUNT(h.id_reproduccion)     AS total_reproducciones
FROM artista a
LEFT JOIN album al ON a.id_artista = al.id_artista_principal
LEFT JOIN cancion c ON al.id_album = c.id_album
LEFT JOIN historial_reproduccion h
  ON c.id_cancion = h.id_cancion
 AND h.fecha_hora >= :fecha_inicio
 AND h.fecha_hora <  :fecha_fin
GROUP BY a.pais
ORDER BY total_artistas DESC, total_reproducciones DESC
LIMIT 8;
```

---

### Módulo G: Modal SoundSync Wrapped (`wrappedModal` — 2025 vs 2026)

Recibe `:anio` (convertido a rango `:inicio_anio` = `YYYY-01-01 00:00:00`, `:fin_anio` = `(YYYY+1)-01-01 00:00:00`).

#### Q40 — Wrapped Slide 1: Top 5 Canciones Más Escuchadas del Año
```sql
SELECT
  v.id_cancion,
  v.titulo,
  v.artistas_credito,
  v.emoji,
  COUNT(h.id_reproduccion) AS reproducciones
FROM historial_reproduccion h
INNER JOIN vw_cancion_catalogo v ON h.id_cancion = v.id_cancion
WHERE h.fecha_hora >= :inicio_anio
  AND h.fecha_hora <  :fin_anio
GROUP BY v.id_cancion, v.titulo, v.artistas_credito, v.emoji
ORDER BY reproducciones DESC
LIMIT 5;
```

#### Q41 — Wrapped Slide 2: Top 10 Artistas del Año
```sql
SELECT
  a.id_artista,
  a.nombre AS artista,
  COUNT(h.id_reproduccion) AS reproducciones
FROM historial_reproduccion h
INNER JOIN cancion_artista ca ON h.id_cancion = ca.id_cancion
INNER JOIN artista a          ON ca.id_artista = a.id_artista
WHERE h.fecha_hora >= :inicio_anio
  AND h.fecha_hora <  :fin_anio
GROUP BY a.id_artista, a.nombre
ORDER BY reproducciones DESC
LIMIT 10;
```

#### Q42 — Wrapped Slide 3: ADN Musical del Año (Minutos, Reproducciones y Género #1)
```sql
-- 42a. Totales del año
SELECT
  COUNT(*)                                    AS total_reproducciones,
  ROUND(COALESCE(SUM(tiempo_escuchado_seg), 0) / 60, 0) AS total_minutos
FROM historial_reproduccion
WHERE fecha_hora >= :inicio_anio
  AND fecha_hora <  :fin_anio;

-- 42b. Top 2 géneros dominantes del año (reemplaza el texto hardcodeado en JS)
SELECT
  g.nombre AS genero,
  COUNT(h.id_reproduccion) AS reproducciones
FROM historial_reproduccion h
INNER JOIN cancion c ON h.id_cancion = c.id_cancion
INNER JOIN genero g  ON c.id_genero = g.id_genero
WHERE h.fecha_hora >= :inicio_anio
  AND h.fecha_hora <  :fin_anio
GROUP BY g.id_genero, g.nombre
ORDER BY reproducciones DESC
LIMIT 2;
```

---

### Módulo H: Vista Ajustes (`view-settings`)

#### Q43 — Calcular tamaño real de caché / descargas offline (`cacheSizeLabel`)
```sql
SELECT
  COUNT(*) AS canciones_descargadas,
  COALESCE(SUM(tamano_bytes), 0) AS total_bytes,
  ROUND(COALESCE(SUM(tamano_bytes), 0) / (1024 * 1024 * 1024), 2) AS total_gb
FROM cancion
WHERE descargada = 1;
```

#### Q44 — Limpiar caché offline (`clearAppCache`)
```sql
UPDATE cancion
SET descargada   = 0,
    tamano_bytes = 0
WHERE descargada = 1;
```

---

## 6. Consideraciones de Escalabilidad y Rendimiento para Alto Volumen

Con el catálogo real proyectado de **~1,950 canciones** en 13+ playlists y un historial de escucha sostenido durante varios años (**100,000 a 1,000,000+ filas** en `historial_reproduccion`), las siguientes decisiones garantizan tiempos de respuesta en milisegundos:

1. **Índice cubriente en `historial_reproduccion`:** `idx_hist_fecha_cancion (fecha_hora, id_cancion, tiempo_escuchado_seg)` permite que casi todas las consultas de KPIs, Wrapped, evolución mensual y rankings se resuelvan haciendo **Index Range Scan** sin acceder al heap completo de la tabla.
2. **Prohibición de funciones sobre columnas indexadas en `WHERE`:** Todas las consultas utilizan `fecha_hora >= :inicio AND fecha_hora < :fin` en lugar de `YEAR(fecha_hora) = 2026`, preservando el uso del índice B-Tree.
3. **Enteros sin signo (`SMALLINT UNSIGNED` / `INT UNSIGNED`) en lugar de `TIME`:** Evita ejecutar `TIME_TO_SEC()` millones de veces en sumas y promedios; el formato `MM:SS` se formatea en la capa de presentación (tal como ya hace `formatDuration(sec)` en `music.html`).
4. **Búsqueda textual rápida:** Si el catálogo supera decenas de miles de canciones, los filtros `LIKE '%texto%'` de **Q04–Q06** pueden reemplazarse directamente por `MATCH(titulo) AGAINST(:q IN BOOLEAN MODE)` aprovechando los índices `FULLTEXT` ya declarados en `cancion`, `artista` y `album`.
5. **Agregación mensual precalculada (escalabilidad futura):** Si `historial_reproduccion` superara varios millones de filas, se puede crear una tabla materializada mensual `resumen_reproduccion_mensual (anio_mes CHAR(7), id_cancion INT, total_reproducciones INT, total_segundos INT, PK(anio_mes, id_cancion))` alimentada por evento/job nocturno para mantener instantáneos el Dashboard y Wrapped.
6. **Transacciones atómicas en ingesta:** Al registrar una canción nueva con varios artistas y asignarla a una playlist, ejecutar los `INSERT` en `album`, `cancion`, `cancion_artista` y `playlist_cancion` dentro de una única transacción (`START TRANSACTION ... COMMIT`) para impedir canciones huérfanas sin artista acreditado.
