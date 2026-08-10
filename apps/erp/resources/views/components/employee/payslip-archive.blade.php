<?php

use Livewire\Component;
use App\Models\Payroll;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public $payrolls = [];

    public function mount()
    {
        $employee = Auth::user()->employee;
        if ($employee) {
            $this->payrolls = Payroll::where('employee_id', $employee->id)
                ->latest()
                ->get();
        }
    }
};
?>

<div>
    <h2 style="font-size: 1.25rem; margin-bottom: 1.5rem;">Digital Payslip Archive</h2>
    
    <div class="premium-card" style="padding: 0; overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="background: rgba(255,255,255,0.02); color: var(--text-muted); font-size: 0.875rem;">
                    <th style="padding: 1rem 1.5rem;">Period</th>
                    <th style="padding: 1rem 1.5rem;">Base Salary</th>
                    <th style="padding: 1rem 1.5rem;">Incentive</th>
                    <th style="padding: 1rem 1.5rem;">Deductions</th>
                    <th style="padding: 1rem 1.5rem;">Net Pay</th>
                    <th style="padding: 1rem 1.5rem;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payrolls as $pay)
                @php
                    $snap = is_array($pay->base_snap) ? $pay->base_snap : ['base' => $pay->base_snap];
                    $gross = ($snap['base'] ?? 0) + ($snap['meal'] ?? 0) + ($snap['transport'] ?? 0);
                @endphp
                <tr style="border-bottom: 1px solid var(--glass-border); font-size: 0.875rem;">
                    <td style="padding: 1rem 1.5rem;">{{ date('F Y', mktime(0, 0, 0, $pay->month, 1, $pay->year)) }}</td>
                    <td style="padding: 1rem 1.5rem;">Rp {{ number_format($gross, 0, ',', '.') }}</td>
                    <td style="padding: 1rem 1.5rem; color: var(--success);">+Rp {{ number_format($pay->incentive, 0, ',', '.') }}</td>
                    <td style="padding: 1rem 1.5rem; color: var(--danger);">-Rp {{ number_format($pay->deduction, 0, ',', '.') }}</td>
                    <td style="padding: 1rem 1.5rem; font-weight: 700;">Rp {{ number_format($pay->net_pay, 0, ',', '.') }}</td>
                    <td style="padding: 1rem 1.5rem;">
                        <button class="btn-premium" style="padding: 0.5rem 1rem; font-size: 0.75rem;">Download PDF</button>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="padding: 3rem; text-align: center; color: var(--text-muted);">No payroll history found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
