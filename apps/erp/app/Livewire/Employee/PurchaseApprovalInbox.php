<?php

namespace App\Livewire\Employee;

use App\Models\ApprovalLog;
use App\Models\PurchaseRequest;
use App\Services\UniversalApprovalService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class PurchaseApprovalInbox extends Component
{
    use WithFileUploads, WithPagination;

    public string $activeTab = 'pending'; // 'pending', 'payment', 'history'
    public ?int   $selectedLogId = null;
    public string $decisionNotes = '';

    // Multi-select / Batch Action States
    public array  $selectedLogIds = [];
    public bool   $selectAll = false;
    public bool   $showBatchRejectModal = false;
    public string $batchRejectNotes = '';

    // Reject Modal States
    public bool   $showRejectModal = false;
    public ?int   $rejectLogId = null;
    public string $rejectNotes = '';

    // Rollback Modal States (1 step & to creator)
    public bool   $showRollbackModal = false;
    public ?int   $rollbackPurchaseId = null;
    public ?int   $rollbackLogId = null;
    public string $rollbackType = 'one_step'; // 'one_step' or 'to_creator'
    public string $rollbackReason = '';

    // Detail Modal
    public bool   $showDetailModal = false;
    public ?int   $detailPurchaseId = null;

    public function mount(): void
    {
        $user = Auth::user();
        $posId = $user?->employee?->position_id;
        $posName = strtoupper($user?->employee?->position?->title ?? '');
        $isPaymentStaff = str_contains($posName, 'PAYMENT') || str_contains($posName, 'KASIR') || $user?->role === 'DEP PAYMENT';

        // Check if user is delegated as payment on a payment step
        $isDelegatedPayment = \App\Models\ApprovalFlowStep::whereHas('flow', fn($f) => $f->where('is_active', true)->where('module', 'purchase'))
            ->where(function ($q) use ($user, $posId) {
                $q->where('delegate_user_id', $user->id);
                if ($posId) {
                    $q->orWhere('delegate_position_id', $posId);
                }
            })
            ->where(function ($q) {
                $q->whereHas('position', fn($p) => $p->where('title', 'LIKE', '%PAYMENT%')->orWhere('title', 'LIKE', '%KASIR%'))
                  ->orWhere('step_label', 'LIKE', '%PAYMENT%')
                  ->orWhere('step_label', 'LIKE', '%BAYAR%')
                  ->orWhere('step_label', 'LIKE', '%PENCAIRAN%');
            })->exists();

        // Check if user is a verifier or delegated verifier on non-payment step
        $isNonPaymentApprover = \App\Models\ApprovalFlowStep::whereHas('flow', fn($f) => $f->where('is_active', true)->where('module', 'purchase'))
            ->where(function ($q) use ($user, $posId) {
                $q->where('approver_user_id', $user->id)
                  ->orWhere('delegate_user_id', $user->id);
                if ($posId) {
                    $q->orWhere('approver_position_id', $posId)
                      ->orWhere('delegate_position_id', $posId);
                }
            })
            ->whereDoesntHave('position', fn($p) => $p->where('title', 'LIKE', '%PAYMENT%')->orWhere('title', 'LIKE', '%KASIR%'))
            ->where(function ($q) {
                $q->whereNull('step_label')
                  ->orWhere('step_label', '')
                  ->orWhere(function ($sub) {
                      $sub->where('step_label', 'NOT LIKE', '%PAYMENT%')
                          ->where('step_label', 'NOT LIKE', '%BAYAR%')
                          ->where('step_label', 'NOT LIKE', '%PENCAIRAN%');
                  });
            })
            ->exists();

        if (($isPaymentStaff || $isDelegatedPayment) && !$isNonPaymentApprover && !$user->isOwner()) {
            $this->activeTab = 'payment';
        }
    }

    // Toggle multi-select checkbox per item
    public function toggleSelectLog(int $logId): void
    {
        if (in_array($logId, $this->selectedLogIds, true)) {
            $this->selectedLogIds = array_values(array_diff($this->selectedLogIds, [$logId]));
        } else {
            $this->selectedLogIds[] = $logId;
        }
    }

    // Updated Select All toggle
    public function updatedSelectAll(bool $value): void
    {
        if ($value) {
            $user = Auth::user();
            $posId = $user?->employee?->position_id;

            // Ambil semua log pending yang berhak diakses user saat ini (kecuali yang sedang di-rollback)
            $logs = ApprovalLog::where('approvable_type', PurchaseRequest::class)
                ->where('status', 'pending')
                ->whereHasMorph('approvable', [PurchaseRequest::class], function ($prQ) {
                    $prQ->whereNotIn('status', ['paid', 'rejected', 'pending_revision'])
                        ->where('is_rollback', false);
                })
                ->where(function ($q) use ($user, $posId) {
                    $q->where('approver_user_id', $user->id);
                    if ($posId) {
                        $q->orWhere('approver_position_id', $posId);
                    }
                    $q->orWhereHas('step', function ($stQ) use ($user, $posId) {
                        $stQ->where('delegate_user_id', $user->id);
                        if ($posId) {
                            $stQ->orWhere('delegate_position_id', $posId);
                        }
                    });
                })
                ->pluck('id')
                ->map(fn($id) => (int)$id)
                ->toArray();

            $this->selectedLogIds = $logs;
        } else {
            $this->selectedLogIds = [];
        }
    }

    public function process(int $logId, string $decision): void
    {
        $user = Auth::user();
        $success = UniversalApprovalService::processDecision($logId, $decision, $this->decisionNotes, $user);

        if ($success) {
            session()->flash('success', $decision === 'approve' ? 'Pengajuan berhasil disetujui!' : 'Pengajuan ditolak.');
        } else {
            session()->flash('error', 'Gagal memproses pengajuan atau status telah berubah.');
        }

        $this->reset(['selectedLogId', 'decisionNotes']);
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
            session()->flash('success', 'Permohonan pembelian telah ditolak.');
        } else {
            session()->flash('error', 'Gagal menolak permohonan.');
        }

        $this->showRejectModal = false;
        $this->rejectLogId = null;
    }

    // Batch Approve execution
    public function executeBatchApprove(): void
    {
        if (empty($this->selectedLogIds)) return;

        $user = Auth::user();
        $posId = $user?->employee?->position_id;

        // Fetch strictly isolated logs belonging to current user
        $logs = ApprovalLog::with(['step', 'position'])
            ->whereIn('id', $this->selectedLogIds)
            ->where('approvable_type', PurchaseRequest::class)
            ->where('status', 'pending')
            ->where(function ($q) use ($user, $posId) {
                $q->where('approver_user_id', $user->id);
                if ($posId) {
                    $q->orWhere('approver_position_id', $posId);
                }
                $q->orWhereHas('step', function ($stQ) use ($user, $posId) {
                    $stQ->where('delegate_user_id', $user->id);
                    if ($posId) {
                        $stQ->orWhere('delegate_position_id', $posId);
                    }
                });
            })
            ->get();

        $successCount = 0;
        $finalStepCount = 0;

        foreach ($logs as $log) {
            $isFinal = (bool)($log->step?->is_final_step);
            $posName = strtoupper($log->position?->title ?? '');
            $stepLabel = strtoupper($log->step?->step_label ?? '');
            $isPaymentStep = $isFinal || str_contains($posName, 'PAYMENT') || str_contains($posName, 'KASIR') || str_contains($stepLabel, 'PAYMENT') || str_contains($stepLabel, 'BAYAR') || str_contains($stepLabel, 'PENCAIRAN');

            // Skip item pencairan dana payment karena butuh upload bukti transfer
            if ($isPaymentStep) {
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

        if ($successCount > 0) {
            $msg = "Berhasil menyetujui {$successCount} pengajuan pembelian secara massal!";
            if ($finalStepCount > 0) {
                $msg .= " ({$finalStepCount} pengajuan dilewati karena merupakan tahap pencairan dana yang memerlukan upload bukti transfer).";
            }
            session()->flash('success', $msg);
        } else {
            if ($finalStepCount > 0) {
                session()->flash('error', "Semua ({$finalStepCount}) item yang dipilih adalah tahap Pencairan Dana Payment. Silakan cairkan langsung per item dengan mengunggah bukti transfer.");
            } else {
                session()->flash('error', 'Tidak ada pengajuan yang berhasil diproses.');
            }
        }
    }

    // Batch Reject execution
    public function openBatchRejectModal(): void
    {
        if (empty($this->selectedLogIds)) {
            session()->flash('error', 'Pilih minimal satu item untuk ditolak secara massal.');
            return;
        }
        $this->batchRejectNotes = '';
        $this->showBatchRejectModal = true;
    }

    public function executeBatchReject(): void
    {
        if (empty($this->selectedLogIds)) return;

        $user = Auth::user();
        $posId = $user?->employee?->position_id;
        $notes = trim($this->batchRejectNotes) ?: 'Ditolak secara massal oleh ' . $user->name;

        $logs = ApprovalLog::whereIn('id', $this->selectedLogIds)
            ->where('approvable_type', PurchaseRequest::class)
            ->where('status', 'pending')
            ->where(function ($q) use ($user, $posId) {
                $q->where('approver_user_id', $user->id);
                if ($posId) {
                    $q->orWhere('approver_position_id', $posId);
                }
                $q->orWhereHas('step', function ($stQ) use ($user, $posId) {
                    $stQ->where('delegate_user_id', $user->id);
                    if ($posId) {
                        $stQ->orWhere('delegate_position_id', $posId);
                    }
                });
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

        session()->flash('success', "Berhasil menolak {$rejectCount} pengajuan pembelian secara massal.");
    }

    // Rollback Modal Trigger
    public function openRollbackModal(int $purchaseId, ?int $logId = null): void
    {
        $this->rollbackPurchaseId = $purchaseId;
        $this->rollbackLogId      = $logId;
        $this->rollbackType       = 'one_step';
        $this->rollbackReason     = '';
        $this->showRollbackModal  = true;
    }

    public function confirmRollback(): void
    {
        if (!$this->rollbackPurchaseId) return;

        $user = Auth::user();
        $pr = PurchaseRequest::with('approvalLogs.step')->find($this->rollbackPurchaseId);
        if (!$pr) return;

        $reason = trim($this->rollbackReason) ?: 'Rollback oleh ' . $user->name;

        if ($this->rollbackType === 'to_creator') {
            $success = UniversalApprovalService::rollbackToCreator($pr->id, PurchaseRequest::class, $user, $reason);
        } else {
            // One step rollback dinamis berbasis hierarki alur approval yang sedang aktif
            $success = UniversalApprovalService::rollbackOneStep($pr->id, PurchaseRequest::class, $user, $reason);
        }

        if ($success) {
            $this->showRollbackModal = false;
            $this->showDetailModal   = false;
            $msg = $this->rollbackType === 'to_creator' 
                ? 'Pengajuan pembelian berhasil di-rollback penuh ke Pengaju (Step 1)!'
                : 'Pengajuan pembelian berhasil di-rollback mundur 1 step!';
            session()->flash('success', $msg);
        } else {
            session()->flash('error', 'Gagal memproses rollback. Pastikan step selanjutnya belum diproses/selesai.');
        }
    }

    // Payment Execution Modal States (Mirrored from Dynamic Expense Approval)
    public bool   $showPaymentModal = false;
    public ?int   $paymentTargetId = null;
    public int    $paymentStep = 1;
    public string $paymentMethod = '';
    public bool   $waKirimSent = false;
    public bool   $waKonfirmasiSent = false;
    public        $paymentProofFile;
    public ?string $existingPaymentProof = null;
    public string $paymentProofText = '';
    public string $paymentNotes = '';

    public function openPaymentModal(int $logId): void
    {
        $log = ApprovalLog::with('approvable.employee')->findOrFail($logId);
        $pr  = $log->approvable;

        $this->selectedLogId        = $logId;
        $this->paymentTargetId      = $pr?->id;
        $this->paymentMethod        = 'kas_beban';
        $this->paymentStep          = 1;
        $this->waKirimSent          = false;
        $this->waKonfirmasiSent     = false;
        $this->paymentProofFile     = null;
        $this->existingPaymentProof = $pr?->payment_proof_file;
        $this->paymentProofText     = '';
        $this->paymentNotes         = $pr?->payment_notes ?? '';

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
        session()->flash('success', 'Notifikasi pengiriman WA ke Admin Saldo berhasil dikonfirmasi.');
    }

    public function confirmWaKonfirmasi(): void
    {
        $this->waKonfirmasiSent = true;
        session()->flash('success', 'Notifikasi konfirmasi WA ke Pengaju berhasil dikonfirmasi.');
    }

    public function closePaymentModal(): void
    {
        $this->showPaymentModal     = false;
        $this->selectedLogId        = null;
        $this->paymentTargetId      = null;
        $this->paymentStep          = 1;
        $this->paymentMethod        = '';
        $this->waKirimSent          = false;
        $this->waKonfirmasiSent     = false;
        $this->paymentProofFile     = null;
        $this->existingPaymentProof = null;
        $this->paymentProofText     = '';
        $this->paymentNotes         = '';
    }

    public function submitPayment(): void
    {
        // Untuk kas_beban, wajib WA Kirim
        if ($this->paymentMethod === 'kas_beban' && !$this->waKirimSent) {
            session()->flash('error', 'Wajib mengirim konfirmasi WA ke Admin Saldo terlebih dahulu.');
            return;
        }

        // Wajib WA Konfirmasi ke Karyawan Pengaju
        if (!$this->waKonfirmasiSent) {
            session()->flash('error', 'Wajib mengirim konfirmasi WA ke Karyawan Pengaju terlebih dahulu.');
            return;
        }

        // Salah satu antara Bukti File (baru/lama), No. Ref Text, atau Catatan Pembayaran harus terisi
        $hasFile = $this->paymentProofFile || $this->existingPaymentProof;
        $hasText = !empty(trim($this->paymentProofText));
        $hasNotes = !empty(trim($this->paymentNotes));

        if (!$hasFile && !$hasText && !$hasNotes) {
            session()->flash('error', 'Wajib melampirkan file Bukti Transfer, No. Referensi, atau menuliskan Catatan Pembayaran.');
            return;
        }

        if ($this->paymentProofFile) {
            $this->validate([
                'paymentProofFile' => 'file|mimes:jpg,jpeg,png,pdf|max:10240'
            ], [
                'paymentProofFile.file'  => 'Bukti transfer harus berupa berkas valid.',
                'paymentProofFile.mimes' => 'Format berkas bukti transfer harus berupa JPG, PNG, atau PDF.',
                'paymentProofFile.max'   => 'Ukuran berkas bukti transfer maksimal 10MB.'
            ]);
        }

        $proofPath = $this->existingPaymentProof;
        if ($this->paymentProofFile) {
            $proofPath = $this->paymentProofFile->store('purchase_payment_proofs', 'public');
        } elseif ($hasText && empty($proofPath)) {
            $proofPath = 'text:' . trim($this->paymentProofText);
        }

        $mappedSource = match($this->paymentMethod) {
            'kas_beban' => 'Kas Beban Perusahaan',
            'bca'       => 'Kas Bank BCA',
            'mandiri'   => 'Kas Bank Mandiri',
            'bni'       => 'Kas Bank BNI',
            default     => $this->paymentMethod ?: 'Kas Beban Perusahaan'
        };

        $user = Auth::user();
        $pr = PurchaseRequest::findOrFail($this->paymentTargetId);

        $notesFinal = trim($this->paymentNotes);
        if ($hasText && !str_contains($notesFinal, $this->paymentProofText)) {
            $notesFinal = ($notesFinal ? $notesFinal . ' | ' : '') . 'Ref: ' . trim($this->paymentProofText);
        }

        $pr->update([
            'status'             => 'paid',
            'paid_by'            => $user->id,
            'paid_at'            => now(),
            'payment_proof_file' => $proofPath,
            'payment_notes'      => $notesFinal ?: ('Dicairkan via ' . $mappedSource),
            'is_rollback'        => false,
            'rollback_notes'     => null,
        ]);

        // Process step approval in universal approval engine (marks PR as paid)
        if ($this->selectedLogId) {
            UniversalApprovalService::processDecision($this->selectedLogId, 'approve', 'Pencairan Dana Paid (' . $mappedSource . ')', $user);
        }

        session()->flash('success', '✅ Dana pembelian berhasil dicairkan & transaksi resmi LUNAS (PAID)!');

        $this->closePaymentModal();
    }

    public function openDetail(int $purchaseId): void
    {
        $this->detailPurchaseId = $purchaseId;
        $this->showDetailModal = true;
    }

    public function closeDetail(): void
    {
        $this->showDetailModal = false;
        $this->detailPurchaseId = null;
    }

    public function render()
    {
        $user  = Auth::user();
        $posId = $user?->employee?->position_id;

        // Base Query for pending logs matching user, position, or step-level delegation
        $pendingLogsQuery = ApprovalLog::with(['approvable.employee.user', 'approvable.outlet', 'flow', 'step', 'position'])
            ->where('approvable_type', PurchaseRequest::class)
            ->where('status', 'pending')
            ->whereHasMorph('approvable', [PurchaseRequest::class], function ($prQ) {
                $prQ->whereNotIn('status', ['paid', 'rejected', 'pending_revision']);
            })
            ->where(function ($q) use ($user, $posId) {
                // 1. Direct step approver
                $q->where('approver_user_id', $user->id);
                if ($posId) {
                    $q->orWhere('approver_position_id', $posId);
                }
                
                // 2. Step-Level Delegated User/Position (Per-step)
                $q->orWhereHas('step', function ($stQ) use ($user, $posId) {
                    $stQ->where('delegate_user_id', $user->id);
                    if ($posId) {
                        $stQ->orWhere('delegate_position_id', $posId);
                    }
                });
            });

        // Split pending approval vs pending payment (dinamis berbasis jabatan payment atau step label)
        $allPending = (clone $pendingLogsQuery)->orderBy('created_at', 'desc')->get();
        
        $pendingVerifikasi = $allPending->filter(function($l) {
            $posName = strtoupper($l->position?->title ?? '');
            $stepLabel = strtoupper($l->step?->step_label ?? '');
            $isPayment = str_contains($posName, 'PAYMENT') || str_contains($posName, 'KASIR') || str_contains($stepLabel, 'PAYMENT') || str_contains($stepLabel, 'BAYAR') || str_contains($stepLabel, 'PENCAIRAN');
            return !$isPayment;
        });

        $pendingPembayaran = $allPending->filter(function($l) {
            $posName = strtoupper($l->position?->title ?? '');
            $stepLabel = strtoupper($l->step?->step_label ?? '');
            $isPayment = str_contains($posName, 'PAYMENT') || str_contains($posName, 'KASIR') || str_contains($stepLabel, 'PAYMENT') || str_contains($stepLabel, 'BAYAR') || str_contains($stepLabel, 'PENCAIRAN');
            return $isPayment;
        });

        $historyLogs = ApprovalLog::with(['approvable.employee.user', 'approvable.outlet', 'actionUser', 'step'])
            ->where('approvable_type', PurchaseRequest::class)
            ->whereIn('status', ['approved', 'rejected', 'skipped'])
            ->where(function ($q) use ($user, $posId) {
                $q->where('approver_user_id', $user->id)
                  ->orWhere('action_by', $user->id);
                if ($posId) {
                    $q->orWhere('approver_position_id', $posId);
                }
                $q->orWhereHas('step', function ($stQ) use ($user, $posId) {
                    $stQ->where('delegate_user_id', $user->id);
                    if ($posId) {
                        $stQ->orWhere('delegate_position_id', $posId);
                    }
                });
            })
            ->orderBy('action_at', 'desc')
            ->paginate(15);

        $selectedPurchase = $this->detailPurchaseId ? PurchaseRequest::with(['employee.user', 'outlet', 'payer', 'approvalLogs.position', 'approvalLogs.actionUser'])->find($this->detailPurchaseId) : null;

        $posName = strtoupper($user?->employee?->position?->title ?? '');
        $isPaymentRole = str_contains($posName, 'PAYMENT') || str_contains($posName, 'KASIR') || $user?->role === 'DEP PAYMENT';
        
        $isDelegatedPayment = \App\Models\ApprovalFlowStep::whereHas('flow', fn($f) => $f->where('is_active', true)->where('module', 'purchase'))
            ->where(function($q) use ($user, $posId) {
                $q->where('delegate_user_id', $user->id);
                if ($posId) {
                    $q->orWhere('delegate_position_id', $posId);
                }
            })
            ->where(function ($q) {
                $q->whereHas('position', fn($p) => $p->where('title', 'LIKE', '%PAYMENT%')->orWhere('title', 'LIKE', '%KASIR%'))
                  ->orWhere('step_label', 'LIKE', '%PAYMENT%')
                  ->orWhere('step_label', 'LIKE', '%BAYAR%')
                  ->orWhere('step_label', 'LIKE', '%PENCAIRAN%');
            })->exists();

        $isVerifierRole = $user->isOwner() || \App\Models\ApprovalFlowStep::whereHas('flow', fn($f) => $f->where('is_active', true)->where('module', 'purchase'))
            ->where(function ($q) use ($user, $posId) {
                $q->where('approver_user_id', $user->id)
                  ->orWhere('delegate_user_id', $user->id);
                if ($posId) {
                    $q->orWhere('approver_position_id', $posId)
                      ->orWhere('delegate_position_id', $posId);
                }
            })
            ->whereDoesntHave('position', fn($p) => $p->where('title', 'LIKE', '%PAYMENT%')->orWhere('title', 'LIKE', '%KASIR%'))
            ->where(function ($q) {
                $q->whereNull('step_label')
                  ->orWhere('step_label', '')
                  ->orWhere(function ($sub) {
                      $sub->where('step_label', 'NOT LIKE', '%PAYMENT%')
                          ->where('step_label', 'NOT LIKE', '%BAYAR%')
                          ->where('step_label', 'NOT LIKE', '%PENCAIRAN%');
                  });
            })
            ->exists();

        return view('livewire.employee.purchase-approval-inbox', compact('pendingVerifikasi', 'pendingPembayaran', 'historyLogs', 'selectedPurchase', 'isVerifierRole', 'isPaymentRole', 'isDelegatedPayment'));
    }
}
