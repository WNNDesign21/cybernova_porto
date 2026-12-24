<template>
  <div v-if="isOpen" class="fixed inset-0 bg-black/85 backdrop-blur-md flex items-center justify-center z-50 p-4">
    <div class="pos-card p-5 md:p-6 w-full max-w-lg border border-[var(--accent-border)] rounded-2xl shadow-2xl space-y-4">
      <div class="flex items-center justify-between border-b border-[var(--accent-border)] pb-3">
        <div>
          <h3 class="text-base font-bold text-[var(--text-primary)]">Pembayaran Transaksi Kasir</h3>
          <p class="text-[10px] text-[var(--accent-primary)] font-mono">Dukungan Split Payment & Multi-Metode</p>
        </div>
        <button class="text-xs text-[var(--text-muted)] hover:text-white" @click="$emit('close')">✕</button>
      </div>

      <!-- Ringkasan Tagihan -->
      <div class="p-3.5 bg-[var(--bg-tertiary)] rounded-xl border border-[var(--accent-border)] flex justify-between items-center">
        <div>
          <div class="text-[10px] text-[var(--text-muted)] uppercase tracking-wider">Total Tagihan Bersih</div>
          <div class="text-xl md:text-2xl font-black font-mono text-[var(--text-primary)] mt-0.5">
            Rp {{ formatNumber(grandTotal) }}
          </div>
        </div>
        <div class="text-right text-[10px] text-[var(--status-success)] font-mono font-bold">
          <div>Item: {{ totalQty }} Pcs</div>
          <div>Biaya Admin: Rp {{ formatNumber(totalAdminFee) }}</div>
        </div>
      </div>

      <!-- Mode Pembayaran: Single vs Split Payment -->
      <div class="flex space-x-1.5 p-1 bg-[var(--bg-primary)] rounded-xl border border-[var(--accent-border)]">
        <button
          class="flex-1 py-1.5 rounded-lg text-xs font-bold transition-all"
          :class="!isSplitPayment ? 'bg-[var(--accent-primary)] text-white shadow' : 'text-[var(--text-secondary)] hover:text-white'"
          @click="isSplitPayment = false"
        >
          Metode Tunggal
        </button>
        <button
          class="flex-1 py-1.5 rounded-lg text-xs font-bold transition-all"
          :class="isSplitPayment ? 'bg-[var(--accent-primary)] text-white shadow' : 'text-[var(--text-secondary)] hover:text-white'"
          @click="isSplitPayment = true"
        >
          ⚡ Split Payment (Campuran)
        </button>
      </div>

      <!-- Form Metode Tunggal -->
      <div v-if="!isSplitPayment" class="space-y-3 text-xs">
        <div class="grid grid-cols-3 gap-2">
          <button
            v-for="m in paymentMethods"
            :key="m.id"
            type="button"
            class="p-2.5 rounded-xl border text-center transition-all font-bold"
            :class="primaryMethod === m.id ? 'bg-[var(--accent-primary)] text-white border-[var(--accent-primary)] shadow' : 'bg-[var(--bg-tertiary)] border-[var(--accent-border)] text-[var(--text-secondary)] hover:text-white'"
            @click="primaryMethod = m.id"
          >
            <div>{{ m.icon }}</div>
            <div class="mt-1 text-[11px]">{{ m.name }}</div>
          </button>
        </div>

        <div>
          <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Nominal Uang Diterima (Rp):</label>
          <input
            v-model.number="cashPaid"
            type="number"
            min="0"
            class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2.5 text-base font-bold font-mono text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)]"
          />
          <div class="flex flex-wrap gap-1.5 mt-2">
            <button
              v-for="nom in quickNominals"
              :key="nom"
              type="button"
              class="px-2.5 py-1 rounded-lg bg-[var(--bg-tertiary)] border border-[var(--accent-border)] text-[10px] font-mono hover:border-[var(--accent-primary)]"
              @click="cashPaid = nom"
            >
              {{ formatNumber(nom) }}
            </button>
            <button
              type="button"
              class="px-2.5 py-1 rounded-lg bg-[var(--status-success)]/15 text-[var(--status-success)] border border-[var(--status-success)]/30 text-[10px] font-mono font-bold"
              @click="cashPaid = grandTotal"
            >
              Uang Pas
            </button>
          </div>
        </div>
      </div>

      <!-- Form Split Payment -->
      <div v-else class="space-y-2.5 text-xs">
        <div class="grid grid-cols-2 gap-2">
          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Tunai / Cash (Rp):</label>
            <input v-model.number="splitCash" type="number" min="0" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2 font-mono font-bold text-[var(--text-primary)]" />
          </div>
          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Transfer / QRIS (Rp):</label>
            <input v-model.number="splitNonCash" type="number" min="0" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2 font-mono font-bold text-[var(--text-primary)]" />
          </div>
        </div>
        <div class="p-2 rounded-xl bg-[var(--bg-primary)] border border-[var(--accent-border)] flex justify-between text-[11px] font-mono">
          <span>Total Dibayar: Rp {{ formatNumber(totalSplitPaid) }}</span>
          <span :class="splitRemaining > 0 ? 'text-[var(--status-danger)]' : 'text-[var(--status-success)] font-bold'">
            {{ splitRemaining > 0 ? 'Kurang: Rp ' + formatNumber(splitRemaining) : 'Lunas' }}
          </span>
        </div>
      </div>

      <!-- Kembalian Display -->
      <div class="p-3 rounded-xl bg-[var(--bg-primary)] border border-[var(--accent-border)] flex justify-between items-center font-mono">
        <span class="text-xs text-[var(--text-muted)]">Uang Kembalian:</span>
        <span class="text-base font-extrabold" :class="changeAmount < 0 ? 'text-[var(--status-danger)]' : 'text-[var(--status-success)]'">
          Rp {{ formatNumber(Math.max(0, changeAmount)) }}
        </span>
      </div>

      <!-- Action Buttons -->
      <div class="flex justify-end space-x-2 pt-2 border-t border-[var(--accent-border)]">
        <button type="button" class="pos-btn border border-[var(--accent-border)] text-xs px-4 py-2 rounded-xl" @click="$emit('close')">
          Batal
        </button>
        <button
          type="button"
          :disabled="isProcessing || !canProceed"
          class="pos-btn bg-[var(--status-success)] text-white text-xs px-6 py-2 font-bold shadow-lg rounded-xl flex items-center space-x-1.5 disabled:opacity-50"
          @click="submitPayment"
        >
          <span v-if="isProcessing">Memproses Transaksi...</span>
          <span v-else>Konfirmasi & Cetak Struk (Enter)</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';

