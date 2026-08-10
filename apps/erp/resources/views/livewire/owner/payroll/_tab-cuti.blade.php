<div class="space-y-4">
    <div class="p-3.5 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-start gap-3">
        <div class="p-2 bg-emerald-500 text-white rounded-xl font-bold text-sm shadow-sm">
            ✈️
        </div>
        <div>
            <h4 class="font-bold text-emerald-900 text-xs uppercase tracking-wider">Cuti Resmi (Paid Leave)</h4>
            <p class="text-[11px] text-emerald-700 mt-0.5 leading-relaxed">
                Setiap hari cuti resmi yang disetujui <strong>dihitung sebagai Hari Kerja yang dibayarkan penuh</strong> (tidak ada potongan gaji pokok).
            </p>
        </div>
    </div>

    @php
        $rows = $detailLeaveRows ?? ($selectedPayroll->base_snap['detail_leave_snap'] ?? []);
    @endphp

    @if(count($rows) > 0)
        <div class="overflow-hidden border border-slate-200 rounded-2xl shadow-sm">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100 text-slate-500 font-bold uppercase text-[10px] tracking-wider border-b">
                    <tr>
                        <th class="p-3">Tanggal</th>
                        <th class="p-3">Keterangan / Alasan</th>
                        <th class="p-3 text-right">Status Payroll</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                    @foreach($rows as $r)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="p-3 font-bold text-slate-800">{{ $r['tanggal'] ?? '-' }}</td>
                            <td class="p-3 text-slate-600 italic">{{ $r['notes'] ?? 'Cuti Disetujui' }}</td>
                            <td class="p-3 text-right">
                                <span class="px-2.5 py-1 bg-emerald-100 text-emerald-800 rounded-full text-[10px] font-extrabold uppercase border border-emerald-200 inline-flex items-center gap-1">
                                    ✓ Paid Leave
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="p-8 text-center bg-slate-50 border border-slate-200/60 rounded-2xl">
            <p class="text-xs text-slate-400 font-medium">Tidak ada data cuti resmi yang disetujui pada periode ini.</p>
        </div>
    @endif
</div>
