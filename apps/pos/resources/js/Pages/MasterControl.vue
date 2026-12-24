<template>
  <div class="space-y-4 md:space-y-6 max-w-5xl mx-auto">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <h2 class="text-lg md:text-xl font-bold tracking-tight">Master Control: Konfigurasi Sistem POS</h2>
      </div>
      <button
        :disabled="isSaving || isLoading"
        class="pos-btn bg-[var(--accent-primary)] text-white text-xs px-4 py-2 font-bold shadow-lg rounded-lg self-start sm:self-auto flex items-center space-x-1.5"
        @click="saveSettingsToDB"
      >
        <span v-if="isSaving">Menyimpan ke MySQL...</span>
        <span v-else>💾 Simpan Pengaturan Sistem</span>
      </button>
    </div>

    <div v-if="isLoading" class="py-16 text-center text-xs text-[var(--text-muted)]">
      Memuat konfigurasi sistem terkini dari database pos_enterprise...
    </div>

    <!-- UI Settings Tabs / Accordion Cards -->
    <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6">
      
      <!-- KARTU 1: PENGATURAN STRUK & PRINTER THERMAL -->
      <div class="pos-card p-4 md:p-5 border border-[var(--accent-border)] rounded-2xl shadow-lg space-y-4">
        <div class="flex items-center space-x-2.5 border-b border-[var(--accent-border)] pb-3">
          <span class="text-lg">🖨️</span>
          <div>
            <h3 class="text-sm font-bold text-[var(--text-primary)]">Format & Tata Letak Struk Kasir</h3>
            <p class="text-[10px] text-[var(--text-muted)]">Pengaturan kertas dan teks struk thermal belanja</p>
          </div>
        </div>

        <div class="space-y-3 text-xs">
          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Lebar Kertas Thermal</label>
            <select v-model="settings.thermal_width" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-xs text-[var(--text-primary)]">
              <option value="58mm">58 mm (Printer Kasir Portable / Mini)</option>
              <option value="80mm">80 mm (Printer Kasir Standard Toko)</option>
              <option value="A4">A4 (Kertas Faktur / Invoice Standar)</option>
            </select>
          </div>

          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Header Teks Struk (Bagian Atas)</label>
            <input v-model="settings.receipt_header" type="text" placeholder="Contoh: ENTERPRISE COFFEE & BAKERY" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-xs text-[var(--text-primary)]" />
          </div>

          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Footer / Catatan Struk (Bagian Bawah)</label>
            <input v-model="settings.receipt_footer" type="text" placeholder="Contoh: Terima Kasih Atas Kunjungan Anda!" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-xs text-[var(--text-primary)]" />
          </div>

          <div class="pt-2 space-y-2 border-t border-[var(--accent-border)]">
            <label class="flex items-center space-x-2 cursor-pointer">
              <input v-model="settings.show_qr_invoice" type="checkbox" class="rounded accent-[var(--accent-primary)] w-4 h-4 cursor-pointer" />
              <span class="text-[11px] font-medium text-[var(--text-secondary)]">Cetak QR Code Invoice di Bawah Struk</span>
            </label>

            <label class="flex items-center space-x-2 cursor-pointer">
              <input v-model="settings.show_cashier_name" type="checkbox" class="rounded accent-[var(--accent-primary)] w-4 h-4 cursor-pointer" />
              <span class="text-[11px] font-medium text-[var(--text-secondary)]">Tampilkan Nama Kasir yang Bertugas</span>
            </label>
          </div>
        </div>
      </div>

      <!-- KARTU 2: ATURAN OPERASIONAL & PAJAK (ABAC POLICY) -->
      <div class="pos-card p-4 md:p-5 border border-[var(--accent-border)] rounded-2xl shadow-lg space-y-4">
        <div class="flex items-center space-x-2.5 border-b border-[var(--accent-border)] pb-3">
          <span class="text-lg">⚖️</span>
          <div>
            <h3 class="text-sm font-bold text-[var(--text-primary)]">Kebijakan Finansial & Kasir</h3>
            <p class="text-[10px] text-[var(--text-muted)]">Aturan pajak PPN, diskon, dan toleransi stok</p>
          </div>
        </div>

        <div class="space-y-3 text-xs">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Tarif PPN (%)</label>
              <input v-model.number="settings.tax_rate" type="number" min="0" max="100" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-xs text-[var(--text-primary)] font-mono font-bold" />
            </div>

            <div>
              <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Maks. Diskon Kasir (%)</label>
              <input v-model.number="settings.max_discount" type="number" min="0" max="100" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-xs text-[var(--text-primary)] font-mono font-bold" />
            </div>
          </div>

          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Maksimal Durasi Offline Sync (Jam)</label>
            <select v-model="settings.offline_sync_hours" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-xs text-[var(--text-primary)]">
              <option value="12">12 Jam (Jaringan Standar)</option>
              <option value="24">24 Jam (Rekomendasi Operasional)</option>
              <option value="48">48 Jam (Kondisi Jaringan Minim)</option>
            </select>
          </div>

          <div class="pt-2 space-y-2 border-t border-[var(--accent-border)]">
            <label class="flex items-center space-x-2 cursor-pointer">
              <input v-model="settings.strict_stock" type="checkbox" class="rounded accent-[var(--accent-primary)] w-4 h-4 cursor-pointer" />
              <span class="text-[11px] font-medium text-[var(--text-secondary)]">Kunci Ketat Stok (Cegah Transaksi jika Stok 0)</span>
            </label>

            <label class="flex items-center space-x-2 cursor-pointer">
              <input v-model="settings.auto_journal" type="checkbox" class="rounded accent-[var(--accent-primary)] w-4 h-4 cursor-pointer" />
              <span class="text-[11px] font-medium text-[var(--text-secondary)]">Otomasi Entri Jurnal Akuntansi Double-Entry</span>
            </label>
          </div>
        </div>
      </div>

      <!-- KARTU 3: PREVIEW STRUK INTERAKTIF -->
      <div class="md:col-span-2 pos-card p-4 md:p-5 border border-[var(--accent-border)] rounded-2xl shadow-lg space-y-3">
        <div class="flex items-center justify-between border-b border-[var(--accent-border)] pb-2.5">
          <h3 class="text-sm font-bold text-[var(--text-primary)]">Live Preview Struk Thermal</h3>
          <span class="text-[10px] font-mono text-[var(--accent-primary)]">Format Terpilih: {{ settings.thermal_width }}</span>
        </div>

        <div class="bg-[var(--bg-tertiary)] p-4 rounded-xl border border-[var(--accent-border)] flex justify-center">
          <div class="bg-[var(--bg-secondary)] border border-dashed border-[var(--accent-border)] p-4 rounded-lg font-mono text-[11px] space-y-2 text-center w-72 shadow">
            <div class="font-bold text-xs uppercase">{{ settings.receipt_header }}</div>
            <div class="text-[10px] text-[var(--text-muted)]">Outlet Utama Jakarta (HQ Pusat)</div>
            <div class="text-[10px] text-[var(--text-muted)]" v-if="settings.show_cashier_name">Kasir: Siti Rahmawati</div>
            <div class="border-b border-dashed border-[var(--accent-border)] my-2"></div>
            <div class="flex justify-between text-left">
              <span>1x Kopi Susu Aren</span>
              <span>18.000</span>
            </div>
            <div class="flex justify-between text-left">
              <span>1x Almond Croissant</span>
              <span>27.000</span>
            </div>
            <div class="border-b border-dashed border-[var(--accent-border)] my-2"></div>
            <div class="flex justify-between font-bold">
              <span>PPN ({{ settings.tax_rate }}%):</span>
              <span>4.950</span>
            </div>
            <div class="flex justify-between font-bold text-xs">
              <span>TOTAL TAGIHAN:</span>
              <span>49.950</span>
            </div>
            <div v-if="settings.show_qr_invoice" class="pt-2 flex flex-col items-center">
              <div class="w-14 h-14 bg-white rounded flex items-center justify-center text-black font-bold text-[8px]">QR CODE</div>
              <span class="text-[9px] text-[var(--text-muted)] mt-1">Scan untuk Nota Digital</span>
            </div>
            <div class="text-[10px] text-[var(--text-muted)] pt-2 border-t border-dashed border-[var(--accent-border)]">
              {{ settings.receipt_footer }}
            </div>
          </div>
        </div>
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
import { ref, onMounted } from 'vue';
import DialogModal from '@/Components/DialogModal.vue';

