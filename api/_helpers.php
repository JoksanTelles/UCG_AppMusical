<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

/**
 * Envía una respuesta JSON UTF-8 y finaliza la ejecución.
 *
 * @param array<string, mixed> $payload
 */
function sendJson(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function sendError(string $message, int $status = 400): never
{
    sendJson(['ok' => false, 'error' => $message], $status);
}

/**
 * @return array<string, mixed>
 */
function getJsonBody(): array
{
    $raw = (string) file_get_contents('php://input');
    if ($raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

/**
 * Convierte segundos enteros a cadena MySQL TIME ('HH:MM:SS').
 */
function secondsToTime(int $seconds): string
{
    $sec = max(0, min(3020399, $seconds));
    $h = intdiv($sec, 3600);
    $m = intdiv($sec % 3600, 60);
    $s = $sec % 60;
    return sprintf('%02d:%02d:%02d', $h, $m, $s);
}

/**
 * Normaliza una entrada de tiempo ('HH:MM:SS', 'MM:SS' o segundos) a 'HH:MM:SS'.
 */
function normalizeTimeInput(string $raw): ?string
{
    $val = trim($raw);
    if ($val === '') {
        return null;
    }
    if (ctype_digit($val)) {
        return secondsToTime((int) $val);
    }
    if (preg_match('/^(\d{1,2}):(\d{2})$/', $val, $m)) {
        $min = (int) $m[1];
        $sec = (int) $m[2];
        if ($sec > 59) {
            return null;
        }
        return sprintf('00:%02d:%02d', $min, $sec);
    }
    if (preg_match('/^(\d{1,3}):(\d{2}):(\d{2})$/', $val, $m)) {
        $h = (int) $m[1];
        $min = (int) $m[2];
        $sec = (int) $m[3];
        if ($min > 59 || $sec > 59) {
            return null;
        }
        return sprintf('%02d:%02d:%02d', $h, $min, $sec);
    }
    return null;
}

/**
 * @return array{period: string, inicio: string, fin: string}
 */
function resolvePeriodRange(string $period): array
{
    return match ($period) {
        '2025'    => ['period' => '2025',    'inicio' => '2025-01-01 00:00:00', 'fin' => '2026-01-01 00:00:00'],
        '2026'    => ['period' => '2026',    'inicio' => '2026-01-01 00:00:00', 'fin' => '2027-01-01 00:00:00'],
        '2026-11' => ['period' => '2026-11', 'inicio' => '2026-11-01 00:00:00', 'fin' => '2026-12-01 00:00:00'],
        default   => ['period' => 'all',     'inicio' => '2000-01-01 00:00:00', 'fin' => '2100-01-01 00:00:00'],
    };
}

function monthNameEs(int $month): string
{
    $meses = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
        5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
        9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
    ];
    return $meses[$month] ?? 'Mes';
}

function monthShortEs(int $month): string
{
    $meses = [
        1 => 'Ene', 2 => 'Feb', 3 => 'Mar', 4 => 'Abr',
        5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Ago',
        9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dic',
    ];
    return $meses[$month] ?? '';
}

function dayNameEs(string $englishDay): string
{
    $dias = [
        'Monday' => 'Lunes', 'Tuesday' => 'Martes', 'Wednesday' => 'Miércoles',
        'Thursday' => 'Jueves', 'Friday' => 'Viernes', 'Saturday' => 'Sábado', 'Sunday' => 'Domingo',
    ];
    return $dias[$englishDay] ?? $englishDay;
}

/**
 * Normaliza una fila de canción de UCG_AppMusical para el cliente JSON.
 *
 * @param array<string, mixed> $row
 * @return array<string, mixed>
 */
function normalizeSongRow(array $row): array
{
    $id = (int) ($row['id_cancion'] ?? 0);
    $duracionSeg = (int) ($row['duracion_seg'] ?? 0);

    $rawEmoji = isset($row['emoji']) ? trim((string) $row['emoji']) : '';
    $portada = isset($row['album_portada']) ? trim((string) $row['album_portada']) : (isset($row['portada']) ? trim((string) $row['portada']) : '');

    $item = [
        'id'           => $id,
        'id_cancion'   => $id,
        'titulo'       => (string) ($row['titulo'] ?? ''),
        'artista'      => (string) ($row['artista_nombre'] ?? ''),
        'id_artista'   => (int) ($row['id_artista'] ?? 0),
        'album'        => (string) ($row['album_nombre'] ?? ''),
        'id_album'     => (int) ($row['id_album'] ?? 0),
        'portada'      => $portada !== '' ? $portada : null,
        'duracion'     => $duracionSeg,
        'duracion_seg' => $duracionSeg,
        'duracion_time'=> (string) ($row['duracion'] ?? secondsToTime($duracionSeg)),
        'emoji'        => $rawEmoji !== '' ? $rawEmoji : null,
        'audio_url'    => $row['audio_url'] ?? null,
    ];

    if (array_key_exists('genero_nombre', $row)) {
        $item['genero'] = (string) $row['genero_nombre'];
    }
    if (array_key_exists('id_genero', $row)) {
        $item['id_genero'] = (int) $row['id_genero'];
    }
    if (array_key_exists('fecha_lanzamiento', $row)) {
        $item['lanzamiento'] = (string) $row['fecha_lanzamiento'];
    }
    if (array_key_exists('reproducciones_periodo', $row)) {
        $item['reproducciones'] = (int) $row['reproducciones_periodo'];
    } elseif (array_key_exists('reproducciones_2025', $row)) {
        $item['reproducciones'] = (int) $row['reproducciones_2025'];
    } elseif (array_key_exists('total_reproducciones', $row)) {
        $item['reproducciones'] = (int) $row['total_reproducciones'];
    } elseif (array_key_exists('reproducciones', $row)) {
        $item['reproducciones'] = (int) $row['reproducciones'];
    }

    return $item;
}

/**
 * Listado de géneros con conteo real de canciones.
 *
 * @return array<int, array<string, mixed>>
 */
function fetchGenerosWithCounts(PDO $pdo): array
{
    $rows = $pdo->query(
        'SELECT g.id_genero, g.nombre, g.descripcion, g.color_hex,
                COUNT(c.id_cancion) AS total_canciones
         FROM generos g
         LEFT JOIN canciones c ON g.id_genero = c.generos_id_genero
         GROUP BY g.id_genero, g.nombre, g.descripcion, g.color_hex
         ORDER BY g.id_genero ASC'
    )->fetchAll();

    return array_map(static function (array $r): array {
        return [
            'id'              => (int) $r['id_genero'],
            'id_genero'       => (int) $r['id_genero'],
            'nombre'          => (string) $r['nombre'],
            'descripcion'     => (string) $r['descripcion'],
            'color'           => (string) $r['color_hex'],
            'color_hex'       => (string) $r['color_hex'],
            'total_canciones' => (int) $r['total_canciones'],
        ];
    }, $rows);
}

/**
 * Listado de usuarios registrados con métricas de reproducción.
 *
 * @return array<int, array<string, mixed>>
 */
function fetchUsersWithStats(PDO $pdo): array
{
    $rows = $pdo->query(
        'SELECT
            u.id_usuario,
            u.nombre_usuario,
            COUNT(h.id_reproduccion)                                           AS total_reproducciones,
            ROUND(COALESCE(SUM(TIME_TO_SEC(h.duracion_escuchada)), 0) / 3600, 1) AS horas_acumuladas,
            MAX(h.fecha_reproduccion)                                          AS ultima_actividad
         FROM usuarios u
         LEFT JOIN historial_reproducciones h ON u.id_usuario = h.usuarios_id_usuario
         GROUP BY u.id_usuario, u.nombre_usuario
         ORDER BY u.id_usuario ASC'
    )->fetchAll();

    return array_map(static function (array $r): array {
        return [
            'id_usuario'           => (int) $r['id_usuario'],
            'nombre_usuario'       => (string) $r['nombre_usuario'],
            'total_reproducciones' => (int) $r['total_reproducciones'],
            'horas_acumuladas'     => (float) $r['horas_acumuladas'],
            'ultima_actividad'     => $r['ultima_actividad'] ? (string) $r['ultima_actividad'] : null,
        ];
    }, $rows);
}

/**
 * Datos completos para la vista Inicio adaptada al esquema UCG_AppMusical (7 tablas).
 *
 * @return array<string, mixed>
 */
function fetchHomeData(PDO $pdo, int $userId = 0): array
{
    $userFilter = $userId > 0 ? 'AND h.usuarios_id_usuario = :uid' : '';
    $userJoinAnd = $userId > 0 ? 'AND h.usuarios_id_usuario = :uid' : '';
    $uidParams = $userId > 0 ? [':uid' => $userId] : [];

    // 1. Top 11 canciones más escuchadas en 2026
    $stmtTop11 = $pdo->prepare(
        "SELECT
            c.id_cancion, c.titulo, c.duracion, TIME_TO_SEC(c.duracion) AS duracion_seg,
            c.emoji, c.audio_url,
            al.id_album, al.nombre AS album_nombre, al.fecha_lanzamiento, al.portada AS album_portada,
            a.id_artista, a.nombre AS artista_nombre,
            g.id_genero, g.nombre AS genero_nombre,
            COUNT(h.id_reproduccion) AS reproducciones_periodo
         FROM canciones c
         INNER JOIN albumes al ON c.id_album = al.id_album
         INNER JOIN artistas a ON al.id_artista = a.id_artista
         INNER JOIN generos g  ON c.generos_id_genero = g.id_genero
         INNER JOIN historial_reproducciones h ON c.id_cancion = h.id_cancion
         WHERE h.fecha_reproduccion >= '2026-01-01 00:00:00'
           AND h.fecha_reproduccion <  '2027-01-01 00:00:00'
           {$userFilter}
         GROUP BY c.id_cancion, c.titulo, c.duracion, c.emoji, c.audio_url,
                  al.id_album, al.nombre, al.fecha_lanzamiento, al.portada,
                  a.id_artista, a.nombre, g.id_genero, g.nombre
         ORDER BY reproducciones_periodo DESC
         LIMIT 11"
    );
    $stmtTop11->execute($uidParams);
    $top11 = array_map('normalizeSongRow', $stmtTop11->fetchAll());

    // 2. Géneros del catálogo para el carrusel de exploración
    $generos = fetchGenerosWithCounts($pdo);

    // 3. Álbumes destacados (ordenados por actividad del usuario seleccionado o global)
    $stmtAlbums = $pdo->prepare(
        "SELECT al.id_album, al.nombre, al.fecha_lanzamiento, al.portada,
                a.id_artista, a.nombre AS artista_nombre,
                COUNT(DISTINCT c.id_cancion) AS total_canciones,
                COUNT(h.id_reproduccion) AS total_reproducciones,
                MIN(c.emoji) AS emoji
         FROM albumes al
         INNER JOIN artistas a ON al.id_artista = a.id_artista
         LEFT JOIN canciones c ON al.id_album = c.id_album
         LEFT JOIN historial_reproducciones h ON c.id_cancion = h.id_cancion {$userJoinAnd}
         GROUP BY al.id_album, al.nombre, al.fecha_lanzamiento, al.portada, a.id_artista, a.nombre
         ORDER BY total_reproducciones DESC, total_canciones DESC, al.fecha_lanzamiento DESC
         LIMIT 12"
    );
    $stmtAlbums->execute($uidParams);
    $featuredAlbums = array_map(static function (array $r): array {
        return [
            'id_album'             => (int) $r['id_album'],
            'nombre'               => (string) $r['nombre'],
            'fecha_lanzamiento'    => (string) $r['fecha_lanzamiento'],
            'portada'              => $r['portada'] ? (string) $r['portada'] : null,
            'id_artista'           => (int) $r['id_artista'],
            'artista_nombre'       => (string) $r['artista_nombre'],
            'total_canciones'      => (int) $r['total_canciones'],
            'total_reproducciones' => (int) $r['total_reproducciones'],
            'emoji'                => $r['emoji'] ? (string) $r['emoji'] : null,
        ];
    }, $stmtAlbums->fetchAll());

    // 4. Éxitos del año pasado (2025)
    $stmt2025 = $pdo->prepare(
        "SELECT
            c.id_cancion, c.titulo, c.duracion, TIME_TO_SEC(c.duracion) AS duracion_seg,
            c.emoji, c.audio_url,
            al.id_album, al.nombre AS album_nombre, al.fecha_lanzamiento, al.portada AS album_portada,
            a.id_artista, a.nombre AS artista_nombre,
            g.id_genero, g.nombre AS genero_nombre,
            COUNT(h.id_reproduccion) AS reproducciones_2025
         FROM canciones c
         INNER JOIN albumes al ON c.id_album = al.id_album
         INNER JOIN artistas a ON al.id_artista = a.id_artista
         INNER JOIN generos g  ON c.generos_id_genero = g.id_genero
         INNER JOIN historial_reproducciones h ON c.id_cancion = h.id_cancion
         WHERE h.fecha_reproduccion >= '2025-01-01 00:00:00'
           AND h.fecha_reproduccion <  '2026-01-01 00:00:00'
           {$userFilter}
         GROUP BY c.id_cancion, c.titulo, c.duracion, c.emoji, c.audio_url,
                  al.id_album, al.nombre, al.fecha_lanzamiento, al.portada,
                  a.id_artista, a.nombre, g.id_genero, g.nombre
         ORDER BY reproducciones_2025 DESC
         LIMIT 8"
    );
    $stmt2025->execute($uidParams);
    $fav2025 = array_map('normalizeSongRow', $stmt2025->fetchAll());

    // 5. Clásicos inolvidables (<= 2010) y Homónimos (con conteo filtrado por usuario)
    $stmtClassics = $pdo->prepare(
        "WITH homonimos AS (
            SELECT LOWER(TRIM(titulo)) AS titulo_norm
            FROM canciones
            GROUP BY LOWER(TRIM(titulo))
            HAVING COUNT(*) > 1
         )
         SELECT
            c.id_cancion, c.titulo, c.duracion, TIME_TO_SEC(c.duracion) AS duracion_seg,
            c.emoji, c.audio_url,
            al.id_album, al.nombre AS album_nombre, al.fecha_lanzamiento, al.portada AS album_portada,
            a.id_artista, a.nombre AS artista_nombre,
            g.id_genero, g.nombre AS genero_nombre,
            COUNT(h.id_reproduccion) AS total_reproducciones
         FROM canciones c
         INNER JOIN albumes al ON c.id_album = al.id_album
         INNER JOIN artistas a ON al.id_artista = a.id_artista
         INNER JOIN generos g  ON c.generos_id_genero = g.id_genero
         LEFT JOIN homonimos ho ON LOWER(TRIM(c.titulo)) = ho.titulo_norm
         LEFT JOIN historial_reproducciones h ON c.id_cancion = h.id_cancion {$userJoinAnd}
         WHERE al.fecha_lanzamiento <= '2010-12-31' OR ho.titulo_norm IS NOT NULL
         GROUP BY c.id_cancion, c.titulo, c.duracion, c.emoji, c.audio_url,
                  al.id_album, al.nombre, al.fecha_lanzamiento, al.portada,
                  a.id_artista, a.nombre, g.id_genero, g.nombre
         ORDER BY total_reproducciones DESC
         LIMIT 9"
    );
    $stmtClassics->execute($uidParams);
    $classics = array_map('normalizeSongRow', $stmtClassics->fetchAll());

    return [
        'user_id'        => $userId,
        'top11'          => $top11,
        'generos'        => $generos,
        'featuredAlbums' => $featuredAlbums,
        'fav2025'        => $fav2025,
        'classics'       => $classics,
    ];
}
