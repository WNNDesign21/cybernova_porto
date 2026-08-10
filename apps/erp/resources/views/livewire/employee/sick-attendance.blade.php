<div class="max-w-xl mx-auto space-y-6 pb-20 text-xs" style="font-family: 'Plus Jakarta Sans', sans-serif;">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <div class="bg-white rounded-3xl overflow-hidden shadow-xl shadow-slate-900/5 border border-slate-100">
        
        <!-- Header Section -->
        <div class="bg-gradient-to-br from-amber-950 to-amber-900 py-8 px-6 text-center text-white relative overflow-hidden">
            <div class="absolute -top-12 -right-12 w-48 h-48 bg-white/5 rounded-full blur-2xl"></div>
            <h2 class="text-xl font-black tracking-tight">Pengajuan Izin Sakit</h2>
            <p class="text-[10px] font-bold text-slate-400 mt-1 uppercase tracking-wider">Unggah surat keterangan dokter untuk memproses dispensasi sakit</p>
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
                <form wire:submit.prevent="submitSickRequest" class="space-y-5 text-slate-700 font-semibold">
                    
                    <!-- Tanggal Sakit -->
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Tanggal Sakit</label>
                        <input type="date" wire:model="date" 
                               class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-bold transition-all outline-none text-slate-800">
                        @error('date') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Lampiran Surat Sakit (Gambar & PDF) -->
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
                            
                            @this.uploadMultiple('proofImgs', processedFiles, 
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
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Foto Surat Keterangan Dokter / Bukti Pendukung (Kompres Otomatis - Gambar / PDF, bisa lebih dari 1)</label>
                        <input type="file" accept="image/*,application/pdf" x-on:change="handleFiles" multiple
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

                        @error('proofImgs') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        @error('proofImgs.*') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        
                        @if(!empty($proofImgs))
                            <div class="grid grid-cols-2 gap-3 mt-3">
                                @foreach($proofImgs as $index => $img)
                                    <div class="relative rounded-2xl overflow-hidden border border-slate-200 bg-slate-50 p-2 flex flex-col items-center justify-center min-h-[120px]">
                                        @if(str_contains($img->getMimeType(), 'pdf'))
                                            <div class="flex flex-col items-center gap-1 text-red-600">
                                                <svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                                <span class="text-[9px] font-mono truncate max-w-[120px]">{{ $img->getClientOriginalName() }}</span>
                                            </div>
                                        @else
                                            <img src="{{ $img->temporaryUrl() }}" class="w-full h-24 object-cover rounded-xl">
                                            <span class="text-[8px] text-slate-400 mt-1 truncate max-w-[120px]">{{ $img->getClientOriginalName() }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- Keterangan -->
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Catatan / Keterangan Penyakit</label>
                        <textarea wire:model="notes" rows="4" placeholder="Tulis alasan atau diagnosis singkat dari dokter..." 
                                  class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400 resize-none"></textarea>
                        @error('notes') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" wire:loading.attr="disabled" 
                            class="w-full bg-slate-950 hover:bg-slate-900 text-white py-4 rounded-2xl font-black text-sm transition-all cursor-pointer shadow-lg flex justify-center items-center gap-2">
                        <span wire:loading.remove wire:target="submitSickRequest">Kirim Pengajuan Izin Sakit</span>
                        <span wire:loading wire:target="submitSickRequest" class="flex items-center gap-1.5"><span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span> Mengirim Pengajuan...</span>
                    </button>
                    
                    <a href="/employee/attendance" class="block text-center text-slate-400 hover:text-slate-600 font-bold text-xs mt-2 transition-colors">Kembali</a>
                </form>
            @endif
        </div>
    </div>
</div>
