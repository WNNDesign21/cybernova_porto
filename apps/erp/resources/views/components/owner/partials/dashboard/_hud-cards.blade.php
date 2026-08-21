{{-- Partial: Global HUD Cards (Revenue, Expense, Net Profit, Outlet Health) --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    {{-- Revenue (Omset Penjualan) Card --}}
    <div wire:click="$toggle('showLabaDetail')" class="bg-white p-5 rounded-2xl border border-slate-200 border-l-4 border-l-blue-600 shadow-md hover:shadow-lg hover:border-blue-400 transition-all cursor-pointer group">
        <h3 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 group-hover:text-blue-500 transition-colors">Omset Penjualan {{ $period === 'monthly' ? 'Periode Bulan Ini' : ($period === 'yearly' ? 'Periode Tahun Ini' : ($period === 'date' ? 'Periode Hari Ini' : 'Periode Keseluruhan')) }}</h3>
        <div class="text-xl font-black text-slate-900">Rp {{ number_format($globalRevenue, 0, ',', '.') }}</div>
        <div class="text-[10px] text-blue-500 font-bold mt-1 flex items-center gap-1">
            <span>Klik untuk detail</span>
            <svg class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
        </div>
    </div>

    {{-- Target Card --}}
    <div class="bg-white p-5 rounded-2xl border border-slate-200 border-l-4 border-l-purple-500 shadow-md hover:shadow-lg transition-all">
        <h3 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2">Target {{ $period === 'monthly' ? 'Periode Bulan Ini' : ($period === 'yearly' ? 'Periode Tahun Ini' : ($period === 'date' ? 'Periode Hari Ini' : 'Periode Keseluruhan')) }}</h3>
        <div class="text-xl font-black text-slate-900">Rp {{ number_format($targetPeriod, 0, ',', '.') }}</div>
        <div class="text-[10px] text-purple-500 font-bold mt-1">Target Omset Cabang</div>
    </div>

    {{-- Selisih Target Card --}}
    <div class="bg-white p-5 rounded-2xl border border-slate-200 border-l-4 {{ ($globalRevenue - $targetPeriod) >= 0 ? 'border-l-emerald-500' : 'border-l-red-500' }} shadow-md hover:shadow-lg transition-all">
        @php 
            $selisihTarget = $globalRevenue - $targetPeriod; 
            $targetPct = $targetPeriod > 0 ? round(($globalRevenue / $targetPeriod) * 100) : 0;
        @endphp
        <h3 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2">Selisih Target {{ $period === 'monthly' ? 'Periode Bulan Ini' : ($period === 'yearly' ? 'Periode Tahun Ini' : ($period === 'date' ? 'Periode Hari Ini' : 'Periode Keseluruhan')) }}</h3>
        <div class="text-xl font-black {{ $selisihTarget >= 0 ? 'text-emerald-700' : 'text-red-600' }}">
            {{ $selisihTarget < 0 ? '-' : '' }}Rp {{ number_format(abs($selisihTarget), 0, ',', '.') }}
        </div>
        <div class="flex items-center gap-2 mt-1">
            <span class="text-[10px] font-extrabold {{ $selisihTarget >= 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }} px-2 py-0.5 rounded">
                {{ $targetPct }}% Tercapai
            </span>
        </div>
    </div>

    {{-- Network Health Card --}}
    <div class="bg-white p-5 rounded-2xl border border-slate-200 border-l-4 border-l-amber-500 shadow-md hover:shadow-lg transition-all">
        <h3 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2">Outlet Health</h3>
        <div class="text-xl font-black text-slate-900">{{ $activeOutletsCount }} <span class="text-xs font-semibold text-slate-400">Nodes</span></div>
        <div class="flex gap-2 mt-1">
            <span class="text-[10px] font-bold text-emerald-500">{{ $outlets->where('status', 'active')->count() }} UP</span>
            <span class="text-[10px] font-bold text-amber-500">{{ $outlets->where('status', 'under_construction')->count() }} DEV</span>
        </div>
    </div>
</div>

{{-- Detail Omset Penjualan Modal --}}
@if($showLabaDetail)
<div class="fixed inset-0 z-[60] overflow-y-auto flex items-start sm:items-center justify-center p-4" x-data x-init="document.body.style.overflow = ''">
    <!-- Backdrop -->
    <div class="fixed inset-0 bg-slate-950/45 backdrop-blur-sm transition-opacity animate-in fade-in duration-200" wire:click="$set('showLabaDetail', false)" x-on:click="document.body.style.overflow = ''"></div>

    <!-- Modal Wrapper -->
    <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-md my-auto overflow-hidden flex flex-col transform transition-all animate-in fade-in zoom-in-95 duration-200">
        <!-- Header -->
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-black text-slate-800 tracking-tight">Detail Omset Penjualan</h3>
                <p class="text-xs font-bold text-slate-400 mt-0.5">Rincian Omset Penjualan periode {{ $period === 'monthly' ? 'Bulan Ini' : ($period === 'yearly' ? 'Tahun Ini' : ($period === 'date' ? 'Hari Ini' : 'Keseluruhan')) }}</p>
            </div>
            <button type="button" wire:click="$set('showLabaDetail', false)" x-on:click="document.body.style.overflow = ''" class="text-slate-400 hover:text-slate-600 bg-slate-50 hover:bg-slate-100 p-2 rounded-xl transition-all cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <!-- Body Content -->
        <div class="p-6 space-y-4 overflow-y-auto max-h-[70vh]">
            <!-- IPOS -->
            <div class="flex justify-between items-center bg-slate-50 p-4 rounded-2xl border border-slate-100">
                <div>
                    <span class="block text-xs font-black text-slate-500 uppercase tracking-wider">Omset IPOS</span>
                </div>
                <div class="text-sm font-black text-slate-800">
                    Rp {{ number_format($omsetIpos, 0, ',', '.') }}
                </div>
            </div>

            <!-- OTOMAX -->
            <div class="flex justify-between items-center bg-slate-50 p-4 rounded-2xl border border-slate-100">
                <div>
                    <span class="block text-xs font-black text-slate-500 uppercase tracking-wider">Omset OTOMAX</span>
                </div>
                <div class="text-sm font-black text-slate-800">
                    Rp {{ number_format($omsetOtomax, 0, ',', '.') }}
                </div>
            </div>

            <!-- TARIK TUNAI -->
            <div class="flex justify-between items-center bg-slate-50 p-4 rounded-2xl border border-slate-100">
                <div>
                    <span class="block text-xs font-black text-slate-500 uppercase tracking-wider">Omset TARIK TUNAI</span>
                </div>
                <div class="text-sm font-black text-slate-800">
                    Rp {{ number_format($omsetTarikTunai, 0, ',', '.') }}
                </div>
            </div>

            <!-- Total -->
            <div class="flex justify-between items-center bg-blue-50/50 p-4 rounded-2xl border border-blue-100 mt-2">
                <div>
                    <span class="block text-xs font-black text-blue-700 uppercase tracking-wider">Total Rincian Omset</span>
                </div>
                <div class="text-base font-black text-blue-800">
                    Rp {{ number_format($totalOmsetDetail, 0, ',', '.') }}
                </div>
            </div>
        </div>

        <!-- Footer Action Buttons -->
        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex items-center justify-end">
            <button type="button" wire:click="$set('showLabaDetail', false)" x-on:click="document.body.style.overflow = ''"
                    class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold transition-all cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>
@endif
