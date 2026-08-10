{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- OVERTIME CONFIRMATION & FACE COMPARING MODALS               --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<!-- Overtime Confirmation Modal -->
@if($showOvertimeConfirmModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4" style="position: fixed; inset: 0; z-index: 50; display: flex; align-items: center; justify-content: center; padding: 16px;">
        <div class="fixed inset-0 bg-slate-950/40 backdrop-blur-sm" style="position: fixed; inset: 0; background-color: rgba(2, 6, 23, 0.45); backdrop-filter: blur(4px);"></div>
        <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-[420px] overflow-hidden transform transition-all z-10 p-6 space-y-5" style="position: relative; background-color: white; border-radius: 24px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border: 1px solid #f1f5f9; width: 100%; padding: 24px; z-index: 10;">
            <div class="text-center space-y-2">
                <span class="text-3xl">⏱️</span>
                <h3 class="text-sm font-black text-slate-900">Konfirmasi Pengajuan Lembur</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Anda telah bekerja lebih lama dari jam shift. Batas lembur maksimal Anda adalah **{{ $allowedOvertime }} jam**. Apakah Anda ingin mengajukan lembur?
                </p>
            </div>
            
            @if($isOvertimeRequested)
                <div class="space-y-4">
                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">Jam Lembur Diajukan</label>
                            <span class="text-[10px] font-black text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-lg border border-indigo-100">Maks. {{ number_format($allowedOvertime, 1) }} jam</span>
                        </div>
                        <input type="number" step="0.1" min="0.1" max="{{ $allowedOvertime }}" wire:model="overtimeHours" placeholder="Masukkan jam lembur (Contoh: 1.5)" class="w-full bg-slate-50 border border-slate-200 p-2.5 rounded-xl text-xs font-bold outline-none focus:bg-white focus:border-indigo-500 transition-all">
                        @error('overtimeHours') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Aktivitas / Kegiatan Lembur</label>
                        <textarea wire:model="overtimeNotes" rows="3" placeholder="Tulis aktivitas yang dikerjakan selama jam lembur..." class="w-full bg-slate-50 border border-slate-200 p-3 rounded-xl text-xs outline-none resize-none"></textarea>
                        @error('overtimeNotes') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>
            @endif

            <div class="flex gap-2">
                @if(!$isOvertimeRequested)
                    <button type="button" wire:click="selectOvertimeOption('yes')" class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white py-3 rounded-2xl font-black text-xs cursor-pointer shadow-md">Ya, Ajukan Lembur</button>
                    <button type="button" wire:click="selectOvertimeOption('no')" class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-600 py-3 rounded-2xl font-bold text-xs cursor-pointer">Tidak, Pulang Normal</button>
                @else
                    <button type="button" wire:click="submitClockOut" class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white py-3 rounded-2xl font-black text-xs cursor-pointer shadow-md">Kirim Pengajuan Lembur & Pulang</button>
                    <button type="button" wire:click="$set('isOvertimeRequested', false)" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-4 py-3 rounded-2xl font-bold text-xs cursor-pointer">Batal</button>
                @endif
            </div>
        </div>
    </div>
@endif

<!-- Face Matching Success Modal -->
<div x-show="showFaceSuccess" x-transition.opacity wire:ignore class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display: none; position: fixed; inset: 0; z-index: 50; align-items: center; justify-content: center; padding: 16px;">
    <div class="fixed inset-0 bg-slate-950/40 backdrop-blur-sm" @click="showFaceSuccess = false"></div>
    <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-[360px] p-6 text-center space-y-4 transform transition-all z-10">
        <div class="w-16 h-16 bg-emerald-500 text-white rounded-full flex items-center justify-center mx-auto shadow-lg shadow-emerald-500/20 text-2xl">
            ✓
        </div>
        <h3 class="text-sm font-black text-slate-900">Wajah Cocok!</h3>
        <p class="text-xs text-slate-500 leading-relaxed" x-text="faceMessage"></p>
        <button type="button" @click="showFaceSuccess = false" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white py-2.5 rounded-xl font-bold text-xs cursor-pointer transition-all">
            Lanjutkan Absensi
        </button>
    </div>
</div>

<!-- Face Matching Failure Modal -->
<div x-show="showFaceError" x-transition.opacity wire:ignore class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display: none; position: fixed; inset: 0; z-index: 50; align-items: center; justify-content: center; padding: 16px;">
    <div class="fixed inset-0 bg-slate-950/40 backdrop-blur-sm" @click="showFaceError = false; if ($wire.activeTab === 'clock_in') { $wire.set('photo', null); $wire.set('faceMatchResult', null); startCamera('clockInVideo'); } else { $wire.set('clockOutPhoto', null); $wire.set('faceMatchResult', null); startCamera('clockOutVideo'); }"></div>
    <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-[360px] p-6 text-center space-y-4 transform transition-all z-10">
        <div class="w-16 h-16 bg-red-500 text-white rounded-full flex items-center justify-center mx-auto shadow-lg shadow-red-500/20 text-2xl">
            ✕
        </div>
        <h3 class="text-sm font-black text-slate-900">Wajah Tidak Cocok!</h3>
        <p class="text-xs text-slate-500 leading-relaxed" x-text="faceMessage"></p>
        <button type="button" @click="showFaceError = false; if ($wire.activeTab === 'clock_in') { $wire.set('photo', null); $wire.set('faceMatchResult', null); startCamera('clockInVideo'); } else { $wire.set('clockOutPhoto', null); $wire.set('faceMatchResult', null); startCamera('clockOutVideo'); }" class="w-full bg-red-600 hover:bg-red-700 text-white py-2.5 rounded-xl font-bold text-xs cursor-pointer transition-all">
            Coba Ambil Ulang Foto
        </button>
    </div>
</div>

<!-- Face Matching Checking Loading Overlay -->
<div x-show="faceMatchChecking" x-transition.opacity wire:ignore class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display: none; position: fixed; inset: 0; z-index: 50; align-items: center; justify-content: center; padding: 16px;">
    <div class="fixed inset-0 bg-slate-950/40 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-[360px] p-6 text-center space-y-4 transform transition-all z-10">
        <div class="w-12 h-12 border-4 border-indigo-600 border-t-transparent rounded-full animate-spin mx-auto"></div>
        <h3 class="text-sm font-black text-slate-900" x-text="faceCheckingTitle">Menganalisis Wajah...</h3>
        <p class="text-xs text-slate-500 leading-relaxed" x-text="faceCheckingDesc">Sistem sedang memverifikasi kemiripan selfie Anda dengan foto profil.</p>
    </div>
</div>
