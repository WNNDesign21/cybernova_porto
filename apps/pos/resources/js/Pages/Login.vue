<template>
  <div class="min-h-screen flex items-center justify-center p-4 sm:p-6 bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-slate-100 relative overflow-hidden">
    <!-- CyberNova Official Brand Watermark Background (20% Opacity) -->
    <div class="fixed inset-0 pointer-events-none z-0 flex items-center justify-center overflow-hidden">
      <img src="/iconcbrn.png" alt="" class="w-[500px] max-w-[85vw] h-auto object-contain opacity-20 filter blur-[0.3px] select-none">
    </div>

    <!-- Ambient Glow FX -->
    <div class="absolute -top-32 -right-32 w-96 h-96 bg-cyan-500/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-32 -left-32 w-96 h-96 bg-indigo-500/15 rounded-full blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-lg bg-slate-900/90 border border-slate-800 rounded-3xl p-6 sm:p-10 shadow-2xl backdrop-blur-xl relative z-10 space-y-6">
      <!-- Brand Logo / Header -->
      <div class="text-center space-y-2">
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl overflow-hidden p-1 bg-slate-900 border border-slate-700/80 shadow-xl shadow-cyan-500/20 mb-2 transform hover:scale-105 transition-all">
          <img src="/iconcbrn.png" alt="CyberNova POS Logo" class="w-full h-full object-contain">
        </div>
        <h2 class="text-2xl font-black text-white tracking-tight uppercase">CYBERNOVA POS</h2>
        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-cyan-500/10 border border-cyan-500/20 text-[10px] font-black text-cyan-400 tracking-wider uppercase">
          <span class="w-1.5 h-1.5 rounded-full bg-cyan-400 animate-pulse"></span>
          <span>Smart Konter HP &amp; Financial Engine (Sandbox)</span>
        </div>
      </div>

      <!-- STEP 1: Real Official Google SSO Client Button -->
      <div v-if="step === 'sso'" class="space-y-4 pt-2">
        <p class="text-center text-xs font-semibold text-slate-300 leading-relaxed">
          Login dengan akun Google Anda untuk mencoba sistem
        </p>

        <!-- Official Google Button Container (Native Google GSI) -->
        <div id="google-btn-container-pos" class="flex justify-center my-3"></div>
      </div>

      <!-- STEP 2: RBAC Role & Outlet Selector Modal (Pilihan Peran & Cabang) -->
      <div v-else-if="step === 'role-select'" class="space-y-5 animate-in fade-in zoom-in-95 duration-200">
        <div class="border-b border-slate-800 pb-3">
          <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-cyan-400 uppercase tracking-widest">Langkah 2: Pilih Peran &amp; Akses</span>
            <span class="text-[10px] text-slate-400 font-mono">{{ guestUser.email }}</span>
          </div>
          <h3 class="text-lg font-black text-white mt-1">Pilih Peran Pengguna (RBAC)</h3>
          <p class="text-[11px] text-slate-400">Menu dan hak akses navigasi akan disesuaikan otomatis dengan peran yang Anda pilih:</p>
        </div>

        <!-- Role Options Grid -->
        <div class="space-y-2.5 max-h-64 overflow-y-auto pr-1">
          <div
            v-for="role in ROLE_DEFINITIONS"
            :key="role.role_code"
            @click="selectedRole = role.role_code"
            :class="[
              'p-3.5 rounded-2xl border transition-all cursor-pointer flex items-start gap-3',
              selectedRole === role.role_code
                ? 'bg-blue-600/20 border-cyan-400 shadow-lg shadow-cyan-500/10'
                : 'bg-slate-800/50 border-slate-700/70 hover:bg-slate-800 hover:border-slate-600'
            ]"
          >
            <div class="text-2xl pt-0.5">{{ role.icon }}</div>
            <div class="flex-1">
              <div class="flex items-center justify-between">
                <span class="font-extrabold text-xs text-white">{{ role.role_name }}</span>
                <span class="text-[9px] font-black px-2 py-0.5 rounded-full" :class="role.badge_color">{{ role.role_code }}</span>
              </div>
              <p class="text-[10px] text-slate-400 mt-1 leading-snug">{{ role.description }}</p>
            </div>
          </div>
        </div>

        <!-- Outlet Assignment -->
        <div>
          <label class="block text-[11px] font-black text-slate-400 uppercase tracking-wider mb-1.5">Penugasan Cabang / Outlet</label>
          <select
            v-model="selectedOutlet"
            class="w-full px-3.5 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-xs font-bold text-white focus:outline-none focus:border-cyan-500 cursor-pointer"
          >
            <option v-for="out in MASTER_OUTLETS" :key="out.id" :value="out.id">
              🏢 {{ out.name }} ({{ out.city }})
            </option>
          </select>
        </div>

        <!-- Action Buttons -->
        <div class="flex items-center gap-3 pt-2">
          <button
            type="button"
            @click="step = 'sso'"
            class="w-1/3 py-3 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 font-extrabold text-xs transition-all cursor-pointer"
          >
            Kembali
          </button>
          <button
            type="button"
            @click="completeLoginWithRole"
            class="w-2/3 py-3 rounded-xl bg-gradient-to-r from-blue-600 to-cyan-500 hover:from-blue-500 hover:to-cyan-400 text-white font-black text-xs uppercase tracking-wider shadow-lg shadow-cyan-500/20 active:scale-95 transition-all cursor-pointer flex items-center justify-center gap-2"
          >
            <span>Masuk Terminal POS</span>
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
          </button>
        </div>
      </div>

      <!-- Google Official SSO Account Chooser Fallback Dialog -->
      <div v-if="showGoogleModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white text-slate-800 w-full max-w-sm rounded-3xl p-6 shadow-2xl border border-slate-100 space-y-4 animate-in fade-in zoom-in-95 duration-200">
          <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div class="flex items-center gap-2.5">
              <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
              </svg>
              <span class="font-extrabold text-xs text-slate-800">Pilih Akun Google Anda</span>
            </div>
            <button @click="showGoogleModal = false" type="button" class="w-7 h-7 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 font-bold text-xs flex items-center justify-center transition-all cursor-pointer">✕</button>
          </div>

          <div class="space-y-3">
            <div>
              <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Nama Profil Google</label>
              <input v-model="guestUser.name" type="text" placeholder="Nama Lengkap Google" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-900 focus:outline-none focus:border-blue-500">
            </div>
            <div>
              <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Alamat Email Google (Gmail)</label>
              <input v-model="guestUser.email" type="email" placeholder="email@gmail.com" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-900 focus:outline-none focus:border-blue-500">
            </div>
            <button
              type="button"
              @click="proceedToRoleSelect"
              class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider transition-all shadow-md active:scale-95 cursor-pointer mt-2"
            >
              Lanjutkan ke Pemilihan Role &rarr;
            </button>
          </div>
        </div>
      </div>

      <div class="text-center text-[10px] font-semibold text-slate-500 border-t border-slate-800 pt-4 uppercase tracking-wider">
        &copy; 2026 CyberNova Dev &bull; Pure Google SSO &amp; Dynamic RBAC Matrix
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { MASTER_OUTLETS, ROLE_DEFINITIONS, initPosSandboxData } from '@/Services/PosSandboxData';

