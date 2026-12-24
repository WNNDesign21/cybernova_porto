<template>
  <div class="space-y-4 md:space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="text-lg md:text-xl font-bold tracking-tight">Kategori Produk & Skema Kustom (Custom Fields)</h2>
      </div>
      <div class="flex space-x-2 self-start sm:self-auto">
        <button class="pos-btn bg-[var(--bg-tertiary)] border border-[var(--accent-border)] text-xs px-3 py-1.5" @click="fetchCategories">
          <svg class="w-3.5 h-3.5 stroke-current inline mr-1" viewBox="0 0 24 24" fill="none" stroke-width="2">
            <path d="M23 4v6h-6M1 20v-6h6"></path>
            <path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>
          </svg>
          Segarkan
        </button>
        <button class="pos-btn bg-[var(--accent-primary)] text-white text-xs px-3.5 py-1.5 font-bold shadow-md rounded-lg" @click="openAddModal">
          + Tambah Kategori Baru
        </button>
      </div>
    </div>

    <!-- Summary Stats Grid -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4">
      <div class="pos-card p-3 md:p-4 border border-[var(--accent-border)] rounded-xl">
        <div class="text-[11px] text-[var(--text-muted)] font-medium">Total Kategori</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-[var(--text-primary)] font-mono">{{ categoriesList.length }} Kategori</div>
      </div>
      <div class="pos-card p-3 md:p-4 border border-[var(--accent-border)] rounded-xl">
        <div class="text-[11px] text-[var(--text-muted)] font-medium">Katalog Fisik (Aksesoris/HP)</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-emerald-400 font-mono">
          {{ categoriesList.filter(c => c.type === 'PHYSICAL').length }} Kategori
        </div>
      </div>
      <div class="pos-card p-3 md:p-4 border border-[var(--accent-border)] rounded-xl">
        <div class="text-[11px] text-[var(--text-muted)] font-medium">Pulsa & PPOB Digital</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-blue-400 font-mono">
          {{ categoriesList.filter(c => c.type === 'DIGITAL_PPOB').length }} Kategori
        </div>
      </div>
      <div class="pos-card p-3 md:p-4 border border-[var(--accent-border)] rounded-xl">
        <div class="text-[11px] text-[var(--text-muted)] font-medium">Layanan Tarik/Setor Tunai</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-amber-400 font-mono">
          {{ categoriesList.filter(c => c.type === 'FINANCIAL_SERVICE').length }} Kategori
        </div>
      </div>
    </div>

    <!-- Main Table Card -->
    <div class="pos-card p-4 md:p-5 border border-[var(--accent-border)] rounded-xl shadow-lg space-y-4">
      <!-- Search & Filter Bar -->
      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <div class="flex items-center space-x-2 flex-1 max-w-md">
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari kode atau nama kategori..."
            class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg px-3 py-1.5 text-xs text-[var(--text-primary)] placeholder-[var(--text-muted)] focus:outline-none focus:border-[var(--accent-primary)] font-mono"
          />
        </div>

        <!-- Filter Type Pills -->
        <div class="flex items-center space-x-1.5 overflow-x-auto pb-1">
          <button
            v-for="t in typeFilters"
            :key="t.id"
            class="px-2.5 py-1 rounded-lg text-[11px] font-semibold whitespace-nowrap transition-all border"
            :class="selectedType === t.id ? 'bg-[var(--accent-primary)] text-white border-[var(--accent-primary)]' : 'bg-[var(--bg-tertiary)] border-[var(--accent-border)] text-[var(--text-secondary)] hover:text-white'"
            @click="selectedType = t.id"
          >
            {{ t.name }}
          </button>
        </div>
      </div>

      <!-- Loading State -->
      <div v-if="isLoading" class="py-12 text-center text-xs text-[var(--text-muted)] space-y-2">
        <div class="animate-spin inline-block w-6 h-6 border-2 border-current border-t-transparent rounded-full text-[var(--accent-primary)]"></div>
        <div>Memuat master kategori dari database...</div>
      </div>

      <div v-else>
        <!-- MOBILE VIEW (< lg): COMPACT CATEGORY LIST -->
        <div class="lg:hidden divide-y divide-[var(--accent-border)]/60 -mx-1">
          <div
            v-for="cat in filteredCategories"
            :key="cat.id"
            class="py-3 px-2 flex items-center justify-between hover:bg-[var(--bg-tertiary)]/50 active:bg-[var(--bg-tertiary)] transition-colors cursor-pointer group"
            @click="openEditModal(cat)"
          >
            <div class="min-w-0 pr-2">
              <div class="flex items-center space-x-1.5">
                <span class="font-bold text-xs text-[var(--text-primary)] truncate">{{ cat.name }}</span>
                <span class="px-1.5 py-0.2 rounded text-[8px] font-bold border" :class="getTypeBadgeClass(cat.type)">
                  {{ getTypeLabel(cat.type) }}
                </span>
              </div>
              <div class="text-[10px] text-[var(--text-muted)] font-mono truncate flex items-center space-x-1.5 mt-0.5">
                <span class="text-[var(--accent-primary)] font-semibold">{{ cat.code }}</span>
                <span>•</span>
                <span>{{ cat.total_products || 0 }} SKU</span>
              </div>
            </div>

            <div class="text-right shrink-0 flex items-center space-x-1" @click.stop>
              <button
                class="px-2.5 py-1 rounded-lg bg-[var(--accent-primary)]/15 text-[var(--accent-primary)] text-[10px] font-bold border border-[var(--accent-primary)]/30"
                @click="openEditModal(cat)"
              >
                Edit
              </button>
            </div>
          </div>
        </div>

        <!-- DESKTOP VIEW (lg:): COMPREHENSIVE TABLE -->
        <div class="hidden lg:block overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="border-b border-[var(--accent-border)] text-[var(--text-muted)]">
              <tr>
                <th class="pb-2.5">KODE KATEGORI</th>
                <th class="pb-2.5">NAMA KATEGORI</th>
                <th class="pb-2.5">TIPE KLASIFIKASI</th>
                <th class="pb-2.5 text-center">TERKAIT PRODUK</th>
                <th class="pb-2.5 text-center">STATUS</th>
                <th class="pb-2.5 text-right">AKSI</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[var(--accent-border)] font-mono">
              <tr v-if="filteredCategories.length === 0">
                <td colspan="6" class="py-8 text-center text-[var(--text-muted)] font-sans text-xs">
                  Tidak ada kategori yang sesuai dengan filter pencarian.
                </td>
              </tr>
              <tr v-for="cat in filteredCategories" :key="cat.id" class="hover:bg-[var(--bg-tertiary)]/50 transition-colors">
                <td class="py-3 font-bold text-[var(--accent-primary)]">
                  {{ cat.code }}
                </td>
                <td class="py-3 font-sans font-semibold text-[var(--text-primary)]">
                  <div>{{ cat.name }}</div>
                  <div class="text-[10px] text-[var(--text-muted)] font-mono">{{ cat.id }}</div>
                </td>
                <td class="py-3 font-sans">
                  <span
                    class="px-2 py-0.5 rounded text-[10px] font-bold border"
                    :class="getTypeBadgeClass(cat.type)"
                  >
                    {{ getTypeLabel(cat.type) }}
                  </span>
                </td>
                <td class="py-3 text-center">
                  <span class="px-2 py-0.5 rounded bg-[var(--bg-tertiary)] text-[var(--text-primary)] font-bold text-[11px] border border-[var(--accent-border)]">
                    {{ cat.total_products || 0 }} SKU
                  </span>
                </td>
                <td class="py-3 text-center font-sans">
                  <span
                    class="px-2 py-0.5 rounded text-[10px] font-bold"
                    :class="cat.is_active ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : 'bg-rose-500/10 text-rose-400 border border-rose-500/20'"
                  >
                    {{ cat.is_active ? 'AKTIF' : 'NONAKTIF' }}
                  </span>
                </td>
                <td class="py-3 text-right font-sans space-x-2">
                  <button
                    class="text-xs text-[var(--accent-primary)] hover:underline font-semibold"
                    @click="openEditModal(cat)"
                  >
                    Edit
                  </button>
                  <button
                    class="text-xs text-[var(--status-danger)] hover:underline font-semibold"
                    @click="confirmDelete(cat)"
                  >
                    Hapus
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- MODAL FORM TAMBAH / EDIT KATEGORI -->
    <div v-if="isModalOpen" class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center z-50 p-4">
      <div class="pos-card p-6 w-full max-w-md border border-[var(--accent-border)] rounded-2xl shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-[var(--accent-border)] pb-3">
          <h3 class="text-base font-bold text-[var(--text-primary)]">{{ isEditing ? 'Edit Kategori' : 'Tambah Kategori Baru' }}</h3>
          <button class="text-xs text-[var(--text-muted)] hover:text-white" @click="isModalOpen = false">✕</button>
        </div>

        <form @submit.prevent="saveCategory" class="space-y-3.5 text-xs">
          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Kode Kategori (Unique)</label>
            <input
              v-model="formData.code"
              required
              type="text"
              placeholder="Contoh: CAT-ACC, CAT-PULSA, CAT-TRF"
              class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-xs text-[var(--text-primary)] font-mono uppercase focus:outline-none focus:border-[var(--accent-primary)]"
            />
          </div>

          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Nama Kategori</label>
            <input
              v-model="formData.name"
              required
              type="text"
              placeholder="Contoh: Aksesoris & Charger, Pulsa All Operator"
              class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)]"
            />
          </div>

          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Tipe Klasifikasi Produk</label>
            <select
              v-model="formData.type"
              class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)] cursor-pointer"
            >
              <option value="PHYSICAL">Fisik (Aksesoris, Unit Handphone, Sparepart)</option>
              <option value="DIGITAL_PPOB">Digital PPOB (Pulsa, Paket Data, Token Listrik, Topup Saldo)</option>
              <option value="FINANCIAL_SERVICE">Layanan Finansial (Tarik Tunai, Transfer Bank, Setor Tunai)</option>
            </select>
          </div>

          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Status Kategori</label>
            <select
              v-model="formData.is_active"
              class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)] cursor-pointer"
            >
              <option :value="1">Aktif (Dapat Dipilih di Katalog Produk)</option>
              <option :value="0">Nonaktif (Disembunyikan)</option>
            </select>
          </div>

          <!-- DYNAMIC CUSTOM FIELDS BUILDER -->
          <div class="border border-[var(--accent-border)] rounded-xl p-3 bg-[var(--bg-tertiary)]/50 space-y-2.5">
            <div class="flex items-center justify-between">
              <div>
                <span class="font-bold text-[var(--text-primary)]">Form Input Kasir Dinamis</span>
                <p class="text-[10px] text-[var(--text-muted)]">Input yang wajib/diminta kasir saat transaksi kategori ini</p>
              </div>
              <button
                type="button"
                class="px-2 py-1 bg-[var(--accent-primary)]/20 border border-[var(--accent-primary)]/40 text-[var(--accent-primary)] rounded-lg font-bold text-[10px] hover:bg-[var(--accent-primary)] hover:text-white transition-all"
                @click="addCustomField"
              >
                + Tambah Input Kasir
              </button>
            </div>

            <div v-if="formData.custom_fields_schema.length === 0" class="text-center py-2 text-[11px] text-[var(--text-muted)] italic">
              Tidak ada form khusus (Transaksi reguler tanpa prompt input kasir).
            </div>

            <div v-else class="space-y-2 max-h-48 overflow-y-auto pr-1">
              <div
                v-for="(f, idx) in formData.custom_fields_schema"
                :key="idx"
                class="p-2 border border-[var(--accent-border)] rounded-lg bg-[var(--bg-primary)] space-y-1.5"
              >
                <div class="flex items-center space-x-2">
                  <input
                    v-model="f.label"
                    placeholder="Label Input (Misal: Nomor HP / No Rekening)"
                    required
                    class="flex-1 bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded px-2 py-1 text-[11px] text-[var(--text-primary)]"
                  />
                  <select
                    v-model="f.type"
                    class="w-24 bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded px-2 py-1 text-[11px] text-[var(--text-primary)]"
                  >
                    <option value="text">Teks</option>
                    <option value="tel">No. HP / Angka</option>
                    <option value="select">Dropdown Bank</option>
                  </select>
                  <button
                    type="button"
                    class="text-rose-400 hover:text-rose-300 font-bold px-1.5 py-0.5 rounded"
                    title="Hapus Field"
                    @click="removeCustomField(idx)"
                  >
                    ✕
                  </button>
                </div>

                <div class="flex items-center justify-between text-[10px] text-[var(--text-muted)]">
                  <input
                    v-model="f.placeholder"
                    placeholder="Contoh / Petunjuk Kasir..."
                    class="flex-1 bg-transparent border-b border-[var(--accent-border)] mr-2 text-[10px] text-[var(--text-secondary)] focus:outline-none"
                  />
                  <label class="flex items-center space-x-1 cursor-pointer">
                    <input type="checkbox" v-model="f.required" class="rounded accent-[var(--accent-primary)]" />
                    <span>Wajib Diisi</span>
                  </label>
                </div>
              </div>
            </div>
          </div>

          <div class="flex justify-end space-x-2 pt-3 border-t border-[var(--accent-border)]">
            <button type="button" class="pos-btn border border-[var(--accent-border)] text-xs px-4 py-2" @click="isModalOpen = false">Batal</button>
            <button type="submit" :disabled="isSaving" class="pos-btn bg-[var(--accent-primary)] text-white text-xs px-5 py-2 font-bold shadow-lg rounded-lg">
              <span v-if="isSaving">Menyimpan...</span>
              <span v-else>{{ isEditing ? 'Simpan Pembaruan' : 'Simpan Kategori' }}</span>
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- DIALOG NOTIFIKASI / KONFIRMASI HAPUS -->
    <DialogModal
      :is-open="dialog.isOpen"
      :type="dialog.type"
      :title="dialog.title"
      :subtitle="dialog.subtitle"
      :message="dialog.message"
      :details="dialog.details"
      @close="dialog.isOpen = false"
    />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import DialogModal from '@/Components/DialogModal.vue';

