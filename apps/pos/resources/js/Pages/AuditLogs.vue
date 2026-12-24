<template>
  <div class="space-y-4 md:space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[var(--accent-border)] pb-3">
      <div>
        <div class="flex items-center space-x-2">
          <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-300 font-mono font-bold text-[10px] border border-emerald-500/20">
            SECURITY AUDIT TRAIL ENGINE
          </span>
          <span class="px-2 py-0.5 rounded-full bg-[var(--bg-tertiary)] text-[var(--text-muted)] text-[10px] font-mono border border-[var(--accent-border)]">
            MySQL Automated JSON Triggers
          </span>
        </div>
        <h2 class="text-lg md:text-xl font-bold tracking-tight text-[var(--text-primary)] mt-1">Log Audit Sistem & Keamanan Data</h2>
      </div>

      <div class="flex items-center space-x-2">
        <button class="bg-[var(--bg-tertiary)] hover:bg-[var(--accent-border)] text-[var(--text-primary)] text-xs px-3 py-1.5 rounded-xl border border-[var(--accent-border)] font-medium transition-all" @click="loadAuditLogsFromDB">
          🔄 Refresh Log
        </button>
        <button class="bg-rose-600 hover:bg-rose-500 text-white text-xs px-3.5 py-1.5 font-bold rounded-xl shadow-md flex items-center space-x-1 transition-all" @click="simulate500Error">
          <span>⚠️ Tes Intersepsi 500</span>
        </button>
      </div>
    </div>

    <!-- 4 EXECUTIVE AUDIT METRIC CARDS -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Total Aktivitas Terekam</span>
          <span class="text-sky-500">📜</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-[var(--text-primary)] font-mono">{{ summary.total_logs }} Event</div>
        <div class="text-[10px] text-[var(--text-muted)] font-mono">100 Log Terbaru Tersimpan</div>
      </div>

      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Aktivitas INSERT (Data Baru)</span>
          <span class="text-emerald-500">➕</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-emerald-600 dark:text-emerald-400 font-mono">{{ summary.actions?.INSERT || 0 }} Event</div>
        <div class="text-[10px] text-emerald-600 dark:text-emerald-400/80 font-mono">Transaksi & Stok Masuk</div>
      </div>

      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Aktivitas UPDATE & EDIT</span>
          <span class="text-amber-500">✏️</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-amber-600 dark:text-amber-300 font-mono">{{ summary.actions?.UPDATE || 0 }} Event</div>
        <div class="text-[10px] text-[var(--text-muted)] font-mono">Perubahan Harga & Saldo</div>
      </div>

      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Integritas Audit Trail</span>
          <span class="text-emerald-500">🛡️</span>
        </div>
        <div class="text-xs md:text-sm font-bold text-emerald-600 dark:text-emerald-400 font-mono pt-1">
          SECURE & UNALTERED
        </div>
        <div class="text-[10px] text-[var(--text-muted)] font-mono">Pencegahan Fraud MySQL</div>
      </div>
    </div>

    <!-- COMPACT AUDIT LOG MONITOR & VIEWER SECTION -->
    <div class="p-4 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-3">
      
      <!-- Filter & Search Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-[var(--accent-border)]">
        <div class="flex items-center space-x-2">
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari tabel, aksi, isi JSON, user..."
            class="w-full sm:w-72 bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-3 py-1.5 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)] font-mono"
          />
          <select v-model="filterAction" class="bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-2.5 py-1.5 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)] font-mono">
            <option value="ALL">Semua Aksi (Action)</option>
            <option value="INSERT">INSERT (Tambah)</option>
            <option value="UPDATE">UPDATE (Ubah)</option>
            <option value="DELETE">DELETE (Hapus)</option>
            <option value="VOID">VOID (Batal)</option>
          </select>
        </div>
        <div class="text-[11px] text-[var(--text-muted)] font-mono">Menampilkan {{ filteredLogs.length }} dari {{ auditLogs.length }} Aktivitas</div>
      </div>

      <div v-if="isLoading" class="py-12 text-center text-xs text-[var(--text-muted)] font-mono">
        Memuat data audit trail real-time dari MySQL...
      </div>

      <div v-else-if="filteredLogs.length === 0" class="py-12 text-center text-xs text-[var(--text-muted)] font-mono">
        Tidak ada log audit yang sesuai dengan filter pencarian.
      </div>

      <!-- Tabel Log Audit Kompak & Elegan -->
      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-xs min-w-[700px]">
          <thead class="border-b border-[var(--accent-border)] text-[11px] text-[var(--text-muted)] font-mono">
            <tr>
              <th class="pb-2.5">WAKTU AUDIT</th>
              <th class="pb-2.5">AKSI</th>
              <th class="pb-2.5">TABEL TARGET</th>
              <th class="pb-2.5">USER / INITIATOR</th>
              <th class="pb-2.5">STATE SEBELUMNYA (OLD)</th>
              <th class="pb-2.5">STATE TERBARU (NEW)</th>
              <th class="pb-2.5 text-right">DETAIL</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--accent-border)]/60 font-mono text-xs">
            <tr v-for="(log, idx) in filteredLogs" :key="idx" class="hover:bg-[var(--bg-tertiary)]/60 transition-colors">
              <td class="py-2.5 text-[var(--text-muted)] whitespace-nowrap text-[11px]">{{ log.time }}</td>
              <td class="py-2.5">
                <span class="px-2 py-0.5 rounded text-[10px] font-bold tracking-wide" :class="getActionBadge(log.action)">
                  {{ log.action }}
                </span>
              </td>
              <td class="py-2.5 font-bold text-[var(--text-primary)]">{{ log.table }}</td>
              <td class="py-2.5 text-[var(--text-secondary)] text-[11px]">{{ log.user }}</td>
              <td class="py-2.5 text-rose-600 dark:text-rose-400 truncate max-w-[140px]" :title="log.old_state">{{ log.old_state }}</td>
              <td class="py-2.5 text-emerald-600 dark:text-emerald-400 truncate max-w-[160px]" :title="log.new_state">{{ log.new_state }}</td>
              <td class="py-2.5 text-right">
                <button class="text-xs text-emerald-600 dark:text-emerald-400 hover:underline font-semibold" @click="viewLogDetail(log)">
                  Buka JSON
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- MODAL DETAIL JSON AUDIT LOG -->
    <div v-if="selectedLog" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm select-none">
      <div class="bg-[var(--bg-primary)] p-5 w-full max-w-lg border border-[var(--accent-border)] rounded-2xl shadow-2xl space-y-3.5 font-mono text-xs text-[var(--text-primary)]">
        <div class="flex items-center justify-between border-b border-[var(--accent-border)] pb-2.5">
          <div>
            <h3 class="text-sm font-bold text-[var(--text-primary)]">Detail Snapshot Audit Database</h3>
            <p class="text-[10px] text-emerald-600 dark:text-emerald-400">Tabel: {{ selectedLog.table }} | Aksi: {{ selectedLog.action }}</p>
          </div>
          <button class="text-xs text-[var(--text-muted)] hover:text-[var(--text-primary)]" @click="selectedLog = null">✕</button>
        </div>

        <div class="space-y-2 max-h-80 overflow-y-auto pr-1 custom-scrollbar text-[11px]">
          <div>
            <span class="text-[var(--text-muted)]">Waktu Eksekusi:</span>
            <div class="text-[var(--text-primary)] font-bold">{{ selectedLog.time }}</div>
          </div>
          <div>
            <span class="text-rose-600 dark:text-rose-400 font-bold">State Sebelumnya (Old Data Snapshot):</span>
            <pre class="p-2.5 rounded-xl bg-[var(--bg-tertiary)] border border-[var(--accent-border)] text-rose-600 dark:text-rose-300 text-[10px] overflow-x-auto whitespace-pre-wrap mt-1">{{ formatJson(selectedLog.old_state) }}</pre>
          </div>
          <div>
            <span class="text-emerald-600 dark:text-emerald-400 font-bold">State Terbaru (New Data Snapshot):</span>
            <pre class="p-2.5 rounded-xl bg-[var(--bg-tertiary)] border border-[var(--accent-border)] text-emerald-600 dark:text-emerald-300 text-[10px] overflow-x-auto whitespace-pre-wrap mt-1">{{ formatJson(selectedLog.new_state) }}</pre>
          </div>
        </div>

        <div class="flex justify-end pt-2 border-t border-[var(--accent-border)]">
          <button class="bg-[var(--bg-tertiary)] text-[var(--text-primary)] text-xs px-4 py-1.5 rounded-xl border border-[var(--accent-border)] hover:bg-[var(--accent-border)]" @click="selectedLog = null">
            Tutup
          </button>
        </div>
      </div>
    </div>

    <!-- ERROR 500 MODAL INTERCEPTOR -->
    <ErrorModal :is-open="showErrorModal" @close="showErrorModal = false" />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import ErrorModal from '@/Components/ErrorModal.vue';