const emit = defineEmits(['logged-in']);

const GOOGLE_CLIENT_ID = "605780612178-ehe939mgd5sltc701sh3796pjquar40p.apps.googleusercontent.com";

const step = ref('sso');
const showGoogleModal = ref(false);
const selectedRole = ref('SUPER_ADMIN_MASTER');
const selectedOutlet = ref('OUT-JKT-PST');

const guestUser = ref({
  name: 'WNN Nurrahmansyah',
  email: 'WNNurrahmansyah21@gmail.com',
  avatar: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150&auto=format&fit=crop&q=80'
});

// 🚀 Google Official Identity Services (GSI)
function initGoogleIdentity() {
  if (typeof google !== 'undefined' && google.accounts && google.accounts.id) {
    try {
      google.accounts.id.initialize({
        client_id: GOOGLE_CLIENT_ID,
        callback: handleGoogleCredentialResponse,
        auto_select: false,
        cancel_on_tap_outside: true
      });

      const container = document.getElementById('google-btn-container-pos');
      if (container) {
        google.accounts.id.renderButton(container, {
          type: 'standard',
          theme: 'filled_blue',
          size: 'large',
          text: 'continue_with',
          shape: 'pill',
          width: '320',
          logo_alignment: 'left'
        });
      }

      google.accounts.id.prompt();
    } catch (e) {
      console.warn('Google GSI init error:', e);
    }
  }
}

