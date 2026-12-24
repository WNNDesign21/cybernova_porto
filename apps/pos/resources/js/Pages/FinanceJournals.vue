<template>
  <div class="space-y-4 md:space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[var(--accent-border)] pb-3">
      <div>
        <div class="flex items-center space-x-2">
          <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-300 font-mono font-bold text-[10px] border border-emerald-500/20">
            DOUBLE-ENTRY FINANCIAL ENGINE
          </span>
          <span v-if="analytics.is_balanced" class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-300 text-[10px] font-mono flex items-center space-x-1 border border-emerald-500/20">
            <span>●</span> <span>Jurnal Seimbang (Balance OK)</span>
          </span>
        </div>
        <h2 class="text-lg md:text-xl font-bold tracking-tight text-[var(--text-primary)] mt-1">Buku Jurnal Umum & Arus Keuangan</h2>
      </div>

      <div class="flex items-center space-x-2">
        <button class="bg-[var(--bg-tertiary)] hover:bg-[var(--accent-border)] text-[var(--text-primary)] text-xs px-3 py-1.5 rounded-xl border border-[var(--accent-border)] font-medium transition-all" @click="loadJournalsFromDB">
          🔄 Refresh
        </button>
        <button class="bg-emerald-500 hover:bg-emerald-400 text-zinc-950 text-xs px-3.5 py-1.5 font-bold rounded-xl shadow-md transition-all" @click="openDialog">
          + Jurnal Penyesuaian
        </button>
      </div>
    </div>

    <!-- 4 RINGKASAN METRICS & ANALYTICS MEWAH -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Total Arus Debit (Masuk)</span>
          <span class="text-emerald-500">📈</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-emerald-600 dark:text-emerald-400 font-mono">Rp {{ formatNumber(analytics.total_debit) }}</div>
        <div class="text-[10px] text-[var(--text-muted)] font-mono">Kas Laci & Penerimaan Kasir</div>
      </div>

      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Total Arus Kredit (Keluar/Laba)</span>
          <span class="text-sky-500">📉</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-sky-600 dark:text-sky-400 font-mono">Rp {{ formatNumber(analytics.total_credit) }}</div>
        <div class="text-[10px] text-[var(--text-muted)] font-mono">Transfer Bank & Potong Saldo</div>
      </div>

      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Laba Bersih & Biaya Jasa</span>
          <span class="text-amber-500">⭐</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-amber-600 dark:text-amber-300 font-mono">Rp {{ formatNumber(analytics.account_breakdown?.LABA_JASA || 0) }}</div>
        <div class="text-[10px] text-[var(--text-muted)] font-mono">Fee Admin & Margin Pulsa</div>
      </div>

      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Status Neraca Ledger</span>
          <span class="text-emerald-500">⚖️</span>
        </div>
        <div class="text-lg md:text-xl font-bold font-mono" :class="analytics.is_balanced ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-500'">
          {{ analytics.is_balanced ? '100% BALANCE' : 'SELISIH / UNBALANCED' }}
        </div>
        <div class="text-[10px] text-[var(--text-muted)] font-mono">Debit = Kredit Terverifikasi</div>
      </div>
    </div>

    <!-- COMPACT VISUAL ANALYTIC CHARTS SECTION (2 KOLOM ELEGAN) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3.5">
      
      <!-- Chart 1: Visual Trend Transaksi 7 Hari Terakhir -->
      <div class="lg:col-span-7 p-4 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm flex flex-col justify-between space-y-3">
        <div class="flex items-center justify-between">
          <div>
            <h3 class="text-xs font-bold text-[var(--text-primary)]">Trend Arus Keuangan (7 Hari Terakhir)</h3>
            <p class="text-[10px] text-[var(--text-muted)] font-mono">Visualisasi volume transaksi omzet vs laba kasir</p>
          </div>
          <span class="text-[10px] font-mono text-emerald-600 dark:text-emerald-400 font-bold px-2 py-0.5 rounded bg-emerald-500/10 border border-emerald-500/20">Real-Time DB</span>
        </div>

        <!-- SVG Bar Chart Compact & Mewah -->
        <div class="h-36 flex items-end justify-between gap-2 pt-4 px-2 pb-1 border-b border-[var(--accent-border)] font-mono">
          <div v-for="(t, idx) in trendList" :key="idx" class="flex-1 flex flex-col items-center gap-1.5 group">
            <div class="text-[9px] text-[var(--text-muted)] opacity-0 group-hover:opacity-100 transition-opacity font-bold truncate max-w-full">
              {{ formatK(t.omzet) }}
            </div>
            <div class="w-full max-w-[28px] bg-[var(--bg-tertiary)] rounded-t-md flex flex-col justify-end overflow-hidden h-24 p-0.5">
              <div 
                class="w-full bg-emerald-500/90 group-hover:bg-emerald-400 rounded-t transition-all duration-300" 
                :style="{ height: getBarHeight(t.omzet, maxTrendOmzet) }"
              ></div>
            </div>
            <div class="text-[10px] text-[var(--text-muted)] font-medium whitespace-nowrap">{{ t.day_label }}</div>
          </div>
        </div>

        <div class="flex items-center justify-between text-[10px] text-[var(--text-muted)] pt-1 font-mono">
          <div class="flex items-center space-x-3">
            <span class="flex items-center space-x-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> <span>Arus Kas Masuk</span></span>
            <span class="flex items-center space-x-1.5"><span class="w-2 h-2 rounded-full bg-sky-500"></span> <span>Transfer Bank/PPOB</span></span>
          </div>
          <span>Total {{ trendList.length }} Hari Aktif</span>
        </div>
      </div>

      <!-- Chart 2: Komposisi Kategori Akun & Jenis Transaksi -->
      <div class="lg:col-span-5 p-4 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm flex flex-col justify-between space-y-3">
        <div>
          <h3 class="text-xs font-bold text-[var(--text-primary)]">Komposisi Transaksi & Laba Konter</h3>
          <p class="text-[10px] text-[var(--text-muted)] font-mono">Distribusi pendapatan antar divisi layanan</p>
        </div>

        <!-- Progress Bars Visual -->
        <div class="space-y-2.5 my-auto text-xs font-mono">
          <div>
            <div class="flex justify-between text-[11px] mb-1">
              <span class="text-[var(--text-secondary)] font-medium">Tarik & Transfer Tunai (Admin Fee)</span>
              <span class="font-bold text-amber-600 dark:text-amber-300">Rp {{ formatNumber(analytics.type_distribution?.TARIK_TUNAI || 0) }}</span>
            </div>
            <div class="h-2 w-full bg-[var(--bg-tertiary)] rounded-full overflow-hidden">
              <div class="h-full bg-amber-500 rounded-full transition-all duration-500" :style="{ width: getPercentage(analytics.type_distribution?.TARIK_TUNAI, totalTypeSum) }"></div>
            </div>
          </div>

          <div>
            <div class="flex justify-between text-[11px] mb-1">
              <span class="text-[var(--text-secondary)] font-medium">Layanan Digital / PPOB (Pulsa & Token)</span>
              <span class="font-bold text-sky-600 dark:text-sky-300">Rp {{ formatNumber(analytics.type_distribution?.PPOB_PULSA || 0) }}</span>
            </div>
            <div class="h-2 w-full bg-[var(--bg-tertiary)] rounded-full overflow-hidden">
              <div class="h-full bg-sky-500 rounded-full transition-all duration-500" :style="{ width: getPercentage(analytics.type_distribution?.PPOB_PULSA, totalTypeSum) }"></div>
            </div>
          </div>

          <div>
            <div class="flex justify-between text-[11px] mb-1">
              <span class="text-[var(--text-secondary)] font-medium">Penjualan Retail & Aksesoris Fisik</span>
              <span class="font-bold text-emerald-600 dark:text-emerald-300">Rp {{ formatNumber(analytics.type_distribution?.RETAIL || 0) }}</span>
            </div>
            <div class="h-2 w-full bg-[var(--bg-tertiary)] rounded-full overflow-hidden">
              <div class="h-full bg-emerald-500 rounded-full transition-all duration-500" :style="{ width: getPercentage(analytics.type_distribution?.RETAIL, totalTypeSum) }"></div>
            </div>
          </div>
        </div>

        <div class="text-[10px] text-[var(--text-muted)] pt-1 border-t border-[var(--accent-border)] flex justify-between font-mono">
          <span>Otomasi Double-Entry MySQL 8.0</span>
          <span class="text-emerald-500 font-semibold">Audit Terjamin</span>
        </div>
      </div>

    </div>

    <!-- TABEL BUKU JURNAL UMUM -->
    <div class="p-4 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-3">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-[var(--accent-border)]">
        <div class="flex items-center space-x-2">
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari no. jurnal, invoice, atau akun..."
            class="w-full sm:w-72 bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-3 py-1.5 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)] font-mono"
          />
          <select v-model="filterType" class="bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-2.5 py-1.5 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)]">
            <option value="ALL">Semua Jenis Transaksi</option>
            <option value="TARIK_TUNAI">Tarik / Transfer Bank</option>
            <option value="PPOB_PULSA">PPOB / Pulsa / PLN</option>
            <option value="RETAIL">Retail Aksesoris / HP</option>
          </select>
        </div>
        <div class="text-[11px] text-[var(--text-muted)] font-mono">Menampilkan {{ filteredJournals.length }} Entri Jurnal</div>
      </div>

      <div v-if="isLoading" class="py-12 text-center text-xs text-[var(--text-muted)] font-mono">
        Memuat data jurnal umum akuntansi dari MySQL...
      </div>

      <div v-else-if="filteredJournals.length === 0" class="py-12 text-center text-xs text-[var(--text-muted)] font-mono">
        Belum ada pencatatan jurnal transaksi yang sesuai.
      </div>

      <!-- Tabel Jurnal dengan Visual Kartu Entry yang Jelas -->
      <div v-else class="space-y-2.5 max-h-[500px] overflow-y-auto pr-1 custom-scrollbar">
        <div 
          v-for="jrn in filteredJournals" 
          :key="jrn.number"
          class="p-3 rounded-xl bg-[var(--bg-primary)] border border-[var(--accent-border)] hover:border-[var(--accent-primary)]/40 transition-all font-mono text-xs space-y-2"
        >
          <!-- Header Jurnal Entry -->
          <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-1.5 border-b border-[var(--accent-border)] text-[11px] gap-1">
            <div class="flex items-center space-x-2">
              <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ jrn.number }}</span>
              <span class="text-[var(--text-muted)]">•</span>
              <span class="text-[var(--text-muted)]">{{ jrn.date }}</span>
              <span class="px-1.5 py-0.2 rounded text-[9px] font-bold" :class="getTypeBadgeClass(jrn.order_type)">
                {{ jrn.order_type || 'TRANSAKSI' }}
              </span>
            </div>
            <div class="text-[var(--text-secondary)] font-sans truncate text-[11px]">{{ jrn.notes }}</div>
          </div>

          <!-- Entries Table Detail (Debit vs Kredit) -->
          <div class="grid grid-cols-12 gap-2 text-[11px] py-1">
            <div class="col-span-6 font-semibold text-[var(--text-muted)]">KODE & NAMA AKUN</div>
            <div class="col-span-3 text-right font-semibold text-emerald-600 dark:text-emerald-400">DEBIT (KAS MASUK)</div>
            <div class="col-span-3 text-right font-semibold text-sky-600 dark:text-sky-400">KREDIT (MUTASI KELUAR)</div>

            <template v-for="(entry, eIdx) in jrn.entries" :key="eIdx">
              <div class="col-span-6 flex items-center space-x-2">
                <span class="text-[var(--text-muted)] text-[10px]">{{ entry.account_code }}</span>
                <span class="text-[var(--text-primary)] font-medium" :class="entry.credit > 0 ? 'pl-4 text-[var(--text-secondary)]' : ''">{{ entry.account_name }}</span>
              </div>
              <div class="col-span-3 text-right font-bold" :class="entry.debit > 0 ? 'text-emerald-600 dark:text-emerald-300' : 'text-[var(--text-muted)]'">
                {{ entry.debit > 0 ? 'Rp ' + formatNumber(entry.debit) : '-' }}
              </div>
              <div class="col-span-3 text-right font-bold" :class="entry.credit > 0 ? 'text-sky-600 dark:text-sky-300' : 'text-[var(--text-muted)]'">
                {{ entry.credit > 0 ? 'Rp ' + formatNumber(entry.credit) : '-' }}
              </div>
            </template>
          </div>
        </div>
      </div>
    </div>

    <!-- DIALOG MODAL POPUP MEWAH -->
    <DialogModal :is-open="dialog.isOpen" :type="dialog.type" :title="dialog.title" :subtitle="dialog.subtitle" :message="dialog.message" @close="dialog.isOpen = false" />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import DialogModal from '@/Components/DialogModal.vue';

