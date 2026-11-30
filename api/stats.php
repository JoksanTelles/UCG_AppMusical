<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendError('Método no permitido. Usa GET.', 405);
}

try {
    $pdo = obtenerConexion();
    $periodParam = trim((string) ($_GET['period'] ?? 'all'));
    $userId = max(0, (int) ($_GET['user_id'] ?? 0));
    $range = resolvePeriodRange($periodParam);
    $inicio = $range['inicio'];
    $fin = $range['fin'];

    $userAnd = $userId > 0 ? ' AND h.usuarios_id_usuario = :uid ' : '';
    $baseParams = [':inicio' => $inicio, ':fin' => $fin];
    if ($userId > 0) {
        $baseParams[':uid'] = $userId;
    }

    // 1. Los 6 KPIs principales
    $stmtKpi = $pdo->prepare(
        "SELECT
            (SELECT COUNT(*) FROM canciones)                                        AS total_canciones,
            (SELECT COUNT(*) FROM artistas)                                         AS total_artistas,
            (SELECT COUNT(*) FROM generos)                                          AS total_generos,
            (SELECT COALESCE(ROUND(AVG(TIME_TO_SEC(duracion))), 0) FROM canciones)  AS duracion_promedio_seg,
            COUNT(h.id_reproduccion)                                                AS total_reproducciones,
            ROUND(COALESCE(SUM(TIME_TO_SEC(h.duracion_escuchada)), 0) / 3600, 1)    AS horas_acumuladas
         FROM historial_reproducciones h
         WHERE h.fecha_reproduccion >= :inicio
           AND h.fecha_reproduccion <  :fin
           {$userAnd}"
    );
    $stmtKpi->execute($baseParams);
    $kpiRow = $stmtKpi->fetch() ?: [];

    $kpis = [
        'total_canciones'       => (int) ($kpiRow['total_canciones'] ?? 0),
        'total_artistas'        => (int) ($kpiRow['total_artistas'] ?? 0),
        'total_generos'         => (int) ($kpiRow['total_generos'] ?? 0),
        'duracion_promedio_seg' => (int) ($kpiRow['duracion_promedio_seg'] ?? 0),
        'total_reproducciones'  => (int) ($kpiRow['total_reproducciones'] ?? 0),
        'horas_acumuladas'      => (float) ($kpiRow['horas_acumuladas'] ?? 0.0),
    ];

    // 2. Top 10 Canciones Más Escuchadas
    $stmtTopSongs = $pdo->prepare(
        "SELECT
            c.id_cancion, c.titulo, a.nombre AS artista_nombre, c.emoji,
            COUNT(h.id_reproduccion)                                           AS reproducciones,
            ROUND(COALESCE(SUM(TIME_TO_SEC(h.duracion_escuchada)), 0) / 60, 0) AS minutos_acumulados
         FROM historial_reproducciones h
         INNER JOIN canciones c ON h.id_cancion = c.id_cancion
         INNER JOIN albumes al  ON c.id_album = al.id_album
         INNER JOIN artistas a  ON al.id_artista = a.id_artista
         WHERE h.fecha_reproduccion >= :inicio
           AND h.fecha_reproduccion <  :fin
           {$userAnd}
         GROUP BY c.id_cancion, c.titulo, a.nombre, c.emoji
         ORDER BY reproducciones DESC, minutos_acumulados DESC
         LIMIT 10"
    );
    $stmtTopSongs->execute($baseParams);
    $topSongs = array_map(static fn(array $r): array => [
        'id'                 => (int) $r['id_cancion'],
        'id_cancion'         => (int) $r['id_cancion'],
        'titulo'             => (string) $r['titulo'],
        'artista'            => (string) $r['artista_nombre'],
        'emoji'              => (string) $r['emoji'],
        'reproducciones'     => (int) $r['reproducciones'],
        'minutos_acumulados' => (int) $r['minutos_acumulados'],
    ], $stmtTopSongs->fetchAll());

    // 3. Top 10 Artistas Más Escuchados
    $stmtTopArtists = $pdo->prepare(
        "SELECT
            a.id_artista, a.nombre AS artista, COALESCE(a.pais_origen, 'Otros') AS pais_origen,
            COUNT(h.id_reproduccion)                                             AS reproducciones,
            ROUND(COALESCE(SUM(TIME_TO_SEC(h.duracion_escuchada)), 0) / 3600, 1) AS horas_acumuladas,
            COALESCE(SUM(TIME_TO_SEC(h.duracion_escuchada)), 0)                  AS segundos_acumulados
         FROM historial_reproducciones h
         INNER JOIN canciones c ON h.id_cancion = c.id_cancion
         INNER JOIN albumes al  ON c.id_album = al.id_album
         INNER JOIN artistas a  ON al.id_artista = a.id_artista
         WHERE h.fecha_reproduccion >= :inicio
           AND h.fecha_reproduccion <  :fin
           {$userAnd}
         GROUP BY a.id_artista, a.nombre, a.pais_origen
         ORDER BY reproducciones DESC, horas_acumuladas DESC
         LIMIT 10"
    );
    $stmtTopArtists->execute($baseParams);
    $topArtists = array_map(static fn(array $r): array => [
        'id_artista'          => (int) $r['id_artista'],
        'artista'             => (string) $r['artista'],
        'pais'                => (string) $r['pais_origen'],
        'reproducciones'      => (int) $r['reproducciones'],
        'horas_acumuladas'    => (float) $r['horas_acumuladas'],
        'segundos_acumulados' => (int) $r['segundos_acumulados'],
    ], $stmtTopArtists->fetchAll());

    // 4. Reproducciones por Género Musical (con color_hex de generos)
    $stmtGenres = $pdo->prepare(
        "SELECT
            g.id_genero, g.nombre AS genero, g.color_hex,
            COUNT(DISTINCT c.id_cancion)                                       AS total_canciones_catalogo,
            COUNT(h.id_reproduccion)                                           AS reproducciones,
            ROUND(COALESCE(SUM(TIME_TO_SEC(h.duracion_escuchada)), 0) / 60, 1) AS minutos_acumulados
         FROM generos g
         LEFT JOIN canciones c ON g.id_genero = c.generos_id_genero
         LEFT JOIN historial_reproducciones h
           ON c.id_cancion = h.id_cancion
          AND h.fecha_reproduccion >= :inicio
          AND h.fecha_reproduccion <  :fin
          {$userAnd}
         GROUP BY g.id_genero, g.nombre, g.color_hex
         ORDER BY reproducciones DESC"
    );
    $stmtGenres->execute($baseParams);
    $genres = array_map(static fn(array $r): array => [
        'id_genero'                => (int) $r['id_genero'],
        'genero'                   => (string) $r['genero'],
        'color_hex'                => (string) $r['color_hex'],
        'total_canciones_catalogo' => (int) $r['total_canciones_catalogo'],
        'reproducciones'           => (int) $r['reproducciones'],
        'minutos_acumulados'       => (float) $r['minutos_acumulados'],
    ], $stmtGenres->fetchAll());

    // 5. Pico Real de Actividad (Mes y Día de la semana)
    $stmtPeak = $pdo->prepare(
        "SELECT
            YEAR(h.fecha_reproduccion)                                         AS anio,
            MONTH(h.fecha_reproduccion)                                        AS mes_num,
            DAYNAME(h.fecha_reproduccion)                                      AS dia_semana,
            COUNT(*)                                                           AS reproducciones,
            ROUND(COALESCE(SUM(TIME_TO_SEC(h.duracion_escuchada)), 0) / 60, 1) AS minutos_escuchados
         FROM historial_reproducciones h
         WHERE h.fecha_reproduccion >= :inicio
           AND h.fecha_reproduccion <  :fin
           {$userAnd}
         GROUP BY anio, mes_num, dia_semana
         ORDER BY reproducciones DESC
         LIMIT 1"
    );
    $stmtPeak->execute($baseParams);
    $peakRow = $stmtPeak->fetch();
    $peak = null;
    if ($peakRow) {
        $mesEs = monthNameEs((int) $peakRow['mes_num']);
        $diaEs = dayNameEs((string) $peakRow['dia_semana']);
        $peak = [
            'label'              => sprintf('%s %d • %s', $mesEs, (int) $peakRow['anio'], $diaEs),
            'reproducciones'     => (int) $peakRow['reproducciones'],
            'minutos_escuchados' => (float) $peakRow['minutos_escuchados'],
        ];
    }

    // 6. Dona Top 5 por País de Origen
    $stmtCountryChart = $pdo->prepare(
        "WITH pais_totales AS (
            SELECT COALESCE(a.pais_origen, 'Otros') AS pais, COUNT(h.id_reproduccion) AS reproducciones
            FROM historial_reproducciones h
            INNER JOIN canciones c ON h.id_cancion = c.id_cancion
            INNER JOIN albumes al  ON c.id_album = al.id_album
            INNER JOIN artistas a  ON al.id_artista = a.id_artista
            WHERE h.fecha_reproduccion >= :inicio
              AND h.fecha_reproduccion <  :fin
              {$userAnd}
            GROUP BY pais
         )
         SELECT pais, reproducciones,
                ROUND(100.0 * reproducciones / NULLIF(SUM(reproducciones) OVER (), 0), 1) AS porcentaje
         FROM pais_totales
         ORDER BY reproducciones DESC
         LIMIT 5"
    );
    $stmtCountryChart->execute($baseParams);
    $countryChart = array_map(static fn(array $r): array => [
        'pais'           => (string) $r['pais'],
        'reproducciones' => (int) $r['reproducciones'],
        'porcentaje'     => (float) $r['porcentaje'],
    ], $stmtCountryChart->fetchAll());

    // 7. Evolución Mensual
    $stmtTimeline = $pdo->prepare(
        "SELECT
            DATE_FORMAT(h.fecha_reproduccion, '%Y-%m') AS periodo_ym,
            YEAR(h.fecha_reproduccion)                 AS anio,
            MONTH(h.fecha_reproduccion)                AS mes,
            COUNT(*)                                   AS reproducciones
         FROM historial_reproducciones h
         WHERE h.fecha_reproduccion >= :inicio
           AND h.fecha_reproduccion <  :fin
           {$userAnd}
         GROUP BY periodo_ym, anio, mes
         ORDER BY periodo_ym ASC"
    );
    $stmtTimeline->execute($baseParams);
    $timelineRaw = $stmtTimeline->fetchAll();

    if ($range['period'] === '2026-11' && count($timelineRaw) <= 1) {
        $ctxParams = $userId > 0 ? [':uid' => $userId] : [];
        $stmtCtx = $pdo->prepare(
            "SELECT
                DATE_FORMAT(h.fecha_reproduccion, '%Y-%m') AS periodo_ym,
                YEAR(h.fecha_reproduccion)                 AS anio,
                MONTH(h.fecha_reproduccion)                AS mes,
                COUNT(*)                                   AS reproducciones
             FROM historial_reproducciones h
             WHERE h.fecha_reproduccion >= '2026-06-01 00:00:00'
               AND h.fecha_reproduccion <  '2026-12-01 00:00:00'
               {$userAnd}
             GROUP BY periodo_ym, anio, mes
             ORDER BY periodo_ym ASC"
        );
        $stmtCtx->execute($ctxParams);
        $timelineRaw = $stmtCtx->fetchAll();
    }
    if (count($timelineRaw) > 12) {
        $timelineRaw = array_slice($timelineRaw, -12);
    }

    $timeline = array_map(static fn(array $r): array => [
        'periodo_ym'     => (string) $r['periodo_ym'],
        'label'          => sprintf('%s %02d', monthShortEs((int) $r['mes']), ((int) $r['anio']) % 100),
        'reproducciones' => (int) $r['reproducciones'],
    ], $timelineRaw);

    // 8. Canciones Menos Reproducidas (LEFT JOIN incluye 0)
    $stmtLeast = $pdo->prepare(
        "SELECT
            c.id_cancion, c.titulo, a.nombre AS artista_nombre, g.nombre AS genero_nombre,
            COUNT(h.id_reproduccion) AS reproducciones
         FROM canciones c
         INNER JOIN albumes al ON c.id_album = al.id_album
         INNER JOIN artistas a ON al.id_artista = a.id_artista
         INNER JOIN generos g  ON c.generos_id_genero = g.id_genero
         LEFT JOIN historial_reproducciones h
           ON c.id_cancion = h.id_cancion
          AND h.fecha_reproduccion >= :inicio
          AND h.fecha_reproduccion <  :fin
          {$userAnd}
         GROUP BY c.id_cancion, c.titulo, a.nombre, g.nombre
         ORDER BY reproducciones ASC, c.titulo ASC
         LIMIT 7"
    );
    $stmtLeast->execute($baseParams);
    $leastSongs = array_map(static fn(array $r): array => [
        'id'             => (int) $r['id_cancion'],
        'titulo'         => (string) $r['titulo'],
        'artista'        => (string) $r['artista_nombre'],
        'genero'         => (string) $r['genero_nombre'],
        'reproducciones' => (int) $r['reproducciones'],
    ], $stmtLeast->fetchAll());

    // 9. Artistas y Reproducciones por País
    $stmtCountriesTable = $pdo->prepare(
        "SELECT
            COALESCE(a.pais_origen, 'Otros') AS pais,
            COUNT(DISTINCT a.id_artista)     AS total_artistas,
            COUNT(h.id_reproduccion)         AS total_reproducciones
         FROM artistas a
         LEFT JOIN albumes al ON a.id_artista = al.id_artista
         LEFT JOIN canciones c ON al.id_album = c.id_album
         LEFT JOIN historial_reproducciones h
           ON c.id_cancion = h.id_cancion
          AND h.fecha_reproduccion >= :inicio
          AND h.fecha_reproduccion <  :fin
          {$userAnd}
         GROUP BY pais
         ORDER BY total_artistas DESC, total_reproducciones DESC
         LIMIT 8"
    );
    $stmtCountriesTable->execute($baseParams);
    $countriesTable = array_map(static fn(array $r): array => [
        'pais'                 => (string) $r['pais'],
        'total_artistas'       => (int) $r['total_artistas'],
        'total_reproducciones' => (int) $r['total_reproducciones'],
    ], $stmtCountriesTable->fetchAll());

    sendJson([
        'ok'             => true,
        'period'         => $range['period'],
        'user_id'        => $userId,
        'kpis'           => $kpis,
        'topSongs'       => $topSongs,
        'topArtists'     => $topArtists,
        'genres'         => $genres,
        'peak'           => $peak,
        'countryChart'   => $countryChart,
        'timeline'       => $timeline,
        'leastSongs'     => $leastSongs,
        'countriesTable' => $countriesTable,
    ]);
} catch (Throwable $e) {
    sendError('Error al calcular estadísticas BDDR: ' . $e->getMessage(), 500);
}
