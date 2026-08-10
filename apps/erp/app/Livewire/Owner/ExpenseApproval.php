<?php

namespace App\Livewire\Owner;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Expense;
use App\Models\ExpensePaymentMethod;
use App\Models\Outlet;
use Illuminate\Support\Facades\Auth;

class ExpenseApproval extends Component
{
    use WithPagination;

    public $perPage = 12;
    public $selectedExpenses = [];
    public $selectAll = false;
    public $selectedOutletAll = [];
    public $expandedOutlets = [];
    public $activeTab = 'pending'; // 'pending' or 'history'
    public $searchHistory = '';

    // Filter baru
    public $filterCategoryCode = '';
    public $filterBrandCode = '';
    public $filterPaymentSource = '';
    public $searchQuery = '';

    public $iposRefs = [];
    
    // Detail Modal States
    public $showDetailModal = false;
    public $selectedExpenseId;

    // Rollback Modal States
    public $showRollbackModal = false;
    public $rollbackNotes = '';
    public $rollbackTargetId = null;
    public $rollbackType = 'manager'; // 'manager' or 'user'

    // Reject Modal States
    public $showRejectModal = false;
    public $rejectNotes = '';
    public $rejectTargetId = null;

    // Edit Modal States (Riwayat)
    public $showEditModal = false;
    public $editExpenseId;
    public $editIposNo = '';
    public $editAmount = '';
    public $editDate = '';
    public $editDescription = '';
    public $editPaymentMethod = '';
    public $editCostCenter = '';
    public $editBrandCode = '';
    public $editCategoryCode = '';

    protected $listeners = ['refreshApprovals' => '$refresh'];

    public function toggleOutlet($outletId)
    {
        if (in_array($outletId, $this->expandedOutlets)) {
            $this->expandedOutlets = array_diff($this->expandedOutlets, [$outletId]);
        } else {
            $this->expandedOutlets[] = $outletId;
        }
    }

    public function toggleSelectAll()
    {
        $status = $this->activeTab === 'takeover_pending' ? 'pending' : 'manager_approved';
        
        if ($this->selectAll) {
            $this->selectedExpenses = Expense::where('status', $status)
                ->pluck('id')
                ->map(fn($id) => (string)$id)
                ->toArray();
            
            $this->selectedOutletAll = Outlet::whereHas('expenses', fn($q) => $q->where('status', $status))
                ->pluck('id')
                ->map(fn($id) => (string)$id)
                ->toArray();
        } else {
            $this->selectedExpenses = [];
            $this->selectedOutletAll = [];
        }
    }

    public function toggleOutletSelectAll($outletId)
    {
        $status = $this->activeTab === 'takeover_pending' ? 'pending' : 'manager_approved';
        
        $expenseIds = Expense::where('outlet_id', $outletId)
            ->where('status', $status)
            ->pluck('id')
            ->map(fn($id) => (string)$id)
            ->toArray();

        // If it's now in selectedOutletAll, add all expenses for this outlet
        if (in_array((string)$outletId, $this->selectedOutletAll)) {
            $this->selectedExpenses = array_unique(array_merge($this->selectedExpenses, $expenseIds));
        } else {
            // Otherwise remove them
            $this->selectedExpenses = array_diff($this->selectedExpenses, $expenseIds);
            $this->selectAll = false;
        }
    }

    public function updatedSelectedExpenses()
    {
        $status = $this->activeTab === 'takeover_pending' ? 'pending' : 'manager_approved';
        if (count($this->selectedExpenses) < Expense::where('status', $status)->count()) {
            $this->selectAll = false;
        }
    }

