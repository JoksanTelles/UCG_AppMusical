<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = obtenerConexion();

    // POST: Actualizar portada de un álbum (ruta subida en uploads/covers/ o URL externa)
    if ($method === 'POST') {
        $body = getJsonBody();
        $albumId = (int) ($body['id_album'] ?? 0);
        $portada = trim((string) ($body['portada'] ?? ''));

        if ($albumId <= 0) {
            sendError('Debes indicar un id_album válido.', 400);
        }

        $stmt = $pdo->prepare('UPDATE albumes SET portada = :portada WHERE id_album = :id_album');
        $stmt->execute([
            ':portada'  => $portada !== '' ? mb_substr($portada, 0, 255) : null,
            ':id_album' => $albumId,
        ]);

        sendJson([
            'ok'       => true,
            'id_album' => $albumId,
            'portada'  => $portada !== '' ? $portada : null,
            'mensaje'  => $portada !== '' ? 'Portada del álbum actualizada.' : 'Portada eliminada del álbum.',
        ]);
    }

    if ($method !== 'GET') {
        sendError('Método no permitido.', 405);
    }

    $userId = max(0, (int) ($_GET['user_id'] ?? 0));
    $userJoinAnd = $userId > 0 ? 'AND h.usuarios_id_usuario = :uid' : '';

    // Detalle de un álbum específico y sus canciones
    if (isset($_GET['album_id'])) {
        $albumId = (int) $_GET['album_id'];
        if ($albumId <= 0) {
            sendError('ID de álbum no válido.', 400);
        }

        $stmtAlb = $pdo->prepare(
            'SELECT al.id_album, al.nombre, al.fecha_lanzamiento, al.portada,
                    a.id_artista, a.nombre AS artista_nombre, COALESCE(a.pais_origen, "Internacional") AS pais_origen
             FROM albumes al
             INNER JOIN artistas a ON al.id_artista = a.id_artista
             WHERE al.id_album = :id_album'
        );
        $stmtAlb->execute([':id_album' => $albumId]);
        $album = $stmtAlb->fetch();
        if (!$album) {
            sendError('Álbum no encontrado.', 404);
        }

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
             WHERE c.id_album = :id_album
             GROUP BY c.id_cancion, c.titulo, c.duracion, c.emoji, c.audio_url,
                      al.id_album, al.nombre, al.fecha_lanzamiento, al.portada,
                      a.id_artista, a.nombre, g.id_genero, g.nombre
             ORDER BY c.id_cancion ASC"
        );
        $params = [':id_album' => $albumId];
        if ($userId > 0) {
            $params[':uid'] = $userId;
        }
        $stmtSongs->execute($params);

        sendJson([
            'ok'    => true,
            'album' => [
                'id_album'          => (int) $album['id_album'],
                'nombre'            => (string) $album['nombre'],
                'fecha_lanzamiento' => (string) $album['fecha_lanzamiento'],
                'portada'           => $album['portada'] ? (string) $album['portada'] : null,
                'id_artista'        => (int) $album['id_artista'],
                'artista_nombre'    => (string) $album['artista_nombre'],
                'pais_origen'       => (string) $album['pais_origen'],
            ],
            'songs' => array_map('normalizeSongRow', $stmtSongs->fetchAll()),
        ]);
    }

    // Detalle de un género específico y sus canciones
    if (isset($_GET['genre_id'])) {
        $genreId = (int) $_GET['genre_id'];
        if ($genreId <= 0) {
            sendError('ID de género no válido.', 400);
        }

        $stmtGen = $pdo->prepare('SELECT id_genero, nombre, descripcion, color_hex FROM generos WHERE id_genero = :id');
        $stmtGen->execute([':id' => $genreId]);
        $genre = $stmtGen->fetch();
        if (!$genre) {
            sendError('Género no encontrado.', 404);
        }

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
             WHERE c.generos_id_genero = :id_genero
             GROUP BY c.id_cancion, c.titulo, c.duracion, c.emoji, c.audio_url,
                      al.id_album, al.nombre, al.fecha_lanzamiento, al.portada,
                      a.id_artista, a.nombre, g.id_genero, g.nombre
             ORDER BY total_reproducciones DESC, c.titulo ASC"
        );
        $params = [':id_genero' => $genreId];
        if ($userId > 0) {
            $params[':uid'] = $userId;
        }
        $stmtSongs->execute($params);

        sendJson([
            'ok'    => true,
            'genre' => [
                'id_genero'   => (int) $genre['id_genero'],
                'nombre'      => (string) $genre['nombre'],
                'descripcion' => (string) $genre['descripcion'],
                'color_hex'   => (string) $genre['color_hex'],
            ],
            'songs' => array_map('normalizeSongRow', $stmtSongs->fetchAll()),
        ]);
    }

    // Resumen general de Catálogo
    $counts = [
        'total_albumes'   => (int) $pdo->query('SELECT COUNT(*) FROM albumes')->fetchColumn(),
        'total_artistas'  => (int) $pdo->query('SELECT COUNT(*) FROM artistas')->fetchColumn(),
        'total_generos'   => (int) $pdo->query('SELECT COUNT(*) FROM generos')->fetchColumn(),
        'total_canciones' => (int) $pdo->query('SELECT COUNT(*) FROM canciones')->fetchColumn(),
    ];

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
         ORDER BY total_reproducciones DESC, total_canciones DESC, al.fecha_lanzamiento DESC, al.nombre ASC"
    );
    $stmtAlbums->execute($userId > 0 ? [':uid' => $userId] : []);

    $albums = array_map(static fn(array $r): array => [
        'id_album'             => (int) $r['id_album'],
        'nombre'               => (string) $r['nombre'],
        'fecha_lanzamiento'    => (string) $r['fecha_lanzamiento'],
        'portada'              => $r['portada'] ? (string) $r['portada'] : null,
        'id_artista'           => (int) $r['id_artista'],
        'artista_nombre'       => (string) $r['artista_nombre'],
        'total_canciones'      => (int) $r['total_canciones'],
        'total_reproducciones' => (int) $r['total_reproducciones'],
        'emoji'                => $r['emoji'] ? (string) $r['emoji'] : null,
    ], $stmtAlbums->fetchAll());

    sendJson([
        'ok'      => true,
        'user_id' => $userId,
        'counts'  => $counts,
        'generos' => fetchGenerosWithCounts($pdo),
        'albums'  => $albums,
    ]);
} catch (Throwable $e) {
    sendError('Error al consultar catálogo: ' . $e->getMessage(), 500);
}
