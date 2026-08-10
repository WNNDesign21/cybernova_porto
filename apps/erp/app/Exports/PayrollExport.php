<?php

namespace App\Exports;

use App\Models\Payroll;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use Carbon\Carbon;

class PayrollExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithEvents
{
    protected $month;
    protected $year;

    public function __construct(int $month, int $year)
    {
        $this->month = $month;
        $this->year = $year;
    }

    public function array(): array
    {
        $rows = [];
        
        $payrolls = Payroll::with(['employee.user', 'employee.position'])
            ->where('month', $this->month)
            ->where('year', $this->year)
            ->get();

        $no = 1;
        foreach ($payrolls as $p) {
            $snap = is_array($p->base_snap) ? $p->base_snap : [];
            
            $base = (float)($snap['base'] ?? 0);
            $tunjJabatan = (float)($snap['tunjangan_jabatan'] ?? 0);
            $meal = (float)($snap['meal'] ?? 0);
            $transport = (float)($snap['transport'] ?? 0);
            $insentifKehadiran = (float)($snap['insentif_kehadiran'] ?? 0);
            $bonus = (float)($snap['bonus'] ?? 0);
            $selisihGaji = (float)($snap['selisih_gaji'] ?? 0);
            $overtimePay = (float)($snap['overtime_pay'] ?? 0);
            $overtimeHours = (float)($snap['overtime_hours'] ?? 0);
            $lainAllowance = (float)($snap['lain_lain_allowance'] ?? 0);

            $totalEarnings = $base + $p->incentive;

            $unpaidDays = (int)($snap['unpaid_days'] ?? 0);
            $absentDeduction = (float)($snap['absent_deduction'] ?? 0);
            $potonganKeterlambatan = (float)($snap['potongan_keterlambatan'] ?? 0);
            $caDeduction = (float)($snap['ca_deduction'] ?? 0);
            $potonganAudit = (float)($snap['potongan_audit'] ?? 0);
            $potonganKoprasi = (float)($snap['potongan_koprasi'] ?? 0);
            $claimSpAxis = (float)($snap['claim_sp_axis'] ?? 0);
            $claimSpXl = (float)($snap['claim_sp_xl'] ?? 0);
            $claimSpIndosat = (float)($snap['claim_sp_indosat'] ?? 0);
            $bpjsKetenagakerjaan = (float)($snap['bpjs_ketenagakerjaan'] ?? 0);
            $lainDeduction = (float)($snap['lain_lain_deduction'] ?? 0);

            $totalDeductions = (float)$p->deduction;
            $netPay = (float)$p->net_pay;

            $rows[] = [
                $no,
                $p->employee?->employee_code ?? '-',
                $p->employee?->user?->name ?? '-',
                $p->employee?->position?->title ?? '-',
                $p->outlet?->code ?? '-',
                $base,
                $tunjJabatan,
                $meal,
                $transport,
                $insentifKehadiran,
                $bonus,
                $selisihGaji,
                $overtimePay,
                $overtimeHours,
                $lainAllowance,
                $totalEarnings,
                $unpaidDays,
                $absentDeduction,
                $potonganKeterlambatan,
                $caDeduction,
                $potonganAudit,
                $potonganKoprasi,
                $claimSpAxis,
                $claimSpXl,
                $claimSpIndosat,
                $bpjsKetenagakerjaan,
                $lainDeduction,
                $totalDeductions,
                $netPay
            ];
            $no++;
        }

        // Add summary totals row
        if (count($rows) > 0) {
            $totalRow = [
                '', '', 'TOTAL', '', '',
                array_sum(array_column($rows, 5)), // Gaji Pokok
                array_sum(array_column($rows, 6)), // Tunj. Jabatan
                array_sum(array_column($rows, 7)), // Tunj. Makan
                array_sum(array_column($rows, 8)), // Tunj. Transport
                array_sum(array_column($rows, 9)), // Insentif Kehadiran
                array_sum(array_column($rows, 10)), // Bonus
                array_sum(array_column($rows, 11)), // Selisih Gaji
                array_sum(array_column($rows, 12)), // Uang Lembur
                array_sum(array_column($rows, 13)), // Jam Lembur
                array_sum(array_column($rows, 14)), // Lain-Lain Allowance
                array_sum(array_column($rows, 15)), // Total Pendapatan
                array_sum(array_column($rows, 16)), // Hari Alfa
                array_sum(array_column($rows, 17)), // Potongan Alfa
                array_sum(array_column($rows, 18)), // Potongan Keterlambatan
                array_sum(array_column($rows, 19)), // Potongan Kasbon
                array_sum(array_column($rows, 20)), // Potongan Audit
                array_sum(array_column($rows, 21)), // Potongan Koperasi
                array_sum(array_column($rows, 22)), // Claim SP Axis
                array_sum(array_column($rows, 23)), // Claim SP XL
                array_sum(array_column($rows, 24)), // Claim SP Indosat
                array_sum(array_column($rows, 25)), // BPJS Ketenagakerjaan
                array_sum(array_column($rows, 26)), // Lain-Lain Deduction
                array_sum(array_column($rows, 27)), // Total Potongan
                array_sum(array_column($rows, 28)), // Gaji Bersih
            ];
            $rows[] = $totalRow;
        }

        return $rows;
    }

    public function headings(): array
    {
        return [
            'No', 'Kode Karyawan', 'Nama Karyawan', 'Jabatan', 'Outlet',
            'Gaji Pokok', 'Tunj. Jabatan', 'Tunj. Makan', 'Tunj. Transport',
            'Insentif Kehadiran', 'Bonus', 'Selisih Gaji', 'Uang Lembur', 'Jam Lembur', 'Lain-Lain (Allowance)',
            'Total Pendapatan', 'Hari Alfa', 'Potongan Alfa', 'Potongan Keterlambatan',
            'Potongan Kasbon', 'Potongan Audit', 'Potongan Koperasi', 'Claim SP Axis', 'Claim SP XL',
            'Claim SP Indosat', 'BPJS Ketenagakerjaan', 'Lain-Lain (Deduction)', 'Total Potongan', 'Gaji Bersih (Net Pay)'
        ];
    }

    public function title(): string
    {
        $monthName = date('F', mktime(0, 0, 0, $this->month, 1));
        return 'Payroll ' . $monthName . ' ' . $this->year;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestColumn = $sheet->getHighestColumn();
                $highestRow = $sheet->getHighestRow();
                
                // Style header row (Row 1)
                $sheet->getStyle('A1:' . $highestColumn . '1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['argb' => 'FFFFFFFF'],
                        'size' => 10,
                    ],
                    'fill' => [
                        'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                        'startColor' => ['argb' => 'FF1E293B'], // Premium Dark Slate
                    ],
                    'alignment' => [
                        'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                        'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // Bold total row
                $sheet->getStyle('A' . $highestRow . ':' . $highestColumn . $highestRow)->getFont()->setBold(true);

                // Currency Formats
                foreach (['F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'O', 'P', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z', 'AA', 'AB', 'AC'] as $colLetter) {
                    $sheet->getStyle("{$colLetter}2:{$colLetter}{$highestRow}")
                        ->getNumberFormat()
                        ->setFormatCode('_-* #,##0_-;\-* #,##0_-;_-* "-"_-;_-@_-');
                }
            },
        ];
    }
}
