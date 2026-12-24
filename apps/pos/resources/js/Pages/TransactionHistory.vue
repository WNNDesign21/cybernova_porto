<template>
  <div class="space-y-4 md:space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="text-lg md:text-xl font-bold tracking-tight text-[var(--text-primary)]">Riwayat Transaksi & Cetak Struk Ulang</h2>
      </div>
      <button class="pos-btn bg-[var(--accent-primary)] text-white text-xs px-3.5 py-2 font-bold shadow rounded-lg self-start sm:self-auto" @click="fetchOrdersFromDB">
        🔄 Refresh Transaksi
      </button>
    </div>

    <!-- Summary Stats Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
      <div class="pos-card p-3 md:p-4 border border-[var(--accent-border)] rounded-xl">
        <div class="text-[11px] text-[var(--text-muted)]">Total Transaksi</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-[var(--text-primary)]">{{ ordersList.length }} Struk</div>
      </div>
      <div class="pos-card p-3 md:p-4 border border-[var(--accent-border)] rounded-xl">
        <div class="text-[11px] text-[var(--text-muted)]">Total Omzet Cabang</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-[var(--accent-primary)] truncate">Rp {{ formatNumber(totalRevenue) }}</div>
      </div>
      <div class="pos-card p-3 md:p-4 border border-[var(--accent-border)] rounded-xl">
        <div class="text-[11px] text-[var(--text-muted)]">Total PPN (11%)</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-[var(--status-warning)] truncate">Rp {{ formatNumber(totalTax) }}</div>
      </div>
      <div class="pos-card p-3 md:p-4 border border-[var(--accent-border)] rounded-xl">
        <div class="text-[11px] text-[var(--text-muted)]">Hak Akses Cabang</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-[var(--status-success)] truncate">
          {{ currentUser.role === 'CASHIER' ? currentUser.outlet_code : 'SEMUA CABANG' }}
        </div>
      </div>
    </div>

    <!-- Orders Table Container -->
    <div class="pos-card p-3 md:p-5 border border-[var(--accent-border)] rounded-xl shadow-lg">
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between mb-4 gap-2">
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Cari invoice, kasir, cabang..."
          class="w-full sm:w-80 bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg px-3 py-1.5 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)]"
        />
        <select v-model="statusFilter" class="bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg px-3 py-1.5 text-xs text-[var(--text-primary)] self-end sm:self-auto">
          <option value="ALL">Semua Status</option>
          <option value="COMPLETED">COMPLETED</option>
          <option value="VOID">VOID</option>
        </select>
      </div>

      <div v-if="isLoading" class="py-12 text-center text-xs text-[var(--text-muted)]">
        Mengambil riwayat transaksi dari database MySQL...
      </div>

      <div v-else-if="filteredOrders.length === 0" class="py-12 text-center text-xs text-[var(--text-muted)]">
        Belum ada riwayat transaksi yang cocok di cabang ini.
      </div>

      <!-- SUMMARY TRANSAKSI PADA MOBILE & DESKTOP -->
      <!-- MOBILE VIEW (< lg): COMPACT LUXURY FINANCIAL FEED (Gaya Mutasi Bank Digital Modern) -->
      <div class="lg:hidden divide-y divide-[var(--accent-border)]/60 -mx-1">
        <div
          v-for="order in paginatedOrders"
          :key="order.id || order.invoice"
          class="py-3 px-2 flex items-center justify-between hover:bg-[var(--bg-tertiary)]/50 active:bg-[var(--bg-tertiary)] transition-colors cursor-pointer group"
          @click="viewDetail(order)"
        >
          <!-- Sisi Kiri: Ikon Metode & Nama/Invoice -->
          <div class="flex items-center space-x-3 min-w-0 pr-2">
            <!-- Avatar Badge Status / Metode -->
            <div
              class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 border font-mono font-bold text-xs"
              :class="order.status === 'COMPLETED' 
                ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20' 
                : 'bg-rose-500/10 text-rose-500 border-rose-500/20'"
            >
              <span v-if="order.payment_method === 'QRIS'">📱</span>
              <span v-else-if="order.payment_method === 'EDC_BCA' || order.payment_method?.includes('EDC')">💳</span>
              <span v-else-if="order.payment_method === 'TRANSFER'">🏦</span>
              <span v-else>💵</span>
            </div>

            <!-- Detail Transaksi -->
            <div class="truncate">
              <div class="flex items-center space-x-1.5">
                <span class="font-bold text-xs text-[var(--text-primary)] truncate">{{ order.customer_name || 'Pelanggan Umum' }}</span>
                <span
                  class="px-1.5 py-0.2 rounded text-[8px] font-mono font-bold"
                  :class="order.status === 'COMPLETED' ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-300' : 'bg-rose-500/15 text-rose-500'"
                >
                  {{ order.status }}
                </span>
              </div>
              <div class="text-[10px] text-[var(--text-muted)] font-mono truncate flex items-center space-x-1 mt-0.5">
                <span class="text-emerald-500 font-semibold">{{ order.invoice }}</span>
                <span>•</span>
                <span>{{ order.time }}</span>
                <span>•</span>
                <span>{{ order.payment_method }}</span>
              </div>
            </div>
          </div>

          <!-- Sisi Kanan: Nominal & Tombol Cepat -->
          <div class="text-right shrink-0 flex flex-col items-end space-y-1">
            <div
              class="font-mono font-black text-xs sm:text-sm tracking-tight"
              :class="order.status === 'COMPLETED' ? 'text-[var(--text-primary)]' : 'text-rose-500 line-through opacity-70'"
            >
              Rp {{ formatNumber(order.grand_total) }}
            </div>
            
            <div class="flex items-center space-x-1" @click.stop>
              <button
                class="px-2 py-0.5 rounded-lg bg-[var(--bg-tertiary)] hover:bg-[var(--accent-primary)] hover:text-white text-[10px] font-bold border border-[var(--accent-border)] text-[var(--text-secondary)] transition-all flex items-center space-x-0.5"
                @click="viewDetail(order)"
              >
                <span>Struk</span>
              </button>
              <button
                v-if="order.status === 'COMPLETED'"
                class="px-2 py-0.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 text-rose-500 text-[10px] font-bold border border-rose-500/20 transition-all"
                @click="openVoidModal(order)"
              >
                Void
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- DESKTOP VIEW (lg:): COMPREHENSIVE RESPONSIVE TABLE (TETAP SAMA 100%) -->
      <div class="hidden lg:block overflow-x-auto">
        <table class="w-full text-left text-xs md:text-sm min-w-[750px]">
          <thead class="border-b border-[var(--accent-border)] text-[11px] md:text-xs text-[var(--text-muted)]">
            <tr>
              <th class="pb-3">INVOICE</th>
              <th class="pb-3">WAKTU</th>
              <th class="pb-3">PELANGGAN</th>
              <th class="pb-3">KASIR / CABANG</th>
              <th class="pb-3">METODE BAYAR</th>
              <th class="pb-3 text-right">TOTAL TAGIHAN</th>
              <th class="pb-3 text-center">STATUS</th>
              <th class="pb-3 text-right">AKSI</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--accent-border)]/50 text-xs">
            <tr v-for="order in paginatedOrders" :key="order.id || order.invoice" class="hover:bg-[var(--bg-tertiary)]/50 transition-colors">
              <td class="py-3 font-mono font-bold text-emerald-500">{{ order.invoice }}</td>
              <td class="py-3 font-mono text-[var(--text-muted)] text-[11px]">{{ order.time }}</td>
              <td class="py-3 font-medium">
                <div class="text-[var(--text-primary)] font-bold">{{ order.customer_name || 'Pelanggan Umum' }}</div>
                <div class="text-[10px] text-[var(--text-muted)] font-mono">{{ maskSensitive(order.customer_phone) }}</div>
              </td>
              <td class="py-3 text-[var(--text-secondary)]">
                <div>{{ order.cashier }}</div>
                <div class="text-[10px] text-[var(--text-muted)]">{{ order.outlet }}</div>
              </td>
              <td class="py-3 font-mono">
                <span class="px-2 py-0.5 rounded-lg bg-[var(--bg-tertiary)] border border-[var(--accent-border)] text-[10px] font-bold text-[var(--text-primary)]">
                  {{ order.payment_method }}
                </span>
              </td>
              <td class="py-3 text-right font-mono font-bold text-[var(--text-primary)]">
                Rp {{ formatNumber(order.grand_total) }}
              </td>
              <td class="py-3 text-center font-mono">
                <span
                  class="px-2 py-0.5 rounded text-[10px] font-bold tracking-wide"
                  :class="order.status === 'COMPLETED' ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 border border-emerald-500/30' : 'bg-rose-500/15 text-rose-500 border border-rose-500/30'"
                >
                  {{ order.status }}
                </span>
              </td>
              <td class="py-3 text-right space-x-2 whitespace-nowrap">
                <button
                  class="text-xs text-emerald-500 hover:underline font-semibold"
                  @click="viewDetail(order)"
                >
                  Lihat Struk
                </button>
                <button
                  v-if="order.status === 'COMPLETED'"
                  class="text-xs text-rose-500 hover:underline font-semibold"
                  @click="openVoidModal(order)"
                >
                  Void
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Comprehensive Pagination Controls (Mobile & Desktop) -->
      <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-[var(--accent-border)] text-xs">
        <div class="flex items-center space-x-3 text-[var(--text-muted)] font-mono">
          <span>Baris:</span>
          <select
            v-model="pageSize"
            class="bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg px-2 py-1 text-xs text-[var(--text-primary)] focus:outline-none"
          >
            <option :value="10">10</option>
            <option :value="20">20</option>
            <option :value="50">50</option>
          </select>
          <span>{{ (currentPage - 1) * pageSize + 1 }} - {{ Math.min(currentPage * pageSize, filteredOrders.length) }} dari {{ filteredOrders.length }}</span>
        </div>

        <div class="flex items-center space-x-1.5">
          <button
            class="pos-btn border border-[var(--accent-border)] bg-[var(--bg-tertiary)] text-[var(--text-primary)] px-2.5 py-1 text-xs rounded-xl disabled:opacity-40"
            :disabled="currentPage === 1"
            @click="currentPage = 1"
            title="Halaman Pertama"
          >
            «
          </button>
          <button
            class="pos-btn border border-[var(--accent-border)] bg-[var(--bg-tertiary)] text-[var(--text-primary)] px-3 py-1 text-xs rounded-xl disabled:opacity-40"
            :disabled="currentPage === 1"
            @click="currentPage--"
          >
            ‹ Sebelumnya
          </button>

          <span class="px-3 py-1 rounded-xl bg-[var(--accent-primary)]/15 text-[var(--accent-primary)] font-mono font-bold text-xs">
            {{ currentPage }} / {{ totalPages || 1 }}
          </span>

          <button
            class="pos-btn border border-[var(--accent-border)] bg-[var(--bg-tertiary)] text-[var(--text-primary)] px-3 py-1 text-xs rounded-xl disabled:opacity-40"
            :disabled="currentPage === totalPages || totalPages === 0"
            @click="currentPage++"
          >
            Berikutnya ›
          </button>
          <button
            class="pos-btn border border-[var(--accent-border)] bg-[var(--bg-tertiary)] text-[var(--text-primary)] px-2.5 py-1 text-xs rounded-xl disabled:opacity-40"
            :disabled="currentPage === totalPages || totalPages === 0"
            @click="currentPage = totalPages"
            title="Halaman Terakhir"
          >
            »
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Konfirmasi VOID -->
    <div v-if="orderToVoid" class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center z-50 p-4">
      <div class="bg-[#0e0e12] p-5 md:p-6 w-full max-w-md border border-zinc-800 rounded-2xl shadow-2xl space-y-4">
        <div class="flex items-center space-x-3 text-rose-400">
          <span class="text-2xl">⚠️</span>
          <div>
            <h3 class="text-base font-bold text-white">Konfirmasi Pembatalan (VOID)</h3>
            <p class="text-[11px] text-zinc-400 font-mono">{{ orderToVoid.invoice }}</p>
          </div>
        </div>

        <div class="bg-zinc-900 p-3.5 rounded-xl border border-zinc-800 text-xs text-zinc-300 space-y-2">
          <p>Tindakan ini akan membatalkan invoice secara permanen:</p>
          <ul class="list-disc pl-4 space-y-1 text-[11px] font-mono">
            <li>Stok produk dikembalikan ke tabel `inventories`.</li>
            <li>Jurnal Pembalik Akuntansi diterbitkan otomatis.</li>
          </ul>
        </div>

        <div>
          <label class="block text-xs font-semibold mb-1 text-zinc-300">Alasan Pembatalan:</label>
          <input
            v-model="voidReason"
            type="text"
            placeholder="Contoh: Kesalahan input menu"
            class="w-full bg-zinc-900 border border-zinc-800 rounded-lg p-2.5 text-xs text-white focus:outline-none focus:border-emerald-500/50"
          />
        </div>

        <div class="flex justify-end space-x-2 pt-2 border-t border-zinc-800">
          <button class="pos-btn border border-zinc-800 text-xs px-4 py-2" @click="orderToVoid = null">
            Batal
          </button>
          <button
            class="bg-rose-600 hover:bg-rose-500 text-white text-xs px-5 py-2 font-bold shadow rounded-xl"
            :disabled="isProcessingVoid"
            @click="executeRealDatabaseVoid"
          >
            <span v-if="isProcessingVoid">Memproses...</span>
            <span v-else>Eksekusi VOID di DB</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Detail Struk Thermal Lengkap & Masking Data Sensitif -->
    <div v-if="selectedOrder" class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center z-50 p-4">
      <div class="bg-[#0e0e12] p-5 md:p-6 w-full max-w-sm border border-zinc-800 rounded-2xl shadow-2xl space-y-3.5 font-mono text-xs max-h-[90vh] overflow-y-auto">
        <div class="text-center border-b border-dashed border-zinc-400 pb-3 bg-white text-black p-4 rounded-xl">
          <div class="font-black text-sm uppercase tracking-wider">POS AGEN & KONTER</div>
          <div class="text-[10px] text-zinc-600 font-bold">{{ selectedOrder.outlet }}</div>
          <div class="mt-2 text-[10px] text-zinc-600">
            Invoice: <span class="font-bold">{{ selectedOrder.invoice }}</span>
          </div>
          <div class="text-[10px] text-zinc-500">{{ selectedOrder.time }} | Kasir: {{ selectedOrder.cashier }}</div>
          <div v-if="selectedOrder.customer_name" class="text-[9px] text-zinc-600 font-bold border-t border-dashed border-zinc-300 pt-1 mt-1">
            Plg: {{ selectedOrder.customer_name }} ({{ maskSensitive(selectedOrder.customer_phone) }})
          </div>

          <!-- List Items Detail & Masking -->
          <div class="space-y-1.5 py-2 text-left border-y border-dashed border-zinc-300 my-2 text-[10px]">
            <div v-for="(item, idx) in selectedOrder.items" :key="idx" class="flex flex-col space-y-0.5">
              <div class="flex justify-between font-bold">
                <div>{{ item.name }} (x{{ item.qty }})</div>
                <div>Rp {{ formatNumber(item.line_total) }}</div>
              </div>
              <div v-if="item.target_destination || item.custom_data?.destination" class="text-[8px] text-zinc-600 flex justify-between">
                <span>No. Pelanggan / Rek:</span>
                <span class="font-bold">{{ maskSensitive(item.target_destination || item.custom_data?.destination) }}</span>
              </div>
              <div v-if="item.custom_data?.bank_name" class="text-[8px] text-zinc-600 flex justify-between">
                <span>Bank / E-Wallet:</span>
                <span class="font-bold">{{ item.custom_data.bank_name }}</span>
              </div>
              <div v-if="item.custom_data?.customer_name" class="text-[8px] text-zinc-600 flex justify-between">
                <span>Nama Penerima:</span>
                <span class="font-bold">{{ item.custom_data.customer_name }}</span>
              </div>
              <div v-if="item.imei_number || item.custom_data?.imei" class="text-[8px] text-zinc-600 flex justify-between">
                <span>IMEI Handphone:</span>
                <span class="font-bold">{{ maskSensitive(item.imei_number || item.custom_data?.imei) }}</span>
              </div>
              <div v-if="item.custom_data?.problem_description" class="text-[8px] text-zinc-600 flex justify-between">
                <span>Keluhan Servis:</span>
                <span>{{ item.custom_data.problem_description }}</span>
              </div>
            </div>
          </div>

          <!-- Total Calculation -->
          <div class="space-y-1 text-[10px] text-left">
            <div class="flex justify-between">
              <span>Pokok:</span>
              <span>Rp {{ formatNumber(selectedOrder.subtotal) }}</span>
            </div>
            <div v-if="selectedOrder.admin_fee_total > 0" class="flex justify-between font-bold">
              <span>Biaya Admin:</span>
              <span>+Rp {{ formatNumber(selectedOrder.admin_fee_total) }}</span>
            </div>
            <div class="flex justify-between font-black text-xs pt-1 border-t border-dashed border-zinc-400">
              <span>TOTAL:</span>
              <span>Rp {{ formatNumber(selectedOrder.grand_total) }}</span>
            </div>
            <div class="flex justify-between text-zinc-600">
              <span>Bayar ({{ selectedOrder.payment_method }}):</span>
              <span>Rp {{ formatNumber(selectedOrder.total_paid) }}</span>
            </div>
            <div class="flex justify-between text-zinc-600">
              <span>Kembalian:</span>
              <span>Rp {{ formatNumber(selectedOrder.change_due) }}</span>
            </div>
          </div>
        </div>

        <div class="flex space-x-2 pt-2">
          <button class="flex-1 bg-zinc-900 text-zinc-300 text-xs py-2 rounded-xl border border-zinc-800" @click="selectedOrder = null">
            Tutup
          </button>
          <button class="flex-1 bg-emerald-400 hover:bg-emerald-300 text-zinc-950 text-xs py-2 font-bold rounded-xl" @click="printCurrentReceipt">
            🖨️ Cetak Ulang
          </button>
        </div>
      </div>
    </div>

    <!-- DIALOG MODAL MEWAH & ELEGAN -->
    <DialogModal
      :is-open="dialog.isOpen"
      :type="dialog.type"
      :title="dialog.title"
      :subtitle="dialog.subtitle"
      :message="dialog.message"
      @close="dialog.isOpen = false"
    />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import DialogModal from '@/Components/DialogModal.vue';

