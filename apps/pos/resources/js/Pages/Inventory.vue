<template>
  <div class="space-y-4 md:space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[var(--accent-border)] pb-4">
      <div>
        <div class="flex items-center space-x-2">
          <span class="px-2.5 py-0.5 rounded-full bg-[var(--accent-primary)]/15 text-[var(--accent-primary)] font-mono font-bold text-[10px]">
            HYBRID MULTI-OUTLET ENGINE
          </span>
        </div>
        <h2 class="text-lg md:text-xl font-bold tracking-tight text-[var(--text-primary)] mt-1">
          Katalog Master Produk & Stok Multi-Cabang
        </h2>
      </div>
      <div class="flex flex-wrap gap-2">
        <button class="pos-btn bg-[var(--bg-tertiary)] border border-[var(--accent-border)] text-xs px-3 py-1.5 font-bold shadow rounded-xl hover:text-white" @click="fetchProductsFromDB">
          🔄 Refresh Data
        </button>
        <button class="pos-btn bg-[var(--accent-primary)] text-white text-xs px-4 py-1.5 font-bold shadow-lg rounded-xl hover:brightness-110" @click="openAddProductModal">
          + Tambah Produk Master
        </button>
      </div>
    </div>

    <!-- Summary Stats Multi-Outlet -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 md:gap-4">
      <div class="pos-card p-3.5 md:p-4 border border-[var(--accent-border)] rounded-2xl">
        <div class="text-[11px] text-[var(--text-muted)] font-medium">Total Master SKU</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-[var(--text-primary)] font-mono">{{ productsList.length }} SKU</div>
        <div class="text-[10px] text-[var(--text-secondary)] mt-0.5">Tersebar di {{ outletsList.length }} Cabang</div>
      </div>
      <div class="pos-card p-3.5 md:p-4 border border-[var(--accent-border)] rounded-2xl">
        <div class="text-[11px] text-[var(--text-muted)] font-medium">Akumulasi Total Stok Fisik</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-[var(--accent-primary)] font-mono">{{ totalGlobalPieces }} PCS</div>
        <div class="text-[10px] text-[var(--status-success)] mt-0.5 font-semibold">Total Seluruh Cabang</div>
      </div>
      <div class="pos-card p-3.5 md:p-4 border border-[var(--accent-border)] rounded-2xl">
        <div class="text-[11px] text-[var(--text-muted)] font-medium">Rata-rata Margin Retail</div>
        <div class="text-lg md:text-2xl font-bold mt-1 text-[var(--status-success)] font-mono">{{ averageMargin }}%</div>
        <div class="text-[10px] text-[var(--text-muted)] mt-0.5">Laba Kotor Bersih</div>
      </div>
    </div>

    <!-- Product Table List with Outlet View Switcher -->
    <div class="pos-card p-3.5 md:p-5 border border-[var(--accent-border)] rounded-2xl shadow-xl space-y-3.5">
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 border-b border-[var(--accent-border)]">
        <!-- Search Input -->
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Cari nama barang, SKU, barcode, atau kategori..."
          class="w-full md:w-80 bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-3 py-2 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)] font-mono"
        />

        <!-- Outlet Filter Dropdown (Hybrid Switcher) -->
        <div class="flex items-center space-x-2 self-start md:self-auto">
          <span class="text-[11px] text-[var(--text-muted)] font-semibold whitespace-nowrap">Lihat Stok Cabang:</span>
          <select
            v-model="selectedOutletFilter"
            @change="fetchProductsFromDB"
            class="bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-3 py-1.5 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)] font-medium"
          >
            <option value="ALL">🌐 Semua Cabang (Total Konsolidasi)</option>
            <option v-for="out in outletsList" :key="out.code" :value="out.code">
              🏪 {{ out.name }} ({{ out.code }})
            </option>
          </select>
        </div>
      </div>

      <div v-if="isLoading" class="py-16 text-center text-xs text-[var(--text-muted)]">
        Memuat data master produk dan posisi stok cabang...
      </div>

      <div v-else>
        <!-- MOBILE VIEW (< lg): COMPACT LUXURY PRODUCT FEED -->
        <div class="lg:hidden divide-y divide-[var(--accent-border)]/60 -mx-1">
          <div
            v-for="prod in paginatedProducts"
            :key="prod.id || prod.sku"
            class="py-3 px-2 flex items-center justify-between hover:bg-[var(--bg-tertiary)]/50 active:bg-[var(--bg-tertiary)] transition-colors cursor-pointer group"
            @click="editProduct(prod)"
          >
            <!-- Sisi Kiri: Foto / Icon + Nama & SKU -->
            <div class="flex items-center space-x-3 min-w-0 pr-2">
              <div class="w-11 h-11 rounded-xl bg-[var(--bg-tertiary)] border border-[var(--accent-border)] shrink-0 overflow-hidden flex items-center justify-center">
                <img v-if="prod.image_url" :src="prod.image_url" class="w-full h-full object-cover" />
                <span v-else class="text-base opacity-40">📱</span>
              </div>

              <div class="truncate">
                <div class="flex items-center space-x-1.5">
                  <span class="font-bold text-xs text-[var(--text-primary)] truncate">{{ prod.name }}</span>
                  <span v-if="prod.is_imei_tracked" class="px-1.5 py-0.2 rounded bg-amber-500/20 text-amber-500 font-mono font-bold text-[8px]">IMEI</span>
                </div>
                <div class="text-[10px] text-[var(--text-muted)] font-mono truncate flex items-center space-x-1 mt-0.5">
                  <span class="text-[var(--accent-primary)] font-semibold">{{ prod.sku }}</span>
                  <span>•</span>
                  <span>{{ prod.category }}</span>
                </div>
              </div>
            </div>

            <!-- Sisi Kanan: Harga & Stok Cabang -->
            <div class="text-right shrink-0 flex flex-col items-end space-y-1">
              <div class="font-mono font-black text-xs sm:text-sm text-[var(--text-primary)]">
                Rp {{ formatNumber(prod.base_price) }}
              </div>
              <div class="flex items-center space-x-1" @click.stop>
                <button
                  @click="showStockBreakdown(prod)"
                  class="px-2 py-0.5 rounded-lg bg-[var(--bg-tertiary)] text-[10px] font-mono font-bold border border-[var(--accent-border)] hover:border-[var(--accent-primary)] flex items-center space-x-1"
                  :class="(prod.stock || prod.current_outlet_stock || 0) <= 5 ? 'text-amber-500' : 'text-[var(--text-primary)]'"
                >
                  <span>{{ prod.stock || prod.current_outlet_stock || 0 }} {{ prod.unit || 'PCS' }}</span>
                  <span class="text-[8px] text-[var(--accent-primary)]">🔍</span>
                </button>
                <button
                  @click="editProduct(prod)"
                  class="px-2 py-0.5 rounded-lg bg-[var(--accent-primary)]/15 text-[var(--accent-primary)] text-[10px] font-bold border border-[var(--accent-primary)]/30"
                >
                  Edit
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- DESKTOP VIEW (lg:): COMPREHENSIVE RESPONSIVE TABLE -->
        <div class="hidden lg:block overflow-x-auto">
          <table class="w-full text-left text-xs md:text-sm min-w-[750px]">
            <thead class="border-b border-[var(--accent-border)] text-[10px] uppercase text-[var(--text-muted)] font-mono tracking-wider">
              <tr>
                <th class="pb-2.5">KODE SKU</th>
                <th class="pb-2.5">NAMA PRODUK</th>
                <th class="pb-2.5">KATEGORI</th>
                <th class="pb-2.5 text-center">STOK CABANG</th>
                <th class="pb-2.5 text-right">HARGA MODAL (HPP)</th>
                <th class="pb-2.5 text-right">HARGA JUAL KONSUMEN</th>
                <th class="pb-2.5 text-right">MARGIN</th>
                <th class="pb-2.5 text-center">STATUS</th>
                <th class="pb-2.5 text-right">AKSI</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[var(--accent-border)]/50 text-xs">
              <tr v-for="prod in paginatedProducts" :key="prod.id || prod.sku" class="hover:bg-[var(--bg-tertiary)]/50 transition-colors">
                <td class="py-3 font-mono font-bold text-[var(--accent-primary)]">{{ prod.sku }}</td>
                <td class="py-3 font-sans font-semibold text-[var(--text-primary)]">
                  {{ prod.name }}
                  <span v-if="prod.is_imei_tracked" class="ml-1 text-[9px] px-1.5 py-0.2 rounded bg-amber-500/20 text-amber-400 font-mono font-bold">IMEI</span>
                </td>
                <td class="py-3">
                  <span class="px-2 py-0.5 rounded-lg bg-[var(--bg-tertiary)] border border-[var(--accent-border)] text-[10px] font-medium text-[var(--text-secondary)]">
                    {{ prod.category }}
                  </span>
                </td>

                <!-- STOK CABANG / MULTI-OUTLET BREAKDOWN -->
                <td class="py-3 text-center">
                  <div class="flex items-center justify-center space-x-1.5">
                    <span class="font-mono font-bold text-sm" :class="(prod.stock || prod.current_outlet_stock || 0) <= 5 ? 'text-[var(--status-warning)]' : 'text-[var(--text-primary)]'">
                      {{ prod.stock || prod.current_outlet_stock || 50 }} {{ (prod.unit === 'Voucher' || prod.unit === 'Transaksi' || prod.unit === 'Token') ? 'Stok' : (prod.unit || 'PCS') }}
                    </span>
                    <button
                      @click="showStockBreakdown(prod)"
                      class="text-[10px] text-[var(--accent-primary)] hover:underline font-mono"
                      title="Lihat rincian stok di cabang lain"
                    >
                      🔍
                    </button>
                  </div>
                </td>

                <td class="py-3 text-right font-mono">Rp {{ formatNumber(prod.cost_price) }}</td>
                <td class="py-3 text-right font-mono font-bold text-[var(--text-primary)]">Rp {{ formatNumber(prod.base_price) }}</td>
                <td class="py-3 text-right font-mono font-bold text-[var(--status-success)]">
                  {{ calculateMargin(prod.base_price, prod.cost_price) }}%
                </td>
                <td class="py-3 text-center">
                  <span class="px-2 py-0.5 rounded-lg bg-[var(--status-success)]/10 text-[var(--status-success)] text-[10px] font-bold">
                    AKTIF
                  </span>
                </td>
                <td class="py-3 text-right space-x-2 whitespace-nowrap">
                  <button class="px-2.5 py-1 rounded-lg bg-[var(--bg-tertiary)] hover:bg-[var(--accent-primary)] hover:text-white text-[11px] font-bold border border-[var(--accent-border)] transition-all font-sans" @click="editProduct(prod)">
                    Edit Master
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Comprehensive Pagination Controls -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-[var(--accent-border)] text-xs">
          <div class="flex items-center space-x-3 text-[var(--text-muted)] font-mono">
            <span>Baris per halaman:</span>
            <select
              v-model="pageSize"
              class="bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg px-2 py-1 text-xs text-[var(--text-primary)] focus:outline-none"
            >
              <option :value="10">10</option>
              <option :value="20">20</option>
              <option :value="50">50</option>
              <option :value="100">100</option>
            </select>
            <span>Menampilkan {{ (currentPage - 1) * pageSize + 1 }} - {{ Math.min(currentPage * pageSize, filteredProducts.length) }} dari {{ filteredProducts.length }}</span>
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

            <!-- Page Number Indicator -->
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
    </div>

    <!-- MODAL FORM TAMBAH / EDIT PRODUK MASTER -->
    <div v-if="isModalOpen" class="fixed inset-0 bg-black/80 backdrop-blur-md flex items-center justify-center z-50 p-3 md:p-4">
      <div class="pos-card p-5 md:p-6 w-full max-w-lg border border-[var(--accent-border)] rounded-2xl shadow-2xl space-y-4 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between border-b border-[var(--accent-border)] pb-2.5">
          <div>
            <h3 class="text-base font-bold text-[var(--text-primary)]">{{ modalTitle }}</h3>
            <p class="text-[10px] text-[var(--text-muted)]">Input 1x di Master Pusat, otomatis terdistribusi ke seluruh cabang</p>
          </div>
          <button class="text-xs text-[var(--text-muted)] hover:text-white" @click="isModalOpen = false">✕</button>
        </div>

        <form @submit.prevent="saveProduct" class="space-y-3 text-xs">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Kode SKU Produk Unik</label>
              <input v-model="formData.sku" required type="text" placeholder="ACC-CASE-01" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2.5 text-xs text-[var(--text-primary)] font-mono" />
            </div>
            <div>
              <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Barcode Fisik</label>
              <input v-model="formData.barcode" type="text" placeholder="8992761..." class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2.5 text-xs text-[var(--text-primary)] font-mono" />
            </div>
          </div>

          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Nama Produk Lengkap</label>
            <input v-model="formData.name" required type="text" placeholder="Casing Silicon Case iPhone 15 Pro" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2.5 text-xs text-[var(--text-primary)]" />
          </div>

          <!-- INPUT GAMBAR PRODUK: DUKUNG UPLOAD FILE DARI KOMPUTER/HP & LINK URL -->
          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Foto / Gambar Produk</label>
            <div class="flex items-center space-x-2">
              <div class="relative w-12 h-12 rounded-xl bg-zinc-900 border border-zinc-800 shrink-0 overflow-hidden flex items-center justify-center group cursor-pointer" @click="triggerFileInput">
                <img v-if="formData.image_url" :src="formData.image_url" class="w-full h-full object-cover" />
                <div v-else class="text-center p-1">
                  <span class="text-base opacity-40">📷</span>
                </div>
                <div class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 flex items-center justify-center text-[9px] text-white font-bold transition-opacity">
                  Ubah
                </div>
              </div>

              <div class="flex-1 space-y-1">
                <div class="flex items-center space-x-1.5">
                  <input
                    ref="fileInputRef"
                    type="file"
                    accept="image/*"
                    class="hidden"
                    @change="handleFileUpload"
                  />
                  <button
                    type="button"
                    class="px-2.5 py-1.5 rounded-lg bg-zinc-800 hover:bg-zinc-700 text-white font-bold text-[11px] border border-zinc-700 flex items-center space-x-1 shrink-0"
                    :disabled="isUploadingImage"
                    @click="triggerFileInput"
                  >
                    <span>📁</span>
                    <span>{{ isUploadingImage ? 'Mengunggah...' : 'Upload File Foto' }}</span>
                  </button>
                  <input
                    v-model="formData.image_url"
                    type="url"
                    placeholder="Atau tempel Link URL gambar (HTTPS)..."
                    class="flex-1 bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-2.5 py-1.5 text-[11px] text-[var(--text-primary)] font-mono focus:outline-none focus:border-[var(--accent-primary)]"
                  />
                </div>
                <div class="text-[9px] text-zinc-500">Mendukung JPG, PNG, WEBP, GIF (Maks. 5MB) atau URL Gambar eksternal.</div>
              </div>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Kategori Produk</label>
              <select v-model="formData.category" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2.5 text-xs text-[var(--text-primary)]">
                <option v-for="cat in categoriesList" :key="cat.id" :value="cat.name">{{ cat.name }}</option>
              </select>
            </div>
            <div>
              <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Tipe Produk</label>
              <select v-model="formData.product_type" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2.5 text-xs text-[var(--text-primary)]">
                <option value="ACCESSORY">Aksesoris Fisik</option>
                <option value="GADGET_UNIT">Unit HP / Gadget (IMEI)</option>
                <option value="DIGITAL_PPOB">Digital PPOB (Pulsa/PLN)</option>
                <option value="FINANCIAL_SERVICE">Layanan Finansial (Tarik/Transfer)</option>
              </select>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
              <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Harga Modal (HPP)</label>
              <input v-model.number="formData.cost_price" required type="number" min="0" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2.5 text-xs text-[var(--text-primary)] font-mono" />
            </div>
            <div>
              <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Harga Pokok / Jual</label>
              <input v-model.number="formData.base_price" required type="number" min="0" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2.5 text-xs text-[var(--text-primary)] font-mono font-bold" />
            </div>
            <div>
              <label class="block font-semibold mb-1 text-[var(--status-success)]">Biaya Admin (Laba)</label>
              <input v-model.number="formData.admin_fee" type="number" min="0" placeholder="0" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2.5 text-xs text-[var(--status-success)] font-mono font-bold" />
            </div>
          </div>

          <div class="flex justify-end space-x-2 pt-2 border-t border-[var(--accent-border)]">
            <button type="button" class="pos-btn border border-[var(--accent-border)] text-xs px-3.5 py-1.5 rounded-xl" @click="isModalOpen = false">Batal</button>
            <button type="submit" class="pos-btn bg-[var(--accent-primary)] text-white text-xs px-5 py-1.5 font-bold shadow-lg rounded-xl">
              Simpan Master Produk
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- MODAL POPUP RINCIAN STOK LINTAS CABANG -->
    <div v-if="breakdownModal.isOpen" class="fixed inset-0 bg-black/80 backdrop-blur-md flex items-center justify-center z-50 p-4">
      <div class="pos-card p-5 w-full max-w-md border border-[var(--accent-border)] rounded-2xl shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-[var(--accent-border)] pb-2.5">
          <div>
            <h3 class="text-sm font-bold text-[var(--text-primary)]">Rincian Stok Lintas Cabang</h3>
            <p class="text-[10px] text-[var(--accent-primary)] font-mono">{{ breakdownModal.product?.name }}</p>
          </div>
          <button class="text-xs text-[var(--text-muted)] hover:text-white" @click="breakdownModal.isOpen = false">✕</button>
        </div>

        <div class="space-y-2 text-xs">
          <div v-for="(b, oCode) in breakdownModal.product?.branch_stocks" :key="oCode" class="flex justify-between items-center p-2.5 rounded-xl bg-[var(--bg-tertiary)] border border-[var(--accent-border)]">
            <div>
              <div class="font-bold text-[var(--text-primary)]">{{ b.outlet_name }}</div>
              <div class="text-[10px] font-mono text-[var(--text-muted)]">{{ oCode }}</div>
            </div>
            <div class="text-right">
              <div class="font-mono font-bold text-sm text-[var(--status-success)]">{{ b.stock }} PCS</div>
              <div class="text-[9px] text-[var(--text-muted)]">Min Alert: {{ b.min }}</div>
            </div>
          </div>
        </div>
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

