<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = obtenerConexion();

    // POST: Crear canción con MP3 local / URL de YouTube y emoji opcional
    if ($method === 'POST') {
        $body = getJsonBody();
        $titulo = trim((string) ($body['titulo'] ?? ''));
        $duracion = normalizeTimeInput((string) ($body['duracion'] ?? '00:03:00'));
        $idAlbum = (int) ($body['id_album'] ?? 0);
        $idGenero = (int) ($body['generos_id_genero'] ?? 0);
        $emoji = trim((string) ($body['emoji'] ?? ''));
        $audioUrl = trim((string) ($body['audio_url'] ?? ''));

        if ($titulo === '' || $duracion === null || $idAlbum <= 0 || $idGenero <= 0) {
            sendError('Completa título, duración válida (HH:MM:SS o MM:SS), álbum y género.', 400);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO canciones (titulo, duracion, id_album, generos_id_genero, emoji, audio_url)
             VALUES (:titulo, :duracion, :id_album, :id_genero, :emoji, :audio_url)'
        );
        $stmt->execute([
            ':titulo'    => mb_substr($titulo, 0, 200),
            ':duracion'  => $duracion,
            ':id_album'  => $idAlbum,
            ':id_genero' => $idGenero,
            ':emoji'     => $emoji !== '' ? mb_substr($emoji, 0, 16) : null,
            ':audio_url' => $audioUrl !== '' ? mb_substr($audioUrl, 0, 255) : null,
        ]);

        sendJson([
            'ok'         => true,
            'id_cancion' => (int) $pdo->lastInsertId(),
            'mensaje'    => "Canción \"{$titulo}\" agregada correctamente.",
        ], 201);
    }

    if ($method !== 'GET') {
        sendError('Método no permitido.', 405);
    }

    $songId = (int) ($_GET['id'] ?? 0);
    $userId = max(0, (int) ($_GET['user_id'] ?? 0));
    if ($songId <= 0) {
        sendError('Debes proporcionar un id de canción válido.', 400);
    }

    $userJoinAnd = $userId > 0 ? 'AND h.usuarios_id_usuario = :uid' : '';
    $params = [':id_cancion' => $songId];
    if ($userId > 0) {
        $params[':uid'] = $userId;
    }

    $stmt = $pdo->prepare(
        "SELECT
            c.id_cancion, c.titulo, c.duracion, TIME_TO_SEC(c.duracion) AS duracion_seg,
            c.emoji, c.audio_url,
            al.id_album, al.nombre AS album_nombre, al.fecha_lanzamiento, al.portada AS album_portada,
            a.id_artista, a.nombre AS artista_nombre, COALESCE(a.pais_origen, 'Internacional') AS pais_origen,
            g.id_genero, g.nombre AS genero_nombre, g.color_hex,
            COUNT(h.id_reproduccion) AS total_reproducciones,
            COALESCE(SUM(CASE WHEN h.fecha_reproduccion >= '2025-01-01 00:00:00' AND h.fecha_reproduccion < '2026-01-01 00:00:00' THEN 1 ELSE 0 END), 0) AS repr_2025,
            COALESCE(SUM(CASE WHEN h.fecha_reproduccion >= '2026-01-01 00:00:00' AND h.fecha_reproduccion < '2026-11-01 00:00:00' THEN 1 ELSE 0 END), 0) AS repr_ene_oct_2026,
            COALESCE(SUM(CASE WHEN h.fecha_reproduccion >= '2026-11-01 00:00:00' AND h.fecha_reproduccion < '2026-12-01 00:00:00' THEN 1 ELSE 0 END), 0) AS repr_nov_2026,
            COALESCE(SUM(TIME_TO_SEC(h.duracion_escuchada)), 0) AS tiempo_total_seg
         FROM canciones c
         INNER JOIN albumes al ON c.id_album = al.id_album
         INNER JOIN artistas a ON al.id_artista = a.id_artista
         INNER JOIN generos g  ON c.generos_id_genero = g.id_genero
         LEFT JOIN historial_reproducciones h ON c.id_cancion = h.id_cancion {$userJoinAnd}
         WHERE c.id_cancion = :id_cancion
         GROUP BY c.id_cancion, c.titulo, c.duracion, c.emoji, c.audio_url,
                  al.id_album, al.nombre, al.fecha_lanzamiento, al.portada,
                  a.id_artista, a.nombre, a.pais_origen,
                  g.id_genero, g.nombre, g.color_hex"
    );
    $stmt->execute($params);
    $row = $stmt->fetch();
    if (!$row) {
        sendError('Canción no encontrada.', 404);
    }

    $song = normalizeSongRow($row);
    $song['pais_origen'] = (string) $row['pais_origen'];
    $song['repr_2025'] = (int) $row['repr_2025'];
    $song['repr_ene_oct_2026'] = (int) $row['repr_ene_oct_2026'];
    $song['repr_nov_2026'] = (int) $row['repr_nov_2026'];
    $song['tiempo_total_seg'] = (int) $row['tiempo_total_seg'];

    sendJson([
        'ok'   => true,
        'song' => $song,
    ]);
} catch (Throwable $e) {
    sendError('Error en canciones: ' . $e->getMessage(), 500);
}
