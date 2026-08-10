<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $firstPayroll = $payrolls->first();
        $empCode = $firstPayroll->employee->employee_code ?? ($firstPayroll->employee->nik ? 'NIK: ' . $firstPayroll->employee->nik : '');
        $empName = $firstPayroll->employee->user->name ?? 'Karyawan';
        $docTitle = $payrolls->count() === 1 
            ? "Slip Gaji Resmi - {$empCode} {$empName}" 
            : "Slip Gaji Resmi - Massal (" . $payrolls->count() . " Karyawan)";
    @endphp
    <title>{{ $docTitle }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 11px;
            color: #0f172a;
            background: #fff;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .payslip-container {
            page-break-after: always;
            box-sizing: border-box;
            padding: 24px;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            margin-bottom: 30px;
            background: #fff;
        }
        .payslip-container:last-child {
            page-break-after: avoid;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .company-title {
            font-size: 18px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: -0.5px;
            color: #0f172a;
        }
        .company-sub {
            font-size: 9px;
            color: #64748b;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .slip-title {
            text-align: right;
        }
        .slip-title h2 {
            margin: 0;
            font-size: 14px;
            font-weight: 900;
            color: #0f172a;
        }
        .slip-title p {
            margin: 2px 0 0 0;
            font-size: 10px;
            font-family: monospace;
            color: #64748b;
            font-weight: 700;
        }
        .grid-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            background: #f8fafc;
            padding: 14px;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            margin-bottom: 20px;
        }
        .info-group label {
            font-size: 9px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: 800;
            display: block;
            margin-bottom: 2px;
        }
        .info-group span {
            font-size: 12px;
            font-weight: 900;
            color: #0f172a;
        }
        .info-sub {
            font-size: 10px;
            color: #64748b;
            display: block;
            margin-top: 2px;
        }
        .text-right {
            text-align: right;
        }
        .grid-two-col {
            display: flex;
            align-items: stretch;
            gap: 16px;
            margin-bottom: 16px;
        }
        .grid-two-col > .section-box {
            flex: 1;
            width: 50%;
        }
        .section-box {
            background: #f8fafc;
            border: 1px solid #f1f5f9;
            border-radius: 16px;
            padding: 14px 18px;
            margin-bottom: 0;
            display: flex;
            flex-direction: column;
            box-sizing: border-box;
        }
        .section-header {
            font-size: 13px;
            font-weight: 900;
            color: #0f172a;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 8px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .section-content {
            flex: 1;
        }
        .dot-green { width: 8px; height: 8px; border-radius: 50%; background: #10b981; display: inline-block; }
        .dot-red { width: 8px; height: 8px; border-radius: 50%; background: #ef4444; display: inline-block; }
        .dot-blue { width: 8px; height: 8px; border-radius: 50%; background: #2563eb; display: inline-block; }
        
        .row-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 0;
            font-size: 11px;
        }
        .row-item .label { color: #64748b; font-weight: 600; }
        .row-item .val { font-weight: 900; font-family: 'Courier New', Courier, monospace; color: #0f172a; }
        .row-item .val-green { color: #166534; font-weight: 900; }
        .row-item .val-red { color: #dc2626; font-weight: 900; }
        
        .row-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #cbd5e1;
            padding-top: 10px;
            margin-top: auto;
            font-weight: 900;
            font-size: 12px;
        }

        /* Summary Attendance Bar */
        .summary-bar {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            background: #f8fafc;
            padding: 12px;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            margin-bottom: 16px;
            text-align: center;
        }
        .summary-card {
            background: #fff;
            padding: 8px;
            border-radius: 12px;
            border: 1px solid #f1f5f9;
        }
        .summary-card label { font-size: 9px; font-weight: 800; color: #64748b; text-transform: uppercase; display: block; }
        .summary-card span { font-size: 13px; font-weight: 900; display: block; margin-top: 2px; }

        /* Journal Table */
        .journal-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            margin-bottom: 20px;
        }
        .journal-table th {
            background: #f1f5f9;
            color: #64748b;
            font-size: 9px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 8px 10px;
            border-bottom: 1px solid #cbd5e1;
        }
        .journal-table td {
            padding: 6px 10px;
            border-bottom: 1px solid #f1f5f9;
            font-size: 10px;
        }
        .badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 9px;
            font-weight: 800;
        }
        .badge-present { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .badge-sick { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
        .badge-leave { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .badge-dayoff { background: #f1f5f9; color: #64748b; border: 1px solid #cbd5e1; }
        .badge-absent { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }

        .take-home-pay-box {
            background: linear-gradient(to right, #0f172a, #1e293b);
            color: white;
            border-radius: 16px;
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 24px;
        }
        .thp-title { font-size: 10px; font-weight: 900; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; }
        .thp-sub { font-size: 10px; color: #cbd5e1; margin-top: 2px; }
        .thp-amount { font-size: 22px; font-weight: 900; font-family: 'Courier New', Courier, monospace; color: #34d399; }

        .signature-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 40px;
            text-align: center;
            font-size: 10px;
            font-weight: 700;
        }
        .sig-title { color: #94a3b8; margin-bottom: 50px; display: block; }
        .sig-name { color: #0f172a; font-weight: 900; border-top: 1px solid #cbd5e1; padding-top: 6px; display: inline-block; min-width: 140px; }

        .no-print-btn {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #0f172a;
            color: white;
            padding: 12px 24px;
            border-radius: 30px;
            font-weight: 800;
            font-size: 13px;
            border: none;
            cursor: pointer;
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
            z-index: 9999;
        }
        @media print {
            .no-print-btn { display: none; }
            .payslip-container { border: none; border-radius: 0; padding: 0; margin-bottom: 0; }
        }
    </style>
</head>
<body>

    <button onclick="window.print()" class="no-print-btn">🖨️ Cetak / Simpan Sebagai PDF</button>

    @foreach($payrolls as $payroll)
        @php
            $snap = is_array($payroll->base_snap) ? $payroll->base_snap : [];
            $base        = (float)($snap['base'] ?? 0);
            $workingDays = (int)($snap['days_in_month'] ?? 26);
            $dailyBase   = $workingDays > 0 ? $base / $workingDays : 0;
            $rawNormalHk = isset($snap['normal_hk_dikerjakan']) ? (int)$snap['normal_hk_dikerjakan'] : ($snap['approved_days'] ?? 0);
            $normalHk    = min($rawNormalHk, $workingDays);
            $gajiDikerjakan = round($dailyBase * $normalHk);

            $detail = $payrollDetails[$payroll->id] ?? [];
            $dailyBreakdown = $detail['daily_breakdown'] ?? [];
            $lateCount      = count($detail['late_dates'] ?? []);
            $absentCount    = count($detail['absent_dates'] ?? []);
            $overtimeHours  = (float)($snap['overtime_hours'] ?? 0);

            $allowancesDynamic = $snap['allowances_dynamic'] ?? [];
            $deductionsDynamic = $snap['deductions_dynamic'] ?? [];
        @endphp

        <div class="payslip-container">
            <!-- Header Logo -->
            <div class="header">
                <div>
                    <div class="company-title">PT MITRA SUBUR BERKAH</div>
                    <div class="company-sub">Sistem Penggajian Mitra & Staff</div>
                </div>
                <div class="slip-title">
                    <h2>SLIP GAJI RESMI</h2>
                    <p>#PAY-{{ $payroll->id }}-{{ $payroll->year }}</p>
                </div>
            </div>

            <!-- Employee Details Grid -->
            <div class="grid-info">
                <div class="info-group">
                    <label>Nama Karyawan</label>
                    <span>{{ $payroll->employee->user->name ?? '-' }}</span>
                    <span class="info-sub">{{ $payroll->employee->employee_code ?? 'NIK: ' . $payroll->employee->nik }}</span>
                </div>
                <div class="info-group text-right">
                    <label>Jabatan & Outlet</label>
                    <span>{{ $payroll->employee->position->title ?? '-' }}</span>
                    <span class="info-sub">{{ $payroll->employee->outlet->name ?? '-' }}</span>
                </div>
                <div class="info-group">
                    <label>Status Karyawan & Masa Kerja</label>
                    <span>{{ $detail['employment_status'] ?? 'Tetap' }}</span>
                    <span class="info-sub">Masa Kerja: {{ $detail['tenure'] ?? '-' }}</span>
                </div>
                <div class="info-group text-right">
                    <label>Rekening Bank Pembayaran</label>
                    <span>{{ $detail['bank_name'] ?? 'BCA' }} - {{ $detail['bank_account'] ?? '-' }}</span>
                    <span class="info-sub">a.n {{ $detail['bank_holder'] ?? '-' }}</span>
                </div>
                <div class="info-group">
                    <label>Identitas Pajak & BPJS</label>
                    <span>NPWP: {{ $detail['npwp'] ?? '-' }}</span>
                    <span class="info-sub">BPJS: {{ $detail['bpjs_number'] ?? '-' }}</span>
                </div>
                <div class="info-group text-right">
                    <label>Periode & Tanggal Cetak</label>
                    <span>{{ \Carbon\Carbon::create($payroll->year, $payroll->month, 1)->translatedFormat('F Y') }}</span>
                    <span class="info-sub">Tgl Cetak: {{ $payroll->created_at->format('d M Y') }}</span>
                </div>
            </div>

            <!-- Grid 2 Kolom: Pendapatan Kiri, Potongan Kanan -->
            <div class="grid-two-col">
                <!-- Earnings Section -->
                <div class="section-box">
                    <div class="section-header"><span class="dot-green"></span> Pendapatan</div>
                    <div class="section-content">
                        <div class="row-item">
                            <span class="label">Gaji Pokok (Acuan)</span>
                            <span class="val">Rp {{ number_format($base, 0, ',', '.') }} ({{ $workingDays }} HK)</span>
                        </div>
                        <div class="row-item">
                            <span class="label">Gaji Harian</span>
                            <span class="val">Rp {{ number_format($dailyBase, 0, ',', '.') }}</span>
                        </div>
                        <div class="row-item">
                            <span class="label">HK Normal (Dikerjakan)</span>
                            <span class="val">{{ $normalHk }} / {{ $workingDays }} Hari</span>
                        </div>
                        <div class="row-item">
                            <span class="label">Gaji (HK Normal Dikerjakan)</span>
                            <span class="val-green">Rp {{ number_format($gajiDikerjakan, 0, ',', '.') }}</span>
                        </div>

                        @if(!empty($allowancesDynamic))
                            @foreach($allowancesDynamic as $allowance)
                                @if(($allowance['amount'] ?? 0) > 0)
                                    <div class="row-item">
                                        <span class="label">{{ $allowance['label'] }}</span>
                                        <span class="val-green">Rp {{ number_format($allowance['amount'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                            @endforeach
                        @else
                            @if(($snap['tunjangan_jabatan'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Tunjangan Jabatan</span><span class="val-green">Rp {{ number_format($snap['tunjangan_jabatan'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['meal'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Uang Makan</span><span class="val-green">Rp {{ number_format($snap['meal'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['transport'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Uang Transport</span><span class="val-green">Rp {{ number_format($snap['transport'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['insentif_kehadiran'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Insentif Kehadiran</span><span class="val-green">Rp {{ number_format($snap['insentif_kehadiran'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['bonus'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Bonus</span><span class="val-green">Rp {{ number_format($snap['bonus'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['bonus_kpi_bulan'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Bonus Program KPI Bulan</span><span class="val-green">Rp {{ number_format($snap['bonus_kpi_bulan'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['bonus_kpi_q1'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Bonus Program KPI Q1</span><span class="val-green">Rp {{ number_format($snap['bonus_kpi_q1'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['bonus_kpi_semester'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Bonus Program KPI SEMESTER</span><span class="val-green">Rp {{ number_format($snap['bonus_kpi_semester'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['bonus_lain_1'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Bonus Program Lain-Lain (1)</span><span class="val-green">Rp {{ number_format($snap['bonus_lain_1'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['bonus_lain_2'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Bonus Program Lain-Lain (2)</span><span class="val-green">Rp {{ number_format($snap['bonus_lain_2'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['bonus_lain_3'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Bonus Program Lain-Lain (3)</span><span class="val-green">Rp {{ number_format($snap['bonus_lain_3'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['selisih_gaji'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Selisih Gaji</span><span class="val-green">Rp {{ number_format($snap['selisih_gaji'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['extra_days_pay'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Kelebihan Hari Kerja (HK)</span><span class="val-green">Rp {{ number_format($snap['extra_days_pay'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['overtime_pay'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Uang Lembur Normal</span><span class="val-green">Rp {{ number_format($snap['overtime_pay'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['national_holiday_pay'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Uang Libur Nasional</span><span class="val-green">Rp {{ number_format($snap['national_holiday_pay'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['upmk_leave_payout']['total'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Uang Cuti (UPMK / Encashment)</span><span class="val-green">Rp {{ number_format($snap['upmk_leave_payout']['total'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['lain_lain_allowance'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Lain-Lain (Allowance)</span><span class="val-green">Rp {{ number_format($snap['lain_lain_allowance'], 0, ',', '.') }}</span></div>
                            @endif
                        @endif
                    </div>

                    <div class="row-total">
                        <span>Total Pendapatan</span>
                        <span style="color: #10b981;">Rp {{ number_format($payroll->incentive + $gajiDikerjakan, 0, ',', '.') }}</span>
                    </div>
                </div>

                <!-- Deductions Section -->
                <div class="section-box">
                    <div class="section-header"><span class="dot-red"></span> Potongan</div>
                    <div class="section-content">
                        @if(!empty($deductionsDynamic))
                            @foreach($deductionsDynamic as $deduction)
                                @if(($deduction['amount'] ?? 0) > 0)
                                    <div class="row-item">
                                        <span class="label">{{ $deduction['label'] }}</span>
                                        <span class="val-red">-Rp {{ number_format($deduction['amount'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                            @endforeach
                        @else
                            @if(($snap['absent_deduction'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Potongan Absen / Alpha</span><span class="val-red">-Rp {{ number_format($snap['absent_deduction'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['potongan_keterlambatan'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Potongan Keterlambatan</span><span class="val-red">-Rp {{ number_format($snap['potongan_keterlambatan'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['ca_deduction'] ?? 0) > 0 || ($snap['pending_deduction'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Potongan Kasbon</span><span class="val-red">-Rp {{ number_format(max($snap['ca_deduction'] ?? 0, $snap['pending_deduction'] ?? 0), 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['potongan_audit_gudang'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Potongan Audit Gudang</span><span class="val-red">-Rp {{ number_format($snap['potongan_audit_gudang'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['potongan_audit_mandiri'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Potongan Audit Mandiri</span><span class="val-red">-Rp {{ number_format($snap['potongan_audit_mandiri'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['potongan_audit_sales_area'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Potongan Audit Sales Area</span><span class="val-red">-Rp {{ number_format($snap['potongan_audit_sales_area'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['potongan_koprasi'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Potongan Koperasi (Kasbon)</span><span class="val-red">-Rp {{ number_format($snap['potongan_koprasi'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['potongan_koperasi_pph21'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Potongan Koperasi PPH21</span><span class="val-red">-Rp {{ number_format($snap['potongan_koperasi_pph21'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['claim_sp_axis'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Claim SP Axis</span><span class="val-red">-Rp {{ number_format($snap['claim_sp_axis'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['claim_sp_xl'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Claim SP XL</span><span class="val-red">-Rp {{ number_format($snap['claim_sp_xl'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['claim_sp_indosat'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Claim SP Indosat</span><span class="val-red">-Rp {{ number_format($snap['claim_sp_indosat'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['claim_sp_smartfren'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Claim SP Smartfren</span><span class="val-red">-Rp {{ number_format($snap['claim_sp_smartfren'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['claim_sp_telkomsel'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Claim SP Telkomsel</span><span class="val-red">-Rp {{ number_format($snap['claim_sp_telkomsel'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['bpjs_ketenagakerjaan'] ?? 0) > 0)
                                <div class="row-item"><span class="label">BPJS Ketenagakerjaan</span><span class="val-red">-Rp {{ number_format($snap['bpjs_ketenagakerjaan'], 0, ',', '.') }}</span></div>
                            @endif
                            @if(($snap['lain_lain_deduction'] ?? 0) > 0)
                                <div class="row-item"><span class="label">Lain-Lain (Deduction)</span><span class="val-red">-Rp {{ number_format($snap['lain_lain_deduction'], 0, ',', '.') }}</span></div>
                            @endif
                        @endif
                    </div>

                    <div class="row-total">
                        <span>Total Potongan</span>
                        <span style="color: #ef4444;">Rp {{ number_format($payroll->deduction, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <!-- Attendance Journal Page (Gambar 3-4 Style) -->
            @if(!empty($dailyBreakdown))
                <div style="margin-top: 20px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px; margin-bottom: 14px;">
                        <div>
                            <div style="font-size: 13px; font-weight: 900; text-transform: uppercase; color: #0f172a;">RINCIAN ABSENSI & UPAH HARIAN LENGKAP</div>
                            <div style="font-size: 9px; color: #64748b; font-weight: 600;">Jurnal lengkap kehadiran, tempat tugas, lembur, serta denda keterlambatan per tanggal.</div>
                        </div>
                        <span style="background: #eff6ff; color: #1d4ed8; font-size: 9px; font-weight: 800; padding: 4px 10px; border-radius: 12px; border: 1px solid #bfdbfe;">
                            {{ count($dailyBreakdown) }} Hari Terjurnal
                        </span>
                    </div>

                    <!-- Summary Bar Cards (7 Indikator Absensi Lengkap) -->
                    @php
                        $dayoffCount = $detail['dayoff_count'] ?? 0;
                        $leaveCount  = $detail['leave_count'] ?? 0;
                        $permitCount = $detail['permit_count'] ?? 0;
                        $sickCount   = $detail['sick_count'] ?? 0;
                    @endphp
                    <div class="summary-bar" style="display: grid; grid-template-columns: repeat(7, 1fr); gap: 6px;">
                        <div class="summary-card">
                            <label>HADIR NORMAL</label>
                            <span style="color: #059669;">{{ $normalHk }} Hari</span>
                        </div>
                        <div class="summary-card">
                            <label>OFF / LIBUR</label>
                            <span style="color: #64748b;">{{ $dayoffCount }} Hari</span>
                        </div>
                        <div class="summary-card">
                            <label>CUTI</label>
                            <span style="color: #2563eb;">{{ $leaveCount }} Hari</span>
                        </div>
                        <div class="summary-card">
                            <label>IZIN / SAKIT</label>
                            <span style="color: #d97706;">{{ $permitCount + $sickCount }} Hari</span>
                        </div>
                        <div class="summary-card">
                            <label>TERLAMBAT</label>
                            <span style="color: #d97706;">{{ $lateCount }} Kali</span>
                        </div>
                        <div class="summary-card">
                            <label>LEMBUR</label>
                            <span style="color: #2563eb;">{{ $overtimeHours }} Jam</span>
                        </div>
                        <div class="summary-card">
                            <label>ALFA / UNPAID</label>
                            <span style="color: #dc2626;">{{ $absentCount }} Hari</span>
                        </div>
                    </div>

                    <!-- Detailed Attendance Journal Table -->
                    <table class="journal-table">
                        <thead>
                            <tr>
                                <th>TANGGAL</th>
                                <th>SHIFT / JADWAL</th>
                                <th>CABANG JAGA</th>
                                <th style="text-align: center;">JAM ABSEN</th>
                                <th style="text-align: center;">STATUS & KETERANGAN</th>
                                <th style="text-align: right;">UPAH POKOK</th>
                                <th style="text-align: right;">LEMBUR / PENALTY</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($dailyBreakdown as $day)
                                <tr>
                                    <td>
                                        <strong style="color: #0f172a;">{{ $day['date_formatted'] }}</strong>
                                        <div style="font-size: 8.5px; color: #64748b;">{{ $day['day_name'] }}</div>
                                    </td>
                                    <td>
                                        <span style="font-weight: 700; color: #334155; font-size: 9.5px;">{{ $day['shift_name'] ?? 'Reguler' }}</span>
                                    </td>
                                    <td>
                                        @if($day['outlet_name'] !== '-')
                                            <span style="background: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-weight: 700;">{{ $day['outlet_name'] }}</span>
                                        @else
                                            <span style="color: #cbd5e1;">-</span>
                                        @endif
                                    </td>
                                    <td style="text-align: center; font-family: monospace; font-weight: 700;">
                                        @if($day['clock_in'] !== '-')
                                            {{ $day['clock_in'] }} - {{ $day['clock_out'] }}
                                        @else
                                            <span style="color: #cbd5e1;">-</span>
                                        @endif
                                    </td>
                                    <td style="text-align: center;">
                                        @if(in_array($day['status'], ['present', 'forgot'], true))
                                            <span class="badge badge-present">Hadir</span>
                                        @elseif($day['status'] === 'sick')
                                            <span class="badge badge-sick">Sakit</span>
                                            @if(!empty($day['leave_type_name']))
                                                <div style="font-size: 8px; color: #b45309; font-weight: 700; mt-0.5;">{{ $day['leave_type_name'] }}</div>
                                            @endif
                                        @elseif($day['status'] === 'permit')
                                            <span class="badge badge-leave">Izin</span>
                                            @if(!empty($day['leave_type_name']))
                                                <div style="font-size: 8px; color: #1d4ed8; font-weight: 700; mt-0.5;">{{ $day['leave_type_name'] }}</div>
                                            @endif
                                        @elseif($day['status'] === 'leave')
                                            <span class="badge badge-leave">Cuti</span>
                                            @if(!empty($day['leave_type_name']))
                                                <div style="font-size: 8px; color: #1d4ed8; font-weight: 700; mt-0.5;">{{ $day['leave_type_name'] }}</div>
                                            @endif
                                        @elseif($day['is_dayoff'] || $day['status'] === 'dayoff')
                                            <span class="badge badge-dayoff">OFF / Libur</span>
                                        @else
                                            <span class="badge badge-absent">Alfa</span>
                                        @endif
                                    </td>
                                    <td style="text-align: right; font-family: monospace; font-weight: 800;">
                                        @if($day['daily_pay'] > 0)
                                            Rp {{ number_format($day['daily_pay'], 0, ',', '.') }}
                                        @else
                                            <span style="color: #cbd5e1;">Rp 0</span>
                                        @endif
                                    </td>
                                    <td style="text-align: right; font-family: monospace; font-weight: 800;">
                                        @if($day['overtime_hours'] > 0)
                                            <div style="color: #2563eb;">+Rp {{ number_format($day['overtime_pay'], 0, ',', '.') }} ({{ $day['overtime_hours'] }}j)</div>
                                        @endif
                                        @if($day['late_minutes'] > 0)
                                            <div style="color: #dc2626;">-Rp {{ number_format($day['late_penalty'], 0, ',', '.') }} ({{ $day['late_minutes'] }}m)</div>
                                        @endif
                                        @if($day['overtime_hours'] == 0 && $day['late_minutes'] == 0)
                                            <span style="color: #cbd5e1;">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <!-- Grand Total Take Home Pay -->
            <div class="take-home-pay-box">
                <div>
                    <div class="thp-title">TOTAL GAJI BERSIH DITERIMA (NET PAY)</div>
                    <div class="thp-sub">Telah didepositokan secara resmi ke rekening terdaftar.</div>
                </div>
                <div class="thp-amount">Rp {{ number_format($payroll->net_pay, 0, ',', '.') }}</div>
            </div>

            <!-- Signature Section -->
            <div class="signature-grid">
                <div>
                    <span class="sig-title">Penerima</span>
                    <span class="sig-name">{{ $payroll->employee->user->name ?? '-' }}</span>
                </div>
                <div>
                    <span class="sig-title">Owner PT Mitra Subur Berkah</span>
                    <span class="sig-name">Management</span>
                </div>
            </div>
        </div>
    @endforeach

    @if($autoPrint)
        <script>
            window.addEventListener('load', function() {
                setTimeout(function() {
                    window.print();
                }, 500);
            });
        </script>
    @endif
</body>
</html>
