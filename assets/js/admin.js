// =============================================================================
// SoundSync v2.0 — Cliente JS del Módulo Administrador Multi-Página
// Rutas: /admin (Dashboard) y /admin/{generos,artistas,albumes,canciones,usuarios,historial}
// =============================================================================

const APP_BASE = typeof window.APP_BASE === 'string' ? window.APP_BASE : '';
const ADMIN_MODE = typeof window.ADMIN_MODE === 'string' ? window.ADMIN_MODE : 'dashboard';
const ADMIN_TABLE = typeof window.ADMIN_TABLE === 'string' ? window.ADMIN_TABLE : '';

let adminSchema = {};
let adminCounts = {};
let adminLookups = {};
let activeTable = ADMIN_TABLE || 'generos';
let currentRows = [];
let currentPage = 1;
let pageSize = 25;
let totalPages = 1;
let totalRows = 0;
let searchQuery = '';
let searchTimer = null;

let modalMode = 'create'; // 'create' | 'edit'
let editingPk = null;
let pendingDeletePk = null;

function apiUrl(path) {
  return `${APP_BASE}/${String(path || '').replace(/^\/+/, '')}`;
}

function pageUrl(path) {
  const clean = String(path || '').replace(/^\/+/, '');
  return clean ? `${APP_BASE}/${clean}` : `${APP_BASE}/`;
}

function mediaUrl(path) {
  const raw = String(path || '').trim();
  if (!raw) return '';
  if (/^(?:https?:|data:|blob:|\/)/i.test(raw)) return raw;
  return `${APP_BASE}/${raw.replace(/^\/+/, '')}`;
}

function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function showToast(msg) {
  const box = document.getElementById('toastBox');
  if (!box) return;
  box.textContent = msg;
  box.classList.remove('hidden');
  clearTimeout(box._timer);
  box._timer = setTimeout(() => box.classList.add('hidden'), 3200);
}

async function apiCall(url, options = {}) {
  const res = await fetch(url, {
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    ...options,
  });
  const data = await res.json().catch(() => ({ ok: false, error: 'Respuesta JSON inválida.' }));
  if (!res.ok || data.ok === false) {
    throw new Error(data.error || `Error HTTP ${res.status}`);
  }
  return data;
}

// =============================================================================
// TEMA SINCRONIZADO CON LA INTERFAZ DE USUARIO
// =============================================================================
function toggleAdminTheme() {
  const isDark = document.documentElement.classList.toggle('dark');
  const icon = document.getElementById('themeIcon');
  const label = document.getElementById('themeLabel');
  if (icon) icon.textContent = isDark ? '☀️' : '🌙';
  if (label) label.textContent = isDark ? 'Modo Claro' : 'Modo Oscuro';
  try {
    localStorage.setItem('soundsync_theme', isDark ? 'dark' : 'light');
  } catch (_) {}
}

function restoreTheme() {
  try {
    if (localStorage.getItem('soundsync_theme') === 'light') {
      document.documentElement.classList.remove('dark');
      const icon = document.getElementById('themeIcon');
      const label = document.getElementById('themeLabel');
      if (icon) icon.textContent = '🌙';
      if (label) label.textContent = 'Modo Oscuro';
    }
  } catch (_) {}
}

// =============================================================================
// CONTADORES EN LA BARRA DE NAVEGACIÓN ADMIN
// =============================================================================
function updateNavCounts(counts) {
  if (!counts) return;
  document.querySelectorAll('[data-nav-count]').forEach((el) => {
    const key = el.getAttribute('data-nav-count');
    if (key && counts[key] !== undefined) {
      el.textContent = Number(counts[key]).toLocaleString();
    }
  });
}

// =============================================================================
// DASHBOARD GENERAL (/admin)
// =============================================================================
const DASHBOARD_CARDS = [
  {
    key: 'generos',
    label: 'Géneros',
    icon: '🎸',
    href: 'admin/generos',
    desc: 'Catálogo de géneros y colores',
    accent: 'from-purple-500 to-violet-600',
  },
  {
    key: 'artistas',
    label: 'Artistas',
    icon: '🎤',
    href: 'admin/artistas',
    desc: 'Artistas y enlace a géneros',
    accent: 'from-fuchsia-500 to-pink-600',
  },
  {
    key: 'albumes',
    label: 'Álbumes',
    icon: '💿',
    href: 'admin/albumes',
    desc: 'Álbumes con portadas',
    accent: 'from-indigo-500 to-blue-600',
  },
  {
    key: 'canciones',
    label: 'Canciones',
    icon: '🎵',
    href: 'admin/canciones',
    desc: 'Pistas, MP3 y YouTube',
    accent: 'from-emerald-500 to-teal-600',
  },
  {
    key: 'usuarios',
    label: 'Usuarios',
    icon: '👥',
    href: 'admin/usuarios',
    desc: 'Perfiles registrados',
    accent: 'from-amber-500 to-orange-600',
  },
  {
    key: 'historial_reproducciones',
    label: 'Historial',
    icon: '▶',
    href: 'admin/historial',
    desc: 'Eventos de reproducción',
    accent: 'from-rose-500 to-pink-600',
  },
];

