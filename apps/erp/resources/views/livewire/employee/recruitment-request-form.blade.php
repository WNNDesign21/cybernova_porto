<div>
    {{-- ===== SESSION FLASH ===== --}}
    @if(session()->has('success'))
        <div class="bg-emerald-500 text-white px-5 py-3.5 rounded-2xl mb-6 font-bold text-xs flex justify-between items-center shadow-lg shadow-emerald-500/10">
            <span>✓ {{ session('success') }}</span>
            <button onclick="this.parentElement.remove()" class="bg-transparent border-none text-white font-black cursor-pointer px-2 text-sm">✕</button>
        </div>
    @endif
    @if(session()->has('error'))
        <div class="bg-rose-500 text-white px-5 py-3.5 rounded-2xl mb-6 font-bold text-xs shadow-lg">
            {{ session('error') }}
        </div>
    @endif

    {{-- ===== HEADER ===== --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Pengajuan Karyawan Baru</h2>
            <p class="text-xs font-semibold text-slate-400 mt-1">Buat permohonan rekrutmen staf baru beserta mutasi cabang penempatan dan biodata lengkap.</p>
        </div>
        <button wire:click="openModal"
            class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-3 rounded-2xl text-xs font-extrabold transition-all shadow-md shadow-blue-500/10 cursor-pointer flex items-center gap-1.5 justify-center self-start">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path></svg>
            <span>+ Buat Permohonan</span>
        </button>
    </div>

    {{-- ===== FILTER SEARCH ===== --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm px-4 py-3 mb-5">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama calon karyawan, nomor tiket, atau ID Karyawan..."
            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
    </div>

    {{-- ===== TABLE ===== --}}
    <div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-100 text-slate-400 font-black text-[10px] uppercase tracking-wider">
                        <th class="px-4 py-3">TANGGAL & TIKET</th>
                        <th class="px-4 py-3">CALON KARYAWAN</th>
                        <th class="px-4 py-3">JABATAN & DEPARTEMEN</th>
                        <th class="px-4 py-3">CABANG PENEMPATAN</th>
                        <th class="px-4 py-3">STATUS APPROVAL</th>
                        <th class="px-4 py-3 text-right">AKSI</th>
                    </tr>
                </thead>
                <tbody class="text-slate-700">
                    @forelse($requests as $req)
                        <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                            <td class="px-4 py-3">
                                <div class="font-black text-slate-900">{{ $req->ticket_number }}</div>
                                <div class="text-slate-400 mt-0.5">{{ $req->created_at->format('d M Y H:i') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-black text-slate-900">{{ $req->candidate_name }}</div>
                                <div class="text-slate-400 mt-0.5">{{ $req->employee_code }} | {{ $req->candidate_email }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-800">{{ $req->position?->title }}</div>
                                <div class="text-slate-400">{{ $req->department?->name }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-blue-700">📍 {{ $req->outlet?->name }}</div>
                                <div class="text-slate-400">Bergabung: {{ \Carbon\Carbon::parse($req->join_date)->format('d M Y') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                @if($req->status === 'approved')
                                    <span class="bg-emerald-50 text-emerald-700 border border-emerald-100 px-2.5 py-1 rounded-xl font-black text-[10px]">✅ AKTIF</span>
                                @elseif($req->status === 'rejected')
                                    <span class="bg-rose-50 text-rose-700 border border-rose-100 px-2.5 py-1 rounded-xl font-black text-[10px]">❌ DITOLAK</span>
                                @else
                                    @php
                                        $pendingLog = $req->approvalLogs->where('status', 'pending')->first();
                                        $approverLabel = $pendingLog?->position?->title ?? $pendingLog?->approverUser?->name ?? $pendingLog?->step?->step_label ?? 'Approver';
                                    @endphp
                                    <span class="bg-blue-50 text-blue-700 border border-blue-100 px-2.5 py-1 rounded-xl font-black text-[10px]">⏳ Step {{ $req->current_step_order }} Pending [{{ $approverLabel }}]</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <button wire:click="openDetailModal({{ $req->id }})"
                                    class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-3 py-1.5 rounded-xl text-[10px] font-bold cursor-pointer transition-colors">
                                    Detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-slate-400 font-semibold text-xs">
                                Belum ada permohonan penambahan karyawan baru yang diajukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-4 py-3 border-t border-slate-50">
            {{ $requests->links() }}
        </div>
    </div>

    {{-- ===== MODAL TAMBAH PERMOHONAN ===== --}}
    @if($showModal)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto">
        <div class="bg-white w-full max-w-[580px] my-auto rounded-3xl shadow-xl shadow-slate-900/10 overflow-hidden flex flex-col max-h-[90vh]">
            <div class="p-6 flex justify-between items-center text-white bg-gradient-to-r from-blue-600 to-indigo-600">
                <div>
                    <h2 class="text-base font-black">Permohonan Karyawan Baru</h2>
                    <p class="text-[10px] text-white/80 font-bold mt-0.5">Lengkapi semua data yang diperlukan</p>
                </div>
                <button wire:click="closeModal" class="bg-white/20 hover:bg-white/30 border-none w-8 h-8 rounded-full cursor-pointer text-white font-bold flex items-center justify-center transition-colors">✕</button>
            </div>

            <div class="p-6 overflow-y-auto flex-1">
                <form wire:submit.prevent="submitRequest" enctype="multipart/form-data" class="space-y-6">

                    {{-- Foto Profil --}}
                    <div class="flex flex-col items-center justify-center mb-6">
                        <div class="relative w-20 h-20 rounded-2xl overflow-hidden bg-slate-100 border-2 border-slate-200 shadow-inner group">
                            @if ($photo)
                                <img src="{{ $photo->temporaryUrl() }}" class="w-full h-full object-cover">
                            @else
                                <div class="w-full h-full flex items-center justify-center bg-slate-100 text-slate-400">
                                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                </div>
                            @endif
                            <label class="absolute inset-0 bg-slate-900/50 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer">
                                <input type="file" wire:model="photo" accept="image/*" class="hidden">
                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                            </label>
                        </div>
                        <label class="mt-2 text-[10px] font-black text-blue-600 hover:text-blue-700 cursor-pointer uppercase tracking-wider">
                            <span>Pilih Foto</span>
                            <input type="file" wire:model="photo" accept="image/*" class="hidden">
                        </label>
                        @error('photo') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    {{-- SEKSI 1: Informasi Akun --}}
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100">Informasi Akun</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">ID Karyawan *</label>
                                <input wire:model.live="employee_code" type="text" placeholder="Contoh: MS001" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                                <div class="mt-2 flex items-center justify-between">
                                    <button type="button" wire:click="checkEmployeeCode" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-extrabold text-[10px] uppercase tracking-wider rounded-xl transition-all cursor-pointer">
                                        Cek ID Karyawan
                                    </button>
                                    @if($employeeCodeMessage)
                                        <span class="text-[10px] font-bold {{ $employeeCodeStatus === 'available' ? 'text-emerald-600' : 'text-rose-600' }}">
                                            {{ $employeeCodeMessage }}
                                        </span>
                                    @endif
                                </div>
                                @error('employee_code') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Nama Lengkap *</label>
                                <input wire:model="candidate_name" type="text" placeholder="Nama lengkap" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                                @error('candidate_name') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Email Login *</label>
                                <input wire:model="candidate_email" type="email" placeholder="email@mitrasubur.com" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                                @error('candidate_email') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">No. HP *</label>
                                <input wire:model="phone_number" type="text" placeholder="08xxxxxxxxxx" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                                @error('phone_number') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    {{-- SEKSI 2: Penempatan & Jabatan --}}
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100">Penempatan & Jabatan</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Outlet / Cabang *</label>
                                <select wire:model.live="outlet_id" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer">
                                    <option value="">-- Pilih Outlet --</option>
                                    @foreach($outlets as $outlet)
                                        <option value="{{ $outlet->id }}">{{ $outlet->code }} — {{ $outlet->name }}</option>
                                    @endforeach
                                </select>
                                @if($outlet_address)
                                <div class="mt-2 p-2.5 bg-blue-50 border border-blue-100 rounded-xl text-[10px] text-blue-600 flex items-start gap-1.5 font-semibold">
                                    <svg class="w-3.5 h-3.5 text-blue-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                    <span>{{ $outlet_address }}</span>
                                </div>
                                @endif
                                @error('outlet_id') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Departemen *</label>
                                <select wire:model.live="department_id" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer">
                                    <option value="">-- Pilih Departemen --</option>
                                    @foreach($departments as $dept)
                                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                    @endforeach
                                </select>
                                @error('department_id') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Jabatan *</label>
                                @if(!$department_id)
                                    <div class="w-full bg-slate-100 border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-semibold text-slate-400 cursor-not-allowed">
                                        Pilih Departemen terlebih dahulu
                                    </div>
                                @else
                                    <select wire:model.live="position_id" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer">
                                        <option value="">-- Pilih Jabatan --</option>
                                        @foreach($formPositions as $pos)
                                            <option value="{{ $pos->id }}">{{ $pos->title }}</option>
                                        @endforeach
                                    </select>
                                @endif
                                @if($base_salary_display)
                                <div class="mt-2 p-2.5 bg-emerald-50 border border-emerald-100 rounded-xl text-[10px] text-emerald-700 flex items-center gap-1.5 font-bold">
                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    Gaji Pokok Jabatan: {{ $base_salary_display }}
                                </div>
                                @endif
                                @error('position_id') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Nominal Gaji Kustom (Opsional)</label>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-xs font-black text-slate-400">Rp</span>
                                    <input wire:model.live="custom_salary" type="number" placeholder="Contoh: 3500000" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-11 pr-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                                </div>
                                <p class="text-[9px] text-slate-400 mt-1 font-semibold">Kosongkan jika ingin menggunakan standar gaji pokok jabatan</p>
                                @error('custom_salary') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Tunjangan Jabatan Kustom (Opsional)</label>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-xs font-black text-slate-400">Rp</span>
                                    <input wire:model="custom_position_allw" type="number" placeholder="Contoh: 500000" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-11 pr-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                                </div>
                                <p class="text-[9px] text-slate-400 mt-1 font-semibold">Kosongkan jika ingin menggunakan standar tunjangan jabatan</p>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Tunjangan Transport Kustom (Opsional)</label>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-xs font-black text-slate-400">Rp</span>
                                    <input wire:model="custom_transport_allw" type="number" placeholder="Contoh: 300000" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-11 pr-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                                </div>
                                <p class="text-[9px] text-slate-400 mt-1 font-semibold">Kosongkan jika ingin menggunakan standar tunjangan transport</p>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Hari Kerja per Bulan *</label>
                                <select wire:model.live="working_days" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer">
                                    <option value="22">22 Hari</option>
                                    <option value="26">26 Hari</option>
                                    <option value="28">28 Hari</option>
                                </select>
                                @php
                                    $salaryForCalc = $custom_salary ?: ($base_salary_display ? preg_replace('/[^0-9]/', '', $base_salary_display) : 0);
                                    $dailyWage     = ($working_days > 0 && $salaryForCalc > 0) ? number_format($salaryForCalc / $working_days, 0, ',', '.') : null;
                                @endphp
                                @if($dailyWage)
                                <div class="mt-2 p-2.5 bg-indigo-50 border border-indigo-100 rounded-xl text-[10px] text-indigo-700 font-bold flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 11h.01M12 11h.01M15 11h.01M12 7h.01M15 7h.01M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    Upah Harian: Rp {{ $dailyWage }} / hari
                                </div>
                                @endif
                                @error('working_days') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Status Kepegawaian *</label>
                                <select wire:model="employment_status" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer">
                                    <option value="permanent">Karyawan Tetap</option>
                                    <option value="contract">Kontrak</option>
                                    <option value="probation">Masa Percobaan</option>
                                </select>
                                @error('employment_status') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Tanggal Bergabung *</label>
                                <input wire:model="join_date" type="date" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                                @error('join_date') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Tanggal Habis Kontrak</label>
                                <input wire:model="contract_end" type="date" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                                <p class="text-[9px] text-slate-400 mt-1 font-semibold">Khusus karyawan kontrak/PKWT</p>
                            </div>
                        </div>
                    </div>

                    {{-- SEKSI 3: Data Pribadi --}}
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100">Data Pribadi</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Jenis Kelamin *</label>
                                <select wire:model="gender" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer">
                                    <option value="male">Laki-laki</option>
                                    <option value="female">Perempuan</option>
                                </select>
                                @error('gender') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">NIK *</label>
                                <input wire:model="nik" type="text" placeholder="16 digit NIK" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                                @error('nik') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Tempat Lahir *</label>
                                <input wire:model="place_of_birth" type="text" placeholder="Kota kelahiran" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                                @error('place_of_birth') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Tanggal Lahir *</label>
                                <input wire:model="date_of_birth" type="date" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                                @error('date_of_birth') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Status Pernikahan *</label>
                                <select wire:model="marital_status" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer">
                                    <option value="single">Belum Menikah</option>
                                    <option value="married">Menikah</option>
                                    <option value="divorced">Cerai</option>
                                    <option value="widowed">Duda/Janda</option>
                                </select>
                                @error('marital_status') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Agama *</label>
                                <select wire:model="religion" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer">
                                    <option value="">-- Pilih Agama --</option>
                                    <option value="islam">Islam</option>
                                    <option value="kristen">Kristen</option>
                                    <option value="katolik">Katolik</option>
                                    <option value="hindu">Hindu</option>
                                    <option value="buddha">Buddha</option>
                                    <option value="konghucu">Konghucu</option>
                                </select>
                                @error('religion') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Golongan Darah</label>
                                <select wire:model="blood_type" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer">
                                    <option value="">-- Pilih --</option>
                                    <option value="A">A</option>
                                    <option value="B">B</option>
                                    <option value="AB">AB</option>
                                    <option value="O">O</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Nama Kontak Darurat *</label>
                                <input wire:model="emergency_contact_name" type="text" placeholder="Nama lengkap kontak darurat" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                                @error('emergency_contact_name') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">No. HP Kontak Darurat *</label>
                                <input wire:model="emergency_contact" type="text" placeholder="08xxxxxxxxxx" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                                @error('emergency_contact') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Alamat Lengkap *</label>
                                <textarea wire:model="full_address" rows="2" placeholder="Jl. Contoh No. 1, Kelurahan, Kecamatan, Kota" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400 resize-y"></textarea>
                                @error('full_address') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    {{-- SEKSI 4: Informasi Keuangan --}}
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100">Informasi Keuangan</p>
                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Nama Bank</label>
                                <select wire:model="bank_name" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                                    <option value="">-- Pilih Bank --</option>
                                    <option value="BCA">Bank BCA</option>
                                    <option value="Mandiri">Bank Mandiri</option>
                                    <option value="BRI">Bank BRI</option>
                                    <option value="BNI">Bank BNI</option>
                                    <option value="BSI">Bank BSI (Syariah)</option>
                                    <option value="CIMB Niaga">Bank CIMB Niaga</option>
                                    <option value="Permata">Bank Permata</option>
                                    <option value="Danamon">Bank Danamon</option>
                                    <option value="BTN">Bank BTN</option>
                                    <option value="Cash / Tunai">Cash / Tunai</option>
                                </select>
                                @error('bank_name') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">No. Rekening Bank</label>
                                <input wire:model="bank_acc" type="text" placeholder="Nomor rekening" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">NPWP</label>
                                <input wire:model="npwp" type="text" placeholder="15 digit NPWP" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Punya BPJS? *</label>
                                <select wire:model.live="has_bpjs" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800">
                                    <option value="0">Tidak</option>
                                    <option value="1">Ya</option>
                                </select>
                                @error('has_bpjs') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            @if($has_bpjs)
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">No. BPJS Ketenagakerjaan *</label>
                                <input wire:model="bpjs_number" type="text" placeholder="Nomor BPJS" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                                @error('bpjs_number') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Potongan BPJS (Nominal) *</label>
                                <input wire:model="bpjs_deduction" type="number" placeholder="Nominal potongan" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                                @error('bpjs_deduction') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            @endif
                        </div>
                    </div>

                    {{-- SEKSI 5: Upload Dokumen (Tambahan khusus Recruitment) --}}
                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100">Berkas Dokumen Calon Karyawan</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Scan KTP</label>
                                <input type="file" wire:model="doc_ktp" accept="image/*,.pdf" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-2xl text-xs font-semibold outline-none cursor-pointer">
                                <p class="text-[9px] text-slate-400 mt-1 font-semibold">JPG / PNG / PDF maks. 5MB</p>
                                @error('doc_ktp') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Scan Kartu Keluarga (KK)</label>
                                <input type="file" wire:model="doc_kk" accept="image/*,.pdf" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-2xl text-xs font-semibold outline-none cursor-pointer">
                                <p class="text-[9px] text-slate-400 mt-1 font-semibold">JPG / PNG / PDF maks. 5MB</p>
                                @error('doc_kk') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Scan NPWP</label>
                                <input type="file" wire:model="doc_npwp_file" accept="image/*,.pdf" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-2xl text-xs font-semibold outline-none cursor-pointer">
                                <p class="text-[9px] text-slate-400 mt-1 font-semibold">JPG / PNG / PDF maks. 5MB</p>
                                @error('doc_npwp_file') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Surat Kontrak Kerja</label>
                                <input type="file" wire:model="doc_contract_file" accept="image/*,.pdf" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-2xl text-xs font-semibold outline-none cursor-pointer">
                                <p class="text-[9px] text-slate-400 mt-1 font-semibold">JPG / PNG / PDF maks. 5MB</p>
                                @error('doc_contract_file') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Footer Tombol --}}
                    <div class="flex gap-3 justify-end pt-6 border-t border-slate-100">
                        <button type="button" wire:click="closeModal" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">Batal</button>
                        <button type="submit" class="text-white px-6 py-2.5 rounded-xl text-xs font-black transition-all shadow-lg cursor-pointer flex items-center gap-1.5 justify-center bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 shadow-blue-500/10">
                            <span wire:loading.remove wire:target="submitRequest">Kirim Permohonan</span>
                            <span wire:loading wire:target="submitRequest" class="flex items-center gap-1">
                                <span class="w-2.5 h-2.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span> Menyimpan...
                            </span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    {{-- ===== MODAL DETAIL ===== --}}
    @if($showDetailModal && $selectedRequest)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-center justify-center z-50 p-4">
        <div class="bg-white rounded-3xl max-w-[640px] w-full max-h-[85vh] overflow-y-auto shadow-xl shadow-slate-900/10">
            <div class="p-5 flex justify-between items-center bg-gradient-to-r from-slate-800 to-slate-900 text-white rounded-t-3xl">
                <div>
                    <h3 class="font-black text-sm">Detail Rekrutmen {{ $selectedRequest->ticket_number }}</h3>
                    <p class="text-[10px] text-white/70 font-bold mt-0.5">Pengaju: {{ $selectedRequest->employee?->user?->name }}</p>
                </div>
                <button wire:click="$set('showDetailModal', false)" class="bg-white/20 hover:bg-white/30 border-none w-8 h-8 rounded-full cursor-pointer text-white font-bold flex items-center justify-center">✕</button>
            </div>
            <div class="p-5 space-y-4">

                {{-- Info Calon Karyawan --}}
                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                        <div class="text-[10px] font-black text-slate-400 uppercase mb-1">Nama Calon</div>
                        <div class="font-black text-slate-800">{{ $selectedRequest->candidate_name }}</div>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                        <div class="text-[10px] font-black text-slate-400 uppercase mb-1">ID Karyawan</div>
                        <div class="font-black text-slate-800">{{ $selectedRequest->employee_code }}</div>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                        <div class="text-[10px] font-black text-slate-400 uppercase mb-1">Email Login</div>
                        <div class="font-semibold text-slate-800">{{ $selectedRequest->candidate_email }}</div>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                        <div class="text-[10px] font-black text-slate-400 uppercase mb-1">Cabang Penempatan</div>
                        <div class="font-bold text-blue-700">📍 {{ $selectedRequest->outlet?->name }}</div>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                        <div class="text-[10px] font-black text-slate-400 uppercase mb-1">Jabatan</div>
                        <div class="font-black text-slate-800">{{ $selectedRequest->position?->title }}</div>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                        <div class="text-[10px] font-black text-slate-400 uppercase mb-1">Departemen</div>
                        <div class="font-bold text-slate-800">{{ $selectedRequest->department?->name }}</div>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                        <div class="text-[10px] font-black text-slate-400 uppercase mb-1">NIK</div>
                        <div class="font-semibold text-slate-800">{{ $selectedRequest->nik }}</div>
                    </div>
                    <div class="bg-slate-50 rounded-xl p-3 border border-slate-100">
                        <div class="text-[10px] font-black text-slate-400 uppercase mb-1">No HP</div>
                        <div class="font-semibold text-slate-800">{{ $selectedRequest->phone_number }}</div>
                    </div>
                </div>

                {{-- Dokumen Berkas --}}
                @if($selectedRequest->doc_ktp || $selectedRequest->doc_kk || $selectedRequest->doc_npwp_file || $selectedRequest->doc_contract_file || $selectedRequest->photo_path)
                <div>
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Berkas Dokumen</p>
                    <div class="flex gap-2 flex-wrap">
                        @if($selectedRequest->photo_path)
                            <a href="{{ Storage::url($selectedRequest->photo_path) }}" target="_blank" class="bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 px-3 py-1.5 rounded-xl text-[10px] font-bold transition-colors">🖼️ Foto Profil</a>
                        @endif
                        @if($selectedRequest->doc_ktp)
                            <a href="{{ Storage::url($selectedRequest->doc_ktp) }}" target="_blank" class="bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 px-3 py-1.5 rounded-xl text-[10px] font-bold transition-colors">📄 Scan KTP</a>
                        @endif
                        @if($selectedRequest->doc_kk)
                            <a href="{{ Storage::url($selectedRequest->doc_kk) }}" target="_blank" class="bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 px-3 py-1.5 rounded-xl text-[10px] font-bold transition-colors">📄 Scan KK</a>
                        @endif
                        @if($selectedRequest->doc_npwp_file)
                            <a href="{{ Storage::url($selectedRequest->doc_npwp_file) }}" target="_blank" class="bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 px-3 py-1.5 rounded-xl text-[10px] font-bold transition-colors">📄 Scan NPWP</a>
                        @endif
                        @if($selectedRequest->doc_contract_file)
                            <a href="{{ Storage::url($selectedRequest->doc_contract_file) }}" target="_blank" class="bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 px-3 py-1.5 rounded-xl text-[10px] font-bold transition-colors">📑 Surat Kontrak</a>
                        @endif
                    </div>
                </div>
                @endif

                {{-- Timeline Approval --}}
                <div>
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Timeline Persetujuan</p>
                    <div class="space-y-2">
                        @foreach($selectedRequest->approvalLogs as $log)
                            <div class="flex items-center justify-between bg-slate-50 border border-slate-100 rounded-xl px-3 py-2.5">
                                <div>
                                    <div class="font-black text-xs text-slate-800">Step {{ $log->step_order }}: {{ $log->position?->title ?? 'Approver Spesifik' }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $log->actionUser?->name ?? 'Belum diproses' }}</div>
                                </div>
                                @if($log->status === 'approved')
                                    <span class="text-emerald-600 font-black text-xs">✓ ACC</span>
                                @elseif($log->status === 'skipped')
                                    <span class="text-amber-600 font-black text-xs">⏭️ Auto-Skipped (Pemohon)</span>
                                @elseif($log->status === 'rejected')
                                    <span class="text-rose-600 font-black text-xs">✕ Ditolak</span>
                                @else
                                    <span class="text-blue-600 font-black text-xs">⏳ Menunggu</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Auto-provisioning result --}}
                @if($selectedRequest->status === 'approved' && $selectedRequest->createdUser)
                    <div class="bg-emerald-50 border border-emerald-100 rounded-xl p-3">
                        <div class="font-black text-xs text-emerald-700 mb-1">✨ Karyawan Berhasil Diaktifkan Otomatis</div>
                        <div class="text-[10px] text-emerald-600 space-y-0.5">
                            <div>• Akun: <strong>{{ $selectedRequest->createdUser->name }}</strong> ({{ $selectedRequest->createdUser->email }})</div>
                            <div>• ID Karyawan: <strong>{{ $selectedRequest->createdEmployee?->employee_code }}</strong></div>
                            <div>• Penempatan: 📍 <strong>{{ $selectedRequest->outlet?->name }}</strong> (Aktif)</div>
                        </div>
                    </div>
                @endif

                <div class="flex justify-end pt-2">
                    <button wire:click="$set('showDetailModal', false)" class="bg-slate-800 hover:bg-slate-900 text-white px-5 py-2.5 rounded-xl text-xs font-black cursor-pointer">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
