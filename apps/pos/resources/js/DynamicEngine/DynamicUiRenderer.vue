<template>
  <div class="dynamic-layout h-dvh flex flex-col md:flex-row bg-[var(--bg-primary)] text-[var(--text-primary)] relative overflow-hidden">

    <!-- CyberNova Official Brand Watermark Background (20% Opacity) -->
    <div class="fixed inset-0 pointer-events-none z-0 flex items-center justify-center overflow-hidden">
      <img src="/iconcbrn.png" alt="" class="w-[580px] max-w-[80vw] h-auto object-contain opacity-20 select-none filter blur-[0.3px]">
    </div>

    <!-- MOBILE OVERLAY BACKDROP -->
    <div
      v-if="isSidebarOpenMobile"
      class="fixed inset-0 bg-black/60 z-40 md:hidden"
      @click="isSidebarOpenMobile = false"
    ></div>

    <!-- LUXURY COLLAPSIBLE SIDEBAR MENU (LOCKED / STRICT FIXED POSITION) -->
    <aside
      class="border-r border-[var(--accent-border)] bg-[var(--bg-secondary)] flex flex-col transition-transform md:transition-[width] duration-150 z-50 fixed inset-y-0 left-0 md:sticky md:top-0 md:h-dvh shrink-0 h-dvh select-none overflow-hidden"
      :class="[
        isSidebarOpenMobile ? 'translate-x-0 w-64' : '-translate-x-full md:translate-x-0',
        isSidebarOpenDesktop ? 'md:w-64' : 'md:w-16'
      ]"
    >
      <!-- Sidebar Header -->
      <div
        class="h-16 px-3 flex items-center justify-between shrink-0"
        :class="{ 'justify-center px-0': !isSidebarOpenDesktop && !isSidebarOpenMobile }"
      >
        <div class="flex items-center space-x-2.5 overflow-hidden" v-if="isSidebarOpenDesktop || isSidebarOpenMobile">
          <div class="w-8 h-8 rounded-xl overflow-hidden flex items-center justify-center p-0.5 bg-[var(--bg-tertiary)] border border-[var(--accent-border)] shrink-0">
            <img src="/iconcbrn.png" alt="CyberNova POS" class="w-full h-full object-contain">
          </div>
          <div class="truncate">
            <h1 class="text-xs font-black tracking-wider text-[var(--text-primary)] leading-none uppercase">CYBERNOVA POS</h1>
            <div class="text-[9px] text-[var(--text-muted)] font-mono truncate mt-0.5">Multi-Outlet & Financial</div>
          </div>
        </div>

        <!-- Sidebar Toggle Icon Button Desktop -->
        <button
          class="hidden md:flex p-2 rounded-xl bg-[var(--bg-tertiary)] hover:text-white text-[var(--text-secondary)] transition-all items-center justify-center"
          @click="isSidebarOpenDesktop = !isSidebarOpenDesktop"
          :title="isSidebarOpenDesktop ? 'Kecilkan Sidebar' : 'Buka Sidebar Penuh'"
        >
          <svg class="w-3.5 h-3.5 stroke-current fill-none stroke-2 transition-transform duration-200" :class="{ 'rotate-180': !isSidebarOpenDesktop }" viewBox="0 0 24 24">
            <path d="M15 18l-6-6 6-6"></path>
          </svg>
        </button>

        <!-- Close Button Mobile -->
        <button class="md:hidden text-xs p-1 text-[var(--text-muted)] hover:text-white" @click="isSidebarOpenMobile = false">
          ✕
        </button>
      </div>

      <!-- Navigation Tree Menu -->
      <nav class="flex-1 overflow-y-auto p-2 space-y-1.5 text-xs min-h-0 custom-scrollbar">
        <div v-for="menu in visibleMenuGroups" :key="menu.title" class="relative group/parent">
          
          <!-- Accordion Menu Group Header / Icon Button -->
          <button
            class="w-full flex items-center rounded-xl transition-all relative"
            :class="[
              isGroupActive(menu) 
                ? 'bg-[var(--accent-primary)]/15 text-[var(--accent-primary)] font-bold' 
                : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-tertiary)]/70',
              isSidebarOpenDesktop || isSidebarOpenMobile 
                ? 'justify-between px-3 py-2.5 text-left' 
                : 'justify-center w-11 h-11 mx-auto p-0'
            ]"
            @click="handleAccordionToggle(menu)"
            :title="!isSidebarOpenDesktop && !isSidebarOpenMobile ? menu.title : ''"
          >
            <div class="flex items-center space-x-2.5 truncate">
              <div
                class="w-5 h-5 flex items-center justify-center shrink-0 transition-colors"
                :class="isGroupActive(menu) ? 'text-[var(--accent-primary)]' : 'text-[var(--text-muted)] group-hover/parent:text-[var(--text-primary)]'"
                v-html="menu.svg"
              ></div>
              <span class="truncate uppercase tracking-wider text-[10px]" v-if="isSidebarOpenDesktop || isSidebarOpenMobile">
                {{ menu.title }}
              </span>
            </div>

            <!-- Indikator Aktif / Panah Expand (Mode Terbuka) -->
            <div class="flex items-center space-x-1.5" v-if="isSidebarOpenDesktop || isSidebarOpenMobile">
              <span v-if="isGroupActive(menu)" class="w-1.5 h-1.5 rounded-full bg-[var(--accent-primary)] shadow-sm"></span>
              <svg
                class="w-3 h-3 stroke-current fill-none stroke-2 text-[var(--text-muted)] transition-transform duration-200 shrink-0"
                :class="{ 'rotate-180': openAccordionTitle === menu.title }"
                viewBox="0 0 24 24"
              >
                <path d="M6 9l6 6 6-6"></path>
              </svg>
            </div>

            <!-- Dot Aktif Minimalis di Mode Tertutup -->
            <span
              v-if="!isSidebarOpenDesktop && !isSidebarOpenMobile && isGroupActive(menu)"
              class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-[var(--accent-primary)]"
            ></span>
          </button>

          <!-- SUBMENU SAAT SIDEBAR TERBUKA (NORMAL ACCORDION) -->
          <div
            v-if="isSidebarOpenDesktop || isSidebarOpenMobile"
            v-show="openAccordionTitle === menu.title"
            class="space-y-1 my-1 pl-3 border-l border-[var(--accent-border)] ml-3"
          >
            <button
              v-for="sub in menu.children"
              :key="sub.route"
              class="w-full flex items-center space-x-2 px-2.5 py-1.5 rounded-lg transition-all text-left text-xs group"
              :class="activeRoute === sub.route 
                ? 'bg-emerald-400 text-zinc-950 font-bold shadow-sm' 
                : 'hover:bg-zinc-800 text-zinc-400 hover:text-white'"
              @click="handleNavigate(sub.route)"
            >
              <div class="w-4 h-4 flex items-center justify-center shrink-0" v-html="sub.svg"></div>
              <span class="truncate">{{ sub.title }}</span>
            </button>
          </div>

          <!-- FLOATING LUXURY FLYOUT MENU SAAT SIDEBAR TERTUTUP (HOVER/POPUP) -->
          <div
            v-if="!isSidebarOpenDesktop && !isSidebarOpenMobile"
            class="fixed left-16 ml-2 bg-[var(--bg-secondary)] border border-[var(--accent-border)] rounded-2xl shadow-2xl p-2.5 w-52 space-y-1 z-50 invisible group-hover/parent:visible opacity-0 group-hover/parent:opacity-100 transition-all duration-150 backdrop-blur-xl"
            style="margin-top: -40px;"
          >
            <!-- Flyout Header -->
            <div class="px-2 py-1 border-b border-[var(--accent-border)] pb-1.5 mb-1 flex items-center justify-between">
              <span class="text-[10px] font-black uppercase tracking-wider text-[var(--accent-primary)]">{{ menu.title }}</span>
              <span v-if="isGroupActive(menu)" class="text-[8px] bg-[var(--accent-primary)]/20 text-[var(--accent-primary)] px-1.5 py-0.5 rounded-full font-bold">AKTIF</span>
            </div>

            <!-- Flyout Submenu List -->
            <button
              v-for="sub in menu.children"
              :key="sub.route"
              class="w-full flex items-center space-x-2.5 px-2.5 py-2 rounded-xl transition-all text-left text-xs"
              :class="activeRoute === sub.route 
                ? 'bg-[var(--accent-primary)] text-white font-bold shadow-sm' 
                : 'hover:bg-[var(--bg-tertiary)] text-[var(--text-secondary)] hover:text-white'"
              @click="handleNavigate(sub.route)"
            >
              <div class="w-4 h-4 flex items-center justify-center shrink-0" v-html="sub.svg"></div>
              <span class="truncate">{{ sub.title }}</span>
            </button>
          </div>

        </div>
      </nav>

      <!-- Sidebar Footer Info Minimalis -->
      <div class="p-2 border-t border-[var(--accent-border)] shrink-0 text-center">
        <div class="text-[9px] text-[var(--text-muted)] font-mono truncate" v-if="isSidebarOpenDesktop || isSidebarOpenMobile">
          v2.4.0 High-Performance
        </div>
      </div>
    </aside>

    <!-- RIGHT CONTENT WRAPPER (ISOLATED CONTAINER) -->
    <div class="flex-1 flex flex-col min-w-0 h-dvh overflow-hidden w-full">
      <!-- TOP STATUS BAR (FIXED TOP) -->
      <header class="h-16 border-b border-[var(--accent-border)] bg-[var(--bg-secondary)] px-3 md:px-6 flex items-center justify-between shadow-sm shrink-0 sticky top-0 z-30">
        <div class="flex items-center space-x-2 md:space-x-3 truncate">
          <!-- Mobile Menu Trigger Button -->
          <button
            class="md:hidden p-2 rounded-xl border border-[var(--accent-border)] bg-[var(--bg-tertiary)] text-[var(--text-secondary)] shrink-0"
            @click="isSidebarOpenMobile = true"
          >
            <svg class="w-4 h-4 stroke-current fill-none stroke-2" viewBox="0 0 24 24">
              <line x1="3" y1="12" x2="21" y2="12"></line>
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
          </button>

          <div class="flex items-center space-x-2 bg-[var(--accent-primary)]/10 px-2.5 md:px-3 py-1.5 rounded-xl border border-[var(--accent-primary)]/20 truncate">
            <svg class="w-3.5 h-3.5 stroke-current text-[var(--accent-primary)] fill-none stroke-2 shrink-0" viewBox="0 0 24 24">
              <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
              <circle cx="12" cy="10" r="3"></circle>
            </svg>
            <span class="font-bold text-[var(--accent-primary)] text-xs font-mono truncate max-w-[140px] sm:max-w-[240px] md:max-w-none">
              {{ currentOutletDisplay }}
            </span>
          </div>
        </div>

        <!-- RIGHT HEADER ACTIONS: THEME TOGGLE, PROFIL, KELUAR -->
        <div class="flex items-center space-x-1.5 md:space-x-2 shrink-0">
          <!-- Toggle Theme Button -->
          <button class="pos-btn border border-[var(--accent-border)] bg-[var(--bg-tertiary)] hover:border-[var(--accent-primary)] text-xs p-2 rounded-xl font-mono text-[var(--text-primary)] transition-all" @click="toggleTheme" title="Ganti Tema">
            <svg v-if="themeMode === 'dark'" class="w-4 h-4 stroke-current fill-none stroke-2 text-amber-400" viewBox="0 0 24 24">
              <circle cx="12" cy="12" r="5"></circle>
              <line x1="12" y1="1" x2="12" y2="3"></line>
              <line x1="12" y1="21" x2="12" y2="23"></line>
              <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
              <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
              <line x1="1" y1="12" x2="3" y2="12"></line>
              <line x1="21" y1="12" x2="23" y2="12"></line>
              <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
              <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
            </svg>
            <svg v-else class="w-4 h-4 stroke-current fill-none stroke-2 text-blue-500" viewBox="0 0 24 24">
              <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
            </svg>
          </button>

          <!-- User Profile Button -->
          <button
            class="flex items-center space-x-2 px-2.5 py-1.5 rounded-xl border border-[var(--accent-border)] bg-[var(--bg-tertiary)] hover:border-[var(--accent-primary)] transition-all text-left group"
            @click="handleNavigate('/profile')"
            :title="`Buka Profil: ${userDisplayName}`"
          >
            <div class="w-6 h-6 rounded-lg bg-[var(--accent-primary)]/15 text-[var(--accent-primary)] flex items-center justify-center font-bold text-xs shrink-0">
              {{ userDisplayName.charAt(0) }}
            </div>
            <div class="hidden sm:block truncate max-w-[120px]">
              <div class="text-[11px] font-bold text-[var(--text-primary)] truncate leading-none group-hover:text-[var(--accent-primary)] transition-colors">{{ userDisplayName }}</div>
              <div class="text-[9px] text-[var(--text-muted)] font-mono truncate mt-0.5">{{ userRoleDisplay }}</div>
            </div>
          </button>

          <!-- Logout Button -->
          <button
            class="pos-btn bg-rose-500/10 text-rose-500 hover:bg-rose-500/20 border border-rose-500/20 text-xs px-2.5 py-1.5 rounded-xl font-bold transition-all flex items-center space-x-1"
            @click="$emit('logout')"
            title="Keluar Akun"
          >
            <svg class="w-3.5 h-3.5 stroke-current fill-none stroke-2 shrink-0" viewBox="0 0 24 24">
              <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
              <polyline points="16 17 21 12 16 7"></polyline>
              <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
            <span class="hidden sm:inline text-[11px]">Keluar</span>
          </button>
        </div>
      </header>

      <!-- DYNAMIC PAGE BODY -->
      <main
        class="flex-1 p-2 sm:p-3 md:p-4 w-full max-w-full min-h-0 flex flex-col overflow-y-auto safe-bottom pb-4 sm:pb-4"
        :class="activeRoute === '/pos' ? 'lg:overflow-hidden' : 'overflow-y-auto'"
      >
        <slot :schema="pageSchema" :locale="currentLocale" />
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';