    public function showDetail($id)
    {
        $this->selectedExpenseId = $id;
        $this->showDetailModal = true;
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
        }
        $this->showEditModal = true;
    }

    public function saveEdit()
    {
        $this->validate([
            'editIposNo' => 'required|string|max:100',
            'editAmount' => 'required|numeric',
            'editDate' => 'required|date',
            'editDescription' => 'required|string',
        ]);

        if ($this->editExpenseId) {
            $expense = Expense::findOrFail($this->editExpenseId);
            $expense->update([
                'ipos_transaction_no' => $this->editIposNo,
                'amount' => $this->editAmount,
                'date' => $this->editDate,
                'description' => $this->editDescription,
                'payment_method' => $this->editPaymentMethod,
                'cost_center' => $this->editCostCenter,
                'brand_code' => $this->editBrandCode,
                'category_code' => $this->editCategoryCode,
            ]);
            $this->showEditModal = false;
            $this->reset(['editExpenseId', 'editIposNo', 'editAmount', 'editDate', 'editDescription', 'editPaymentMethod', 'editCostCenter', 'editBrandCode', 'editCategoryCode']);
            session()->flash('success', 'Data pengajuan berhasil diperbarui.');
        }
    }

    public function closeEditModal()
    {
        $this->showEditModal = false;
        $this->reset(['editExpenseId', 'editIposNo', 'editAmount', 'editDate', 'editDescription', 'editPaymentMethod', 'editCostCenter', 'editBrandCode', 'editCategoryCode']);
    }

    public function approveSelected()
    {
        if (empty($this->selectedExpenses)) {
            session()->flash('error', 'Pilih setidaknya satu pengajuan.');
            return;
        }

        \Illuminate\Support\Facades\DB::transaction(function() {
            foreach ($this->selectedExpenses as $id) {
                $expense = Expense::find($id);
                // Owner meng-approve transaksi yang berstatus manager_approved ATAU pending (Take Over)
                if ($expense && in_array($expense->status, ['manager_approved', 'pending'])) {
                    $updateData = [
                        'approved_by' => Auth::id(),
                        'status' => 'approved',
                    ];
                    
                    // Jika di take-over dari level pending, tandai disetujui manager juga
                    if ($expense->status === 'pending') {
                        $updateData['manager_approved_by'] = Auth::id();
                        $updateData['manager_approved_at'] = now();
                    }

                    $expense->update($updateData);

                    // Increment spent limit based on cost center target outlet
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
                        $limitObj->increment('spent_amount', $expense->amount);
                    }
                }
            }
        });

        $count = count($this->selectedExpenses);
        $this->reset(['selectedExpenses', 'selectAll', 'selectedOutletAll']);
        
        $message = $this->activeTab === 'takeover_pending'
            ? "Berhasil menyetujui (Take Over) $count pengajuan biaya."
            : "Berhasil menyetujui final $count pengajuan biaya.";
        session()->flash('success', $message);
    }

    public function approveSingle($id)
    {
        $expense = Expense::find($id);
        if ($expense && in_array($expense->status, ['manager_approved', 'pending'])) {
            \Illuminate\Support\Facades\DB::transaction(function() use ($expense) {
                $updateData = [
                    'approved_by' => Auth::id(),
                    'status' => 'approved',
                ];
                
                if ($expense->status === 'pending') {
                    $updateData['manager_approved_by'] = Auth::id();
                    $updateData['manager_approved_at'] = now();
                }

                $expense->update($updateData);

                // Increment spent limit based on cost center target outlet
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
                    $limitObj->increment('spent_amount', $expense->amount);
                }
            });
        }
        
        $this->showDetailModal = false;
        $message = $expense->status === 'pending'
            ? 'Pengajuan berhasil disetujui (Take Over).'
            : 'Pengajuan berhasil disetujui final.';
        session()->flash('success', $message);
    }

    public function rejectSelected()
    {
        if (empty($this->selectedExpenses)) {
            session()->flash('error', 'Pilih setidaknya satu pengajuan.');
            return;
        }

        \Illuminate\Support\Facades\DB::transaction(function() {
            $expenses = Expense::whereIn('id', $this->selectedExpenses)->get();
            foreach ($expenses as $expense) {
                // Jika status sebelumnya approved, kurangi limit cabang/department
                if ($expense->status === 'approved') {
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

                $expense->update(['status' => 'rejected']);
            }
        });

        $count = count($this->selectedExpenses);
        $this->reset(['selectedExpenses', 'selectAll', 'selectedOutletAll']);
        session()->flash('success', "Berhasil menolak $count pengajuan biaya.");
    }

    public function rejectSingle($id)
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

        $expense = Expense::findOrFail($this->rejectTargetId);
        \Illuminate\Support\Facades\DB::transaction(function() use ($expense) {
            if ($expense->status === 'approved') {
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

            $expense->update([
                'status' => 'rejected',
                'reject_notes' => $this->rejectNotes,
            ]);
        });

        $this->showRejectModal = false;
        $this->showDetailModal = false;
        session()->flash('success', 'Pengajuan berhasil ditolak dengan alasan: ' . $this->rejectNotes);
    }

    public function updatingActiveTab()
    {
        $this->resetPage();
    }

    public function updatingPerPage()
    {
        $this->resetPage();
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
        $selectedExpense = $this->selectedExpenseId ? Expense::with(['employee.user', 'outlet', 'approver'])->find($this->selectedExpenseId) : null;

        $brands = \App\Models\ExpenseBrand::orderBy('name')->get();
        $categories = \App\Models\ExpenseCategory::orderBy('name')->get();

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

        $queryBuilder = Expense::query()
            ->when($this->filterCategoryCode, function($q) {
                $q->where('category_code', 'like', $this->filterCategoryCode . '%');
            })
            ->when($this->filterBrandCode, function($q) {
                $q->where('brand_code', 'like', $this->filterBrandCode . '%');
            })
            ->when($this->filterPaymentSource, function($q) {
                $q->where('payment_source', $this->filterPaymentSource);
            })
            ->when($this->searchQuery, function($q) {
                $term = '%' . $this->searchQuery . '%';
                $q->where(function($sub) use ($term) {
                    $sub->where('ipos_transaction_no', 'like', $term)
                        ->orWhere('category_code', 'like', $term)
                        ->orWhere('brand_code', 'like', $term)
                        ->orWhere('description', 'like', $term)
                        ->orWhere('cost_center', 'like', $term)
                        ->orWhereHas('employee.user', fn($userQuery) => $userQuery->where('name', 'like', $term))
                        ->orWhereHas('outlet', fn($outletQuery) => $outletQuery->where('name', 'like', $term));
                });
            });

        if ($this->activeTab === 'pending') {
            $expenses = (clone $queryBuilder)->where('status', 'manager_approved')
                ->with(['employee.user', 'outlet'])
                ->latest()
                ->paginate($this->perPage);

            return view('livewire.owner.expense-approval', [
                'expenses' => $expenses,
                'selectedExpense' => $selectedExpense,
                'brands' => $brands,
                'categories' => $categories,
                'paymentMethods' => $paymentMethods,
                'paymentSources' => $paymentSources
            ]);
        } elseif ($this->activeTab === 'takeover_pending') {
            // Data baru dari staff yang statusnya masih 'pending' (Menunggu Approval Manager)
            $expenses = (clone $queryBuilder)->where('status', 'pending')
                ->with(['employee.user', 'outlet'])
                ->latest()
                ->paginate($this->perPage);

            return view('livewire.owner.expense-approval', [
                'expenses' => $expenses,
                'selectedExpense' => $selectedExpense,
                'brands' => $brands,
                'categories' => $categories,
                'paymentMethods' => $paymentMethods,
                'paymentSources' => $paymentSources
            ]);
        } elseif ($this->activeTab === 'payment_pending') {
            // Pending pembayaran oleh staf (tampil untuk referensi/monitoring saja jika dibutuhkan)
            $expenses = (clone $queryBuilder)->where('status', 'approved')
                ->with(['employee.user', 'outlet'])
                ->latest()
                ->paginate($this->perPage);

            return view('livewire.owner.expense-approval', [
                'expenses' => $expenses,
                'selectedExpense' => $selectedExpense,
                'brands' => $brands,
                'categories' => $categories,
                'paymentMethods' => $paymentMethods,
                'paymentSources' => $paymentSources
            ]);
        } else {
             // Riwayat Approval Owner (tampil yang sudah paid / selesai)
             $history = (clone $queryBuilder)->whereIn('status', ['paid', 'approved', 'rejected'])
                 ->with(['outlet', 'approver', 'employee'])
                 ->latest()
                 ->paginate($this->perPage);

             $outlets = \App\Models\Outlet::orderBy('name')->get();

             return view('livewire.owner.expense-approval', [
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

    public function rollback($id)
    {
        $expense = Expense::findOrFail($id);
        
        if ($expense->status === 'approved') {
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

        $expense->update([
            'status' => 'manager_approved',
            'approved_by' => null
        ]);

        $this->showEditModal = false;
        $this->editExpenseId = null;
        session()->flash('success', 'Status pengajuan berhasil di-rollback ke Menunggu Approval.');
    }

    public function rollbackToPayment($id, $type = 'manager')
    {
        $this->rollbackTargetId = $id;
        $this->rollbackNotes = '';
        $this->rollbackType = $type;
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

        $expense = Expense::findOrFail($this->rollbackTargetId);
        
        \Illuminate\Support\Facades\DB::transaction(function() use ($expense) {
            // Pemetaan status:
            // Jika rollbackType === 'manager':
            // Status diturunkan kembali ke 'Pending Manager' (value: 'pending') agar diperiksa ulang Manager.
            // Jika rollbackType === 'user':
            // Status diturunkan ke draf awal 'Pending Manager' (value: 'pending') & clear manager approvals.
            
            $updateData = [
                'status' => 'pending',
                'is_rollback' => true,
                'rollback_notes' => $this->rollbackNotes,
            ];

            if ($this->rollbackType === 'user') {
                $updateData['status'] = 'pending_revision';
                $updateData['approved_by'] = null;
            }

            // Jika status sebelumnya approved/paid (sudah mengurangi limit outlet), kembalikan limitnya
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

            // Jika dari status paid, hapus data transfernya
            if ($expense->status === 'paid') {
                $updateData['paid_by'] = null;
                $updateData['paid_at'] = null;
            }

            $expense->update($updateData);
        });

        $this->showRollbackModal = false;
        $this->showDetailModal = false;
        
        $targetName = $this->rollbackType === 'user' ? 'User/Staff' : 'Manager';
        session()->flash('success', 'Status pengajuan berhasil di-rollback ke ' . $targetName . ' dengan alasan: ' . $this->rollbackNotes);
    }

    public function toggleStatus($id)
    {
        $expense = Expense::findOrFail($id);
        if ($expense->status === 'approved') {
            \Illuminate\Support\Facades\DB::transaction(function() use ($expense) {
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

                $expense->update([
                    'status' => 'rejected',
                    'approved_by' => Auth::id()
                ]);
            });
            $this->showEditModal = false;
            $this->editExpenseId = null;
            session()->flash('success', 'Status pengajuan diubah menjadi Ditolak.');
        } elseif ($expense->status === 'rejected') {
            \Illuminate\Support\Facades\DB::transaction(function() use ($expense) {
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
                    $limitObj->increment('spent_amount', $expense->amount);
                }

                $expense->update([
                    'status' => 'approved',
                    'approved_by' => Auth::id(),
                ]);
            });
            $this->showEditModal = false;
            $this->editExpenseId = null;
            session()->flash('success', 'Status pengajuan diubah menjadi Disetujui.');
        }
    }

     public function deleteApproval($id)
     {
         $expense = Expense::findOrFail($id);
         $expense->delete();
         session()->flash('success', 'Data riwayat approval berhasil dihapus.');
     }
 }
