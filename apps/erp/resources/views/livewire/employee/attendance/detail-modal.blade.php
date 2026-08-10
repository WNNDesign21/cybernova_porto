    <!-- Detail Modal -->
    @if($showDetailModal && $selectedAttendance)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto" x-data="{ show: true }" x-show="show" x-transition.opacity>
        <div class="fixed inset-0" wire:click="closeDetail"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-lg shadow-2xl border border-slate-100 overflow-hidden flex flex-col my-auto max-h-[90vh] z-10 animate-in fade-in-50 zoom-in-95 duration-200">
            <!-- Modal Header -->
            <div class="bg-slate-50 px-6 py-4 border-b border-slate-100 flex items-center justify-between flex-shrink-0">
                <div>
                    <span class="text-[8px] font-black text-slate-400 uppercase tracking-widest">Detail Kehadiran</span>
                    <h3 class="text-sm font-black text-slate-800 tracking-tight mt-0.5">
                        {{ \Carbon\Carbon::parse($selectedAttendance->clock_in ?? $selectedAttendance->created_at)->translatedFormat('l, d F Y') }}
                    </h3>
                </div>
                <button type="button" wire:click="closeDetail" class="p-1.5 hover:bg-slate-100 text-slate-400 hover:text-slate-600 rounded-xl transition-colors cursor-pointer outline-none font-bold">
                    ✕
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 overflow-y-auto flex-1 space-y-5">
                <!-- Foto / Bukti Absensi -->
                <div class="grid grid-cols-2 gap-4">
                    @if($selectedAttendance->photo_path)
                        <div class="space-y-1.5">
                            <span class="block text-[9px] font-black text-slate-400 uppercase tracking-wider">Foto Masuk (Clock In)</span>
                            <div class="aspect-square w-full rounded-2xl overflow-hidden bg-slate-50 border border-slate-100 shadow-inner">
                                <img src="{{ asset('storage/' . $selectedAttendance->photo_path) }}" class="w-full h-full object-cover">
                            </div>
                        </div>
                    @endif
                    @if($selectedAttendance->clock_out_photo_path)
                        <div class="space-y-1.5">
                            <span class="block text-[9px] font-black text-slate-400 uppercase tracking-wider">Foto Pulang (Clock Out)</span>
                            <div class="aspect-square w-full rounded-2xl overflow-hidden bg-slate-50 border border-slate-100 shadow-inner">
                                <img src="{{ asset('storage/' . $selectedAttendance->clock_out_photo_path) }}" class="w-full h-full object-cover">
                            </div>
                        </div>
                    @endif
                    @if(count($selectedAttendance->proof_files) > 0 && !$selectedAttendance->photo_path && !$selectedAttendance->clock_out_photo_path)
                        <div class="col-span-2 space-y-1.5">
                            <span class="block text-[9px] font-black text-slate-400 uppercase tracking-wider">Lampiran Bukti ({{ count($selectedAttendance->proof_files) }} Berkas)</span>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach($selectedAttendance->proof_files as $file)
                                    <div class="rounded-2xl overflow-hidden bg-slate-50 border border-slate-100 shadow-inner relative group h-28 flex items-center justify-center">
                                        @if(str_ends_with(strtolower($file), '.pdf'))
                                            <a href="{{ asset('storage/' . $file) }}" target="_blank" class="w-full h-full flex flex-col items-center justify-center gap-1 bg-red-50/30 hover:bg-red-50/60 transition-colors p-2 text-center text-[10px] font-bold text-red-700">
                                                <svg class="w-8 h-8 text-red-500 stroke-[1.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m.75 12l3 3m0 0l3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"></path></svg>
                                                <span>Lihat PDF</span>
                                            </a>
                                        @else
                                            <a href="{{ asset('storage/' . $file) }}" target="_blank" class="w-full h-full block">
                                                <img src="{{ asset('storage/' . $file) }}" class="w-full h-full object-cover">
                                            </a>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Informasi Detil -->
                <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 space-y-3">
                    <div class="grid grid-cols-2 gap-x-4 gap-y-3 text-xs font-semibold text-slate-600">
                        <div>
                            <span class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-0.5">Status Kehadiran</span>
                            @if($selectedAttendance->status === 'present')
                                <span class="text-slate-800 font-extrabold text-xs">Hadir (WFO)</span>
                            @elseif($selectedAttendance->status === 'sick')
                                <span class="text-amber-700 font-extrabold text-xs">Sakit</span>
                            @elseif($selectedAttendance->status === 'leave')
                                <span class="text-indigo-700 font-extrabold text-xs">Izin / Cuti</span>
                            @elseif($selectedAttendance->status === 'forgot')
                                <span class="text-purple-700 font-extrabold text-xs">Lupa Absen</span>
                            @endif
                        </div>

                        <div>
                            <span class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-0.5">Shift Kerja</span>
                            <span class="text-slate-800 font-extrabold text-xs">{{ $selectedAttendance->shift_name ?: '-' }}</span>
                        </div>

                        <div>
                            <span class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-0.5">Jam Masuk</span>
                            <span class="text-slate-800 font-extrabold text-xs">
                                {{ $selectedAttendance->clock_in ? \Carbon\Carbon::parse($selectedAttendance->clock_in)->format('H:i') : '--:--' }}
                            </span>
                        </div>

                        <div>
                            <span class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-0.5">Jam Pulang</span>
                            <span class="text-slate-800 font-extrabold text-xs">
                                {{ $selectedAttendance->clock_out ? \Carbon\Carbon::parse($selectedAttendance->clock_out)->format('H:i') : '--:--' }}
                            </span>
                        </div>

                        @if($selectedAttendance->overtime_hours > 0)
                            <div>
                                <span class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-0.5">Durasi Lembur</span>
                                <span class="text-emerald-700 font-extrabold text-xs">{{ $selectedAttendance->overtime_hours }} Jam</span>
                            </div>
                            <div>
                                <span class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-0.5">Catatan Lembur</span>
                                <span class="text-slate-700 text-xs">{{ $selectedAttendance->overtime_notes ?: '-' }}</span>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Alasan & Keterangan Tambahan -->
                @if($selectedAttendance->notes || $selectedAttendance->late_reason || $selectedAttendance->early_reason || $selectedAttendance->lat_long)
                    <div class="space-y-3.5">
                        @if($selectedAttendance->notes)
                            <div class="space-y-1">
                                <span class="block text-[9px] font-black text-slate-400 uppercase tracking-wider">Catatan Pengajuan</span>
                                <p class="text-slate-700 bg-slate-50 border border-slate-100 rounded-xl p-2.5 leading-relaxed text-xs">{{ $selectedAttendance->notes }}</p>
                            </div>
                        @endif

                        @if($selectedAttendance->late_reason)
                            <div class="space-y-1">
                                <span class="block text-[9px] font-black text-slate-400 uppercase tracking-wider">Alasan Keterlambatan</span>
                                <p class="text-red-700 bg-red-50/30 border border-red-100/50 rounded-xl p-2.5 leading-relaxed text-xs">{{ $selectedAttendance->late_reason }}</p>
                            </div>
                        @endif

                        @if($selectedAttendance->early_reason)
                            <div class="space-y-1">
                                <span class="block text-[9px] font-black text-slate-400 uppercase tracking-wider">Alasan Pulang Cepat</span>
                                <p class="text-amber-700 bg-amber-50/30 border border-amber-100/50 rounded-xl p-2.5 leading-relaxed text-xs">{{ $selectedAttendance->early_reason }}</p>
                            </div>
                        @endif

                        @if($selectedAttendance->lat_long)
                            <div class="space-y-1">
                                <span class="block text-[9px] font-black text-slate-400 uppercase tracking-wider">Lokasi Presensi (GPS)</span>
                                <div class="flex items-center gap-2 text-xs">
                                    <span class="text-slate-700 font-bold bg-slate-50 border border-slate-150 py-1.5 px-3 rounded-xl flex-1 truncate">{{ $selectedAttendance->lat_long }}</span>
                                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($selectedAttendance->lat_long) }}" target="_blank" 
                                       class="bg-slate-950 hover:bg-slate-900 text-white font-extrabold px-3 py-2 rounded-xl text-[10px] transition-colors uppercase tracking-wider cursor-pointer">Buka Maps</a>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Status Kelayakan / Progress Approval & WA Quick Contact -->
                @php
                    $empName = Auth::user()->name;
                    $dateStr = \Carbon\Carbon::parse($selectedAttendance->clock_in ?? $selectedAttendance->created_at)->translatedFormat('d F Y');
                    $statusText = '';
                    if ($selectedAttendance->status === 'present') {
                        $statusText = 'Hadir';
                    } elseif ($selectedAttendance->status === 'sick') {
                        $statusText = 'Sakit';
                    } elseif ($selectedAttendance->status === 'leave') {
                        $statusText = 'Izin/Cuti';
                    } elseif ($selectedAttendance->status === 'forgot') {
                        $statusText = 'Lupa Absen';
                    } else {
                        $statusText = 'Kehadiran';
                    }

                    $waUrl = '';
                    if ($selectedApproverPhone) {
                        $approvalLink = url(($selectedAttendance->approval_status === 'pending' ? '/manager' : '/owner') . '/attendance-approvals') . '?open_id=' . $selectedAttendance->id;
                        $msg = "Halo Bapak/Ibu, saya {$empName} ingin mengajukan persetujuan absensi ({$statusText}) untuk tanggal {$dateStr}. Mohon untuk meninjau dan menyetujuinya melalui link berikut: {$approvalLink}";
                        $waUrl = "https://wa.me/{$selectedApproverPhone}?text=" . urlencode($msg);
                    }
                @endphp

                <div class="space-y-3.5 border-t border-slate-100 pt-5">
                    <span class="block text-[9px] font-black text-slate-400 uppercase tracking-wider">Progres Persetujuan Upah</span>
                    
                    <div class="relative pl-6 space-y-6 before:absolute before:left-[11px] before:top-2 before:bottom-2 before:w-[2px] before:bg-slate-100">
                        
                        <!-- Langkah 1: Pengajuan -->
                        @php
                            $clockInTime = $selectedAttendance->clock_in ?? $selectedAttendance->created_at;
                        @endphp
                        <div class="relative flex gap-4">
                            <!-- Icon Indicator -->
                            <div class="absolute -left-6 w-6 h-6 rounded-full bg-emerald-50 border-2 border-emerald-505 flex items-center justify-center text-[10px] z-10 text-emerald-600 font-bold">
                                ✓
                            </div>
                            <!-- Card -->
                            <div class="bg-slate-50 border border-slate-100 rounded-2xl p-3 flex-1 flex justify-between items-start">
                                <div>
                                    <h4 class="font-extrabold text-slate-800 text-xs">Absensi Diajukan</h4>
                                    <p class="text-[10px] text-slate-550 text-slate-500 font-semibold mt-0.5">Diajukan oleh Anda sendiri.</p>
                                </div>
                                <span class="text-[9px] text-slate-400 font-bold">
                                    {{ \Carbon\Carbon::parse($clockInTime)->format('H:i') }}
                                </span>
                            </div>
                        </div>
                        <!-- Langkah 2: Persetujuan Tier 1 -->
                        @php
                            $isRejected = $selectedAttendance->approval_status === 'rejected';
                            
                            $t1Status = 'pending';
                            if ($selectedAttendance->approval_status === 'tier1_approved' || $selectedAttendance->approval_status === 'tier2_approved') {
                                $t1Status = 'approved';
                            } elseif ($isRejected) {
                                if (!empty($selectedAttendance->tier2_approved_by)) {
                                    $t1Status = 'approved';
                                } else {
                                    $t1Status = 'rejected';
                                }
                            }

                            $t1Name = $selectedAttendance->approvedByTier1?->name ?? 'Atasan';
                            
                            $ruleCode = $selectedAttendance->rule_code;
                            if (empty($ruleCode)) {
                                $ruleCode = $selectedAttendance->status === 'present' ? 'present_normal' : $selectedAttendance->status;
                            }
                            
                            $workflows = \App\Models\ApprovalWorkflow::where('rule_code', $ruleCode)->orderBy('step_number')->get();
                            
                            $tier1RoleRaw = $workflows->where('step_number', 1)->first()?->approver_role ?? 'manager';
                            $tier1Label = strtoupper($tier1RoleRaw);
                            if (strtolower($tier1Label) === 'manager') $tier1Label = 'Manager';
                            if (strtolower($tier1Label) === 'owner') $tier1Label = 'Owner';
                            if (strtolower($tier1Label) === 'hrd') $tier1Label = 'HRD';
                        @endphp
                        <div class="relative flex gap-4">
                            <!-- Icon Indicator -->
                            <div class="absolute -left-6 w-6 h-6 rounded-full {{ $t1Status === 'approved' ? 'bg-blue-50 border-2 border-blue-500 text-blue-600' : ($t1Status === 'rejected' ? 'bg-red-50 border-2 border-red-500 text-red-650' : 'bg-slate-50 border-2 border-slate-200 text-slate-400') }} flex items-center justify-center text-[10px] z-10 font-bold">
                                {{ $t1Status === 'approved' ? '✓' : ($t1Status === 'rejected' ? '✗' : '2') }}
                            </div>
                            <!-- Card -->
                            <div class="{{ $t1Status === 'approved' ? 'bg-blue-50/20 border-blue-100' : ($t1Status === 'rejected' ? 'bg-red-50/20 border-red-100' : 'bg-slate-50 border-slate-100') }} border rounded-2xl p-3 flex-1 flex justify-between items-start">
                                <div>
                                    <h4 class="font-extrabold {{ $t1Status === 'approved' ? 'text-blue-800' : ($t1Status === 'rejected' ? 'text-red-750' : 'text-slate-500') }} text-xs">
                                        @if($t1Status === 'rejected')
                                            Absensi Ditolak {{ $tier1Label }}
                                        @else
                                            Persetujuan {{ $tier1Label }} (Tier 1)
                                        @endif
                                    </h4>
                                    <p class="text-[10px] {{ $t1Status === 'approved' ? 'text-blue-600/80' : ($t1Status === 'rejected' ? 'text-red-600/85' : 'text-slate-400') }} font-semibold mt-0.5">
                                        @if($t1Status === 'approved')
                                            Disetujui.
                                        @elseif($t1Status === 'rejected')
                                            Ditolak.
                                        @else
                                            Menunggu persetujuan {{ $tier1Label }}.
                                        @endif
                                    </p>
                                </div>
                                @if($t1Status === 'approved' && $selectedAttendance->tier1_approved_at)
                                    <span class="text-[9px] text-blue-500 font-bold">
                                        {{ \Carbon\Carbon::parse($selectedAttendance->tier1_approved_at)->format('H:i') }}
                                    </span>
                                @endif
                            </div>
                        </div>

                        <!-- Langkah 3: Persetujuan Tier 2 -->
                        @php
                            $t2Status = 'pending';
                            if ($selectedAttendance->approval_status === 'tier2_approved') {
                                $t2Status = 'approved';
                            } elseif ($isRejected && !empty($selectedAttendance->tier2_approved_by)) {
                                $t2Status = 'rejected';
                            } elseif ($t1Status === 'rejected') {
                                $t2Status = 'halted';
                            }
                            
                            $t2Name = $selectedAttendance->approvedByTier2?->name ?? 'Atasan';
                            
                            $tier2RoleRaw = $workflows->where('step_number', 2)->first()?->approver_role;
                            if (!$tier2RoleRaw && $workflows->isEmpty()) {
                                $tier2RoleRaw = 'owner';
                            }
                            
                            if ($tier2RoleRaw) {
                                $tier2Label = strtoupper($tier2RoleRaw);
                                if (strtolower($tier2Label) === 'manager') $tier2Label = 'Manager';
                                if (strtolower($tier2Label) === 'owner') $tier2Label = 'Owner';
                                if (strtolower($tier2Label) === 'hrd') $tier2Label = 'HRD';
                            }
                        @endphp
                        @if($tier2RoleRaw)
                        <div class="relative flex gap-4">
                            <!-- Icon Indicator -->
                            <div class="absolute -left-6 w-6 h-6 rounded-full {{ $t2Status === 'approved' ? 'bg-emerald-50 border-2 border-emerald-500 text-emerald-600' : ($t2Status === 'rejected' ? 'bg-red-50 border-2 border-red-500 text-red-650' : ($t2Status === 'halted' ? 'bg-slate-50 border-2 border-slate-300 text-slate-400' : 'bg-slate-50 border-2 border-slate-200 text-slate-400')) }} flex items-center justify-center text-[10px] z-10 font-bold">
                                {{ $t2Status === 'approved' ? '✓' : ($t2Status === 'rejected' ? '✗' : ($t2Status === 'halted' ? '⛔' : '3')) }}
                            </div>
                            <!-- Card -->
                            <div class="{{ $t2Status === 'approved' ? 'bg-emerald-50/20 border-emerald-100' : ($t2Status === 'rejected' ? 'bg-red-50/20 border-red-100' : ($t2Status === 'halted' ? 'bg-slate-50/50 border-slate-155 border-dashed' : 'bg-slate-50 border-slate-100')) }} border rounded-2xl p-3 flex-1 flex justify-between items-start">
                                <div>
                                    <h4 class="font-extrabold {{ $t2Status === 'approved' ? 'text-emerald-800' : ($t2Status === 'rejected' ? 'text-red-750' : ($t2Status === 'halted' ? 'text-slate-400 line-through' : 'text-slate-500')) }} text-xs">
                                        @if($t2Status === 'rejected')
                                            Absensi Ditolak {{ $tier2Label }}
                                        @elseif($t2Status === 'halted')
                                            Pengajuan Terhenti
                                        @else
                                            Persetujuan {{ $tier2Label }} (Tier 2)
                                        @endif
                                    </h4>
                                    <p class="text-[10px] {{ $t2Status === 'approved' ? 'text-emerald-600/80' : ($t2Status === 'rejected' ? 'text-red-600/85' : ($t2Status === 'halted' ? 'text-slate-400 font-bold' : 'text-slate-400')) }} font-semibold mt-0.5">
                                        @if($t2Status === 'approved')
                                            Disetujui (Upah Harian cair).
                                        @elseif($t2Status === 'rejected')
                                            Ditolak.
                                        @elseif($t2Status === 'halted')
                                            Pengajuan terhenti karena {{ $tier1Label }} menolak/reject (Final).
                                        @else
                                            Menunggu persetujuan {{ $tier2Label }}.
                                        @endif
                                    </p>
                                </div>
                                @if($t2Status === 'approved' && $selectedAttendance->tier2_approved_at)
                                    <span class="text-[9px] text-emerald-500 font-bold">
                                        {{ \Carbon\Carbon::parse($selectedAttendance->tier2_approved_at)->format('H:i') }}
                                    </span>
                                @endif
                            </div>
                        </div>
                        @endif

                    </div>
                </div>

                @if(count($availableApprovers) > 0)
                <div class="bg-amber-50/40 border border-amber-100 rounded-2xl p-4 mt-4 space-y-3">
                    <div class="flex items-start gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-amber-500/10 flex items-center justify-center text-amber-600 flex-shrink-0 mt-0.5">
                            <svg class="w-4.5 h-4.5 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"></path></svg>
                        </div>
                        <div class="space-y-1 flex-1">
                            <h4 class="font-extrabold text-slate-800 text-xs">Persetujuan Belum Selesai</h4>
                            <p class="text-[10px] text-slate-550 font-semibold leading-relaxed">
                                Progres saat ini sedang menunggu tindakan dari <span class="font-black text-slate-700">{{ $approverRoleLabel }}</span>.
                            </p>
                        </div>
                    </div>
                    
                    @if(count($availableApprovers) > 1)
                    <div class="space-y-1.5 pt-1">
                        <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider">Pilih Atasan Tujuan</label>
                        <select wire:model.live="selectedApproverPhone" class="w-full bg-white border border-slate-200 focus:border-amber-300 focus:ring-4 focus:ring-amber-100/50 px-3 py-2.5 rounded-xl text-xs font-bold text-slate-700 outline-none cursor-pointer transition-all">
                            @foreach($availableApprovers as $approver)
                                <option value="{{ $approver['phone'] }}">{{ $approver['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    
                    @if($selectedApproverPhone)
                    <div class="pt-1">
                        <a href="{{ $waUrl }}" target="_blank" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs py-2.5 px-4 rounded-xl transition-all shadow-md shadow-emerald-600/10 flex items-center justify-center gap-2 cursor-pointer uppercase tracking-wider">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
                                <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946C.06 5.348 5.397.01 12.008.01c3.202.001 6.212 1.246 8.477 3.514 2.266 2.268 3.507 5.28 3.505 8.484-.004 6.657-5.34 11.997-11.953 11.997-2.005-.001-3.973-.502-5.724-1.455L0 24zm6.59-4.846c1.6.95 3.188 1.449 4.825 1.451 5.436 0 9.86-4.42 9.864-9.864.002-2.637-1.023-5.117-2.884-6.979C16.59 1.897 14.116.87 11.48.867c-5.44 0-9.869 4.42-9.873 9.863-.002 1.939.506 3.834 1.47 5.517L1.987 22.02l6.01-1.576c.01-.006-.118-.088 1.1-.3zM16.5 12c-.22-.11-1.3-.64-1.5-.72-.2-.07-.35-.11-.5.11-.15.22-.58.73-.7.88-.13.15-.25.17-.47.06-.23-.11-.96-.35-1.83-1.13-.68-.6-1.13-1.35-1.27-1.49-.13-.22-.01-.34.1-.45.1-.1.22-.26.33-.39.11-.13.15-.22.22-.37.07-.15.03-.28-.02-.39-.05-.1-.5-1.2-.68-1.65-.18-.44-.36-.38-.5-.38-.13 0-.28-.01-.43-.01s-.4.06-.6.28c-.2.22-.78.76-.78 1.86s.8 2.16.91 2.31c.11.15 1.57 2.41 3.81 3.38.53.23.95.37 1.28.47.54.17 1.03.15 1.41.09.43-.07 1.3-.53 1.48-1.04.19-.51.19-.95.13-1.04-.06-.09-.22-.15-.44-.26z"/>
                            </svg>
                            Kirim WhatsApp Sekarang
                        </a>
                    </div>
                    @endif
                </div>
                @endif
            </div>

            <!-- Modal Footer -->
            <div class="bg-slate-50 px-6 py-4 border-t border-slate-100 flex justify-between items-center flex-shrink-0">
                @if(in_array($selectedAttendance->approval_status, ['pending', 'tier1_approved']))
                    <button type="button" 
                            wire:click="cancelRequest({{ $selectedAttendance->id }})" 
                            wire:confirm="Apakah Anda yakin ingin membatalkan pengajuan absensi ini?"
                            class="px-4 py-2.5 rounded-2xl bg-red-50/80 hover:bg-red-100 text-red-650 border border-red-200 text-[10px] font-black uppercase tracking-widest transition-colors cursor-pointer outline-none">
                        Batalkan Pengajuan
                    </button>
                @else
                    <div></div>
                @endif
                <button type="button" wire:click="closeDetail" class="px-4 py-2.5 rounded-2xl border border-slate-200 text-slate-600 hover:bg-slate-105 text-[10px] font-black uppercase tracking-widest transition-colors cursor-pointer outline-none">
                    Tutup
                </button>
            </div>
        </div>
    </div>
    @endif
