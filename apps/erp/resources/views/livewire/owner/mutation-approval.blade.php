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

                        <!-- Progress Bar Alur Approval -->
                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 overflow-x-auto">
                            <div class="flex items-center gap-3 min-w-max py-1">
                                <span class="text-[9px] font-black text-slate-400 uppercase mr-2">Progress:</span>
                                @foreach($row->flow->steps as $step)
                                    @php
                                        $isCurrent = $step->step_order == $row->current_step_order;
                                        $isApproved = $step->step_order < $row->current_step_order;
                                    @endphp
                                    <div class="flex items-center gap-2">
                                        <div class="px-3 py-1.5 rounded-xl border text-[10px] font-bold flex items-center gap-1.5 {{ $isCurrent ? 'bg-blue-600 text-white border-blue-600 shadow-sm' : ($isApproved ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-white text-slate-400 border-slate-200') }}">
                                            @if($isApproved)
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                            @else
                                                <span class="w-2 h-2 rounded-full {{ $isCurrent ? 'bg-white animate-pulse' : 'bg-slate-300' }}"></span>
                                            @endif
                                            <span>{{ $step->approverPosition?->title ?? ($step->approver_role === 'owner' ? 'Owner' : 'Manager Area') }}</span>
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
                            <th class="py-4 px-6">Catatan Anda</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                        @forelse($mutations as $row)
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="py-4 px-6">
                                    <div class="font-black text-slate-800">{{ $row->employeeOutletHistory->employee->user->name ?? '-' }}</div>
                                    <div class="text-[10px] text-slate-400 font-bold mt-0.5">{{ $row->employeeOutletHistory->employee->employee_code }}</div>
                                </td>
                                <td class="py-4 px-5">
                                    <span class="text-slate-500">{{ $row->employeeOutletHistory->employee->outlet?->name ?? 'Outlet Asal' }}</span>
                                    <span class="text-slate-300 font-bold mx-1">→</span>
                                    <span class="text-blue-600 font-bold">{{ $row->employeeOutletHistory->outlet->name ?? '-' }}</span>
                                </td>
                                <td class="py-4 px-5 uppercase text-[10px] font-black text-slate-600">
                                    {{ $row->employeeOutletHistory->mutation_type }}
                                </td>
                                <td class="py-4 px-5">
                                    @if($row->status === 'approved')
                                        <span class="bg-emerald-50 text-emerald-700 border border-emerald-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">DISETUJUI</span>
                                    @elseif($row->status === 'rejected')
                                        <span class="bg-red-50 text-red-700 border border-red-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">DITOLAK</span>
                                    @else
                                        <span class="bg-purple-50 text-purple-700 border border-purple-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">{{ $row->status }}</span>
                                    @endif
                                </td>
                                <td class="py-4 px-5 font-mono text-slate-500">
                                    {{ $row->decided_at ? $row->decided_at->translatedFormat('d M Y H:i') : '-' }}
                                </td>
                                <td class="py-4 px-6 text-slate-500 max-w-xs truncate" title="{{ $row->notes }}">
                                    {{ $row->notes ?: '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-16 text-center text-slate-400 font-bold">
                                    Belum ada riwayat keputusan yang Anda berikan.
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
</div>
