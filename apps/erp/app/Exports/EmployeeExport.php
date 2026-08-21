<?php

namespace App\Exports;

use App\Models\Employee;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;

class EmployeeExport implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithEvents
{
    protected $filters;

    public function __construct(array $filters)
    {
        $this->filters = $filters;
    }

    public function array(): array
    {
        $rows = [];
        
        $activeTab = $this->filters['activeTab'] ?? 'active';

        $query = Employee::with(['user', 'outlet', 'position']);

        if ($activeTab === 'deleted') {
            $query->onlyTrashed();
        }

        $query
            // Filter Karyawan Sembunyikan (Hidden)
            ->when($activeTab === 'hidden', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('employee_code', 'like', 'TKCAB%')
                        ->orWhere('nik', 'like', 'TT-%');
                });
            })
            ->when($activeTab !== 'hidden', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('employee_code')
                        ->orWhere('employee_code', 'not like', 'TKCAB%');
                })
                ->where(function ($sub) {
                    $sub->whereNull('nik')
                        ->orWhere('nik', 'not like', 'TT-%');
                });
            })
            // Filter Status Aktif vs Non-Aktif
            ->when($activeTab === 'active', fn($q) => $q->where('is_active', true))
            ->when($activeTab === 'inactive', fn($q) => $q->where('is_active', false))
            ->when($this->filters['search'], function($q) {
                $term = "%{$this->filters['search']}%";
                $q->where(function($query) use ($term) {
                    $query->where('employee_code', 'like', $term)
                          ->orWhere('nik', 'like', $term)
                          ->orWhere('phone_number', 'like', $term)
                          ->orWhere('npwp', 'like', $term)
                          ->orWhere('religion', 'like', $term)
                          ->orWhere('employment_status', 'like', $term)
                          ->orWhereHas('user', function($u) use ($term) {
                              $u->where('name', 'like', $term)
                                ->orWhere('email', 'like', $term);
                          })
                          ->orWhereHas('position', function($p) use ($term) {
                              $p->where('title', 'like', $term);
                          })
                          ->orWhereHas('outlet', function($o) use ($term) {
                              $o->where('name', 'like', $term);
                          });
                });
            })
            ->when($this->filters['filterOutlet'], fn($q) => $q->where('outlet_id', $this->filters['filterOutlet']))
            ->when($this->filters['filterStatus'] !== '', fn($q) => $q->where('is_active', (bool) $this->filters['filterStatus']))
            ->when($this->filters['filterPosition'], fn($q) => $q->where('position_id', $this->filters['filterPosition']))
            ->when($this->filters['filterContractStatus'] === 'expired', fn($q) => $q->where('contract_end', '<', now()))
            ->when($this->filters['filterContractStatus'] === 'soon', fn($q) => $q->whereBetween('contract_end', [now(), now()->addDays(30)]))
            ->when($this->filters['filterContractStatus'] === 'active', fn($q) => $q->where('contract_end', '>', now()->addDays(30)))
            ->when($this->filters['filterContractStatus'] === 'none', fn($q) => $q->whereNull('contract_end'))
            ->when($this->filters['filterEmploymentStatus'], fn($q) => $q->where('employment_status', $this->filters['filterEmploymentStatus']))
            ->when($this->filters['filterWorkingDays'] !== '', fn($q) => $q->where('working_days', (int) $this->filters['filterWorkingDays']));

        $sortField = $this->filters['sortField'] ?? 'created_at';
        $direction = strtolower($this->filters['sortDirection'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        if ($sortField === 'name') {
            $query->orderBy(
                \App\Models\User::select('name')->whereColumn('users.id', 'employees.user_id'),
                $direction
            );
        } elseif ($sortField === 'outlet') {
            $query->orderBy(
                \App\Models\Outlet::select('name')->whereColumn('outlets.id', 'employees.outlet_id'),
                $direction
            );
        } elseif ($sortField === 'position') {
            $query->orderBy(
                \App\Models\Position::select('title')->whereColumn('positions.id', 'employees.position_id'),
                $direction
            );
        } elseif (in_array($sortField, ['employee_code', 'employment_status', 'working_days', 'join_date', 'contract_end', 'is_active', 'created_at'])) {
            $query->orderBy($sortField, $direction);
        } else {
            $query->latest();
        }

        $employees = $query->get();

        $no = 1;
        foreach ($employees as $emp) {
            $statusKepegawaian = match($emp->employment_status) {
                'permanent' => 'Tetap',
                'contract'  => 'Kontrak',
                'probation' => 'Probasi',
                default     => $emp->employment_status
            };

            $maritalStatus = match($emp->marital_status) {
                'single'   => 'Lajang',
                'married'  => 'Menikah',
                'divorced' => 'Cerai',
                default    => $emp->marital_status
            };

            // URL files if uploaded
            $ktpUrl = $emp->doc_ktp ? url('storage/' . $emp->doc_ktp) : '-';
            $kkUrl = $emp->doc_kk ? url('storage/' . $emp->doc_kk) : '-';
            $npwpUrl = $emp->doc_npwp ? url('storage/' . $emp->doc_npwp) : '-';
            $contractUrl = $emp->doc_contract ? url('storage/' . $emp->doc_contract) : '-';

            // Prefix with single quote to force text formatting (prevents scientific notation in Excel)
            $codeText = $emp->employee_code ? "'" . $emp->employee_code : '-';
            $nikText = $emp->nik ? "'" . $emp->nik : '-';
            $phoneText = $emp->phone_number ? "'" . $emp->phone_number : '-';
            $emergencyPhoneText = $emp->emergency_contact ? "'" . $emp->emergency_contact : '-';
            $npwpText = $emp->npwp ? "'" . $emp->npwp : '-';
            $bpjsText = $emp->bpjs_number ? "'" . $emp->bpjs_number : '-';
            $bankAccText = $emp->bank_acc ? "'" . $emp->bank_acc : '-';

            $rows[] = [
                $no++,
                $codeText,
                $emp->user->name ?? '-',
                $emp->user->email ?? '-',
                $nikText,
                $phoneText,
                $emp->gender === 'male' ? 'Laki-laki' : 'Perempuan',
                $emp->place_of_birth ?: '-',
                $emp->date_of_birth ? $emp->date_of_birth->format('Y-m-d') : '-',
                $emp->religion ?: '-',
                $emp->blood_type ?: '-',
                $maritalStatus ?: '-',
                $emp->full_address ?: '-',
                $bankAccText,
                $npwpText,
                $bpjsText,
                $emp->emergency_contact_name ?: '-',
                $emergencyPhoneText,
                $emp->position->title ?? '-',
                $emp->outlet->name ?? '-',
                $emp->outlet->category ?? '-',
                $statusKepegawaian,
                ($emp->working_days ?? 26) . ' Hari',
                $emp->custom_salary ? (float)$emp->custom_salary : '-',
                $emp->join_date ? $emp->join_date->format('Y-m-d') : '-',
                $emp->contract_end ? $emp->contract_end->format('Y-m-d') : '-',
                $emp->is_active ? 'Aktif' : 'Non-Aktif',
                $ktpUrl,
                $kkUrl,
                $npwpUrl,
                $contractUrl
            ];
        }

        return $rows;
    }

    public function headings(): array
    {
        return [
            'No',
            'ID Karyawan',
            'Nama Lengkap',
            'Email',
            'NIK',
            'No. HP',
            'Jenis Kelamin',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Agama',
            'Golongan Darah',
            'Status Pernikahan',
            'Alamat Lengkap',
            'Rekening Bank',
            'NPWP',
            'No BPJS',
            'Nama Kontak Darurat',
            'No HP Darurat',
            'Jabatan',
            'Outlet',
            'Wilayah',
            'Status Kepegawaian',
            'Hari Kerja',
            'Gaji Pokok (Custom)',
            'Tanggal Bergabung',
            'Kontrak Selesai',
            'Status Aktif',
            'Dokumen KTP',
            'Dokumen KK',
            'Dokumen NPWP',
            'Dokumen Kontrak / SK'
        ];
    }

    public function title(): string
    {
        return 'Daftar Karyawan';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                
                // Get highest column and row
                $highestColumn = $sheet->getHighestColumn();
                $highestRow = $sheet->getHighestRow();
                $range = 'A1:' . $highestColumn . $highestRow;
                
                // Set borders
                $sheet->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle(
                    \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN
                );
                
                // Header styling
                $headerRange = 'A1:' . $highestColumn . '1';
                $sheet->getStyle($headerRange)->getFill()->setFillType(
                    \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID
                )->getStartColor()->setARGB('E2E8F0');
                $sheet->getStyle($headerRange)->getFont()->setBold(true);
            },
        ];
    }
}
