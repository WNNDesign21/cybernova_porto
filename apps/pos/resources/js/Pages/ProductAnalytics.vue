<template>
  <div class="space-y-4 md:space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[var(--accent-border)] pb-3">
      <div>
        <div class="flex items-center space-x-2">
          <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-300 font-mono font-bold text-[10px] border border-emerald-500/20">
            PRODUCT PROFITABILITY ENGINE
          </span>
          <span class="px-2 py-0.5 rounded-full bg-[var(--bg-tertiary)] text-[var(--text-muted)] text-[10px] font-mono border border-[var(--accent-border)]">
            Live MySQL Aggregate
          </span>
        </div>
        <h2 class="text-lg md:text-xl font-bold tracking-tight text-[var(--text-primary)] mt-1">Analitik Profitabilitas Master Produk</h2>
      </div>

      <div class="flex items-center space-x-2">
        <button class="bg-[var(--bg-tertiary)] hover:bg-[var(--accent-border)] text-[var(--text-primary)] text-xs px-3 py-1.5 rounded-xl border border-[var(--accent-border)] font-medium transition-all" @click="loadProductAnalytics">
          🔄 Refresh
        </button>
      </div>
    </div>

    <!-- 4 EXECUTIVE PRODUCT METRIC CARDS -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Total Produk Terpantau</span>
          <span class="text-sky-500">📦</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-[var(--text-primary)] font-mono">{{ summary.total_tracked_products }} SKU</div>
        <div class="text-[10px] text-[var(--text-muted)] font-mono">Master Katalog Aktif</div>
      </div>

      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Total Unit Terjual</span>
          <span class="text-emerald-500">⚡</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-emerald-600 dark:text-emerald-400 font-mono">{{ formatCurrency(summary.total_pieces_sold) }} PCS</div>
        <div class="text-[10px] text-emerald-600 dark:text-emerald-400/80 font-mono">Volume Penjualan Kasir</div>
      </div>

      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Akumulasi Laba Produk</span>
          <span class="text-amber-500">⭐</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-amber-600 dark:text-amber-300 font-mono">Rp {{ formatCurrency(summary.total_profit) }}</div>
        <div class="text-[10px] text-[var(--text-muted)] font-mono">Laba Bersih Spread & Margin</div>
      </div>

      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Rata-rata Margin Profit</span>
          <span class="text-emerald-500">📊</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-emerald-600 dark:text-emerald-400 font-mono">{{ summary.avg_margin_pct }}%</div>
        <div class="text-[10px] text-[var(--text-muted)] font-mono">Profit Margin Rata-rata</div>
      </div>
    </div>

    <!-- COMPACT VISUAL BEST SELLER & PROFIT LEADERBOARD CHARTS (2 KOLOM) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3.5">
      
      <!-- Chart 1: Visual Bar Top 5 Produk Paling Menguntungkan -->
      <div class="lg:col-span-7 p-4 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm flex flex-col justify-between space-y-3">
        <div class="flex items-center justify-between">
          <div>
            <h3 class="text-xs font-bold text-[var(--text-primary)]">Top 5 Produk Paling Menghasilkan Laba</h3>
            <p class="text-[10px] text-[var(--text-muted)] font-mono">Leaderboard laba bersih tertinggi</p>
          </div>
          <span class="text-[10px] font-mono text-emerald-600 dark:text-emerald-400 font-bold px-2 py-0.5 rounded bg-emerald-500/10 border border-emerald-500/20">Profit Champions</span>
        </div>

        <!-- SVG Bar Chart Top Profit Products -->
        <div class="h-36 flex items-end justify-around gap-2.5 pt-4 px-2 pb-1 border-b border-[var(--accent-border)] font-mono">
          <div v-for="prod in topProfitProducts" :key="prod.sku" class="flex-1 max-w-[90px] flex flex-col items-center gap-1.5 group">
            <div class="text-[9px] text-amber-600 dark:text-amber-300 opacity-0 group-hover:opacity-100 transition-opacity font-bold truncate max-w-full">
              {{ formatK(prod.profit) }}
            </div>
            <div class="w-full bg-[var(--bg-tertiary)] rounded-t-md flex flex-col justify-end overflow-hidden h-24 p-0.5">
              <div 
                class="w-full bg-amber-500/90 group-hover:bg-amber-400 rounded-t transition-all duration-300" 
                :style="{ height: getBarHeight(prod.profit, maxTopProfit) }"
              ></div>
            </div>
            <div class="text-[10px] text-[var(--text-secondary)] font-medium truncate max-w-[85px] text-center" :title="prod.name">{{ prod.name }}</div>
          </div>
        </div>

        <div class="flex items-center justify-between text-[10px] text-[var(--text-muted)] pt-1 font-mono">
          <span>Tinggi bar merepresentasikan akumulasi rupiah laba</span>
          <span class="text-amber-600 dark:text-amber-300 font-bold">Laba Maksimal</span>
        </div>
      </div>

      <!-- Chart 2: Visual Volume Terlaris -->
      <div class="lg:col-span-5 p-4 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm flex flex-col justify-between space-y-3">
        <div>
          <h3 class="text-xs font-bold text-[var(--text-primary)]">Top 4 Produk Paling Cepat Habis (Fast Moving)</h3>
          <p class="text-[10px] text-[var(--text-muted)] font-mono">Volume penjualan unit terbanyak</p>
        </div>

        <div class="space-y-2.5 my-auto text-xs font-mono">
          <div v-for="(p, idx) in topVolumeProducts" :key="p.sku">
            <div class="flex justify-between text-[11px] mb-1">
              <span class="text-[var(--text-secondary)] font-medium truncate max-w-[170px]">{{ p.name }}</span>
              <span class="font-bold text-sky-600 dark:text-sky-300">{{ p.sold }} Pcs (Rp {{ formatCurrency(p.sales) }})</span>
            </div>
            <div class="h-2 w-full bg-[var(--bg-tertiary)] rounded-full overflow-hidden">
              <div 
                class="h-full rounded-full transition-all duration-500" 
                :class="idx === 0 ? 'bg-sky-500' : (idx === 1 ? 'bg-emerald-500' : 'bg-amber-500')"
                :style="{ width: `${Math.max(8, Math.round((p.sold / maxTopVolume) * 100))}%` }"
              ></div>
            </div>
          </div>
        </div>

        <div class="text-[10px] text-[var(--text-muted)] pt-1 border-t border-[var(--accent-border)] flex justify-between font-mono">
          <span>Stok Perputaran Cepat</span>
          <span class="text-sky-600 dark:text-sky-400 font-semibold">Fast Turnover</span>
        </div>
      </div>

    </div>

    <!-- TABEL PROFITABILITAS PRODUK -->
    <div class="p-4 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-3">
      
      <!-- Search & Filter Bar -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-[var(--accent-border)]">
        <div class="flex items-center space-x-2">
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari SKU, nama produk, kategori..."
            class="w-full sm:w-72 bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-3 py-1.5 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)] font-mono"
          />
          <select v-model="filterSort" class="bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-2.5 py-1.5 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)] font-mono">
            <option value="PROFIT_DESC">Urutkan: Laba Tertinggi</option>
            <option value="SALES_DESC">Urutkan: Omzet Tertinggi</option>
            <option value="SOLD_DESC">Urutkan: Terlaris (Qty)</option>
            <option value="MARGIN_DESC">Urutkan: Margin % Tertinggi</option>
          </select>
        </div>
        <div class="text-[11px] text-[var(--text-muted)] font-mono">Menampilkan {{ filteredProducts.length }} dari {{ productStats.length }} SKU</div>
      </div>

      <div v-if="isLoading" class="py-12 text-center text-xs text-[var(--text-muted)] font-mono">
        Memuat data analitik profitabilitas produk dari MySQL...
      </div>

      <div v-else-if="filteredProducts.length === 0" class="py-12 text-center text-xs text-[var(--text-muted)] font-mono">
        Tidak ada produk yang sesuai dengan pencarian.
      </div>

      <!-- Tabel Produk Analitik Mewah -->
      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-xs min-w-[700px]">
          <thead class="border-b border-[var(--accent-border)] text-[11px] text-[var(--text-muted)] font-mono">
            <tr>
              <th class="pb-2.5">FOTO & PRODUK</th>
              <th class="pb-2.5">KATEGORI</th>
              <th class="pb-2.5 text-right">UNIT TERJUAL</th>
              <th class="pb-2.5 text-right">TOTAL OMZET</th>
              <th class="pb-2.5 text-right">LABA BERSIH</th>
              <th class="pb-2.5 text-right">MARGIN PROFIT</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--accent-border)]/60 font-mono text-xs">
            <tr v-for="prod in filteredProducts" :key="prod.sku" class="hover:bg-[var(--bg-tertiary)]/60 transition-colors">
              
              <!-- Foto Thumbnail & Info Produk -->
              <td class="py-2.5">
                <div class="flex items-center space-x-2.5">
                  <div class="w-8 h-8 rounded-lg bg-[var(--bg-tertiary)] border border-[var(--accent-border)] flex items-center justify-center overflow-hidden shrink-0">
                    <img v-if="prod.image_url" :src="prod.image_url" class="w-full h-full object-cover" />
                    <span v-else class="text-[10px] text-[var(--text-muted)]">📱</span>
                  </div>
                  <div>
                    <div class="font-bold text-[var(--text-primary)] font-sans truncate max-w-[200px]">{{ prod.name }}</div>
                    <div class="text-[10px] text-[var(--text-muted)] font-mono">{{ prod.sku }}</div>
                  </div>
                </div>
              </td>

              <td class="py-2.5 text-[var(--text-secondary)] text-[11px] font-sans">{{ prod.category }}</td>

              <td class="py-2.5 text-right font-bold text-[var(--text-primary)]">
                {{ prod.sold }} <span class="text-[10px] text-[var(--text-muted)] font-normal">PCS</span>
              </td>

              <td class="py-2.5 text-right text-[var(--text-secondary)]">
                Rp {{ formatCurrency(prod.sales) }}
              </td>

              <td class="py-2.5 text-right font-bold text-amber-600 dark:text-amber-300">
                Rp {{ formatCurrency(prod.profit) }}
              </td>

              <td class="py-2.5 text-right">
                <span class="px-2 py-0.5 rounded text-[10px] font-bold" :class="getMarginBadge(prod.marginPct)">
                  {{ prod.marginPct }}%
                </span>
              </td>

            </tr>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';

