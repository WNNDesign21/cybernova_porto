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

        <!-- Guest Sandbox SSO Registration / 1-Click Access -->
        <form wire:submit.prevent="loginAsSandboxGuest" class="mb-6 p-4 rounded-2xl bg-gradient-to-r from-blue-50 via-indigo-50 to-purple-50 border border-blue-200/80 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-black text-indigo-950 uppercase tracking-wider flex items-center gap-1.5">
                    <span>🚀 Akses Sandbox Demo ERP</span>
                </span>
                <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold bg-indigo-200 text-indigo-900">Data Reset On Logout</span>
            </div>
            <p class="text-[11px] text-slate-600 leading-relaxed font-medium">
                Coba seluruh modul ERP (POS Kasir, Stok, SDM, Laporan). Masukkan nama & email Anda untuk memulai sesi interaktif:
            </p>
            <div class="space-y-2">
                <input wire:model="guestName" type="text" id="guest-sso-name" placeholder="Nama Lengkap Anda (cth: Budi Santoso)" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-900 focus:outline-none focus:border-indigo-500 shadow-sm">
                @error('guestName') <span class="text-red-500 text-xs font-bold block">{{ $message }}</span> @enderror

                <input wire:model="guestEmail" type="email" id="guest-sso-email" placeholder="Email Anda (cth: budi@company.com)" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-900 focus:outline-none focus:border-indigo-500 shadow-sm">
                @error('guestEmail') <span class="text-red-500 text-xs font-bold block">{{ $message }}</span> @enderror

                <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black uppercase tracking-wider transition-all shadow-md shadow-indigo-500/20 active:scale-95 flex items-center justify-center gap-2 cursor-pointer">
                    <span>Mulai Demo Sandbox Sebagai Owner</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                </button>
            </div>
        </form>

        <div class="relative flex py-2 items-center">
            <div class="flex-grow border-t border-slate-200"></div>
            <span class="flex-shrink mx-3 text-[10px] font-extrabold text-slate-400 uppercase tracking-widest">Atau Akun Internal</span>
            <div class="flex-grow border-t border-slate-200"></div>
        </div>

        <!-- Manual Login Form -->
        <form wire:submit.prevent="login" class="space-y-4">
            <div>
                <label class="block text-xs font-bold text-slate-600 tracking-wide mb-1.5">Email Address</label>
                <input wire:model="email" type="email" class="w-full px-4 py-3 rounded-xl bg-slate-50/80 border border-slate-200 text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all text-sm font-medium shadow-inner" placeholder="demo_user1@cybernova-erp.test" autocomplete="username">
                @error('email') <span class="text-red-500 text-xs font-bold mt-1.5 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 tracking-wide mb-1.5">Password</label>
                <input wire:model="password" type="password" class="w-full px-4 py-3 rounded-xl bg-slate-50/80 border border-slate-200 text-slate-900 placeholder-slate-400 focus:outline-none focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all text-sm font-medium shadow-inner" placeholder="••••••••" autocomplete="current-password">
                @error('password') <span class="text-red-500 text-xs font-bold mt-1.5 block">{{ $message }}</span> @enderror
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-extrabold text-sm shadow-lg shadow-blue-500/25 hover:shadow-blue-500/35 active:scale-[0.99] transition-all cursor-pointer flex items-center justify-center gap-2">
                    <span>Masuk Sistem</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                </button>
            </div>
        </form>

        <div class="mt-8 text-center text-[10px] font-semibold text-slate-400 border-t border-slate-100 pt-4 uppercase tracking-wider">
            &copy; 2026 CyberNova Dev &bull; Live Sandbox Environment
        </div>
    </div>
</div>
