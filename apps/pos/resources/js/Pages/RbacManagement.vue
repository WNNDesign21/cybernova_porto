<template>
  <div class="space-y-4 md:space-y-6">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[var(--accent-border)] pb-4">
      <div>
        <div class="flex items-center space-x-2">
          <span class="px-2.5 py-0.5 rounded-full bg-[var(--accent-primary)]/15 text-[var(--accent-primary)] font-mono font-bold text-[10px]">
            ZERO-HARDCODE RBAC ENGINE
          </span>
        </div>
        <h2 class="text-lg md:text-xl font-bold tracking-tight text-[var(--text-primary)] mt-1">
          Matriks Hak Akses & Keamanan RBAC
        </h2>
      </div>
      <div class="flex flex-wrap gap-2">
        <button class="pos-btn bg-[var(--bg-tertiary)] border border-[var(--accent-border)] text-xs px-3 py-1.5 font-bold shadow rounded-xl hover:text-white" @click="loadMatrixFromDB">
          🔄 Refresh
        </button>
        <button class="pos-btn bg-[var(--accent-primary)] text-white text-xs px-4 py-1.5 font-bold shadow-lg rounded-xl hover:brightness-110" @click="openAddRoleModal">
          + Tambah Jabatan Baru
        </button>
      </div>
    </div>

    <!-- 2-COLUMN LAYOUT: CARD KIRI (JABATAN/ROLE) & CARD KANAN (AKSES HALAMAN/FITUR) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 md:gap-6 items-start">
      
      <!-- CARD KIRI: DAFTAR JABATAN / ROLES (4 Kolom pada Desktop) -->
      <div class="lg:col-span-4 pos-card p-4 md:p-5 border border-[var(--accent-border)] rounded-2xl shadow-xl space-y-4">
        <div class="flex items-center justify-between border-b border-[var(--accent-border)] pb-3">
          <div>
            <h3 class="font-bold text-xs md:text-sm text-[var(--text-primary)]">Daftar Jabatan / Role</h3>
            <p class="text-[10px] text-[var(--text-muted)]">Pilih jabatan untuk mengubah hak akses</p>
          </div>
          <span class="font-mono text-[10px] px-2 py-0.5 rounded-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] text-[var(--accent-primary)] font-bold">
            {{ rolesList.length }} Jabatan
          </span>
        </div>

        <div v-if="isLoading" class="py-8 text-center text-xs text-[var(--text-muted)]">
          Memuat daftar jabatan...
        </div>

        <div v-else class="space-y-2 max-h-[650px] overflow-y-auto pr-1">
          <div
            v-for="role in rolesList"
            :key="role.id"
            @click="selectedRole = role"
            class="p-3 rounded-xl border text-left transition-all cursor-pointer relative group flex items-start justify-between gap-2"
            :class="selectedRole?.id === role.id 
              ? 'border-[var(--accent-primary)] bg-[var(--accent-primary)]/10 shadow-sm' 
              : 'border-[var(--accent-border)] bg-[var(--bg-secondary)]/40 hover:bg-[var(--bg-tertiary)]'"
          >
            <div class="space-y-1">
              <div class="flex items-center space-x-2">
                <span class="w-2 h-2 rounded-full" :class="selectedRole?.id === role.id ? 'bg-[var(--accent-primary)] shadow-sm shadow-blue-500' : 'bg-gray-600'"></span>
                <span class="text-xs font-bold" :class="selectedRole?.id === role.id ? 'text-[var(--accent-primary)]' : 'text-[var(--text-primary)]'">
                  {{ role.role_name }}
                </span>
              </div>
              <div class="text-[10px] font-mono text-[var(--text-muted)] pl-4">
                {{ role.role_code }} • {{ role.user_count }} Pengguna Aktif
              </div>
              <p class="text-[10px] text-[var(--text-secondary)] pl-4 line-clamp-2 mt-0.5">
                {{ role.description || 'Tidak ada catatan khusus.' }}
              </p>
            </div>

            <button
              v-if="!role.is_system_reserved"
              @click.stop="confirmDeleteRole(role)"
              class="opacity-0 group-hover:opacity-100 text-[10px] text-[var(--status-danger)] hover:bg-[var(--status-danger)]/20 px-1.5 py-0.5 rounded transition-opacity"
              title="Hapus Jabatan Kustom Ini"
            >
              ✕
            </button>
          </div>
        </div>
      </div>

      <!-- CARD KANAN: HAK AKSES HALAMAN & WEWENANG FITUR (8 Kolom pada Desktop) -->
      <div class="lg:col-span-8 pos-card p-4 md:p-5 border border-[var(--accent-border)] rounded-2xl shadow-xl space-y-4">
        
        <!-- Header Info Jabatan Terpilih -->
        <div v-if="selectedRole" class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-3 border-b border-[var(--accent-border)]">
          <div>
            <div class="flex items-center space-x-2">
              <span class="text-xs text-[var(--text-muted)]">Pengaturan Izin untuk:</span>
              <span class="text-xs font-bold text-[var(--text-primary)]">{{ selectedRole.role_name }}</span>
              <span class="bg-[var(--accent-primary)] text-white text-[9px] px-2 py-0.5 rounded font-mono font-bold">{{ selectedRole.role_code }}</span>
            </div>
            <p class="text-[10px] text-[var(--text-secondary)] mt-0.5">{{ selectedRole.description }}</p>
          </div>

          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari fitur atau modul..."
            class="bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl px-3 py-1.5 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)] font-mono self-start sm:self-auto"
          />
        </div>

        <div v-if="isLoading" class="py-12 text-center text-xs text-[var(--text-muted)]">
          Memuat matriks wewenang...
        </div>

        <div v-else class="space-y-6 max-h-[650px] overflow-y-auto pr-1">
          <div v-for="(perms, groupName) in groupedPermissions" :key="groupName" class="space-y-2">
            <!-- Group Title Bar -->
            <div class="flex items-center justify-between bg-[var(--bg-tertiary)]/70 px-3 py-2 rounded-xl border border-[var(--accent-border)]">
              <div class="flex items-center space-x-2 text-xs font-bold text-[var(--text-primary)]">
                <span class="w-2 h-2 rounded-full bg-[var(--accent-primary)]"></span>
                <span class="uppercase tracking-wider">Halaman: {{ groupName }}</span>
              </div>
              <span class="text-[10px] text-[var(--text-muted)] font-mono">{{ perms.length }} Akses</span>
            </div>

            <!-- Permission Table -->
            <div class="overflow-x-auto">
              <table class="w-full text-left text-xs min-w-[550px]">
                <thead class="text-[9px] uppercase text-[var(--text-muted)] font-mono border-b border-[var(--accent-border)]">
                  <tr>
                    <th class="pb-2 w-5/12 pl-2">AKSES FITUR / HALAMAN</th>
                    <th class="pb-2 text-center">BUKA (READ)</th>
                    <th class="pb-2 text-center">TAMBAH (CREATE)</th>
                    <th class="pb-2 text-center">UBAH (UPDATE)</th>
                    <th class="pb-2 text-center">HAPUS / VOID</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-[var(--accent-border)]/40 text-xs">
                  <tr v-for="p in perms" :key="p.id" class="hover:bg-[var(--bg-tertiary)]/30 transition-colors">
                    <td class="py-2.5 pl-2">
                      <div class="font-semibold text-[var(--text-primary)]">{{ p.permission_name }}</div>
                      <div class="text-[10px] font-mono text-[var(--text-muted)]">{{ p.permission_key }}</div>
                    </td>
                    
                    <!-- BUKA (READ) -->
                    <td class="py-2.5 text-center">
                      <input
                        type="checkbox"
                        :checked="hasPermission(p.id, 'can_read')"
                        @change="toggleMatrix(p.id, 'can_read', $event.target.checked)"
                        class="w-4 h-4 rounded bg-[var(--bg-tertiary)] border-[var(--accent-border)] text-blue-600 focus:ring-0 cursor-pointer"
                      />
                    </td>

                    <!-- TAMBAH (CREATE) -->
                    <td class="py-2.5 text-center">
                      <input
                        type="checkbox"
                        :checked="hasPermission(p.id, 'can_create')"
                        @change="toggleMatrix(p.id, 'can_create', $event.target.checked)"
                        class="w-4 h-4 rounded bg-[var(--bg-tertiary)] border-[var(--accent-border)] text-emerald-600 focus:ring-0 cursor-pointer"
                      />
                    </td>

                    <!-- UBAH (UPDATE) -->
                    <td class="py-2.5 text-center">
                      <input
                        type="checkbox"
                        :checked="hasPermission(p.id, 'can_update')"
                        @change="toggleMatrix(p.id, 'can_update', $event.target.checked)"
                        class="w-4 h-4 rounded bg-[var(--bg-tertiary)] border-[var(--accent-border)] text-amber-600 focus:ring-0 cursor-pointer"
                      />
                    </td>

                    <!-- HAPUS (DELETE) -->
                    <td class="py-2.5 text-center">
                      <input
                        type="checkbox"
                        :checked="hasPermission(p.id, 'can_delete')"
                        @change="toggleMatrix(p.id, 'can_delete', $event.target.checked)"
                        class="w-4 h-4 rounded bg-[var(--bg-tertiary)] border-[var(--accent-border)] text-rose-600 focus:ring-0 cursor-pointer"
                      />
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- MODAL POPUP BUAT ROLE BARU -->
    <div v-if="isAddRoleModalOpen" class="fixed inset-0 bg-black/80 backdrop-blur-md flex items-center justify-center z-50 p-4">
      <div class="pos-card p-5 w-full max-w-md border border-[var(--accent-border)] rounded-2xl shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-[var(--accent-border)] pb-2.5">
          <h3 class="text-sm font-bold text-[var(--text-primary)]">+ Buat Jabatan (Role) Baru Bebas</h3>
          <button class="text-xs text-[var(--text-muted)] hover:text-white" @click="isAddRoleModalOpen = false">✕</button>
        </div>

        <form @submit.prevent="submitCreateRole" class="space-y-3 text-xs">
          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Kode Jabatan Singkat (Huruf Besar & Garis Bawah)</label>
            <input
              v-model="newRoleForm.role_code"
              type="text"
              required
              placeholder="Contoh: SUPERVISOR_GUDANG / KASIR_MAGANG"
              class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2.5 text-xs text-[var(--text-primary)] font-mono uppercase focus:outline-none focus:border-[var(--accent-primary)]"
            />
          </div>

          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Nama Jabatan / Peran Tampilan</label>
            <input
              v-model="newRoleForm.role_name"
              type="text"
              required
              placeholder="Contoh: Supervisor Shift Malam & Gudang"
              class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2.5 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)]"
            />
          </div>

          <div>
            <label class="block font-semibold mb-1 text-[var(--text-secondary)]">Keterangan / Batasan Wewenang</label>
            <textarea
              v-model="newRoleForm.description"
              rows="2"
              placeholder="Deskripsi tugas dan tanggung jawab peran ini..."
              class="w-full bg-[var(--bg-tertiary)] border border-[var(--accent-border)] rounded-xl p-2.5 text-xs text-[var(--text-primary)] focus:outline-none focus:border-[var(--accent-primary)]"
            ></textarea>
          </div>

          <div class="flex justify-end space-x-2 pt-2 border-t border-[var(--accent-border)]">
            <button type="button" class="pos-btn border border-[var(--accent-border)] text-xs px-3.5 py-1.5 rounded-xl" @click="isAddRoleModalOpen = false">Batal</button>
            <button type="submit" class="pos-btn bg-[var(--accent-primary)] text-white text-xs px-4 py-1.5 font-bold shadow rounded-xl">
              Simpan Jabatan Baru
            </button>
          </div>
        </form>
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
const isLoading = ref(true);
const rolesList = ref([]);
const permissionsList = ref([]);
const matrixData = ref({});
const selectedRole = ref(null);
const isAddRoleModalOpen = ref(false);

