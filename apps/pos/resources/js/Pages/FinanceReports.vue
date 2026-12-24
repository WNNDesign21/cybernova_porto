<template>
  <div class="space-y-4 md:space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[var(--accent-border)] pb-3">
      <div>
        <div class="flex items-center space-x-2">
          <span class="px-2 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-300 font-mono font-bold text-[10px] border border-emerald-500/20">
            FINANCIAL STATEMENT ENGINE
          </span>
          <span class="px-2 py-0.5 rounded-full bg-[var(--bg-tertiary)] text-[var(--text-muted)] text-[10px] font-mono border border-[var(--accent-border)]">
            Real-Time Auto Agregasi
          </span>
        </div>
        <h2 class="text-lg md:text-xl font-bold tracking-tight text-[var(--text-primary)] mt-1">Laporan Laba Rugi & Neraca Keuangan</h2>
      </div>

      <div class="flex items-center space-x-2">
        <button class="bg-[var(--bg-tertiary)] hover:bg-[var(--accent-border)] text-[var(--text-primary)] text-xs px-3 py-1.5 rounded-xl border border-[var(--accent-border)] font-medium transition-all" @click="loadReportsFromDB">
          🔄 Refresh
        </button>
        <button class="bg-emerald-500 hover:bg-emerald-400 text-zinc-950 text-xs px-3.5 py-1.5 font-bold rounded-xl shadow-md flex items-center space-x-1 transition-all" @click="printReport">
          <span>🖨️ Cetak Laporan</span>
        </button>
      </div>
    </div>

    <!-- 4 EXECUTIVE METRICS CARDS -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Total Perputaran Omzet</span>
          <span class="text-emerald-500">💵</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-[var(--text-primary)] font-mono">Rp {{ formatCurrency(reportData.total_omzet) }}</div>
        <div class="text-[10px] text-[var(--text-muted)] font-mono">Gross Sales & Transaksi</div>
      </div>

      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Total Laba Bersih (Net)</span>
          <span class="text-emerald-500">📈</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-emerald-600 dark:text-emerald-400 font-mono">Rp {{ formatCurrency(reportData.total_net_profit) }}</div>
        <div class="text-[10px] text-emerald-600 dark:text-emerald-400/80 font-mono">Net Margin: {{ reportData.net_margin_pct }}%</div>
      </div>

      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Likuiditas Kas & Bank</span>
          <span class="text-sky-500">🏦</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-sky-600 dark:text-sky-400 font-mono">Rp {{ formatCurrency(reportData.total_cash_bank) }}</div>
        <div class="text-[10px] text-[var(--text-muted)] font-mono">Kas Laci + Bank + Server</div>
      </div>

      <div class="p-3.5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm space-y-1">
        <div class="text-[11px] text-[var(--text-muted)] font-medium flex justify-between">
          <span>Total Aset Usaha Konter</span>
          <span class="text-amber-500">🏛️</span>
        </div>
        <div class="text-lg md:text-xl font-bold text-amber-600 dark:text-amber-300 font-mono">Rp {{ formatCurrency(reportData.total_assets) }}</div>
        <div class="text-[10px] text-[var(--text-muted)] font-mono">Kas + Modal Stok Etalase</div>
      </div>
    </div>

    <!-- 2 KOLOM BESAR: LAPORAN LABA RUGI & NERACA KEUANGAN -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 md:gap-5">

      <!-- ==================== KOLOM 1: LAPORAN LABA RUGI (INCOME STATEMENT) ==================== -->
      <div class="p-4 md:p-5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm flex flex-col justify-between space-y-4 font-mono">
        <div class="space-y-3">
          <div class="flex items-center justify-between border-b border-[var(--accent-border)] pb-2.5">
            <div>
              <h3 class="text-sm font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wide">1. Laporan Laba Rugi</h3>
              <p class="text-[10px] text-[var(--text-muted)]">Periode Berjalan (All-Time Transaksi)</p>
            </div>
            <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-600 dark:text-emerald-300 text-[10px] font-bold border border-emerald-500/20">
              Margin {{ reportData.net_margin_pct }}%
            </span>
          </div>

          <!-- Rincian Laba Rugi Step-by-Step -->
          <div class="space-y-2 text-xs">
            
            <!-- Pendapatan Kotor (Omzet) -->
            <div class="flex justify-between items-center py-1">
              <div>
                <div class="text-[var(--text-primary)] font-bold">A. Pendapatan Penjualan Kotor (Omzet)</div>
                <div class="text-[10px] text-[var(--text-muted)]">Total nilai penjualan barang & layanan</div>
              </div>
              <span class="font-bold text-[var(--text-primary)]">Rp {{ formatCurrency(reportData.total_omzet) }}</span>
            </div>

            <!-- HPP (Harga Pokok Penjualan) -->
            <div class="flex justify-between items-center py-1 border-t border-[var(--accent-border)] text-rose-600 dark:text-rose-400">
              <div>
                <div class="font-semibold">B. Beban Pokok Penjualan (HPP / Modal)</div>
                <div class="text-[10px] text-[var(--text-muted)]">Modal grosir unit aksesoris & pulsa terpotong</div>
              </div>
              <span class="font-bold">- Rp {{ formatCurrency(reportData.total_hpp) }}</span>
            </div>

            <!-- Pendapatan Jasa Tambahan (Admin Fee) -->
            <div class="flex justify-between items-center py-1 border-t border-[var(--accent-border)] text-amber-600 dark:text-amber-400">
              <div>
                <div class="font-semibold">C. Pendapatan Jasa Admin / Tarik Tunai</div>
                <div class="text-[10px] text-[var(--text-muted)]">100% laba murni biaya transaksi perbankan</div>
              </div>
              <span class="font-bold">+ Rp {{ formatCurrency(reportData.total_admin_fee) }}</span>
            </div>

            <!-- Visual Bar Margin Laba -->
            <div class="pt-2">
              <div class="flex justify-between text-[10px] text-[var(--text-muted)] mb-1">
                <span>Rasio Laba Bersih terhadap Omzet:</span>
                <span class="text-emerald-600 dark:text-emerald-300 font-bold">{{ reportData.net_margin_pct }}% Profit</span>
              </div>
              <div class="h-2 w-full bg-[var(--bg-tertiary)] rounded-full overflow-hidden">
                <div class="h-full bg-emerald-500 rounded-full transition-all duration-500" :style="{ width: `${Math.min(100, Math.max(10, reportData.net_margin_pct))}%` }"></div>
              </div>
            </div>

          </div>
        </div>

        <!-- Total Laba Bersih Highlight -->
        <div class="p-3 rounded-xl bg-[var(--bg-primary)] border border-emerald-500/30 flex justify-between items-center">
          <div>
            <div class="text-xs font-bold text-[var(--text-primary)]">TOTAL LABA BERSIH (NET PROFIT)</div>
            <div class="text-[10px] text-[var(--text-muted)]">Siap dialokasikan ke dividen / modal kerja</div>
          </div>
          <div class="text-base md:text-lg font-black text-emerald-600 dark:text-emerald-300">Rp {{ formatCurrency(reportData.total_net_profit) }}</div>
        </div>
      </div>

      <!-- ==================== KOLOM 2: NERACA KEUANGAN (BALANCE SHEET) ==================== -->
      <div class="p-4 md:p-5 rounded-2xl bg-[var(--bg-secondary)] border border-[var(--accent-border)] shadow-sm flex flex-col justify-between space-y-4 font-mono">
        <div class="space-y-3">
          <div class="flex items-center justify-between border-b border-[var(--accent-border)] pb-2.5">
            <div>
              <h3 class="text-sm font-bold text-sky-600 dark:text-sky-400 uppercase tracking-wide">2. Neraca Posisi Keuangan</h3>
              <p class="text-[10px] text-[var(--text-muted)]">Struktur Aktiva Lancar & Valuasi Persediaan</p>
            </div>
            <span class="px-2 py-0.5 rounded bg-sky-500/10 text-sky-600 dark:text-sky-300 text-[10px] font-bold border border-sky-500/20">
              Likuiditas Tinggi
            </span>
          </div>

          <!-- Rincian Aktiva Lancar & Persediaan -->
          <div class="space-y-2 text-xs">
            <div class="text-[11px] font-bold text-[var(--text-muted)]">AKTIVA LANCAR (CURRENT ASSETS):</div>

            <!-- Kas & Bank Terinci -->
            <div class="space-y-1.5 pl-2 border-l-2 border-sky-500/40">
              <div v-for="(acc, aIdx) in reportData.accounts" :key="aIdx" class="flex justify-between items-center text-[11px]">
                <span class="text-[var(--text-secondary)]">{{ acc.name || acc.account_name }} ({{ acc.type || acc.account_type }})</span>
                <span class="font-bold text-[var(--text-primary)]">Rp {{ formatCurrency(acc.balance) }}</span>
              </div>
              <div class="flex justify-between items-center text-[11px] font-bold text-sky-600 dark:text-sky-400 pt-0.5 border-t border-[var(--accent-border)]">
                <span>Subtotal Kas & Bank:</span>
                <span>Rp {{ formatCurrency(reportData.total_cash_bank) }}</span>
              </div>
            </div>

            <!-- Valuasi Persediaan Barang -->
            <div class="text-[11px] font-bold text-[var(--text-muted)] pt-1">PERSEDIAAN STOK (INVENTORY ASSETS):</div>
            <div class="space-y-1 pl-2 border-l-2 border-amber-500/40">
              <div class="flex justify-between items-center text-[11px]">
                <span class="text-[var(--text-secondary)]">Valuasi Modal Barang Etalase (HPP):</span>
                <span class="font-bold text-amber-600 dark:text-amber-300">Rp {{ formatCurrency(reportData.inventory_valuation) }}</span>
              </div>
            </div>

            <!-- Visual Rasio Kas vs Stok Barang -->
            <div class="pt-2">
              <div class="flex justify-between text-[10px] text-[var(--text-muted)] mb-1">
                <span>Struktur Aset: Kas ({{ getAssetRatio(reportData.total_cash_bank, reportData.total_assets) }}%) vs Stok ({{ getAssetRatio(reportData.inventory_valuation, reportData.total_assets) }}%)</span>
              </div>
              <div class="h-2 w-full bg-[var(--bg-tertiary)] rounded-full overflow-hidden flex">
                <div class="h-full bg-sky-500 transition-all duration-500" :style="{ width: `${getAssetRatio(reportData.total_cash_bank, reportData.total_assets)}%` }"></div>
                <div class="h-full bg-amber-500 transition-all duration-500" :style="{ width: `${getAssetRatio(reportData.inventory_valuation, reportData.total_assets)}%` }"></div>
              </div>
            </div>

          </div>
        </div>

        <!-- Total Aset Usaha Highlight -->
        <div class="p-3 rounded-xl bg-[var(--bg-primary)] border border-sky-500/30 flex justify-between items-center">
          <div>
            <div class="text-xs font-bold text-[var(--text-primary)]">TOTAL AKTIVA / ASET BERSIH</div>
            <div class="text-[10px] text-[var(--text-muted)]">Total Modal Kerja & Likuiditas Usaha</div>
          </div>
          <div class="text-base md:text-lg font-black text-sky-600 dark:text-sky-400">Rp {{ formatCurrency(reportData.total_assets) }}</div>
        </div>
      </div>

    </div>

  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { apiFetch } from '@/Services/PosClientAdapter.js';