const isLoading = ref(true);
const isSaving = ref(false);

const dialog = ref({
  isOpen: false,
  type: 'SUCCESS',
  title: '',
  subtitle: '',
  message: ''
});

// UI Form Model Pengaturan
const settings = ref({
  thermal_width: '58mm',
  receipt_header: 'ENTERPRISE COFFEE & BAKERY',
  receipt_footer: 'Barang yang sudah dibeli tidak dapat ditukar. Terima kasih!',
  show_qr_invoice: true,
  show_cashier_name: true,
  tax_rate: 11.0,
  max_discount: 15.0,
  offline_sync_hours: '24',
  strict_stock: true,
  auto_journal: true
});

import { apiFetch } from '@/Services/PosClientAdapter.js';

async function loadSettingsFromDB() {
  isLoading.value = true;
  try {
    const res = await apiFetch('/api/master-control/settings');
    const json = await res.json();
    if (json.success || json.status === 'success') {
      settings.value = { ...settings.value, ...json.data };
    }
  } catch (err) {
    console.error('Error loading settings:', err);
  } finally {
    isLoading.value = false;
  }
}

onMounted(() => {
  loadSettingsFromDB();
});

async function saveSettingsToDB() {
  isSaving.value = true;
  try {
    const res = await apiFetch('/api/master-control/settings', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(settings.value)
    });

    const json = await res.json();

    if (json.success || json.status === 'success') {
      dialog.value = {
        isOpen: true,
        type: 'SUCCESS',
        title: 'Pengaturan Berhasil Disimpan!',
        subtitle: 'Tersimpan Permanen di Local Storage & MySQL Gateway',
        message: 'Seluruh preferensi printer thermal, persentase pajak PPN, dan aturan operasional kasir telah berhasil disimpan dan langsung aktif.'
      };
    } else {
      dialog.value = {
        isOpen: true,
        type: 'ERROR',
        title: 'Gagal Menyimpan Pengaturan',
        subtitle: 'Database Error',
        message: json.message || 'Terjadi kesalahan saat menyimpan ke database.'
      };
    }
  } catch (e) {
    dialog.value = {
      isOpen: true,
      type: 'ERROR',
      title: 'Koneksi Terputus',
      subtitle: 'Gateway Error',
      message: 'Tidak dapat terhubung ke server backend.'
    };
  } finally {
    isSaving.value = false;
  }
}
</script>
