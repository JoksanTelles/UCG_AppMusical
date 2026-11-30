<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap_ui.php';

$adminMode = $ADMIN_MODE ?? 'dashboard';
$adminTable = $ADMIN_TABLE ?? '';
$adminTitle = $ADMIN_TITLE ?? 'SoundSync Admin — UCG_AppMusical';

$adminNavItems = [
    ['key' => 'dashboard',                'label' => 'Dashboard', 'icon' => '📊', 'href' => $APP_BASE . '/admin'],
    ['key' => 'generos',                  'label' => 'Géneros',   'icon' => '🎸', 'href' => $APP_BASE . '/admin/generos'],
    ['key' => 'artistas',                 'label' => 'Artistas',  'icon' => '🎤', 'href' => $APP_BASE . '/admin/artistas'],
    ['key' => 'albumes',                  'label' => 'Álbumes',   'icon' => '💿', 'href' => $APP_BASE . '/admin/albumes'],
    ['key' => 'canciones',                'label' => 'Canciones', 'icon' => '🎵', 'href' => $APP_BASE . '/admin/canciones'],
    ['key' => 'usuarios',                 'label' => 'Usuarios',  'icon' => '👥', 'href' => $APP_BASE . '/admin/usuarios'],
    ['key' => 'historial_reproducciones', 'label' => 'Historial', 'icon' => '▶',  'href' => $APP_BASE . '/admin/historial'],
];
$activeNavKey = $adminMode === 'dashboard' ? 'dashboard' : $adminTable;
?>
<!DOCTYPE html>
<html lang="es" class="dark">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($adminTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet" />
  <script>
    window.APP_BASE = <?= json_encode($APP_BASE, JSON_UNESCAPED_SLASHES) ?>;
    window.ADMIN_MODE = <?= json_encode($adminMode, JSON_UNESCAPED_SLASHES) ?>;
    window.ADMIN_TABLE = <?= json_encode($adminTable, JSON_UNESCAPED_SLASHES) ?>;
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          fontFamily: { sans: ['Inter', 'sans-serif'] },
          colors: {
            brand: {
              400: '#A855F7',
              500: '#8B5CF6',
              600: '#7C3AED',
              700: '#6D28D9',
              900: '#3B0764'
            }
          }
        }
      }
    };
  </script>
  <style>
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: rgba(139, 92, 246, 0.45); border-radius: 9999px; }
    ::-webkit-scrollbar-thumb:hover { background: rgba(168, 85, 247, 0.8); }
  </style>
</head>
<body class="bg-[#F6F4FF] text-slate-900 dark:bg-[#0A0A0F] dark:text-white font-sans antialiased transition-colors duration-300 selection:bg-purple-500 selection:text-white">

  <div class="min-h-screen pb-16 max-w-7xl mx-auto">

    <!-- ENCABEZADO ADMINISTRADOR + NAVEGACIÓN POR PÁGINAS -->
    <header class="sticky top-0 z-30 backdrop-blur-xl bg-[#F6F4FF]/90 dark:bg-[#0A0A0F]/90 border-b border-purple-200/70 dark:border-purple-900/40 px-4 py-3 space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="<?= $APP_BASE ?>/admin" class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-purple-500 via-violet-600 to-fuchsia-600 flex items-center justify-center shadow-lg shadow-purple-500/30 text-white font-black">⚙️</div>
          <div>
            <div class="flex items-center gap-2">
              <h1 class="font-extrabold text-lg tracking-tight bg-gradient-to-r from-purple-600 to-fuchsia-500 dark:from-purple-300 dark:to-fuchsia-400 bg-clip-text text-transparent">SoundSync Admin</h1>
              <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-rose-500/15 text-rose-600 dark:text-rose-300 border border-rose-500/30">ON DELETE CASCADE</span>
            </div>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Administración multi-página de <code class="font-mono text-purple-600 dark:text-purple-300">UCG_AppMusical</code></p>
          </div>
        </a>

        <div class="flex items-center gap-2">
          <a href="<?= $APP_BASE ?>/" class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-extrabold bg-purple-600 hover:bg-purple-500 text-white shadow-md shadow-purple-600/30 transition">
            <span>←</span> <span>Volver a SoundSync</span>
          </a>
          <button id="themeToggleBtn" onclick="toggleAdminTheme()" title="Cambiar modo oscuro / claro" class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white dark:bg-[#171426] border border-purple-200 dark:border-purple-800/60 shadow-sm hover:border-purple-500 transition text-xs font-semibold">
            <span id="themeIcon">☀️</span>
            <span id="themeLabel" class="hidden sm:inline">Modo Claro</span>
          </button>
        </div>
      </div>

      <nav class="flex items-center gap-1.5 overflow-x-auto pb-0.5">
        <?php foreach ($adminNavItems as $item): ?>
          <?php $isAct = $item['key'] === $activeNavKey; ?>
          <a href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"
             class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap border transition <?= $isAct
                 ? 'bg-gradient-to-r from-purple-600 to-indigo-600 text-white border-purple-400 shadow-md shadow-purple-600/25'
                 : 'bg-white dark:bg-[#14121E] border-purple-200 dark:border-purple-900/50 text-slate-700 dark:text-slate-200 hover:border-purple-500' ?>">
            <span><?= $item['icon'] ?></span>
            <span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
            <?php if ($item['key'] !== 'dashboard'): ?>
              <span data-nav-count="<?= htmlspecialchars($item['key'], ENT_QUOTES, 'UTF-8') ?>" class="text-[10px] px-1.5 py-0.5 rounded-md <?= $isAct ? 'bg-white/20 text-white' : 'bg-purple-500/15 text-purple-600 dark:text-purple-300' ?>">·</span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>
    </header>
