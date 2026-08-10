<?php

namespace App\Livewire\Manager;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use App\Models\Expense;
use App\Models\ExpensePaymentMethod;
use Illuminate\Support\Facades\Auth;

use App\Traits\HasDynamicAccessControl;

class ExpenseApproval extends Component
{
    use WithPagination, WithFileUploads, HasDynamicAccessControl;

    public $menuKey = 'approvals_expense';

    public $outletId;
    public $isSalesManager = false;
    
    // Tab State: 'pending', 'payment', 'history'
    public $activeTab = 'pending';

    // Modal & Filter States
    public $showHistoryModal = false;
    public $showDetailModal = false;
    public $showPaymentModal = false;
    public $showEditModal = false;
    public $selectedExpenseId;
    public $existingPaymentProof = null;
    public $paymentText = '';

    // Rollback Modal States
    public $showRollbackModal = false;
    public $rollbackNotes = '';
    public $rollbackTargetId = null;
    public $rollbackTargetIds = []; // menampung array ID untuk rollback massal
    public $rollbackTargetRole = 'user'; // 'owner', 'manager', atau 'user'

    // Reject Modal States
    public $showRejectModal = false;
    public $rejectNotes = '';
    public $rejectTargetId = null;

    // Edit Form States
    public $editExpenseId;
    public $editIposNo = '';
    public $editAmount = '';
    public $editDate = '';
    public $editDescription = '';
    public $editPaymentMethod = '';
    public $editCostCenter = '';
    public $editBrandCode = '';
    public $editCategoryCode = '';
    public $editPaymentProofText = '';
    public $editPaymentProofFile;
    
    // Step by Step Payment State
    public $paymentMethod = ''; // 'kas_beban', 'bca', 'mandiri', 'bni'
    public $paymentStep = 1; // 1 = select method, 2 = step processing
    public $waKirimSent = false;
    public $waKonfirmasiSent = false;
    public $paymentNotes = '';

    // Pending Filters
    public $searchPending = '';
    public $filterPaymentSource = '';
    public $pendingStartDate;
    public $pendingEndDate;
    public $sortBy = 'newest';

    // History Filters
    public $filterStartDate;
    public $filterEndDate;

    // Payment Upload & Bulk Action States
    public $paymentProof;
    public $selectedExpenses = [];
    public $selectAll = false;

    // Filter baru (Dropdown pencarian)
    public $filterCategoryCode = '';
    public $filterBrandCode = '';

    protected $queryString = [
        'searchPending' => ['except' => ''],
        'filterPaymentSource' => ['except' => ''],
        'filterCategoryCode' => ['except' => ''],
        'filterBrandCode' => ['except' => ''],
        'pendingStartDate' => ['except' => ''],
        'pendingEndDate' => ['except' => ''],
        'sortBy' => ['except' => 'newest'],
        'filterStartDate' => ['except' => ''],
        'filterEndDate' => ['except' => ''],
        'activeTab' => ['except' => 'pending'],
    ];

    public $isPaymentJob = false;
    public $isSalesManagerJob = false;

    public function mount()
    {
        $user = Auth::user();
        if (!$user || $user->isOwner() || !$user->hasAccess('approvals_expense', 'full')) {
            abort(403, 'Unauthorized. Hanya Admin Saldo yang dapat menyetujui pengajuan biaya.');
        }
        $employee = $user->employee;
        $this->outletId = $employee ? $employee->outlet_id : null;
        $this->isSalesManager = true; // Admin Saldo sees all outlets centrally

        if ($employee && $employee->position) {
            $title = strtolower($employee->position->title);
            if (str_contains($title, 'payment') || str_contains($title, 'finance')) {
                $this->isPaymentJob = true;
                $this->activeTab = 'payment'; // Default ke tab pembayaran karena tidak ada tab pending
            } elseif (str_contains($title, 'manager sales') || str_contains($title, 'sales manager') || str_contains($title, 'admin saldo')) {
                $this->isSalesManagerJob = true;
                $this->activeTab = 'pending';
            }
        }
    }

    public function setTab($tab)
    {
        $this->activeTab = $tab;
        $this->reset(['selectedExpenses', 'selectAll', 'paymentProof']);
        $this->resetPage('pendingPage');
    }

    public function updatedSearchPending()
    {
        $this->resetPage('pendingPage');
    }

    public function updatedPendingStartDate()
    {
        $this->resetPage('pendingPage');
    }

