<?php

namespace App\Livewire\Employee;

use App\Models\StockOpnameReport;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class StockOpnameForm extends Component
{
    use WithFileUploads;

    // Form fields (real values stored as float/numeric)
    public string $work_date    = '';
    public float  $uang_modal   = 0;
    public float  $saldo_apk    = 0;
    public float  $penjualan_acc = 0;
    public float  $livin_dongle = 0;
    public float  $livin_qr     = 0;
    public float  $total_beban  = 0;
    public float  $total_cash   = 0;
    public        $bukti_file;

    // Display fields with formatting (thousands separator)
    public string $uang_modal_display = '';
    public string $saldo_apk_display = '';
    public string $penjualan_acc_display = '';
    public string $livin_dongle_display = '';
    public string $livin_qr_display = '';
    public string $total_beban_display = '';
    public string $total_cash_display = '';

    public bool $showForm   = false;
    public bool $showDetail = false;
    public ?int $detailId   = null;
    public ?int $editingReportId = null;

    // Computed hasil (selisih)
    public float $hasil_preview = 0;

    protected function rules(): array
    {
        return [
            'work_date'    => 'required|date|before_or_equal:today',
            'uang_modal'   => 'required|numeric|min:0',
            'saldo_apk'    => 'required|numeric',
            'penjualan_acc'=> 'required|numeric|min:0',
            'livin_dongle' => 'required|numeric|min:0',
            'livin_qr'     => 'required|numeric|min:0',
            'total_beban'  => 'required|numeric|min:0',
            'total_cash'   => 'required|numeric|min:0',
            'bukti_file'   => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ];
    }

    public function mount(): void
    {
        $this->work_date = now()->format('Y-m-d');
    }

    public function openCreateForm(): void
    {
        $this->editingReportId = null;
        $this->reset([
            'uang_modal', 'saldo_apk', 'penjualan_acc', 'livin_dongle', 'livin_qr', 'total_beban', 'total_cash', 
            'uang_modal_display', 'saldo_apk_display', 'penjualan_acc_display', 'livin_dongle_display', 'livin_qr_display', 'total_beban_display', 'total_cash_display', 
            'bukti_file', 'hasil_preview'
        ]);
        $this->work_date = now()->format('Y-m-d');
        $this->showForm = true;
    }

    public function editReport(int $id): void
    {
        $user = Auth::user();
        $employee = $user?->employee;
        if (!$employee) return;

        $report = StockOpnameReport::where('employee_id', $employee->id)->find($id);
        if (!$report || $report->status !== 'flagged') {
            session()->flash('error', 'Revisi hanya dapat dilakukan untuk laporan yang berstatus Perlu Tindak Lanjut.');
            return;
        }

        $this->editingReportId = $report->id;
        $this->work_date       = $report->work_date ? $report->work_date->format('Y-m-d') : now()->format('Y-m-d');

        $fields = ['uang_modal', 'saldo_apk', 'penjualan_acc', 'livin_dongle', 'livin_qr', 'total_beban', 'total_cash'];
        foreach ($fields as $field) {
            $val = (float)($report->{$field} ?? 0);
            $this->{$field} = $val;
            $isNegative = $val < 0;
            $raw = abs($val);
            $formatted = number_format((int)$raw, 0, ',', '.');
            $this->{$field . '_display'} = $isNegative ? '-' . $formatted : $formatted;
        }

        $this->recalculateHasil();
        $this->showDetail = false;
        $this->showForm   = true;
    }

    /** Formats a raw input value with thousands separator and sets internal float state */
    private function updateNumericField(string $fieldName, $value): void
    {
        // Check if starts with minus sign
        $isNegative = str_starts_with(trim($value), '-');
        $raw = preg_replace('/[^0-9]/', '', $value);
        if ($raw !== '') {
            $val = (float)$raw;
            if ($isNegative) {
                $val = -$val;
            }
            $this->{$fieldName} = $val;
            $formatted = number_format((int)$raw, 0, ',', '.');
            $this->{$fieldName . '_display'} = $isNegative ? '-' . $formatted : $formatted;
        } else {
            $this->{$fieldName} = 0;
            $this->{$fieldName . '_display'} = '';
        }
        $this->recalculateHasil();
    }

    public function updatedUangModalDisplay($val):    void { $this->updateNumericField('uang_modal', $val); }
    public function updatedSaldoApkDisplay($val):     void { $this->updateNumericField('saldo_apk', $val); }
    public function updatedPenjualanAccDisplay($val): void { $this->updateNumericField('penjualan_acc', $val); }
    public function updatedLivinDongleDisplay($val):  void { $this->updateNumericField('livin_dongle', $val); }
    public function updatedLivinQrDisplay($val):      void { $this->updateNumericField('livin_qr', $val); }
    public function updatedTotalBebanDisplay($val):   void { $this->updateNumericField('total_beban', $val); }
    public function updatedTotalCashDisplay($val):    void { $this->updateNumericField('total_cash', $val); }

    /** Recalculate preview of HASIL */
    public function recalculateHasil(): void
    {
        $b = $this->uang_modal + $this->penjualan_acc + $this->livin_dongle + $this->livin_qr;
        $c = $this->total_beban + $this->total_cash;
        $d = $c - $b;
        $this->hasil_preview = $this->saldo_apk + $d;
    }

    public function submitStockOpname(): void
    {
        $this->validate();

        $user     = Auth::user();
        $employee = $user?->employee;

        if (!$employee) {
            session()->flash('error', 'Data karyawan tidak ditemukan.');
            return;
        }

        // Upload bukti if provided
        $buktiPath = null;
        if ($this->bukti_file) {
            $buktiPath = $this->bukti_file->store('stock-opname/bukti', 'public');
        }

        // Recalculate final hasil
        $b = $this->uang_modal + $this->penjualan_acc + $this->livin_dongle + $this->livin_qr;
        $c = $this->total_beban + $this->total_cash;
        $d = $c - $b;
        $hasil = $this->saldo_apk + $d;

        if ($this->editingReportId) {
            $report = StockOpnameReport::where('employee_id', $employee->id)->find($this->editingReportId);
            if (!$report) {
                session()->flash('error', 'Laporan tidak ditemukan.');
                return;
            }

            $report->update([
                'uang_modal'    => $this->uang_modal,
                'saldo_apk'     => $this->saldo_apk,
                'penjualan_acc' => $this->penjualan_acc,
                'livin_dongle'  => $this->livin_dongle,
                'livin_qr'      => $this->livin_qr,
                'total_beban'   => $this->total_beban,
                'total_cash'    => $this->total_cash,
                'hasil'         => $hasil,
                'bukti_mutasi_url' => $buktiPath ?? $report->bukti_mutasi_url,
                'status'        => 'pending',
            ]);

            $report->recordRevision('revision', Auth::id());
            \App\Services\UniversalApprovalService::initApproval($report, 'stock_opname');

            session()->flash('success', 'Revisi Stock Opname berhasil dikirim! Status kembali Menunggu Tinjauan.');
        } else {
            // Check duplicate: same employee, same work_date
            $existing = StockOpnameReport::where('employee_id', $employee->id)
                ->whereDate('work_date', $this->work_date)
                ->first();

            if ($existing) {
                session()->flash('error', 'Stock Opname untuk tanggal ' . \Carbon\Carbon::parse($this->work_date)->format('d/m/Y') . ' sudah pernah diisi. Silakan gunakan tombol "Revisi" jika ingin memperbarui.');
                return;
            }

            $report = StockOpnameReport::create([
                'employee_id'   => $employee->id,
                'outlet_id'     => $employee->outlet_id,
                'work_date'     => $this->work_date,
                'uang_modal'    => $this->uang_modal,
                'saldo_apk'     => $this->saldo_apk,
                'penjualan_acc' => $this->penjualan_acc,
                'livin_dongle'  => $this->livin_dongle,
                'livin_qr'      => $this->livin_qr,
                'total_beban'   => $this->total_beban,
                'total_cash'    => $this->total_cash,
                'hasil'         => $hasil,
                'bukti_mutasi_url' => $buktiPath,
                'status'        => 'pending',
                'current_step_order' => 1,
            ]);

            $report->recordRevision('initial', Auth::id());
            \App\Services\UniversalApprovalService::initApproval($report, 'stock_opname');

            session()->flash('success', 'Stock Opname berhasil dikirim! Menunggu persetujuan berjenjang.');
        }

        $this->reset([
            'work_date', 'uang_modal', 'saldo_apk', 'penjualan_acc', 'livin_dongle', 'livin_qr', 'total_beban', 'total_cash', 
            'uang_modal_display', 'saldo_apk_display', 'penjualan_acc_display', 'livin_dongle_display', 'livin_qr_display', 'total_beban_display', 'total_cash_display', 
            'bukti_file', 'hasil_preview', 'showForm', 'editingReportId'
        ]);
        $this->work_date = now()->format('Y-m-d');
    }

    public function openDetail(int $id): void
    {
        $this->detailId   = $id;
        $this->showDetail = true;
    }

    public function closeDetail(): void
    {
        $this->detailId   = null;
        $this->showDetail = false;
    }

    public function render()
    {
        $employee  = Auth::user()?->employee;

        $myReports = StockOpnameReport::with(['outlet', 'reviewer', 'revisions.user'])
            ->where('employee_id', $employee?->id)
            ->orderBy('work_date', 'desc')
            ->paginate(10);

        $detail = $this->detailId
            ? StockOpnameReport::with(['outlet', 'reviewer', 'revisions.user'])->find($this->detailId)
            : null;

        if ($detail && $detail->revisions->isEmpty()) {
            $detail->recordRevision('initial', $detail->employee?->user_id ?? Auth::id());
            $detail->unsetRelation('revisions');
            $detail->load('revisions.user');
        }

        return view('livewire.employee.stock-opname-form', compact('myReports', 'detail'));
    }
}
