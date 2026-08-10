<div class="max-w-5xl mx-auto space-y-6 pb-20 text-xs" style="font-family: 'Plus Jakarta Sans', sans-serif;">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Title & Desc -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between border-b border-slate-100 pb-5">
        <div>
            <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Pengaturan Absensi Dinamis</h2>
            <p class="text-xs font-semibold text-slate-450 mt-1">Konfigurasi persyaratan sensor, lampiran, dan alur bertahap persetujuan upah harian secara dinamis.</p>
        </div>
    </div>

    <!-- Alert Success -->
    @if (session()->has('success'))
        <div class="bg-emerald-50 border border-emerald-100 text-emerald-800 px-4 py-3 rounded-2xl font-bold flex items-center gap-2 animate-pulse">
            <svg class="w-4 h-4 text-emerald-600 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Rules List Card -->
        <div class="lg:col-span-2 space-y-4">
            <div class="bg-white rounded-3xl border border-slate-100 p-5 shadow-sm shadow-slate-100/30">
                <h3 class="text-sm font-black text-slate-800 mb-4 flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-500 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    Persyaratan Absensi Karyawan
                </h3>

                <div class="divide-y divide-slate-50">
                    @foreach($rulesList as $rule)
                        <div class="py-4 first:pt-0 last:pb-0 flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <!-- Rule Name & Description -->
                            <div class="space-y-1">
                                <span class="bg-slate-100 text-slate-650 px-2 py-0.5 rounded-md text-[9px] font-black uppercase tracking-wider">{{ $rule['rule_code'] }}</span>
                                <h4 class="font-extrabold text-slate-800 text-sm mt-1">{{ $rule['display_name'] }}</h4>
                            </div>

                            <!-- Settings Switches -->
                            <div class="flex flex-wrap items-center gap-4">
                                <!-- GPS Switch -->
                                <button wire:click="toggleField({{ $rule['id'] }}, 'requires_gps')" class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl border {{ $rule['requires_gps'] ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-550' }} font-bold cursor-pointer transition-all hover:scale-105">
                                    <span>📍 GPS</span>
                                    <span class="text-[9px] uppercase">{{ $rule['requires_gps'] ? 'Aktif' : 'Nonaktif' }}</span>
                                </button>

                                <!-- Camera Switch -->
                                <button wire:click="toggleField({{ $rule['id'] }}, 'requires_camera')" class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl border {{ $rule['requires_camera'] ? 'bg-indigo-50 border-indigo-200 text-indigo-800' : 'bg-slate-50 border-slate-200 text-slate-550' }} font-bold cursor-pointer transition-all hover:scale-105">
                                    <span>📷 Kamera</span>
                                    <span class="text-[9px] uppercase">{{ $rule['requires_camera'] ? 'Aktif' : 'Nonaktif' }}</span>
                                </button>

                                <!-- Face Match Switch -->
                                @if($rule['requires_camera'])
                                    <button wire:click="toggleField({{ $rule['id'] }}, 'requires_face_match')" class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl border {{ $rule['requires_face_match'] ? 'bg-purple-50 border-purple-200 text-purple-800' : 'bg-slate-50 border-slate-200 text-slate-550' }} font-bold cursor-pointer transition-all hover:scale-105">
                                        <span>👤 Cocok Wajah</span>
                                        <span class="text-[9px] uppercase">{{ $rule['requires_face_match'] ? 'Aktif' : 'Nonaktif' }}</span>
                                    </button>
                                @endif

                                <!-- Attachment Switch -->
                                <button wire:click="toggleField({{ $rule['id'] }}, 'requires_attachment')" class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl border {{ $rule['requires_attachment'] ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-slate-50 border-slate-200 text-slate-550' }} font-bold cursor-pointer transition-all hover:scale-105">
                                    <span>📎 Lampiran</span>
                                    <span class="text-[9px] uppercase">{{ $rule['requires_attachment'] ? 'Wajib' : 'Opsional' }}</span>
                                </button>

                                <!-- Notes Switch -->
                                <button wire:click="toggleField({{ $rule['id'] }}, 'requires_notes')" class="flex items-center gap-1.5 px-3 py-1.5 rounded-xl border {{ $rule['requires_notes'] ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-slate-50 border-slate-200 text-slate-550' }} font-bold cursor-pointer transition-all hover:scale-105">
                                    <span>📝 Alasan</span>
                                    <span class="text-[9px] uppercase">{{ $rule['requires_notes'] ? 'Wajib' : 'Opsional' }}</span>
                                </button>

                                <!-- Edit Workflow Button -->
                                <button wire:click="selectRule('{{ $rule['rule_code'] }}')" class="bg-slate-950 hover:bg-slate-900 text-white font-extrabold text-[10px] px-3 py-1.5 rounded-xl transition-all shadow-md shadow-slate-900/5 uppercase tracking-wider cursor-pointer">
                                    Alur Approval
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Workflow Settings Panel -->
        <div class="lg:col-span-1">
            @if($selectedRuleCode)
                <div class="bg-white rounded-3xl border border-slate-100 p-5 shadow-sm shadow-slate-100/30 space-y-4 animate-in fade-in slide-in-from-right-5 duration-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-[8px] font-black text-slate-400 uppercase tracking-widest">Alur Persetujuan</span>
                            <h3 class="text-sm font-black text-slate-800 tracking-tight mt-0.5">
                                {{ collect($rulesList)->firstWhere('rule_code', $selectedRuleCode)['display_name'] ?? '' }}
                            </h3>
                        </div>
                        <button type="button" wire:click="$set('selectedRuleCode', null)" class="text-slate-400 hover:text-slate-600 font-bold cursor-pointer">
                            ✕
                        </button>
                    </div>

                    <!-- Steps Timeline -->
                    <div class="space-y-4 pt-2">
                        @forelse($workflows as $wf)
                            <div class="relative pl-6 before:absolute before:left-[7px] before:top-2 before:bottom-0 before:w-[2px] before:bg-slate-100 last:before:display-none">
                                <!-- Dot -->
                                <div class="absolute left-0 top-1 w-4 h-4 rounded-full bg-slate-100 border border-slate-350 flex items-center justify-center text-[9px] font-black text-slate-600">
                                    {{ $wf['step_number'] }}
                                </div>

                                <!-- Card -->
                                <div class="bg-slate-50 border border-slate-100 rounded-2xl p-3 space-y-2">
                                    <div class="flex items-center justify-between">
                                        <span class="font-extrabold text-slate-800">Langkah {{ $wf['step_number'] }}</span>
                                        @if(!$wf['is_final'])
                                            <button wire:click="removeStep({{ $wf['id'] }})" class="text-red-500 hover:text-red-750 font-bold transition-colors cursor-pointer text-[10px]">Hapus</button>
                                        @endif
                                    </div>

                                    <div class="space-y-1">
                                        <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider">Jabatan Pemberi Persetujuan</label>
                                        <select wire:change="updateApproverRole({{ $wf['id'] }}, $event.target.value)" class="w-full bg-white border border-slate-200 focus:border-slate-300 focus:ring-4 focus:ring-slate-100/50 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 outline-none cursor-pointer transition-all">
                                            <option value="">Pilih Jabatan</option>
                                            @foreach($positionsList as $pos)
                                                <option value="{{ $pos['id'] }}" {{ $wf['approver_role'] == $pos['id'] ? 'selected' : '' }}>{{ $pos['title'] }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    @if($wf['is_final'])
                                        <div class="flex items-center gap-1.5 text-[9px] text-emerald-600 font-bold uppercase tracking-wider">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Persetujuan Akhir (Final)
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-6 text-slate-400 font-semibold">Belum ada langkah persetujuan yang diset.</div>
                        @endforelse
                    </div>

                    <!-- Add Step Button -->
                    <button wire:click="addStep('{{ $selectedRuleCode }}')" class="w-full py-2.5 bg-slate-950 hover:bg-slate-900 text-white font-extrabold text-[10px] rounded-xl transition-all shadow-md shadow-slate-900/5 uppercase tracking-widest flex items-center justify-center gap-2 cursor-pointer">
                        <span>+ Tambah Tahapan</span>
                    </button>
                </div>
            @else
                <div class="bg-slate-50 border border-dashed border-slate-200 rounded-3xl p-10 text-center text-slate-400 font-bold">
                    <svg class="w-8 h-8 mx-auto text-slate-350 stroke-[1.5] mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                    <span>Klik "Alur Approval" untuk mengatur proses persetujuan.</span>
                </div>
            @endif
        </div>

    </div>

    <!-- Excel Leave Import Panel -->
    <div class="bg-white rounded-3xl border border-slate-100 p-5 shadow-sm shadow-slate-100/30 space-y-4">
        <h3 class="text-sm font-black text-slate-800 flex items-center gap-2">
            <svg class="w-4 h-4 text-slate-500 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
            Import Saldo Cuti Karyawan (Excel)
        </h3>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Annual Leave File Import -->
            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-150 space-y-3">
                <span class="text-[9px] font-black text-slate-400 uppercase tracking-wider block">1. Cuti Tahunan (Annual Leave)</span>
                <div class="flex items-center gap-3">
                    <input type="file" wire:model="annualLeaveFile" class="text-xs text-slate-650 w-full" />
                    @if($annualLeaveFile)
                        <button wire:click="importAnnualLeave" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1.5 rounded-xl text-[10px] font-bold">Import</button>
                    @endif
                </div>
            </div>

            <!-- Renew Leave File Import -->
            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-150 space-y-3">
                <span class="text-[9px] font-black text-slate-400 uppercase tracking-wider block">2. Cuti Pembaruan (Renew Leave)</span>
                <div class="flex items-center gap-3">
                    <input type="file" wire:model="renewLeaveFile" class="text-xs text-slate-650 w-full" />
                    @if($renewLeaveFile)
                        <button wire:click="importRenewLeave" class="bg-indigo-600 hover:bg-indigo-750 text-white px-3 py-1.5 rounded-xl text-[10px] font-bold">Import</button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
