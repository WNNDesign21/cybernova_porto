<!-- Past Payslips Archive List (1 Column) -->
<div class="space-y-4">
    <h3 class="text-sm font-black text-slate-800 tracking-tight flex items-center gap-2"><i data-lucide="archive" class="w-4.5 h-4.5 text-slate-600"></i> Arsip Slip Gaji Resmi</h3>
    
    <div class="space-y-4">
        @if(count($pastPayrolls) > 0)
            @foreach($pastPayrolls as $payroll)
                <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 p-5 space-y-4 flex flex-col justify-between hover:border-blue-200 transition-colors">
                    <div class="flex justify-between items-start">
                        <div>
                            <h4 class="font-black text-slate-800 text-sm">{{ \Carbon\Carbon::create($payroll->year, $payroll->month, 1)->translatedFormat('F') }} {{ $payroll->year }}</h4>
                            <p class="text-[10px] text-slate-400 font-semibold mt-0.5">ID Slip: #PAY-{{ $payroll->id }}-{{ $payroll->year }}</p>
                        </div>
                        <span class="bg-emerald-50 text-emerald-700 border border-emerald-100 px-3 py-1 rounded-full text-[9px] font-black">
                            Final Lunas
                        </span>
                    </div>
                    
                    <div class="bg-slate-50/80 rounded-2xl p-3.5 text-xs font-semibold space-y-1.5">
                        <div class="flex justify-between items-center text-[10px] text-slate-400">
                            <span>Selesai Pada</span>
                            <span>{{ $payroll->created_at->format('d M Y') }}</span>
                        </div>
                        <div class="flex justify-between items-center text-slate-700">
                            <span>Gaji Bersih Diterima</span>
                            <span class="font-black text-slate-800 font-mono">Rp {{ number_format($payroll->net_pay, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <button wire:click="viewPayroll({{ $payroll->id }})" class="w-full bg-slate-950 hover:bg-slate-900 text-white py-2.5 rounded-2xl font-black text-xs cursor-pointer transition-colors shadow-sm flex items-center justify-center gap-1.5">
                        <i data-lucide="eye" class="w-3.5 h-3.5"></i>
                        <span>Buka Detail Slip</span>
                    </button>
                </div>
            @endforeach
        @else
            <div class="bg-white rounded-3xl border-2 border-dashed border-slate-200 text-center py-12 p-6">
                <div class="w-12 h-12 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i data-lucide="folder-open" class="w-6 h-6 stroke-[1.5]"></i>
                </div>
                <h4 class="text-xs font-black text-slate-800 mb-1">Arsip Masih Kosong</h4>
                <p class="text-[10px] text-slate-400 max-w-[200px] mx-auto leading-relaxed">
                    Slip gaji resmi Anda belum digenerate oleh Owner untuk bulan-bulan sebelumnya.
                </p>
            </div>
        @endif
    </div>
</div>