const props = defineProps({
  isOpen: Boolean,
  grandTotal: Number,
  totalQty: Number,
  totalAdminFee: Number,
  isProcessing: Boolean
});

const emit = defineEmits(['close', 'confirm']);

const isSplitPayment = ref(false);
const primaryMethod = ref('CASH');
const cashPaid = ref(0);
const splitCash = ref(0);
const splitNonCash = ref(0);

const paymentMethods = [
  { id: 'CASH', name: 'Tunai Kas', icon: '💵' },
  { id: 'QRIS', name: 'QRIS Dinamis', icon: '📱' },
  { id: 'TRANSFER', name: 'Transfer Bank', icon: '🏦' },
];

const quickNominals = [20000, 50000, 100000, 200000, 500000];

watch(() => props.isOpen, (newVal) => {
  if (newVal) {
    cashPaid.value = props.grandTotal;
    splitCash.value = props.grandTotal;
    splitNonCash.value = 0;
    isSplitPayment.value = false;
  }
});

const totalSplitPaid = computed(() => (splitCash.value || 0) + (splitNonCash.value || 0));
const splitRemaining = computed(() => props.grandTotal - totalSplitPaid.value);
const changeAmount = computed(() => {
  if (isSplitPayment.value) return totalSplitPaid.value - props.grandTotal;
  return (cashPaid.value || 0) - props.grandTotal;
});

const canProceed = computed(() => {
  if (isSplitPayment.value) return totalSplitPaid.value >= props.grandTotal;
  return (cashPaid.value || 0) >= props.grandTotal;
});

const formatNumber = (n) => new Intl.NumberFormat('id-ID').format(n || 0);

function submitPayment() {
  if (!canProceed.value) return;

  emit('confirm', {
    payment_method: isSplitPayment.value ? 'SPLIT_PAYMENT' : primaryMethod.value,
    total_paid: isSplitPayment.value ? totalSplitPaid.value : cashPaid.value,
    split_details: isSplitPayment.value ? { cash: splitCash.value, non_cash: splitNonCash.value } : null,
    change_due: Math.max(0, changeAmount.value)
  });
}
</script>
