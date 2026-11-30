  </div>

  <!-- MODAL CREAR / EDITAR REGISTRO -->
  <div id="recordModal" class="hidden fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-3xl bg-white dark:bg-[#14121E] border border-purple-300 dark:border-purple-700/60 p-5 shadow-2xl space-y-4">
      <div class="flex items-center justify-between border-b border-purple-100 dark:border-purple-900/50 pb-3">
        <div>
          <span id="recordModalBadge" class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-purple-500/15 text-purple-600 dark:text-purple-300">INSERT</span>
          <h3 id="recordModalTitle" class="font-extrabold text-lg mt-0.5">Nuevo Registro</h3>
        </div>
        <button onclick="closeRecordModal()" class="p-1.5 rounded-full hover:bg-purple-500/15 font-bold">✕</button>
      </div>

      <form id="recordForm" onsubmit="submitRecordForm(event)" class="space-y-3 text-xs">
        <div id="recordFormFields" class="grid grid-cols-1 sm:grid-cols-2 gap-3"></div>
        <div id="recordFormError" class="hidden p-2.5 rounded-xl bg-rose-500/15 border border-rose-500/40 text-rose-600 dark:text-rose-300 font-semibold"></div>
        <div class="pt-2 flex justify-end gap-2 border-t border-purple-100 dark:border-purple-900/40">
          <button type="button" onclick="closeRecordModal()" class="px-4 py-2 rounded-xl bg-slate-200 dark:bg-white/10 font-bold">Cancelar</button>
          <button type="submit" id="recordSubmitBtn" class="px-5 py-2 rounded-xl bg-purple-600 hover:bg-purple-500 text-white font-extrabold shadow">Guardar</button>
        </div>
      </form>
    </div>
  </div>

  <!-- MODAL CONFIRMAR ELIMINACIÓN EN CASCADA -->
  <div id="deleteModal" class="hidden fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-3xl bg-white dark:bg-[#14121E] border border-rose-400/60 p-5 shadow-2xl space-y-4">
      <div class="flex items-start justify-between gap-2 border-b border-rose-500/20 pb-3">
        <div>
          <span class="text-[10px] font-extrabold uppercase px-2 py-0.5 rounded-full bg-rose-500/15 text-rose-600 dark:text-rose-300">DELETE • ON DELETE CASCADE</span>
          <h3 class="font-extrabold text-lg mt-1">Confirmar eliminación</h3>
        </div>
        <button onclick="closeDeleteModal()" class="p-1.5 rounded-full hover:bg-rose-500/15 font-bold">✕</button>
      </div>

      <div class="space-y-3 text-xs">
        <p id="deleteTargetSummary" class="font-semibold text-sm"></p>
        <div id="cascadeImpactBox" class="p-3.5 rounded-2xl bg-rose-500/10 border border-rose-500/30 space-y-2">
          <p class="font-bold text-rose-600 dark:text-rose-300">Calculando impacto en cascada...</p>
        </div>
        <p class="text-[11px] text-slate-500 dark:text-slate-400">Esta operación ejecuta <code class="font-mono">DELETE</code> directamente en MySQL y no se puede deshacer.</p>
      </div>

      <div class="flex justify-end gap-2 pt-2">
        <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 rounded-xl bg-slate-200 dark:bg-white/10 font-bold text-xs">Cancelar</button>
        <button type="button" id="confirmDeleteBtn" onclick="confirmDeleteRecord()" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-white font-extrabold text-xs shadow">🗑️ Eliminar definitivamente</button>
      </div>
    </div>
  </div>

  <!-- TOAST -->
  <div id="toastBox" class="hidden fixed top-20 left-1/2 -translate-x-1/2 z-50 px-4 py-2.5 rounded-full bg-[#241E36] text-white text-xs font-semibold shadow-xl border border-purple-400/40"></div>

  <script src="<?= $APP_BASE ?>/assets/js/admin.js"></script>
</body>
</html>
