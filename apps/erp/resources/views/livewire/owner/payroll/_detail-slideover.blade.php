<div x-data="{ activeTab: 'ringkasan' }" class="fixed inset-0 bg-slate-900/40 backdrop-blur-md z-50 flex justify-end">
    <div class="w-full max-w-full sm:max-w-[480px] bg-white h-full shadow-2xl flex flex-col transform transition-transform duration-300">
        <!-- Header -->
        <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50">
            <h2 class="text-sm font-black text-slate-900 uppercase tracking-wider">Audit Detail Gaji</h2>
            <button wire:click="$set('showDetail', false)" class="bg-slate-200/60 hover:bg-slate-200 border-none p-1.5 rounded-xl cursor-pointer text-slate-500 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <!-- Scrollable Body wrapper -->
        <div class="flex-1 overflow-y-auto p-5 space-y-5">
            <!-- Employee Header Info -->
            <div class="bg-slate-50 p-4 rounded-3xl border border-slate-100 space-y-3.5">
                <div class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-2xl overflow-hidden bg-gradient-to-r from-blue-600 to-indigo-600 text-white flex items-center justify-center font-black text-base shadow-sm">
                        @if($selectedPayroll->employee->user->profile_photo_path)
                            <img src="{{ asset('storage/' . $selectedPayroll->employee->user->profile_photo_path) }}" class="w-full h-full object-cover">
                        @else
                            {{ strtoupper(substr($selectedPayroll->employee->user->name, 0, 1)) }}
                        @endif
                    </div>
                    <div>
                        <div class="font-black text-slate-800 text-[13px]">{{ $selectedPayroll->employee->user->name }}</div>
                        <div class="text-[10px] text-slate-400 font-bold mt-0.5">{{ $selectedPayroll->employee->position->title }} • {{ $selectedPayroll->outlet->name ?? '-' }}</div>
                    </div>
                </div>

                <!-- HUD Attendance Metrics (Grid 7 Columns) -->
                <div class="grid grid-cols-7 gap-1 text-[8px] font-black text-center pt-3 border-t border-slate-200/60">
                    <div class="bg-emerald-50 text-emerald-700 border border-emerald-100/60 py-1.5 rounded-xl">
                        <div class="text-[9px]">{{ $detailAttendanceSummary['hadir'] ?? 0 }}</div>
                        <span class="opacity-80">Hadir</span>
                    </div>
                    <div class="bg-blue-50 text-blue-700 border border-blue-100/60 py-1.5 rounded-xl">
                        <div class="text-[9px]">{{ $detailAttendanceSummary['lembur'] ?? 0 }}</div>
                        <span class="opacity-80">Lembur</span>
                    </div>
                    <div class="bg-violet-50 text-violet-700 border border-violet-100/60 py-1.5 rounded-xl">
                        <div class="text-[9px]">{{ $selectedPayroll->base_snap['sick_count'] ?? 0 }}</div>
                        <span class="opacity-80">Sakit</span>
                    </div>
                    <div class="bg-teal-50 text-teal-700 border border-teal-100/60 py-1.5 rounded-xl">
                        <div class="text-[9px]">{{ $selectedPayroll->base_snap['leave_count'] ?? 0 }}</div>
                        <span class="opacity-80">Izin</span>
                    </div>
                    <div class="bg-amber-50 text-amber-700 border border-amber-100/60 py-1.5 rounded-xl">
                        <div class="text-[9px]">{{ $detailAttendanceSummary['terlambat'] ?? 0 }}</div>
                        <span class="opacity-80">Telat</span>
                    </div>
                    <div class="bg-red-50 text-red-700 border border-red-100/60 py-1.5 rounded-xl">
                        <div class="text-[9px]">{{ $detailAttendanceSummary['alfa'] ?? 0 }}</div>
                        <span class="opacity-80">Alfa</span>
                    </div>
                    <div class="bg-slate-100 text-slate-700 border border-slate-200/60 py-1.5 rounded-xl">
                        <div class="text-[9px]">{{ $detailAttendanceSummary['libnas'] ?? 0 }}</div>
                        <span class="opacity-80">Libnas</span>
                    </div>
                </div>
            </div>            <!-- Tab Navigation Bar -->
            <div class="flex gap-1 overflow-x-auto pb-1 border-b border-slate-100 scrollbar-none">
                <button @click="activeTab = 'ringkasan'" type="button" class="shrink-0 px-3.5 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all" :class="activeTab === 'ringkasan' ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-50 hover:bg-slate-100 text-slate-500 border border-slate-200/50'">
                    Ringkasan
                </button>
                <button @click="activeTab = 'hadir'" type="button" class="shrink-0 px-3.5 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all" :class="activeTab === 'hadir' ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-50 hover:bg-slate-100 text-slate-500 border border-slate-200/50'">
                    Hadir ({{ count($detailHadirRows ?? ($selectedPayroll->base_snap['detail_hadir_snap'] ?? [])) }})
                </button>
                <button @click="activeTab = 'lembur'" type="button" class="shrink-0 px-3.5 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all" :class="activeTab === 'lembur' ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-50 hover:bg-slate-100 text-slate-500 border border-slate-200/50'">
                    Lembur ({{ $detailAttendanceSummary['lembur'] ?? 0 }})
                </button>
                <button @click="activeTab = 'sakit'" type="button" class="shrink-0 px-3.5 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all" :class="activeTab === 'sakit' ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-50 hover:bg-slate-100 text-slate-500 border border-slate-200/50'">
                    Sakit ({{ $selectedPayroll->base_snap['sick_count'] ?? 0 }})
                </button>
                <button @click="activeTab = 'izin'" type="button" class="shrink-0 px-3.5 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all" :class="activeTab === 'izin' ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-50 hover:bg-slate-100 text-slate-500 border border-slate-200/50'">
                    Izin/Cuti ({{ count($detailLeaveRows ?? ($selectedPayroll->base_snap['detail_leave_snap'] ?? [])) }})
                </button>
                <button @click="activeTab = 'keterlambatan'" type="button" class="shrink-0 px-3.5 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all" :class="activeTab === 'keterlambatan' ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-50 hover:bg-slate-100 text-slate-500 border border-slate-200/50'">
                    Telat ({{ $detailAttendanceSummary['terlambat'] ?? 0 }})
                </button>
                <button @click="activeTab = 'absensi'" type="button" class="shrink-0 px-3.5 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all" :class="activeTab === 'absensi' ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-50 hover:bg-slate-100 text-slate-500 border border-slate-200/50'">
                    Alfa ({{ $detailAttendanceSummary['alfa'] ?? 0 }})
                </button>
                <button @click="activeTab = 'pending'" type="button" class="shrink-0 px-3.5 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all" :class="activeTab === 'pending' ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-50 hover:bg-slate-100 text-slate-500 border border-slate-200/50'">
                    Pending ({{ $detailAttendanceSummary['pending'] ?? 0 }})
                </button>
                <button @click="activeTab = 'libnas'" type="button" class="shrink-0 px-3.5 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider transition-all" :class="activeTab === 'libnas' ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-50 hover:bg-slate-100 text-slate-500 border border-slate-200/50'">
                    Libnas ({{ $detailAttendanceSummary['libnas'] ?? 0 }})
                </button>
            </div>

            <!-- Tab Content -->
            <div class="pt-1">
                <div x-show="activeTab === 'ringkasan'">
                    @include('livewire.owner.payroll._tab-ringkasan')
                </div>
                <div x-show="activeTab === 'hadir'" style="display: none;">
                    @include('livewire.owner.payroll._tab-hadir')
                </div>
                <div x-show="activeTab === 'lembur'" style="display: none;">
                    @include('livewire.owner.payroll._tab-lembur')
                </div>
                <div x-show="activeTab === 'sakit'" style="display: none;">
                    @include('livewire.owner.payroll._tab-sakit')
                </div>
                <div x-show="activeTab === 'izin'" style="display: none;">
                    @include('livewire.owner.payroll._tab-izin')
                </div>
                <div x-show="activeTab === 'keterlambatan'" style="display: none;">
                    @include('livewire.owner.payroll._tab-keterlambatan')
                </div>
                <div x-show="activeTab === 'absensi'" style="display: none;">
                    @include('livewire.owner.payroll._tab-absensi')
                </div>
                <div x-show="activeTab === 'pending'" style="display: none;">
                    @include('livewire.owner.payroll._tab-pending')
                </div>
                <div x-show="activeTab === 'libnas'" style="display: none;">
                    @include('livewire.owner.payroll._tab-libnas')
                </div>
            </div>

        </div>

        <!-- Total Sticky Footer -->
        <div class="p-5 bg-slate-950 text-white flex-shrink-0 flex justify-between items-center">
            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">TOTAL GAJI BERSIH</span>
            <span class="text-lg font-black text-blue-400">Rp {{ number_format($selectedPayroll->net_pay, 0, ',', '.') }}</span>
        </div>
    </div>
</div>