    public function updatedPendingEndDate()
    {
        $this->resetPage('pendingPage');
    }

    public function updatedSortBy()
    {
        $this->resetPage('pendingPage');
    }

    public function updatedFilterStartDate()
    {
        $this->resetPage('historyPage');
    }

    public function updatedFilterEndDate()
    {
        $this->resetPage('historyPage');
    }

    public function toggleSelectAll()
    {
        $query = Expense::query();
        if (!$this->isSalesManager) {
            $query->where('outlet_id', $this->outletId);
        }

        if ($this->activeTab === 'pending') {
            $query->where('status', 'pending');
        } elseif ($this->activeTab === 'payment') {
            $query->where('status', 'approved');
        } else {
            $this->selectedExpenses = [];
            $this->selectAll = false;
            return;
        }

        if ($this->selectAll) {
            $this->selectedExpenses = $query->pluck('id')->map(fn($id) => (string)$id)->toArray();
        } else {
            $this->selectedExpenses = [];
        }
    }

    public function showDetail($id)
    {
        $this->selectedExpenseId = $id;
        $this->showDetailModal = true;
        $this->reset('paymentProof');
    }

    // Approve Pending -> manager_approved
    public function approve($id)
    {
        $query = Expense::query();
        if (!$this->isSalesManager) {
            $query->where('outlet_id', $this->outletId);
        }
        $expense = $query->findOrFail($id);
        
        if ($expense->status === 'pending') {
            $expense->update([
                'status' => 'manager_approved',
                'manager_approved_by' => Auth::id(),
                'manager_approved_at' => now(),
            ]);
            
            if ($this->selectedExpenseId == $id) {
                $this->showDetailModal = false;
            }
            
            $this->dispatch('notify', message: 'Pengeluaran disetujui tingkat outlet/kantor. Menunggu pembayaran.', type: 'success');
        }
    }

    // Bulk Approve Pending
    public function approveSelected()
    {
        if (empty($this->selectedExpenses)) {
            $this->dispatch('notify', message: 'Pilih setidaknya satu pengajuan.', type: 'error');
            return;
        }

        $query = Expense::whereIn('id', $this->selectedExpenses)->where('status', 'pending');
        if (!$this->isSalesManager) {
            $query->where('outlet_id', $this->outletId);
        }

        $count = 0;
        foreach ($query->get() as $expense) {
            $expense->update([
                'status' => 'manager_approved',
                'manager_approved_by' => Auth::id(),
                'manager_approved_at' => now(),
            ]);
            $count++;
        }

        $this->reset(['selectedExpenses', 'selectAll']);
        $this->dispatch('notify', message: "Berhasil menyetujui $count pengajuan biaya.", type: 'success');
    }

    public function openPaymentModal($id)
    {
        $this->selectedExpenseId = $id;
        $this->showPaymentModal = true;
        
        $expense = Expense::findOrFail($id);
        
        // Memetakan paymentMethod lama
        $mappedMethod = '';
        if ($expense->payment_source) {
            $mappedMethod = match($expense->payment_source) {
                'Kas Beban Perusahaan' => 'kas_beban',
                'Kas Bank BCA' => 'bca',
                'Kas Bank Mandiri' => 'mandiri',
                'Kas Bank BNI' => 'bni',
                default => ''
            };
        }
        
        $this->paymentMethod = $mappedMethod;
        $this->paymentStep = $mappedMethod ? 2 : 1;
        $this->waKirimSent = (bool)$expense->wa_kirim_sent;
        $this->waKonfirmasiSent = (bool)$expense->wa_konfirmasi_sent;
        $this->paymentNotes = $expense->payment_notes ?? '';
        $this->existingPaymentProof = $expense->payment_proof_img;
        $this->reset(['paymentProof', 'paymentText']);
    }

    public function selectPaymentMethod($method)
    {
        $this->paymentMethod = $method;
        $this->paymentStep = 2;
    }

    public function confirmWaKirim()
    {
        $this->waKirimSent = true;
        if ($this->selectedExpenseId) {
            Expense::where('id', $this->selectedExpenseId)->update(['wa_kirim_sent' => true]);
        }
        $this->dispatch('notify', message: 'Notifikasi pengiriman WA ke Saldo berhasil dikonfirmasi.', type: 'success');
    }

