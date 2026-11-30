// =============================================================================
// SoundSync — Cliente Frontend UCG_AppMusical (db.sql, 7 Tablas)
// - Sincronización total de vistas por usuario activo
// - Portadas de álbum (subida local en uploads/covers/ o URL) + emoji opcional
// - Reproducción real de MP3 local/remoto y audio de videos de YouTube
// =============================================================================

const APP_BASE = window.APP_BASE || '';
const CURRENT_PAGE = window.CURRENT_PAGE || 'home';

function apiUrl(relPath) {
  return `${APP_BASE}/${String(relPath).replace(/^\/+/, '')}`;
}

function pageUrl(relPath) {
  const clean = String(relPath).replace(/^\/+/, '');
  return clean ? `${APP_BASE}/${clean}` : `${APP_BASE}/`;
}

function mediaUrl(path) {
  if (!path) return '';
  const str = String(path).trim();
  if (/^(?:https?:|data:|blob:|\/)/i.test(str)) return str;
  return `${APP_BASE}/${str.replace(/^\/+/, '')}`;
}

let currentSong = {
  id: 1,
  id_cancion: 1,
  titulo: 'FULANITO',
  artista: 'Becky G',
  id_artista: 1,
  album: 'ESQUEMAS',
  id_album: 1,
  portada: null,
  duracion: 158,
  emoji: '💜',
  audio_url: null,
};

let currentQueue = [];
let currentPlaybackId = null;
let isPlaying = false;
let isRepeat = false;
let isShuffle = false;
let progressPercent = 35;
let progressInterval = null;

// Estado de reproducción YouTube IFrame API
let ytApiReady = false;
let ytPlayer = null;
let pendingYouTubeId = null;
let activePlaybackMode = 'simulated'; // 'mp3' | 'youtube' | 'simulated'

// Usuario seleccionado globalmente: 0 = Todos los usuarios, > 0 = id_usuario específico
let activeUserId = 0;
let cachedGeneros = [];
let cachedUsuarios = [];
let cachedHome = null;
let cachedCatalog = null;
let cachedStats = null;

let currentTab = CURRENT_PAGE;
let currentStatsPeriod = 'all';
let currentWrappedSlide = 0;
let activeCollectionContext = null; // { type: 'album'|'genre', id: number, songs: [] }
let editingCoverAlbumId = null;
let searchDebounceTimer = null;

// =============================================================================
// UTILIDADES, MEDIA Y CLIENTE API
// =============================================================================
function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function formatDuration(sec) {
  const sTotal = Math.max(0, Math.floor(Number(sec) || 0));
  const m = Math.floor(sTotal / 60);
  const s = sTotal % 60;
  return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
}

function formatMinutes(totalSec) {
  const sec = Math.max(0, Number(totalSec) || 0);
  const mins = Math.round(sec / 60);
  const hrs = (sec / 3600).toFixed(1);
  return `${mins.toLocaleString()} min (${hrs} h)`;
}

function showToast(msg) {
  const box = document.getElementById('toastBox');
  if (!box) return;
  box.textContent = msg;
  box.classList.remove('hidden');
  clearTimeout(box._timer);
  box._timer = setTimeout(() => box.classList.add('hidden'), 2800);
}

async function apiRequest(url, options = {}) {
  const resolvedUrl = /^(?:https?:|\/)/i.test(url) ? url : apiUrl(url);
  const res = await fetch(resolvedUrl, {
    headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
    ...options,
  });
  const data = await res.json().catch(() => ({ ok: false, error: 'Respuesta JSON inválida del servidor.' }));
  if (!res.ok || data.ok === false) {
    throw new Error(data.error || `Error HTTP ${res.status}`);
  }
  return data;
}

async function uploadMediaFile(file, type) {
  const fd = new FormData();
  fd.append('type', type);
  fd.append('file', file);
  const res = await fetch(apiUrl('api/upload.php'), { method: 'POST', body: fd });
  const data = await res.json().catch(() => ({ ok: false, error: 'Error al subir archivo.' }));
  if (!res.ok || data.ok === false) {
    throw new Error(data.error || `Error HTTP ${res.status}`);
  }
  return data;
}

function extractYouTubeId(url) {
  if (!url) return null;
  const str = String(url).trim();
  const patterns = [
    /(?:youtube\.com\/watch\?.*v=|youtu\.be\/|youtube\.com\/embed\/|youtube\.com\/shorts\/|music\.youtube\.com\/watch\?.*v=)([a-zA-Z0-9_-]{11})/,
  ];
  for (const re of patterns) {
    const m = str.match(re);
    if (m && m[1]) return m[1];
  }
  return null;
}

function getAudioKind(url) {
  if (!url || !String(url).trim()) return 'simulated';
  if (extractYouTubeId(url)) return 'youtube';
  return 'mp3';
}

function getFallbackEmoji(emoji, defaultIcon = '🎵') {
  const e = String(emoji ?? '').trim();
  return e !== '' ? e : defaultIcon;
}

/**
 * Renderiza el contenido visual de una portada (imagen si existe, o emoji opcional).
 */
function renderCoverInner(portada, emoji, defaultIcon = '🎵', textSizeClass = 'text-lg') {
  const fb = escapeHtml(getFallbackEmoji(emoji, defaultIcon));
  if (portada && String(portada).trim() !== '') {
    const src = mediaUrl(portada);
    return `
      <img src="${escapeHtml(src)}" alt="Portada" class="w-full h-full object-cover"
        onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');" />
      <span class="hidden ${textSizeClass} w-full h-full items-center justify-center flex">${fb}</span>
    `;
  }
  return `<span class="${textSizeClass}">${fb}</span>`;
}

function getAudioBadgeHtml(audioUrl) {
  const kind = getAudioKind(audioUrl);
  if (kind === 'youtube') {
    return '<span class="text-[9px] font-extrabold px-1.5 py-0.5 rounded bg-red-500/20 text-red-500 dark:text-red-300">YT</span>';
  }
  if (kind === 'mp3') {
    return '<span class="text-[9px] font-extrabold px-1.5 py-0.5 rounded bg-emerald-500/20 text-emerald-600 dark:text-emerald-300">MP3</span>';
  }
  return '';
}

function getEffectivePlaybackUserId() {
  if (activeUserId > 0) return activeUserId;
  return cachedUsuarios[0]?.id_usuario || 1;
}

// =============================================================================
// YOUTUBE IFRAME PLAYER API (AUDIO DE VIDEOS DE YOUTUBE)
// =============================================================================
window.onYouTubeIframeAPIReady = function () {
  ytApiReady = true;
  if (pendingYouTubeId) {
    const vid = pendingYouTubeId;
    pendingYouTubeId = null;
    loadAndPlayYouTube(vid);
  }
};

function stopYouTubePlayer() {
  pendingYouTubeId = null;
  if (ytPlayer && typeof ytPlayer.stopVideo === 'function') {
    try {
      ytPlayer.stopVideo();
    } catch (_) {}
  }
}

function loadAndPlayYouTube(videoId) {
  if (!ytApiReady || typeof YT === 'undefined' || !YT.Player) {
    pendingYouTubeId = videoId;
    return;
  }

  if (ytPlayer && typeof ytPlayer.loadVideoById === 'function') {
    try {
      ytPlayer.loadVideoById(videoId);
      ytPlayer.playVideo();
      return;
    } catch (_) {}
  }

  ytPlayer = new YT.Player('ytPlayerFrame', {
    height: '1',
    width: '1',
    videoId,
    playerVars: {
      autoplay: 1,
      controls: 0,
      disablekb: 1,
      fs: 0,
      playsinline: 1,
      rel: 0,
    },
    events: {
      onReady: (ev) => {
        try {
          ev.target.setVolume(100);
          ev.target.playVideo();
        } catch (_) {}
      },
      onStateChange: (ev) => {
        if (activePlaybackMode !== 'youtube') return;
        if (ev.data === YT.PlayerState.PLAYING) {
          isPlaying = true;
          const dur = Math.floor(ytPlayer.getDuration() || 0);
          if (dur > 0) currentSong.duracion = dur;
          updatePlayerUI();
        } else if (ev.data === YT.PlayerState.PAUSED) {
          isPlaying = false;
          updatePlayerUI();
        } else if (ev.data === YT.PlayerState.ENDED) {
          if (isRepeat) {
            progressPercent = 0;
            flushCurrentPlayback(true);
            ytPlayer.seekTo(0, true);
            ytPlayer.playVideo();
          } else {
            flushCurrentPlayback(true);
            playNextSong();
          }
        }
      },
      onError: () => {
        if (activePlaybackMode === 'youtube') {
          activePlaybackMode = 'simulated';
          const lbl = document.getElementById('playerModeLabel');
          if (lbl) lbl.textContent = 'Reproduciendo (Simulado)';
          showToast('⚠️ Este video de YouTube bloquea reproducción embebida; cambiando a modo simulado.');
        }
      },
    },
  });
}

// =============================================================================
// TEMA CLARO / OSCURO Y NAVEGACIÓN
// =============================================================================
function toggleTheme() {
  const isDark = document.documentElement.classList.toggle('dark');
  document.getElementById('themeIcon').textContent = isDark ? '☀️' : '🌙';
  document.getElementById('themeLabel').textContent = isDark ? 'Modo Claro' : 'Modo Oscuro';
  try {
    localStorage.setItem('soundsync_theme', isDark ? 'dark' : 'light');
  } catch (_) {}

  const statsView = document.getElementById('view-stats');
  if (statsView && !statsView.classList.contains('hidden')) {
    renderCharts();
  }
}

function restorePreferences() {
  try {
    if (localStorage.getItem('soundsync_theme') === 'light') {
      document.documentElement.classList.remove('dark');
      document.getElementById('themeIcon').textContent = '🌙';
      document.getElementById('themeLabel').textContent = 'Modo Oscuro';
    }
    const saved = localStorage.getItem('soundsync_user_id');
    if (saved !== null && !isNaN(Number(saved))) {
      activeUserId = Math.max(0, Number(saved));
    }
  } catch (_) {}
}

function switchTab(tab) {
  const routes = {
    home: '',
    catalog: 'catalogo',
    stats: 'estadisticas',
    users: 'usuarios',
  };
  if (tab in routes) {
    window.location.href = pageUrl(routes[tab]);
  }
}

function refreshActiveTabData() {
  if (CURRENT_PAGE === 'home') refreshHomeFromApi();
  if (CURRENT_PAGE === 'catalog') {
    loadCatalogView();
    const artSec = document.getElementById('catalogArtistsSection');
    if (artSec && !artSec.classList.contains('hidden')) {
      renderArtistsDirectory();
    }
    const detailPanel = document.getElementById('collectionDetailPanel');
    if (activeCollectionContext && detailPanel && !detailPanel.classList.contains('hidden')) {
      if (activeCollectionContext.type === 'album') openAlbumDetail(activeCollectionContext.id);
      if (activeCollectionContext.type === 'genre') openGenreDetail(activeCollectionContext.id);
    }
  }
  if (CURRENT_PAGE === 'stats') renderStatsDashboard();
  if (CURRENT_PAGE === 'users') loadUsersView();
}

// =============================================================================
// SINCRONIZACIÓN GLOBAL POR USUARIO (TABLA usuarios)
// =============================================================================
function syncUserSelects() {
  const headerSelect = document.getElementById('activeUserSelect');
  const statsSelect = document.getElementById('statsUserFilter');

  if (activeUserId > 0 && !cachedUsuarios.some((u) => u.id_usuario === activeUserId)) {
    activeUserId = 0;
  }

  const optionsHtml =
    `<option value="0" ${activeUserId === 0 ? 'selected' : ''} class="text-slate-900">👥 Todos los usuarios</option>` +
    cachedUsuarios
      .map(
        (u) =>
          `<option value="${u.id_usuario}" ${u.id_usuario === activeUserId ? 'selected' : ''} class="text-slate-900">👤 ${escapeHtml(u.nombre_usuario)}</option>`
      )
      .join('');

  if (headerSelect) headerSelect.innerHTML = optionsHtml;
  if (statsSelect) statsSelect.innerHTML = optionsHtml;
}