const reportData = ref({
  total_omzet: 24850000,
  total_hpp: 19320000,
  total_admin_fee: 450000,
  total_net_profit: 5980000,
  net_margin_pct: 24.1,
  total_cash_bank: 32070000,
  inventory_valuation: 68450000,
  total_assets: 100520000,
  accounts: [
    { code: '1-1001', name: 'Kas Laci Kasir Konter Roxy (IDR)', balance: 4500000, type: 'CASH' },
    { code: '1-1002', name: 'Rekening Bank BCA Operasional', balance: 12850000, type: 'BANK' },
    { code: '1-1003', name: 'Rekening Bank Mandiri EDC', balance: 8300000, type: 'BANK' },
    { code: '1-1004', name: 'Saldo Server Pulsa & H2H Digipos', balance: 6420000, type: 'DIGITAL_GATEWAY' },
    { code: '1-1005', name: 'Persediaan Stok Fisik & Aksesoris', balance: 68450000, type: 'INVENTORY' }
  ]
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID').format(val || 0);

function getAssetRatio(part, total) {
  if (!total || total <= 0) return 0;
  return Math.round(((part || 0) / total) * 100);
}

async function loadReportsFromDB() {
  try {
    const res = await apiFetch('/api/finance/reports');
    const json = await res.json();
    if (json.success || json.status === 'success') {
      if (json.data && json.data.total_omzet) {
        reportData.value = json.data;
      }
    }
  } catch (e) {
    console.error('Error fetching financial reports:', e);
  }
}

onMounted(() => {
  loadReportsFromDB();
});

function printReport() {
  window.print();
}
</script>