    public function confirmWaKonfirmasi()
    {
        $this->waKonfirmasiSent = true;
        if ($this->selectedExpenseId) {
            Expense::where('id', $this->selectedExpenseId)->update(['wa_konfirmasi_sent' => true]);
        }
        $this->dispatch('notify', message: 'Notifikasi konfirmasi WA ke Karyawan berhasil dikonfirmasi.', type: 'success');
    }

    public function submitPayment()
    {
        // Untuk kas_beban, wajib WA Kirim
        if ($this->paymentMethod === 'kas_beban' && !$this->waKirimSent) {
            $this->dispatch('notify', message: 'Wajib mengirim konfirmasi WA ke Admin Saldo terlebih dahulu.', type: 'error');
            return;
        }

        // Wajib WA Konfirmasi ke Karyawan
        if (!$this->waKonfirmasiSent) {
            $this->dispatch('notify', message: 'Wajib mengirim konfirmasi WA ke Karyawan terlebih dahulu.', type: 'error');
            return;
        }

        // Salah satu antara Bukti File (baru/lama) ATAU Catatan Pembayaran harus terisi
        $hasFile = $this->paymentProof || $this->existingPaymentProof;
        $hasNotes = !empty(trim($this->paymentNotes));

        if (!$hasFile && !$hasNotes) {
            $this->dispatch('notify', message: 'Wajib melampirkan file Bukti Transfer ATAU menuliskan Catatan Pembayaran.', type: 'error');
            return;
        }

        // Jika melampirkan file bukti transfer baru, validasikan formatnya
        if ($this->paymentProof) {
            $this->validate([
                'paymentProof' => 'file|mimes:jpg,jpeg,png,pdf|max:5120'
            ], [
                'paymentProof.file' => 'Bukti transfer harus berupa berkas valid.',
                'paymentProof.mimes' => 'Format berkas bukti transfer harus berupa JPG, PNG, atau PDF.',
                'paymentProof.max' => 'Ukuran berkas bukti transfer maksimal 5MB.'
            ]);
        }

        // Jika mencantumkan catatan pembayaran, validasikan panjang minimalnya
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

        $query = Expense::query();
        if (!$this->isSalesManager) {
            $query->where('outlet_id', $this->outletId);
        }
        $expense = $query->findOrFail($this->selectedExpenseId);

        $mappedSource = match($this->paymentMethod) {
            'kas_beban' => 'Kas Beban Perusahaan',
            'bca' => 'Kas Bank BCA',
            'mandiri' => 'Kas Bank Mandiri',
            'bni' => 'Kas Bank BNI',
            default => $this->paymentMethod
        };

        if ($expense->status === 'approved') {
            $expense->update([
                'status' => 'paid',
                'is_rollback' => false,
                'payment_proof_img' => $path,
                'payment_notes' => $this->paymentNotes,
                'payment_source' => $mappedSource,
                'paid_by' => Auth::id(),
                'paid_at' => now(),
            ]);

            $this->showPaymentModal = false;
            $this->showDetailModal = false;
            $this->dispatch('notify', message: 'Bukti pembayaran berhasil disimpan. Transaksi selesai.', type: 'success');
        }
    }

    // Bulk Pay (with one shared proof of payment)
    public function paySelected()
    {
        if (empty($this->selectedExpenses)) {
            $this->dispatch('notify', message: 'Pilih setidaknya satu pengajuan.', type: 'error');
            return;
        }

        $this->validate([
            'paymentProof' => 'required|image|max:2048'
        ], [
            'paymentProof.required' => 'Bukti pembayaran wajib diunggah.',
            'paymentProof.image' => 'Bukti pembayaran harus berupa gambar.',
            'paymentProof.max' => 'Ukuran gambar maksimal 2MB.'
        ]);

        $query = Expense::whereIn('id', $this->selectedExpenses)->where('status', 'approved');
        if (!$this->isSalesManager) {
            $query->where('outlet_id', $this->outletId);
        }

        $path = $this->paymentProof->store('payment_proofs', 'public');
        $count = 0;
        foreach ($query->get() as $expense) {
            $expense->update([
                'status' => 'paid',
                'payment_proof_img' => $path,
                'paid_by' => Auth::id(),
                'paid_at' => now(),
            ]);
            $count++;
        }

        $this->reset(['selectedExpenses', 'selectAll', 'paymentProof']);
        $this->dispatch('notify', message: "Berhasil memproses pembayaran $count pengajuan biaya.", type: 'success');
    }

