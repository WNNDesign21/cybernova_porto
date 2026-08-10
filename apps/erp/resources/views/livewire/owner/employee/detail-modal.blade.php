    {{-- ===== MODAL LIHAT DETAIL ===== --}}
    @if($showDetail && $detailEmployee)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto">
        <div class="bg-white w-full max-w-[500px] max-h-[90vh] my-auto rounded-3xl shadow-xl shadow-slate-900/10 overflow-hidden flex flex-col">
            <div class="p-6 bg-gradient-to-r from-slate-900 to-slate-800 flex justify-between items-center text-white">
                <div class="flex items-center gap-3">
                    <div class="relative group w-14 h-14 rounded-2xl overflow-hidden bg-gradient-to-r from-blue-600 to-indigo-600 text-white flex items-center justify-center font-black text-xl shadow-md flex-shrink-0
                         {{ ($detailEmployee->user && $detailEmployee->user->profile_photo_path) ? 'cursor-zoom-in' : '' }}"
                         @if($detailEmployee->user && $detailEmployee->user->profile_photo_path)
                             @click="photoLightbox = '{{ asset('storage/' . $detailEmployee->user->profile_photo_path) }}'"
                             title="Klik untuk lihat foto penuh"
                         @endif>
                        @if($detailEmployee->user && $detailEmployee->user->profile_photo_path)
                            <img src="{{ asset('storage/' . $detailEmployee->user->profile_photo_path) }}" class="w-full h-full object-cover">
                            <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"/></svg>
                            </div>
                        @else
                            {{ substr($detailEmployee->user->name ?? 'U', 0, 1) }}
                        @endif
                    </div>
                    <div>
                        <h2 class="text-sm font-black">{{ $detailEmployee->user->name ?? '-' }}</h2>
                        <p class="text-[10px] text-slate-400 font-bold mt-0.5">{{ $detailEmployee->user->email ?? '-' }}</p>
                    </div>
                </div>
                <button wire:click="closeDetail" class="bg-white/10 hover:bg-white/20 border-none w-8 h-8 rounded-full cursor-pointer text-white font-bold flex items-center justify-center transition-colors">✕</button>
            </div>
            <div class="p-6 overflow-y-auto flex-1 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @php
                        $statusMap = ['permanent'=>'Karyawan Tetap','contract'=>'Kontrak','probation'=>'Masa Percobaan'];
                        $genderMap = ['male'=>'Laki-laki','female'=>'Perempuan'];
                        $maritalMap = ['single'=>'Belum Menikah','married'=>'Menikah','divorced'=>'Cerai','widowed'=>'Duda/Janda'];
                        $fields = [
                            ['ID Karyawan', $detailEmployee->employee_code ?? '—'],
                            ['Outlet', ($detailEmployee->outlet->code ?? '') . ' — ' . ($detailEmployee->outlet->name ?? '-')],
                            ['Jabatan', $detailEmployee->position->title ?? '-'],
                            ['Gaji Pokok Karyawan', $detailEmployee->custom_salary ? 'Rp ' . number_format((float)$detailEmployee->custom_salary, 0, ',', '.') . ' (Kustom)' : ($detailEmployee->position?->base_salary ? 'Rp ' . number_format((float)$detailEmployee->position->base_salary, 0, ',', '.') . ' (Standar)' : '—')],
                            ['Status Kepegawaian', $statusMap[$detailEmployee->employment_status] ?? ucfirst($detailEmployee->employment_status ?? '-')],
                            ['Jenis Kelamin', $genderMap[$detailEmployee->gender] ?? '-'],
                            ['NIK', $detailEmployee->nik ?? '-'],
                            ['No. HP', $detailEmployee->phone_number ?? '-'],
                            ['Tempat Lahir', $detailEmployee->place_of_birth ?? '-'],
                            ['Tanggal Lahir', $detailEmployee->date_of_birth ? $detailEmployee->date_of_birth->format('d M Y') : '-'],
                            ['Status Pernikahan', $maritalMap[$detailEmployee->marital_status] ?? ucfirst($detailEmployee->marital_status ?? '-')],
                            ['Agama', ucfirst($detailEmployee->religion ?? '-')],
                            ['Golongan Darah', $detailEmployee->blood_type ?? '-'],
                            ['Nama Kontak Darurat', $detailEmployee->emergency_contact_name ?? '-'],
                            ['No. HP Kontak Darurat', $detailEmployee->emergency_contact ?? '-'],
                            ['Tanggal Bergabung', $detailEmployee->join_date ? $detailEmployee->join_date->format('d M Y') : '-'],
                            ['Kontrak Habis', $detailEmployee->contract_end ? $detailEmployee->contract_end->format('d M Y') : '—'],
                            ['Sisa Cuti', ($detailEmployee->leave_balance ?? 0) . ' hari'],
                            ['Status Aktif', $detailEmployee->is_active ? '✓ Aktif' : '✗ Non-Aktif'],
                        ];
                    @endphp
                    @foreach($fields as $f)
                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-100">
                        <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1">{{ $f[0] }}</div>
                        <div class="text-xs font-black text-slate-800">{{ $f[1] }}</div>
                    </div>
                    @endforeach
                </div>

                {{-- Financial Info --}}
                <div class="p-4 bg-slate-50 border border-slate-200/60 rounded-2xl">
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-3">Informasi Keuangan & BPJS</p>
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                        <div>
                            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider">Nama Bank</div>
                            <div class="text-xs font-black text-slate-800 mt-0.5">{{ $detailEmployee->bank_name ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider">No. Rekening</div>
                            <div class="text-xs font-black text-slate-800 mt-0.5">{{ $detailEmployee->bank_acc ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider">NPWP</div>
                            <div class="text-xs font-black text-slate-800 mt-0.5">{{ $detailEmployee->npwp ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider">BPJS Ketenagakerjaan</div>
                            <div class="text-xs font-black text-slate-800 mt-0.5">{{ $detailEmployee->has_bpjs ? 'Aktif' : 'Tidak Aktif' }}</div>
                        </div>
                        @if($detailEmployee->has_bpjs)
                        <div>
                            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider">No. BPJS</div>
                            <div class="text-xs font-black text-slate-800 mt-0.5">{{ $detailEmployee->bpjs_number ?? '-' }}</div>
                        </div>
                        <div>
                            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider">Potongan BPJS (Nominal)</div>
                            <div class="text-xs font-black text-red-650 mt-0.5">Rp {{ number_format($detailEmployee->bpjs_deduction ?? 0, 0, ',', '.') }}</div>
                        </div>
                        @endif
                        @if($detailEmployee->full_address)
                        <div class="sm:col-span-3">
                            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider">Alamat Lengkap</div>
                            <div class="text-xs font-black text-slate-800 mt-0.5">{{ $detailEmployee->full_address }}</div>
                        </div>
                        @endif
                    </div>
                </div>
                <div class="pt-4 border-t border-slate-100 flex justify-between items-center gap-3">
                    <button wire:click="closeDetail" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">Tutup</button>
                    <button wire:click="editEmployee({{ $detailEmployee->id }})" class="bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white px-5 py-2.5 rounded-xl text-xs font-black transition-all cursor-pointer flex items-center gap-1 shadow-md shadow-amber-500/10">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                        <span>Edit Karyawan</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif
