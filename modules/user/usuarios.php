<?php
declare(strict_types=1);

$CURRENT_PAGE = 'users';
$PAGE_TITLE = 'SoundSync — Usuarios';
require dirname(__DIR__) . '/layouts/user_top.php';
?>
    <main id="view-users" class="px-4 pt-5 space-y-6">
      <div class="p-5 rounded-3xl bg-gradient-to-r from-indigo-700 via-purple-700 to-fuchsia-700 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-lg">
        <div>
          <span class="text-[10px] font-extrabold uppercase tracking-widest px-2.5 py-0.5 rounded-full bg-white/20">Tabla usuarios • Multiusuario</span>
          <h2 class="text-2xl font-extrabold mt-1">Perfiles de Usuario y Actividad</h2>
          <p class="text-xs text-purple-100 mt-0.5">Selecciona el perfil activo para filtrar todas las páginas o registrar nuevas reproducciones.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <button onclick="openAddUserModal()" class="px-4 py-2 rounded-2xl bg-white text-purple-950 font-extrabold text-xs hover:bg-purple-50 transition shadow">+ Nuevo Usuario</button>
          <a href="<?= $APP_BASE ?>/admin/usuarios" class="px-4 py-2 rounded-2xl bg-black/30 hover:bg-black/45 text-white font-extrabold text-xs border border-white/20 transition">⚙️ Gestionar Usuarios</a>
        </div>
      </div>

      <div id="usersCardsGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4"></div>
    </main>
<?php require dirname(__DIR__) . '/layouts/user_bottom.php'; ?>
