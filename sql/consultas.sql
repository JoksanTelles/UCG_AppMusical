-- =============================================================================
-- SoundSync — Catálogo de Consultas SQL para UCG_AppMusical (sql/database.sql, 7 Tablas)
-- Tablas: artistas, albumes, generos, canciones, usuarios,
--         historial_reproducciones, artistas_has_generos
-- =============================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `UCG_AppMusical`;

SET @q             = 'fresita';
SET @fecha_inicio  = '2026-01-01 00:00:00';
SET @fecha_fin     = '2027-01-01 00:00:00';
SET @id_cancion    = 1;
SET @id_artista    = 1;
SET @id_album      = 1;
SET @id_genero     = 1;
SET @id_usuario    = 0; -- 0 = todos los usuarios

-- =============================================================================
-- MÓDULO A: BUSCADOR GLOBAL (Canciones, Artistas, Álbumes y Géneros)
-- =============================================================================

-- Q01 — Búsqueda de canciones por título, artista, álbum o género
SELECT
  c.id_cancion, c.titulo, TIME_TO_SEC(c.duracion) AS duracion_seg,
  c.emoji, c.audio_url,
  al.id_album, al.nombre AS album_nombre, al.fecha_lanzamiento,
  a.id_artista, a.nombre AS artista_nombre,
  g.id_genero, g.nombre AS genero_nombre,
  COUNT(h.id_reproduccion) AS total_reproducciones
FROM canciones c
INNER JOIN albumes al ON c.id_album = al.id_album
INNER JOIN artistas a ON al.id_artista = a.id_artista
INNER JOIN generos g  ON c.generos_id_genero = g.id_genero
LEFT JOIN historial_reproducciones h ON c.id_cancion = h.id_cancion
WHERE c.titulo LIKE CONCAT('%', @q, '%')
   OR a.nombre LIKE CONCAT('%', @q, '%')
   OR al.nombre LIKE CONCAT('%', @q, '%')
   OR g.nombre LIKE CONCAT('%', @q, '%')
GROUP BY c.id_cancion, c.titulo, c.duracion, c.emoji, c.audio_url,
         al.id_album, al.nombre, al.fecha_lanzamiento,
         a.id_artista, a.nombre, g.id_genero, g.nombre
ORDER BY total_reproducciones DESC, c.titulo ASC
LIMIT 30;

-- Q02 — Búsqueda de artistas
SELECT id_artista, nombre, pais_origen, fecha_nacimiento
FROM artistas
WHERE nombre LIKE CONCAT('%', @q, '%')
ORDER BY nombre ASC
LIMIT 15;

-- Q03 — Búsqueda de álbumes
SELECT al.id_album, al.nombre, al.fecha_lanzamiento, a.nombre AS artista_nombre,
       COUNT(c.id_cancion) AS total_canciones
FROM albumes al
INNER JOIN artistas a ON al.id_artista = a.id_artista
LEFT JOIN canciones c ON al.id_album = c.id_album
WHERE al.nombre LIKE CONCAT('%', @q, '%')
GROUP BY al.id_album, al.nombre, al.fecha_lanzamiento, a.nombre
ORDER BY al.fecha_lanzamiento DESC
LIMIT 15;

-- =============================================================================
-- MÓDULO B: VISTA INICIO (Top 11 2026, Géneros, Éxitos 2025, Clásicos & Homónimos)
-- =============================================================================

-- Q04 — Top 11 canciones más escuchadas en 2026
SELECT
  c.id_cancion, c.titulo, TIME_TO_SEC(c.duracion) AS duracion_seg,
  c.emoji, c.audio_url, al.nombre AS album_nombre, a.nombre AS artista_nombre,
  COUNT(h.id_reproduccion) AS reproducciones_periodo
FROM canciones c
INNER JOIN albumes al ON c.id_album = al.id_album
INNER JOIN artistas a ON al.id_artista = a.id_artista
INNER JOIN historial_reproducciones h ON c.id_cancion = h.id_cancion
WHERE h.fecha_reproduccion >= '2026-01-01 00:00:00'
  AND h.fecha_reproduccion <  '2027-01-01 00:00:00'
GROUP BY c.id_cancion, c.titulo, c.duracion, c.emoji, c.audio_url, al.nombre, a.nombre
ORDER BY reproducciones_periodo DESC
LIMIT 11;

-- Q05 — Éxitos del año pasado (2025)
SELECT
  c.id_cancion, c.titulo, TIME_TO_SEC(c.duracion) AS duracion_seg,
  c.emoji, c.audio_url, al.nombre AS album_nombre, a.nombre AS artista_nombre,
  COUNT(h.id_reproduccion) AS reproducciones_2025
