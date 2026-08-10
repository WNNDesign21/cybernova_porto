<div>
    @if(!$this->realtimeSalary)
        <!-- Access Restricted / Data Missing -->
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm p-8 text-center max-w-lg mx-auto">
            <div class="w-16 h-16 bg-red-50 text-red-500 rounded-full flex items-center justify-center mx-auto mb-4 border border-red-100">
                <i data-lucide="alert-triangle" class="w-8 h-8 stroke-[2]"></i>
            </div>
            <h3 class="text-lg font-black text-slate-800 mb-2">Profil Karyawan Belum Lengkap</h3>
            <p class="text-xs text-slate-400 leading-relaxed mb-6">
                Data profil karyawan atau jabatan Anda belum dikonfigurasi secara lengkap oleh Admin. Silakan hubungi bagian HRD/Owner.
            </p>
            <a href="/dashboard" class="inline-flex justify-center bg-slate-950 hover:bg-slate-900 text-white px-6 py-3 rounded-2xl font-bold text-xs transition-all">Kembali ke Dashboard</a>
        </div>
    @else
        @php
            $data = $this->realtimeSalary;
            $employee = $data['employee'];
            $calendarDays = $data['calendarDays'];
        @endphp

        <div class="space-y-8">
            <!-- Selector & Header -->
            <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 p-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h2 class="text-xl md:text-2xl font-black text-slate-900 tracking-tight">Sistem Gaji Digital & Real-time</h2>
                    <p class="text-xs font-semibold text-slate-400 mt-1">Pantau akumulasi penghasilan berjalan Anda dan lihat riwayat slip gaji resmi.</p>
                </div>
                
                <!-- Period Selectors -->
                <div class="flex gap-2 self-start md:self-auto">
                    <select wire:model.live="selectedMonth" class="bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all outline-none text-slate-700 cursor-pointer">
                        @foreach(range(1, 12) as $m)
                            <option value="{{ $m }}">{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('F') }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="selectedYear" class="bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-bold transition-all outline-none text-slate-700 cursor-pointer">
                        @foreach(range(\Carbon\Carbon::now()->year - 2, \Carbon\Carbon::now()->year + 1) as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Dashboard Summary Metrics -->
            @include('livewire.employee.payslip.summary-metrics')

            <!-- Calendar & Archive Split Screen -->
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-8">
                
                <!-- Day-by-Day Salary Tracker List (2 Columns) -->
                @include('livewire.employee.payslip.calendar-tracker')

                <!-- Past Payslips Archive List (1 Column) -->
                @include('livewire.employee.payslip.archive-list')

            </div>
        </div>

        <!-- Payslip Detail View Modal -->
        @include('livewire.employee.payslip.detail-modal')

    @endif
</div>
