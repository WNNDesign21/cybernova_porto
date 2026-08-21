<!-- Dashboard Summary Metrics -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    
    <!-- Main Salary Counter Card -->
    <div class="lg:col-span-2 bg-gradient-to-br from-slate-950 to-slate-900 text-white rounded-3xl p-6 md:p-8 relative overflow-hidden shadow-xl shadow-slate-950/20 flex flex-col justify-between min-h-[220px]">
        <div class="absolute -top-12 -right-12 w-48 h-48 bg-white/5 rounded-full blur-2xl"></div>
        <div class="absolute -bottom-12 -left-12 w-48 h-48 bg-blue-500/10 rounded-full blur-2xl"></div>
        
        <div class="flex justify-between items-start z-10">
            <div>
                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest block mb-1">Gaji Real-time Berjalan</span>
                <span class="text-4xl md:text-5xl font-black font-mono tracking-tight text-emerald-400">Rp {{ number_format($data['totalEarned'], 0, ',', '.') }}</span>
            </div>
            <div class="bg-white/10 backdrop-blur-md px-3.5 py-1.5 rounded-full text-[10px] font-black border border-white/10 tracking-wide text-slate-300">
                {{ \Carbon\Carbon::create((int) $selectedYear, (int) $selectedMonth, 1)->translatedFormat('F') }} {{ $selectedYear }}
            </div>
        </div>

        <!-- Progress Bar -->
        <div class="my-6 z-10">
            <div class="flex justify-between text-[10px] font-bold text-slate-400 mb-2 uppercase tracking-wide">
                <span>Hari Kerja Dibayar</span>
                <span class="text-white">{{ $data['paidDaysCount'] }} / {{ $data['workingDaysCount'] }} Hari</span>
            </div>
            <div class="w-full bg-white/15 h-3 rounded-full overflow-hidden p-0.5 border border-white/5">
                <div class="bg-gradient-to-r from-emerald-500 to-teal-400 h-full rounded-full transition-all duration-500" style="width: {{ $data['workingDaysCount'] > 0 ? ($data['paidDaysCount'] / $data['workingDaysCount']) * 100 : 0 }}%"></div>
            </div>
        </div>

        <!-- Info Badges -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-white/10 text-xs font-semibold z-10">
            <div>
                <span class="text-[10px] text-slate-400 font-bold block mb-0.5">Gaji Pokok / Bulan</span>
                <span class="font-black text-white font-mono">Rp {{ number_format($data['baseSalary'], 0, ',', '.') }}</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-400 font-bold block mb-0.5">Gaji Harian</span>
                <span class="font-black text-emerald-400 font-mono">Rp {{ number_format($data['dailyRate'], 0, ',', '.') }}</span>
            </div>
            <div>
                <span class="text-[10px] text-slate-400 font-bold block mb-0.5">Tunjangan Kontrak</span>
                <span class="font-black text-white font-mono">Rp {{ number_format($data['mealAllw'] + $data['transportAllw'], 0, ',', '.') }}</span>
            </div>
        </div>
    </div>

    <!-- Breakdown & Information Panel -->
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 p-6 flex flex-col justify-between">
        <div>
            <h3 class="text-sm font-black text-slate-800 mb-4 flex items-center gap-1.5 border-b border-slate-100 pb-2.5"><i data-lucide="info" class="w-4 h-4 text-blue-500"></i> Rincian Akumulasi</h3>
            <div class="space-y-3.5 text-xs font-semibold">
                <div class="flex justify-between items-center">
                    <span class="text-slate-400">Gaji Pokok Terakumulasi</span>
                    <span class="font-black text-slate-800 font-mono">Rp {{ number_format($data['accumulatedBase'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-slate-400">Tunjangan Makan Berjalan</span>
                    <span class="font-black text-slate-800 font-mono">Rp {{ number_format($data['accumulatedMeal'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-slate-400">Tunjangan Transport Berjalan</span>
                    <span class="font-black text-slate-800 font-mono">Rp {{ number_format($data['accumulatedTransport'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-slate-400">Uang Lembur Terakumulasi</span>
                    <span class="font-black text-emerald-600 font-mono">Rp {{ number_format($data['totalOvertimePay'], 0, ',', '.') }} ({{ $data['totalOvertimeHours'] }} Jam)</span>
                </div>
                @if(!empty($data['totalNhPay']) && $data['totalNhPay'] > 0)
                <div class="flex justify-between items-center">
                    <span class="text-slate-400">Ekstra Libur Nasional ({{ $data['totalNhCount'] }} Hari)</span>
                    <span class="font-black text-rose-600 font-mono">Rp {{ number_format($data['totalNhPay'], 0, ',', '.') }}</span>
                </div>
                @endif
            </div>
        </div>

        <div class="mt-6 pt-4 border-t border-slate-100 bg-slate-50/50 p-3.5 rounded-2xl border border-dashed border-slate-200">
            <div class="text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1">Ketentuan Penggajian:</div>
            <p class="text-[10px] text-slate-400 leading-relaxed font-medium">
                Hari kerja dihitung di luar Hari Minggu & Hari Libur Nasional. Sakit & Izin akan dibayarkan penuh <strong>hanya jika disetujui Owner</strong>. Alfa/tanpa absen mengakibatkan gaji harian hangus.
            </p>
        </div>
    </div>
</div>