async function loadAdminDashboard() {
  try {
    const res = await apiCall(apiUrl('api/admin.php?action=dashboard'));
    const data = res.dashboard || res;
    const counts = data.counts || {};
    const media = data.media || {};
    const genres = data.genresSummary || [];
    const users = data.usersSummary || [];
    const recent = data.recentPlays || [];

    adminCounts = counts;
    updateNavCounts(counts);

    const totalAll = Object.values(counts).reduce((a, b) => a + Number(b || 0), 0);
    const totalEl = document.getElementById('dashTotalRecords');
    if (totalEl) {
      totalEl.textContent = `${totalAll.toLocaleString()} registros totales (incl. ${Number(counts.artistas_has_generos || 0).toLocaleString()} enlaces artista↔género)`;
    }

    // 1) Tarjetas por tabla administrada
    const grid = document.getElementById('dashTablesGrid');
    if (grid) {
      grid.innerHTML = DASHBOARD_CARDS.map((card) => {
        const count = Number(counts[card.key] || 0);
        const extra =
          card.key === 'artistas'
            ? `<span class="inline-block mt-1 text-[10px] font-semibold px-2 py-0.5 rounded-full bg-purple-500/15 text-purple-600 dark:text-purple-300">🔗 ${Number(counts.artistas_has_generos || 0).toLocaleString()} vínculos</span>`
            : '';
        return `
          <a href="${pageUrl(card.href)}" class="group p-4 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50 hover:border-purple-500 shadow-sm hover:shadow-lg transition flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between">
              <div class="w-10 h-10 rounded-xl bg-gradient-to-br ${card.accent} text-white flex items-center justify-center text-lg shadow-md">
                ${card.icon}
              </div>
              <span class="text-xs font-bold text-purple-600 dark:text-purple-400 group-hover:translate-x-0.5 transition">Abrir →</span>
            </div>
            <div>
              <p class="text-2xl font-black tracking-tight">${count.toLocaleString()}</p>
              <p class="font-extrabold text-xs mt-0.5">${escapeHtml(card.label)}</p>
              <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-tight mt-0.5">${escapeHtml(card.desc)}</p>
              ${extra}
            </div>
          </a>
        `;
      }).join('');
    }

    // 2) Indicadores multimedia e integridad
    const mediaGrid = document.getElementById('dashMediaGrid');
    if (mediaGrid) {
      const totalAlbums = Number(counts.albumes || 0);
      const totalSongs = Number(counts.canciones || 0);
      const totalArtists = Number(counts.artistas || 0);
      const albumsWithCover = Number(media.albumes_con_portada || 0);
      const ytSongs = Number(media.canciones_youtube || 0);
      const mp3Songs = Number(media.canciones_mp3 || 0);
      const simSongs = Number(media.canciones_simuladas || 0);
      const artistsLinked = Number(media.artistas_con_genero || 0);
      const totalHours = Number(media.horas_totales || 0);

      const coverPct = totalAlbums > 0 ? Math.round((albumsWithCover / totalAlbums) * 100) : 0;
      const artistPct = totalArtists > 0 ? Math.round((artistsLinked / totalArtists) * 100) : 0;

      mediaGrid.innerHTML = `
        <div class="p-4 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50 shadow-sm">
          <p class="text-[10px] font-extrabold uppercase text-slate-500 dark:text-slate-400">Portadas de Álbumes</p>
          <p class="text-xl font-black mt-1 text-indigo-600 dark:text-indigo-400">${albumsWithCover.toLocaleString()} / ${totalAlbums.toLocaleString()}</p>
          <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">${coverPct}% con imagen local o URL</p>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50 shadow-sm">
          <p class="text-[10px] font-extrabold uppercase text-slate-500 dark:text-slate-400">Fuentes de Audio (${totalSongs})</p>
          <p class="text-xl font-black mt-1 text-emerald-600 dark:text-emerald-400">${(mp3Songs + ytSongs).toLocaleString()} reales</p>
          <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">🎵 ${mp3Songs} MP3 • ▶ ${ytSongs} YouTube • 🎛️ ${simSongs} sim.</p>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50 shadow-sm">
          <p class="text-[10px] font-extrabold uppercase text-slate-500 dark:text-slate-400">Artistas con Género</p>
          <p class="text-xl font-black mt-1 text-fuchsia-600 dark:text-fuchsia-400">${artistsLinked.toLocaleString()} / ${totalArtists.toLocaleString()}</p>
          <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">${artistPct}% enlazados en artistas_has_generos</p>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50 shadow-sm">
          <p class="text-[10px] font-extrabold uppercase text-slate-500 dark:text-slate-400">Tiempo Total Escuchado</p>
          <p class="text-xl font-black mt-1 text-purple-600 dark:text-purple-400">${totalHours.toLocaleString()} hrs</p>
          <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">${Number(counts.historial_reproducciones || 0).toLocaleString()} reproducciones registradas</p>
        </div>
      `;
    }

    // 3) Resumen por género
    const genresBox = document.getElementById('dashGenresTable');
    if (genresBox) {
      if (!genres.length) {
        genresBox.innerHTML = '<p class="text-xs text-slate-400 py-4 text-center">No hay géneros registrados.</p>';
      } else {
        genresBox.innerHTML = `
          <table class="w-full text-xs text-left">
            <thead class="text-[10px] uppercase text-slate-500 dark:text-slate-400 border-b border-purple-100 dark:border-purple-900/40">
              <tr>
                <th class="py-2 pr-2">Género</th>
                <th class="py-2 px-2 text-right">Artistas</th>
                <th class="py-2 pl-2 text-right">Canciones</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-purple-100/60 dark:divide-purple-900/30">
              ${genres
                .map(
                  (g) => `
                  <tr class="hover:bg-purple-500/5">
                    <td class="py-2 pr-2 font-bold">
                      <span class="inline-flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full inline-block shrink-0" style="background:${escapeHtml(g.color_hex || '#8B5CF6')}"></span>
                        <span>${escapeHtml(g.nombre)}</span>
                      </span>
                    </td>
                    <td class="py-2 px-2 text-right font-mono">${Number(g.total_artistas || 0).toLocaleString()}</td>
                    <td class="py-2 pl-2 text-right font-mono font-bold text-purple-600 dark:text-purple-300">${Number(g.total_canciones || 0).toLocaleString()}</td>
                  </tr>
                `
                )
                .join('')}
            </tbody>
          </table>
        `;
      }
    }

    // 4) Resumen por usuario
    const usersBox = document.getElementById('dashUsersTable');
    if (usersBox) {
      if (!users.length) {
        usersBox.innerHTML = '<p class="text-xs text-slate-400 py-4 text-center">No hay usuarios registrados.</p>';
      } else {
        usersBox.innerHTML = `
          <table class="w-full text-xs text-left">
            <thead class="text-[10px] uppercase text-slate-500 dark:text-slate-400 border-b border-purple-100 dark:border-purple-900/40">
              <tr>
                <th class="py-2 pr-2">Usuario</th>
                <th class="py-2 px-2">Género Top</th>
                <th class="py-2 px-2 text-right">Plays</th>
                <th class="py-2 pl-2 text-right">Horas</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-purple-100/60 dark:divide-purple-900/30">
              ${users
                .map(
                  (u) => `
                  <tr class="hover:bg-purple-500/5">
                    <td class="py-2 pr-2 font-bold">${escapeHtml(u.nombre_usuario)} <span class="text-[10px] font-mono text-slate-400">#${u.id_usuario}</span></td>
                    <td class="py-2 px-2"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-500/15 text-purple-600 dark:text-purple-300">${escapeHtml(u.genero_favorito || 'Sin datos')}</span></td>
                    <td class="py-2 px-2 text-right font-mono">${Number(u.total_reproducciones || 0).toLocaleString()}</td>
                    <td class="py-2 pl-2 text-right font-mono font-bold">${Number(u.horas_escuchadas || 0).toLocaleString()} h</td>
                  </tr>
                `
                )
                .join('')}
            </tbody>
          </table>
        `;
      }
    }

    // 5) Últimas reproducciones
    const recentBox = document.getElementById('dashRecentPlaysTable');
    if (recentBox) {
      if (!recent.length) {
        recentBox.innerHTML = '<p class="text-xs text-slate-400 py-4 text-center">Sin reproducciones registradas.</p>';
      } else {
        recentBox.innerHTML = `
          <table class="w-full text-xs text-left">
            <thead class="text-[10px] uppercase text-slate-500 dark:text-slate-400 border-b border-purple-100 dark:border-purple-900/40">
              <tr>
                <th class="py-2 pr-2">ID</th>
                <th class="py-2 px-2">Canción</th>
                <th class="py-2 px-2">Artista</th>
                <th class="py-2 px-2">Usuario</th>
                <th class="py-2 px-2">Duración</th>
                <th class="py-2 pl-2 text-right">Fecha y Hora</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-purple-100/60 dark:divide-purple-900/30">
              ${recent
                .map((r) => {
                  const thumb = r.portada
                    ? `<img src="${escapeHtml(mediaUrl(r.portada))}" alt="" class="w-7 h-7 rounded-lg object-cover border border-purple-500/30 shrink-0" onerror="this.style.display='none'" />`
                    : `<span class="w-7 h-7 rounded-lg bg-purple-500/15 inline-flex items-center justify-center text-sm shrink-0">${escapeHtml(r.emoji || '🎵')}</span>`;
                  return `
                    <tr class="hover:bg-purple-500/5">
                      <td class="py-2 pr-2 font-mono text-purple-600 dark:text-purple-300 font-bold">#${r.id_reproduccion}</td>
                      <td class="py-2 px-2 font-bold">
                        <span class="inline-flex items-center gap-2">${thumb}<span class="truncate max-w-[200px]">${escapeHtml(r.cancion_titulo)}</span></span>
                      </td>
                      <td class="py-2 px-2 text-slate-600 dark:text-slate-300">${escapeHtml(r.artista_nombre)}</td>
                      <td class="py-2 px-2 font-semibold">${escapeHtml(r.nombre_usuario)}</td>
                      <td class="py-2 px-2 font-mono text-purple-600 dark:text-purple-300">${escapeHtml(r.duracion_escuchada)}</td>
                      <td class="py-2 pl-2 text-right font-mono text-slate-500 dark:text-slate-400">${escapeHtml(r.fecha_reproduccion)}</td>
                    </tr>
                  `;
                })
                .join('')}
            </tbody>
          </table>
        `;
      }
    }
  } catch (err) {
    showToast(`⚠️ Error cargando Dashboard: ${err.message}`);
  }
}

