    <main class="px-4 pt-5 space-y-5">
      <section class="rounded-3xl bg-white dark:bg-[#14121E] border border-purple-200 dark:border-purple-900/50 shadow-xl overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-purple-100 dark:border-purple-900/40 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
          <div>
            <div class="flex items-center gap-2">
              <span id="activeTableIcon" class="text-xl">⚙️</span>
              <h2 id="activeTableTitle" class="text-xl font-extrabold tracking-tight">Cargando tabla...</h2>
              <span id="activeTableCount" class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-purple-500/15 text-purple-600 dark:text-purple-300">0</span>
            </div>
            <p id="activeTableDesc" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"></p>
            <p id="activeCascadeNote" class="text-[11px] text-amber-700 dark:text-amber-300 mt-1 font-medium"></p>
          </div>

          <div class="flex flex-wrap items-center gap-2 shrink-0">
            <div class="flex items-center gap-2 px-3 py-2 rounded-xl bg-purple-500/10 border border-purple-500/30">
              <span class="text-xs opacity-70">🔍</span>
              <input id="adminSearchInput" type="text" placeholder="Filtrar registros..." oninput="onAdminSearch(this.value)"
                class="bg-transparent outline-none text-xs w-44 sm:w-56 font-medium placeholder-slate-500 dark:placeholder-slate-400" />
              <button id="adminClearSearchBtn" onclick="clearAdminSearch()" class="hidden text-xs font-bold text-purple-500 hover:underline">✕</button>
            </div>
            <button onclick="openCreateModal()" class="px-4 py-2 rounded-xl bg-gradient-to-r from-purple-600 to-fuchsia-600 hover:opacity-95 text-white text-xs font-extrabold shadow-md shadow-purple-600/30 transition">
              + Nuevo Registro
            </button>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-xs text-left">
            <thead id="adminTableHead" class="bg-purple-50/70 dark:bg-white/[0.03] text-slate-500 dark:text-slate-400 border-b border-purple-100 dark:border-purple-900/40 uppercase text-[10px] tracking-wider"></thead>
            <tbody id="adminTableBody" class="divide-y divide-purple-100/70 dark:divide-purple-900/30"></tbody>
          </table>
        </div>

        <div class="px-4 py-3 border-t border-purple-100 dark:border-purple-900/40 flex flex-wrap items-center justify-between gap-2 text-xs">
          <span id="paginationInfo" class="text-slate-500 dark:text-slate-400 font-medium">Mostrando 0 de 0 registros</span>
          <div class="flex items-center gap-2">
            <select id="pageSizeSelect" onchange="changePageSize(this.value)" class="px-2.5 py-1.5 rounded-lg bg-purple-500/10 border border-purple-500/25 text-xs font-semibold outline-none">
              <option value="15" class="text-slate-900">15 / pág</option>
              <option value="25" selected class="text-slate-900">25 / pág</option>
              <option value="50" class="text-slate-900">50 / pág</option>
              <option value="100" class="text-slate-900">100 / pág</option>
            </select>
            <button id="prevPageBtn" onclick="goToPage(currentPage - 1)" class="px-3 py-1.5 rounded-lg bg-purple-500/10 hover:bg-purple-500/20 disabled:opacity-40 font-bold">‹ Anterior</button>
            <span id="pageNumberLabel" class="font-bold px-2">1 / 1</span>
            <button id="nextPageBtn" onclick="goToPage(currentPage + 1)" class="px-3 py-1.5 rounded-lg bg-purple-500/10 hover:bg-purple-500/20 disabled:opacity-40 font-bold">Siguiente ›</button>
          </div>
        </div>
      </section>
    </main>
