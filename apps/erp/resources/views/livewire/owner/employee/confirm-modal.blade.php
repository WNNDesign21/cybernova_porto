    {{-- ===== MODAL KONFIRMASI STATUS (NONAKTIFKAN/AKTIFKAN) ===== --}}
    @if($showConfirmModal)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 p-4 overflow-y-auto" x-transition.opacity>
        <div class="absolute inset-0" wire:click="$set('showConfirmModal', false)"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-[440px] my-auto shadow-xl shadow-slate-900/10 overflow-hidden">
            <div class="p-6 text-center">
                @if($confirmingEmployeeStatus)
                    {{-- Deactivate Warning Visual --}}
                    <div class="w-16 h-16 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    </div>
                    <h3 class="text-base font-black text-slate-900">Nonaktifkan Karyawan?</h3>
                    <p class="text-xs font-semibold text-slate-500 leading-relaxed my-3">Apakah Anda yakin ingin menonaktifkan <strong class="text-slate-800">{{ $confirmingEmployeeName }}</strong>? Setelah dinonaktifkan, akun user yang bersangkutan juga akan dinonaktifkan dan tidak akan bisa login kembali ke sistem.</p>
                @else
                    {{-- Activate Confirmation Visual --}}
                    <div class="w-16 h-16 bg-emerald-50 text-emerald-500 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <h3 class="text-base font-black text-slate-900">Aktifkan Kembali Karyawan?</h3>
                    <p class="text-xs font-semibold text-slate-500 leading-relaxed my-3">Apakah Anda yakin ingin mengaktifkan kembali <strong class="text-slate-800">{{ $confirmingEmployeeName }}</strong>? Akun user yang bersangkutan akan dapat kembali login ke dalam sistem.</p>
                @endif
            </div>
            
            <div class="p-4 bg-slate-50 border-t border-slate-100 flex gap-3 justify-end">
                <button type="button" wire:click="$set('showConfirmModal', false)" class="flex-1 bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 py-3 rounded-2xl text-xs font-bold transition-all cursor-pointer">
                    Batal
                </button>
                <button type="button" wire:click="toggleStatus" class="flex-1 text-white py-3 rounded-2xl text-xs font-black transition-all shadow-lg cursor-pointer {{ $confirmingEmployeeStatus ? 'bg-gradient-to-r from-red-500 to-rose-500 hover:from-red-600 hover:to-rose-600 shadow-red-500/10' : 'bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 shadow-emerald-500/10' }}">
                    <span wire:loading.remove wire:target="toggleStatus">Ya, Konfirmasi</span>
                    <span wire:loading wire:target="toggleStatus" class="flex items-center justify-center gap-1.5">
                        <span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span> Proses...
                    </span>
                </button>
            </div>
        </div>
    </div>
    @endif
