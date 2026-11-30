<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendError('Método no permitido. Usa GET.', 405);
}

try {
    $pdo = obtenerConexion();
    $userId = max(0, (int) ($_GET['user_id'] ?? 0));

    $generos = fetchGenerosWithCounts($pdo);
    $usuarios = fetchUsersWithStats($pdo);

    $stmtInit = $pdo->query(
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
         ORDER BY c.id_cancion ASC
         LIMIT 50'
    );
    $queue = array_map('normalizeSongRow', $stmtInit->fetchAll());
    $initialSong = $queue[0] ?? null;

    sendJson([
        'ok'           => true,
        'generos'      => $generos,
        'usuarios'     => $usuarios,
        'home'         => fetchHomeData($pdo, $userId),
        'initialSong'  => $initialSong,
        'initialQueue' => $queue,
    ]);
} catch (Throwable $e) {
    sendError('Error al inicializar SoundSync desde UCG_AppMusical: ' . $e->getMessage(), 500);
}
