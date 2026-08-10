<!-- Header Section -->
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-white p-6 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
    <div>
        <div class="flex items-center gap-2 mb-1">
            <span class="flex h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
            <span class="text-[10px] font-black text-emerald-600 uppercase tracking-widest">Laporan Keuangan Konsolidasi</span>
        </div>
        <h2 class="text-2xl font-black text-slate-800 tracking-tight">
            @if($activeTab === 'dashboard') Dasbor Analisis Finansial
            @elseif($activeTab === 'ledger') Buku Besar (General Ledger)
            @elseif($activeTab === 'pl_statement') Laporan Laba Rugi (Profit & Loss)
            @elseif($activeTab === 'cash_flow') Laporan Arus Kas (Cash Flow)
            @endif
        </h2>
        <p class="text-xs font-semibold text-slate-400 mt-0.5">
            @if($activeTab === 'dashboard')
                PT Mitra Subur Berkah — Ringkasan performa finansial seluruh outlet secara real-time
                @if($period === 'date')
                    pada periode tanggal {{ \Carbon\Carbon::parse($filterFromDate)->translatedFormat('d F Y') }} s.d {{ \Carbon\Carbon::parse($filterToDate)->translatedFormat('d F Y') }}.
                @elseif($period === 'monthly')
                    pada periode {{ \Carbon\Carbon::create(null, (int)$filterFromMonth)->translatedFormat('F') }} s.d {{ \Carbon\Carbon::create(null, (int)$filterToMonth)->translatedFormat('F') }} {{ $year }}.
                @elseif($period === 'yearly')
                    pada periode Tahun {{ $filterFromYear }} s.d {{ $filterToYear }}.
                @else
                    untuk Semua Waktu.
                @endif
            @elseif($activeTab === 'ledger') PT Mitra Subur Berkah — Rincian catatan mutasi debit dan kredit transaksi keuangan.
            @elseif($activeTab === 'pl_statement') PT Mitra Subur Berkah — Laba rugi operasional berdasarkan penjualan dan beban.
            @elseif($activeTab === 'cash_flow') PT Mitra Subur Berkah — Arus kas masuk dan keluar metode langsung (direct method).
            @endif
        </p>
    </div>
    
    <div class="flex flex-wrap items-center gap-3">
        @if(auth()->user()->isOwner())
            <button wire:click="openSettingModal" class="bg-slate-100 hover:bg-slate-200 text-slate-700 p-2.5 rounded-2xl text-xs font-extrabold transition-all border border-slate-200 cursor-pointer flex items-center gap-1.5 justify-center">
                ⚙️ <span>Setting Akses</span>
            </button>
        @endif

        <!-- Dropdown Outlet -->
        <select wire:model.live="selectedOutletId" class="bg-slate-50 border border-slate-200 px-3 py-2 rounded-2xl text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
            <option value="">Semua Outlet</option>
            @foreach($outletsDropdown as $out)
                <option value="{{ $out->id }}">{{ $out->name }}</option>
            @endforeach
        </select>

        @if($activeTab === 'ledger')
            <!-- Excel Export Button -->
            <button wire:click="exportLedgerExcel" class="bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs px-4 py-2.5 rounded-2xl shadow-sm transition-all cursor-pointer">
                Ekspor Buku Besar
            </button>

            <!-- Excel Import Button -->
            <div class="relative bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs px-4 py-2.5 rounded-2xl shadow-sm transition-all cursor-pointer flex items-center justify-center gap-1.5 overflow-hidden">
                <input type="file" wire:model="ledgerExcelFile" wire:change="importLedgerExcel" accept=".xlsx" class="absolute inset-0 opacity-0 cursor-pointer z-10">
                <span>Impor Buku Besar</span>
                <div wire:loading wire:target="ledgerExcelFile" class="absolute inset-0 bg-blue-600 flex items-center justify-center z-20">
                    <span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                </div>
            </div>
        @endif

        <!-- Picker Periode Input -->
        @if($period === 'date')
            <div class="flex items-center bg-slate-50 border border-slate-200 px-3 py-2 rounded-2xl gap-2">
                <input type="date" wire:model.live="filterFromDate" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
                <span class="text-xs text-slate-400 font-bold">s.d</span>
                <input type="date" wire:model.live="filterToDate" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
            </div>
        @endif

        @if($period === 'monthly')
            <div class="flex items-center bg-slate-50 border border-slate-200 px-3 py-2 rounded-2xl gap-2">
                <select wire:model.live="filterFromMonth" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
                    @foreach(range(1, 12) as $m)
                        <option value="{{ $m }}">{{ \Carbon\Carbon::create(null, $m)->translatedFormat('F') }}</option>
                    @endforeach
                </select>
                <span class="text-xs text-slate-400 font-bold">s.d</span>
                <select wire:model.live="filterToMonth" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
                    @foreach(range(1, 12) as $m)
                        <option value="{{ $m }}">{{ \Carbon\Carbon::create(null, $m)->translatedFormat('F') }}</option>
                    @endforeach
                </select>
                <div class="w-px h-4 bg-slate-200"></div>
                <select wire:model.live="year" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
                    @foreach(range(\Carbon\Carbon::now()->year, \Carbon\Carbon::now()->year - 2) as $yVal)
                        <option value="{{ $yVal }}">{{ $yVal }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        @if($period === 'yearly')
            <div class="flex items-center bg-slate-50 border border-slate-200 px-3 py-2 rounded-2xl gap-2">
                <select wire:model.live="filterFromYear" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
                    @foreach(range(\Carbon\Carbon::now()->year, \Carbon\Carbon::now()->year - 2) as $yVal)
                        <option value="{{ $yVal }}">{{ $yVal }}</option>
                    @endforeach
                </select>
                <span class="text-xs text-slate-400 font-bold">s.d</span>
                <select wire:model.live="filterToYear" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
                    @foreach(range(\Carbon\Carbon::now()->year, \Carbon\Carbon::now()->year - 2) as $yVal)
                        <option value="{{ $yVal }}">{{ $yVal }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <!-- Period Buttons -->
        <div class="flex bg-slate-100 p-1 rounded-2xl border border-slate-200/50">
            <button wire:click="$set('period', 'date')" class="px-3 py-1.5 rounded-xl font-black text-[10px] uppercase cursor-pointer transition-all {{ $period === 'date' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Tanggal</button>
            <button wire:click="$set('period', 'monthly')" class="px-3 py-1.5 rounded-xl font-black text-[10px] uppercase cursor-pointer transition-all {{ $period === 'monthly' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Bulanan</button>
            <button wire:click="$set('period', 'yearly')" class="px-3 py-1.5 rounded-xl font-black text-[10px] uppercase cursor-pointer transition-all {{ $period === 'yearly' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Tahunan</button>
            <button wire:click="$set('period', 'all')" class="px-3 py-1.5 rounded-xl font-black text-[10px] uppercase cursor-pointer transition-all {{ $period === 'all' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Semua</button>
        </div>
    </div>
</div>
