<div class="space-y-6 pb-20 text-xs" style="font-family: 'Plus Jakarta Sans', sans-serif;">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    @if (session()->has('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" 
             class="fixed top-6 right-6 bg-emerald-50 border border-emerald-200 text-emerald-700 px-5 py-3.5 rounded-2xl font-bold text-xs flex items-center gap-2 shadow-lg z-50 transition-all duration-300">
            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session()->has('error'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" 
             class="fixed top-6 right-6 bg-red-50 border border-red-200 text-red-700 px-5 py-3.5 rounded-2xl font-bold text-xs flex items-center gap-2 shadow-lg z-50 transition-all duration-300">
            <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- Tab Switching -->
    <div class="flex items-center gap-2 border-b border-slate-100 pb-px flex-wrap">
        <button wire:click="setTab('pending_owner')" 
                class="px-5 py-3 border-b-2 font-black text-xs transition-all cursor-pointer outline-none {{ $activeTab === 'pending_owner' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-400 hover:text-slate-600' }}">
            ⏳ {{ auth()->user()->isOwner() ? 'Perlu Persetujuan Owner/Direktur' : 'Perlu Persetujuan Anda' }}
        </button>
        @if(auth()->user()->isOwner())
            <button wire:click="setTab('pending_manager')" 
                    class="px-5 py-3 border-b-2 font-black text-xs transition-all cursor-pointer outline-none {{ $activeTab === 'pending_manager' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-400 hover:text-slate-600' }}">
                ⏳ Pending Manager/HRD
            </button>
        @endif
        <button wire:click="setTab('history')" 
                class="px-5 py-3 border-b-2 font-black text-xs transition-all cursor-pointer outline-none {{ $activeTab === 'history' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-400 hover:text-slate-600' }}">
            ✅ Riwayat Keputusan
        </button>
    </div>

    @if(str_starts_with($activeTab, 'pending'))
        <div class="grid grid-cols-1 gap-6">
            @forelse($mutations as $row)
                @php
                    $pendingLog = \App\Services\MutationApprovalService::getCurrentStep($row);
                @endphp
                @if($pendingLog)
                    <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm space-y-4 hover:shadow-md transition-all">
                        <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                            <!-- Left: Employee Info -->
                            <div class="flex items-start gap-4">
                                <div class="w-12 h-12 rounded-2xl overflow-hidden bg-slate-100 text-slate-800 flex items-center justify-center font-black text-sm flex-shrink-0 shadow-sm border border-slate-200/50">
                                    @if($row->employee->user && $row->employee->user->profile_photo_path)
                                        <img src="{{ asset('storage/' . $row->employee->user->profile_photo_path) }}" class="w-full h-full object-cover">
                                    @else
                                        {{ substr($row->employee->user->name ?? $row->employee->employee_code, 0, 1) }}
                                    @endif
                                </div>
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-sm font-black text-slate-800">{{ $row->employee->user->name ?? '-' }}</h3>
                                        <span class="px-2 py-0.5 rounded-full text-[8px] font-black uppercase tracking-wider bg-slate-50 border border-slate-200 text-slate-500">
                                            {{ $row->employee->employee_code }}
                                        </span>
                                    </div>
                                    <div class="text-[10px] font-semibold text-slate-400 flex flex-wrap gap-x-3">
                                        <span>Mutasi: <strong class="text-blue-600 uppercase">{{ $row->mutation_type }}</strong></span>
                                        <span>•</span>
                                        <span>Mulai: <strong class="text-slate-600">{{ $row->start_date ? $row->start_date->translatedFormat('d F Y') : '-' }}</strong></span>
                                        @if($row->end_date)
                                            <span>•</span>
                                            <span>Selesai: <strong class="text-slate-600">{{ $row->end_date->translatedFormat('d F Y') }}</strong></span>
                                        @endif
                                    </div>
                                    @if($row->notes)
                                        <div class="text-[10px] text-slate-500 bg-slate-50 p-2.5 rounded-xl border border-slate-100 max-w-xl">
                                            <strong>Alasan HRD:</strong> {{ $row->notes }}
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Right: Transfer Info -->
                            <div class="flex items-center gap-3 bg-slate-50 p-3 rounded-2xl border border-slate-100 self-start">
                                <div class="flex flex-col text-center px-3 py-1">
                                    <span class="text-[8px] font-black text-slate-400 uppercase">Asal</span>
                                    <span class="text-xs font-bold text-slate-700 mt-0.5">{{ $row->employee->outlet?->name ?? 'Cabang Asal' }}</span>
                                </div>
                                <div class="text-slate-300">
                                    <svg class="w-4 h-4 stroke-[2.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"></path></svg>
                                </div>
                                <div class="flex flex-col text-center px-3 py-1">
                                    <span class="text-[8px] font-black text-slate-400 uppercase">Tujuan</span>
                                    <span class="text-xs font-bold text-blue-600 mt-0.5">{{ $row->outlet->name ?? '-' }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Staging & Audit Trail Alur Approval -->
                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 space-y-2">
                            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1">Staging & Riwayat Alur Mutasi:</div>
                            <div class="flex items-center gap-3 overflow-x-auto min-w-max py-1">
                                {{-- Step 0: Pencatat / HRD --}}
                                <div class="flex items-center gap-2">
                                    <div class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-[10px] font-semibold flex flex-col">
                                        <span class="font-extrabold text-[9px] text-slate-400 uppercase">Pencatat (HRD / Pengaju)</span>
                                        <span class="font-black text-slate-800">{{ $row->creator->name ?? 'HRD / Admin System' }}</span>
                                        <span class="text-[8px] text-slate-400 font-mono">{{ $row->created_at ? $row->created_at->format('d/m/Y H:i') : '-' }}</span>
                                    </div>
                                    <div class="text-slate-300 font-bold">→</div>
                                </div>

                                {{-- Steps Alur Approval --}}
                                @foreach($row->flow->steps as $step)
                                    @php
                                        $stepLog = $row->approvalLogs->where('step_order', $step->step_order)->first();
                                        $isCurrent = $step->step_order == $row->current_step_order;
                                        $isApproved = $stepLog && $stepLog->status === 'approved';
                                        $isRejected = $stepLog && $stepLog->status === 'rejected';
                                    @endphp
                                    <div class="flex items-center gap-2">
                                        <div class="px-3 py-2 rounded-xl border text-[10px] flex flex-col min-w-[130px] {{ $isCurrent ? 'bg-blue-600 text-white border-blue-600 shadow-sm' : ($isApproved ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : ($isRejected ? 'bg-red-50 text-red-800 border-red-200' : 'bg-white text-slate-400 border-slate-200')) }}">
                                            <div class="flex items-center justify-between gap-1">
                                                <span class="font-extrabold text-[9px] uppercase {{ $isCurrent ? 'text-blue-100' : 'text-slate-400' }}">Step {{ $step->step_order }}: {{ $step->approverPosition?->title ?? ($step->approver_role === 'owner' ? 'Owner' : 'Manager') }}</span>
                                                @if($isApproved)
                                                    <span class="text-emerald-600 font-black text-[9px]">✔</span>
                                                @elseif($isCurrent)
                                                    <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
                                                @endif
                                            </div>
                                            <span class="font-black text-xs mt-0.5 {{ $isCurrent ? 'text-white' : 'text-slate-800' }}">
                                                @if($isApproved)
                                                    {{ $stepLog->approver->name ?? 'Approver Step ' . $step->step_order }}
                                                @elseif($isCurrent)
                                                    Menunggu Keputusan...
                                                @else
                                                    -
                                                @endif
                                            </span>
                                            @if($stepLog && $stepLog->decided_at)
                                                <span class="text-[8px] opacity-75 font-mono">{{ $stepLog->decided_at->format('d/m/Y H:i') }}</span>
                                            @endif
                                        </div>
                                        @if(!$step->is_final)
                                            <div class="text-slate-300 font-bold">→</div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Form Catatan + Tombol Aksi -->
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pt-3 border-t border-slate-100">
                            <div class="flex-1 max-w-md">
                                <input type="text" wire:model.live="notes.{{ $pendingLog->id }}" placeholder="Tulis catatan atau instruksi keputusan..." 
                                       class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                            </div>
                            <div class="flex items-center gap-2 self-stretch md:self-auto justify-end">
                                <button type="button" wire:click="openDetailModal({{ $row->id }})" 
                                        class="bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-100 hover:border-blue-200 px-4 py-2.5 rounded-2xl font-black text-xs cursor-pointer transition-all flex items-center gap-1.5">
                                    🔍 Lihat Detail & Berkas
                                </button>
                                <button wire:click="processApproval({{ $pendingLog->id }}, 'rollback')" 
                                        class="bg-purple-50 hover:bg-purple-100 text-purple-700 border border-purple-100 hover:border-purple-200 px-4 py-2.5 rounded-2xl font-black text-xs cursor-pointer transition-all">
                                    ↩️ Rollback HRD
                                </button>
                                <button wire:click="processApproval({{ $pendingLog->id }}, 'rejected')" 
                                        class="bg-red-50 hover:bg-red-100 text-red-700 border border-red-100 hover:border-red-200 px-4 py-2.5 rounded-2xl font-black text-xs cursor-pointer transition-all">
                                    ❌ Tolak
                                </button>
                                <button wire:click="processApproval({{ $pendingLog->id }}, 'approved')" 
                                        class="bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-2xl font-black text-xs cursor-pointer transition-all shadow-md shadow-emerald-600/15">
                                    👍 Setujui & Lanjutkan
                                </button>
                            </div>
                        </div>
                    </div>
                @endif
            @empty
                <div class="bg-white p-12 text-center rounded-3xl border border-slate-100 font-bold text-slate-400">
                    Tidak ada pengajuan mutasi pada tab ini saat ini.
                </div>
            @endforelse
        </div>
    @else
        <!-- History Table -->
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                            <th class="py-4 px-6">Karyawan</th>
                            <th class="py-4 px-5">Cabang Asal → Tujuan</th>
                            <th class="py-4 px-5">Tipe Mutasi</th>
                            <th class="py-4 px-5">Keputusan Anda</th>
                            <th class="py-4 px-5">Tanggal Keputusan</th>
                            <th class="py-4 px-6">Catatan</th>
                            <th class="py-4 px-6 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                        @forelse($mutations as $row)
                            @php
                                $historyItem = ($row instanceof \App\Models\EmployeeOutletHistory) ? $row : $row->employeeOutletHistory;
                            @endphp
                            @if($historyItem)
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="py-4 px-6">
                                        <div class="font-black text-slate-800">{{ $historyItem->employee->user->name ?? '-' }}</div>
                                        <div class="text-[10px] text-slate-400 font-bold mt-0.5">{{ $historyItem->employee->employee_code ?? '' }}</div>
                                    </td>
                                    <td class="py-4 px-5">
                                        <span class="text-slate-500">{{ $historyItem->employee->outlet?->name ?? 'Outlet Asal' }}</span>
                                        <span class="text-slate-300 font-bold mx-1">→</span>
                                        <span class="text-blue-600 font-bold">{{ $historyItem->outlet->name ?? '-' }}</span>
                                    </td>
                                    <td class="py-4 px-5 uppercase text-[10px] font-black text-slate-600">
                                        {{ $historyItem->mutation_type }}
                                    </td>
                                    <td class="py-4 px-5">
                                        @if($historyItem->status === 'approved')
                                            <span class="bg-emerald-50 text-emerald-700 border border-emerald-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">SELESAI (DISETUJUI)</span>
                                        @elseif($historyItem->status === 'rejected')
                                            <span class="bg-red-50 text-red-700 border border-red-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">DITOLAK</span>
                                        @else
                                            <span class="bg-purple-50 text-purple-700 border border-purple-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">{{ $historyItem->status }}</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-5">
                                        {{-- Staging Audit Trail --}}
                                        <div class="space-y-1">
                                            <div class="text-[9px] text-slate-500 font-medium">
                                                📝 <strong>Pencatat:</strong> {{ $historyItem->creator->name ?? 'HRD / Admin' }}
                                            </div>
                                            @foreach($historyItem->approvalLogs as $log)
                                                @if($log->status === 'approved')
                                                    <div class="text-[9px] text-emerald-700 font-semibold">
                                                        ✔ <strong>Step {{ $log->step_order }}:</strong> {{ $log->approver->name ?? 'Approver' }} ({{ $log->decided_at ? $log->decided_at->format('d/m/Y H:i') : '' }})
                                                    </div>
                                                @elseif($log->status === 'rejected')
                                                    <div class="text-[9px] text-red-700 font-semibold">
                                                        ❌ <strong>Step {{ $log->step_order }}:</strong> {{ $log->approver->name ?? 'Approver' }} ({{ $log->decided_at ? $log->decided_at->format('d/m/Y H:i') : '' }})
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="py-4 px-6 text-slate-500 max-w-xs truncate">
                                        {{ $historyItem->approvalLogs->where('notes', '!=', null)->last()?->notes ?: ($historyItem->notes ?: '-') }}
                                    </td>
                                    <td class="py-4 px-6 text-right">
                                        <button type="button" wire:click="openDetailModal({{ $historyItem->id }})" 
                                                class="bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-100 px-3 py-1.5 rounded-xl font-bold text-[10px] cursor-pointer transition-all flex items-center gap-1 ml-auto">
                                            🔍 Detail & SK
                                        </button>
                                    </td>
                                </tr>
                            @endif
                        @empty
                            <tr>
                                <td colspan="7" class="py-16 text-center text-slate-400 font-bold">
                                    Belum ada riwayat keputusan yang dicatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($mutations instanceof \Illuminate\Pagination\LengthAwarePaginator && $mutations->hasPages())
                <div class="px-6 py-4 border-t border-slate-100">
                    {{ $mutations->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- MODAL POPUP DETAIL MUTASI & LAMPIRAN BERKAS --}}
    @if($showDetailModal && $detailMutation)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md z-50 flex items-center justify-center p-4" wire:click.self="closeDetailModal">
        <div class="bg-white w-full rounded-3xl border border-slate-100 overflow-hidden shadow-2xl flex flex-col animate-in fade-in zoom-in-95 duration-200 max-w-2xl max-h-[90vh]">
            {{-- Header --}}
            <div class="p-5 border-b border-slate-100 bg-slate-50 flex items-center justify-between flex-shrink-0">
                <div>
                    <h3 class="text-sm font-black text-slate-900">Detail Lengkap Pengajuan Mutasi Karyawan</h3>
                    <p class="text-[10px] font-bold text-slate-400">Informasi karyawan, cabang pengukuhan, berkas SK, dan riwayat staging approval.</p>
                </div>
                <button type="button" wire:click="closeDetailModal" class="w-8 h-8 rounded-full bg-white border border-slate-200 text-slate-400 hover:text-slate-700 font-bold flex items-center justify-center cursor-pointer transition-all">&times;</button>
            </div>

            {{-- Content Scrollable --}}
            <div class="p-6 space-y-5 overflow-y-auto flex-1 text-xs">
                {{-- Employee Info Box --}}
                <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 flex items-center gap-4">
                    <div class="w-14 h-14 rounded-2xl overflow-hidden bg-slate-200 text-slate-800 flex items-center justify-center font-black text-lg flex-shrink-0 shadow-sm border border-slate-300/50">
                        @if($detailMutation->employee->user && $detailMutation->employee->user->profile_photo_path)
                            <img src="{{ asset('storage/' . $detailMutation->employee->user->profile_photo_path) }}" class="w-full h-full object-cover">
                        @else
                            {{ substr($detailMutation->employee->user->name ?? $detailMutation->employee->employee_code, 0, 1) }}
                        @endif
                    </div>
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <h4 class="text-base font-black text-slate-900">{{ $detailMutation->employee->user->name ?? '-' }}</h4>
                            <span class="px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase bg-blue-50 border border-blue-200 text-blue-700">
                                {{ $detailMutation->employee->employee_code }}
                            </span>
                        </div>
                        <p class="text-[11px] font-bold text-slate-500">
                            Jabatan: <span class="text-slate-800">{{ $detailMutation->employee->position?->title ?? 'Staf' }}</span>
                        </p>
                    </div>
                </div>

                {{-- Transfer Outlets & Date --}}
                <div class="grid grid-cols-2 gap-4">
                    <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <span class="text-[9px] font-black text-slate-400 uppercase tracking-wider block mb-1">Cabang Asal</span>
                        <span class="text-sm font-black text-slate-800 block">{{ $detailMutation->employee->outlet?->name ?? 'Cabang Asal' }}</span>
                    </div>
                    <div class="bg-blue-50/60 p-4 rounded-2xl border border-blue-100">
                        <span class="text-[9px] font-black text-blue-400 uppercase tracking-wider block mb-1">Cabang Tujuan Mutasi</span>
                        <span class="text-sm font-black text-blue-700 block">{{ $detailMutation->outlet->name ?? '-' }}</span>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3 text-center">
                    <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                        <span class="text-[8px] font-black text-slate-400 uppercase block">Tipe Mutasi</span>
                        <span class="text-xs font-black text-slate-700 uppercase mt-0.5 block">{{ $detailMutation->mutation_type }}</span>
                    </div>
                    <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                        <span class="text-[8px] font-black text-slate-400 uppercase block">Tanggal Mulai</span>
                        <span class="text-xs font-black text-slate-700 mt-0.5 block">{{ $detailMutation->start_date ? $detailMutation->start_date->translatedFormat('d F Y') : '-' }}</span>
                    </div>
                    <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                        <span class="text-[8px] font-black text-slate-400 uppercase block">Tanggal Selesai</span>
                        <span class="text-xs font-black text-slate-700 mt-0.5 block">{{ $detailMutation->end_date ? $detailMutation->end_date->translatedFormat('d F Y') : 'Permanen' }}</span>
                    </div>
                </div>

                {{-- Alasan Pengajuan --}}
                @if($detailMutation->notes)
                    <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 space-y-1">
                        <span class="text-[9px] font-black text-slate-400 uppercase tracking-wider block">Alasan Pengajuan Mutasi (HRD):</span>
                        <p class="text-slate-700 font-semibold leading-relaxed">{{ $detailMutation->notes }}</p>
                    </div>
                @endif

                {{-- BERKAS LAMPIRAN / SK MUTASI --}}
                <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 space-y-2">
                    <span class="text-[9px] font-black text-slate-400 uppercase tracking-wider block">Berkas Lampiran / SK Mutasi:</span>
                    @if($detailMutation->doc_sk)
                        <div class="flex items-center justify-between bg-white p-3 rounded-xl border border-slate-200">
                            <div class="flex items-center gap-2">
                                <span class="text-lg">📄</span>
                                <div>
                                    <span class="font-bold text-slate-800 text-xs block">Dokumen SK Mutasi / Lampiran Nota</span>
                                    <span class="text-[9px] text-slate-400 font-mono">{{ basename($detailMutation->doc_sk) }}</span>
                                </div>
                            </div>
                            <a href="{{ asset('storage/' . $detailMutation->doc_sk) }}" target="_blank" class="bg-blue-600 hover:bg-blue-700 text-white px-3.5 py-2 rounded-xl font-extrabold text-[10px] transition-all shadow-sm flex items-center gap-1">
                                ↗️ Buka / Unduh Berkas
                            </a>
                        </div>
                    @else
                        <div class="text-slate-400 italic text-[11px] bg-white p-3 rounded-xl border border-slate-200 text-center font-medium">
                            Tidak ada berkas lampiran SK yang diunggah untuk mutasi ini.
                        </div>
                    @endif
                </div>

                {{-- TIMELINE STAGING AUDIT TRAIL LENGKAP --}}
                <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 space-y-3">
                    <span class="text-[9px] font-black text-slate-400 uppercase tracking-wider block">Staging & Audit Trail Persetujuan:</span>
                    <div class="space-y-2">
                        {{-- Step 0: HRD --}}
                        <div class="flex items-start gap-3 bg-white p-3 rounded-xl border border-slate-200">
                            <span class="w-6 h-6 rounded-full bg-slate-100 text-slate-600 font-black text-[10px] flex items-center justify-center border border-slate-200 mt-0.5">0</span>
                            <div class="flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="font-black text-slate-800">Pencatat Mutasi (HRD / Pengaju)</span>
                                    <span class="text-[9px] text-slate-400 font-mono">{{ $detailMutation->created_at ? $detailMutation->created_at->format('d M Y H:i') : '-' }}</span>
                                </div>
                                <span class="text-[10px] text-slate-500 font-bold block">{{ $detailMutation->creator->name ?? 'HRD / Admin System' }}</span>
                            </div>
                        </div>

                        {{-- Steps --}}
                        @if($detailMutation->flow)
                            @foreach($detailMutation->flow->steps as $step)
                                @php
                                    $log = $detailMutation->approvalLogs->where('step_order', $step->step_order)->first();
                                    $isDone = $log && in_array($log->status, ['approved', 'rejected', 'rollback']);
                                @endphp
                                <div class="flex items-start gap-3 bg-white p-3 rounded-xl border border-slate-200">
                                    <span class="w-6 h-6 rounded-full font-black text-[10px] flex items-center justify-center mt-0.5 {{ $isDone ? ($log->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700') : 'bg-blue-50 text-blue-600' }}">
                                        {{ $step->step_order }}
                                    </span>
                                    <div class="flex-1 space-y-0.5">
                                        <div class="flex items-center justify-between">
                                            <span class="font-black text-slate-800">Step {{ $step->step_order }}: {{ $step->approverPosition?->title ?? ($step->approver_role === 'owner' ? 'Owner / Direktur' : 'Manager Area') }}</span>
                                            @if($log && $log->decided_at)
                                                <span class="text-[9px] text-slate-400 font-mono">{{ $log->decided_at->format('d M Y H:i') }}</span>
                                            @endif
                                        </div>
                                        @if($log && $log->approver)
                                            <span class="text-[10px] text-slate-600 font-bold block">Oleh: {{ $log->approver->name }}</span>
                                            @if($log->notes)
                                                <div class="text-[10px] text-slate-500 bg-slate-50 p-2 rounded-lg border border-slate-100 mt-1">
                                                    <strong>Catatan Keputusan:</strong> {{ $log->notes }}
                                                </div>
                                            @endif
                                        @else
                                            <span class="text-[10px] text-slate-400 italic block">Menunggu keputusan approver...</span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="p-4 border-t border-slate-100 bg-slate-50 flex justify-end flex-shrink-0">
                <button type="button" wire:click="closeDetailModal" class="bg-slate-900 hover:bg-slate-800 text-white px-5 py-2 rounded-xl font-bold text-xs cursor-pointer transition-all">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    @endif
</div>
