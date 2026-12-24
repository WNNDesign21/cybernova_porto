<template>
  <div>
    <!-- Tampilkan Halaman Login jika belum terautentikasi -->
    <Login v-if="!isLoggedIn" @logged-in="handleLogin" />

    <!-- Tampilkan Dynamic Application Layout jika sudah Login -->
    <DynamicUiRenderer
      v-else
      :page-schema="filteredNavSchema"
      :active-route="currentRoute"
      :user-role="currentUserRole"
      @navigate="onNavigate"
      @logout="handleLogout"
    >
      <component :is="currentPageComponent" />
    </DynamicUiRenderer>

    <!-- Auto Timeout 10 Menit Banner Alert (Tampil 1 Menit Sebelum Expired) -->
    <div
      v-if="isLoggedIn && idleWarning"
      class="fixed bottom-4 right-4 bg-amber-500 text-slate-950 px-4 py-3 rounded-2xl shadow-2xl z-50 flex items-center gap-3 border border-amber-400 font-bold text-xs animate-bounce"
    >
      <span>⏱️ Sesi akan berakhir dalam 1 menit karena tidak ada aktivitas. Gerakkan mouse untuk melanjutkan.</span>
    </div>

    <!-- LUXURY ACCESS DENIED MODAL POPUP -->
    <div
      v-if="showAccessDeniedModal"
      class="fixed inset-0 bg-black/85 backdrop-blur-md flex items-center justify-center z-[9999] p-4 select-none"
      @click="showAccessDeniedModal = false"
    >
      <div
        class="pos-card p-6 md:p-8 max-w-md w-full border border-rose-500/40 rounded-3xl shadow-2xl space-y-5 text-center bg-slate-900"
        @click.stop
      >
        <div class="w-16 h-16 mx-auto rounded-2xl bg-rose-500/15 border border-rose-500/30 flex items-center justify-center text-rose-500 shadow-lg shadow-rose-500/10">
          <svg class="w-8 h-8 stroke-current fill-none stroke-2" viewBox="0 0 24 24">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
          </svg>
        </div>

        <div class="space-y-1.5">
          <h3 class="text-base md:text-lg font-bold text-white tracking-tight">
            Akses Dibatasi RBAC
          </h3>
          <p class="text-xs md:text-sm text-slate-300 font-medium">
            Peran Anda saat ini (<span class="text-cyan-400 font-bold">{{ currentUserRoleName }}</span>) tidak memiliki izin membuka halaman ini.
          </p>
        </div>

        <button
          class="w-full pos-btn bg-slate-800 hover:bg-slate-700 text-white text-xs py-2.5 font-bold rounded-xl shadow-lg transition-all"
          @click="showAccessDeniedModal = false"
        >
          Kembali ke Menu Utama
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import DynamicUiRenderer from '@/DynamicEngine/DynamicUiRenderer.vue';
import Login from '@/Pages/Login.vue';
import PosTerminal from '@/Pages/PosTerminal.vue';
import TransactionHistory from '@/Pages/TransactionHistory.vue';
import StockManagement from '@/Pages/StockManagement.vue';
import Inventory from '@/Pages/Inventory.vue';
import CategoryManagement from '@/Pages/CategoryManagement.vue';
import OutletManagement from '@/Pages/OutletManagement.vue';
import UsersManagement from '@/Pages/UsersManagement.vue';
import Profile from '@/Pages/Profile.vue';
import OutletAnalytics from '@/Pages/OutletAnalytics.vue';
import ProductAnalytics from '@/Pages/ProductAnalytics.vue';
import FinanceJournals from '@/Pages/FinanceJournals.vue';
import FinanceReports from '@/Pages/FinanceReports.vue';
import AuditLogs from '@/Pages/AuditLogs.vue';
import RbacManagement from '@/Pages/RbacManagement.vue';
import MasterControl from '@/Pages/MasterControl.vue';
import { resetPosSandboxData, ROLE_DEFINITIONS } from '@/Services/PosSandboxData';

const savedUser = JSON.parse(localStorage.getItem('auth_user') || 'null');
const savedRoute = localStorage.getItem('active_route') || '/pos';

const isLoggedIn = ref(!!savedUser);
const currentRoute = ref(savedRoute);
const showAccessDeniedModal = ref(false);
const idleWarning = ref(false);

const currentUserRole = computed(() => {
  const u = JSON.parse(localStorage.getItem('auth_user') || '{}');
  return u.role || 'CASHIER';
});

const currentUserRoleName = computed(() => {
  const u = JSON.parse(localStorage.getItem('auth_user') || '{}');
  return u.role_name || u.role || 'Kasir';
});

const allNavComponents = [
  { component_id: '1', type: 'BUTTON', icon: 'shopping-cart', label: 'Terminal POS', config: { route: '/pos' } },
  { component_id: '2', type: 'BUTTON', icon: 'receipt', label: 'Riwayat Transaksi', config: { route: '/transactions' } },
  { component_id: '3', type: 'BUTTON', icon: 'package', label: 'Katalog Produk', config: { route: '/inventory' } },
  { component_id: '4', type: 'BUTTON', icon: 'tag', label: 'Kategori Produk', config: { route: '/categories' } },
  { component_id: '5', type: 'BUTTON', icon: 'boxes', label: 'Kelola Stok', config: { route: '/stock' } },
  { component_id: '6', type: 'BUTTON', icon: 'store', label: 'Kelola Cabang', config: { route: '/outlets' } },
  { component_id: '7', type: 'BUTTON', icon: 'users', label: 'Kelola User', config: { route: '/users' } },
  { component_id: '8', type: 'BUTTON', icon: 'shield', label: 'Hak Akses (RBAC)', config: { route: '/rbac' } },
  { component_id: '9', type: 'BUTTON', icon: 'bar-chart-2', label: 'Analitik Cabang', config: { route: '/analytics/outlets' } },
  { component_id: '10', type: 'BUTTON', icon: 'trending-up', label: 'Analitik Produk', config: { route: '/analytics/products' } },
  { component_id: '11', type: 'BUTTON', icon: 'book-open', label: 'Jurnal Kas', config: { route: '/finance/journals' } },
  { component_id: '12', type: 'BUTTON', icon: 'file-text', label: 'Neraca / Laba Rugi', config: { route: '/finance/reports' } },
  { component_id: '13', type: 'BUTTON', icon: 'shield-alert', label: 'Log Audit', config: { route: '/audit-logs' } },
  { component_id: '14', type: 'BUTTON', icon: 'user', label: 'Profil Saya', config: { route: '/profile' } },
  { component_id: '15', type: 'BUTTON', icon: 'sliders', label: 'Master Control', config: { route: '/master-control' } },
];

