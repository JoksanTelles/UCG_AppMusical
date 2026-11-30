<?php
declare(strict_types=1);

$CURRENT_PAGE = 'home';
$PAGE_TITLE = 'SoundSync — Inicio';
require dirname(__DIR__) . '/layouts/user_top.php';
?>
    <main id="view-home" class="px-4 pt-5 space-y-7">

      <!-- BANNER WRAPPED INTERACTIVO -->
      <section class="p-4 rounded-3xl bg-gradient-to-r from-purple-700 via-violet-700 to-fuchsia-700 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-lg shadow-purple-900/25">
        <div>
          <span class="text-[10px] font-extrabold uppercase tracking-widest px-2.5 py-0.5 rounded-full bg-white/20">Resumen Visual • 2025 vs 2026</span>
          <h2 class="text-lg font-extrabold mt-1">Mira tus tarjetas estilo Spotify Wrapped</h2>
          <p class="text-xs text-purple-100">Calculado en tiempo real desde <code class="font-mono">historial_reproducciones</code> por año y por usuario.</p>
        </div>
        <button onclick="openWrappedModal()" class="px-4 py-2.5 rounded-2xl bg-white text-purple-950 font-extrabold text-xs hover:bg-purple-50 transition shrink-0 shadow">
          ✨ Abrir Historias Wrapped
        </button>
      </section>

      <!-- ESCUCHAR AHORA (TOP 11 DE 2026) -->
      <section>
        <div class="flex items-center justify-between mb-3">
          <div>
            <h2 class="text-xl font-extrabold tracking-tight">Escuchar ahora</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Las 11 canciones más escuchadas en 2026</p>
          </div>
          <button onclick="playTop11()" class="text-xs font-semibold px-3.5 py-1.5 rounded-full bg-purple-600 text-white hover:bg-purple-500 transition shadow-sm">
            ▶ Reproducir Top 11
          </button>
        </div>
        <div id="homeTop11Grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5"></div>
      </section>

      <!-- EXPLORAR POR GÉNERO -->
      <section>
        <div class="flex items-center justify-between mb-3">
          <div>
            <h2 class="text-xl font-extrabold tracking-tight">Explorar por género</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Catálogo clasificado desde la tabla <code class="font-mono">generos</code></p>
          </div>
          <a href="<?= $APP_BASE ?>/catalogo" class="text-xs font-bold text-purple-600 dark:text-purple-400 hover:underline flex items-center gap-1">
            Ver catálogo <span>→</span>
          </a>
        </div>
        <div id="homeGenresCarousel" class="flex gap-3.5 overflow-x-auto pb-2 no-scrollbar"></div>
      </section>

      <!-- ÁLBUMES DESTACADOS -->
      <section>
        <div class="flex items-center justify-between mb-3">
          <div>
            <h2 class="text-xl font-extrabold tracking-tight">Álbumes destacados</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Toca un álbum para explorar sus canciones en el catálogo</p>
          </div>
        </div>
        <div id="homeAlbumsCarousel" class="flex gap-3.5 overflow-x-auto pb-2 no-scrollbar"></div>
      </section>

      <!-- FAVORITAS DE 2025 -->
      <section>
        <div class="flex items-center justify-between mb-3">
          <div>
            <h2 class="text-xl font-extrabold tracking-tight">Tus éxitos del año pasado (2025)</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Lo más reproducido durante 2025</p>
          </div>
        </div>
        <div id="home2025Grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5"></div>
      </section>

      <!-- CLÁSICOS INOLVIDABLES & HOMÓNIMOS -->
      <section>
        <div class="flex items-center justify-between mb-3">
          <div>
            <h2 class="text-xl font-extrabold tracking-tight">Clásicos inolvidables &amp; Homónimos</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400">Lanzamientos clásicos (&le; 2010) y títulos compartidos entre distintos artistas</p>
          </div>
        </div>
        <div id="homeClassicsGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5"></div>
      </section>
    </main>
<?php require dirname(__DIR__) . '/layouts/user_bottom.php'; ?>
