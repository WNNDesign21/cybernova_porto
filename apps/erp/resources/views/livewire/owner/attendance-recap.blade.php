<div>
    <!-- Flash Messages -->
    @if (session()->has('success'))
        <div class="mb-4 px-5 py-3.5 rounded-2xl font-bold text-xs border flex justify-between items-center bg-emerald-50 text-emerald-700 border-emerald-200">
            <span>{{ session('success') }}</span>
            <button onclick="this.parentElement.remove()" class="bg-transparent border-none font-black cursor-pointer px-2 text-sm">✕</button>
        </div>
    @endif

    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 p-6">
        
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Rekap Absensi Karyawan</h2>
                <p class="text-xs font-semibold text-slate-400 mt-1">Monitoring kehadiran bulanan yang terintegrasi dengan kalkulasi gaji harian.</p>
            </div>
            
            <div class="flex flex-wrap items-center gap-2 self-start sm:self-center">
                @if(auth()->user()->isOwner())
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari nama / ID..." class="bg-white border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-600 outline-none placeholder:text-slate-400 w-40 sm:w-48 focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                <select wire:model.live="selectedOutletId" class="bg-white border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-600 outline-none cursor-pointer">
                    <option value="">Semua Outlet</option>
                    @foreach($outlets as $outlet)
                        <option value="{{ $outlet->id }}">{{ $outlet->name }}</option>
                    @endforeach
                </select>
                @endif
                <!-- Segmented Control -->
                <div class="flex bg-slate-100 p-1 rounded-2xl border border-slate-200/50">
                    <button type="button" wire:click="$set('filterType', 'month')" class="px-3 py-1.5 rounded-xl text-xs font-black transition-all cursor-pointer {{ $filterType === 'month' ? 'bg-white text-slate-800 shadow-sm border border-slate-200/20' : 'text-slate-400 hover:text-slate-600' }}">Bulanan</button>
                    <button type="button" wire:click="$set('filterType', 'range')" class="px-3 py-1.5 rounded-xl text-xs font-black transition-all cursor-pointer {{ $filterType === 'range' ? 'bg-white text-slate-800 shadow-sm border border-slate-200/20' : 'text-slate-400 hover:text-slate-600' }}">Rentang Tanggal</button>
                </div>
                @if($filterType === 'month')
                    <select wire:model.live="month" class="bg-white border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-600 outline-none cursor-pointer">
                        @for($i = 1; $i <= 12; $i++)
                            <option value="{{ $i }}">{{ date('F', mktime(0, 0, 0, $i, 1)) }}</option>
                        @endfor
                    </select>
                    <select wire:model.live="year" class="bg-white border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-600 outline-none cursor-pointer">
                        @for($y = date('Y') - 2; $y <= date('Y'); $y++)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endfor
                    </select>
                @else
                    <input type="date" wire:model.live="startDate" class="bg-white border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-600 outline-none">
                    <span class="text-xs font-bold text-slate-400">s/d</span>
                    <input type="date" wire:model.live="endDate" class="bg-white border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-600 outline-none">
                @endif
                @if(auth()->user()->hasPageAction('mgmt_attendance_recap', 'edit'))
                <button wire:click="recalculateBatchOvertime" wire:confirm="Apakah Anda yakin ingin menghitung ulang lembur otomatis untuk seluruh absensi pada periode aktif ini?" class="text-blue-700 bg-blue-50 border border-blue-200 hover:bg-blue-100 shadow-sm px-4 py-2.5 rounded-2xl text-xs font-black transition-all flex items-center gap-2 cursor-pointer" title="Hitung ulang jam lembur seluruh karyawan berdasarkan jadwal shift & jam absen aktual">
                    <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                    </svg>
                    <span>⚡ Rekalkulasi Lembur Massal</span>
                </button>
                @endif
                <button wire:click="openDownloadModal" class="text-white bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 shadow-md shadow-emerald-500/10 px-4 py-2.5 rounded-2xl text-xs font-black transition-all flex items-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <span>Download Excel</span>
                </button>
                <button wire:click="openImportShiftModal" class="text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-sm px-4 py-2.5 rounded-2xl text-xs font-black transition-all flex items-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path>
                    </svg>
                    <span>Import Shift</span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-slate-100">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <th class="py-3.5 px-5 sticky left-0 bg-slate-50 z-10 border-r border-slate-100">Karyawan</th>
                        <th class="py-3.5 px-4 text-center">Outlet</th>
                        <th class="py-3.5 px-4 text-center">✅ Hadir (Valid)</th>
                        <th class="py-3.5 px-4 text-center">🤒 Sakit / ✈️ Izin</th>
                        <th class="py-3.5 px-4 text-center">📅 Libur/Off</th>
                        <th class="py-3.5 px-4 text-center">❌ Ditolak</th>
                        <th class="py-3.5 px-4 text-center">⚠️ Alfa</th>
                        <th class="py-3.5 px-5 text-center">⏳ Pending</th>
                        <th class="py-3.5 px-5 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-semibold">
                    @foreach($this->recapData as $row)
                        <tr class="group hover:bg-slate-50/80 transition-colors">
                            <td class="py-4 px-5 sticky left-0 bg-white group-hover:bg-slate-50/80 z-10 border-r border-slate-100">
                                <div class="font-black text-slate-800">{{ $row['employee']->user->name }}</div>
                                <div class="text-[10px] text-slate-400 font-bold mt-0.5">{{ $row['employee']->position->title }}</div>
                            </td>
                            <td class="py-4 px-4 text-center">
                                <span class="bg-blue-50 text-blue-600 px-2 py-0.5 rounded text-[10px] font-black uppercase border border-blue-100">{{ $row['employee']->outlet->code }}</span>
                            </td>
                            <td class="py-4 px-4 text-center text-emerald-600 font-black">
                                {{ $row['hadir'] }} Hari
                            </td>
                            <td class="py-4 px-4 text-center text-amber-600 font-black">
                                {{ $row['sakit'] }} / {{ $row['izin'] }}
                            </td>
                            <td class="py-4 px-4 text-center text-slate-500 font-black">
                                {{ $row['dayoff'] > 0 ? $row['dayoff'] . ' Hari' : '-' }}
                            </td>
                            <td class="py-4 px-4 text-center text-red-500 font-black">
                                {{ $row['rejected'] }}
                            </td>
                            <td class="py-4 px-4 text-center text-slate-400 font-black">
                                {{ $row['alfa'] }} Hari
                            </td>
                            <td class="py-4 px-5 text-center text-indigo-600 font-black">
                                {{ $row['pending'] > 0 ? $row['pending'] . ' Menunggu' : '-' }}
                            </td>
                            <td class="py-4 px-5 text-right">
                                <button type="button" wire:click="showEmployeeDetails({{ $row['employee']->id }})" class="bg-blue-50 hover:bg-blue-100 border border-blue-100 text-blue-600 px-3 py-1.5 rounded-xl font-extrabold text-[10px] transition-all cursor-pointer outline-none">
                                    Detail Rekap
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        
    </div>

    <!-- Modal 1: Detail Absensi Bulanan Karyawan -->
    @if($showDetailModal && $selectedEmployee)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto" x-data="{ show: true }" x-show="show" x-transition.opacity>
        <div class="fixed inset-0" wire:click="closeDetailModal"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-[950px] shadow-2xl border border-slate-100 overflow-hidden flex flex-col my-auto max-h-[90vh] z-10 animate-in fade-in-50 zoom-in-95 duration-200">
            <!-- Modal Header -->
            <div class="bg-slate-50 px-6 py-5 border-b border-slate-100 flex items-start justify-between flex-shrink-0">
                <div>
                    <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                        <span class="text-[9px] font-black text-blue-600 uppercase tracking-widest bg-blue-50 px-2 py-1 rounded-md border border-blue-100 inline-block">
                            Riwayat Kehadiran Bulanan
                        </span>
                        @if(auth()->user()->hasPageAction('mgmt_attendance_recap', 'edit'))
                        <button type="button" wire:click="recalculateEmployeeOvertime({{ $selectedEmployee->id }})" wire:confirm="Hitung ulang jam lembur untuk karyawan ini berdasarkan jadwal shift?" class="text-blue-700 bg-white hover:bg-blue-50 border border-blue-200 px-2.5 py-1 rounded-md text-[9px] font-black transition-all inline-flex items-center gap-1 cursor-pointer shadow-2xs" title="Sinkronkan jam lembur absensi bulan ini">
                            <svg class="w-3 h-3 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                            </svg>
                            <span>⚡ Hitung Ulang Lembur Karyawan Ini</span>
                        </button>
                        @endif
                    </div>
                    <h2 class="text-base md:text-lg font-black text-slate-800 tracking-tight">{{ $selectedEmployee->user->name }}</h2>
                    <p class="text-[10px] font-bold text-slate-400 uppercase mt-0.5 tracking-wider">
                        @php
                            $histOutlet = $selectedEmployee->getOutletForDate(\Carbon\Carbon::create($this->year, $this->month, 1)->endOfMonth());
                        @endphp
                        Jabatan: {{ $selectedEmployee->position->title }} | Outlet: {{ $histOutlet->name ?? '-' }} ({{ $histOutlet->code ?? '-' }})
                    </p>
                </div>
                <button type="button" wire:click="closeDetailModal" class="p-1.5 hover:bg-slate-100 text-slate-400 hover:text-slate-600 rounded-xl transition-colors cursor-pointer outline-none flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 overflow-y-auto flex-1 space-y-4">
                <div class="overflow-x-auto rounded-2xl border border-slate-100">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                                <th class="py-3 px-4">Hari, Tanggal</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-4 text-center">Shift</th>
                                <th class="py-3 px-4 text-center">Jam Absen</th>
                                <th class="py-3 px-4 text-center">Lembur</th>
                                <th class="py-3 px-4 text-center">Foto Bukti</th>
                                <th class="py-3 px-4 text-center">Lokasi GPS</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-150 font-semibold text-slate-700">
                            @foreach($daysInMonth as $date)
                                @php
                                    $att = $employeeAttendances[$date] ?? null;
                                @endphp
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <!-- Tanggal -->
                                    <td class="py-3 px-4">
                                        <div class="font-extrabold text-slate-800">{{ \Carbon\Carbon::parse($date)->translatedFormat('l') }}</div>
                                        <div class="text-[9px] text-slate-400 font-bold">{{ \Carbon\Carbon::parse($date)->translatedFormat('d F Y') }}</div>
                                    </td>
                                    <!-- Status -->
                                    <td class="py-3 px-4 text-center">
                                        @if($att)
                                            @php
                                                $isLate = $att['status'] === 'present' && $att['clock_in'] && $att['shift_name']
                                                    && \App\Helpers\ShiftHelper::getLateMinutes($att['shift_name'], $att['clock_in']) > 0;
                                            @endphp
                                            @if($att['status'] == 'present')
                                                @if($isLate)
                                                    <span class="bg-amber-50 text-amber-700 border border-amber-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">🟡 Hadir (Telat)</span>
                                                @else
                                                    <span class="bg-emerald-50 text-emerald-700 border border-emerald-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">🟢 Hadir</span>
                                                @endif
                                            @elseif($att['status'] == 'sick')
                                                <span class="bg-amber-50 text-amber-700 border border-amber-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">🤒 Sakit</span>
                                            @elseif($att['status'] == 'leave')
                                                <span class="bg-indigo-50 text-indigo-700 border border-indigo-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">✈️ Cuti/Izin</span>
                                            @elseif($att['status'] == 'forgot')
                                                <span class="bg-purple-50 text-purple-700 border border-purple-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">⚠️ Hadir (Lupa Absen)</span>
                                            @elseif($att['status'] == 'dayoff')
                                                <span class="bg-sky-50 text-sky-700 border border-sky-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">🌴 Dayoff</span>
                                            @else
                                                <span class="bg-slate-50 text-slate-500 border border-slate-150 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">{{ $att['status'] }}</span>
                                            @endif
                                            
                                            <!-- Staging Approval Info -->
                                            <div class="mt-1">
                                                @if($att['approval_status'] === 'pending')
                                                    <a href="{{ route('owner.attendance-approvals') }}?open_id={{ $att['id'] }}" class="block w-max mx-auto hover:opacity-80 transition-opacity">
                                                        <span class="bg-yellow-50 text-yellow-750 border border-yellow-200 px-1.5 py-0.5 rounded text-[8px] font-black uppercase tracking-wider block" title="Klik untuk proses persetujuan: Menunggu persetujuan {{ strtoupper($att['pending_approver_role'] ?? 'HRD') }}">⏳ Pending ({{ strtoupper($att['pending_approver_role'] ?? 'HRD') }})</span>
                                                    </a>
                                                @elseif($att['approval_status'] === 'tier1_approved')
                                                    <a href="{{ route('owner.attendance-approvals') }}?open_id={{ $att['id'] }}" class="block w-max mx-auto hover:opacity-80 transition-opacity">
                                                        <span class="bg-blue-50 text-blue-750 border border-blue-200 px-1.5 py-0.5 rounded text-[8px] font-black uppercase tracking-wider block" title="Klik untuk proses persetujuan: Disetujui HRD, menunggu persetujuan OWNER">⏳ Step 1 Ok (Owner)</span>
                                                    </a>
                                                @elseif($att['approval_status'] === 'tier2_approved')
                                                    <span class="bg-emerald-50 text-emerald-700 border border-emerald-100 px-1.5 py-0.5 rounded text-[8px] font-black uppercase tracking-wider block w-max mx-auto">✅ Approved Final</span>
                                                @elseif($att['approval_status'] === 'rejected')
                                                    <span class="bg-red-50 text-red-700 border border-red-150 px-1.5 py-0.5 rounded text-[8px] font-black uppercase tracking-wider block w-max mx-auto">❌ Ditolak</span>
                                                @endif
                                            </div>
                                        @else
                                            @php
                                                $lifecycleStatus = \App\Helpers\EmployeeLifecycleHelper::getDayLifecycleStatus($selectedEmployee, $date);
                                            @endphp
                                            @if($lifecycleStatus === \App\Helpers\EmployeeLifecycleHelper::NOT_STARTED)
                                                <span class="bg-blue-50 text-blue-600 border border-blue-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">ℹ️ Belum Bergabung</span>
                                            @elseif($lifecycleStatus === \App\Helpers\EmployeeLifecycleHelper::CONTRACT_ENDED)
                                                <span class="bg-purple-50 text-purple-600 border border-purple-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">🔒 Selesai Kontrak</span>
                                            @else
                                                <span class="bg-red-50 text-red-700 border border-red-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">⚠️ Alfa</span>
                                            @endif
                                        @endif
                                    </td>
                                    <!-- Shift -->
                                    <td class="py-3 px-4 text-center">
                                        @if($att && $att['shift_name'])
                                            <span class="text-slate-700 font-bold bg-slate-100 px-2 py-0.5 rounded border border-slate-200">{{ $att['shift_name'] }}</span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <!-- Jam Absen -->
                                    <td class="py-3 px-4 text-center">
                                        @if($att)
                                            <div class="font-extrabold text-slate-800">
                                                <span>In: {{ $att['clock_in'] ? \Carbon\Carbon::parse($att['clock_in'])->format('H:i') : '-' }}</span>
                                            </div>
                                            <div class="text-[10px] text-slate-500 font-bold mt-0.5">
                                                <span>Out: {{ $att['clock_out'] ? \Carbon\Carbon::parse($att['clock_out'])->format('H:i') : '-' }}</span>
                                            </div>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <!-- Lembur -->
                                    <td class="py-3 px-4 text-center">
                                        @if($att && $att['overtime_hours'] > 0)
                                            <div class="text-blue-600 font-black">{{ $att['overtime_hours'] }} Jam</div>
                                            @if($att['overtime_notes'])
                                                <div class="text-[9px] text-slate-400 font-medium max-w-[120px] truncate" title="{{ $att['overtime_notes'] }}">{{ $att['overtime_notes'] }}</div>
                                            @endif
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <!-- Foto Bukti -->
                                    <td class="py-3 px-4 text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            @if($att)
                                                @if($att['photo_path'])
                                                    <a href="{{ \Storage::url($att['photo_path']) }}" target="_blank" class="w-6 h-6 rounded border border-slate-200 overflow-hidden hover:scale-110 transition-transform block" title="Foto Masuk">
                                                        <img src="{{ \Storage::url($att['photo_path']) }}" class="w-full h-full object-cover">
                                                    </a>
                                                @endif
                                                @if($att['clock_out_photo_path'])
                                                    <a href="{{ \Storage::url($att['clock_out_photo_path']) }}" target="_blank" class="w-6 h-6 rounded border border-slate-200 overflow-hidden hover:scale-110 transition-transform block" title="Foto Keluar">
                                                        <img src="{{ \Storage::url($att['clock_out_photo_path']) }}" class="w-full h-full object-cover">
                                                    </a>
                                                @endif
                                                @php
                                                    $proofFiles = \App\Livewire\Owner\AttendanceRecap::parseProofFiles($att['proof_img'] ?? null);
                                                    $firstProof = count($proofFiles) > 0 ? $proofFiles[0] : null;
                                                @endphp
                                                @if($firstProof)
                                                    <a href="{{ \Storage::url($firstProof) }}" target="_blank" class="w-6 h-6 rounded border border-slate-200 overflow-hidden hover:scale-110 transition-transform flex items-center justify-center bg-slate-50 block" title="Bukti Surat Izin/Sakit ({{ count($proofFiles) }} file)">
                                                        @if(str_ends_with(strtolower($firstProof), '.pdf'))
                                                            <span class="text-[8px] font-black text-red-650">PDF</span>
                                                        @else
                                                            <img src="{{ \Storage::url($firstProof) }}" class="w-full h-full object-cover">
                                                        @endif
                                                    </a>
                                                @endif
                                                @if(!$att['photo_path'] && !$att['clock_out_photo_path'] && !$firstProof)
                                                    <span class="text-slate-400">-</span>
                                                @endif
                                            @else
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </div>
                                    </td>
                                    <!-- Lokasi GPS -->
                                    <td class="py-3 px-4 text-center">
                                        @if($att && $att['lat_long'])
                                            <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($att['lat_long']) }}" target="_blank" class="text-blue-500 hover:text-blue-700 hover:scale-110 transition-transform inline-block" title="Google Maps Lokasi Absen">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                            </a>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <!-- Aksi -->
                                    <td class="py-3 px-4 text-right">
                                        <div class="flex justify-end gap-1.5">
                                            @if($att)
                                                <button type="button" wire:click="viewHistory({{ $att['id'] }})" class="bg-slate-100 hover:bg-slate-200 text-slate-650 px-2.5 py-1 rounded-xl text-[9px] font-black border border-slate-250 transition-colors cursor-pointer outline-none flex items-center justify-center gap-1" title="Riwayat Perubahan">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                                    <span>Riwayat</span>
                                                </button>
                                            @endif
                                            @if(auth()->user()->isOwner())
                                                <button type="button" wire:click="editAttendance('{{ $date }}', {{ $att['id'] ?? 'null' }})" class="bg-blue-50 hover:bg-blue-100 text-blue-600 px-2.5 py-1 rounded-xl text-[9px] font-black border border-blue-150 transition-colors cursor-pointer outline-none">
                                                    Edit
                                                </button>
                                                @if($att)
                                                    <button type="button" wire:click="clearAttendance('{{ $date }}')" wire:confirm="Yakin ingin membersihkan absensi tanggal ini? Data akan disimpan di tempat sampah (soft delete) & dapat dipulihkan." class="bg-red-50 hover:bg-red-100 text-red-600 px-2.5 py-1 rounded-xl text-[9px] font-black border border-red-150 transition-colors cursor-pointer outline-none" title="Clear Absen">
                                                        Clear
                                                    </button>
                                                @elseif($trashedAttendanceDates[$date] ?? false)
                                                    <button type="button" wire:click="restoreAttendance('{{ $date }}')" wire:confirm="Pulihkan data absensi & riwayat tanggal ini?" class="bg-emerald-50 hover:bg-emerald-100 text-emerald-700 px-2.5 py-1 rounded-xl text-[9px] font-black border border-emerald-200 transition-colors cursor-pointer outline-none flex items-center gap-1" title="Pulihkan Absen">
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                                                        <span>Restore</span>
                                                    </button>
                                                @endif
                                            @else
                                                @if(!$att)
                                                    <span class="text-slate-400 font-bold">—</span>
                                                @endif
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="bg-slate-50 px-6 py-4 border-t border-slate-100 flex justify-end flex-shrink-0">
                <button type="button" wire:click="closeDetailModal" class="px-5 py-2.5 rounded-2xl border border-slate-200 text-slate-650 hover:bg-slate-50 text-xs font-extrabold uppercase tracking-widest transition-colors cursor-pointer outline-none">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    @endif

    <!-- Modal 2: Form Edit Absensi -->
    @if($showEditModal)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-[60] p-4 overflow-y-auto" x-data="{ show: true }" x-show="show" x-transition.opacity>
        <div class="fixed inset-0" wire:click="closeEditModal"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-[450px] shadow-2xl border border-slate-100 overflow-hidden flex flex-col my-auto z-10 animate-in fade-in-50 zoom-in-95 duration-200">
            <form wire:submit.prevent="saveAttendance">
                <!-- Header -->
                <div class="bg-slate-50 px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <span class="text-[9px] font-black text-amber-600 uppercase tracking-widest bg-amber-50 px-2 py-1 rounded-md border border-amber-100 mb-2 inline-block">
                            Koreksi Absensi
                        </span>
                        <h2 class="text-sm font-black text-slate-800 tracking-tight">Koreksi Tanggal: {{ \Carbon\Carbon::parse($editDate)->translatedFormat('d F Y') }}</h2>
                    </div>
                    <button type="button" wire:click="closeEditModal" class="p-1.5 hover:bg-slate-100 text-slate-400 hover:text-slate-600 rounded-xl transition-colors cursor-pointer outline-none">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
                <!-- Body (Scrollable) -->
                <div class="px-6 py-5 space-y-4 max-h-[65vh] overflow-y-auto">
                    <!-- Status Kehadiran -->
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Status Kehadiran</label>
                        <select wire:model.live="editStatus" class="w-full bg-slate-50 border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-700 outline-none cursor-pointer">
                           <option value="present">🟢 Hadir</option>
                           <option value="sick">🤒 Sakit</option>
                           <option value="leave">✈️ Cuti / Izin</option>
                           <option value="dayoff">🛋️ Day Off / Libur</option>
                           <option value="forgot">⚠️ Lupa Absen</option>
                        </select>
                        @error('editStatus') <span class="text-red-500 text-[10px] block mt-1">⚠️ {{ $message }}</span> @enderror
                    </div>
 
                    @if($editStatus === 'present' || $editStatus === 'forgot')
                        <!-- Cabang / Outlet -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Cabang / Outlet Bekerja</label>
                            <select wire:model.live="editOutletId" class="w-full bg-slate-50 border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-700 outline-none cursor-pointer">
                                @foreach(\App\Models\Outlet::orderBy('code')->get() as $ot)
                                    <option value="{{ $ot->id }}">{{ $ot->code }} - {{ $ot->name }}</option>
                                @endforeach
                            </select>
                            @error('editOutletId') <span class="text-red-500 text-[10px] block mt-1">⚠️ {{ $message }}</span> @enderror
                        </div>
 
                        <!-- Shift -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Pilihan Shift</label>
                            <select wire:model.live="editShiftName" class="w-full bg-slate-50 border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-700 outline-none cursor-pointer">
                                <option value="">-- Tanpa Shift / Off --</option>
                                @foreach($shifts as $sf)
                                    <option value="{{ $sf->shift_name }}">{{ $sf->shift_name }} ({{ substr($sf->schedule_in, 0, 5) }} - {{ substr($sf->schedule_out, 0, 5) }})</option>
                                @endforeach
                            </select>
                            @error('editShiftName') <span class="text-red-500 text-[10px] block mt-1">⚠️ {{ $message }}</span> @enderror
                        </div>

                        @if(\App\Helpers\ShiftHelper::isNationalHolidayShift($editShiftName ?? ''))
                            <!-- National Holiday Schedule & Rate (Mewah & Rapih) -->
                            <div class="bg-indigo-50/50 border border-indigo-100 p-4 rounded-2xl space-y-3">
                                <span class="block text-[9px] font-black text-indigo-700 uppercase tracking-widest">Aturan Nasional Holiday</span>
                                
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1.5">Schedule Masuk</label>
                                        <input type="time" wire:model.live="editNhScheduleIn" class="w-full bg-white border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none focus:border-indigo-400">
                                    </div>
                                    <div>
                                        <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1.5">Schedule Keluar</label>
                                        <input type="time" wire:model.live="editNhScheduleOut" class="w-full bg-white border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none focus:border-indigo-400">
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1.5">Tarif per Jam (Rp)</label>
                                        <input type="number" wire:model.live="editNhHourlyRate" class="w-full bg-white border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none focus:border-indigo-400" placeholder="Contoh: 12500">
                                    </div>
                                    <div>
                                        <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1.5">Istirahat (Menit)</label>
                                        <input type="number" wire:model.live="editNhRestMinutes" class="w-full bg-white border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none focus:border-indigo-400" placeholder="Contoh: 60">
                                    </div>
                                </div>
                                <p class="text-[8px] text-slate-400 mt-1 font-semibold uppercase">Istirahat memotong jam kerja efektif libnas secara otomatis.</p>
                            </div>
                        @endif
 
                        <!-- Jam Masuk & Keluar -->
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Jam Masuk</label>
                                <input type="datetime-local" wire:model.live="editClockIn" class="w-full bg-slate-50 border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-700 outline-none">
                                @error('editClockIn') <span class="text-red-500 text-[10px] block mt-1">⚠️ {{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Jam Keluar</label>
                                <input type="datetime-local" wire:model.live="editClockOut" class="w-full bg-slate-50 border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-700 outline-none">
                                @error('editClockOut') <span class="text-red-500 text-[10px] block mt-1">⚠️ {{ $message }}</span> @enderror
                            </div>
                        </div>
 
                        <!-- Lembur (Jam) & Catatan -->
                        <div class="grid grid-cols-3 gap-4">
                            <div class="col-span-1">
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Lembur</label>
                                @if(\App\Helpers\ShiftHelper::isNationalHolidayShift($editShiftName ?? ''))
                                    <div class="flex items-center gap-1">
                                        <input type="number" step="0.01" min="0" wire:model="editOvertimeHours" class="w-full bg-white border border-indigo-300 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none focus:border-indigo-500">
                                        <button type="button" wire:click="calculateNhOvertime" class="bg-indigo-650 hover:bg-indigo-700 text-white text-[9px] font-black px-2.5 py-2.5 rounded-xl transition-all cursor-pointer outline-none">
                                            Hitung
                                        </button>
                                    </div>
                                    @if(($editOvertimeHours ?? 0) > 0)
                                        @php
                                            $rate = (float)($editNhHourlyRate ?: 5000);
                                            $totalOvertimePay = round(($editOvertimeHours) * $rate * 2);
                                        @endphp
                                        <p class="text-[9px] text-indigo-700 mt-1.5 font-black uppercase tracking-wider">
                                            Rp {{ number_format($totalOvertimePay, 0, ',', '.') }}
                                        </p>
                                        <p class="text-[7.5px] text-slate-400 font-bold uppercase leading-tight">
                                            Estimasi (Rate: Rp {{ number_format($rate, 0, ',', '.') }}/jam * {{ $editOvertimeHours }} jam * 2)
                                        </p>
                                    @endif
                                @else
                                    <div class="w-full bg-slate-100 border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-black text-slate-700">
                                        {{ ($editOvertimeHours ?? 0) > 0 ? number_format($editOvertimeHours, 2) . ' Jam (otomatis)' : '— Tidak ada lembur' }}
                                    </div>
                                    <input type="hidden" wire:model="editOvertimeHours">
                                @endif
                                @error('editOvertimeHours') <span class="text-red-500 text-[10px] block mt-1">⚠️ {{ $message }}</span> @enderror
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Catatan Lembur</label>
                                <input type="text" wire:model="editOvertimeNotes" placeholder="Misal: Lembur closing" class="w-full bg-slate-50 border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-700 outline-none">
                                @error('editOvertimeNotes') <span class="text-red-500 text-[10px] block mt-1">⚠️ {{ $message }}</span> @enderror
                            </div>
                        </div>
                    @endif

                    <!-- PENGELOLAAN LAMPIRAN -->
                    <div class="border-t border-slate-100 pt-4 space-y-4">
                        <h4 class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Lampiran & Berkas Pendukung</h4>

                        <!-- 1. Foto Masuk -->
                        <div class="bg-slate-50 p-3 rounded-2xl border border-slate-100">
                            <span class="block text-[9px] font-bold text-slate-400 uppercase mb-2">📸 Foto Masuk</span>
                            @if($editPhotoPath)
                                <div class="flex items-center justify-between bg-white p-2 rounded-xl border border-slate-200">
                                    <div class="flex items-center gap-2">
                                        <img src="{{ \Storage::url($editPhotoPath) }}" class="w-10 h-10 object-cover rounded-lg border border-slate-150">
                                        <span class="text-[10px] font-bold text-slate-500 truncate max-w-[150px]">Foto_Masuk.jpg</span>
                                    </div>
                                    <button type="button" wire:click="removeExistingPhoto" class="bg-red-50 hover:bg-red-100 text-red-600 p-1.5 rounded-lg border border-red-100 transition-colors text-[10px] font-extrabold cursor-pointer">
                                        Hapus
                                    </button>
                                </div>
                            @else
                                <input type="file" wire:model="newPhotoFile" class="w-full text-xs font-bold text-slate-500 file:mr-4 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-[10px] file:font-black file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                                <div wire:loading wire:target="newPhotoFile" class="text-[9px] text-blue-600 font-bold mt-1">Mengunggah berkas...</div>
                                @error('newPhotoFile') <span class="text-red-500 text-[10px] block mt-1">⚠️ {{ $message }}</span> @enderror
                            @endif
                        </div>

                        <!-- 2. Foto Keluar -->
                        <div class="bg-slate-50 p-3 rounded-2xl border border-slate-100">
                            <span class="block text-[9px] font-bold text-slate-400 uppercase mb-2">📸 Foto Keluar</span>
                            @if($editClockOutPhotoPath)
                                <div class="flex items-center justify-between bg-white p-2 rounded-xl border border-slate-200">
                                    <div class="flex items-center gap-2">
                                        <img src="{{ \Storage::url($editClockOutPhotoPath) }}" class="w-10 h-10 object-cover rounded-lg border border-slate-150">
                                        <span class="text-[10px] font-bold text-slate-500 truncate max-w-[150px]">Foto_Keluar.jpg</span>
                                    </div>
                                    <button type="button" wire:click="removeExistingClockOutPhoto" class="bg-red-50 hover:bg-red-100 text-red-600 p-1.5 rounded-lg border border-red-100 transition-colors text-[10px] font-extrabold cursor-pointer">
                                        Hapus
                                    </button>
                                </div>
                            @else
                                <input type="file" wire:model="newClockOutPhotoFile" class="w-full text-xs font-bold text-slate-500 file:mr-4 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-[10px] file:font-black file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                                <div wire:loading wire:target="newClockOutPhotoFile" class="text-[9px] text-blue-600 font-bold mt-1">Mengunggah berkas...</div>
                                @error('newClockOutPhotoFile') <span class="text-red-500 text-[10px] block mt-1">⚠️ {{ $message }}</span> @enderror
                            @endif
                        </div>

                        <!-- 3. Berkas Pendukung (Multiple) -->
                        <div class="bg-slate-50 p-3 rounded-2xl border border-slate-100">
                            <span class="block text-[9px] font-bold text-slate-400 uppercase mb-2">📄 Berkas Lampiran Pendukung (Izin/Sakit/Lainnya)</span>
                            
                            @php
                                $cleanProofList = \App\Livewire\Owner\AttendanceRecap::parseProofFiles($editProofImg);
                            @endphp
                            @if(!empty($cleanProofList))
                                <div class="space-y-1.5 mb-2.5">
                                    @foreach($cleanProofList as $index => $fp)
                                        <div class="flex items-center justify-between bg-white p-2 rounded-xl border border-slate-200">
                                            <div class="flex items-center gap-2">
                                                <span class="bg-slate-100 text-slate-600 text-[9px] font-black px-1.5 py-0.5 rounded border border-slate-200">FILE {{ $index+1 }}</span>
                                                <a href="{{ \Storage::url($fp) }}" target="_blank" class="text-[10px] font-bold text-blue-600 hover:underline truncate max-w-[150px]">{{ basename($fp) }}</a>
                                            </div>
                                            <button type="button" wire:click="removeExistingProofFile({{ $index }})" class="text-red-500 hover:text-red-700 text-[10px] font-black cursor-pointer bg-transparent border-none">
                                                Hapus
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <input type="file" wire:model="newProofFiles" multiple class="w-full text-xs font-bold text-slate-500 file:mr-4 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-[10px] file:font-black file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                            <div wire:loading wire:target="newProofFiles" class="text-[9px] text-blue-600 font-bold mt-1">Mengunggah berkas...</div>
                            @error('newProofFiles.*') <span class="text-red-500 text-[10px] block mt-1">⚠️ {{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="bg-slate-50 px-6 py-4 border-t border-slate-100 flex justify-end gap-3 z-20">
                    <button type="button" wire:click="closeEditModal" class="px-5 py-2.5 rounded-2xl border border-slate-200 text-slate-600 hover:bg-slate-100 text-xs font-black transition-colors cursor-pointer outline-none">
                        Batal
                    </button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-black text-xs px-6 py-2.5 rounded-2xl shadow-lg shadow-blue-600/20 hover:shadow-xl transition-all cursor-pointer outline-none">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <!-- Import Shift Excel Modal -->
    @if($showImportShiftModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center overflow-x-hidden overflow-y-auto outline-none focus:outline-none">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity" wire:click="closeImportShiftModal"></div>
        <div class="relative w-full max-w-4xl mx-auto my-6 z-50 bg-white rounded-3xl shadow-2xl border border-slate-100 flex flex-col max-h-[90vh] overflow-hidden">
            <!-- Header -->
            <div class="flex items-center justify-between px-6 py-5 border-b border-slate-100">
                <div>
                    <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider">📁 Import Perubahan Shift Massal</h3>
                    <p class="text-[10px] text-slate-400 font-bold mt-0.5">Unggah berkas Excel untuk mengubah shift banyak karyawan sekaligus</p>
                </div>
                <button type="button" wire:click="closeImportShiftModal" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Content -->
            <div class="p-6 overflow-y-auto space-y-4 text-slate-700">
                <!-- Template Info -->
                <div class="flex items-center justify-between p-4 rounded-2xl bg-emerald-50 border border-emerald-100">
                    <div class="flex items-center gap-3">
                        <span class="text-xl">📊</span>
                        <div>
                            <h4 class="text-xs font-black text-emerald-800">Format Template 4 Kolom</h4>
                            <p class="text-[10px] text-emerald-600/80 font-bold">Kode Karyawan | Nama Karyawan | Tanggal (YYYY-MM-DD) | Nama Shift Baru</p>
                        </div>
                    </div>
                    <button type="button" wire:click="downloadShiftTemplate" class="bg-white hover:bg-slate-50 text-emerald-700 border border-emerald-200 px-4 py-2 rounded-xl text-xs font-black transition-all cursor-pointer shadow-sm">
                        📥 Unduh Template
                    </button>
                </div>

                <!-- Upload Form -->
                <div class="bg-slate-50 p-6 rounded-2xl border border-slate-200/60 flex flex-col items-center justify-center gap-3 text-center">
                    <label class="cursor-pointer bg-blue-600 hover:bg-blue-700 text-white font-black text-xs px-6 py-3 rounded-2xl shadow-lg shadow-blue-600/25 transition-all inline-block">
                        📁 Pilih Berkas Excel (.xlsx)
                        <input type="file" wire:model="importShiftFile" class="hidden" accept=".xlsx">
                    </label>
                    <span class="text-[10px] text-slate-400 font-bold">(Maksimal ukuran file: 10MB)</span>
                    <div wire:loading wire:target="importShiftFile" class="text-xs text-blue-600 font-black">
                        ⚡ Memproses berkas Excel...
                    </div>
                </div>

                <!-- Preview Area -->
                @if(!empty($importShiftPreview) || !empty($importShiftErrors))
                    <div class="space-y-4">
                        <div class="flex items-center gap-4">
                            <span class="bg-emerald-100 text-emerald-800 text-[10px] font-black px-2.5 py-1 rounded-full">{{ $importShiftSuccessCount }} Data Valid</span>
                            <span class="bg-red-100 text-red-800 text-[10px] font-black px-2.5 py-1 rounded-full">{{ $importShiftFailCount }} Data Invalid</span>
                        </div>

                        <!-- Data Error (Jika Ada) -->
                        @if(!empty($importShiftErrors))
                            <div class="border border-red-200 rounded-2xl overflow-hidden">
                                <div class="bg-red-50 px-4 py-2.5 border-b border-red-100">
                                    <h4 class="text-[10px] font-black text-red-800 uppercase">Baris Bermasalah (Akan Dilewati)</h4>
                                </div>
                                <div class="max-h-[150px] overflow-y-auto divide-y divide-red-50 text-xs">
                                    @foreach($importShiftErrors as $err)
                                        <div class="px-4 py-2 flex items-center justify-between bg-red-50/20">
                                            <span class="font-bold text-red-600">Baris {{ $err['row'] }} ({{ $err['employee_code'] }})</span>
                                            <span class="text-slate-500 font-semibold">{{ $err['date'] }} - {{ $err['new_shift'] }}</span>
                                            <span class="font-black text-red-600 bg-red-100/50 px-2 py-0.5 rounded text-[9px]">{{ $err['error'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Data Valid (Pratinjau Perubahan) -->
                        @if(!empty($importShiftPreview))
                            <div class="border border-slate-100 rounded-2xl overflow-hidden">
                                <div class="bg-slate-50 px-4 py-2.5 border-b border-slate-100">
                                    <h4 class="text-[10px] font-black text-slate-800 uppercase">Pratinjau Perubahan Shift</h4>
                                </div>
                                <div class="max-h-[250px] overflow-y-auto divide-y divide-slate-100 text-xs">
                                    @foreach($importShiftPreview as $preview)
                                        <div class="px-4 py-3 flex items-center justify-between hover:bg-slate-50 transition-colors">
                                            <div>
                                                <div class="font-black text-slate-800">{{ $preview['employee_name'] }}</div>
                                                <div class="text-[10px] text-slate-400 font-bold">{{ $preview['employee_code'] }} • {{ \Carbon\Carbon::parse($preview['date'])->format('d F Y') }}</div>
                                            </div>
                                            <div class="flex items-center gap-3">
                                                <span class="bg-slate-100 text-slate-600 font-bold px-2 py-1 rounded text-[10px]">{{ $preview['old_shift'] }}</span>
                                                <span class="text-slate-400 font-bold">➜</span>
                                                <span class="bg-blue-50 text-blue-700 font-black px-2 py-1 rounded text-[10px]">{{ $preview['new_shift'] }}</span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Footer -->
            <div class="bg-slate-50 px-6 py-4 border-t border-slate-100 flex justify-end gap-3">
                <button type="button" wire:click="closeImportShiftModal" class="px-5 py-2.5 rounded-2xl border border-slate-200 text-slate-600 hover:bg-slate-100 text-xs font-black transition-colors cursor-pointer outline-none">
                    Batal
                </button>
                @if(!empty($importShiftPreview))
                    <button type="button" wire:click="processImportShift" class="bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs px-6 py-2.5 rounded-2xl shadow-lg shadow-emerald-600/20 transition-all cursor-pointer outline-none">
                        Simpan Perubahan Shift Massal
                    </button>
                @endif
            </div>
        </div>
    </div>
    @endif

    @if($showDownloadModal)
    <div style="position: fixed; inset: 0; background: rgba(15,23,42,0.4); backdrop-filter: blur(4px); z-index: 10000; display: flex; align-items: center; justify-content: center; padding: 1rem; overflow-y: auto;">
        <div style="position: relative; background: white; border-radius: 28px; max-width: 650px; width: 100%; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.15); border: 1px solid #f1f5f9; padding: 1.75rem; margin-top: auto; margin-bottom: auto;" class="animate-scale-up">
            
            {{-- Popup Overlay Loading Penuh Saat Klik Unduh File Excel --}}
            <div wire:loading.flex wire:target="downloadExcel" style="position: absolute; inset: 0; background: rgba(255, 255, 255, 0.92); backdrop-filter: blur(4px); z-index: 50; border-radius: 28px; flex-direction: column; align-items: center; justify-content: center; gap: 1rem; padding: 2rem; text-align: center;">
                <div style="width: 3.5rem; height: 3.5rem; background: #ecfdf5; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #059669; box-shadow: 0 10px 15px -3px rgba(5,150,105,0.1);">
                    <svg class="animate-spin" style="width: 1.8rem; height: 1.8rem;" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </div>
                <div>
                    <h5 style="font-size: 1.05rem; font-weight: 900; color: #0f172a; margin: 0 0 0.25rem 0;">Sedang Memproses File Excel...</h5>
                    <p style="font-size: 0.78rem; font-weight: 600; color: #64748b; margin: 0;">Sistem sedang menyusun rekap absensi vertikal & kalkulasi lembur harian. Harap tunggu sebentar.</p>
                </div>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem;">
                <h4 style="font-size: 1.15rem; font-weight: 900; margin: 0; color: #0f172a;">
                    📥 Download Rekap Absensi Excel
                </h4>
                <button wire:click="$set('showDownloadModal', false)" style="background: none; border: none; font-size: 1.25rem; cursor: pointer; color: #94a3b8;">&times;</button>
            </div>

            <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                <p style="font-size: 0.8rem; font-weight: 600; color: #64748b; margin: 0;">
                    Silakan pilih cabang / outlet yang ingin Anda download file rekap absensinya:
                </p>

                <div style="position: relative; display: flex; flex-direction: column; gap: 0.75rem; background: #f8fafc; padding: 1rem; border-radius: 16px; border: 1px solid #e2e8f0;">
                    {{-- Spinner Loading Saat Radio Button Diklik / Berpindah Opsi --}}
                    <div wire:loading.flex wire:target="downloadOutletOption" style="position: absolute; inset: 0; background: rgba(248, 250, 252, 0.85); backdrop-filter: blur(2px); z-index: 20; border-radius: 16px; align-items: center; justify-content: center; gap: 0.5rem; color: #059669; font-size: 0.78rem; font-weight: 800;">
                        <svg class="animate-spin" style="width: 1.1rem; height: 1.1rem;" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Memuat opsi cabang...</span>
                    </div>

                    <label style="display: flex; align-items: center; gap: 0.6rem; font-size: 0.825rem; font-weight: 800; color: #0f172a; cursor: pointer;">
                        <input type="radio" wire:model.live="downloadOutletOption" value="all" style="accent-color: #059669; width: 1.1rem; height: 1.1rem;">
                        <span>🌐 Semua Cabang / Outlet</span>
                    </label>

                    <label style="display: flex; align-items: center; gap: 0.6rem; font-size: 0.825rem; font-weight: 800; color: #0f172a; cursor: pointer;">
                        <input type="radio" wire:model.live="downloadOutletOption" value="specific" style="accent-color: #059669; width: 1.1rem; height: 1.1rem;">
                        <span>🏪 Pilih Cabang / Outlet Spesifik (Multi-Select)</span>
                    </label>
                </div>

                @if($downloadOutletOption === 'specific')
                    <div class="animate-fade-in">
                        <label style="font-size: 0.72rem; font-weight: 800; color: #475569; text-transform: uppercase; display: block; margin-bottom: 0.35rem;">
                            Pilih Cabang (Multi-Select)
                        </label>
                        <select wire:model="downloadOutletIds" multiple style="width: 100%; height: 140px; border: 1px solid #cbd5e1; border-radius: 14px; padding: 0.5rem; font-size: 0.8rem; font-weight: 600; outline: none; background: white;">
                            @foreach($outlets as $o)
                                <option value="{{ $o->id }}">[{{ $o->code }}] {{ $o->name }}</option>
                            @endforeach
                        </select>
                        <span style="font-size: 0.68rem; color: #94a3b8; margin-top: 0.25rem; display: block;">* Tahan tombol Ctrl (Windows) / Cmd (Mac) untuk memilih lebih dari 1 cabang.</span>
                    </div>
                @endif

                <div style="display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 0.5rem;">
                    <button type="button" wire:click="$set('showDownloadModal', false)" style="background: white; border: 1px solid #cbd5e1; border-radius: 12px; padding: 0.6rem 1.25rem; font-size: 0.8rem; font-weight: 800; color: #475569; cursor: pointer;">
                        Batal
                    </button>
                    <button type="button" wire:click="downloadExcel" wire:loading.attr="disabled" style="background: linear-gradient(to right, #059669, #0d9488); border: none; border-radius: 12px; padding: 0.6rem 1.5rem; font-size: 0.8rem; font-weight: 900; color: white; cursor: pointer; box-shadow: 0 4px 6px -1px rgba(5,150,105,0.2); display: inline-flex; align-items: center; gap: 0.5rem;">
                        <span>📥 Unduh File Excel</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- MODAL HASIL REKALKULASI LEMBUR OTOMATIS (POPUP DAFTAR DATA TERDAMPAK) -->
    @if($showRecalculateModal)
    <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-md flex items-center justify-center z-[70] p-4 overflow-y-auto" x-data="{ show: true }" x-show="show" x-transition.opacity>
        <div class="fixed inset-0" wire:click="closeRecalculateModal"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-4xl shadow-2xl border border-slate-100 overflow-hidden flex flex-col my-auto max-h-[85vh] z-10 animate-in fade-in-50 zoom-in-95 duration-200">
            <!-- Header -->
            <div class="bg-gradient-to-r from-slate-900 to-slate-800 text-white px-6 py-5 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-blue-500/20 border border-blue-400/30 flex items-center justify-center text-blue-400 font-black">
                        ⚡
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-black tracking-tight text-white">Hasil Rekalkulasi Lembur Otomatis</h3>
                            <span class="bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-[10px] font-black px-2.5 py-0.5 rounded-full uppercase">
                                {{ $recalculatedTotalCount }} Data Diperbarui
                            </span>
                        </div>
                        <p class="text-xs text-slate-400 font-semibold mt-0.5">Periode: {{ $recalculatedPeriodLabel }}</p>
                    </div>
                </div>
                <button type="button" wire:click="closeRecalculateModal" class="p-1.5 hover:bg-white/10 text-slate-400 hover:text-white rounded-xl transition-colors cursor-pointer outline-none">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Body (List of affected data) -->
            <div class="p-6 overflow-y-auto flex-1 space-y-4">
                @if(empty($recalculatedItems))
                    <div class="bg-slate-50 border border-dashed border-slate-200 rounded-2xl p-8 text-center">
                        <div class="w-12 h-12 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-3 font-black text-lg">
                            ✓
                        </div>
                        <h4 class="text-sm font-black text-slate-800">Semua Data Lembur Sudah Sesuai</h4>
                        <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto font-medium">
                            Tidak ada perbedaan data. Seluruh jam lembur dan shift libur nasional sudah tersinkronisasi 100% dengan aturan master shift database.
                        </p>
                    </div>
                @else
                    <div class="overflow-x-auto rounded-2xl border border-slate-200 shadow-2xs">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 text-[10px] font-black text-slate-500 uppercase tracking-wider border-b border-slate-200">
                                    <th class="py-3 px-4">Karyawan & Outlet</th>
                                    <th class="py-3 px-4">Tanggal</th>
                                    <th class="py-3 px-4">Shift</th>
                                    <th class="py-3 px-4 text-center">Jam Absen</th>
                                    <th class="py-3 px-4 text-center">Sebelum</th>
                                    <th class="py-3 px-4 text-center">Sesudah (Baru)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                                @foreach($recalculatedItems as $item)
                                    <tr class="hover:bg-slate-50/75 transition-colors">
                                        <td class="py-3 px-4">
                                            <div class="font-black text-slate-900">{{ $item['employee_name'] }}</div>
                                            <div class="text-[10px] text-slate-400 font-bold">[{{ $item['employee_code'] }}] • {{ $item['outlet_name'] }}</div>
                                        </td>
                                        <td class="py-3 px-4 font-bold text-slate-800 whitespace-nowrap">
                                            {{ $item['date'] }}
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black {{ $item['is_nh'] ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                                                {{ $item['is_nh'] ? '🇮🇩 ' : '' }}{{ $item['shift_name'] }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-center font-mono text-slate-600 font-bold whitespace-nowrap">
                                            {{ $item['clock_in_out'] }}
                                        </td>
                                        <td class="py-3 px-4 text-center whitespace-nowrap">
                                            <span class="bg-slate-100 text-slate-500 px-2 py-0.5 rounded text-[10px] font-black line-through">
                                                {{ $item['old_ovt'] }} Jam
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-center whitespace-nowrap">
                                            <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-0.5 rounded text-[10px] font-black">
                                                ➔ {{ $item['new_ovt'] }} Jam
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- Footer -->
            <div class="bg-slate-50 px-6 py-4 border-t border-slate-200 flex items-center justify-between flex-shrink-0">
                <span class="text-[11px] font-bold text-slate-500">
                    * Klik "Terapkan Perubahan" untuk menyimpan kalkulasi baru ke database & log audit.
                </span>
                <div class="flex items-center gap-2.5">
                    <button type="button" wire:click="closeRecalculateModal" class="px-4 py-2.5 rounded-2xl bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-black transition-colors cursor-pointer outline-none shadow-2xs">
                        Batal
                    </button>
                    @if(!empty($recalculatedItems))
                        <button type="button" wire:click="applyRecalculation" wire:loading.attr="disabled" class="px-5 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black transition-colors cursor-pointer outline-none shadow-sm flex items-center gap-2">
                            <span wire:loading.remove wire:target="applyRecalculation">✓ Terapkan Perubahan ({{ $recalculatedTotalCount }} Data)</span>
                            <span wire:loading wire:target="applyRecalculation">Menyimpan...</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif

    @include('livewire.owner.attendance._history-modal')
</div>