// =============================================================================
// GESTIÓN CRUD DE LA TABLA ACTIVA (/admin/<tabla>)
// =============================================================================
function onAdminSearch(val) {
  searchQuery = val.trim();
  const clearBtn = document.getElementById('adminClearSearchBtn');
  if (clearBtn) clearBtn.classList.toggle('hidden', !searchQuery);
  currentPage = 1;
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => loadActiveTable(), 200);
}

function clearAdminSearch() {
  const input = document.getElementById('adminSearchInput');
  if (input) input.value = '';
  onAdminSearch('');
}

function changePageSize(val) {
  pageSize = Number(val) || 25;
  currentPage = 1;
  loadActiveTable();
}

function goToPage(page) {
  if (page < 1 || page > totalPages) return;
  currentPage = page;
  loadActiveTable();
}

function extractPk(row, tableDef) {
  const pk = {};
  tableDef.pk.forEach((col) => {
    pk[col] = Number(row[col]);
  });
  return pk;
}

function formatCellValue(row, field) {
  const val = row[field.name];

  if (field.type === 'multi_fk') {
    const labelStr = row._generos_label ? String(row._generos_label) : '';
    if (!labelStr) {
      return '<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-500/15 text-amber-600 dark:text-amber-300">Sin género</span>';
    }
    return `<div class="flex flex-wrap gap-1 max-w-[260px]">${labelStr
      .split(',')
      .map((s) => s.trim())
      .filter(Boolean)
      .map(
        (g) =>
          `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-500/15 text-purple-700 dark:text-purple-200 border border-purple-500/25">${escapeHtml(g)}</span>`
      )
      .join('')}</div>`;
  }

  if (field.type === 'color') {
    return `
      <span class="inline-flex items-center gap-1.5 font-mono">
        <span class="w-4 h-4 rounded-md border border-white/20 inline-block shadow-sm" style="background:${escapeHtml(val)}"></span>
        <span>${escapeHtml(val)}</span>
      </span>
    `;
  }

  if (field.type === 'boolean') {
    const on = Number(val) === 1;
    return on
      ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-600 dark:text-emerald-300">Sí (1)</span>'
      : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-500/15 text-slate-500 dark:text-slate-400">No (0)</span>';
  }

  if (field.type === 'fk') {
    const labelMap = {
      generos_id_genero: '_genero_label',
      id_artista: '_artista_label',
      artistas_id_artista: '_artista_label',
      id_album: '_album_label',
      id_cancion: '_cancion_label',
      usuarios_id_usuario: '_usuario_label',
    };
    const friendly = row[labelMap[field.name]];
    if (friendly) {
      return `<span class="font-semibold">${escapeHtml(friendly)}</span> <span class="text-[10px] font-mono text-slate-400">#${escapeHtml(val)}</span>`;
    }
    return `<span class="font-mono">#${escapeHtml(val)}</span>`;
  }

  if (field.type === 'time') {
    return `<span class="font-mono font-semibold text-purple-600 dark:text-purple-300">${escapeHtml(val)}</span>`;
  }

  if (field.type === 'image') {
    if (!val) return '<span class="text-slate-400 italic">Sin portada</span>';
    const src = mediaUrl(val);
    return `
      <span class="inline-flex items-center gap-2">
        <img src="${escapeHtml(src)}" alt="Portada" class="w-8 h-8 rounded-lg object-cover border border-purple-500/30 shrink-0" onerror="this.style.display='none'" />
        <span class="max-w-[140px] truncate font-mono text-[10px]" title="${escapeHtml(val)}">${escapeHtml(val)}</span>
      </span>
    `;
  }

  if (field.type === 'audio') {
    if (!val) return '<span class="text-slate-400 italic">Simulado</span>';
    const isYt = /(?:youtube\.com|youtu\.be)/i.test(String(val));
    const badge = isYt
      ? '<span class="px-1.5 py-0.5 rounded bg-red-500/20 text-red-500 dark:text-red-300 text-[10px] font-bold">▶ YouTube</span>'
      : '<span class="px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-600 dark:text-emerald-300 text-[10px] font-bold">🎵 MP3</span>';
    return `<span class="inline-flex items-center gap-1.5" title="${escapeHtml(val)}">${badge}<span class="max-w-[120px] truncate font-mono text-[10px]">${escapeHtml(val)}</span></span>`;
  }

  if (field.type === 'select') {
    return `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-500/15 text-purple-600 dark:text-purple-300">${escapeHtml(val)}</span>`;
  }

  if (field.pk) {
    return `<span class="font-mono font-bold text-purple-600 dark:text-purple-300">#${escapeHtml(val)}</span>`;
  }

  if (val === null || val === undefined || val === '') {
    return '<span class="text-slate-400 italic">NULL</span>';
  }

  return `<span class="max-w-[220px] inline-block truncate align-middle" title="${escapeHtml(val)}">${escapeHtml(val)}</span>`;
}

