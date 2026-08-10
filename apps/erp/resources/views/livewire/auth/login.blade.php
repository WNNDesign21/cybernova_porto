<div class="min-h-screen flex items-center justify-center p-4 sm:p-6 bg-slate-900 text-slate-100">
    <div class="w-full max-w-md bg-slate-800/90 border border-slate-700/80 rounded-3xl p-8 shadow-2xl backdrop-blur-md">
        
        <!-- Header Logo -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-gradient-to-tr from-blue-600 to-cyan-400 text-white font-black text-2xl shadow-lg shadow-blue-500/30 mb-4">
                MS
            </div>
            <h2 class="text-2xl font-extrabold text-white tracking-tight">PT. Mitra Subur Berkah</h2>
            <p class="text-xs font-mono text-cyan-400 mt-1 uppercase tracking-widest">Enterprise Core ERP v7.0 (Interactive Sandbox Demo)</p>
        </div>

        <!-- Quick Demo Role Switcher -->
        <div class="mb-8 p-4 rounded-2xl bg-slate-950/60 border border-cyan-500/30">
            <span class="text-[11px] font-mono text-cyan-400 uppercase tracking-wider block mb-3 font-semibold text-center">
                ⚡ Quick Demo Login (Tanpa Password)
            </span>
            <div class="grid grid-cols-3 gap-2">
                <button wire:click="loginAsRole('owner')" class="py-2.5 px-2 rounded-xl bg-blue-600/20 border border-blue-500/40 text-blue-300 hover:bg-blue-600 hover:text-white transition-all text-xs font-bold text-center">
                    👑 Owner
                </button>
                <button wire:click="loginAsRole('manager')" class="py-2.5 px-2 rounded-xl bg-emerald-600/20 border border-emerald-500/40 text-emerald-300 hover:bg-emerald-600 hover:text-white transition-all text-xs font-bold text-center">
                    👔 Manager
                </button>
                <button wire:click="loginAsRole('employee')" class="py-2.5 px-2 rounded-xl bg-purple-600/20 border border-purple-500/40 text-purple-300 hover:bg-purple-600 hover:text-white transition-all text-xs font-bold text-center">
                    👷 Karyawan
                </button>
            </div>
        </div>

        <!-- Manual Login Form -->
        <form wire:submit.prevent="login" class="space-y-5">
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Email Address</label>
                <input wire:model="email" type="email" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-400 transition-colors text-sm" placeholder="email@example.com">
                @error('email') <span class="text-red-400 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Password</label>
                <input wire:model="password" type="password" class="w-full px-4 py-3 rounded-xl bg-slate-900 border border-slate-700 text-white focus:outline-none focus:border-cyan-400 transition-colors text-sm" placeholder="••••••••">
                @error('password') <span class="text-red-400 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <button type="submit" class="w-full py-3.5 rounded-xl bg-gradient-to-r from-blue-600 to-cyan-500 text-white font-bold text-sm shadow-lg shadow-blue-500/25 hover:opacity-95 transition-all">
                Masuk Sistem
            </button>
        </form>

        <div class="mt-8 text-center text-xs text-slate-500 border-t border-slate-800 pt-4">
            &copy; 2026 PT. Mitra Subur Berkah. Live Sandbox Environment.
        </div>
    </div>
</div>
