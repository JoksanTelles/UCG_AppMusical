<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$method = $_SERVER['REQUEST_METHOD'];

/**
 * Ficha relacional detallada de un artista (incluyendo géneros N:M, álbumes, canciones y filtro por usuario).
 *
 * @return array<string, mixed>|null
 */
function fetchArtistDetail(PDO $pdo, int $artistId, int $userId = 0): ?array
{
    $userJoinAnd = $userId > 0 ? 'AND h.usuarios_id_usuario = :uid' : '';
    $params = [':id_artista' => $artistId];
    if ($userId > 0) {
        $params[':uid'] = $userId;
    }

    $stmtInfo = $pdo->prepare(
        "SELECT
            a.id_artista,
            a.nombre,
            COALESCE(a.pais_origen, 'Internacional') AS pais_origen,
            a.fecha_nacimiento,
            COUNT(DISTINCT al.id_album)                                     AS total_albumes,
            COUNT(DISTINCT c.id_cancion)                                    AS total_canciones,
            COUNT(h.id_reproduccion)                                        AS total_reproducciones,
            COALESCE(SUM(TIME_TO_SEC(h.duracion_escuchada)), 0)             AS tiempo_total_seg
         FROM artistas a
         LEFT JOIN albumes al ON a.id_artista = al.id_artista
         LEFT JOIN canciones c ON al.id_album = c.id_album
         LEFT JOIN historial_reproducciones h ON c.id_cancion = h.id_cancion {$userJoinAnd}
         WHERE a.id_artista = :id_artista
         GROUP BY a.id_artista, a.nombre, a.pais_origen, a.fecha_nacimiento"
    );
    $stmtInfo->execute($params);
    $info = $stmtInfo->fetch();
    if (!$info) {
        return null;
    }

    $stmtGenres = $pdo->prepare(
        'SELECT g.id_genero, g.nombre, g.color_hex
         FROM artistas_has_generos ahg
         INNER JOIN generos g ON ahg.generos_id_genero = g.id_genero
         WHERE ahg.artistas_id_artista = :id_artista
         ORDER BY g.nombre ASC'
    );
    $stmtGenres->execute([':id_artista' => $artistId]);
    $genres = array_map(static fn(array $g): array => [
        'id_genero' => (int) $g['id_genero'],
        'nombre'    => (string) $g['nombre'],
        'color_hex' => (string) $g['color_hex'],
    ], $stmtGenres->fetchAll());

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
         WHERE a.id_artista = :id_artista
         GROUP BY c.id_cancion, c.titulo, c.duracion, c.emoji, c.audio_url,
                  al.id_album, al.nombre, al.fecha_lanzamiento, al.portada,
                  a.id_artista, a.nombre, g.id_genero, g.nombre
         ORDER BY total_reproducciones DESC, c.titulo ASC"
    );
    $stmtSongs->execute($params);

    return [
        'artist' => [
            'id_artista'           => (int) $info['id_artista'],
            'nombre'               => (string) $info['nombre'],
            'pais_origen'          => (string) $info['pais_origen'],
            'fecha_nacimiento'     => (string) $info['fecha_nacimiento'],
            'generos'              => $genres,
            'total_albumes'        => (int) $info['total_albumes'],
            'total_canciones'      => (int) $info['total_canciones'],
            'total_reproducciones' => (int) $info['total_reproducciones'],
            'tiempo_total_seg'     => (int) $info['tiempo_total_seg'],
        ],
        'songs' => array_map('normalizeSongRow', $stmtSongs->fetchAll()),
    ];
}