function setGlobalActiveUser(newUserId, showFeedback = true) {
  activeUserId = Math.max(0, Number(newUserId) || 0);
  try {
    localStorage.setItem('soundsync_user_id', String(activeUserId));
  } catch (_) {}
  syncUserSelects();
  refreshActiveTabData();

  if (showFeedback) {
    const user = cachedUsuarios.find((u) => u.id_usuario === activeUserId);
    showToast(
      user
        ? `👤 Datos actualizados para: ${user.nombre_usuario}`
        : '👥 Mostrando datos globales de todos los usuarios'
    );
  }
}

function onActiveUserChange(val) {
  setGlobalActiveUser(val, true);
}

function setStatsUser(val) {
  setGlobalActiveUser(val, true);
}

// =============================================================================
// BUSCADOR GLOBAL
// =============================================================================
function clearSearch() {
  document.getElementById('searchInput').value = '';
  document.getElementById('clearSearchBtn').classList.add('hidden');
  document.getElementById('searchDropdown').classList.add('hidden');
}

function handleSearch(query) {
  const q = query.trim();
  document.getElementById('clearSearchBtn').classList.toggle('hidden', !q);
  if (!q) {
    document.getElementById('searchDropdown').classList.add('hidden');
    return;
  }
  clearTimeout(searchDebounceTimer);
  searchDebounceTimer = setTimeout(() => executeSearch(q), 180);
}

async function executeSearch(q) {
  const dropdown = document.getElementById('searchDropdown');
  const resSec = document.getElementById('searchResultsSection');
  dropdown.classList.remove('hidden');

  try {
    const res = await apiRequest(`api/search.php?q=${encodeURIComponent(q)}&user_id=${activeUserId}`);
    const genres = res.genres || [];
    const albums = res.albums || [];
    const artists = res.artists || [];
    const songs = res.songs || [];

    let html = '';
    if (genres.length) {
      html +=
        `<div><p class="text-[11px] font-bold uppercase text-purple-500 mb-2">Géneros (${genres.length})</p><div class="flex flex-wrap gap-2">` +
        genres
          .map(
            (g) =>
              `<button onclick="openGenreFromAnywhere(${g.id_genero})" style="background:${escapeHtml(g.color_hex)}" class="px-3 py-1.5 rounded-xl text-white text-xs font-bold shadow-sm">🎸 ${escapeHtml(g.nombre)}</button>`
          )
          .join('') +
        `</div></div>`;
    }
    if (albums.length) {
      html +=
        `<div><p class="text-[11px] font-bold uppercase text-purple-500 mb-2">Álbumes (${albums.length})</p><div class="flex flex-wrap gap-2">` +
        albums
          .map(
            (al) =>
              `<button onclick="openAlbumFromAnywhere(${al.id_album})" class="px-3 py-1.5 rounded-xl bg-purple-600 text-white text-xs font-bold">💿 ${escapeHtml(al.nombre)} — ${escapeHtml(al.artista_nombre)}</button>`
          )
          .join('') +
        `</div></div>`;
    }
    if (artists.length) {
      html +=
        `<div><p class="text-[11px] font-bold uppercase text-purple-500 mb-2">Artistas (${artists.length})</p><div class="flex flex-wrap gap-2">` +
        artists
          .map(
            (a) =>
              `<button onclick="openArtistModal(${a.id_artista})" class="px-3 py-1.5 rounded-xl bg-purple-500/15 text-purple-700 dark:text-purple-200 border border-purple-500/30 text-xs font-bold">👤 ${escapeHtml(a.nombre)}</button>`
          )
          .join('') +
        `</div></div>`;
    }
    if (songs.length) {
      html +=
        `<div><p class="text-[11px] font-bold uppercase text-purple-500 mb-2">Canciones (${songs.length})</p><div class="space-y-1.5">` +
        songs.map((s) => renderCompactSongRow(s)).join('') +
        `</div></div>`;
    }
    if (!html) {
      html = `<p class="text-xs text-slate-500 text-center py-4">No se encontraron coincidencias para "${escapeHtml(q)}".</p>`;
    }
    resSec.innerHTML = html;
  } catch (err) {
    resSec.innerHTML = `<p class="text-xs text-rose-500 text-center py-4">${escapeHtml(err.message)}</p>`;
  }
}

// =============================================================================
// VISTA 1: INICIO (FILTRADA POR USUARIO + PORTADAS)
// =============================================================================
function renderCompactSongRow(song, rank = null) {
  const plays = Number(song.reproducciones ?? 0);
  const isCurrent = currentSong && currentSong.id === song.id;
  return `
    <div class="flex items-center justify-between gap-2.5 p-2.5 rounded-2xl bg-white dark:bg-[#14121E] border ${isCurrent ? 'border-purple-500 ring-1 ring-purple-500/40' : 'border-purple-100 dark:border-purple-900/40'} hover:border-purple-500/70 transition group">
      <div onclick="playSong(${song.id})" class="flex items-center gap-3 flex-1 min-w-0 cursor-pointer">
        <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-purple-600 to-indigo-900 flex items-center justify-center text-white shrink-0 relative shadow overflow-hidden">
          ${rank ? `<span class="absolute top-0.5 left-0.5 z-10 w-4 h-4 rounded-full bg-fuchsia-500 text-[9px] font-extrabold flex items-center justify-center shadow">${rank}</span>` : ''}
          ${renderCoverInner(song.portada, song.emoji, '🎵', 'text-lg')}
        </div>
        <div class="min-w-0">
          <div class="flex items-center gap-1.5">
            <p class="font-bold text-sm truncate ${isCurrent ? 'text-purple-600 dark:text-purple-300' : 'group-hover:text-purple-500'} transition">${escapeHtml(song.titulo)}</p>
            ${getAudioBadgeHtml(song.audio_url)}
          </div>
          <p class="text-xs text-slate-500 dark:text-slate-400 truncate">${escapeHtml(song.artista)} • <span class="text-purple-600 dark:text-purple-300 font-semibold">${plays} repr.</span></p>
        </div>
      </div>
      <div class="flex items-center gap-1 shrink-0">
        <span class="text-[11px] font-mono text-slate-400 hidden sm:inline">${formatDuration(song.duracion)}</span>
        <button onclick="openSongDetailModal(${song.id})" title="Ficha relacional BDDR" class="p-1.5 rounded-lg text-xs text-slate-400 hover:text-purple-400">⋮</button>
      </div>
    </div>
  `;
}

function renderHome() {
  if (!cachedHome || !document.getElementById('homeTop11Grid')) return;
  const { top11 = [], generos = [], featuredAlbums = [], fav2025 = [], classics = [] } = cachedHome;

  document.getElementById('homeTop11Grid').innerHTML = top11.length
    ? top11.map((s, idx) => renderCompactSongRow(s, idx + 1)).join('')
    : '<p class="text-xs text-slate-500 col-span-full py-3">Este usuario aún no tiene reproducciones en 2026.</p>';

  document.getElementById('homeGenresCarousel').innerHTML = generos
    .map(
      (g) => `
      <button onclick="openGenreFromAnywhere(${g.id})" class="w-40 shrink-0 text-left group">
        <div style="background: linear-gradient(135deg, ${escapeHtml(g.color_hex)}, #1E1B29)" class="w-40 h-28 rounded-2xl flex flex-col justify-between p-3 text-white shadow-lg group-hover:scale-[1.03] transition">
          <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-black/30 self-start">${g.total_canciones} canciones</span>
          <div>
            <p class="font-extrabold text-sm leading-tight truncate">${escapeHtml(g.nombre)}</p>
            <p class="text-[10px] opacity-80 truncate mt-0.5">${escapeHtml(g.descripcion)}</p>
          </div>
        </div>
      </button>
    `
    )
    .join('');

  document.getElementById('homeAlbumsCarousel').innerHTML = featuredAlbums
    .map(
      (al) => `
      <button onclick="openAlbumFromAnywhere(${al.id_album})" class="w-36 shrink-0 text-left group">
        <div class="w-36 h-36 rounded-2xl bg-gradient-to-br from-purple-600 via-violet-700 to-indigo-950 flex flex-col items-center justify-center text-white shadow-lg group-hover:scale-[1.03] transition relative overflow-hidden">
          ${renderCoverInner(al.portada, al.emoji, '💿', 'text-4xl')}
          <span class="absolute bottom-2 left-2 right-2 text-[10px] font-bold px-2 py-0.5 rounded-full bg-black/55 backdrop-blur truncate text-center">${al.total_canciones} pistas • ${al.fecha_lanzamiento.slice(0, 4)}</span>
        </div>
        <p class="font-bold text-xs mt-2 truncate">${escapeHtml(al.nombre)}</p>
        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">${escapeHtml(al.artista_nombre)}</p>
      </button>
    `
    )
    .join('');

  document.getElementById('home2025Grid').innerHTML = fav2025.length
    ? fav2025.map((s, idx) => renderCompactSongRow(s, idx + 1)).join('')
    : '<p class="text-xs text-slate-500 col-span-full py-3">Este usuario no registra reproducciones en 2025.</p>';

  document.getElementById('homeClassicsGrid').innerHTML = classics.map((s) => renderCompactSongRow(s)).join('');
}

async function refreshHomeFromApi() {
  try {
    const res = await apiRequest(`api/home.php?user_id=${activeUserId}`);
    cachedHome = res.home;
    renderHome();
  } catch (err) {
    showToast(`⚠️ ${err.message}`);
  }
}

function playTop11() {
  const list = cachedHome?.top11 || [];
  if (list.length) {
    currentQueue = [...list];
    playSong(list[0].id);
  }
}

function openAlbumFromAnywhere(albumId) {
  document.getElementById('searchDropdown')?.classList.add('hidden');
  if (CURRENT_PAGE === 'catalog') {
    openAlbumDetail(albumId);
  } else {
    window.location.href = `${pageUrl('catalogo')}?album_id=${encodeURIComponent(albumId)}`;
  }
}

function openGenreFromAnywhere(genreId) {
  document.getElementById('searchDropdown')?.classList.add('hidden');
  if (CURRENT_PAGE === 'catalog') {
    openGenreDetail(genreId);
  } else {
    window.location.href = `${pageUrl('catalogo')}?genre_id=${encodeURIComponent(genreId)}`;
  }
}

// =============================================================================
// VISTA 2: CATÁLOGO (ÁLBUMES CON PORTADA, ARTISTAS, GÉNEROS)
// =============================================================================
function showCatalogSection(sec) {
  ['albums', 'artists', 'genres'].forEach((s) => {
    const id = `catalog${s.charAt(0).toUpperCase() + s.slice(1)}Section`;
    document.getElementById(id)?.classList.toggle('hidden', s !== sec);
  });
  if (sec === 'artists') renderArtistsDirectory();
}

async function loadCatalogView() {
  try {
    const res = await apiRequest(`api/catalog.php?user_id=${activeUserId}`);
    cachedCatalog = res;
    cachedGeneros = res.generos || cachedGeneros;

    document.getElementById('catAlbumsCount').textContent = res.counts.total_albumes;
    document.getElementById('catArtistsCount').textContent = res.counts.total_artistas;
    document.getElementById('catGenresCount').textContent = res.counts.total_generos;

    document.getElementById('catalogAlbumsGrid').innerHTML = (res.albums || [])
      .map(
        (al) => `
        <div onclick="openAlbumDetail(${al.id_album})" class="p-3 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-100 dark:border-purple-900/40 hover:border-purple-500 cursor-pointer flex items-center justify-between gap-3 transition">
          <div class="flex items-center gap-3 min-w-0">
            <div class="w-11 h-11 rounded-xl bg-gradient-to-br from-purple-600 to-indigo-900 text-white flex items-center justify-center shrink-0 shadow overflow-hidden">
              ${renderCoverInner(al.portada, al.emoji, '💿', 'text-lg')}
            </div>
            <div class="min-w-0">
              <p class="font-bold text-sm truncate">${escapeHtml(al.nombre)}</p>
              <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">${escapeHtml(al.artista_nombre)} • ${escapeHtml(al.fecha_lanzamiento)}</p>
            </div>
          </div>
          <span class="text-[11px] font-bold px-2 py-1 rounded-full bg-purple-500/15 text-purple-600 dark:text-purple-300 shrink-0">${al.total_canciones}</span>
        </div>
      `
      )
      .join('');

    document.getElementById('catalogGenresGrid').innerHTML = (res.generos || [])
      .map(
        (g) => `
        <div onclick="openGenreDetail(${g.id})" class="p-4 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-100 dark:border-purple-900/40 hover:border-purple-500 cursor-pointer transition space-y-2">
          <div class="flex items-center justify-between">
            <span class="inline-flex items-center gap-2 font-extrabold text-sm">
              <span class="w-3.5 h-3.5 rounded-full inline-block" style="background:${escapeHtml(g.color_hex)}"></span>
              ${escapeHtml(g.nombre)}
            </span>
            <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-purple-500/15 text-purple-600 dark:text-purple-300">${g.total_canciones} temas</span>
          </div>
          <p class="text-xs text-slate-500 dark:text-slate-400">${escapeHtml(g.descripcion)}</p>
        </div>
      `
      )
      .join('');
  } catch (err) {
    showToast(`⚠️ ${err.message}`);
  }
}

