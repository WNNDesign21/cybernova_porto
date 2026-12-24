<template>
  <div class="space-y-4 md:space-y-6">
    <!-- Header Section dengan Penjelasan Fungsional Jelas -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[var(--accent-border)] pb-4">
      <div>
        <div class="flex items-center space-x-2">
          <span class="px-2.5 py-0.5 rounded-full bg-[var(--status-success)]/15 text-[var(--status-success)] font-mono font-bold text-[10px]">
            HYBRID LOGISTICS ENGINE
          </span>
        </div>
        <h2 class="text-lg md:text-xl font-bold tracking-tight text-[var(--text-primary)] mt-1">
          Kelola Stok Fisik & Mutasi Multi-Cabang
        </h2>
      </div>
      <div class="flex flex-wrap gap-2">
        <button class="pos-btn bg-[var(--bg-tertiary)] border border-[var(--accent-border)] text-xs px-3 py-1.5 font-bold shadow rounded-xl hover:text-white" @click="fetchStockFromDB">
          🔄 Refresh Data
        </button>
        <button class="pos-btn bg-[var(--status-success)] text-white text-xs px-3.5 py-1.5 font-bold shadow-lg rounded-xl hover:brightness-110" @click="openMutationModal('IN')">
          + Barang Masuk (Inbound)
        </button>
        <button class="pos-btn bg-[var(--accent-primary)] text-white text-xs px-3.5 py-1.5 font-bold shadow-lg rounded-xl hover:brightness-110" @click="openMutationModal('OPNAME')">
          ⚖️ Koreksi Fisik (Opname)
        </button>
      </div>
    </div>

    <!-- Summary Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
      <div class="pos-card p-3.5 md:p-4 border border-[var(--accent-border)] rounded-2xl">
        <div class="text-[11px] text-[var(--text-muted)] font-medium">Total SKU Fisik</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-[var(--text-primary)] font-mono">{{ stockList.length }} SKU</div>
        <div class="text-[10px] text-[var(--text-secondary)] mt-0.5">Aksesoris & Gadget Unit</div>
      </div>
      <div class="pos-card p-3.5 md:p-4 border border-[var(--accent-border)] rounded-2xl">
        <div class="text-[11px] text-[var(--text-muted)] font-medium">Valuasi Aset Etalase</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-[var(--accent-primary)] font-mono truncate">Rp {{ formatNumber(totalValuation) }}</div>
        <div class="text-[10px] text-[var(--status-success)] mt-0.5 font-semibold">Total Modal Fisik</div>
      </div>
      <div class="pos-card p-3.5 md:p-4 border border-[var(--accent-border)] rounded-2xl">
        <div class="text-[11px] text-[var(--text-muted)] font-medium">Peringatan Stok Tipis</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-[var(--status-warning)] font-mono">{{ lowStockCount }} SKU</div>
        <div class="text-[10px] text-[var(--text-secondary)] mt-0.5">Segera Inbound Supplier</div>
      </div>
      <div class="pos-card p-3.5 md:p-4 border border-[var(--accent-border)] rounded-2xl">
        <div class="text-[11px] text-[var(--text-muted)] font-medium">Log Audit Mutasi</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-[var(--text-primary)] font-mono">{{ mutationLogs.length }} Log</div>
        <div class="text-[10px] text-[var(--text-muted)] mt-0.5">Audit Trail Live MySQL</div>
      </div>
    </div>

    <!-- Live Stock Level Table -->
    <div class="pos-card p-3.5 md:p-5 border border-[var(--accent-border)] rounded-2xl shadow-xl space-y-3.5">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 border-b border-[var(--accent-border)]">
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Cari SKU atau nama barang..."
          class="w-full md:w-80 bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-3 py-2 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)] font-mono"
        />

        <!-- Filter Cabang -->
        <div class="flex items-center space-x-2 self-start md:self-auto">
          <span class="text-[11px] text-[var(--text-muted)] font-semibold whitespace-nowrap">Pilih Cabang:</span>
          <select
            v-model="selectedOutlet"
            @change="fetchStockFromDB"
            class="bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-3 py-1.5 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)] font-medium"
          >
            <option value="ALL">🌐 Semua Cabang (Konsolidasi)</option>
            <option v-for="out in outletsList" :key="out.code" :value="out.code">
              🏪 {{ out.name }} ({{ out.code }})
            </option>
          </select>
        </div>
      </div>

      <div v-if="isLoading" class="py-12 text-center text-xs text-[var(--text-muted)]">
        Memuat data posisi stok dari database pos_konter...
      </div>

      <div v-else>
        <!-- MOBILE VIEW (< lg): COMPACT STOCK FEED -->
        <div class="lg:hidden divide-y divide-[var(--accent-border)]/60 -mx-1">
          <div
            v-for="(item, idx) in filteredStock"
            :key="idx"
            class="py-3 px-2 flex items-center justify-between hover:bg-[var(--bg-tertiary)]/50 active:bg-[var(--bg-tertiary)] transition-colors cursor-pointer group"
            @click="quickMutate(item)"
          >
            <div class="min-w-0 pr-2">
              <div class="flex items-center space-x-1.5">
                <span class="font-bold text-xs text-[var(--text-primary)] truncate">{{ item.product_name || item.name }}</span>
                <span v-if="item.is_imei_tracked" class="px-1.5 py-0.2 rounded bg-amber-500/20 text-amber-500 font-mono font-bold text-[8px]">IMEI</span>
              </div>
              <div class="text-[10px] text-[var(--text-muted)] font-mono truncate flex items-center space-x-1.5 mt-0.5">
                <span class="text-[var(--accent-primary)] font-semibold">{{ item.sku }}</span>
                <span>•</span>
                <span>{{ item.outlet_name || 'Semua Cabang' }}</span>
              </div>
            </div>

            <div class="text-right shrink-0 flex flex-col items-end space-y-1">
              <div
                class="font-mono font-black text-xs sm:text-sm"
                :class="item.current_stock <= (item.min_stock || 5) ? 'text-amber-500' : 'text-[var(--text-primary)]'"
              >
                {{ item.current_stock }} {{ item.unit || 'PCS' }}
              </div>
              <div class="flex items-center space-x-1" @click.stop>
                <button
                  class="px-2 py-0.5 rounded-lg bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 text-[10px] font-bold border border-emerald-500/30"
                  @click="quickInbound(item)"
                >
                  + Inbound
                </button>
                <button
                  class="px-2 py-0.5 rounded-lg bg-[var(--bg-tertiary)] text-[var(--text-primary)] text-[10px] font-bold border border-[var(--accent-border)]"
                  @click="quickMutate(item)"
                >
                  Opname
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- DESKTOP VIEW (lg:): COMPREHENSIVE TABLE -->
        <div class="hidden lg:block overflow-x-auto">
          <table class="w-full text-left text-xs md:text-sm min-w-[700px]">
            <thead class="border-b border-[var(--accent-border)] text-[10px] uppercase text-[var(--text-muted)] tracking-wider font-mono">
              <tr>
                <th class="pb-2.5">KODE SKU</th>
                <th class="pb-2.5">NAMA PRODUK</th>
                <th class="pb-2.5">CABANG</th>
                <th class="pb-2.5 text-center">STOK FISIK</th>
                <th class="pb-2.5 text-right">MODAL (HPP)</th>
                <th class="pb-2.5 text-right">TOTAL VALUASI</th>
                <th class="pb-2.5 text-center">STATUS</th>
                <th class="pb-2.5 text-right">AKSI CEPAT</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[var(--accent-border)]/50 text-xs font-mono">
              <tr v-for="(item, idx) in filteredStock" :key="idx" class="hover:bg-[var(--bg-tertiary)]/50 transition-colors">
                <td class="py-2.5 font-bold text-[var(--accent-primary)]">{{ item.sku }}</td>
                <td class="py-2.5 font-sans font-semibold text-[var(--text-primary)]">
                  {{ item.product_name || item.name }}
                  <span v-if="item.is_imei_tracked" class="ml-1.5 text-[9px] px-1.5 py-0.2 rounded bg-amber-500/20 text-amber-400 font-mono font-bold">IMEI</span>
                </td>
                <td class="py-2.5 font-sans text-[var(--text-secondary)] text-[11px]">{{ item.outlet_name || 'Semua Cabang' }}</td>
                <td class="py-2.5 text-center font-bold text-sm" :class="item.current_stock <= (item.min_stock || 5) ? 'text-[var(--status-warning)]' : 'text-[var(--text-primary)]'">
                  {{ item.current_stock }} {{ item.unit || 'PCS' }}
                </td>
                <td class="py-2.5 text-right">Rp {{ formatNumber(item.cost_price || item.cost) }}</td>
                <td class="py-2.5 text-right font-bold text-[var(--text-primary)]">Rp {{ formatNumber(item.current_stock * (item.cost_price || item.cost)) }}</td>
                <td class="py-2.5 text-center">
                  <span v-if="item.current_stock <= (item.min_stock || 5)" class="px-2 py-0.5 rounded-lg bg-[var(--status-warning)]/15 text-[var(--status-warning)] text-[10px] font-bold">
                    ⚠️ Menipis
                  </span>
                  <span v-else class="px-2 py-0.5 rounded-lg bg-[var(--status-success)]/15 text-[var(--status-success)] text-[10px] font-bold">
                    ✅ Aman
                  </span>
                </td>
                <td class="py-2.5 text-right whitespace-nowrap space-x-1.5 font-sans">
                  <button class="px-2 py-1 rounded-lg bg-[var(--status-success)]/15 text-[var(--status-success)] hover:bg-[var(--status-success)] hover:text-white text-[10px] font-bold transition-colors" @click="quickInbound(item)">
                    + Inbound
                  </button>
                  <button class="px-2 py-1 rounded-lg bg-[var(--bg-tertiary)] hover:bg-[var(--accent-primary)] hover:text-white text-[10px] font-bold border border-[var(--accent-border)] transition-colors" @click="quickMutate(item)">
                    Opname
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- MODAL POPUP FORM MUTASI / OPNAME -->
    <div v-if="isModalOpen" class="fixed inset-0 bg-black/80 backdrop-blur-md flex items-center justify-center z-50 p-4">
      <div class="pos-card p-5 md:p-6 w-full max-w-md border border-[var(--accent-border)] rounded-2xl shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-[var(--accent-border)] pb-2.5">
          <div>
            <h3 class="text-base font-bold text-[var(--text-primary)]">{{ mutationTitle }}</h3>
            <p class="text-[10px] text-[var(--text-muted)]">{{ mutationDescription }}</p>
          </div>
          <button class="text-xs text-[var(--text-muted)] hover:text-white" @click="isModalOpen = false">✕</button>
        </div>

        <form @submit.prevent="submitMutation" class="space-y-3 text-xs">
          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Cabang Tujuan:</label>
            <select v-model="mutationForm.outlet_code" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2.5 text-xs text-[var(--text-primary)] font-medium">
              <option v-for="out in outletsList" :key="out.code" :value="out.code">
                🏪 {{ out.name }} ({{ out.code }})
              </option>
            </select>
          </div>

          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Pilih SKU / Produk:</label>
            <select v-model="mutationForm.sku" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2.5 text-xs text-[var(--text-primary)] font-mono">
              <option v-for="s in stockList" :key="s.sku" :value="s.sku">
                {{ s.sku }} - {{ s.product_name || s.name }} (Stok Saat Ini: {{ s.current_stock }})
              </option>
            </select>
          </div>

          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">
              {{ mutationForm.type === 'IN' ? 'Jumlah Barang Masuk (PCS):' : 'Jumlah Stok Fisik Riil Hasil Opname (PCS):' }}
            </label>
            <input
              v-model.number="mutationForm.quantity"
              required
              type="number"
              min="0"
              class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2.5 text-xs text-[var(--text-primary)] font-mono font-bold"
            />
          </div>

          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Catatan / Alasan Mutasi:</label>
            <input
              v-model="mutationForm.notes"
              type="text"
              placeholder="Contoh: Kulakan dari Supplier / Selisih 1 pcs rusak"
              class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2.5 text-xs text-[var(--text-primary)]"
            />
          </div>

          <div class="flex justify-end space-x-2 pt-2 border-t border-[var(--accent-border)]">
            <button type="button" class="pos-btn border border-[var(--accent-border)] text-xs px-3.5 py-1.5 rounded-xl" @click="isModalOpen = false">Batal</button>
            <button type="submit" class="pos-btn bg-[var(--accent-primary)] text-white text-xs px-4 py-1.5 font-bold shadow rounded-xl">
              Simpan Mutasi
            </button>
          </div>
        </form>
      </div>
    </div>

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
import { apiFetch } from '@/Services/PosClientAdapter.js';

