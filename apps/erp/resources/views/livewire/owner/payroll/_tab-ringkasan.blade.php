@php
    $snap = $selectedPayroll->base_snap ?? [];

    // === DATA GAJI POKOK ===
    $base        = (float)($snap['base'] ?? 0);
    $workingDays = (int)($snap['days_in_month'] ?? 26);
    $dailyBase   = $workingDays > 0 ? $base / $workingDays : 0;
    $normalHk    = isset($snap['approved_days']) ? (int)$snap['approved_days'] : (isset($snap['normal_hk_dikerjakan']) ? (int)$snap['normal_hk_dikerjakan'] : 0);
    $nhHk        = (int)($snap['nh_hk_dikerjakan'] ?? $snap['nh_count'] ?? 0);
    $gajiDikerjakan = round($dailyBase * $normalHk);

    // === DATA TUNJANGAN ===
    $meal              = (float)($snap['meal'] ?? 0);
    $transport         = (float)($snap['transport'] ?? 0);
    $tunjJabatan       = (float)($snap['tunjangan_jabatan'] ?? 0);
    $insentifKehadiran = (float)($snap['insentif_kehadiran'] ?? 0);
    $bonus             = (float)($snap['bonus'] ?? 0);
    $bonusKpiBulan     = (float)($snap['bonus_kpi_bulan'] ?? 0);
    $bonusKpiQ1        = (float)($snap['bonus_kpi_q1'] ?? 0);
    $bonusKpiSemester  = (float)($snap['bonus_kpi_semester'] ?? 0);
    $bonusLain1        = (float)($snap['bonus_lain_1'] ?? 0);
    $bonusLain2        = (float)($snap['bonus_lain_2'] ?? 0);
    $bonusLain3        = (float)($snap['bonus_lain_3'] ?? 0);
    $selisihGaji       = (float)($snap['selisih_gaji'] ?? 0);
    $lainLainAllowance = (float)($snap['lain_lain_allowance'] ?? 0);
    $extraDaysPay      = (float)($snap['extra_days_pay'] ?? 0);

    // === DATA LEMBUR NORMAL ===
    $overtimeHours    = (float)($snap['overtime_hours'] ?? 0);
    $overtimeRows     = collect($snap['detail_overtime_snap'] ?? [])->filter(fn($r) => (float)($r['overtime_hours'] ?? 0) > 0)->values()->all();
    $computedOtPay    = (float) array_sum(array_column($overtimeRows, 'overtime_pay'));
    $overtimePay      = $computedOtPay > 0 ? $computedOtPay : (float)($snap['overtime_pay'] ?? 0);
    $overtimeDays     = count($overtimeRows);
    $overtimeRateJam  = $overtimeHours > 0 ? round($overtimePay / $overtimeHours) : 5000;
    $overtimeDates    = collect($overtimeRows)->pluck('tanggal')->filter()->implode(', ');

    // === DATA LEMBUR NASIONAL ===
    $nhPay        = (float)($snap['national_holiday_pay'] ?? 0);
    $nhRows       = $snap['detail_nh_snap'] ?? [];
    $nhTotalHours = (float)array_sum(array_column($nhRows, 'durasi_jam'));
    $nhRateJam    = ($nhTotalHours > 0) ? round($nhPay / ($nhTotalHours * 2)) : 5000;
    $nhDates      = collect($nhRows)->pluck('tanggal')->filter()->implode(', ');

    // === DATA POTONGAN ===
    $unpaidDays       = (int)($snap['unpaid_days'] ?? 0);
    $absentDeduction  = (float)($snap['absent_deduction'] ?? 0);
    $pendingCount     = (int)($snap['pending_count'] ?? 0);
    $pendingDeduction = (float)($snap['pending_deduction'] ?? 0);
    $latePenalty      = (float)($snap['potongan_keterlambatan'] ?? 0);
    $caDeduction      = (float)($snap['ca_deduction'] ?? 0);
    $bpjs                  = (float)($snap['bpjs_ketenagakerjaan'] ?? 0);
    $potonganAudit         = (float)($snap['potongan_audit'] ?? 0);
    $potonganAuditGudang   = (float)($snap['potongan_audit_gudang'] ?? 0);
    $potonganAuditMandiri  = (float)($snap['potongan_audit_mandiri'] ?? 0);
    $potonganAuditSalesArea= (float)($snap['potongan_audit_sales_area'] ?? 0);
    $potonganKoperasi      = (float)($snap['potongan_koprasi'] ?? 0);
    $potonganKoperasiPph21 = (float)($snap['potongan_koperasi_pph21'] ?? 0);
    $claimSpAxis           = (float)($snap['claim_sp_axis'] ?? 0);
    $claimSpXl             = (float)($snap['claim_sp_xl'] ?? 0);
    $claimSpIndosat        = (float)($snap['claim_sp_indosat'] ?? 0);
    $claimSpSmartfren      = (float)($snap['claim_sp_smartfren'] ?? 0);
    $claimSpTelkomsel      = (float)($snap['claim_sp_telkomsel'] ?? 0);
    $lainLainDeduct        = (float)($snap['lain_lain_deduction'] ?? 0);
    $notStartedDeductVal   = (float)($snap['not_started_deduction'] ?? 0);

    // Dates for deductions
    $absentDates  = collect($snap['detail_absent_snap'] ?? [])->pluck('tanggal')->filter()->implode(', ');
    $pendingDates = collect($snap['detail_pending_snap'] ?? [])->pluck('tanggal')->filter()->implode(', ');
    $lateDates    = collect($snap['detail_late_snap'] ?? [])->pluck('tanggal')->filter()->implode(', ');

    // === TOTAL ===
    $upmkPayout      = (float)($snap['upmk_leave_payout']['total'] ?? 0);
    $totalPendapatan = $gajiDikerjakan + $tunjJabatan + $meal + $transport
                     + $insentifKehadiran + $bonus + $bonusKpiBulan + $bonusKpiQ1 + $bonusKpiSemester
                     + $bonusLain1 + $bonusLain2 + $bonusLain3 + $selisihGaji + $extraDaysPay
                     + $overtimePay + $nhPay + $lainLainAllowance + $upmkPayout;
    $totalPotongan   = $absentDeduction + $pendingDeduction + $notStartedDeductVal
                     + $latePenalty + $caDeduction + $potonganAudit
                     + $potonganAuditGudang + $potonganAuditMandiri + $potonganAuditSalesArea
                     + $potonganKoperasi + $potonganKoperasiPph21 + $claimSpAxis + $claimSpXl
                     + $claimSpIndosat + $claimSpSmartfren + $claimSpTelkomsel + $bpjs + $lainLainDeduct;
    $isNewSnap = isset($snap['normal_hk_dikerjakan']);
