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

    public $iposRefs = [];
    
    // Detail Modal States
    public $showDetailModal = false;
    public $selectedExpenseId;

    // Rollback Modal States
    public $showRollbackModal = false;
    public $rollbackNotes = '';
    public $rollbackTargetId = null;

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
        if ($this->selectAll) {
            $this->selectedExpenses = Expense::where('status', 'paid')
                ->pluck('id')
                ->map(fn($id) => (string)$id)
                ->toArray();
            
            $this->selectedOutletAll = Outlet::whereHas('expenses', fn($q) => $q->where('status', 'paid'))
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
        $expenseIds = Expense::where('outlet_id', $outletId)
            ->where('status', 'paid')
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
        // Keep selectAll and selectedOutletAll in sync (optional but nice)
        // For simplicity, we'll just reset selectAll if anything is unchecked
        if (count($this->selectedExpenses) < Expense::where('status', 'paid')->count()) {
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
                if ($expense && $expense->status === 'paid') {
                    $expense->update([
                        'approved_by' => Auth::id(),
                        'status' => 'approved',
                    ]);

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
        session()->flash('success', "Berhasil menyetujui $count pengajuan biaya.");
    }

    public function approveSingle($id)
    {
        $expense = Expense::find($id);
        if ($expense && $expense->status === 'paid') {
            \Illuminate\Support\Facades\DB::transaction(function() use ($expense) {
                $expense->update([
                    'approved_by' => Auth::id(),
                    'status' => 'approved',
                ]);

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
        session()->flash('success', 'Pengajuan berhasil disetujui.');
    }

    public function rejectSelected()
    {
        if (empty($this->selectedExpenses)) {
            session()->flash('error', 'Pilih setidaknya satu pengajuan.');
            return;
        }

        Expense::whereIn('id', $this->selectedExpenses)->update(['status' => 'rejected']);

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
        $expense->update([
            'status' => 'rejected',
            'reject_notes' => $this->rejectNotes,
        ]);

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

        if ($this->activeTab === 'pending') {
            $expenses = Expense::where('status', 'paid')
                ->with(['employee.user', 'outlet'])
                ->latest()
                ->paginate($this->perPage);

            return view('livewire.owner.expense-approval', [
                'expenses' => $expenses,
                'selectedExpense' => $selectedExpense
            ]);
        } elseif ($this->activeTab === 'payment_pending') {
            $expenses = Expense::whereIn('status', ['pending', 'manager_approved'])
                ->with(['employee.user', 'outlet'])
                ->latest()
                ->paginate($this->perPage);

            return view('livewire.owner.expense-approval', [
                'expenses' => $expenses,
                'selectedExpense' => $selectedExpense
            ]);
        } else {
             // Riwayat Approval
             $history = Expense::whereIn('status', ['approved', 'rejected'])
                 ->with(['outlet', 'approver', 'employee'])
                 ->when($this->searchHistory, function($query) {
                     $query->where('description', 'like', '%' . $this->searchHistory . '%')
                           ->orWhere('ipos_transaction_no', 'like', '%' . $this->searchHistory . '%')
                           ->orWhereHas('outlet', fn($q) => $q->where('name', 'like', '%' . $this->searchHistory . '%'));
                 })
                 ->latest()
                 ->paginate($this->perPage);

             $dbOutletCodes = \App\Models\Outlet::where('code', 'like', 'TK%')
                 ->orderBy('code')
                 ->pluck('code')
                 ->map(fn($c) => strtoupper($c))
                 ->toArray();
             $extraMethods = ExpensePaymentMethod::active()->orderBy('sort_order')->orderBy('name')->pluck('name')->toArray();
             $paymentMethods = array_merge($dbOutletCodes, $extraMethods);
             $outlets = \App\Models\Outlet::orderBy('name')->get();
             $brands = \App\Models\ExpenseBrand::orderBy('name')->get();
             $categories = \App\Models\ExpenseCategory::orderBy('name')->get();

             return view('livewire.owner.expense-approval', [
                 'history' => $history,
                 'selectedExpense' => $selectedExpense,
                 'paymentMethods' => $paymentMethods,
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
            'status' => 'paid',
            'approved_by' => null
        ]);

        $this->showEditModal = false;
        $this->editExpenseId = null;
        session()->flash('success', 'Status pengajuan berhasil di-rollback ke Menunggu Approval.');
    }

    public function rollbackToPayment($id)
    {
        $this->rollbackTargetId = $id;
        $this->rollbackNotes = '';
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
        if ($expense->status === 'paid') {
            $expense->update([
                'status' => 'manager_approved',
                'is_rollback' => true,
                'rollback_notes' => $this->rollbackNotes,
                'paid_by' => null,
                'paid_at' => null
            ]);
            $this->showRollbackModal = false;
            $this->showDetailModal = false;
            session()->flash('success', 'Status pengajuan berhasil di-rollback ke Manager (Payment) dengan alasan: ' . $this->rollbackNotes);
        }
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
