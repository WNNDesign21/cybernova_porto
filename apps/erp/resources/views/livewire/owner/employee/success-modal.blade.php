    {{-- ===== SUCCESS CREDENTIAL POPUP ===== --}}
    @if($showSuccess && !empty($successData))
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto">
        <div class="bg-white w-full max-w-[460px] my-auto rounded-3xl shadow-xl shadow-slate-900/10 overflow-hidden">
            {{-- Header --}}
            <div class="bg-gradient-to-r from-emerald-500 to-teal-500 p-6 text-center text-white">
                <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-3 text-lg font-black shadow-inner">✓</div>
                <h2 class="text-sm font-black">Karyawan Berhasil Disimpan!</h2>
                <p class="text-[10px] text-white/90 font-bold mt-1">{{ $successData['name'] ?? '' }}</p>
            </div>
            {{-- Body --}}
            <div class="p-6 space-y-4">
                @if($contactOwnerAlert)
                    {{-- Alert: Direktur ditambah oleh non-Owner, password tidak ditampilkan --}}
                    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-center space-y-2">
                        <div class="text-2xl">🔒</div>
                        <p class="text-xs font-black text-amber-800">Password Tidak Ditampilkan</p>
                        <p class="text-[11px] font-semibold text-amber-700 leading-relaxed">
                            Akun <strong>Direktur</strong> telah dibuat. Password hanya bisa di-generate oleh <strong>Owner</strong>.<br>
                            Silakan hubungi Owner untuk melakukan <strong>Generate Ulang Password</strong> akun ini melalui menu <strong>Kelola User</strong>.
                        </p>
                    </div>
                    <div class="bg-slate-50 border border-slate-200/60 rounded-2xl overflow-hidden">
                        <div class="flex items-center p-4">
                            <div class="w-24 text-[9px] font-black text-slate-400 uppercase tracking-wider flex-shrink-0">Email</div>
                            <div class="text-xs font-black text-slate-800">{{ $successData['email'] ?? '' }}</div>
                        </div>
                    </div>
                @else
                    <p class="text-xs font-semibold text-slate-400 text-center leading-relaxed">
                        Berikut user dan password untuk login karyawan.<br>Simpan informasi ini dengan baik!
                    </p>
                    <div class="bg-slate-50 border border-slate-200/60 rounded-2xl overflow-hidden divide-y divide-slate-100">
                        <div class="flex items-center p-4">
                            <div class="w-24 text-[9px] font-black text-slate-400 uppercase tracking-wider flex-shrink-0">Email</div>
                            <div class="text-xs font-black text-slate-800">{{ $successData['email'] ?? '' }}</div>
                        </div>
                        <div class="flex items-center p-4">
                            <div class="w-24 text-[9px] font-black text-slate-400 uppercase tracking-wider flex-shrink-0">Password</div>
                            <div class="text-xs font-black text-blue-600 font-mono bg-blue-50 px-3 py-1.5 rounded-xl border border-blue-100 tracking-wider">{{ $successData['password'] ?? '' }}</div>
                        </div>
                    </div>
                    <div class="bg-amber-50 border border-amber-100 rounded-2xl p-3 text-[10px] text-amber-700 font-semibold flex gap-2 items-start leading-relaxed">
                        <span class="text-base leading-none">⚠️</span>
                        <span>Informasikan kredensial ini kepada karyawan dan minta mereka segera menggantinya setelah login pertama kali.</span>
                    </div>
                @endif

                <button wire:click="$set('showSuccess', false)" class="w-full bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 text-white py-3 rounded-2xl font-black text-xs transition-all shadow-md shadow-emerald-500/10 cursor-pointer">
                    Mengerti, Tutup
                </button>
            </div>
        </div>
    </div>
    @endif