const searchQuery = ref('');
const statusFilter = ref('ALL');
const selectedOrder = ref(null);
const orderToVoid = ref(null);
const voidReason = ref('Pembatalan Kasir');
const isProcessingVoid = ref(false);
const isLoading = ref(true);
const ordersList = ref([]);
const currentUser = ref({});

import { apiFetch } from '@/Services/PosClientAdapter.js';

const dialog = ref({
  isOpen: false,
  type: 'SUCCESS',
  title: '',
  subtitle: '',
  message: ''
});

async function fetchOrdersFromDB() {
  isLoading.value = true;

  const auth = JSON.parse(localStorage.getItem('auth_user') || '{}');
  currentUser.value = auth;

  const role = auth.role || 'SUPER_ADMIN_MASTER';
  const outletCode = auth.outlet_id || auth.outlet_code || '';

  try {
    const res = await apiFetch(`/api/pos/orders?role=${role}&outlet=${outletCode}`);
    const json = await res.json();
    if (json.success || json.status === 'success') {
      ordersList.value = json.data || json.orders || [];
    }
  } catch (err) {
    console.error('Error fetching orders:', err);
  } finally {
    isLoading.value = false;
  }
}

onMounted(() => {
  fetchOrdersFromDB();
});

const totalRevenue = computed(() => {
  return ordersList.value
    .filter(o => o.status === 'COMPLETED')
    .reduce((s, o) => s + (o.grand_total || 0), 0);
});

