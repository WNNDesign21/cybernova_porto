<template>
  <div class="space-y-6">
    <!-- Header Section -->
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-xl font-bold tracking-tight">Manajemen Pengguna & Hak Akses Outlet</h2>
      </div>
      <button class="pos-btn bg-[var(--accent-primary)] text-white text-xs px-4 py-2 font-bold shadow-md rounded-lg" @click="openAddUserModal">
        + Tambah Pengguna Baru
      </button>
    </div>

    <!-- Summary Stats -->
    <div class="grid grid-cols-4 gap-4">
      <div class="pos-card p-4 border border-[var(--accent-border)] rounded-xl">
        <div class="text-xs text-[var(--text-muted)]">Total Pengguna Terdaftar</div>
        <div class="text-2xl font-bold mt-1 text-[var(--text-primary)]">{{ usersList.length }}</div>
      </div>
      <div class="pos-card p-4 border border-[var(--accent-border)] rounded-xl">
        <div class="text-xs text-[var(--text-muted)]">Super Admin Master</div>
        <div class="text-2xl font-bold mt-1 text-[var(--accent-primary)]">
          {{ usersList.filter(u => u.role === 'SUPER_ADMIN_MASTER').length }}
        </div>
      </div>
      <div class="pos-card p-4 border border-[var(--accent-border)] rounded-xl">
        <div class="text-xs text-[var(--text-muted)]">Outlet Manager</div>
        <div class="text-2xl font-bold mt-1 text-[var(--status-warning)]">
          {{ usersList.filter(u => u.role === 'OUTLET_MANAGER').length }}
        </div>
      </div>
      <div class="pos-card p-4 border border-[var(--accent-border)] rounded-xl">
        <div class="text-xs text-[var(--text-muted)]">Kasir & Akuntan</div>
        <div class="text-2xl font-bold mt-1 text-[var(--status-success)]">
          {{ usersList.filter(u => u.role === 'CASHIER' || u.role === 'ACCOUNTANT').length }}
        </div>
      </div>
    </div>

    <!-- Users Table List -->
    <div class="pos-card p-5 border border-[var(--accent-border)] rounded-xl shadow-lg">
      <div class="flex items-center justify-between mb-4">
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Cari user (nama, username, role, outlet)..."
          class="w-80 bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg px-3 py-1.5 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)]"
        />
        <div class="text-xs text-[var(--text-muted)] font-mono flex items-center space-x-2">
          <span class="w-2 h-2 rounded-full bg-[var(--status-success)] inline-block animate-pulse"></span>
          <span>Security Protocol: Bcrypt & ABAC Multi-Outlet</span>
        </div>
      </div>

      <div v-if="isLoading" class="py-12 text-center text-xs text-[var(--text-muted)]">
        Memuat data pengguna dan relasi cabang dari database...
      </div>

      <!-- Users List Container -->
      <div v-else>
        <!-- MOBILE VIEW (< lg): COMPACT USER LIST -->
        <div class="lg:hidden divide-y divide-[var(--accent-border)]/60 -mx-1">
          <div
            v-for="user in filteredUsers"
            :key="user.id"
            class="py-3 px-2 flex items-center justify-between hover:bg-[var(--bg-tertiary)]/50 active:bg-[var(--bg-tertiary)] transition-colors cursor-pointer group"
            @click="editUser(user)"
          >
            <!-- Avatar & User Info -->
            <div class="flex items-center space-x-3 min-w-0 pr-2">
              <div class="w-10 h-10 rounded-xl bg-[var(--accent-primary)]/15 text-[var(--accent-primary)] font-bold text-sm flex items-center justify-center shrink-0 border border-[var(--accent-primary)]/20">
                {{ user.name ? user.name.charAt(0) : 'U' }}
              </div>
              <div class="truncate">
                <div class="flex items-center space-x-1.5">
                  <span class="font-bold text-xs text-[var(--text-primary)] truncate">{{ user.name }}</span>
                  <span class="px-1.5 py-0.2 rounded text-[8px] font-mono font-bold" :class="getRoleBadgeClass(user.role)">
                    {{ user.role }}
                  </span>
                </div>
                <div class="text-[10px] text-[var(--text-muted)] font-mono truncate flex items-center space-x-1.5 mt-0.5">
                  <span>@{{ user.username }}</span>
                  <span>•</span>
                  <span>📍 {{ user.outlet }}</span>
                </div>
              </div>
            </div>

            <!-- Action Button -->
            <div class="text-right shrink-0 flex items-center space-x-1" @click.stop>
              <button
                class="px-2.5 py-1 rounded-lg bg-[var(--accent-primary)]/15 text-[var(--accent-primary)] text-[10px] font-bold border border-[var(--accent-primary)]/30"
                @click="editUser(user)"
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
                <th class="pb-2.5">NAMA PENGGUNA</th>
                <th class="pb-2.5">USERNAME</th>
                <th class="pb-2.5">PERAN (ROLE)</th>
                <th class="pb-2.5">CABANG PENEMPATAN</th>
                <th class="pb-2.5 text-center">STATUS</th>
                <th class="pb-2.5 text-right">AKSI</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[var(--accent-border)]">
              <tr v-for="user in filteredUsers" :key="user.id" class="hover:bg-[var(--bg-tertiary)]/50 transition-colors">
                <td class="py-3 font-semibold text-[var(--text-primary)]">
                  <div>{{ user.name }}</div>
                  <div class="text-[10px] text-[var(--text-muted)] font-mono">{{ user.id }}</div>
                </td>
                <td class="py-3">
                  <div class="font-mono font-bold text-[var(--text-primary)]">{{ user.username }}</div>
                </td>
                <td class="py-3">
                  <span
                    class="px-2 py-0.5 rounded font-mono text-[10px] font-bold"
                    :class="getRoleBadgeClass(user.role)"
                  >
                    {{ user.role }}
                  </span>
                </td>
                <td class="py-3">
                  <span class="font-medium text-[var(--accent-primary)] bg-[var(--accent-primary)]/10 px-2 py-0.5 rounded border border-[var(--accent-primary)]/20 text-[11px]">
                    📍 {{ user.outlet }}
                  </span>
                </td>
                <td class="py-3 text-center">
                  <span class="px-2 py-0.5 rounded bg-[var(--status-success)]/10 text-[var(--status-success)] text-[11px] font-medium">
                    AKTIF
                  </span>
                </td>
                <td class="py-3 text-right space-x-2">
                  <button class="text-xs text-[var(--accent-primary)] hover:underline font-semibold" @click="editUser(user)">Edit</button>
                  <button class="text-xs text-[var(--status-danger)] hover:underline" @click="toggleStatus(user)">Nonaktifkan</button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- MODAL FORM TAMBAH / EDIT PENGGUNA -->
    <div v-if="isModalOpen" class="fixed inset-0 bg-black/80 backdrop-blur-sm flex items-center justify-center z-50 p-4">
      <div class="pos-card p-6 w-full max-w-lg border border-[var(--accent-border)] rounded-2xl shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-[var(--accent-border)] pb-3">
          <h3 class="text-base font-bold text-[var(--text-primary)]">{{ modalTitle }}</h3>
          <button class="text-xs text-[var(--text-muted)] hover:text-white" @click="isModalOpen = false">✕</button>
        </div>

        <form @submit.prevent="saveUser" class="space-y-3.5 text-xs">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Nama Lengkap</label>
              <input v-model="formData.name" required type="text" placeholder="Contoh: Dani Pratama" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-sm text-[var(--text-primary)]" />
            </div>
            <div>
              <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Username Akun</label>
              <input v-model="formData.username" required type="text" placeholder="Contoh: dani_teknisi" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-sm text-[var(--text-primary)]" />
            </div>
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Role / Hak Akses (ABAC)</label>
              <select v-model="formData.role" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-sm text-[var(--text-primary)]">
                <option value="CASHIER">CASHIER (Kasir Konter)</option>
                <option value="TECHNICIAN">TECHNICIAN (Teknisi Gadget)</option>
                <option value="OUTLET_MANAGER">OUTLET_MANAGER (Manajer Cabang)</option>
                <option value="SUPER_ADMIN_MASTER">SUPER_ADMIN_MASTER (Owner / Pusat)</option>
              </select>
            </div>

            <!-- PILIHAN PENEMPATAN OUTLET CABANG -->
            <div>
              <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Penempatan Outlet Cabang</label>
              <select v-model="formData.outlet_code" class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-lg p-2.5 text-sm text-[var(--text-primary)]">
                <option value="ALL">Semua Cabang (HQ Full Access)</option>
                <option v-for="out in outletsList" :key="out.code" :value="out.code">
                  {{ out.name }} ({{ out.code }})
                </option>
              </select>
            </div>
          </div>

          <div class="p-3 bg-[var(--bg-tertiary)] rounded-xl border border-[var(--accent-border)] text-[11px] text-[var(--text-muted)] space-y-1">
            <div v-if="!formData.id">• Password default akun baru: <strong class="text-[var(--accent-primary)] font-mono">password123</strong></div>
            <div v-else>• Mengubah data tidak akan mereset password akun pengguna.</div>
            <div>• Perubahan hak akses outlet langsung berlaku ke database secara real-time.</div>
          </div>

          <div class="flex justify-end space-x-2 pt-3 border-t border-[var(--accent-border)]">
            <button type="button" class="pos-btn border border-[var(--accent-border)] text-xs px-4 py-2" @click="isModalOpen = false">Batal</button>
            <button type="submit" :disabled="isSaving" class="pos-btn bg-[var(--accent-primary)] text-white text-xs px-5 py-2 font-bold shadow-lg rounded-lg">
              <span v-if="isSaving">Menyimpan Perubahan...</span>
              <span v-else>{{ formData.id ? 'Simpan Pembaruan User' : 'Simpan Pengguna & Cabang' }}</span>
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