const searchQuery = ref('');
const selectedOutletFilter = ref('ALL');
const isModalOpen = ref(false);
const modalTitle = ref('Tambah Produk Baru');
const productsList = ref([]);
const categoriesList = ref([]);
const outletsList = ref([]);
const isLoading = ref(true);

const currentPage = ref(1);
const pageSize = ref(12);

const breakdownModal = ref({
  isOpen: false,
  product: null
});

const dialog = ref({
  isOpen: false, type: 'SUCCESS', title: '', subtitle: '', message: ''
});

const fileInputRef = ref(null);
const isUploadingImage = ref(false);

function triggerFileInput() {
  if (fileInputRef.value) fileInputRef.value.click();
}

async function handleFileUpload(e) {
  const file = e.target.files?.[0];
  if (!file) return;
  if (file.size > 5 * 1024 * 1024) {
    dialog.value = { isOpen: true, type: 'ERROR', title: 'Ukuran File Terlalu Besar', subtitle: 'Batas 5MB', message: 'Ukuran foto maksimal 5MB.' };
    return;
  }
  isUploadingImage.value = true;
  const form = new FormData();
  form.append('image', file);
  try {
    const res = await apiFetch('/api/inventory/upload-image', { method: 'POST', body: form });
    const json = await res.json();
    if (json.success) { formData.value.image_url = json.image_url; }
    else { dialog.value = { isOpen: true, type: 'ERROR', title: 'Gagal Upload', subtitle: 'Upload Error', message: json.message }; }
  } catch (err) {
    dialog.value = { isOpen: true, type: 'ERROR', title: 'Koneksi Error', subtitle: 'Upload Failed', message: 'Gagal upload foto produk.' };
  } finally { isUploadingImage.value = false; }
}

