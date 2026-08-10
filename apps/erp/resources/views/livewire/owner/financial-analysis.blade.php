@php use Carbon\Carbon; @endphp
<div x-data="{
    activeTab: @entangle('activeTab'),
    trendChart: null,
    pieChart: null,
    previewImage: null,
    initCharts(retries = 0) {
        const dataNode = document.getElementById('chart-data-store');
        if (!dataNode) return;
        
        const tryInit = () => {
            const trendEl = document.getElementById('trend-chart-container');
            const pieEl = document.getElementById('pie-chart-container');

            if (!trendEl || !pieEl) {
                if (retries < 15) {
                    setTimeout(() => this.initCharts(retries + 1), 100);
                }
                return;
            }

            try {
                if (typeof ApexCharts === 'undefined') {
                    if (retries < 15) setTimeout(() => this.initCharts(retries + 1), 100);
                    return;
                }

                const trendData = JSON.parse(dataNode.dataset.trend || '[]');
                const salary = parseFloat(dataNode.dataset.salary || 0);
                const ops = parseFloat(dataNode.dataset.ops || 0);

                if (this.trendChart) this.trendChart.destroy();
                if (this.pieChart) this.pieChart.destroy();

                this.trendChart = new ApexCharts(trendEl, {
                    series: [
                        { name: 'Pemasukan', data: trendData.map(d => d.revenue || 0) },
                        { name: 'Pengeluaran', data: trendData.map(d => d.expense || 0) }
                    ],
                    chart: { 
                        type: 'area', 
                        height: 220, 
                        fontFamily: 'Instrument Sans, sans-serif', 
                        toolbar: { show: false },
                        animations: { enabled: true, easing: 'easeinout', speed: 800 }
                    },
                    dataLabels: { enabled: false },
                    markers: { size: 0 },
                    colors: ['#10b981', '#ef4444'],
                    stroke: { curve: 'smooth', width: 2.5 },
                    xaxis: { categories: trendData.map(d => d.label), labels: { style: { fontSize: '10px', fontWeight: 600 } } },
                    yaxis: { labels: { style: { fontSize: '10px', fontWeight: 600 }, formatter: (v) => 'Rp ' + (v/1000000).toFixed(1) + 'Jt' } },
                    tooltip: { y: { formatter: (v) => 'Rp ' + v.toLocaleString('id-ID') } },
                    fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.45, opacityTo: 0.05 } },
                    grid: { borderColor: '#f8fafc', strokeDashArray: 4 }
                });
                this.trendChart.render();

                this.pieChart = new ApexCharts(pieEl, {
                    series: [salary, ops],
                    chart: { type: 'pie', height: 160 },
                    labels: ['Gaji', 'Ops'],
                    colors: ['#3b82f6', '#f59e0b'],
                    legend: { position: 'bottom', fontSize: '10px', fontWeight: 600 },
                    dataLabels: { enabled: false }
                });
                this.pieChart.render();
            } catch (e) {
                console.error('Chart init error:', e);
            }
        };

        this.$nextTick(tryInit);
    }
}" 
x-init="initCharts();" 
@charts-updated.window="initCharts()"
class="space-y-6">
    
    <!-- Hidden Data Store for Chart Sync -->
    <div id="chart-data-store" 
         class="hidden" 
         data-trend='@json($trendData)' 
         data-salary="{{ $salaryExpenses }}" 
         data-ops="{{ $opsExpenses }}">
    </div>

    <!-- Header Section (Filter Bar) -->
    @include('livewire.owner.financial.filter-bar')

    <!-- 1. TAB: DASBOR UTAMA (Overview) -->
    @if($activeTab === 'dashboard')
    <div class="space-y-6">
        @include('livewire.owner.financial.summary-cards')
        @include('livewire.owner.financial.chart-section')

        <!-- Outlet Breakdown -->
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 overflow-hidden">
            <div class="p-6 border-b border-slate-100 bg-white">
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-widest">Detail Finansial Per-Outlet</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                            <th class="py-3 px-6">Outlet</th>
                            <th class="py-3 px-6">Laba Kotor</th>
                            <th class="py-3 px-6">Pengeluaran</th>
                            <th class="py-3 px-6">Laba Bersih</th>
                            <th class="py-3 px-6">Margin Bersih</th>
                            <th class="py-3 px-6">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-600">
                        @foreach($outlets as $out)
                        <tr wire:key="outlet-row-{{ $out['code'] }}-{{ $month }}">
                            <td class="py-3.5 px-6">
                                <div class="font-black text-slate-800">{{ $out['name'] }}</div>
                                <div class="text-[9px] text-slate-400 font-mono">{{ $out['code'] }}</div>
                            </td>
                            <td class="py-3.5 px-6">Rp {{ number_format($out['revenue'], 0, ',', '.') }}</td>
                            <td class="py-3.5 px-6 text-rose-500">Rp {{ number_format($out['expense'], 0, ',', '.') }}</td>
                            <td class="py-3.5 px-6 font-black {{ $out['profit'] >= 0 ? 'text-emerald-600' : 'text-rose-500' }}">
                                Rp {{ number_format($out['profit'], 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-6">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-black text-slate-800">{{ $out['margin'] }}%</span>
                                    <div class="w-6 h-1 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full {{ $out['margin'] >= 20 ? 'bg-emerald-500' : ($out['margin'] >= 10 ? 'bg-blue-500' : 'bg-rose-500') }}" style="width: {{ min(100, max(0, $out['margin'])) }}%"></div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-6">
                                @if($out['margin'] >= 20)
                                    <span class="bg-emerald-50 text-emerald-600 px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider">OPTIMAL</span>
                                @elseif($out['margin'] >= 0)
                                    <span class="bg-blue-50 text-blue-600 px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider">WAJAR</span>
                                @else
                                    <span class="bg-rose-50 text-rose-600 px-2 py-0.5 rounded text-[9px] font-black uppercase tracking-wider">KRITIS</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Pagination Controls -->
            <div class="p-4 border-t border-slate-100 bg-white flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-2">
                    <span class="text-slate-400 font-bold text-[10px] uppercase">Data per halaman:</span>
                    <select wire:model.live="perPage" class="bg-slate-50 border border-slate-200 px-2 py-1 rounded-xl text-xs font-bold text-slate-700 outline-none cursor-pointer">
                        <option value="10">10</option>
                        <option value="50">50</option>
                        <option value="200">200</option>
                    </select>
                </div>
                <div>
                    {{ $outlets->links(data: ['scrollTo' => false]) }}
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- 2. TAB: BUKU BESAR (General Ledger) -->
    @if($activeTab === 'ledger')
    <div class="space-y-6">
        <!-- Ledger Filters -->
        <div class="grid grid-grid-cols-1 md:grid-cols-2 gap-4 bg-white p-6 rounded-3xl border border-slate-100 shadow-sm">
            <div class="space-y-1">
                <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest block">Filter Aliran</span>
                <select wire:model.live="ledgerType" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-2xl text-xs font-semibold text-slate-700 outline-none cursor-pointer">
                    <option value="all">Semua Aliran Kas</option>
                    <option value="inflow">Kas Masuk (Penerimaan)</option>
                    <option value="outflow">Kas Keluar (Beban / Biaya)</option>
                </select>
            </div>
        </div>

        <!-- Ledger Table -->
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 overflow-hidden">
            <div class="p-6 border-b border-slate-100 flex flex-col xl:flex-row xl:items-center justify-between gap-4 bg-white">
                <div>
                    <h3 class="text-xs font-black text-slate-800 uppercase tracking-widest">Catatan Buku Besar</h3>
                    <p class="text-[10px] text-slate-400 font-semibold mt-0.5">Daftar pencatatan jurnal keuangan PT Mitra Subur Berkah.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-right justify-start xl:justify-end">
                    <div class="bg-rose-50 border border-rose-100 px-3 py-1.5 rounded-2xl">
                        <span class="text-[8px] font-black text-rose-500 uppercase tracking-widest block">Total Kas Keluar</span>
                        <span class="text-xs font-extrabold text-rose-600">Rp {{ number_format($totalLedgerOutflow, 0, ',', '.') }}</span>
                    </div>
                    <div class="bg-emerald-50 border border-emerald-100 px-3 py-1.5 rounded-2xl">
                        <span class="text-[8px] font-black text-emerald-500 uppercase tracking-widest block">Total LK IPOS</span>
                        <span class="text-xs font-extrabold text-emerald-600">Rp {{ number_format($totalLedgerIpos, 0, ',', '.') }}</span>
                    </div>
                    <div class="bg-cyan-50 border border-cyan-100 px-3 py-1.5 rounded-2xl">
                        <span class="text-[8px] font-black text-cyan-500 uppercase tracking-widest block">Total LK Otomax</span>
                        <span class="text-xs font-extrabold text-cyan-600">Rp {{ number_format($totalLedgerOtomax, 0, ',', '.') }}</span>
                    </div>
                    <div class="bg-indigo-50 border border-indigo-100 px-3 py-1.5 rounded-2xl">
                        <span class="text-[8px] font-black text-indigo-500 uppercase tracking-widest block">Total LK Tarik Tunai</span>
                        <span class="text-xs font-extrabold text-indigo-600">Rp {{ number_format($totalLedgerTarikTunai, 0, ',', '.') }}</span>
                    </div>
                    <div class="bg-slate-100 border border-slate-200 px-3 py-1.5 rounded-2xl">
                        <span class="text-[8px] font-black text-slate-500 uppercase tracking-widest block">Total LK Lain</span>
                        <span class="text-xs font-extrabold text-slate-700">Rp {{ number_format($totalLedgerLain, 0, ',', '.') }}</span>
                    </div>
                    <div x-data="{ showModal: false }" class="relative">
                        <!-- Clickable Card -->
                        <div @click="showModal = true" wire:click="loadHistoryDetails" class="bg-blue-900 px-4 py-2.5 rounded-2xl text-white cursor-pointer relative overflow-hidden transition-all duration-300 hover:scale-[1.02] active:scale-[0.98] select-none flex flex-col justify-between h-full min-h-[55px]">
                            <div class="flex justify-between items-center">
                                <span class="text-[8px] font-black text-blue-200 uppercase tracking-widest block">Saldo Awal Kas</span>
                                <span class="text-[7px] font-black bg-blue-800 text-blue-200 px-1.5 py-0.5 rounded">Rincian</span>
                            </div>
                            <span class="text-sm font-black text-blue-100 mt-1">Rp {{ number_format($beginningBalance, 0, ',', '.') }}</span>
                        </div>

                        <!-- Modal Detail -->
                        <div x-show="showModal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-[100] flex items-center justify-center p-4" style="display: none;" @keydown.escape.window="showModal = false">
                            <div class="bg-white w-full max-w-2xl rounded-3xl border border-slate-100 overflow-hidden shadow-2xl flex flex-col max-h-[85vh]" @click.away="showModal = false">
                                <!-- Modal Header -->
                                <div class="p-5 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-xs font-black text-slate-950 font-sans text-[13px]">Rincian Transaksi Saldo Awal Kas</h3>
                                        <p class="text-[10px] text-slate-400 font-bold mt-1">Akumulasi seluruh transaksi historis di database sebelum tanggal {{ $startDateStr }}</p>
                                    </div>
                                    <button @click="showModal = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold cursor-pointer">&times;</button>
                                </div>

                                <!-- Modal Content -->
                                <div class="p-5 overflow-y-auto space-y-5 text-xs text-slate-700">
                                    <div wire:loading wire:target="loadHistoryDetails" class="py-12 text-center w-full">
                                        <div class="inline-block animate-spin rounded-full h-8 w-8 border-4 border-blue-900 border-t-transparent mb-2"></div>
                                        <p class="text-slate-400 font-bold">Memuat Rincian Data Historis...</p>
                                    </div>

                                    <div wire:loading.remove wire:target="loadHistoryDetails" class="space-y-5">
                                        <!-- Summary Table -->
                                        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200/50">
                                            <h4 class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">Ikhtisar Akumulasi Saldo Awal</h4>
                                        <div class="space-y-1.5 font-bold">
                                            <div class="flex justify-between">
                                                <span class="text-slate-500">Total Laba Penjualan Historis</span>
                                                <span class="text-emerald-600 font-extrabold">+Rp {{ number_format($histInflow, 0, ',', '.') }}</span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-slate-500">Total Beban Operasional Historis</span>
                                                <span class="text-rose-600 font-extrabold">-Rp {{ number_format($histExpenses, 0, ',', '.') }}</span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-slate-500">Total Payroll Gaji Karyawan Historis</span>
                                                <span class="text-rose-600 font-extrabold">-Rp {{ number_format($histPayroll, 0, ',', '.') }}</span>
                                            </div>
                                            <div class="flex justify-between border-t border-slate-200 pt-2.5 font-black text-xs text-slate-900 mt-2">
                                                <span>Total Saldo Awal Hasil Perhitungan</span>
                                                <span class="text-blue-600 text-sm">Rp {{ number_format($beginningBalance, 0, ',', '.') }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 1. Laba Penjualan Breakdown -->
                                    <div>
                                        <h4 class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">1. Laba Penjualan Harian (Sebelum {{ $startDateStr }}) - <span class="text-blue-500 font-bold">Maks 50 Terbaru</span></h4>
                                        <div class="overflow-x-auto border border-slate-100 rounded-2xl">
                                            <table class="w-full text-[10px] border-collapse">
                                                <thead>
                                                    <tr class="bg-slate-50 text-slate-400 uppercase font-black border-b border-slate-100">
                                                        <th class="py-2 px-3 text-left">Tanggal</th>
                                                        <th class="py-2 px-3 text-left">Cabang/Outlet</th>
                                                        <th class="py-2 px-2 text-right">Otomax</th>
                                                        <th class="py-2 px-2 text-right">IPOS</th>
                                                        <th class="py-2 px-2 text-right">Tarik Tunai</th>
                                                        <th class="py-2 px-2 text-right">Lain-Lain</th>
                                                        <th class="py-2 px-3 text-right">Total Laba</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-50 font-semibold text-slate-700">
                                                    @forelse($histInflowDetails as $histSale)
                                                        <tr class="hover:bg-slate-50/50">
                                                            <td class="py-2 px-3">{{ \Carbon\Carbon::parse($histSale['date'])->format('d M Y') }}</td>
                                                            <td class="py-2 px-3">
                                                                <div class="font-bold text-slate-800">{{ $histSale['outlet_name'] }}</div>
                                                                <div class="text-[8px] text-slate-400 font-mono mt-0.5 truncate max-w-[155px]" title="{{ $histSale['filenames'] }}">
                                                                    File: {{ $histSale['filenames'] }}
                                                                </div>
                                                            </td>
                                                            <td class="py-2 px-2 text-right text-cyan-600 font-bold">{{ $histSale['otomax'] > 0 ? 'Rp ' . number_format($histSale['otomax'], 0, ',', '.') : '-' }}</td>
                                                            <td class="py-2 px-2 text-right text-emerald-600 font-bold">{{ $histSale['ipos'] > 0 ? 'Rp ' . number_format($histSale['ipos'], 0, ',', '.') : '-' }}</td>
                                                            <td class="py-2 px-2 text-right text-indigo-600 font-bold">{{ $histSale['tarik_tunai'] > 0 ? 'Rp ' . number_format($histSale['tarik_tunai'], 0, ',', '.') : '-' }}</td>
                                                            <td class="py-2 px-2 text-right text-amber-600 font-bold">{{ $histSale['lain'] > 0 ? 'Rp ' . number_format($histSale['lain'], 0, ',', '.') : '-' }}</td>
                                                            <td class="py-2 px-3 text-right font-black text-slate-900">Rp {{ number_format($histSale['total'], 0, ',', '.') }}</td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="7" class="py-4 text-center text-slate-400 font-bold">Tidak ada data laba penjualan historis</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <!-- 2. Beban / Pengeluaran Breakdown -->
                                    <div>
                                        <h4 class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">2. Beban Operasional Toko (Sebelum {{ $startDateStr }}) - <span class="text-blue-500 font-bold">Maks 50 Terbaru</span></h4>
                                        <div class="overflow-x-auto border border-slate-100 rounded-2xl">
                                            <table class="w-full text-[10px] border-collapse">
                                                <thead>
                                                    <tr class="bg-slate-50 text-slate-400 uppercase font-black border-b border-slate-100">
                                                        <th class="py-2 px-3 text-left">Tanggal</th>
                                                        <th class="py-2 px-3 text-left">Cabang/Outlet</th>
                                                        <th class="py-2 px-3 text-left">Keterangan</th>
                                                        <th class="py-2 px-3 text-right">Nominal</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-50 font-semibold text-slate-700">
                                                    @forelse($histExpenseDetails as $histExp)
                                                        <tr class="hover:bg-slate-50/50">
                                                            <td class="py-2 px-3">{{ \Carbon\Carbon::parse($histExp['date'])->format('d M Y') }}</td>
                                                            <td class="py-2 px-3 font-bold text-slate-800">{{ $histExp['outlet_name'] }}</td>
                                                            <td class="py-2 px-3 truncate max-w-[200px]">{{ $histExp['notes'] }}</td>
                                                            <td class="py-2 px-3 text-right text-rose-600 font-bold">Rp {{ number_format($histExp['amount'], 0, ',', '.') }}</td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="4" class="py-4 text-center text-slate-400 font-bold">Tidak ada data beban operasional historis</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <!-- 3. Payroll Gaji Breakdown -->
                                    <div>
                                        <h4 class="text-[10px] font-black text-slate-400 uppercase tracking-wider mb-2">3. Pengeluaran Gaji / Payroll (Sebelum {{ $startDateStr }}) - <span class="text-blue-500 font-bold">Maks 50 Terbaru</span></h4>
                                        <div class="overflow-x-auto border border-slate-100 rounded-2xl">
                                            <table class="w-full text-[10px] border-collapse">
                                                <thead>
                                                    <tr class="bg-slate-50 text-slate-400 uppercase font-black border-b border-slate-100">
                                                        <th class="py-2 px-3 text-left">Bulan / Tahun</th>
                                                        <th class="py-2 px-3 text-left">Nama Karyawan</th>
                                                        <th class="py-2 px-3 text-right">Gaji Bersih (Net)</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-50 font-semibold text-slate-700">
                                                    @forelse($histPayrollDetails as $histPay)
                                                        <tr class="hover:bg-slate-50/50">
                                                            <td class="py-2 px-3">{{ \Carbon\Carbon::parse($histPay['date'])->format('F Y') }}</td>
                                                            <td class="py-2 px-3 font-bold text-slate-800">{{ $histPay['emp_name'] }}</td>
                                                            <td class="py-2 px-3 text-right text-rose-600 font-bold">Rp {{ number_format($histPay['net_pay'], 0, ',', '.') }}</td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="3" class="py-4 text-center text-slate-400 font-bold">Tidak ada data payroll gaji historis</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    </div>
                                </div>

                                <!-- Modal Footer -->
                                <div class="p-4 border-t border-slate-100 bg-slate-50 flex justify-end">
                                    <button @click="showModal = false" class="bg-slate-950 hover:bg-slate-900 text-white px-5 py-2 rounded-2xl font-black text-[10px] cursor-pointer shadow-sm">
                                        Tutup
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-slate-900 px-4 py-2 rounded-2xl text-white">
                        <span class="text-[8px] font-black text-slate-400 uppercase tracking-widest block">Saldo Akhir Kas</span>
                        <span class="text-sm font-black text-emerald-400">Rp {{ number_format($currentCashBalance, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
            
        <div class="overflow-x-auto max-h-[500px] overflow-y-auto">
            <table class="w-full text-left border-collapse table-fixed min-w-[1000px]">
                <colgroup>
                    <col class="w-[90px]">
                    <col class="w-[110px]">
                    <col class="w-[140px]">
                    <col class="w-[110px]">
                    <col class="w-[100px]">
                    <col class="w-[180px]">
                    <col class="w-[100px]">
                    <col class="w-[100px]">
                    <col class="w-[100px]">
                    <col class="w-[100px]">
                    <col class="w-[100px]">
                    <col class="w-[110px]">
                </colgroup>
                <thead>
                    <tr class="bg-slate-50/50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100 sticky top-0 z-10">
                        <th class="py-3 px-3">Tanggal</th>
                        <th class="py-3 px-3">No IPOS</th>
                        <th class="py-3 px-3 text-center">Pengukuhan (Alokasi)</th>
                        <th class="py-3 px-3">Merek & Jenis</th>
                        <th class="py-3 px-3">Kategori</th>
                        <th class="py-3 px-3">Keterangan</th>
                        <th class="py-3 px-3 text-right">Kas Keluar</th>
                        <th class="py-3 px-3 text-right">Laba IPOS</th>
                        <th class="py-3 px-3 text-right">Laba Otomax</th>
                        <th class="py-3 px-3 text-right">Laba Cashout</th>
                        <th class="py-3 px-3 text-right">Laba Lain</th>
                        <th class="py-3 px-3 text-right">Saldo Kas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-600">
                    @forelse($ledgerEntries as $entry)
                    <tr wire:key="ledger-{{ $entry['reference'] }}-{{ $entry['date'] }}" class="hover:bg-slate-50/50 transition-colors">
                        <td class="py-3 px-3 whitespace-nowrap">
                            @if($entry['sale_summary_id'] ?? null)
                                <span wire:click="openLedgerDetail({{ $entry['sale_summary_id'] }})" class="text-blue-600 font-bold underline underline-offset-2 hover:text-blue-800 transition-colors cursor-pointer">
                                    {{ \Carbon\Carbon::parse($entry['date'])->translatedFormat('d M Y') }}
                                </span>
                            @else
                                <span class="text-slate-400">
                                    {{ \Carbon\Carbon::parse($entry['date'])->translatedFormat('d M Y') }}
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-3 font-mono text-[10px] text-slate-500 break-all whitespace-normal">
                            {{ $entry['reference'] }}
                        </td>
                        <td class="py-3 px-3 text-slate-800 font-bold text-center whitespace-normal break-words leading-relaxed">
                            {{ $entry['allocation'] ?? '-' }}
                        </td>
                        <td class="py-3 px-3 text-slate-700 whitespace-normal break-words">
                            {{ $entry['brand_and_category'] ?? '-' }}
                        </td>
                            <td class="py-3 px-3">
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-bold bg-slate-100 text-slate-500 border border-slate-200 capitalize">
                                    {{ $entry['category'] }}
                                </span>
                            </td>
                            <td class="py-3 px-3 whitespace-normal break-words leading-relaxed text-slate-700">
                                {{ $entry['description'] }}
                            </td>
                            <td class="py-3 px-3 text-right text-rose-500 font-bold whitespace-nowrap">
                                @if($entry['type'] === 'outflow')
                                    Rp {{ number_format($entry['amount'], 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right text-emerald-600 font-bold whitespace-nowrap">
                                @if($entry['type'] === 'inflow' && ($entry['ipos_amount'] ?? 0) > 0)
                                    Rp {{ number_format($entry['ipos_amount'], 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right text-cyan-600 font-bold whitespace-nowrap">
                                @if($entry['type'] === 'inflow' && ($entry['otomax_amount'] ?? 0) > 0)
                                    Rp {{ number_format($entry['otomax_amount'], 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right text-indigo-600 font-bold whitespace-nowrap">
                                @if($entry['type'] === 'inflow' && ($entry['tarik_tunai_amount'] ?? 0) > 0)
                                    Rp {{ number_format($entry['tarik_tunai_amount'], 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right text-slate-500 font-bold whitespace-nowrap">
                                @if($entry['type'] === 'inflow' && ($entry['lain_amount'] ?? 0) > 0)
                                    Rp {{ number_format($entry['lain_amount'], 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-3 px-3 text-right font-black text-slate-800 whitespace-nowrap">
                                Rp {{ number_format($entry['balance'], 0, ',', '.') }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="12" class="text-center py-12 bg-slate-50/30">
                                <p class="text-xs font-semibold text-slate-400">Tidak ada data transaksi Buku Besar ditemukan.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            <!-- Ledger Pagination -->
            @if($ledgerEntriesCount > 0)
            <div class="px-6 py-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4 bg-white">
                <div class="flex items-center gap-4">
                    <div class="text-[11px] text-slate-500 font-semibold">
                        Menampilkan {{ (($ledgerPage - 1) * $ledgerPerPage) + 1 }} - {{ min($ledgerPage * $ledgerPerPage, $ledgerEntriesCount) }} dari {{ $ledgerEntriesCount }} transaksi
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-slate-400 font-bold text-[10px] uppercase">Limit:</span>
                        <select wire:model.live="ledgerPerPage" class="bg-slate-50 border border-slate-200 px-2 py-1 rounded-xl text-xs font-bold text-slate-700 outline-none cursor-pointer">
                            <option value="100">100</option>
                            <option value="200">200</option>
                            <option value="500">500</option>
                            <option value="1000">1000</option>
                        </select>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button 
                        wire:click="setLedgerPage(1)" 
                        @if($ledgerPage <= 1) disabled @endif
                        class="px-2.5 py-1.5 rounded-xl border border-slate-200 text-[10px] font-bold text-slate-600 hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                    >
                        &laquo; Pertama
                    </button>
                    <button 
                        wire:click="setLedgerPage({{ $ledgerPage - 1 }})" 
                        @if($ledgerPage <= 1) disabled @endif
                        class="px-3 py-1.5 rounded-xl border border-slate-200 text-[10px] font-bold text-slate-600 hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                    >
                        Sebelumnya
                    </button>
                    <span class="text-[10px] font-bold text-slate-500 px-2">Halaman {{ $ledgerPage }} dari {{ ceil($ledgerEntriesCount / $ledgerPerPage) }}</span>
                    <button 
                        wire:click="setLedgerPage({{ $ledgerPage + 1 }})" 
                        @if($ledgerPage * $ledgerPerPage >= $ledgerEntriesCount) disabled @endif
                        class="px-3 py-1.5 rounded-xl border border-slate-200 text-[10px] font-bold text-slate-600 hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                    >
                        Selanjutnya
                    </button>
                    <button 
                        wire:click="setLedgerPage({{ ceil($ledgerEntriesCount / $ledgerPerPage) }})" 
                        @if($ledgerPage * $ledgerPerPage >= $ledgerEntriesCount) disabled @endif
                        class="px-2.5 py-1.5 rounded-xl border border-slate-200 text-[10px] font-bold text-slate-600 hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                    >
                        Terakhir &raquo;
                    </button>
                </div>
            </div>
            @endif
        </div>
    </div>
    @endif
    {{-- ===== MODAL DETAIL LEDGER ENTRY ===== --}}
    @if($showLedgerDetailModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm" wire:click.self="$set('showLedgerDetailModal', false)">
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-3xl max-h-[88vh] overflow-hidden flex flex-col">
            {{-- Header --}}
            <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-5 flex items-start justify-between flex-shrink-0">
                <div>
                    <p class="text-[10px] text-blue-200 font-bold uppercase tracking-widest mb-1">Detail Transaksi Omset</p>
                    <h2 class="text-base font-black text-white">{{ \Carbon\Carbon::parse($ledgerDetailData['date'] ?? '')->translatedFormat('d F Y') }}</h2>
                    <p class="text-xs text-blue-100 font-semibold mt-1">
                        Outlet: <span class="font-black text-white">{{ $ledgerDetailData['outlet_name'] ?? '-' }}</span>
                        &nbsp;·&nbsp; Kode: <span class="font-mono text-blue-200">{{ $ledgerDetailData['outlet_code'] ?? '-' }}</span>
                        &nbsp;·&nbsp; Petugas: <span class="font-black text-white">{{ $ledgerDetailData['sales_name'] ?? '-' }}</span>
                    </p>
                </div>
                <button wire:click="$set('showLedgerDetailModal', false)" class="bg-white/20 hover:bg-white/30 text-white rounded-xl p-2 transition-all cursor-pointer ml-4 flex-shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            {{-- Summary bar --}}
            <div class="bg-slate-50 px-6 py-3 border-b border-slate-100 flex gap-6 flex-shrink-0">
                <div>
                    <p class="text-[9px] font-black uppercase tracking-widest text-slate-400">Total Omset</p>
                    <p class="text-slate-800 text-sm font-black">Rp {{ number_format($ledgerDetailData['total_amount'] ?? 0, 0, ',', '.') }}</p>
                </div>
                <div>
                    <p class="text-[9px] font-black uppercase tracking-widest text-slate-400">Total Laba</p>
                    <p class="text-emerald-600 text-sm font-black">Rp {{ number_format($ledgerDetailData['total_laba'] ?? 0, 0, ',', '.') }}</p>
                </div>
            </div>
            {{-- Body --}}
            <div class="overflow-y-auto flex-1 p-6 space-y-5">
                @if(!empty($ledgerDetailData['has_items']) && $ledgerDetailData['has_items'])
                    @foreach($ledgerDetailData['grouped'] as $typeLabel => $group)
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-[10px] font-black uppercase tracking-widest
                                {{ $typeLabel === 'IPOS' ? 'text-emerald-600' : ($typeLabel === 'Otomax' ? 'text-cyan-600' : ($typeLabel === 'Tarik Tunai' ? 'text-indigo-600' : 'text-amber-600')) }}">
                                ▸ {{ $typeLabel }}
                            </span>
                            <div class="text-[10px] font-black">
                                <span class="text-slate-500">Omset: Rp {{ number_format($group['total_omset'], 0, ',', '.') }}</span>
                                &nbsp;·&nbsp;
                                <span class="text-emerald-600">Laba: Rp {{ number_format($group['total_laba'], 0, ',', '.') }}</span>
                            </div>
                        </div>
                        <div class="overflow-x-auto border border-slate-100 rounded-2xl">
                            <table class="w-full text-[10px]">
                                <thead>
                                    <tr class="bg-slate-50 text-slate-400 font-black uppercase border-b border-slate-100">
                                        <th class="py-2 px-3 text-left">Produk / Keterangan</th>
                                        <th class="py-2 px-2 text-right">Qty</th>
                                        <th class="py-2 px-3 text-right">Omset</th>
                                        <th class="py-2 px-3 text-right">Laba</th>
                                        <th class="py-2 px-3 text-left">File Sumber</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50 font-semibold text-slate-700">
                                    @foreach($group['items'] as $item)
                                    <tr class="hover:bg-slate-50/50">
                                        <td class="py-2 px-3">
                                            <div class="font-bold text-slate-800">{{ $item['product_name'] ?? '-' }}</div>
                                            <div class="text-[8px] text-slate-400 font-mono">{{ $item['sales_code'] ?? '' }}</div>
                                        </td>
                                        <td class="py-2 px-2 text-right text-slate-500">{{ $item['qty'] ?? '-' }}</td>
                                        <td class="py-2 px-3 text-right font-bold text-slate-800">{{ ($item['omset'] ?? 0) > 0 ? 'Rp ' . number_format($item['omset'], 0, ',', '.') : '-' }}</td>
                                        <td class="py-2 px-3 text-right font-bold text-emerald-600">{{ ($item['laba'] ?? 0) > 0 ? 'Rp ' . number_format($item['laba'], 0, ',', '.') : '-' }}</td>
                                        <td class="py-2 px-3 text-[8px] text-slate-400 font-mono truncate max-w-[100px]" title="{{ $item['filename'] ?? '' }}">{{ basename($item['filename'] ?? '-') }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endforeach
                @else
                    <div class="text-center py-10">
                        <div class="w-12 h-12 bg-amber-50 rounded-2xl flex items-center justify-center mx-auto mb-3">
                            <svg class="w-6 h-6 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <p class="text-xs font-bold text-slate-500">Detail produk tidak ditemukan di DailySalesItems.</p>
                        <p class="text-[10px] text-slate-400 mt-1">Data ini bersumber dari SalesSummary – kemungkinan file harian belum di-upload untuk tanggal ini.</p>
                        <div class="mt-4 bg-slate-50 rounded-2xl p-4 text-left text-[10px] space-y-1.5">
                            <div class="flex justify-between"><span class="text-slate-400 font-bold">Total Omset</span><span class="font-black text-slate-800">Rp {{ number_format($ledgerDetailData['total_amount'] ?? 0, 0, ',', '.') }}</span></div>
                            <div class="flex justify-between"><span class="text-slate-400 font-bold">Total Laba</span><span class="font-black text-emerald-600">Rp {{ number_format($ledgerDetailData['total_laba'] ?? 0, 0, ',', '.') }}</span></div>
                            <div class="flex justify-between"><span class="text-slate-400 font-bold">Outlet</span><span class="font-black text-slate-700">{{ $ledgerDetailData['outlet_code'] ?? '-' }} – {{ $ledgerDetailData['outlet_name'] ?? '-' }}</span></div>
                            <div class="flex justify-between"><span class="text-slate-400 font-bold">Petugas</span><span class="font-black text-slate-700">{{ $ledgerDetailData['sales_name'] ?? '-' }}</span></div>
                        </div>
                    </div>
                @endif
            </div>
            {{-- Footer --}}
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex justify-end flex-shrink-0">
                <button wire:click="$set('showLedgerDetailModal', false)" class="bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 px-5 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>
    @endif

    <!-- 4. TAB: LAPORAN LABA RUGI (P&L) -->
    @if($activeTab === 'pl_statement')
    <div class="space-y-6">
        @include('livewire.owner.financial.profit-loss-table')
    </div>
    @endif

    <!-- 5. TAB: LAPORAN ARUS KAS (Cash Flow) -->
    @if($activeTab === 'cash_flow')
    <div class="space-y-6">
        <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 p-8 max-w-3xl mx-auto">
            <div class="text-center pb-6 border-b border-slate-100">
                <h3 class="text-lg font-black text-slate-800 tracking-tight">LAPORAN ARUS KAS</h3>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-widest mt-1">PT MITRA SUBUR BERKAH</p>
                <p class="text-[10px] font-semibold text-slate-400 mt-1">
                    Metode Langsung (Direct Method) - Periode: 
                    @if($period === 'date')
                        {{ \Carbon\Carbon::parse($filterFromDate)->translatedFormat('d F Y') }} s.d {{ \Carbon\Carbon::parse($filterToDate)->translatedFormat('d F Y') }}
                    @elseif($period === 'monthly')
                        {{ \Carbon\Carbon::create(null, (int)$filterFromMonth)->translatedFormat('F') }} s.d {{ \Carbon\Carbon::create(null, (int)$filterToMonth)->translatedFormat('F') }} {{ $year }}
                    @elseif($period === 'yearly')
                        Tahun {{ $filterFromYear }} - {{ $filterToYear }}
                    @else
                        Semua Waktu
                    @endif
                </p>
            </div>

            <div class="mt-6 space-y-6 text-xs text-slate-600 font-semibold">
                <!-- 1. Operating Activities -->
                <div class="space-y-2">
                    <div class="flex justify-between border-b border-slate-100 pb-1 text-slate-800 font-black uppercase tracking-wider">
                        <span>1. ALIRAN KAS MASUK & KELUAR</span>
                        <span></span>
                    </div>
                    <div class="flex justify-between pl-4">
                        <span>Penerimaan Kas dari Pelanggan (Omzet)</span>
                        <span class="text-emerald-600 font-bold">+Rp {{ number_format($totalRevenue, 2, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between pl-4">
                        <span>Pembayaran Kas untuk Belanja Operasional</span>
                        <span class="text-rose-500 font-bold">-Rp {{ number_format($totalExpenses, 2, ',', '.') }}</span>
                    </div>
                    
                    @php
                        $netCashFlowOps = $totalRevenue - $totalExpenses;
                    @endphp
                    <div class="flex justify-between pl-4 font-black text-slate-800 bg-slate-50/50 p-2 rounded-xl">
                        <span>KAS BERSIH AKTIVITAS OPERASIONAL</span>
                        <span class="{{ $netCashFlowOps >= 0 ? 'text-emerald-600' : 'text-rose-500' }}">
                            Rp {{ number_format($netCashFlowOps, 2, ',', '.') }}
                        </span>
                    </div>
                </div>

                <!-- 2. Reconcile Cash Balances -->
                <div class="space-y-2 pt-4 border-t border-slate-100">
                    <div class="flex justify-between">
                        <span>Saldo Awal Kas</span>
                        <span class="text-slate-800 font-bold">Rp {{ number_format($beginningBalance, 2, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Kenaikan / Penurunan Kas Bersih</span>
                        <span class="{{ $netCashFlowOps >= 0 ? 'text-emerald-600' : 'text-rose-500' }} font-bold">
                            {{ $netCashFlowOps >= 0 ? '+' : '' }}Rp {{ number_format($netCashFlowOps, 2, ',', '.') }}
                        </span>
                    </div>
                    
                    @php
                        $endingCash = $beginningBalance + $netCashFlowOps;
                    @endphp
                    <div class="flex justify-between border-t-2 border-double border-slate-800 py-4 text-white font-black text-sm uppercase tracking-wider bg-slate-900 px-4 rounded-2xl shadow-sm mt-3">
                        <span>SALDO AKHIR KAS (ENDING CASH BALANCE)</span>
                        <span class="text-emerald-400">Rp {{ number_format($endingCash, 2, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- DETAIL METRICS MODAL -->
    @if($showModalType)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/40 backdrop-blur-md">
        <div class="bg-white w-full max-w-4xl rounded-3xl shadow-2xl border border-slate-100 overflow-hidden flex flex-col max-h-[90vh]">
            
            <!-- Modal Header -->
            <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                <div>
                    <h3 class="text-base font-black text-slate-800 tracking-tight">
                        @if($showModalType === 'revenue')
                            Rincian Laba Kotor
                        @elseif($showModalType === 'payroll')
                            Rincian Beban Gaji (Payroll)
                        @elseif($showModalType === 'expense')
                            Rincian Beban Operasional
                        @elseif($showModalType === 'net_profit')
                            Rincian Laba Bersih Per Outlet (P&L)
                        @endif
                    </h3>
                    <p class="text-[10px] text-slate-400 font-bold mt-0.5">
                        Periode: 
                        @if($period === 'date')
                            {{ \Carbon\Carbon::parse($selectedDate)->translatedFormat('d F Y') }}
                        @elseif($period === 'monthly')
                            {{ \Carbon\Carbon::create()->month((int)$month)->translatedFormat('F') . ' ' . $year }}
                        @elseif($period === 'yearly')
                            Tahun {{ $year }}
                        @else
                            Semua Waktu
                        @endif
                    </p>
                </div>
                <button wire:click="closeModal" class="bg-transparent border-none text-slate-400 hover:text-slate-800 cursor-pointer p-1.5 rounded-full hover:bg-slate-100 transition-colors outline-none">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            @if($showModalType !== 'revenue')
            <!-- Modal Search & Filters -->
            <div class="p-4 bg-slate-50 border-b border-slate-100 flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <input type="text" 
                           wire:model.live.debounce.250ms="modalSearch" 
                           placeholder="Cari..." 
                           class="w-full text-xs font-semibold text-slate-600 border border-slate-200 rounded-xl pl-9 pr-3 py-2 outline-none focus:border-blue-500 bg-white">
                    <div class="absolute left-3 top-2.5 text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                </div>
                @if($showModalType === 'net_profit' || $showModalType === 'payroll')
                <div class="w-full sm:w-64">
                    <select wire:model.live="modalOutletId" class="w-full text-xs font-bold text-slate-600 border border-slate-200 rounded-xl px-3 py-2 outline-none focus:border-blue-500 bg-white cursor-pointer">
                        <option value="">Semua Outlet</option>
                        @foreach($outletsDropdown as $out)
                            <option value="{{ $out->id }}">{{ $out->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
            </div>
            @endif

            <!-- Modal Body -->
            <div class="overflow-y-auto flex-1 p-5 bg-slate-50">
                @if($showModalType === 'revenue')
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <!-- Card 1: IPOS -->
                        <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/30 flex flex-col justify-between hover:shadow-md hover:border-slate-200/50 hover:scale-[1.02] transition-all duration-300">
                            <div class="flex justify-between items-start">
                                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Laba Kotor IPOS</span>
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-emerald-50 text-emerald-600 border border-emerald-100">
                                    Omset
                                </span>
                            </div>
                            <div class="mt-4">
                                <span class="text-xl font-black text-slate-800 tracking-tight">Rp {{ number_format($omsetIpos, 0, ',', '.') }}</span>
                                <span class="text-[9px] text-slate-400 font-bold block mt-1">Omset, Bukan "Laba"</span>
                            </div>
                        </div>

                        <!-- Card 2: Otomax -->
                        <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/30 flex flex-col justify-between hover:shadow-md hover:border-slate-200/50 hover:scale-[1.02] transition-all duration-300">
                            <div class="flex justify-between items-start">
                                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Laba Kotor Otomax</span>
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-cyan-50 text-cyan-600 border border-cyan-100">
                                    Omset
                                </span>
                            </div>
                            <div class="mt-4">
                                <span class="text-xl font-black text-slate-800 tracking-tight">Rp {{ number_format($omsetOtomax, 0, ',', '.') }}</span>
                                <span class="text-[9px] text-slate-400 font-bold block mt-1">Omset, Bukan "Laba"</span>
                            </div>
                        </div>

                        <!-- Card 3: Tarik Tunai -->
                        <div class="bg-white p-6 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/30 flex flex-col justify-between hover:shadow-md hover:border-slate-200/50 hover:scale-[1.02] transition-all duration-300">
                            <div class="flex justify-between items-start">
                               <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Laba Kotor Tarik Tunai</span>
                                <span class="px-2 py-0.5 rounded-full text-[9px] font-black bg-indigo-50 text-indigo-600 border border-indigo-100">
                                    Omset
                                </span>
                            </div>
                            <div class="mt-4">
                                <span class="text-xl font-black text-slate-800 tracking-tight">Rp {{ number_format($omsetTarikTunai, 0, ',', '.') }}</span>
                                <span class="text-[9px] text-slate-400 font-bold block mt-1">Omset, Bukan "Laba"</span>
                            </div>
                        </div>
                    </div>

                @elseif($showModalType === 'payroll')
                    @php $payDetails = $this->modalPayrollDetails; @endphp
                    <div class="bg-white rounded-2xl border border-slate-200/60 overflow-hidden shadow-sm">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                                    <th class="py-3 px-4">Tanggal</th>
                                    <th class="py-3 px-4">Karyawan</th>
                                    <th class="py-3 px-4">Jabatan</th>
                                    <th class="py-3 px-4 text-right">Gaji Bersih</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-600">
                                @forelse($payDetails as $pay)
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="py-3 px-4 text-slate-400 whitespace-nowrap">
                                        {{ $pay->created_at ? \Carbon\Carbon::parse($pay->created_at)->translatedFormat('d M Y') : $pay->month . '/' . $pay->year }}
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-800">{{ $pay->employee->user->name ?? 'Unknown' }}</div>
                                        <div class="text-[9px] text-slate-400 font-mono">{{ $pay->employee->employee_code ?? '-' }}</div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider">{{ $pay->employee->position->title ?? '-' }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-right font-black text-blue-600 font-mono">
                                        Rp {{ number_format($pay->net_pay, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="py-12 text-center text-slate-400 font-bold">
                                        Tidak ada data gaji pada kriteria ini.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($payDetails && $payDetails->hasPages())
                        <div class="mt-4">
                            {{ $payDetails->links(data: ['scrollTo' => false]) }}
                        </div>
                    @endif

                @elseif($showModalType === 'expense')
                    @php $expDetails = $this->modalExpenseDetails; @endphp
                    <div class="bg-white rounded-2xl border border-slate-200/60 overflow-hidden shadow-sm">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                                    <th class="py-3 px-4">Tanggal</th>
                                    <th class="py-3 px-4">Outlet</th>
                                    <th class="py-3 px-4">Kategori</th>
                                    <th class="py-3 px-4">Deskripsi</th>
                                    <th class="py-3 px-4 text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-600">
                                @forelse($expDetails as $exp)
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="py-3 px-4 text-slate-400 whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($exp->date)->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="bg-blue-50 text-blue-600 px-2 py-0.5 rounded text-[9px] font-black font-mono">{{ $exp->outlet->code ?? '-' }}</span>
                                        <span class="ml-1 text-slate-800 font-bold">{{ $exp->outlet->name ?? 'Unknown Outlet' }}</span>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="bg-slate-100 text-slate-600 px-2 py-0.5 rounded text-[9px] font-bold uppercase tracking-wider">{{ str_replace('_', ' ', $exp->category_id) }}</span>
                                    </td>
                                    <td class="py-3 px-4 truncate max-w-[200px]" title="{{ $exp->description }}">
                                        {{ $exp->description }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-black text-rose-500 font-mono">
                                        Rp {{ number_format($exp->amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-slate-400 font-bold">
                                        Tidak ada data pengeluaran operasional.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($expDetails && $expDetails->hasPages())
                        <div class="mt-4">
                            {{ $expDetails->links(data: ['scrollTo' => false]) }}
                        </div>
                    @endif

                @elseif($showModalType === 'net_profit')
                    @php $npDetails = $this->modalNetProfitDetails; @endphp
                    <div class="bg-white rounded-2xl border border-slate-200/60 overflow-hidden shadow-sm">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                                    <th class="py-3 px-4">Outlet</th>
                                    <th class="py-3 px-4 text-right">Omzet</th>
                                    <th class="py-3 px-4 text-right">Beban Gaji</th>
                                    <th class="py-3 px-4 text-right">Beban Ops</th>
                                    <th class="py-3 px-4 text-right">Laba Bersih</th>
                                    <th class="py-3 px-4 text-right">Margin Bersih</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-600">
                                @forelse($npDetails as $row)
                                <tr class="hover:bg-slate-50/50 transition-colors">
                                    <td class="py-3.5 px-4">
                                        <span class="bg-blue-50 text-blue-600 px-2 py-0.5 rounded text-[9px] font-black font-mono">{{ $row->code }}</span>
                                        <span class="ml-1 text-slate-800 font-black">{{ $row->name }}</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-bold text-slate-500 font-mono">
                                        Rp {{ number_format($row->total_revenue, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-bold text-blue-500 font-mono">
                                        Rp {{ number_format($row->payroll_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-bold text-rose-500 font-mono">
                                        Rp {{ number_format($row->operating_expenses, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-black {{ $row->net_profit >= 0 ? 'text-emerald-600' : 'text-rose-500' }} font-mono">
                                        Rp {{ number_format($row->net_profit, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-black {{ $row->net_margin >= 20 ? 'bg-emerald-50 text-emerald-600 border border-emerald-100' : ($row->net_margin >= 10 ? 'bg-blue-50 text-blue-600 border border-blue-100' : 'bg-rose-50 text-rose-600 border border-rose-100') }}">
                                            {{ $row->net_margin }}%
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="py-12 text-center text-slate-400 font-bold">
                                        Tidak ada data Laba Bersih.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($npDetails && $npDetails->hasPages())
                        <div class="mt-4">
                            {{ $npDetails->links(data: ['scrollTo' => false]) }}
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
    @endif

    <!-- PREVIEW IMAGE MODAL -->
    <div x-show="previewImage" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-[99] flex items-center justify-center p-4" x-cloak>
        <div class="absolute inset-0" @click="previewImage = null"></div>
        <div class="relative bg-white p-3 rounded-3xl max-w-lg w-full shadow-2xl border border-slate-100 overflow-hidden transform transition-all z-10">
            <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-100">
                <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest">Bukti Nota Transaksi</span>
                <button type="button" @click="previewImage = null" class="p-1 hover:bg-slate-100 text-slate-400 hover:text-slate-600 rounded-lg transition-colors cursor-pointer outline-none">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="overflow-hidden rounded-2xl bg-slate-50 max-h-[70vh] flex items-center justify-center">
                <img :src="previewImage" class="max-w-full max-h-[60vh] object-contain" alt="Bukti Nota">
            </div>
        </div>
    </div>

    {{-- Modal Setting Akses Dinamis (Hanya untuk Owner) --}}
    @if($isSettingModalOpen)
    <div class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl w-full max-w-[700px] max-h-[88vh] overflow-hidden flex flex-col shadow-2xl" x-data="{ activeTabSetting: 'dept' }">
            <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-white flex-shrink-0">
                <div>
                    <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                        ⚙️ Pengaturan Akses Kontekstual Halaman Finansial
                    </h3>
                    <p class="text-[11px] text-slate-400 mt-1 font-semibold">Tentukan hak akses dan tindakan secara presisi berdasarkan kelompok Departemen atau tingkat Jabatan spesifik.</p>
                </div>
                <button wire:click="$set('isSettingModalOpen', false)" class="text-slate-400 hover:text-slate-600 font-bold bg-transparent border-none text-lg cursor-pointer">✕</button>
            </div>

            {{-- Tab Switcher --}}
            <div class="flex border-b border-slate-100 bg-slate-50/50 p-2 gap-2 flex-shrink-0">
                <button @click="activeTabSetting = 'dept'" :class="activeTabSetting === 'dept' ? 'bg-white text-blue-600 shadow-sm border border-slate-200/40' : 'text-slate-500 hover:text-slate-700'" class="flex-1 py-2 rounded-xl text-xs font-black transition-all cursor-pointer border border-transparent">
                    🏢 Berdasarkan Departemen
                </button>
                <button @click="activeTabSetting = 'pos'" :class="activeTabSetting === 'pos' ? 'bg-white text-blue-600 shadow-sm border border-slate-200/40' : 'text-slate-500 hover:text-slate-700'" class="flex-1 py-2 rounded-xl text-xs font-black transition-all cursor-pointer border border-transparent">
                    💼 Berdasarkan Jabatan
                </button>
            </div>

            <div class="p-6 overflow-y-auto flex-1">
                {{-- TAB DEPARTEMEN --}}
                <div x-show="activeTabSetting === 'dept'">
                    <table class="w-full text-left border-collapse font-semibold text-xs text-slate-700">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-100 text-[10px] text-slate-400 uppercase tracking-wider">
                                <th class="py-2.5 px-3">Nama Departemen</th>
                                <th class="py-2.5 px-3 text-right">Tingkat Hak Akses Halaman</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($allRoles as $role)
                            <tr class="hover:bg-slate-50/40 transition-colors">
                                <td class="py-3.5 px-3 font-black text-slate-800">{{ $role }}</td>
                                <td class="py-3.5 px-3 text-right">
                                    <select wire:model="allowedRoles.{{ $role }}" 
                                            class="bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white px-3 py-1.5 rounded-xl text-xs font-semibold outline-none text-slate-800">
                                        <option value="none">Tidak Ada Akses (None)</option>
                                        <option value="view">Buka Halaman (View)</option>
                                        <option value="edit">Buka + Tambah + Edit (Edit)</option>
                                        <option value="full">Akses Penuh + Hapus (Full)</option>
                                    </select>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- TAB JABATAN --}}
                <div x-show="activeTabSetting === 'pos'">
                    <table class="w-full text-left border-collapse font-semibold text-xs text-slate-700">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-100 text-[10px] text-slate-400 uppercase tracking-wider">
                                <th class="py-2.5 px-3">Nama Jabatan</th>
                                <th class="py-2.5 px-3 text-right">Tingkat Hak Akses Halaman</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($allPositions as $pos)
                            <tr class="hover:bg-slate-50/40 transition-colors">
                                <td class="py-3.5 px-3">
                                    <div class="font-black text-slate-800">{{ $pos['title'] }}</div>
                                    <div class="text-[9px] text-slate-400 mt-0.5">{{ $pos['department']['name'] ?? 'Tanpa Departemen' }}</div>
                                </td>
                                <td class="py-3.5 px-3 text-right">
                                    <select wire:model="allowedPositions.{{ $pos['id'] }}" 
                                            class="bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white px-3 py-1.5 rounded-xl text-xs font-semibold outline-none text-slate-800">
                                        <option value="none">Tidak Ada Akses (None)</option>
                                        <option value="view">Buka Halaman (View)</option>
                                        <option value="edit">Buka + Tambah + Edit (Edit)</option>
                                        <option value="full">Akses Penuh + Hapus (Full)</option>
                                    </select>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="p-4 bg-slate-50 border-t border-slate-100 text-right flex justify-end gap-2 flex-shrink-0">
                <button wire:click="$set('isSettingModalOpen', false)" class="bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">Batal</button>
                <button wire:click="saveSettings" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-2.5 rounded-xl text-xs font-extrabold transition-all shadow-md cursor-pointer">Simpan Konfigurasi</button>
            </div>
        </div>
    </div>
    @endif

    <script>
        function printPl() {
            const card = document.getElementById('pl-statement-card');
            if (!card) return;
            
            let iframe = document.getElementById('print-iframe');
            if (!iframe) {
                iframe = document.createElement('iframe');
                iframe.id = 'print-iframe';
                iframe.style.position = 'absolute';
                iframe.style.width = '0px';
                iframe.style.height = '0px';
                iframe.style.border = 'none';
                document.body.appendChild(iframe);
            }
            
            const doc = iframe.contentWindow.document;
            doc.open();
            doc.write('<html><head><title>Laporan Laba Rugi</title>');
            doc.write('<link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">');
            doc.write('<style>');
            doc.write('@media print { body { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }');
            doc.write('body { font-family: ui-sans-serif, system-ui, sans-serif; padding: 2rem; background-color: white !important; color: black !important; }');
            doc.write('</style>');
            doc.write('</head><body>');
            doc.write('<div class="max-w-3xl mx-auto">');
            doc.write(card.innerHTML);
            doc.write('</div>');
            doc.write('</body></html>');
            doc.close();
            
            setTimeout(() => {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            }, 600);
        }
    </script>
</div>