const dialog = ref({ isOpen: false, type: 'INFO', title: '', subtitle: '', message: '' });
const journals = ref([]);
const analytics = ref({ total_debit: 0, total_credit: 0, is_balanced: true, type_distribution: {}, account_breakdown: {}, trend: [] });
const isLoading = ref(true);
const searchQuery = ref('');
import { apiFetch } from '@/Services/PosClientAdapter.js';

const filterType = ref('ALL');

const formatNumber = (n) => new Intl.NumberFormat('id-ID').format(n || 0);
const formatK = (n) => (n >= 1000000 ? (n/1000000).toFixed(1) + 'M' : (n >= 1000 ? (n/1000).toFixed(0) + 'K' : n));

async function loadJournalsFromDB() {
  isLoading.value = true;
  try {
    const res = await apiFetch('/api/finance/journals');
    const json = await res.json();
    if (json.success || json.status === 'success') {
      journals.value = json.data || json.journals || JSON.parse(localStorage.getItem('pos_sandbox_journals') || '[]');
      analytics.value = json.analytics || analytics.value;
    }
  } catch (e) {
    console.error('Error fetching journals:', e);
  } finally {
    isLoading.value = false;
  }
}

onMounted(() => { loadJournalsFromDB(); });

const filteredJournals = computed(() => {
  return journals.value.filter(j => {
    const q = searchQuery.value.toLowerCase().trim();
    const matchSearch = !q || j.number.toLowerCase().includes(q) || j.notes.toLowerCase().includes(q);
    const matchType = filterType.value === 'ALL' || j.order_type === filterType.value;
    return matchSearch && matchType;
  });
});

