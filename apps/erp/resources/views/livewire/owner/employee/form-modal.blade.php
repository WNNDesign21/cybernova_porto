    {{-- ===== MODAL TAMBAH / EDIT ===== --}}
    @if($showModal)
    <div x-data x-on:show-alert.window="alert($event.detail.message)" class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto">
        <div class="bg-white w-full max-w-[580px] my-auto rounded-3xl shadow-xl shadow-slate-900/10 overflow-hidden flex flex-col max-h-[90vh]">
            <div class="p-6 flex justify-between items-center text-white bg-gradient-to-r {{ $editMode ? 'from-amber-500 to-orange-500' : 'from-blue-600 to-indigo-600' }}">
                <div>
                    <h2 class="text-base font-black">{{ $editMode ? 'Edit Data Karyawan' : 'Tambah Karyawan Baru' }}</h2>
                    <p class="text-[10px] text-white/80 font-bold mt-0.5">{{ $editMode ? 'Perbarui informasi karyawan' : 'Lengkapi semua data yang diperlukan' }}</p>
                </div>
                <button wire:click="closeModal" class="bg-white/20 hover:bg-white/30 border-none w-8 h-8 rounded-full cursor-pointer text-white font-bold flex items-center justify-center transition-colors">✕</button>
            </div>

            <div class="p-6 overflow-y-auto flex-1">
                <form wire:submit.prevent="saveEmployee" enctype="multipart/form-data" class="space-y-6">

                    <!-- Foto Profil -->
                    <div class="flex flex-col items-center justify-center mb-6">
                        <div class="relative w-20 h-20 rounded-2xl overflow-hidden bg-slate-100 border-2 border-slate-200 shadow-inner group">
                            @if ($photo)
                                <img src="{{ $photo->temporaryUrl() }}" class="w-full h-full object-cover">
                            @elseif ($existingPhoto)
                                <img src="{{ asset('storage/' . $existingPhoto) }}" class="w-full h-full object-cover">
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
                                <input wire:model="name" type="text" placeholder="Nama lengkap" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                                @error('name') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Email *</label>
                                <input wire:model="email" type="email" placeholder="email@mitrasubur.com" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                                @error('email') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">No. HP *</label>
                                <input wire:model="phone_number" type="text" placeholder="08xxxxxxxxxx" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                                @error('phone_number') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>

                    <div>
                        <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-4 pb-2 border-b border-slate-100">Penempatan & Jabatan</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Outlet *</label>
                                @if($editMode)
                                    <div class="space-y-2">
                                        <select wire:model.live="outlet_id" disabled class="w-full bg-slate-100 border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-500 cursor-not-allowed">
                                            @foreach($outlets as $outlet)
                                                <option value="{{ $outlet->id }}">{{ $outlet->code }} — {{ $outlet->name }}</option>
                                            @endforeach
                                        </select>
                                        <div class="text-[10px] font-bold text-amber-600 bg-amber-50 border border-amber-100 rounded-xl p-2.5 flex items-start gap-1.5 leading-relaxed">
                                            <svg class="w-4 h-4 text-amber-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                            <span>Cabang penempatan hanya dapat diubah melalui menu <a href="{{ route('owner.employee-mutations') }}" class="underline hover:text-amber-800">Mutasi Cabang</a> untuk menjaga riwayat data.</span>
                                        </div>
                                    </div>
                                @else
                                    <select wire:model.live="outlet_id" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer">
                                        <option value="">-- Pilih Outlet --</option>
                                        @foreach($outlets as $outlet)
                                            <option value="{{ $outlet->id }}">{{ $outlet->code }} — {{ $outlet->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('outlet_id') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                                @endif
                                @if($outlet_address && !$editMode)
                                <div class="mt-2 p-2.5 bg-blue-50 border border-blue-100 rounded-xl text-[10px] text-blue-600 flex items-start gap-1.5 font-semibold">
                                    <svg class="w-3.5 h-3.5 text-blue-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                    <span>{{ $outlet_address }}</span>
                                </div>
                                @endif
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
                                @error('position_id') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                                @if($base_salary_display)
                                <div class="mt-2 p-2.5 bg-emerald-50 border border-emerald-100 rounded-xl text-[10px] text-emerald-700 flex items-center gap-1.5 font-bold">
                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    Gaji Pokok Jabatan: {{ $base_salary_display }}
                                </div>
                                @endif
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
                                @error('custom_position_allw') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Tunjangan Transport Kustom (Opsional)</label>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-xs font-black text-slate-400">Rp</span>
                                    <input wire:model="custom_transport_allw" type="number" placeholder="Contoh: 300000" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-11 pr-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
                                </div>
                                <p class="text-[9px] text-slate-400 mt-1 font-semibold">Kosongkan jika ingin menggunakan standar tunjangan transport</p>
                                @error('custom_transport_allw') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Hari Kerja per Bulan *</label>
                                <select wire:model.live="working_days" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer">
                                    <option value="22">22 Hari</option>
                                    <option value="26">26 Hari</option>
                                    <option value="28">28 Hari</option>
                                </select>
                                @error('working_days') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                                @php
                                    $salaryForCalc = $custom_salary ?: ($base_salary_display ? preg_replace('/[^0-9]/', '', $base_salary_display) : 0);
                                    $dailyWage = ($working_days > 0 && $salaryForCalc > 0) ? number_format($salaryForCalc / $working_days, 0, ',', '.') : null;
                                @endphp
                                @if($dailyWage)
                                <div class="mt-2 p-2.5 bg-indigo-50 border border-indigo-100 rounded-xl text-[10px] text-indigo-700 font-bold flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 11h.01M12 11h.01M15 11h.01M12 7h.01M15 7h.01M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    Upah Harian: Rp {{ $dailyWage }} / hari
                                </div>
                                @endif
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

                    <div class="flex gap-3 justify-end pt-6 border-t border-slate-100">
                        <button type="button" wire:click="closeModal" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">Batal</button>
                        <button type="submit" class="text-white px-6 py-2.5 rounded-xl text-xs font-black transition-all shadow-lg cursor-pointer flex items-center gap-1.5 justify-center bg-gradient-to-r {{ $editMode ? 'from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 shadow-amber-500/10' : 'from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 shadow-blue-500/10' }}">
                            <span wire:loading.remove wire:target="saveEmployee">{{ $editMode ? 'Simpan Perubahan' : 'Simpan Karyawan' }}</span>
                            <span wire:loading wire:target="saveEmployee" class="flex items-center gap-1"><span class="w-2.5 h-2.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span> Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
    {{-- ===== MODAL SURAT PERINGATAN (SP) ===== --}}
    @if($showSpModal && $spEmployee)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-center justify-center z-50 p-4">
        <div class="bg-white w-full max-w-[480px] rounded-3xl shadow-xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="p-5 flex justify-between items-center bg-gradient-to-r from-red-600 to-rose-600 text-white">
                <div>
                    <h2 class="text-sm font-black">Tambah Surat Peringatan</h2>
                    <p class="text-[10px] text-white/80 font-bold mt-0.5">{{ $spEmployee->user->name }}</p>
                </div>
                <button wire:click="closeSpModal" class="bg-white/20 hover:bg-white/30 border-none w-8 h-8 rounded-full cursor-pointer text-white font-bold flex items-center justify-center">✕</button>
            </div>

            {{-- Riwayat SP yang sudah ada --}}
            @php $existingSp = $spEmployee->warning_letters ?? []; @endphp
            @if(count($existingSp) > 0)
            <div class="px-5 pt-4 pb-0 space-y-2 max-h-48 overflow-y-auto">
                <p class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Riwayat SP</p>
                @foreach($existingSp as $i => $sp)
                <div class="flex items-center justify-between bg-slate-50 border border-slate-100 rounded-xl px-3 py-2 text-xs">
                    <div>
                        <span class="font-black text-red-600">{{ $sp['type'] }}</span>
                        <span class="text-slate-400 mx-1">•</span>
                        <span class="text-slate-600">{{ $sp['issued_at'] }}</span>
                        @if(!empty($sp['expires_at'])) <span class="text-slate-400"> s/d {{ $sp['expires_at'] }}</span> @endif
                        @if(!empty($sp['notes'])) <div class="text-slate-500 text-[10px] mt-0.5">{{ $sp['notes'] }}</div> @endif
                    </div>
                    <div class="flex items-center gap-1.5">
                        @if(!empty($sp['file_path']))
                        <a href="{{ asset('storage/' . $sp['file_path']) }}" target="_blank" class="bg-blue-50 text-blue-600 border border-blue-100 px-2 py-1 rounded-lg text-[9px] font-bold">Lihat</a>
                        @endif
                        <button wire:click="deleteSp({{ $spEmployee->id }}, {{ $i }})" onclick="confirm('Hapus SP ini?') || event.stopImmediatePropagation()" class="bg-red-50 text-red-500 border border-red-100 px-2 py-1 rounded-lg text-[9px] font-bold cursor-pointer">Hapus</button>
                    </div>
                </div>
                @endforeach
            </div>
            @endif

            <form wire:submit.prevent="saveSp" class="p-5 space-y-4 overflow-y-auto flex-1">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Jenis SP *</label>
                        <select wire:model="spType" class="w-full bg-slate-50 border border-slate-200 focus:border-red-500 focus:ring-4 focus:ring-red-500/10 px-4 py-2.5 rounded-2xl text-xs font-bold outline-none cursor-pointer">
                            <option value="SP1">SP 1 (Peringatan Pertama)</option>
                            <option value="SP2">SP 2 (Peringatan Kedua)</option>
                            <option value="SP3">SP 3 (Peringatan Final)</option>
                        </select>
                        @error('spType') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Tanggal Terbit *</label>
                        <input wire:model="spIssuedAt" type="date" class="w-full bg-slate-50 border border-slate-200 focus:border-red-500 focus:ring-4 focus:ring-red-500/10 px-4 py-2.5 rounded-2xl text-xs font-bold outline-none">
                        @error('spIssuedAt') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Berlaku Hingga</label>
                        <input wire:model="spExpiresAt" type="date" class="w-full bg-slate-50 border border-slate-200 focus:border-red-500 focus:ring-4 focus:ring-red-500/10 px-4 py-2.5 rounded-2xl text-xs font-bold outline-none">
                        <p class="text-[9px] text-slate-400 mt-1 font-semibold">Opsional: tanggal kedaluwarsa SP</p>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Upload Dokumen SP</label>
                        <input wire:model="spFile" type="file" accept=".jpg,.jpeg,.png,.pdf" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-2xl text-xs font-semibold outline-none cursor-pointer">
                        <p class="text-[9px] text-slate-400 mt-1 font-semibold">JPG / PNG / PDF maks. 10MB</p>
                        @error('spFile') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Catatan / Keterangan</label>
                    <textarea wire:model="spNotes" rows="2" placeholder="Alasan pemberian SP..." class="w-full bg-slate-50 border border-slate-200 focus:border-red-500 focus:ring-4 focus:ring-red-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold outline-none resize-none"></textarea>
                </div>
                <div class="flex gap-3 justify-end pt-2 border-t border-slate-100">
                    <button type="button" wire:click="closeSpModal" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-5 py-2.5 rounded-xl text-xs font-bold cursor-pointer">Batal</button>
                    <button type="submit" class="bg-gradient-to-r from-red-600 to-rose-600 hover:from-red-700 hover:to-rose-700 text-white px-6 py-2.5 rounded-xl text-xs font-black shadow-md shadow-red-500/10 cursor-pointer">
                        <span wire:loading.remove wire:target="saveSp">Simpan SP</span>
                        <span wire:loading wire:target="saveSp">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
