<template>
  <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm select-none animate-fadeIn">
    <!-- MODAL CENTER POPUP PROPORISIONAL -->
    <div class="w-full max-w-md bg-[#0e0e12] border border-zinc-800 shadow-2xl rounded-2xl p-5 flex flex-col justify-between space-y-4">
      
      <div class="space-y-3">
        <!-- Header Modal -->
        <div class="flex items-center justify-between border-b border-zinc-800/80 pb-3">
          <div class="flex items-center space-x-2.5">
            <div class="w-8 h-8 rounded-xl bg-emerald-950/50 border border-emerald-800/40 text-emerald-300 flex items-center justify-center text-sm font-bold">
              📝
            </div>
            <div>
              <h3 class="text-sm font-bold text-white">{{ promptData.title }}</h3>
              <p class="text-[11px] text-zinc-400 font-mono">{{ promptData.product?.name }}</p>
            </div>
          </div>
          <button class="p-1 rounded-lg text-zinc-400 hover:text-white" @click="$emit('close')">✕</button>
        </div>

        <!-- Dynamic Form Fields -->
        <div class="space-y-3 max-h-72 overflow-y-auto pr-1 custom-scrollbar">
          <div v-for="field in promptData.fields" :key="field.key" class="space-y-1">
            <label class="block text-xs font-semibold text-zinc-300">
              {{ field.label }} <span v-if="field.required" class="text-rose-400">*</span>
            </label>
            
            <!-- Input Text / Tel / Number -->
            <input
              v-if="field.type === 'text' || field.type === 'tel' || field.type === 'number'"
              v-model="fieldValues[field.key]"
              :type="field.type"
              :placeholder="field.placeholder || ''"
              :required="field.required"
              class="w-full bg-zinc-900 border border-zinc-800 rounded-xl px-3 py-2 text-xs font-mono text-white focus:outline-none focus:border-emerald-500/50"
              @keyup.enter="submitFields"
            />

            <!-- Select Option -->
            <select
              v-else-if="field.type === 'select'"
              v-model="fieldValues[field.key]"
              class="w-full bg-zinc-900 border border-zinc-800 rounded-xl px-3 py-2 text-xs text-white focus:outline-none focus:border-emerald-500/50"
            >
              <option v-for="opt in field.options" :key="opt" :value="opt">{{ opt }}</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Action Buttons -->
      <div class="pt-3 border-t border-zinc-800/80 flex space-x-2">
        <button type="button" class="flex-1 bg-zinc-900 hover:bg-zinc-800 text-zinc-300 text-xs py-2.5 rounded-xl border border-zinc-800" @click="$emit('close')">
          Batal
        </button>
        <button
          type="button"
          class="flex-1 bg-emerald-400 hover:bg-emerald-300 text-zinc-950 text-xs py-2.5 font-bold shadow-md rounded-xl transition-all active:scale-[0.98]"
          @click="submitFields"
        >
          + Tambahkan
        </button>
      </div>

    </div>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
  isOpen: Boolean,
  promptData: Object
});

const emit = defineEmits(['close', 'submit']);

const fieldValues = ref({});

watch(() => props.isOpen, (newVal) => {
  if (newVal) {
    const initial = {};
    if (props.promptData && props.promptData.fields) {
      props.promptData.fields.forEach(f => {
        initial[f.key] = f.default || '';
      });
    }
    fieldValues.value = initial;
  }
});

function submitFields() {
  emit('submit', {
    product: props.promptData.product,
    meta_data: fieldValues.value
  });
}
</script>
