<template>
  <div v-if="isOpen" class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center z-50 p-4 transition-all animate-fadeIn">
    <div class="pos-card p-6 w-full max-w-md border border-[var(--accent-border)] rounded-2xl shadow-2xl space-y-4 transform transition-all scale-100">
      <!-- Modal Header -->
      <div class="flex items-center space-x-3">
        <div
          class="w-10 h-10 rounded-xl flex items-center justify-center font-bold text-lg shrink-0 border"
          :class="type === 'SUCCESS' ? 'bg-[var(--status-success)]/15 text-[var(--status-success)] border-[var(--status-success)]/30' : type === 'ERROR' ? 'bg-[var(--status-danger)]/15 text-[var(--status-danger)] border-[var(--status-danger)]/30' : 'bg-[var(--accent-primary)]/15 text-[var(--accent-primary)] border-[var(--accent-primary)]/30'"
        >
          <span v-if="type === 'SUCCESS'">✓</span>
          <span v-else-if="type === 'ERROR'">✕</span>
          <span v-else>ℹ</span>
        </div>
        <div class="truncate">
          <h3 class="text-base font-bold text-[var(--text-primary)] leading-tight">{{ title }}</h3>
          <p class="text-[11px] text-[var(--text-muted)] font-mono mt-0.5">{{ subtitle || 'Notifikasi Sistem POS AGEN & KONTER' }}</p>
        </div>
      </div>

      <!-- Modal Body Content -->
      <div
        class="p-4 rounded-xl border text-xs leading-relaxed whitespace-pre-line font-medium"
        :class="type === 'ERROR' ? 'bg-[var(--status-danger)]/10 border-[var(--status-danger)]/30 text-[var(--status-danger)]' : 'bg-[var(--bg-tertiary)] border-[var(--accent-border)] text-[var(--text-primary)]'"
      >
        <div class="font-semibold">{{ message }}</div>
      </div>

      <!-- Extra Details / Error Trace Breakdown -->
      <div v-if="details" class="bg-[var(--bg-secondary)] p-3 rounded-lg border border-[var(--accent-border)] text-[11px] font-mono space-y-1.5 max-h-48 overflow-y-auto">
        <div class="text-[10px] uppercase font-bold tracking-wider text-[var(--text-muted)] border-b border-[var(--accent-border)] pb-1">
          {{ type === 'ERROR' ? 'Detail Diagnostik Error' : 'Ringkasan Rincian' }}
        </div>
        <div v-for="(val, key) in details" :key="key" class="flex justify-between items-start text-[11px] gap-2">
          <span class="text-[var(--text-muted)] shrink-0 font-medium">{{ key }}:</span>
          <span class="font-bold text-[var(--text-primary)] text-right break-all">{{ val }}</span>
        </div>
      </div>

      <!-- Modal Footer Action -->
      <div class="flex justify-end space-x-2 pt-2">
        <button
          class="pos-btn bg-[var(--accent-primary)] text-white text-xs px-6 py-2.5 font-bold shadow-lg rounded-xl transition-transform active:scale-95"
          @click="$emit('close')"
        >
          {{ buttonText || 'Mengerti & Tutup' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  isOpen: Boolean,
  type: {
    type: String,
    default: 'SUCCESS' // 'SUCCESS', 'ERROR', 'INFO'
  },
  title: {
    type: String,
    default: 'Pemberitahuan Sistem'
  },
  subtitle: String,
  message: String,
  details: Object,
  buttonText: String
});

defineEmits(['close']);
</script>

<style scoped>
@keyframes fadeIn {
  from { opacity: 0; transform: scale(0.96); }
  to { opacity: 1; transform: scale(1); }
}
.animate-fadeIn {
  animation: fadeIn 150ms ease-out forwards;
}
</style>
