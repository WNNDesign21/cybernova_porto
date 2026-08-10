{{-- Partial: Dashboard Header & Filter Controls --}}
<div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
    <div>
        <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Performance Product</h2>
        <p class="text-xs font-semibold text-slate-400 mt-1">Analisis performa &amp; peringkat kontribusi produk berdasarkan data laporan penjualan POS.</p>
        <div class="mt-3 inline-flex items-center gap-1.5 bg-blue-50 text-blue-700 px-3.5 py-1.5 rounded-full text-[10px] font-black border border-blue-100/50 tracking-wider uppercase">
            <span style="font-size: 0.9rem;">📅</span>
            <span>Periode:</span>
            <span>
                @if($period === 'monthly')
                    {{ \Carbon\Carbon::create()->month((int) $filterFromMonth)->translatedFormat('F') }} - {{ \Carbon\Carbon::create()->month((int) $filterToMonth)->translatedFormat('F') }} {{ $selectedYear }}
                @elseif($period === 'yearly')
                    Tahun {{ $filterFromYear }} - {{ $filterToYear }}
                @elseif($period === 'custom')
                    {{ \Carbon\Carbon::parse($startDate)->format('d M Y') }} - {{ \Carbon\Carbon::parse($endDate)->format('d M Y') }}
                @else
                    Semua Waktu
                @endif
            </span>
        </div>
    </div>

    {{-- Filter Controls --}}
    <div class="flex flex-col items-start md:items-end gap-3 self-stretch md:self-auto">


        <div class="flex flex-wrap items-center gap-3 w-full md:w-auto">
            @if($period === 'custom')
                <div class="flex items-center gap-2 bg-white border border-slate-200 px-3.5 py-2.5 rounded-2xl shadow-sm">
                    <input type="date" wire:model.live="startDate" class="border-none bg-transparent text-xs font-bold text-slate-600 outline-none cursor-pointer">
                    <span class="text-slate-300">-</span>
                    <input type="date" wire:model.live="endDate" class="border-none bg-transparent text-xs font-bold text-slate-600 outline-none cursor-pointer">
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

            {{-- Period Select Group --}}
            <div class="flex bg-slate-100 p-1 rounded-2xl border border-slate-200/50">
                <button wire:click="$set('period', 'monthly')" class="px-4 py-2 rounded-xl font-black text-[10px] uppercase cursor-pointer transition-all {{ $period === 'monthly' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Bulanan</button>
                <button wire:click="$set('period', 'yearly')" class="px-4 py-2 rounded-xl font-black text-[10px] uppercase cursor-pointer transition-all {{ $period === 'yearly' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Tahunan</button>
                <button wire:click="$set('period', 'custom')" class="px-4 py-2 rounded-xl font-black text-[10px] uppercase cursor-pointer transition-all {{ $period === 'custom' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Kustom</button>
                <button wire:click="$set('period', 'all')" class="px-4 py-2 rounded-xl font-black text-[10px] uppercase cursor-pointer transition-all {{ $period === 'all' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Semua</button>
            </div>

            <!-- Dropdown Cabang/Outlet -->
            <div class="flex items-center bg-white border border-slate-200 px-3.5 py-2.5 rounded-2xl shadow-sm">
                <select wire:model.live="selectedOutletId" class="border-none bg-transparent text-xs font-bold text-slate-600 outline-none cursor-pointer pr-4">
                    <option value="">Semua Cabang/Outlet</option>
                    @foreach($allOutlets as $out)
                        <option value="{{ $out->id }}">{{ $out->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Search Kode/Nama Sales (Custom Searchable Dropdown) -->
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