const categoriesList = ref([]);
const isLoading = ref(true);
const isSaving = ref(false);
const searchQuery = ref('');
const selectedType = ref('ALL');

const isModalOpen = ref(false);
const isEditing = ref(false);

const formData = ref({
  id: '',
  code: '',
  name: '',
  type: 'PHYSICAL',
  custom_fields_schema: [],
  is_active: 1
});

const dialog = ref({
  isOpen: false,
  type: 'SUCCESS',
  title: '',
  subtitle: '',
  message: '',
  details: null
});

const typeFilters = [
  { id: 'ALL', name: 'Semua Tipe' },
  { id: 'PHYSICAL', name: 'Fisik' },
  { id: 'DIGITAL_PPOB', name: 'Digital PPOB' },
  { id: 'FINANCIAL_SERVICE', name: 'Finansial' },
];

import { apiFetch } from '@/Services/PosClientAdapter.js';

async function fetchCategories() {
  isLoading.value = true;
  try {
    const res = await apiFetch('/api/categories');
    const json = await res.json();
    if (json.success || json.status === 'success') {
      categoriesList.value = json.data || json.categories || [];
    }
  } catch (err) {
    showDialog('ERROR', 'Gagal Memuat Kategori', 'Koneksi Error', err.message || 'Tidak dapat mengambil data kategori.');
  } finally {
    isLoading.value = false;
  }
}