import { apiFetch } from '@/Services/PosClientAdapter.js';

const props = defineProps({
  activeRoute: { type: String, default: '/pos' }
});

const emit = defineEmits(['navigate', 'logout']);

const isSidebarOpenDesktop = ref(true);
const isSidebarOpenMobile = ref(false);
const openAccordionTitle = ref('');
const themeMode = ref(localStorage.getItem('pos_theme') || 'light');

const authUser = ref({});
const userPermissions = ref([]);

async function loadMyPermissions(roleCode) {
  try {
    const res = await apiFetch(`/api/rbac/my-permissions?role=${encodeURIComponent(roleCode)}`);
    const json = await res.json();
    if (json.success || json.status === 'success') {
      userPermissions.value = json.permissions || json.data || [];
    }
  } catch (e) {
    console.warn('Error fetching user permissions:', e);
  }
}

onMounted(() => {
  const savedUser = localStorage.getItem('auth_user');
  if (savedUser) {
    authUser.value = JSON.parse(savedUser);
    loadMyPermissions(authUser.value.role || 'CASHIER');
  }
  syncActiveAccordionWithRoute(props.activeRoute);
});

const userDisplayName = computed(() => authUser.value.name || 'Master Administrator');
const userRoleDisplay = computed(() => authUser.value.role || 'SUPER_ADMIN_MASTER');
const currentOutletDisplay = computed(() => authUser.value.outlet_name || 'Outlet Utama Jakarta (HQ Pusat)');

