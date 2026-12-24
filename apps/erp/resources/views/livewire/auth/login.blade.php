<div class="min-h-screen flex items-center justify-center p-4 sm:p-6 bg-gradient-to-br from-slate-100 via-blue-50/50 to-slate-100 text-slate-800 relative overflow-hidden">
    <!-- CyberNova Official Brand Watermark Background (20% Opacity) -->
    <div class="fixed inset-0 pointer-events-none z-0 flex items-center justify-center overflow-hidden">
        <img src="/iconcbrn.png" alt="" class="w-[500px] max-w-[85vw] h-auto object-contain opacity-20 filter blur-[0.3px] select-none">
    </div>

    {{-- Background glowing accents --}}
    <div class="absolute -top-32 -right-32 w-96 h-96 bg-blue-400/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-32 -left-32 w-96 h-96 bg-indigo-400/15 rounded-full blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-md bg-white/95 border border-white rounded-[2rem] p-8 sm:p-10 shadow-2xl shadow-slate-200/70 backdrop-blur-xl relative z-10">
        
        <!-- Header Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-white p-1 border border-slate-200 shadow-xl shadow-blue-500/10 mb-4 transform hover:scale-105 transition-all">
                <img src="/iconcbrn.png" alt="CyberNova Logo" class="w-full h-full object-contain">
            </div>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight">CyberNova Dev</h2>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 border border-blue-100/80 text-[10px] font-black text-blue-600 tracking-wider uppercase mt-2">
                <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span>
                <span>Enterprise Core ERP v7.0 (Interactive Sandbox)</span>
            </div>
        </div>

        <!-- Google SSO Interactive Login -->
        <div class="space-y-4">
            <p class="text-center text-xs font-semibold text-slate-600 leading-relaxed">
                Login dengan akun google anda untuk mencoba sistem
            </p>

            <!-- Direct Native Web Form Sandbox Login (100% Reliable POST Action) -->
            <form method="POST" action="/login-sandbox" class="space-y-3">
                @csrf
                <input type="hidden" name="name" value="WNN Nurrahmansyah">
                <input type="hidden" name="email" value="WNNurrahmansyah21@gmail.com">
                <button type="submit" class="w-full py-4 px-5 rounded-2xl bg-white border border-slate-200 hover:border-blue-500 hover:bg-slate-50 text-slate-800 font-black text-sm shadow-lg shadow-slate-200/60 hover:shadow-xl transition-all duration-200 flex items-center justify-center gap-3 cursor-pointer active:scale-[0.99] group">
                    <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                    </svg>
                    <span class="tracking-tight group-hover:text-blue-600 transition-colors">Masuk Sandbox dengan Akun Google</span>
                </button>
            </form>

            <!-- Official Google Render Container (Auto-rendered by Google GSI) -->
            <div id="google-btn-container" class="flex justify-center my-2"></div>

            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80 text-center">
                <p class="text-[11px] text-slate-500 font-semibold leading-relaxed">
                    Sesi sandbox terisolasi.
                </p>
            </div>
        </div>

        <!-- Google Official SSO Account Chooser Dialog / Sheet -->
        <div id="google-sso-modal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-center justify-center hidden p-4">
            <div class="bg-white w-full max-w-sm rounded-3xl p-6 sm:p-7 shadow-2xl border border-slate-100 space-y-5 animate-in fade-in zoom-in-95 duration-200">
                <!-- Google Modal Header -->
                <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                        </svg>
                        <span class="font-extrabold text-xs text-slate-800">Pilih Akun Google Anda</span>
                    </div>
                    <button type="button" onclick="closeGoogleAccountChooser()" class="w-7 h-7 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 font-bold text-xs flex items-center justify-center transition-all cursor-pointer">✕</button>
                </div>

                <!-- Form Input Akun Google -->
                <div class="space-y-3">
                    <p class="text-[11px] text-slate-600 font-medium">
                        Masukkan identitas profil Google Anda untuk melanjutkan ke demo sandbox:
                    </p>

                    <div class="space-y-2">
                        <div>
                            <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Nama Profil Google</label>
                            <input type="text" id="g-modal-name" wire:model.defer="guestName" placeholder="Nama Lengkap Google (cth: WNN Nurrahmansyah)" value="WNN Nurrahmansyah" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-900 focus:outline-none focus:bg-white focus:border-blue-500 shadow-inner">
                        </div>

                        <div>
                            <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Alamat Email Google (Gmail)</label>
                            <input type="email" id="g-modal-email" wire:model.defer="guestEmail" placeholder="WNNurrahmansyah21@gmail.com" value="WNNurrahmansyah21@gmail.com" class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-bold text-slate-900 focus:outline-none focus:bg-white focus:border-blue-500 shadow-inner">
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="button" wire:click="loginAsSandboxGuest" class="w-full py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black uppercase tracking-wider transition-all shadow-md shadow-blue-500/20 active:scale-95 flex items-center justify-center gap-2 cursor-pointer">
                            <span>Konfirmasi &amp; Masuk Sandbox</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </button>
                    </div>
                </div>

                <div class="text-center text-[10px] font-medium text-slate-400 border-t border-slate-50 pt-3">
                    Privasi Terjamin &bull; 100% Ephemeral Sandbox Session
                </div>
            </div>
        </div>

        <div class="mt-8 text-center text-[10px] font-semibold text-slate-400 border-t border-slate-100 pt-4 uppercase tracking-wider">
            &copy; 2026 CyberNova Dev &bull; Google SSO Demo Sandbox Environment
        </div>
    </div>
</div>