const totalTax = computed(() => {
  return ordersList.value
    .filter(o => o.status === 'COMPLETED')
    .reduce((s, o) => s + (o.tax || 0), 0);
});

const filteredOrders = computed(() => {
  return ordersList.value.filter(o => {
    const matchSearch = !searchQuery.value ||
      (o.invoice && o.invoice.toLowerCase().includes(searchQuery.value.toLowerCase())) ||
      (o.cashier && o.cashier.toLowerCase().includes(searchQuery.value.toLowerCase())) ||
      (o.outlet && o.outlet.toLowerCase().includes(searchQuery.value.toLowerCase())) ||
      (o.customer_name && o.customer_name.toLowerCase().includes(searchQuery.value.toLowerCase()));
    const matchStatus = statusFilter.value === 'ALL' || o.status === statusFilter.value;
    return matchSearch && matchStatus;
  });
});

const currentPage = ref(1);
const pageSize = ref(10);

const totalPages = computed(() => Math.ceil(filteredOrders.value.length / pageSize.value) || 1);

const paginatedOrders = computed(() => {
  const start = (currentPage.value - 1) * pageSize.value;
  return filteredOrders.value.slice(start, start + pageSize.value);
});

function formatNumber(n) {
  return new Intl.NumberFormat('id-ID').format(n || 0);
}

