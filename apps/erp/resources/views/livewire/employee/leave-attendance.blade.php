<div class="max-w-xl mx-auto space-y-6 pb-20 text-xs" style="font-family: 'Plus Jakarta Sans', sans-serif;">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <div class="bg-white rounded-3xl overflow-hidden shadow-xl shadow-slate-900/5 border border-slate-100">
        
        <!-- Header Section -->
        <div class="bg-gradient-to-br from-purple-950 to-purple-900 py-8 px-6 text-center text-white relative overflow-hidden">
            <div class="absolute -top-12 -right-12 w-48 h-48 bg-white/5 rounded-full blur-2xl"></div>
            <h2 class="text-xl font-black tracking-tight">Pengajuan Izin / Cuti Karyawan</h2>
            <p class="text-[10px] font-bold text-slate-400 mt-1 uppercase tracking-wider">Silakan isi formulir di bawah ini untuk mengajukan permohonan cuti / izin</p>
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
                <form wire:submit.prevent="submitLeaveRequest" class="space-y-5 text-slate-700 font-semibold">
                    
                    <!-- Rentang Tanggal Cuti -->
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Tanggal Mulai</label>
                            <input type="date" wire:model="startDate" 
                                   class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-bold transition-all outline-none text-slate-800">
                            @error('startDate') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Tanggal Selesai</label>
                            <input type="date" wire:model="endDate" 
                                   class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-bold transition-all outline-none text-slate-800">
                            @error('endDate') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <!-- Jenis Cuti -->
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Jenis Cuti / Izin</label>
                        <select wire:model="leaveType"
                                class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-black text-slate-800 outline-none cursor-pointer">
                            @foreach($leaveTypes as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('leaveType') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Lampiran Form / Bukti Pendukung -->
                    <div x-data="{
                        isUploading: false,
                        uploadProgress: 0,
                        async handleFiles(event) {
                            const files = event.target.files;
                            if (files.length === 0) return;
                            this.isUploading = true;
                            this.uploadProgress = 0;
                            
                            const processedFiles = [];
                            for (let i = 0; i < files.length; i++) {
                                const file = files[i];
                                if (file.type.startsWith('image/')) {
                                    try {
                                        const compressedBlob = await this.compressImage(file);
                                        const compressedFile = new File([compressedBlob], file.name, { type: 'image/jpeg' });
                                        processedFiles.push(compressedFile);
                                    } catch (e) {
                                        processedFiles.push(file);
                                    }
                                } else {
                                    processedFiles.push(file);
                                }
                            }
                            
                            @this.uploadMultiple('proofFiles', processedFiles, 
                                (uploaded) => { this.isUploading = false; }, 
                                (error) => { this.isUploading = false; alert('Gagal mengunggah file.'); },
                                (event) => { this.uploadProgress = event.detail.progress; }
                            );
                        },
                        compressImage(file) {
                            return new Promise((resolve, reject) => {
                                const reader = new FileReader();
                                reader.readAsDataURL(file);
                                reader.onload = (event) => {
                                    const img = new Image();
                                    img.src = event.target.result;
                                    img.onload = () => {
                                        const canvas = document.createElement('canvas');
                                        const MAX_WIDTH = 1200;
                                        const MAX_HEIGHT = 1200;
                                        let width = img.width;
                                        let height = img.height;
                                        
                                        if (width > height) {
                                            if (width > MAX_WIDTH) {
                                                height *= MAX_WIDTH / width;
                                                width = MAX_WIDTH;
                                            }
                                        } else {
                                            if (height > MAX_HEIGHT) {
                                                width *= MAX_HEIGHT / height;
                                                height = MAX_HEIGHT;
                                            }
                                        }
                                        canvas.width = width;
                                        canvas.height = height;
                                        const ctx = canvas.getContext('2d');
                                        ctx.drawImage(img, 0, 0, width, height);
                                        canvas.toBlob((blob) => {
                                            if (blob) resolve(blob);
                                            else reject(new Error('Canvas to Blob failed'));
                                        }, 'image/jpeg', 0.7);
                                    };
                                    img.onerror = (err) => reject(err);
                                };
                                reader.onerror = (err) => reject(err);
                            });
                        }
                    }">
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Lampiran Bukti (Kompres Otomatis - Form Cuti / Surat Sakit / PDF / Gambar - Bisa lebih dari 1)</label>
                        <input type="file" multiple accept="image/*,.pdf" x-on:change="handleFiles"
                               class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white p-2.5 rounded-2xl text-xs font-bold transition-all outline-none">
                        
                        <!-- Progress bar upload -->
                        <div x-show="isUploading" class="mt-2 space-y-1" x-cloak>
                            <div class="flex justify-between text-[9px] font-bold text-blue-600">
                                <span>Mengompres & Mengunggah...</span>
                                <span x-text="uploadProgress + '%'"></span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                <div class="bg-blue-600 h-full transition-all duration-300" :style="'width: ' + uploadProgress + '%'"></div>
                            </div>
                        </div>

                        @error('proofFiles') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        @error('proofFiles.*') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        @if($proofFiles)
                            <div class="mt-3 grid grid-cols-2 gap-2">
                                @foreach($proofFiles as $file)
                                    <div class="border border-slate-200 rounded-2xl p-2 bg-slate-50 flex flex-col items-center justify-center text-center relative group h-28 overflow-hidden">
                                        @if(str_contains($file->getMimeType(), 'pdf'))
                                            <div class="flex flex-col items-center justify-center gap-1.5 text-red-700 text-[10px] font-bold">
                                                <svg class="w-8 h-8 text-red-500 stroke-[1.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m.75 12l3 3m0 0l3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"></path></svg>
                                                <span class="truncate max-w-[120px]" title="{{ $file->getClientOriginalName() }}">{{ $file->getClientOriginalName() }}</span>
                                            </div>
                                        @else
                                            <img src="{{ $file->temporaryUrl() }}" class="w-full h-full object-cover rounded-xl">
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- Alasan / Catatan Cuti -->
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Catatan / Alasan Cuti Lengkap</label>
                        <textarea wire:model="notes" rows="4" placeholder="Tulis alasan pengajuan cuti secara lengkap..." 
                                  class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400 resize-none"></textarea>
                        @error('notes') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" wire:loading.attr="disabled" 
                            class="w-full bg-slate-950 hover:bg-slate-900 text-white py-4 rounded-2xl font-black text-sm transition-all cursor-pointer shadow-lg flex justify-center items-center gap-2">
                        <span wire:loading.remove wire:target="submitLeaveRequest">Kirim Pengajuan Cuti</span>
                        <span wire:loading wire:target="submitLeaveRequest" class="flex items-center gap-1.5"><span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span> Mengirim Pengajuan...</span>
                    </button>
                    
                    <a href="/employee/attendance" class="block text-center text-slate-400 hover:text-slate-600 font-bold text-xs mt-2 transition-colors">Kembali</a>
                </form>
            @endif
        </div>
    </div>
</div>
