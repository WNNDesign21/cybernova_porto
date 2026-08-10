<div class="p-6 bg-slate-50 min-h-screen">
    <div class="max-w-7xl mx-auto space-y-6">
        <div class="flex justify-between items-center bg-white p-5 rounded-xl shadow-sm border border-slate-200">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Manajemen Cuti Karyawan</h1>
                <p class="text-sm text-slate-500">Dashboard Pengelolaan Saldo, Approval, dan Konversi Cuti</p>
            </div>
            <div class="flex items-center space-x-3">
                @if(auth()->user()->isOwner() || strtolower(auth()->user()->role ?? '') === 'dep direktur')
                    <button wire:click="openAccessModal" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white text-sm font-bold rounded-lg shadow-sm transition cursor-pointer">
                        🛡️ Pengaturan Halaman
                    </button>
                @endif
                <a href="{{ route('owner.leave.settings') }}" class="inline-flex items-center px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-sm font-medium rounded-lg shadow-sm transition">
                    ⚙️ Pengaturan Kebijakan
                </a>
            </div>
        </div>

        @if (session()->has('success'))
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm rounded-xl">
                {{ session('success') }}
            </div>
        @endif
        @if (session()->has('error'))
            <div class="p-4 bg-rose-50 border border-rose-200 text-rose-700 text-sm rounded-xl">
                {{ session('error') }}
            </div>
        @endif

        {{-- Navigasi Tab --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-2 flex flex-wrap gap-2">
            @if($this->canAccessTab('pending_final'))
                <button wire:click="$set('activeTab', 'pending_final')" class="px-4 py-2 text-sm font-semibold rounded-lg transition cursor-pointer {{ $activeTab === 'pending_final' || $activeTab === 'approvals' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    ✅ Pending Approval Final
                </button>
            @endif
            @if($this->canAccessTab('pending_initial'))
                <button wire:click="$set('activeTab', 'pending_initial')" class="px-4 py-2 text-sm font-semibold rounded-lg transition cursor-pointer {{ $activeTab === 'pending_initial' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    ⏳ Pending Approval Awal
                </button>
            @endif
            @if($this->canAccessTab('history'))
                <button wire:click="$set('activeTab', 'history')" class="px-4 py-2 text-sm font-semibold rounded-lg transition cursor-pointer {{ $activeTab === 'history' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    📜 Riwayat Approval
                </button>
            @endif
            @if($this->canAccessTab('balances'))
                <button wire:click="$set('activeTab', 'balances')" class="px-4 py-2 text-sm font-semibold rounded-lg transition cursor-pointer {{ $activeTab === 'balances' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    📊 Saldo Karyawan & Konversi HK
                </button>
            @endif
            @if($this->canAccessTab('manual'))
                <button wire:click="$set('activeTab', 'manual')" class="px-4 py-2 text-sm font-semibold rounded-lg transition cursor-pointer {{ $activeTab === 'manual' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    ⚙️ Penyesuaian & Koreksi Saldo
                </button>
            @endif
            @if($this->canAccessTab('upmk'))
                <button wire:click="$set('activeTab', 'upmk')" class="px-4 py-2 text-sm font-semibold rounded-lg transition cursor-pointer {{ $activeTab === 'upmk' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    💰 Pencairan UPMK
                </button>
            @endif
            @if($this->canAccessTab('reset'))
                <button wire:click="$set('activeTab', 'reset')" class="px-4 py-2 text-sm font-semibold rounded-lg transition cursor-pointer {{ $activeTab === 'reset' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' }}">
                    ⏱️ Reset Tahunan
                </button>
            @endif
        </div>

        {{-- TAB 1: APPROVAL FINAL (OWNER) --}}
        @if ($this->canAccessTab('pending_final') && ($activeTab === 'pending_final' || $activeTab === 'approvals'))
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4">
                <h2 class="font-semibold text-slate-800">Pengajuan Cuti Menunggu Approval Final (Owner)</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-slate-600">
                        <thead class="bg-slate-50 text-slate-700 font-semibold border-b border-slate-200">
                            <tr>
                                <th class="p-3">Karyawan</th>
                                <th class="p-3">Jenis Cuti</th>
                                <th class="p-3">Tanggal</th>
                                <th class="p-3">Total Hari Kerja</th>
                                <th class="p-3">Alasan & Status</th>
                                <th class="p-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse($pendingApprovals as $req)
                                @php
                                    $stepIndex = 0;
                                    if (preg_match('/pending_step_(\d+)/', $req->status, $m)) {
                                        $stepIndex = (int)$m[1];
                                    }
                                @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="p-3 font-medium text-slate-900">
                                        <div>{{ $req->employee->user->name ?? '-' }}</div>
                                        <div class="text-xs text-slate-400 font-normal">{{ $req->employee->position->title ?? '-' }} • {{ $req->employee->outlet->name ?? '-' }}</div>
                                    </td>
                                    <td class="p-3"><span class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded-full text-xs font-semibold">{{ $req->leaveType->name }}</span></td>
                                    <td class="p-3">{{ $req->start_date->format('d/m/Y') }} - {{ $req->end_date->format('d/m/Y') }}</td>
                                    <td class="p-3 font-bold text-slate-800">{{ $req->total_days }} Hari</td>
                                    <td class="p-3">
                                        <div>{{ $req->reason }}</div>
                                        <span class="text-[10px] text-amber-600 font-bold uppercase tracking-wider block mt-0.5">
                                            {{ $req->status_label }}
                                        </span>
                                    </td>
                                    <td class="p-3 flex items-center gap-2">
                                        <button wire:click="openDetail({{ $req->id }})" class="px-3 py-1 bg-blue-50 text-blue-700 hover:bg-blue-100 font-semibold rounded-lg text-xs transition">🔍 Detail</button>
                                        <button wire:click="approveLeave({{ $req->id }}, {{ $stepIndex }})" class="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-medium">Setujui</button>
                                        <button wire:click="openRejectModal({{ $req->id }})" class="px-3 py-1 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-medium">Tolak</button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="p-4 text-center text-slate-400">Tidak ada pengajuan cuti yang menunggu approval final Owner.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- TAB 2: PENDING APPROVAL AWAL (STAGING MANAGER) --}}
        @if ($activeTab === 'pending_initial')
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4">
                <div class="flex justify-between items-center flex-wrap gap-4">
                    <div>
                        <h2 class="font-semibold text-slate-800">Pending Approval Awal (Staging Manager / Supervisor)</h2>
                        <p class="text-xs text-slate-500">Monitoring pengajuan cuti yang masih menggantung di tahap approval tingkat awal</p>
                    </div>
                    <input type="text" wire:model.live.debounce.300ms="searchQuery" placeholder="Cari nama karyawan..." class="px-4 py-2 border border-slate-300 rounded-lg text-sm w-72 focus:ring-emerald-500 focus:border-emerald-500">
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-slate-600">
                        <thead class="bg-slate-50 text-slate-700 font-semibold border-b border-slate-200">
                            <tr>
                                <th class="p-3">Karyawan</th>
                                <th class="p-3">Jenis Cuti</th>
                                <th class="p-3">Tanggal</th>
                                <th class="p-3">Total Hari</th>
                                <th class="p-3">Posisi Staging Antrean</th>
                                <th class="p-3">Alasan</th>
                                <th class="p-3">Aksi (Override)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse($pendingInitialApprovals as $req)
                                @php
                                    $stepIndex = 0;
                                    if (preg_match('/pending_step_(\d+)/', $req->status, $m)) {
                                        $stepIndex = (int)$m[1];
                                    }
                                @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="p-3 font-medium text-slate-900">
                                        <div>{{ $req->employee->user->name ?? '-' }}</div>
                                        <div class="text-xs text-slate-400 font-normal">{{ $req->employee->position->title ?? '-' }} • {{ $req->employee->outlet->name ?? '-' }}</div>
                                    </td>
                                    <td class="p-3"><span class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded-full text-xs font-semibold">{{ $req->leaveType->name }}</span></td>
                                    <td class="p-3">{{ $req->start_date->format('d/m/Y') }} - {{ $req->end_date->format('d/m/Y') }}</td>
                                    <td class="p-3 font-bold text-slate-800">{{ $req->total_days }} Hari</td>
                                    <td class="p-3">
                                        <span class="px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded-lg text-xs font-black inline-flex items-center gap-1">
                                            <span>⏳</span> {{ $req->status_label }}
                                        </span>
                                    </td>
                                    <td class="p-3">{{ $req->reason ?? '-' }}</td>
                                    <td class="p-3 flex items-center gap-2">
                                        <button wire:click="openDetail({{ $req->id }})" class="px-3 py-1 bg-blue-50 text-blue-700 hover:bg-blue-100 font-semibold rounded-lg text-xs transition">🔍 Detail</button>
                                        <button wire:click="approveLeave({{ $req->id }}, {{ $stepIndex }})" class="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-medium" title="Setujui langsung sebagai Owner">Override Setujui</button>
                                        <button wire:click="openRejectModal({{ $req->id }})" class="px-3 py-1 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-medium">Tolak</button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="p-4 text-center text-slate-400">Tidak ada pengajuan cuti yang pending di tingkat awal.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($pendingInitialApprovals)
                    <div>{{ $pendingInitialApprovals->links() }}</div>
                @endif
            </div>
        @endif

        {{-- TAB 3: RIWAYAT APPROVAL (APPROVED / REJECTED) --}}
        @if ($activeTab === 'history')
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4">
                <div class="flex justify-between items-center flex-wrap gap-4">
                    <div>
                        <h2 class="font-semibold text-slate-800">Riwayat Approval Cuti / Ijin</h2>
                        <p class="text-xs text-slate-500">Daftar rekapitulasi seluruh pengajuan yang telah disetujui atau ditolak</p>
                    </div>
                    <input type="text" wire:model.live.debounce.300ms="searchQuery" placeholder="Cari nama karyawan..." class="px-4 py-2 border border-slate-300 rounded-lg text-sm w-72 focus:ring-emerald-500 focus:border-emerald-500">
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-slate-600">
                        <thead class="bg-slate-50 text-slate-700 font-semibold border-b border-slate-200">
                            <tr>
                                <th class="p-3">Karyawan</th>
                                <th class="p-3">Jenis Cuti</th>
                                <th class="p-3">Tanggal Cuti</th>
                                <th class="p-3">Total Hari</th>
                                <th class="p-3">Status</th>
                                <th class="p-3">Approver / Penanggung Jawab</th>
                                <th class="p-3">Tanggal Diproses</th>
                                <th class="p-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse($approvalHistory as $req)
                                <tr class="hover:bg-slate-50">
                                    <td class="p-3 font-medium text-slate-900">
                                        <div>{{ $req->employee->user->name ?? '-' }}</div>
                                        <div class="text-xs text-slate-400 font-normal">{{ $req->employee->position->title ?? '-' }} • {{ $req->employee->outlet->name ?? '-' }}</div>
                                    </td>
                                    <td class="p-3"><span class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded-full text-xs font-semibold">{{ $req->leaveType->name }}</span></td>
                                    <td class="p-3">{{ $req->start_date->format('d/m/Y') }} - {{ $req->end_date->format('d/m/Y') }}</td>
                                    <td class="p-3 font-bold text-slate-800">{{ $req->total_days }} Hari</td>
                                    <td class="p-3">
                                        @if($req->status === 'approved')
                                            <span class="px-2.5 py-1 bg-emerald-100 text-emerald-800 rounded-full text-xs font-black">Disetujui</span>
                                        @else
                                            <span class="px-2.5 py-1 bg-rose-100 text-rose-800 rounded-full text-xs font-black">Ditolak</span>
                                        @endif
                                    </td>
                                    <td class="p-3 text-xs">
                                        @if($req->ownerApprovedBy)
                                            <div class="font-bold text-slate-800">Owner: {{ $req->ownerApprovedBy->name }}</div>
                                        @elseif($req->managerApprovedBy)
                                            <div class="font-bold text-slate-800">Manager: {{ $req->managerApprovedBy->name }}</div>
                                        @else
                                            <div class="text-slate-400">-</div>
                                        @endif
                                    </td>
                                    <td class="p-3 text-xs text-slate-500">
                                        {{ $req->updated_at ? $req->updated_at->translatedFormat('d M Y H:i') : '-' }}
                                    </td>
                                    <td class="p-3">
                                        <button wire:click="openDetail({{ $req->id }})" class="px-3 py-1 bg-blue-50 text-blue-700 hover:bg-blue-100 font-semibold rounded-lg text-xs transition">🔍 Detail</button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="p-4 text-center text-slate-400">Belum ada riwayat approval cuti.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($approvalHistory)
                    <div>{{ $approvalHistory->links() }}</div>
                @endif
            </div>
        @endif

        {{-- TAB: SALDO KARYAWAN --}}
        @if ($activeTab === 'balances')
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4">
                <div class="flex justify-between items-center gap-4 flex-wrap">
                    <div class="flex items-center gap-3">
                        <input type="text" wire:model.live.debounce.300ms="searchQuery" placeholder="Cari nama karyawan..." class="px-4 py-2 border border-slate-300 rounded-lg text-sm w-72 focus:ring-emerald-500 focus:border-emerald-500">
                        
                        <div class="flex items-center gap-1.5 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-lg text-xs">
                            <span class="font-bold text-slate-500">Tampilkan:</span>
                            <select wire:model.live="perPage" class="bg-transparent border-none font-black text-slate-800 outline-none cursor-pointer">
                                <option value="10">10 Data</option>
                                <option value="50">50 Data</option>
                                <option value="100">100 Data</option>
                                <option value="200">200 Data</option>
                                <option value="500">500 Data</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center space-x-2">
                        <select wire:model.live="filterMonth" class="px-3 py-2 border border-slate-300 rounded-lg text-sm font-semibold text-slate-700">
                            @foreach(range(1, 12) as $m)
                                <option value="{{ $m }}">{{ \Carbon\Carbon::create(2026, $m, 1)->translatedFormat('F') }}</option>
                            @endforeach
                        </select>
                        <select wire:model.live="filterYear" class="px-3 py-2 border border-slate-300 rounded-lg text-sm font-semibold text-slate-700">
                            <option value="{{ now()->year }}">Tahun {{ now()->year }}</option>
                            <option value="{{ now()->year - 1 }}">Tahun {{ now()->year - 1 }}</option>
                        </select>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-slate-600">
                        <thead class="bg-slate-50 text-slate-700 font-semibold border-b border-slate-200">
                            <tr>
                                <th class="p-3">Karyawan</th>
                                <th class="p-3">Outlet</th>
                                <th class="p-3">Total Cuti</th>
                                <th class="p-3">Status HK Periode Ini</th>
                                <th class="p-3">Hasil Konversi</th>
                                <th class="p-3 text-right">Aksi Konversi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse($balances as $emp)
                                @php
                                    $annualType = $leaveTypes->firstWhere('code', 'annual');
                                    $compType   = $leaveTypes->firstWhere('code', 'compensation');

                                    $annualBal  = $emp->leaveBalances->firstWhere('leave_type_id', $annualType?->id);
                                    $compBal    = $emp->leaveBalances->firstWhere('leave_type_id', $compType?->id);

                                    $valAnnual  = $annualBal ? $annualBal->current_balance : 0;
                                    $valComp    = $compBal ? $compBal->current_balance : 0;
                                    $totalLeave = $valAnnual + $valComp;

                                    // Real-time detection kelebihan HK (Strict Per Filter Month & Year)
                                    $hkInfo = \App\Services\HkConversionService::detectExcessHk($emp, $filterMonth, $filterYear);
                                    $hasExcess = $hkInfo['has_excess'];
                                    $excessDays = $hkInfo['excess_hk'];
                                    $conversionStatus = $hkInfo['conversion_status'];
                                    $existingConv = $hkInfo['conversion'];
                                @endphp
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="p-3 font-medium text-slate-900">
                                        <div class="flex items-center space-x-2">
                                            @if($hasExcess && $conversionStatus === 'none')
                                                <span class="relative flex h-3 w-3">
                                                  <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                                                  <span class="relative inline-flex rounded-full h-3 w-3 bg-amber-500"></span>
                                                </span>
                                            @endif
                                            <span class="{{ $hasExcess && $conversionStatus === 'none' ? 'font-black text-amber-700' : '' }}">
                                                {{ $emp->user->name ?? '-' }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="p-3">{{ $emp->outlet->name ?? '-' }}</td>
                                    <td class="p-3">
                                        <button type="button" wire:click="openBalanceDetailModal({{ $emp->id }})" class="group inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-slate-100 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-200 transition cursor-pointer">
                                            <span class="font-black text-xs text-slate-800 group-hover:text-emerald-700">{{ $totalLeave }} Hari</span>
                                            <span class="text-[10px] text-slate-400 group-hover:text-emerald-500">🔍 Detail</span>
                                        </button>
                                    </td>
                                    <td class="p-3">
                                        <div class="flex items-center space-x-2">
                                            <span class="text-xs font-semibold text-slate-500">
                                                {{ $hkInfo['actual_hk_worked'] }}/{{ $hkInfo['allocated_hk'] }} HK
                                            </span>
                                            @if($hasExcess)
                                                <span class="bg-amber-100 text-amber-800 border border-amber-300 text-[10px] font-black px-2 py-0.5 rounded-full">
                                                    +{{ $excessDays }} Hari Lebih
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <!-- KOLOM BARU: Hasil Konversi Periode Ini -->
                                    <td class="p-3">
                                        @if($existingConv)
                                            @php
                                                $daysLeave = (float)($existingConv->days_to_leave ?? 0);
                                                $daysCash  = (float)($existingConv->days_to_cash ?? 0);
                                                $cashAmount = (float)($existingConv->cash_amount ?? 0);
                                            @endphp
                                            <div class="space-y-1 text-xs">
                                                @if($daysLeave > 0)
                                                    <div class="inline-flex items-center gap-1 bg-blue-50 text-blue-700 border border-blue-200 px-2 py-0.5 rounded-md font-bold">
                                                        <span>🏝️</span> +{{ $daysLeave }} Hari Tambahan Cuti
                                                    </div>
                                                @endif
                                                @if($daysCash > 0)
                                                    <div class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded-md font-bold">
                                                        <span>💵</span> {{ $daysCash }} Hari Dibayarkan (Rp {{ number_format($cashAmount, 0, ',', '.') }})
                                                    </div>
                                                @endif
                                                @if($daysLeave == 0 && $daysCash == 0)
                                                    <span class="text-slate-400 italic">Dibatalkan / Diproses 0 Hari</span>
                                                @endif
                                            </div>
                                        @elseif($hasExcess)
                                            <span class="inline-flex items-center gap-1 bg-amber-50 text-amber-700 border border-amber-200 px-2 py-0.5 rounded-md font-bold text-xs">
                                                <span>⏳</span> Belum Dikonversi
                                            </span>
                                        @else
                                            <span class="text-slate-300 text-xs italic">-</span>
                                        @endif
                                    </td>
                                    <td class="p-3 text-right">
                                        @if($hasExcess)
                                            <button wire:click="openHkModal({{ $emp->id }})" type="button" class="inline-flex items-center gap-1 px-3 py-1.5 {{ $conversionStatus === 'approved' ? 'bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300' : 'bg-amber-500 hover:bg-amber-600 text-white shadow-sm' }} text-xs font-black rounded-xl transition">
                                                <span>⚡</span> {{ $conversionStatus === 'approved' ? 'Edit Konversi' : 'Konversi HK' }}
                                            </button>
                                        @else
                                            <span class="text-slate-300 text-xs italic">Normal</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="p-4 text-center text-slate-400">Tidak ada data karyawan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $balances->links() }}
            </div>
        @endif

        {{-- TAB: KONVERSI HK --}}
        @if ($activeTab === 'conversions')
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4">
                <h2 class="font-semibold text-slate-800">Antrian Konversi Kelebihan HK Kerja</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left text-slate-600">
                        <thead class="bg-slate-50 text-slate-700 font-semibold border-b border-slate-200">
                            <tr>
                                <th class="p-3">Karyawan</th>
                                <th class="p-3">Periode</th>
                                <th class="p-3">Target HK</th>
                                <th class="p-3">Aktual Masuk</th>
                                <th class="p-3">Kelebihan HK</th>
                                <th class="p-3">Hasil Cuti (1:1)</th>
                                <th class="p-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse($pendingConversions as $conv)
                                <tr class="hover:bg-slate-50">
                                    <td class="p-3 font-medium text-slate-900">{{ $conv->employee->user->name ?? '-' }}</td>
                                    <td class="p-3">{{ $conv->period_label }}</td>
                                    <td class="p-3">{{ $conv->allocated_hk }} Hari</td>
                                    <td class="p-3">{{ $conv->actual_hk_worked }} Hari</td>
                                    <td class="p-3 font-bold text-amber-600">+{{ $conv->excess_hk }} Hari</td>
                                    <td class="p-3 font-bold text-emerald-600">+{{ $conv->converted_days }} Hari Cuti</td>
                                    <td class="p-3 space-x-2">
                                        <button wire:click="approveConversion({{ $conv->id }})" class="px-3 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-medium">Setujui</button>
                                        <button wire:click="rejectConversion({{ $conv->id }})" class="px-3 py-1 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-medium">Tolak</button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="p-4 text-center text-slate-400">Tidak ada antrian konversi HK pending.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- MODAL DETAIL PENGAJUAN (OWNER) --}}
        @if ($showDetailModal && $selectedRequest)
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center z-50 p-4">
                <div class="bg-white rounded-2xl shadow-xl max-w-lg w-full p-6 space-y-4">
                    <div class="flex justify-between items-center border-b pb-3">
                        <h3 class="font-bold text-slate-900 text-lg">Detail Pengajuan Cuti</h3>
                        <button wire:click="closeDetail" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
                    </div>

                    <div class="space-y-3 text-sm">
                        <div class="flex justify-between border-b pb-2"><span class="text-slate-500">Karyawan:</span> <span class="font-bold text-slate-800">{{ $selectedRequest->employee->user->name ?? '-' }}</span></div>
                        <div class="flex justify-between border-b pb-2"><span class="text-slate-500">Jabatan / Outlet:</span> <span class="font-medium">{{ $selectedRequest->employee->position->title ?? '-' }} ({{ $selectedRequest->employee->outlet->name ?? '-' }})</span></div>
                        <div class="flex justify-between border-b pb-2"><span class="text-slate-500">Jenis Cuti:</span> <span class="font-bold text-emerald-600">{{ $selectedRequest->leaveType->name }}</span></div>
                        <div class="flex justify-between border-b pb-2"><span class="text-slate-500">Rentang Tanggal:</span> <span class="font-medium">{{ $selectedRequest->start_date->format('d M Y') }} s/d {{ $selectedRequest->end_date->format('d M Y') }}</span></div>
                        <div class="flex justify-between border-b pb-2"><span class="text-slate-500">Total Hari Kerja:</span> <span class="font-black text-slate-900 text-base">{{ $selectedRequest->total_days }} Hari</span></div>
                        
                        <div>
                            <span class="text-slate-500 block mb-1">Alasan Pengajuan:</span>
                            <div class="p-3 bg-slate-50 border rounded-xl text-slate-700 italic">{{ $selectedRequest->reason ?: 'Tidak ada catatan.' }}</div>
                        </div>

                        @if ($selectedRequest->document_path)
                            @php
                                $docUrl = asset('storage/' . $selectedRequest->document_path);
                                $ext    = strtolower(pathinfo($selectedRequest->document_path, PATHINFO_EXTENSION));
                                $isImg  = in_array($ext, ['jpg', 'jpeg', 'png', 'webp']);
                            @endphp
                            <div x-data="{ showLightbox: false }" class="pt-2 border-t">
                                <span class="text-slate-500 block mb-1 font-medium">Dokumen Pendukung:</span>
                                
                                <!-- Embedded Direct Thumbnail -->
                                <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 flex flex-col items-start gap-2">
                                    @if($isImg)
                                        <div @click="showLightbox = true" class="relative group cursor-pointer overflow-hidden rounded-lg border border-slate-200 max-h-48 w-full flex items-center justify-center bg-slate-100">
                                            <img src="{{ $docUrl }}" alt="Dokumen Cuti" class="max-h-48 object-contain transition-transform group-hover:scale-105">
                                            <div class="absolute inset-0 bg-slate-950/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white text-xs font-bold gap-1">
                                                🔍 Klik Perbesar Tampilan Full
                                            </div>
                                        </div>
                                    @else
                                        <div class="w-full flex items-center justify-between bg-white p-3 rounded-lg border border-slate-200">
                                            <div class="flex items-center gap-2">
                                                <span class="text-xl">📄</span>
                                                <div>
                                                    <div class="text-xs font-bold text-slate-800">Berkas Dokumen PDF</div>
                                                    <div class="text-[10px] text-slate-400">Format PDF Pendukung</div>
                                                </div>
                                            </div>
                                            <button type="button" @click="showLightbox = true" class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-xs rounded-lg transition">
                                                🔍 Lihat Full In-Page
                                            </button>
                                        </div>
                                    @endif
                                </div>

                                <!-- IN-PAGE FULLSCREEN LIGHTBOX VIEWER -->
                                <template x-teleport="body">
                                    <div x-show="showLightbox" x-transition style="position: fixed; inset: 0; z-index: 999999; background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(8px); display: flex; flex-direction: column; padding: 1.5rem;" @keydown.escape.window="showLightbox = false">
                                        <div style="display: flex; justify-content: space-between; align-items: center; color: white; margin-bottom: 1rem;">
                                            <div style="font-weight: 800; font-size: 1rem;">Lampiran Dokumen Cuti - {{ $selectedRequest->employee->user->name ?? '' }}</div>
                                            <button type="button" @click="showLightbox = false" style="background: rgba(255,255,255,0.2); border: none; color: white; padding: 0.5rem 1rem; border-radius: 9999px; font-weight: 800; cursor: pointer;">✕ Tutup Viewer</button>
                                        </div>
                                        <div style="flex: 1; display: flex; items-center; justify-content: center; overflow: hidden; background: rgba(0,0,0,0.4); border-radius: 16px; padding: 1rem;">
                                            @if($isImg)
                                                <img src="{{ $docUrl }}" style="max-width: 100%; max-height: 100%; object-fit: contain; border-radius: 8px;">
                                            @else
                                                <iframe src="{{ $docUrl }}" style="width: 100%; height: 100%; border: none; border-radius: 8px;"></iframe>
                                            @endif
                                        </div>
                                    </div>
                                </template>
                            </div>
                        @endif

                        @if ($selectedRequest->manager_notes || $selectedRequest->owner_notes)
                            <div class="pt-2 border-t">
                                <span class="text-slate-500 block mb-1">Riwayat Catatan Audit:</span>
                                <p class="text-xs text-slate-600 bg-amber-50 p-2.5 rounded-lg border border-amber-200">{{ $selectedRequest->manager_notes ?: $selectedRequest->owner_notes }}</p>
                            </div>
                        @endif
                    </div>

                    <div class="flex justify-end pt-2">
                        <button wire:click="closeDetail" class="px-4 py-2 bg-slate-100 text-slate-700 font-medium rounded-lg text-sm">Tutup</button>
                    </div>
                </div>
            </div>
        @endif

        {{-- MODAL REJECT REASON (OWNER) --}}
        @if ($showRejectModal)
            <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm flex items-center justify-center z-50 p-4">
                <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4">
                    <div class="flex justify-between items-center border-b pb-3">
                        <h3 class="font-bold text-rose-600 text-lg">Penolakan Pengajuan Cuti</h3>
                        <button wire:click="$set('showRejectModal', false)" class="text-slate-400 hover:text-slate-600 font-bold">✕</button>
                    </div>

                    <div class="space-y-3">
                        <p class="text-xs text-slate-500">Berikan alasan jelas mengapa pengajuan cuti ini ditolak. Alasan ini akan dikirimkan langsung ke dashboard karyawan.</p>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 uppercase mb-1">Alasan Penolakan</label>
                            <textarea wire:model="rejectReason" class="w-full px-3 py-2 border rounded-xl text-sm focus:ring-rose-500 focus:border-rose-500" rows="3" placeholder="Tuliskan alasan penolakan..."></textarea>
                            @error('rejectReason') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3 pt-2">
                        <button type="button" wire:click="$set('showRejectModal', false)" class="px-4 py-2 bg-slate-100 text-slate-700 text-sm font-medium rounded-lg">Batal</button>
                        <button type="button" wire:click="executeReject" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-sm font-bold rounded-lg shadow-sm">Konfirmasi Tolak Cuti</button>
                    </div>
                </div>
            </div>
        @endif

        {{-- TAB 4: MANUAL CREDIT / ADJUSTMENT --}}
        @if ($this->canAccessTab('manual') && $activeTab === 'manual')
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4">
                {{-- HEADER & FILTER BAR --}}
                <div class="flex justify-between items-center gap-4 flex-wrap pb-2 border-b border-slate-100">
                    <div>
                        <h2 class="font-bold text-slate-800 text-lg">Riwayat Penyesuaian & Koreksi Saldo Cuti</h2>
                        <p class="text-xs text-slate-500">Log audit trail pencatatan penambahan (+Kredit) & pengurangan (-Koreksi/Debit) saldo cuti karyawan</p>
                    </div>

                    @if($this->canAccessAction('manual_credit'))
                        <div class="flex items-center gap-2">
                            <button wire:click="openManualCreditModal" type="button" class="inline-flex items-center gap-2 px-4 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold text-xs rounded-xl shadow-md shadow-emerald-500/10 transition cursor-pointer">
                                <span>➕</span> Tambah Saldo Cuti
                            </button>
                            <button wire:click="openDeductModal" type="button" class="inline-flex items-center gap-2 px-4 py-2.5 bg-gradient-to-r from-rose-600 to-pink-600 hover:from-rose-700 hover:to-pink-700 text-white font-bold text-xs rounded-xl shadow-md shadow-rose-500/10 transition cursor-pointer">
                                <span>➖</span> Koreksi / Pengurangan Saldo
                            </button>
                        </div>
                    @endif
                </div>

                {{-- FILTER TOOLBAR --}}
                <div class="flex justify-between items-center gap-3 flex-wrap bg-slate-50 p-3 rounded-xl border border-slate-200">
                    <div class="flex items-center gap-3 flex-wrap">
                        {{-- SEARCH BAR --}}
                        <div class="relative">
                            <input type="text" wire:model.live.debounce.300ms="creditSearchQuery" placeholder="Cari nama karyawan / catatan..." class="px-3.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs w-64 focus:ring-emerald-500 focus:border-emerald-500">
                        </div>

                        {{-- PERPAGE DROPDOWN --}}
                        <div class="flex items-center gap-1.5 bg-white border border-slate-300 px-3 py-1.5 rounded-lg text-xs">
                            <span class="font-bold text-slate-500">Tampilkan:</span>
                            <select wire:model.live="creditPerPage" class="bg-transparent border-none font-black text-slate-800 outline-none cursor-pointer">
                                <option value="10">10 Data</option>
                                <option value="50">50 Data</option>
                                <option value="100">100 Data</option>
                                <option value="200">200 Data</option>
                                <option value="500">500 Data</option>
                            </select>
                        </div>
                    </div>

                    {{-- FILTER BULAN & TAHUN --}}
                    <div class="flex items-center gap-2">
                        <select wire:model.live="creditFilterMonth" class="px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-700">
                            <option value="0">Semua Bulan</option>
                            @foreach(range(1, 12) as $m)
                                <option value="{{ $m }}">{{ \Carbon\Carbon::create(2026, $m, 1)->translatedFormat('F') }}</option>
                            @endforeach
                        </select>
                        <select wire:model.live="creditFilterYear" class="px-3 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-700">
                            <option value="0">Semua Tahun</option>
                            <option value="{{ now()->year }}">Tahun {{ now()->year }}</option>
                            <option value="{{ now()->year - 1 }}">Tahun {{ now()->year - 1 }}</option>
                        </select>
                    </div>
                </div>

                {{-- TABEL RIWAYAT CREDIT --}}
                <div class="overflow-x-auto border border-slate-200 rounded-xl">
                    <table class="w-full text-xs text-left text-slate-600">
                        <thead class="bg-slate-50 font-bold text-slate-700 border-b border-slate-200 uppercase tracking-wider text-[11px]">
                            <tr>
                                <th class="p-3">Waktu Input</th>
                                <th class="p-3">Periode Saldo</th>
                                <th class="p-3">Karyawan</th>
                                <th class="p-3">Jenis Cuti</th>
                                <th class="p-3 text-center">Tambahan Saldo</th>
                                <th class="p-3">Alasan / Catatan</th>
                                <th class="p-3">Diinput Oleh</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @if($manualCreditHistory)
                                @forelse($manualCreditHistory as $trx)
                                    @php
                                        // Ekstrak info periode dari catatan jika ada format [Periode: Month Year]
                                        $periodText = '-';
                                        if ($trx->reference_month && $trx->reference_year) {
                                            $periodText = \Carbon\Carbon::create($trx->reference_year, $trx->reference_month, 1)->translatedFormat('F Y');
                                        } elseif (preg_match('/\[Periode:\s*([^\]]+)\]/', $trx->notes ?? '', $matches)) {
                                            $periodText = trim($matches[1]);
                                        } else {
                                            $periodText = $trx->created_at->format('F Y');
                                        }
                                        $cleanNotes = trim(preg_replace('/\[Periode:\s*[^\]]+\]/', '', $trx->notes ?? ''));
                                    @endphp
                                    <tr class="hover:bg-slate-50/80 transition">
                                        <td class="p-3">
                                            <div class="font-bold text-slate-800">{{ $trx->created_at->format('d M Y H:i') }}</div>
                                            <div class="text-[10px] text-slate-400 font-medium">Log #{{ $trx->id }}</div>
                                        </td>
                                        <td class="p-3">
                                            <span class="bg-indigo-50 text-indigo-700 border border-indigo-200 px-2 py-1 rounded-lg font-black text-xs inline-flex items-center gap-1">
                                                <span>📅</span> {{ $periodText }}
                                            </span>
                                        </td>
                                        <td class="p-3">
                                            <div class="font-black text-slate-900">{{ $trx->employee->user->name ?? '-' }}</div>
                                            <div class="text-[10px] text-slate-500 font-medium">{{ $trx->employee->position->title ?? '-' }}</div>
                                        </td>
                                        <td class="p-3">
                                            <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded-md font-bold text-[10px]">
                                                {{ $trx->leaveType->name ?? 'Cuti' }}
                                            </span>
                                        </td>
                                        <td class="p-3 text-center">
                                            @if($trx->transaction_type === 'debit')
                                                <span class="inline-flex items-center gap-1 bg-rose-100 text-rose-800 border border-rose-300 px-2.5 py-1 rounded-full font-black text-xs">
                                                    <span>-</span>{{ $trx->amount }} Hari (Koreksi)
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 bg-emerald-100 text-emerald-800 border border-emerald-300 px-2.5 py-1 rounded-full font-black text-xs">
                                                    <span>+</span>{{ $trx->amount }} Hari (Kredit)
                                                </span>
                                            @endif
                                            <div class="text-[10px] text-slate-400 mt-1 font-semibold">
                                                Saldo: {{ $trx->balance_before }} ➔ {{ $trx->balance_after }}
                                            </div>
                                        </td>
                                        <td class="p-3 max-w-xs">
                                            <p class="text-slate-700 italic bg-slate-50 p-2 rounded-lg border border-slate-200 text-xs">{{ $cleanNotes ?: 'Tidak ada catatan.' }}</p>
                                        </td>
                                        <td class="p-3">
                                            <span class="font-bold text-slate-700 block">{{ $trx->performer->name ?? 'System' }}</span>
                                            <span class="text-[10px] text-slate-400 font-medium">Audit HRD</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="p-6 text-center text-slate-400 italic">Belum ada riwayat penyesuaian / koreksi saldo cuti untuk filter ini.</td>
                                    </tr>
                                @endforelse
                            @endif
                        </tbody>
                    </table>
                </div>

                {{-- PAGINATION --}}
                @if($manualCreditHistory && $manualCreditHistory->hasPages())
                    <div class="pt-2">
                        {{ $manualCreditHistory->links() }}
                    </div>
                @endif
            </div>
        @endif

        {{-- MODAL 1: DEDICATED TAMBAH SALDO CUTI MANUAL --}}
        @if ($showManualCreditModal)
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center z-50 p-4">
                <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 space-y-4">
                    <div class="flex justify-between items-center border-b pb-3">
                        <h3 class="font-bold text-slate-900 text-base flex items-center gap-2">
                            <span class="p-1.5 bg-emerald-100 text-emerald-700 rounded-lg">➕</span> Tambah Saldo Cuti Manual
                        </h3>
                        <button wire:click="closeManualCreditModal" type="button" class="text-slate-400 hover:text-slate-600 font-bold text-base cursor-pointer">✕</button>
                    </div>

                    <form wire:submit="saveManualCredit" class="space-y-4 text-xs">
                        {{-- KARYAWAN (ALFABETIS A-Z) --}}
                        <div>
                            <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">1. Pilih Karyawan (Urut A-Z)</label>
                            <select wire:model="creditEmployeeId" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs font-semibold focus:ring-emerald-500 focus:border-emerald-500">
                                <option value="0">-- Pilih Karyawan --</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->user->name ?? '-' }} ({{ $emp->position->title ?? '-' }})</option>
                                @endforeach
                            </select>
                            @error('creditEmployeeId') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        {{-- PERIODE BULAN & TAHUN SALDO --}}
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">2. Periode Bulan</label>
                                <select wire:model="creditMonth" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs font-semibold">
                                    @foreach(range(1, 12) as $m)
                                        <option value="{{ $m }}">{{ \Carbon\Carbon::create(2026, $m, 1)->translatedFormat('F') }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">Tahun</label>
                                <select wire:model="creditYear" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs font-semibold">
                                    <option value="{{ now()->year }}">{{ now()->year }}</option>
                                    <option value="{{ now()->year - 1 }}">{{ now()->year - 1 }}</option>
                                </select>
                            </div>
                        </div>

                        {{-- JENIS CUTI --}}
                        <div>
                            <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">3. Jenis Cuti</label>
                            <select wire:model="creditLeaveTypeId" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs font-semibold">
                                <option value="0">-- Pilih Jenis Cuti --</option>
                                @foreach($leaveTypes as $type)
                                    <option value="{{ $type->id }}">{{ $type->name }} ({{ $type->pool_type === 'annual' ? 'Pool Saldo' : 'Per-Event' }})</option>
                                @endforeach
                            </select>
                            @error('creditLeaveTypeId') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        {{-- JUMLAH HARI --}}
                        <div>
                            <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">4. Jumlah Hari Tambahan (+)</label>
                            <input type="number" step="0.5" wire:model="creditDays" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs font-bold" placeholder="Contoh: 2">
                            @error('creditDays') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        {{-- ALASAN / CATATAN --}}
                        <div>
                            <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">5. Alasan / Catatan Penambahan</label>
                            <textarea wire:model="creditNotes" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs" rows="3" placeholder="Tuliskan catatan alasan penambahan saldo..."></textarea>
                            @error('creditNotes') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex justify-end gap-2 border-t pt-3">
                            <button type="button" wire:click="closeManualCreditModal" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs">Batal</button>
                            <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs shadow-md shadow-emerald-500/10">💾 Simpan Penambahan Saldo</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- MODAL 2: DEDICATED KOREKSI PENGURANGAN SALDO CUTI (2-STEP INTERAKTIF) --}}
        @if ($showDeductModal)
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center z-50 p-4">
                <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 space-y-4">
                    <div class="flex justify-between items-center border-b pb-3">
                        <h3 class="font-bold text-slate-900 text-base flex items-center gap-2">
                            <span class="p-1.5 bg-rose-100 text-rose-700 rounded-lg">➖</span> Koreksi / Pengurangan Saldo Cuti
                        </h3>
                        <button wire:click="closeDeductModal" type="button" class="text-slate-400 hover:text-slate-600 font-bold text-base cursor-pointer">✕</button>
                    </div>

                    <form wire:submit="executeDeduct" class="space-y-4 text-xs">
                        {{-- STEP 1: CARI & PILIH KARYAWAN --}}
                        <div class="bg-rose-50/50 p-3 rounded-xl border border-rose-100 space-y-2">
                            <label class="block font-black text-rose-900 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
                                <span class="w-5 h-5 rounded-full bg-rose-600 text-white flex items-center justify-center text-[10px]">1</span>
                                Cari & Pilih Karyawan
                            </label>
                            <select wire:model.live="deductEmployeeId" class="w-full px-3 py-2 bg-white border border-rose-300 rounded-xl text-xs font-bold text-slate-800 focus:ring-rose-500 focus:border-rose-500">
                                <option value="0">-- Klik Cari Nama Karyawan --</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->user->name ?? '-' }} ({{ $emp->position->title ?? '-' }} - {{ $emp->outlet->name ?? '-' }})</option>
                                @endforeach
                            </select>
                            @error('deductEmployeeId') <span class="text-xs text-rose-600 mt-1 block font-semibold">{{ $message }}</span> @enderror
                        </div>

                        {{-- DISPLAY RINGKASAN SALDO CUTI DARI SEMUA JENIS CUTI DARI KARYAWAN TERPILIH --}}
                        @if($deductEmployeeId > 0)
                            <div class="space-y-2">
                                <label class="block font-bold text-slate-700 uppercase tracking-wider text-[10px]">📊 Rincian Saldo Cuti Karyawan Terpilih saat ini:</label>
                                <div class="grid grid-cols-2 gap-2">
                                    @forelse($deductEmployeeBalances as $bal)
                                        <div class="p-2.5 bg-slate-50 border border-slate-200 rounded-xl flex justify-between items-center">
                                            <div>
                                                <div class="font-bold text-slate-800 text-[11px]">{{ $bal['type_name'] }}</div>
                                                <div class="text-[9px] text-slate-400">{{ $bal['pool_type'] === 'annual' ? 'Pool Saldo' : 'Per-Event' }}</div>
                                            </div>
                                            <div class="text-right">
                                                <div class="font-black text-slate-900 text-xs {{ $bal['current_balance'] > 0 ? 'text-emerald-700' : 'text-slate-500' }}">
                                                    {{ $bal['current_balance'] }} Hari
                                                </div>
                                                <div class="text-[9px] text-slate-400">Terpakai: {{ $bal['used_balance'] }}d</div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="col-span-2 text-center text-slate-400 italic py-2">Belum ada saldo cuti tercatat.</div>
                                    @endforelse
                                </div>
                            </div>
                        @endif

                        {{-- STEP 2: FORM PENGURANGAN SALDO CUTI --}}
                        <div class="space-y-3 pt-2 border-t">
                            <label class="block font-black text-slate-900 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
                                <span class="w-5 h-5 rounded-full bg-slate-800 text-white flex items-center justify-center text-[10px]">2</span>
                                Detail Pengurangan Saldo Cuti
                            </label>

                            {{-- PERIODE BULAN & TAHUN SALDO --}}
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">Periode Bulan</label>
                                    <select wire:model="deductMonth" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs font-semibold">
                                        @foreach(range(1, 12) as $m)
                                            <option value="{{ $m }}">{{ \Carbon\Carbon::create(2026, $m, 1)->translatedFormat('F') }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">Tahun</label>
                                    <select wire:model="deductYear" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs font-semibold">
                                        <option value="{{ now()->year }}">{{ now()->year }}</option>
                                        <option value="{{ now()->year - 1 }}">{{ now()->year - 1 }}</option>
                                    </select>
                                </div>
                            </div>

                            {{-- PILIH JENIS CUTI YANG AKAN DIKURANGI --}}
                            <div>
                                <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">Pilih Jenis Cuti Yang Akan Dikurangi</label>
                                <select wire:model="deductLeaveTypeId" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs font-semibold text-rose-900 focus:ring-rose-500 focus:border-rose-500">
                                    <option value="0">-- Pilih Jenis Cuti --</option>
                                    @foreach($leaveTypes as $type)
                                        <option value="{{ $type->id }}">{{ $type->name }} ({{ $type->pool_type === 'annual' ? 'Pool Saldo' : 'Per-Event' }})</option>
                                    @endforeach
                                </select>
                                @error('deductLeaveTypeId') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            {{-- JUMLAH HARI YANG DIKURANGI --}}
                            <div>
                                <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">Jumlah Hari Yang Dikurangi (-)</label>
                                <input type="number" step="0.5" wire:model="deductDays" class="w-full px-3 py-2 border border-rose-300 rounded-xl text-xs font-black text-rose-700 focus:ring-rose-500 focus:border-rose-500" placeholder="Contoh: 2">
                                @error('deductDays') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            {{-- ALASAN / CATATAN KOREKSI TRANSPARAN --}}
                            <div>
                                <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">Keterangan / Alasan Koreksi (Wajib Audit Trail)</label>
                                <textarea wire:model="deductNotes" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs" rows="3" placeholder="Tuliskan catatan alasan koreksi pengurangan saldo secara transparan..."></textarea>
                                @error('deductNotes') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 border-t pt-3">
                            <button type="button" wire:click="closeDeductModal" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs">Batal</button>
                            <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-xs shadow-md shadow-rose-500/10">
                                💾 Simpan Koreksi Pengurangan Saldo
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        {{-- TAB 5: PENCAIRAN UPMK (KARYAWAN RESIGN VS KARYAWAN AKTIF) --}}
        @if ($activeTab === 'upmk')
            <div class="space-y-6">
                {{-- FORM PENCAIRAN UPMK --}}
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-6">
                    <div class="flex justify-between items-center border-b border-slate-100 pb-4 flex-wrap gap-3">
                        <div>
                            <h2 class="font-bold text-slate-800 text-lg flex items-center gap-2">
                                <span class="p-2 bg-emerald-100 text-emerald-700 rounded-xl text-sm">💰</span> Formulir Pencairan Uang Cuti (UPMK / Encashment)
                            </h2>
                            <p class="text-xs text-slate-500 mt-1">Kalkulasi dan kompensasi pencairan hak sisa cuti untuk Karyawan Resign maupun Karyawan Aktif</p>
                        </div>
                    </div>

                    {{-- STEP 1: PILIH KATEGORI PENCAIRAN --}}
                    <div class="space-y-2">
                        <label class="block font-black text-slate-900 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-slate-800 text-white flex items-center justify-center text-[10px]">1</span>
                            Pilih Kategori Pencairan UPMK
                        </label>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 max-w-xl">
                            <label class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer transition {{ $upmkCategory === 'active' ? 'bg-blue-50/80 border-blue-500 text-blue-900 font-bold shadow-sm' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                                <input type="radio" wire:model.live="upmkCategory" value="active" class="text-blue-600 focus:ring-blue-500">
                                <div>
                                    <div class="text-xs font-bold flex items-center gap-1.5">
                                        <span>🏢</span> Pencairan Karyawan Aktif
                                    </div>
                                    <div class="text-[10px] text-slate-500 font-normal mt-0.5">Cairkan sebagian / seluruh sisa cuti untuk karyawan yang masih aktif bekerja</div>
                                </div>
                            </label>
                            <label class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer transition {{ $upmkCategory === 'resign' ? 'bg-purple-50/80 border-purple-500 text-purple-900 font-bold shadow-sm' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100' }}">
                                <input type="radio" wire:model.live="upmkCategory" value="resign" class="text-purple-600 focus:ring-purple-500">
                                <div>
                                    <div class="text-xs font-bold flex items-center gap-1.5">
                                        <span>🚪</span> Pencairan Karyawan Resign
                                    </div>
                                    <div class="text-[10px] text-slate-500 font-normal mt-0.5">Proses pencairan seluruh hak sisa cuti saat offboarding / mengundurkan diri</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    {{-- STEP 2: CARI & PILIH KARYAWAN --}}
                    <div class="space-y-3 pt-2 border-t">
                        <label class="block font-black text-slate-900 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
                            <span class="w-5 h-5 rounded-full bg-slate-800 text-white flex items-center justify-center text-[10px]">2</span>
                            Cari & Pilih Karyawan
                        </label>
                        <div class="max-w-xl">
                            <select wire:model.live="upmkEmployeeId" class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-xl text-xs font-bold text-slate-800 focus:ring-emerald-500 focus:border-emerald-500">
                                <option value="0">-- Klik Cari & Pilih Karyawan --</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->user->name ?? '-' }} ({{ $emp->position->title ?? '-' }} - {{ $emp->outlet->name ?? '-' }})</option>
                                @endforeach
                            </select>
                            @error('upmkEmployeeId') <span class="text-xs text-rose-600 mt-1 block font-semibold">{{ $message }}</span> @enderror
                        </div>

                        {{-- DISPLAY RINGKASAN SALDO CUTI KARYAWAN TERPILIH DARI SELURUH JENIS CUTI --}}
                        @if($upmkEmployeeId > 0)
                            <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3">
                                <label class="block font-bold text-slate-700 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
                                    <span>📊</span> Rincian Saldo Cuti Karyawan Terpilih Saat Ini:
                                </label>
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                                    @forelse($upmkEmployeeBalances as $bal)
                                        <div class="p-3 bg-white border border-slate-200 rounded-xl space-y-1 shadow-2xs">
                                            <div class="font-bold text-slate-800 text-xs truncate">{{ $bal['type_name'] }}</div>
                                            <div class="text-[9px] text-slate-400 uppercase tracking-wider">{{ $bal['pool_type'] === 'annual' ? 'Pool Saldo' : 'Per-Event' }}</div>
                                            <div class="flex justify-between items-baseline pt-1">
                                                <span class="text-[10px] text-slate-500">Sisa:</span>
                                                <span class="font-black text-sm {{ $bal['current_balance'] > 0 ? 'text-emerald-700' : 'text-slate-400' }}">
                                                    {{ $bal['current_balance'] }} Hari
                                                </span>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="col-span-4 text-center text-slate-400 italic py-2 text-xs">Belum ada saldo cuti tercatat.</div>
                                    @endforelse
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- STEP 3: FORM PENGISIAN DETAIL PENCAIRAN --}}
                    @if($upmkEmployeeId > 0)
                        <form wire:submit="processUpmkAdvanced" class="space-y-4 pt-2 border-t text-xs">
                            <label class="block font-black text-slate-900 uppercase tracking-wider text-[11px] flex items-center gap-1.5">
                                <span class="w-5 h-5 rounded-full bg-slate-800 text-white flex items-center justify-center text-[10px]">3</span>
                                Input Detail Pengajuan & Periode Pencairan
                            </label>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                {{-- JENIS CUTI YANG DICAIRKAN --}}
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">Jenis Cuti Yang Dicairkan</label>
                                    <select wire:model.live="upmkLeaveTypeId" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs font-semibold focus:ring-emerald-500">
                                        @foreach($leaveTypes as $type)
                                            <option value="{{ $type->id }}">{{ $type->name }} ({{ $type->pool_type === 'annual' ? 'Pool Saldo' : 'Per-Event' }})</option>
                                        @endforeach
                                    </select>
                                    @error('upmkLeaveTypeId') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                {{-- JUMLAH HARI DICAIRKAN --}}
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">
                                        Jumlah Hari Dicairkan {{ $upmkCategory === 'resign' ? '(Full Sisa Cuti)' : '' }}
                                    </label>
                                    <input type="number" step="0.5" wire:model.live="upmkDays" {{ $upmkCategory === 'resign' ? 'readonly' : '' }} class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs font-bold {{ $upmkCategory === 'resign' ? 'bg-slate-100 text-slate-600' : 'bg-white text-slate-800' }}" placeholder="Contoh: 5">
                                    @error('upmkDays') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                                </div>

                                {{-- PERIODE PAYROLL PENCAIRAN --}}
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">Periode Payroll Pencairan</label>
                                    <div class="grid grid-cols-2 gap-2">
                                        <select wire:model="upmkMonth" class="w-full px-2 py-2 border border-slate-300 rounded-xl text-xs font-semibold">
                                            @foreach(range(1, 12) as $m)
                                                <option value="{{ $m }}">{{ \Carbon\Carbon::create(2026, $m, 1)->translatedFormat('F') }}</option>
                                            @endforeach
                                        </select>
                                        <select wire:model="upmkYear" class="w-full px-2 py-2 border border-slate-300 rounded-xl text-xs font-semibold">
                                            <option value="{{ now()->year }}">{{ now()->year }}</option>
                                            <option value="{{ now()->year - 1 }}">{{ now()->year - 1 }}</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            {{-- ALASAN / CATATAN PENCAIRAN (WAJIB AUDIT TRAIL) --}}
                            <div>
                                <label class="block font-bold text-slate-700 mb-1 uppercase tracking-wider">Catatan / Alasan Pencairan UPMK (Wajib Audit Trail)</label>
                                <textarea wire:model="upmkNotes" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs" rows="2" placeholder="Tuliskan catatan alasan pengajuan pencairan UPMK secara jelas..."></textarea>
                                @error('upmkNotes') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            {{-- CARD PREVIEW ESTIMASI NOMINAL COMPENSASI UPMK --}}
                            @if($upmkCalculation)
                                <div class="p-4 bg-emerald-50/80 border border-emerald-200 rounded-2xl flex flex-wrap justify-between items-center gap-4">
                                    <div>
                                        <div class="text-xs font-bold text-emerald-900">Ringkasan Estimasi Kompensasi UPMK:</div>
                                        <div class="text-[11px] text-emerald-700 mt-0.5">
                                            {{ $upmkCalculation['days_to_payout'] }} Hari × Rp {{ number_format($upmkCalculation['daily_rate'], 0, ',', '.') }} / hari ({{ $upmkCalculation['payout_basis'] === 'basic_salary' ? 'Gaji Pokok' : 'Total Gaji' }})
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-[10px] text-emerald-700 font-bold uppercase">Total Uang Cuti UPMK</div>
                                        <div class="font-black text-xl text-emerald-800">Rp {{ number_format($upmkCalculation['total_payout'], 0, ',', '.') }}</div>
                                    </div>
                                </div>
                            @endif

                            <div class="flex justify-end pt-2">
                                <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-bold rounded-xl text-xs shadow-md shadow-emerald-500/10 cursor-pointer">
                                    💰 Proses Pencairan UPMK & Inject Payroll
                                </button>
                            </div>
                        </form>
                    @endif
                </div>

                {{-- TABEL RIWAYAT PENCAIRAN UPMK --}}
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 space-y-4">
                    <div class="flex justify-between items-center gap-4 flex-wrap pb-2 border-b border-slate-100">
                        <div>
                            <h2 class="font-bold text-slate-800 text-lg">Riwayat Pencairan UPMK</h2>
                            <p class="text-xs text-slate-500">Log audit trail pencatatan kompensasi UPMK Karyawan Resign & Karyawan Aktif</p>
                        </div>

                        {{-- FILTER PENCARIAN --}}
                        <div class="w-full md:w-64">
                            <input type="text" wire:model.live="upmkSearchQuery" class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs" placeholder="Cari nama karyawan / catatan...">
                        </div>
                    </div>

                    <div class="overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="w-full text-xs text-left text-slate-600">
                            <thead class="bg-slate-50 font-bold text-slate-700 border-b border-slate-200 uppercase tracking-wider text-[11px]">
                                <tr>
                                    <th class="p-3">Waktu Input</th>
                                    <th class="p-3">Periode Payroll</th>
                                    <th class="p-3">Karyawan</th>
                                    <th class="p-3">Kategori Status</th>
                                    <th class="p-3">Jenis Cuti & Jumlah</th>
                                    <th class="p-3">Total Kompensasi UPMK</th>
                                    <th class="p-3">Catatan Alasan</th>
                                    <th class="p-3">Diinput Oleh</th>
                                    <th class="p-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @if($upmkHistory)
                                    @forelse($upmkHistory as $trx)
                                        @php
                                            $periodText = '-';
                                            if ($trx->reference_month && $trx->reference_year) {
                                                $periodText = \Carbon\Carbon::create($trx->reference_year, $trx->reference_month, 1)->translatedFormat('F Y');
                                            } else {
                                                $periodText = $trx->created_at->format('F Y');
                                            }

                                            $isPendingOwner = str_contains($trx->notes ?? '', '[PENDING_APPROVAL_OWNER]');
                                            $isRejectedOwner= str_contains($trx->notes ?? '', '[DITOLAK_OWNER]');
                                            $isCancelled    = str_contains($trx->notes ?? '', '[DIBATALKAN]');
                                            $isResign       = str_contains($trx->notes ?? '', 'Karyawan Resign');
                                            $cleanNotes     = preg_replace('/\[.*?\]/', '', $trx->notes ?? '');

                                            $userRole = strtolower(auth()->user()->role ?? '');
                                            $isOwnerUser = in_array($userRole, ['owner', 'direktur', 'director', 'superadmin'], true);
                                        @endphp
                                        <tr class="hover:bg-slate-50/80 transition {{ $isCancelled || $isRejectedOwner ? 'bg-rose-50/40 opacity-75' : ($isPendingOwner ? 'bg-amber-50/40' : '') }}">
                                            <td class="p-3">
                                                <div class="font-bold text-slate-800">{{ $trx->created_at->format('d M Y H:i') }}</div>
                                                <div class="text-[10px] text-slate-400 font-medium">Log #{{ $trx->id }}</div>
                                            </td>
                                            <td class="p-3">
                                                <span class="bg-slate-100 text-slate-700 border border-slate-200 px-2 py-1 rounded-lg font-bold text-xs inline-flex items-center gap-1">
                                                    <span>📅</span> {{ $periodText }}
                                                </span>
                                            </td>
                                            <td class="p-3">
                                                <div class="font-bold text-slate-900">{{ $trx->employee->user->name ?? '-' }}</div>
                                                <div class="text-[10px] text-slate-500 font-medium">{{ $trx->employee->position->title ?? '-' }}</div>
                                            </td>
                                            <td class="p-3">
                                                @if($isPendingOwner)
                                                    <span class="bg-amber-100 text-amber-900 border border-amber-300 px-2.5 py-1 rounded-full font-black text-[11px] inline-flex items-center gap-1 shadow-2xs">
                                                        <span>⏳</span> Menunggu Approval Owner
                                                    </span>
                                                @elseif($isRejectedOwner)
                                                    <span class="bg-rose-100 text-rose-800 border border-rose-200 px-2.5 py-1 rounded-full font-bold text-[11px] inline-flex items-center gap-1">
                                                        <span>❌</span> Ditolak Owner
                                                    </span>
                                                @elseif($isCancelled)
                                                    <span class="bg-rose-100 text-rose-800 border border-rose-200 px-2.5 py-1 rounded-full font-bold text-[11px] inline-flex items-center gap-1">
                                                        <span>🚫</span> Dibatalkan (Void)
                                                    </span>
                                                @elseif($isResign)
                                                    <span class="bg-purple-50 text-purple-700 border border-purple-200 px-2.5 py-1 rounded-full font-bold text-[11px] inline-flex items-center gap-1">
                                                        <span>🚪</span> Karyawan Resign
                                                    </span>
                                                @else
                                                    <span class="bg-blue-50 text-blue-700 border border-blue-200 px-2.5 py-1 rounded-full font-bold text-[11px] inline-flex items-center gap-1">
                                                        <span>🏢</span> Karyawan Aktif
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="p-3">
                                                <div class="font-bold text-slate-800">{{ $trx->leaveType->name ?? 'Cuti Tahunan' }}</div>
                                                <div class="text-[11px] font-black {{ $isCancelled || $isRejectedOwner ? 'line-through text-slate-400' : ($isPendingOwner ? 'text-amber-700' : 'text-rose-600') }}">-{{ abs($trx->amount) }} Hari</div>
                                            </td>
                                            <td class="p-3">
                                                @php
                                                    $nominalText = '-';
                                                    $amountVal = abs($trx->amount);

                                                    if (preg_match('/Total UPMK:\s*Rp\s*([\d\.]+)/i', $trx->notes ?? '', $nMatches)) {
                                                        $nominalText = 'Rp ' . $nMatches[1];
                                                    } elseif (preg_match('/([\d\.]+)\s*Hari\s*×\s*Rp\s*([\d\.]+)/i', $trx->notes ?? '', $mMatches)) {
                                                        $daysCnt  = (float) $mMatches[1];
                                                        $rateVal  = (float) str_replace('.', '', $mMatches[2]);
                                                        $totVal   = round($daysCnt * $rateVal);
                                                        $nominalText = 'Rp ' . number_format($totVal, 0, ',', '.');
                                                    } elseif (preg_match_all('/Rp\s*([\d\.]+)/i', $trx->notes ?? '', $allMatches)) {
                                                        $lastMatch = end($allMatches[1]);
                                                        $rateVal   = (float) str_replace('.', '', $lastMatch);
                                                        $totVal    = $amountVal > 0 ? round($amountVal * $rateVal) : $rateVal;
                                                        $nominalText = 'Rp ' . number_format($totVal, 0, ',', '.');
                                                    }
                                                @endphp
                                                <div class="font-black {{ $isCancelled || $isRejectedOwner ? 'line-through text-slate-400' : 'text-emerald-700' }} text-xs">{{ $nominalText }}</div>
                                            </td>
                                            <td class="p-3 max-w-xs">
                                                <p class="text-xs text-slate-700 font-medium leading-snug line-clamp-2" title="{{ trim($trx->notes) }}">
                                                    {{ trim($trx->notes) ?: '-' }}
                                                </p>
                                            </td>
                                            <td class="p-3">
                                                <div class="font-bold text-slate-800">{{ $trx->performer->name ?? 'Sistem HRD' }}</div>
                                                <div class="text-[10px] text-slate-400 font-medium">Pengaju</div>
                                            </td>
                                            <td class="p-3 text-right whitespace-nowrap">
                                                @if($isPendingOwner)
                                                    @if($isOwnerUser)
                                                        <div class="flex justify-end gap-1.5">
                                                            <button wire:click="approvePendingUpmk({{ $trx->id }})" type="button" class="bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1.5 rounded-xl font-bold text-xs shadow-sm transition inline-flex items-center gap-1">
                                                                <span>✅</span> Setujui
                                                            </button>
                                                            <button wire:click="rejectPendingUpmk({{ $trx->id }})" type="button" class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 px-2.5 py-1.5 rounded-xl font-bold text-xs transition inline-flex items-center gap-1">
                                                                <span>❌</span> Tolak
                                                            </button>
                                                        </div>
                                                    @else
                                                        <span class="text-amber-700 font-bold text-[11px] bg-amber-50 px-2.5 py-1 rounded-lg border border-amber-200 inline-block">
                                                            ⏳ Menunggu Owner
                                                        </span>
                                                    @endif
                                                @elseif(!$isCancelled && !$isRejectedOwner && in_array($trx->source_type, ['upmk', 'upmk_payout'], true) && $trx->transaction_type === 'debit')
                                                    @if($isOwnerUser)
                                                        <button wire:click="confirmCancelUpmk({{ $trx->id }})" type="button" class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 px-3 py-1.5 rounded-xl font-bold text-xs transition inline-flex items-center gap-1 shadow-sm">
                                                            <span>🚫</span> Batalkan (Void)
                                                        </button>
                                                    @else
                                                        <span class="text-emerald-700 font-bold text-[11px] bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200 inline-block">
                                                            ✅ Disetujui
                                                        </span>
                                                    @endif
                                                @else
                                                    <span class="text-slate-300 text-xs font-semibold">—</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="p-6 text-center text-slate-400 italic">Belum ada riwayat pencairan UPMK yang tercatat.</td>
                                        </tr>
                                    @endforelse
                                @endif
                            </tbody>
                        </table>
                    </div>

                    {{-- PAGINATION --}}
                    @if($upmkHistory && $upmkHistory->hasPages())
                        <div class="pt-2">
                            {{ $upmkHistory->links() }}
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- TAB 6: RESET TAHUNAN --}}
        @if ($activeTab === 'reset')
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 space-y-4">
                <h2 class="font-semibold text-slate-800">Reset & Kadaluarsa Saldo Cuti Tahunan</h2>
                <p class="text-sm text-slate-500">Saldo Pool 1 yang tersisa di akhir tahun akan dihanguskan sesuai kebijakan perusahaan.</p>

                <div class="flex gap-4">
                    <button wire:click="previewReset" class="px-4 py-2 bg-slate-800 text-white rounded-lg text-sm">Simulasi / Preview Reset</button>
                </div>

                @if ($resetPreview !== null)
                    <div class="space-y-4">
                        <div class="overflow-x-auto border border-slate-200 rounded-xl">
                            <table class="w-full text-sm text-left text-slate-600">
                                <thead class="bg-slate-50 font-semibold border-b">
                                    <tr>
                                        <th class="p-3">Karyawan</th>
                                        <th class="p-3">Saldo Akhir Tahun</th>
                                        <th class="p-3">Carry Forward</th>
                                        <th class="p-3">Akan Hangus</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($resetPreview as $item)
                                        <tr class="border-b hover:bg-slate-50">
                                            <td class="p-3 font-medium">{{ $item['employee_name'] }}</td>
                                            <td class="p-3">{{ $item['current_balance'] }} Hari</td>
                                            <td class="p-3 text-slate-500">{{ $item['carry_forward'] }} Hari</td>
                                            <td class="p-3 font-bold text-rose-600">{{ $item['to_expire'] }} Hari</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="p-4 text-center text-slate-400">Tidak ada saldo cuti yang perlu dihanguskan.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="flex items-center space-x-3 bg-rose-50 p-4 rounded-xl border border-rose-200">
                            <input type="checkbox" wire:model="resetConfirmed" id="confirmReset" class="rounded text-rose-600 focus:ring-rose-500">
                            <label for="confirmReset" class="text-sm text-rose-800 font-medium">Saya paham tindakan ini akan menghanguskan sisa saldo cuti dan tidak dapat dibatalkan.</label>
                        </div>

                        <button wire:click="executeReset" class="px-6 py-2 bg-rose-600 hover:bg-rose-700 text-white font-medium rounded-lg text-sm shadow-sm">Eksekusi Reset Saldo Sekarang</button>
                    </div>
                @endif
            </div>
        @endif

        {{-- Modal Konversi HK --}}
        @include('livewire.owner._modal-convert-hk')

        {{-- MODAL PENGATURAN HAK AKSES HALAMAN (MULTI-SELECT MATRIX) --}}
        @if ($showAccessModal)
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center z-50 p-4 overflow-y-auto">
                <div class="bg-white rounded-2xl shadow-2xl max-w-2xl w-full p-6 space-y-5 my-8">
                    <div class="flex justify-between items-center border-b pb-3">
                        <div>
                            <h3 class="font-black text-slate-900 text-lg flex items-center gap-2">
                                <span>🛡️</span> Pengaturan Hak Akses Halaman Modular
                            </h3>
                            <p class="text-xs text-slate-500">Atur hak akses tab, tombol aksi, dan scope data secara dinamis & multi-select</p>
                        </div>
                        <button wire:click="closeAccessModal" class="text-slate-400 hover:text-slate-600 font-bold text-lg cursor-pointer">✕</button>
                    </div>

                    <div class="space-y-4 text-sm">
                        {{-- 1. PILIH TARGET AKSES --}}
                        <div class="bg-slate-50 p-4 rounded-xl border border-slate-200 space-y-3">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">1. Pilih Tipe Target Pengaturan</label>
                            <div class="flex gap-4">
                                <label class="flex items-center gap-2 text-xs font-bold cursor-pointer text-slate-700">
                                    <input type="radio" wire:model.live="accessTargetType" value="positions" class="text-blue-600 focus:ring-blue-500">
                                    <span>🏢 Multi-Select Jabatan</span>
                                </label>
                                <label class="flex items-center gap-2 text-xs font-bold cursor-pointer text-slate-700">
                                    <input type="radio" wire:model.live="accessTargetType" value="departments" class="text-blue-600 focus:ring-blue-500">
                                    <span>🏬 Multi-Select Departemen</span>
                                </label>
                                <label class="flex items-center gap-2 text-xs font-bold cursor-pointer text-slate-700">
                                    <input type="radio" wire:model.live="accessTargetType" value="employees" class="text-blue-600 focus:ring-blue-500">
                                    <span>👤 Karyawan Spesifik (Override)</span>
                                </label>
                            </div>

                            {{-- Pilihan Target Multi-Select Checkboxes --}}
                            <div class="pt-2">
                                <label class="block text-xs font-bold text-slate-600 mb-1.5">Pilih Target yang Diberikan Akses (Centang Banyak):</label>
                                <div class="max-h-40 overflow-y-auto bg-white p-3 rounded-lg border border-slate-200 grid grid-cols-2 gap-2">
                                    @if($accessTargetType === 'positions')
                                        @foreach($allPositions as $pos)
                                            <label class="flex items-center gap-2 text-xs text-slate-700 hover:bg-slate-50 p-1 rounded cursor-pointer">
                                                <input type="checkbox" wire:model.live="selectedTargetIds" value="{{ $pos->id }}" class="rounded text-blue-600 focus:ring-blue-500">
                                                <span>{{ $pos->title }}</span>
                                            </label>
                                        @endforeach
                                    @elseif($accessTargetType === 'departments')
                                        @foreach($allDepartments as $dept)
                                            <label class="flex items-center gap-2 text-xs text-slate-700 hover:bg-slate-50 p-1 rounded cursor-pointer">
                                                <input type="checkbox" wire:model.live="selectedTargetIds" value="{{ $dept->id }}" class="rounded text-blue-600 focus:ring-blue-500">
                                                <span>{{ $dept->name }}</span>
                                            </label>
                                        @endforeach
                                    @else
                                        @foreach($employees as $emp)
                                            <label class="flex items-center gap-2 text-xs text-slate-700 hover:bg-slate-50 p-1 rounded cursor-pointer">
                                                <input type="checkbox" wire:model.live="selectedTargetIds" value="{{ $emp->id }}" class="rounded text-blue-600 focus:ring-blue-500">
                                                <span>{{ $emp->user->name ?? '-' }} ({{ $emp->position->title ?? '-' }})</span>
                                            </label>
                                        @endforeach
                                    @endif
                                </div>
                                @error('selectedTargetIds') <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        {{-- 2. MATRIKS HAK AKSES TAB --}}
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">2. Akses Tab Halaman (Centang yang Diizinkan)</label>
                            <div class="grid grid-cols-2 gap-2 bg-slate-50 p-3 rounded-xl border border-slate-200 text-xs">
                                <label class="flex items-center gap-2 cursor-pointer font-medium text-slate-800">
                                    <input type="checkbox" wire:model="selectedAccessTabs" value="pending_final" class="rounded text-emerald-600">
                                    <span>✅ Tab Pending Approval Final</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer font-medium text-slate-800">
                                    <input type="checkbox" wire:model="selectedAccessTabs" value="pending_initial" class="rounded text-emerald-600">
                                    <span>⏳ Tab Pending Approval Awal</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer font-medium text-slate-800">
                                    <input type="checkbox" wire:model="selectedAccessTabs" value="history" class="rounded text-emerald-600">
                                    <span>📜 Tab Riwayat Approval</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer font-medium text-slate-800">
                                    <input type="checkbox" wire:model="selectedAccessTabs" value="balances" class="rounded text-emerald-600">
                                    <span>📊 Tab Saldo & Konversi HK</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer font-medium text-slate-800">
                                    <input type="checkbox" wire:model="selectedAccessTabs" value="conversions" class="rounded text-emerald-600">
                                    <span>🔄 Tab Antrian Konversi HK</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer font-medium text-slate-800">
                                    <input type="checkbox" wire:model="selectedAccessTabs" value="manual" class="rounded text-emerald-600">
                                    <span>✏️ Tab Manual Credit</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer font-medium text-slate-800">
                                    <input type="checkbox" wire:model="selectedAccessTabs" value="upmk" class="rounded text-emerald-600">
                                    <span>💰 Tab Pencairan UPMK</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer font-medium text-slate-800">
                                    <input type="checkbox" wire:model="selectedAccessTabs" value="reset" class="rounded text-emerald-600">
                                    <span>⏱️ Tab Reset Tahunan</span>
                                </label>
                            </div>
                        </div>

                        {{-- 3. MATRIKS HAK AKSES TOMBOL & AKSI --}}
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">3. Aksi Tombol Spesifik (Granular Actions)</label>
                            <div class="grid grid-cols-2 gap-2 bg-slate-50 p-3 rounded-xl border border-slate-200 text-xs">
                                <label class="flex items-center gap-2 cursor-pointer font-medium text-slate-800">
                                    <input type="checkbox" wire:model="selectedAccessActions" value="approve_leave" class="rounded text-blue-600">
                                    <span>Tombol Setujui Cuti</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer font-medium text-slate-800">
                                    <input type="checkbox" wire:model="selectedAccessActions" value="reject_leave" class="rounded text-blue-600">
                                    <span>Tombol Tolak Cuti</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer font-medium text-slate-800">
                                    <input type="checkbox" wire:model="selectedAccessActions" value="override_approve" class="rounded text-blue-600">
                                    <span>Tombol Override Setujui</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer font-medium text-slate-800">
                                    <input type="checkbox" wire:model="selectedAccessActions" value="convert_hk" class="rounded text-blue-600">
                                    <span>Tombol ⚡ Konversi HK</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer font-medium text-slate-800">
                                    <input type="checkbox" wire:model="selectedAccessActions" value="manual_credit" class="rounded text-blue-600">
                                    <span>Simpan Manual Credit</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer font-medium text-slate-800">
                                    <input type="checkbox" wire:model="selectedAccessActions" value="upmk" class="rounded text-blue-600">
                                    <span>Proses UPMK</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer font-medium text-slate-800">
                                    <input type="checkbox" wire:model="selectedAccessActions" value="reset" class="rounded text-blue-600">
                                    <span>Eksekusi Reset Tahunan</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t pt-3">
                        @if($editingConfigId)
                            <button wire:click="resetAccessForm" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs cursor-pointer">Batal Edit</button>
                        @endif
                        <button wire:click="saveAccessConfig" class="px-5 py-2 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold rounded-xl text-xs shadow-md shadow-blue-500/10 cursor-pointer">
                            {{ $editingConfigId ? '💾 Simpan Perubahan Aturan' : '➕ Tambah Aturan Akses Baru' }}
                        </button>
                    </div>

                    {{-- 4. DAFTAR ATURAN AKSES HAK HALAMAN YANG SEDANG AKTIF --}}
                    <div class="border-t pt-4 space-y-3">
                        <div class="flex justify-between items-center">
                            <h4 class="font-black text-slate-800 text-xs uppercase tracking-wider flex items-center gap-1.5">
                                <span>📋</span> Daftar Aturan Akses yang Sedang Aktif ({{ count($activeAccessConfigs) }})
                            </h4>
                        </div>

                        <div class="overflow-x-auto border border-slate-200 rounded-xl">
                            <table class="w-full text-xs text-left text-slate-600">
                                <thead class="bg-slate-50 font-bold text-slate-700 border-b border-slate-200 uppercase tracking-wider text-[10px]">
                                    <tr>
                                        <th class="p-2.5">Target (Jabatan / Dept / User)</th>
                                        <th class="p-2.5">Tab yang Diizinkan</th>
                                        <th class="p-2.5">Aksi Tombol Diizinkan</th>
                                        <th class="p-2.5 text-center">Kelola</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200">
                                    @forelse($activeAccessConfigs as $cfg)
                                        <tr class="hover:bg-slate-50/80 transition {{ $editingConfigId === $cfg->id ? 'bg-amber-50/50' : '' }}">
                                            <td class="p-2.5 font-bold text-slate-800">
                                                <div class="inline-flex items-center gap-1 bg-slate-100 text-slate-700 px-2 py-0.5 rounded text-[10px] font-black uppercase mb-1">
                                                    {{ $cfg->target_type }}
                                                </div>
                                                <div class="text-xs text-slate-900 font-extrabold">
                                                    @if($cfg->target_type === 'positions')
                                                        {{ implode(', ', \App\Models\Position::whereIn('id', $cfg->target_ids ?? [])->pluck('title')->toArray()) }}
                                                    @elseif($cfg->target_type === 'departments')
                                                        {{ implode(', ', \App\Models\Department::whereIn('id', $cfg->target_ids ?? [])->pluck('name')->toArray()) }}
                                                    @else
                                                        {{ implode(', ', \App\Models\Employee::with('user')->whereIn('id', $cfg->target_ids ?? [])->get()->pluck('user.name')->toArray()) }}
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="p-2.5">
                                                <div class="flex flex-wrap gap-1">
                                                    @foreach(($cfg->allowed_tabs ?: []) as $tb)
                                                        <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 px-1.5 py-0.5 rounded text-[10px] font-bold">{{ $tb }}</span>
                                                    @endforeach
                                                </div>
                                            </td>
                                            <td class="p-2.5">
                                                <div class="flex flex-wrap gap-1">
                                                    @foreach(($cfg->allowed_actions ?: []) as $act)
                                                        <span class="bg-blue-50 text-blue-700 border border-blue-200 px-1.5 py-0.5 rounded text-[10px] font-bold">{{ $act }}</span>
                                                    @endforeach
                                                </div>
                                            </td>
                                            <td class="p-2.5 text-center">
                                                <div class="flex items-center justify-center gap-1.5">
                                                    <button wire:click="editAccessConfig({{ $cfg->id }})" class="bg-amber-50 hover:bg-amber-100 text-amber-700 border border-amber-200 px-2 py-1 rounded text-[10px] font-black cursor-pointer">✏️ Edit</button>
                                                    <button onclick="confirm('Cabut hak akses ini?') || event.stopImmediatePropagation()" wire:click="deleteAccessConfig({{ $cfg->id }})" class="bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 px-2 py-1 rounded text-[10px] font-black cursor-pointer">🗑️ Cabut Akses</button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="p-4 text-center text-slate-400 text-xs">Belum ada aturan akses khusus yang disimpan. (Menggunakan default akses).</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- MODAL DETAIL TOTAL SALDO & RIWAYAT CUTI KARYAWAN --}}
    @if ($showBalanceDetailModal && $selectedBalanceEmployee)
        <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm flex items-center justify-center z-50 p-4 overflow-y-auto">
            <div class="bg-white rounded-3xl shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto flex flex-col border border-slate-100">
                <!-- Modal Header -->
                <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                    <div>
                        <h3 class="text-base font-black text-slate-800">Detail Rincian Saldo & Riwayat Cuti</h3>
                        <p class="text-[11px] text-slate-400 font-semibold mt-0.5">{{ $selectedBalanceEmployee->user->name }} • {{ $selectedBalanceEmployee->position->title ?? 'Karyawan' }} ({{ $selectedBalanceEmployee->outlet->name ?? '-' }})</p>
                    </div>
                    <button wire:click="closeBalanceDetailModal" class="w-8 h-8 rounded-full bg-white border border-slate-200 flex items-center justify-center text-slate-500 hover:text-slate-800 font-black cursor-pointer">✕</button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 space-y-6 flex-1 text-xs">
                    <!-- Ringkasan Jenis Cuti -->
                    <div>
                        <h4 class="font-black text-slate-900 mb-3 flex items-center gap-1.5 text-xs uppercase tracking-wider">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span> 
                            Rincian Seluruh Jenis Cuti Sistem
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            @forelse($selectedBalanceDetails['all_types_balances'] as $bal)
                                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 flex justify-between items-center {{ $bal['balance'] > 0 ? 'bg-emerald-50/40 border-emerald-200/60' : '' }}">
                                    <div>
                                        <span class="text-[10px] font-bold text-slate-500 uppercase tracking-wide block mb-0.5">{{ $bal['leave_type_name'] }}</span>
                                        <span class="font-mono text-[9px] text-slate-400">Tahun {{ $bal['year'] }}</span>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-base font-black font-mono {{ $bal['balance'] > 0 ? 'text-emerald-600' : 'text-slate-400' }}">{{ $bal['balance'] }} Hari</span>
                                    </div>
                                </div>
                            @empty
                                <div class="col-span-3 p-4 text-center text-slate-400 bg-slate-50 rounded-2xl border border-slate-100">
                                    Belum ada jenis cuti terdaftar.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Riwayat Transaksi Cuti -->
                    <div class="space-y-3 pt-2">
                        <div class="flex items-center justify-between">
                            <h4 class="font-black text-slate-900 flex items-center gap-1.5 text-xs uppercase tracking-wider">
                                <span class="w-2 h-2 rounded-full bg-blue-500"></span> 
                                Jurnal & Riwayat Transaksi Cuti
                            </h4>
                            <span class="text-[10px] font-bold text-slate-400">{{ count($selectedBalanceDetails['transactions']) }} Transaksi</span>
                        </div>

                        <div class="overflow-x-auto rounded-2xl border border-slate-200/80 bg-white">
                            <table class="w-full text-[11px] text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-100/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                                        <th class="py-2.5 px-3">Tanggal</th>
                                        <th class="py-2.5 px-3">Jenis Cuti</th>
                                        <th class="py-2.5 px-3">Tipe / Keterangan</th>
                                        <th class="py-2.5 px-3 text-right">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                                    @forelse($selectedBalanceDetails['transactions'] as $tx)
                                        <tr class="hover:bg-slate-50/80 transition-colors">
                                            <td class="py-2.5 px-3 font-mono text-slate-500 whitespace-nowrap">
                                                {{ $tx->created_at ? $tx->created_at->format('d M Y H:i') : '-' }}
                                            </td>
                                            <td class="py-2.5 px-3 font-bold text-slate-800 whitespace-nowrap">
                                                {{ $tx->leaveType->name ?? 'Cuti' }}
                                            </td>
                                            <td class="py-2.5 px-3">
                                                <div class="font-bold text-slate-800">{{ $tx->notes ?: ($tx->transaction_type === 'credit' ? 'Penambahan Saldo Cuti' : 'Pengurangan Saldo Cuti') }}</div>
                                                <div class="text-[9px] text-slate-400 font-semibold">Oleh: {{ $tx->performer->name ?? 'Sistem' }}</div>
                                            </td>
                                            <td class="py-2.5 px-3 text-right font-mono font-black whitespace-nowrap">
                                                @php
                                                    $amt = (float)($tx->days_amount ?? $tx->days ?? $tx->amount ?? 0);
                                                    $isCredit = in_array($tx->transaction_type, ['credit', 'ACCRUAL_MANUAL', 'MANUAL', 'HK_CONVERSION', 'ACCRUAL']);
                                                @endphp
                                                @if($isCredit)
                                                    <span class="text-emerald-600">+{{ $amt }} Hari</span>
                                                @else
                                                    <span class="text-red-600">-{{ $amt }} Hari</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="py-4 text-center text-slate-400 font-semibold">Belum ada riwayat transaksi cuti.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="p-4 border-t border-slate-100 bg-slate-50/50 flex justify-end">
                    <button wire:click="closeBalanceDetailModal" class="bg-slate-900 hover:bg-slate-800 text-white px-6 py-2.5 rounded-2xl font-black text-xs cursor-pointer transition-all">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    {{-- ========================================== --}}
    {{-- MODAL PEMBATALAN UPMK (VOID)               --}}
    {{-- ========================================== --}}
    @if($showCancelUpmkModal && $cancelUpmkTargetTrx)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm">
            <div class="bg-white rounded-3xl shadow-xl max-w-md w-full overflow-hidden border border-slate-100 animate-in fade-in zoom-in duration-200">
                <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-rose-50/60">
                    <div class="flex items-center gap-2 text-rose-700 font-black text-sm uppercase tracking-wide">
                        <span>🚫</span> Batalkan Pencairan UPMK (Void)
                    </div>
                    <button wire:click="$set('showCancelUpmkModal', false)" type="button" class="text-slate-400 hover:text-slate-600 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="p-6 space-y-4">
                    <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200/60 space-y-1.5 text-xs">
                        <div class="flex justify-between font-bold text-slate-700">
                            <span class="text-slate-500">Karyawan:</span>
                            <span class="text-slate-900">{{ $cancelUpmkTargetTrx['employee_name'] }}</span>
                        </div>
                        <div class="flex justify-between font-bold text-slate-700">
                            <span class="text-slate-500">Jumlah Cuti:</span>
                            <span class="text-rose-600">{{ $cancelUpmkTargetTrx['amount'] }} Hari ({{ $cancelUpmkTargetTrx['leave_type'] }})</span>
                        </div>
                        <div class="text-[11px] text-slate-500 italic border-t border-slate-200/60 pt-1.5 mt-1.5">
                            {{ $cancelUpmkTargetTrx['notes'] }}
                        </div>
                    </div>

                    <div class="p-3 bg-amber-50 rounded-xl border border-amber-200/70 text-amber-800 text-[11px] font-semibold space-y-1">
                        <div class="font-bold flex items-center gap-1"><span>⚡</span> Konsekuensi Pembatalan:</div>
                        <ul class="list-disc list-inside space-y-0.5 text-[10.5px] opacity-90">
                            <li>Saldo cuti karyawan akan <strong>dikembalikan (+{{ $cancelUpmkTargetTrx['amount'] }} Hari)</strong>.</li>
                            <li>Nominal UPMK akan <strong>dicabut otomatis dari Payroll</strong> periode terkait.</li>
                            <li>Riwayat audit trail pembatalan akan tersimpan secara permanen.</li>
                        </ul>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Alasan Pembatalan (Wajib) <span class="text-rose-500">*</span></label>
                        <textarea wire:model="cancelUpmkReason" rows="3" class="w-full text-xs rounded-xl border-slate-200 focus:border-rose-500 focus:ring-rose-500" placeholder="Contoh: Salah input jumlah hari oleh HRD, dibatalkan atas persetujuan karyawan..."></textarea>
                        @error('cancelUpmkReason') <span class="text-[11px] text-rose-600 font-bold block mt-1">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                    <button wire:click="$set('showCancelUpmkModal', false)" type="button" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-200 transition">
                        Batal
                    </button>
                    <button wire:click="executeCancelUpmk" type="button" class="bg-rose-600 hover:bg-rose-700 text-white px-4 py-2 rounded-xl font-bold text-xs shadow-sm transition inline-flex items-center gap-1">
                        <span>🚫</span> Konfirmasi Pembatalan
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