@endphp

<div class="space-y-5">

    {{-- ====== PENDAPATAN ====== --}}
    <div>
        <h3 class="font-black text-xs text-slate-800 mb-3 flex items-center gap-2">
            <span class="w-1.5 h-4 bg-emerald-500 rounded-full"></span>
            <span>Pendapatan (Earnings)</span>
        </h3>
        <div class="bg-slate-50/50 rounded-3xl border border-slate-100 overflow-hidden">

            {{-- Sub-header: Dasar Gaji --}}
            <div class="bg-slate-100/70 px-4 py-2 text-[9px] font-black text-slate-500 uppercase tracking-wider">Dasar Gaji</div>
            <div class="px-4 py-3 space-y-2">

                {{-- Row 3: Gaji Pokok --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Gaji Pokok</span>
                    <span class="font-black text-slate-800">Rp {{ number_format($base, 0, ',', '.') }}</span>
                </div>

                {{-- Row 4: Hari Kerja Normal --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Hari Kerja Normal</span>
                    <span class="font-black text-slate-600">{{ $workingDays }} Hari</span>
                </div>

                {{-- Row 5: Gaji Harian --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Gaji Harian</span>
                    <span class="font-black text-slate-600 font-mono">Rp {{ number_format($dailyBase, 0, ',', '.') }}</span>
                </div>

                {{-- Row 6: HK Normal Dikerjakan --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">HK Normal (Dikerjakan)</span>
                    @if($isNewSnap)
                        <span class="font-black text-slate-600">{{ $normalHk }} Hari</span>
                    @else
                        <span class="font-black text-amber-500 text-[10px]">— (data lama)</span>
                    @endif
                </div>

                {{-- Row 7: HK Libur Nasional Dikerjakan --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">HK Libur Nasional (Dikerjakan)</span>
                    <span class="font-black text-slate-600">{{ $nhHk }} Hari</span>
                </div>

                {{-- Row 8: Total HK Dikerjakan --}}
                <div class="flex justify-between text-xs font-semibold border-t border-dashed border-slate-200 pt-2">
                    <span class="text-slate-700 font-black">Total HK Normal & Libur Nasional (Dikerjakan)</span>
                    <span class="font-black text-slate-800">{{ ($normalHk ?? 0) + $nhHk }} Hari</span>
                </div>

                {{-- Row 9: Gaji --}}
                <div class="flex justify-between text-xs font-semibold bg-emerald-50 -mx-4 px-4 py-2 border-t border-emerald-100">
                    <div class="flex flex-col">
                        <span class="text-emerald-700 font-black">Gaji</span>
                        @if($isNewSnap)
                            <span class="text-[9px] text-slate-400 mt-0.5">{{ $normalHk }} HK × Rp {{ number_format($dailyBase, 0, ',', '.') }}</span>
                        @endif
                    </div>
                    <span class="font-black text-emerald-700">Rp {{ number_format($gajiDikerjakan, 0, ',', '.') }}</span>
                </div>
            </div>

            {{-- Sub-header: Tunjangan & Tambahan --}}
            <div class="bg-slate-100/70 px-4 py-2 text-[9px] font-black text-slate-500 uppercase tracking-wider border-t border-slate-200">Tunjangan & Tambahan</div>
            <div class="px-4 py-3 space-y-2">
                {{-- Row 10: Tunj. Jabatan --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Tunj. Jabatan</span>
                    <span class="font-black text-slate-800">Rp {{ number_format($tunjJabatan, 0, ',', '.') }}</span>
                </div>
                {{-- Row 11: Tunj. Makan --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Tunj. Makan</span>
                    <span class="font-black text-slate-800">Rp {{ number_format($meal, 0, ',', '.') }}</span>
                </div>
                {{-- Row 12: Tunj. Transport --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Tunj. Transport</span>
                    <span class="font-black text-slate-800">Rp {{ number_format($transport, 0, ',', '.') }}</span>
                </div>
                {{-- Row 13: Insentif Kehadiran --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Insentif Kehadiran</span>
                    <span class="font-black text-slate-800">Rp {{ number_format($insentifKehadiran, 0, ',', '.') }}</span>
                </div>
                {{-- Row 14: Bonus --}}
                @if($bonus > 0)
                    <div class="flex justify-between text-xs font-semibold">
                        <span class="text-slate-500">Bonus</span>
                        <span class="font-black text-slate-800">Rp {{ number_format($bonus, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($bonusKpiBulan > 0)
                    <div class="flex justify-between text-xs font-semibold">
                        <span class="text-slate-500">Bonus Program KPI Bulan</span>
                        <span class="font-black text-slate-800">Rp {{ number_format($bonusKpiBulan, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($bonusKpiQ1 > 0)
                    <div class="flex justify-between text-xs font-semibold">
                        <span class="text-slate-500">Bonus Program KPI Q1</span>
                        <span class="font-black text-slate-800">Rp {{ number_format($bonusKpiQ1, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($bonusKpiSemester > 0)
                    <div class="flex justify-between text-xs font-semibold">
                        <span class="text-slate-500">Bonus Program KPI SEMESTER</span>
                        <span class="font-black text-slate-800">Rp {{ number_format($bonusKpiSemester, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($bonusLain1 > 0)
                    <div class="flex justify-between text-xs font-semibold">
                        <span class="text-slate-500">Bonus Program Lain-Lain (1)</span>
                        <span class="font-black text-slate-800">Rp {{ number_format($bonusLain1, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($bonusLain2 > 0)
                    <div class="flex justify-between text-xs font-semibold">
                        <span class="text-slate-500">Bonus Program Lain-Lain (2)</span>
                        <span class="font-black text-slate-800">Rp {{ number_format($bonusLain2, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($bonusLain3 > 0)
                    <div class="flex justify-between text-xs font-semibold">
                        <span class="text-slate-500">Bonus Program Lain-Lain (3)</span>
                        <span class="font-black text-slate-800">Rp {{ number_format($bonusLain3, 0, ',', '.') }}</span>
                    </div>
                @endif
                {{-- Row 15: Selisih Gaji --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Selisih Gaji</span>
                    <span class="font-black text-slate-800">Rp {{ number_format($selisihGaji, 0, ',', '.') }}</span>
                </div>
                {{-- Row 16: Kompensasi Kelebihan HK --}}
                @if($extraDaysPay > 0)
                    <div class="flex justify-between text-xs font-semibold bg-amber-50 -mx-4 px-4 py-1.5 border-y border-amber-200/60">
                        <span class="text-amber-800 font-bold flex items-center gap-1">
                            <span>⚡</span> Kompensasi Kelebihan HK (Cash)
                        </span>
                        <span class="font-black text-amber-700">Rp {{ number_format($extraDaysPay, 0, ',', '.') }}</span>
                    </div>
                @endif
                {{-- Row 17: Uang Cuti / UPMK --}}
                @if($upmkPayout > 0)
                    <div class="flex justify-between text-xs font-semibold bg-emerald-50 -mx-4 px-4 py-1.5 border-y border-emerald-200/60">
                        <span class="text-emerald-800 font-bold flex items-center gap-1">
                            <span>💰</span> Uang Cuti (UPMK / Encashment)
                        </span>
                        <span class="font-black text-emerald-700">Rp {{ number_format($upmkPayout, 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>

            {{-- Sub-header: Lembur Normal --}}
            <div class="bg-blue-50 px-4 py-2 text-[9px] font-black text-blue-600 uppercase tracking-wider border-t border-blue-100">Lembur Normal</div>
            <div class="px-4 py-3 space-y-2">
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Lembur (HK)</span>
                    <span class="font-black text-slate-600">{{ $overtimeDays }} Hari</span>
                </div>
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Lembur (Jam)</span>
                    <span class="font-black text-slate-600 font-mono">{{ number_format($overtimeHours, 1, ',', '.') }} Jam</span>
                </div>
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Uang Lembur / Jam</span>
                    <span class="font-black text-slate-600 font-mono">Rp {{ number_format($overtimeRateJam, 0, ',', '.') }}</span>
                </div>
                {{-- Row 16: Pendapatan Lembur --}}
                <div class="flex justify-between text-xs font-semibold bg-blue-50 -mx-4 px-4 py-2 border-t border-blue-100">
                    <div class="flex flex-col">
                        <span class="text-blue-700 font-black">Uang Lembur</span>
                        @if(!empty($overtimeDates))
                            <span class="text-[9px] text-slate-400 mt-0.5">({{ $overtimeDates }})</span>
                        @endif
                    </div>
                    <span class="font-black text-blue-700">Rp {{ number_format($overtimePay, 0, ',', '.') }}</span>
                </div>
            </div>

            {{-- Sub-header: Lembur Nasional --}}
            <div class="bg-purple-50 px-4 py-2 text-[9px] font-black text-purple-600 uppercase tracking-wider border-t border-purple-100">Lembur Nasional</div>
            <div class="px-4 py-3 space-y-2">
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Lembur Nasional (HK)</span>
                    <span class="font-black text-slate-600">{{ $nhHk }} Hari</span>
                </div>
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Lembur (Jam)</span>
                    <span class="font-black text-slate-600 font-mono">{{ number_format($nhTotalHours, 1, ',', '.') }} Jam</span>
                </div>
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Uang Lembur / Jam</span>
                    <span class="font-black text-slate-600 font-mono">Rp {{ number_format($nhRateJam, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between text-[10px] text-slate-400 font-semibold">
                    <span>(Uang Lembur / Jam × Jam) × 2</span>
                    <span class="font-mono">({{ number_format($nhRateJam, 0, ',', '.') }} × {{ number_format($nhTotalHours, 1, ',', '.') }}) × 2</span>
                </div>
                {{-- Row 17: Pendapatan Lembur Nasional --}}
                <div class="flex justify-between text-xs font-semibold bg-purple-50 -mx-4 px-4 py-2 border-t border-purple-100">
                    <div class="flex flex-col">
                        <span class="text-purple-700 font-black">Uang Libur Nasional</span>
                        @if(!empty($nhDates))
                            <span class="text-[9px] text-slate-400 mt-0.5">({{ $nhDates }})</span>
                        @endif
                    </div>
                    <span class="font-black text-purple-700">Rp {{ number_format($nhPay, 0, ',', '.') }}</span>
                </div>
            </div>

            {{-- Row 18: Lain-Lain --}}
            <div class="px-4 py-3 border-t border-slate-100">
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Lain-Lain (Allowance)</span>
                    <span class="font-black text-slate-800">Rp {{ number_format($lainLainAllowance, 0, ',', '.') }}</span>
                </div>
            </div>

            {{-- Row 19: Total Pendapatan --}}
            <div class="px-4 py-3 border-t-2 border-emerald-200 bg-emerald-50">
                <div class="flex justify-between text-xs font-black text-emerald-700">
                    <span>Total Pendapatan</span>
                    <span>+ Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ====== POTONGAN ====== --}}
    <div>
        <h3 class="font-black text-xs text-slate-800 mb-3 flex items-center gap-2">
            <span class="w-1.5 h-4 bg-red-500 rounded-full"></span>
            <span>Potongan (Deductions)</span>
        </h3>
        <div class="bg-slate-50/50 rounded-3xl border border-slate-100 overflow-hidden">
            <div class="px-4 py-3 space-y-2.5">

                {{-- Row 22: Potongan Belum Kerja visual dihilangkan atas permintaan user --}}

                {{-- Row 23: Potongan Alfa --}}
                <div class="flex justify-between text-xs font-semibold">
                    <div class="flex flex-col">
                        <span class="text-slate-500">Potongan Alfa</span>
                        @if(!empty($absentDates))
                            <span class="text-[9px] text-red-400 mt-0.5">({{ $absentDates }})</span>
                        @else
                            <span class="text-[9px] text-slate-400 mt-0.5">{{ $unpaidDays }} Hari</span>
                        @endif
                    </div>
                    <span class="font-black text-red-500">- Rp {{ number_format($absentDeduction, 0, ',', '.') }}</span>
                </div>

                {{-- Row 24: Potongan Keterlambatan --}}
                <div class="flex justify-between text-xs font-semibold">
                    <div class="flex flex-col">
                        <span class="text-slate-500">Potongan Keterlambatan</span>
                        @if(!empty($lateDates))
                            <span class="text-[9px] text-red-400 mt-0.5">({{ $lateDates }})</span>
                        @endif
                    </div>
                    <span class="font-black text-red-500">- Rp {{ number_format($latePenalty, 0, ',', '.') }}</span>
                </div>

                {{-- Row 25: Potongan Kasbon --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Potongan Kasbon</span>
                    <span class="font-black text-red-500">- Rp {{ number_format($caDeduction, 0, ',', '.') }}</span>
                </div>

                {{-- Potongan Audit Gudang --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Potongan Audit Gudang</span>
                    <span class="font-black text-red-500">- Rp {{ number_format($potonganAuditGudang, 0, ',', '.') }}</span>
                </div>

                {{-- Potongan Audit Mandiri --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Potongan Audit Mandiri</span>
                    <span class="font-black text-red-500">- Rp {{ number_format($potonganAuditMandiri, 0, ',', '.') }}</span>
                </div>

                {{-- Potongan Audit Sales Area --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Potongan Audit Sales Area</span>
                    <span class="font-black text-red-500">- Rp {{ number_format($potonganAuditSalesArea, 0, ',', '.') }}</span>
                </div>

                @if($potonganAudit > 0)
                {{-- Legacy Potongan Audit --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Potongan Audit (Lama)</span>
                    <span class="font-black text-red-500">- Rp {{ number_format($potonganAudit, 0, ',', '.') }}</span>
                </div>
                @endif

                {{-- Potongan Koperasi (Kasbon) --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Potongan Koperasi (Kasbon)</span>
                    <span class="font-black text-red-500">- Rp {{ number_format($potonganKoperasi, 0, ',', '.') }}</span>
                </div>

                {{-- Potongan Koperasi PPH21 --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Potongan Koperasi PPH21</span>
                    <span class="font-black text-red-500">- Rp {{ number_format($potonganKoperasiPph21, 0, ',', '.') }}</span>
                </div>

                {{-- Claim SP Axis --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Claim SP Axis</span>
                    <span class="font-black text-red-500">- Rp {{ number_format($claimSpAxis, 0, ',', '.') }}</span>
                </div>

                {{-- Claim SP XL --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Claim SP XL</span>
                    <span class="font-black text-red-500">- Rp {{ number_format($claimSpXl, 0, ',', '.') }}</span>
                </div>

                {{-- Claim SP Indosat --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Claim SP Indosat</span>
                    <span class="font-black text-red-500">- Rp {{ number_format($claimSpIndosat, 0, ',', '.') }}</span>
                </div>

                {{-- Claim SP Smartfren --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Claim SP Smartfren</span>
                    <span class="font-black text-red-500">- Rp {{ number_format($claimSpSmartfren, 0, ',', '.') }}</span>
                </div>

                {{-- Claim SP Telkomsel --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Claim SP Telkomsel</span>
                    <span class="font-black text-red-500">- Rp {{ number_format($claimSpTelkomsel, 0, ',', '.') }}</span>
                </div>

                {{-- Row 31: BPJS Ketenagakerjaan --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">BPJS Ketenagakerjaan</span>
                    <span class="font-black text-red-500">- Rp {{ number_format($bpjs, 0, ',', '.') }}</span>
                </div>

                {{-- Row 32: Lain-Lain Deduction --}}
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-slate-500">Lain-Lain (Deduction)</span>
                    <span class="font-black text-red-500">- Rp {{ number_format($lainLainDeduct, 0, ',', '.') }}</span>
                </div>
            </div>

            {{-- Row 33: Total Potongan --}}
            <div class="px-4 py-3 border-t-2 border-red-200 bg-red-50">
                <div class="flex justify-between text-xs font-black text-red-600">
                    <span>Total Potongan</span>
                    <span>- Rp {{ number_format($selectedPayroll->deduction, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ====== EDIT KOMPONEN GAJI ====== --}}
    <div class="bg-slate-50 p-5 rounded-3xl border border-slate-200/60 space-y-4">
        <h4 class="font-black text-xs text-slate-900 flex items-center gap-1.5">
            <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
            <span>Edit Komponen Gaji</span>
        </h4>

        @if(session()->has('success_adjustment'))
            <div class="bg-emerald-50 text-emerald-700 px-4 py-2.5 border border-emerald-100 rounded-2xl font-bold text-[10px] flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4"></path></svg>
                <span>{{ session('success_adjustment') }}</span>
            </div>
        @endif

        <div class="space-y-4">
            <div class="space-y-3">
                <h5 class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Tunjangan & Penambahan</h5>
                <div class="grid grid-cols-2 gap-3 text-[11px] font-bold">
                    <div>
                        <label class="text-slate-400 block mb-1">Tunjangan Jabatan</label>
                        <input type="number" wire:model.defer="tunjangan_jabatan" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Insentif Kehadiran</label>
                        <input type="number" wire:model.defer="insentif_kehadiran" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Bonus</label>
                        <input type="number" wire:model.defer="bonus" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Bonus Program KPI Bulan</label>
                        <input type="number" wire:model.defer="bonus_kpi_bulan" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Bonus Program KPI Q1</label>
                        <input type="number" wire:model.defer="bonus_kpi_q1" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Bonus Program KPI SEMESTER</label>
                        <input type="number" wire:model.defer="bonus_kpi_semester" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Bonus Program Lain-Lain (1)</label>
                        <input type="number" wire:model.defer="bonus_lain_1" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Bonus Program Lain-Lain (2)</label>
                        <input type="number" wire:model.defer="bonus_lain_2" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Bonus Program Lain-Lain (3)</label>
                        <input type="number" wire:model.defer="bonus_lain_3" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Selisih Gaji</label>
                        <input type="number" wire:model.defer="selisih_gaji" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div class="col-span-2">
                        <label class="text-slate-400 block mb-1">Lain-Lain (Allowance)</label>
                        <input type="number" wire:model.defer="lain_lain_allowance" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                </div>
                <div class="space-y-3 pt-2 border-t border-slate-200">
                <h5 class="text-[10px] font-black text-slate-400 uppercase tracking-wider">Potongan & Pengurangan</h5>
                <div class="grid grid-cols-2 gap-3 text-[11px] font-bold">
                    <div>
                        <label class="text-slate-400 block mb-1">Potongan Audit Gudang</label>
                        <input type="number" wire:model.defer="potongan_audit_gudang" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Potongan Audit Mandiri</label>
                        <input type="number" wire:model.defer="potongan_audit_mandiri" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Potongan Audit Sales Area</label>
                        <input type="number" wire:model.defer="potongan_audit_sales_area" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Potongan Koperasi (Kasbon)</label>
                        <input type="number" wire:model.defer="potongan_koprasi" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Potongan Koperasi PPH21</label>
                        <input type="number" wire:model.defer="potongan_koperasi_pph21" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Claim SP Axis</label>
                        <input type="number" wire:model.defer="claim_sp_axis" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Claim SP XL</label>
                        <input type="number" wire:model.defer="claim_sp_xl" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Claim SP Indosat</label>
                        <input type="number" wire:model.defer="claim_sp_indosat" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Claim SP Smartfren</label>
                        <input type="number" wire:model.defer="claim_sp_smartfren" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Claim SP Telkomsel</label>
                        <input type="number" wire:model.defer="claim_sp_telkomsel" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">Potongan Keterlambatan</label>
                        <input type="number" wire:model.defer="potongan_keterlambatan" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div>
                        <label class="text-slate-400 block mb-1">BPJS Ketenagakerjaan</label>
                        <input type="number" wire:model.defer="bpjs_ketenagakerjaan" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                    <div class="col-span-2">
                        <label class="text-slate-400 block mb-1">Lain-Lain (Deduction)</label>
                        <input type="number" wire:model.defer="lain_lain_deduction" class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3 py-2 rounded-xl outline-none text-slate-800">
                    </div>
                </div>
            </div>      </div>

            <button wire:click="updatePayrollComponents" class="w-full bg-slate-955 hover:bg-slate-900 text-white py-3 rounded-2xl font-black text-xs transition-all shadow-md shadow-slate-950/10 cursor-pointer">
                Simpan Penyesuaian
            </button>
        </div>
    </div>

</div>