const isModalOpen = ref(false);
const selectedOutlet = ref('ALL');
const searchQuery = ref('');
const stockList = ref([]);
const outletsList = ref([]);
const mutationLogs = ref([]);
const isLoading = ref(true);

const mutationForm = ref({
  type: 'IN',
  sku: '',
  outlet_code: 'OUT-JKT-PST',
  quantity: 10,
  notes: 'Kulakan Supplier'
});

const dialog = ref({
  isOpen: false,
  type: 'SUCCESS',
  title: '',
  subtitle: '',
  message: ''
});

const modalDescription = computed(() => {
  return mutationForm.value.type === 'IN'
    ? 'Tambahkan stok masuk dari supplier atau distribusi pusat.'
    : 'Sesuaikan jumlah stok dengan fisik di etalase jika ada selisih.';
});

const mutationTitle = computed(() => {
  return mutationForm.value.type === 'IN' ? 'Barang Masuk / Inbound Stock' : 'Koreksi Fisik / Stock Opname';
});

async function fetchStockFromDB() {
  isLoading.value = true;
  try {
    const res = await apiFetch(`/api/pos/stock?outlet=${selectedOutlet.value}`);
    const json = await res.json();
    if (json.success || json.status === 'success') {
      stockList.value = json.stock || json.data || [];
      outletsList.value = json.outlets || JSON.parse(localStorage.getItem('pos_sandbox_outlets') || '[]');
      mutationLogs.value = json.mutations || [];
    }
  } catch (err) {
    console.error('Error fetching stock:', err);
  } finally {
    isLoading.value = false;
  }
}

