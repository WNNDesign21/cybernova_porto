{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- CLOCK SHIFT SELECTOR & LATE WARNING                        --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<!-- Shift Selector -->
<div class="p-4 bg-gradient-to-r from-amber-50 to-orange-50 border-2 border-amber-400 rounded-3xl shadow-sm">
    <div class="flex items-center gap-1.5 mb-2">
        <span class="text-sm">⏱️</span>
        <label class="block text-[10px] font-black text-amber-950 uppercase tracking-wider">Pilih Shift Kerja Anda (Wajib)</label>
    </div>
    <select wire:model.live="selectedShiftName" class="w-full bg-white border-2 border-amber-300 focus:border-amber-500 px-4 py-3 rounded-2xl text-xs font-black text-slate-800 outline-none cursor-pointer shadow-sm">
        <option value="">-- Pilih Shift --</option>
        @foreach($availableShifts as $name => $details)
            <option value="{{ $name }}">{{ $name }} ({{ $details['in'] }} - {{ $details['out'] }})</option>
        @endforeach
    </select>
    @error('selectedShiftName') <span class="text-red-600 text-[10px] font-black mt-2 block">⚠️ {{ $message }}</span> @enderror
</div>

<!-- Late Warning & Reason Form -->
@if($isLate)
    <div class="bg-amber-50 border border-amber-100 text-amber-900 rounded-3xl p-5 flex flex-col gap-3">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 bg-amber-500 text-white rounded-full flex items-center justify-center flex-shrink-0 shadow-md">⚠️</div>
            <div class="space-y-1 text-left">
                <h4 class="text-xs font-black text-amber-950">Terlambat Masuk Shift</h4>
                <p class="text-slate-500 font-semibold text-[10px] leading-relaxed">
                    Waktu presensi sudah melewati jam masuk shift yang Anda pilih. Tindakan ini memerlukan persetujuan Manager & Owner.
                </p>
            </div>
        </div>
        <div>
            <label class="block text-[10px] font-black text-amber-950 uppercase tracking-wider mb-2">Alasan Terlambat Masuk</label>
            <textarea wire:model="late_reason" rows="2" placeholder="Tulis alasan terlambat masuk (contoh: macet di jalan / ban bocor)..." 
                      class="w-full bg-white border border-amber-300 focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 px-3 py-2 rounded-xl text-xs font-semibold outline-none text-slate-800 resize-none"></textarea>
            @error('late_reason') <span class="text-red-600 text-[10px] font-bold mt-1 block">⚠️ {{ $message }}</span> @enderror
        </div>
    </div>
@endif