onMounted(() => {
  fetchCategories();
});

const filteredCategories = computed(() => {
  return categoriesList.value.filter(c => {
    const matchType = selectedType.value === 'ALL' || c.type === selectedType.value;
    const q = searchQuery.value.toLowerCase().trim();
    const matchSearch = !q || (c.name && c.name.toLowerCase().includes(q)) || (c.code && c.code.toLowerCase().includes(q));
    return matchType && matchSearch;
  });
});

function getTypeLabel(type) {
  switch (type) {
    case 'PHYSICAL': return 'Fisik / Aksesoris';
    case 'DIGITAL_PPOB': return 'Digital PPOB';
    case 'FINANCIAL_SERVICE': return 'Layanan Finansial';
    default: return type;
  }
}

function getTypeBadgeClass(type) {
  switch (type) {
    case 'PHYSICAL': return 'bg-emerald-500/10 text-emerald-400 border-emerald-500/20';
    case 'DIGITAL_PPOB': return 'bg-blue-500/10 text-blue-400 border-blue-500/20';
    case 'FINANCIAL_SERVICE': return 'bg-amber-500/10 text-amber-400 border-amber-500/20';
    default: return 'bg-[var(--bg-tertiary)] text-[var(--text-muted)] border-[var(--accent-border)]';
  }
}

