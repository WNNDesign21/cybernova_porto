<!-- Payslip Detail View Modal -->
@if($showPayrollModal && $selectedPayroll)
    <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 flex items-start sm:items-center justify-center p-4 overflow-y-auto">
        <div class="bg-white rounded-3xl shadow-xl border border-slate-100 max-w-xl w-full max-h-[90vh] overflow-y-auto flex flex-col" x-transition>
            
            <!-- Modal Header -->
            <div class="p-6 border-b border-slate-100 flex justify-between items-center">
                <div>
                    <h3 class="text-base font-black text-slate-800">Detail Slip Gaji</h3>
                    <p class="text-[10px] text-slate-400 font-semibold mt-0.5">Lihat rincian lengkap penggajian bulanan resmi Anda.</p>
                </div>
                <button wire:click="closePayrollModal" class="w-8 h-8 rounded-full bg-slate-50 border border-slate-200/60 flex items-center justify-center text-slate-500 hover:text-slate-800 hover:bg-slate-100 font-black cursor-pointer font-sans">✕</button>
            </div>

            <!-- Printable Content Wrapper -->
            <div id="printableSlip" class="p-6 md:p-8 space-y-6 text-xs font-semibold text-slate-700 flex-1">
                
                <!-- Header / Logo -->
                <div class="flex justify-between items-start border-b-2 border-slate-950 pb-4">
                    <div>
                        <h1 class="text-lg font-black tracking-tight text-slate-950 uppercase">PT Mitra Subur Berkah</h1>
                        <p class="text-[9px] text-slate-400 font-bold uppercase tracking-wider mt-0.5">Sistem Penggajian Mitra & Staff</p>
                    </div>
                    <div class="text-right">
                        <h2 class="text-sm font-black text-slate-800">SLIP GAJI RESMI</h2>
                        <p class="text-[9px] text-slate-400 font-bold font-mono">#PAY-{{ $selectedPayroll->id }}-{{ $selectedPayroll->year }}</p>
                    </div>
                </div>

                <!-- Employee Details -->
                <div class="grid grid-cols-2 gap-4 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                    <div>
                        <span class="text-[9px] text-slate-400 font-bold block mb-0.5 uppercase tracking-wide">Nama Karyawan</span>
                        <span class="font-black text-slate-800 text-sm">{{ $selectedPayroll->employee->user->name }}</span>
                        <span class="text-[10px] text-slate-400 font-bold block mt-0.5">{{ $selectedPayroll->employee->employee_code ?? 'NIK: ' . $selectedPayroll->employee->nik }}</span>
                    </div>
                    <div class="text-right">
                        <span class="text-[9px] text-slate-400 font-bold block mb-0.5 uppercase tracking-wide">Jabatan & Outlet</span>
                        <span class="font-black text-slate-800">{{ $selectedPayroll->employee->position->title }}</span>
                        <span class="text-[10px] text-slate-400 font-bold block mt-0.5">{{ $selectedPayroll->employee->outlet->name }}</span>
                    </div>
                    <div class="pt-2 border-t border-slate-200/60 mt-1">
                        <span class="text-[9px] text-slate-400 font-bold block mb-0.5 uppercase tracking-wide">Periode Gaji</span>
                        <span class="font-black text-slate-800">{{ \Carbon\Carbon::create($selectedPayroll->year, $selectedPayroll->month, 1)->translatedFormat('F') }} {{ $selectedPayroll->year }}</span>
                    </div>
                    <div class="text-right pt-2 border-t border-slate-200/60 mt-1">
                        <span class="text-[9px] text-slate-400 font-bold block mb-0.5 uppercase tracking-wide">Tanggal Cetak</span>
                        <span class="font-black text-slate-800">{{ $selectedPayroll->created_at->format('d M Y') }}</span>
                    </div>
                </div>                <!-- Earnings & Deductions Breakdown -->
                <div class="space-y-6">
                    
                    <!-- Earning Detail (Audit Style) -->
                    <div class="space-y-3">
                        <h4 class="font-black text-slate-900 border-b border-slate-200 pb-1.5 flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> Pendapatan</h4>
                        
                        @php
                            $snap = $selectedPayroll->base_snap ?? [];
                            $base        = (float)($snap['base'] ?? 0);
                            $workingDays = (int)($snap['days_in_month'] ?? 26);
                            $dailyBase   = $workingDays > 0 ? $base / $workingDays : 0;
                            
                            $rawNormalHk = isset($snap['normal_hk_dikerjakan']) ? (int)$snap['normal_hk_dikerjakan'] : ($snap['approved_days'] ?? 0);
                            // HK Normal Dikerjakan WAJIB di-cap maksimal sebesar HK Ketentuan (workingDays)
                            $normalHk    = min($rawNormalHk, $workingDays);
                            $totalPhysicalHk = $rawNormalHk;
                            
                            $nhHk        = (int)($snap['nh_hk_dikerjakan'] ?? $snap['nh_count'] ?? 0);
                            $gajiDikerjakan = round($dailyBase * $normalHk);
                            
                            $extraDaysCount = (float)($snap['extra_days'] ?? 0);
                            $extraDaysPay   = (float)($snap['extra_days_pay'] ?? 0);
                            
                            $overtimeHours = (float)($snap['overtime_hours'] ?? 0);
                            $overtimePay   = (float)($snap['overtime_pay'] ?? 0);
                            $overtimeRate  = $overtimeHours > 0 ? round($overtimePay / $overtimeHours) : 5000;
                            
                            $nhPay        = (float)($snap['national_holiday_pay'] ?? 0);
                            $nhRows       = $snap['detail_nh_snap'] ?? [];
                            $nhTotalHours = (float)array_sum(array_column($nhRows, 'durasi_jam'));
                            $nhRateJam    = ($nhTotalHours > 0) ? round($nhPay / ($nhTotalHours * 2)) : 5000;
                        @endphp

                        <div class="space-y-2 bg-slate-50/50 p-4 rounded-2xl border border-slate-100/80">
                            <!-- Gaji Pokok & Harian Info -->
                            <div class="flex justify-between items-center text-xs">
                                <span class="text-slate-400 font-medium">Gaji Pokok (Acuan)</span>
                                <span class="font-black text-slate-800 font-mono">Rp {{ number_format($base, 0, ',', '.') }} ({{ $workingDays }} HK)</span>
                            </div>
                            <div class="flex justify-between items-center text-xs">
                                <span class="text-slate-400 font-medium">Gaji Harian</span>
                                <span class="font-black text-slate-800 font-mono">Rp {{ number_format($dailyBase, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between items-center text-xs">
                                <span class="text-slate-400 font-medium">HK Normal (Dikerjakan)</span>
                                <span class="font-black text-slate-850 font-mono">{{ $normalHk }} / {{ $workingDays }} Hari</span>
                            </div>
                            @if($nhHk > 0)
                            <div class="flex justify-between items-center text-xs">
                                <span class="text-slate-400 font-medium">HK Libur Nasional (Dikerjakan)</span>
                                <span class="font-black text-slate-850 font-mono">{{ $nhHk }} Hari</span>
                            </div>
                            @endif

                            <!-- Gaji Bersih Dibayar (HK Normal) -->
                            <div class="flex justify-between items-center border-t border-slate-200/50 pt-2 font-bold text-slate-800">
                                <span class="text-slate-900 font-black">Gaji (HK Normal Dikerjakan)</span>
                                <span class="font-black font-mono text-emerald-600">Rp {{ number_format($gajiDikerjakan, 0, ',', '.') }}</span>
                            </div>

                            <!-- Dynamic Allowances / Tunjangan -->
                            @if(!empty($snap['allowances_dynamic']))
                                @foreach($snap['allowances_dynamic'] as $allowance)
                                    @if(($allowance['amount'] ?? 0) > 0)
                                        <div class="flex justify-between items-center text-xs">
                                            <span class="text-slate-400 font-medium">{{ $allowance['label'] }}</span>
                                            <span class="font-black text-slate-800 font-mono">Rp {{ number_format($allowance['amount'], 0, ',', '.') }}</span>
                                        </div>
                                    @endif
                                @endforeach
                            @else
                                <!-- Fallback Komponen Pendapatan Standar -->
                                @if(isset($snap['tunjangan_jabatan']) && $snap['tunjangan_jabatan'] > 0)
                                    <div class="flex justify-between items-center text-xs pt-1">
                                        <span class="text-slate-400 font-medium">Tunjangan Jabatan</span>
                                        <span class="font-black text-slate-800 font-mono">Rp {{ number_format($snap['tunjangan_jabatan'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                <div class="flex justify-between items-center text-xs">
                                    <span class="text-slate-400 font-medium">Tunjangan Makan</span>
                                    <span class="font-black text-slate-800 font-mono">Rp {{ number_format($snap['meal'] ?? 0, 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between items-center text-xs">
                                    <span class="text-slate-400 font-medium">Tunjangan Transport</span>
                                    <span class="font-black text-slate-800 font-mono">Rp {{ number_format($snap['transport'] ?? 0, 0, ',', '.') }}</span>
                                </div>
                                @if(isset($snap['insentif_kehadiran']) && $snap['insentif_kehadiran'] > 0)
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-slate-400 font-medium">Insentif Kehadiran</span>
                                        <span class="font-black text-slate-800 font-mono">Rp {{ number_format($snap['insentif_kehadiran'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(isset($snap['bonus']) && $snap['bonus'] > 0)
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-slate-400 font-medium">Bonus</span>
                                        <span class="font-black text-slate-800 font-mono">Rp {{ number_format($snap['bonus'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(isset($snap['bonus_kpi_bulan']) && $snap['bonus_kpi_bulan'] > 0)
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-slate-400 font-medium">Bonus Program KPI Bulan</span>
                                        <span class="font-black text-slate-800 font-mono">Rp {{ number_format($snap['bonus_kpi_bulan'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(isset($snap['bonus_kpi_q1']) && $snap['bonus_kpi_q1'] > 0)
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-slate-400 font-medium">Bonus Program KPI Q1</span>
                                        <span class="font-black text-slate-800 font-mono">Rp {{ number_format($snap['bonus_kpi_q1'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(isset($snap['bonus_kpi_semester']) && $snap['bonus_kpi_semester'] > 0)
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-slate-400 font-medium">Bonus Program KPI SEMESTER</span>
                                        <span class="font-black text-slate-800 font-mono">Rp {{ number_format($snap['bonus_kpi_semester'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(isset($snap['bonus_lain_1']) && $snap['bonus_lain_1'] > 0)
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-slate-400 font-medium">Bonus Program Lain-Lain (1)</span>
                                        <span class="font-black text-slate-800 font-mono">Rp {{ number_format($snap['bonus_lain_1'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(isset($snap['bonus_lain_2']) && $snap['bonus_lain_2'] > 0)
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-slate-400 font-medium">Bonus Program Lain-Lain (2)</span>
                                        <span class="font-black text-slate-800 font-mono">Rp {{ number_format($snap['bonus_lain_2'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(isset($snap['bonus_lain_3']) && $snap['bonus_lain_3'] > 0)
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-slate-400 font-medium">Bonus Program Lain-Lain (3)</span>
                                        <span class="font-black text-slate-800 font-mono">Rp {{ number_format($snap['bonus_lain_3'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(isset($snap['selisih_gaji']) && $snap['selisih_gaji'] > 0)
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-slate-400 font-medium">Selisih Gaji</span>
                                        <span class="font-black text-slate-800 font-mono">Rp {{ number_format($snap['selisih_gaji'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(isset($snap['extra_days_pay']) && $snap['extra_days_pay'] > 0)
                                    <div class="flex justify-between items-center border-t border-slate-200/50 pt-2 text-xs">
                                        <span class="text-slate-900 font-bold">Kompensasi Kelebihan HK (Cash)</span>
                                        <span class="font-black text-emerald-600 font-mono">+Rp {{ number_format($snap['extra_days_pay'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(isset($snap['upmk_leave_payout']['total']) && $snap['upmk_leave_payout']['total'] > 0)
                                    <div class="flex justify-between items-center border-t border-slate-200/50 pt-2 text-xs">
                                        <span class="text-slate-900 font-bold">Uang Cuti (UPMK / Encashment)</span>
                                        <span class="font-black text-emerald-600 font-mono">+Rp {{ number_format($snap['upmk_leave_payout']['total'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(isset($snap['lain_lain_allowance']) && $snap['lain_lain_allowance'] > 0)
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-slate-400 font-medium">Lain-Lain (Allowance)</span>
                                        <span class="font-black text-slate-800 font-mono">Rp {{ number_format($snap['lain_lain_allowance'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                            @endif

                            <!-- Lembur Normal -->
                            @if($overtimeHours > 0)
                                <div class="flex justify-between items-center border-t border-slate-200/50 pt-2 text-xs">
                                    <div class="flex flex-col">
                                        <span class="text-slate-500 font-bold">Uang Lembur Normal</span>
                                        <span class="text-[9px] text-slate-400 font-semibold font-mono">{{ $overtimeHours }} Jam × Rp {{ number_format($overtimeRate, 0, ',', '.') }}</span>
                                    </div>
                                    <span class="font-black text-slate-800 font-mono">Rp {{ number_format($overtimePay, 0, ',', '.') }}</span>
                                </div>
                            @endif

                            <!-- Lembur Nasional -->
                            @if($nhPay > 0)
                                <div class="flex justify-between items-center border-t border-slate-200/50 pt-2 text-xs">
                                    <div class="flex flex-col">
                                        <span class="text-slate-500 font-bold">Uang Libur Nasional</span>
                                        <span class="text-[9px] text-slate-400 font-semibold font-mono">({{ $nhTotalHours }} Jam × Rp {{ number_format($nhRateJam, 0, ',', '.') }}) × 2</span>
                                    </div>
                                    <span class="font-black text-slate-800 font-mono">Rp {{ number_format($nhPay, 0, ',', '.') }}</span>
                                </div>
                            @endif

                            <div class="flex justify-between items-center border-t border-slate-200 pt-2.5 mt-1">
                                <span class="text-slate-900 font-black">Total Pendapatan</span>
                                <span class="font-black text-emerald-600 font-mono">Rp {{ number_format($gajiDikerjakan + $selectedPayroll->incentive, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Deductions Section (Audit Style) -->
                    <div class="space-y-3">
                        <h4 class="font-black text-slate-900 border-b border-slate-200 pb-1.5 flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-red-500"></span> Potongan</h4>
                        <div class="space-y-2 bg-slate-50/50 p-4 rounded-2xl border border-slate-100/80">
                            <!-- Dynamic Deductions / Potongan -->
                            @if(!empty($snap['deductions_dynamic']))
                                @foreach($snap['deductions_dynamic'] as $deduction)
                                    @if(($deduction['amount'] ?? 0) > 0)
                                        <div class="flex justify-between items-center text-xs">
                                            <span class="text-slate-400 font-medium">{{ $deduction['label'] }}</span>
                                            <span class="font-black text-red-600 font-mono">-Rp {{ number_format($deduction['amount'], 0, ',', '.') }}</span>
                                        </div>
                                    @endif
                                @endforeach
                            @else
                                <!-- Fallback Komponen Potongan Standar -->
                                @if(isset($snap['absent_deduction']) && $snap['absent_deduction'] > 0)
                                    <div class="flex justify-between items-center text-xs">
                                        <div class="flex flex-col">
                                            <span class="text-slate-400 font-medium">Potongan Alfa</span>
                                            <span class="text-[9px] text-slate-400 font-semibold font-mono">{{ $snap['unpaid_days'] ?? 0 }} Hari Mangkir</span>
                                        </div>
                                        <span class="font-black text-red-600 font-mono">-Rp {{ number_format($snap['absent_deduction'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(isset($snap['potongan_keterlambatan']) && $snap['potongan_keterlambatan'] > 0)
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-slate-400 font-medium">Potongan Keterlambatan</span>
                                        <span class="font-black text-red-600 font-mono">-Rp {{ number_format($snap['potongan_keterlambatan'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(isset($snap['ca_deduction']) && $snap['ca_deduction'] > 0)
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-slate-400 font-medium">Potongan Kasbon</span>
                                        <span class="font-black text-red-600 font-mono">-Rp {{ number_format($snap['ca_deduction'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(isset($snap['potongan_audit']) && $snap['potongan_audit'] > 0)
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-slate-400 font-medium">Potongan Audit</span>
                                        <span class="font-black text-red-600 font-mono">-Rp {{ number_format($snap['potongan_audit'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(isset($snap['potongan_koprasi']) && $snap['potongan_koprasi'] > 0)
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-slate-400 font-medium">Potongan Koperasi</span>
                                        <span class="font-black text-red-600 font-mono">-Rp {{ number_format($snap['potongan_koprasi'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                                @if(isset($snap['bpjs_ketenagakerjaan']) && $snap['bpjs_ketenagakerjaan'] > 0)
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-slate-400 font-medium">BPJS Ketenagakerjaan</span>
                                        <span class="font-black text-red-600 font-mono">-Rp {{ number_format($snap['bpjs_ketenagakerjaan'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                            @endif
                            @if(isset($snap['lain_lain_deduction']) && $snap['lain_lain_deduction'] > 0)
                                <div class="flex justify-between items-center text-xs">
                                    <span class="text-slate-400 font-medium">Lain-Lain (Deduction)</span>
                                    <span class="font-black text-red-600 font-mono">-Rp {{ number_format($snap['lain_lain_deduction'], 0, ',', '.') }}</span>
                                </div>
                            @endif
                            <div class="flex justify-between items-center border-t border-slate-200 pt-2.5 mt-1">
                                <span class="text-slate-900 font-black">Total Potongan</span>
                                <span class="font-black text-red-600 font-mono">Rp {{ number_format($selectedPayroll->deduction, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Detailed Daily Attendance & Payroll Breakdown (Audiable & Full Transparancy) -->
                @if(!empty($payrollDetail['daily_breakdown']))
                    <div class="space-y-4 pt-4 border-t-2 border-slate-200">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-black text-slate-900 flex items-center gap-1.5 text-xs uppercase tracking-wider">
                                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span> 
                                    Rincian Absensi & Upah Harian Lengkap
                                </h4>
                                <p class="text-[9px] text-slate-400 font-semibold mt-0.5">Jurnal lengkap kehadiran, tempat tugas, lembur, serta denda keterlambatan per tanggal.</p>
                            </div>
                            <span class="bg-blue-50 text-blue-700 text-[10px] font-extrabold px-2.5 py-1 rounded-lg border border-blue-100">
                                {{ count($payrollDetail['daily_breakdown']) }} Hari Terjurnal
                            </span>
                        </div>

                        <!-- Summary Attendance Bar -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 bg-slate-50 p-3 rounded-2xl border border-slate-100 text-center">
                            <div class="p-2 bg-white rounded-xl border border-slate-100 shadow-2xs">
                                <span class="text-[9px] text-slate-400 font-bold block uppercase">Hadir Normal</span>
                                <span class="text-xs font-black text-emerald-600">{{ $normalHk }} Hari</span>
                            </div>
                            <div class="p-2 bg-white rounded-xl border border-slate-100 shadow-2xs">
                                <span class="text-[9px] text-slate-400 font-bold block uppercase">Terlambat</span>
                                <span class="text-xs font-black text-amber-600">{{ count($payrollDetail['late_dates']) }} Kali</span>
                            </div>
                            <div class="p-2 bg-white rounded-xl border border-slate-100 shadow-2xs">
                                <span class="text-[9px] text-slate-400 font-bold block uppercase">Lembur</span>
                                <span class="text-xs font-black text-blue-600">{{ $overtimeHours }} Jam</span>
                            </div>
                            <div class="p-2 bg-white rounded-xl border border-slate-100 shadow-2xs">
                                <span class="text-[9px] text-slate-400 font-bold block uppercase">Alfa / Unpaid</span>
                                <span class="text-xs font-black text-red-600">{{ count($payrollDetail['absent_dates']) }} Hari</span>
                            </div>
                        </div>

                        <!-- Daily Breakdown Table -->
                        <div class="overflow-x-auto rounded-2xl border border-slate-200/80 bg-white">
                            <table class="w-full text-[10px] text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-100/80 text-slate-500 font-bold uppercase tracking-wider border-b border-slate-200">
                                        <th class="py-2.5 px-3">Tanggal</th>
                                        <th class="py-2.5 px-3">Cabang Jaga</th>
                                        <th class="py-2.5 px-3 text-center">Jam Absen</th>
                                        <th class="py-2.5 px-3 text-center">Status</th>
                                        <th class="py-2.5 px-3 text-right">Upah Pokok</th>
                                        <th class="py-2.5 px-3 text-right">Lembur / Penalty</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                                    @foreach($payrollDetail['daily_breakdown'] as $day)
                                        <tr class="hover:bg-slate-50/80 transition-colors {{ $day['status'] === 'absent' ? 'bg-red-50/30' : '' }}">
                                            <td class="py-2 px-3 whitespace-nowrap">
                                                <div class="font-bold text-slate-900">{{ $day['date_formatted'] }}</div>
                                                <div class="text-[9px] text-slate-400 font-semibold">{{ $day['day_name'] }}</div>
                                            </td>
                                            <td class="py-2 px-3 whitespace-nowrap">
                                                @if($day['outlet_name'] !== '-')
                                                    <span class="bg-slate-100 text-slate-800 font-bold px-2 py-0.5 rounded border border-slate-200/60">
                                                        {{ $day['outlet_name'] }}
                                                    </span>
                                                @else
                                                    <span class="text-slate-300">-</span>
                                                @endif
                                            </td>
                                            <td class="py-2 px-3 text-center font-mono whitespace-nowrap">
                                                @if($day['clock_in'] !== '-')
                                                    <span class="text-slate-800 font-bold">{{ $day['clock_in'] }}</span> - <span>{{ $day['clock_out'] }}</span>
                                                @else
                                                    <span class="text-slate-300">-</span>
                                                @endif
                                            </td>
                                            <td class="py-2 px-3 text-center whitespace-nowrap">
                                                @if(in_array($day['status'], ['present', 'forgot']))
                                                    <span class="bg-emerald-50 text-emerald-700 border border-emerald-200/80 px-2 py-0.5 rounded-full font-bold">Hadir</span>
                                                @elseif($day['status'] === 'sick')
                                                    <span class="bg-amber-50 text-amber-700 border border-amber-200/80 px-2 py-0.5 rounded-full font-bold">Sakit</span>
                                                @elseif($day['status'] === 'leave')
                                                    <span class="bg-blue-50 text-blue-700 border border-blue-200/80 px-2 py-0.5 rounded-full font-bold">Izin</span>
                                                @elseif($day['is_dayoff'])
                                                    <span class="bg-slate-100 text-slate-500 border border-slate-200 px-2 py-0.5 rounded-full font-bold">Libur</span>
                                                @else
                                                    <span class="bg-red-50 text-red-700 border border-red-200/80 px-2 py-0.5 rounded-full font-bold">Alfa</span>
                                                @endif
                                            </td>
                                            <td class="py-2 px-3 text-right font-mono font-bold whitespace-nowrap">
                                                @if($day['daily_pay'] > 0)
                                                    Rp {{ number_format($day['daily_pay'], 0, ',', '.') }}
                                                @else
                                                    <span class="text-slate-300">Rp 0</span>
                                                @endif
                                            </td>
                                            <td class="py-2 px-3 text-right font-mono font-bold whitespace-nowrap">
                                                <div class="flex flex-col items-end gap-0.5">
                                                    @if($day['overtime_hours'] > 0)
                                                        <span class="text-blue-600">+Rp {{ number_format($day['overtime_pay'], 0, ',', '.') }} ({{ $day['overtime_hours'] }}j)</span>
                                                    @endif
                                                    @if($day['late_minutes'] > 0)
                                                        <span class="text-red-600">-Rp {{ number_format($day['late_penalty'], 0, ',', '.') }} ({{ $day['late_minutes'] }}m)</span>
                                                    @endif
                                                    @if($day['overtime_hours'] == 0 && $day['late_minutes'] == 0)
                                                        <span class="text-slate-300">-</span>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                <!-- Grand Total Net Pay -->
                <div class="bg-gradient-to-r from-slate-950 to-slate-900 text-white rounded-2xl p-5 border border-white/5 flex justify-between items-center">
                    <div>
                        <span class="text-[9px] text-slate-400 font-black uppercase tracking-widest block mb-0.5">Total Gaji Bersih Diterima (Net Pay)</span>
                        <span class="text-xs text-slate-300 font-medium">Telah didepositokan secara resmi ke rekening terdaftar.</span>
                    </div>
                    <span class="text-2xl font-black font-mono text-emerald-400">Rp {{ number_format($selectedPayroll->net_pay, 0, ',', '.') }}</span>
                </div>

                <!-- Signature Section -->
                <div class="grid grid-cols-2 gap-8 pt-8 text-center text-[10px] font-bold">
                    <div>
                        <span class="text-slate-400 block mb-12">Penerima</span>
                        <span class="text-slate-800 font-black border-t border-slate-300 pt-1.5 px-6 inline-block">{{ $selectedPayroll->employee->user->name }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 block mb-12">Owner PT Mitra Subur Berkah</span>
                        <span class="text-slate-800 font-black border-t border-slate-300 pt-1.5 px-6 inline-block">Management</span>
                    </div>
                </div>

            </div>

            <!-- Modal Actions Footer -->
            <div class="p-6 border-t border-slate-100 flex gap-3">
                <button wire:click="closePayrollModal" class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-600 py-3 rounded-2xl font-black text-xs cursor-pointer transition-colors">Tutup</button>
                <a href="{{ route('owner.payroll.print', ['token' => \Illuminate\Support\Facades\Crypt::encrypt($selectedPayroll->id)]) }}" target="_blank" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-2xl font-black text-xs cursor-pointer transition-colors flex items-center justify-center gap-1.5 shadow-md shadow-blue-500/10 no-underline">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                    <span>Cetak / Download Slip Gaji PDF</span>
                </a>
            </div>

        </div>
    </div>

    <!-- Print Custom Styles (Ensures full document print without clipping/truncation) -->
    <style>
        @media print {
            body {
                background: white !important;
                color: black !important;
                margin: 0 !important;
                padding: 0 !important;
                overflow: visible !important;
            }
            body * {
                visibility: hidden !important;
            }
            #printableSlip, #printableSlip * {
                visibility: visible !important;
            }
            #printableSlip {
                position: absolute !important;
                left: 0 !important;
                top: 0 !important;
                width: 100% !important;
                max-height: none !important;
                overflow: visible !important;
                padding: 1.5cm !important;
                box-sizing: border-box !important;
            }
            /* Remove max-height / overflow clipping on container elements */
            .fixed, .overflow-y-auto, .max-h-\[90vh\] {
                overflow: visible !important;
                max-height: none !important;
                position: static !important;
            }
            /* Keep table rows together across pages */
            tr {
                page-break-inside: avoid !important;
            }
            .border-t-2 {
                page-break-before: auto !important;
            }
            /* Ensure colors and background badges print clearly */
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    </style>
@endif
