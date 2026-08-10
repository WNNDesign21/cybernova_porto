<?php

use Livewire\Component;
use App\Models\CashAdvance;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public $amount;
    public $tenor = 1;
    public $maxLimit = 0;
    public $employee;

    public function mount()
    {
        $this->employee = Auth::user()->employee;
        if ($this->employee) {
            // Plafon maksimal 30% dari Gaji Pokok (Halaman 4 PDF)
            $baseSalary = $this->employee->position->base_salary;
            $this->maxLimit = $baseSalary * 0.3;
        }
    }

    public function submitRequest()
    {
        $this->validate([
            'amount' => "required|numeric|min:100000|max:{$this->maxLimit}",
            'tenor' => 'required|integer|min:1|max:3',
        ]);

        CashAdvance::create([
            'employee_id' => $this->employee->id,
            'amount' => $this->amount,
            'tenor' => $this->tenor,
            'remaining_balance' => $this->amount,
            'status' => 'pending'
        ]);

        $this->reset('amount', 'tenor');
        session()->flash('message', 'Cash advance request submitted successfully.');
    }
};
?>

<div>
    <div class="premium-card" style="margin-bottom: 2.5rem; border-left: 4px solid var(--accent);">
        <h4 style="margin: 0;">Auto-Plafon System</h4>
        <p style="margin: 0.5rem 0 0; font-size: 0.875rem; color: var(--text-muted);">
            Batas pengajuan kasbon Anda adalah 30% dari Gaji Pokok: 
            <span style="color: var(--text-main); font-weight: 600;">Rp {{ number_format($maxLimit, 0, ',', '.') }}</span>
        </p>
    </div>

    <div class="premium-card">
        <h2 style="font-size: 1.25rem; margin-bottom: 1.5rem;">Request Cash Advance</h2>
        <form wire:submit.prevent="submitRequest" style="display: grid; gap: 1.5rem;">
            <div>
                <label style="display: block; font-size: 0.875rem; color: var(--text-muted); margin-bottom: 0.5rem;">Loan Amount (Rp)</label>
                <input type="number" wire:model="amount" placeholder="e.g. 500000" 
                    style="width: 100%; background: rgba(255,255,255,0.02); border: 1px solid var(--glass-border); padding: 1rem; border-radius: 0.75rem; color: white; font-size: 1rem;">
                @error('amount') <span style="color: var(--danger); font-size: 0.75rem;">{{ $message }}</span> @enderror
            </div>

            <div>
                <label style="display: block; font-size: 0.875rem; color: var(--text-muted); margin-bottom: 0.5rem;">Tenor (Months)</label>
                <select wire:model="tenor" 
                    style="width: 100%; background: rgba(255,255,255,0.02); border: 1px solid var(--glass-border); padding: 1rem; border-radius: 0.75rem; color: white; font-size: 1rem;">
                    <option value="1">1 Month (Direct Deduction)</option>
                    <option value="2">2 Months</option>
                    <option value="3">3 Months</option>
                </select>
            </div>

            <button type="submit" class="btn-premium">Submit Request</button>
        </form>

        @if (session()->has('message'))
            <div style="margin-top: 1rem; color: var(--success); font-size: 0.875rem;">
                {{ session('message') }}
            </div>
        @endif
    </div>
</div>