async function openAlbumDetail(albumId) {
  const panel = document.getElementById('collectionDetailPanel');
  panel.classList.remove('hidden');
  document.getElementById('detailSongsContainer').innerHTML =
    '<p class="text-xs text-slate-500 py-6 text-center">Cargando álbum desde MySQL...</p>';

  try {
    const res = await apiRequest(`api/catalog.php?album_id=${encodeURIComponent(albumId)}&user_id=${activeUserId}`);
    const al = res.album;
    const list = res.songs || [];
    activeCollectionContext = { type: 'album', id: al.id_album, album: al, songs: list };

    const cover = document.getElementById('detailCover');
    cover.className = 'w-16 h-16 rounded-2xl bg-gradient-to-br from-purple-600 to-indigo-900 flex items-center justify-center text-white shadow-lg overflow-hidden';
    cover.style.background = '';
    cover.innerHTML = renderCoverInner(al.portada, list[0]?.emoji, '💿', 'text-2xl');

    document.getElementById('detailBadge').textContent = `Álbum • ${al.fecha_lanzamiento}`;
    document.getElementById('detailTitle').textContent = al.nombre;
    document.getElementById('detailSubtitle').textContent = `${al.artista_nombre} (${al.pais_origen}) • ${list.length} canciones`;

    const editCoverBtn = document.getElementById('detailCoverEditBtn');
    if (editCoverBtn) {
      editCoverBtn.classList.remove('hidden');
      editCoverBtn.onclick = () => openEditAlbumCoverModal(al);
    }

    bindDetailButtons(list);
    renderDetailSongsList(list);
    panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  } catch (err) {
    showToast(`⚠️ ${err.message}`);
  }
}

async function openGenreDetail(genreId) {
  const panel = document.getElementById('collectionDetailPanel');
  panel.classList.remove('hidden');
  document.getElementById('detailSongsContainer').innerHTML =
    '<p class="text-xs text-slate-500 py-6 text-center">Cargando canciones del género...</p>';

  try {
    const res = await apiRequest(`api/catalog.php?genre_id=${encodeURIComponent(genreId)}&user_id=${activeUserId}`);
    const g = res.genre;
    const list = res.songs || [];
    activeCollectionContext = { type: 'genre', id: g.id_genero, songs: list };

    const cover = document.getElementById('detailCover');
    cover.className = 'w-16 h-16 rounded-2xl flex items-center justify-center text-2xl text-white shadow-lg overflow-hidden';
    cover.style.background = `linear-gradient(135deg, ${g.color_hex}, #1E1B29)`;
    cover.innerHTML = '<span>🎸</span>';

    document.getElementById('detailCoverEditBtn')?.classList.add('hidden');
    document.getElementById('detailBadge').textContent = 'Género Musical';
    document.getElementById('detailTitle').textContent = g.nombre;
    document.getElementById('detailSubtitle').textContent = `${g.descripcion} • ${list.length} canciones`;

    bindDetailButtons(list);
    renderDetailSongsList(list);
    panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  } catch (err) {
    showToast(`⚠️ ${err.message}`);
  }
}

function bindDetailButtons(list) {
  document.getElementById('detailPlayBtn').onclick = () => {
    if (list.length) {
      currentQueue = [...list];
      playSong(list[0].id);
    }
  };
  document.getElementById('detailShuffleBtn').onclick = () => {
    if (list.length) {
      currentQueue = [...list].sort(() => Math.random() - 0.5);
      playSong(currentQueue[0].id);
    }
  };
}

function renderDetailSongsList(list) {
  const container = document.getElementById('detailSongsContainer');
  if (!list.length) {
    container.innerHTML = '<p class="text-xs text-slate-500 py-6 text-center">No hay canciones registradas aquí todavía.</p>';
    return;
  }
  container.innerHTML = list
    .map((s, idx) => {
      const active = currentSong && currentSong.id === s.id;
      return `
        <div class="py-2.5 px-2 rounded-xl flex items-center justify-between gap-3 ${active ? 'bg-purple-500/15' : 'hover:bg-purple-500/5'} transition">
          <div onclick="playSongFromCollection(${s.id})" class="flex items-center gap-3 flex-1 min-w-0 cursor-pointer">
            <span class="text-xs font-mono ${active ? 'text-purple-500 font-extrabold' : 'text-slate-400'} w-5">${active && isPlaying ? '▶' : idx + 1}</span>
            <div class="w-10 h-10 rounded-xl bg-purple-600/20 flex items-center justify-center shrink-0 overflow-hidden">
              ${renderCoverInner(s.portada, s.emoji, '🎵', 'text-base')}
            </div>
            <div class="min-w-0">
              <div class="flex items-center gap-1.5">
                <p class="font-bold text-sm truncate ${active ? 'text-purple-600 dark:text-purple-300' : ''}">${escapeHtml(s.titulo)}</p>
                ${getAudioBadgeHtml(s.audio_url)}
              </div>
              <p class="text-xs text-slate-500 dark:text-slate-400 truncate">${escapeHtml(s.artista)} • ${formatDuration(s.duracion)}</p>
            </div>
          </div>
          <div class="flex items-center gap-1.5">
            <span class="text-[11px] text-purple-500 font-semibold">${Number(s.reproducciones || 0)} repr.</span>
            <button onclick="openSongDetailModal(${s.id})" class="p-1.5 text-xs text-slate-400 hover:text-purple-400">⋮</button>
          </div>
        </div>
      `;
    })
    .join('');
}

async function playSongFromCollection(songId) {
  if (activeCollectionContext?.songs?.length) {
    currentQueue = [...activeCollectionContext.songs];
  }
  await playSong(songId);
  if (activeCollectionContext && !document.getElementById('collectionDetailPanel').classList.contains('hidden')) {
    renderDetailSongsList(activeCollectionContext.songs);
  }
}

function closeCollectionDetail() {
  activeCollectionContext = null;
  document.getElementById('collectionDetailPanel').classList.add('hidden');
}

async function renderArtistsDirectory() {
  const grid = document.getElementById('artistsDirectoryGrid');
  if (!grid) return;
  try {
    const res = await apiRequest(`api/artists.php?user_id=${activeUserId}`);
    grid.innerHTML = (res.artists || [])
      .map(
        (a) => `
        <div onclick="openArtistModal(${a.id_artista})" class="p-3 rounded-2xl bg-white dark:bg-[#14121E] hover:border-purple-500 border border-purple-200/70 dark:border-purple-800/50 flex items-center justify-between gap-2.5 cursor-pointer transition">
          <div class="flex items-center gap-3 min-w-0">
            <div class="w-11 h-11 rounded-full bg-gradient-to-br from-purple-500 to-indigo-800 text-white font-extrabold flex items-center justify-center text-sm shrink-0">${escapeHtml(a.nombre.slice(0, 2).toUpperCase())}</div>
            <div class="min-w-0">
              <p class="font-bold text-sm truncate">${escapeHtml(a.nombre)}</p>
              <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">${escapeHtml(a.pais_origen)} • ${escapeHtml(a.generos_texto)}</p>
            </div>
          </div>
          <span class="text-[11px] font-bold px-2 py-1 rounded-full bg-purple-500/15 text-purple-600 dark:text-purple-300 shrink-0">${a.total_reproducciones} repr.</span>
        </div>
      `
      )
      .join('');
  } catch (err) {
    grid.innerHTML = `<p class="text-xs text-rose-500 col-span-full">${escapeHtml(err.message)}</p>`;
  }
}

// =============================================================================
// MODALES RÁPIDOS: PORTADA DE ÁLBUM Y SUBIR/AGREGAR CANCIÓN (MP3 / YOUTUBE)
// =============================================================================
function openEditAlbumCoverModal(album) {
  editingCoverAlbumId = album.id_album;
  document.getElementById('coverModalAlbumTitle').textContent = album.nombre;
  const input = document.getElementById('albumCoverUrlInput');
  input.value = album.portada || '';
  document.getElementById('coverUploadStatus').textContent = 'JPG, PNG, WEBP o GIF (almacenado en uploads/covers/)';
  updateCoverPreview(input.value);
  document.getElementById('editAlbumCoverModal').classList.remove('hidden');
}

function closeEditAlbumCoverModal() {
  editingCoverAlbumId = null;
  document.getElementById('editAlbumCoverModal').classList.add('hidden');
}

function updateCoverPreview(url) {
  const img = document.getElementById('coverPreviewImg');
  const fb = document.getElementById('coverPreviewFallback');
  const clean = String(url || '').trim();
  if (clean) {
    img.src = mediaUrl(clean);
    img.classList.remove('hidden');
    fb.classList.add('hidden');
    img.onerror = () => {
      img.classList.add('hidden');
      fb.classList.remove('hidden');
    };
  } else {
    img.classList.add('hidden');
    fb.classList.remove('hidden');
  }
}

function clearAlbumCoverInput() {
  document.getElementById('albumCoverUrlInput').value = '';
  updateCoverPreview('');
}

async function uploadAlbumCoverFile(fileInput) {
  const file = fileInput.files?.[0];
  if (!file) return;
  const status = document.getElementById('coverUploadStatus');
  status.textContent = 'Subiendo imagen...';
  try {
    const res = await uploadMediaFile(file, 'cover');
    document.getElementById('albumCoverUrlInput').value = res.path;
    updateCoverPreview(res.path);
    status.textContent = `✓ Guardada en ${res.path}`;
    showToast('🖼️ Imagen subida al servidor');
  } catch (err) {
    status.textContent = `⚠️ ${err.message}`;
    showToast(`⚠️ ${err.message}`);
  } finally {
    fileInput.value = '';
  }
}

async function submitAlbumCover(e) {
  e.preventDefault();
  if (!editingCoverAlbumId) return;
  const portada = document.getElementById('albumCoverUrlInput').value.trim();
  const targetId = editingCoverAlbumId;

  try {
    const res = await apiRequest('api/catalog.php', {
      method: 'POST',
      body: JSON.stringify({ id_album: targetId, portada }),
    });
    if (currentSong && currentSong.id_album === targetId) {
      currentSong.portada = res.portada;
      updatePlayerUI();
    }
    closeEditAlbumCoverModal();
    await loadCatalogView();
    await openAlbumDetail(targetId);
    refreshHomeFromApi();
    showToast(`✅ ${res.mensaje}`);
  } catch (err) {
    showToast(`⚠️ ${err.message}`);
  }
}

async function openAddSongModal() {
  if (!cachedCatalog) await loadCatalogView();
  const albSelect = document.getElementById('songAlbumInput');
  const genSelect = document.getElementById('songGenreInput');

  albSelect.innerHTML = (cachedCatalog?.albums || [])
    .map(
      (al) =>
        `<option value="${al.id_album}" class="text-slate-900">${escapeHtml(al.nombre)} — ${escapeHtml(al.artista_nombre)}</option>`
    )
    .join('');

  genSelect.innerHTML = cachedGeneros
    .map((g) => `<option value="${g.id}" class="text-slate-900">${escapeHtml(g.nombre)}</option>`)
    .join('');

  document.getElementById('songTitleInput').value = '';
  document.getElementById('songDurationInput').value = '00:03:00';
  document.getElementById('songEmojiInput').value = '';
  document.getElementById('songAudioUrlInput').value = '';
  document.getElementById('songUploadStatus').textContent = 'Soporta .mp3 local o enlace de YouTube';
  document.getElementById('addSongModal').classList.remove('hidden');
}

function closeAddSongModal() {
  document.getElementById('addSongModal').classList.add('hidden');
}

