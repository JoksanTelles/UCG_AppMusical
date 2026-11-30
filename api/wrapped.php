<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendError('Método no permitido. Usa GET.', 405);
}

try {
    $pdo = obtenerConexion();
    $yearParam = trim((string) ($_GET['year'] ?? '2026'));
    $year = $yearParam === '2025' ? 2025 : 2026;
    $userId = max(0, (int) ($_GET['user_id'] ?? 0));

    $inicio = sprintf('%04d-01-01 00:00:00', $year);
    $fin = sprintf('%04d-01-01 00:00:00', $year + 1);
    $userAnd = $userId > 0 ? ' AND h.usuarios_id_usuario = :uid ' : '';
    $params = [':inicio' => $inicio, ':fin' => $fin];
    if ($userId > 0) {
        $params[':uid'] = $userId;
    }

    // Slide 1: Top 5 Canciones del año
    $stmtSongs = $pdo->prepare(
        "SELECT c.id_cancion, c.titulo, a.nombre AS artista_nombre, c.emoji, al.portada AS album_portada,
                COUNT(h.id_reproduccion) AS reproducciones
         FROM historial_reproducciones h
         INNER JOIN canciones c ON h.id_cancion = c.id_cancion
         INNER JOIN albumes al  ON c.id_album = al.id_album
         INNER JOIN artistas a  ON al.id_artista = a.id_artista
         WHERE h.fecha_reproduccion >= :inicio
           AND h.fecha_reproduccion <  :fin
           {$userAnd}
         GROUP BY c.id_cancion, c.titulo, a.nombre, c.emoji, al.portada
         ORDER BY reproducciones DESC
         LIMIT 5"
    );
    $stmtSongs->execute($params);
    $topSongs = array_map(static fn(array $r): array => [
        'id_cancion'     => (int) $r['id_cancion'],
        'titulo'         => (string) $r['titulo'],
        'artista'        => (string) $r['artista_nombre'],
        'emoji'          => $r['emoji'] ? (string) $r['emoji'] : null,
        'portada'        => $r['album_portada'] ? (string) $r['album_portada'] : null,
        'reproducciones' => (int) $r['reproducciones'],
    ], $stmtSongs->fetchAll());

    // Slide 2: Top 10 Artistas del año
    $stmtArtists = $pdo->prepare(
        "SELECT a.id_artista, a.nombre AS artista, COUNT(h.id_reproduccion) AS reproducciones
         FROM historial_reproducciones h
         INNER JOIN canciones c ON h.id_cancion = c.id_cancion
         INNER JOIN albumes al  ON c.id_album = al.id_album
         INNER JOIN artistas a  ON al.id_artista = a.id_artista
         WHERE h.fecha_reproduccion >= :inicio
           AND h.fecha_reproduccion <  :fin
           {$userAnd}
         GROUP BY a.id_artista, a.nombre
         ORDER BY reproducciones DESC
         LIMIT 10"
    );
    $stmtArtists->execute($params);
    $topArtists = array_map(static fn(array $r): array => [
        'id_artista'     => (int) $r['id_artista'],
        'artista'        => (string) $r['artista'],
        'reproducciones' => (int) $r['reproducciones'],
    ], $stmtArtists->fetchAll());

    // Slide 3a: Totales del año
    $stmtTotals = $pdo->prepare(
        "SELECT
            COUNT(*)                                                           AS total_reproducciones,
            ROUND(COALESCE(SUM(TIME_TO_SEC(h.duracion_escuchada)), 0) / 60, 0) AS total_minutos
         FROM historial_reproducciones h
         WHERE h.fecha_reproduccion >= :inicio
           AND h.fecha_reproduccion <  :fin
           {$userAnd}"
    );
    $stmtTotals->execute($params);
    $totals = $stmtTotals->fetch() ?: [];

    // Slide 3b: Top 2 Géneros del año
    $stmtGenres = $pdo->prepare(
        "SELECT g.nombre AS genero, COUNT(h.id_reproduccion) AS reproducciones
         FROM historial_reproducciones h
         INNER JOIN canciones c ON h.id_cancion = c.id_cancion
         INNER JOIN generos g   ON c.generos_id_genero = g.id_genero
         WHERE h.fecha_reproduccion >= :inicio
           AND h.fecha_reproduccion <  :fin
           {$userAnd}
         GROUP BY g.id_genero, g.nombre
         ORDER BY reproducciones DESC
         LIMIT 2"
    );
    $stmtGenres->execute($params);
    $topGenres = array_map(static fn(array $r): array => [
        'genero'         => (string) $r['genero'],
        'reproducciones' => (int) $r['reproducciones'],
    ], $stmtGenres->fetchAll());

    sendJson([
        'ok'                   => true,
        'year'                 => $year,
        'user_id'              => $userId,
        'topSongs'             => $topSongs,
        'topArtists'           => $topArtists,
        'total_reproducciones' => (int) ($totals['total_reproducciones'] ?? 0),
        'total_minutos'        => (int) ($totals['total_minutos'] ?? 0),
        'topGenres'            => $topGenres,
    ]);
} catch (Throwable $e) {
    sendError('Error al generar SoundSync Wrapped: ' . $e->getMessage(), 500);
}
