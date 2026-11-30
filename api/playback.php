<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = obtenerConexion();

    // Registrar inicio de reproducción en historial_reproducciones
    if ($method === 'POST') {
        $body = getJsonBody();
        $songId = (int) ($body['id_cancion'] ?? 0);
        $userId = (int) ($body['id_usuario'] ?? 1);

        if ($songId <= 0) {
            sendError('Debes proporcionar un id_cancion válido.', 400);
        }

        // Verificar canción
        $stmtSong = $pdo->prepare(
            'SELECT
                c.id_cancion, c.titulo, c.duracion, TIME_TO_SEC(c.duracion) AS duracion_seg,
                c.emoji, c.audio_url,
                al.id_album, al.nombre AS album_nombre, al.fecha_lanzamiento, al.portada AS album_portada,
                a.id_artista, a.nombre AS artista_nombre,
                g.id_genero, g.nombre AS genero_nombre
             FROM canciones c
             INNER JOIN albumes al ON c.id_album = al.id_album
             INNER JOIN artistas a ON al.id_artista = a.id_artista
             INNER JOIN generos g  ON c.generos_id_genero = g.id_genero
             WHERE c.id_cancion = :id_cancion'
        );
        $stmtSong->execute([':id_cancion' => $songId]);
        $row = $stmtSong->fetch();
        if (!$row) {
            sendError('Canción no encontrada.', 404);
        }

        // Garantizar que el usuario existe (fallback al primer usuario disponible si userId <= 0)
        $stmtUser = $pdo->prepare('SELECT id_usuario FROM usuarios WHERE id_usuario = :uid');
        $stmtUser->execute([':uid' => $userId]);
        if (!$stmtUser->fetchColumn()) {
            $firstUid = (int) ($pdo->query('SELECT id_usuario FROM usuarios ORDER BY id_usuario ASC LIMIT 1')->fetchColumn() ?: 0);
            if ($firstUid <= 0) {
                sendError('No existen usuarios registrados en la tabla usuarios.', 400);
            }
            $userId = $firstUid;
        }

        $duracionSeg = (int) $row['duracion_seg'];
        $tiempoSeg = isset($body['tiempo_escuchado_seg'])
            ? max(0, min($duracionSeg, (int) $body['tiempo_escuchado_seg']))
            : $duracionSeg;
        $duracionTime = secondsToTime($tiempoSeg);

        $stmtIns = $pdo->prepare(
            'INSERT INTO historial_reproducciones (id_cancion, fecha_reproduccion, duracion_escuchada, usuarios_id_usuario)
             VALUES (:id_cancion, NOW(), :duracion_escuchada, :id_usuario)'
        );
        $stmtIns->execute([
            ':id_cancion'         => $songId,
            ':duracion_escuchada' => $duracionTime,
            ':id_usuario'         => $userId,
        ]);

        sendJson([
            'ok'              => true,
            'id_reproduccion' => (int) $pdo->lastInsertId(),
            'id_usuario'      => $userId,
            'song'            => normalizeSongRow($row),
        ], 201);
    }

    // Actualizar tiempo real escuchado al cambiar o finalizar pista
    if ($method === 'PATCH' || $method === 'PUT') {
        $body = getJsonBody();
        $playbackId = (int) ($body['id_reproduccion'] ?? 0);
        $segundosReales = max(0, (int) ($body['segundos_reales'] ?? 0));

        if ($playbackId <= 0) {
            sendError('Debes proporcionar un id_reproduccion válido.', 400);
        }

        $stmt = $pdo->prepare(
            'UPDATE historial_reproducciones
             SET duracion_escuchada = :duracion_escuchada
             WHERE id_reproduccion = :id_reproduccion'
        );
        $stmt->execute([
            ':duracion_escuchada' => secondsToTime($segundosReales),
            ':id_reproduccion'    => $playbackId,
        ]);

        sendJson([
            'ok'      => true,
            'updated' => $stmt->rowCount() > 0,
        ]);
    }

    sendError('Método no permitido. Usa POST o PATCH.', 405);
} catch (Throwable $e) {
    sendError('Error al registrar reproducción: ' . $e->getMessage(), 500);
}
