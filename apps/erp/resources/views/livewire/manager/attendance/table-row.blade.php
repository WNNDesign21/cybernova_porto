{{-- ═══════════════════════════════════════════════════════════ --}}
{{-- MANAGER ATTENDANCE CARD ROW                                 --}}
{{-- ═══════════════════════════════════════════════════════════ --}}
<div class="border border-slate-200/60 rounded-3xl overflow-hidden bg-slate-50 flex flex-col relative shadow-sm">
    <!-- Checkbox Overlay -->
    @if($activeTab !== 'history' && $isAuthorized)
    <div class="absolute top-4 left-4 z-20 bg-white/90 backdrop-blur-md p-1.5 rounded-xl border border-slate-200/80 shadow-sm flex items-center justify-center">
        <input type="checkbox" wire:model.live="selectedIds" value="{{ $attendance->id }}" class="w-4 h-4 text-blue-600 border-slate-350 rounded focus:ring-blue-500 cursor-pointer">
    </div>
    @endif

    <!-- Media Section -->
    <div wire:click="openDetail({{ $attendance->id }})" class="h-[200px] bg-slate-200 relative overflow-hidden flex cursor-pointer hover:opacity-95 transition-opacity">
        @php
            $cardFiles = [];
            if ($attendance->photo_path) {
                $cardFiles[] = ['path' => $attendance->photo_path, 'label' => 'Masuk', 'is_pdf' => false];
            }
            if ($attendance->clock_out_photo_path) {
                $cardFiles[] = ['path' => $attendance->clock_out_photo_path, 'label' => 'Pulang', 'is_pdf' => false];
            }
            foreach ($attendance->proof_files as $file) {
                $isPdf = str_ends_with(strtolower($file), '.pdf');
                $cardFiles[] = ['path' => $file, 'label' => 'Bukti', 'is_pdf' => $isPdf];
            }
        @endphp

        @if(count($cardFiles) === 0)
            <div class="w-full h-full bg-slate-100 flex flex-col items-center justify-center text-slate-400 gap-2">
                <svg class="w-8 h-8 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                <span class="text-[10px] font-bold">Tidak ada media/lampiran</span>
            </div>
        @elseif(count($cardFiles) === 1)
            @php $item = $cardFiles[0]; @endphp
            @if($item['is_pdf'])
                <div class="w-full h-full flex flex-col items-center justify-center gap-2 bg-red-50 text-red-700 font-bold p-4 text-center">
                    <svg class="w-8 h-8 text-red-500 stroke-[1.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m.75 12l3 3m0 0l3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"></path></svg>
                    <span class="text-[10px]">{{ $item['label'] }} (PDF ↗)</span>
                </div>
            @else
                <div class="w-full h-full relative">
                    <img src="{{ asset('storage/' . $item['path']) }}" class="w-full h-full object-cover" alt="{{ $item['label'] }}">
                    <div class="absolute bottom-2 left-2 bg-slate-950/65 text-white px-2 py-0.5 rounded text-[8px] font-bold">{{ $item['label'] }}</div>
                </div>
            @endif
        @elseif(count($cardFiles) === 2)
            <div class="w-full h-full flex">
                @foreach($cardFiles as $idx => $item)
                    <div class="w-1/2 h-full relative {{ $idx === 0 ? 'border-r border-slate-300' : '' }}">
                        @if($item['is_pdf'])
                            <div class="w-full h-full flex flex-col items-center justify-center gap-1 bg-red-50 text-red-700 font-bold p-2 text-center">
                                <svg class="w-6 h-6 text-red-500 stroke-[1.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m.75 12l3 3m0 0l3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"></path></svg>
                                <span class="text-[8px]">{{ $item['label'] }} (PDF)</span>
                            </div>
                        @else
                            <img src="{{ asset('storage/' . $item['path']) }}" class="w-full h-full object-cover" alt="{{ $item['label'] }}">
                            <div class="absolute bottom-2 left-2 bg-slate-950/65 text-white px-2 py-0.5 rounded text-[8px] font-bold">{{ $item['label'] }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="w-full h-full grid grid-cols-2 gap-1 p-1 bg-slate-200">
                @foreach(array_slice($cardFiles, 0, 4) as $item)
                    <div class="relative rounded overflow-hidden bg-white flex items-center justify-center border border-slate-100">
                        @if($item['is_pdf'])
                            <div class="w-full h-full flex flex-col items-center justify-center p-1 text-[9px] font-black text-red-650 bg-red-50/20">
                                <svg class="w-4 h-4 text-red-550 stroke-[1.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m.75 12l3 3m0 0l3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"></path></svg>
                                <span class="text-[7px]">{{ $item['label'] }}</span>
                            </div>
                        @else
                            <img src="{{ asset('storage/' . $item['path']) }}" class="w-full h-full object-cover">
                            <div class="absolute bottom-1 left-1 bg-slate-950/65 text-white px-1 py-0.5 rounded text-[7px] font-bold">{{ $item['label'] }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @php
            $badgeColor = match($attendance->status) {
                'present' => 'bg-slate-950/70',
                'forgot' => 'bg-amber-950/70',
                'sick' => 'bg-red-950/70',
                'leave' => 'bg-indigo-950/70',
                'dayoff' => 'bg-sky-950/70',
                default => 'bg-slate-950/70',
            };
            $statusText = match($attendance->status) {
                'present' => '👔 Hadir WFO',
                'forgot' => '⚠️ Lupa Absen',
                'sick' => '🤒 Sakit',
                'leave' => '✈️ Izin/Cuti',
                'dayoff' => '🌴 Dayoff',
                default => $attendance->status,
            };
        @endphp
        <div class="absolute top-4 right-4 {{ $badgeColor }} backdrop-blur-md text-white px-3 py-1 rounded-full text-[9px] font-black z-10">
            {{ $statusText }}
        </div>
    </div>
    
    <!-- Info Section -->
    <div class="p-4 sm:p-5 flex-1 flex flex-col">
        <div class="font-black text-slate-800 text-sm mb-0.5">{{ $attendance->employee->user->name }}</div>
        <div class="text-[10px] text-slate-400 font-bold mb-4">{{ $attendance->employee->position->title }} • {{ $attendance->employee->outlet->name }}</div>
        
        <div class="bg-white border border-slate-200/60 rounded-2xl p-3.5 space-y-2 mb-4 text-xs font-semibold">
            <div class="flex justify-between items-center">
                <span class="text-slate-400">Tanggal Diajukan</span>
                <span class="font-black text-slate-800">{{ $attendance->clock_in ? \Carbon\Carbon::parse($attendance->clock_in)->format('d M Y') : \Carbon\Carbon::parse($attendance->created_at)->format('d M Y') }}</span>
            </div>
            <div class="flex justify-between items-center">
                <span class="text-slate-400">Waktu Pengajuan</span>
                <span class="font-black text-slate-800">{{ \Carbon\Carbon::parse($attendance->created_at)->format('d M Y, H:i') }}</span>
            </div>
            @if($attendance->shift_name)
                <div class="flex justify-between items-center">
                    <span class="text-slate-400">Shift</span>
                    <span class="font-black text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded text-[10px]">{{ $attendance->shift_name }}</span>
                </div>
            @endif
            @if($attendance->status === 'present' || $attendance->status === 'forgot')
                <div class="flex justify-between items-center pt-1 border-t border-slate-100 mt-1">
                    <span class="text-slate-400">Jam Masuk</span>
                    <span class="font-black text-slate-800 font-mono flex items-center gap-1.5">
                        {{ \Carbon\Carbon::parse($attendance->clock_in)->format('H:i') }}
                        @if(\App\Helpers\ShiftHelper::getLateMinutes($attendance->shift_name, $attendance->clock_in) > 0)
                            <span class="bg-red-50 text-red-600 px-1.5 py-0.5 rounded text-[8px] font-black border border-red-100 uppercase">Telat</span>
                        @endif
                    </span>
                </div>
                @if($attendance->clock_out)
                    <div class="flex justify-between items-center">
                        <span class="text-slate-400">Jam Pulang</span>
                        <span class="font-black text-slate-800 font-mono">{{ \Carbon\Carbon::parse($attendance->clock_out)->format('H:i') }}</span>
                    </div>
                    @if($attendance->overtime_hours > 0)
                        <div class="flex justify-between items-center">
                            <span class="text-slate-400">Pengajuan Lembur</span>
                            <span class="font-black text-emerald-600 font-mono">⚡ {{ $attendance->overtime_hours }} Jam</span>
                        </div>
                        @if($attendance->overtime_notes)
                            <div class="pt-2.5 border-t border-slate-200/60 mt-2 bg-amber-50/40 border border-amber-200/50 p-3 rounded-2xl">
                                <div class="text-[9px] text-amber-800 font-black mb-1 uppercase tracking-wider">Aktivitas Lembur:</div>
                                <div class="text-xs text-slate-700 italic leading-relaxed">
                                    "{{ $attendance->overtime_notes }}"
                                </div>
                            </div>
                        @endif
                    @endif
                @else
                    <div class="flex justify-between items-center">
                        <span class="text-slate-400">Jam Pulang</span>
                        <span class="text-amber-600 font-black">Belum Pulang</span>
                    </div>
                @endif
                @if($attendance->status === 'present')
                    <div class="flex justify-between items-center">
                        <span class="text-slate-400">Lokasi GPS</span>
                        @if($attendance->lat_long)
                            <a href="https://maps.google.com/?q={{ $attendance->lat_long }}" target="_blank" class="text-blue-600 font-black hover:underline flex items-center gap-0.5"><span>Lihat Peta</span> ↗</a>
                        @else
                            <span class="text-slate-400 italic">No GPS Data</span>
                        @endif
                    </div>
                @else
                    <div class="pt-2 border-t border-slate-100 mt-2">
                        <div class="text-[10px] text-slate-400 font-bold mb-1">Alasan Lupa Absen:</div>
                        <div class="text-xs text-slate-700 italic bg-slate-50 border border-slate-100 p-2.5 rounded-xl leading-relaxed">
                            "{{ $attendance->notes }}"
                        </div>
                    </div>
                @endif
            @else
                <div class="pt-1 border-t border-slate-100 mt-1">
                    <div class="text-[10px] text-slate-400 font-bold mb-1">Alasan / Keterangan:</div>
                    <div class="text-xs text-slate-700 italic bg-slate-50 border border-slate-100 p-2.5 rounded-xl">
                        "{{ $attendance->notes }}"
                    </div>
                </div>
            @endif
        </div>
        
        @if($activeTab === 'history')
            <div class="flex flex-col gap-2 mt-auto w-full">
                <button wire:click="openDetail({{ $attendance->id }})" class="w-full bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 py-2.5 rounded-2xl font-black text-xs cursor-pointer transition-all text-center">👁️ Lihat Detail & Progress</button>
                @if($attendance->approval_status === 'rejected')
                    <div class="text-center bg-red-50 text-red-700 border border-red-200 py-2.5 rounded-2xl font-black text-xs">
                        ❌ Ditolak oleh Anda/Sistem
                    </div>
                @else
                    <div class="text-center bg-emerald-50 text-emerald-700 border border-emerald-200 py-2.5 rounded-2xl font-black text-xs">
                        ✅ Telah Disetujui (Teruskan)
                    </div>
                @endif
            </div>
        @elseif($attendance->overtime_hours > 0)
            <div class="flex flex-col gap-2 mt-auto w-full" x-data="{ showReject: false }">
                <button wire:click="openDetail({{ $attendance->id }})" class="w-full bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 py-2 rounded-xl font-black text-[11px] cursor-pointer transition-all text-center">👁️ Lihat Detail & Progress</button>
                <template x-if="!showReject">
                    <div class="flex gap-2">
                        <button @click="showReject=true" class="flex-1 bg-red-50 hover:bg-red-100 border border-red-100 text-red-500 py-2 rounded-xl font-black text-[10px] cursor-pointer transition-all text-center">Tolak Absen</button>
                        <button wire:click="rejectOvertime({{ $attendance->id }})" wire:confirm="Yakin ingin menyetujui absensi tetapi menolak jam lemburnya?" class="flex-1 bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-700 py-2 rounded-xl font-black text-[10px] cursor-pointer transition-all text-center">Tolak Lembur</button>
                    </div>
                </template>
                <template x-if="showReject">
                    <div class="flex flex-col gap-1.5">
                        <textarea x-model="$wire.rejectReason" placeholder="Wajib: Alasan penolakan..." class="w-full border border-red-200 rounded-xl p-2.5 text-[10px] font-semibold text-slate-700 outline-none resize-none bg-red-50/30 focus:ring-2 focus:ring-red-200" rows="2"></textarea>
                        <div class="flex gap-1.5">
                            <button @click="showReject=false" class="flex-1 bg-slate-100 border border-slate-200 text-slate-500 py-1.5 rounded-xl font-black text-[9px] cursor-pointer">Batal</button>
                            <button wire:click="reject({{ $attendance->id }})" class="flex-1 bg-red-500 hover:bg-red-600 text-white py-1.5 rounded-xl font-black text-[9px] cursor-pointer transition-all">Konfirmasi Tolak</button>
                        </div>
                    </div>
                </template>
                <button wire:click="approve({{ $attendance->id }})" class="w-full bg-emerald-500 hover:bg-emerald-600 text-white py-2.5 rounded-xl font-black text-xs cursor-pointer transition-all shadow-md shadow-emerald-500/10 text-center">Setujui Lembur (Teruskan)</button>
            </div>
        @else
            <div class="flex flex-col gap-2 mt-auto w-full" x-data="{ showReject: false }">
                <button wire:click="openDetail({{ $attendance->id }})" class="w-full bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 py-2.5 rounded-2xl font-black text-xs cursor-pointer transition-all text-center">👁️ Lihat Detail & Progress</button>
                <template x-if="!showReject">
                    <div class="flex gap-3">
                        <button @click="showReject=true" class="flex-1 bg-red-50 hover:bg-red-100 border border-red-100 hover:border-red-200 text-red-500 py-2.5 rounded-2xl font-black text-xs cursor-pointer transition-all text-center">Tolak Absen</button>
                        <button wire:click="approve({{ $attendance->id }})" class="flex-1 bg-emerald-500 hover:bg-emerald-600 text-white py-2.5 rounded-2xl font-black text-xs cursor-pointer transition-all shadow-md shadow-emerald-500/10 text-center">Setujui Absen (Teruskan)</button>
                    </div>
                </template>
                <template x-if="showReject">
                    <div class="flex flex-col gap-1.5">
                        <textarea x-model="$wire.rejectReason" placeholder="Wajib: Alasan penolakan..." class="w-full border border-red-200 rounded-xl p-2.5 text-[10px] font-semibold text-slate-700 outline-none resize-none bg-red-50/30 focus:ring-2 focus:ring-red-200" rows="2"></textarea>
                        <div class="flex gap-1.5">
                            <button @click="showReject=false" class="flex-1 bg-slate-100 border border-slate-200 text-slate-500 py-1.5 rounded-xl font-black text-[9px] cursor-pointer">Batal</button>
                            <button wire:click="reject({{ $attendance->id }})" class="flex-1 bg-red-500 hover:bg-red-600 text-white py-1.5 rounded-xl font-black text-[9px] cursor-pointer transition-all">Konfirmasi Tolak</button>
                        </div>
                    </div>
                </template>
            </div>
        @endif
    </div>
</div>