    public function reject($id)
    {
        $this->rejectTargetId = $id;
        $this->rejectNotes = '';
        $this->showRejectModal = true;
    }

    public function confirmReject()
    {
        $this->validate([
            'rejectNotes' => 'required|string|min:3'
        ], [
            'rejectNotes.required' => 'Alasan penolakan wajib diisi.',
            'rejectNotes.min' => 'Alasan penolakan minimal 3 karakter.'
        ]);

        $query = Expense::query();
        if (!$this->isSalesManager) {
            $query->where('outlet_id', $this->outletId);
        }
        $expense = $query->findOrFail($this->rejectTargetId);

        if (in_array($expense->status, ['pending', 'manager_approved'])) {
            \Illuminate\Support\Facades\DB::transaction(function() use ($expense) {
                $expense->update([
                    'status' => 'rejected',
                    'reject_notes' => $this->rejectNotes,
                ]);
            });

            if ($this->selectedExpenseId == $this->rejectTargetId) {
                $this->showDetailModal = false;
            }

            $this->showRejectModal = false;
            $this->dispatch('notify', message: 'Pengeluaran ditolak dengan alasan: ' . $this->rejectNotes, type: 'error');
        }
    }

    public function rollback($id)
    {
        $this->rollbackTargetId = $id;
        $this->rollbackTargetIds = [];
        $this->rollbackTargetRole = 'manager'; // default untuk tombol rollback approval cepat di list
        $this->rollbackNotes = 'Dibatalkan/rollback dari status bayar.';
        $this->confirmRollback();
    }

    public function rollbackToUser($id)
    {
        $this->rollbackTargetId = $id;
        $this->rollbackTargetIds = []; // clear bulk
        $this->rollbackNotes = '';
        $this->rollbackTargetRole = 'user'; // default rollback detail ke user
        $this->showRollbackModal = true;
    }

    public function rollbackSelectedToUser()
    {
        if (empty($this->selectedExpenses)) {
            $this->dispatch('notify', message: 'Pilih setidaknya satu pengajuan.', type: 'error');
            return;
        }
        $this->rollbackTargetId = null;
        $this->rollbackTargetIds = $this->selectedExpenses;
        $this->rollbackNotes = '';
        $this->rollbackTargetRole = 'user';
        $this->showRollbackModal = true;
    }

    public function confirmRollback()
    {
        $this->validate([
            'rollbackNotes' => 'required|string|min:3'
        ], [
            'rollbackNotes.required' => 'Alasan rollback wajib diisi.',
            'rollbackNotes.min' => 'Alasan rollback minimal 3 karakter.'
        ]);

        $targets = [];
        if ($this->rollbackTargetId) {
            $targets[] = $this->rollbackTargetId;
        } elseif (!empty($this->rollbackTargetIds)) {
            $targets = $this->rollbackTargetIds;
        }

        if (empty($targets)) {
            $this->showRollbackModal = false;
            return;
        }

        $query = Expense::whereIn('id', $targets);
        if (!$this->isSalesManager) {
            $query->where('outlet_id', $this->outletId);
        }

        $count = 0;
        \Illuminate\Support\Facades\DB::transaction(function() use ($query, &$count) {
            foreach ($query->get() as $expense) {
                // Tentukan data update berdasarkan target
                $updateData = [];

                if ($this->rollbackTargetRole === 'owner') {
                    // Kembalikan ke antrean Owner
                    $updateData = [
                        'status' => 'manager_approved',
                        'paid_by' => null,
                        'paid_at' => null,
                        'approved_by' => null,
                        'approved_at' => null,
                        'payment_proof_img' => null,
                    ];
                } elseif ($this->rollbackTargetRole === 'manager') {
                    // Kembalikan ke antrean Manager
                    $updateData = [
                        'status' => 'pending',
                        'manager_approved_by' => null,
                        'manager_approved_at' => null,
                        'paid_by' => null,
                        'paid_at' => null,
                        'approved_by' => null,
                        'approved_at' => null,
                        'payment_proof_img' => null,
                    ];
                } else {
                    // Kembalikan ke draf Staff / User
                    $updateData = [
                        'status' => 'pending_revision',
                        'rollback_notes' => $this->rollbackNotes,
                        'manager_approved_by' => null,
                        'manager_approved_at' => null,
                        'paid_by' => null,
                        'paid_at' => null,
                        'approved_by' => null,
                        'approved_at' => null,
                        'payment_proof_img' => null,
                    ];
                }

                // Pulihkan limit budget jika status sebelumnya approved atau paid
                if (in_array($expense->status, ['approved', 'paid'])) {
                    $targetOutlet = \App\Models\Outlet::where('name', $expense->cost_center)
                        ->orWhere('name', 'MS - ' . $expense->cost_center)
                        ->orWhere('code', $expense->cost_center)
                        ->first();
                    $targetOutletId = $targetOutlet ? $targetOutlet->id : $expense->outlet_id;

                    $period = \Carbon\Carbon::parse($expense->date)->format('Y-m');
                    $limitObj = \App\Models\OutletDepartmentLimit::where('outlet_id', $targetOutletId)
                        ->where('period', $period)
                        ->first();
                    if ($limitObj) {
                        $limitObj->decrement('spent_amount', $expense->amount);
                    }
                }

                $expense->update($updateData);
                $count++;
            }
        });

        $this->showRollbackModal = false;
        $this->showDetailModal = false;
        $this->reset(['selectedExpenses', 'selectAll', 'rollbackTargetId', 'rollbackTargetIds']);

        $roleLabels = [
            'owner' => 'Owner/Direktur',
            'manager' => 'Manager Sales',
            'user' => 'User/Staff'
        ];
        $targetLabel = $roleLabels[$this->rollbackTargetRole] ?? 'User/Staff';

        $this->dispatch('notify', message: "Berhasil me-rollback $count pengajuan ke $targetLabel.", type: 'success');
    }

