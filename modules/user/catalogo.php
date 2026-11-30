<?php
declare(strict_types=1);

$CURRENT_PAGE = 'catalog';
$PAGE_TITLE = 'SoundSync — Catálogo';
require dirname(__DIR__) . '/layouts/user_top.php';
?>
    <main id="view-catalog" class="px-4 pt-5 space-y-6">
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <button onclick="showCatalogSection('albums')" class="p-4 rounded-2xl bg-gradient-to-br from-purple-100 to-fuchsia-100 dark:from-[#1D182C] dark:to-[#161322] border border-purple-200 dark:border-purple-800/50 flex items-center justify-between text-left hover:border-purple-500 transition">
          <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-purple-500 to-indigo-600 flex items-center justify-center text-white text-xl shadow">💿</div>
            <div>
              <p class="font-bold text-sm">Álbumes</p>
              <p class="text-[11px] text-slate-500 dark:text-slate-400">Tabla <code class="font-mono">albumes</code></p>
            </div>
          </div>
          <span id="catAlbumsCount" class="text-xl font-extrabold text-purple-600 dark:text-purple-300">0</span>
        </button>

        <button onclick="showCatalogSection('artists')" class="p-4 rounded-2xl bg-white dark:bg-[#171722] border border-purple-200 dark:border-purple-900/50 flex items-center justify-between text-left hover:border-purple-500 transition">
          <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-violet-500 to-purple-700 flex items-center justify-center text-white text-xl shadow">🎤</div>
            <div>
              <p class="font-bold text-sm">Artistas</p>
              <p class="text-[11px] text-slate-500 dark:text-slate-400">Con géneros N:M</p>
            </div>
          </div>
          <span id="catArtistsCount" class="text-xl font-extrabold text-purple-600 dark:text-purple-300">0</span>
        </button>

        <button onclick="showCatalogSection('genres')" class="p-4 rounded-2xl bg-white dark:bg-[#171722] border border-purple-200 dark:border-purple-900/50 flex items-center justify-between text-left hover:border-fuchsia-500 transition">
          <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-fuchsia-500 to-pink-600 flex items-center justify-center text-white text-xl shadow">🎸</div>
            <div>
              <p class="font-bold text-sm">Géneros</p>
              <p class="text-[11px] text-slate-500 dark:text-slate-400">Tabla <code class="font-mono">generos</code></p>
            </div>
          </div>
          <span id="catGenresCount" class="text-xl font-extrabold text-fuchsia-600 dark:text-fuchsia-300">0</span>
        </button>
      </div>

      <!-- PANEL DETALLE DE ÁLBUM O GÉNERO SELECCIONADO -->
      <div id="collectionDetailPanel" class="hidden p-4 rounded-3xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-800/60 shadow-xl space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-purple-100 dark:border-purple-900/50 pb-4">
          <div class="flex items-center gap-3.5">
            <div id="detailCover" class="w-16 h-16 rounded-2xl flex items-center justify-center text-2xl font-extrabold text-white shadow-lg overflow-hidden"></div>
            <div>
              <span id="detailBadge" class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-purple-500/15 text-purple-600 dark:text-purple-300">Álbum</span>
              <h3 id="detailTitle" class="text-xl font-extrabold mt-0.5">Nombre</h3>
              <p id="detailSubtitle" class="text-xs text-slate-500 dark:text-slate-400">0 canciones</p>
            </div>
          </div>
          <div class="flex items-center gap-2">
            <button id="detailCoverEditBtn" class="hidden px-3.5 py-2 rounded-full bg-fuchsia-500/15 hover:bg-fuchsia-500/25 text-fuchsia-700 dark:text-fuchsia-300 text-xs font-bold border border-fuchsia-500/30">🖼️ Portada</button>
            <button id="detailPlayBtn" class="px-4 py-2 rounded-full bg-purple-600 hover:bg-purple-500 text-white text-xs font-bold shadow">▶ Reproducir</button>
            <button id="detailShuffleBtn" class="px-4 py-2 rounded-full bg-purple-500/15 hover:bg-purple-500/25 text-purple-700 dark:text-purple-300 text-xs font-bold border border-purple-500/30">🔀 Aleatorio</button>
            <button onclick="closeCollectionDetail()" class="p-2 rounded-full hover:bg-slate-200 dark:hover:bg-white/10 text-xs font-bold">✕</button>
          </div>
        </div>
        <div id="detailSongsContainer" class="divide-y divide-purple-100/70 dark:divide-purple-900/30"></div>
      </div>

      <!-- SECCIÓN ÁLBUMES -->
      <div id="catalogAlbumsSection" class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 class="text-xl font-extrabold tracking-tight">Álbumes del Catálogo</h2>
          <div class="flex flex-wrap items-center gap-2">
            <button onclick="openAddSongModal()" class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-fuchsia-600 text-white hover:bg-fuchsia-500 transition shadow">+ Subir Canción (MP3/YT)</button>
            <button onclick="openAddArtistModal()" class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-purple-600 text-white hover:bg-purple-500 transition shadow">+ Agregar Artista</button>
            <a href="<?= $APP_BASE ?>/admin/albumes" class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-purple-300/80 dark:bg-[#C4B5FD] text-slate-900 hover:opacity-90 transition shadow">⚙️ Gestionar Álbumes</a>
          </div>
        </div>
        <div id="catalogAlbumsGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5"></div>
      </div>

      <!-- SECCIÓN ARTISTAS -->
      <div id="catalogArtistsSection" class="hidden space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 class="text-xl font-extrabold tracking-tight">Directorio de Artistas</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Géneros vinculados desde <code class="font-mono">artistas_has_generos</code></p>
          </div>
          <div class="flex items-center gap-2">
            <button onclick="openAddArtistModal()" class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-500 shadow">+ Nuevo Artista</button>
            <a href="<?= $APP_BASE ?>/admin/artistas" class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-purple-600 text-white hover:bg-purple-500 shadow">⚙️ Gestionar Artistas</a>
          </div>
        </div>
        <div id="artistsDirectoryGrid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3"></div>
      </div>

      <!-- SECCIÓN GÉNEROS -->
      <div id="catalogGenresSection" class="hidden space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 class="text-xl font-extrabold tracking-tight">Géneros Musicales</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Toca cualquier género para listar y reproducir sus canciones</p>
          </div>
          <a href="<?= $APP_BASE ?>/admin/generos" class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-purple-600 text-white hover:bg-purple-500 shadow">⚙️ Gestionar Géneros</a>
        </div>
        <div id="catalogGenresGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3"></div>
      </div>
    </main>
<?php require dirname(__DIR__) . '/layouts/user_bottom.php'; ?>