try {
    $pdo = obtenerConexion();

    if ($method === 'GET') {
        $userId = max(0, (int) ($_GET['user_id'] ?? 0));

        if (isset($_GET['id'])) {
            $artistId = (int) $_GET['id'];
            if ($artistId <= 0) {
                sendError('ID de artista no válido.', 400);
            }
            $detail = fetchArtistDetail($pdo, $artistId, $userId);
            if (!$detail) {
                sendError('Artista no encontrado.', 404);
            }
            sendJson(['ok' => true] + $detail);
        }

        if (isset($_GET['nombre'])) {
            $nombre = trim((string) $_GET['nombre']);
            $stmtFind = $pdo->prepare('SELECT id_artista FROM artistas WHERE nombre = :nombre LIMIT 1');
            $stmtFind->execute([':nombre' => $nombre]);
            $artistId = (int) ($stmtFind->fetchColumn() ?: 0);
            if ($artistId <= 0) {
                sendError("Artista \"{$nombre}\" no encontrado.", 404);
            }
            $detail = fetchArtistDetail($pdo, $artistId, $userId);
            sendJson(['ok' => true] + ($detail ?? []));
        }

        $userJoinAnd = $userId > 0 ? 'AND h.usuarios_id_usuario = :uid' : '';
        $stmt = $pdo->prepare(
            "SELECT
                a.id_artista,
                a.nombre,
                COALESCE(a.pais_origen, 'Internacional') AS pais_origen,
                a.fecha_nacimiento,
                COALESCE(GROUP_CONCAT(DISTINCT g.nombre ORDER BY g.nombre SEPARATOR ', '), 'Sin género') AS generos_texto,
                COUNT(DISTINCT c.id_cancion) AS total_canciones,
                COUNT(h.id_reproduccion) AS total_reproducciones
             FROM artistas a
             LEFT JOIN artistas_has_generos ahg ON a.id_artista = ahg.artistas_id_artista
             LEFT JOIN generos g                ON ahg.generos_id_genero = g.id_genero
             LEFT JOIN albumes al               ON a.id_artista = al.id_artista
             LEFT JOIN canciones c              ON al.id_album = c.id_album
             LEFT JOIN historial_reproducciones h ON c.id_cancion = h.id_cancion {$userJoinAnd}
             GROUP BY a.id_artista, a.nombre, a.pais_origen, a.fecha_nacimiento
             ORDER BY total_reproducciones DESC, total_canciones DESC, a.nombre ASC"
        );
        $stmt->execute($userId > 0 ? [':uid' => $userId] : []);

        $artists = array_map(static fn(array $a): array => [
            'id_artista'           => (int) $a['id_artista'],
            'nombre'               => (string) $a['nombre'],
            'pais_origen'          => (string) $a['pais_origen'],
            'fecha_nacimiento'     => (string) $a['fecha_nacimiento'],
            'generos_texto'        => (string) $a['generos_texto'],
            'total_canciones'      => (int) $a['total_canciones'],
            'total_reproducciones' => (int) $a['total_reproducciones'],
        ], $stmt->fetchAll());

        sendJson([
            'ok'      => true,
            'artists' => $artists,
        ]);
    }

    if ($method === 'POST') {
        $body = getJsonBody();
        $nombre = trim((string) ($body['nombre'] ?? ''));
        $pais = trim((string) ($body['pais_origen'] ?? ($body['pais'] ?? '')));
        $fecha = trim((string) ($body['fecha_nacimiento'] ?? ''));
        $generosIds = $body['generos_ids'] ?? (isset($body['id_genero']) ? [(int) $body['id_genero']] : []);

        if ($nombre === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            sendError('Debes proporcionar nombre y fecha de nacimiento válidos (YYYY-MM-DD).', 400);
        }

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO artistas (nombre, pais_origen, fecha_nacimiento)
                 VALUES (:nombre, :pais_origen, :fecha_nacimiento)'
            );
            $stmt->execute([
                ':nombre'           => mb_substr($nombre, 0, 150),
                ':pais_origen'      => $pais !== '' ? mb_substr($pais, 0, 100) : null,
                ':fecha_nacimiento' => $fecha,
            ]);
            $newId = (int) $pdo->lastInsertId();

            if (is_array($generosIds)) {
                $stmtLink = $pdo->prepare(
                    'INSERT IGNORE INTO artistas_has_generos (artistas_id_artista, generos_id_genero)
                     VALUES (:id_artista, :id_genero)'
                );
                foreach ($generosIds as $gid) {
                    $gidInt = (int) $gid;
                    if ($gidInt > 0) {
                        $stmtLink->execute([':id_artista' => $newId, ':id_genero' => $gidInt]);
                    }
                }
            }

            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((string) $e->getCode() === '23000') {
                sendError("Ya existe un artista registrado llamado \"{$nombre}\".", 409);
            }
            throw $e;
        }

        $detail = fetchArtistDetail($pdo, $newId);
        sendJson([
            'ok'         => true,
            'id_artista' => $newId,
            'artist'     => $detail['artist'] ?? null,
            'mensaje'    => "Artista \"{$nombre}\" agregado correctamente a UCG_AppMusical.",
        ], 201);
    }

    sendError('Método no permitido.', 405);
} catch (Throwable $e) {
    sendError('Error en artistas: ' . $e->getMessage(), 500);
}
