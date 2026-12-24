<template>
  <div class="pos-modal-overlay" v-if="isOpen">
    <div class="pos-modal-card">
      <div class="flex items-center space-x-2 text-[var(--status-danger)] mb-3">
        <svg class="w-6 h-6 stroke-current fill-none stroke-2" viewBox="0 0 24 24">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="12" y1="8" x2="12" y2="12"></line>
          <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
        <h3 class="text-base font-bold">System Exception Intercepted (500)</h3>
      </div>
      <p class="text-xs text-[var(--text-secondary)] mb-4">
        Terjadi kendala operasional pada database/server. Error telah diamankan dan dicatat ke Audit Trail.
      </p>
      <div class="bg-[var(--bg-tertiary)] p-3 rounded text-xs font-mono space-y-1 mb-4 border border-[var(--accent-border)]">
        <div><span class="text-[var(--text-muted)]">Timestamp:</span> {{ errorPayload.timestamp }}</div>
        <div><span class="text-[var(--text-muted)]">Identity:</span> {{ errorPayload.identity }}</div>
        <div><span class="text-[var(--text-muted)]">Ref ID Hash:</span> <span class="text-[var(--accent-primary)]">{{ errorPayload.errorRefId }}</span></div>
      </div>
      <div class="flex justify-end">
        <button class="pos-btn bg-[var(--accent-primary)] text-white text-xs px-4 py-2" @click="closeModal">
          Tutup & Laporkan
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  isOpen: Boolean,
  errorPayload: {
    type: Object,
    default: () => ({
      timestamp: new Date().toISOString(),
      identity: 'USR-MASTER-SUPERADMIN (ULID: 01HZX8...)',
      errorRefId: 'ERR-7B9A2F1C-POS80'
    })
  }
});
const emit = defineEmits(['close']);
function closeModal() {
  emit('close');
}
</script>

<style scoped>
.pos-modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.75);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
}
.pos-modal-card {
  background: var(--bg-card);
  border: 1px solid var(--accent-border);
  border-radius: 0.75rem;
  padding: 1.5rem;
  width: 100%;
  max-width: 480px;
}
</style>
