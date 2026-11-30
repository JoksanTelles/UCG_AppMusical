<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $pdo = obtenerConexion();

    if ($method === 'GET') {
        sendJson([
            'ok'       => true,
            'usuarios' => fetchUsersWithStats($pdo),
        ]);
    }

    if ($method === 'POST') {
        $body = getJsonBody();
        $nombre = trim((string) ($body['nombre_usuario'] ?? ''));
        if ($nombre === '') {
            sendError('El nombre de usuario es obligatorio.', 400);
        }

        try {
            $stmt = $pdo->prepare('INSERT INTO usuarios (nombre_usuario) VALUES (:nombre)');
            $stmt->execute([':nombre' => mb_substr($nombre, 0, 45)]);
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                sendError("Ya existe el usuario \"{$nombre}\".", 409);
            }
            throw $e;
        }

        sendJson([
            'ok'         => true,
            'id_usuario' => (int) $pdo->lastInsertId(),
            'usuarios'   => fetchUsersWithStats($pdo),
            'mensaje'    => "Usuario \"{$nombre}\" creado correctamente.",
        ], 201);
    }

    sendError('Método no permitido.', 405);
} catch (Throwable $e) {
    sendError('Error en usuarios: ' . $e->getMessage(), 500);
}