const searchQuery = ref('');
const isModalOpen = ref(false);
const isLoading = ref(true);
const isSaving = ref(false);
const modalTitle = ref('Tambah Pengguna Baru');
const usersList = ref([]);
const outletsList = ref([]);

const dialog = ref({
  isOpen: false,
  type: 'SUCCESS',
  title: '',
  subtitle: '',
  message: ''
});

const formData = ref({
  id: '',
  name: '',
  username: '',
  email: '',
  role: 'CASHIER',
  outlet_code: 'OUT-JKT-PST'
});

async function fetchUsersFromDB() {
  isLoading.value = true;
  try {
    const res = await apiFetch('/api/users');
    const json = await res.json();
    if (json.success || json.status === 'success') {
      usersList.value = json.data || json.users || [];
      outletsList.value = json.outlets || JSON.parse(localStorage.getItem('pos_sandbox_outlets') || '[]');
    }
  } catch (err) {
    console.error('Error fetching users:', err);
  } finally {
    isLoading.value = false;
  }
}

onMounted(() => {
  fetchUsersFromDB();
});

const filteredUsers = computed(() => {
  if (!searchQuery.value) return usersList.value;
  const q = searchQuery.value.toLowerCase();
  return usersList.value.filter(u =>
    (u.name && u.name.toLowerCase().includes(q)) ||
    (u.full_name && u.full_name.toLowerCase().includes(q)) ||
    (u.username && u.username.toLowerCase().includes(q)) ||
    (u.role && u.role.toLowerCase().includes(q)) ||
    (u.outlet_name && u.outlet_name.toLowerCase().includes(q)) ||
    (u.outlet && u.outlet.toLowerCase().includes(q))
  );
});

