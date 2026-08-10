<div class="space-y-4">
    @php
        $rows = $detailLeaveRows ?? ($selectedPayroll->base_snap['detail_leave_snap'] ?? []);
        $totalCount = count($rows);
        $cutiCount  = count(array_filter($rows, fn($r) => ($r['type'] ?? 'leave') === 'leave'));
        $izinCount  = count(array_filter($rows, fn($r) => ($r['type'] ?? 'leave') === 'permit'));
    @endphp

    {{-- Summary Header --}}
    <div class="flex items-center justify-between">
        <span class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Detail Hari Izin &amp; Cuti (Dibayarkan Penuh)</span>
        <span class="bg-teal-50 text-teal-700 text-[10px] font-black px-2.5 py-1 rounded-xl">{{ $totalCount }} Hari</span>
    </div>

    {{-- Mini Summary Badges --}}
    @if($totalCount > 0)
        <div class="flex gap-2">
            @if($cutiCount > 0)
                <span class="flex items-center gap-1 bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 rounded-xl text-[10px] font-black">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                    {{ $cutiCount }} Hari Cuti
                </span>
            @endif
            @if($izinCount > 0)
                <span class="flex items-center gap-1 bg-blue-50 text-blue-700 border border-blue-200 px-2.5 py-1 rounded-xl text-[10px] font-black">
                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    {{ $izinCount }} Hari Izin
                </span>
            @endif
        </div>
    @endif

    @if($totalCount === 0)
        <div class="bg-slate-50 border border-slate-100 rounded-2xl p-8 text-center text-slate-400">
            <p class="text-xs font-bold uppercase tracking-wider">Tidak ada izin / cuti pada periode ini.</p>
        </div>
    @else
        <div class="space-y-2 max-h-[340px] overflow-y-auto pr-0.5">
            @foreach($rows as $row)
                @php
                    $isCuti = ($row['type'] ?? 'leave') === 'leave';
                @endphp
                <div class="bg-white border {{ $isCuti ? 'border-emerald-100' : 'border-blue-100' }} rounded-2xl p-3.5 flex items-start justify-between gap-3 shadow-sm">
                    <div class="flex-1 min-w-0">
                        {{-- Type Badge --}}
                        <span class="{{ $isCuti ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-blue-50 text-blue-700 border-blue-200' }} border text-[9px] font-black uppercase px-2 py-0.5 rounded-full inline-block mb-1.5">
                            {{ $isCuti ? '✈ Cuti' : '📋 Izin' }}
                        </span>
                        <div class="font-bold text-slate-800 text-xs">{{ $row['tanggal'] }}</div>
                        {{-- Jenis Cuti/Izin --}}
                        <div class="text-[10px] font-black text-slate-600 mt-0.5">
                            {{ $row['type_name'] ?? ($isCuti ? 'Cuti' : 'Izin') }}
                        </div>
                        {{-- Keterangan / Alasan --}}
                        @if(!empty($row['notes']) && $row['notes'] !== '-')
                            <div class="text-[10px] text-slate-400 font-medium mt-0.5 truncate">
                                Ket: {{ $row['notes'] }}
                            </div>
                        @endif
                    </div>
                    <span class="shrink-0 bg-emerald-50 text-emerald-700 text-[9px] font-black uppercase px-2 py-0.5 rounded-md border border-emerald-100 mt-1">
                        Paid
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</div>