const menuGroups = [
  {
    title: 'Operasional POS',
    svg: '<svg class="w-4 h-4 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>',
    children: [
      {
        title: 'Terminal Kasir',
        route: '/pos',
        permKey: 'pos.access',
        svg: '<svg class="w-3.5 h-3.5 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>'
      },
      {
        title: 'Riwayat Transaksi',
        route: '/transactions',
        permKey: 'pos.view_history',
        svg: '<svg class="w-3.5 h-3.5 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>'
      },
    ]
  },
  {
    title: 'Inventaris & Produk',
    svg: '<svg class="w-4 h-4 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>',
    children: [
      {
        title: 'Katalog Produk (SKU)',
        route: '/inventory',
        permKey: 'inventory.manage_sku',
        svg: '<svg class="w-3.5 h-3.5 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>'
      },
      {
        title: 'Kategori Produk',
        route: '/categories',
        permKey: 'inventory.manage_categories',
        svg: '<svg class="w-3.5 h-3.5 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><circle cx="7" cy="7" r="1.5"></circle></svg>'
      },
      {
        title: 'Kelola Stok & Mutasi',
        route: '/stock',
        permKey: 'inventory.inbound_stock',
        svg: '<svg class="w-3.5 h-3.5 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>'
      },
    ]
  },
  {
    title: 'Manajemen Toko',
    svg: '<svg class="w-4 h-4 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>',
    children: [
      {
        title: 'Kelola Cabang',
        route: '/outlets',
        permKey: 'store.manage_outlets',
        svg: '<svg class="w-3.5 h-3.5 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>'
      },
      {
        title: 'Kelola Pengguna',
        route: '/users',
        permKey: 'store.manage_users',
        svg: '<svg class="w-3.5 h-3.5 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>'
      },
      {
        title: 'Hak Akses (RBAC)',
        route: '/rbac',
        permKey: 'store.manage_rbac',
        svg: '<svg class="w-3.5 h-3.5 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>'
      },
      {
        title: 'Pusat Kendali Master',
        route: '/master-control',
        permKey: 'store.manage_rbac',
        svg: '<svg class="w-3.5 h-3.5 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>'
      },
    ]
  },
  {
    title: 'Finansial & Ledger',
    svg: '<svg class="w-4 h-4 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>',
    children: [
      {
        title: 'Jurnal Umum (Double-Entry)',
        route: '/finance/journals',
        permKey: 'finance.view_journals',
        svg: '<svg class="w-3.5 h-3.5 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>'
      },
      {
        title: 'Neraca & Laba Rugi',
        route: '/finance/reports',
        permKey: 'finance.view_reports',
        svg: '<svg class="w-3.5 h-3.5 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>'
      },
      {
        title: 'Analitik Cabang',
        route: '/analytics/outlets',
        permKey: 'finance.view_profit',
        svg: '<svg class="w-3.5 h-3.5 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>'
      },
      {
        title: 'Analitik Produk',
        route: '/analytics/products',
        permKey: 'finance.view_profit',
        svg: '<svg class="w-3.5 h-3.5 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>'
      },
      {
        title: 'Log Audit Sistem',
        route: '/audit-logs',
        permKey: 'store.audit_logs',
        svg: '<svg class="w-3.5 h-3.5 stroke-current fill-none stroke-2" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>'
      }
    ]
  }
];

