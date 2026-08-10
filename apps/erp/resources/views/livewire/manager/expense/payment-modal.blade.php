    <!-- Payment Upload & Text Modal -->
    @if($showPaymentModal)
    <div class="fixed inset-0 z-[60] overflow-y-auto flex items-start sm:items-center justify-center p-4" x-data="{
        compressAndUpload(event) {
            const file = event.target.files[0];
            if (!file) return;

            // Jika bukan image (misal PDF), langsung upload biasa
            if (!file.type.startsWith('image/')) {
                @this.upload('paymentProof', file);
                return;
            }

            // Kompresi Gambar
            const reader = new FileReader();
            reader.readAsDataURL(file);
            reader.onload = (e) => {
                const img = new Image();
                img.src = e.target.result;
                img.onload = () => {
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

                    const canvas = document.createElement('canvas');
                    canvas.width = width;
                    canvas.height = height;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, width, height);

                    canvas.toBlob((blob) => {
                        if (!blob) {
                            @this.upload('paymentProof', file);
                            return;
                        }
                        
                        const compressedFile = new File([blob], file.name || 'payment_proof.jpg', {
                            type: 'image/jpeg',
                            lastModified: Date.now()
                        });

                        @this.upload('paymentProof', compressedFile);
                        event.target.value = '';
                    }, 'image/jpeg', 0.80); // Kompresi kualitas ke 80%
                };
            };
        }
    }">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-950/45 backdrop-blur-sm transition-opacity animate-in fade-in duration-200" wire:click="$set('showPaymentModal', false)"></div>

        <!-- Modal Wrapper -->
        <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-md my-auto overflow-hidden flex flex-col transform transition-all animate-in fade-in zoom-in-95 duration-200">
            <!-- Header -->
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-black text-slate-800 tracking-tight">Proses Pembayaran</h3>
                    <p class="text-xs font-bold text-slate-400 mt-0.5">Selesaikan alur pembayaran bertahap.</p>
                </div>
                <button type="button" wire:click="$set('showPaymentModal', false)" class="text-slate-400 hover:text-slate-600 bg-slate-50 hover:bg-slate-100 p-2 rounded-xl transition-all cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Body -->
            <div class="p-6 space-y-4">
                @php $exp = \App\Models\Expense::find($selectedExpenseId); @endphp
                @if($exp && $exp->is_rollback && $exp->rollback_notes)
                    <div class="bg-red-50 border border-red-200 rounded-2xl p-4 flex items-start gap-3">
                        <span class="text-red-500 text-base shrink-0">🚨</span>
                        <div>
                            <h4 class="text-[10px] font-black text-red-800 uppercase tracking-wider">Catatan Rollback Owner</h4>
                            <p class="text-[11px] font-semibold text-red-700 mt-0.5">"{{ $exp->rollback_notes }}"</p>
                        </div>
                    </div>
                @endif

                @if($paymentStep === 1)
                    <!-- Step 1: Select Payment Method -->
                    <div class="space-y-3">
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest">Pilih Metode Pembayaran</label>
                        <div class="grid grid-cols-1 gap-2.5">
                            <button type="button" wire:click="selectPaymentMethod('kas_beban')"
                                    class="w-full text-left p-3.5 rounded-2xl border border-slate-200 hover:border-emerald-500 hover:bg-emerald-50/20 font-bold text-xs text-slate-700 transition-all flex items-center justify-between cursor-pointer">
                                <span>💵 Kas Beban Perusahaan</span>
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </button>
                            
                            @foreach(['bca' => 'Kas Bank BCA', 'mandiri' => 'Kas Bank Mandiri', 'bni' => 'Kas Bank BNI'] as $key => $label)
                                <button type="button" wire:click="selectPaymentMethod('{{ $key }}')"
                                        class="w-full text-left p-3.5 rounded-2xl border border-slate-200 hover:border-blue-500 hover:bg-blue-50/20 font-bold text-xs text-slate-700 transition-all flex items-center justify-between cursor-pointer">
                                    <span>🏦 {{ $label }}</span>
                                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @else
                    <!-- Step 2: Processing Selected Method -->
                    <div class="space-y-5">
                        <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 flex items-center justify-between">
                            <div>
                                <div class="text-[9px] font-black text-slate-400 uppercase">Metode Dipilih</div>
                                <div class="text-xs font-bold text-slate-800">
                                    {{ $paymentMethod === 'kas_beban' ? 'Kas Beban Perusahaan' : 'Kas Bank ' . strtoupper($paymentMethod) }}
                                </div>
                            </div>
                            <button type="button" wire:click="$set('paymentStep', 1)" class="text-[10px] font-black text-blue-600 hover:underline bg-white px-2 py-1 rounded-md border border-slate-200">
                                Ubah
                            </button>
                        </div>

                        <!-- KAS BEBAN FLOW -->
                        @if($paymentMethod === 'kas_beban')
                            <!-- Step 1.1: Kirim WA ke Saldo -->
                            <div class="p-4 rounded-2xl border {{ $waKirimSent ? 'border-emerald-200 bg-emerald-50/10' : 'border-slate-200' }} space-y-3">
                                <div class="flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold {{ $waKirimSent ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-600' }}">1</span>
                                    <span class="text-xs font-bold text-slate-700">Kirim WA ke Admin Saldo</span>
                                </div>
                                <div class="flex gap-2 pl-7">
                                    @php $exp = \App\Models\Expense::find($selectedExpenseId); @endphp
                                    <a href="{{ $exp ? $exp->whatsapp_kirim_url : '#' }}" target="_blank"
                                       class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-600 rounded-xl text-[10px] font-black border border-emerald-100 flex items-center gap-1 transition-all cursor-pointer">
                                        📲 Buka WhatsApp
                                    </a>
                                    @if(!$waKirimSent)
                                        <button type="button" wire:click="confirmWaKirim"
                                                class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-[10px] font-black transition-all cursor-pointer">
                                            Sudah Kirim
                                        </button>
                                    @else
                                        <span class="text-[10px] font-bold text-emerald-600 flex items-center gap-1">
                                            ✓ Terkonfirmasi
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Step 1.2: Upload Bukti & Catatan -->
                            <div class="p-4 rounded-2xl border {{ $paymentNotes ? 'border-emerald-200 bg-emerald-50/10' : 'border-slate-200' }} space-y-3">
                                <div class="flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold {{ $paymentNotes ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-600' }}">2</span>
                                    <span class="text-xs font-bold text-slate-700">Lampirkan Bukti & Catatan</span>
                                </div>
                                <div class="pl-7 space-y-2.5">
                                    <div class="space-y-2">
                                        <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Bukti Gambar / PDF (Opsional)</label>
                                        
                                        <!-- Preview Section -->
                                        @if($paymentProof)
                                            <div class="relative w-24 h-24 rounded-xl border border-slate-200 bg-slate-50 overflow-hidden flex items-center justify-center group">
                                                @if(in_array(strtolower($paymentProof->getClientOriginalExtension()), ['jpg','jpeg','png','webp']))
                                                    <img src="{{ $paymentProof->temporaryUrl() }}" class="w-full h-full object-cover">
                                                @else
                                                    <!-- PDF Preview Icon -->
                                                    <div class="flex flex-col items-center text-center p-1">
                                                        <svg class="w-8 h-8 text-red-500" fill="currentColor" viewBox="0 0 20 20"><path d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z"></path></svg>
                                                        <span class="text-[8px] font-bold truncate max-w-full px-1 text-slate-500 mt-1">{{ $paymentProof->getClientOriginalName() }}</span>
                                                    </div>
                                                @endif
                                                <button type="button" wire:click="$set('paymentProof', null)" class="absolute top-1 right-1 bg-red-500 hover:bg-red-600 text-white p-1 rounded-full shadow transition-all opacity-0 group-hover:opacity-100">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                </button>
                                            </div>
                                        @endif

                                        <div class="flex items-center gap-2">
                                            <label for="paymentProofKasBeban" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white rounded-xl text-[10px] font-black cursor-pointer transition-all">
                                                📎 {{ $paymentProof ? 'Ubah File' : 'Pilih File' }}
                                            </label>
                                            <input id="paymentProofKasBeban" type="file" @change="compressAndUpload" class="hidden" accept="image/*,application/pdf">
                                            <div wire:loading wire:target="paymentProof" class="text-[10px] font-bold text-blue-600">Mengunggah...</div>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Catatan Pembayaran (Wajib)</label>
                                        <textarea wire:model.live="paymentNotes" placeholder="Contoh: Selesai di-transfer oleh kasir..." rows="2"
                                                  class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 p-2.5 rounded-xl text-xs font-semibold outline-none transition-all text-slate-800 placeholder-slate-400"></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- Step 1.3: Kirim WA Konfirmasi ke Karyawan -->
                            <div class="p-4 rounded-2xl border {{ $waKonfirmasiSent ? 'border-emerald-200 bg-emerald-50/10' : 'border-slate-200' }} space-y-3">
                                <div class="flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold {{ $waKonfirmasiSent ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-600' }}">3</span>
                                    <span class="text-xs font-bold text-slate-700">Kirim Konfirmasi WA ke Karyawan</span>
                                </div>
                                <div class="flex gap-2 pl-7">
                                    @php $exp = \App\Models\Expense::find($selectedExpenseId); @endphp
                                    <a href="{{ $exp ? $exp->whatsapp_konfirmasi_url : '#' }}" target="_blank"
                                       class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-600 rounded-xl text-[10px] font-black border border-blue-100 flex items-center gap-1 transition-all cursor-pointer">
                                        📲 Buka WA Konfirmasi
                                    </a>
                                    @if(!$waKonfirmasiSent)
                                        <button type="button" wire:click="confirmWaKonfirmasi"
                                                class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-[10px] font-black transition-all cursor-pointer">
                                            Sudah Kirim
                                        </button>
                                    @else
                                        <span class="text-[10px] font-bold text-emerald-600 flex items-center gap-1">
                                            ✓ Terkonfirmasi
                                        </span>
                                    @endif
                                </div>
                            </div>

                        <!-- BANK TRANSFER FLOW -->
                        @else
                            <!-- Step 2.1: Upload Bukti Transfer & Catatan -->
                            <div class="p-4 rounded-2xl border {{ ($paymentProof && $paymentNotes) ? 'border-emerald-200 bg-emerald-50/10' : 'border-slate-200' }} space-y-3">
                                <div class="flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold {{ ($paymentProof && $paymentNotes) ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-600' }}">1</span>
                                    <span class="text-xs font-bold text-slate-700">Lampirkan Bukti Transfer & Catatan</span>
                                </div>
                                <div class="pl-7 space-y-2.5">
                                    <div class="space-y-2">
                                        <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Bukti Transfer (Wajib: JPG, PNG, PDF)</label>
                                        
                                        <!-- Preview Section -->
                                        <!-- Preview Section -->
                                        @if($paymentProof)
                                            <div class="relative w-24 h-24 rounded-xl border border-slate-200 bg-slate-50 overflow-hidden flex items-center justify-center group">
                                                @if(in_array(strtolower($paymentProof->getClientOriginalExtension()), ['jpg','jpeg','png','webp']))
                                                    <img src="{{ $paymentProof->temporaryUrl() }}" class="w-full h-full object-cover">
                                                @else
                                                    <!-- PDF Preview Icon -->
                                                    <div class="flex flex-col items-center text-center p-1">
                                                        <svg class="w-8 h-8 text-red-500" fill="currentColor" viewBox="0 0 20 20"><path d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z"></path></svg>
                                                        <span class="text-[8px] font-bold truncate max-w-full px-1 text-slate-500 mt-1">{{ $paymentProof->getClientOriginalName() }}</span>
                                                    </div>
                                                @endif
                                                <button type="button" wire:click="$set('paymentProof', null)" class="absolute top-1 right-1 bg-red-500 hover:bg-red-600 text-white p-1 rounded-full shadow transition-all opacity-0 group-hover:opacity-100">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"></path></svg>
                                                </button>
                                            </div>
                                        @endif

                                        <div class="flex items-center gap-2">
                                            <label for="paymentProofBank" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white rounded-xl text-[10px] font-black cursor-pointer transition-all">
                                                📎 {{ $paymentProof ? 'Ubah File' : 'Pilih File' }}
                                            </label>
                                            <input id="paymentProofBank" type="file" @change="compressAndUpload" class="hidden" accept="image/*,application/pdf">
                                            <div wire:loading wire:target="paymentProof" class="text-[10px] font-bold text-blue-600">Mengunggah...</div>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[9px] font-bold text-slate-400 uppercase mb-1">Catatan Pembayaran (Wajib)</label>
                                        <textarea wire:model.live="paymentNotes" placeholder="Contoh: Selesai di-transfer via M-Banking..." rows="2"
                                                  class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 p-2.5 rounded-xl text-xs font-semibold outline-none transition-all text-slate-800 placeholder-slate-400"></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- Step 2.2: Kirim WA Konfirmasi ke Karyawan -->
                            <div class="p-4 rounded-2xl border {{ $waKonfirmasiSent ? 'border-emerald-200 bg-emerald-50/10' : 'border-slate-200' }} space-y-3">
                                <div class="flex items-center gap-2">
                                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold {{ $waKonfirmasiSent ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-600' }}">2</span>
                                    <span class="text-xs font-bold text-slate-700">Kirim Konfirmasi WA ke Karyawan</span>
                                </div>
                                <div class="flex gap-2 pl-7">
                                    @php $exp = \App\Models\Expense::find($selectedExpenseId); @endphp
                                    <a href="{{ $exp ? $exp->whatsapp_konfirmasi_url : '#' }}" target="_blank"
                                       class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-600 rounded-xl text-[10px] font-black border border-blue-100 flex items-center gap-1 transition-all cursor-pointer">
                                        📲 Buka WA Konfirmasi
                                    </a>
                                    @if(!$waKonfirmasiSent)
                                        <button type="button" wire:click="confirmWaKonfirmasi"
                                                class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-[10px] font-black transition-all cursor-pointer">
                                            Sudah Kirim
                                        </button>
                                    @else
                                        <span class="text-[10px] font-bold text-emerald-600 flex items-center gap-1">
                                            ✓ Terkonfirmasi
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                @error('paymentProof') 
                    <span class="text-xs text-red-500 font-bold block mt-1">{{ $message }}</span> 
                @enderror
                @error('paymentNotes') 
                    <span class="text-xs text-red-500 font-bold block mt-1">{{ $message }}</span> 
                @enderror
            </div>

            <!-- Footer -->
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex items-center justify-end gap-2">
                <button type="button" wire:click="$set('showPaymentModal', false)"
                        class="px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold transition-all cursor-pointer">
                    Batal
                </button>
                @if($paymentStep === 2)
                    @php
                        // Konfirmasi WA Karyawan wajib untuk semua.
                        // WA Kirim Admin Saldo wajib hanya jika metodenya 'kas_beban'.
                        $waCondition = ($paymentMethod === 'kas_beban' ? ($waKirimSent && $waKonfirmasiSent) : $waKonfirmasiSent);
                        
                        // Lampiran file ATAU catatan pembayaran (minimal salah satu harus ada)
                        $hasFileOrNotes = ($paymentProof || $existingPaymentProof || !empty(trim($paymentNotes)));
                        
                        $canSubmit = $waCondition && $hasFileOrNotes;
                    @endphp
                    <button type="button" wire:click="submitPayment" wire:loading.attr="disabled"
                            @if(!$canSubmit) disabled @endif
                            class="px-5 py-2 rounded-xl text-xs font-black transition-all cursor-pointer shadow-md {{ $canSubmit ? 'bg-emerald-500 hover:bg-emerald-600 text-white shadow-emerald-500/10' : 'bg-slate-200 text-slate-400 cursor-not-allowed shadow-none' }}">
                        Simpan & Kirim
                    </button>
                @endif
            </div>
        </div>
    </div>
    @endif