function maskSensitive(val) {
  if (!val || val === '-') return '-';
  const str = String(val).trim();
  if (str.length <= 6) return str;
  return `${str.slice(0, 4)}xxxxx${str.slice(-2)}`;
}

function printCurrentReceipt() {
  window.print();
}

function viewDetail(order) {
  selectedOrder.value = order;
}

function openVoidModal(order) {
  orderToVoid.value = order;
  voidReason.value = 'Pembatalan Transaksi Kasir';
}

async function executeRealDatabaseVoid() {
  isProcessingVoid.value = true;

  const authUser = JSON.parse(localStorage.getItem('auth_user') || '{}');

  try {
    const res = await fetch('http://127.0.0.1:8000/api/pos/void', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        invoice_number: orderToVoid.value.invoice,
        reason: voidReason.value,
        user_id: authUser.username || authUser.ulid || 'superadmin_master'
      })
    });

    const json = await res.json();

    if (json.success) {
      dialog.value = {
        isOpen: true,
        type: 'SUCCESS',
        title: 'Transaksi Berhasil Di-VOID!',
        subtitle: 'Stored Procedure: sp_void_pos_transaction',
        message: `Invoice ${orderToVoid.value.invoice} telah dibatalkan di database. Stok dikembalikan dan jurnal pembalik dicatat.`
      };
      orderToVoid.value = null;
      await fetchOrdersFromDB();
    } else {
      dialog.value = {
        isOpen: true,
        type: 'ERROR',
        title: 'Gagal Memproses VOID',
        subtitle: 'Database MySQL Error',
        message: json.message || 'Terjadi kendala pada eksekusi Stored Procedure.'
      };
    }
  } catch (err) {
    dialog.value = {
      isOpen: true,
      type: 'ERROR',
      title: 'Koneksi Terputus',
      subtitle: 'Gateway Error',
      message: 'Tidak dapat menghubungi server backend Laravel (http://127.0.0.1:8000).'
    };
  } finally {
    isProcessingVoid.value = false;
  }
}
</script>
