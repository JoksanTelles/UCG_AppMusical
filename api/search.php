<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendError('Método no permitido. Usa GET.', 405);
}

try {
    $pdo = obtenerConexion();
    $q = trim((string) ($_GET['q'] ?? ''));
    $userId = max(0, (int) ($_GET['user_id'] ?? 0));
    $userJoinAnd = $userId > 0 ? 'AND h.usuarios_id_usuario = :uid' : '';

    if ($q === '') {
        sendJson([
            'ok'      => true,
            'query'   => '',
            'songs'   => [],
            'artists' => [],
            'albums'  => [],
            'genres'  => [],
        ]);
    }

    // Canciones por título, artista, álbum o género
    $stmtSongs = $pdo->prepare(
        "SELECT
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
         LEFT JOIN historial_reproducciones h ON c.id_cancion = h.id_cancion {$userJoinAnd}
         WHERE c.titulo  LIKE CONCAT('%', :q1, '%')
            OR a.nombre  LIKE CONCAT('%', :q2, '%')
            OR al.nombre LIKE CONCAT('%', :q3, '%')
            OR g.nombre  LIKE CONCAT('%', :q4, '%')
         GROUP BY c.id_cancion, c.titulo, c.duracion, c.emoji, c.audio_url,
                  al.id_album, al.nombre, al.fecha_lanzamiento, al.portada,
                  a.id_artista, a.nombre, g.id_genero, g.nombre
         ORDER BY total_reproducciones DESC, c.titulo ASC
         LIMIT 30"
    );
    $songParams = [':q1' => $q, ':q2' => $q, ':q3' => $q, ':q4' => $q];
    if ($userId > 0) {
        $songParams[':uid'] = $userId;
    }
    $stmtSongs->execute($songParams);
    $songs = array_map('normalizeSongRow', $stmtSongs->fetchAll());

    // Artistas
    $stmtArtists = $pdo->prepare(
        "SELECT id_artista, nombre, COALESCE(pais_origen, 'Internacional') AS pais_origen
         FROM artistas
         WHERE nombre LIKE CONCAT('%', :q, '%')
         ORDER BY nombre ASC
         LIMIT 15"
    );
    $stmtArtists->execute([':q' => $q]);
    $artists = array_map(static fn(array $a): array => [
        'id_artista'  => (int) $a['id_artista'],
        'nombre'      => (string) $a['nombre'],
        'pais_origen' => (string) $a['pais_origen'],
    ], $stmtArtists->fetchAll());

    // Álbumes
    $stmtAlbums = $pdo->prepare(
        "SELECT al.id_album, al.nombre, al.fecha_lanzamiento, a.nombre AS artista_nombre,
                COUNT(c.id_cancion) AS total_canciones
         FROM albumes al
         INNER JOIN artistas a ON al.id_artista = a.id_artista
         LEFT JOIN canciones c ON al.id_album = c.id_album
         WHERE al.nombre LIKE CONCAT('%', :q, '%')
         GROUP BY al.id_album, al.nombre, al.fecha_lanzamiento, a.nombre
         ORDER BY al.fecha_lanzamiento DESC
         LIMIT 15"
    );
    $stmtAlbums->execute([':q' => $q]);
    $albums = array_map(static fn(array $al): array => [
        'id_album'          => (int) $al['id_album'],
        'nombre'            => (string) $al['nombre'],
        'fecha_lanzamiento' => (string) $al['fecha_lanzamiento'],
        'artista_nombre'    => (string) $al['artista_nombre'],
        'total_canciones'   => (int) $al['total_canciones'],
    ], $stmtAlbums->fetchAll());

    // Géneros
    $stmtGenres = $pdo->prepare(
        "SELECT id_genero, nombre, color_hex
         FROM generos
         WHERE nombre LIKE CONCAT('%', :q, '%')
         ORDER BY nombre ASC
         LIMIT 10"
    );
    $stmtGenres->execute([':q' => $q]);
    $genres = array_map(static fn(array $g): array => [
        'id_genero' => (int) $g['id_genero'],
        'nombre'    => (string) $g['nombre'],
        'color_hex' => (string) $g['color_hex'],
    ], $stmtGenres->fetchAll());

    sendJson([
        'ok'      => true,
        'query'   => $q,
        'songs'   => $songs,
        'artists' => $artists,
        'albums'  => $albums,
        'genres'  => $genres,
    ]);
} catch (Throwable $e) {
    sendError('Error en el buscador global: ' . $e->getMessage(), 500);
}
