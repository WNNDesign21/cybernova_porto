<?php

namespace App\Livewire\Owner;

use App\Models\Employee;
use App\Models\LeaveType;
use App\Services\LeaveAccrualService;
use App\Services\LeaveBalanceService;
use App\Services\LeaveExpiryService;
use App\Services\LeavePayoutService;
use App\Services\LeaveRequestService;
use App\Services\LeaveSettingService;
use Livewire\Component;
use Livewire\WithPagination;

class LeaveManagement extends Component
{
    use WithPagination;

    public string $activeTab  = 'pending_final';
    public string $searchQuery = '';
    public int $filterYear;
    public int $perPage = 20;

    // Tab: Manual Credit / Adjustment
    public bool   $showManualCreditModal = false;
    public string $creditAction          = 'credit'; // 'credit' (Penambahan +) | 'debit' (Pengurangan -)
    public int    $creditEmployeeId      = 0;
    public int    $creditLeaveTypeId     = 0;
    public float  $creditDays            = 0;
    public string $creditNotes           = '';
    public int    $creditMonth           = 0;
    public int    $creditYear            = 0;

    // Filter & Pagination Riwayat Manual Credit
    public string $creditSearchQuery     = '';
    public int    $creditFilterMonth     = 0;
    public int    $creditFilterYear      = 0;
    public int    $creditPerPage         = 20;

    // Tab: UPMK Advanced
    public string $upmkCategory           = 'active'; // 'active' (Karyawan Aktif) | 'resign' (Karyawan Resign)
    public int    $upmkEmployeeId         = 0;
    public int    $upmkLeaveTypeId        = 0;
    public float  $upmkDays               = 0;
    public int    $upmkMonth              = 0;
    public int    $upmkYear               = 0;
    public string $upmkNotes              = '';
    public array  $upmkEmployeeBalances   = [];
    public ?array $upmkCalculation        = null;
    public string $upmkSearchQuery        = '';
    public int    $upmkPerPage            = 10;

    // Modal Pembatalan UPMK (Void)
    public bool   $showCancelUpmkModal = false;
    public int    $cancelUpmkTrxId     = 0;
    public string $cancelUpmkReason    = '';
    public ?array $cancelUpmkTargetTrx = null;

    // Tab: Reset Tahunan
    public ?array $resetPreview     = null;
    public bool   $resetConfirmed   = false;

    protected $paginationTheme = 'tailwind';

    // Modal Konversi HK Real-Time
    public bool   $showHkModal          = false;
    public int    $selectedHkEmployeeId = 0;
    public ?array $hkDetection          = null;
    public float  $daysToLeave          = 0;
    public float  $daysToCash           = 0;
    public string $hkNotes              = '';
    public int    $filterMonth;

    // Modal Detail Total Saldo & Riwayat Cuti
    public bool   $showBalanceDetailModal     = false;
    public ?Employee $selectedBalanceEmployee = null;
    public array  $selectedBalanceDetails     = [];

