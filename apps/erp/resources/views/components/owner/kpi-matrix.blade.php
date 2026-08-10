<?php

use Livewire\Component;
use App\Models\Employee;
use App\Models\KpiResult;

new class extends Component
{
    public $employees = [];

    public function mount()
    {
        $this->employees = Employee::with(['user', 'position'])->get();
    }
};
?>

<div>
    <div class="premium-card" style="margin-bottom: 2rem; border-left: 4px solid var(--warning);">
        <h4 style="margin: 0; color: var(--warning);">Inventory Leakage Alert</h4>
        <p style="margin: 0.5rem 0 0; font-size: 0.875rem; color: var(--text-muted);">Warning: Stock opname selisih > 2% terdeteksi di Outlet Karawang Pusat.</p>
    </div>

    <div class="premium-card" style="padding: 0; overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="background: rgba(255,255,255,0.02); color: var(--text-muted); font-size: 0.875rem;">
                    <th style="padding: 1rem 1.5rem;">Employee Name</th>
                    <th style="padding: 1rem 1.5rem;">Position</th>
                    <th style="padding: 1rem 1.5rem;">Discipline</th>
                    <th style="padding: 1rem 1.5rem;">Sales Target</th>
                    <th style="padding: 1rem 1.5rem;">SOP Compliance</th>
                    <th style="padding: 1rem 1.5rem;">Final Score</th>
                </tr>
            </thead>
            <tbody>
                @foreach($employees as $emp)
                <tr style="border-bottom: 1px solid var(--glass-border); font-size: 0.875rem;">
                    <td style="padding: 1rem 1.5rem;">{{ $emp->user->name }}</td>
                    <td style="padding: 1rem 1.5rem;">{{ $emp->position->title }}</td>
                    <td style="padding: 1rem 1.5rem;">
                        <span style="color: var(--success);">98%</span>
                    </td>
                    <td style="padding: 1rem 1.5rem;">
                        <span style="color: var(--accent);">85%</span>
                    </td>
                    <td style="padding: 1rem 1.5rem;">
                        <span style="color: var(--success);">100%</span>
                    </td>
                    <td style="padding: 1rem 1.5rem;">
                        <div style="background: rgba(16, 185, 129, 0.1); color: var(--success); padding: 0.25rem 0.5rem; border-radius: 0.5rem; display: inline-block; font-weight: 600;">
                            94.3
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="margin-top: 2.5rem;">
        <h2 style="font-size: 1.25rem; margin-bottom: 1.5rem;">Outlet Heatmap</h2>
        <div class="premium-card" style="height: 300px; display: flex; align-items: center; justify-content: center; background: rgba(0,0,0,0.3);">
            <p style="color: var(--text-muted);">[ Geographic Performance Visualization - Google Maps API Placeholder ]</p>
        </div>
    </div>
</div>
