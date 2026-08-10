<div class="space-y-4">
    <h3 class="font-black text-xs text-slate-800 flex items-center gap-2">
        <span class="w-1.5 h-4 bg-emerald-500 rounded-full"></span>
        <span>Detail Kehadiran Kerja Harian</span>
    </h3>

    @if(empty($detailHadirRows))
        <div class="bg-slate-50 border border-slate-100 rounded-3xl p-8 text-center text-slate-400">
            <svg class="w-8 h-8 mx-auto mb-2 text-slate-350" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span class="text-xs font-bold uppercase tracking-wider">Tidak ada riwayat kehadiran kerja bulan ini</span>
        </div>
    @else
        <div class="bg-white border border-slate-100 rounded-3xl overflow-hidden shadow-sm">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 text-[9px] font-black text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <th class="py-2.5 px-4">Tanggal</th>
                        <th class="py-2.5 px-3">Shift</th>
                        <th class="py-2.5 px-3 text-center">Masuk</th>
                        <th class="py-2.5 px-3 text-center">Keluar</th>
                        <th class="py-2.5 px-4 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-semibold text-slate-700">
                    @foreach($detailHadirRows as $r)
                        <tr class="hover:bg-slate-50/50">
                            <td class="py-2.5 px-4 font-bold">{{ $r['tanggal'] }}</td>
                            <td class="py-2.5 px-3 text-[11px] text-slate-500">{{ $r['shift_name'] }}</td>
                            <td class="py-2.5 px-3 text-center font-mono text-[11px]">{{ $r['clock_in'] }}</td>
                            <td class="py-2.5 px-3 text-center font-mono text-[11px]">{{ $r['clock_out'] }}</td>
                            <td class="py-2.5 px-4 text-right">
                                <span class="bg-emerald-50 text-emerald-600 border border-emerald-200 px-2 py-0.5 rounded text-[10px] font-black uppercase">
                                    {{ $r['status'] === 'forgot' ? 'Lupa Absen' : 'Hadir' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                    <tr class="bg-slate-50/70 border-t border-slate-200">
                        <td colspan="4" class="py-3 px-4 font-black text-slate-800 text-[10px] uppercase">TOTAL HARI HADIR KERJA</td>
                        <td class="py-3 px-4 text-right text-emerald-600 font-black text-sm">
                            {{ count($detailHadirRows) }} Hari
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>
