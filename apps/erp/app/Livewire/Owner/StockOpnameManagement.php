<?php

namespace App\Livewire\Owner;

use App\Models\StockOpnameReport;
use App\Models\Outlet;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class StockOpnameManagement extends Component
{
    use WithPagination;

    public string  $activeTab    = 'all'; // 'all', 'pending', 'flagged', 'reviewed', 'resolved'
    public string  $viewMode     = 'grid';
    public ?int    $detailId     = null;
    public string  $ownerNotes   = '';
    public string  $filterOutlet = '';
    public string  $filterDate   = '';
    public string  $filterMonth  = '';
    public string  $filterStatus = ''; // empty string means all reports

    public function mount(): void
    {
        \App\Services\UniversalApprovalService::syncStockOpnameApprovalLogs();
    }

    protected $listeners = ['refreshList' => '$refresh'];

    public function openDetail(int $id): void
    {
        $this->detailId   = $id;
        $this->ownerNotes = StockOpnameReport::find($id)?->owner_notes ?? '';
    }

    public function closeDetail(): void
    {
        $this->detailId   = null;
        $this->ownerNotes = '';
    }

    public function markReviewed(): void
    {
        $report = StockOpnameReport::findOrFail($this->detailId);
        if ($report->revisions()->count() === 0) {
            $report->recordRevision('initial', $report->employee?->user_id ?? Auth::id());
        }

        $report->update([
            'status'      => 'reviewed',
            'owner_notes' => $this->ownerNotes ?: null,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);
        $report->recordRevision('reviewed', Auth::id());

        session()->flash('success', 'Laporan berhasil ditandai Sudah Ditinjau.');
        $this->closeDetail();
    }

    public function markFlagged(): void
    {
        $this->validate(['ownerNotes' => 'required|string|min:5'], [], ['ownerNotes' => 'Catatan']);
        $report = StockOpnameReport::findOrFail($this->detailId);
        if ($report->revisions()->count() === 0) {
            $report->recordRevision('initial', $report->employee?->user_id ?? Auth::id());
        }

        $report->update([
            'status'      => 'flagged',
            'owner_notes' => $this->ownerNotes,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);
        $report->recordRevision('flagged', Auth::id());

        session()->flash('success', 'Laporan berhasil ditandai Perlu Tindak Lanjut.');
        $this->closeDetail();
    }

    public function markResolved(): void
    {
        $report = StockOpnameReport::findOrFail($this->detailId);
        if ($report->revisions()->count() === 0) {
            $report->recordRevision('initial', $report->employee?->user_id ?? Auth::id());
        }

        $report->update([
            'status'      => 'resolved',
            'owner_notes' => $this->ownerNotes ?: $report->owner_notes,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);
        $report->recordRevision('resolved', Auth::id());

        session()->flash('success', 'Laporan telah ditandai Selesai.');
        $this->closeDetail();
    }

    public function resetToStatus(string $status): void
    {
        $report = StockOpnameReport::findOrFail($this->detailId);
        if ($report->revisions()->count() === 0) {
            $report->recordRevision('initial', $report->employee?->user_id ?? Auth::id());
        }

        $report->update([
            'status'      => $status,
            'owner_notes' => $this->ownerNotes ?: $report->owner_notes,
        ]);
        $report->recordRevision($status, Auth::id());

        session()->flash('success', 'Status laporan diubah.');
        $this->closeDetail();
    }

    public function exportExcel()
    {
        $query = StockOpnameReport::with(['employee.user', 'outlet', 'reviewer'])
            ->when($this->filterOutlet, fn($q) => $q->where('outlet_id', $this->filterOutlet))
            ->when($this->filterDate,   fn($q) => $q->whereDate('work_date', $this->filterDate))
            ->when($this->filterMonth,  fn($q) => $q->whereRaw('DATE_FORMAT(work_date, "%Y-%m") = ?', [$this->filterMonth]))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->orderBy('work_date', 'desc');

        $reports = $query->get();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Stock Opname');

        $columns = [
            'A1' => 'TANGGAL KERJA',
            'B1' => 'KODE OUTLET',
            'C1' => 'NAMA OUTLET',
            'D1' => 'KARYAWAN',
            'E1' => 'UANG MODAL',
            'F1' => 'SALDO APP MSB MIN',
            'G1' => 'PENJUALAN ACC',
            'H1' => 'LIVIN DONGLE',
            'I1' => 'LIVIN QR',
            'J1' => 'TOTAL BEBAN',
            'K1' => 'TOTAL UANG CASH',
            'L1' => 'HASIL (SELISIH)',
            'M1' => 'STATUS',
            'N1' => 'CATATAN OWNER',
            'O1' => 'DITINJAU OLEH',
            'P1' => 'WAKTU DITINJAU',
            'Q1' => 'LINK BUKTI'
        ];

        foreach ($columns as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }

        // Apply styles to header
        $headerRange = 'A1:Q1';
        $sheet->getStyle($headerRange)->getFont()->setBold(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_WHITE));
        $sheet->getStyle($headerRange)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF047857'); // Emerald Green
        $sheet->getStyle($headerRange)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

        $row = 2;
        foreach ($reports as $r) {
            $sheet->setCellValue('A' . $row, $r->work_date->format('d/m/Y'));
            $sheet->setCellValue('B' . $row, $r->outlet ? $r->outlet->code : '-');
            $sheet->setCellValue('C' . $row, $r->outlet ? $r->outlet->name : '-');
            $sheet->setCellValue('D' . $row, $r->employee ? ($r->employee->user->name ?? '-') : '-');
            
            // Numeric fields
            $sheet->setCellValue('E' . $row, (float)$r->uang_modal);
            $sheet->setCellValue('F' . $row, (float)$r->saldo_apk);
            $sheet->setCellValue('G' . $row, (float)$r->penjualan_acc);
            $sheet->setCellValue('H' . $row, (float)$r->livin_dongle);
            $sheet->setCellValue('I' . $row, (float)$r->livin_qr);
            $sheet->setCellValue('J' . $row, (float)$r->total_beban);
            $sheet->setCellValue('K' . $row, (float)$r->total_cash);
            $sheet->setCellValue('L' . $row, (float)$r->hasil);
            
            $sheet->setCellValue('M' . $row, strtoupper($r->status_label));
            $sheet->setCellValue('N' . $row, $r->owner_notes ?: '-');
            $sheet->setCellValue('O' . $row, $r->reviewer ? $r->reviewer->name : '-');
            $sheet->setCellValue('P' . $row, $r->reviewed_at ? $r->reviewed_at->format('d/m/Y H:i') : '-');
            $sheet->setCellValue('Q' . $row, $r->bukti_mutasi_url ? (str_starts_with($r->bukti_mutasi_url, 'http') ? $r->bukti_mutasi_url : asset('storage/' . $r->bukti_mutasi_url)) : '-');
            
            // Style formatting for individual row cells
            $sheet->getStyle('E' . $row . ':L' . $row)->getNumberFormat()->setFormatCode('#,##0');
            
            // Highlight negative hasil row red
            if ((float)$r->hasil < 0) {
                $sheet->getStyle('L' . $row)->getFont()->getColor()->setARGB(\PhpOffice\PhpSpreadsheet\Style\Color::COLOR_RED);
            }
            
            $row++;
        }

        // Apply grid borders to all populated cells
        $lastRow = $row - 1;
        $sheet->getStyle('A1:Q' . $lastRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)->getColor()->setARGB('FFCBD5E1');

        // Autofit columns
        foreach (range('A', 'Q') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $fileName = 'Laporan_Stock_Opname_' . date('Ymd_His') . '.xlsx';

        return response()->streamDownload(function() use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function updatedFilterOutlet(): void  { $this->resetPage(); }
    public function updatedFilterDate(): void    { $this->resetPage(); }
    public function updatedFilterMonth(): void   { $this->resetPage(); }
    public function updatedFilterStatus(): void  { $this->resetPage(); }
    public function updatedActiveTab(): void     { $this->resetPage(); }

    public function deleteReport($id): void
    {
        $report = StockOpnameReport::findOrFail($id);
        $report->delete();
        session()->flash('success', 'Laporan Stock Opname berhasil dihapus.');
        if ($this->detailId === $id) {
            $this->closeDetail();
        }
    }

    public function render()
    {
        // Stats cards
        $stats = [
            'pending'  => StockOpnameReport::where('status', 'pending')->count(),
            'flagged'  => StockOpnameReport::where('status', 'flagged')->count(),
            'reviewed' => StockOpnameReport::where('status', 'reviewed')->count(),
            'resolved' => StockOpnameReport::where('status', 'resolved')->count(),
            'deficit'  => StockOpnameReport::where('hasil', '<', 0)->count(),
        ];

        // Main list query
        $query = StockOpnameReport::with(['employee.user', 'outlet', 'reviewer', 'approvalLogs.position', 'approvalLogs.approverUser'])
            ->when($this->filterOutlet, fn($q) => $q->where('outlet_id', $this->filterOutlet))
            ->when($this->filterDate,   fn($q) => $q->whereDate('work_date', $this->filterDate))
            ->when($this->filterMonth,  fn($q) => $q->whereRaw('DATE_FORMAT(work_date, "%Y-%m") = ?', [$this->filterMonth]))
            ->when($this->filterStatus, fn($q) => $q->where('status', $this->filterStatus))
            ->orderBy('work_date', 'desc')
            ->orderBy('created_at', 'desc');

        $reports = $query->paginate(20);

        $outlets = Outlet::orderBy('code')->get();

        $detail = $this->detailId
            ? StockOpnameReport::with(['employee.user', 'outlet', 'reviewer', 'revisions.user', 'approvalLogs.position', 'approvalLogs.approverUser'])->find($this->detailId)
            : null;

        return view('livewire.owner.stock-opname-management', compact(
            'reports', 'stats', 'outlets', 'detail'
        ));
    }
}
