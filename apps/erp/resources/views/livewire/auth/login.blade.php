<div class="min-h-screen flex items-center justify-center p-4 sm:p-6 bg-gradient-to-br from-slate-100 via-blue-50/50 to-slate-100 text-slate-800 relative overflow-hidden">
    {{-- Background glowing accents --}}
    <div class="absolute -top-32 -right-32 w-96 h-96 bg-blue-400/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-32 -left-32 w-96 h-96 bg-indigo-400/15 rounded-full blur-3xl pointer-events-none"></div>

    <div class="w-full max-w-md bg-white/95 border border-white rounded-[2rem] p-8 sm:p-10 shadow-2xl shadow-slate-200/70 backdrop-blur-xl relative z-10">
        
        <!-- Header Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-slate-900 p-2 border border-slate-700/50 shadow-xl shadow-blue-500/20 mb-4 transform hover:scale-105 transition-all">
                <img src="/cybernova-icon.svg" alt="CyberNova Logo" class="w-full h-full object-contain">
            </div>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight">CyberNova Dev</h2>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 border border-blue-100/80 text-[10px] font-black text-blue-600 tracking-wider uppercase mt-2">
                <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span>
                <span>Enterprise Core ERP v7.0 (Interactive Sandbox)</span>
            </div>
        </div>

        <!-- Google SSO Interactive Login -->
        <div class="space-y-5">
            <!-- Google SSO Official Style Button -->
            <button type="button" onclick="triggerGoogleSSOLogin()" class="w-full py-4 px-5 rounded-2xl bg-white border border-slate-200 hover:border-slate-300 hover:bg-slate-50 text-slate-800 font-black text-sm shadow-lg shadow-slate-200/60 hover:shadow-xl transition-all duration-200 flex items-center justify-center gap-3 cursor-pointer active:scale-[0.99] group">
                <svg class="w-5 h-5 flex-shrink-0" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                </svg>
                <span class="tracking-tight group-hover:text-blue-600 transition-colors">Masuk dengan Akun Google</span>
            </button>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 text-center space-y-1.5">
                <span class="text-[10px] font-black text-slate-500 uppercase tracking-widest block">Google Identity API Active</span>
                <p class="text-[11px] text-slate-500 font-medium">
                    Sistem akan otomatis mendeteksi nama & email profil Google Anda untuk sesi interaktif sandbox.
                </p>
            </div>
        </div>

        <div class="mt-8 text-center text-[10px] font-semibold text-slate-400 border-t border-slate-100 pt-4 uppercase tracking-wider">
            &copy; 2026 CyberNova Dev &bull; Google SSO Demo Sandbox Environment
        </div>
    </div>
</div>