// Filter menu yang hanya boleh diakses sesuai RBAC Matrix
const visibleMenuGroups = computed(() => {
  const role = authUser.value.role || 'SUPER_ADMIN_MASTER';
  // Super admin master memiliki akses ke semua menu
  if (role === 'SUPER_ADMIN_MASTER') return menuGroups;

  return menuGroups.map(group => {
    const allowedChildren = group.children ? group.children.filter(child => {
      if (!child.permKey) return true;
      return userPermissions.value.includes(child.permKey);
    }) : [];

    return {
      ...group,
      children: allowedChildren
    };
  }).filter(group => group.children && group.children.length > 0);
});

// Auto sinkronisasi kategori yang terbuka dengan rute aktif
function syncActiveAccordionWithRoute(currentRoute) {
  for (const group of visibleMenuGroups.value) {
    if (group.children && group.children.some(sub => sub.route === currentRoute)) {
      openAccordionTitle.value = group.title;
      return;
    }
  }
}

function isGroupActive(menu) { return menu.children.some(sub => sub.route === props.activeRoute); }
function handleAccordionToggle(menu) {
  if (!isSidebarOpenDesktop.value && !isSidebarOpenMobile.value) {
    if (menu.children && menu.children.length > 0) handleNavigate(menu.children[0].route);
    return;
  }
  openAccordionTitle.value = (openAccordionTitle.value === menu.title) ? '' : menu.title;
}
function handleNavigate(route) { emit('navigate', route); isSidebarOpenMobile.value = false; syncActiveAccordionWithRoute(route); }
function toggleTheme() {
  themeMode.value = themeMode.value === 'dark' ? 'light' : 'dark';
  document.documentElement.setAttribute('data-theme', themeMode.value);
  localStorage.setItem('pos_theme', themeMode.value);
}

onMounted(() => {
  document.documentElement.setAttribute('data-theme', themeMode.value);
});
</script>
