<div class="space-y-6 pb-20">
    <!-- Top Action Bar (Glassmorphic & Responsive) -->
    <div class="bg-white/85 backdrop-blur-md border-b border-slate-100 sm:-mx-6 sm:-mt-6 mx-0 mt-0 px-4 sm:px-6 py-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4 sticky top-16 lg:top-0 z-35">
        <div class="flex flex-col sm:flex-row sm:items-center gap-4">
            <div class="flex items-center gap-2 bg-slate-50 border border-slate-200/60 px-3 py-1.5 rounded-2xl">
                <span class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Periode:</span>
                <select wire:model.live="month" class="bg-transparent border-none font-black text-slate-700 cursor-pointer text-xs outline-none">
                    @foreach(range(1, 12) as $m)
                        <option value="{{ $m }}">{{ Carbon\Carbon::create(null, $m)->translatedFormat('F') }}</option>
                    @endforeach
                </select>
                <select wire:model.live="year" class="bg-transparent border-none font-black text-slate-700 cursor-pointer text-xs outline-none">
                    @foreach(range(now()->year, now()->year - 2) as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-center gap-2 bg-slate-50 border border-slate-200/60 px-3 py-1.5 rounded-2xl">
                <span class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Outlet:</span>
                <select wire:model.live="selectedOutletId" class="bg-transparent border-none font-black text-slate-700 cursor-pointer text-xs outline-none max-w-[150px]">
                    <option value="">Semua Outlet</option>
                    @foreach($outlets as $o)
                        <option value="{{ $o->id }}">{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="relative">
                <svg class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                <input type="text" wire:model.live="search" placeholder="Cari nama karyawan..." 
                    class="w-full sm:w-[250px] bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-11 pr-4 py-2 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
            </div>
        </div>

        <div class="flex gap-2 flex-wrap items-center">
            @if(count($selectedPayrollIds) > 0)
                <button wire:click="downloadSelectedPayslips" class="w-full md:w-auto bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-700 px-4 py-2 rounded-2xl text-xs font-black transition-all cursor-pointer flex items-center justify-center gap-1.5 shadow-sm">
                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                    <span>Download Terpilih ({{ count($selectedPayrollIds) }})</span>
                </button>

                <button onclick="confirm('Hapus {{ count($selectedPayrollIds) }} payroll terpilih?') || event.stopImmediatePropagation()" wire:click="deleteSelectedPayrolls" class="w-full md:w-auto bg-red-50 hover:bg-red-100 border border-red-200 text-red-600 px-4 py-2 rounded-2xl text-xs font-black transition-all cursor-pointer flex items-center justify-center gap-1.5 shadow-sm">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    <span>Hapus Terpilih ({{ count($selectedPayrollIds) }})</span>
                </button>
            @endif

            @if(count($payrolls) > 0)
                <a href="{{ route('owner.payroll.print', ['month' => $month, 'year' => $year]) }}" target="_blank" title="Download seluruh slip gaji periode ini dalam bentuk printable PDF" class="w-full md:w-auto bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-2xl text-xs font-black transition-all shadow-md shadow-blue-500/10 cursor-pointer flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                    <span>Download Semua Slip</span>
                </a>

                <button onclick="confirm('PERINGATAN: Apakah Anda yakin ingin menghapus seluruh payroll untuk periode ini?') || event.stopImmediatePropagation()" wire:click="deleteAllPayrolls" class="w-full md:w-auto bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-2xl text-xs font-black transition-all shadow-md shadow-red-500/10 cursor-pointer flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    <span>Hapus Semua</span>
                </button>
                <button wire:click="exportExcel" wire:loading.attr="disabled" class="w-full md:w-auto bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 text-white px-4 py-2 rounded-2xl text-xs font-black transition-all shadow-md shadow-emerald-500/10 cursor-pointer flex items-center justify-center gap-1.5">
                    <span wire:loading.remove wire:target="exportExcel" class="flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        <span>Export Excel</span>
                    </span>
                    <span wire:loading wire:target="exportExcel" class="flex items-center gap-1.5"><span class="w-3 h-3 border-2 border-white border-t-transparent rounded-full animate-spin"></span> Exporting...</span>
                </button>
            @endif

            @if(auth()->user()->isOwner())
            <button type="button" wire:click="openSettingModal" 
                    class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2 rounded-2xl text-xs font-black transition-all border border-slate-200 cursor-pointer flex items-center gap-1.5 justify-center">
                ⚙️ <span>Setting Akses</span>
            </button>
            @endif

            <button wire:click="generatePayroll" wire:loading.attr="disabled" class="w-full md:w-auto bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-4 py-2 rounded-2xl text-xs font-black transition-all shadow-md shadow-blue-500/10 cursor-pointer flex items-center justify-center gap-1.5">
                <span wire:loading.remove wire:target="generatePayroll" class="flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                    <span>One-Click Generate</span>
                </span>
                <span wire:loading wire:target="generatePayroll" class="flex items-center gap-1.5"><span class="w-3 h-3 border-2 border-white border-t-transparent rounded-full animate-spin"></span> Generating...</span>
            </button>
        </div>
    </div>

    <!-- Panel Import Gaji Khusus (Card Mewah & Rapih) -->
    <div class="bg-white border border-slate-100 rounded-3xl p-4 flex flex-col sm:flex-row items-center justify-between gap-4 shadow-sm shadow-slate-100/40">
        <div class="flex items-center gap-2">
            <span class="w-1.5 h-4 bg-blue-600 rounded-full"></span>
            <span class="text-xs font-black text-slate-800 uppercase tracking-wider">Import Data Gaji dari Excel</span>
        </div>
        
        <div class="flex items-center gap-4 flex-wrap">
            <!-- Import Penambahan -->
            <div class="flex flex-col gap-1">
                <div class="flex items-center gap-2">
                    <input type="file" id="allowance-file-input" wire:model="allowanceFile" class="hidden" accept=".xlsx,.xls" />
                    <button onclick="document.getElementById('allowance-file-input').click()" class="bg-emerald-50 hover:bg-emerald-100/80 border border-emerald-200 text-emerald-800 font-extrabold text-[11px] px-4 py-2.5 rounded-2xl transition-all flex items-center gap-1.5 shadow-sm cursor-pointer hover:scale-[1.02] active:scale-95">
                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                        <span>Pilih Excel Penambahan</span>
                    </button>
                    <div wire:loading wire:target="allowanceFile" class="text-[10px] text-emerald-600 font-bold animate-pulse">Memproses File...</div>
                </div>
                <button wire:click="downloadAllowanceTemplate" class="text-left text-[9px] font-black text-emerald-650 hover:text-emerald-850 transition-colors uppercase tracking-wider pl-1 cursor-pointer">
                    ↓ Download Template Penambahan
                </button>
            </div>

            <!-- Import Pengurangan -->
            <div class="flex flex-col gap-1">
                <div class="flex items-center gap-2">
                    <input type="file" id="deduction-file-input" wire:model="deductionFile" class="hidden" accept=".xlsx,.xls" />
                    <button onclick="document.getElementById('deduction-file-input').click()" class="bg-rose-50 hover:bg-rose-100/80 border border-rose-200 text-rose-800 font-extrabold text-[11px] px-4 py-2.5 rounded-2xl transition-all flex items-center gap-1.5 shadow-sm cursor-pointer hover:scale-[1.02] active:scale-95">
                        <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M20 12H4"></path></svg>
                        <span>Pilih Excel Pengurangan</span>
                    </button>
                    <div wire:loading wire:target="deductionFile" class="text-[10px] text-rose-650 font-bold animate-pulse">Memproses File...</div>
                </div>
                <button wire:click="downloadDeductionTemplate" class="text-left text-[9px] font-black text-rose-650 hover:text-rose-850 transition-colors uppercase tracking-wider pl-1 cursor-pointer">
                    ↓ Download Template Pengurangan
                </button>
            </div>
        </div>
    </div>

    <!-- Metrics HUD -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 p-5 rounded-3xl text-white shadow-md shadow-blue-500/10">
            <div class="text-[9px] font-black uppercase text-blue-200/90 tracking-wider">Total Gaji Bersih</div>
            <div class="text-xl font-black mt-1.5">Rp {{ number_format($totalNetPay, 0, ',', '.') }}</div>
            <div class="inline-flex items-center gap-1.5 mt-4 text-[9px] font-black bg-white/20 px-2.5 py-1 rounded-xl">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                <span>{{ count($payrolls) }} Karyawan</span>
            </div>
        </div>

        <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider">Total Insentif</div>
            <div class="text-xl font-black text-emerald-600 mt-1.5">+ Rp {{ number_format($totalIncentives, 0, ',', '.') }}</div>
            <div class="text-[9px] font-bold text-slate-400 mt-4 leading-none">Bonus & Tunjangan Tambahan</div>
        </div>

        <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider">Total Potongan</div>
            <div class="text-xl font-black text-red-600 mt-1.5">- Rp {{ number_format($totalDeductions, 0, ',', '.') }}</div>
            <div class="text-[9px] font-bold text-slate-400 mt-4 leading-none">Absensi, Kasbon, & Penalti</div>
        </div>

        <div class="bg-white p-5 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40">
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider">Poin Penalti Absensi</div>
            <div class="text-xl font-black text-amber-600 mt-1.5">{{ $totalLatePenalties }} Poin</div>
            <div class="text-[9px] font-bold text-slate-400 mt-4 leading-none">Akumulasi Keterlambatan</div>
        </div>
    </div>

    @if(session()->has('success'))
        <div class="bg-emerald-50 text-emerald-700 px-5 py-3.5 border border-emerald-200 rounded-2xl font-bold text-xs flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Main Payroll Table -->
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <th class="py-3.5 px-5 w-12 text-center">
                            <input type="checkbox" wire:click="toggleSelectAllPage({{ $payrolls->pluck('id')->toJson() }})" class="rounded text-blue-600 focus:ring-blue-500 border-slate-300 w-4 h-4 cursor-pointer" {{ count($payrolls) > 0 && count($selectedPayrollIds) > 0 && count(array_diff($payrolls->pluck('id')->toArray(), $selectedPayrollIds)) === 0 ? 'checked' : '' }}>
                        </th>
                        <th class="py-3.5 px-5 cursor-pointer select-none" wire:click="sortBy('name')">
                            <div class="flex items-center gap-1">
                                <span>Karyawan</span>
                                @if($sortField === 'name')
                                    <span class="text-[10px] text-blue-600 font-black">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 cursor-pointer select-none" wire:click="sortBy('position')">
                            <div class="flex items-center gap-1">
                                <span>Jabatan / Outlet</span>
                                @if($sortField === 'position')
                                    <span class="text-[10px] text-blue-600 font-black">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 cursor-pointer select-none" wire:click="sortBy('gross')">
                            <div class="flex items-center gap-1">
                                <span>Gaji Pokok + Tunj</span>
                                @if($sortField === 'gross')
                                    <span class="text-[10px] text-blue-600 font-black">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 cursor-pointer select-none" wire:click="sortBy('incentive')">
                            <div class="flex items-center gap-1">
                                <span>Penyesuaian</span>
                                @if($sortField === 'incentive')
                                    <span class="text-[10px] text-blue-600 font-black">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-4 cursor-pointer select-none" wire:click="sortBy('net')">
                            <div class="flex items-center gap-1">
                                <span>Total Bersih</span>
                                @if($sortField === 'net')
                                    <span class="text-[10px] text-blue-600 font-black">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                @endif
                            </div>
                        </th>
                        <th class="py-3.5 px-5">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-semibold">
                    @forelse($payrolls as $payroll)
                        @php
                            $disc = $this->checkDiscrepancy($payroll);
                            $hasDisc = $disc['has_discrepancy'];
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors {{ $hasDisc ? 'bg-rose-50/30' : '' }}">
                            <td class="py-4 px-5 text-center">
                                <input type="checkbox" wire:model.live="selectedPayrollIds" value="{{ $payroll->id }}" class="rounded text-blue-600 focus:ring-blue-500 border-slate-300 w-4 h-4 cursor-pointer">
                            </td>
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-3">
                                    <div class="relative w-9 h-9 rounded-xl overflow-hidden bg-blue-50 text-blue-600 flex items-center justify-center font-black text-sm flex-shrink-0 shadow-sm border border-blue-100/55">
                                        @if($hasDisc)
                                            <span class="absolute -top-1 -right-1 flex h-3 w-3 z-10">
                                              <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                                              <span class="relative inline-flex rounded-full h-3 w-3 bg-rose-600"></span>
                                            </span>
                                        @endif
                                        @if($payroll->employee->user->profile_photo_path)
                                            <img src="{{ asset('storage/' . $payroll->employee->user->profile_photo_path) }}" class="w-full h-full object-cover">
                                        @else
                                            {{ strtoupper(substr($payroll->employee->user->name, 0, 1)) }}
                                        @endif
                                    </div>
                                    <div>
                                        <div class="font-black text-slate-800 flex items-center gap-1.5">
                                            <span>{{ $payroll->employee->user->name }}</span>
                                            @if($hasDisc)
                                                <span class="animate-pulse inline-block w-2 h-2 rounded-full bg-rose-600"></span>
                                            @endif
                                        </div>
                                        <div class="text-[10px] text-slate-400 font-mono mt-0.5">{{ $payroll->employee->nik }}</div>
                                        
                                        @if($hasDisc)
                                            <div class="mt-1 inline-flex items-center gap-1 bg-rose-100/90 text-rose-800 border border-rose-300/80 px-2 py-0.5 rounded-lg text-[10px] font-black shadow-xs" title="Silakan Generate Ulang Payroll untuk memperbarui data ini">
                                                <span>⚠️ DATA TIDAK SESUAI, ADA PERUBAHAN NILAI PADA KOMPONEN PAYROLL ({{ $disc['reason_str'] }})</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4 text-slate-700">
                                <div class="font-bold">{{ $payroll->employee->position->title }}</div>
                                <div class="text-[10px] text-slate-400 font-medium mt-0.5">{{ $payroll->outlet->name ?? '-' }}</div>
                            </td>
                            <td class="py-4 px-4 text-slate-700">
                                @php
                                    $snap = is_array($payroll->base_snap) ? $payroll->base_snap : [];
                                    $gross = ($snap['base'] ?? 0) + ($snap['meal'] ?? 0) + ($snap['transport'] ?? 0);
                                @endphp
                                <div class="font-bold">Rp {{ number_format($gross, 0, ',', '.') }}</div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="flex gap-1.5 flex-wrap">
                                    @if($payroll->incentive > 0)
                                        <span class="bg-emerald-50 text-emerald-600 px-1.5 py-0.5 rounded text-[9px] font-black border border-emerald-100">+{{ number_format($payroll->incentive/1000, 0) }}k</span>
                                    @endif
                                    @if($payroll->deduction > 0)
                                        <span class="bg-red-50 text-red-500 px-1.5 py-0.5 rounded text-[9px] font-black border border-red-100">-{{ number_format($payroll->deduction/1000, 0) }}k</span>
                                    @endif
                                    @if($payroll->incentive == 0 && $payroll->deduction == 0)
                                        <span class="text-slate-400 text-[10px]">Tidak ada</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-4 px-4">
                                <div class="font-black text-blue-600 text-sm">Rp {{ number_format($payroll->net_pay, 0, ',', '.') }}</div>
                            </td>
                            <td class="py-4 px-5">
                                <div class="flex gap-2">
                                    <a href="{{ route('owner.payroll.print', ['token' => \Illuminate\Support\Facades\Crypt::encrypt($payroll->id)]) }}" target="_blank" title="Download / Cetak Slip Gaji PDF Resmi" class="bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 hover:border-emerald-300 p-2 rounded-xl transition-all cursor-pointer flex items-center justify-center text-emerald-600">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                    </a>
                                    <button wire:click="viewPayroll({{ $payroll->id }})" title="Preview Slip Gaji Digital" class="bg-blue-50 hover:bg-blue-100 border border-blue-100 hover:border-blue-200 p-2 rounded-xl transition-all cursor-pointer flex items-center justify-center text-blue-600">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    </button>
                                    <button wire:click="viewDetail({{ $payroll->id }})" title="Edit Komponen Payroll" class="bg-slate-50 hover:bg-slate-100 border border-slate-200/60 p-2 rounded-xl transition-all cursor-pointer flex items-center justify-center text-slate-500">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"></path></svg>
                                    </button>
                                    <button onclick="confirm('Hapus payroll ini?') || event.stopImmediatePropagation()" wire:click="deletePayroll({{ $payroll->id }})" title="Hapus Data Payroll" class="bg-red-50 hover:bg-red-100 border border-red-100 hover:border-red-200 p-2 rounded-xl transition-all cursor-pointer flex items-center justify-center text-red-500">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-16 text-center">
                                <div class="flex flex-col items-center justify-center gap-3">
                                    <div class="bg-slate-100 p-4 rounded-full text-slate-400">
                                        <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    </div>
                                    <div class="font-black text-slate-800 text-sm">Belum ada payroll periode ini</div>
                                    <p class="text-[11px] text-slate-400 max-w-[280px] leading-relaxed">Klik tombol "One-Click Generate" di atas untuk membuat payroll secara otomatis.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Detail Slide-over -->
    @if($showDetail && $selectedPayroll)
        @include('livewire.owner.payroll._detail-slideover')
    @endif

    <!-- Modal Preview Import Excel -->
    @if($showPreviewModal)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-center justify-center z-50 p-4">
        <div class="fixed inset-0" wire:click="cancelImport"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-[800px] shadow-2xl border border-slate-100 overflow-hidden flex flex-col my-auto max-h-[85vh] z-10 animate-in fade-in-50 zoom-in-95 duration-200">
            <!-- Modal Header -->
            <div class="bg-slate-50 px-6 py-5 border-b border-slate-100 flex items-start justify-between flex-shrink-0">
                <div>
                    <span class="text-[9px] font-black text-blue-600 uppercase tracking-widest bg-blue-50 px-2 py-1 rounded-md border border-blue-100 mb-2 inline-block">
                        Review Import Excel: {{ $previewType === 'allowance' ? 'Penambahan Gaji' : 'Pengurangan Gaji' }}
                    </span>
                    <h2 class="text-base md:text-lg font-black text-slate-800 tracking-tight">Pratinjau Data Unggahan</h2>
                    <p class="text-[10px] font-bold text-slate-400 uppercase mt-0.5 tracking-wider">
                        Total: {{ $previewSummary['total_rows'] ?? 0 }} Baris • Valid: {{ $previewSummary['valid_rows'] ?? 0 }} • Tidak Valid: {{ $previewSummary['invalid_rows'] ?? 0 }}
                    </p>
                </div>
                <button type="button" wire:click="cancelImport" class="p-1.5 hover:bg-slate-100 text-slate-400 hover:text-slate-600 rounded-xl transition-colors cursor-pointer outline-none flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 overflow-y-auto flex-1 space-y-4">
                @if(isset($previewSummary['invalid_rows']) && $previewSummary['invalid_rows'] > 0)
                    <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-2xl text-xs font-bold flex items-start gap-2">
                        <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        <div>
                            <span>Peringatan: Terdapat {{ $previewSummary['invalid_rows'] }} data yang Kode Karyawannya tidak terdaftar di database. Baris data tersebut akan dilewati otomatis saat konfirmasi.</span>
                        </div>
                    </div>
                @endif

                <div class="overflow-x-auto rounded-2xl border border-slate-100">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                                <th class="py-3 px-4">Kode Karyawan Excel</th>
                                <th class="py-3 px-4">Nama Excel</th>
                                <th class="py-3 px-4">Sistem Cocok</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-right">Rincian Komponen</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-150 font-semibold text-slate-700">
                            @foreach($previewData as $row)
                                <tr class="hover:bg-slate-50/50 transition-colors {{ $row['status'] === 'invalid' ? 'bg-red-50/20' : '' }}">
                                    <td class="py-3 px-4 font-mono font-bold">{{ $row['employee_code'] }}</td>
                                    <td class="py-3 px-4">{{ $row['excel_name'] ?: '-' }}</td>
                                    <td class="py-3 px-4">
                                        @if($row['status'] === 'valid')
                                            <span class="font-black text-slate-800">{{ $row['matched_name'] }}</span>
                                        @else
                                            <span class="text-red-500 font-bold">—</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        @if($row['status'] === 'valid')
                                            <span class="bg-emerald-50 text-emerald-700 border border-emerald-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">Sesuai</span>
                                        @else
                                            <span class="bg-red-50 text-red-700 border border-red-150 px-2 py-0.5 rounded-full text-[9px] font-black uppercase" title="{{ $row['reason'] }}">Tidak Cocok</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-right font-mono text-[10px] text-slate-500">
                                        <div class="flex flex-col items-end gap-0.5">
                                            @foreach($row['details'] as $kName => $val)
                                                @if($val > 0)
                                                    <div>{{ $kName }}: <span class="font-bold text-slate-800">Rp {{ number_format($val, 0, ',', '.') }}</span></div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="bg-slate-50 px-6 py-4 border-t border-slate-100 flex justify-end gap-3 flex-shrink-0">
                <button type="button" wire:click="cancelImport" class="px-5 py-2.5 rounded-2xl border border-slate-200 text-slate-650 hover:bg-slate-50 text-xs font-extrabold uppercase tracking-widest transition-colors cursor-pointer outline-none">
                    Batal
                </button>
                <button type="button" wire:click="confirmImport" class="bg-blue-650 hover:bg-blue-700 text-white font-extrabold text-xs px-6 py-2.5 rounded-2xl shadow-lg shadow-blue-600/20 hover:shadow-xl transition-all cursor-pointer outline-none">
                    Konfirmasi & Simpan
                </button>
            </div>
        </div>
    </div>
    @endif

    {{-- Modal Setting Akses Dinamis (Hanya untuk Owner) --}}
    @if($isSettingModalOpen)
    <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-[700px] max-h-[88vh] overflow-hidden flex flex-col shadow-2xl" x-data="{ activeTabSetting: 'dept' }">
            <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-white flex-shrink-0">
                <div>
                    <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                        ⚙️ Pengaturan Akses Kontekstual Halaman Payroll
                    </h3>
                    <p class="text-[11px] text-slate-400 mt-1 font-semibold">Tentukan hak akses dan tindakan secara presisi berdasarkan kelompok Departemen atau tingkat Jabatan spesifik.</p>
                </div>
                <button wire:click="$set('isSettingModalOpen', false)" class="text-slate-400 hover:text-slate-600 font-bold bg-transparent border-none text-lg cursor-pointer">✕</button>
            </div>

            {{-- Tab Switcher --}}
            <div class="flex border-b border-slate-100 bg-slate-50/50 p-2 gap-2 flex-shrink-0">
                <button @click="activeTabSetting = 'dept'" :class="activeTabSetting === 'dept' ? 'bg-white text-blue-600 shadow-sm border border-slate-200/40' : 'text-slate-500 hover:text-slate-700'" class="flex-1 py-2 rounded-xl text-xs font-black transition-all cursor-pointer border border-transparent">
                    🏢 Berdasarkan Departemen
                </button>
                <button @click="activeTabSetting = 'pos'" :class="activeTabSetting === 'pos' ? 'bg-white text-blue-600 shadow-sm border border-slate-200/40' : 'text-slate-500 hover:text-slate-700'" class="flex-1 py-2 rounded-xl text-xs font-black transition-all cursor-pointer border border-transparent">
                    💼 Berdasarkan Jabatan
                </button>
            </div>

            <div class="p-6 overflow-y-auto flex-1">
                {{-- TAB DEPARTEMEN --}}
                <div x-show="activeTabSetting === 'dept'">
                    <table class="w-full text-left border-collapse font-semibold text-xs text-slate-700">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-100 text-[10px] text-slate-400 uppercase tracking-wider">
                                <th class="py-2.5 px-3">Nama Departemen</th>
                                <th class="py-2.5 px-3 text-right">Tingkat Hak Akses Halaman</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($allRoles as $role)
                            <tr class="hover:bg-slate-50/40 transition-colors">
                                <td class="py-3.5 px-3 font-black text-slate-800">{{ $role }}</td>
                                <td class="py-3.5 px-3 text-right">
                                    <select wire:model="allowedRoles.{{ $role }}" 
                                            class="bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white px-3 py-1.5 rounded-xl text-xs font-semibold outline-none text-slate-800">
                                        <option value="none">Tidak Ada Akses (None)</option>
                                        <option value="view">Buka Halaman (View)</option>
                                        <option value="edit">Buka + Tambah + Edit (Edit)</option>
                                        <option value="full">Akses Penuh + Hapus (Full)</option>
                                    </select>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- TAB JABATAN --}}
                <div x-show="activeTabSetting === 'pos'">
                    <table class="w-full text-left border-collapse font-semibold text-xs text-slate-700">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-100 text-[10px] text-slate-400 uppercase tracking-wider">
                                <th class="py-2.5 px-3">Nama Jabatan</th>
                                <th class="py-2.5 px-3 text-right">Tingkat Hak Akses Halaman</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($allPositions as $pos)
                            <tr class="hover:bg-slate-50/40 transition-colors">
                                <td class="py-3.5 px-3">
                                    <div class="font-black text-slate-800">{{ $pos['title'] }}</div>
                                    <div class="text-[9px] text-slate-400 mt-0.5">{{ $pos['department']['name'] ?? 'Tanpa Departemen' }}</div>
                                </td>
                                <td class="py-3.5 px-3 text-right">
                                    <select wire:model="allowedPositions.{{ $pos['id'] }}" 
                                            class="bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white px-3 py-1.5 rounded-xl text-xs font-semibold outline-none text-slate-800">
                                        <option value="none">Tidak Ada Akses (None)</option>
                                        <option value="view">Buka Halaman (View)</option>
                                        <option value="edit">Buka + Tambah + Edit (Edit)</option>
                                        <option value="full">Akses Penuh + Hapus (Full)</option>
                                    </select>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="p-4 bg-slate-50 border-t border-slate-100 text-right flex justify-end gap-2 flex-shrink-0">
                <button wire:click="$set('isSettingModalOpen', false)" class="bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">Batal</button>
                <button wire:click="saveSettings" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-2.5 rounded-xl text-xs font-extrabold transition-all shadow-md cursor-pointer">Simpan Konfigurasi</button>
            </div>
        </div>
    </div>
    @endif

    {{-- Detail digital payslip modal include --}}
    @include('livewire.employee.payslip.detail-modal')

    <script>
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('open-print-tab', (event) => {
                if (event && event.url) {
                    // Solusi 1: Direct Triggered Download / Location (100% Anti-Block Browser)
                    const a = document.createElement('a');
                    a.href = event.url;
                    a.target = '_self';
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                }
            });
        });
    </script>
</div>
