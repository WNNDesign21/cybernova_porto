<!-- Download Buttons & View Mode -->
<div class="flex justify-between items-center gap-3 max-w-4xl mx-auto mb-4">
    <div>
        <h4 class="text-xs font-black text-slate-800 uppercase tracking-widest">Detail Laporan Laba Rugi (P&L)</h4>
        <p class="text-[10px] text-slate-400 font-bold">Rincian pendapatan omset, HPP, laba kotor, dan rincian beban operasional toko.</p>
    </div>
    <div class="flex gap-2">
        <button wire:click="exportExcel" class="flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs px-4 py-2 rounded-2xl shadow-sm transition-all cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            Excel
        </button>
        <button onclick="printPl()" class="flex items-center gap-2 bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs px-4 py-2 rounded-2xl shadow-sm transition-all cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Cetak / PDF
        </button>
    </div>
</div>

<!-- Corporate Detailed P&L Card -->
<div id="pl-statement-card" class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 p-8 max-w-4xl mx-auto">
    <div class="text-center pb-6 border-b border-slate-100">
        <h3 class="text-lg font-black text-slate-800 tracking-tight">LAPORAN LABA RUGI COMPREHENSIVE</h3>
        <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mt-1">CyberNova Dev</p>
        <p class="text-[10px] font-semibold text-slate-400 mt-1">
            Periode: 
            @if($period === 'date')
                {{ \Carbon\Carbon::parse($filterFromDate)->translatedFormat('d F Y') }} s.d {{ \Carbon\Carbon::parse($filterToDate)->translatedFormat('d F Y') }}
            @elseif($period === 'monthly')
                {{ \Carbon\Carbon::create(null, (int)$filterFromMonth)->translatedFormat('F') }} s.d {{ \Carbon\Carbon::create(null, (int)$filterToMonth)->translatedFormat('F') }} {{ $year }}
            @elseif($period === 'yearly')
                Tahun {{ $filterFromYear }} - {{ $filterToYear }}
            @else
                Semua Waktu
            @endif
        </p>
    </div>

    <div class="mt-6 space-y-6 text-xs text-slate-600 font-semibold">
        <!-- 1. PENDAPATAN & LABA KOTOR -->
        <div class="space-y-2">
            <div class="flex justify-between border-b border-slate-800 pb-1 text-slate-800 font-black uppercase tracking-wider text-[11px]">
                <span>1. PENDAPATAN PENJUALAN & LABA KOTOR</span>
                <span>NOMINAL</span>
            </div>
            
            {{-- IPOS --}}
            <div class="bg-slate-50/50 p-2.5 rounded-xl space-y-1">
                <div class="flex justify-between font-bold text-slate-800">
                    <span>A. PENJUALAN IPOS</span>
                    <span></span>
                </div>
                <div class="flex justify-between pl-4 text-slate-500 text-[11px]">
                    <span>Total Omset Penjualan IPOS</span>
                    <span class="font-bold text-slate-700">Rp {{ number_format($omsetIpos ?? 0, 2, ',', '.') }}</span>
                </div>
                <div class="flex justify-between pl-4 text-slate-500 text-[11px]">
                    <span>Harga Pokok Penjualan (HPP IPOS)</span>
                    <span class="font-bold text-rose-500">(Rp {{ number_format(max(0, ($omsetIpos ?? 0) - $labaIpos), 2, ',', '.') }})</span>
                </div>
                <div class="flex justify-between pl-4 font-black text-emerald-600 text-[11px] pt-0.5 border-t border-slate-200/60">
                    <span>Laba Kotor IPOS</span>
                    <span>Rp {{ number_format($labaIpos, 2, ',', '.') }}</span>
                </div>
            </div>

            {{-- OTOMAX --}}
            <div class="bg-slate-50/50 p-2.5 rounded-xl space-y-1">
                <div class="flex justify-between font-bold text-slate-800">
                    <span>B. PENJUALAN OTOMAX (PULSA/DATA)</span>
                    <span></span>
                </div>
                <div class="flex justify-between pl-4 text-slate-500 text-[11px]">
                    <span>Total Omset Otomax</span>
                    <span class="font-bold text-slate-700">Rp {{ number_format($omsetOtomax ?? 0, 2, ',', '.') }}</span>
                </div>
                <div class="flex justify-between pl-4 text-slate-500 text-[11px]">
                    <span>Harga Pokok Penjualan (HPP Otomax)</span>
                    <span class="font-bold text-rose-500">(Rp {{ number_format(max(0, ($omsetOtomax ?? 0) - $labaOtomax), 2, ',', '.') }})</span>
                </div>
                <div class="flex justify-between pl-4 font-black text-cyan-600 text-[11px] pt-0.5 border-t border-slate-200/60">
                    <span>Laba Kotor Otomax</span>
                    <span>Rp {{ number_format($labaOtomax, 2, ',', '.') }}</span>
                </div>
            </div>

            {{-- TARIK TUNAI --}}
            <div class="bg-slate-50/50 p-2.5 rounded-xl space-y-1">
                <div class="flex justify-between font-bold text-slate-800">
                    <span>C. TRANSAKSI TARIK TUNAI / CASHOUT</span>
                    <span></span>
                </div>
                <div class="flex justify-between pl-4 text-slate-500 text-[11px]">
                    <span>Total Volume Tarik Tunai</span>
                    <span class="font-bold text-slate-700">Rp {{ number_format($omsetTarikTunai ?? 0, 2, ',', '.') }}</span>
                </div>
                <div class="flex justify-between pl-4 font-black text-indigo-600 text-[11px] pt-0.5 border-t border-slate-200/60">
                    <span>Laba Kotor Tarik Tunai (Admin Fee)</span>
                    <span>Rp {{ number_format($labaTarikTunai, 2, ',', '.') }}</span>
                </div>
            </div>

            {{-- LAIN-LAIN --}}
            @if(($labaLainLain ?? 0) > 0 || count($detailedOtherIncome ?? []) > 0)
            <div class="bg-slate-50/50 p-2.5 rounded-xl space-y-1">
                <div class="flex justify-between font-bold text-slate-800 border-b border-slate-200/50 pb-1">
                    <span>D. PENDAPATAN LAIN-LAIN</span>
                    <span class="font-bold text-slate-700">Rp {{ number_format($labaLainLain ?? 0, 2, ',', '.') }}</span>
                </div>
                @foreach($detailedOtherIncome ?? [] as $inc)
                    <div class="flex justify-between pl-4 text-slate-500 text-[11px]">
                        <span>{{ $inc->category_name ?? $inc->category ?? 'Pendapatan Lain-Lain' }}</span>
                        <span class="font-bold text-emerald-600">Rp {{ number_format($inc->total, 2, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
            @endif

            {{-- TOTAL LABA KOTOR --}}
            @php
                $grandTotalGrossProfit = $labaIpos + $labaOtomax + $labaTarikTunai + ($labaLainLain ?? 0);
            @endphp
            <div class="flex justify-between font-black text-slate-900 bg-emerald-50 border border-emerald-100 p-3 rounded-2xl text-xs">
                <span>TOTAL LABA KOTOR KONSOLIDASI</span>
                <span class="text-emerald-700">Rp {{ number_format($grandTotalGrossProfit, 2, ',', '.') }}</span>
            </div>
        </div>

        <!-- 2. BEBAN OPERASIONAL RINCIAN -->
        <div class="space-y-2 pt-2">
            <div class="flex justify-between border-b border-slate-800 pb-1 text-slate-800 font-black uppercase tracking-wider text-[11px]">
                <span>2. RINCIAN BEBAN OPERASIONAL</span>
                <span>NOMINAL</span>
            </div>

            {{-- Rincian Seluruh Jenis Beban Operasional --}}
            @forelse($detailedExpenses as $exp)
                <div class="flex justify-between pl-4 py-1.5 border-b border-slate-100/60 hover:bg-slate-50/50 text-[11px]">
                    <span>
                        <strong class="text-slate-800">Beban {{ $exp->category?->name ?? str_replace('_', ' ', $exp->category_id) }}</strong>
                    </span>
                    <span class="text-rose-500 font-bold">(Rp {{ number_format($exp->total, 2, ',', '.') }})</span>
                </div>
            @empty
                <div class="text-slate-400 text-center py-4 italic font-bold">Tidak ada pengeluaran operasional pada periode ini</div>
            @endforelse

            <div class="flex justify-between font-black text-slate-900 bg-rose-50 border border-rose-100 p-3 rounded-2xl text-xs mt-2">
                <span>TOTAL BEBAN OPERASIONAL</span>
                <span class="text-rose-600">(Rp {{ number_format($operatingExpenses, 2, ',', '.') }})</span>
            </div>
        </div>

        <!-- 3. LABA BERSIH OPERASIONAL (NET PROFIT) -->
        <div class="space-y-2 pt-2">
            <div class="flex justify-between border-b-2 border-slate-900 pb-1 text-slate-900 font-black uppercase tracking-wider text-[11px]">
                <span>3. LABA BERSIH OPERASIONAL (NET PROFIT)</span>
                <span></span>
            </div>
            <div class="flex justify-between items-center font-black text-base {{ $netProfit >= 0 ? 'text-emerald-600' : 'text-rose-500' }} bg-slate-900 text-white p-4 rounded-2xl shadow-sm">
                <div class="flex flex-col">
                    <span class="text-xs uppercase tracking-wider text-slate-300">LABA BERSIH OPERASIONAL BERSIH</span>
                    <span class="text-[9px] text-slate-400 font-normal">Sudah memperhitungkan Laba Kotor Penjualan minus Seluruh Beban Operasional</span>
                </div>
                <span class="text-lg text-emerald-400 font-black">Rp {{ number_format($netProfit, 2, ',', '.') }}</span>
            </div>
        </div>
    </div>
</div>