onMounted(() => {
  fetchStockFromDB();
});

const totalValuation = computed(() => {
  return stockList.value.reduce((sum, item) => sum + ((item.current_stock || item.stock || 0) * (item.cost_price || item.cost || 0)), 0);
});

const lowStockCount = computed(() => {
  return stockList.value.filter(s => (s.current_stock || s.stock || 0) <= (s.min_stock || 10)).length;
});

const filteredStock = computed(() => {
  if (!searchQuery.value) return stockList.value;
  const q = searchQuery.value.toLowerCase().trim();
  return stockList.value.filter(s =>
    (s.sku && s.sku.toLowerCase().includes(q)) ||
    (s.product_name && s.product_name.toLowerCase().includes(q)) ||
    (s.name && s.name.toLowerCase().includes(q))
  );
});

const formatNumber = (num) => new Intl.NumberFormat('id-ID').format(num || 0);

function openMutationModal(mode) {
  mutationForm.value = {
    type: mode,
    sku: stockList.value[0]?.sku || '',
    outlet_code: selectedOutlet.value === 'ALL' ? (outletsList.value[0]?.code || 'OUT-JKT-PST') : selectedOutlet.value,
    quantity: mode === 'IN' ? 10 : (stockList.value[0]?.current_stock || stockList.value[0]?.stock || 10),
    notes: mode === 'IN' ? 'Kulakan Supplier' : 'Hasil Opname'
  };
  isModalOpen.value = true;
}

