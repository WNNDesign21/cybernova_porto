<div class="max-w-xl mx-auto space-y-6 pb-20 text-xs" style="font-family: 'Plus Jakarta Sans', sans-serif;">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <div class="bg-white rounded-3xl overflow-hidden shadow-xl shadow-slate-900/5 border border-slate-100">
        
        <!-- Header Section -->
        <div class="bg-gradient-to-br from-indigo-950 to-indigo-900 py-8 px-6 text-center text-white relative overflow-hidden">
            <div class="absolute -top-12 -right-12 w-48 h-48 bg-white/5 rounded-full blur-2xl"></div>
            <h2 class="text-xl font-black tracking-tight">{{ $activeTab === 'forgot' ? 'Pengajuan Lupa Absen' : 'Pengajuan Libur (Dayoff)' }}</h2>
            <p class="text-[10px] font-bold text-slate-400 mt-1 uppercase tracking-wider">{{ $activeTab === 'forgot' ? 'Lengkapi formulir untuk mengajukan kehadiran yang terlewat' : 'Lengkapi formulir untuk mengajukan permohonan hari libur' }}</p>
        </div>

        <div class="p-6">
            @if (session()->has('error'))
                <div class="bg-red-50 text-red-700 px-4 py-3 border border-red-200 rounded-2xl mb-6 font-bold text-xs flex items-start gap-2">
                    <svg class="w-4 h-4 text-red-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <div>{{ session('error') }}</div>
                </div>
            @endif

            @if (session()->has('success'))
                <div class="bg-emerald-50 text-emerald-800 px-6 py-8 border border-emerald-200 rounded-3xl mb-6 text-center space-y-3">
                    <div class="w-12 h-12 bg-emerald-500 text-white rounded-full flex items-center justify-center mx-auto shadow-lg shadow-emerald-500/10">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                    </div>
                    <h3 class="text-sm font-black text-slate-800">Berhasil!</h3>
                    <p class="text-xs text-slate-500 leading-relaxed">{{ session('success') }}</p>
                    <a href="/employee/attendance" class="inline-block mt-4 bg-slate-950 hover:bg-slate-900 text-white px-5 py-2.5 rounded-2xl font-black text-xs transition-all shadow-md">Kembali ke Absensi</a>
                </div>
            @else
                <!-- Navigation Tabs -->
                <div class="flex bg-slate-100 p-1 rounded-2xl border border-slate-200/50 mb-6">
                    <button type="button" wire:click="$set('activeTab', 'forgot')" 
                            class="flex-1 text-center py-2.5 rounded-xl font-black text-xs cursor-pointer transition-all {{ $activeTab === 'forgot' ? 'bg-white text-indigo-950 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                        📝 Lupa Absen
                    </button>
                    <button type="button" wire:click="$set('activeTab', 'change_shift')" 
                            class="flex-1 text-center py-2.5 rounded-xl font-black text-xs cursor-pointer transition-all {{ $activeTab === 'change_shift' ? 'bg-white text-indigo-950 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                        🔄 Ubah Shift
                    </button>
                    <button type="button" wire:click="$set('activeTab', 'dayoff')" 
                            class="flex-1 text-center py-2.5 rounded-xl font-black text-xs cursor-pointer transition-all {{ $activeTab === 'dayoff' ? 'bg-white text-indigo-950 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                        🌴 Pengajuan Libur (Dayoff)
                    </button>
                </div>

                @if($activeTab === 'forgot')
                    <!-- Status Banner / Peringatan Revisi Pintar -->
                    @if($existingAttendance && !in_array($existingAttendance->approval_status, ['pending', 'tier1_approved', 'rejected']))
                        <!-- Peringatan Revisi Merah -->
                        <div class="bg-red-50 border border-red-200 text-red-800 p-4 rounded-2xl mb-5 text-xs font-semibold space-y-3">
                            <div class="flex items-start gap-2">
                                <svg class="w-4.5 h-4.5 text-red-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                <div>
                                    <span class="font-black text-red-900">Peringatan Revisi Absensi:</span>
                                    <p class="mt-1 leading-relaxed text-red-800 font-bold">
                                        {{ str_replace('⚠️ ', '', $statusMessage) }}
                                    </p>
                                </div>
                            </div>
                            <label class="flex items-center gap-2 mt-2 bg-red-100/50 p-2.5 rounded-xl border border-red-200/50 cursor-pointer select-none">
                                <input type="checkbox" wire:model.live="confirmRevision" class="rounded text-red-600 focus:ring-red-500 border-red-300 w-4 h-4 cursor-pointer">
                                <span class="text-[10px] font-black text-red-950">Ya, saya yakin ingin melakukan revisi data absensi ini.</span>
                            </label>
                            @error('confirmRevision') <span class="text-red-600 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    @elseif($statusMessage)
                        <div class="p-4 rounded-2xl mb-5 text-xs font-bold leading-relaxed border {{ $existingAttendance && in_array($existingAttendance->approval_status, ['pending', 'tier1_approved']) ? 'bg-amber-50 text-amber-800 border-amber-200' : ($existingAttendance && $existingAttendance->approval_status === 'rejected' ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200') }}">
                            {{ $statusMessage }}
                        </div>
                    @endif

                    <form wire:submit.prevent="submitForgotRequest" x-data="forgotUploader()" class="space-y-5 text-slate-700 font-semibold">
                        
                        <!-- Tanggal Lupa Absen -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Tanggal Lupa Absen</label>
                            <input type="date" wire:model.live="forgotDate" max="{{ \Carbon\Carbon::yesterday()->toDateString() }}" 
                                   class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-bold transition-all outline-none text-slate-800">
                            @error('forgotDate') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Tipe Lupa Absen -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Tipe Lupa Absen</label>
                            <select wire:model.live="forgotType" @if($isTypeLocked) disabled @endif
                                    class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-black text-slate-800 outline-none cursor-pointer @if($isTypeLocked) opacity-60 cursor-not-allowed @endif">
                                <option value="in">Lupa Absen Masuk (Clock In)</option>
                                <option value="out">Lupa Absen Keluar (Clock Out)</option>
                            </select>
                            @if($isTypeLocked)
                                <span class="text-[10px] text-slate-400 mt-1.5 block">ℹ️ Tipe dikunci otomatis berdasarkan data absensi yang ditemukan.</span>
                            @endif
                        </div>

                        <!-- Cabang / Outlet Bekerja -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Cabang / Outlet Bekerja</label>
                            <select wire:model.live="selectedOutletId" @if($isShiftLocked) disabled @endif
                                    class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-black text-slate-800 outline-none cursor-pointer @if($isShiftLocked) opacity-60 cursor-not-allowed @endif">
                                @foreach($outletsList as $ot)
                                    <option value="{{ $ot->id }}">{{ $ot->code }} - {{ $ot->name }}</option>
                                @endforeach
                            </select>
                            <span class="text-[10px] text-slate-400 mt-1.5 block">ℹ️ Pilih cabang tempat Anda bekerja jika sedang ditugaskan di cabang lain (backup).</span>
                        </div>

                        <!-- Shift Kerja -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Shift Kerja</label>
                            <select wire:model="forgotShiftName" @if($isShiftLocked) disabled @endif
                                    class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-black text-slate-800 outline-none cursor-pointer @if($isShiftLocked) opacity-60 cursor-not-allowed @endif">
                                <option value="">-- Pilih Shift --</option>
                                @foreach($availableShifts as $name => $details)
                                    <option value="{{ $name }}">{{ $name }} ({{ $details['in'] }} - {{ $details['out'] }})</option>
                                @endforeach
                            </select>
                            @error('forgotShiftName') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            @if($isShiftLocked)
                                <span class="text-[10px] text-slate-400 mt-1.5 block">ℹ️ Shift dikunci otomatis berdasarkan data absensi terpilih.</span>
                            @endif
                        </div>

                        <!-- Waktu Masuk & Pulang -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @if($forgotType === 'both' || $forgotType === 'in')
                                <div class="space-y-1.5">
                                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider">Jam Masuk</label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                            ⏱️
                                        </span>
                                        <input type="time" wire:model.live="forgotClockIn" 
                                               class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-9 pr-4 py-2.5 rounded-2xl text-xs font-bold transition-all outline-none text-slate-800">
                                    </div>
                                    @if($forgotShiftName && isset($availableShifts[$forgotShiftName]))
                                        <button type="button" wire:click="$set('forgotClockIn', '{{ $availableShifts[$forgotShiftName]['in'] }}')"
                                                class="inline-flex items-center gap-1 text-[9px] font-black text-blue-600 bg-blue-50 hover:bg-blue-100 px-2.5 py-1 rounded-lg border border-blue-100 cursor-pointer transition-all">
                                            Set Jam Shift ({{ $availableShifts[$forgotShiftName]['in'] }})
                                        </button>
                                    @endif
                                    @error('forgotClockIn') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                                </div>
                            @endif
                            
                            @if($forgotType === 'both' || $forgotType === 'out')
                                <div class="space-y-1.5">
                                    <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider">Jam Pulang</label>
                                    <div class="relative">
                                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                                            ⏱️
                                        </span>
                                        <input type="time" wire:model.live="forgotClockOut" 
                                               class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-9 pr-4 py-2.5 rounded-2xl text-xs font-bold transition-all outline-none text-slate-800">
                                    </div>
                                    @if($forgotShiftName && isset($availableShifts[$forgotShiftName]))
                                        <button type="button" wire:click="$set('forgotClockOut', '{{ $availableShifts[$forgotShiftName]['out'] }}')"
                                                class="inline-flex items-center gap-1 text-[9px] font-black text-indigo-600 bg-indigo-50 hover:bg-indigo-100 px-2.5 py-1 rounded-lg border border-indigo-100 cursor-pointer transition-all">
                                            Set Jam Shift ({{ $availableShifts[$forgotShiftName]['out'] }})
                                        </button>
                                    @endif
                                    @error('forgotClockOut') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                                </div>
                            @endif
                        </div>

                        <!-- Lampiran Bukti Kehadiran (Gambar & PDF) -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Bukti Kehadiran (Gambar / PDF, bisa lebih dari 1)</label>
                            <input type="file" accept="image/*,application/pdf" multiple
                                   @change="handleFileSelection($event)"
                                   class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white p-2.5 rounded-2xl text-xs font-bold transition-all outline-none">
                                   
                            <!-- Status Uploading Progress -->
                            <div x-show="isUploading" style="display: none;" class="mt-3 flex items-center gap-2 text-[10px] font-bold text-indigo-700 bg-indigo-50 p-3 rounded-xl border border-indigo-200">
                                <span class="w-4 h-4 border-2 border-indigo-600 border-t-transparent rounded-full animate-spin"></span>
                                <span x-text="uploadStatusText">Sedang Memproses & Mengunggah file...</span>
                            </div>
                            @error('forgotPhotos') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            @error('forgotPhotos.*') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            
                            @if(!empty($forgotPhotos))
                                <div class="grid grid-cols-2 gap-3 mt-3">
                                    @foreach($forgotPhotos as $index => $photo)
                                        <div class="relative rounded-2xl overflow-hidden border border-slate-200 bg-slate-50 p-2 flex flex-col items-center justify-center min-h-[120px]">
                                            <!-- Hapus Button -->
                                            <button type="button" wire:click="removePhoto({{ $index }})"
                                                    class="absolute top-1.5 right-1.5 w-6 h-6 bg-red-500/90 hover:bg-red-600 text-white rounded-full flex items-center justify-center text-[10px] font-black shadow-sm cursor-pointer transition-colors z-10 backdrop-blur-sm"
                                                    title="Hapus file ini">
                                                ✕
                                            </button>

                                            @if(str_contains($photo->getMimeType(), 'pdf'))
                                                <div class="flex flex-col items-center gap-1 text-red-600">
                                                    <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                                    <span class="text-[9px] font-mono truncate max-w-[120px]">{{ $photo->getClientOriginalName() }}</span>
                                                </div>
                                            @else
                                                <img src="{{ $photo->temporaryUrl() }}" class="w-full h-24 object-cover rounded-xl">
                                                <span class="text-[8px] text-slate-400 mt-1 truncate max-w-[120px]">{{ $photo->getClientOriginalName() }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <!-- Alasan Detail -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Alasan Lupa Absen</label>
                            <textarea wire:model="forgotNotes" rows="3" placeholder="Contoh: Lupa melakukan fingerprint karena terburu-buru..." 
                                      class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400 resize-none"></textarea>
                            @error('forgotNotes') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Submit Button -->
                        @php
                            $isRevisionRequired = $existingAttendance && !in_array($existingAttendance->approval_status, ['pending', 'tier1_approved', 'rejected']);
                            $isSubmitDisabled = !$canSubmit || ($isRevisionRequired && !$confirmRevision);
                        @endphp
                        <button type="submit" wire:loading.attr="disabled" 
                                :disabled="isUploading || {{ $isSubmitDisabled ? 'true' : 'false' }}"
                                :class="(isUploading || {{ $isSubmitDisabled ? 'true' : 'false' }}) ? 'bg-slate-400 opacity-60 cursor-not-allowed text-slate-200' : 'bg-slate-950 hover:bg-slate-900 text-white'"
                                class="w-full py-4 rounded-2xl font-black text-sm transition-all shadow-lg flex justify-center items-center gap-2 {{ $isSubmitDisabled ? 'bg-slate-400 opacity-60 cursor-not-allowed text-slate-200' : 'bg-slate-950 hover:bg-slate-900 text-white' }}">
                            <span x-show="!isUploading" wire:loading.remove wire:target="submitForgotRequest">Kirim Pengajuan Lupa Absen</span>
                            <span x-show="isUploading" class="flex items-center gap-1.5"><span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span> Menunggu Bukti Terunggah...</span>
                            <span x-show="!isUploading" wire:loading wire:target="submitForgotRequest" class="flex items-center gap-1.5"><span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span> Mengirim Pengajuan...</span>
                        </button>
                        
                        <a href="/employee/attendance" class="block text-center text-slate-400 hover:text-slate-600 font-bold text-xs mt-2 transition-colors">Kembali</a>
                    </form>
                @elseif($activeTab === 'change_shift')
                    <!-- Status Banner / Info Revisi -->
                    @if($statusMessage)
                        <div class="p-4 rounded-2xl mb-5 text-xs font-bold leading-relaxed border {{ !$canSubmit ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200' }}">
                            {{ $statusMessage }}
                        </div>
                    @endif

                    <form wire:submit.prevent="submitChangeShiftRequest" class="space-y-5 text-slate-700 font-semibold">
                        <!-- Tanggal Pengajuan -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Tanggal Absensi</label>
                            <input type="date" wire:model.live="forgotDate" max="{{ \Carbon\Carbon::yesterday()->toDateString() }}" 
                                   class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-bold transition-all outline-none text-slate-800">
                            @error('forgotDate') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Cabang / Outlet Bekerja -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Cabang / Outlet Bekerja</label>
                            <select wire:model.live="selectedOutletId"
                                    class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-black text-slate-800 outline-none cursor-pointer">
                                @foreach($outletsList as $out)
                                    <option value="{{ $out->id }}">{{ $out->name }} ({{ $out->code }})</option>
                                @endforeach
                            </select>
                            @error('selectedOutletId') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        @if($existingAttendance)
                            <!-- Shift Sebelumnya -->
                            <div>
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Shift Sebelumnya (Saat Ini)</label>
                                <input type="text" value="{{ $existingAttendance->shift_name ?: '-' }}" readonly 
                                       class="w-full bg-slate-100 border border-slate-200/80 px-4 py-3 rounded-2xl text-xs font-bold outline-none text-slate-500 cursor-not-allowed select-none">
                            </div>

                            <!-- Shift Kerja Baru -->
                            <div>
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Pilih Shift Baru</label>
                                <select wire:model.live="forgotShiftName" 
                                        class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-black text-slate-800 outline-none cursor-pointer">
                                    <option value="">-- Pilih Shift --</option>
                                    @foreach($availableShifts as $name => $details)
                                        <option value="{{ $name }}">{{ $name }} ({{ $details['in'] }} - {{ $details['out'] }})</option>
                                    @endforeach
                                </select>
                                @error('forgotShiftName') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <!-- Alasan Detail -->
                            <div>
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Alasan Ubah Shift</label>
                                <textarea wire:model="forgotNotes" rows="3" placeholder="Contoh: Mengganti shift karena bertukar jadwal dengan rekan kerja..." 
                                          class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400 resize-none"></textarea>
                                @error('forgotNotes') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <!-- Submit Button -->
                        <button type="submit" wire:loading.attr="disabled" 
                                @if(!$canSubmit || !$forgotShiftName) disabled @endif
                                class="w-full py-4 rounded-2xl font-black text-sm transition-all shadow-lg flex justify-center items-center gap-2 {{ (!$canSubmit || !$forgotShiftName) ? 'bg-slate-400 opacity-60 cursor-not-allowed text-slate-200' : 'bg-slate-950 hover:bg-slate-900 text-white' }}">
                            <span wire:loading.remove wire:target="submitChangeShiftRequest">Kirim Pengajuan Ubah Shift</span>
                            <span wire:loading wire:target="submitChangeShiftRequest" class="flex items-center gap-1.5"><span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span> Mengirim Pengajuan...</span>
                        </button>
                        
                        <a href="/employee/attendance" class="block text-center text-slate-400 hover:text-slate-600 font-bold text-xs mt-2 transition-colors">Kembali</a>
                    </form>
                @else
                    <!-- Dayoff Form -->
                    @if($dayoffStatusMessage)
                        <div class="bg-amber-50 border border-amber-200 text-amber-800 p-4 rounded-2xl mb-5 text-xs font-semibold leading-relaxed">
                            {{ $dayoffStatusMessage }}
                        </div>
                    @endif
                    <form wire:submit.prevent="submitDayoffRequest" class="space-y-5 text-slate-700 font-semibold">
                        <!-- Tanggal Libur -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Tanggal Libur (Dayoff)</label>
                            <input type="date" wire:model.live="dayoffDate" min="{{ \Carbon\Carbon::today()->toDateString() }}"
                                   class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-bold transition-all outline-none text-slate-800">
                            @error('dayoffDate') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Alasan Libur -->
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Alasan / Keterangan Libur</label>
                            <textarea wire:model="dayoffNotes" rows="3" placeholder="Contoh: Mengambil jatah libur pekanan..." 
                                      class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400 resize-none"></textarea>
                            @error('dayoffNotes') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" wire:loading.attr="disabled"
                                class="w-full py-4 rounded-2xl font-black text-sm bg-slate-950 hover:bg-slate-900 text-white transition-all shadow-lg flex justify-center items-center gap-2">
                            <span wire:loading.remove wire:target="submitDayoffRequest">Kirim Pengajuan Libur (Dayoff)</span>
                            <span wire:loading wire:target="submitDayoffRequest" class="flex items-center gap-1.5"><span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span> Mengirim Pengajuan...</span>
                        </button>
                        
                        <a href="/employee/attendance" class="block text-center text-slate-400 hover:text-slate-600 font-bold text-xs mt-2 transition-colors">Kembali</a>
                    </form>
                @endif
            @endif
        </div>
    </div>
</div>

<script>
function forgotUploader() {
    return {
        isUploading: false,
        uploadStatusText: '',
        
        async handleFileSelection(event) {
            const files = event.target.files;
            if (!files || files.length === 0) return;
            
            this.isUploading = true;
            this.uploadStatusText = `Memproses ${files.length} file...`;
            
            let processedFiles = [];
            
            for (let i = 0; i < files.length; i++) {
                let file = files[i];
                if (file.type.startsWith('image/')) {
                    try {
                        let compressedFile = await this.compressImage(file);
                        processedFiles.push(compressedFile);
                    } catch (e) {
                        console.error('Failed to compress', e);
                        processedFiles.push(file); // fallback
                    }
                } else {
                    processedFiles.push(file); // PDF
                }
            }
            
            this.uploadStatusText = 'Mengunggah ke server...';
            
            this.$wire.uploadMultiple('forgotPhotos', processedFiles, 
                (success) => {
                    this.isUploading = false;
                    event.target.value = ''; // clear input
                },
                (error) => {
                    console.error('Upload Error', error);
                    alert('Gagal mengunggah file. Silakan coba lagi atau pilih file lain yang berukuran lebih kecil.');
                    this.isUploading = false;
                    event.target.value = ''; // clear input
                },
                (eventProgress) => {
                    this.uploadStatusText = `Mengunggah: ${eventProgress.detail.progress}%`;
                }
            );
        },
        
        compressImage(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.readAsDataURL(file);
                reader.onload = event => {
                    const img = new Image();
                    img.src = event.target.result;
                    img.onload = () => {
                        let targetWidth = img.width;
                        let targetHeight = img.height;
                        const maxDim = 1200; // max dimension to guarantee readable documents but small size
                        
                        if (targetWidth > maxDim || targetHeight > maxDim) {
                            if (targetWidth > targetHeight) {
                                targetHeight = Math.round((targetHeight * maxDim) / targetWidth);
                                targetWidth = maxDim;
                            } else {
                                targetWidth = Math.round((targetWidth * maxDim) / targetHeight);
                                targetHeight = maxDim;
                            }
                        }
                        
                        const canvas = document.createElement('canvas');
                        canvas.width = targetWidth;
                        canvas.height = targetHeight;
                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, targetWidth, targetHeight);
                        
                        // Output as jpeg, 0.7 quality to get size down significantly
                        canvas.toBlob((blob) => {
                            if (!blob) {
                                reject(new Error('Canvas to Blob failed'));
                                return;
                            }
                            let newFileName = file.name.replace(/\.[^/.]+$/, "") + ".jpg";
                            let newFile = new File([blob], newFileName, {
                                type: 'image/jpeg',
                                lastModified: Date.now()
                            });
                            resolve(newFile);
                        }, 'image/jpeg', 0.7);
                    };
                    img.onerror = error => reject(error);
                };
                reader.onerror = error => reject(error);
            });
        }
    }
}
</script>
