    <!-- History List -->
    <div class="space-y-3">
        @forelse($attendances as $attendance)
            <div class="bg-white border border-slate-100 rounded-3xl p-4 sm:p-5 shadow-sm shadow-slate-150/10 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-all hover:border-slate-200">
                
                <div class="flex items-center gap-4 flex-1">
                    <!-- Photo Thumbnail -->
                    <div class="relative w-12 h-12 rounded-2xl overflow-hidden bg-slate-50 border border-slate-100 flex-shrink-0 flex items-center justify-center shadow-sm">
                        @php
                            $firstProof = count($attendance->proof_files) > 0 ? $attendance->proof_files[0] : null;
                        @endphp
                        @if(($attendance->status === 'present' || $attendance->status === 'forgot') && $attendance->photo_path)
                            <img src="{{ asset('storage/' . $attendance->photo_path) }}" class="w-full h-full object-cover">
                        @elseif($firstProof)
                            @if(str_ends_with(strtolower($firstProof), '.pdf'))
                                <svg class="w-6 h-6 text-red-500 stroke-[1.5]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m.75 12l3 3m0 0l3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"></path></svg>
                            @else
                                <img src="{{ asset('storage/' . $firstProof) }}" class="w-full h-full object-cover">
                            @endif
                        @else
                            <!-- Simple Monochromatic Photo Icon -->
                            <svg class="w-5 h-5 text-slate-450 stroke-[1.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"></path></svg>
                        @endif
                    </div>

                    <!-- Details -->
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-extrabold text-slate-800 text-sm">
                                {{ \Carbon\Carbon::parse($attendance->clock_in ?? $attendance->created_at)->translatedFormat('l, d F Y') }}
                            </span>
                            
                            <!-- Badges -->
                            @if($attendance->status === 'present')
                                <span class="bg-slate-100 text-slate-700 px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider">Hadir</span>
                            @elseif($attendance->status === 'sick')
                                <span class="bg-amber-50 text-amber-700 px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider">Sakit</span>
                            @elseif($attendance->status === 'leave')
                                <span class="bg-indigo-55 text-indigo-700 px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider">Izin</span>
                            @elseif($attendance->status === 'forgot')
                                <span class="bg-purple-50 text-purple-700 px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider">Lupa Absen</span>
                            @elseif($attendance->status === 'dayoff')
                                <span class="bg-sky-50 text-sky-700 px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider">Dayoff</span>
                            @endif
                        </div>

                        <!-- Clock Info -->
                        @if($attendance->status === 'present' || $attendance->status === 'forgot')
                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-slate-500 font-semibold text-[11px]">
                                <div>
                                    <span class="text-slate-400">Masuk:</span> 
                                    <span class="text-slate-700 font-bold">
                                        {{ $attendance->clock_in ? \Carbon\Carbon::parse($attendance->clock_in)->format('H:i') : '--:--' }}
                                        @if($attendance->clock_in && \App\Helpers\ShiftHelper::getLateMinutes($attendance->shift_name, $attendance->clock_in) > 0)
                                            <span class="text-red-500 font-black text-[9px] ml-1">Telat</span>
                                        @endif
                                    </span>
                                </div>
                                <div>
                                    <span class="text-slate-400">Keluar:</span> 
                                    <span class="text-slate-700 font-bold">
                                        {{ $attendance->clock_out ? \Carbon\Carbon::parse($attendance->clock_out)->format('H:i') : '--:--' }}
                                    </span>
                                </div>
                                @if($attendance->shift_name)
                                    <div>
                                        <span class="text-slate-400">Shift:</span>
                                        <span class="text-slate-700 font-bold">{{ $attendance->shift_name }}</span>
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if($attendance->notes)
                            <div class="text-[10px] text-slate-505 text-slate-500 font-semibold bg-slate-50 border border-slate-100/50 py-1.5 px-2.5 rounded-xl inline-block mt-1">
                                <span class="text-slate-400">Alasan:</span> {{ $attendance->notes }}
                            </div>
                        @endif

                        <!-- Location & GPS -->
                        @if($attendance->lat_long)
                            <div class="flex items-center gap-1 text-[9px] text-slate-400 font-semibold">
                                <svg class="w-3 h-3 stroke-[1.2] text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"></path></svg>
                                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($attendance->lat_long) }}" target="_blank" class="hover:text-blue-500 transition-colors">GPS: {{ $attendance->lat_long }}</a>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Approval Status & Action -->
                <div class="flex flex-row sm:flex-col items-center sm:items-end justify-between sm:justify-start gap-3 sm:gap-2 flex-shrink-0 w-full sm:w-auto border-t border-slate-55 pt-3 sm:pt-0 sm:border-t-0">
                    <div class="flex flex-col items-start sm:items-end gap-1">
                        <span class="text-[8px] font-black text-slate-450 uppercase tracking-widest">Status Upah</span>
                        @if($attendance->approval_status === 'pending')
                            <span class="bg-slate-50 text-slate-500 border border-slate-200 px-3 py-1 rounded-xl text-[10px] font-bold flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-404 animate-pulse"></span>
                                Menunggu Persetujuan
                            </span>
                        @elseif($attendance->approval_status === 'tier1_approved')
                            <span class="bg-slate-50 text-slate-500 border border-slate-200 px-3 py-1 rounded-xl text-[10px] font-bold flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-405 animate-pulse"></span>
                                Persetujuan Tier 1
                            </span>
                        @elseif($attendance->approval_status === 'tier2_approved')
                            <span class="bg-emerald-50/50 text-emerald-700 border border-emerald-100 px-3 py-1 rounded-xl text-[10px] font-bold flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Disetujui
                            </span>
                        @elseif($attendance->approval_status === 'rejected')
                            <span class="bg-red-50/50 text-red-750 border border-red-100 px-3 py-1 rounded-xl text-[10px] font-bold flex items-center gap-1">
                                <span class="w-1.5 h-1.5 rounded-full bg-red-550"></span>
                                Ditolak
                            </span>
                        @endif
                    </div>
                    <button wire:click="showDetail({{ $attendance->id }})" class="bg-slate-950 hover:bg-slate-900 text-white font-extrabold text-[10px] px-3.5 py-2 rounded-xl transition-all shadow-md shadow-slate-900/5 uppercase tracking-wider cursor-pointer">
                        Lihat Detail
                    </button>
                </div>

            </div>
        @empty
            <div class="bg-white rounded-3xl border border-slate-100 py-16 text-center shadow-sm shadow-slate-100/40 space-y-3">
                <div class="w-12 h-12 bg-slate-50 text-slate-350 rounded-full flex items-center justify-center mx-auto border border-slate-100">
                    <svg class="w-6 h-6 stroke-[1.2] text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5m-9-6h.008v.008H12v-.008zM12 15h.008v.008H12V15zm0 2.25h.008v.008H12v-.008zM9.75 15h.008v.008H9.75V15zm0 2.25h.008v.008H9.75v-.008zM7.5 15h.008v.008H7.5V15zm0 2.25h.008v.008H7.5v-.008zm6.75-4.5h.008v.008h-.008v-.008zm0 2.25h.008v.008h-.008V15zm0 2.25h.008v.008h-.008v-.008zm2.25-4.5h.008v.008H16.5v-.008zm0 2.25h.008v.008H16.5V15z"></path></svg>
                </div>
                <div class="font-extrabold text-slate-800 text-sm">Tidak Ada Riwayat Absensi</div>
                <p class="text-xs text-slate-400 max-w-[280px] mx-auto leading-relaxed">Tidak ditemukan catatan absensi untuk periode bulan dan tahun yang Anda pilih.</p>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    @if($attendances->hasPages())
        <div class="pt-4">
            {{ $attendances->links() }}
        </div>
    @endif
