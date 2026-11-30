<?php
declare(strict_types=1);

$pageKey = $CURRENT_PAGE ?? 'home';
$navClass = static function (string $key) use ($pageKey): string {
    return $key === $pageKey
        ? 'flex flex-col items-center gap-1 text-purple-600 dark:text-white font-bold'
        : 'flex flex-col items-center gap-1 text-slate-500 dark:text-slate-400 font-medium hover:text-purple-500 transition';
};
?>

    <!-- MINI-REPRODUCTOR PERSISTENTE + BARRA DE NAVEGACIÓN INFERIOR POR PÁGINAS -->
    <div class="fixed bottom-0 left-0 right-0 z-40 max-w-6xl mx-auto">
      <div class="mx-3 mb-1.5 rounded-2xl bg-[#1E1B29] dark:bg-[#1E1A2E] text-white border border-purple-500/40 shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-3 py-2 gap-3">
          <div onclick="openFullPlayer()" class="flex items-center gap-3 flex-1 min-w-0 cursor-pointer">
            <div id="miniCover" class="w-10 h-10 rounded-lg bg-gradient-to-br from-fuchsia-600 to-purple-900 flex items-center justify-center font-extrabold text-sm shrink-0 shadow overflow-hidden">💜</div>
            <div class="min-w-0">
              <div class="flex items-center gap-2">
                <p id="miniTitle" class="font-bold text-sm truncate">FULANITO</p>
                <div id="miniEqBars" class="hidden items-end gap-0.5 h-3">
                  <span class="w-0.5 h-full bg-purple-400 eq-bar"></span>
                  <span class="w-0.5 h-full bg-fuchsia-400 eq-bar" style="animation-delay:0.2s"></span>
                  <span class="w-0.5 h-full bg-purple-300 eq-bar" style="animation-delay:0.4s"></span>
                </div>
              </div>
              <p id="miniArtist" class="text-[11px] text-purple-300 truncate">Becky G</p>
            </div>
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <button onclick="togglePlayPause()" id="miniPlayBtn" class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-base">▶</button>
            <button onclick="playNextSong()" class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-base">⏭</button>
          </div>
        </div>
        <div class="w-full h-1 bg-white/15">
          <div id="miniProgressBar" class="h-full bg-gradient-to-r from-purple-400 to-fuchsia-400 transition-all duration-300" style="width: 35%"></div>
        </div>
      </div>

      <nav class="bg-white/95 dark:bg-[#12101A]/95 backdrop-blur-xl border-t border-purple-200 dark:border-purple-900/50 px-2 py-2 grid grid-cols-4">
        <a href="<?= $APP_BASE ?>/" class="<?= $navClass('home') ?>">
          <span class="text-lg">💿</span>
          <span class="text-[11px]">Inicio</span>
        </a>
        <a href="<?= $APP_BASE ?>/catalogo" class="<?= $navClass('catalog') ?>">
          <span class="text-lg">🪐</span>
          <span class="text-[11px]">Catálogo</span>
        </a>
        <a href="<?= $APP_BASE ?>/estadisticas" class="<?= $navClass('stats') ?>">
          <span class="text-lg">📊</span>
          <span class="text-[11px]">Estadísticas</span>
        </a>
        <a href="<?= $APP_BASE ?>/usuarios" class="<?= $navClass('users') ?>">
          <span class="text-lg">👥</span>
          <span class="text-[11px]">Usuarios</span>
        </a>
      </nav>
    </div>

    <!-- REPRODUCTOR A PANTALLA COMPLETA -->
    <div id="fullPlayerModal" class="hidden fixed inset-0 z-50 bg-[#F6F4FF] dark:bg-[#09080E] flex flex-col justify-between p-5 max-w-xl mx-auto overflow-y-auto">
      <div class="flex items-center justify-between">
        <button onclick="closeFullPlayer()" class="p-2 rounded-full hover:bg-purple-500/15 text-xl font-bold">⌄</button>
        <span id="playerModeLabel" class="text-xs font-bold uppercase tracking-widest text-purple-600 dark:text-purple-300">Reproduciendo</span>
        <button onclick="openSongDetailModal(currentSong.id); closeFullPlayer();" class="p-2 rounded-full hover:bg-purple-500/15 text-xl font-bold" title="Detalle BDDR">⋮</button>
      </div>

      <div class="my-4 flex flex-col items-center">
        <div id="fullCover" class="w-64 h-64 sm:w-72 sm:h-72 rounded-3xl bg-gradient-to-br from-fuchsia-600 via-purple-700 to-indigo-900 shadow-2xl shadow-purple-700/40 flex flex-col items-center justify-center p-6 text-center text-white relative overflow-hidden">
          <img id="fullCoverImg" src="" alt="Portada" class="hidden absolute inset-0 w-full h-full object-cover" />
          <span id="fullCoverEmoji" class="text-6xl mb-3 relative z-10">💜</span>
          <span id="fullCoverAlbum" class="text-xs font-extrabold uppercase tracking-widest px-3 py-1 rounded-full bg-black/50 backdrop-blur relative z-10 mt-auto">ESQUEMAS</span>
        </div>
      </div>

      <div class="space-y-4">
        <div>
          <h2 id="fullTitle" class="text-2xl font-extrabold tracking-tight">FULANITO</h2>
          <button onclick="openCurrentArtistModal()" class="text-sm text-slate-600 dark:text-slate-300 hover:text-purple-500 font-semibold flex items-center gap-1 mt-0.5">
            <span id="fullArtist">Becky G</span> <span>›</span>
          </button>
        </div>

        <div class="grid grid-cols-4 gap-2 py-1">
          <button onclick="openQueueModal()" class="flex flex-col items-center gap-1 p-2.5 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-600 dark:text-emerald-300 hover:bg-emerald-500/20 transition">
            <span class="text-lg">☰▶</span>
            <span class="text-[10px] font-bold">Cola</span>
          </button>
          <button onclick="openCurrentAlbumFromPlayer()" class="flex flex-col items-center gap-1 p-2.5 rounded-2xl bg-purple-500/10 border border-purple-500/30 text-purple-600 dark:text-purple-300 hover:bg-purple-500/20 transition">
            <span class="text-lg">💿</span>
            <span class="text-[10px] font-bold">Álbum</span>
          </button>
          <button onclick="closeFullPlayer(); openSongDetailModal(currentSong.id);" class="flex flex-col items-center gap-1 p-2.5 rounded-2xl bg-sky-500/10 border border-sky-500/30 text-sky-600 dark:text-sky-300 hover:bg-sky-500/20 transition">
            <span class="text-lg">📊</span>
            <span class="text-[10px] font-bold">Ficha BDDR</span>
          </button>
          <button onclick="openCurrentArtistModal()" class="flex flex-col items-center gap-1 p-2.5 rounded-2xl bg-fuchsia-500/10 border border-fuchsia-500/30 text-fuchsia-600 dark:text-fuchsia-300 hover:bg-fuchsia-500/20 transition">
            <span class="text-lg">👤</span>
            <span class="text-[10px] font-bold">Artista</span>
          </button>
        </div>

        <div>
          <input id="progressSlider" type="range" min="0" max="100" value="35" oninput="seekProgress(this.value)"
            class="w-full accent-purple-500 cursor-pointer h-1.5 rounded-lg bg-purple-200 dark:bg-purple-950" />
          <div class="flex justify-between text-[11px] text-slate-500 dark:text-slate-400 font-mono mt-1">
            <span id="currentTimeLabel">00:55</span>
            <span id="totalTimeLabel">02:38</span>
          </div>
        </div>

        <div class="flex items-center justify-between pt-1 pb-3">
          <button onclick="toggleRepeatMode()" id="repeatBtn" title="Repetir canción" class="p-3 rounded-full text-lg text-sky-400 hover:bg-sky-500/15 transition">🔁</button>
          <button onclick="playPrevSong()" class="p-3 rounded-full text-2xl hover:bg-purple-500/15 transition">⏮</button>
          <button onclick="togglePlayPause()" id="fullPlayBtn" class="w-16 h-16 rounded-full bg-purple-600 hover:bg-purple-500 text-white text-2xl flex items-center justify-center shadow-xl shadow-purple-600/40 transition">▶</button>
          <button onclick="playNextSong()" class="p-3 rounded-full text-2xl hover:bg-purple-500/15 transition">⏭</button>
          <button onclick="toggleShuffleMode()" id="shuffleBtn" title="Modo aleatorio" class="p-3 rounded-full text-lg text-orange-400 hover:bg-orange-500/15 transition">🔀</button>
        </div>
      </div>
    </div>

    <!-- MODAL SOUNDSYNC WRAPPED -->
    <div id="wrappedModal" class="hidden fixed inset-0 z-50 bg-black/80 backdrop-blur-md flex items-center justify-center p-4">
      <div class="w-full max-w-md rounded-3xl overflow-hidden shadow-2xl border border-white/20 relative">
        <div class="absolute top-3 left-3 right-3 z-20 space-y-2">
          <div class="grid grid-cols-3 gap-1.5">
            <div class="h-1 rounded-full bg-white/30 overflow-hidden"><div id="wrapBar0" class="h-full bg-white w-full"></div></div>
            <div class="h-1 rounded-full bg-white/30 overflow-hidden"><div id="wrapBar1" class="h-full bg-white w-0"></div></div>
            <div class="h-1 rounded-full bg-white/30 overflow-hidden"><div id="wrapBar2" class="h-full bg-white w-0"></div></div>
          </div>
          <div class="flex items-center justify-between text-white">
            <div class="flex items-center gap-1.5 bg-black/35 px-2.5 py-1 rounded-full text-[11px] font-bold">
              <span>✨ SoundSync Wrapped</span>
              <select id="wrappedYearSelect" onchange="renderWrappedSlide()" class="bg-transparent font-extrabold underline outline-none cursor-pointer">
                <option value="2026" class="text-slate-900">2026</option>
                <option value="2025" class="text-slate-900">2025</option>
              </select>
            </div>
            <button onclick="closeWrappedModal()" class="w-8 h-8 rounded-full bg-black/45 flex items-center justify-center font-bold text-sm hover:bg-black/70">✕</button>
          </div>
        </div>
        <div id="wrappedCardContent" class="min-h-[540px] pt-16 pb-16 px-6 flex flex-col justify-between transition-all duration-300"></div>
        <button onclick="prevWrappedSlide()" class="absolute left-2.5 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-black/40 text-white font-bold flex items-center justify-center hover:bg-black/70">‹</button>
        <button onclick="nextWrappedSlide()" class="absolute right-2.5 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-black/40 text-white font-bold flex items-center justify-center hover:bg-black/70">›</button>
        <div class="absolute bottom-3 left-0 right-0 z-20 flex justify-center">
          <button onclick="showToast('📸 Tarjeta Wrapped generada desde UCG_AppMusical')" class="px-4 py-2 rounded-full bg-black/45 backdrop-blur text-white text-xs font-extrabold flex items-center gap-2 hover:bg-black/65">
            <span>🔗</span> Compartir esta historia
          </button>
        </div>
      </div>
    </div>

    <!-- MODAL AGREGAR ARTISTA (CON GÉNEROS N:M) -->
    <div id="addArtistModal" class="hidden fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="w-full max-w-md rounded-3xl bg-white dark:bg-[#14121E] border border-purple-300 dark:border-purple-700/60 p-5 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-purple-100 dark:border-purple-900/50 pb-3">
          <div>
            <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-300">INSERT INTO artistas + artistas_has_generos</span>
            <h3 class="font-extrabold text-lg mt-0.5">Agregar Artista</h3>
          </div>
          <button onclick="closeAddArtistModal()" class="p-1.5 rounded-full hover:bg-purple-500/15">✕</button>
        </div>
        <form onsubmit="submitNewArtist(event)" class="space-y-3 text-xs">
          <div>
            <label class="block font-bold mb-1">Nombre del Artista *</label>
            <input id="artNameInput" type="text" required placeholder="Ej. Humbe, Junior H, NewJeans..." class="w-full px-3.5 py-2.5 rounded-xl bg-purple-500/10 border border-purple-500/30 outline-none focus:border-purple-500" />
          </div>
          <div class="grid grid-cols-2 gap-2.5">
            <div>
              <label class="block font-bold mb-1">País de Origen</label>
              <input id="artCountryInput" type="text" placeholder="Ej. México, Corea del Sur" class="w-full px-3.5 py-2.5 rounded-xl bg-purple-500/10 border border-purple-500/30 outline-none focus:border-purple-500" />
            </div>
            <div>
              <label class="block font-bold mb-1">Fecha Nacimiento / Debut *</label>
              <input id="artBirthInput" type="date" required value="2001-03-27" class="w-full px-3.5 py-2.5 rounded-xl bg-purple-500/10 border border-purple-500/30 outline-none focus:border-purple-500" />
            </div>
          </div>
          <div>
            <label class="block font-bold mb-1.5">Géneros Musicales (enlazados en artistas_has_generos)</label>
            <div id="artGenresCheckboxes" class="grid grid-cols-2 gap-1.5 max-h-36 overflow-y-auto p-2 rounded-xl bg-purple-500/5 border border-purple-500/20"></div>
          </div>
          <div class="pt-2 flex justify-end gap-2">
            <button type="button" onclick="closeAddArtistModal()" class="px-4 py-2 rounded-xl bg-slate-200 dark:bg-white/10 font-bold">Cancelar</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-500 text-white font-bold shadow">Guardar Artista</button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL AGREGAR CANCIÓN (MP3 LOCAL O YOUTUBE + EMOJI OPCIONAL) -->
    <div id="addSongModal" class="hidden fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-3xl bg-white dark:bg-[#14121E] border border-purple-300 dark:border-purple-700/60 p-5 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-purple-100 dark:border-purple-900/50 pb-3">
          <div>
            <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-fuchsia-500/15 text-fuchsia-600 dark:text-fuchsia-300">INSERT INTO canciones • MP3 / YouTube</span>
            <h3 class="font-extrabold text-lg mt-0.5">Agregar Canción</h3>
          </div>
          <button onclick="closeAddSongModal()" class="p-1.5 rounded-full hover:bg-purple-500/15">✕</button>
        </div>
        <form onsubmit="submitNewSong(event)" class="space-y-3 text-xs">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div class="sm:col-span-2">
              <label class="block font-bold mb-1">Título de la Canción *</label>
              <input id="songTitleInput" type="text" required maxlength="200" placeholder="Ej. Mi Nueva Canción" class="w-full px-3.5 py-2.5 rounded-xl bg-purple-500/10 border border-purple-500/30 outline-none focus:border-purple-500" />
            </div>
            <div>
              <label class="block font-bold mb-1">Álbum *</label>
              <select id="songAlbumInput" required class="w-full px-3 py-2.5 rounded-xl bg-purple-500/10 border border-purple-500/30 outline-none"></select>
            </div>
            <div>
              <label class="block font-bold mb-1">Género *</label>
              <select id="songGenreInput" required class="w-full px-3 py-2.5 rounded-xl bg-purple-500/10 border border-purple-500/30 outline-none"></select>
            </div>
            <div>
              <label class="block font-bold mb-1">Duración (MM:SS o HH:MM:SS) *</label>
              <input id="songDurationInput" type="text" required value="00:03:00" placeholder="00:03:15" class="w-full px-3.5 py-2.5 rounded-xl bg-purple-500/10 border border-purple-500/30 outline-none font-mono" />
            </div>
            <div>
              <label class="block font-bold mb-1">Emoji (opcional si hay portada)</label>
              <input id="songEmojiInput" type="text" maxlength="16" placeholder="🎵 (opcional)" class="w-full px-3.5 py-2.5 rounded-xl bg-purple-500/10 border border-purple-500/30 outline-none" />
            </div>
          </div>

          <div class="p-3 rounded-2xl bg-purple-500/10 border border-purple-500/25 space-y-2">
            <label class="block font-bold">Fuente de Audio: Subir MP3 o Pegar URL de YouTube</label>
            <input id="songAudioUrlInput" type="text" maxlength="255" placeholder="https://www.youtube.com/watch?v=... o uploads/audio/..." class="w-full px-3 py-2 rounded-xl bg-white dark:bg-[#0E0C17] border border-purple-500/30 outline-none text-xs" />
            <div class="flex flex-wrap items-center justify-between gap-2">
              <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-purple-600 hover:bg-purple-500 text-white font-bold cursor-pointer transition">
                <span>📁 Subir archivo MP3</span>
                <input id="songMp3FileInput" type="file" accept=".mp3,audio/mpeg" onchange="uploadSongMp3File(this)" class="hidden" />
              </label>
              <span id="songUploadStatus" class="text-[11px] text-slate-500 dark:text-slate-400">Soporta .mp3 local o enlace de YouTube</span>
            </div>
          </div>

          <div class="pt-2 flex justify-end gap-2">
            <button type="button" onclick="closeAddSongModal()" class="px-4 py-2 rounded-xl bg-slate-200 dark:bg-white/10 font-bold">Cancelar</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-fuchsia-600 hover:bg-fuchsia-500 text-white font-bold shadow">Guardar Canción</button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL EDITAR PORTADA DE ÁLBUM -->
    <div id="editAlbumCoverModal" class="hidden fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="w-full max-w-md rounded-3xl bg-white dark:bg-[#14121E] border border-purple-300 dark:border-purple-700/60 p-5 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-purple-100 dark:border-purple-900/50 pb-3">
          <div>
            <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-purple-500/15 text-purple-600 dark:text-purple-300">UPDATE albumes SET portada</span>
            <h3 id="coverModalAlbumTitle" class="font-extrabold text-lg mt-0.5">Portada del Álbum</h3>
          </div>
          <button onclick="closeEditAlbumCoverModal()" class="p-1.5 rounded-full hover:bg-purple-500/15">✕</button>
        </div>
        <form onsubmit="submitAlbumCover(event)" class="space-y-3 text-xs">
          <div class="flex justify-center">
            <div class="w-36 h-36 rounded-2xl bg-gradient-to-br from-purple-600 to-indigo-900 overflow-hidden flex items-center justify-center shadow-lg relative">
              <img id="coverPreviewImg" src="" alt="Vista previa" class="hidden w-full h-full object-cover" />
              <span id="coverPreviewFallback" class="text-4xl">💿</span>
            </div>
          </div>
          <div>
            <label class="block font-bold mb-1">URL de imagen o ruta almacenada</label>
            <input id="albumCoverUrlInput" type="text" maxlength="255" oninput="updateCoverPreview(this.value)" placeholder="https://... o uploads/covers/..." class="w-full px-3.5 py-2 rounded-xl bg-purple-500/10 border border-purple-500/30 outline-none" />
          </div>
          <div class="flex flex-wrap items-center justify-between gap-2">
            <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-purple-600 hover:bg-purple-500 text-white font-bold cursor-pointer transition">
              <span>📁 Subir imagen local</span>
              <input id="albumCoverFileInput" type="file" accept="image/jpeg,image/png,image/webp,image/gif" onchange="uploadAlbumCoverFile(this)" class="hidden" />
            </label>
            <span id="coverUploadStatus" class="text-[11px] text-slate-500 dark:text-slate-400">JPG, PNG, WEBP o GIF</span>
          </div>
          <div class="pt-2 flex justify-end gap-2">
            <button type="button" onclick="clearAlbumCoverInput()" class="px-3 py-2 rounded-xl bg-rose-500/15 text-rose-600 dark:text-rose-300 font-bold">Quitar</button>
            <button type="button" onclick="closeEditAlbumCoverModal()" class="px-4 py-2 rounded-xl bg-slate-200 dark:bg-white/10 font-bold">Cancelar</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-500 text-white font-bold shadow">Guardar Portada</button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL AGREGAR USUARIO -->
    <div id="addUserModal" class="hidden fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="w-full max-w-md rounded-3xl bg-white dark:bg-[#14121E] border border-purple-300 dark:border-purple-700/60 p-5 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-purple-100 dark:border-purple-900/50 pb-3">
          <div>
            <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-300">INSERT INTO usuarios</span>
            <h3 class="font-extrabold text-lg mt-0.5">Crear Nuevo Usuario</h3>
          </div>
          <button onclick="closeAddUserModal()" class="p-1.5 rounded-full hover:bg-purple-500/15">✕</button>
        </div>
        <form onsubmit="submitNewUser(event)" class="space-y-3 text-xs">
          <div>
            <label class="block font-bold mb-1">Nombre de Usuario *</label>
            <input id="newUserNameInput" type="text" required maxlength="45" placeholder="Ej. Camila López" class="w-full px-3.5 py-2.5 rounded-xl bg-purple-500/10 border border-purple-500/30 outline-none focus:border-purple-500" />
          </div>
          <div class="pt-2 flex justify-end gap-2">
            <button type="button" onclick="closeAddUserModal()" class="px-4 py-2 rounded-xl bg-slate-200 dark:bg-white/10 font-bold">Cancelar</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-500 text-white font-bold shadow">Crear Usuario</button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL FICHA RELACIONAL DE ARTISTA / CANCIÓN -->
    <div id="entityDetailModal" class="hidden fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="w-full max-w-2xl max-h-[85vh] overflow-y-auto rounded-3xl bg-white dark:bg-[#14121E] border border-purple-300 dark:border-purple-700/60 p-5 shadow-2xl space-y-4">
        <div class="flex items-start justify-between gap-3 border-b border-purple-100 dark:border-purple-900/50 pb-3">
          <div id="entityModalHeader"></div>
          <button onclick="closeEntityModal()" class="p-2 rounded-full hover:bg-purple-500/15 font-bold">✕</button>
        </div>
        <div id="entityModalBody" class="space-y-4"></div>
      </div>
    </div>

    <!-- MODAL COLA DE REPRODUCCIÓN -->
    <div id="queueModal" class="hidden fixed inset-0 z-50 bg-black/65 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="w-full max-w-md rounded-3xl bg-white dark:bg-[#14121E] border border-purple-300 dark:border-purple-700/60 p-5 shadow-2xl space-y-4">
        <div class="flex items-center justify-between">
          <h3 id="queueModalTitle" class="font-extrabold text-base">Cola actual</h3>
          <button onclick="closeQueueModal()" class="p-1.5 rounded-full hover:bg-purple-500/15">✕</button>
        </div>
        <div id="queueModalContent" class="space-y-2 max-h-72 overflow-y-auto"></div>
      </div>
    </div>

    <!-- TOAST -->
    <div id="toastBox" class="hidden fixed top-20 left-1/2 -translate-x-1/2 z-50 px-4 py-2.5 rounded-full bg-[#241E36] text-white text-xs font-semibold shadow-xl border border-purple-400/40"></div>

  </div>

  <script src="https://www.youtube.com/iframe_api"></script>
  <script src="<?= $APP_BASE ?>/assets/js/app.js"></script>
</body>
</html>
