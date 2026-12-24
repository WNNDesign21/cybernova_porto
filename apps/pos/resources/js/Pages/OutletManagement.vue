<template>
  <div class="space-y-4 md:space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="text-lg md:text-xl font-bold tracking-tight">Manajemen Multi-Cabang Outlet</h2>
      </div>
      <button class="pos-btn bg-[var(--accent-primary)] text-white text-xs px-3.5 py-2 font-bold shadow-md rounded-lg self-start sm:self-auto" @click="openAddOutletModal">
        + Tambah Cabang Baru
      </button>
    </div>

    <!-- Summary Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 md:gap-4">
      <div class="pos-card p-3 md:p-4 border border-[var(--accent-border)] rounded-xl">
        <div class="text-[11px] text-[var(--text-muted)]">Total Cabang Aktif</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-[var(--text-primary)]">{{ outletsList.length }} Outlet</div>
      </div>
      <div class="pos-card p-3 md:p-4 border border-[var(--accent-border)] rounded-xl">
        <div class="text-[11px] text-[var(--text-muted)]">Cabang Utama (HQ)</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-[var(--accent-primary)]">Jakarta Pusat</div>
      </div>
      <div class="pos-card p-3 md:p-4 border border-[var(--accent-border)] rounded-xl">
        <div class="text-[11px] text-[var(--text-muted)]">Format Printer Default</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-[var(--status-warning)]">58mm & 80mm</div>
      </div>
    </div>

    <!-- Outlet Table List -->
    <div class="pos-card p-3 md:p-5 border border-[var(--accent-border)] rounded-xl shadow-lg space-y-3">
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2">
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Cari kode cabang, nama outlet, atau kota..."
          class="w-full sm:w-80 bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg px-3 py-1.5 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)]"
        />
        <div class="text-[10px] text-[var(--text-muted)] font-mono self-end sm:self-auto">
          MySQL: `pos_konter.outlets`
        </div>
      </div>

      <div v-if="isLoading" class="py-12 text-center text-xs text-[var(--text-muted)]">
        Memuat data cabang dari database pos_konter...
      </div>

      <div v-else-if="filteredOutlets.length === 0" class="py-12 text-center space-y-2">
        <div class="text-3xl opacity-40">🏪</div>
        <div class="text-xs font-semibold text-[var(--text-primary)]">Tidak Ada Data Cabang</div>
        <p class="text-[10px] text-[var(--text-muted)]">Belum ada cabang terdaftar atau tidak cocok dengan pencarian.</p>
        <button class="pos-btn bg-[var(--bg-tertiary)] border border-[var(--accent-border)] text-[10px] px-3 py-1 rounded-lg mt-1" @click="searchQuery = ''; loadOutletsFromDB()">
          Refresh Data Cabang
        </button>
      </div>

      <div v-else>
        <!-- MOBILE VIEW (< lg): COMPACT OUTLET LIST -->
        <div class="lg:hidden divide-y divide-[var(--accent-border)]/60 -mx-1">
          <div
            v-for="outlet in filteredOutlets"
            :key="outlet.code"
            class="py-3 px-2 flex items-center justify-between hover:bg-[var(--bg-tertiary)]/50 active:bg-[var(--bg-tertiary)] transition-colors cursor-pointer group"
            @click="editOutlet(outlet)"
          >
            <div class="min-w-0 pr-2">
              <div class="flex items-center space-x-1.5">
                <span class="font-bold text-xs text-[var(--text-primary)] truncate">{{ outlet.name }}</span>
                <span class="px-1.5 py-0.2 rounded text-[8px] font-mono font-bold bg-emerald-500/10 text-emerald-500">
                  {{ outlet.printer_format || '58mm' }}
                </span>
              </div>
              <div class="text-[10px] text-[var(--text-muted)] font-mono truncate flex items-center space-x-1.5 mt-0.5">
                <span class="text-[var(--accent-primary)] font-semibold">{{ outlet.code }}</span>
                <span>•</span>
                <span class="truncate">{{ outlet.address }}</span>
              </div>
            </div>

            <div class="text-right shrink-0 flex items-center space-x-1" @click.stop>
              <button
                class="px-2.5 py-1 rounded-lg bg-[var(--accent-primary)]/15 text-[var(--accent-primary)] text-[10px] font-bold border border-[var(--accent-primary)]/30"
                @click="editOutlet(outlet)"
              >
                Edit
              </button>
            </div>
          </div>
        </div>

        <!-- DESKTOP VIEW (lg:): COMPREHENSIVE TABLE -->
        <div class="hidden lg:block overflow-x-auto">
          <table class="w-full text-left text-xs md:text-sm min-w-[700px]">
            <thead class="border-b border-[var(--accent-border)] text-[10px] uppercase text-[var(--text-muted)] font-mono">
              <tr>
                <th class="pb-2.5">KODE CABANG</th>
                <th class="pb-2.5">NAMA OUTLET</th>
                <th class="pb-2.5">ALAMAT</th>
                <th class="pb-2.5">TELEPON</th>
                <th class="pb-2.5 text-center">PRINTER STRUK</th>
                <th class="pb-2.5 text-center">STATUS</th>
                <th class="pb-2.5 text-right">AKSI</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[var(--accent-border)]/50 text-xs">
              <tr v-for="outlet in filteredOutlets" :key="outlet.code" class="hover:bg-[var(--bg-tertiary)]/50 transition-colors">
                <td class="py-3 font-mono font-bold text-[var(--accent-primary)]">{{ outlet.code }}</td>
                <td class="py-3 font-semibold text-[var(--text-primary)]">{{ outlet.name }}</td>
                <td class="py-3 text-[var(--text-secondary)] text-[11px] max-w-xs truncate">{{ outlet.address }}</td>
                <td class="py-3 font-mono text-[11px]">{{ outlet.phone }}</td>
                <td class="py-3 text-center">
                  <span class="px-2 py-0.5 rounded bg-[var(--bg-tertiary)] border border-[var(--accent-border)] font-mono text-[10px]">
                    {{ outlet.printer_format }}
                  </span>
                </td>
                <td class="py-3 text-center">
                  <span class="px-2 py-0.5 rounded bg-[var(--status-success)]/10 text-[var(--status-success)] text-[10px] font-bold">
                    AKTIF
                  </span>
                </td>
                <td class="py-3 text-right space-x-2 whitespace-nowrap">
                  <button class="text-xs text-[var(--accent-primary)] hover:underline" @click="editOutlet(outlet)">Edit</button>
                  <button class="text-xs text-[var(--status-danger)] hover:underline" @click="toggleOutlet(outlet)">Nonaktif</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- MODAL FORM TAMBAH / EDIT CABANG -->
    <div v-if="isModalOpen" class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center z-50 p-3 md:p-4">
      <div class="pos-card p-5 md:p-6 w-full max-w-lg border border-[var(--accent-border)] rounded-2xl shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-[var(--accent-border)] pb-2.5">
          <h3 class="text-base font-bold text-[var(--text-primary)]">{{ modalTitle }}</h3>
          <button class="text-xs text-[var(--text-muted)] hover:text-white" @click="isModalOpen = false">✕</button>
        </div>

        <form @submit.prevent="saveOutlet" class="space-y-3 text-xs">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Kode Cabang Unik</label>
              <input v-model="formData.code" required type="text" placeholder="OUT-YOG-01" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-xs text-[var(--text-primary)]" />
            </div>
            <div>
              <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Nama Outlet Cabang</label>
              <input v-model="formData.name" required type="text" placeholder="Outlet Malioboro Yogyakarta" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-xs text-[var(--text-primary)]" />
            </div>
          </div>

          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Alamat Lengkap Toko</label>
            <input v-model="formData.address" required type="text" placeholder="Jl. Malioboro No. 45, Yogyakarta" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-xs text-[var(--text-primary)]" />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Nomor Telepon Outlet</label>
              <input v-model="formData.phone" required type="text" placeholder="0274-555123" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-xs text-[var(--text-primary)]" />
            </div>
            <div>
              <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Format Thermal Printer</label>
              <select v-model="formData.printer_format" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-xs text-[var(--text-primary)]">
                <option value="58mm">58mm Thermal (Mini)</option>
                <option value="80mm">80mm Thermal (Standard)</option>
                <option value="A4">A4 Invoice Paper</option>
              </select>
            </div>
          </div>

          <div class="flex justify-end space-x-2 pt-2 border-t border-[var(--accent-border)]">
            <button type="button" class="pos-btn border border-[var(--accent-border)] text-xs px-3.5 py-2" @click="isModalOpen = false">Batal</button>
            <button type="submit" class="pos-btn bg-[var(--accent-primary)] text-white text-xs px-5 py-2 font-bold shadow-lg rounded-lg">
              Simpan Data Cabang
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- DIALOG MODAL POPUP MEWAH -->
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