const dialog = ref({
  isOpen: false,
  type: 'SUCCESS',
  title: '',
  subtitle: '',
  message: ''
});

const newRoleForm = ref({
  role_code: '',
  role_name: '',
  description: ''
});

async function loadMatrixFromDB() {
  const authUser = JSON.parse(localStorage.getItem('auth_user') || '{}');
  const userRole = authUser.role || 'SUPER_ADMIN_MASTER';

  isLoading.value = true;
  try {
    const res = await apiFetch(`/api/rbac/matrix?role=${encodeURIComponent(userRole)}`);
    const json = await res.json();
    if (json.success || json.status === 'success') {
      rolesList.value = json.data?.roles || json.roles || [];
      permissionsList.value = json.data?.permissions || json.permissions || [];
      matrixData.value = json.data?.matrix || json.matrix || {};

      if (!selectedRole.value && rolesList.value.length > 0) {
        selectedRole.value = rolesList.value[0];
      } else if (selectedRole.value) {
        selectedRole.value = rolesList.value.find(r => r.id === selectedRole.value.id) || rolesList.value[0];
      }
    }
  } catch (e) {
    console.error('Error loading RBAC matrix:', e);
  } finally {
    isLoading.value = false;
  }
}

onMounted(() => {
  loadMatrixFromDB();
});

