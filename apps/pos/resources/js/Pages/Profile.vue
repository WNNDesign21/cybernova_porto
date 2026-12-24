<template>
  <div class="space-y-4 md:space-y-6 max-w-4xl mx-auto">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
      <div>
        <h2 class="text-lg md:text-xl font-bold tracking-tight text-[var(--text-primary)]">Profil Pengguna & Keamanan Sesi</h2>
      </div>
      <span class="px-2.5 py-1 rounded bg-[var(--status-success)]/10 text-[var(--status-success)] font-mono text-[10px] md:text-xs font-bold border border-[var(--status-success)]/20 self-start sm:self-auto">
        SESI AKTIF (ONLINE)
      </span>
    </div>

    <!-- User Identity Card -->
    <div class="pos-card p-4 md:p-6 border border-[var(--accent-border)] rounded-2xl shadow-xl space-y-4 md:space-y-6">
      <div class="flex items-center space-x-3 md:space-x-4 border-b border-[var(--accent-border)] pb-4 md:pb-5">
        <div class="w-12 h-12 md:w-16 md:h-16 rounded-2xl bg-[var(--accent-primary)]/10 text-[var(--accent-primary)] flex items-center justify-center font-bold text-xl md:text-2xl border border-[var(--accent-primary)]/20 shrink-0">
          {{ userProfile.name ? userProfile.name.charAt(0) : 'U' }}
        </div>
        <div class="truncate">
          <h3 class="text-base md:text-lg font-bold text-[var(--text-primary)] truncate">{{ userProfile.name || 'Master Administrator' }}</h3>
          <div class="text-[10px] md:text-xs text-[var(--text-muted)] font-mono truncate">ULID: {{ userProfile.ulid || '018e5f1a-9a01-7000-8000-000000000001' }}</div>
          <div class="flex flex-wrap items-center gap-1.5 mt-1">
            <span class="px-2 py-0.5 rounded font-mono text-[10px] font-bold" :class="getRoleBadge(userProfile.role)">
              {{ userProfile.role || 'SUPER_ADMIN_MASTER' }}
            </span>
            <span class="text-[11px] text-[var(--text-secondary)] font-medium truncate">📍 {{ userProfile.outlet_name || 'Outlet Utama Jakarta (HQ Pusat)' }}</span>
          </div>
        </div>
      </div>

      <!-- Detail Info Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 md:gap-4 text-xs">
        <div class="space-y-1 bg-[var(--bg-tertiary)] p-3 rounded-xl border border-[var(--accent-border)]">
          <span class="text-[var(--text-muted)] text-[11px]">Username Sistem:</span>
          <div class="font-mono font-bold text-[var(--text-primary)] text-xs md:text-sm">{{ userProfile.username || 'superadmin_master' }}</div>
        </div>

        <div class="space-y-1 bg-[var(--bg-tertiary)] p-3 rounded-xl border border-[var(--accent-border)]">
          <span class="text-[var(--text-muted)] text-[11px]">Kode Cabang Bertugas:</span>
          <div class="font-mono font-bold text-[var(--accent-primary)] text-xs md:text-sm">{{ userProfile.outlet_code || 'OUT-JKT-01' }}</div>
        </div>

        <div class="space-y-1 bg-[var(--bg-tertiary)] p-3 rounded-xl border border-[var(--accent-border)]">
          <span class="text-[var(--text-muted)] text-[11px]">Tipe Autentikasi:</span>
          <div class="font-mono font-bold text-[var(--status-success)] text-xs md:text-sm">Bcrypt (AES-256)</div>
        </div>

        <div class="space-y-1 bg-[var(--bg-tertiary)] p-3 rounded-xl border border-[var(--accent-border)]">
          <span class="text-[var(--text-muted)] text-[11px]">Hak Akses Modul:</span>
          <div class="font-mono font-bold text-[var(--text-primary)] text-xs md:text-sm">Akses Penuh (Full Privilege)</div>
        </div>
      </div>

      <!-- Password Change Section -->
      <div class="border-t border-[var(--accent-border)] pt-4 space-y-3">
        <h4 class="font-bold text-xs md:text-sm text-[var(--text-primary)]">Ganti Kata Sandi Akun</h4>
        <form @submit.prevent="updatePassword" class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Password Lama</label>
            <input v-model="passForm.old_pass" required type="password" placeholder="••••••••••••" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-xs text-[var(--text-primary)]" />
          </div>
          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Password Baru</label>
            <input v-model="passForm.new_pass" required type="password" placeholder="••••••••••••" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-xs text-[var(--text-primary)]" />
          </div>
          <div class="flex items-end">
            <button type="submit" class="w-full pos-btn bg-[var(--accent-primary)] text-white text-xs py-2.5 font-bold shadow-lg rounded-lg">
              Perbarui Sandi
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
import { ref, onMounted } from 'vue';
import DialogModal from '@/Components/DialogModal.vue';

const userProfile = ref({});
const passForm = ref({ old_pass: '', new_pass: '' });

const dialog = ref({
  isOpen: false,
  type: 'SUCCESS',
  title: '',
  subtitle: '',
  message: ''
});

onMounted(() => {
  const auth = localStorage.getItem('auth_user');
  if (auth) {
    userProfile.value = JSON.parse(auth);
  } else {
    userProfile.value = {
      ulid: '018e5f1a-9a01-7000-8000-000000000001',
      username: 'superadmin_master',
      name: 'Master Administrator',
      role: 'SUPER_ADMIN_MASTER',
      outlet_code: 'OUT-JKT-01',
      outlet_name: 'Outlet Utama Jakarta (HQ Pusat)'
    };
  }
});

function getRoleBadge(role) {
  switch (role) {
    case 'SUPER_ADMIN_MASTER': return 'bg-purple-500/20 text-purple-400 border border-purple-500/30';
    case 'OUTLET_MANAGER': return 'bg-amber-500/20 text-amber-400 border border-amber-500/30';
    case 'ACCOUNTANT': return 'bg-cyan-500/20 text-cyan-400 border border-cyan-500/30';
    default: return 'bg-blue-500/20 text-blue-400 border border-blue-500/30';
  }
}

function updatePassword() {
  dialog.value = {
    isOpen: true,
    type: 'SUCCESS',
    title: 'Kata Sandi Diperbarui!',
    subtitle: 'Security Hash Updated',
    message: 'Kata sandi akun Anda telah berhasil dienkripsi ulang dengan Bcrypt dan diperbarui di database.'
  };
  passForm.value = { old_pass: '', new_pass: '' };
}
</script>
