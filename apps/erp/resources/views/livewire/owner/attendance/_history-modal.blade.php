<!-- Modal 3: Riwayat Perubahan Absensi -->
@if($showHistoryModal)
<div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-[70] p-4 overflow-y-auto" x-data="{ show: true }" x-show="show" x-transition.opacity>
    <div class="fixed inset-0" wire:click="closeHistoryModal"></div>
    <div class="relative bg-white rounded-3xl w-full max-w-[650px] shadow-2xl border border-slate-100 overflow-hidden flex flex-col my-auto z-10 animate-in fade-in-50 zoom-in-95 duration-200">
        <!-- Header -->
        <div class="bg-slate-50 px-6 py-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <span class="text-[9px] font-black text-indigo-600 uppercase tracking-widest bg-indigo-50 px-2 py-1 rounded-md border border-indigo-100 mb-2 inline-block">
                    Riwayat Perubahan Absensi
                </span>
                <h2 class="text-sm font-black text-slate-800 tracking-tight">Menyimpan Maksimal 3 Versi Terakhir</h2>
            </div>
            <button type="button" wire:click="closeHistoryModal" class="p-1.5 hover:bg-slate-100 text-slate-400 hover:text-slate-600 rounded-xl transition-colors cursor-pointer outline-none">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <!-- Body -->
        <div class="p-6 overflow-y-auto max-h-[60vh] space-y-4">
            @if(empty($attendanceHistories))
                <div class="text-center py-8 text-slate-400 font-bold text-xs">
                    Belum ada riwayat perubahan yang tercatat pada data absensi ini.
                </div>
            @else
                <div class="relative border-l-2 border-slate-100 pl-4 ml-3 space-y-6 text-xs">
                    @foreach($attendanceHistories as $index => $history)
                        <div class="relative">
                            <!-- Bullet marker -->
                            <div class="absolute -left-[25px] mt-1.5 w-3 h-3 rounded-full bg-indigo-600 border-2 border-white ring-4 ring-indigo-50"></div>
                            
                            <div class="bg-slate-50 p-4 rounded-2xl border border-slate-100 space-y-3">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <span class="text-[10px] font-black text-indigo-600 uppercase">Versi {{ $history['version_number'] }}</span>
                                        <span class="text-slate-400 font-semibold mx-1.5">•</span>
                                        <span class="text-slate-500 font-bold">{{ \Carbon\Carbon::parse($history['created_at'])->translatedFormat('d M Y, H:i') }}</span>
                                    </div>
                                    @if(auth()->user()->isOwner())
                                        <button type="button" 
                                                wire:click="restoreVersion({{ $history['id'] }})"
                                                wire:confirm="Yakin ingin memulihkan absensi ke versi {{ $history['version_number'] }}? Data aktif saat ini akan dicadangkan secara otomatis."
                                                class="bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-black px-3 py-1 rounded-xl transition-all shadow-md shadow-indigo-600/10 cursor-pointer outline-none border-none">
                                            Puluhkan Versi Ini
                                        </button>
                                    @endif
                                </div>

                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-white p-3 rounded-xl border border-slate-150 text-[10px] font-bold text-slate-650">
                                    <div>
                                        <span class="text-slate-400 block mb-0.5 uppercase tracking-wider">Status</span>
                                        <span class="text-slate-800 uppercase">{{ $history['status'] }} ({{ $history['approval_status'] }})</span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400 block mb-0.5 uppercase tracking-wider">Shift</span>
                                        <span class="text-slate-800">{{ $history['shift_name'] ?: 'Tanpa Shift' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400 block mb-0.5 uppercase tracking-wider">Jam Masuk</span>
                                        <span class="text-slate-800">{{ $history['clock_in'] ? \Carbon\Carbon::parse($history['clock_in'])->setTimezone('Asia/Jakarta')->format('H:i') : '-' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400 block mb-0.5 uppercase tracking-wider">Jam Keluar</span>
                                        <span class="text-slate-800">{{ $history['clock_out'] ? \Carbon\Carbon::parse($history['clock_out'])->setTimezone('Asia/Jakarta')->format('H:i') : '-' }}</span>
                                    </div>
                                </div>

                                <div class="text-[11px] font-semibold text-slate-700 space-y-1">
                                    <div><span class="text-slate-400 font-bold uppercase text-[9px] block">Alasan Perubahan:</span> <span class="bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded-md font-bold text-[10px]">{{ $history['change_reason'] }}</span></div>
                                    @if(isset($history['changer']['name']))
                                        <div><span class="text-slate-400 font-bold uppercase text-[9px]">Diubah Oleh:</span> {{ $history['changer']['name'] }} ({{ $history['changer']['role'] ?? 'System' }})</div>
                                    @endif
                                    @if($history['notes'])
                                        <div><span class="text-slate-400 font-bold uppercase text-[9px] block">Catatan Tambahan:</span> <span class="italic text-slate-500">"{{ $history['notes'] }}"</span></div>
                                    @endif
                                </div>

                                <!-- Lampiran / Foto di History -->
                                @php
                                    $proofList = \App\Livewire\Owner\AttendanceRecap::parseProofFiles($history['proof_img'] ?? null);
                                @endphp
                                @if($history['photo_path'] || $history['clock_out_photo_path'] || !empty($proofList))
                                    <div class="border-t border-slate-200/60 pt-2.5 mt-1.5">
                                        <span class="block text-[9px] font-bold text-slate-400 uppercase mb-1.5">📁 Lampiran Berkas Versi Ini:</span>
                                        <div class="flex flex-wrap gap-2">
                                            @if($history['photo_path'])
                                                <a href="{{ \Storage::url($history['photo_path']) }}" target="_blank" class="flex items-center gap-1.5 bg-white border border-slate-200 px-2 py-1 rounded-xl text-[9px] font-bold text-slate-600 hover:bg-slate-50">
                                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Foto Masuk
                                                </a>
                                            @endif
                                            @if($history['clock_out_photo_path'])
                                                <a href="{{ \Storage::url($history['clock_out_photo_path']) }}" target="_blank" class="flex items-center gap-1.5 bg-white border border-slate-200 px-2 py-1 rounded-xl text-[9px] font-bold text-slate-600 hover:bg-slate-50">
                                                    <span class="w-2 h-2 rounded-full bg-blue-500"></span> Foto Keluar
                                                </a>
                                            @endif
                                            @foreach($proofList as $idx => $p)
                                                <a href="{{ \Storage::url($p) }}" target="_blank" class="flex items-center gap-1.5 bg-white border border-slate-200 px-2 py-1 rounded-xl text-[9px] font-bold text-slate-600 hover:bg-slate-50">
                                                    <span class="w-2 h-2 rounded-full bg-purple-500"></span> Bukti {{ $idx+1 }}
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Footer -->
        <div class="bg-slate-50 px-6 py-4 border-t border-slate-100 flex justify-end">
            <button type="button" wire:click="closeHistoryModal" class="px-5 py-2.5 rounded-2xl border border-slate-200 text-slate-600 hover:bg-slate-100 text-xs font-black transition-colors cursor-pointer outline-none">
                Tutup
            </button>
        </div>
    </div>
</div>
@endif
