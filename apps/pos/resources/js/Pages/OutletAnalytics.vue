<template>
  <div class="space-y-4 md:space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[var(--accent-border)] pb-3">
      <div>
        <div class="flex items-center space-x-2">
          <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-300 font-mono font-bold text-[10px] border border-emerald-500/20">
            MULTI-OUTLET PERFORMANCE ENGINE
          </span>
          <span class="px-2 py-0.5 rounded-full bg-[var(--bg-tertiary)] text-[var(--text-muted)] text-[10px] font-mono border border-[var(--accent-border)]">
            Live MySQL Aggregate
          </span>
        </div>
        <h2 class="text-lg md:text-xl font-bold tracking-tight text-[var(--text-primary)] mt-1">Analitik & Performa Cabang</h2>
      </div>

      <div class="flex items-center space-x-2">
        <button class="bg-[var(--bg-tertiary)] hover:bg-[var(--accent-border)] text-[var(--text-primary)] text-xs px-3 py-1.5 rounded-xl border border-[var(--accent-border)] font-medium transition-all" @click="loadOutletAnalytics">
          🔄 Refresh
        </button>
      </div>
    </div>

    <!-- 4 EXECUTIVE METRICS CARDS -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Total Jaringan Cabang</span>
          <span class="text-sky-500">🏪</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-[var(--text-primary)] font-mono">{{ summary.total_outlets }} Outlet</div>
        <div class="text-[10px] text-emerald-600 dark:text-emerald-400 font-mono">100% Aktif & Terhubung</div>
      </div>

      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Akumulasi Omzet Global</span>
          <span class="text-emerald-500">📈</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-emerald-600 dark:text-emerald-400 font-mono">Rp {{ formatCurrency(summary.total_revenue) }}</div>
        <div class="text-[10px] text-[var(--text-muted)] font-mono">Gabungan Seluruh Cabang</div>
      </div>

      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Akumulasi Laba Bersih</span>
          <span class="text-amber-500">⭐</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-amber-600 dark:text-amber-300 font-mono">Rp {{ formatCurrency(summary.total_profit) }}</div>
        <div class="text-[10px] text-[var(--text-muted)] font-mono">Laba Kotor & Jasa Admin</div>
      </div>

      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Total Transaksi Selesai</span>
          <span class="text-sky-500">🧾</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-sky-600 dark:text-sky-400 font-mono">{{ summary.total_transactions }} Struk</div>
        <div class="text-[10px] text-[var(--text-muted)] font-mono">Struk Sah Terverifikasi</div>
      </div>
    </div>

    <!-- COMPACT VISUAL OUTLET COMPARISON CHARTS (2 KOLOM) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3.5">
      
      <!-- Chart 1: Visual Bar Komparasi Omzet per Cabang -->
      <div class="lg:col-span-7 p-4 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm flex flex-col justify-between space-y-3">
        <div class="flex items-center justify-between">
          <div>
            <h3 class="text-xs font-bold text-[var(--text-primary)]">Komparasi Omzet Antar Cabang</h3>
            <p class="text-[10px] text-[var(--text-muted)] font-mono">Perbandingan kontribusi pendapatan per outlet</p>
          </div>
          <span class="text-[10px] font-mono text-emerald-600 dark:text-emerald-400 font-bold px-2 py-0.5 rounded bg-emerald-500/10 border border-emerald-500/20">Leaderboard</span>
        </div>

        <!-- SVG Bar Chart Komparasi Omzet Cabang -->
        <div class="h-36 flex items-end justify-around gap-3 pt-4 px-2 pb-1 border-b border-[var(--accent-border)] font-mono">
          <div v-for="out in outlets" :key="out.code" class="flex-1 max-w-[80px] flex flex-col items-center gap-1.5 group">
            <div class="text-[9px] text-emerald-600 dark:text-emerald-300 opacity-0 group-hover:opacity-100 transition-opacity font-bold truncate max-w-full">
              {{ formatK(out.revenue) }}
            </div>
            <div class="w-full bg-[var(--bg-tertiary)] rounded-t-md flex flex-col justify-end overflow-hidden h-24 p-0.5">
              <div 
                class="w-full bg-emerald-500/90 group-hover:bg-emerald-400 rounded-t transition-all duration-300" 
                :style="{ height: getBarHeight(out.revenue, maxOutletRevenue) }"
              ></div>
            </div>
            <div class="text-[10px] text-[var(--text-secondary)] font-medium truncate max-w-[75px] text-center" :title="out.name">{{ out.name }}</div>
          </div>
        </div>

        <div class="flex items-center justify-between text-[10px] text-[var(--text-muted)] pt-1 font-mono">
          <span>Tinggi bar merefleksikan perolehan omzet cabang</span>
          <span class="text-emerald-600 dark:text-emerald-400 font-bold">Top: {{ topOutletName }}</span>
        </div>
      </div>

      <!-- Chart 2: Persentase Pangsa Pasar (Market Share Antar Cabang) -->
      <div class="lg:col-span-5 p-4 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm flex flex-col justify-between space-y-3">
        <div>
          <h3 class="text-xs font-bold text-[var(--text-primary)]">Pangsa Kontribusi Pendapatan</h3>
          <p class="text-[10px] text-[var(--text-muted)] font-mono">Proporsi omzet cabang terhadap total jaringan</p>
        </div>

        <div class="space-y-3 my-auto text-xs font-mono">
          <div v-for="(out, idx) in outlets" :key="out.code">
            <div class="flex justify-between text-[11px] mb-1">
              <span class="text-[var(--text-secondary)] font-medium truncate max-w-[160px]">{{ out.name }}</span>
              <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ out.sharePct }}% (Rp {{ formatCurrency(out.revenue) }})</span>
            </div>
            <div class="h-2 w-full bg-[var(--bg-tertiary)] rounded-full overflow-hidden">
              <div 
                class="h-full rounded-full transition-all duration-500" 
                :class="idx === 0 ? 'bg-emerald-500' : (idx === 1 ? 'bg-sky-500' : 'bg-amber-500')"
                :style="{ width: `${Math.max(6, out.sharePct)}%` }"
              ></div>
            </div>
          </div>
        </div>

        <div class="text-[10px] text-[var(--text-muted)] pt-1 border-t border-[var(--accent-border)] flex justify-between font-mono">
          <span>Evaluasi Kinerja Berkala</span>
          <span class="text-sky-600 dark:text-sky-400 font-semibold">Seimbang</span>
        </div>
      </div>

    </div>

    <!-- DAFTAR DETAIL PERFORMA SETIAP CABANG -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
      <div 
        v-for="outlet in outlets" 
        :key="outlet.code" 
        class="p-4 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] hover:border-[var(--accent-primary)]/40 shadow-sm space-y-3 font-mono text-xs transition-all"
      >
        <!-- Header Kartu Cabang -->
        <div class="flex items-start justify-between border-b border-[var(--accent-border)] pb-2.5">
          <div>
            <h3 class="font-bold text-sm text-[var(--text-primary)] font-sans truncate">{{ outlet.name }}</h3>
            <p class="text-[10px] text-[var(--text-muted)] truncate max-w-[180px]">{{ outlet.address }}</p>
          </div>
          <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded border border-emerald-500/20 shrink-0">
            {{ outlet.code }}
          </span>
        </div>

        <!-- Metrik Rinci Cabang -->
        <div class="space-y-1.5 text-xs">
          <div class="flex justify-between items-center">
            <span class="text-[var(--text-muted)]">Total Omzet:</span>
            <span class="font-bold text-[var(--text-primary)]">Rp {{ formatCurrency(outlet.revenue) }}</span>
          </div>

          <div class="flex justify-between items-center">
            <span class="text-[var(--text-muted)]">Laba Bersih Toko:</span>
            <span class="font-bold text-emerald-600 dark:text-emerald-400">Rp {{ formatCurrency(outlet.margin) }}</span>
          </div>

          <div class="flex justify-between items-center">
            <span class="text-[var(--text-muted)]">Volume Transaksi:</span>
            <span class="font-bold text-sky-600 dark:text-sky-400">{{ outlet.txCount }} Struk</span>
          </div>

          <div class="flex justify-between items-center">
            <span class="text-[var(--text-muted)]">Rata-rata per Transaksi:</span>
            <span class="font-bold text-[var(--text-secondary)]">Rp {{ formatCurrency(outlet.avgTicket) }}</span>
          </div>

          <div class="flex justify-between items-center pt-1 border-t border-[var(--accent-border)]">
            <span class="text-[var(--text-muted)]">Stok Barang di Cabang:</span>
            <span class="font-bold text-amber-600 dark:text-amber-300">{{ outlet.total_stock }} Unit/Pcs</span>
          </div>
        </div>

        <!-- Footer Kontribusi Cabang -->
        <div class="pt-2 border-t border-[var(--accent-border)] flex justify-between items-center text-[10px]">
          <span class="text-[var(--text-muted)]">Pangsa Pasar:</span>
          <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ outlet.sharePct }}% dari Global</span>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { apiFetch } from '@/Services/PosClientAdapter.js';

