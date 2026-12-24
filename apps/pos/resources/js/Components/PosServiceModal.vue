<template>
  <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm select-none animate-fadeIn">
    <div class="w-full max-w-lg pos-card p-5 space-y-4 shadow-2xl border border-[var(--accent-border)] rounded-2xl">
      <div class="flex items-center justify-between border-b border-[var(--accent-border)] pb-3">
        <div class="flex items-center space-x-2.5">
          <div class="w-8 h-8 rounded-xl bg-cyan-500/15 text-cyan-400 flex items-center justify-center text-sm font-bold">🔧</div>
          <div>
            <h3 class="text-sm font-bold text-[var(--text-primary)]">Penerimaan Servis HP & SPK</h3>
            <p class="text-[10px] text-[var(--text-muted)]">Input kendala unit dan estimasi biaya servis</p>
          </div>
        </div>
        <button class="text-xs text-[var(--text-muted)] hover:text-white" @click="$emit('close')">✕</button>
      </div>

      <form @submit.prevent="handleSubmit" class="space-y-3 text-xs">
        <div class="grid grid-cols-2 gap-2.5">
          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Nama Pelanggan *</label>
            <input v-model="form.customer_name" required type="text" placeholder="Bpk. Rian" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-3 py-2 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)]" />
          </div>
          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">No. WhatsApp / HP *</label>
            <input v-model="form.customer_phone" required type="tel" placeholder="08xxxxxxxxxx" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-3 py-2 text-xs font-mono text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)]" />
          </div>
        </div>

        <div class="grid grid-cols-2 gap-2.5">
          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Tipe / Merk Unit HP *</label>
            <input v-model="form.device_model" required type="text" placeholder="iPhone 13 / Samsung A54" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-3 py-2 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)]" />
          </div>
          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Nomor IMEI / Serial (Opsional)</label>
            <input v-model="form.imei" type="text" placeholder="15 Digit IMEI" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-3 py-2 text-xs font-mono text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)]" />
          </div>
        </div>

        <div>
          <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Keluhan / Kerusakan *</label>
          <textarea v-model="form.problem_description" required rows="2" placeholder="Ganti LCD pecah, touch screen ghosting..." class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-3 py-2 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)]"></textarea>
        </div>

        <div class="grid grid-cols-2 gap-2.5">
          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Estimasi Biaya Jasa + Part (Rp) *</label>
            <input v-model.number="form.estimated_cost" required type="number" min="0" placeholder="250000" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-3 py-2 text-xs font-mono font-bold text-[var(--accent-primary)] focus:outline-none focus:border-[var(--accent-primary)]" />
          </div>
          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Uang Muka / DP (Rp)</label>
            <input v-model.number="form.down_payment" type="number" min="0" placeholder="0" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-3 py-2 text-xs font-mono font-bold text-[var(--status-success)] focus:outline-none focus:border-[var(--accent-primary)]" />
          </div>
        </div>

        <div class="flex justify-end space-x-2 pt-3 border-t border-[var(--accent-border)]">
          <button type="button" class="pos-btn border border-[var(--accent-border)] text-xs px-4 py-2 rounded-xl" @click="$emit('close')">Batal</button>
          <button type="submit" class="pos-btn bg-[var(--accent-primary)] text-white text-xs px-5 py-2 font-bold shadow-lg rounded-xl">
            + Tambahkan ke Struk Transaksi
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';

defineProps({
  isOpen: Boolean
});

const emit = defineEmits(['close', 'submit']);

const form = ref({
  customer_name: '',
  customer_phone: '',
  device_model: '',
  imei: '',
  problem_description: '',
  estimated_cost: 0,
  down_payment: 0
});

function handleSubmit() {
  emit('submit', {
    ...form.value,
    service_id: 'SRV-' + Date.now().toString(36).toUpperCase()
  });
  form.value = {
    customer_name: '',
    customer_phone: '',
    device_model: '',
    imei: '',
    problem_description: '',
    estimated_cost: 0,
    down_payment: 0
  };
}
</script>
