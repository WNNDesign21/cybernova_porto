<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use Carbon\Carbon;

class AttendanceRecapExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithEvents
{
    protected $data;
    protected $month;
    protected $year;

    public function __construct(array $data, int $month, int $year)
    {
        $this->data = $data;
        $this->month = (int)$month;
        $this->year = (int)$year;
    }

    private function getLimitDay(): int
    {
        $currentYear = Carbon::now()->year;
        $currentMonth = Carbon::now()->month;
        $currentDay = Carbon::now()->day;
        $daysInMonth = Carbon::create($this->year, $this->month, 1)->daysInMonth;

        if ($this->year === $currentYear && $this->month === $currentMonth) {
            return $currentDay;
        } elseif ($this->year > $currentYear || ($this->year === $currentYear && $this->month > $currentMonth)) {
            return 0; // Future period
        } else {
            return $daysInMonth; // Past period
        }
    }

    public function array(): array
    {
        $rows = [];
        $limitDay = $this->getLimitDay();
        $allShifts = \App\Helpers\ShiftHelper::getShifts();

        foreach ($this->data as $item) {
            $employee = $item['employee'];
            $userName = $employee->user->name ?? '';
            if (str_contains(strtolower($userName), 'mantan karyawan') || str_contains(strtolower($userName), 'sistem')) {
                continue;
            }

            $empCode = $employee->employee_code ?? '-';
            $empName = $employee->user->name ?? '-';
            $positionTitle = $employee->position->title ?? '-';

            $attendancesByDay = $item['attendances']->groupBy(function($att) {
                return Carbon::parse($att->clock_in ?? $att->created_at)->day;
            });

            for ($day = 1; $day <= $limitDay; $day++) {
                $dateObj = Carbon::create($this->year, $this->month, $day);
                $dateStrFormatted = $dateObj->format('Y-m-d');
                $outletCode = $employee->getOutletForDate($dateObj)->code ?? ($employee->outlet->code ?? 'OFFICE');

                $statusStr = 'Alfa';
                $shiftName = '-';
                $schedIn = '-';
                $schedOut = '-';
                $clockIn = '-';
                $clockOut = '-';
                $lateness = '-';
                $overtimeStr = 'Tidak';
                $overtimeHoursStr = '-';

                if ($attendancesByDay->has($day)) {
                    $attendance = $attendancesByDay->get($day)->first();
                    $status = $attendance->status;
                    $approval = $attendance->approval_status;

                    if ($approval === 'tier2_approved') {
                        if ($status === 'present' || $status === 'forgot') {
                            $statusStr = 'Hadir';
                        } elseif ($status === 'sick') {
                            $statusStr = 'Sakit';
                        } elseif ($status === 'leave') {
                            $statusStr = 'Izin';
                        } else {
                            $statusStr = 'Hadir';
                        }
                    } elseif ($approval === 'rejected') {
                        $statusStr = 'Ditolak';
                    } else {
                        $statusStr = 'Pending';
                    }

                    $shiftName = $attendance->shift_name ?? '-';
                    if (!empty($shiftName) && isset($allShifts[strtolower(trim($shiftName))])) {
                        $schedIn = $allShifts[strtolower(trim($shiftName))]['in'];
                        $schedOut = $allShifts[strtolower(trim($shiftName))]['out'];
                    }

                    $clockIn = $attendance->clock_in ? Carbon::parse($attendance->clock_in)->format('H:i') : '-';
                    $clockOut = $attendance->clock_out ? Carbon::parse($attendance->clock_out)->format('H:i') : '-';

                    $lateMins = abs((float)\App\Helpers\ShiftHelper::getLateMinutes($shiftName, $attendance->clock_in));
                    if ($statusStr === 'Hadir' && $lateMins > 0) {
                        $lateness = 'Ya (' . $lateMins . ' mnt)';
                    } elseif ($statusStr === 'Hadir') {
                        $lateness = 'Tidak';
                    }

                    $overtimeHours = (float)($attendance->overtime_hours ?? 0);
                    if ($overtimeHours > 0) {
                        $overtimeStr = 'Ya';
                        $overtimeHoursStr = $overtimeHours . ' Jam';
                    }
                }

                $rows[] = [
                    $dateStrFormatted,
                    $empCode,
                    $empName,
                    $positionTitle,
                    $outletCode,
                    $statusStr,
                    $shiftName,
                    $schedIn,
                    $schedOut,
                    $clockIn,
                    $clockOut,
                    $lateness,
                    $overtimeStr,
                    $overtimeHoursStr
                ];
            }
        }

        return $rows;
    }

    public function headings(): array
    {
        return [
            'Tanggal',
            'Kode Karyawan',
            'Nama Karyawan',
            'Jabatan',
            'Outlet',
            'Status',
            'Shift',
            'Jadwal Masuk',
            'Jadwal Pulang',
            'Jam Masuk',
            'Jam Keluar',
            'Keterlambatan',
            'Lembur?',
            'Lama Lembur'
        ];
    }

    public function title(): string
    {
        $monthName = date('F', mktime(0, 0, 0, $this->month, 1));
        return 'Rekap Absensi ' . $monthName . ' ' . $this->year;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                
                // Get highest column and row
                $highestColumn = $sheet->getHighestColumn();
                $highestRow = $sheet->getHighestRow();
                
                // Enable AutoFilter for the header row (row 1)
                $sheet->setAutoFilter('A1:' . $highestColumn . '1');
                
                // Freeze pane: Columns A-E and Row 1
                $sheet->freezePane('F2');
                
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

                // Style data rows (Row 2 to highestRow)
                $sheet->getStyle('A2:' . $highestColumn . $highestRow)->applyFromArray([
                    'font' => [
                        'size' => 10,
                    ],
                    'alignment' => [
                        'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                    ],
                ]);
            },
        ];
    }
}
