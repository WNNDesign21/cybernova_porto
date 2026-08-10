<div class="space-y-4">
    <div class="grid grid-cols-2 gap-4">
        <div class="bg-slate-50 p-3 rounded-2xl border border-slate-100 text-center">
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider">Hadir & Disetujui</div>
            <div class="text-lg font-black text-slate-700 mt-1">{{ $detailAttendanceSummary['hadir'] ?? 0 }} Hari</div>
        </div>
        <div class="bg-red-50 p-3 rounded-2xl border border-red-100 text-center">
            <div class="text-[9px] font-black text-red-500 uppercase tracking-wider">Mangkir (Alfa)</div>
            <div class="text-lg font-black text-red-600 mt-1">{{ $detailAttendanceSummary['alfa'] ?? 0 }} Hari</div>
        </div>
    </div>

    <h3 class="font-black text-xs text-slate-800 flex items-center gap-2">
        <span class="w-1.5 h-4 bg-red-500 rounded-full"></span>
        <span>Rincian Tanggal Mangkir</span>
    </h3>

    @if(empty($detailAbsentDates))
        <div class="bg-slate-50 border border-slate-100 rounded-3xl p-8 text-center text-slate-400">
            <svg class="w-8 h-8 mx-auto mb-2 text-slate-350" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Kehadiran Sempurna (100% Hadir)</span>
        </div>
    @else
        <div class="bg-white border border-slate-100 rounded-3xl overflow-hidden shadow-sm">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 text-[9px] font-black text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <th class="py-2.5 px-4 w-12 text-center">No</th>
                        <th class="py-2.5 px-4">Tanggal Alfa</th>
                        <th class="py-2.5 px-4">Hari</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                    @foreach($detailAbsentDates as $idx => $r)
                        <tr class="hover:bg-slate-50/50">
                            <td class="py-2.5 px-4 text-center text-slate-400 font-bold">{{ $idx + 1 }}</td>
                            <td class="py-2.5 px-4 font-bold text-slate-800">{{ $r['tanggal'] }}</td>
                            <td class="py-2.5 px-4 text-slate-500">{{ $r['hari'] }}</td>
                        </tr>
                    @endforeach
                    <tr class="bg-slate-50/70 border-t border-slate-200">
                        <td colspan="2" class="py-3 px-4 font-black text-slate-800 text-[10px] uppercase">POTONGAN ALFA (SEBULAN)</td>
                        <td class="py-3 px-4 text-right text-red-500 font-black text-sm">
                            - Rp {{ number_format($selectedPayroll->base_snap['absent_deduction'] ?? 0, 0, ',', '.') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>