    public function openEditModal($id)
    {
        $this->editExpenseId = $id;
        $expense = Expense::find($id);
        if ($expense) {
            $this->editIposNo = $expense->ipos_transaction_no;
            $this->editAmount = $expense->amount;
            $this->editDate = $expense->date;
            $this->editDescription = $expense->description;
            $this->editPaymentMethod = $expense->payment_method;
            $this->editCostCenter = $expense->cost_center;
            $brandRaw = trim($expense->brand_code ?? '');
            $this->editBrandCode = $brandRaw ? explode(' ', $brandRaw)[0] : '';
            $categoryRaw = trim($expense->category_code ?? '');
            $this->editCategoryCode = $categoryRaw ? explode(' ', $categoryRaw)[0] : '';
            
            // Set data bukti transfer lama
            $proof = $expense->payment_proof_img ?? '';
            if (str_starts_with($proof, 'text:')) {
                $this->editPaymentProofText = substr($proof, 5);
            } else {
                $this->editPaymentProofText = '';
            }
            $this->editPaymentProofFile = null;
        }
        $this->showEditModal = true;
    }

    public function closeEditModal()
    {
        $this->showEditModal = false;
        $this->reset(['editExpenseId', 'editIposNo', 'editAmount', 'editDate', 'editDescription', 'editPaymentMethod', 'editCostCenter', 'editBrandCode', 'editCategoryCode', 'editPaymentProofText', 'editPaymentProofFile']);
    }