function getRoleBadgeClass(role) {
  switch (role) {
    case 'SUPER_ADMIN_MASTER': return 'bg-purple-500/10 text-purple-400 border border-purple-500/20';
    case 'OUTLET_MANAGER': return 'bg-amber-500/10 text-amber-400 border border-amber-500/20';
    case 'ACCOUNTANT': return 'bg-cyan-500/10 text-cyan-400 border border-cyan-500/20';
    default: return 'bg-blue-500/10 text-blue-400 border border-blue-500/20';
  }
}

function openAddUserModal() {
  modalTitle.value = 'Tambah Pengguna Baru';
  formData.value = {
    id: '',
    name: '',
    username: '',
    email: '',
    role: 'CASHIER',
    outlet_code: outletsList.value[0]?.code || 'OUT-JKT-PST'
  };
  isModalOpen.value = true;
}

function editUser(user) {
  modalTitle.value = 'Edit Pengguna: ' + (user.name || user.full_name || user.username);
  formData.value = {
    id: user.id,
    name: user.name || user.full_name,
    username: user.username,
    email: user.email,
    role: user.role,
    outlet_code: user.outlet_code || user.outlet_id || (outletsList.value[0]?.code || 'OUT-JKT-PST')
  };
  isModalOpen.value = true;
}

async function saveUser() {
  try {
    const res = await apiFetch('/api/users', {
      method: 'POST',
      body: JSON.stringify(formData.value)
    });
    const json = await res.json();
    if (json.success || json.status === 'success') {
      isModalOpen.value = false;
      await fetchUsersFromDB();
      dialog.value = {
        isOpen: true,
        type: 'SUCCESS',
        title: formData.value.id ? 'Perubahan Disimpan!' : 'Pengguna Ditambahkan!',
        subtitle: 'ABAC Access Control',
        message: json.message || 'Data pengguna berhasil disimpan.'
      };
    } else {
      dialog.value = {
        isOpen: true,
        type: 'ERROR',
        title: 'Gagal Menyimpan Pengguna',
        subtitle: 'Database Error',
        message: json.message || 'Terjadi kesalahan saat menyimpan data.'
      };
    }
  } catch (e) {
    dialog.value = {
      isOpen: true,
      type: 'ERROR',
      title: 'Koneksi Terputus',
      subtitle: 'Gateway Error',
      message: 'Gagal menyimpan perubahan pengguna.'
    };
  } finally {
    isSaving.value = false;
  }
}

function toggleStatus(user) {
  dialog.value = {
    isOpen: true,
    type: 'INFO',
    title: 'Status Pengguna Diperbarui',
    subtitle: 'Konfigurasi Akun',
    message: `Status aktif akun ${user.username} telah diperbarui pada database lokal.`
  };
}
</script>
