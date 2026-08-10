<div class="space-y-4">
    <div class="flex items-center justify-between">
        <span class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Detail Hari Sakit (Paid)</span>
        <span class="bg-violet-50 text-violet-700 text-[10px] font-black px-2.5 py-1 rounded-xl">{{ $selectedPayroll->base_snap['sick_count'] ?? 0 }} Hari</span>
    </div>

    @if(empty($selectedPayroll->base_snap['detail_sick_snap']))
        <div class="text-center py-8 text-xs font-semibold text-slate-450">Tidak ada hari sakit pada periode ini.</div>
    @else
        <div class="space-y-2 max-h-[300px] overflow-y-auto">
            @foreach($selectedPayroll->base_snap['detail_sick_snap'] as $row)
                <div class="bg-slate-50 p-3.5 border border-slate-100 rounded-2xl flex items-center justify-between text-xs font-semibold">
                    <div>
                        <div class="text-slate-800 font-bold">{{ $row['tanggal'] }}</div>
                        <div class="text-[10px] text-slate-400 font-medium mt-0.5">Ket: {{ $row['notes'] }}</div>
                    </div>
                    <span class="bg-emerald-50 text-emerald-700 text-[9px] font-black uppercase px-2 py-0.5 rounded-md border border-emerald-100/60">Paid</span>
                </div>
            @endforeach
        </div>
    @endif
</div>