const filteredNavSchema = computed(() => {
  const u = JSON.parse(localStorage.getItem('auth_user') || '{}');
  const allowed = u.allowed_routes || ['/pos', '/profile'];
  
  return {
    components: allNavComponents.filter(c => allowed.includes(c.config.route))
  };
});

const pagesMap = {
  '/pos': PosTerminal,
  '/transactions': TransactionHistory,
  '/inventory': Inventory,
  '/categories': CategoryManagement,
  '/stock': StockManagement,
  '/outlets': OutletManagement,
  '/users': UsersManagement,
  '/rbac': RbacManagement,
  '/profile': Profile,
  '/analytics/outlets': OutletAnalytics,
  '/analytics/products': ProductAnalytics,
  '/finance/journals': FinanceJournals,
  '/finance/reports': FinanceReports,
  '/audit-logs': AuditLogs,
  '/master-control': MasterControl,
};

const currentPageComponent = computed(() => {
  return pagesMap[currentRoute.value] || PosTerminal;
});

function handleLogin(userData) {
  isLoggedIn.value = true;
  const initialRoute = userData.allowed_routes && userData.allowed_routes.includes('/pos') ? '/pos' : (userData.allowed_routes[0] || '/pos');
  currentRoute.value = initialRoute;
  localStorage.setItem('active_route', initialRoute);
  resetIdleTimer();
}

function handleLogout() {
  resetPosSandboxData();
  isLoggedIn.value = false;
  showAccessDeniedModal.value = false;
}

function verifyRouteAccess(route) {
  const u = JSON.parse(localStorage.getItem('auth_user') || '{}');
  const allowed = u.allowed_routes || ['/pos', '/profile'];

  if (allowed.includes(route) || route === '/profile') {
    return true;
  }
  showAccessDeniedModal.value = true;
  return false;
}

function onNavigate(route) {
  resetIdleTimer();
  if (verifyRouteAccess(route)) {
    currentRoute.value = route;
    localStorage.setItem('active_route', route);

    // Kirim telemetri page hit ke Sentinel dengan identitas pengguna yang aktif
    try {
      const u = JSON.parse(localStorage.getItem('auth_user') || '{}');
      fetch('/api/sentinel/page-hit', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          path: route,
          user: u.name ? {
            id: u.id,
            name: u.name,
            email: u.email,
            role: u.role_name || u.role,
            provider: 'Google SSO Official'
          } : null
        })
      }).catch(() => {});
    } catch (e) {}
  }
}

// ⏱️ Auto Timeout 10 Menit Idle Logic
let idleTimer = null;
const IDLE_LIMIT = 10 * 60 * 1000; // 10 menit
const WARNING_LIMIT = 9 * 60 * 1000; // 9 menit

function resetIdleTimer() {
  localStorage.setItem('pos_last_activity', Date.now().toString());
  idleWarning.value = false;
}

function checkIdleStatus() {
  if (!isLoggedIn.value) return;

  const last = parseInt(localStorage.getItem('pos_last_activity') || Date.now().toString(), 10);
  const diff = Date.now() - last;

  if (diff >= IDLE_LIMIT) {
    alert('⏱️ Sesi Anda telah berakhir karena tidak ada aktivitas selama 10 menit. Data telah direset otomatis.');
    handleLogout();
  } else if (diff >= WARNING_LIMIT) {
    idleWarning.value = true;
  } else {
    idleWarning.value = false;
  }
}

function sendPosTelemetry(pathName) {
  try {
    const u = JSON.parse(localStorage.getItem('auth_user') || '{}');
    const path = pathName || currentRoute.value || '/pos';
    fetch('/api/sentinel/page-hit', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        path: path,
        user: u.name ? {
          id: u.id,
          name: u.name,
          email: u.email,
          role: u.role_name || u.role,
          provider: 'Google SSO Official'
        } : null
      })
    }).catch(() => {});
  } catch (e) {}
}

onMounted(() => {
  const activityEvents = ['mousedown', 'mousemove', 'keydown', 'touchstart', 'scroll'];
  activityEvents.forEach(evt => window.addEventListener(evt, resetIdleTimer, { passive: true }));

  idleTimer = setInterval(checkIdleStatus, 15000); // Cek tiap 15 detik

  if (isLoggedIn.value && currentRoute.value) {
    if (!verifyRouteAccess(currentRoute.value)) {
      const u = JSON.parse(localStorage.getItem('auth_user') || '{}');
      currentRoute.value = u.allowed_routes ? u.allowed_routes[0] : '/pos';
    }
  }

  // Auto kirim telemetri kunjungan pertama saat halaman POS dimuat di browser
  sendPosTelemetry(currentRoute.value || '/pos');
});

onUnmounted(() => {
  if (idleTimer) clearInterval(idleTimer);
});
</script>