const formData = ref({
  id: '', sku: '', barcode: '', image_url: '', name: '', brand: 'Universal',
  category: 'Aksesoris & TWS', product_type: 'ACCESSORY', cost_price: 0,
  base_price: 0, admin_fee: 0, is_imei_tracked: false, unit: 'PCS'
});

async function fetchProductsFromDB() {
  isLoading.value = true;
  try {
    const res = await apiFetch(`/api/inventory/products?outlet=${selectedOutletFilter.value}`);
    const json = await res.json();
    if (json.success || json.status === 'success') {
      productsList.value = json.data || json.products || [];
      categoriesList.value = json.categories || JSON.parse(localStorage.getItem('pos_sandbox_categories') || '[]');
      outletsList.value = json.outlets || JSON.parse(localStorage.getItem('pos_sandbox_outlets') || '[]');
    }
  } catch (e) { console.error('Error fetching inventory:', e); } finally { isLoading.value = false; }
}

onMounted(() => { fetchProductsFromDB(); });

const totalGlobalPieces = computed(() => productsList.value.reduce((sum, p) => sum + (p.total_global_stock || p.stock || 0), 0));
const averageMargin = computed(() => {
  if (!productsList.value.length) return 0;
  let totalPct = 0, count = 0;
  for (const p of productsList.value) {
    const price = p.base_price || p.selling_price || 0;
    const cost = p.cost_price || p.cost || 0;
    if (price > 0) { totalPct += ((price - cost) / price) * 100; count++; }
  }
  return count > 0 ? (totalPct / count).toFixed(1) : 0;
});

