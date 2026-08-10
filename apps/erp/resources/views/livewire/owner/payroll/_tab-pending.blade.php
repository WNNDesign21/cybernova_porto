<div class="space-y-4">
    <div class="bg-amber-50 p-4 rounded-2xl border border-amber-100/70 text-center flex items-center gap-3">
        <div class="bg-amber-500 text-white w-7 h-7 rounded-xl flex items-center justify-center font-bold text-xs shrink-0">
            ⚠️
        </div>
        <div class="text-left">
            <div class="text-[10px] font-black text-amber-800 uppercase tracking-wider">Persetujuan Pending (Belum Final)</div>
            <p class="text-[10px] font-semibold text-amber-700/90 mt-0.5 leading-relaxed">
                Hari-hari berikut memiliki catatan absensi tetapi belum disetujui sepenuhnya (Tier 2). Upah harian dipotong sementara hingga persetujuan diberikan.
            </p>
        </div>
    </div>

    <h3 class="font-black text-xs text-slate-800 flex items-center gap-2">
        <span class="w-1.5 h-4 bg-amber-500 rounded-full"></span>
        <span>Rincian Kehadiran Pending</span>
    </h3>

    @if(empty($detailPendingRows))
        <div class="bg-slate-50 border border-slate-100 rounded-3xl p-8 text-center text-slate-400">
            <svg class="w-8 h-8 mx-auto mb-2 text-slate-350" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Semua Kehadiran Disetujui (0 Pending)</span>
        </div>
    @else
        <div class="bg-white border border-slate-100 rounded-3xl overflow-hidden shadow-sm">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 text-[9px] font-black text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <th class="py-2.5 px-4 w-12 text-center">No</th>
                        <th class="py-2.5 px-4">Tanggal</th>
                        <th class="py-2.5 px-4">Shift</th>
                        <th class="py-2.5 px-4">Status Approval</th>
                        <th class="py-2.5 px-4 text-right">Potongan Harian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                    @foreach($detailPendingRows as $idx => $r)
                        <tr class="hover:bg-slate-50/50">
                            <td class="py-2.5 px-4 text-center text-slate-400 font-bold">{{ $idx + 1 }}</td>
                            <td class="py-2.5 px-4 font-bold text-slate-800">
                                <div>{{ $r['tanggal'] }}</div>
                                <div class="text-[9px] text-slate-400 font-semibold">{{ $r['hari'] }}</div>
                            </td>
                            <td class="py-2.5 px-4 text-slate-500">{{ $r['shift_name'] }}</td>
                            <td class="py-2.5 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider {{ $r['status'] === 'tier1_approved' ? 'bg-blue-50 text-blue-700 border border-blue-100' : 'bg-amber-50 text-amber-700 border border-amber-100' }}">
                                    {{ str_replace('_', ' ', $r['status']) }}
                                </span>
                            </td>
                            <td class="py-2.5 px-4 text-right text-red-500 font-bold">- Rp {{ number_format($r['potongan'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr class="bg-slate-50/70 border-t border-slate-200">
                        <td colspan="4" class="py-3 px-4 font-black text-slate-800 text-[10px] uppercase">TOTAL POTONGAN PENDING</td>
                        <td class="py-3 px-4 text-right text-red-500 font-black text-sm">
                            - Rp {{ number_format(array_sum(array_column($detailPendingRows, 'potongan')), 0, ',', '.') }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>