const summary = ref({
  total_outlets: 5,
  total_revenue: 0,
  total_transactions: 0,
  total_profit: 0
});

const outlets = ref([]);
const isLoading = ref(true);

const formatCurrency = (val) => new Intl.NumberFormat('id-ID').format(val || 0);
const formatK = (n) => (n >= 1000000 ? (n/1000000).toFixed(1) + 'M' : (n >= 1000 ? (n/1000).toFixed(0) + 'K' : n));

const maxOutletRevenue = computed(() => Math.max(...outlets.value.map(o => o.revenue || 0), 100000));
const topOutletName = computed(() => outlets.value[0]?.name || '-');

function getBarHeight(val, max) {
  const pct = Math.max(12, Math.min(100, Math.round((val / max) * 100)));
  return `${pct}%`;
}

async function loadOutletAnalytics() {
  isLoading.value = true;
  try {
    const res = await apiFetch('/api/analytics/outlets');
    const json = await res.json();
    if (json.success || json.status === 'success') {
      outlets.value = json.data || json.outlets || [];
      summary.value = json.summary || summary.value;
    }
  } catch (e) {
    console.error('Error loading outlet analytics:', e);
  } finally {
    isLoading.value = false;
  }
}

onMounted(() => {
  loadOutletAnalytics();
});
</script>