const filteredProducts = computed(() => {
  let list = productsList.value;
  if (searchQuery.value) {
    const q = searchQuery.value.toLowerCase().trim();
    list = list.filter(p => (p.name && p.name.toLowerCase().includes(q)) || (p.sku && p.sku.toLowerCase().includes(q)) || (p.barcode && p.barcode.toLowerCase().includes(q)) || (p.category && p.category.toLowerCase().includes(q)));
  }
  return list;
});

const totalPages = computed(() => Math.ceil(filteredProducts.value.length / pageSize.value) || 1);
const paginatedProducts = computed(() => filteredProducts.value.slice((currentPage.value - 1) * pageSize.value, currentPage.value * pageSize.value));
const calculateMargin = (sell, cost) => (!sell || sell <= 0) ? '0.0' : (((sell - cost) / sell) * 100).toFixed(1);
const formatNumber = (val) => new Intl.NumberFormat('id-ID').format(val || 0);

function showStockBreakdown(product) { breakdownModal.value = { isOpen: true, product }; }

function openAddProductModal() {
  modalTitle.value = 'Tambah Produk Master Baru';
  formData.value = {
    id: '',
    sku: 'SKU-ACC-' + Math.floor(100 + Math.random() * 900),
    barcode: '899' + Math.floor(1000000 + Math.random() * 9000000),
    image_url: '',
    name: '',
    brand: 'Universal',
    category: categoriesList.value[0]?.name || 'Pulsa & Paket Data',
    product_type: 'DIGITAL_PPOB',
    cost_price: 25000,
    base_price: 45000,
    admin_fee: 0,
    is_imei_tracked: false,
    unit: 'PCS'
  };
  isModalOpen.value = true;
}

