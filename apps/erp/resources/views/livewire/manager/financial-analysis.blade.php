<div>
    @php use Carbon\Carbon; @endphp
    <div class="space-y-6 pb-20 text-xs">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-2">
            <div>
                <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Laporan Laba Karyawan</h2>
                <p class="text-xs font-semibold text-slate-400 mt-1">
                    Rekapitulasi kontribusi laba kotor yang dihasilkan oleh setiap karyawan aktif (Periode: {{ $startDate->translatedFormat('d M Y') }} - {{ $endDate->translatedFormat('d M Y') }}).
                </p>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 space-y-4">
            <!-- Period Mode Tabs -->
            <div class="flex items-center gap-2 border-b border-slate-100 pb-3">
                <button wire:click="setPeriod('monthly')" 
                    class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer {{ $period === 'monthly' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'bg-slate-50 text-slate-500 hover:bg-slate-100' }}">
                    Bulanan
                </button>
                <button wire:click="setPeriod('yearly')" 
                    class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer {{ $period === 'yearly' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'bg-slate-50 text-slate-500 hover:bg-slate-100' }}">
                    Tahunan
                </button>
                <button wire:click="setPeriod('date')" 
                    class="px-4 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer {{ $period === 'date' ? 'bg-emerald-600 text-white shadow-md shadow-emerald-600/20' : 'bg-slate-50 text-slate-500 hover:bg-slate-100' }}">
                    Custom Tanggal
                </button>
            </div>

            <!-- Dynamic Filter Inputs -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                @if($period === 'monthly')
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">Dari Bulan</label>
                        <select wire:model.live="filterFromMonth" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none">
                            @foreach(range(1, 12) as $m)
                                <option value="{{ $m }}">{{ Carbon::create(null, $m)->translatedFormat('F') }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">Sampai Bulan</label>
                        <select wire:model.live="filterToMonth" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none">
                            @foreach(range(1, 12) as $m)
                                <option value="{{ $m }}">{{ Carbon::create(null, $m)->translatedFormat('F') }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">Tahun</label>
                        <select wire:model.live="selectedYear" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none">
                            @foreach(range(Carbon::now()->year, Carbon::now()->year - 3) as $y)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                @elseif($period === 'yearly')
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">Dari Tahun</label>
                        <select wire:model.live="filterFromYear" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none">
                            @foreach(range(Carbon::now()->year, Carbon::now()->year - 5) as $y)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">Sampai Tahun</label>
                        <select wire:model.live="filterToYear" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none">
                            @foreach(range(Carbon::now()->year, Carbon::now()->year - 5) as $y)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">Dari Tanggal</label>
                        <input type="date" wire:model.live="filterFromDate" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none" />
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">Sampai Tanggal</label>
                        <input type="date" wire:model.live="filterToDate" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none" />
                    </div>
                @endif

                <!-- Optional Filters -->
                <div>
                    <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">Filter Cabang</label>
                    <select wire:model.live="selectedOutletId" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none">
                        <option value="">Semua Cabang</option>
                        @foreach($outlets as $o)
                            <option value="{{ $o->id }}">{{ $o->name }} ({{ $o->code }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">Filter Jabatan</label>
                    <select wire:model.live="selectedPositionId" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none">
                        <option value="">Semua Jabatan</option>
                        @foreach($positions as $p)
                            <option value="{{ $p->id }}">{{ $p->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-[10px] font-bold text-slate-400 mb-1 uppercase">Cari Karyawan</label>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama, kode karyawan, cabang, atau jabatan..." class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none" />
                </div>
            </div>
        </div>

        <!-- Metrics HUD -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
                <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Total Laba Kotor</div>
                <div class="text-lg font-black text-emerald-600">Rp {{ number_format($totalLabaKotor, 0, ',', '.') }}</div>
                <div class="text-[10px] font-semibold text-slate-400 mt-1">Total laba kotor seluruh karyawan</div>
            </div>

            <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
                <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Total Omzet Penjualan</div>
                <div class="text-lg font-black text-slate-800">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</div>
                <div class="text-[10px] font-semibold text-slate-400 mt-1">Total omzet penjualan</div>
            </div>

            <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
                <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Rata-Rata Laba / Orang</div>
                <div class="text-lg font-black text-blue-600">Rp {{ number_format($avgLaba, 0, ',', '.') }}</div>
                <div class="text-[10px] font-semibold text-slate-400 mt-1">Dari {{ $totalEmployeeCount }} karyawan aktif</div>
            </div>

            <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
                <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Top Contributor</div>
                <div class="text-sm font-black text-slate-800 truncate">{{ $topEarner ? $topEarner->employee_name : '-' }}</div>
                <div class="text-[10px] font-bold text-emerald-600 mt-0.5">
                    {{ $topEarner ? 'Rp ' . number_format($topEarner->total_laba, 0, ',', '.') : 'Rp 0' }}
                </div>
            </div>
        </div>

        <!-- Main Table -->
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="font-black text-slate-800 text-sm">Daftar Kontribusi Laba Karyawan</h3>
                    <p class="text-[11px] text-slate-400 font-medium">Menampilkan {{ $employees->count() }} karyawan aktif ({{ $activeEarnerCount }} memiliki penjualan).</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-100 text-[10px] font-black text-slate-400 uppercase tracking-wider">
                            <th class="py-3 px-3">#</th>
                            <th class="py-3 px-3 cursor-pointer select-none hover:text-slate-700" wire:click="sortBy('employee_name')">
                                Nama Karyawan
                                @if($sortField === 'employee_name') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </th>
                            <th class="py-3 px-3">Kode</th>
                            <th class="py-3 px-3 cursor-pointer select-none hover:text-slate-700" wire:click="sortBy('outlet_name')">
                                Cabang
                                @if($sortField === 'outlet_name') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </th>
                            <th class="py-3 px-3 cursor-pointer select-none hover:text-slate-700" wire:click="sortBy('position_title')">
                                Jabatan
                                @if($sortField === 'position_title') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </th>
                            <!-- Omset Breakdown -->
                            <th class="py-3 px-3 text-right cursor-pointer select-none hover:text-slate-700 bg-blue-50/50 text-blue-600" wire:click="sortBy('omset_ipos')">
                                Omset IPOS
                                @if($sortField === 'omset_ipos') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </th>
                            <th class="py-3 px-3 text-right cursor-pointer select-none hover:text-slate-700 bg-blue-50/50 text-blue-600" wire:click="sortBy('omset_otomax')">
                                Omset Otomax
                                @if($sortField === 'omset_otomax') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </th>
                            <th class="py-3 px-3 text-right cursor-pointer select-none hover:text-slate-700 bg-blue-50/50 text-blue-600" wire:click="sortBy('omset_tarik_tunai')">
                                Omset Tarik Tunai
                                @if($sortField === 'omset_tarik_tunai') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </th>
                            <th class="py-3 px-3 text-right cursor-pointer select-none hover:text-slate-700 bg-blue-100/60 text-blue-800 font-extrabold" wire:click="sortBy('total_omzet')">
                                Total Omset
                                @if($sortField === 'total_omzet') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </th>
                            <!-- Laba Breakdown -->
                            <th class="py-3 px-3 text-right cursor-pointer select-none hover:text-slate-700 bg-emerald-50/50 text-emerald-600" wire:click="sortBy('laba_ipos')">
                                Laba IPOS
                                @if($sortField === 'laba_ipos') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </th>
                            <th class="py-3 px-3 text-right cursor-pointer select-none hover:text-slate-700 bg-emerald-50/50 text-emerald-600" wire:click="sortBy('laba_otomax')">
                                Laba Otomax
                                @if($sortField === 'laba_otomax') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </th>
                            <th class="py-3 px-3 text-right cursor-pointer select-none hover:text-slate-700 bg-emerald-50/50 text-emerald-600" wire:click="sortBy('laba_tarik_tunai')">
                                Laba Tarik Tunai
                                @if($sortField === 'laba_tarik_tunai') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </th>
                            <th class="py-3 px-3 text-right cursor-pointer select-none hover:text-slate-700 bg-emerald-100/60 text-emerald-800 font-extrabold" wire:click="sortBy('total_laba')">
                                Total Laba Kotor
                                @if($sortField === 'total_laba') <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span> @endif
                            </th>
                            <th class="py-3 px-3 text-right">% Laba</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs font-semibold">
                        @forelse($employees as $index => $emp)
                            @php
                                $pct = $emp->total_omzet > 0 ? round(($emp->total_laba / $emp->total_omzet) * 100, 1) : 0;
                                $hasProfit = $emp->total_laba > 0;
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition-colors {{ !$hasProfit ? 'text-slate-400 bg-slate-50/30' : 'text-slate-700' }}">
                                <td class="py-3 px-3 font-mono text-[10px] text-slate-400">{{ $index + 1 }}</td>
                                <td class="py-3 px-3 font-bold {{ $hasProfit ? 'text-slate-900' : 'text-slate-400 italic' }}">
                                    {{ $emp->employee_name }}
                                </td>
                                <td class="py-3 px-3 font-mono text-[10px] text-slate-400">{{ $emp->employee_code ?? '-' }}</td>
                                <td class="py-3 px-3">
                                    @if($emp->outlet_name)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold bg-slate-100 text-slate-600">
                                            {{ $emp->outlet_name }}
                                        </span>
                                    @else
                                        <span class="text-slate-300">-</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-slate-500">{{ $emp->position_title ?? '-' }}</td>
                                
                                <!-- Omset Breakdown -->
                                <td class="py-3 px-3 text-right font-mono text-slate-600">
                                    Rp {{ number_format($emp->omset_ipos, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-right font-mono text-slate-600">
                                    Rp {{ number_format($emp->omset_otomax, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-right font-mono text-slate-600">
                                    Rp {{ number_format($emp->omset_tarik_tunai, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-right font-mono font-bold text-blue-900 bg-blue-50/30">
                                    Rp {{ number_format($emp->total_omzet, 0, ',', '.') }}
                                </td>

                                <!-- Laba Breakdown -->
                                <td class="py-3 px-3 text-right font-mono text-emerald-600">
                                    Rp {{ number_format($emp->laba_ipos, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-right font-mono text-emerald-600">
                                    Rp {{ number_format($emp->laba_otomax, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-right font-mono text-emerald-600">
                                    Rp {{ number_format($emp->laba_tarik_tunai, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-right font-mono font-black bg-emerald-50/30 {{ $hasProfit ? 'text-emerald-700' : 'text-slate-400' }}">
                                    Rp {{ number_format($emp->total_laba, 0, ',', '.') }}
                                </td>

                                <td class="py-3 px-3 text-right font-mono font-bold text-slate-500">
                                    {{ $pct }}%
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="14" class="py-10 text-center text-slate-400 font-medium">
                                    Tidak ada data karyawan aktif yang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