async function uploadSongMp3File(fileInput) {
  const file = fileInput.files?.[0];
  if (!file) return;
  const status = document.getElementById('songUploadStatus');
  status.textContent = 'Subiendo MP3...';

  // Detectar duración real del MP3 en el navegador si es posible
  try {
    const tempUrl = URL.createObjectURL(file);
    const probe = new Audio(tempUrl);
    probe.addEventListener('loadedmetadata', () => {
      if (probe.duration && isFinite(probe.duration)) {
        const total = Math.round(probe.duration);
        const h = Math.floor(total / 3600);
        const m = Math.floor((total % 3600) / 60);
        const s = total % 60;
        document.getElementById('songDurationInput').value = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
      }
      URL.revokeObjectURL(tempUrl);
    });
  } catch (_) {}

  try {
    const res = await uploadMediaFile(file, 'audio');
    document.getElementById('songAudioUrlInput').value = res.path;
    status.textContent = `✓ Guardado en ${res.path}`;
    showToast('🎵 Archivo MP3 subido al servidor');
  } catch (err) {
    status.textContent = `⚠️ ${err.message}`;
    showToast(`⚠️ ${err.message}`);
  } finally {
    fileInput.value = '';
  }
}

async function submitNewSong(e) {
  e.preventDefault();
  const payload = {
    titulo: document.getElementById('songTitleInput').value.trim(),
    id_album: Number(document.getElementById('songAlbumInput').value),
    generos_id_genero: Number(document.getElementById('songGenreInput').value),
    duracion: document.getElementById('songDurationInput').value.trim(),
    emoji: document.getElementById('songEmojiInput').value.trim(),
    audio_url: document.getElementById('songAudioUrlInput').value.trim(),
  };

  try {
    const res = await apiRequest('api/songs.php', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    closeAddSongModal();
    await loadCatalogView();
    await openAlbumDetail(payload.id_album);
    showToast(`✅ ${res.mensaje}`);
  } catch (err) {
    showToast(`⚠️ ${err.message}`);
  }
}

// =============================================================================
// ALTA MANUAL DE ARTISTA (artistas + artistas_has_generos N:M)
// =============================================================================
function openAddArtistModal() {
  const box = document.getElementById('artGenresCheckboxes');
  if (box && cachedGeneros.length) {
    box.innerHTML = cachedGeneros
      .map(
        (g, idx) => `
        <label class="flex items-center gap-1.5 cursor-pointer text-xs">
          <input type="checkbox" name="artGenreIds" value="${g.id}" ${idx === 0 ? 'checked' : ''} class="accent-purple-600" />
          <span class="truncate">${escapeHtml(g.nombre)}</span>
        </label>
      `
      )
      .join('');
  }
  document.getElementById('addArtistModal').classList.remove('hidden');
}

function closeAddArtistModal() {
  document.getElementById('addArtistModal').classList.add('hidden');
}

async function submitNewArtist(e) {
  e.preventDefault();
  const nombre = document.getElementById('artNameInput').value.trim();
  const pais_origen = document.getElementById('artCountryInput').value.trim();
  const fecha_nacimiento = document.getElementById('artBirthInput').value;
  const generos_ids = Array.from(document.querySelectorAll('input[name="artGenreIds"]:checked')).map((el) => Number(el.value));

  if (!nombre || !fecha_nacimiento) return;

  try {
    const res = await apiRequest('api/artists.php', {
      method: 'POST',
      body: JSON.stringify({ nombre, pais_origen, fecha_nacimiento, generos_ids }),
    });
    document.getElementById('artNameInput').value = '';
    document.getElementById('artCountryInput').value = '';
    closeAddArtistModal();
    loadCatalogView();
    renderArtistsDirectory();
    if (currentTab === 'stats') renderStatsDashboard();
    showToast(`✅ ${res.mensaje}`);
  } catch (err) {
    showToast(`⚠️ ${err.message}`);
  }
}

// =============================================================================
// VISTA 4: USUARIOS (TABLA usuarios)
// =============================================================================
async function loadUsersView() {
  try {
    const res = await apiRequest('api/users.php');
    cachedUsuarios = res.usuarios || [];
    syncUserSelects();
    renderUsersCards();
  } catch (err) {
    showToast(`⚠️ ${err.message}`);
  }
}

function renderUsersCards() {
  const grid = document.getElementById('usersCardsGrid');
  if (!grid) return;

  const allCard = `
    <div class="p-4 rounded-3xl bg-gradient-to-br from-purple-500/15 to-fuchsia-500/10 border ${activeUserId === 0 ? 'border-purple-500 ring-2 ring-purple-500/30' : 'border-purple-200 dark:border-purple-900/50'} shadow-sm flex flex-col justify-between space-y-3">
      <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-3">
          <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-600 to-purple-700 text-white font-extrabold flex items-center justify-center text-xl shadow">👥</div>
          <div>
            <p class="font-extrabold text-base">Todos los usuarios</p>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">Vista agregada global</p>
          </div>
        </div>
        ${activeUserId === 0 ? '<span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-300">ACTIVO</span>' : ''}
      </div>
      <p class="text-xs text-slate-500 dark:text-slate-400">Muestra el historial combinado de los ${cachedUsuarios.length} perfiles en toda la interfaz.</p>
      <button onclick="selectActiveUserFromCard(0)" class="w-full py-2 rounded-xl text-xs font-bold ${activeUserId === 0 ? 'bg-purple-600 text-white' : 'bg-purple-500/15 text-purple-700 dark:text-purple-200 hover:bg-purple-500/25'} transition">
        ${activeUserId === 0 ? '✓ Vista Global Activa' : 'Ver todos los usuarios'}
      </button>
    </div>
  `;

  grid.innerHTML =
    allCard +
    cachedUsuarios
      .map((u) => {
        const isActive = u.id_usuario === activeUserId;
        return `
        <div class="p-4 rounded-3xl bg-white dark:bg-[#14121E] border ${isActive ? 'border-purple-500 ring-2 ring-purple-500/30' : 'border-purple-200 dark:border-purple-900/50'} shadow-sm space-y-3">
          <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-3 min-w-0">
              <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-purple-600 to-fuchsia-600 text-white font-extrabold flex items-center justify-center text-base shrink-0 shadow">
                ${escapeHtml(u.nombre_usuario.slice(0, 2).toUpperCase())}
              </div>
              <div class="min-w-0">
                <p class="font-extrabold text-base truncate">${escapeHtml(u.nombre_usuario)}</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 font-mono">id_usuario = #${u.id_usuario}</p>
              </div>
            </div>
            ${isActive ? '<span class="text-[10px] font-extrabold px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-300">ACTIVO</span>' : ''}
          </div>

          <div class="grid grid-cols-2 gap-2 text-xs">
            <div class="p-2.5 rounded-xl bg-purple-500/10">
              <p class="text-[10px] text-slate-500">Reproducciones</p>
              <p class="font-extrabold text-sm text-purple-600 dark:text-purple-300">${Number(u.total_reproducciones).toLocaleString()}</p>
            </div>
            <div class="p-2.5 rounded-xl bg-purple-500/10">
              <p class="text-[10px] text-slate-500">Tiempo Acumulado</p>
              <p class="font-extrabold text-sm text-purple-600 dark:text-purple-300">${Number(u.horas_acumuladas).toFixed(1)} h</p>
            </div>
          </div>

          <p class="text-[11px] text-slate-500 dark:text-slate-400">Última escucha: <span class="font-semibold">${u.ultima_actividad ? escapeHtml(u.ultima_actividad) : 'Sin actividad aún'}</span></p>

          <div class="flex items-center gap-2 pt-1">
            <button onclick="selectActiveUserFromCard(${u.id_usuario})" class="flex-1 py-2 rounded-xl text-xs font-bold ${isActive ? 'bg-purple-600 text-white' : 'bg-purple-500/15 text-purple-700 dark:text-purple-200 hover:bg-purple-500/25'} transition">
              ${isActive ? '✓ Perfil Activo' : 'Usar este perfil'}
            </button>
            <button onclick="viewStatsForUser(${u.id_usuario})" class="px-3 py-2 rounded-xl text-xs font-bold bg-slate-200/80 dark:bg-white/10 hover:bg-purple-500/20 transition">
              📊 Stats
            </button>
          </div>
        </div>
      `;
      })
      .join('');
}

function selectActiveUserFromCard(uid) {
  setGlobalActiveUser(uid, true);
}

function viewStatsForUser(uid) {
  activeUserId = uid;
  try {
    localStorage.setItem('soundsync_user_id', String(uid));
  } catch (_) {}
  window.location.href = `${pageUrl('estadisticas')}?user_id=${encodeURIComponent(uid)}`;
}

function openAddUserModal() {
  document.getElementById('addUserModal').classList.remove('hidden');
}

function closeAddUserModal() {
  document.getElementById('addUserModal').classList.add('hidden');
}

async function submitNewUser(e) {
  e.preventDefault();
  const input = document.getElementById('newUserNameInput');
  const nombre_usuario = input.value.trim();
  if (!nombre_usuario) return;

  try {
    const res = await apiRequest('api/users.php', {
      method: 'POST',
      body: JSON.stringify({ nombre_usuario }),
    });
    cachedUsuarios = res.usuarios || cachedUsuarios;
    input.value = '';
    closeAddUserModal();
    syncUserSelects();
    renderUsersCards();
    showToast(`✅ ${res.mensaje}`);
  } catch (err) {
    showToast(`⚠️ ${err.message}`);
  }
}

// =============================================================================
// REPRODUCTOR REAL (MP3 LOCAL/URL + YOUTUBE AUDIO + SIMULADO)
// =============================================================================
async function flushCurrentPlayback(completed = false) {
  if (!currentPlaybackId || !currentSong) return;
  let elapsedSec = completed
    ? currentSong.duracion
    : Math.max(1, Math.floor((progressPercent / 100) * currentSong.duracion));

  if (!completed && activePlaybackMode === 'mp3') {
    const audio = document.getElementById('realAudioPlayer');
    if (audio && audio.currentTime > 0) elapsedSec = Math.floor(audio.currentTime);
  } else if (!completed && activePlaybackMode === 'youtube' && ytPlayer && typeof ytPlayer.getCurrentTime === 'function') {
    try {
      const t = Math.floor(ytPlayer.getCurrentTime() || 0);
      if (t > 0) elapsedSec = t;
    } catch (_) {}
  }

  const pid = currentPlaybackId;
  currentPlaybackId = null;

  try {
    await apiRequest('api/playback.php', {
      method: 'PATCH',
      body: JSON.stringify({ id_reproduccion: pid, segundos_reales: elapsedSec }),
    });
  } catch (_) {}
}

async function playSong(songId) {
  try {
    if (currentPlaybackId) flushCurrentPlayback(false);

    const playbackUid = getEffectivePlaybackUserId();
    const res = await apiRequest('api/playback.php', {
      method: 'POST',
      body: JSON.stringify({ id_cancion: songId, id_usuario: playbackUid }),
    });

    currentSong = res.song;
    currentPlaybackId = res.id_reproduccion;
    isPlaying = true;
    progressPercent = 0;

    const audio = document.getElementById('realAudioPlayer');
    const modeLabel = document.getElementById('playerModeLabel');
    const kind = getAudioKind(currentSong.audio_url);
    activePlaybackMode = kind;

    if (kind === 'youtube') {
      audio.pause();
      audio.removeAttribute('src');
      const ytId = extractYouTubeId(currentSong.audio_url);
      if (modeLabel) modeLabel.textContent = 'Reproduciendo • YouTube Audio';
      loadAndPlayYouTube(ytId);
    } else if (kind === 'mp3') {
      stopYouTubePlayer();
      audio.src = mediaUrl(currentSong.audio_url);
      audio.currentTime = 0;
      audio.play().catch(() => {
        showToast('⚠️ Toca ▶ para permitir la reproducción de audio MP3');
      });
      if (modeLabel) modeLabel.textContent = 'Reproduciendo • MP3';
    } else {
      stopYouTubePlayer();
      audio.pause();
      audio.removeAttribute('src');
      progressPercent = 8;
      if (modeLabel) modeLabel.textContent = 'Reproduciendo (Simulado)';
    }

    try {
      sessionStorage.setItem('soundsync_last_song', JSON.stringify(currentSong));
    } catch (_) {}

    updatePlayerUI();
    startProgressTimer();
    if (CURRENT_PAGE === 'home') refreshHomeFromApi();
    if (CURRENT_PAGE === 'users') loadUsersView();

    const uName = cachedUsuarios.find((u) => u.id_usuario === playbackUid)?.nombre_usuario;
    showToast(`▶ ${currentSong.titulo} — ${currentSong.artista}${uName ? ` (${uName})` : ''}`);
  } catch (err) {
    showToast(`⚠️ ${err.message}`);
  }
}

function updatePlayerUI() {
  if (!currentSong) return;

  // Mini-reproductor portada o emoji opcional
  const miniCover = document.getElementById('miniCover');
  miniCover.className = 'w-10 h-10 rounded-lg bg-gradient-to-br from-fuchsia-600 to-purple-900 flex items-center justify-center font-extrabold text-sm shrink-0 shadow overflow-hidden';
  miniCover.innerHTML = renderCoverInner(currentSong.portada, currentSong.emoji, '🎵', 'text-base');

  document.getElementById('miniTitle').textContent = currentSong.titulo;
  document.getElementById('miniArtist').textContent = currentSong.artista;
  document.getElementById('miniPlayBtn').textContent = isPlaying ? '⏸' : '▶';
  document.getElementById('miniProgressBar').style.width = `${progressPercent}%`;

  const eq = document.getElementById('miniEqBars');
  if (eq) {
    eq.classList.toggle('hidden', !isPlaying);
    eq.classList.toggle('flex', isPlaying);
  }

  // Reproductor pantalla completa (portada o emoji)
  const fullImg = document.getElementById('fullCoverImg');
  const fullEmoji = document.getElementById('fullCoverEmoji');
  if (currentSong.portada && fullImg) {
    fullImg.src = mediaUrl(currentSong.portada);
    fullImg.classList.remove('hidden');
    fullEmoji.classList.add('hidden');
    fullImg.onerror = () => {
      fullImg.classList.add('hidden');
      fullEmoji.classList.remove('hidden');
      fullEmoji.textContent = getFallbackEmoji(currentSong.emoji, '🎵');
    };
  } else {
    fullImg?.classList.add('hidden');
    fullEmoji.classList.remove('hidden');
    fullEmoji.textContent = getFallbackEmoji(currentSong.emoji, '🎵');
  }

  document.getElementById('fullCoverAlbum').textContent = currentSong.album || 'Single';
  document.getElementById('fullTitle').textContent = currentSong.titulo;
  document.getElementById('fullArtist').textContent = currentSong.artista;
  document.getElementById('fullPlayBtn').textContent = isPlaying ? '⏸' : '▶';

  let elapsed = Math.floor((progressPercent / 100) * currentSong.duracion);
  if (activePlaybackMode === 'mp3') {
    const audio = document.getElementById('realAudioPlayer');
    if (audio && !isNaN(audio.currentTime)) elapsed = Math.floor(audio.currentTime);
  } else if (activePlaybackMode === 'youtube' && ytPlayer && typeof ytPlayer.getCurrentTime === 'function') {
    try {
      elapsed = Math.floor(ytPlayer.getCurrentTime() || 0);
    } catch (_) {}
  }

  document.getElementById('currentTimeLabel').textContent = formatDuration(elapsed);
  document.getElementById('totalTimeLabel').textContent = formatDuration(currentSong.duracion);
  document.getElementById('progressSlider').value = progressPercent;
}

function togglePlayPause() {
  // Si el usuario pulsa Play antes de haber iniciado una reproducción real de una pista con audio_url
  if (!currentPlaybackId && currentSong && currentSong.id) {
    playSong(currentSong.id);
    return;
  }

  isPlaying = !isPlaying;

  if (activePlaybackMode === 'youtube' && ytPlayer) {
    try {
      if (isPlaying) ytPlayer.playVideo();
      else ytPlayer.pauseVideo();
    } catch (_) {}
  } else if (activePlaybackMode === 'mp3') {
    const audio = document.getElementById('realAudioPlayer');
    if (isPlaying) audio.play().catch(() => {});
    else audio.pause();
  }

  if (isPlaying) startProgressTimer();
  else clearInterval(progressInterval);
  updatePlayerUI();
}

function startProgressTimer() {
  clearInterval(progressInterval);
  progressInterval = setInterval(() => {
    if (!isPlaying) return;

    if (activePlaybackMode === 'mp3') {
      const audio = document.getElementById('realAudioPlayer');
      if (audio.duration && isFinite(audio.duration)) {
        currentSong.duracion = Math.round(audio.duration);
        progressPercent = Math.min(100, (audio.currentTime / audio.duration) * 100);
      }
      updatePlayerUI();
      return;
    }

    if (activePlaybackMode === 'youtube') {
      if (ytPlayer && typeof ytPlayer.getCurrentTime === 'function' && typeof ytPlayer.getDuration === 'function') {
        try {
          const dur = ytPlayer.getDuration();
          const cur = ytPlayer.getCurrentTime();
          if (dur && isFinite(dur) && dur > 0) {
            currentSong.duracion = Math.round(dur);
            progressPercent = Math.min(100, (cur / dur) * 100);
          }
        } catch (_) {}
      }
      updatePlayerUI();
      return;
    }

    // Modo simulado
    progressPercent += 2;
    if (progressPercent >= 100) {
      if (isRepeat) {
        progressPercent = 0;
        flushCurrentPlayback(true);
      } else {
        flushCurrentPlayback(true);
        playNextSong();
        return;
      }
    }
    updatePlayerUI();
  }, 500);
}

function seekProgress(val) {
  progressPercent = Number(val);
  if (activePlaybackMode === 'mp3') {
    const audio = document.getElementById('realAudioPlayer');
    if (audio.duration && isFinite(audio.duration)) {
      audio.currentTime = (progressPercent / 100) * audio.duration;
    }
  } else if (activePlaybackMode === 'youtube' && ytPlayer && typeof ytPlayer.seekTo === 'function') {
    try {
      const dur = ytPlayer.getDuration() || currentSong.duracion;
      ytPlayer.seekTo((progressPercent / 100) * dur, true);
    } catch (_) {}
  }
  updatePlayerUI();
}

function playNextSong() {
  if (!currentQueue.length) return;
  if (isShuffle) {
    const rand = currentQueue[Math.floor(Math.random() * currentQueue.length)];
    playSong(rand.id);
    return;
  }
  const idx = currentQueue.findIndex((s) => s.id === currentSong.id);
  const next = currentQueue[(idx + 1) % currentQueue.length];
  playSong(next.id);
}

function playPrevSong() {
  if (!currentQueue.length) return;
  const idx = currentQueue.findIndex((s) => s.id === currentSong.id);
  const prev = currentQueue[(idx - 1 + currentQueue.length) % currentQueue.length];
  playSong(prev.id);
}

function toggleRepeatMode() {
  isRepeat = !isRepeat;
  document.getElementById('repeatBtn').classList.toggle('ring-2', isRepeat);
  document.getElementById('repeatBtn').classList.toggle('ring-sky-400', isRepeat);
  showToast(isRepeat ? '🔁 Repetición activada' : '🔁 Repetición desactivada');
}

function toggleShuffleMode() {
  isShuffle = !isShuffle;
  document.getElementById('shuffleBtn').classList.toggle('ring-2', isShuffle);
  document.getElementById('shuffleBtn').classList.toggle('ring-orange-400', isShuffle);
  showToast(isShuffle ? '🔀 Modo aleatorio activado' : '🔀 Modo aleatorio desactivado');
}

function openFullPlayer() {
  updatePlayerUI();
  document.getElementById('fullPlayerModal').classList.remove('hidden');
}

function closeFullPlayer() {
  document.getElementById('fullPlayerModal').classList.add('hidden');
}

function openCurrentArtistModal() {
  closeFullPlayer();
  if (currentSong.id_artista) openArtistModal(currentSong.id_artista);
  else openArtistModal(currentSong.artista);
}

function openCurrentAlbumFromPlayer() {
  closeFullPlayer();
  if (currentSong.id_album) openAlbumFromAnywhere(currentSong.id_album);
}

function openQueueModal() {
  document.getElementById('queueModalTitle').textContent = `Cola actual (${currentQueue.length} canciones)`;
  document.getElementById('queueModalContent').innerHTML = currentQueue
    .slice(0, 25)
    .map(
      (s) => `
      <button onclick="playSong(${s.id}); closeQueueModal();" class="w-full p-2.5 rounded-xl flex items-center justify-between text-left hover:bg-purple-500/15 ${s.id === currentSong.id ? 'bg-purple-500/20 font-bold text-purple-500' : ''}">
        <span class="text-xs truncate flex items-center gap-2">
          <span class="w-6 h-6 rounded-md bg-purple-600/30 inline-flex items-center justify-center overflow-hidden shrink-0">${renderCoverInner(s.portada, s.emoji, '🎵', 'text-xs')}</span>
          <span class="truncate">${escapeHtml(s.titulo)} — ${escapeHtml(s.artista)}</span>
        </span>
        <span class="text-[11px] font-mono shrink-0 ml-2">${formatDuration(s.duracion)}</span>
      </button>
    `
    )
    .join('');
  document.getElementById('queueModal').classList.remove('hidden');
}

function closeQueueModal() {
  document.getElementById('queueModal').classList.add('hidden');
}

// =============================================================================
// FICHAS RELACIONALES DE ARTISTA Y CANCIÓN (FILTRADAS POR USUARIO)
// =============================================================================
async function openArtistModal(artistIdOrName) {
  try {
    const qp =
      typeof artistIdOrName === 'number' || /^\d+$/.test(String(artistIdOrName))
        ? `id=${encodeURIComponent(artistIdOrName)}`
        : `nombre=${encodeURIComponent(artistIdOrName)}`;
    const res = await apiRequest(`api/artists.php?${qp}&user_id=${activeUserId}`);
    const info = res.artist;
    const artistSongs = res.songs || [];
    const genreBadges = (info.generos || []).length
      ? info.generos
          .map(
            (g) =>
              `<span style="background:${escapeHtml(g.color_hex)}22; border-color:${escapeHtml(g.color_hex)}66" class="px-2.5 py-1 rounded-xl border font-bold">🎸 ${escapeHtml(g.nombre)}</span>`
          )
          .join('')
      : '<span class="px-2.5 py-1 rounded-xl bg-purple-500/10 font-bold">🎸 Sin género asignado</span>';

    document.getElementById('entityModalHeader').innerHTML = `
      <div class="flex items-center gap-3.5">
        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-purple-500 to-indigo-800 text-white font-extrabold text-lg flex items-center justify-center shadow">${escapeHtml(info.nombre.slice(0, 2).toUpperCase())}</div>
        <div>
          <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-purple-500/15 text-purple-600 dark:text-purple-300">Ficha de Artista • UCG_AppMusical</span>
          <h3 class="text-xl font-extrabold mt-0.5">${escapeHtml(info.nombre)}</h3>
          <p class="text-xs text-slate-500 dark:text-slate-400">🌍 ${escapeHtml(info.pais_origen)} • 📅 Nacimiento/Debut: ${escapeHtml(info.fecha_nacimiento)}</p>
        </div>
      </div>
    `;

    document.getElementById('entityModalBody').innerHTML = `
      <div class="flex flex-wrap gap-2 text-xs">
        ${genreBadges}
        <span class="px-3 py-1 rounded-xl bg-purple-500/10 font-bold">💿 ${info.total_albumes} álbumes</span>
        <span class="px-3 py-1 rounded-xl bg-purple-500/10 font-bold">▶ ${info.total_reproducciones.toLocaleString()} repr.</span>
        <span class="px-3 py-1 rounded-xl bg-purple-500/10 font-bold">⏱ ${formatMinutes(info.tiempo_total_seg)}</span>
      </div>
      <div>
        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Canciones registradas (${artistSongs.length})</h4>
        <div class="space-y-2">
          ${artistSongs.length ? artistSongs.map((s) => renderCompactSongRow(s)).join('') : '<p class="text-xs text-slate-500">Artista registrado sin álbumes/canciones aún.</p>'}
        </div>
      </div>
    `;
    document.getElementById('entityDetailModal').classList.remove('hidden');
  } catch (err) {
    showToast(`⚠️ ${err.message}`);
  }
}

async function openSongDetailModal(songId) {
  try {
    const res = await apiRequest(`api/songs.php?id=${encodeURIComponent(songId)}&user_id=${activeUserId}`);
    const s = res.song;
    const audioKind = getAudioKind(s.audio_url);
    const audioLabel =
      audioKind === 'youtube' ? 'YouTube Audio' : audioKind === 'mp3' ? 'MP3' : 'Simulado';

    document.getElementById('entityModalHeader').innerHTML = `
      <div class="flex items-center gap-3.5">
        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-fuchsia-600 to-purple-900 text-white flex items-center justify-center shadow overflow-hidden">
          ${renderCoverInner(s.portada, s.emoji, '🎵', 'text-2xl')}
        </div>
        <div>
          <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-purple-500/15 text-purple-600 dark:text-purple-300">Detalle Relacional de Canción</span>
          <h3 class="text-xl font-extrabold mt-0.5">${escapeHtml(s.titulo)}</h3>
          <button onclick="openArtistModal(${s.id_artista})" class="text-xs text-purple-600 dark:text-purple-300 font-bold hover:underline">${escapeHtml(s.artista)} ›</button>
        </div>
      </div>
    `;

    document.getElementById('entityModalBody').innerHTML = `
      <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs">
        <div class="p-3 rounded-xl bg-purple-500/10"><p class="text-slate-500">Álbum</p><p class="font-bold mt-0.5">${escapeHtml(s.album)}</p></div>
        <div class="p-3 rounded-xl bg-purple-500/10"><p class="text-slate-500">Lanzamiento</p><p class="font-bold mt-0.5">${escapeHtml(s.lanzamiento)}</p></div>
        <div class="p-3 rounded-xl bg-purple-500/10"><p class="text-slate-500">Duración (TIME)</p><p class="font-bold mt-0.5 font-mono">${escapeHtml(s.duracion_time)}</p></div>
        <div class="p-3 rounded-xl bg-purple-500/10"><p class="text-slate-500">Género</p><p class="font-bold mt-0.5">${escapeHtml(s.genero)}</p></div>
        <div class="p-3 rounded-xl bg-purple-500/10"><p class="text-slate-500">País artista</p><p class="font-bold mt-0.5">${escapeHtml(s.pais_origen)}</p></div>
        <div class="p-3 rounded-xl bg-purple-500/10"><p class="text-slate-500">Fuente Audio</p><p class="font-bold mt-0.5 truncate" title="${escapeHtml(s.audio_url || '')}">${audioLabel}</p></div>
      </div>
      <div class="p-3.5 rounded-2xl bg-gradient-to-r from-purple-600/15 to-fuchsia-600/15 border border-purple-500/30 flex items-center justify-between gap-2 text-xs">
        <div>
          <p class="font-bold">Historial acumulado: ${Number(s.reproducciones || 0).toLocaleString()} reproducciones</p>
          <p class="text-slate-500 dark:text-slate-400">2025: ${s.repr_2025} • Ene-Oct 2026: ${s.repr_ene_oct_2026} • Nov 2026: ${s.repr_nov_2026} • Tiempo: ${formatMinutes(s.tiempo_total_seg)}</p>
        </div>
        <button onclick="playSong(${s.id}); closeEntityModal();" class="px-4 py-2 rounded-full bg-purple-600 text-white font-bold shrink-0">▶ Escuchar</button>
      </div>
    `;
    document.getElementById('entityDetailModal').classList.remove('hidden');
  } catch (err) {
    showToast(`⚠️ ${err.message}`);
  }
}

function closeEntityModal() {
  document.getElementById('entityDetailModal').classList.add('hidden');
}

// =============================================================================
// SOUNDSYNC WRAPPED (SINCRONIZADO CON USUARIO ACTIVO)
// =============================================================================
function openWrappedModal() {
  currentWrappedSlide = 0;
  document.getElementById('wrappedYearSelect').value = currentStatsPeriod === '2025' ? '2025' : '2026';
  document.getElementById('wrappedModal').classList.remove('hidden');
  renderWrappedSlide();
}

function closeWrappedModal() {
  document.getElementById('wrappedModal').classList.add('hidden');
}

function prevWrappedSlide() {
  currentWrappedSlide = (currentWrappedSlide + 2) % 3;
  renderWrappedSlide();
}

function nextWrappedSlide() {
  currentWrappedSlide = (currentWrappedSlide + 1) % 3;
  renderWrappedSlide();
}

async function renderWrappedSlide() {
  [0, 1, 2].forEach((i) => {
    document.getElementById(`wrapBar${i}`).style.width = i <= currentWrappedSlide ? '100%' : '0%';
  });

  const yr = document.getElementById('wrappedYearSelect').value;
  const container = document.getElementById('wrappedCardContent');
  const activeUserObj = cachedUsuarios.find((u) => u.id_usuario === activeUserId);
  const scopeLabel = activeUserObj ? activeUserObj.nombre_usuario : 'Todos';

  try {
    const data = await apiRequest(`api/wrapped.php?year=${encodeURIComponent(yr)}&user_id=${activeUserId}`);
    const topSongs = data.topSongs || [];
    const topArtists = data.topArtists || [];
    const totalPlays = Number(data.total_reproducciones || 0);
    const totalMins = Number(data.total_minutos || 0);
    const topGenreLabel = (data.topGenres || []).length
      ? data.topGenres.map((g) => g.genero).join(' & ')
      : 'Sin registros';

    if (currentWrappedSlide === 0) {
      container.className = 'min-h-[540px] pt-16 pb-16 px-6 flex flex-col justify-between bg-gradient-to-br from-[#FACC15] via-[#EAB308] to-[#9333EA] text-slate-950';
      container.innerHTML = `
        <div>
          <h3 class="text-2xl font-black tracking-tight text-center mb-1">Tus canciones más escuchadas (${escapeHtml(yr)})</h3>
          <p class="text-[11px] font-bold text-center opacity-75 mb-4">Perfil: ${escapeHtml(scopeLabel)}</p>
          <div class="space-y-3">
            ${topSongs.length ? topSongs.map((s, i) => `
              <div class="flex items-center gap-3.5 bg-black/10 backdrop-blur-xs p-2 rounded-2xl">
                <span class="text-3xl font-black w-7 text-center">${i + 1}</span>
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-purple-700 to-indigo-950 text-white flex items-center justify-center shadow shrink-0 overflow-hidden">
                  ${renderCoverInner(s.portada, s.emoji, '🎵', 'text-xl')}
                </div>
                <div class="min-w-0 flex-1">
                  <p class="font-extrabold text-sm truncate">${escapeHtml(s.titulo)}</p>
                  <p class="text-xs font-semibold opacity-80 truncate">${escapeHtml(s.artista)} • ${s.reproducciones} repr.</p>
                </div>
              </div>
            `).join('') : '<p class="text-xs font-bold text-center py-8">Sin reproducciones en este año para este perfil.</p>'}
          </div>
        </div>
        <p class="text-[11px] font-extrabold text-center opacity-80">#SOUNDSYNCWRAPPED • ${escapeHtml(yr)}</p>
      `;
    } else if (currentWrappedSlide === 1) {
      container.className = 'min-h-[540px] pt-16 pb-16 px-6 flex flex-col justify-between bg-gradient-to-br from-[#10B981] via-[#14B8A6] to-[#6D28D9] text-slate-950 relative overflow-hidden';
      container.innerHTML = `
        <div class="relative z-10">
          <h3 class="text-3xl font-black leading-none tracking-tight mb-4">Top 10 Artistas<br/>SoundSync (${escapeHtml(yr)})</h3>
          <ol class="space-y-1.5 text-sm font-extrabold">
            ${topArtists.length ? topArtists.map((a, idx) => `
              <li class="flex items-center justify-between">
                <span>${idx + 1}. ${escapeHtml(a.artista)}</span>
                <span class="text-xs font-bold bg-black/15 px-2 py-0.5 rounded-full">${a.reproducciones}</span>
              </li>
            `).join('') : '<li class="text-xs">Sin datos en este año.</li>'}
          </ol>
        </div>
        <div class="relative z-10 flex items-center justify-between pt-4">
          <span class="font-black text-xs">💿 ${escapeHtml(scopeLabel)}</span>
          <span class="font-black text-xs tracking-wider">#SOUNDSYNCWRAPPED</span>
        </div>
      `;
    } else {
      const top3 = topSongs.slice(0, 3).map((s) => s.titulo).join(', ');
      container.className = 'min-h-[540px] pt-16 pb-16 px-6 flex flex-col justify-between bg-gradient-to-br from-[#7C3AED] via-[#9333EA] to-[#EC4899] text-white';
      container.innerHTML = `
        <div class="space-y-4">
          <span class="text-xs font-extrabold uppercase tracking-widest px-3 py-1 rounded-full bg-white/20">ADN Musical ${escapeHtml(yr)} • ${escapeHtml(scopeLabel)}</span>
          <h3 class="text-3xl font-black leading-tight">${totalMins.toLocaleString()} minutos escuchados</h3>
          <p class="text-sm text-purple-100">${top3 ? `En ${yr} lideraron ${escapeHtml(top3)}.` : 'Resumen en vivo desde MySQL.'}</p>
          <div class="grid grid-cols-2 gap-3 pt-2">
            <div class="p-3.5 rounded-2xl bg-black/25">
              <p class="text-[11px] uppercase opacity-80">Reproducciones</p>
              <p class="text-2xl font-black mt-1">${totalPlays.toLocaleString()}</p>
            </div>
            <div class="p-3.5 rounded-2xl bg-black/25">
              <p class="text-[11px] uppercase opacity-80">Género #1</p>
              <p class="text-sm font-black mt-1">${escapeHtml(topGenreLabel)}</p>
            </div>
          </div>
        </div>
        <p class="text-xs font-extrabold text-center opacity-90">#SOUNDSYNCWRAPPED • UCG_AppMusical</p>
      `;
    }
  } catch (err) {
    container.innerHTML = `<p class="text-xs text-white text-center">${escapeHtml(err.message)}</p>`;
  }
}

// =============================================================================
// VISTA 3: ESTADÍSTICAS BDDR, DICCIONARIO (7 TABLAS) Y SQL
// =============================================================================
function setStatsPeriod(period) {
  currentStatsPeriod = period;
  document.querySelectorAll('.period-btn').forEach((btn) => {
    const active = btn.dataset.period === period;
    btn.className = active
      ? 'period-btn px-3 py-1.5 rounded-xl text-xs font-bold bg-white text-purple-900'
      : 'period-btn px-3 py-1.5 rounded-xl text-xs font-bold text-white/80 hover:text-white';
  });
  renderStatsDashboard();
}

function switchBddrSubtab(sub) {
  ['dashboard', 'dictionary', 'relational', 'sql'].forEach((id) => {
    document.getElementById(`bddr-${id}`)?.classList.toggle('hidden', id !== sub);
    const btn = document.getElementById(`subtab-${id}`);
    if (btn) {
      btn.className =
        id === sub
          ? 'px-4 py-2 rounded-xl text-xs font-bold bg-white text-purple-900 shadow'
          : 'px-4 py-2 rounded-xl text-xs font-bold bg-white/15 text-white hover:bg-white/25';
    }
  });
  if (sub === 'dashboard') renderCharts();
  if (sub === 'dictionary') renderDataDictionary();
  if (sub === 'sql') renderSqlBlocks();
}

async function renderStatsDashboard() {
  const userObj = cachedUsuarios.find((u) => u.id_usuario === activeUserId);
  const userLabel = userObj ? `Usuario: ${userObj.nombre_usuario}` : 'Todos los usuarios';
  const periodDescriptions = {
    all: `Historial completo acumulado (2025 + 2026) • ${userLabel}`,
    '2025': `Año 2025 • ${userLabel}`,
    '2026': `Año 2026 • ${userLabel}`,
    '2026-11': `Noviembre 2026 • ${userLabel}`,
  };
  document.getElementById('periodSummaryText').textContent = periodDescriptions[currentStatsPeriod] || '';

  try {
    const data = await apiRequest(
      `api/stats.php?period=${encodeURIComponent(currentStatsPeriod)}&user_id=${activeUserId}`
    );
    cachedStats = data;

    const k = data.kpis;
    const kpis = [
      { label: 'Canciones', val: k.total_canciones, icon: '🎵' },
      { label: 'Artistas', val: k.total_artistas, icon: '🎤' },
      { label: 'Géneros', val: k.total_generos, icon: '🎸' },
      { label: 'Reproducciones', val: Number(k.total_reproducciones).toLocaleString(), icon: '▶' },
      { label: 'Tiempo Acumulado', val: `${Number(k.horas_acumuladas).toFixed(1)} h`, icon: '⏱' },
      { label: 'Duración Promedio', val: formatDuration(k.duracion_promedio_seg), icon: '📏' },
    ];
    document.getElementById('kpiGrid').innerHTML = kpis
      .map(
        (item) => `
        <div class="p-3.5 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50">
          <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
            <span>${item.label}</span><span>${item.icon}</span>
          </div>
          <p class="text-xl font-extrabold mt-1 text-purple-600 dark:text-purple-300">${item.val}</p>
        </div>
      `
      )
      .join('');

    const topSong = data.topSongs?.[0];
    const topArtist = data.topArtists?.[0];
    const topGenre = data.genres?.[0];
    const peakLabel = data.peak ? data.peak.label : 'Sin registros';

    document.getElementById('highlightsGrid').innerHTML = `
      <div ${topSong ? `onclick="openSongDetailModal(${topSong.id})"` : ''} class="p-4 rounded-2xl bg-purple-500/10 border border-purple-500/30 cursor-pointer hover:border-purple-500 transition">
        <p class="text-[11px] font-bold uppercase text-purple-600 dark:text-purple-300">🥇 Canción #1</p>
        <p class="font-extrabold text-base mt-1 truncate">${topSong ? escapeHtml(topSong.titulo) : '—'}</p>
        <p class="text-xs text-slate-500 dark:text-slate-400">${topSong ? `${escapeHtml(topSong.artista)} • ${topSong.reproducciones} repr.` : 'Sin datos'}</p>
      </div>
      <div ${topArtist ? `onclick="openArtistModal(${topArtist.id_artista})"` : ''} class="p-4 rounded-2xl bg-purple-500/10 border border-purple-500/30 cursor-pointer hover:border-purple-500 transition">
        <p class="text-[11px] font-bold uppercase text-purple-600 dark:text-purple-300">🎤 Artista Más Escuchado</p>
        <p class="font-extrabold text-base mt-1 truncate">${topArtist ? escapeHtml(topArtist.artista) : '—'}</p>
        <p class="text-xs text-slate-500 dark:text-slate-400">${topArtist ? `${topArtist.reproducciones} repr. • ${formatMinutes(topArtist.segundos_acumulados)}` : 'Sin datos'}</p>
      </div>
      <div class="p-4 rounded-2xl bg-purple-500/10 border border-purple-500/30">
        <p class="text-[11px] font-bold uppercase text-purple-600 dark:text-purple-300">🎸 Género #1 del Periodo</p>
        <p class="font-extrabold text-base mt-1 truncate">${topGenre ? escapeHtml(topGenre.genero) : '—'}</p>
        <p class="text-xs text-slate-500 dark:text-slate-400">${topGenre ? `${topGenre.reproducciones} repr. • ${topGenre.total_canciones_catalogo} canciones` : 'Sin datos'}</p>
      </div>
      <div class="p-4 rounded-2xl bg-purple-500/10 border border-purple-500/30">
        <p class="text-[11px] font-bold uppercase text-purple-600 dark:text-purple-300">📅 Pico de Actividad</p>
        <p class="font-extrabold text-base mt-1">${escapeHtml(peakLabel)}</p>
        <p class="text-xs text-slate-500 dark:text-slate-400">${data.peak ? `${data.peak.reproducciones} repr. • ${data.peak.minutos_escuchados} min` : 'Sin datos'}</p>
      </div>
    `;

    document.getElementById('tableTopSongs').innerHTML = `
      <table class="w-full text-xs text-left">
        <thead class="text-slate-400 border-b border-purple-900/30">
          <tr><th class="py-2">#</th><th>Canción</th><th>Artista</th><th class="text-right">Repr.</th><th class="text-right">Tiempo</th></tr>
        </thead>
        <tbody class="divide-y divide-purple-900/20">
          ${(data.topSongs || []).map((s, i) => `
            <tr onclick="openSongDetailModal(${s.id})" class="hover:bg-purple-500/10 cursor-pointer">
              <td class="py-2 font-bold text-purple-500">${i + 1}</td>
              <td class="py-2 font-semibold">${escapeHtml(s.titulo)}</td>
              <td class="py-2 text-slate-500 dark:text-slate-400">${escapeHtml(s.artista)}</td>
              <td class="py-2 text-right font-bold">${s.reproducciones}</td>
              <td class="py-2 text-right text-slate-500">${s.minutos_acumulados}m</td>
            </tr>
          `).join('')}
        </tbody>
      </table>
    `;

    document.getElementById('tableTopArtists').innerHTML = `
      <table class="w-full text-xs text-left">
        <thead class="text-slate-400 border-b border-purple-900/30">
          <tr><th class="py-2">#</th><th>Artista</th><th>País</th><th class="text-right">Repr.</th><th class="text-right">Horas</th></tr>
        </thead>
        <tbody class="divide-y divide-purple-900/20">
          ${(data.topArtists || []).map((a, i) => `
            <tr onclick="openArtistModal(${a.id_artista})" class="hover:bg-purple-500/10 cursor-pointer">
              <td class="py-2 font-bold text-purple-500">${i + 1}</td>
              <td class="py-2 font-semibold">${escapeHtml(a.artista)}</td>
              <td class="py-2 text-slate-500 dark:text-slate-400">${escapeHtml(a.pais)}</td>
              <td class="py-2 text-right font-bold">${a.reproducciones}</td>
              <td class="py-2 text-right text-slate-500">${Number(a.horas_acumuladas).toFixed(1)}h</td>
            </tr>
          `).join('')}
        </tbody>
      </table>
    `;

    document.getElementById('tableLeastSongs').innerHTML = `
      <table class="w-full text-xs text-left">
        <thead class="text-slate-400 border-b border-purple-900/30">
          <tr><th class="py-2">Canción</th><th>Artista</th><th>Género</th><th class="text-right">Repr.</th></tr>
        </thead>
        <tbody class="divide-y divide-purple-900/20">
          ${(data.leastSongs || []).map((s) => `
            <tr onclick="openSongDetailModal(${s.id})" class="hover:bg-purple-500/10 cursor-pointer">
              <td class="py-2 font-semibold">${escapeHtml(s.titulo)}</td>
              <td class="py-2 text-slate-500 dark:text-slate-400">${escapeHtml(s.artista)}</td>
              <td class="py-2 text-[11px] text-purple-500">${escapeHtml(s.genero)}</td>
              <td class="py-2 text-right font-bold">${s.reproducciones}</td>
            </tr>
          `).join('')}
        </tbody>
      </table>
    `;

    document.getElementById('tableCountries').innerHTML = `
      <table class="w-full text-xs text-left">
        <thead class="text-slate-400 border-b border-purple-900/30">
          <tr><th class="py-2">País de Origen</th><th class="text-right">Artistas</th><th class="text-right">Reproducciones</th></tr>
        </thead>
        <tbody class="divide-y divide-purple-900/20">
          ${(data.countriesTable || []).map((c) => `
            <tr>
              <td class="py-2 font-semibold">${escapeHtml(c.pais)}</td>
              <td class="py-2 text-right font-bold text-purple-500">${c.total_artistas}</td>
              <td class="py-2 text-right text-slate-500">${Number(c.total_reproducciones).toLocaleString()}</td>
            </tr>
          `).join('')}
        </tbody>
      </table>
    `;

    renderCharts();
  } catch (err) {
    showToast(`⚠️ ${err.message}`);
  }
}

const DATA_DICTIONARY_TABLES = [
  {
    tableName: 'Tabla "generos"',
    rows: [
      ['id_genero', 'INT', 'PK, AI, NN'],
      ['nombre', 'VARCHAR(80)', 'NN, UQ'],
      ['descripcion', 'VARCHAR(180)', 'NN'],
      ['color_hex', 'CHAR(7)', 'NN'],
    ],
  },
  {
    tableName: 'Tabla "artistas"',
    rows: [
      ['id_artista', 'INT', 'PK, AI, NN'],
      ['nombre', 'VARCHAR(150)', 'NN, UQ'],
      ['pais_origen', 'VARCHAR(100)', 'NULL'],
      ['fecha_nacimiento', 'DATE', 'NN'],
    ],
  },
  {
    tableName: 'Tabla "albumes"',
    rows: [
      ['id_album', 'INT', 'PK, AI, NN'],
      ['nombre', 'VARCHAR(150)', 'NN'],
      ['fecha_lanzamiento', 'DATE', 'NN'],
      ['id_artista', 'INT', 'FK (CASCADE), NN'],
      ['portada', 'VARCHAR(255)', 'NULL'],
    ],
  },
  {
    tableName: 'Tabla "canciones"',
    rows: [
      ['id_cancion', 'INT', 'PK, AI, NN'],
      ['titulo', 'VARCHAR(200)', 'NN'],
      ['duracion', 'TIME', 'NN'],
      ['id_album', 'INT', 'FK (CASCADE), NN'],
      ['generos_id_genero', 'INT', 'FK (CASCADE), NN'],
      ['emoji', 'VARCHAR(16)', 'NULL (opcional)'],
      ['audio_url', 'VARCHAR(255)', 'NULL (MP3 / YouTube)'],
    ],
  },
  {
    tableName: 'Tabla "usuarios"',
    rows: [
      ['id_usuario', 'INT', 'PK, AI, NN'],
      ['nombre_usuario', 'VARCHAR(45)', 'NN, UQ'],
    ],
  },
  {
    tableName: 'Tabla "historial_reproducciones"',
    rows: [
      ['id_reproduccion', 'BIGINT', 'PK, AI, NN'],
      ['id_cancion', 'INT', 'FK (CASCADE), NN'],
      ['fecha_reproduccion', 'DATETIME', 'NN'],
      ['duracion_escuchada', 'TIME', 'NN'],
      ['usuarios_id_usuario', 'INT', 'FK (CASCADE), NN'],
    ],
  },
  {
    tableName: 'Tabla "artistas_has_generos" (N:M)',
    rows: [
      ['artistas_id_artista', 'INT', 'PK, FK (CASCADE), NN'],
      ['generos_id_genero', 'INT', 'PK, FK (CASCADE), NN'],
    ],
  },
];

function renderDataDictionary() {
  document.getElementById('dataDictionaryGrid').innerHTML = DATA_DICTIONARY_TABLES.map(
    (t) => `
    <div class="p-4 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50 shadow-sm">
      <h4 class="font-extrabold text-sm text-center text-purple-700 dark:text-purple-300 mb-3">${escapeHtml(t.tableName)}</h4>
      <table class="w-full text-xs border-collapse">
        <thead>
          <tr class="border-b-2 border-purple-500/50 text-left font-extrabold">
            <th class="py-2 px-2.5 border-r border-purple-500/30">Columna</th>
            <th class="py-2 px-2.5 border-r border-purple-500/30">Tipo de dato</th>
            <th class="py-2 px-2.5">Propiedades</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-purple-200/50 dark:divide-purple-900/40 font-mono">
          ${t.rows.map(([col, type, prop]) => `
            <tr>
              <td class="py-2 px-2.5 border-r border-purple-500/30 font-semibold">${escapeHtml(col)}</td>
              <td class="py-2 px-2.5 border-r border-purple-500/30 text-purple-600 dark:text-purple-300">${escapeHtml(type)}</td>
              <td class="py-2 px-2.5 font-bold text-amber-600 dark:text-amber-300">${escapeHtml(prop)}</td>
            </tr>
          `).join('')}
        </tbody>
      </table>
    </div>
  `
  ).join('');
}

function drawSafeRoundRect(ctx, x, y, w, h, r) {
  if (h <= 0) return;
  const radius = Math.min(r, w / 2, h / 2);
  ctx.beginPath();
  ctx.moveTo(x + radius, y);
  ctx.arcTo(x + w, y, x + w, y + h, radius);
  ctx.arcTo(x + w, y + h, x, y + h, radius);
  ctx.arcTo(x, y + h, x, y, radius);
  ctx.arcTo(x, y, x + w, y, radius);
  ctx.closePath();
  ctx.fill();
}

function renderCharts() {
  if (!cachedStats) return;
  const isDark = document.documentElement.classList.contains('dark');
  const textColor = isDark ? '#CBD5E1' : '#334155';

  const gCanvas = document.getElementById('genreChart');
  if (gCanvas && gCanvas.clientWidth > 0) {
    const dpr = window.devicePixelRatio || 1;
    gCanvas.width = gCanvas.clientWidth * dpr;
    gCanvas.height = gCanvas.clientHeight * dpr;
    const ctx = gCanvas.getContext('2d');
    ctx.scale(dpr, dpr);
    const w = gCanvas.clientWidth;
    const h = gCanvas.clientHeight;
    ctx.clearRect(0, 0, w, h);

    const data = (cachedStats.genres || []).map((g) => ({
      label: g.genero.split(' ')[0],
      val: Number(g.reproducciones || 0),
      color: g.color_hex || '#8B5CF6',
    }));
    const maxVal = Math.max(...data.map((d) => d.val), 1);
    const barW = Math.max(12, (w - 40) / Math.max(data.length, 1) - 8);
    data.forEach((d, i) => {
      const x = 24 + i * (barW + 8);
      const barH = ((h - 48) * d.val) / maxVal;
      const y = h - 26 - barH;
      ctx.fillStyle = d.color;
      drawSafeRoundRect(ctx, x, y, barW, barH, 6);
      ctx.fillStyle = textColor;
      ctx.font = 'bold 10px Inter';
      ctx.textAlign = 'center';
      ctx.fillText(d.val, x + barW / 2, y - 5);
      ctx.font = '9px Inter';
      ctx.fillText(d.label, x + barW / 2, h - 10);
    });
  }

  const cCanvas = document.getElementById('countryChart');
  if (cCanvas && cCanvas.clientWidth > 0) {
    const dpr = window.devicePixelRatio || 1;
    cCanvas.width = cCanvas.clientWidth * dpr;
    cCanvas.height = cCanvas.clientHeight * dpr;
    const ctx = cCanvas.getContext('2d');
    ctx.scale(dpr, dpr);
    const w = cCanvas.clientWidth;
    const h = cCanvas.clientHeight;
    ctx.clearRect(0, 0, w, h);

    const entries = cachedStats.countryChart || [];
    const total = entries.reduce((a, b) => a + Number(b.reproducciones || 0), 0) || 1;
    const palette = ['#8B5CF6', '#EC4899', '#14B8A6', '#F59E0B', '#6366F1'];
    const cx = w * 0.32;
    const cy = h * 0.5;
    const r = Math.max(20, Math.min(cx, cy) - 14);
    let startAngle = -Math.PI / 2;
    entries.forEach((entry, idx) => {
      const slice = (Number(entry.reproducciones || 0) / total) * Math.PI * 2;
      ctx.beginPath();
      ctx.moveTo(cx, cy);
      ctx.arc(cx, cy, r, startAngle, startAngle + slice);
      ctx.closePath();
      ctx.fillStyle = palette[idx % palette.length];
      ctx.fill();
      startAngle += slice;
    });
    ctx.beginPath();
    ctx.arc(cx, cy, r * 0.55, 0, Math.PI * 2);
    ctx.fillStyle = isDark ? '#14121E' : '#FFFFFF';
    ctx.fill();
    entries.forEach((entry, idx) => {
      const ly = 34 + idx * 32;
      ctx.fillStyle = palette[idx % palette.length];
      ctx.fillRect(w * 0.62, ly - 8, 10, 10);
      ctx.fillStyle = textColor;
      ctx.font = 'bold 10px Inter';
      ctx.textAlign = 'left';
      ctx.fillText(entry.pais, w * 0.62 + 15, ly);
      ctx.font = '9px Inter';
      ctx.fillText(`${entry.reproducciones} repr. (${entry.porcentaje}%)`, w * 0.62 + 15, ly + 12);
    });
  }

  const tCanvas = document.getElementById('timelineChart');
  if (tCanvas && tCanvas.clientWidth > 0) {
    const dpr = window.devicePixelRatio || 1;
    tCanvas.width = tCanvas.clientWidth * dpr;
    tCanvas.height = tCanvas.clientHeight * dpr;
    const ctx = tCanvas.getContext('2d');
    ctx.scale(dpr, dpr);
    const w = tCanvas.clientWidth;
    const h = tCanvas.clientHeight;
    ctx.clearRect(0, 0, w, h);

    const points = cachedStats.timeline || [];
    if (!points.length) return;
    const values = points.map((p) => Number(p.reproducciones || 0));
    const months = points.map((p) => p.label);
    const maxV = Math.max(...values, 1);
    const denom = Math.max(values.length - 1, 1);

    ctx.strokeStyle = '#A855F7';
    ctx.lineWidth = 3;
    ctx.beginPath();
    values.forEach((v, i) => {
      const x = values.length === 1 ? w / 2 : 28 + (i * (w - 56)) / denom;
      const y = h - 30 - ((h - 56) * v) / maxV;
      if (i === 0) ctx.moveTo(x, y);
      else ctx.lineTo(x, y);
    });
    ctx.stroke();

    values.forEach((v, i) => {
      const x = values.length === 1 ? w / 2 : 28 + (i * (w - 56)) / denom;
      const y = h - 30 - ((h - 56) * v) / maxV;
      ctx.fillStyle = '#EC4899';
      ctx.beginPath();
      ctx.arc(x, y, 4.5, 0, Math.PI * 2);
      ctx.fill();
      ctx.fillStyle = textColor;
      ctx.font = 'bold 10px Inter';
      ctx.textAlign = 'center';
      ctx.fillText(v, x, y - 9);
      ctx.font = '9px Inter';
      if (values.length <= 7 || i % 2 === 0 || i === values.length - 1) {
        ctx.fillText(months[i], x, h - 10);
      }
    });
  }
}

const SQL_BLOCKS = [
  {
    cat: 'A. KPIs Generales de UCG_AppMusical (por usuario)',
    sql: `SELECT
  (SELECT COUNT(*) FROM canciones) AS total_canciones,
  (SELECT COUNT(*) FROM artistas)  AS total_artistas,
  (SELECT COUNT(*) FROM generos)   AS total_generos,
  COUNT(h.id_reproduccion)         AS total_reproducciones,
  ROUND(COALESCE(SUM(TIME_TO_SEC(h.duracion_escuchada)), 0) / 3600, 1) AS horas_acumuladas
FROM historial_reproducciones h
WHERE h.fecha_reproduccion >= '2026-01-01 00:00:00'
  AND h.fecha_reproduccion <  '2027-01-01 00:00:00';`,
  },
  {
    cat: 'B. Top 10 Canciones con Portada de Álbum y Audio',
    sql: `SELECT c.titulo, a.nombre AS artista, al.portada, c.emoji, c.audio_url,
       COUNT(h.id_reproduccion) AS reproducciones
FROM historial_reproducciones h
INNER JOIN canciones c ON h.id_cancion = c.id_cancion
INNER JOIN albumes al  ON c.id_album = al.id_album
INNER JOIN artistas a  ON al.id_artista = a.id_artista
GROUP BY c.id_cancion, c.titulo, a.nombre, al.portada, c.emoji, c.audio_url
ORDER BY reproducciones DESC
LIMIT 10;`,
  },
  {
    cat: 'C. Artistas y Géneros N:M (artistas_has_generos)',
    sql: `SELECT a.nombre, a.pais_origen,
       GROUP_CONCAT(DISTINCT g.nombre ORDER BY g.nombre SEPARATOR ', ') AS generos
FROM artistas a
LEFT JOIN artistas_has_generos ahg ON a.id_artista = ahg.artistas_id_artista
LEFT JOIN generos g                ON ahg.generos_id_genero = g.id_genero
GROUP BY a.id_artista, a.nombre, a.pais_origen
ORDER BY a.nombre ASC;`,
  },
  {
    cat: 'D. Actividad por Usuario (tabla usuarios)',
    sql: `SELECT u.nombre_usuario, COUNT(h.id_reproduccion) AS reproducciones,
       ROUND(COALESCE(SUM(TIME_TO_SEC(h.duracion_escuchada)), 0) / 3600, 1) AS horas
FROM usuarios u
LEFT JOIN historial_reproducciones h ON u.id_usuario = h.usuarios_id_usuario
GROUP BY u.id_usuario, u.nombre_usuario
ORDER BY reproducciones DESC;`,
  },
];

function renderSqlBlocks() {
  document.getElementById('sqlQueriesContainer').innerHTML = SQL_BLOCKS.map(
    (b, idx) => `
    <div class="p-4 rounded-2xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50 space-y-2">
      <div class="flex items-center justify-between">
        <h4 class="font-bold text-sm text-purple-600 dark:text-purple-300">${escapeHtml(b.cat)}</h4>
        <button onclick="copySqlCode(${idx})" class="px-3 py-1 rounded-lg bg-purple-500/15 hover:bg-purple-500/25 text-xs font-bold text-purple-600 dark:text-purple-300">📋 Copiar SQL</button>
      </div>
      <pre class="p-3.5 rounded-xl bg-slate-950 text-purple-200 text-[11px] font-mono overflow-x-auto leading-relaxed">${escapeHtml(b.sql)}</pre>
    </div>
  `
  ).join('');
}

function copySqlCode(idx) {
  const text = SQL_BLOCKS[idx].sql;
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(text).then(() => showToast('📋 Consulta SQL copiada'));
    return;
  }
  const ta = document.createElement('textarea');
  ta.value = text;
  document.body.appendChild(ta);
  ta.select();
  document.execCommand('copy');
  document.body.removeChild(ta);
  showToast('📋 Consulta SQL copiada');
}