    public function mount(): void
    {
        $this->filterYear        = now()->year;
        $this->filterMonth       = now()->month;
        $this->creditMonth       = now()->month;
        $this->creditYear        = now()->year;
        $this->creditFilterMonth = now()->month;
        $this->creditFilterYear  = now()->year;

        // Auto-select tab pertama yang memiliki hak akses untuk user ini
        if (!$this->canAccessTab($this->activeTab)) {
            $allTabs = ['pending_final', 'pending_initial', 'history', 'balances', 'conversions', 'manual', 'upmk', 'reset'];
            foreach ($allTabs as $tabKey) {
                if ($this->canAccessTab($tabKey)) {
                    $this->activeTab = $tabKey;
                    break;
                }
            }
        }
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function openManualCreditModal(): void
    {
        $this->reset(['creditEmployeeId', 'creditLeaveTypeId', 'creditDays', 'creditNotes']);
        $this->creditMonth           = now()->month;
        $this->creditYear            = now()->year;
        $this->showManualCreditModal = true;
    }

    public function closeManualCreditModal(): void
    {
        $this->showManualCreditModal = false;
    }

    public function updatedCreditPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedCreditSearchQuery(): void
    {
        $this->resetPage();
    }

    public function updatedCreditFilterMonth(): void
    {
        $this->resetPage();
    }

    public function updatedCreditFilterYear(): void
    {
        $this->resetPage();
    }

    public function getManualCreditHistory()
    {
        $perPageVal = in_array((int)$this->creditPerPage, [10, 50, 100, 200, 500], true) ? (int)$this->creditPerPage : 20;

        $query = \App\Models\LeaveTransaction::with(['employee.user', 'employee.position', 'leaveType', 'performer'])
            ->where(function($q) {
                $q->whereIn('source_type', ['manual_hrd', 'adjustment'])
                  ->orWhereIn('transaction_type', ['credit', 'debit', 'manual_hrd', 'adjustment']);
            });

        if ($this->creditFilterMonth > 0) {
            $m = $this->creditFilterMonth;
            $query->where(function($q) use ($m) {
                $q->where('reference_month', $m)
                  ->orWhere(function($sub) use ($m) {
                      $sub->whereNull('reference_month')
                          ->whereMonth('created_at', $m);
                  });
            });
        }

        if ($this->creditFilterYear > 0) {
            $y = $this->creditFilterYear;
            $query->where(function($q) use ($y) {
                $q->where('reference_year', $y)
                  ->orWhere(function($sub) use ($y) {
                      $sub->whereNull('reference_year')
                          ->whereYear('created_at', $y);
                  });
            });
        }

        if (!empty($this->creditSearchQuery)) {
            $search = $this->creditSearchQuery;
            $query->where(function($q) use ($search) {
                $q->whereHas('employee.user', fn($u) => $u->where('name', 'like', "%{$search}%"))
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPageVal);
    }

    // ─── Tab: Ringkasan Saldo ─────────────────────────────────────────────────

    public function openBalanceDetailModal(int $employeeId): void
    {
        $employee = Employee::with(['user', 'outlet', 'position', 'leaveBalances.leaveType'])->find($employeeId);
        if (!$employee) return;

        $this->selectedBalanceEmployee = $employee;

        // Ambil semua master jenis cuti di sistem
        $allLeaveTypes = \App\Models\LeaveType::where('is_active', true)->orderBy('name', 'asc')->get();
        
        $balancesGrouped = [];
        foreach ($allLeaveTypes as $lt) {
            $bal = $employee->leaveBalances
                ->where('leave_type_id', $lt->id)
                ->where('year', $this->filterYear)
                ->first();

            $balancesGrouped[] = [
                'leave_type_name' => $lt->name,
                'leave_type_code' => $lt->code,
                'year'            => $this->filterYear,
                'balance'         => (float)($bal?->current_balance ?? 0),
            ];
        }

        // Ambil riwayat transaksi cuti karyawan
        $transactions = \App\Models\LeaveTransaction::with(['leaveType', 'performer'])
            ->where('employee_id', $employeeId)
            ->orderBy('created_at', 'desc')
            ->get();

        $this->selectedBalanceDetails = [
            'all_types_balances' => $balancesGrouped,
            'transactions'       => $transactions,
        ];

        $this->showBalanceDetailModal = true;
    }

    public function closeBalanceDetailModal(): void
    {
        $this->showBalanceDetailModal = false;
        $this->selectedBalanceEmployee = null;
        $this->selectedBalanceDetails = [];
    }

    public function getBalanceSummaries()
    {
        $perPageVal = in_array((int)$this->perPage, [10, 50, 100, 200, 500], true) ? (int)$this->perPage : 20;

        return Employee::with(['user', 'outlet', 'leaveBalances' => fn($q) => $q->where('year', $this->filterYear)])
            ->whereHas('user', fn($q) => $q->where('name', 'like', '%' . $this->searchQuery . '%'))
            ->where('is_active', true)
            ->paginate($perPageVal);
    }

    // ─── Tab: Konversi HK ────────────────────────────────────────────────────

    public function getPendingConversions()
    {
        return app(LeaveAccrualService::class)->getPendingConversions();
    }

    public function openHkModal(int $employeeId): void
    {
        $employee = Employee::find($employeeId);
        if (!$employee) return;

        $this->selectedHkEmployeeId = $employeeId;
        $this->hkDetection = \App\Services\HkConversionService::detectExcessHk($employee, $this->filterMonth, $this->filterYear);
        
        $excess = $this->hkDetection['excess_hk'];
        $existing = $this->hkDetection['conversion'];

        if ($existing) {
            $this->daysToLeave = (float) $existing->days_to_leave;
            $this->daysToCash  = (float) $existing->days_to_cash;
            $this->hkNotes     = $existing->review_notes ?? '';
        } else {
            $this->daysToLeave = (float) $excess;
            $this->daysToCash  = 0;
            $this->hkNotes     = 'Konversi Kelebihan HK Periode ' . \Carbon\Carbon::create($this->filterYear, $this->filterMonth, 1)->translatedFormat('F Y');
        }

        $this->showHkModal = true;
    }

    public function closeHkModal(): void
    {
        $this->showHkModal = false;
        $this->selectedHkEmployeeId = 0;
        $this->hkDetection = null;
    }

    public function executeHkConversion(): void
    {
        if (!$this->selectedHkEmployeeId || !$this->hkDetection) return;

        $excess = $this->hkDetection['excess_hk'];
        if (($this->daysToLeave + $this->daysToCash) > $excess) {
            session()->flash('error', "Total alokasi cuti ({$this->daysToLeave}) dan cash ({$this->daysToCash}) melebihi kelebihan HK ({$excess} hari).");
            return;
        }

        $employee = Employee::find($this->selectedHkEmployeeId);
        \App\Services\HkConversionService::processConversion(
            $employee,
            $this->filterMonth,
            $this->filterYear,
            (float)$this->daysToLeave,
            (float)$this->daysToCash,
            $this->hkNotes,
            auth()->id()
        );

        $this->closeHkModal();
        session()->flash('success', 'Konversi kelebihan HK berhasil diproses & disinkronisasi ke sistem.');
    }

    public function cancelHkConversion(int $conversionId): void
    {
        $conversion = \App\Models\LeaveHkConversion::find($conversionId);
        if ($conversion) {
            \App\Services\HkConversionService::cancelConversion($conversion);
            $this->closeHkModal();
            session()->flash('success', 'Konversi kelebihan HK berhasil dibatalkan (reverted).');
        }
    }

    public function approveConversion(int $conversionId): void
    {
        app(LeaveAccrualService::class)->approveHkConversion($conversionId, auth()->id());
        session()->flash('success', 'Konversi HK berhasil disetujui dan saldo cuti dikreditkan.');
    }

    public function rejectConversion(int $conversionId, string $reason = 'Ditolak oleh Owner'): void
    {
        app(LeaveAccrualService::class)->rejectHkConversion($conversionId, auth()->id(), $reason);
        session()->flash('success', 'Konversi HK ditolak.');
    }

    // ─── Tab: Pending Approval Final (Owner) ──────────────────────────────────

    public function getPendingOwnerApprovals()
    {
        return app(\App\Services\LeaveRequestService::class)->getPendingApprovalsForUser(auth()->user());
    }

    // ─── Tab: Pending Approval Awal (Staging Manager) ──────────────────────────

    public function getPendingInitialApprovals()
    {
        $levels = app(\App\Services\LeaveSettingService::class)->approvalLevels();
        $finalStepIdx = !empty($levels) ? count($levels) - 1 : 0;

        // Ambil semua step yang bukan step final
        $initialStatuses = [];
        for ($i = 0; $i < $finalStepIdx; $i++) {
            $initialStatuses[] = 'pending_step_' . $i;
        }
        $initialStatuses[] = 'pending_manager'; // Backward compatibility

        return \App\Models\LeaveRequest::with(['employee.user', 'employee.outlet', 'employee.position', 'leaveType', 'managerApprovedBy'])
            ->whereIn('status', $initialStatuses)
            ->when($this->searchQuery, function($q) {
                $q->whereHas('employee.user', fn($sq) => $sq->where('name', 'like', '%' . $this->searchQuery . '%'));
            })
            ->orderBy('created_at', 'desc')
            ->paginate(15);
    }

    // ─── Tab: Riwayat Approval (Approved / Rejected) ──────────────────────────

    public function getApprovalHistory()
    {
        return \App\Models\LeaveRequest::with(['employee.user', 'employee.outlet', 'employee.position', 'leaveType', 'managerApprovedBy', 'ownerApprovedBy'])
            ->whereIn('status', ['approved', 'rejected'])
            ->when($this->searchQuery, function($q) {
                $q->whereHas('employee.user', fn($sq) => $sq->where('name', 'like', '%' . $this->searchQuery . '%'));
            })
            ->orderBy('updated_at', 'desc')
            ->paginate(15);
    }

    public function approveLeave(int $requestId, int $stepIndex = 0): void
    {
        app(\App\Services\LeaveRequestService::class)->approveStep($requestId, auth()->id(), $stepIndex);
        session()->flash('success', 'Pengajuan cuti disetujui.');
    }


    // Modal Detail & Reject
    public ?\App\Models\LeaveRequest $selectedRequest = null;
    public bool   $showDetailModal = false;
    public bool   $showRejectModal = false;
    public int    $rejectRequestId = 0;
    public string $rejectReason    = '';

    public function openDetail(int $requestId): void
    {
        $this->selectedRequest = \App\Models\LeaveRequest::with(['employee.user', 'employee.outlet', 'employee.position', 'leaveType', 'managerApprovedBy', 'ownerApprovedBy'])->find($requestId);
        $this->showDetailModal = true;
    }

    public function closeDetail(): void
    {
        $this->showDetailModal = false;
        $this->selectedRequest = null;
    }

    public function openRejectModal(int $requestId): void
    {
        $this->rejectRequestId = $requestId;
        $this->rejectReason    = '';
        $this->showRejectModal = true;
    }

    public function executeReject(): void
    {
        $this->validate([
            'rejectReason' => 'required|string|min:5',
        ], [
            'rejectReason.required' => 'Alasan penolakan wajib diisi.',
            'rejectReason.min'      => 'Alasan penolakan minimal 5 karakter.',
        ]);

        app(\App\Services\LeaveRequestService::class)->reject($this->rejectRequestId, auth()->id(), 'owner', $this->rejectReason);

        $this->showRejectModal = false;
        $this->rejectRequestId = 0;
        $this->rejectReason    = '';
        session()->flash('success', 'Pengajuan cuti ditolak.');
    }

    public function rejectLeave(int $requestId, string $reason = 'Ditolak oleh Owner'): void
    {
        $this->openRejectModal($requestId);
    }


    // State Modal Koreksi Pengurangan Cuti (Terpisah & Dedikasi)
    public bool   $showDeductModal          = false;
    public int    $deductEmployeeId         = 0;
    public int    $deductLeaveTypeId        = 0;
    public float  $deductDays               = 0;
    public string $deductNotes              = '';
    public int    $deductMonth              = 0;
    public int    $deductYear               = 0;
    public array  $deductEmployeeBalances   = [];

    public function openDeductModal(): void
    {
        $this->deductEmployeeId       = 0;
        $this->deductLeaveTypeId      = 0;
        $this->deductDays             = 0;
        $this->deductNotes            = '';
        $this->deductMonth            = now()->month;
        $this->deductYear             = now()->year;
        $this->deductEmployeeBalances = [];
        $this->showDeductModal        = true;
    }

    public function closeDeductModal(): void
    {
        $this->showDeductModal        = false;
        $this->deductEmployeeId       = 0;
        $this->deductEmployeeBalances = [];
    }

    public function updatedDeductEmployeeId($val): void
    {
        $empId = (int)$val;
        if ($empId <= 0) {
            $this->deductEmployeeBalances = [];
            return;
        }

        // Ambil rincian saldo cuti karyawan dari seluruh jenis cuti
        $leaveTypes = \App\Models\LeaveType::where('is_active', true)->get();
        $balanceSvc = app(\App\Services\LeaveBalanceService::class);

        $balances = [];
        foreach ($leaveTypes as $type) {
            $balObj = $balanceSvc->getOrCreate($empId, $type->id, $this->deductYear ?: now()->year);
            $balances[] = [
                'type_id'         => $type->id,
                'type_name'       => $type->name,
                'pool_type'       => $type->pool_type,
                'current_balance' => $balObj->current_balance,
                'earned_balance'  => $balObj->earned_balance,
                'used_balance'    => $balObj->used_balance,
            ];
        }

        $this->deductEmployeeBalances = $balances;
    }

    public function executeDeduct(): void
    {
        $this->validate([
            'deductEmployeeId'  => 'required|exists:employees,id',
            'deductLeaveTypeId' => 'required|exists:leave_types,id',
            'deductDays'        => 'required|numeric|min:0.5',
            'deductNotes'       => 'required|string|min:5',
        ], [
            'deductEmployeeId.required'  => 'Pilih karyawan terlebih dahulu.',
            'deductLeaveTypeId.required' => 'Pilih jenis cuti yang akan dikurangi.',
            'deductDays.required'        => 'Masukkan jumlah hari pengurangan.',
            'deductDays.min'             => 'Jumlah hari pengurangan minimal 0.5 hari.',
            'deductNotes.required'       => 'Alasan/catatan koreksi wajib diisi agar transparan.',
            'deductNotes.min'            => 'Alasan koreksi minimal 5 karakter.',
        ]);

        app(\App\Services\LeaveAccrualService::class)->manualDebit(
            $this->deductEmployeeId,
            $this->deductLeaveTypeId,
            $this->deductDays,
            $this->deductNotes,
            auth()->id(),
            (int) $this->deductMonth,
            (int) $this->deductYear
        );

        $this->closeDeductModal();
        session()->flash('success', "Koreksi pengurangan saldo cuti (-{$this->deductDays} hari) berhasil diproses & ter-audit transparan.");
    }

    // ─── Tab: UPMK Advanced (Resign vs Aktif) ──────────────────────────────────

    public function updatedUpmkCategory(): void
    {
        $this->refreshUpmkCalculation();
    }

    public function updatedUpmkEmployeeId($val): void
    {
        $empId = (int)$val;
        if ($empId <= 0) {
            $this->upmkEmployeeBalances = [];
            $this->upmkCalculation      = null;
            return;
        }

        // Ambil rincian saldo cuti karyawan dari seluruh jenis cuti
        $leaveTypes = \App\Models\LeaveType::where('is_active', true)->get();
        $balanceSvc = app(\App\Services\LeaveBalanceService::class);

        $balances = [];
        foreach ($leaveTypes as $type) {
            $balObj = $balanceSvc->getOrCreate($empId, $type->id, $this->upmkYear ?: now()->year);
            $balances[] = [
                'type_id'         => $type->id,
                'type_name'       => $type->name,
                'pool_type'       => $type->pool_type,
                'current_balance' => $balObj->current_balance,
                'earned_balance'  => $balObj->earned_balance,
                'used_balance'    => $balObj->used_balance,
            ];
        }

        $this->upmkEmployeeBalances = $balances;

        // Auto-select jenis cuti pertama jika belum dipilih
        if ($this->upmkLeaveTypeId <= 0 && count($leaveTypes) > 0) {
            $this->upmkLeaveTypeId = $leaveTypes->first()->id;
        }

        $this->refreshUpmkCalculation();
    }

    public function updatedUpmkLeaveTypeId(): void
    {
        $this->refreshUpmkCalculation();
    }

    public function updatedUpmkDays(): void
    {
        $this->refreshUpmkCalculation();
    }

    public function refreshUpmkCalculation(): void
    {
        if ($this->upmkEmployeeId <= 0) {
            $this->upmkCalculation = null;
            return;
        }

        $payoutSvc = app(\App\Services\LeavePayoutService::class);
        $this->upmkCalculation = $payoutSvc->calculatePayout(
            $this->upmkEmployeeId,
            $this->upmkLeaveTypeId,
            (float) $this->upmkDays
        );

        if ($this->upmkCategory === 'resign' && $this->upmkCalculation && isset($this->upmkCalculation['leave_balance'])) {
            $this->upmkDays = (float) $this->upmkCalculation['leave_balance'];
        }
    }

    public function processUpmkAdvanced(): void
    {
        $this->validate([
            'upmkCategory'    => 'required|in:active,resign',
            'upmkEmployeeId'  => 'required|exists:employees,id',
            'upmkLeaveTypeId' => 'required|exists:leave_types,id',
            'upmkDays'        => 'required|numeric|min:0.5',
            'upmkNotes'       => 'required|string|min:5',
        ], [
            'upmkEmployeeId.required'  => 'Pilih karyawan terlebih dahulu.',
            'upmkLeaveTypeId.required' => 'Pilih jenis cuti yang akan dicairkan.',
            'upmkDays.required'        => 'Masukkan jumlah hari cuti yang dicairkan.',
            'upmkDays.min'             => 'Jumlah hari pencairan minimal 0.5 hari.',
            'upmkNotes.required'       => 'Catatan/alasan pencairan UPMK wajib diisi.',
            'upmkNotes.min'            => 'Catatan alasan pencairan minimal 5 karakter.',
        ]);

        $userRole = strtolower(auth()->user()->role ?? '');
        $isOwner  = in_array($userRole, ['owner', 'direktur', 'director', 'superadmin'], true);

        // JIKA OWNER/DIREKTUR -> LANGSUNG PROSES FINAL
        if ($isOwner) {
            $res = app(\App\Services\LeavePayoutService::class)->processPayoutAdvanced(
                $this->upmkEmployeeId,
                $this->upmkLeaveTypeId,
                (float) $this->upmkDays,
                $this->upmkCategory,
                (int) ($this->upmkMonth ?: now()->month),
                (int) ($this->upmkYear ?: now()->year),
                $this->upmkNotes,
                auth()->id()
            );

            if (isset($res['processed']) && $res['processed']) {
                $catLabel = $this->upmkCategory === 'resign' ? 'Karyawan Resign' : 'Karyawan Aktif';
                session()->flash('success', "Pencairan UPMK [{$catLabel}] sebesar Rp " . number_format($res['total_payout'], 0, ',', '.') . " ({$res['days_to_payout']} Hari) berhasil diproses & disetujui!");
                $this->reset(['upmkEmployeeId', 'upmkLeaveTypeId', 'upmkDays', 'upmkNotes', 'upmkEmployeeBalances', 'upmkCalculation']);
            } else {
                session()->flash('error', $res['message'] ?? 'Gagal memproses pencairan UPMK.');
            }
            return;
        }

        // JIKA BUKAN OWNER (HRD / STAFF) -> SIMPAN SEBAGAI PENDING APPROVAL OWNER
        $payoutSvc = app(\App\Services\LeavePayoutService::class);
        $calc      = $payoutSvc->calculatePayout($this->upmkEmployeeId, $this->upmkLeaveTypeId, (float)$this->upmkDays);

        if (!$calc['can_process']) {
            session()->flash('error', $calc['message']);
            return;
        }

        $balObj = \App\Models\LeaveBalance::where('employee_id', $this->upmkEmployeeId)
            ->where('leave_type_id', $this->upmkLeaveTypeId)
            ->where('year', (int)($this->upmkYear ?: now()->year))
            ->first();

        if (!$balObj) {
            session()->flash('error', 'Saldo cuti tidak ditemukan.');
            return;
        }

        $catLabel  = $this->upmkCategory === 'resign' ? 'Pencairan Cuti (Karyawan Resign)' : 'Pencairan Cuti (Karyawan Aktif)';
        $pendingNote = "[PENDING_APPROVAL_OWNER] [{$catLabel}] {$this->upmkNotes} ({$calc['days_to_payout']} Hari × Rp " . number_format($calc['daily_rate'], 0, ',', '.') . " = Total UPMK: Rp " . number_format($calc['total_payout'], 0, ',', '.') . ")";

        \App\Models\LeaveTransaction::create([
            'employee_id'      => $this->upmkEmployeeId,
            'leave_balance_id' => $balObj->id,
            'leave_type_id'    => $this->upmkLeaveTypeId,
            'transaction_type' => 'debit',
            'source_type'      => 'upmk_payout',
            'amount'           => $calc['days_to_payout'],
            'balance_before'   => $balObj->current_balance,
            'balance_after'    => $balObj->current_balance, // Belum terpotong
            'reference_month'  => (int) ($this->upmkMonth ?: now()->month),
            'reference_year'   => (int) ($this->upmkYear ?: now()->year),
            'notes'            => $pendingNote,
            'processed_by'     => auth()->id(),
        ]);

        session()->flash('success', "Pengajuan UPMK {$calc['days_to_payout']} Hari (Rp " . number_format($calc['total_payout'], 0, ',', '.') . ") berhasil dibuat! Status: Menunggu Persetujuan/Approval Owner.");
        $this->reset(['upmkEmployeeId', 'upmkLeaveTypeId', 'upmkDays', 'upmkNotes', 'upmkEmployeeBalances', 'upmkCalculation']);
    }

    public function approvePendingUpmk(int $trxId): void
    {
        $userRole = strtolower(auth()->user()->role ?? '');
        $isOwner  = in_array($userRole, ['owner', 'direktur', 'director', 'superadmin'], true);

        if (!$isOwner) {
            session()->flash('error', 'Hanya Owner / Direktur yang berhak menyetujui pengajuan UPMK.');
            return;
        }

        $trx = \App\Models\LeaveTransaction::find($trxId);
        if (!$trx || !str_contains($trx->notes ?? '', '[PENDING_APPROVAL_OWNER]')) {
            session()->flash('error', 'Transaksi pengajuan UPMK pending tidak ditemukan.');
            return;
        }

        $isResign = str_contains($trx->notes, 'Karyawan Resign');
        $cat = $isResign ? 'resign' : 'active';
        
        $cleanNotes = preg_replace('/\[PENDING_APPROVAL_OWNER\]\s*/', '', $trx->notes);
        $trx->delete();

        $res = app(\App\Services\LeavePayoutService::class)->processPayoutAdvanced(
            $trx->employee_id,
            $trx->leave_type_id,
            (float) abs($trx->amount),
            $cat,
            (int) $trx->reference_month,
            (int) $trx->reference_year,
            "Disetujui oleh Owner (" . auth()->user()->name . ") - " . $cleanNotes,
            auth()->id()
        );

        if (isset($res['processed']) && $res['processed']) {
            session()->flash('success', "Pengajuan UPMK sebesar Rp " . number_format($res['total_payout'], 0, ',', '.') . " BERHASIL DISETUJUI & DIPROSES OLEH OWNER!");
        } else {
            session()->flash('error', $res['message'] ?? 'Gagal menyetujui UPMK.');
        }
    }

    public function rejectPendingUpmk(int $trxId): void
    {
        $userRole = strtolower(auth()->user()->role ?? '');
        $isOwner  = in_array($userRole, ['owner', 'direktur', 'director', 'superadmin'], true);

        if (!$isOwner) {
            session()->flash('error', 'Hanya Owner / Direktur yang berhak menolak pengajuan UPMK.');
            return;
        }

        $trx = \App\Models\LeaveTransaction::find($trxId);
        if (!$trx || !str_contains($trx->notes ?? '', '[PENDING_APPROVAL_OWNER]')) {
            session()->flash('error', 'Transaksi pending tidak ditemukan.');
            return;
        }

        $ownerName = auth()->user()->name;
        $trx->update([
            'notes' => "[DITOLAK_OWNER] (Ditolak oleh Owner {$ownerName} pd " . now()->format('d M Y H:i') . ") " . str_replace('[PENDING_APPROVAL_OWNER]', '', $trx->notes),
        ]);

        session()->flash('success', 'Pengajuan UPMK telah DITOLAK oleh Owner.');
    }

    public function getUpmkHistory()
    {
        $perPageVal = in_array((int)$this->upmkPerPage, [10, 50, 100, 200, 500], true) ? (int)$this->upmkPerPage : 10;

        return \App\Models\LeaveTransaction::with(['employee.user', 'employee.position', 'leaveType', 'performer'])
            ->whereIn('source_type', ['upmk', 'upmk_payout'])
            ->when($this->upmkSearchQuery, function($q) {
                $q->where(function($sub) {
                    $sub->whereHas('employee.user', fn($sq) => $sq->where('name', 'like', '%' . $this->upmkSearchQuery . '%'))
                        ->orWhere('notes', 'like', '%' . $this->upmkSearchQuery . '%');
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate($perPageVal);
    }

    // ─── Tab: Reset Tahunan ──────────────────────────────────────────────────

    public function previewReset(): void
    {
        $this->resetPreview  = app(\App\Services\LeaveExpiryService::class)->previewExpiry($this->filterYear - 1);
        $this->resetConfirmed = false;
    }

    public function executeReset(): void
    {
        if (!$this->resetConfirmed) {
            session()->flash('error', 'Centang konfirmasi terlebih dahulu.');
            return;
        }
        $reset = app(\App\Services\LeaveExpiryService::class)->runAnnualReset($this->filterYear - 1, auth()->id());
        $this->resetPreview   = null;
        $this->resetConfirmed = false;
        session()->flash('success', "Reset tahunan selesai. {$reset->total_employees} karyawan, {$reset->total_days_expired} hari hangus.");
    }

    // ─── Modal Pengaturan Halaman (Page Access Control Multi-Select) ─────────
    public bool   $showAccessModal      = false;
    public ?int   $editingConfigId      = null;
    public string $accessTargetType     = 'positions'; // positions | departments | employees
    public array  $selectedTargetIds    = [];
    public array  $selectedAccessTabs   = ['pending_final', 'pending_initial', 'history', 'balances', 'conversions'];
    public array  $selectedAccessActions= ['approve_leave', 'reject_leave', 'override_approve', 'convert_hk', 'manual_credit', 'upmk', 'reset'];

    public function openAccessModal(): void
    {
        $this->resetAccessForm();
        $this->showAccessModal = true;
    }

    public function closeAccessModal(): void
    {
        $this->showAccessModal = false;
        $this->resetAccessForm();
    }

    public function resetAccessForm(): void
    {
        $this->editingConfigId       = null;
        $this->accessTargetType      = 'positions';
        $this->selectedTargetIds     = [];
        $this->selectedAccessTabs    = ['pending_final', 'pending_initial', 'history', 'balances', 'conversions'];
        $this->selectedAccessActions = ['approve_leave', 'reject_leave', 'override_approve', 'convert_hk', 'manual_credit', 'upmk', 'reset'];
    }

    public function editAccessConfig(int $configId): void
    {
        $config = \App\Models\PageAccessConfig::find($configId);
        if (!$config) return;

        $this->editingConfigId       = $config->id;
        $this->accessTargetType      = $config->target_type;
        $this->selectedTargetIds     = array_map('intval', $config->target_ids ?: []);
        $this->selectedAccessTabs    = $config->allowed_tabs ?: [];
        $this->selectedAccessActions = $config->allowed_actions ?: [];
    }

    public function deleteAccessConfig(int $configId): void
    {
        \App\Models\PageAccessConfig::destroy($configId);
        $this->resetAccessForm();
        session()->flash('success', 'Hak akses berhasil dicabut.');
    }

    public function saveAccessConfig(): void
    {
        $this->validate([
            'accessTargetType'  => 'required|in:positions,departments,employees',
            'selectedTargetIds' => 'required|array|min:1',
        ], [
            'selectedTargetIds.required' => 'Pilih minimal 1 target jabatan / departemen / karyawan.',
            'selectedTargetIds.min'      => 'Pilih minimal 1 target.',
        ]);

        if ($this->editingConfigId) {
            $config = \App\Models\PageAccessConfig::find($this->editingConfigId);
            if ($config) {
                $config->update([
                    'target_type'     => $this->accessTargetType,
                    'target_ids'      => array_values(array_map('intval', $this->selectedTargetIds)),
                    'allowed_tabs'    => array_values($this->selectedAccessTabs),
                    'allowed_actions' => array_values($this->selectedAccessActions),
                    'is_active'       => true,
                ]);
            }
        } else {
            \App\Models\PageAccessConfig::create([
                'page_key'        => 'owner_leave',
                'target_type'     => $this->accessTargetType,
                'target_ids'      => array_values(array_map('intval', $this->selectedTargetIds)),
                'allowed_tabs'    => array_values($this->selectedAccessTabs),
                'allowed_actions' => array_values($this->selectedAccessActions),
                'is_active'       => true,
            ]);
        }

        $this->resetAccessForm();
        session()->flash('success', 'Konfigurasi hak akses modul halaman berhasil disimpan.');
    }

    public function canAccessTab(string $tabKey): bool
    {
        return \App\Services\PageAccessService::canAccessTab(auth()->user(), 'owner_leave', $tabKey);
    }

    public function canAccessAction(string $actionKey): bool
    {
        return \App\Services\PageAccessService::canAccessAction(auth()->user(), 'owner_leave', $actionKey);
    }

    public function confirmCancelUpmk(int $trxId): void
    {
        $trx = \App\Models\LeaveTransaction::with(['employee.user', 'leaveType'])->find($trxId);
        if (!$trx) return;

        $this->cancelUpmkTrxId     = $trxId;
        $this->cancelUpmkReason    = '';
        $this->cancelUpmkTargetTrx = [
            'id'             => $trx->id,
            'employee_name'  => $trx->employee->user->name ?? '-',
            'amount'         => abs($trx->amount),
            'leave_type'     => $trx->leaveType->name ?? 'Cuti Tahunan',
            'notes'          => $trx->notes,
        ];
        $this->showCancelUpmkModal = true;
    }

    public function executeCancelUpmk(): void
    {
        $this->validate([
            'cancelUpmkReason' => 'required|string|min:5',
        ], [
            'cancelUpmkReason.required' => 'Alasan pembatalan wajib diisi.',
            'cancelUpmkReason.min'      => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        if ($this->cancelUpmkTrxId <= 0) return;

        $payoutSvc = app(\App\Services\LeavePayoutService::class);
        $res = $payoutSvc->cancelPayout(
            $this->cancelUpmkTrxId,
            $this->cancelUpmkReason,
            (int) auth()->id()
        );

        if ($res['success']) {
            session()->flash('success', $res['message']);
            $this->showCancelUpmkModal = false;
            $this->cancelUpmkTrxId     = 0;
            $this->cancelUpmkReason    = '';
            $this->cancelUpmkTargetTrx = null;
        } else {
            session()->flash('error', $res['message']);
        }
    }

    public function render()
    {
        // Query Karyawan Aktif terurut Alfabetis A-Z
        $sortedEmployees = Employee::with(['user', 'position'])
            ->where('is_active', true)
            ->whereHas('user')
            ->get()
            ->sortBy(fn($e) => strtolower($e->user->name ?? ''), SORT_NATURAL)
            ->values();

        return view('livewire.owner.leave-management', [
            'balances'               => $this->activeTab === 'balances' ? $this->getBalanceSummaries() : null,
            'pendingConversions'      => $this->activeTab === 'conversions' ? $this->getPendingConversions() : collect(),
            'pendingApprovals'       => $this->activeTab === 'pending_final' || $this->activeTab === 'approvals' ? $this->getPendingOwnerApprovals() : collect(),
            'pendingInitialApprovals' => $this->activeTab === 'pending_initial' ? $this->getPendingInitialApprovals() : null,
            'approvalHistory'        => $this->activeTab === 'history' ? $this->getApprovalHistory() : null,
            'manualCreditHistory'    => $this->activeTab === 'manual' ? $this->getManualCreditHistory() : null,
            'upmkHistory'            => $this->activeTab === 'upmk' ? $this->getUpmkHistory() : null,
            'leaveTypes'             => LeaveType::active()->get(),
            'employees'              => $sortedEmployees,
            'allPositions'           => \App\Models\Position::all(),
            'allDepartments'         => \App\Models\Department::all(),
            'activeAccessConfigs'    => \App\Models\PageAccessConfig::where('page_key', 'owner_leave')->get(),
        ]);
    }
}

