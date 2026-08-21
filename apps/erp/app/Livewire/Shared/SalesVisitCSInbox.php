<?php

namespace App\Livewire\Shared;

use App\Models\SalesVisit;
use App\Services\UniversalApprovalService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

use Livewire\WithFileUploads;

class SalesVisitCSInbox extends Component {
    use WithPagination, WithFileUploads;

    public $selectedVisitId;
    public $showDetailModal = false;

    // Fields input CS
    public $cs_transfer_proof_img;
    public $cs_notes;

    // Edit fields (untuk modifikasi data audit langsung oleh CS)
    public $editMode = false;
    public $edit_shop_attendant_1;
    public $edit_shop_attendant_2;
    public $edit_deposit_amount;
    public $edit_shop_capital_amount;
    public $edit_capital_remaining;
    public $edit_server_dept_notes;
    public $edit_warehouse_dept_notes;
    public $edit_sales_manager_notes;
    public $edit_trainer_notes;

    protected $listeners = ['refreshComponent' => '$refresh'];

    public function openDetail($id) {
        $this->selectedVisitId = $id;
        $visit = SalesVisit::findOrFail($id);
        $this->cs_notes = $visit->cs_notes;
        $this->cs_transfer_proof_img = $visit->cs_transfer_proof_img;
        $this->editMode = false;

        // Load data to edit fields (cast to int for clean round numbers)
        $this->edit_shop_attendant_1 = $visit->shop_attendant_1;
        $this->edit_shop_attendant_2 = $visit->shop_attendant_2;
        $this->edit_deposit_amount = (int)$visit->deposit_amount;
        $this->edit_shop_capital_amount = (int)$visit->shop_capital_amount;
        $this->edit_capital_remaining = (int)$visit->capital_remaining;
        $this->edit_server_dept_notes = $visit->server_dept_notes;
        $this->edit_warehouse_dept_notes = $visit->warehouse_dept_notes;
        $this->edit_sales_manager_notes = $visit->sales_manager_notes;
        $this->edit_trainer_notes = $visit->trainer_notes;

        $this->showDetailModal = true;
    }

    public function toggleEditMode() {
        $this->editMode = !$this->editMode;
    }

    public function saveChanges() {
        $visit = SalesVisit::findOrFail($this->selectedVisitId);
        
        // Rekam data lama sebelum diubah untuk history audit
        $history = $visit->edit_history ?: [];
        $changes = [];

        $fieldsToCompare = [
            'shop_attendant_1' => $this->edit_shop_attendant_1,
            'shop_attendant_2' => $this->edit_shop_attendant_2,
            'deposit_amount' => $this->edit_deposit_amount,
            'shop_capital_amount' => $this->edit_shop_capital_amount,
            'capital_remaining' => $this->edit_capital_remaining,
            'server_dept_notes' => $this->edit_server_dept_notes,
            'warehouse_dept_notes' => $this->edit_warehouse_dept_notes,
            'sales_manager_notes' => $this->edit_sales_manager_notes,
            'trainer_notes' => $this->edit_trainer_notes,
        ];

        foreach ($fieldsToCompare as $key => $newValue) {
            $oldValue = $visit->{$key};
            if ($oldValue != $newValue) {
                $changes[$key] = [
                    'old' => $oldValue,
                    'new' => $newValue,
                ];
                $visit->{$key} = $newValue;
            }
        }

        if (count($changes) > 0) {
            $history[] = [
                'edited_by_name' => Auth::user()->name,
                'edited_by_id' => Auth::id(),
                'edited_at' => now()->toDateTimeString(),
                'changes' => $changes,
            ];

            $visit->is_edited_by_cs = true;
            $visit->cs_edited_by_user_id = Auth::id();
            $visit->cs_edited_at = now();
            $visit->edit_history = $history;
            $visit->save();

            session()->flash('success_modal', 'Perubahan data audit berhasil disimpan dan tercatat di Log Audit.');
        }

        $this->editMode = false;
    }