    public function saveEdit()
    {
        $this->validate([
            'editIposNo' => 'required|string|max:100',
            'editAmount' => 'required|numeric',
            'editDate' => 'required|date',
            'editDescription' => 'required|string',
            'editPaymentProofFile' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if ($this->editExpenseId) {
            $expense = Expense::findOrFail($this->editExpenseId);
            
            $path = $expense->payment_proof_img;
            if ($this->editPaymentProofFile) {
                $path = $this->editPaymentProofFile->store('payment_proofs', 'public');
            } elseif (!empty($this->editPaymentProofText)) {
                $path = 'text:' . $this->editPaymentProofText;
            } elseif ($expense->payment_proof_img && str_starts_with($expense->payment_proof_img, 'text:')) {
                // Jika sebelumnya text tapi sekarang di-kosongkan
                $path = null;
            }

            $expense->update([
                'ipos_transaction_no' => $this->editIposNo,
                'amount' => $this->editAmount,
                'date' => $this->editDate,
                'description' => $this->editDescription,
                'payment_method' => $this->editPaymentMethod,
                'cost_center' => $this->editCostCenter,
                'brand_code' => $this->editBrandCode,
                'category_code' => $this->editCategoryCode,
                'payment_proof_img' => $path,
            ]);
            $this->showEditModal = false;
            $this->reset(['editExpenseId', 'editIposNo', 'editAmount', 'editDate', 'editDescription', 'editPaymentMethod', 'editCostCenter', 'editBrandCode', 'editCategoryCode', 'editPaymentProofText', 'editPaymentProofFile']);
            if ($this->selectedExpenseId == $expense->id) {
                // Refresh modal detail jika sedang terbuka
                $this->selectedExpenseId = $expense->id;
            }
            $this->dispatch('notify', message: 'Data permohonan beban berhasil diperbarui.', type: 'success');
        }
    }

    public function getExpenseLogsProperty()
    {
        if (!$this->selectedExpenseId) {
            return collect();
        }

        $logs = \DB::table('audit_logs')
            ->where('target_table', 'expenses')
            ->orderBy('timestamp', 'desc')
            ->get();

        return $logs->filter(function($log) {
            $old = json_decode($log->old_json, true) ?: [];
            $new = json_decode($log->new_json, true) ?: [];
            return ($old['id'] ?? null) == $this->selectedExpenseId || ($new['id'] ?? null) == $this->selectedExpenseId;
        })->map(function($log) {
            $user = \App\Models\User::find($log->user_id);
            $log->user_name = $user ? $user->name : 'System';
            $log->changes = [];
            
            $old = json_decode($log->old_json, true) ?: [];
            $new = json_decode($log->new_json, true) ?: [];
            
            // Kolom-kolom yang ingin kita bandingkan
            $keysToCompare = [
                'ipos_transaction_no', 'amount', 'date', 'description', 
                'payment_method', 'payment_proof_img', 'payment_notes', 
                'status', 'rollback_notes', 'reject_notes'
            ];

            foreach ($keysToCompare as $key) {
                $oldVal = $old[$key] ?? null;
                $newVal = $new[$key] ?? null;
                if ($oldVal != $newVal) {
                    $log->changes[$key] = [
                        'old' => $oldVal,
                        'new' => $newVal
                    ];
                }
            }
            return $log;
        });
    }

    public function render()
    {
        $pendingQuery = Expense::query();
        
        if ($this->isPaymentJob) {
            // Staf payment hanya melihat riwayat transaksi yang benar-benar sudah ia bayar
            $historyQuery = Expense::where('paid_by', Auth::id())
                ->whereIn('status', ['paid', 'rejected']);
        } else {
            // Manager Sales melihat semua riwayat keputusannya:
            // - yang ia setujui (manager_approved_by = Auth::id())
            // - yang ia rollback (manager_approved_by bisa null, tapi ada rollback_notes)
            $historyQuery = Expense::where(function($q) {
                $q->where('manager_approved_by', Auth::id())
                  ->orWhere(function($q2) {
                      // Keputusan rollback: manager_approved_by sudah di-null tapi ada catatan rollback
                      $q2->whereNull('manager_approved_by')
                         ->whereNotNull('rollback_notes')
                         ->whereIn('status', ['pending_revision', 'pending']);
                  });
            })->whereIn('status', ['manager_approved', 'approved', 'paid', 'rejected', 'pending_revision', 'pending']);
        }

        if (!$this->isSalesManager) {
            $pendingQuery->where('outlet_id', $this->outletId);
            $historyQuery->where('outlet_id', $this->outletId);
        }

        if ($this->filterPaymentSource) {
            $pendingQuery->where('payment_source', $this->filterPaymentSource);
            $historyQuery->where('payment_source', $this->filterPaymentSource);
        }

        // Tab Filtering
        if ($this->activeTab === 'pending') {
            $pendingQuery->where('status', 'pending');
        } elseif ($this->activeTab === 'payment') {
            // Kasir/Staf Payment membayar transaksi yang berstatus approved (ACC Owner)
            $pendingQuery->where('status', 'approved');
        }
        
        if ($this->filterCategoryCode) {
            $pendingQuery->where('category_code', 'like', $this->filterCategoryCode . '%');
            $historyQuery->where('category_code', 'like', $this->filterCategoryCode . '%');
        }

        if ($this->filterBrandCode) {
            $pendingQuery->where('brand_code', 'like', $this->filterBrandCode . '%');
            $historyQuery->where('brand_code', 'like', $this->filterBrandCode . '%');
        }

        // Apply filters to pending/payment
        if ($this->searchPending) {
            $search = '%' . $this->searchPending . '%';
            $pendingQuery->where(function($q) use ($search) {
                $q->where('description', 'like', $search)
                  ->orWhere('amount', 'like', $search)
                  ->orWhere('brand_code', 'like', $search)
                  ->orWhere('category_id', 'like', $search)
                  ->orWhere('category_code', 'like', $search)
                  ->orWhereHas('employee.user', function($subQuery) use ($search) {
                      $subQuery->where('name', 'like', $search);
                  })
                  ->orWhereHas('outlet', function($subQuery) use ($search) {
                      $subQuery->where('name', 'like', $search);
                  });
            });
        }
        if ($this->pendingStartDate) {
            $pendingQuery->where('date', '>=', $this->pendingStartDate);
        }
        if ($this->pendingEndDate) {
            $pendingQuery->where('date', '<=', $this->pendingEndDate);
        }

        // Apply filters to history
        if ($this->searchPending) {
            $search = '%' . $this->searchPending . '%';
            $historyQuery->where(function($q) use ($search) {
                $q->where('description', 'like', $search)
                  ->orWhere('amount', 'like', $search)
                  ->orWhere('brand_code', 'like', $search)
                  ->orWhere('category_id', 'like', $search)
                  ->orWhere('category_code', 'like', $search)
                  ->orWhereHas('employee.user', function($subQuery) use ($search) {
                      $subQuery->where('name', 'like', $search);
                  })
                  ->orWhereHas('outlet', function($subQuery) use ($search) {
                      $subQuery->where('name', 'like', $search);
                  });
            });
        }
        if ($this->filterStartDate) {
            $historyQuery->where('date', '>=', $this->filterStartDate);
        }
        if ($this->filterEndDate) {
            $historyQuery->where('date', '<=', $this->filterEndDate);
        }

        // Apply sorting to pending/payment
        if ($this->sortBy === 'oldest') {
            $pendingQuery->orderBy('date', 'asc')->orderBy('id', 'asc');
        } elseif ($this->sortBy === 'outlet') {
            $pendingQuery->orderBy('outlet_id')->latest('date');
        } else {
            $pendingQuery->latest('date')->latest('id');
        }

        // Pending/Payment paginated
        $pending = $pendingQuery->with(['employee.user', 'outlet'])
            ->paginate(10, ['*'], 'pendingPage');

        // History sorted by latest updated_at
        $history = $historyQuery->with(['employee.user', 'outlet'])
            ->latest('updated_at')
            ->paginate(10, ['*'], 'historyPage');

        $selectedExpense = $this->selectedExpenseId ? Expense::with(['employee.user', 'outlet'])->find($this->selectedExpenseId) : null;

        $dbOutletCodes = \App\Models\Outlet::where('code', 'like', 'TK%')
            ->orderBy('code')
            ->pluck('code')
            ->map(fn($c) => strtoupper($c))
            ->toArray();
        $extraMethods = ExpensePaymentMethod::active()->orderBy('sort_order')->orderBy('name')->pluck('name')->toArray();
        $paymentMethods = array_merge($dbOutletCodes, $extraMethods);
        
        $dbSources = Expense::whereNotNull('payment_source')
            ->where('payment_source', '!=', '')
            ->distinct()
            ->pluck('payment_source')
            ->toArray();

        // Cari semua bank aktif dari master metode pembayaran dan format menjadi "Kas Bank {Name}"
        $bankMethods = ExpensePaymentMethod::active()
            ->where('name', '!=', 'Kas Beban Perusahaan')
            ->pluck('name')
            ->map(fn($name) => str_starts_with($name, 'Kas Bank ') ? $name : 'Kas Bank ' . $name)
            ->toArray();

        // Gabungkan keduanya, jadikan unik, dan urutkan
        $paymentSources = collect(array_merge(['Kas Beban Perusahaan'], $dbSources, $bankMethods))
            ->unique()
            ->sort()
            ->values()
            ->toArray();

        $outlets = \App\Models\Outlet::orderBy('name')->get();
        $brands = \App\Models\ExpenseBrand::orderBy('name')->get();
        $categories = \App\Models\ExpenseCategory::orderBy('name')->get();

        return view('livewire.manager.expense-approval', [
            'pending' => $pending,
            'history' => $history,
            'selectedExpense' => $selectedExpense,
            'paymentMethods' => $paymentMethods,
            'paymentSources' => $paymentSources,
            'outlets' => $outlets,
            'brands' => $brands,
            'categories' => $categories,
        ]);
    }
}