FROM canciones c
INNER JOIN albumes al ON c.id_album = al.id_album
INNER JOIN artistas a ON al.id_artista = a.id_artista
INNER JOIN historial_reproducciones h ON c.id_cancion = h.id_cancion
WHERE h.fecha_reproduccion >= '2025-01-01 00:00:00'
  AND h.fecha_reproduccion <  '2026-01-01 00:00:00'
GROUP BY c.id_cancion, c.titulo, c.duracion, c.emoji, c.audio_url, al.nombre, a.nombre
ORDER BY reproducciones_2025 DESC
LIMIT 8;

-- Q06 — Clásicos inolvidables (<= 2010) y Homónimos
WITH homonimos AS (
  SELECT LOWER(TRIM(titulo)) AS titulo_norm
  FROM canciones
  GROUP BY LOWER(TRIM(titulo))
  HAVING COUNT(*) > 1
)
SELECT
  c.id_cancion, c.titulo, TIME_TO_SEC(c.duracion) AS duracion_seg,
  c.emoji, al.nombre AS album_nombre, al.fecha_lanzamiento, a.nombre AS artista_nombre,
  COUNT(h.id_reproduccion) AS total_reproducciones
FROM canciones c
INNER JOIN albumes al ON c.id_album = al.id_album
INNER JOIN artistas a ON al.id_artista = a.id_artista
LEFT JOIN homonimos ho ON LOWER(TRIM(c.titulo)) = ho.titulo_norm
LEFT JOIN historial_reproducciones h ON c.id_cancion = h.id_cancion
WHERE al.fecha_lanzamiento <= '2010-12-31' OR ho.titulo_norm IS NOT NULL
GROUP BY c.id_cancion, c.titulo, c.duracion, c.emoji, al.nombre, al.fecha_lanzamiento, a.nombre
ORDER BY total_reproducciones DESC
LIMIT 9;

-- =============================================================================
-- MÓDULO C: CATÁLOGO (Álbumes, Artistas con Géneros N:M, Géneros)
-- =============================================================================

-- Q07 — Listado de álbumes con conteo de pistas
SELECT al.id_album, al.nombre, al.fecha_lanzamiento, a.id_artista, a.nombre AS artista_nombre,
       COUNT(c.id_cancion) AS total_canciones
FROM albumes al
INNER JOIN artistas a ON al.id_artista = a.id_artista
LEFT JOIN canciones c ON al.id_album = c.id_album
GROUP BY al.id_album, al.nombre, al.fecha_lanzamiento, a.id_artista, a.nombre
ORDER BY al.fecha_lanzamiento DESC, al.nombre ASC;

-- Q08 — Directorio de artistas con sus géneros N:M (artistas_has_generos)
SELECT
  a.id_artista, a.nombre, a.pais_origen, a.fecha_nacimiento,
  COALESCE(GROUP_CONCAT(DISTINCT g.nombre ORDER BY g.nombre SEPARATOR ', '), 'Sin género') AS generos,
  COUNT(DISTINCT c.id_cancion) AS total_canciones
FROM artistas a
LEFT JOIN artistas_has_generos ahg ON a.id_artista = ahg.artistas_id_artista
LEFT JOIN generos g                ON ahg.generos_id_genero = g.id_genero
LEFT JOIN albumes al               ON a.id_artista = al.id_artista
LEFT JOIN canciones c              ON al.id_album = c.id_album
GROUP BY a.id_artista, a.nombre, a.pais_origen, a.fecha_nacimiento
ORDER BY total_canciones DESC, a.nombre ASC;

-- Q09 — Canciones de un álbum específico
SELECT c.id_cancion, c.titulo, TIME_TO_SEC(c.duracion) AS duracion_seg,
       c.emoji, c.audio_url, g.nombre AS genero_nombre
FROM canciones c
INNER JOIN generos g ON c.generos_id_genero = g.id_genero
WHERE c.id_album = @id_album
ORDER BY c.id_cancion ASC;

-- Q10 — Canciones de un género específico
SELECT c.id_cancion, c.titulo, TIME_TO_SEC(c.duracion) AS duracion_seg,
       c.emoji, al.nombre AS album_nombre, a.nombre AS artista_nombre
FROM canciones c
INNER JOIN albumes al ON c.id_album = al.id_album
INNER JOIN artistas a ON al.id_artista = a.id_artista
WHERE c.generos_id_genero = @id_genero
ORDER BY c.titulo ASC;

-- =============================================================================
-- MÓDULO D: ESTADÍSTICAS BDDR & WRAPPED (Con filtro opcional por usuario)
-- =============================================================================