    public function verifyVisit($id) {
        $visit = SalesVisit::findOrFail($id);
        $user = Auth::user();
        $isSalesManager = $user->isSalesManager();

        $pendingLog = \App\Models\ApprovalLog::where('approvable_type', \App\Models\SalesVisit::class)
            ->where('approvable_id', $visit->id)
            ->where('status', 'pending')
            ->first();

        // Cek apakah step aktif saat ini adalah step milik CS / Customer Service (atau delegasi)
        $isCsStep = false;
        if ($pendingLog) {
            $approverPos = $pendingLog->position?->title ?? '';
            $isCsStep = str_contains(strtolower($approverPos), 'customer service') || $user->role === 'cs';
        } else {
            $isCsStep = $user->role === 'cs' || (!$isSalesManager && !$user->isOwner());
        }

        $rules = [
            'cs_notes' => 'required|string|min:5',
        ];
        $messages = [
            'cs_notes.required' => 'Catatan persetujuan wajib diisi (minimal 5 karakter).',
        ];

        // Hanya jika step saat ini adalah tugas CS yang diwajibkan mengisi bukti transfer
        if ($isCsStep) {
            $rules['cs_transfer_proof_img'] = 'required|string|min:5';
            $messages['cs_transfer_proof_img.required'] = 'Wajib mengisi Keterangan / Referensi Transfer Saldo CS.';
            $messages['cs_transfer_proof_img.min'] = 'Keterangan transfer minimal 5 karakter.';
        }

        $this->validate($rules, $messages);

        \Illuminate\Support\Facades\DB::transaction(function() use ($visit, $user, $isSalesManager, $isCsStep, $pendingLog) {
            $proofText = $visit->cs_transfer_proof_img;
            if ($isCsStep && $this->cs_transfer_proof_img) {
                $proofText = $this->cs_transfer_proof_img;
            }

            // Catat ke disposisi history
            $disposition = $visit->disposition_history ?: [];
            $roleLabel = $isCsStep ? 'Customer Service' : ($isSalesManager ? 'Manager Sales' : 'Approver');
            $actionLabel = 'Persetujuan / Verifikasi';

            $disposition[] = [
                'user_name' => $user->name,
                'role' => $roleLabel,
                'action' => $actionLabel,
                'notes' => $this->cs_notes,
                'time' => now()->toDateTimeString(),
            ];

            $updateData = [
                'cs_notes' => $this->cs_notes,
                'disposition_history' => $disposition,
            ];

            if ($isCsStep) {
                $updateData['cs_transfer_proof_img'] = $proofText;
                $updateData['verified_by_cs_id'] = $user->id;
                $updateData['verified_at'] = now();
            }

            $visit->update($updateData);

            $pendingLog = \App\Models\ApprovalLog::where('approvable_type', \App\Models\SalesVisit::class)
                ->where('approvable_id', $visit->id)
                ->where('status', 'pending')
                ->first();

            if ($pendingLog) {
                UniversalApprovalService::processDecision($pendingLog->id, 'approve', $this->cs_notes, $user);
            } else {
                $visit->update(['status' => 'approved']);
            }
        });

        $this->showDetailModal = false;
        session()->flash('success', 'Kunjungan sales #' . $visit->visit_no . ' berhasil diproses.');
    }