const summary = ref({
  total_tracked_products: 0,
  total_pieces_sold: 0,
  total_sales: 0,
  total_profit: 0,
  avg_margin_pct: 0
});

const productStats = ref([]);
const isLoading = ref(true);
const searchQuery = ref('');
const filterSort = ref('PROFIT_DESC');

const formatCurrency = (val) => new Intl.NumberFormat('id-ID').format(val || 0);
const formatK = (n) => (n >= 1000000 ? (n/1000000).toFixed(1) + 'M' : (n >= 1000 ? (n/1000).toFixed(0) + 'K' : n));

function getMarginBadge(margin) {
  if (margin >= 30) return 'bg-emerald-950/40 text-emerald-300 border border-emerald-800/40';
  if (margin >= 15) return 'bg-sky-950/40 text-sky-200 border border-sky-800/40';
  return 'bg-zinc-800 text-zinc-300 border border-zinc-700';
}

function getBarHeight(val, max) {
  const pct = Math.max(12, Math.min(100, Math.round((val / max) * 100)));
  return `${pct}%`;
}

import { apiFetch } from '@/Services/PosClientAdapter.js';

const topProfitProducts = computed(() => {
  return [...productStats.value].sort((a, b) => b.profit - a.profit).slice(0, 5);
});

const maxTopProfit = computed(() => Math.max(...topProfitProducts.value.map(p => p.profit || 0), 10000));