const groupedPermissions = computed(() => {
  let list = permissionsList.value;
  if (searchQuery.value) {
    const q = searchQuery.value.toLowerCase().trim();
    list = list.filter(p =>
      p.permission_name.toLowerCase().includes(q) ||
      p.permission_key.toLowerCase().includes(q) ||
      p.module_group.toLowerCase().includes(q)
    );
  }

  const groups = {};
  for (const p of list) {
    if (!groups[p.module_group]) {
      groups[p.module_group] = [];
    }
    groups[p.module_group].push(p);
  }
  return groups;
});

function hasPermission(permIdHex, action) {
  if (!selectedRole.value) return false;
  const roleId = selectedRole.value.id;
  return !!(matrixData.value[roleId] && matrixData.value[roleId][permIdHex] && matrixData.value[roleId][permIdHex][action]);
}

async function toggleMatrix(permIdHex, action, isChecked) {
  if (!selectedRole.value) return;
  const roleId = selectedRole.value.id;

  if (!matrixData.value[roleId]) matrixData.value[roleId] = {};
  if (!matrixData.value[roleId][permIdHex]) matrixData.value[roleId][permIdHex] = {};
  matrixData.value[roleId][permIdHex][action] = isChecked;

  try {
    await apiFetch('/api/rbac/matrix', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        role_id: roleId,
        permission_id: permIdHex,
        action: action,
        value: isChecked
      })
    });
  } catch (e) {
    console.error('Error updating matrix:', e);
  }
}

