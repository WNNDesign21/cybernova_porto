<?php

namespace App\Livewire\Shared;

use App\Models\ApprovalLog;
use App\Models\Expense;
use App\Services\UniversalApprovalService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class DynamicExpenseApproval extends Component
{
    use WithPagination, WithFileUploads;

    protected $paginationTheme = 'tailwind';

    public string $activeTab = 'pending'; // 'pending', 'history'
    public string $stepFilter = 'all'; // 'all', '1', '2', '3'
    public string $search = '';

    // Filters
    public string $periodType = 'month'; // 'month', 'range', 'all'
    public string $filterMonth = '';
    public string $filterYear = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public string $outletPengukuhan = '';
    public string $outletPengaju = '';
    public string $categoryId = '';
    public string $brandCode = '';

    // Multi-Select Batch States
    public array $selectedLogIds = [];
    public bool $selectAll = false;

    // Batch Review Modal States
    public bool $showBatchApproveModal = false;
    public bool $showBatchRejectModal = false;
    public string $batchRejectNotes = '';
    public bool $showBatchRollbackModal = false;
    public string $batchRollbackType = 'one_step'; // 'one_step' or 'to_creator'
    public string $batchRollbackReason = '';

    public function mount(): void
    {
        $this->filterMonth = now()->format('m');
        $this->filterYear  = now()->format('Y');
    }

    public function updated($propertyName): void
    {
        if (in_array($propertyName, ['search', 'activeTab', 'stepFilter', 'periodType', 'filterMonth', 'filterYear', 'dateFrom', 'dateTo', 'outletPengukuhan', 'outletPengaju', 'categoryId', 'brandCode'])) {
            $this->selectedLogIds = [];
            $this->selectAll = false;
            $this->resetPage();
        }
    }

    public function applyActiveExpenseFilters($eQuery): void
    {
        // Filter Periode
        if ($this->periodType === 'month') {
            if ($this->filterMonth && $this->filterYear) {
                $eQuery->whereYear('date', $this->filterYear)->whereMonth('date', $this->filterMonth);
            }
        } elseif ($this->periodType === 'range') {
            if ($this->dateFrom) {
                $eQuery->whereDate('date', '>=', $this->dateFrom);
            }
            if ($this->dateTo) {
                $eQuery->whereDate('date', '<=', $this->dateTo);
            }
        }

        // Filter Cabang Pengukuhan (outlet_id)
        if ($this->outletPengukuhan) {
            $eQuery->where('outlet_id', $this->outletPengukuhan);
        }

        // Filter Cabang Pengaju (karyawan -> outlet_id)
        if ($this->outletPengaju) {
            $eQuery->whereHas('employee', fn($empQ) => $empQ->where('outlet_id', $this->outletPengaju));
        }

        // Filter Jenis Beban (category_id / category_code / category name)
        if ($this->categoryId) {
            $cleanCat = trim($this->categoryId);
            $eQuery->where(function ($cq) use ($cleanCat) {
                $cq->where('category_id', $cleanCat)
                   ->orWhere('category_code', 'like', '%' . $cleanCat . '%')
                   ->orWhere('category_id', 'like', '%' . $cleanCat . '%');
            });
        }

        // Filter Merek Beban (brand_code / brand name)
        if ($this->brandCode) {
            $cleanBrand = trim($this->brandCode);
            $eQuery->where(function ($bq) use ($cleanBrand) {
                $bq->where('brand_code', $cleanBrand)
                   ->orWhere('brand_code', 'like', $cleanBrand . ' %')
                   ->orWhere('brand_code', 'like', '%' . $cleanBrand . '%');
            });
        }

        // Search
        if ($this->search) {
            $eQuery->where(function ($sq) {
                $sq->where('description', 'like', '%' . $this->search . '%')
                   ->orWhere('amount', 'like', '%' . $this->search . '%')
                   ->orWhere('brand_code', 'like', '%' . $this->search . '%')
                   ->orWhere('category_code', 'like', '%' . $this->search . '%');
            });
        }
    }

    public function updatedSelectAll($value): void
    {
        if ($value) {
            $user = Auth::user();
            $posId = $user->employee?->position_id;
            
            // Get all selectable pending log IDs matching EXACTLY the active filters
            $logs = ApprovalLog::where('approvable_type', Expense::class)
                ->where('status', 'pending')
                ->whereHasMorph('approvable', [Expense::class], function ($eQuery) {
                    $eQuery->whereNotIn('status', ['paid', 'rejected']);
                    $this->applyActiveExpenseFilters($eQuery);
                })
                ->where(function ($q) use ($user, $posId) {
                    $q->where('approver_user_id', $user->id);
                    if ($posId) {
                        $q->orWhere('approver_position_id', $posId);
                    }
                })
                ->when($this->stepFilter !== 'all', function ($q) {
                    $q->where('step_order', (int)$this->stepFilter);
                })
                ->pluck('id')
                ->map(fn($id) => (int)$id)
                ->toArray();

            $this->selectedLogIds = $logs;
        } else {
            $this->selectedLogIds = [];
        }
    }

    public function toggleSelectLog(int $logId): void
    {
        if (in_array($logId, $this->selectedLogIds, true)) {
            $this->selectedLogIds = array_values(array_diff($this->selectedLogIds, [$logId]));
        } else {
            $this->selectedLogIds[] = $logId;
        }
    }

    public function openBatchApproveModal(): void
    {
        if (empty($this->selectedLogIds)) {
            session()->flash('error', 'Pilih minimal satu pengajuan untuk disetujui.');
            return;
        }
        $this->showBatchApproveModal = true;
    }

    public function openBatchRejectModal(): void
    {
        if (empty($this->selectedLogIds)) {
            session()->flash('error', 'Pilih minimal satu pengajuan untuk ditolak.');
            return;
        }
        $this->batchRejectNotes = '';
        $this->showBatchRejectModal = true;
    }

    public function executeBatchApprove(): void
    {
        if (empty($this->selectedLogIds)) return;

        $user = Auth::user();
        $posId = $user->employee?->position_id;

        // Fetch strictly isolated logs
        $logs = ApprovalLog::with(['step', 'approvable'])
            ->whereIn('id', $this->selectedLogIds)
            ->where('status', 'pending')
            ->where(function ($q) use ($user, $posId) {
                $q->where('approver_user_id', $user->id);
                if ($posId) {
                    $q->orWhere('approver_position_id', $posId);
                }
            })
            ->get();

        $successCount = 0;
        $finalStepCount = 0;

        foreach ($logs as $log) {
            // Jika final step, butuh pencairan dana per item
            if ($log->step?->is_final_step) {
                $finalStepCount++;
                continue;
            }

            $ok = UniversalApprovalService::processDecision($log->id, 'approve', 'Disetujui Massal (Batch)', $user);
            if ($ok) {
                $successCount++;
            }
        }

        $this->selectedLogIds = [];
        $this->selectAll = false;
        $this->showBatchApproveModal = false;

        if ($successCount > 0) {
            $msg = "Berhasil menyetujui {$successCount} pengajuan beban secara massal!";
            if ($finalStepCount > 0) {
                $msg .= " ({$finalStepCount} pengajuan dilewati karena merupakan tahap pencairan dana final yang memerlukan upload bukti bayar).";
            }
            session()->flash('success', $msg);
        } else {
            if ($finalStepCount > 0) {
                session()->flash('error', "Semua ({$finalStepCount}) item yang dipilih adalah tahap Pencairan Dana Final. Silakan cairkan langsung per item dengan tombol 'Bayar / Cairkan Dana'.");
            } else {
                session()->flash('error', 'Tidak ada pengajuan yang berhasil diproses.');
            }
        }
    }

    public function executeBatchReject(): void
    {
        if (empty($this->selectedLogIds)) return;

        $user = Auth::user();
        $posId = $user->employee?->position_id;

        $notes = trim($this->batchRejectNotes) ?: 'Ditolak secara massal oleh ' . $user->name;

        // Fetch strictly isolated logs
        $logs = ApprovalLog::whereIn('id', $this->selectedLogIds)
            ->where('status', 'pending')
            ->where(function ($q) use ($user, $posId) {
                $q->where('approver_user_id', $user->id);
                if ($posId) {
                    $q->orWhere('approver_position_id', $posId);
                }
            })
            ->get();

        $rejectCount = 0;
        foreach ($logs as $log) {
            $ok = UniversalApprovalService::processDecision($log->id, 'reject', $notes, $user);
            if ($ok) {
                $rejectCount++;
            }
        }

        $this->selectedLogIds = [];
        $this->selectAll = false;
        $this->showBatchRejectModal = false;

        session()->flash('success', "Berhasil menolak {$rejectCount} pengajuan beban secara massal.");
    }

    public function openBatchRollbackModal(): void
    {
        if (empty($this->selectedLogIds)) {
            session()->flash('error', 'Pilih minimal satu pengajuan untuk di-rollback.');
            return;
        }
        $this->batchRollbackType = 'one_step';
        $this->batchRollbackReason = '';
        $this->showBatchRollbackModal = true;
    }

    public function executeBatchRollback(): void
    {
        if (empty($this->selectedLogIds)) return;

        $user = Auth::user();
        $posId = $user->employee?->position_id;

        $reason = trim($this->batchRollbackReason) ?: 'Rollback massal oleh ' . $user->name;

        // Fetch strictly isolated logs with approvable and approvalLogs
        $logs = ApprovalLog::with(['approvable.approvalLogs.step'])
            ->whereIn('id', $this->selectedLogIds)
            ->where('status', 'pending')
            ->where(function ($q) use ($user, $posId) {
                $q->where('approver_user_id', $user->id);
                if ($posId) {
                    $q->orWhere('approver_position_id', $posId);
                }
            })
            ->get();

        $successCount = 0;

        foreach ($logs as $log) {
            $expense = $log->approvable;
            if (!$expense) continue;

            if ($this->batchRollbackType === 'to_creator') {
                $ok = UniversalApprovalService::rollbackToCreator($expense->id, Expense::class, $user, $reason);
            } else {
                // One step rollback: cari log approved sebelumnya
                $prevApprovedLog = $expense->approvalLogs
                    ->where('status', 'approved')
                    ->sortByDesc('step_order')
                    ->first();

                if ($prevApprovedLog) {
                    $ok = UniversalApprovalService::rollbackDecision($prevApprovedLog->id, $user, $reason);
                } else {
                    // Fallback jika belum ada log approved (step 1)
                    $ok = UniversalApprovalService::rollbackToCreator($expense->id, Expense::class, $user, $reason);
                }
            }

            if ($ok) {
                $successCount++;
            }
        }

        $this->selectedLogIds = [];
        $this->selectAll = false;
        $this->showBatchRollbackModal = false;

        if ($successCount > 0) {
            $msg = $this->batchRollbackType === 'to_creator'
                ? "Berhasil me-rollback penuh {$successCount} pengajuan beban ke Pengaju (Step 1)!"
                : "Berhasil me-rollback mundur 1 step untuk {$successCount} pengajuan beban!";
            session()->flash('success', $msg);
        } else {
            session()->flash('error', 'Tidak ada pengajuan yang berhasil di-rollback. Pastikan status antrean sesuai.');
        }
    }

    public function setStepFilter(string $step): void
    {
        $this->stepFilter = $step;
        $this->resetPage();
    }

    // Detail Modal States
    public bool $showDetailModal = false;
    public bool $isEditMode = false;

    // Revision Edit Form Fields
    public string $editDescription = '';
    public string $editAmount = '';
    public string $editDate = '';
    public string $editOutletId = '';
    public string $editCategoryId = '';
    public string $editBrandCode = '';
    public string $editCostCenter = '';
    public string $editPaymentMethod = '';
    public string $editIposNo = '';
    public $editEvidenceImg = null;
    public string $editRevisionNotes = '';

    // Reject Modal States
    public bool   $showRejectModal = false;
    public ?int   $rejectLogId = null;
    public string $rejectNotes = '';

    // Original Identical Payment Modal States
    public bool   $showPaymentModal = false;
    public ?int   $paymentLogId = null;
    public ?int   $selectedExpenseId = null;
    public int    $paymentStep = 1; // 1: Select Method, 2: Upload Proof & Notes & WA
    public string $paymentMethod = ''; // 'kas_beban', 'bca', 'mandiri', 'bni'
    public bool   $waKirimSent = false;
    public bool   $waKonfirmasiSent = false;
    public        $paymentProof = null;
    public ?string $existingPaymentProof = null;
    public string $paymentNotes = '';

    public function processApprove(int $logId): void
    {
        $log = ApprovalLog::with('step')->findOrFail($logId);
        $user = Auth::user();

        if ($log->step?->is_final_step) {
            $this->openPaymentModal($logId);
            return;
        }

        $success = UniversalApprovalService::processDecision($logId, 'approve', 'Disetujui', $user);
        if ($success) {
            session()->flash('success', 'Permohonan beban berhasil disetujui untuk step ini!');
        } else {
            session()->flash('error', 'Gagal memproses persetujuan.');
        }
    }

    public function openRejectModal(int $logId): void
    {
        $this->rejectLogId = $logId;
        $this->rejectNotes = '';
        $this->showRejectModal = true;
    }

    public function confirmReject(): void
    {
        if (!$this->rejectLogId) return;

        $user = Auth::user();
        $success = UniversalApprovalService::processDecision($this->rejectLogId, 'reject', $this->rejectNotes, $user);

        if ($success) {
            session()->flash('success', 'Permohonan beban telah ditolak.');
        } else {
            session()->flash('error', 'Gagal menolak permohonan.');
        }

        $this->showRejectModal = false;
    }

    public function openPaymentModal(int $logId): void
    {
        $log = ApprovalLog::with('approvable')->findOrFail($logId);
        $expense = $log->approvable;

        $this->paymentLogId      = $logId;
        $this->selectedExpenseId = $expense?->id;

        // Memetakan payment_source lama jika ada
        $mappedMethod = '';
        if ($expense && $expense->payment_source) {
            $mappedMethod = match($expense->payment_source) {
                'Kas Beban Perusahaan' => 'kas_beban',
                'Kas Bank BCA' => 'bca',
                'Kas Bank Mandiri' => 'mandiri',
                'Kas Bank BNI' => 'bni',
                default => ''
            };
        }

        $this->paymentMethod         = $mappedMethod;
        $this->paymentStep           = $mappedMethod ? 2 : 1;
        $this->waKirimSent           = (bool)($expense->wa_kirim_sent ?? false);
        $this->waKonfirmasiSent      = (bool)($expense->wa_konfirmasi_sent ?? false);
        $this->paymentNotes          = $expense->payment_notes ?? '';
        $this->existingPaymentProof  = $expense->payment_proof_img ?? null;
        $this->reset(['paymentProof']);

        $this->showPaymentModal = true;
    }

    public function selectPaymentMethod(string $method): void
    {
        $this->paymentMethod = $method;
        $this->paymentStep   = 2;
    }

    public function confirmWaKirim(): void
    {
        $this->waKirimSent = true;
        if ($this->selectedExpenseId) {
            Expense::where('id', $this->selectedExpenseId)->update(['wa_kirim_sent' => true]);
        }
        session()->flash('success', 'Notifikasi pengiriman WA ke Admin Saldo berhasil dikonfirmasi.');
    }

    public function confirmWaKonfirmasi(): void
    {
        $this->waKonfirmasiSent = true;
        if ($this->selectedExpenseId) {
            Expense::where('id', $this->selectedExpenseId)->update(['wa_konfirmasi_sent' => true]);
        }
        session()->flash('success', 'Notifikasi konfirmasi WA ke Karyawan berhasil dikonfirmasi.');
    }

    public function submitPayment(): void
    {
        // Untuk kas_beban, wajib WA Kirim
        if ($this->paymentMethod === 'kas_beban' && !$this->waKirimSent) {
            session()->flash('error', 'Wajib mengirim konfirmasi WA ke Admin Saldo terlebih dahulu.');
            return;
        }

        // Wajib WA Konfirmasi ke Karyawan
        if (!$this->waKonfirmasiSent) {
            session()->flash('error', 'Wajib mengirim konfirmasi WA ke Karyawan terlebih dahulu.');
            return;
        }

        // Salah satu antara Bukti File (baru/lama) ATAU Catatan Pembayaran harus terisi
        $hasFile = $this->paymentProof || $this->existingPaymentProof;
        $hasNotes = !empty(trim($this->paymentNotes));

        if (!$hasFile && !$hasNotes) {
            session()->flash('error', 'Wajib melampirkan file Bukti Transfer ATAU menuliskan Catatan Pembayaran.');
            return;
        }

        if ($this->paymentProof) {
            $this->validate([
                'paymentProof' => 'file|mimes:jpg,jpeg,png,pdf|max:5120'
            ], [
                'paymentProof.file'  => 'Bukti transfer harus berupa berkas valid.',
                'paymentProof.mimes' => 'Format berkas bukti transfer harus berupa JPG, PNG, atau PDF.',
                'paymentProof.max'   => 'Ukuran berkas bukti transfer maksimal 5MB.'
            ]);
        }

        if ($hasNotes) {
            $this->validate([
                'paymentNotes' => 'string|min:3'
            ], [
                'paymentNotes.min' => 'Catatan minimal 3 karakter.'
            ]);
        }

        $path = $this->existingPaymentProof;
        if ($this->paymentProof) {
            $path = $this->paymentProof->store('payment_proofs', 'public');
        }

        $expense = Expense::findOrFail($this->selectedExpenseId);

        $mappedSource = match($this->paymentMethod) {
            'kas_beban' => 'Kas Beban Perusahaan',
            'bca'       => 'Kas Bank BCA',
            'mandiri'   => 'Kas Bank Mandiri',
            'bni'       => 'Kas Bank BNI',
            default     => $this->paymentMethod
        };

        $user = Auth::user();

        $expense->update([
            'status'            => 'paid',
            'is_rollback'       => false,
            'payment_proof_img' => $path,
            'payment_notes'     => $this->paymentNotes,
            'payment_source'    => $mappedSource,
            'paid_by'           => $user->id,
            'paid_at'           => now(),
        ]);

        if ($this->paymentLogId) {
            UniversalApprovalService::processDecision($this->paymentLogId, 'approve', 'Pencairan Dana Paid (' . $mappedSource . ')', $user);
        }

        $this->showPaymentModal = false;
        $this->showDetailModal  = false;
        session()->flash('success', 'Bukti pembayaran berhasil disimpan. Transaksi pencairan dana selesai.');
    }

    // Rollback Modal States
    public bool   $showRollbackModal = false;
    public ?int   $rollbackExpenseId = null;
    public ?int   $rollbackLogId = null;
    public string $rollbackType = 'one_step'; // 'one_step' or 'to_creator'
    public string $rollbackReason = '';

    public function openRollbackModal(int $expenseId, ?int $logId = null): void
    {
        $this->rollbackExpenseId = $expenseId;
        $this->rollbackLogId     = $logId;
        $this->rollbackType      = 'one_step';
        $this->rollbackReason    = '';
        $this->showRollbackModal = true;
    }

    public function confirmRollback(): void
    {
        if (!$this->rollbackExpenseId) return;

        $user = Auth::user();
        $expense = Expense::with('approvalLogs.step')->find($this->rollbackExpenseId);
        if (!$expense) return;

        $reason = trim($this->rollbackReason) ?: 'Rollback oleh ' . $user->name;

        if ($this->rollbackType === 'to_creator') {
            $success = UniversalApprovalService::rollbackToCreator($expense->id, Expense::class, $user, $reason);
        } else {
            // One step rollback
            // Cari target log yang akan di-rollback
            $targetLogId = $this->rollbackLogId;

            if (!$targetLogId) {
                // Jika dipanggil dari kartu pending (misal status pending di step 2/3), cari log approved sebelumnya
                $prevApprovedLog = $expense->approvalLogs
                    ->where('status', 'approved')
                    ->sortByDesc('step_order')
                    ->first();
                $targetLogId = $prevApprovedLog?->id;
            }

            if (!$targetLogId) {
                // Jika belum ada log approved sebelumnya (misal baru di step 1 atau baru dibuat), rollback mundur sama dengan rollback ke awal
                $success = UniversalApprovalService::rollbackToCreator($expense->id, Expense::class, $user, $reason);
            } else {
                $success = UniversalApprovalService::rollbackDecision($targetLogId, $user, $reason);
            }
        }

        if ($success) {
            $this->showRollbackModal = false;
            $this->showDetailModal   = false;
            $msg = $this->rollbackType === 'to_creator' 
                ? 'Permohonan beban berhasil di-rollback penuh ke Pengaju (Step 1)!'
                : 'Permohonan beban berhasil di-rollback mundur 1 step!';
            session()->flash('success', $msg);
        } else {
            session()->flash('error', 'Gagal memproses rollback. Pastikan step selanjutnya belum diproses/selesai.');
        }
    }

    public function rollback(int $logId): void
    {
        $log = ApprovalLog::find($logId);
        if ($log && $log->approvable_id) {
            $this->openRollbackModal($log->approvable_id, $log->id);
        }
    }

    public function openDetailModal(int $expenseId): void
    {
        $this->selectedExpenseId = $expenseId;
        $this->isEditMode        = false;
        $this->resetErrorBag();
        $this->resetValidation();

        $expense = Expense::find($expenseId);
        if ($expense) {
            $this->editDescription   = $expense->description ?? '';
            $this->editAmount        = (string)$expense->amount;
            $this->editDate          = $expense->date ? \Carbon\Carbon::parse($expense->date)->format('Y-m-d') : '';
            $this->editOutletId      = (string)($expense->outlet_id ?? '');
            $this->editCategoryId    = (string)($expense->category_code ?: ($expense->category_id ?? ''));
            $this->editBrandCode     = (string)($expense->brand_code ?? '');
            $this->editPaymentMethod = (string)($expense->payment_method ?: ($expense->payment_source ?? ''));
            $this->editCostCenter    = $expense->cost_center ?? '';
            $this->editIposNo        = $expense->ipos_transaction_no ?? '';
            $this->editEvidenceImg   = null;
            $this->editRevisionNotes = '';
        }

        $this->showDetailModal   = true;
    }

    public function setEditMode(bool $status): void
    {
        $this->isEditMode = $status;
        $this->resetErrorBag();
        $this->resetValidation();

        if ($status && $this->selectedExpenseId) {
            $expense = Expense::find($this->selectedExpenseId);
            if ($expense) {
                $this->editDescription   = $expense->description ?? '';
                $this->editAmount        = (string)$expense->amount;
                $this->editDate          = $expense->date ? \Carbon\Carbon::parse($expense->date)->format('Y-m-d') : '';
                $this->editOutletId      = (string)($expense->outlet_id ?? '');
                $this->editCategoryId    = (string)($expense->category_code ?: ($expense->category_id ?? ''));
                $this->editBrandCode     = (string)($expense->brand_code ?? '');
                $this->editPaymentMethod = (string)($expense->payment_method ?: ($expense->payment_source ?? ''));
                $this->editCostCenter    = $expense->cost_center ?? '';
                $this->editIposNo        = $expense->ipos_transaction_no ?? '';
                $this->editRevisionNotes = '';
            }
        }
    }

    public function saveRevision(): void
    {
        if (!$this->selectedExpenseId) return;

        $this->validate([
            'editRevisionNotes' => 'required|string|min:4',
            'editAmount'        => 'required|numeric|min:0',
            'editDescription'   => 'nullable|string',
            'editEvidenceImg'   => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ], [
            'editRevisionNotes.required' => 'Wajib mengisi Alasan Revisi / Catatan Perubahan.',
            'editRevisionNotes.min'      => 'Alasan revisi minimal 4 karakter.',
            'editRevisionNotes.string'   => 'Alasan revisi harus berupa teks valid.',
            'editAmount.required'        => 'Nominal beban wajib diisi.',
            'editAmount.numeric'         => 'Nominal beban harus berupa angka valid.',
            'editEvidenceImg.mimes'      => 'Format berkas bukti nota harus JPG, PNG, atau PDF.',
            'editEvidenceImg.max'        => 'Ukuran foto bukti nota maksimal 5MB.',
        ]);

        $expense = Expense::findOrFail($this->selectedExpenseId);

        $fieldsTracked = [
            'description'         => 'Deskripsi Beban',
            'amount'              => 'Nominal Beban',
            'date'                => 'Tanggal Beban',
            'outlet_id'           => 'Cabang Pengukuhan',
            'category_id'         => 'Jenis/Kategori Beban',
            'brand_code'          => 'Merek (Brand)',
            'cost_center'         => 'Cost Center',
            'payment_method'      => 'Metode Pembayaran',
            'ipos_transaction_no' => 'No. Transaksi IPOS',
        ];

        $newValues = [
            'description'         => trim($this->editDescription),
            'amount'              => (float)$this->editAmount,
            'date'                => $this->editDate ?: null,
            'outlet_id'           => $this->editOutletId ? (int)$this->editOutletId : null,
            'category_id'         => $this->editCategoryId ?: null,
            'category_code'       => $this->editCategoryId ?: null,
            'brand_code'          => $this->editBrandCode ?: null,
            'cost_center'         => $this->editCostCenter ?: null,
            'payment_method'      => $this->editPaymentMethod ?: null,
            'ipos_transaction_no' => $this->editIposNo ?: null,
        ];

        $changes = [];

        foreach ($fieldsTracked as $key => $label) {
            $oldVal = $expense->{$key};
            $newVal = $newValues[$key];

            // Normalize for comparison
            $oldNormalized = is_null($oldVal) ? '' : (string)$oldVal;
            $newNormalized = is_null($newVal) ? '' : (string)$newVal;

            if ($key === 'amount') {
                $oldNormalized = (string)(float)$oldVal;
                $newNormalized = (string)(float)$newVal;
            }

            if ($oldNormalized !== $newNormalized) {
                $changes[] = [
                    'field'     => $key,
                    'label'     => $label,
                    'old_value' => $oldVal,
                    'new_value' => $newVal,
                ];
            }
        }

        // Check image update
        if ($this->editEvidenceImg) {
            $path = $this->editEvidenceImg->store('expense_evidences', 'public');
            $changes[] = [
                'field'     => 'evidence_img',
                'label'     => 'Foto Bukti Nota',
                'old_value' => $expense->evidence_img ? 'Foto Nota Lama' : 'Tidak ada foto',
                'new_value' => 'Foto Nota Baru Diunggah',
            ];
            $newValues['evidence_img'] = $path;
        }

        if (empty($changes)) {
            session()->flash('error', 'Tidak ada perubahan data yang dilakukan.');
            return;
        }

        // Update Expense
        $expense->update($newValues);

        // Record Audit Revision Log
        \App\Models\ExpenseRevision::create([
            'expense_id'     => $expense->id,
            'user_id'        => Auth::id(),
            'changes'        => $changes,
            'revision_notes' => trim($this->editRevisionNotes),
        ]);

        $this->isEditMode = false;
        $this->reset(['editEvidenceImg', 'editRevisionNotes']);

        session()->flash('success', 'Revisi data permohonan beban berhasil disimpan & dicatat ke Riwayat Audit Log.');
    }

    public function render()
    {
        UniversalApprovalService::syncExpenseApprovalLogs();

        $detailExpense  = null;
        $paymentExpense = null;

        if ($this->showDetailModal && $this->selectedExpenseId) {
            $detailExpense = Expense::with(['outlet', 'employee.user', 'approvalLogs.position', 'approvalLogs.approverUser', 'approvalLogs.actionUser', 'approvalLogs.step', 'revisions.user'])
                ->find($this->selectedExpenseId);
        }

        if ($this->showPaymentModal && $this->selectedExpenseId) {
            $paymentExpense = Expense::find($this->selectedExpenseId);
        }

        $user  = Auth::user();
        $posId = $user?->employee?->position_id;

        $pendingLogs = ApprovalLog::with([
                'step',
                'flow',
                'approvable.employee.user',
                'approvable.employee.position',
                'approvable.outlet',
                'approvable.category',
                'approvable.approvalLogs.step',
            ])
            ->where('approvable_type', Expense::class)
            ->where('status', 'pending')
            ->whereHasMorph('approvable', [Expense::class], function ($eQuery) {
                $eQuery->whereNotIn('status', ['paid', 'rejected']);
                $this->applyActiveExpenseFilters($eQuery);
            })
            ->where(function ($q) use ($user, $posId) {
                $q->where('approver_user_id', $user->id);
                if ($posId) {
                    $q->orWhere('approver_position_id', $posId);
                }
            })
            ->when($this->stepFilter !== 'all', function ($q) {
                $q->where('step_order', (int)$this->stepFilter);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(12, ['*'], 'pendingPage');

        $historyLogs = ApprovalLog::with([
                'step',
                'actionUser',
                'approvable.employee.user',
                'approvable.employee.position',
                'approvable.outlet',
                'approvable.category',
                'approvable.approvalLogs.step',
            ])
            ->where('approvable_type', Expense::class)
            ->whereIn('status', ['approved', 'rejected', 'skipped'])
            ->whereHasMorph('approvable', [Expense::class], function ($eQuery) {
                $this->applyActiveExpenseFilters($eQuery);
            })
            ->where(function ($q) use ($user, $posId) {
                $q->where('approver_user_id', $user->id)
                  ->orWhere('action_by', $user->id);
                if ($posId) {
                    $q->orWhere('approver_position_id', $posId);
                }
            })
            ->orderBy('action_at', 'desc')
            ->paginate(12, ['*'], 'historyPage');

        $stepCounts = [
            '1' => ApprovalLog::where('approvable_type', Expense::class)->where('status', 'pending')->where('step_order', 1)->whereHasMorph('approvable', [Expense::class], function($q) { $q->whereNotIn('status', ['paid', 'rejected']); $this->applyActiveExpenseFilters($q); })->where(fn($q) => $posId ? $q->where('approver_user_id', $user->id)->orWhere('approver_position_id', $posId) : $q->where('approver_user_id', $user->id))->count(),
            '2' => ApprovalLog::where('approvable_type', Expense::class)->where('status', 'pending')->where('step_order', 2)->whereHasMorph('approvable', [Expense::class], function($q) { $q->whereNotIn('status', ['paid', 'rejected']); $this->applyActiveExpenseFilters($q); })->where(fn($q) => $posId ? $q->where('approver_user_id', $user->id)->orWhere('approver_position_id', $posId) : $q->where('approver_user_id', $user->id))->count(),
            '3' => ApprovalLog::where('approvable_type', Expense::class)->where('status', 'pending')->where('step_order', 3)->whereHasMorph('approvable', [Expense::class], function($q) { $q->whereNotIn('status', ['paid', 'rejected']); $this->applyActiveExpenseFilters($q); })->where(fn($q) => $posId ? $q->where('approver_user_id', $user->id)->orWhere('approver_position_id', $posId) : $q->where('approver_user_id', $user->id))->count(),
        ];

        $outlets = \App\Models\Outlet::orderBy('name')->get();
        $categories = \App\Models\ExpenseCategory::orderBy('name')->get();
        $brands = \App\Models\ExpenseBrand::orderBy('code')->get();

        $selectedLogs = collect();
        if (!empty($this->selectedLogIds)) {
            $selectedLogs = ApprovalLog::with(['approvable.employee.user', 'approvable.outlet', 'approvable.category', 'step'])
                ->whereIn('id', $this->selectedLogIds)
                ->where('status', 'pending')
                ->get();
        }

        return view('livewire.shared.dynamic-expense-approval', compact('pendingLogs', 'historyLogs', 'stepCounts', 'outlets', 'categories', 'brands', 'detailExpense', 'paymentExpense', 'selectedLogs'));
    }
}