// =============================================================================
// INICIALIZACIÓN
// =============================================================================
async function initApp() {
  restorePreferences();

  const urlParams = new URLSearchParams(window.location.search);
  if (urlParams.has('user_id')) {
    const qUid = Math.max(0, Number(urlParams.get('user_id')) || 0);
    activeUserId = qUid;
    try {
      localStorage.setItem('soundsync_user_id', String(activeUserId));
    } catch (_) {}
  }

  // Restaurar última canción reproducida en la sesión al cambiar de página
  try {
    const savedSong = sessionStorage.getItem('soundsync_last_song');
    if (savedSong) {
      const parsed = JSON.parse(savedSong);
      if (parsed && parsed.id) currentSong = parsed;
    }
  } catch (_) {}

  // Eventos del reproductor MP3 real
  const audio = document.getElementById('realAudioPlayer');
  if (audio) {
    audio.addEventListener('ended', () => {
      if (activePlaybackMode !== 'mp3') return;
      if (isRepeat) {
        audio.currentTime = 0;
        flushCurrentPlayback(true);
        audio.play().catch(() => {});
      } else {
        flushCurrentPlayback(true);
        playNextSong();
      }
    });
    audio.addEventListener('error', () => {
      if (activePlaybackMode === 'mp3') {
        activePlaybackMode = 'simulated';
        const lbl = document.getElementById('playerModeLabel');
        if (lbl) lbl.textContent = 'Reproduciendo (Simulado)';
        showToast('⚠️ No se pudo cargar el archivo MP3; usando modo simulado.');
      }
    });
  }

  document.addEventListener('click', (e) => {
    const wrap = document.getElementById('globalSearchWrapper');
    const dropdown = document.getElementById('searchDropdown');
    if (wrap && dropdown && !wrap.contains(e.target)) {
      dropdown.classList.add('hidden');
    }
  });

  window.addEventListener('resize', () => {
    if (CURRENT_PAGE === 'stats') renderCharts();
  });

  try {
    const data = await apiRequest(`api/bootstrap.php?user_id=${activeUserId}`);
    cachedGeneros = data.generos || [];
    cachedUsuarios = data.usuarios || [];
    cachedHome = data.home || null;

    if (!sessionStorage.getItem('soundsync_last_song') && data.initialSong) {
      currentSong = data.initialSong;
    }
    if (Array.isArray(data.initialQueue) && data.initialQueue.length) currentQueue = data.initialQueue;

    syncUserSelects();
    updatePlayerUI();

    if (CURRENT_PAGE === 'home') {
      renderHome();
    } else if (CURRENT_PAGE === 'catalog') {
      await loadCatalogView();
      if (urlParams.get('section') === 'artists') showCatalogSection('artists');
      if (urlParams.get('section') === 'genres') showCatalogSection('genres');
      if (urlParams.has('album_id')) await openAlbumDetail(Number(urlParams.get('album_id')));
      if (urlParams.has('genre_id')) await openGenreDetail(Number(urlParams.get('genre_id')));
    } else if (CURRENT_PAGE === 'stats') {
      await renderStatsDashboard();
    } else if (CURRENT_PAGE === 'users') {
      renderUsersCards();
    }
  } catch (err) {
    showToast(`⚠️ Error conectando con UCG_AppMusical: ${err.message}`);
  }
}

window.addEventListener('DOMContentLoaded', initApp);