function handleGoogleCredentialResponse(response) {
  if (response && response.credential) {
    try {
      const base64Url = response.credential.split('.')[1];
      const base64 = base64Url.replace(/-/g, '+').replace(/_/g, '/');
      const jsonPayload = decodeURIComponent(atob(base64).split('').map(function(c) {
        return '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2);
      }).join(''));

      const googleUser = JSON.parse(jsonPayload);
      guestUser.value.name = googleUser.name || googleUser.given_name || 'Pengguna Google';
      guestUser.value.email = googleUser.email || 'google_user@gmail.com';
      guestUser.value.avatar = googleUser.picture || guestUser.value.avatar;

      step.value = 'role-select';
    } catch(e) {
      console.error('Gagal decode Google JWT:', e);
    }
  }
}

function triggerRealGoogleSSO() {
  if (typeof google !== 'undefined' && google.accounts && google.accounts.oauth2) {
    const tokenClient = google.accounts.oauth2.initTokenClient({
      client_id: GOOGLE_CLIENT_ID,
      scope: "email profile openid",
      callback: (tokenResponse) => {
        if (tokenResponse && tokenResponse.access_token) {
          fetch('https://www.googleapis.com/oauth2/v3/userinfo', {
            headers: { 'Authorization': `Bearer ${tokenResponse.access_token}` }
          })
          .then(res => res.json())
          .then(userInfo => {
            guestUser.value.name = userInfo.name || 'Pengguna Google';
            guestUser.value.email = userInfo.email || 'google_user@gmail.com';
            guestUser.value.avatar = userInfo.picture || guestUser.value.avatar;
            step.value = 'role-select';
          })
          .catch(err => {
            console.error('Fetch Google UserInfo err:', err);
            showGoogleModal.value = true;
          });
        }
      }
    });
    tokenClient.requestAccessToken({ prompt: 'select_account' });
  } else if (typeof google !== 'undefined' && google.accounts && google.accounts.id) {
    google.accounts.id.prompt();
  } else {
    showGoogleModal.value = true;
  }
}

function proceedToRoleSelect() {
  if (!guestUser.value.name) guestUser.value.name = 'WNN Nurrahmansyah';
  if (!guestUser.value.email) guestUser.value.email = 'WNNurrahmansyah21@gmail.com';
  showGoogleModal.value = false;
  step.value = 'role-select';
}

function completeLoginWithRole() {
  initPosSandboxData();

  const roleObj = ROLE_DEFINITIONS.find(r => r.role_code === selectedRole.value) || ROLE_DEFINITIONS[0];
  const outletObj = MASTER_OUTLETS.find(o => o.id === selectedOutlet.value) || MASTER_OUTLETS[0];

  const authPayload = {
    id: 'sso_' + Date.now(),
    username: guestUser.value.email.split('@')[0],
    name: guestUser.value.name,
    email: guestUser.value.email,
    avatar: guestUser.value.avatar,
    role: roleObj.role_code,
    role_name: roleObj.role_name,
    outlet_id: outletObj.id,
    outlet_name: outletObj.name,
    allowed_routes: roleObj.allowed_routes,
    login_time: Date.now()
  };

  localStorage.setItem('auth_user', JSON.stringify(authPayload));
  localStorage.setItem('pos_last_activity', Date.now().toString());

  // Kirim Sentinel Telemetry Audit Log ke Sentinel Engine
  try {
    fetch('/api/sentinel/audit', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        action: 'LOGIN_SSO',
        model: 'Authentication',
        summary: `Pengguna "${authPayload.name}" (${authPayload.email}) login ke POS sebagai [${roleObj.role_name}] di cabang [${outletObj.name}]`,
        user: {
          id: authPayload.id,
          name: authPayload.name,
          email: authPayload.email,
          role: roleObj.role_name,
          provider: 'Google SSO Official'
        },
        changes: {
          role: roleObj.role_code,
          outlet: outletObj.name,
          allowed_routes_count: roleObj.allowed_routes.length
        }
      })
    }).catch(() => {});
  } catch (e) {}

  emit('logged-in', authPayload);
}

onMounted(() => {
  setTimeout(initGoogleIdentity, 500);
  
  // Auto kirim telemetri kunjungan halaman Login POS
  try {
    fetch('/api/sentinel/page-hit', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        path: '/login',
        user: null
      })
    }).catch(() => {});
  } catch (e) {}
});
</script>
