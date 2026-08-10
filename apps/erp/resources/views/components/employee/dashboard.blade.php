<?php

namespace App\Livewire\Employee;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use App\Models\SalesSummary;
use App\Models\Employee;
use App\Models\Outlet;
use App\Models\DailySalesItem;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

new class extends Component
{
    use WithPagination;

    public $todaySales = 0;
    public $mtdSales = 0;
    public $mtdTransactions = 0;
    public $incentive = 0;
    public $outletName = '';
    public $outletTarget = 0;
    public $outletCurrentSales = 0;
    public $outletAchievement = 0;
    public $chartDates = [];
    public $chartSales = [];
    public $teamRankings = [];
    public $readyToLoad = false;

    public $searchItem = '';

    public function updatedSearchItem()
    {
        $this->resetPage();
    }

    #[Computed]
    public function personalSalesItems()
    {
        $user = Auth::user();
        $employee = $user->employee;
        if (!$employee) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 10);
        }

        return DailySalesItem::where('sales_code', $employee->employee_code)
            ->join('daily_sales_reports', 'daily_sales_items.daily_sales_report_id', '=', 'daily_sales_reports.id')
            ->select('daily_sales_items.*', 'daily_sales_reports.date as report_date')
            ->where(function($q) {
                if ($this->searchItem) {
                    $q->where('daily_sales_items.item_name', 'like', '%' . $this->searchItem . '%')
                      ->orWhere('daily_sales_items.category', 'like', '%' . $this->searchItem . '%');
                }
            })
            ->orderBy('report_date', 'desc')
            ->paginate(10);
    }

    public function mount()
    {
        $user = Auth::user();
        $employee = $user->employee;
        if ($employee && $employee->outlet) {
            $this->outletName = $employee->outlet->name;
        }
    }

    public function loadData()
    {
        $this->readyToLoad = true;
        $this->loadStats();
        $this->dispatch('update-personal-chart', dates: $this->chartDates, sales: $this->chartSales);
    }

    public function loadStats()
    {
        $user = Auth::user();
        $employee = $user->employee;
        if (!$employee) return;

        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();

        // Today sales from POS/TRXX (SalesSummary)
        $this->todaySales = (float) SalesSummary::where('employee_id', $employee->id)->whereDate('date', $today)->sum('total_amount');

        // Month-to-date sales from POS/TRXX (SalesSummary)
        $this->mtdSales = (float) SalesSummary::where('employee_id', $employee->id)->whereBetween('date', [$startOfMonth, Carbon::now()])->sum('total_amount');

        // Month-to-date items/transactions count
        $this->mtdTransactions = (int) SalesSummary::where('employee_id', $employee->id)->whereBetween('date', [$startOfMonth, Carbon::now()])->sum('total_qty');

        $this->incentive = $this->mtdSales * 0.005;

        $outlet = Outlet::find($employee->outlet_id);
        if ($outlet) {
            $this->outletName = $outlet->name;
            $targetVal = (float) ($outlet->target_monthly ?? 0);
            $this->outletTarget = $targetVal > 0 ? $targetVal : 1;

            $this->outletCurrentSales = (float) SalesSummary::where('outlet_id', $outlet->id)->whereBetween('date', [$startOfMonth, Carbon::now()])->sum('total_amount');
            
            $this->outletAchievement = min(500, round(($this->outletCurrentSales / $this->outletTarget) * 100));
            
            $employeeIds = Employee::where('outlet_id', $outlet->id)->pluck('id');
            
            $monthlySalesMap = SalesSummary::whereIn('employee_id', $employeeIds)
                ->whereBetween('date', [$startOfMonth, Carbon::now()])
                ->groupBy('employee_id')
                ->selectRaw('employee_id, SUM(total_amount) as total_sales')
                ->pluck('total_sales', 'employee_id')
                ->map(fn($v) => (float) $v);

            $this->teamRankings = Employee::where('outlet_id', $outlet->id)->with('user')->get()->map(function($emp) use ($monthlySalesMap) {
                $emp->monthly_sales = (float) ($monthlySalesMap->get($emp->id) ?? 0);
                return $emp;
            })->sortByDesc('monthly_sales')->values()->take(5);
        }

        $this->chartDates = []; 
        $this->chartSales = [];
        $today = Carbon::today();

        $dailySalesSummaryMap = SalesSummary::where('employee_id', $employee->id)
            ->whereBetween('date', [$startOfMonth, Carbon::now()])
            ->selectRaw('date, SUM(total_amount) as total_sales')
            ->groupBy('date')
            ->pluck('total_sales', 'date')
            ->mapWithKeys(function($item, $key) {
                $dateStr = ($key instanceof Carbon) ? $key->toDateString() : Carbon::parse($key)->toDateString();
                return [$dateStr => (float) $item];
            });

        $daysCount = $today->diffInDays($startOfMonth, true) + 1;
        for ($i = 0; $i < $daysCount; $i++) {
            $date = $startOfMonth->copy()->addDays($i);
            $dateStr = $date->toDateString();
            $this->chartDates[] = $date->format('d M');
            $this->chartSales[] = (float) ($dailySalesSummaryMap->get($dateStr) ?? 0);
        }
    }
};
?>