function addCustomField() {
  const nextIdx = formData.value.custom_fields_schema.length + 1;
  formData.value.custom_fields_schema.push({
    key: `field_${nextIdx}`,
    label: '',
    type: 'text',
    required: true,
    placeholder: ''
  });
}

function removeCustomField(idx) {
  formData.value.custom_fields_schema.splice(idx, 1);
}

function openAddModal() {
  isEditing.value = false;
  formData.value = {
    id: '',
    code: 'CAT-' + Math.floor(100 + Math.random() * 900),
    name: '',
    type: 'PHYSICAL',
    custom_fields_schema: [],
    is_active: 1
  };
  isModalOpen.value = true;
}

function openEditModal(cat) {
  isEditing.value = true;
  formData.value = {
    id: cat.id,
    code: cat.code,
    name: cat.name,
    type: cat.type || 'PHYSICAL',
    custom_fields_schema: Array.isArray(cat.custom_fields_schema) ? JSON.parse(JSON.stringify(cat.custom_fields_schema)) : [],
    is_active: cat.is_active ? 1 : 0
  };
  isModalOpen.value = true;
}

async function saveCategory() {
  isSaving.value = true;
  try {
    const res = await apiFetch('/api/categories', {
      method: 'POST',
      body: JSON.stringify(formData.value)
    });

    const json = await res.json();
    if (json.success || json.status === 'success') {
      isModalOpen.value = false;
      showDialog('SUCCESS', 'Berhasil Disimpan', 'Master Kategori', json.message || 'Kategori berhasil disimpan.');
      await fetchCategories();
    } else {
      showDialog('ERROR', 'Gagal Menyimpan', 'Validasi Data', json.message || 'Terjadi kendala.');
    }
  } catch (err) {
    showDialog('ERROR', 'Gagal Menghubungi Server', 'Network Error', err.message);
  } finally {
    isSaving.value = false;
  }
}

async function confirmDelete(cat) {
  if (!confirm(`Apakah Anda yakin ingin menghapus kategori "${cat.name}" (${cat.code})?`)) {
    return;
  }

  try {
    let cats = JSON.parse(localStorage.getItem('pos_sandbox_categories') || '[]');
    cats = cats.filter(c => c.id !== cat.id && c.code !== cat.code);
    localStorage.setItem('pos_sandbox_categories', JSON.stringify(cats));
    showDialog('SUCCESS', 'Kategori Dihapus', 'Master Kategori', `Kategori "${cat.name}" telah dihapus.`);
    await fetchCategories();
  } catch (err) {
    showDialog('ERROR', 'Gagal Menghapus', 'Network Error', err.message);
  }
}

function showDialog(type, title, subtitle, message, details = null) {
  dialog.value = { isOpen: true, type, title, subtitle, message, details };
}
</script>