const searchQuery = ref('');
const isModalOpen = ref(false);
const modalTitle = ref('Tambah Cabang Toko Baru');
const outletsList = ref([]);
const isLoading = ref(true);

const dialog = ref({
  isOpen: false,
  type: 'SUCCESS',
  title: '',
  subtitle: '',
  message: ''
});

const formData = ref({
  code: '',
  name: '',
  address: '',
  phone: '',
  printer_format: '58mm'
});

async function loadOutletsFromDB() {
  isLoading.value = true;
  try {
    const res = await apiFetch('/api/outlets');
    const json = await res.json();
    if (json.success || json.status === 'success') {
      outletsList.value = json.data || json.outlets || [];
    }
  } catch (e) {
    console.error('Error fetching outlets:', e);
  } finally {
    isLoading.value = false;
  }
}

onMounted(() => {
  loadOutletsFromDB();
});

const filteredOutlets = computed(() => {
  if (!searchQuery.value) return outletsList.value;
  const q = searchQuery.value.toLowerCase();
  return outletsList.value.filter(o =>
    (o.name && o.name.toLowerCase().includes(q)) ||
    (o.code && o.code.toLowerCase().includes(q)) ||
    (o.address && o.address.toLowerCase().includes(q)) ||
    (o.city && o.city.toLowerCase().includes(q))
  );
});

