<div class="space-y-4">
    <h3 class="font-black text-xs text-slate-800 flex items-center gap-2">
        <span class="w-1.5 h-4 bg-blue-500 rounded-full"></span>
        <span>Detail Lembur Harian</span>
    </h3>

    @if(empty($detailOvertimeRows))
        <div class="bg-slate-50 border border-slate-100 rounded-3xl p-8 text-center text-slate-400">
            <svg class="w-8 h-8 mx-auto mb-2 text-slate-350" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span class="text-xs font-bold uppercase tracking-wider">Tidak ada lembur terdaftar periode ini</span>
        </div>
    @else
        <div class="bg-white border border-slate-100 rounded-3xl overflow-hidden shadow-sm">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 text-[9px] font-black text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <th class="py-2.5 px-4">Tanggal</th>
                        <th class="py-2.5 px-3">Shift</th>
                        <th class="py-2.5 px-3 text-center">Masuk / Keluar</th>
                        <th class="py-2.5 px-3 text-center">Durasi</th>
                        <th class="py-2.5 px-4 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                    @foreach(collect($detailOvertimeRows)->filter(fn($r) => (float)($r['overtime_hours'] ?? 0) > 0) as $r)
                        <tr class="hover:bg-slate-50/50">
                            <td class="py-2.5 px-4 font-bold">{{ $r['tanggal'] }}</td>
                            <td class="py-2.5 px-3 text-[11px] text-slate-500">{{ $r['shift_name'] }}</td>
                            <td class="py-2.5 px-3 text-center font-mono text-[11px]">{{ $r['clock_in'] }} - {{ $r['clock_out'] }}</td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold">{{ $r['overtime_hours'] }} Jam</td>
                            <td class="py-2.5 px-4 text-right text-emerald-600 font-black">Rp {{ number_format($r['overtime_pay'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    @php
                        $filteredOtRows = collect($detailOvertimeRows)->filter(fn($r) => (float)($r['overtime_hours'] ?? 0) > 0);
                    @endphp
                    <tr class="bg-slate-50/70 border-t border-slate-200">
                        <td colspan="3" class="py-3 px-4 font-black text-slate-800 text-[10px] uppercase">TOTAL UANG LEMBUR</td>
                        <td class="py-3 px-3 text-center font-black font-mono text-slate-800">{{ $filteredOtRows->sum('overtime_hours') }} Jam</td>
                        <td class="py-3 px-4 text-right text-emerald-600 font-black text-sm">Rp {{ number_format($detailAttendanceSummary['total_ot_pay'] ?? 0, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>
