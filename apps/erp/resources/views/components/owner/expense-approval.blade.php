<?php

use Livewire\Component;
use App\Models\Expense;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public $pendingExpenses = [];

    public function mount()
    {
        $this->loadPending();
    }

    public function loadPending()
    {
        $this->pendingExpenses = Expense::with('outlet')
            ->whereNull('approved_by')
            ->latest()
            ->get();
    }

    public function approve($id)
    {
        $expense = Expense::find($id);
        $expense->update([
            'approved_by' => Auth::id()
        ]);
        
        $this->loadPending();
        $this->dispatch('expense-approved');
    }
};
?>

<div>
    <h2 style="font-size: 1.25rem; margin-bottom: 1.5rem;">Pending Expense Approvals</h2>
    
    @if(count($pendingExpenses) > 0)
    <div class="stats-grid">
        @foreach($pendingExpenses as $exp)
        <div class="premium-card">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1rem;">
                <div>
                    <h4 style="margin: 0;">{{ $exp->outlet->name }}</h4>
                    <p style="margin: 0.25rem 0 0; font-size: 0.75rem; color: var(--text-muted);">{{ strtoupper($exp->category_id) }}</p>
                </div>
                <div style="color: var(--accent); font-weight: 700;">Rp {{ number_format($exp->amount, 0, ',', '.') }}</div>
            </div>
            
            <p style="font-size: 0.875rem; color: var(--text-muted); margin-bottom: 1.5rem;">{{ $exp->description }}</p>
            
            <div style="background: rgba(0,0,0,0.2); border-radius: 0.5rem; height: 100px; display: flex; align-items: center; justify-content: center; margin-bottom: 1.5rem; border: 1px solid var(--glass-border);">
                <p style="font-size: 0.75rem; color: var(--text-muted);">[ Attached Receipt/Evidence Image ]</p>
            </div>

            <button wire:click="approve({{ $exp->id }})" class="btn-premium" style="width: 100%;">Approve Expense</button>
        </div>
        @endforeach
    </div>
    @else
    <div class="premium-card" style="text-align: center; padding: 3rem;">
        <p style="color: var(--text-muted); margin: 0;">No pending expenses requiring approval.</p>
    </div>
    @endif
</div>