function openAddOutletModal() {
  modalTitle.value = 'Tambah Cabang Toko Baru';
  formData.value = {
    code: 'OUT-KNT-' + Math.floor(100 + Math.random() * 900),
    name: '',
    city: 'Jakarta',
    address: '',
    phone: '',
    printer_format: '58mm'
  };
  isModalOpen.value = true;
}

function editOutlet(outlet) {
  modalTitle.value = 'Edit Cabang: ' + outlet.code;
  formData.value = { ...outlet };
  isModalOpen.value = true;
}

function toggleOutlet(outlet) {
  dialog.value = {
    isOpen: true,
    type: 'INFO',
    title: 'Status Cabang',
    subtitle: 'Konfigurasi Outlet',
    message: `Status operasional cabang ${outlet.name} (${outlet.code}) aktif di database lokal.`
  };
}

async function saveOutlet() {
  if (!formData.value.name || !formData.value.code) {
    alert('Nama dan kode cabang wajib diisi');
    return;
  }

  try {
    const res = await apiFetch('/api/outlets', {
      method: 'POST',
      body: JSON.stringify(formData.value)
    });
    const json = await res.json();
    if (json.success || json.status === 'success') {
      isModalOpen.value = false;
      await loadOutletsFromDB();
      dialog.value = {
        isOpen: true,
        type: 'SUCCESS',
        title: 'Cabang Berhasil Disimpan!',
        subtitle: 'Multi-Outlet Topology',
        message: json.message || 'Data cabang outlet berhasil disimpan.'
      };
    } else {
      alert(json.message || 'Gagal menyimpan cabang.');
    }
  } catch (e) {
    alert('Gagal menghubungi backend: ' + e.message);
  }
}
</script>