function openAddRoleModal() {
  newRoleForm.value = {
    role_code: 'ROLE_' + Math.floor(100 + Math.random() * 900),
    role_name: '',
    description: ''
  };
  isAddRoleModalOpen.value = true;
}

async function submitCreateRole() {
  try {
    const res = await apiFetch('/api/rbac/roles', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(newRoleForm.value)
    });
    const json = await res.json();
    if (json.success || json.status === 'success') {
      await loadMatrixFromDB();
      isAddRoleModalOpen.value = false;
      dialog.value = {
        isOpen: true,
        type: 'SUCCESS',
        title: 'Peran Baru Berhasil Dibuat!',
        subtitle: 'Dynamic RBAC Matrix',
        message: `Role ${newRoleForm.value.role_name} telah dibuat dan siap dikonfigurasi hak aksesnya.`
      };
    } else {
      alert(json.message);
    }
  } catch (e) {
    alert('Gagal membuat role: ' + e.message);
  }
}

async function confirmDeleteRole(role) {
  if (!confirm(`Hapus peran ${role.role_name}? Seluruh pengguna dengan peran ini akan dialihkan.`)) return;

  try {
    const res = await apiFetch(`/api/rbac/roles/${role.id}`, { method: 'DELETE' });
    const json = await res.json();
    if (json.success || json.status === 'success') {
      await loadMatrixFromDB();
    } else {
      alert(json.message);
    }
  } catch (e) {
    alert('Gagal menghapus role: ' + e.message);
  }
}
</script>