function editProduct(prod) {
  modalTitle.value = 'Edit Produk Master: ' + prod.sku;
  
  // Cari kategori yang cocok di categoriesList
  let matchedCat = categoriesList.value.find(c => 
    c.id === prod.category_id || 
    c.name === prod.category || 
    c.name === prod.category_name ||
    (prod.category && c.name.toLowerCase().includes(prod.category.toLowerCase())) ||
    (prod.category && prod.category.toLowerCase().includes(c.code.toLowerCase()))
  );
  
  const catName = matchedCat ? matchedCat.name : (categoriesList.value[0]?.name || 'Pulsa & Paket Data All Operator');
  let prodType = prod.product_type || (matchedCat ? matchedCat.type : 'DIGITAL_PPOB');
  if (!prodType) {
    if (catName.includes('Pulsa') || catName.includes('Token') || catName.includes('E-Money')) prodType = 'DIGITAL_PPOB';
    else if (catName.includes('Smartphone') || catName.includes('Gadget')) prodType = 'GADGET_UNIT';
    else if (catName.includes('Jasa') || catName.includes('Servis') || catName.includes('Transfer') || catName.includes('Tarik')) prodType = 'FINANCIAL_SERVICE';
    else prodType = 'ACCESSORY';
  }

  formData.value = {
    ...prod,
    id: prod.id,
    sku: prod.sku,
    name: prod.name,
    category: catName,
    product_type: prodType,
    cost_price: prod.cost_price !== undefined ? prod.cost_price : (prod.cost || 0),
    base_price: prod.base_price !== undefined ? prod.base_price : (prod.selling_price || prod.price || 0),
    admin_fee: prod.admin_fee || 0,
    image_url: prod.image || prod.image_url || '',
    brand: prod.brand || 'Universal'
  };
  isModalOpen.value = true;
}

async function saveProduct() {
  try {
    const res = await apiFetch('/api/inventory/products', {
      method: 'POST',
      body: JSON.stringify(formData.value)
    });
    const json = await res.json();
    if (json.success || json.status === 'success') {
      isModalOpen.value = false;
      await fetchProductsFromDB();
      dialog.value = { isOpen: true, type: 'SUCCESS', title: 'Master Produk Disimpan!', subtitle: 'Hybrid Multi-Outlet Engine', message: json.message || 'Perubahan katalog berhasil disimpan di database lokal.' };
    } else {
      dialog.value = { isOpen: true, type: 'ERROR', title: 'Gagal Menyimpan Produk', subtitle: 'Database Error', message: json.message || 'Terjadi kesalahan saat menyimpan master produk.' };
    }
  } catch (e) {
    dialog.value = { isOpen: true, type: 'ERROR', title: 'Koneksi Terputus', subtitle: 'Gateway Error', message: 'Gagal menyimpan perubahan katalog.' };
  }
}
</script>