-- Q11 — Los 6 KPIs principales del dashboard
SELECT
  (SELECT COUNT(*) FROM canciones)                                            AS total_canciones,
  (SELECT COUNT(*) FROM artistas)                                             AS total_artistas,
  (SELECT COUNT(*) FROM generos)                                              AS total_generos,
  (SELECT COALESCE(ROUND(AVG(TIME_TO_SEC(duracion))), 0) FROM canciones)      AS duracion_promedio_seg,
  COUNT(h.id_reproduccion)                                                    AS total_reproducciones,
  ROUND(COALESCE(SUM(TIME_TO_SEC(h.duracion_escuchada)), 0) / 3600, 1)        AS horas_acumuladas
FROM historial_reproducciones h
WHERE h.fecha_reproduccion >= @fecha_inicio
  AND h.fecha_reproduccion <  @fecha_fin
  AND (@id_usuario = 0 OR h.usuarios_id_usuario = @id_usuario);

-- Q12 — Top 10 Canciones Más Escuchadas
SELECT
  c.id_cancion, c.titulo, a.nombre AS artista_nombre, c.emoji,
  COUNT(h.id_reproduccion)                                              AS reproducciones,
  ROUND(COALESCE(SUM(TIME_TO_SEC(h.duracion_escuchada)), 0) / 60, 0)    AS minutos_acumulados
FROM historial_reproducciones h
INNER JOIN canciones c ON h.id_cancion = c.id_cancion
INNER JOIN albumes al  ON c.id_album = al.id_album
INNER JOIN artistas a  ON al.id_artista = a.id_artista
WHERE h.fecha_reproduccion >= @fecha_inicio
  AND h.fecha_reproduccion <  @fecha_fin
  AND (@id_usuario = 0 OR h.usuarios_id_usuario = @id_usuario)
GROUP BY c.id_cancion, c.titulo, a.nombre, c.emoji
ORDER BY reproducciones DESC, minutos_acumulados DESC
LIMIT 10;

-- Q13 — Top 10 Artistas Más Escuchados
SELECT
  a.id_artista, a.nombre AS artista, COALESCE(a.pais_origen, 'Otros') AS pais_origen,
  COUNT(h.id_reproduccion)                                              AS reproducciones,
  ROUND(COALESCE(SUM(TIME_TO_SEC(h.duracion_escuchada)), 0) / 3600, 1)  AS horas_acumuladas
FROM historial_reproducciones h
INNER JOIN canciones c ON h.id_cancion = c.id_cancion
INNER JOIN albumes al  ON c.id_album = al.id_album
INNER JOIN artistas a  ON al.id_artista = a.id_artista
WHERE h.fecha_reproduccion >= @fecha_inicio
  AND h.fecha_reproduccion <  @fecha_fin
  AND (@id_usuario = 0 OR h.usuarios_id_usuario = @id_usuario)
GROUP BY a.id_artista, a.nombre, a.pais_origen
ORDER BY reproducciones DESC, horas_acumuladas DESC
LIMIT 10;

-- Q14 — Reproducciones por Género Musical
SELECT
  g.id_genero, g.nombre AS genero, g.color_hex,
  COUNT(DISTINCT c.id_cancion)                                          AS total_canciones_catalogo,
  COUNT(h.id_reproduccion)                                              AS reproducciones,
  ROUND(COALESCE(SUM(TIME_TO_SEC(h.duracion_escuchada)), 0) / 60, 1)    AS minutos_acumulados
FROM generos g
LEFT JOIN canciones c ON g.id_genero = c.generos_id_genero
LEFT JOIN historial_reproducciones h
  ON c.id_cancion = h.id_cancion
 AND h.fecha_reproduccion >= @fecha_inicio
 AND h.fecha_reproduccion <  @fecha_fin
 AND (@id_usuario = 0 OR h.usuarios_id_usuario = @id_usuario)
GROUP BY g.id_genero, g.nombre, g.color_hex
ORDER BY reproducciones DESC;

-- Q15 — Actividad por Usuario (tabla usuarios)
SELECT
  u.id_usuario, u.nombre_usuario,
  COUNT(h.id_reproduccion)                                              AS total_reproducciones,
  ROUND(COALESCE(SUM(TIME_TO_SEC(h.duracion_escuchada)), 0) / 3600, 1)  AS horas_acumuladas,
  MAX(h.fecha_reproduccion)                                             AS ultima_actividad
FROM usuarios u
LEFT JOIN historial_reproducciones h ON u.id_usuario = h.usuarios_id_usuario
GROUP BY u.id_usuario, u.nombre_usuario
ORDER BY total_reproducciones DESC, u.nombre_usuario ASC;
