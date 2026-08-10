<?php

namespace App\Livewire\Employee;

use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\LeaveBalanceService;
use App\Services\LeaveRequestService;
use Livewire\Component;
use Livewire\WithFileUploads;

class LeaveBalance extends Component
{
    use WithFileUploads;

    public string $activeTab = 'summary';

    // Form Pengajuan Cuti
    public int     $leaveTypeId = 0;
    public string  $startDate   = '';
    public string  $endDate     = '';
    public bool    $isUrgent    = false;
    public string  $reason      = '';
    public mixed   $document    = null;

    public int     $calculatedDays = 0;
    public ?array  $eligibility    = null;

    public function mount(): void
    {
        $employee = auth()->user()->employee;
        if ($employee) {
            $this->eligibility = app(LeaveRequestService::class)->checkEligibility($employee->id);
        }
    }

    public function updatedStartDate(): void
    {
        $this->updateCalculatedDays();
    }

    public function updatedEndDate(): void
    {
        $this->updateCalculatedDays();
    }

    protected function updateCalculatedDays(): void
    {
        if ($this->startDate && $this->endDate && $this->startDate <= $this->endDate) {
            $this->calculatedDays = app(LeaveRequestService::class)->calculateWorkingDays(
                \Carbon\Carbon::parse($this->startDate),
                \Carbon\Carbon::parse($this->endDate)
            );
        } else {
            $this->calculatedDays = 0;
        }
    }

    public function submitRequest(): void
    {
        $employee = auth()->user()->employee;
        if (!$employee) {
            session()->flash('error', 'Data profil karyawan Anda belum lengkap.');
            return;
        }

        $this->validate([
            'leaveTypeId' => 'required|exists:leave_types,id',
            'startDate'   => 'required|date|after_or_equal:today',
            'endDate'     => 'required|date|after_or_equal:startDate',
            'reason'      => 'required|string',
            'document'    => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        $type = LeaveType::findOrFail($this->leaveTypeId);

        // 1. Validasi Durasi Hari Kerja (> 0 Hari)
        if ($this->calculatedDays <= 0) {
            $this->addError('endDate', 'Tanggal pengajuan tidak valid atau menghasilkan 0 hari kerja.');
            return;
        }

        // 2. Pengecekan Khusus Cuti Tahunan: Wajib Lulus Masa Probation
        if ($type->isAnnualPool()) {
            $elig = app(LeaveRequestService::class)->checkEligibility($employee->id);
            if (!$elig['eligible']) {
                session()->flash('error', 'Gagal Mengajukan Cuti: ' . $elig['reason']);
                return;
            }
        }

        // 3. MUTLAK: Pengecekan Jatah Saldo Cuti Bebas (dikurangi saldo yang sedang di-hold/pending)
        $balObj = $employee->leaveBalances
            ->where('leave_type_id', $type->id)
            ->where('year', now()->year)
            ->first();
            
        $currentBal      = (float)($balObj->current_balance ?? 0);
        $pendingHoldDays = app(LeaveBalanceService::class)->getPendingHoldDays($employee->id, $type->id, now()->year);
        $availableBal    = max(0.0, $currentBal - $pendingHoldDays);

        if ($currentBal <= 0 || $this->calculatedDays > $availableBal) {
            if ($pendingHoldDays > 0 && $currentBal > 0) {
                session()->flash('error', "Pengajuan anda di tolak, karna jatah saldo cuti {$type->name} anda sedang di-hold oleh pengajuan pending. (Total Saldo: {$currentBal} Hari | Sedang Di-Hold Pending: {$pendingHoldDays} Hari | Saldo Bebas Tersedia: {$availableBal} Hari).");
            } else {
                session()->flash('error', "Pengajuan anda di tolak, karna tidak memiliki cukup saldo cuti, jatah saldo cuti anda dengan jenis cuti {$type->name} sebanyak {$currentBal} Hari.");
            }
            return;
        }

        // 4. Pengecekan Dokumen Pendukung (jika disyaratkan)
        if ($type->requires_document && !$this->document) {
            $this->addError('document', "Pengajuan {$type->name} wajib melampirkan berkas/dokumen pendukung (Surat Keterangan/Bukti).");
            return;
        }

        $documentPath = null;
        if ($this->document) {
            $documentPath = $this->document->store('leave_documents', 'public');
        }

        app(LeaveRequestService::class)->create($employee->id, [
            'leave_type_id' => $this->leaveTypeId,
            'start_date'    => $this->startDate,
            'end_date'      => $this->endDate,
            'is_urgent'     => $this->isUrgent,
            'reason'        => $this->reason,
            'document_path' => $documentPath,
        ]);

        $this->reset(['leaveTypeId', 'startDate', 'endDate', 'isUrgent', 'reason', 'document', 'calculatedDays']);
        $this->activeTab = 'history';
        session()->flash('success', 'Pengajuan cuti berhasil dikirim.');
    }

    public function cancelRequest(int $requestId)
    {
        $employee = auth()->user()->employee;
        if (!$employee) return;

        $req = LeaveRequest::where('id', $requestId)
            ->where('employee_id', $employee->id)
            ->first();

        if ($req && str_starts_with($req->status, 'pending_')) {
            $req->update(['status' => 'cancelled']);
            session()->flash('success', 'Pengajuan cuti berhasil dibatalkan dan saldo yang di-hold telah dilepas kembali.');
        }
    }

    public function render()
    {
        $employee = auth()->user()->employee;
        $year     = now()->year;

        $balances     = $employee ? app(LeaveBalanceService::class)->getSummary($employee->id, $year) : [];
        $requests     = $employee ? LeaveRequest::with('leaveType')->where('employee_id', $employee->id)->orderByDesc('id')->get() : collect();
        $transactions = $employee ? $employee->leaveTransactions()->with('leaveType')->orderByDesc('id')->get() : collect();

        return view('livewire.employee.leave-balance', [
            'balances'     => $balances,
            'requests'     => $requests,
            'transactions' => $transactions,
            'leaveTypes'   => LeaveType::active()->get(),
        ]);
    }
}

