<!-- Dashboard Header & Filters -->
<div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
    <div>
        <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Performance Sales</h2>
        <p class="text-xs font-semibold text-slate-400 mt-1">Analitik Kinerja Karyawan (Sales) berdasarkan Data POS</p>
        <div class="mt-3 inline-flex items-center gap-1.5 bg-indigo-50 text-indigo-700 px-3.5 py-1.5 rounded-full text-[10px] font-black border border-indigo-100 tracking-wider uppercase">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
            <span>Periode:</span> 
            <span>
                @if($period === 'monthly')
                    {{ \Carbon\Carbon::create()->month((int) $filterFromMonth)->translatedFormat('F') }} - {{ \Carbon\Carbon::create()->month((int) $filterToMonth)->translatedFormat('F') }} {{ $selectedYear }}
                @elseif($period === 'yearly')
                    Tahun {{ $filterFromYear }} - {{ $filterToYear }}
                @elseif($period === 'date')
                    {{ \Carbon\Carbon::parse($filterFromDate)->translatedFormat('d M Y') }} - {{ \Carbon\Carbon::parse($filterToDate)->translatedFormat('d M Y') }}
                @else
                    Semua Waktu
                @endif
            </span>
        </div>
    </div>
    
    <div class="flex flex-col items-start md:items-end gap-3 self-stretch md:self-auto">
        <div class="flex flex-wrap items-center gap-3 w-full md:w-auto">
            {{-- Period Selector Buttons --}}
            <div class="flex bg-slate-100 p-1 rounded-2xl border border-slate-200/50">
                <button wire:click="$set('period', 'monthly')" class="px-4 py-2 rounded-xl font-black text-[10px] uppercase cursor-pointer transition-all {{ $period === 'monthly' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Bulanan</button>
                <button wire:click="$set('period', 'yearly')" class="px-4 py-2 rounded-xl font-black text-[10px] uppercase cursor-pointer transition-all {{ $period === 'yearly' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Tahunan</button>
                <button wire:click="$set('period', 'date')" class="px-4 py-2 rounded-xl font-black text-[10px] uppercase cursor-pointer transition-all {{ $period === 'date' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Tanggal</button>
                <button wire:click="$set('period', 'all')" class="px-4 py-2 rounded-xl font-black text-[10px] uppercase cursor-pointer transition-all {{ $period === 'all' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Semua</button>
            </div>

            {{-- Period Inputs --}}
            @if($period === 'date')
                <div class="flex items-center bg-white border border-slate-200 px-3.5 py-2.5 rounded-2xl shadow-sm gap-2">
                    <input type="date" wire:model.live="filterFromDate" class="border-none bg-transparent text-xs font-bold text-slate-600 outline-none cursor-pointer">
                    <span class="text-slate-400 font-bold text-[10px]">s.d</span>
                    <input type="date" wire:model.live="filterToDate" class="border-none bg-transparent text-xs font-bold text-slate-600 outline-none cursor-pointer">
                </div>
            @endif

            @if($period === 'monthly')
                <div class="flex items-center bg-white border border-slate-200 px-3.5 py-2.5 rounded-2xl shadow-sm gap-2">
                    <select wire:model.live="filterFromMonth" class="border-none bg-transparent text-xs font-bold text-slate-600 outline-none cursor-pointer pr-4">
                        @for($i = 1; $i <= 12; $i++)
                            <option value="{{ $i }}">{{ \Carbon\Carbon::create()->month($i)->translatedFormat('F') }}</option>
                        @endfor
                    </select>
                    <span class="text-slate-400 font-bold text-[10px]">s.d</span>
                    <select wire:model.live="filterToMonth" class="border-none bg-transparent text-xs font-bold text-slate-600 outline-none cursor-pointer pr-4">
                        @for($i = 1; $i <= 12; $i++)
                            <option value="{{ $i }}">{{ \Carbon\Carbon::create()->month($i)->translatedFormat('F') }}</option>
                        @endfor
                    </select>
                    <div class="w-[1px] h-4 bg-slate-200 mx-2"></div>
                    <select wire:model.live="selectedYear" class="border-none bg-transparent text-xs font-bold text-slate-600 outline-none cursor-pointer pr-4">
                        @for($i = now()->year; $i >= now()->year - 5; $i--)
                            <option value="{{ $i }}">{{ $i }}</option>
                        @endfor
                    </select>
                </div>
            @elseif($period === 'yearly')
                <div class="flex items-center bg-white border border-slate-200 px-3.5 py-2.5 rounded-2xl shadow-sm gap-2">
                    <select wire:model.live="filterFromYear" class="border-none bg-transparent text-xs font-bold text-slate-600 outline-none cursor-pointer pr-4">
                        @for($i = now()->year; $i >= now()->year - 5; $i--)
                            <option value="{{ $i }}">{{ $i }}</option>
                        @endfor
                    </select>
                    <span class="text-slate-400 font-bold text-[10px]">s.d</span>
                    <select wire:model.live="filterToYear" class="border-none bg-transparent text-xs font-bold text-slate-600 outline-none cursor-pointer pr-4">
                        @for($i = now()->year; $i >= now()->year - 5; $i--)
                            <option value="{{ $i }}">{{ $i }}</option>
                        @endfor
                    </select>
                </div>
            @endif

            <!-- Dropdown Cabang/Outlet -->
            @php
                $isCS = false;
                $csOutlet = null;
                if (auth()->check() && auth()->user()->employee) {
                    $pTitle = strtolower(auth()->user()->employee->position->title ?? '');
                    if ($pTitle === 'crew store') {
                        $isCS = true;
                        $csOutlet = auth()->user()->employee->outlet;
                    }
                }
            @endphp
            @if(!$isCS)
            <div class="flex items-center bg-white border border-slate-200 px-3.5 py-2.5 rounded-2xl shadow-sm">
                <select wire:model.live="employeeFilterOutlet" class="border-none bg-transparent text-xs font-bold text-slate-600 outline-none cursor-pointer pr-4">
                    <option value="all">Semua Cabang/Outlet</option>
                    @foreach($allOutlets as $out)
                        <option value="{{ $out->id }}">{{ $out->name }}</option>
                    @endforeach
                </select>
            </div>
            @else
            <div class="flex items-center bg-slate-50 border border-slate-200 px-3.5 py-2.5 rounded-2xl shadow-sm text-slate-500 font-bold select-none gap-1.5">
                <i data-lucide="map-pin" class="w-3.5 h-3.5 text-blue-600"></i>
                <span>{{ $csOutlet->name ?? 'N/A' }}</span>
            </div>
            @endif

            <!-- Dropdown Jabatan -->
            <div class="flex items-center bg-white border border-slate-200 px-3.5 py-2.5 rounded-2xl shadow-sm">
                <select wire:model.live="selectedPositionId" class="border-none bg-transparent text-xs font-bold text-slate-600 outline-none cursor-pointer pr-4">
                    <option value="">Semua Jabatan</option>
                    @foreach($positions as $pos)
                        <option value="{{ $pos->id }}">{{ $pos->title }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Search Kode/Nama Sales (Custom Mobile-Friendly Searchable Dropdown) -->
            <div x-data="{ 
                    open: false, 
                    search: @entangle('employeeSearch'),
                    select(name) {
                        this.search = name;
                        this.open = false;
                    }
                 }" 
                 class="relative flex items-center bg-white border border-slate-200 px-3.5 py-2.5 rounded-2xl shadow-sm w-full md:w-56"
                 @click.outside="open = false">
                <input type="text" 
                       x-model="search" 
                       @focus="open = true"
                       @input="open = true"
                       placeholder="Cari nama atau NIK..." 
                       class="border-none bg-transparent text-xs font-semibold text-slate-600 outline-none w-full">
                <div x-show="open" 
                     class="absolute left-0 right-0 top-full mt-2 bg-white border border-slate-200 rounded-2xl shadow-xl z-[9999] max-h-60 overflow-y-auto p-1 divide-y divide-slate-50"
                     x-transition
                     style="display: none;">
                    <div class="px-3 py-2 text-[9px] font-black text-slate-400 uppercase tracking-wider bg-slate-50 rounded-t-xl">Pilih Karyawan</div>
                    <div @click="select(''); $wire.selectEmployeeByName('')" class="px-3 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50 hover:text-blue-600 cursor-pointer transition-colors">
                        Semua Karyawan
                    </div>
                    @foreach($allActiveEmployees as $empOpt)
                        @php
                            $optionLabel = $empOpt->employee_code . ' ' . ($empOpt->user->name ?? '');
                            $optionName = $empOpt->user->name ?? $empOpt->employee_code;
                        @endphp
                        <div x-show="search === '' || '{{ strtolower($optionLabel) }}'.includes(search.toLowerCase())"
                             @click="select('{{ $optionName }}'); $wire.selectEmployeeByName('{{ $optionName }}')" 
                             class="px-3 py-2.5 text-xs font-bold text-slate-700 hover:bg-blue-50 hover:text-blue-600 cursor-pointer transition-colors flex flex-col gap-0.5">
                            <span class="text-xs font-bold text-slate-800">{{ $empOpt->user->name ?? '' }}</span>
                            <span class="text-[9px] font-mono text-slate-400">{{ $empOpt->employee_code }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Achievement Filter -->
            <div class="flex items-center bg-white border border-slate-200 px-3.5 py-2.5 rounded-2xl shadow-sm">
                <select wire:model.live="outletAchievementFilter" class="border-none bg-transparent text-xs font-bold text-slate-600 outline-none cursor-pointer pr-4">
                    <option value="all">Semua Pencapaian</option>
                    <option value="ipos">Pencapaian IPOS</option>
                    <option value="otomax">Pencapaian OTOMAX</option>
                    <option value="tarik_tunai">Pencapaian Tarik Tunai</option>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Top Global HUD -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <!-- Total POS Revenue Card -->
    <div class="bg-white p-5 rounded-3xl border border-slate-100 border-l-4 border-l-blue-500 shadow-sm shadow-slate-100/40">
        <h3 class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Total Omzet Sales {{ $period === 'monthly' ? 'Bulan Ini' : ($period === 'yearly' ? 'Tahun Ini' : '') }}</h3>
        <div class="text-xl font-black text-slate-800">Rp {{ number_format($selectedEmployee ? $empPeriodSales : $globalRevenue, 0, ',', '.') }}</div>
        <div class="text-[9px] font-black text-emerald-600 mt-3">Laporan POS Terverifikasi</div>
    </div>

    <!-- Total Items Sold -->
    <div class="bg-white p-5 rounded-3xl border border-slate-100 border-l-4 border-l-amber-500 shadow-sm shadow-slate-100/40">
        <h3 class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Produk Terjual</h3>
        <div class="text-xl font-black text-slate-800">{{ number_format($selectedEmployee ? $empPeriodQty : $globalQty, 0, ',', '.') }} <span class="text-xs text-slate-400 font-bold">Items</span></div>
        <div class="text-[9px] font-black text-amber-600 mt-3 font-semibold">Total Kuantitas Penjualan</div>
    </div>

    <!-- Best Employee Card -->
    <div class="bg-gradient-to-br from-slate-950 to-slate-900 p-5 rounded-3xl border border-slate-800 border-l-4 border-l-amber-500 shadow-xl shadow-slate-950/10 text-white">
        <h3 class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Sales Terbaik (MVP)</h3>
        <div class="text-lg font-black flex items-center gap-1.5">
            👑 {{ $topEmployee ? ($topEmployee->user->name ?? $topEmployee->employee_code) : 'N/A' }}
        </div>
        <div class="mt-3 flex items-center">
            <span class="text-[9px] font-black bg-amber-500/20 text-amber-300 px-2.5 py-0.5 rounded-full border border-amber-500/30">Rp {{ number_format($topEmployee ? $topEmployee->period_sales : 0, 0, ',', '.') }}</span>
        </div>
    </div>
</div>
