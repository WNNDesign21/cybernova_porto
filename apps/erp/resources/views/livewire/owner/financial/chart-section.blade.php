<!-- Main Charts Section -->
<div class="grid grid-cols-1 gap-6">
    <!-- Trend Chart -->
    <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
        <div class="flex justify-between items-center mb-4">
            <div>
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-widest">Tren Aliran Finansial</h3>
                <p class="text-[10px] text-slate-400 font-semibold mt-0.5">Grafik visual komparasi Omzet vs Biaya Operasional</p>
            </div>
            <div class="flex gap-2">
                <span class="text-[10px] font-black text-emerald-600 bg-emerald-50 px-2.5 py-1 rounded-xl">MoM: {{ $momGrowth }}%</span>
                <span class="text-[10px] font-black text-blue-600 bg-blue-50 px-2.5 py-1 rounded-xl">YoY: {{ $yoyGrowth }}%</span>
            </div>
        </div>
        <div wire:ignore>
            <div id="trend-chart-container" class="w-full h-[220px]"></div>
        </div>
    </div>
</div>

<!-- Forecasting & Expense Breakdown Row -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <!-- Forecast Widget -->
    <div class="bg-slate-900 text-white p-6 rounded-3xl shadow-sm flex flex-col justify-between lg:col-span-1 border border-slate-800">
        <div>
            <span class="text-[9px] font-black uppercase text-slate-400 tracking-wider block">Proyeksi Akhir Bulan</span>
            @if($revenueForecast > 0)
                <span class="text-xl font-black text-emerald-400 mt-1 block">Rp {{ number_format($revenueForecast, 0, ',', '.') }}</span>
                <span class="text-[8px] text-slate-400 font-medium block mt-2">Berdasarkan data historis penjualan harian.</span>
            @else
                <span class="text-xl font-black text-emerald-400 mt-1 block">Data Final</span>
                <span class="text-[8px] text-slate-400 font-medium block mt-2">Data bulan lampau telah selesai diproses.</span>
            @endif
        </div>
        <div class="mt-4 pt-4 border-t border-slate-800 flex justify-between items-center">
            <span class="text-[9px] font-black text-slate-400 uppercase tracking-wider">Selisih Target</span>
            <span class="text-xs font-black text-rose-400">Rp {{ number_format(max(0, $targetAmount - ($revenueForecast ?: $totalRevenue)), 0, ',', '.') }}</span>
        </div>
    </div>

    <!-- Expense Composition -->
    <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 flex items-center justify-between lg:col-span-1">
        <div class="flex-1">
            <h3 class="text-xs font-black text-slate-800 uppercase tracking-widest">Komposisi Beban</h3>
            <p class="text-[9px] font-semibold text-slate-400 mt-0.5">Gaji vs Biaya Operasional</p>
            <div class="text-lg font-black text-slate-800 mt-4">{{ $profitMargin }}% <span class="text-[9px] text-slate-400 font-bold">NPM</span></div>
        </div>
        <div wire:ignore class="w-[120px] h-[130px] flex-shrink-0">
            <div id="pie-chart-container"></div>
        </div>
    </div>

    <!-- Top Expense Eaters -->
    <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 lg:col-span-1">
        <h3 class="text-xs font-black text-slate-800 uppercase tracking-widest mb-4">Pengeluaran Terbesar</h3>
        <div class="space-y-3">
            @forelse($topExpenses as $exp)
            <div class="space-y-1">
                <div class="flex justify-between text-[10px] font-bold">
                    <span class="capitalize text-slate-500 truncate max-w-[120px]">{{ str_replace('_', ' ', $exp->category_id) }}</span>
                    <span class="text-slate-700">Rp {{ number_format($exp->total, 0, ',', '.') }}</span>
                </div>
                <div class="w-full h-1 bg-slate-100 rounded-full overflow-hidden">
                    <div class="bg-slate-400 h-full rounded-full transition-all duration-1000" style="width: {{ $totalExpenses > 0 ? ($exp->total / $totalExpenses) * 100 : 0 }}%"></div>
                </div>
            </div>
            @empty
            <div class="text-center py-6 text-[10px] text-slate-400 font-bold">Belum ada pengeluaran.</div>
            @endforelse
        </div>
    </div>
</div>
