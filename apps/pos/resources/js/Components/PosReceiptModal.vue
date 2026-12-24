<template>
  <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-md select-none animate-fadeIn">
    <div class="w-full max-w-sm bg-[#0e0e12] border border-zinc-800 p-5 space-y-4 shadow-2xl rounded-2xl flex flex-col justify-between">
      <div class="flex items-center justify-between border-b border-zinc-800 pb-2.5">
        <div>
          <h3 class="text-sm font-bold text-white">Pratinjau Struk Thermal</h3>
          <p class="text-[10px] text-emerald-400 font-mono">Format 58mm / 80mm POS</p>
        </div>
        <button class="text-xs text-zinc-400 hover:text-white" @click="$emit('close')">✕</button>
      </div>

      <!-- Kertas Struk Thermal Preview -->
      <div class="bg-white text-black p-4 rounded-xl font-mono text-[11px] space-y-2 shadow-inner border border-zinc-300 max-h-96 overflow-y-auto">
        <div class="text-center space-y-0.5 border-b border-dashed border-zinc-400 pb-2">
          <div class="font-black text-xs uppercase tracking-wider">POS AGEN & KONTER</div>
          <div class="text-[9px] text-zinc-600">{{ receiptData?.outlet || 'Cabang Utama' }}</div>
          <div class="text-[8px] text-zinc-500">Nota: {{ receiptData?.invoice_number || 'INV-2026-POS' }}</div>
          <div class="text-[8px] text-zinc-500">Kasir: {{ receiptData?.cashier || 'Kasir' }} | {{ currentDateFormatted() }}</div>
          <div v-if="receiptData?.customer_name" class="text-[8px] text-zinc-600 font-bold">
            Plg: {{ receiptData.customer_name }} ({{ maskSensitive(receiptData.customer_phone) }})
          </div>
        </div>

        <div class="space-y-1.5 py-1 border-b border-dashed border-zinc-400 text-[10px]">
          <div v-for="(it, i) in receiptData?.items || []" :key="i" class="flex flex-col space-y-0.5">
            <div class="flex justify-between font-bold">
              <div>{{ it.name }} (x{{ it.qty }})</div>
              <div>Rp {{ formatCurrency(it.line_total) }}</div>
            </div>
            
            <!-- DYNAMIC METADATA LOOP: CETAK SELURUH FIELD DARI SCHEMA APAPUN -->
            <template v-if="it.custom_data && Object.keys(it.custom_data).length > 0">
              <div v-for="(val, key) in it.custom_data" :key="key" class="text-[8px] text-zinc-600 flex justify-between pl-1">
                <span class="capitalize">{{ formatFieldLabel(key) }}:</span>
                <span class="font-bold">{{ isSensitiveKey(key) ? maskSensitive(val) : val }}</span>
              </div>
            </template>
          </div>
        </div>

        <div class="space-y-0.5 text-[10px] pt-1">
          <div class="flex justify-between"><span>Pokok Transaksi:</span><span>Rp {{ formatCurrency(receiptData?.subtotal || 0) }}</span></div>
          <div v-if="receiptData?.total_admin > 0" class="flex justify-between font-bold text-zinc-800">
            <span>Biaya Admin (Laba):</span><span>+Rp {{ formatCurrency(receiptData?.total_admin || 0) }}</span>
          </div>
          <div class="flex justify-between font-black text-xs pt-1 border-t border-dashed border-zinc-400">
            <span>TOTAL:</span><span>Rp {{ formatCurrency(receiptData?.grand_total || 0) }}</span>
          </div>
          <div class="flex justify-between text-zinc-600">
            <span>Metode Bayar:</span><span class="font-bold">{{ receiptData?.payment_method || 'CASH' }}</span>
          </div>
          <div class="flex justify-between text-zinc-600"><span>Dibayar:</span><span>Rp {{ formatCurrency(receiptData?.total_paid || 0) }}</span></div>
          <div class="flex justify-between text-zinc-600"><span>Kembalian:</span><span>Rp {{ formatCurrency(receiptData?.change_due || 0) }}</span></div>
        </div>

        <div class="text-center text-[8px] text-zinc-500 pt-2 border-t border-dashed border-zinc-400">
          Terima kasih atas kunjungan Anda.<br/>Layanan Konter Cepat, Resmi & Terpercaya.
        </div>
      </div>

      <div class="flex space-x-2 pt-2 border-t border-zinc-800">
        <button class="flex-1 bg-zinc-900 hover:bg-zinc-800 text-zinc-300 text-xs py-2.5 rounded-xl border border-zinc-800" @click="$emit('close')">
          Tutup
        </button>
        <button class="flex-1 bg-emerald-400 hover:bg-emerald-300 text-zinc-950 text-xs py-2.5 font-bold shadow-md rounded-xl flex items-center justify-center space-x-1" @click="handlePrint">
          <span>🖨️ Cetak Struk</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  isOpen: Boolean,
  receiptData: Object
});

const emit = defineEmits(['close', 'printed']);

const formatCurrency = (n) => new Intl.NumberFormat('id-ID').format(n || 0);

function currentDateFormatted() {
  const d = new Date();
  return d.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: '2-digit', hour: '2-digit', minute: '2-digit' });
}

// Masking data sensitif: 4 digit awal, tengah xxxxx, 2 digit akhir (Contoh: 0812xxxxx89)
function maskSensitive(val) {
  if (!val || val === '-') return '-';
  const str = String(val).trim();
  if (str.length <= 6) return str;
  return `${str.slice(0, 4)}xxxxx${str.slice(-2)}`;
}

function isSensitiveKey(key) {
  const k = String(key).toLowerCase();
  return k.includes('phone') || k.includes('hp') || k.includes('destination') || k.includes('rek') || k.includes('imei') || k.includes('password');
}

function formatFieldLabel(key) {
  const map = {
    customer_phone: 'No. HP', customer_name: 'Nama', bank_name: 'Bank', destination: 'No. Tujuan / Rek',
    imei: 'IMEI', device_model: 'Tipe HP', problem_description: 'Keluhan', estimated_cost: 'Est. Biaya', down_payment: 'DP'
  };
  return map[key] || key.replace(/_/g, ' ');
}

function handlePrint() {
  window.print();
  emit('printed');
}
</script>
