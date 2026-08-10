{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- CLOCK SELFIE CAMERA PANEL                                 --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
@props(['type' => 'in'])

@if($requiresCamera)
<div class="space-y-3">
    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider">
        Live Selfie Kamera {{ $type === 'in' ? 'Masuk' : 'Pulang' }}
    </label>
    
    @if ($type === 'in')
        @if ($photo)
            <div class="relative rounded-3xl overflow-hidden border-2 border-emerald-500 shadow-lg">
                <img src="{{ $photo->temporaryUrl() }}" class="w-full object-cover filter brightness-105">
            </div>
            <button type="button" @click="$wire.set('photo', null); $wire.set('faceMatchResult', null); startCamera('clockInVideo')" class="w-full bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-500 py-3 rounded-2xl font-bold transition-all text-xs cursor-pointer">
                Ambil Ulang Foto
            </button>
        @else
            <div x-show="hasWebcam && !cameraActive" class="w-full">
                <button type="button" @click="if (!$wire.selectedShiftName) { alert('Mohon pilih Shift Kerja Anda terlebih dahulu!'); } else { startCamera('clockInVideo'); }" class="w-full h-48 bg-slate-50/50 hover:bg-slate-50 border-2 border-dashed border-slate-200 rounded-3xl flex flex-col justify-center items-center gap-3 cursor-pointer transition-colors">
                    <div class="w-12 h-12 bg-white rounded-full shadow-sm flex justify-center items-center text-blue-600 border border-slate-100">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path></svg>
                    </div>
                    <div class="text-center">
                        <div class="text-sm font-black text-slate-800">Aktifkan Kamera Selfie Masuk</div>
                    </div>
                </button>
            </div>

            <div x-show="hasWebcam && cameraActive" wire:ignore class="relative rounded-3xl overflow-hidden bg-slate-900 border border-slate-800 shadow-inner flex flex-col items-center justify-center min-h-[260px]">
                <video id="clockInVideo" autoplay playsinline class="w-full object-cover filter brightness-105" style="transform: scaleX(-1);"></video>
                <div class="absolute bottom-0 left-0 right-0 bg-slate-950/80 backdrop-blur-md border-t border-white/10 py-4 px-4 flex justify-center w-full" style="position: absolute; bottom: 0; left: 0; right: 0; background: rgba(9, 9, 11, 0.85); backdrop-filter: blur(12px); padding: 16px; display: flex; justify-content: center; z-index: 10; width: 100%;">
                    <button type="button" @click="capturePhoto('clockInVideo', 'photo')" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-6 py-3 rounded-2xl shadow-lg transition-all text-xs cursor-pointer flex items-center gap-2" style="background-color: #4f46e5; color: white; border: none; font-weight: 700; font-size: 13px; padding: 12px 24px; border-radius: 16px;">
                        📷 Ambil Foto Selfie
                    </button>
                </div>
            </div>
        @endif
        @error('photo') <span class="text-red-500 text-[10px] font-bold mt-2 block">{{ $message }}</span> @enderror
    @else
        @if ($clockOutPhoto)
            <div class="relative rounded-3xl overflow-hidden border-2 border-emerald-500 shadow-lg">
                <img src="{{ $clockOutPhoto->temporaryUrl() }}" class="w-full object-cover filter brightness-105">
            </div>
            <button type="button" @click="$wire.set('clockOutPhoto', null); $wire.set('faceMatchResult', null); startCamera('clockOutVideo')" class="w-full bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-500 py-3 rounded-2xl font-bold transition-all text-xs cursor-pointer">
                Ambil Ulang Foto
            </button>
        @else
            <div x-show="hasWebcam && !cameraActive" class="w-full">
                <button type="button" @click="startCamera('clockOutVideo')" class="w-full h-48 bg-slate-50/50 hover:bg-slate-50 border-2 border-dashed border-slate-200 rounded-3xl flex flex-col justify-center items-center gap-3 cursor-pointer transition-colors">
                    <div class="w-12 h-12 bg-white rounded-full shadow-sm flex justify-center items-center text-blue-600 border border-slate-100">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path></svg>
                    </div>
                    <div class="text-center">
                        <div class="text-sm font-black text-slate-800">Aktifkan Kamera Selfie Pulang</div>
                    </div>
                </button>
            </div>

            <div x-show="hasWebcam && cameraActive" wire:ignore class="relative rounded-3xl overflow-hidden bg-slate-900 border border-slate-800 shadow-inner flex flex-col items-center justify-center min-h-[260px]">
                <video id="clockOutVideo" autoplay playsinline class="w-full object-cover filter brightness-105" style="transform: scaleX(-1);"></video>
                <div class="absolute bottom-0 left-0 right-0 bg-slate-950/80 backdrop-blur-md border-t border-white/10 py-4 px-4 flex justify-center w-full" style="position: absolute; bottom: 0; left: 0; right: 0; background: rgba(9, 9, 11, 0.85); backdrop-filter: blur(12px); padding: 16px; display: flex; justify-content: center; z-index: 10; width: 100%;">
                    <button type="button" @click="capturePhoto('clockOutVideo', 'clockOutPhoto')" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-6 py-3 rounded-2xl shadow-lg transition-all text-xs cursor-pointer flex items-center gap-2" style="background-color: #4f46e5; color: white; border: none; font-weight: 700; font-size: 13px; padding: 12px 24px; border-radius: 16px;">
                        📷 Ambil Foto Selfie
                    </button>
                </div>
            </div>
        @endif
        @error('clockOutPhoto') <span class="text-red-500 text-[10px] font-bold mt-2 block">{{ $message }}</span> @enderror
    @endif
</div>
@endif
