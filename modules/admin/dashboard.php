<?php
declare(strict_types=1);

$ADMIN_MODE = 'dashboard';
$ADMIN_TABLE = '';
$ADMIN_TITLE = 'SoundSync Admin — Dashboard General';
require dirname(__DIR__) . '/layouts/admin_top.php';
?>
    <main class="px-4 pt-5 space-y-6">
      <!-- BANNER RESUMEN DASHBOARD -->
      <section class="p-5 rounded-3xl bg-gradient-to-r from-purple-700 via-violet-700 to-indigo-800 text-white shadow-xl flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
          <span class="text-[10px] font-extrabold uppercase tracking-widest px-2.5 py-0.5 rounded-full bg-white/20">Panel Administrador • UCG_AppMusical</span>
          <h2 class="text-2xl font-extrabold mt-1">Dashboard General de Tablas</h2>
          <p class="text-xs text-purple-100 mt-0.5">Resumen en tiempo real de las tablas administradas, cobertura de portadas/audio y accesos rápidos de gestión.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <a href="<?= $APP_BASE ?>/admin/generos?create=1" class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold transition">+ Género</a>
          <a href="<?= $APP_BASE ?>/admin/artistas?create=1" class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold transition">+ Artista</a>
          <a href="<?= $APP_BASE ?>/admin/albumes?create=1" class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold transition">+ Álbum</a>
          <a href="<?= $APP_BASE ?>/admin/canciones?create=1" class="px-3 py-2 rounded-xl bg-white text-purple-950 hover:bg-purple-50 text-xs font-extrabold transition shadow">+ Canción</a>
          <a href="<?= $APP_BASE ?>/admin/usuarios?create=1" class="px-3 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-bold transition">+ Usuario</a>
        </div>
      </section>

      <!-- TARJETAS DE TABLAS ADMINISTRADAS -->
      <section>
        <div class="flex items-center justify-between mb-2.5">
          <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 dark:text-slate-400">Tablas Administradas (Clic para gestionar)</h3>
          <span id="dashTotalRecords" class="text-xs font-bold text-purple-600 dark:text-purple-300">Cargando...</span>
        </div>
        <div id="dashTablesGrid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3"></div>
      </section>

      <!-- INDICADORES MULTIMEDIA E INTEGRIDAD -->
      <section id="dashMediaGrid" class="grid grid-cols-2 lg:grid-cols-4 gap-3"></section>

      <!-- TABLAS DE RESUMEN EN VIVO -->
      <section class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="p-4 rounded-3xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50 shadow-sm space-y-3">
          <div class="flex items-center justify-between">
            <h3 class="font-extrabold text-sm">🎸 Resumen por Género</h3>
            <a href="<?= $APP_BASE ?>/admin/generos" class="text-xs font-bold text-purple-600 dark:text-purple-400 hover:underline">Administrar →</a>
          </div>
          <div id="dashGenresTable" class="overflow-x-auto"></div>
        </div>

        <div class="p-4 rounded-3xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50 shadow-sm space-y-3">
          <div class="flex items-center justify-between">
            <h3 class="font-extrabold text-sm">👥 Resumen por Usuario</h3>
            <a href="<?= $APP_BASE ?>/admin/usuarios" class="text-xs font-bold text-purple-600 dark:text-purple-400 hover:underline">Administrar →</a>
          </div>
          <div id="dashUsersTable" class="overflow-x-auto"></div>
        </div>
      </section>

      <!-- ÚLTIMAS REPRODUCCIONES -->
      <section class="p-4 rounded-3xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50 shadow-sm space-y-3">
        <div class="flex items-center justify-between">
          <h3 class="font-extrabold text-sm">▶ Últimas Reproducciones Registradas</h3>
          <a href="<?= $APP_BASE ?>/admin/historial" class="text-xs font-bold text-purple-600 dark:text-purple-400 hover:underline">Ver historial completo →</a>
        </div>
        <div id="dashRecentPlaysTable" class="overflow-x-auto"></div>
      </section>
    </main>
<?php require dirname(__DIR__) . '/layouts/admin_bottom.php'; ?>
