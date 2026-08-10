<div class="space-y-4">
    <h3 class="font-black text-xs text-slate-800 flex items-center gap-2">
        <span class="w-1.5 h-4 bg-amber-500 rounded-full"></span>
        <span>Detail Keterlambatan Harian</span>
    </h3>

    @if(empty($detailLateRows))
        <div class="bg-slate-50 border border-slate-100 rounded-3xl p-8 text-center text-slate-400">
            <svg class="w-8 h-8 mx-auto mb-2 text-slate-350" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span class="text-xs font-bold uppercase tracking-wider">Tidak ada riwayat keterlambatan bulan ini</span>
        </div>
    @else
        <div class="bg-white border border-slate-100 rounded-3xl overflow-hidden shadow-sm">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 text-[9px] font-black text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <th class="py-2.5 px-4">Tanggal</th>
                        <th class="py-2.5 px-3">Shift</th>
                        <th class="py-2.5 px-3 text-center">Masuk Kerja</th>
                        <th class="py-2.5 px-3 text-center">Terlambat</th>
                        <th class="py-2.5 px-4 text-right">Potongan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                    @foreach($detailLateRows as $r)
                        <tr class="hover:bg-slate-50/50">
                            <td class="py-2.5 px-4 font-bold">{{ $r['tanggal'] }}</td>
                            <td class="py-2.5 px-3 text-[11px] text-slate-500">{{ $r['shift_name'] }}</td>
                            <td class="py-2.5 px-3 text-center font-mono text-[11px]">{{ $r['clock_in'] }}</td>
                            <td class="py-2.5 px-3 text-center">
                                <span class="bg-amber-50 text-amber-600 border border-amber-200 px-2 py-0.5 rounded text-[10px] font-bold">
                                    {{ $r['late_minutes'] }} Menit
                                </span>
                            </td>
                            <td class="py-2.5 px-4 text-right text-red-500 font-black">
                                - Rp {{ number_format($r['penalty'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                    <tr class="bg-slate-50/70 border-t border-slate-200">
                        <td colspan="4" class="py-3 px-4 font-black text-slate-800 text-[10px] uppercase">TOTAL POTONGAN KELAMBATAN</td>
                        <td class="py-3 px-4 text-right text-red-500 font-black text-sm">
                            - Rp {{ number_format($detailAttendanceSummary['total_late_penalty'] ?? 0, 0, ',', '.') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>