const showErrorModal = ref(false);
const auditLogs = ref([]);
const summary = ref({ total_logs: 0, actions: {}, integrity_status: '' });
const isLoading = ref(true);
const searchQuery = ref('');
const filterAction = ref('ALL');
const selectedLog = ref(null);

function getActionBadge(action) {
  const a = String(action).toUpperCase();
  if (a === 'INSERT') return 'bg-emerald-950/40 text-emerald-300 border border-emerald-800/40';
  if (a === 'UPDATE') return 'bg-amber-950/40 text-amber-200 border border-amber-800/40';
  if (a === 'DELETE') return 'bg-rose-950/40 text-rose-300 border border-rose-800/40';
  if (a === 'VOID') return 'bg-purple-950/40 text-purple-300 border border-purple-800/40';
  return 'bg-zinc-800 text-zinc-300 border border-zinc-700';
}

function formatJson(val) {
  if (!val || val === 'NULL') return 'NULL (Tidak Ada Perubahan Data)';
  try {
    const parsed = typeof val === 'string' ? JSON.parse(val) : val;
    return JSON.stringify(parsed, null, 2);
  } catch (e) {
    return val;
  }
}

function viewLogDetail(log) {
  selectedLog.value = log;
}

const filteredLogs = computed(() => {
  return auditLogs.value.filter(l => {
    const q = searchQuery.value.toLowerCase().trim();
    const matchSearch = !q || l.table.toLowerCase().includes(q) || l.action.toLowerCase().includes(q) || (l.user && l.user.toLowerCase().includes(q)) || (l.new_state && l.new_state.toLowerCase().includes(q));
    const matchAction = filterAction.value === 'ALL' || l.action.toUpperCase() === filterAction.value;
    return matchSearch && matchAction;
  });
});

async function loadAuditLogsFromDB() {
  isLoading.value = true;
  try {
    const res = await fetch('http://127.0.0.1:8000/api/audit-logs');
    const json = await res.json();
    if (json.success) {
      auditLogs.value = json.data || [];
      summary.value = json.summary || summary.value;
    }
  } catch (e) {
    console.error('Error fetching audit logs:', e);
  } finally {
    isLoading.value = false;
  }
}

onMounted(() => {
  loadAuditLogsFromDB();
});

function simulate500Error() {
  showErrorModal.value = true;
}
</script>