async function loadActiveTable() {
  const def = adminSchema[activeTable];
  if (!def) return;

  const iconEl = document.getElementById('activeTableIcon');
  const titleEl = document.getElementById('activeTableTitle');
  const descEl = document.getElementById('activeTableDesc');
  const cascadeEl = document.getElementById('activeCascadeNote');
  if (iconEl) iconEl.textContent = def.icon;
  if (titleEl) titleEl.textContent = `${def.label} (${activeTable})`;
  if (descEl) descEl.textContent = def.description;
  if (cascadeEl) cascadeEl.textContent = `⚠️ Cascada: ${def.cascade_note}`;

  const head = document.getElementById('adminTableHead');
  const body = document.getElementById('adminTableBody');
  if (!head || !body) return;

  head.innerHTML = `
    <tr>
      ${def.fields.map((f) => `<th class="py-3 px-3 whitespace-nowrap">${escapeHtml(f.label)}</th>`).join('')}
      <th class="py-3 px-3 text-right whitespace-nowrap">Acciones</th>
    </tr>
  `;

  body.innerHTML = `<tr><td colspan="${def.fields.length + 1}" class="py-8 text-center text-slate-400">Cargando registros desde MySQL...</td></tr>`;

  try {
    const url = apiUrl(
      `api/admin.php?action=list&table=${encodeURIComponent(activeTable)}&page=${currentPage}&limit=${pageSize}&q=${encodeURIComponent(searchQuery)}`
    );
    const res = await apiCall(url);

    currentRows = res.rows || [];
    totalRows = Number(res.total || 0);
    totalPages = Number(res.total_pages || 1);
    if (res.counts) {
      adminCounts = res.counts;
      updateNavCounts(adminCounts);
    }

    const countBadge = document.getElementById('activeTableCount');
    if (countBadge) countBadge.textContent = `${Number(adminCounts[activeTable] ?? totalRows).toLocaleString()} filas`;

    const pagInfo = document.getElementById('paginationInfo');
    if (pagInfo) {
      pagInfo.textContent =
        totalRows > 0
          ? `Mostrando ${(currentPage - 1) * pageSize + 1}–${Math.min(currentPage * pageSize, totalRows)} de ${totalRows.toLocaleString()} registros`
          : 'Sin registros coincidentes';
    }
    const pageNum = document.getElementById('pageNumberLabel');
    if (pageNum) pageNum.textContent = `${currentPage} / ${totalPages}`;
    const prevBtn = document.getElementById('prevPageBtn');
    const nextBtn = document.getElementById('nextPageBtn');
    if (prevBtn) prevBtn.disabled = currentPage <= 1;
    if (nextBtn) nextBtn.disabled = currentPage >= totalPages;

    if (!currentRows.length) {
      body.innerHTML = `<tr><td colspan="${def.fields.length + 1}" class="py-10 text-center text-slate-400">No se encontraron registros en <strong>${escapeHtml(activeTable)}</strong>.</td></tr>`;
      return;
    }

    body.innerHTML = currentRows
      .map(
        (row, idx) => `
        <tr class="hover:bg-purple-500/5 transition">
          ${def.fields.map((f) => `<td class="py-2.5 px-3 whitespace-nowrap">${formatCellValue(row, f)}</td>`).join('')}
          <td class="py-2.5 px-3 text-right whitespace-nowrap">
            <div class="inline-flex items-center gap-1.5">
              <button onclick="openEditModal(${idx})" class="px-2.5 py-1 rounded-lg bg-purple-500/15 hover:bg-purple-500/25 text-purple-700 dark:text-purple-200 font-bold text-[11px] transition">✏️ Editar</button>
              <button onclick="openDeleteModal(${idx})" class="px-2.5 py-1 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 text-rose-600 dark:text-rose-300 font-bold text-[11px] transition">🗑️ Eliminar</button>
            </div>
          </td>
        </tr>
      `
      )
      .join('');
  } catch (err) {
    body.innerHTML = `<tr><td colspan="${def.fields.length + 1}" class="py-8 text-center text-rose-500 font-bold">${escapeHtml(err.message)}</td></tr>`;
  }
}