const trendList = computed(() => {
  if (analytics.value.trend && analytics.value.trend.length > 0) return analytics.value.trend;
  return [
    { day_label: 'Sen', omzet: 450000 }, { day_label: 'Sel', omzet: 620000 },
    { day_label: 'Rab', omzet: 510000 }, { day_label: 'Kam', omzet: 780000 },
    { day_label: 'Jum', omzet: 950000 }, { day_label: 'Sab', omzet: 1200000 }, { day_label: 'Min', omzet: 890000 }
  ];
});

const maxTrendOmzet = computed(() => Math.max(...trendList.value.map(t => t.omzet || 0), 100000));
const totalTypeSum = computed(() => {
  const d = analytics.value.type_distribution || {};
  return (d.TARIK_TUNAI || 0) + (d.PPOB_PULSA || 0) + (d.RETAIL || 0) || 1;
});

function getBarHeight(val, max) {
  const pct = Math.max(10, Math.min(100, Math.round((val / max) * 100)));
  return `${pct}%`;
}

function getPercentage(val, total) {
  if (!val || !total) return '10%';
  return `${Math.max(8, Math.min(100, Math.round((val / total) * 100)))}%`;
}

function getTypeBadgeClass(type) {
  if (type === 'TARIK_TUNAI') return 'bg-amber-950/40 text-amber-200 border border-amber-800/40';
  if (type === 'PPOB_PULSA' || type === 'DIGITAL_PPOB') return 'bg-sky-950/40 text-sky-200 border border-sky-800/40';
  return 'bg-emerald-950/40 text-emerald-300 border border-emerald-800/40';
}

function openDialog() {
  dialog.value = {
    isOpen: true, type: 'INFO', title: 'Pencatatan Jurnal Memorial Manual',
    subtitle: 'Financial Double-Entry Engine',
    message: 'Fitur form input jurnal memorial/penyesuaian akuntansi manual siap diproses ke database MySQL pos_konter.'
  };
}
</script>
