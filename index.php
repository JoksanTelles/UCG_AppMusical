<?php
declare(strict_types=1);

/**
 * Front Controller de SoundSync (UCG_AppMusical).
 * Centraliza todas las rutas limpias hacia los módulos organizados en /modules.
 */
require_once __DIR__ . '/modules/layouts/bootstrap_ui.php';

$requestPath = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

// Elimina el prefijo base si la app corre en subcarpeta (ej. /UCG_AppMusical)
if ($APP_BASE !== '' && str_starts_with($requestPath, $APP_BASE)) {
    $requestPath = substr($requestPath, strlen($APP_BASE));
}

$route = '/' . trim($requestPath, '/');

// Compatibilidad con enlace heredado /admin.php
if ($route === '/admin.php') {
    $tableMap = [
        'generos'                  => '/admin/generos',
        'artistas'                 => '/admin/artistas',
        'albumes'                  => '/admin/albumes',
        'canciones'                => '/admin/canciones',
        'usuarios'                 => '/admin/usuarios',
        'historial_reproducciones' => '/admin/historial',
    ];
    $table = (string) ($_GET['table'] ?? '');
    $target = $tableMap[$table] ?? '/admin';
    header('Location: ' . $APP_BASE . $target, true, 302);
    exit;
}

$routes = [
    '/'                => __DIR__ . '/modules/user/inicio.php',
    '/catalogo'        => __DIR__ . '/modules/user/catalogo.php',
    '/estadisticas'    => __DIR__ . '/modules/user/estadisticas.php',
    '/usuarios'        => __DIR__ . '/modules/user/usuarios.php',
    '/admin'           => __DIR__ . '/modules/admin/dashboard.php',
    '/admin/generos'   => __DIR__ . '/modules/admin/generos.php',
    '/admin/artistas'  => __DIR__ . '/modules/admin/artistas.php',
    '/admin/albumes'   => __DIR__ . '/modules/admin/albumes.php',
    '/admin/canciones' => __DIR__ . '/modules/admin/canciones.php',
    '/admin/usuarios'  => __DIR__ . '/modules/admin/usuarios.php',
    '/admin/historial' => __DIR__ . '/modules/admin/historial.php',
];

if (isset($routes[$route])) {
    require $routes[$route];
    exit;
}

http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es" class="dark">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>404 — Página no encontrada | SoundSync</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#0A0A0F] text-white flex items-center justify-center p-6 font-sans">
  <div class="max-w-md w-full p-6 rounded-3xl bg-[#14121E] border border-purple-800/50 text-center space-y-4 shadow-2xl">
    <p class="text-5xl">🎵</p>
    <h1 class="text-2xl font-extrabold">404 — Ruta no encontrada</h1>
    <p class="text-xs text-slate-400">La ruta <code class="font-mono text-purple-300"><?= htmlspecialchars($route, ENT_QUOTES, 'UTF-8') ?></code> no existe en SoundSync.</p>
    <div class="flex justify-center gap-2 pt-2">
      <a href="<?= htmlspecialchars($APP_BASE . '/', ENT_QUOTES, 'UTF-8') ?>" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-500 text-xs font-bold">Ir a Inicio</a>
      <a href="<?= htmlspecialchars($APP_BASE . '/admin', ENT_QUOTES, 'UTF-8') ?>" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/15 text-xs font-bold">Ir a Admin</a>
    </div>
  </div>
</body>
</html>