// =============================================================================
// MODAL CREAR / EDITAR REGISTRO
// =============================================================================
function toDatetimeLocal(mysqlDt) {
  if (!mysqlDt) {
    const now = new Date();
    const pad = (n) => String(n).padStart(2, '0');
    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;
  }
  return String(mysqlDt).replace(' ', 'T').slice(0, 16);
}

function parseMultiIds(raw) {
  if (Array.isArray(raw)) {
    return new Set(raw.map((v) => Number(v)).filter((n) => n > 0));
  }
  if (typeof raw === 'string' && raw.trim() !== '') {
    return new Set(
      raw
        .split(',')
        .map((v) => Number(v.trim()))
        .filter((n) => n > 0)
    );
  }
  return new Set();
}

function buildFormFields(tableDef, rowData = null) {
  const container = document.getElementById('recordFormFields');
  if (!container) return;
  const editableFields = tableDef.fields.filter((f) => !f.readonly);

  container.innerHTML = editableFields
    .map((f) => {
      const currentVal = rowData ? rowData[f.name] : f.default ?? '';
      const reqAttr = f.required ? 'required' : '';
      const fullSpan =
        f.name === 'descripcion' ||
        f.name === 'audio_url' ||
        f.name === 'portada' ||
        f.type === 'image' ||
        f.type === 'audio' ||
        f.type === 'multi_fk'
          ? 'sm:col-span-2'
          : '';

      if (f.type === 'multi_fk') {
        const options = adminLookups[f.fk_table] || [];
        const selectedSet = rowData ? parseMultiIds(rowData[f.name]) : new Set();
        // Por defecto enlaza el primer género al crear un artista (o si no tiene ninguno)
        if (selectedSet.size === 0 && options.length > 0) {
          selectedSet.add(Number(options[0].id));
        }

        return `
          <div class="${fullSpan} p-3.5 rounded-2xl bg-purple-500/10 border border-purple-500/25 space-y-2">
            <div class="flex items-center justify-between gap-2">
              <label class="font-bold">${escapeHtml(f.label)}${f.required ? ' *' : ''}</label>
              <span class="text-[10px] font-semibold text-purple-600 dark:text-purple-300">Enlace automático en artistas_has_generos</span>
            </div>
            ${
              options.length
                ? `<div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    ${options
                      .map((opt) => {
                        const checked = selectedSet.has(Number(opt.id)) ? 'checked' : '';
                        return `
                          <label class="flex items-center gap-2 px-2.5 py-2 rounded-xl bg-white dark:bg-[#0E0C17] border border-purple-500/25 hover:border-purple-500 cursor-pointer transition">
                            <input type="checkbox" name="${f.name}[]" value="${opt.id}" ${checked} class="accent-purple-600 w-4 h-4 shrink-0" />
                            <span class="font-semibold text-[11px] truncate">${escapeHtml(opt.label)}</span>
                          </label>
                        `;
                      })
                      .join('')}
                  </div>`
                : '<p class="text-[11px] text-amber-600 dark:text-amber-300">No hay géneros registrados todavía. Crea un género primero.</p>'
            }
            <p class="text-[10px] text-slate-500 dark:text-slate-400">Al guardar el artista, los géneros seleccionados se guardarán automáticamente en la relación <code class="font-mono">artistas_has_generos</code>.</p>
          </div>
        `;
      }

      if (f.type === 'boolean') {
        const checked = Number(currentVal) === 1 ? 'checked' : '';
        return `
          <label class="flex items-center gap-2.5 p-3 rounded-xl bg-purple-500/10 border border-purple-500/25 cursor-pointer ${fullSpan}">
            <input type="checkbox" name="${f.name}" ${checked} class="accent-purple-600 w-4 h-4" />
            <span class="font-bold">${escapeHtml(f.label)}</span>
          </label>
        `;
      }

      if (f.type === 'fk') {
        const options = adminLookups[f.fk_table] || [];
        const selectedId = Number(currentVal || (options[0]?.id ?? 0));
        return `
          <div class="${fullSpan}">
            <label class="block font-bold mb-1">${escapeHtml(f.label)}${f.required ? ' *' : ''}</label>
            <select name="${f.name}" ${reqAttr} class="w-full px-3 py-2 rounded-xl bg-purple-500/10 border border-purple-500/30 outline-none focus:border-purple-500">
              ${options
                .map(
                  (opt) =>
                    `<option value="${opt.id}" ${opt.id === selectedId ? 'selected' : ''} class="text-slate-900">${escapeHtml(opt.label)} (#${opt.id})</option>`
                )
                .join('')}
            </select>
          </div>
        `;
      }

      if (f.type === 'select') {
        return `
          <div class="${fullSpan}">
            <label class="block font-bold mb-1">${escapeHtml(f.label)}${f.required ? ' *' : ''}</label>
            <select name="${f.name}" ${reqAttr} class="w-full px-3 py-2 rounded-xl bg-purple-500/10 border border-purple-500/30 outline-none focus:border-purple-500">
              ${f.options
                .map(
                  (opt) =>
                    `<option value="${escapeHtml(opt)}" ${String(currentVal) === opt ? 'selected' : ''} class="text-slate-900">${escapeHtml(opt)}</option>`
                )
                .join('')}
            </select>
          </div>
        `;
      }

      if (f.type === 'color') {
        const hex = /^#[0-9a-fA-F]{6}$/.test(String(currentVal)) ? currentVal : '#8B5CF6';
        return `
          <div class="${fullSpan}">
            <label class="block font-bold mb-1">${escapeHtml(f.label)} *</label>
            <div class="flex items-center gap-2">
              <input type="color" name="${f.name}" value="${escapeHtml(hex)}" class="w-12 h-9 rounded-lg border border-purple-500/30 bg-transparent cursor-pointer" />
              <span class="font-mono text-slate-500 dark:text-slate-400">Selector de color</span>
            </div>
          </div>
        `;
      }

      if (f.type === 'datetime') {
        const dtVal = toDatetimeLocal(rowData ? rowData[f.name] : null);
        return `
          <div class="${fullSpan}">
            <label class="block font-bold mb-1">${escapeHtml(f.label)}${f.required ? ' *' : ''}</label>
            <input type="datetime-local" name="${f.name}" value="${escapeHtml(dtVal)}" ${reqAttr}
              class="w-full px-3 py-2 rounded-xl bg-purple-500/10 border border-purple-500/30 outline-none focus:border-purple-500" />
          </div>
        `;
      }

      if (f.type === 'image') {
        const valStr = currentVal ? String(currentVal) : '';
        const previewSrc = mediaUrl(valStr);
        return `
          <div class="${fullSpan} p-3 rounded-2xl bg-purple-500/10 border border-purple-500/25 space-y-2">
            <label class="block font-bold">${escapeHtml(f.label)}</label>
            <div class="flex items-center gap-3">
              <div class="w-14 h-14 rounded-xl bg-purple-900/40 overflow-hidden flex items-center justify-center shrink-0 border border-purple-500/30">
                <img id="adminCoverPreview" src="${escapeHtml(previewSrc)}" alt="" class="${valStr ? '' : 'hidden'} w-full h-full object-cover" onerror="this.classList.add('hidden')" />
                <span class="${valStr ? 'hidden' : ''} text-xl">💿</span>
              </div>
              <div class="flex-1 space-y-1.5">
                <input type="text" name="${f.name}" value="${escapeHtml(valStr)}" maxlength="${f.maxlength || 255}" placeholder="https://... o uploads/covers/..."
                  oninput="onAdminCoverUrlInput(this.value)"
                  class="w-full px-3 py-2 rounded-xl bg-white dark:bg-[#0E0C17] border border-purple-500/30 outline-none text-xs" />
                <div class="flex items-center gap-2">
                  <label class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-purple-600 hover:bg-purple-500 text-white font-bold cursor-pointer text-[11px]">
                    <span>📁 Subir imagen</span>
                    <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" onchange="uploadAdminFile(this, 'cover', '${f.name}')" class="hidden" />
                  </label>
                  <span id="adminUploadStatus_${f.name}" class="text-[10px] text-slate-500 dark:text-slate-400">Se guarda en uploads/covers/</span>
                </div>
              </div>
            </div>
          </div>
        `;
      }

      if (f.type === 'audio') {
        const valStr = currentVal ? String(currentVal) : '';
        return `
          <div class="${fullSpan} p-3 rounded-2xl bg-purple-500/10 border border-purple-500/25 space-y-2">
            <label class="block font-bold">${escapeHtml(f.label)}</label>
            <input type="text" name="${f.name}" value="${escapeHtml(valStr)}" maxlength="${f.maxlength || 255}" placeholder="Pega URL de YouTube (https://youtu.be/...) o sube un MP3"
              class="w-full px-3 py-2 rounded-xl bg-white dark:bg-[#0E0C17] border border-purple-500/30 outline-none text-xs" />
            <div class="flex flex-wrap items-center gap-2">
              <label class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-fuchsia-600 hover:bg-fuchsia-500 text-white font-bold cursor-pointer text-[11px]">
                <span>📁 Subir MP3</span>
                <input type="file" accept=".mp3,audio/mpeg" onchange="uploadAdminFile(this, 'audio', '${f.name}')" class="hidden" />
              </label>
              <span id="adminUploadStatus_${f.name}" class="text-[10px] text-slate-500 dark:text-slate-400">Almacena en uploads/audio/ o reproduce YouTube</span>
            </div>
          </div>
        `;
      }

      if (f.type === 'time') {
        const tVal = currentVal || '00:03:00';
        return `
          <div class="${fullSpan}">
            <label class="block font-bold mb-1">${escapeHtml(f.label)}${f.required ? ' *' : ''}</label>
            <input type="text" name="${f.name}" value="${escapeHtml(tVal)}" placeholder="HH:MM:SS" pattern="^\\d{1,3}:\\d{2}(:\\d{2})?$" ${reqAttr}
              class="w-full px-3 py-2 rounded-xl bg-purple-500/10 border border-purple-500/30 outline-none focus:border-purple-500 font-mono" />
          </div>
        `;
      }

      if (f.type === 'date') {
        const dVal = currentVal ? String(currentVal).slice(0, 10) : new Date().toISOString().slice(0, 10);
        return `
          <div class="${fullSpan}">
            <label class="block font-bold mb-1">${escapeHtml(f.label)}${f.required ? ' *' : ''}</label>
            <input type="date" name="${f.name}" value="${escapeHtml(dVal)}" ${reqAttr}
              class="w-full px-3 py-2 rounded-xl bg-purple-500/10 border border-purple-500/30 outline-none focus:border-purple-500" />
          </div>
        `;
      }

      if (f.type === 'number') {
        const minAttr = f.min !== undefined ? `min="${f.min}"` : '';
        const maxAttr = f.max !== undefined ? `max="${f.max}"` : '';
        return `
          <div class="${fullSpan}">
            <label class="block font-bold mb-1">${escapeHtml(f.label)}${f.required ? ' *' : ''}</label>
            <input type="number" name="${f.name}" value="${escapeHtml(currentVal ?? '')}" ${minAttr} ${maxAttr} ${reqAttr}
              class="w-full px-3 py-2 rounded-xl bg-purple-500/10 border border-purple-500/30 outline-none focus:border-purple-500" />
          </div>
        `;
      }

      const maxLenAttr = f.maxlength ? `maxlength="${f.maxlength}"` : '';
      return `
        <div class="${fullSpan}">
          <label class="block font-bold mb-1">${escapeHtml(f.label)}${f.required ? ' *' : ''}</label>
          <input type="text" name="${f.name}" value="${escapeHtml(currentVal ?? '')}" ${maxLenAttr} ${reqAttr}
            class="w-full px-3 py-2 rounded-xl bg-purple-500/10 border border-purple-500/30 outline-none focus:border-purple-500" />
        </div>
      `;
    })
    .join('');
}

function openCreateModal() {
  const def = adminSchema[activeTable];
  if (!def) return;
  modalMode = 'create';
  editingPk = null;

  document.getElementById('recordModalBadge').textContent = `INSERT INTO ${activeTable}`;
  document.getElementById('recordModalTitle').textContent = `Nuevo ${def.singular}`;
  document.getElementById('recordSubmitBtn').textContent = 'Crear registro';
  document.getElementById('recordFormError').classList.add('hidden');

  buildFormFields(def, null);
  document.getElementById('recordModal').classList.remove('hidden');
}

function openEditModal(rowIdx) {
  const def = adminSchema[activeTable];
  const row = currentRows[rowIdx];
  if (!def || !row) return;

  modalMode = 'edit';
  editingPk = extractPk(row, def);

  const pkText = def.pk.map((k) => `${k}=${editingPk[k]}`).join(', ');
  document.getElementById('recordModalBadge').textContent = `UPDATE ${activeTable} (${pkText})`;
  document.getElementById('recordModalTitle').textContent = `Editar ${def.singular}`;
  document.getElementById('recordSubmitBtn').textContent = 'Guardar cambios';
  document.getElementById('recordFormError').classList.add('hidden');

  buildFormFields(def, row);
  document.getElementById('recordModal').classList.remove('hidden');
}

function onAdminCoverUrlInput(url) {
  const img = document.getElementById('adminCoverPreview');
  if (!img) return;
  const clean = String(url || '').trim();
  const fallback = img.nextElementSibling;
  if (clean) {
    img.src = mediaUrl(clean);
    img.classList.remove('hidden');
    if (fallback) fallback.classList.add('hidden');
  } else {
    img.classList.add('hidden');
    if (fallback) fallback.classList.remove('hidden');
  }
}

async function uploadAdminFile(fileInput, type, fieldName) {
  const file = fileInput.files?.[0];
  if (!file) return;
  const statusEl = document.getElementById(`adminUploadStatus_${fieldName}`);
  if (statusEl) statusEl.textContent = 'Subiendo...';

  // Auto-detectar duración de MP3 si existe el campo duracion en el formulario
  if (type === 'audio') {
    try {
      const form = document.getElementById('recordForm');
      const durInput = form?.elements?.['duracion'];
      if (durInput) {
        const tmpUrl = URL.createObjectURL(file);
        const probe = new Audio(tmpUrl);
        probe.addEventListener('loadedmetadata', () => {
          if (probe.duration && isFinite(probe.duration)) {
            const total = Math.round(probe.duration);
            const h = Math.floor(total / 3600);
            const m = Math.floor((total % 3600) / 60);
            const s = total % 60;
            durInput.value = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
          }
          URL.revokeObjectURL(tmpUrl);
        });
      }
    } catch (_) {}
  }

  try {
    const fd = new FormData();
    fd.append('type', type);
    fd.append('file', file);
    const res = await fetch(apiUrl('api/upload.php'), { method: 'POST', body: fd });
    const data = await res.json();
    if (!res.ok || data.ok === false) {
      throw new Error(data.error || `Error HTTP ${res.status}`);
    }

    const form = document.getElementById('recordForm');
    if (form && form.elements[fieldName]) {
      form.elements[fieldName].value = data.path;
    }
    if (type === 'cover') onAdminCoverUrlInput(data.path);
    if (statusEl) statusEl.textContent = `✓ Guardado: ${data.path}`;
    showToast(`✅ ${data.mensaje}`);
  } catch (err) {
    if (statusEl) statusEl.textContent = `⚠️ ${err.message}`;
    showToast(`⚠️ ${err.message}`);
  } finally {
    fileInput.value = '';
  }
}

function closeRecordModal() {
  const modal = document.getElementById('recordModal');
  if (modal) modal.classList.add('hidden');
}

async function submitRecordForm(e) {
  e.preventDefault();
  const def = adminSchema[activeTable];
  const form = document.getElementById('recordForm');
  const errBox = document.getElementById('recordFormError');
  errBox.classList.add('hidden');

  const data = {};
  for (const f of def.fields.filter((fld) => !fld.readonly)) {
    if (f.type === 'multi_fk') {
      const checked = Array.from(form.querySelectorAll(`input[name="${f.name}[]"]:checked`))
        .map((cb) => Number(cb.value))
        .filter((n) => n > 0);
      if (f.required && checked.length === 0) {
        errBox.textContent = `Debes seleccionar al menos una opción en "${f.label}".`;
        errBox.classList.remove('hidden');
        return;
      }
      data[f.name] = checked;
      continue;
    }

    const el = form.elements[f.name];
    if (!el) continue;
    if (f.type === 'boolean') {
      data[f.name] = el.checked ? 1 : 0;
    } else {
      data[f.name] = el.value;
    }
  }

  try {
    const payload =
      modalMode === 'create'
        ? { table: activeTable, data }
        : { table: activeTable, pk: editingPk, data };

    const res = await apiCall(apiUrl('api/admin.php'), {
      method: modalMode === 'create' ? 'POST' : 'PUT',
      body: JSON.stringify(payload),
    });

    if (res.counts) {
      adminCounts = res.counts;
      updateNavCounts(adminCounts);
    }
    if (res.lookups) adminLookups = res.lookups;

    closeRecordModal();
    await loadActiveTable();
    showToast(`✅ ${res.mensaje}`);
  } catch (err) {
    errBox.textContent = err.message;
    errBox.classList.remove('hidden');
  }
}

// =============================================================================
// MODAL ELIMINACIÓN EN CASCADA CON VISTA PREVIA DE IMPACTO
// =============================================================================
async function openDeleteModal(rowIdx) {
  const def = adminSchema[activeTable];
  const row = currentRows[rowIdx];
  if (!def || !row) return;

  pendingDeletePk = extractPk(row, def);
  const pkSummary = def.pk.map((k) => `${k} = #${pendingDeletePk[k]}`).join(' • ');
  const nameHint =
    row.nombre || row.titulo || row.nombre_usuario || row._cancion_label || row._artista_label || '';

  document.getElementById('deleteTargetSummary').textContent = nameHint
    ? `¿Eliminar "${nameHint}" de la tabla ${activeTable}? (${pkSummary})`
    : `¿Eliminar registro de ${activeTable}? (${pkSummary})`;

  const impactBox = document.getElementById('cascadeImpactBox');
  impactBox.innerHTML = '<p class="font-bold text-rose-600 dark:text-rose-300">Consultando registros dependientes en MySQL...</p>';
  document.getElementById('deleteModal').classList.remove('hidden');

  try {
    const url = apiUrl(
      `api/admin.php?action=cascade_preview&table=${encodeURIComponent(activeTable)}&pk=${encodeURIComponent(JSON.stringify(pendingDeletePk))}`
    );
    const res = await apiCall(url);
    const items = res.impact || [];

    if (!items.length) {
      impactBox.innerHTML = `
        <p class="font-bold text-emerald-600 dark:text-emerald-300">✓ Sin registros hijos dependientes</p>
        <p class="text-slate-600 dark:text-slate-300">${escapeHtml(res.cascade_note)}</p>
      `;
    } else {
      impactBox.innerHTML = `
        <p class="font-extrabold text-rose-600 dark:text-rose-300">⚠️ Eliminación en cascada afectará ${Number(res.total_cascade).toLocaleString()} registros dependientes:</p>
        <ul class="space-y-1 pt-1">
          ${items
            .map(
              (it) => `
            <li class="flex items-center justify-between bg-black/10 dark:bg-black/30 px-2.5 py-1.5 rounded-lg">
              <span class="font-semibold">${escapeHtml(it.label)} <span class="font-mono text-[10px] opacity-75">(${escapeHtml(it.table)})</span></span>
              <span class="font-extrabold text-rose-600 dark:text-rose-300">-${Number(it.count).toLocaleString()}</span>
            </li>
          `
            )
            .join('')}
        </ul>
      `;
    }
  } catch (err) {
    impactBox.innerHTML = `<p class="text-rose-500 font-bold">${escapeHtml(err.message)}</p>`;
  }
}

function closeDeleteModal() {
  pendingDeletePk = null;
  const modal = document.getElementById('deleteModal');
  if (modal) modal.classList.add('hidden');
}

async function confirmDeleteRecord() {
  if (!pendingDeletePk) return;
  const btn = document.getElementById('confirmDeleteBtn');
  btn.disabled = true;

  try {
    const res = await apiCall(apiUrl('api/admin.php'), {
      method: 'DELETE',
      body: JSON.stringify({
        table: activeTable,
        pk: pendingDeletePk,
      }),
    });

    if (res.counts) {
      adminCounts = res.counts;
      updateNavCounts(adminCounts);
    }
    if (res.lookups) adminLookups = res.lookups;

    closeDeleteModal();
    await loadActiveTable();
    showToast(`🗑️ ${res.mensaje}`);
  } catch (err) {
    showToast(`⚠️ ${err.message}`);
  } finally {
    btn.disabled = false;
  }
}

// =============================================================================
// INICIALIZACIÓN
// =============================================================================
async function initAdmin() {
  restoreTheme();

  if (ADMIN_MODE === 'dashboard') {
    await loadAdminDashboard();
    return;
  }

  try {
    const meta = await apiCall(apiUrl('api/admin.php?action=meta'));
    adminSchema = meta.schema || {};
    adminCounts = meta.counts || {};
    adminLookups = meta.lookups || {};

    if (ADMIN_TABLE && adminSchema[ADMIN_TABLE]) {
      activeTable = ADMIN_TABLE;
    }

    updateNavCounts(adminCounts);
    await loadActiveTable();

    // Soporte para enlaces rápidos del Dashboard (?create=1)
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('create') === '1') {
      openCreateModal();
      urlParams.delete('create');
      const nextUrl = urlParams.toString()
        ? `${window.location.pathname}?${urlParams.toString()}`
        : window.location.pathname;
      window.history.replaceState({}, '', nextUrl);
    }
  } catch (err) {
    showToast(`⚠️ Error conectando con MySQL: ${err.message}`);
  }
}

window.addEventListener('DOMContentLoaded', initAdmin);