const topVolumeProducts = computed(() => {
  return [...productStats.value].sort((a, b) => b.sold - a.sold).slice(0, 4);
});

const maxTopVolume = computed(() => Math.max(...topVolumeProducts.value.map(p => p.sold || 0), 1));

const filteredProducts = computed(() => {
  let list = [...productStats.value];
  if (searchQuery.value) {
    const q = searchQuery.value.toLowerCase().trim();
    list = list.filter(p => p.sku.toLowerCase().includes(q) || p.name.toLowerCase().includes(q) || (p.category && p.category.toLowerCase().includes(q)));
  }

  if (filterSort.value === 'PROFIT_DESC') list.sort((a, b) => b.profit - a.profit);
  else if (filterSort.value === 'SALES_DESC') list.sort((a, b) => b.sales - a.sales);
  else if (filterSort.value === 'SOLD_DESC') list.sort((a, b) => b.sold - a.sold);
  else if (filterSort.value === 'MARGIN_DESC') list.sort((a, b) => b.marginPct - a.marginPct);

  return list;
});

async function loadProductAnalytics() {
  isLoading.value = true;
  try {
    const res = await apiFetch('/api/analytics/products');
    const json = await res.json();
    if (json.success || json.status === 'success') {
      productStats.value = json.data || json.products || [];
      summary.value = json.summary || summary.value;
    }
  } catch (e) {
    console.error('Error loading product analytics:', e);
  } finally {
    isLoading.value = false;
  }
}

onMounted(() => {
  loadProductAnalytics();
});
</script>
