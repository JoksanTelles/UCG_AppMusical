<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendError('Método no permitido. Usa GET.', 405);
}

try {
    $pdo = obtenerConexion();
    $userId = max(0, (int) ($_GET['user_id'] ?? 0));
    sendJson([
        'ok'   => true,
        'home' => fetchHomeData($pdo, $userId),
    ]);
} catch (Throwable $e) {
    sendError('Error al cargar la vista Inicio: ' . $e->getMessage(), 500);
}