function quickInbound(item) {
  mutationForm.value = {
    type: 'IN',
    sku: item.sku,
    outlet_code: item.outlet_code || (selectedOutlet.value === 'ALL' ? 'OUT-JKT-PST' : selectedOutlet.value),
    quantity: 10,
    notes: 'Kulakan Cepat Supplier'
  };
  isModalOpen.value = true;
}

function quickMutate(item) {
  mutationForm.value = {
    type: 'OPNAME',
    sku: item.sku,
    outlet_code: item.outlet_code || (selectedOutlet.value === 'ALL' ? 'OUT-JKT-PST' : selectedOutlet.value),
    quantity: item.current_stock || item.stock || 10,
    notes: 'Penyesuaian fisik etalase'
  };
  isModalOpen.value = true;
}

async function submitMutation() {
  try {
    const res = await apiFetch('/api/pos/stock/mutate', {
      method: 'POST',
      body: JSON.stringify(mutationForm.value)
    });
    const json = await res.json();
    if (json.success || json.status === 'success') {
      await fetchStockFromDB();
      isModalOpen.value = false;
      dialog.value = {
        isOpen: true,
        type: 'SUCCESS',
        title: 'Mutasi Stok Berhasil!',
        subtitle: 'Logistik Multi-Cabang',
        message: json.message || 'Stok fisik berhasil dimutasi.'
      };
    } else {
      alert(json.message || 'Gagal menyimpan mutasi');
    }
  } catch (e) {
    alert('Gagal menyimpan mutasi: ' + e.message);
  }
}
</script>