<div wire:init="loadData" style="color: #1e293b; font-family: 'Instrument Sans', sans-serif; background: #f8fafc; border-radius: 1rem; width: 100%;">
    <style>
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: .5; } }
        .stagger-1 { animation: fadeInUp 0.4s ease forwards; animation-delay: 0.1s; opacity: 0; }
        .stagger-2 { animation: fadeInUp 0.4s ease forwards; animation-delay: 0.15s; opacity: 0; }
        .stagger-3 { animation: fadeInUp 0.4s ease forwards; animation-delay: 0.2s; opacity: 0; }
        
        .compact-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 1rem;
            transition: all 0.2s ease;
            box-shadow: 0 1px 2px rgba(0,0,0,0.02);
        }
        .metric-label { color: #64748b; font-size: 0.55rem; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 800; margin-bottom: 0.15rem; }
        .metric-value { font-size: 1.15rem; font-weight: 900; color: #0f172a; line-height: 1.1; }
        
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 0.55rem; color: #94a3b8; text-transform: uppercase; padding: 0.5rem; border-bottom: 1px solid #f1f5f9; }
        td { padding: 0.6rem 0.5rem; font-size: 0.75rem; border-bottom: 1px solid #f8fafc; }
    </style>

    <!-- Header -->
    <div class="stagger-1" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; background: white; padding: 0.75rem 1.25rem; border-radius: 0.75rem; border: 1px solid #e2e8f0;">
        <div style="display: flex; align-items: center; gap: 1rem;">
            <div style="background: #3b82f6; color: white; width: 36px; height: 36px; border-radius: 10px; overflow: hidden; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 1rem;">
                @if(Auth::user()->profile_photo_path)
                    <img src="{{ asset('storage/' . Auth::user()->profile_photo_path) }}" style="width: 100%; height: 100%; object-fit: cover;">
                @else
                    {{ substr(Auth::user()->name, 0, 1) }}
                @endif
            </div>
            <div>
                <h1 style="margin: 0; font-size: 1.25rem; font-weight: 900; color: #0f172a;">{{ Auth::user()->name }}</h1>
                <div style="font-size: 0.7rem; color: #64748b; font-weight: 600;">{{ $outletName }} • {{ now()->format('d M Y') }}</div>
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 1rem;">
            <div style="background: #ecfdf5; color: #059669; padding: 0.3rem 0.6rem; border-radius: 4px; font-size: 0.6rem; font-weight: 800; letter-spacing: 1px;">ONLINE</div>
        </div>
    </div>

    @if(!$readyToLoad)
        <!-- Premium Skeleton Loader -->
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 1.5rem; animation: fadeInUp 0.4s ease forwards;">
            @for($i=0; $i<3; $i++)
            <div class="compact-card" style="height: 80px; display: flex; flex-direction: column; justify-content: center; gap: 0.5rem; background: white;">
                <div style="width: 50%; height: 8px; background: #e2e8f0; border-radius: 4px; animation: pulse 1.5s infinite ease-in-out;"></div>
                <div style="width: 80%; height: 16px; background: #cbd5e1; border-radius: 4px; animation: pulse 1.5s infinite ease-in-out;"></div>
            </div>
            @endfor
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 340px; gap: 1.5rem; animation: fadeInUp 0.4s ease forwards;">
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <div class="compact-card" style="height: 250px; background: white; display: flex; flex-direction: column; gap: 1rem; justify-content: center; padding: 2rem;">
                    <div style="width: 40%; height: 12px; background: #e2e8f0; border-radius: 4px; animation: pulse 1.5s infinite ease-in-out;"></div>
                    <div style="width: 100%; height: 140px; background: #f1f5f9; border-radius: 8px; animation: pulse 1.5s infinite ease-in-out;"></div>
                </div>
                <div class="compact-card" style="height: 200px; background: white; display: flex; flex-direction: column; gap: 0.75rem; justify-content: center; padding: 2rem;">
                    <div style="width: 30%; height: 12px; background: #e2e8f0; border-radius: 4px; animation: pulse 1.5s infinite ease-in-out;"></div>
                    <div style="width: 100%; height: 100px; background: #f8fafc; border-radius: 8px; animation: pulse 1.5s infinite ease-in-out;"></div>
                </div>
            </div>
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <div class="compact-card" style="height: 220px; background: white; display: flex; flex-direction: column; gap: 0.75rem; justify-content: center; padding: 2rem;">
                    <div style="width: 50%; height: 12px; background: #e2e8f0; border-radius: 4px; animation: pulse 1.5s infinite ease-in-out;"></div>
                    @for($j=0; $j<4; $j++)
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                        <div style="width: 60%; height: 10px; background: #e2e8f0; border-radius: 4px; animation: pulse 1.5s infinite ease-in-out;"></div>
                        <div style="width: 20%; height: 10px; background: #cbd5e1; border-radius: 4px; animation: pulse 1.5s infinite ease-in-out;"></div>
                    </div>
                    @endfor
                </div>
                <div class="compact-card" style="height: 100px; background: white; animation: pulse 1.5s infinite ease-in-out;"></div>
            </div>
        </div>
    @else
        <!-- Stats Row -->
        <div class="stagger-2 grid grid-cols-1 sm:grid-cols-3 gap-4" style="margin-bottom: 1.5rem;">
            <div class="compact-card" style="border-top: 4px solid #3b82f6;">
                <div class="metric-label">Monthly Sales</div>
                <div class="metric-value">Rp {{ number_format($mtdSales, 0, ',', '.') }}</div>
                <div style="font-size: 0.65rem; color: #64748b; margin-top: 0.3rem;">{{ $mtdTransactions }} Qty Sold</div>
            </div>
            <div class="compact-card" style="border-top: 4px solid #10b981;">
                <div class="metric-label">Today Revenue</div>
                <div class="metric-value" style="color: #10b981;">Rp {{ number_format($todaySales, 0, ',', '.') }}</div>
            </div>
            <div class="compact-card" style="border-top: 4px solid #f59e0b;">
                <div class="metric-label">Team Target</div>
                <div class="metric-value" style="color: #f59e0b;">{{ $outletAchievement }}%</div>
                <div style="width: 100%; background: #f1f5f9; height: 4px; border-radius: 2px; margin-top: 0.5rem; overflow: hidden;">
                    <div style="width: {{ min(100, $outletAchievement) }}%; background: #f59e0b; height: 100%;"></div>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="stagger-3 grid grid-cols-1 lg:grid-cols-[1fr_320px] gap-6">
            
            <!-- Left Column: Chart & Detail Penjualan -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem; min-width: 0;">
                <!-- Chart Card with Enlarge/Shrink Feature -->
                <div class="compact-card" x-data="{ 
                    expanded: false,
                    toggleSize() {
                        this.expanded = !this.expanded;
                        const newHeight = this.expanded ? 380 : 200;
                        if (window.personalChart) {
                            window.personalChart.updateOptions({
                                chart: { height: newHeight }
                            });
                        }
                    }
                }">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                        <div class="metric-label" style="margin: 0;">Sales Performance (Bulan Berjalan)</div>
                        <button @click="toggleSize()" style="background: #eff6ff; color: #3b82f6; border: 1px solid #bfdbfe; padding: 0.25rem 0.5rem; border-radius: 6px; font-weight: 800; font-size: 0.65rem; cursor: pointer; display: flex; align-items: center; gap: 0.25rem; transition: all 0.2s;">
                            <svg x-show="!expanded" style="width: 0.75rem; height: 0.75rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 8V4h4M20 8V4h-4M4 16v4h4M20 16v4h-4"></path></svg>
                            <svg x-show="expanded" style="width: 0.75rem; height: 0.75rem; display: none;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 4v4H4M16 4v4h4M8 20v-4H4M16 20v-4h4"></path></svg>
                            <span x-text="expanded ? 'Perkecil Grafik' : 'Perbesar Grafik'">Perbesar Grafik</span>
                        </button>
                    </div>
                    <div wire:ignore x-init="initChart()">
                        <div id="personal-sales-chart" :style="{ height: expanded ? '380px' : '200px' }"></div>
                    </div>
                </div>
                
                <!-- Detailed Sales Items Card -->
                <div class="compact-card">
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-4">
                        <div class="metric-label" style="margin: 0;">Rincian Item Terjual (POS/TRXX)</div>
                        <div class="w-full sm:w-60">
                            <input type="text" wire:model.live="searchItem" placeholder="Cari barang..." 
                                style="width: 100%; background: #f8fafc; border: 1px solid #cbd5e1; padding: 0.35rem 0.75rem; border-radius: 0.5rem; color: #0f172a; font-size: 0.7rem; font-weight: 600; outline: none; transition: border 0.2s;"
                                onfocus="this.style.borderColor='#3b82f6'" onblur="this.style.borderColor='#cbd5e1'">
                        </div>
                    </div>
                    
                    <div style="overflow-x: auto;">
                        <table style="width: 100%;">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Nama Barang</th>
                                    <th>Kategori</th>
                                    <th style="text-align: right;">Qty</th>
                                    <th style="text-align: right;">Total Omzet</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($this->personalSalesItems as $item)
                                <tr>
                                    <td style="color: #94a3b8; font-size: 0.7rem;">{{ \Carbon\Carbon::parse($item->report_date)->format('d M Y') }}</td>
                                    <td style="font-weight: 800; font-size: 0.8rem; color: #1e293b;">{{ $item->item_name }}</td>
                                    <td><span style="font-size: 0.6rem; font-weight: 800; color: #475569; background: #f1f5f9; padding: 0.15rem 0.4rem; border-radius: 4px;">{{ $item->category ?: '-' }}</span></td>
                                    <td style="text-align: right; font-weight: 800; color: #2563eb;">{{ number_format($item->quantity, 0, ',', '.') }}</td>
                                    <td style="text-align: right; font-weight: 800; color: #10b981;">Rp {{ number_format($item->amount, 0, ',', '.') }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" style="padding: 2.5rem; text-align: center; color: #94a3b8; font-style: italic; font-weight: 600;">
                                        Tidak ada data penjualan barang ditemukan.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination Links -->
                    @if($this->personalSalesItems->hasPages())
                    <div style="margin-top: 1rem; padding-top: 0.75rem; border-top: 1px solid #f1f5f9;">
                        {{ $this->personalSalesItems->links() }}
                    </div>
                    @endif
                </div>
            </div>

            <!-- Right Column: Competition & Milestones -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem; min-width: 0;">
                <div class="compact-card">
                    <div class="metric-label" style="margin-bottom: 1rem;">Team Leaderboard</div>
                    <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                        @foreach($teamRankings as $index => $rank)
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.5rem; border-radius: 0.5rem; background: {{ $rank->id == Auth::user()->employee->id ? '#eff6ff' : 'transparent' }}; border: {{ $rank->id == Auth::user()->employee->id ? '1px solid #bfdbfe' : 'none' }};">
                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                <span style="font-size: 0.7rem; font-weight: 900; color: #94a3b8;">#{{ $index + 1 }}</span>
                                <div style="font-size: 0.85rem; font-weight: 700; color: #1e293b;">{{ explode(' ', $rank->user->name)[0] }}</div>
                            </div>
                            <div style="font-size: 0.8rem; font-weight: 900; color: #3b82f6;">{{ number_format($rank->monthly_sales / 1000, 0) }}K</div>
                        </div>
                        @endforeach
                    </div>
                </div>

                <div class="compact-card" style="background: #fffbeb; border: 1px solid #fef3c7;">
                    <div class="metric-label" style="color: #b45309;">Personal Milestone</div>
                    <div style="display: flex; align-items: center; gap: 0.75rem; margin-top: 0.5rem;">
                        <div style="font-size: 1.75rem;">🎯</div>
                        <div>
                            <div style="font-weight: 900; font-size: 0.9rem; color: #92400e;">Silver Performer</div>
                            <div style="font-size: 0.65rem; color: #b45309; font-weight: 600;">+Rp 2.500.000 to Gold Level</div>
                        </div>
                    </div>
                </div>

                <div class="compact-card" style="background: linear-gradient(135deg, #3b82f6, #1d4ed8); border: none; text-align: center; color: white; padding: 2rem 1.25rem;">
                    <div style="font-size: 1.75rem; margin-bottom: 0.5rem;">⚡</div>
                    <div style="font-size: 0.9rem; font-weight: 900; margin-bottom: 0.25rem;">Pro Tip</div>
                    <p style="font-size: 0.7rem; color: rgba(255,255,255,0.8); margin: 0; line-height: 1.4;">Cek Leaderboard secara berkala untuk menjaga semangat kompetisi tim!</p>
                </div>
            </div>
        </div>
    @endif

    <!-- Scripts -->
    <script>
        document.addEventListener('livewire:navigated', () => initChart());
        document.addEventListener('DOMContentLoaded', () => initChart());
        window.addEventListener('update-personal-chart', event => {
            const data = event.detail;
            if (window.personalChart) {
                window.personalChart.updateSeries([{ data: data.sales }]);
                window.personalChart.updateOptions({ xaxis: { categories: data.dates } });
            }
        });
        function initChart() {
            const chartEl = document.querySelector("#personal-sales-chart");
            if (!chartEl) return;
            const options = {
                series: [{ name: 'Sales', data: @json($chartSales) }],
                chart: { 
                    type: 'area', 
                    height: 200, 
                    toolbar: { 
                        show: true,
                        tools: {
                            download: false,
                            selection: false,
                            zoom: true,
                            zoomin: true,
                            zoomout: true,
                            pan: true,
                            reset: true
                        }
                    }, 
                    background: 'transparent', 
                    foreColor: '#94a3b8' 
                },
                colors: ['#3b82f6'],
                fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.15, opacityTo: 0.0, stops: [20, 100] } },
                stroke: { curve: 'smooth', width: 3 },
                dataLabels: { enabled: false },
                grid: { borderColor: '#f1f5f9', strokeDashArray: 3 },
                xaxis: { categories: @json($chartDates), axisBorder: { show: false }, axisTicks: { show: false }, labels: { style: { fontSize: '10px', fontWeight: 600 } } },
                yaxis: { labels: { style: { fontSize: '10px', fontWeight: 600 }, formatter: (v) => (v / 1000) + 'K' } },
                tooltip: { theme: 'light', y: { formatter: (v) => 'Rp ' + v.toLocaleString('id-ID') } }
            };
            if (window.personalChart) window.personalChart.destroy();
            window.personalChart = new ApexCharts(chartEl, options);
            window.personalChart.render();
        }
    </script>
</div>