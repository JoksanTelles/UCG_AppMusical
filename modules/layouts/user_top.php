<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap_ui.php';

$pageKey = $CURRENT_PAGE ?? 'home';
$pageTitle = $PAGE_TITLE ?? 'SoundSync — UCG_AppMusical';
$showSearchBar = in_array($pageKey, ['home', 'catalog'], true);
?>
<!DOCTYPE html>
<html lang="es" class="dark">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet" />
  <script>
    window.APP_BASE = <?= json_encode($APP_BASE, JSON_UNESCAPED_SLASHES) ?>;
    window.CURRENT_PAGE = <?= json_encode($pageKey, JSON_UNESCAPED_SLASHES) ?>;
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
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    @keyframes eqBounce {
      0%, 100% { transform: scaleY(0.35); }
      50% { transform: scaleY(1); }
    }
    .eq-bar { animation: eqBounce 0.75s ease-in-out infinite; transform-origin: bottom; }
  </style>
</head>
<body class="bg-[#F6F4FF] text-slate-900 dark:bg-[#0A0A0F] dark:text-white font-sans antialiased transition-colors duration-300 selection:bg-purple-500 selection:text-white">

  <audio id="realAudioPlayer" class="hidden"></audio>
  <div id="ytAudioHost" class="fixed bottom-0 left-0 w-px h-px opacity-0 pointer-events-none overflow-hidden" aria-hidden="true">
    <div id="ytPlayerFrame"></div>
  </div>

  <div id="app" class="min-h-screen pb-44 max-w-6xl mx-auto relative">

    <!-- ENCABEZADO SUPERIOR GLOBAL -->
    <header class="sticky top-0 z-30 backdrop-blur-xl bg-[#F6F4FF]/85 dark:bg-[#0A0A0F]/85 border-b border-purple-200/70 dark:border-purple-900/40 px-4 py-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="<?= $APP_BASE ?>/" class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-purple-500 via-violet-600 to-fuchsia-600 flex items-center justify-center shadow-lg shadow-purple-500/30">
            <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor">
              <circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2.2"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>
          </div>
          <div>
            <div class="flex items-center gap-2">
              <h1 class="font-extrabold text-lg tracking-tight bg-gradient-to-r from-purple-600 to-fuchsia-500 dark:from-purple-300 dark:to-fuchsia-400 bg-clip-text text-transparent">SoundSync</h1>
              <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-purple-500/15 text-purple-600 dark:text-purple-300 border border-purple-500/30">UCG_AppMusical</span>
            </div>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 hidden sm:block">7 Tablas MySQL • Multiusuario • ON DELETE CASCADE</p>
          </div>
        </a>

        <div class="flex items-center gap-2 flex-wrap">
          <!-- Selector de Usuario Activo -->
          <div class="flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl bg-white dark:bg-[#171426] border border-purple-200 dark:border-purple-800/60 text-xs font-semibold">
            <span>👤</span>
            <select id="activeUserSelect" onchange="onActiveUserChange(this.value)" class="bg-transparent outline-none cursor-pointer font-bold text-purple-700 dark:text-purple-200 max-w-[140px]"></select>
          </div>

          <!-- Botón Módulo Administrador -->
          <a href="<?= $APP_BASE ?>/admin" title="Panel Administrador BDDR" class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white dark:bg-[#171426] border border-purple-200 dark:border-purple-800/60 shadow-sm hover:border-purple-500 transition text-xs font-bold text-purple-700 dark:text-purple-200">
            <span>⚙️</span> <span class="hidden sm:inline">Admin</span>
          </a>

          <!-- Botón SoundSync Wrapped -->
          <button onclick="openWrappedModal()" class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-extrabold bg-gradient-to-r from-fuchsia-600 via-purple-600 to-indigo-600 text-white shadow-md shadow-purple-600/30 hover:opacity-95 transition">
            <span>✨</span> <span class="hidden sm:inline">Tu</span> Wrapped
          </button>

          <!-- Interruptor Modo Claro / Oscuro -->
          <button id="themeToggleBtn" onclick="toggleTheme()" title="Cambiar modo oscuro / claro" class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white dark:bg-[#171426] border border-purple-200 dark:border-purple-800/60 shadow-sm hover:border-purple-500 transition text-xs font-semibold">
            <span id="themeIcon">☀️</span>
            <span id="themeLabel" class="hidden md:inline">Modo Claro</span>
          </button>
        </div>
      </div>

      <?php if ($showSearchBar): ?>
      <!-- BARRA DE BÚSQUEDA MORADA DEGRADADA -->
      <div id="globalSearchWrapper" class="mt-3 relative">
        <div class="flex items-center gap-2.5 px-4 py-2.5 rounded-full bg-gradient-to-r from-purple-200 via-violet-200 to-fuchsia-200 dark:from-[#9D7BFF] dark:via-[#8B5CF6] dark:to-[#7C3AED] text-slate-900 dark:text-[#120D1D] shadow-md shadow-purple-900/20">
          <svg class="w-5 h-5 opacity-75 shrink-0" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24">
            <circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>
          </svg>
          <input id="searchInput" type="text" placeholder="Buscar canción, artista, álbum o género en UCG_AppMusical..."
            oninput="handleSearch(this.value)"
            class="w-full bg-transparent outline-none text-sm font-medium placeholder-slate-700/75 dark:placeholder-[#19122B]/75" />
          <button id="clearSearchBtn" onclick="clearSearch()" class="hidden text-xs font-bold px-2 py-0.5 rounded-full bg-black/15 hover:bg-black/25">✕</button>
        </div>

        <div id="searchDropdown" class="hidden mt-2 p-4 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-800/60 shadow-2xl max-h-[72vh] overflow-y-auto">
          <div id="searchResultsSection" class="space-y-4"></div>
        </div>
      </div>
      <?php endif; ?>
    </header>
