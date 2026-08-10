<!-- Core Financial metrics: exactly 5 cards horizontally -->
<div class="grid gap-4" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem;">
    <!-- 1. Total Laba Card (Moved to Left) -->
    <div x-data="{ showDetail: false }" @click.stop="showDetail = !showDetail" class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/30 flex flex-col justify-between hover:shadow-md hover:border-slate-200/50 hover:scale-[1.02] active:scale-[0.98] cursor-pointer transition-all duration-300 relative overflow-hidden group">
        <div class="absolute inset-0 bg-gradient-to-br from-emerald-500/5 to-cyan-500/5 opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none"></div>
        <div class="flex justify-between items-start z-10">
            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Laba Kotor</span>
            <span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-emerald-50 text-emerald-600 border border-emerald-100 transition-all duration-300" x-text="showDetail ? 'Tutup' : 'Detail'">
                Detail
            </span>
        </div>
        <div class="mt-4 z-10" x-show="!showDetail" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100">
            <span class="text-2xl font-black text-emerald-600 tracking-tight">Rp {{ number_format($totalLaba, 0, ',', '.') }}</span>
            <span class="text-[9px] text-slate-400 font-bold block mt-1">Gabungan Otomax, IPOS, Tarik Tunai & Lainnya</span>
        </div>
        <div class="mt-2 space-y-1 z-10" x-show="showDetail" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100" style="display: none;">
            <div class="flex justify-between items-center text-[10px] font-bold border-b border-slate-50 pb-0.5">
                <span class="text-slate-400">Laba Otomax</span>
                <span class="text-cyan-600 font-extrabold">Rp {{ number_format($labaOtomax, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between items-center text-[10px] font-bold border-b border-slate-50 pb-0.5">
                <span class="text-slate-400">Laba Tarik Tunai</span>
                <span class="text-indigo-600 font-extrabold">Rp {{ number_format($labaTarikTunai, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between items-center text-[10px] font-bold border-b border-slate-50 pb-0.5">
                <span class="text-slate-400">Laba IPOS</span>
                <span class="text-emerald-600 font-extrabold">Rp {{ number_format($labaIpos, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between items-center text-[10px] font-bold">
                <span class="text-slate-400">Laba Lain-Lain</span>
                <span class="text-amber-600 font-extrabold">Rp {{ number_format($labaLainLain ?? 0, 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <!-- 3. Beban Operasional Card -->
    <div wire:click="openModal('expense')" class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/30 flex flex-col justify-between hover:shadow-md hover:border-slate-200/50 hover:scale-[1.02] active:scale-[0.98] cursor-pointer transition-all duration-300">
        <div class="flex justify-between items-start">
            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Beban Operasional</span>
            <span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-amber-50 text-amber-600 border border-amber-100">
                Petty Cash Approved
            </span>
        </div>
        <div class="mt-4">
            <span class="text-2xl font-black text-amber-600 tracking-tight">Rp {{ number_format($opsExpenses, 0, ',', '.') }}</span>
            <span class="text-[9px] text-slate-400 font-bold block mt-1">Pengeluaran kas operasional disetujui</span>
        </div>
    </div>

    <!-- 4. Laba Bersih Card -->
    <div wire:click="openModal('net_profit')" class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/30 flex flex-col justify-between hover:shadow-md hover:border-slate-200/50 hover:scale-[1.02] active:scale-[0.98] cursor-pointer transition-all duration-300">
        <div class="flex justify-between items-start">
            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Laba Bersih</span>
            <span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-emerald-50 text-emerald-600 border border-emerald-100">
                NPM: {{ $profitMargin }}%
            </span>
        </div>
        <div class="mt-4">
            <span class="text-2xl font-black text-emerald-600 tracking-tight">Rp {{ number_format($netProfit, 0, ',', '.') }}</span>
            <span class="text-[9px] text-slate-400 font-bold block mt-1">Laba riil setelah semua beban operasional</span>
        </div>
    </div>
</div>