    public function rejectVisit($id) {
        $visit = SalesVisit::findOrFail($id);
        $user = Auth::user();
        $isSalesManager = $user->isSalesManager();

        $pendingLog = \App\Models\ApprovalLog::where('approvable_type', \App\Models\SalesVisit::class)
            ->where('approvable_id', $visit->id)
            ->where('status', 'pending')
            ->first();

        $isCsStep = false;
        if ($pendingLog) {
            $approverPos = $pendingLog->position?->title ?? '';
            $isCsStep = str_contains(strtolower($approverPos), 'customer service') || $user->role === 'cs';
        } else {
            $isCsStep = $user->role === 'cs' || (!$isSalesManager && !$user->isOwner());
        }

        $this->validate([
            'cs_notes' => 'required|string|min:5',
        ], [
            'cs_notes.required' => 'Wajib mengisi catatan alasan penolakan laporan kunjungan.',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function() use ($visit, $user, $isSalesManager, $isCsStep, $pendingLog) {
            $disposition = $visit->disposition_history ?: [];
            $roleLabel = $isCsStep ? 'Customer Service' : ($isSalesManager ? 'Manager Sales' : 'Approver');
            
            $disposition[] = [
                'user_name' => $user->name,
                'role' => $roleLabel,
                'action' => 'Tolak Laporan',
                'notes' => $this->cs_notes,
                'time' => now()->toDateTimeString(),
            ];

            $visit->update([
                'cs_notes' => $this->cs_notes,
                'disposition_history' => $disposition,
            ]);

            if ($pendingLog) {
                UniversalApprovalService::processDecision($pendingLog->id, 'reject', $this->cs_notes, $user);
            } else {
                $visit->update(['status' => 'rejected']);
            }
        });

        $this->showDetailModal = false;
        session()->flash('success', 'Kunjungan sales #' . $visit->visit_no . ' telah DITOLAK.');
    }

    public function rollbackVisit($id) {
        $visit = SalesVisit::findOrFail($id);
        $user = Auth::user();
        $isSalesManager = $user->isSalesManager();

        $pendingLog = \App\Models\ApprovalLog::where('approvable_type', \App\Models\SalesVisit::class)
            ->where('approvable_id', $visit->id)
            ->where('status', 'pending')
            ->first();

        $isCsStep = false;
        if ($pendingLog) {
            $approverPos = $pendingLog->position?->title ?? '';
            $isCsStep = str_contains(strtolower($approverPos), 'customer service') || $user->role === 'cs';
        } else {
            $isCsStep = $user->role === 'cs' || (!$isSalesManager && !$user->isOwner());
        }

        $this->validate([
            'cs_notes' => 'required|string|min:5',
        ], [
            'cs_notes.required' => 'Wajib mengisi catatan alasan rollback laporan kunjungan.',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function() use ($visit, $user, $isSalesManager, $isCsStep, $pendingLog) {
            $disposition = $visit->disposition_history ?: [];
            $roleLabel = $isCsStep ? 'Customer Service' : ($isSalesManager ? 'Manager Sales' : 'Approver');
            
            $disposition[] = [
                'user_name' => $user->name,
                'role' => $roleLabel,
                'action' => 'Rollback ke Sales Area',
                'notes' => $this->cs_notes,
                'time' => now()->toDateTimeString(),
            ];

            $visit->update([
                'cs_notes' => $this->cs_notes,
                'disposition_history' => $disposition,
            ]);

            $pendingLog = \App\Models\ApprovalLog::where('approvable_type', \App\Models\SalesVisit::class)
                ->where('approvable_id', $visit->id)
                ->where('status', 'pending')
                ->first();

            if ($pendingLog) {
                UniversalApprovalService::processDecision($pendingLog->id, 'reject', 'Rollback ke Sales Area: ' . $this->cs_notes, $user);
            }
            $visit->update(['status' => 'rollback']);
        });

        $this->showDetailModal = false;
        session()->flash('success', 'Kunjungan sales #' . $visit->visit_no . ' berhasil DI-ROLLBACK ke Sales Area.');
    }

    // Properti filter dinamis
    public $filterDate;
    public $filterMonth;
    public $filterOutletId;
    public $activeTab = 'pending_inbox';

    protected $queryString = [
        'filterDate' => ['except' => ''],
        'filterMonth' => ['except' => ''],
        'filterOutletId' => ['except' => ''],
        'activeTab' => ['except' => 'pending_inbox'],
    ];

    public function mount() {
        $this->filterMonth = now()->month;
        UniversalApprovalService::syncSalesVisitApprovalLogs();
    }

    public function exportExcel() {
        $user = Auth::user();
        $query = SalesVisit::with(['employee.user', 'outlet', 'csVerifier', 'approvedByOwner']);

        if ($user->isSalesManager()) {
            if ($this->activeTab === 'pending_inbox') {
                $query->where('status', 'pending_manager');
            } elseif ($this->activeTab === 'approved') {
                $query->where('status', 'approved');
            } elseif ($this->activeTab === 'rejected') {
                $query->where('status', 'rejected');
            } else {
                $query->whereIn('status', ['pending_manager', 'pending_owner', 'approved', 'rejected', 'rollback']);
            }
        } else {
            if ($this->activeTab === 'pending_inbox') {
                $query->where('status', 'pending_cs');
            } elseif ($this->activeTab === 'approved') {
                $query->where('status', 'approved');
            } elseif ($this->activeTab === 'rejected') {
                $query->where('status', 'rejected');
            } else {
                $query->whereIn('status', ['pending_cs', 'pending_manager', 'pending_owner', 'approved', 'rejected', 'rollback']);
            }
        }

        if ($this->filterDate) {
            $query->whereDate('date', $this->filterDate);
        }
        if ($this->filterMonth) {
            $query->whereMonth('date', $this->filterMonth);
        }
        if ($this->filterOutletId) {
            $query->where('outlet_id', $this->filterOutletId);
        }

        $data = $query->orderBy('date', 'desc')->get();

        $periode = 'Semua Periode';
        if ($this->filterDate) {
            $periode = \Carbon\Carbon::parse($this->filterDate)->translatedFormat('d F Y');
        } elseif ($this->filterMonth) {
            $periode = 'Bulan ' . \Carbon\Carbon::create()->month($this->filterMonth)->translatedFormat('F') . ' ' . now()->year;
        }

        $outletName = 'Semua Cabang';
        if ($this->filterOutletId) {
            $outletName = optional(\App\Models\Outlet::find($this->filterOutletId))->name ?? 'Cabang';
        }

        // Generate HTML Table for premium Excel design
        $html = '
        <h3>LAPORAN KUNJUNGAN SALES - CyberNova Dev</h3>
        <p><b>Periode:</b> ' . $periode . '<br><b>Cabang/Outlet:</b> ' . $outletName . '<br><b>Tanggal Unduh:</b> ' . now()->translatedFormat('d M Y H:i') . '</p>
        <table border="1" style="border-collapse:collapse; font-family:sans-serif; font-size:11px;">
            <thead>
                <tr style="background-color:#0f172a; color:white; font-weight:bold; text-align:center;">
                    <th style="padding:8px;">No. Kunjungan</th>
                    <th style="padding:8px;">Tanggal</th>
                    <th style="padding:8px;">Sales Area</th>
                    <th style="padding:8px;">Cabang</th>
                    <th style="padding:8px;">Pramuniaga 1</th>
                    <th style="padding:8px;">Pramuniaga 2</th>
                    <th style="padding:8px;">Setoran Uang</th>
                    <th style="padding:8px;">Modal Toko</th>
                    <th style="padding:8px;">Sisa Modal</th>
                    <th style="padding:8px;">Modal Aman?</th>
                    <th style="padding:8px;">Kerapian Seragam?</th>
                    <th style="padding:8px;">Penawaran Produk?</th>
                    <th style="padding:8px;">Pelayanan Prima?</th>
                    <th style="padding:8px;">Product Knowledge?</th>
                    <th style="padding:8px;">Produk Ditanyakan</th>
                    <th style="padding:8px;">Display Rapi?</th>
                    <th style="padding:8px;">Stok Aman?</th>
                    <th style="padding:8px;">Catatan Kehilangan</th>
                    <th style="padding:8px;">Toko Bersih?</th>
                    <th style="padding:8px;">Sampah Bersih?</th>
                    <th style="padding:8px;">Cek Piutang?</th>
                    <th style="padding:8px;">Catatan Piutang</th>
                    <th style="padding:8px;">Cek Expired?</th>
                    <th style="padding:8px;">Kartu Expired Temuan</th>
                    <th style="padding:8px;">Catatan Trainer</th>
                    <th style="padding:8px;">Catatan Manager</th>
                    <th style="padding:8px;">Catatan CS/Owner</th>
                    <th style="padding:8px;">Status Approval</th>
                    <th style="padding:8px;">Diverifikasi CS</th>
                    <th style="padding:8px;">Disetujui Owner</th>
                </tr>
            </thead>
            <tbody>';

        foreach ($data as $v) {
            $statusLabel = match($v->status) {
                'pending_cs' => 'Menunggu CS',
                'pending_manager' => 'Menunggu Manager',
                'pending_owner' => 'Menunggu Owner',
                'approved' => 'Approved',
                'rejected' => 'Ditolak',
                'rollback' => 'Rollback',
                'rollback_sales' => 'Rollback Sales',
                default => $v->status
            };

            $html .= '<tr>
                <td style="padding:6px; font-family:monospace; font-weight:bold;">' . $v->visit_no . '</td>
                <td style="padding:6px;">' . ($v->date ? $v->date->translatedFormat('d M Y') : '-') . '</td>
                <td style="padding:6px;">' . ($v->employee->user->name ?? '-') . '</td>
                <td style="padding:6px;">' . ($v->outlet->name ?? 'OFFICE') . '</td>
                <td style="padding:6px;">' . ($v->shop_attendant_1 ?? '-') . '</td>
                <td style="padding:6px;">' . ($v->shop_attendant_2 ?? '-') . '</td>
                <td style="padding:6px; text-align:right;">' . number_format($v->deposit_amount, 0, ',', '.') . '</td>
                <td style="padding:6px; text-align:right;">' . number_format($v->shop_capital_amount, 0, ',', '.') . '</td>
                <td style="padding:6px; text-align:right;">' . number_format($v->capital_remaining, 0, ',', '.') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_capital_safe ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_well_dressed ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_offering_products ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_prime_service ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_product_knowledge_good ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px;">' . ($v->questioned_product ?? '-') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_goods_displayed ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_stock_safe ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px;">' . ($v->display_loss_notes ?? '-') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_shop_clean ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_trash_clean ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_receivable_checked ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px;">' . ($v->receivable_notes ?? '-') . '</td>
                <td style="padding:6px; text-align:center;">' . ($v->is_expired_checked ? 'YA' : 'TIDAK') . '</td>
                <td style="padding:6px;">' . ($v->expired_card_found ?? '-') . '</td>
                <td style="padding:6px;">' . ($v->trainer_notes ?? '-') . '</td>
                <td style="padding:6px;">' . ($v->sales_manager_notes ?? '-') . '</td>
                <td style="padding:6px;">' . ($v->cs_notes ?? '-') . '</td>
                <td style="padding:6px; font-weight:bold; text-align:center;">' . $statusLabel . '</td>
                <td style="padding:6px;">' . ($v->csVerifier->name ?? '-') . '</td>
                <td style="padding:6px;">' . ($v->approvedByOwner->name ?? '-') . '</td>
            </tr>';
        }

        $html .= '</tbody></table>';

        $filename = 'Laporan_Kunjungan_Sales_' . date('Ymd_His') . '.xls';
        
        return response($html)
            ->header('Content-Type', 'application/vnd.ms-excel')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    public function render() {
        $user = Auth::user();
        $query = SalesVisit::with(['employee.user', 'outlet']);

        // Filter status dinamis berdasarkan tab status
        if ($this->activeTab === 'pending_inbox') {
            if ($user->isOwner()) {
                $query->where('status', 'pending');
            } else {
                $posId = $user->employee?->position_id;
                $query->where('status', 'pending')
                    ->whereHas('approvalLogs', function($q) use ($user, $posId) {
                        $q->where('status', 'pending')
                          ->where(function($sq) use ($user, $posId) {
                              $sq->where('approver_user_id', $user->id);
                              if ($posId) {
                                  $sq->orWhere('approver_position_id', $posId);
                              }
                              // Pengalihan delegasi step aktif saat ini
                              $sq->orWhereHas('step', function($stq) use ($user, $posId) {
                                  $stq->where('delegate_user_id', $user->id);
                                  if ($posId) {
                                      $stq->orWhere('delegate_position_id', $posId);
                                  }
                              });
                              // Pengalihan delegasi CS Cuti (backward-compatibility flow level)
                              $sq->orWhereHas('flow', function($fq) use ($user, $posId) {
                                  $fq->where('cs_delegate_user_id', $user->id);
                                  if ($posId) {
                                      $fq->orWhere('cs_delegate_position_id', $posId);
                                  }
                              });
                          });
                    });
            }
        } elseif ($this->activeTab === 'cs_history') {
            // Riwayat khusus semua data yang sudah dikerjakan/diverifikasi oleh CS atau Delegasinya
            $query->where(function($q) use ($user) {
                $q->whereNotNull('verified_by_cs_id')
                  ->orWhereNotNull('cs_transfer_proof_img')
                  ->orWhereHas('approvalLogs', function($sq) use ($user) {
                      $sq->where('status', 'approved')
                        ->whereHas('position', fn($pq) => $pq->where('title', 'like', '%Customer Service%'));
                  });
            });
        } elseif ($this->activeTab === 'approved') {
            $query->where('status', 'approved');
        } elseif ($this->activeTab === 'rejected') {
            $query->where('status', 'rejected');
        } else {
            $query->whereIn('status', ['pending', 'pending_cs', 'pending_manager', 'pending_owner', 'approved', 'rejected', 'rollback']);
        }

        // Filter dinamis tanggal & bulan & cabang
        if ($this->filterDate) {
            $query->whereDate('date', $this->filterDate);
        }
        if ($this->filterMonth) {
            $query->whereMonth('date', $this->filterMonth);
        }
        if ($this->filterOutletId) {
            $query->where('outlet_id', $this->filterOutletId);
        }

        $visits = $query->orderBy('date', 'desc')->paginate(12);

        $selectedVisit = $this->selectedVisitId ? SalesVisit::with(['employee.user', 'outlet', 'csEditor'])->find($this->selectedVisitId) : null;

        $outlets = \App\Models\Outlet::orderBy('name')->get();

        return view('livewire.shared.sales-visit-cs-inbox', [
            'visits' => $visits,
            'selectedVisit' => $selectedVisit,
            'outlets' => $outlets,
        ]);
    }
}
