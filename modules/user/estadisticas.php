<?php
declare(strict_types=1);

$CURRENT_PAGE = 'stats';
$PAGE_TITLE = 'SoundSync — Estadísticas BDDR';
require dirname(__DIR__) . '/layouts/user_top.php';
?>
    <main id="view-stats" class="px-4 pt-5 space-y-6">
      <div class="p-5 rounded-3xl bg-gradient-to-br from-purple-600 via-violet-700 to-indigo-900 text-white shadow-xl shadow-purple-900/30">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
          <div>
            <span class="text-[11px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full bg-white/15">Proyecto Final Integrador • UCG_AppMusical</span>
            <h2 class="text-2xl font-extrabold mt-2">Base de Datos Musical &amp; Estadísticas BDDR</h2>
            <p class="text-xs text-purple-100/90 mt-1">Esquema real de 7 tablas (<code class="font-mono">sql/database.sql</code>), multiusuario, ON DELETE CASCADE y comparativa 2025 vs 2026.</p>
          </div>

          <div class="flex flex-wrap items-center gap-2 shrink-0">
            <select id="statsUserFilter" onchange="setStatsUser(this.value)" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-black/30 text-white border border-white/20 outline-none cursor-pointer">
              <option value="0" class="text-slate-900">👥 Todos los usuarios</option>
            </select>

            <div class="flex flex-wrap items-center gap-1 bg-black/25 p-1 rounded-2xl border border-white/15">
              <button onclick="setStatsPeriod('all')" data-period="all" class="period-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-white text-purple-900">Todos</button>
              <button onclick="setStatsPeriod('2025')" data-period="2025" class="period-btn px-3 py-1.5 rounded-xl text-xs font-bold text-white/80 hover:text-white">2025</button>
              <button onclick="setStatsPeriod('2026')" data-period="2026" class="period-btn px-3 py-1.5 rounded-xl text-xs font-bold text-white/80 hover:text-white">2026</button>
              <button onclick="setStatsPeriod('2026-11')" data-period="2026-11" class="period-btn px-3 py-1.5 rounded-xl text-xs font-bold text-white/80 hover:text-white">Nov 2026</button>
            </div>
          </div>
        </div>

        <div class="flex gap-2 mt-5 border-t border-white/15 pt-4 overflow-x-auto no-scrollbar">
          <button onclick="switchBddrSubtab('dashboard')" id="subtab-dashboard" class="px-4 py-2 rounded-xl text-xs font-bold bg-white text-purple-900 shadow">📊 Estadísticas &amp; Gráficas</button>
          <button onclick="switchBddrSubtab('dictionary')" id="subtab-dictionary" class="px-4 py-2 rounded-xl text-xs font-bold bg-white/15 text-white hover:bg-white/25">📋 Diccionario de Datos</button>
          <button onclick="switchBddrSubtab('relational')" id="subtab-relational" class="px-4 py-2 rounded-xl text-xs font-bold bg-white/15 text-white hover:bg-white/25">🔗 Modelo Relacional</button>
          <button onclick="switchBddrSubtab('sql')" id="subtab-sql" class="px-4 py-2 rounded-xl text-xs font-bold bg-white/15 text-white hover:bg-white/25">🗄️ Consultas SQL</button>
          <button onclick="openAddArtistModal()" class="px-4 py-2 rounded-xl text-xs font-bold bg-emerald-400 text-slate-950 hover:bg-emerald-300 shadow ml-auto shrink-0">+ Agregar Artista</button>
        </div>
      </div>

      <!-- SUBVISTA A: DASHBOARD ESTADÍSTICO -->
      <div id="bddr-dashboard" class="space-y-6">
        <div id="periodSummaryBanner" class="p-3.5 rounded-2xl bg-purple-500/10 border border-purple-500/30 flex flex-wrap items-center justify-between gap-2 text-xs">
          <span id="periodSummaryText" class="font-semibold text-purple-700 dark:text-purple-200">Mostrando el historial completo (2025 + 2026).</span>
          <button onclick="openWrappedModal()" class="px-3 py-1 rounded-full bg-purple-600 text-white font-bold">✨ Ver tarjetas Wrapped</button>
        </div>

        <div id="kpiGrid" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3"></div>
        <div id="highlightsGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3"></div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
          <div class="p-4 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50 shadow-sm">
            <h3 class="font-bold text-sm mb-1">Reproducciones por Género Musical</h3>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-3">Usando <code class="font-mono">generos.color_hex</code> en vivo</p>
            <canvas id="genreChart" class="w-full h-56"></canvas>
          </div>
          <div class="p-4 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50 shadow-sm">
            <h3 class="font-bold text-sm mb-1">Distribución por País de Origen</h3>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-3">Top 5 países en el periodo seleccionado</p>
            <canvas id="countryChart" class="w-full h-56"></canvas>
          </div>
          <div class="p-4 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50 shadow-sm">
            <h3 class="font-bold text-sm mb-1">Evolución Mensual de Escucha</h3>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-3">Calculada desde <code class="font-mono">historial_reproducciones</code></p>
            <canvas id="timelineChart" class="w-full h-56"></canvas>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
          <div class="p-4 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50">
            <div class="flex items-center justify-between mb-3">
              <h3 class="font-bold text-sm">🏆 Top 10 Canciones Más Escuchadas</h3>
              <span class="text-[11px] text-purple-600 dark:text-purple-400 font-semibold">Clic para detalle</span>
            </div>
            <div id="tableTopSongs" class="overflow-x-auto"></div>
          </div>
          <div class="p-4 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50">
            <div class="flex items-center justify-between mb-3">
              <h3 class="font-bold text-sm">🎤 Top 10 Artistas Más Escuchados</h3>
              <span class="text-[11px] text-purple-600 dark:text-purple-400 font-semibold">Clic para artista</span>
            </div>
            <div id="tableTopArtists" class="overflow-x-auto"></div>
          </div>
          <div class="p-4 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50">
            <div class="flex items-center justify-between mb-3">
              <h3 class="font-bold text-sm">📉 Canciones Menos Reproducidas (LEFT JOIN)</h3>
              <span class="text-[11px] text-slate-500">Incluye 0 reproducciones</span>
            </div>
            <div id="tableLeastSongs" class="overflow-x-auto"></div>
          </div>
          <div class="p-4 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50">
            <div class="flex items-center justify-between mb-3">
              <h3 class="font-bold text-sm">🌍 Artistas por País de Origen</h3>
              <span class="text-[11px] text-purple-600 dark:text-purple-400 font-semibold">GROUP BY pais_origen</span>
            </div>
            <div id="tableCountries" class="overflow-x-auto"></div>
          </div>
        </div>
      </div>

      <!-- SUBVISTA B: DICCIONARIO DE DATOS -->
      <div id="bddr-dictionary" class="hidden space-y-5">
        <div class="p-4 rounded-2xl bg-purple-500/10 border border-purple-500/30 flex flex-wrap items-center justify-between gap-2 text-xs">
          <div>
            <p class="font-extrabold text-purple-700 dark:text-purple-200">Diccionario de Datos Oficial — UCG_AppMusical (sql/database.sql)</p>
            <p class="text-slate-600 dark:text-slate-400">Todas las llaves foráneas operan con <strong>ON UPDATE CASCADE ON DELETE CASCADE</strong>.</p>
          </div>
          <span class="px-3 py-1 rounded-full bg-purple-600 text-white font-bold">7 Tablas Relacionales</span>
        </div>
        <div id="dataDictionaryGrid" class="grid grid-cols-1 md:grid-cols-2 gap-4"></div>
      </div>

      <!-- SUBVISTA C: MODELO RELACIONAL VISUAL -->
      <div id="bddr-relational" class="hidden space-y-5">
        <div class="p-5 rounded-3xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50 shadow-sm space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h3 class="font-extrabold text-lg">Modelo Relacional de UCG_AppMusical (sql/database.sql)</h3>
              <p class="text-xs text-slate-500 dark:text-slate-400">7 entidades reales con llaves primarias (PK), foráneas (FK) y eliminación en cascada.</p>
            </div>
            <div class="flex gap-2 text-[11px] font-bold">
              <span class="px-2.5 py-1 rounded-lg bg-amber-500/15 text-amber-600 dark:text-amber-300 border border-amber-500/30">🔑 PK</span>
              <span class="px-2.5 py-1 rounded-lg bg-purple-500/15 text-purple-600 dark:text-purple-300 border border-purple-500/30">🔗 FK (CASCADE)</span>
            </div>
          </div>

          <div class="w-full overflow-x-auto rounded-2xl bg-slate-50 dark:bg-[#0D0B14] border border-purple-200/70 dark:border-purple-900/40 p-3">
            <svg viewBox="0 0 1000 540" class="w-full min-w-[780px] h-auto font-sans">
              <defs>
                <marker id="arrowFK" markerWidth="10" markerHeight="10" refX="8" refY="3" orient="auto">
                  <path d="M0,0 L0,6 L9,3 z" fill="#A855F7" />
                </marker>
              </defs>
              <path d="M 240 90 L 350 90" stroke="#A855F7" stroke-width="2.5" fill="none" marker-end="url(#arrowFK)" />
              <text x="265" y="80" fill="#A855F7" font-size="11" font-weight="bold">1 : N</text>
              <path d="M 590 90 L 700 90" stroke="#A855F7" stroke-width="2.5" fill="none" marker-end="url(#arrowFK)" />
              <text x="615" y="80" fill="#A855F7" font-size="11" font-weight="bold">1 : N</text>
              <path d="M 590 295 L 650 295 L 650 155 L 700 155" stroke="#EC4899" stroke-width="2.5" fill="none" marker-end="url(#arrowFK)" />
              <text x="605" y="285" fill="#EC4899" font-size="11" font-weight="bold">1 : N</text>
              <path d="M 130 175 L 130 250" stroke="#8B5CF6" stroke-width="2.5" fill="none" marker-end="url(#arrowFK)" />
              <text x="140" y="220" fill="#8B5CF6" font-size="11" font-weight="bold">1 : N</text>
              <path d="M 350 295 L 250 295" stroke="#EC4899" stroke-width="2.5" fill="none" marker-end="url(#arrowFK)" />
              <text x="280" y="285" fill="#EC4899" font-size="11" font-weight="bold">1 : N</text>
              <path d="M 840 230 L 840 320" stroke="#14B8A6" stroke-width="2.5" fill="none" marker-end="url(#arrowFK)" />
              <text x="850" y="278" fill="#14B8A6" font-size="11" font-weight="bold">1 : N</text>
              <path d="M 590 435 L 700 435" stroke="#F59E0B" stroke-width="2.5" fill="none" marker-end="url(#arrowFK)" />
              <text x="615" y="425" fill="#F59E0B" font-size="11" font-weight="bold">1 : N</text>

              <g transform="translate(20, 25)">
                <rect width="220" height="150" rx="12" fill="#1E1830" stroke="#8B5CF6" stroke-width="2"/>
                <rect width="220" height="32" rx="12" fill="#7C3AED"/>
                <text x="14" y="21" fill="#FFFFFF" font-size="13" font-weight="bold">artistas</text>
                <text x="14" y="54" fill="#FBBF24" font-size="11" font-weight="bold">🔑 id_artista : INT [PK, AI]</text>
                <text x="14" y="76" fill="#E2E8F0" font-size="11">• nombre : VARCHAR(150) [UQ]</text>
                <text x="14" y="98" fill="#E2E8F0" font-size="11">• pais_origen : VARCHAR(100)</text>
                <text x="14" y="120" fill="#E2E8F0" font-size="11">• fecha_nacimiento : DATE [NN]</text>
              </g>
              <g transform="translate(350, 25)">
                <rect width="240" height="168" rx="12" fill="#1E1830" stroke="#8B5CF6" stroke-width="2"/>
                <rect width="240" height="32" rx="12" fill="#7C3AED"/>
                <text x="14" y="21" fill="#FFFFFF" font-size="13" font-weight="bold">albumes</text>
                <text x="14" y="54" fill="#FBBF24" font-size="11" font-weight="bold">🔑 id_album : INT [PK, AI]</text>
                <text x="14" y="76" fill="#E2E8F0" font-size="11">• nombre : VARCHAR(150) [NN]</text>
                <text x="14" y="98" fill="#E2E8F0" font-size="11">• fecha_lanzamiento : DATE [NN]</text>
                <text x="14" y="120" fill="#C084FC" font-size="11" font-weight="bold">🔗 id_artista : INT [FK CASCADE]</text>
                <text x="14" y="142" fill="#94A3B8" font-size="11">• portada : VARCHAR(255) [NULL]</text>
              </g>
              <g transform="translate(700, 25)">
                <rect width="280" height="205" rx="12" fill="#1E1830" stroke="#A855F7" stroke-width="2.5"/>
                <rect width="280" height="32" rx="12" fill="#9333EA"/>
                <text x="14" y="21" fill="#FFFFFF" font-size="13" font-weight="bold">canciones</text>
                <text x="14" y="54" fill="#FBBF24" font-size="11" font-weight="bold">🔑 id_cancion : INT [PK, AI]</text>
                <text x="14" y="76" fill="#E2E8F0" font-size="11">• titulo : VARCHAR(200) [NN]</text>
                <text x="14" y="98" fill="#E2E8F0" font-size="11">• duracion : TIME [NN]</text>
                <text x="14" y="120" fill="#C084FC" font-size="11" font-weight="bold">🔗 id_album : INT [FK CASCADE]</text>
                <text x="14" y="142" fill="#F472B6" font-size="11" font-weight="bold">🔗 generos_id_genero : INT [FK CASCADE]</text>
                <text x="14" y="164" fill="#94A3B8" font-size="11">• emoji : VARCHAR(16) [NULL]</text>
                <text x="14" y="186" fill="#94A3B8" font-size="11">• audio_url : VARCHAR(255) [NULL]</text>
              </g>
              <g transform="translate(20, 250)">
                <rect width="230" height="105" rx="12" fill="#1E1830" stroke="#8B5CF6" stroke-width="2"/>
                <rect width="230" height="32" rx="12" fill="#6D28D9"/>
                <text x="14" y="21" fill="#FFFFFF" font-size="12" font-weight="bold">artistas_has_generos (N:M)</text>
                <text x="14" y="56" fill="#C084FC" font-size="11" font-weight="bold">🔑🔗 artistas_id_artista [PK, FK]</text>
                <text x="14" y="80" fill="#F472B6" font-size="11" font-weight="bold">🔑🔗 generos_id_genero [PK, FK]</text>
              </g>
              <g transform="translate(350, 235)">
                <rect width="240" height="135" rx="12" fill="#1E1830" stroke="#EC4899" stroke-width="2"/>
                <rect width="240" height="32" rx="12" fill="#DB2777"/>
                <text x="14" y="21" fill="#FFFFFF" font-size="13" font-weight="bold">generos</text>
                <text x="14" y="54" fill="#FBBF24" font-size="11" font-weight="bold">🔑 id_genero : INT [PK, AI]</text>
                <text x="14" y="76" fill="#E2E8F0" font-size="11">• nombre : VARCHAR(80) [UQ]</text>
                <text x="14" y="98" fill="#E2E8F0" font-size="11">• descripcion : VARCHAR(180) [NN]</text>
                <text x="14" y="120" fill="#E2E8F0" font-size="11">• color_hex : CHAR(7) [NN]</text>
              </g>
              <g transform="translate(350, 395)">
                <rect width="240" height="100" rx="12" fill="#1E1830" stroke="#F59E0B" stroke-width="2"/>
                <rect width="240" height="32" rx="12" fill="#D97706"/>
                <text x="14" y="21" fill="#FFFFFF" font-size="13" font-weight="bold">usuarios</text>
                <text x="14" y="56" fill="#FBBF24" font-size="11" font-weight="bold">🔑 id_usuario : INT [PK, AI]</text>
                <text x="14" y="80" fill="#E2E8F0" font-size="11">• nombre_usuario : VARCHAR(45) [UQ]</text>
              </g>
              <g transform="translate(700, 320)">
                <rect width="280" height="175" rx="12" fill="#1E1830" stroke="#14B8A6" stroke-width="2"/>
                <rect width="280" height="32" rx="12" fill="#0D9488"/>
                <text x="14" y="21" fill="#FFFFFF" font-size="13" font-weight="bold">historial_reproducciones</text>
                <text x="14" y="54" fill="#FBBF24" font-size="11" font-weight="bold">🔑 id_reproduccion : BIGINT [PK, AI]</text>
                <text x="14" y="76" fill="#2DD4BF" font-size="11" font-weight="bold">🔗 id_cancion : INT [FK CASCADE]</text>
                <text x="14" y="98" fill="#E2E8F0" font-size="11">• fecha_reproduccion : DATETIME [NN]</text>
                <text x="14" y="120" fill="#E2E8F0" font-size="11">• duracion_escuchada : TIME [NN]</text>
                <text x="14" y="142" fill="#FBBF24" font-size="11" font-weight="bold">🔗 usuarios_id_usuario : INT [FK CASCADE]</text>
              </g>
            </svg>
          </div>
        </div>
      </div>

      <!-- SUBVISTA D: CONSULTAS SQL -->
      <div id="bddr-sql" class="hidden space-y-4">
        <div id="sqlQueriesContainer" class="space-y-4"></div>
      </div>
    </main>
<?php require dirname(__DIR__) . '/layouts/user_bottom.php'; ?>
