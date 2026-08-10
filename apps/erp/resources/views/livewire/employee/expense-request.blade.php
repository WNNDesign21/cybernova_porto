<div class="max-w-3xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Permohonan Beban Operasional</h1>
            <p class="text-sm font-semibold text-slate-500 mt-2">Ajukan pengembalian biaya atau kebutuhan kas operasional baru.</p>
        </div>
        <div>
            @if($pendingRevisions && $pendingRevisions->isNotEmpty())
            <button type="button" wire:click="$set('showHistoryModal', true)"
                    class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-red-50 hover:bg-red-100 border-2 border-red-500 text-red-700 font-black text-sm transition-all shadow-md shadow-red-500/10 cursor-pointer animate-bounce">
                <span class="inline-block animate-ping rounded-full h-2 w-2 bg-red-600"></span>
                <span>🚨 Ada {{ $pendingRevisions->count() }} Revisi!</span>
            </button>
            @else
            <button type="button" wire:click="$set('showHistoryModal', true)"
                    class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl bg-white border border-slate-200 hover:border-blue-500 hover:bg-blue-50/10 text-slate-700 hover:text-blue-600 font-bold text-sm transition-all shadow-sm shadow-slate-100/50 cursor-pointer">
                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                <span>Riwayat Pengajuan</span>
            </button>
            @endif
        </div>
    </div>

    <!-- Tab Switcher -->
    <div class="flex gap-1.5 bg-slate-100 p-1.5 rounded-2xl border border-slate-200/50 mb-6 max-w-sm">
        <button type="button" wire:click="$set('activeTab', 'form')"
                class="flex-1 py-2.5 px-4 rounded-xl text-xs font-black transition-all cursor-pointer text-center {{ $activeTab === 'form' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
            📝 Ajukan Beban
        </button>
        <button type="button" wire:click="$set('activeTab', 'dashboard')"
                class="flex-1 py-2.5 px-4 rounded-xl text-xs font-black transition-all cursor-pointer text-center {{ $activeTab === 'dashboard' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
            📊 Dashboard Beban
        </button>
    </div>

    <!-- Alert Messages -->
    @if (session()->has('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 p-4 rounded-2xl mb-6 font-bold text-sm flex items-center gap-3 shadow-sm">
            <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if (session()->has('error'))
        <div class="bg-red-50 border border-red-200 text-red-700 p-4 rounded-2xl mb-6 font-bold text-sm flex items-center gap-3 shadow-sm">
            <svg class="w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($activeTab === 'dashboard')
        <!-- KONTEN DASHBOARD BEBAN KARYAWAN -->
        @php $dashData = $this->getDashboardData(); @endphp
        <div class="space-y-6">
            <!-- Filter Bar Card -->
            <div class="bg-white border border-slate-200/60 rounded-3xl p-5 shadow-sm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h3 class="text-xs font-black text-slate-800 uppercase tracking-widest">Filter Periode Dashboard</h3>
                        <p class="text-[10px] font-bold text-slate-400 mt-0.5">Tampilkan visualisasi statistik beban sesuai rentang periode.</p>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <select wire:model.live="dashPeriodMode" class="bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none cursor-pointer">
                            <option value="all">Semua Waktu</option>
                            <option value="month">Bulanan</option>
                            <option value="year">Tahunan</option>
                            <option value="custom">Rentang Tanggal</option>
                        </select>
                    </div>
                </div>

                @if($dashPeriodMode !== 'all')
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-4 border-t border-slate-100 items-end">
                    @if($dashPeriodMode === 'month')
                        <div>
                            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1">Pilih Bulan</label>
                            <select wire:model.live="dashMonth" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none cursor-pointer">
                                @for($m=1; $m<=12; $m++)
                                    <option value="{{ $m }}">{{ \Carbon\Carbon::create(null, $m)->translatedFormat('F') }}</option>
                                @endfor
                            </select>
                        </div>
                        <div>
                            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1">Pilih Tahun</label>
                            <select wire:model.live="dashYear" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none cursor-pointer">
                                @for($y=now()->year-2; $y<=now()->year+1; $y++)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                    @elseif($dashPeriodMode === 'year')
                        <div>
                            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1">Pilih Tahun</label>
                            <select wire:model.live="dashYear" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none cursor-pointer">
                                @for($y=now()->year-2; $y<=now()->year+1; $y++)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                    @elseif($dashPeriodMode === 'custom')
                        <div>
                            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1">Dari Tanggal</label>
                            <input type="date" wire:model.live="dashStartDate" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none">
                        </div>
                        <div>
                            <label class="block text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1">Sampai Tanggal</label>
                            <input type="date" wire:model.live="dashEndDate" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl text-xs font-bold text-slate-700 outline-none">
                        </div>
                    @endif
                    <div>
                        <button type="button" wire:click="$set('dashPeriodMode', 'all')" class="w-full py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-black transition-all cursor-pointer">
                            Reset Filter
                        </button>
                    </div>
                </div>
                @endif
            </div>

            <!-- Stats Grid (4 Cards) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Pending -->
                <div class="bg-amber-50/50 border border-amber-100 rounded-3xl p-5 shadow-sm space-y-2">
                    <span class="text-amber-500 text-xl block">🟡</span>
                    <div>
                        <div class="text-[9px] font-black text-amber-500 uppercase tracking-widest">Menunggu Approval</div>
                        <div class="text-sm font-black text-amber-900 mt-1">Rp {{ number_format($dashData['stats']['pending']['amount'], 0, ',', '.') }}</div>
                        <div class="text-[10px] font-bold text-amber-600/85 mt-0.5">{{ $dashData['stats']['pending']['count'] }} permohonan</div>
                    </div>
                </div>
                <!-- Proses -->
                <div class="bg-blue-50/50 border border-blue-100 rounded-3xl p-5 shadow-sm space-y-2">
                    <span class="text-blue-500 text-xl block">🔵</span>
                    <div>
                        <div class="text-[9px] font-black text-blue-500 uppercase tracking-widest">Sedang Diproses</div>
                        <div class="text-sm font-black text-blue-900 mt-1">Rp {{ number_format($dashData['stats']['proses']['amount'], 0, ',', '.') }}</div>
                        <div class="text-[10px] font-bold text-blue-600/85 mt-0.5">{{ $dashData['stats']['proses']['count'] }} permohonan</div>
                    </div>
                </div>
                <!-- Approved -->
                <div class="bg-emerald-50/50 border border-emerald-100 rounded-3xl p-5 shadow-sm space-y-2">
                    <span class="text-emerald-500 text-xl block">🟢</span>
                    <div>
                        <div class="text-[9px] font-black text-emerald-500 uppercase tracking-widest">Disetujui & Lunas</div>
                        <div class="text-sm font-black text-emerald-900 mt-1">Rp {{ number_format($dashData['stats']['approved']['amount'], 0, ',', '.') }}</div>
                        <div class="text-[10px] font-bold text-emerald-600/85 mt-0.5">{{ $dashData['stats']['approved']['count'] }} permohonan</div>
                    </div>
                </div>
                <!-- Rejected -->
                <div class="bg-red-50/50 border border-red-100 rounded-3xl p-5 shadow-sm space-y-2">
                    <span class="text-red-500 text-xl block">🔴</span>
                    <div>
                        <div class="text-[9px] font-black text-red-500 uppercase tracking-widest">Ditolak</div>
                        <div class="text-sm font-black text-red-900 mt-1">Rp {{ number_format($dashData['stats']['rejected']['amount'], 0, ',', '.') }}</div>
                        <div class="text-[10px] font-bold text-red-600/85 mt-0.5">{{ $dashData['stats']['rejected']['count'] }} permohonan</div>
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Status Chart -->
                <div class="bg-white border border-slate-100 rounded-3xl p-5 shadow-sm space-y-3">
                    <h4 class="text-xs font-black text-slate-800 uppercase tracking-wider">Persentase Status Permohonan</h4>
                    <div class="h-56 relative flex items-center justify-center">
                        @if($dashData['stats']['pending']['count'] === 0 && $dashData['stats']['proses']['count'] === 0 && $dashData['stats']['approved']['count'] === 0 && $dashData['stats']['rejected']['count'] === 0)
                            <div class="text-slate-400 text-xs font-bold">Tidak ada data untuk diagram</div>
                        @else
                            <canvas id="statusChart" class="max-w-full max-h-full"></canvas>
                        @endif
                    </div>
                </div>

                <!-- Monthly Amount Chart -->
                <div class="bg-white border border-slate-100 rounded-3xl p-5 shadow-sm space-y-3">
                    <h4 class="text-xs font-black text-slate-800 uppercase tracking-wider">Nominal Beban Bulanan (Rp)</h4>
                    <div class="h-56 relative flex items-center justify-center">
                        @if(empty($dashData['chart_monthly']))
                            <div class="text-slate-400 text-xs font-bold">Tidak ada riwayat nominal beban</div>
                        @else
                            <canvas id="monthlyChart" class="max-w-full max-h-full"></canvas>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Category Breakdown -->
            <div class="bg-white border border-slate-100 rounded-3xl p-5 shadow-sm space-y-4">
                <h4 class="text-xs font-black text-slate-800 uppercase tracking-wider">Rincian Per Kategori Beban</h4>
                <div class="divide-y divide-slate-100 max-h-60 overflow-y-auto pr-1">
                    @forelse($dashData['by_category'] as $cat)
                        <div class="py-3 flex items-center justify-between gap-4">
                            <div class="flex-1 space-y-1">
                                <div class="flex items-center justify-between text-xs font-black text-slate-800">
                                    <span>{{ $cat['name'] }}</span>
                                    <span>Rp {{ number_format($cat['amount'], 0, ',', '.') }} <span class="text-[10px] text-slate-400 font-bold">({{ $cat['count'] }}x)</span></span>
                                </div>
                                <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                                    <div class="bg-blue-500 h-full rounded-full" style="width: {{ $cat['percentage'] }}%"></div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-4 text-center text-slate-400 text-xs font-semibold">Tidak ada rincian kategori beban</div>
                    @endforelse
                </div>
            </div>

            <!-- 5 Recent List -->
            <div class="bg-white border border-slate-100 rounded-3xl p-5 shadow-sm space-y-4">
                <h4 class="text-xs font-black text-slate-800 uppercase tracking-wider">5 Pengajuan Terakhir</h4>
                <div class="divide-y divide-slate-100">
                    @forelse($dashData['recent'] as $rec)
                        <div class="py-3 flex items-center justify-between gap-3 text-xs font-bold">
                            <div class="space-y-0.5">
                                <div class="text-slate-800 font-black">{{ $rec->description }}</div>
                                <div class="text-[10px] text-slate-400 font-bold">
                                    {{ \Carbon\Carbon::parse($rec->date)->translatedFormat('d F Y') }} · {{ $rec->ipos_transaction_no }}
                                </div>
                            </div>
                            <div class="text-right space-y-1">
                                <div class="text-slate-800 font-black">Rp {{ number_format($rec->amount, 0, ',', '.') }}</div>
                                <div>
                                    @if($rec->status === 'pending')
                                        <span class="bg-amber-50 text-amber-700 border border-amber-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">Pending</span>
                                    @elseif($rec->status === 'pending_revision')
                                        <span class="bg-orange-50 text-orange-700 border border-orange-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">Revisi</span>
                                    @elseif($rec->status === 'manager_approved' || $rec->status === 'approved')
                                        <span class="bg-blue-50 text-blue-750 border border-blue-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">Proses</span>
                                    @elseif($rec->status === 'paid')
                                        <span class="bg-emerald-50 text-emerald-700 border border-emerald-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">Lunas</span>
                                    @elseif($rec->status === 'rejected')
                                        <span class="bg-red-50 text-red-700 border border-red-100 px-2 py-0.5 rounded-full text-[9px] font-black uppercase">Ditolak</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-4 text-center text-slate-400 text-xs font-semibold">Tidak ada riwayat pengajuan dalam periode ini</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Chart JS initialization script -->
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            document.addEventListener('livewire:init', () => {
                let statusCtx = document.getElementById('statusChart');
                let monthlyCtx = document.getElementById('monthlyChart');
                
                let statusChartInstance = null;
                let monthlyChartInstance = null;

                function renderCharts() {
                    const data = @json($dashData);

                    // 1. Status Donut Chart
                    if (statusCtx) {
                        if (statusChartInstance) statusChartInstance.destroy();
                        statusChartInstance = new Chart(statusCtx, {
                            type: 'doughnut',
                            data: {
                                labels: ['Pending', 'Proses', 'Disetujui', 'Ditolak'],
                                datasets: [{
                                    data: data.chart_status,
                                    backgroundColor: ['#f59e0b', '#3b82f6', '#10b981', '#ef4444'],
                                    borderWidth: 0
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: {
                                        position: 'bottom',
                                        labels: { boxWidth: 10, font: { weight: 'bold', size: 10 } }
                                    }
                                }
                            }
                        });
                    }

                    // 2. Monthly Bar Chart
                    if (monthlyCtx && data.chart_monthly && data.chart_monthly.length > 0) {
                        if (monthlyChartInstance) monthlyChartInstance.destroy();
                        monthlyChartInstance = new Chart(monthlyCtx, {
                            type: 'bar',
                            data: {
                                labels: data.chart_monthly.map(item => item.label),
                                datasets: [{
                                    label: 'Total Beban',
                                    data: data.chart_monthly.map(item => item.amount),
                                    backgroundColor: '#3b82f6',
                                    borderRadius: 8,
                                    maxBarThickness: 32
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: { display: false }
                                },
                                scales: {
                                    y: {
                                        grid: { color: '#f1f5f9' },
                                        ticks: { font: { weight: 'bold', size: 9 } }
                                    },
                                    x: {
                                        grid: { display: false },
                                        ticks: { font: { weight: 'bold', size: 9 } }
                                    }
                                }
                            }
                        });
                    }
                }

                // Render on start
                renderCharts();

                // Re-render when Livewire updates data
                Livewire.hook('commit', ({ component, succeed }) => {
                    succeed(() => {
                        setTimeout(() => {
                            renderCharts();
                        }, 50);
                    });
                });
            });
        </script>
    @else

        <!-- Form Card -->
        <div class="bg-white/80 backdrop-blur-xl border border-slate-100 rounded-3xl shadow-xl shadow-slate-100/40 p-6 sm:p-8" x-on:scroll-to-top.window="window.scrollTo({top: 0, behavior: 'smooth'})">
        @if($isEdit)
            @php $currentExpense = \App\Models\Expense::find($editingExpenseId); @endphp
            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 mb-6 flex items-start gap-3">
                <span class="text-amber-500 text-lg mt-0.5">⚠️</span>
                <div>
                    <h4 class="text-xs font-black text-amber-800 uppercase tracking-wider">Mode Revisi Aktif</h4>
                    <p class="text-[11px] font-bold text-amber-700 mt-0.5">Anda sedang merevisi pengajuan yang ditolak / di-rollback. Silakan perbaiki data yang salah lalu klik Kirim Ulang.</p>
                    @if($currentExpense && ($currentExpense->rollback_notes || $currentExpense->reject_notes))
                        <p class="text-[11px] font-black text-red-700 bg-red-50 border border-red-100 px-3 py-2 rounded-xl mt-2">
                            💬 Catatan Revisi: "{{ $currentExpense->rollback_notes ?? $currentExpense->reject_notes }}"
                        </p>
                    @endif
                </div>
            </div>
        @endif

        <!-- Tab Switcher Tipe Pengeluaran (Beban vs Pembelian) -->
        @if(!$isEdit)
        <div class="flex gap-1.5 bg-slate-100/70 p-1 rounded-2xl border border-slate-200/50 mb-6 max-w-xs">
            <button type="button" wire:click="$set('expense_type', 'beban')"
                    class="flex-1 py-2 px-3 rounded-xl text-[10px] font-black transition-all cursor-pointer text-center {{ $expense_type === 'beban' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                🏷️ Pengajuan Beban
            </button>
            <button type="button" wire:click="$set('expense_type', 'pembelian')"
                    class="flex-1 py-2 px-3 rounded-xl text-[10px] font-black transition-all cursor-pointer text-center {{ $expense_type === 'pembelian' ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">
                🛒 Pengajuan Pembelian
            </button>
        </div>
        @else
        <div class="mb-6">
            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-black uppercase tracking-wider {{ $expense_type === 'pembelian' ? 'bg-blue-50 text-blue-700 border border-blue-200/50' : 'bg-slate-50 text-slate-700 border border-slate-200/50' }}">
                {{ $expense_type === 'pembelian' ? '🛒 Revisi Pembelian' : '🏷️ Revisi Beban Operasional' }}
            </span>
        </div>
        @endif
        
        <form wire:submit.prevent="save" class="space-y-6">
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- Tanggal Pemakaian -->
                <div>
                    <label class="block text-xs font-black text-slate-500 uppercase tracking-wider mb-2">Tanggal Pemakaian</label>
                    <input type="date" wire:model="date_from" 
                           class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-sm font-semibold transition-all outline-none text-slate-800">
                    @error('date_from') <span class="text-xs text-red-500 font-bold mt-1 block">{{ $message }}</span> @enderror
                </div>

                <!-- No. IPOS -->
                <div>
                    <label class="block text-xs font-black text-slate-500 uppercase tracking-wider mb-2">No. IPOS</label>
                    <input type="text" wire:model="ipos_transaction_no" placeholder="Contoh: 0079/KASO/MSB02/0626" style="text-transform: uppercase;"
                           x-data
                           x-on:paste="setTimeout(() => { $el.value = $el.value.toUpperCase().replace(/\s+/g, '').trim(); $el.dispatchEvent(new Event('input', { bubbles: true })) }, 50)"
                           x-on:input="$el.value = $el.value.toUpperCase().replace(/\s+/g, '')"
                           class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-sm font-semibold transition-all outline-none text-slate-800">
                    @error('ipos_transaction_no') <span class="text-xs text-red-500 font-bold mt-1 block">{{ $message }}</span> @enderror
                </div>

                <!-- Nominal / Amount -->
                <div class="sm:col-span-2">
                    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-1 mb-2">
                        <label class="block text-xs font-black text-slate-500 uppercase tracking-wider">Nominal Pengeluaran</label>
                        <div class="flex flex-col text-right">
                            @if($remainingBrandLimit !== null)
                                <span class="text-[11px] font-bold {{ $remainingBrandLimit > 0 ? 'text-indigo-600' : 'text-rose-500' }} mt-0.5">
                                    Sisa Limit Merek: Rp {{ number_format($remainingBrandLimit, 0, ',', '.') }}
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-400">Rp</span>
                        <input type="text" wire:model.blur="amount_display" placeholder="0" 
                               x-data="{
                                   formatNumber(val) {
                                       let clean = val.replace(/[^0-9]/g, '');
                                       return clean ? parseInt(clean).toLocaleString('id-ID') : '';
                                   }
                               }"
                               x-on:input="$el.value = formatNumber($el.value)"
                               class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 pl-11 pr-4 py-3 rounded-2xl text-sm font-bold transition-all outline-none text-slate-800">
                    </div>
                    @error('amount') <span class="text-xs text-red-500 font-bold mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>

            @if($expense_type === 'pembelian')
            <!-- Nama Suplier Autocomplete Dropdown -->
            <div x-data="{ open: false, search: @entangle('searchSupplier') }" class="relative">
                <div class="flex justify-between items-center mb-2">
                    <label class="block text-xs font-black text-slate-500 uppercase tracking-wider">Nama Suplier</label>
                    <span class="text-[10px] font-bold text-slate-400">Pilih atau ketik nama suplier baru</span>
                </div>
                <div class="relative">
                    <input type="text" 
                           x-model="search"
                           x-on:click="open = true"
                           x-on:click.away="open = false"
                           x-on:input="open = true; $wire.set('supplier_name', search)"
                           placeholder="Ketik nama suplier..."
                           class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-sm font-semibold transition-all outline-none text-slate-800">
                    <span class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none transition-transform" :class="open ? 'rotate-180' : ''">▼</span>
                </div>
                
                {{-- Dropdown Card List --}}
                <div x-show="open" 
                     x-transition
                     class="absolute z-50 left-0 right-0 mt-2 max-h-48 overflow-y-auto bg-white border border-slate-200 rounded-2xl shadow-xl p-2 space-y-1">
                    @forelse($suppliers as $supplier)
                        <button type="button" 
                                x-on:click="$wire.set('supplier_name', '{{ $supplier->name }}'); $wire.set('searchSupplier', '{{ $supplier->name }}'); open = false"
                                class="w-full text-left px-3 py-2 rounded-xl text-xs font-bold text-slate-700 hover:bg-slate-50 hover:text-blue-600 transition-all cursor-pointer">
                            🏢 {{ $supplier->name }}
                        </button>
                    @empty
                        @if($searchSupplier)
                        <button type="button"
                                x-on:click="$wire.set('supplier_name', search); open = false"
                                class="w-full text-left px-3 py-2 rounded-xl text-xs font-bold text-blue-600 bg-blue-50 hover:bg-blue-100 transition-all cursor-pointer">
                            ➕ Gunakan: "<span x-text="search"></span>" (Daftar Baru)
                        </button>
                        @endif
                    @endforelse
                </div>
                @error('supplier_name') <span class="text-xs text-red-500 font-bold mt-1 block">{{ $message }}</span> @enderror
            </div>
            @endif

            @if($expense_type !== 'pembelian')
            <!-- Merek Beban (Brand) Searchable Dropdown Custom -->
            <div x-data="{ open: false, search: @entangle('searchBrand') }" class="relative">
                <div class="flex justify-between items-center mb-2">
                    <label class="block text-xs font-black text-slate-500 uppercase tracking-wider">Merek Beban (Merek Pengeluaran)</label>
                    @if($brand_code)
                        @if($remainingBrandLimit !== null)
                            <span class="text-[11px] font-bold {{ $remainingBrandLimit > 0 ? 'text-indigo-600' : 'text-rose-500' }}">
                                Saldo Tersedia Merek: Rp {{ number_format($remainingBrandLimit, 0, ',', '.') }}
                            </span>
                        @else
                            <span class="text-[11px] font-bold text-slate-400">
                                Status: Bebas Anggaran (Tanpa Batas Limit)
                            </span>
                        @endif
                    @endif
                </div>
                <div class="relative">
                    <input type="text" 
                           x-model="search"
                           x-on:click="open = true"
                           x-on:click.away="open = false"
                           x-on:input="open = true"
                           placeholder="Klik atau ketik untuk mencari Merek Beban..."
                           class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-sm font-semibold transition-all outline-none text-slate-800">
                    <span class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none transition-transform" :class="open ? 'rotate-180' : ''">▼</span>
                </div>
                
                {{-- Dropdown Card List --}}
                <div x-show="open" 
                     x-transition
                     class="absolute z-50 left-0 right-0 mt-2 max-h-64 overflow-y-auto bg-white border border-slate-200 rounded-2xl shadow-xl p-2 space-y-1"
                     style="display: none;">
                    @php
                        $filteredBrands = $brands;
                    @endphp
                    <div class="p-2 text-[10px] font-black text-slate-400 uppercase tracking-widest border-b border-slate-50 mb-1">Daftar Merek Beban</div>
                    
                    {{-- Alpine-based client filtering --}}
                    <template x-for="brand in {{ json_encode($brands->map(fn($b) => ['code' => $b->code, 'name' => $b->name, 'cat' => $b->category->name ?? ''])) }}" :key="brand.code">
                        <div x-show="!search || brand.code.toLowerCase().includes(search.toLowerCase()) || brand.name.toLowerCase().includes(search.toLowerCase()) || brand.cat.toLowerCase().includes(search.toLowerCase())"
                             x-on:click="
                                $wire.selectBrand(brand.code);
                                search = brand.code + ' - ' + brand.name + ' (' + brand.cat + ')';
                                open = false;
                             "
                             class="flex flex-col p-2.5 rounded-xl hover:bg-blue-50/50 hover:text-blue-700 cursor-pointer transition-colors text-left">
                            <span class="text-xs font-black text-slate-800 group-hover:text-blue-700" x-text="brand.code + ' - ' + brand.name"></span>
                            <span class="text-[10px] font-bold text-slate-400 mt-0.5" x-text="brand.cat"></span>
                        </div>
                    </template>
                </div>
                @error('brand_code') <span class="text-xs text-red-500 font-bold mt-1 block">{{ $message }}</span> @enderror
            </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- Payment Method -->
                <div class="{{ $expense_type === 'pembelian' ? 'sm:col-span-2' : '' }}">
                    <label class="block text-xs font-black text-slate-500 uppercase tracking-wider mb-2">Metode pembayaran(Sumber Kas)</label>
                    <select wire:model="payment_method" 
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-sm font-semibold transition-all outline-none text-slate-800">
                        <option value="">Pilih Metode / Sumber Kas</option>
                        @foreach($paymentMethods as $pm)
                            <option value="{{ $pm }}">{{ $pm }}</option>
                        @endforeach
                    </select>
                    @error('payment_method') <span class="text-xs text-red-500 font-bold mt-1 block">{{ $message }}</span> @enderror
                </div>

                @if($expense_type !== 'pembelian')
                <!-- Cost Center / Allocation -->
                <div>
                    <label class="block text-xs font-black text-slate-500 uppercase tracking-wider mb-2">Pengukuhan (Alokasi Beban/Unit)</label>
                    <select wire:model.live="cost_center" 
                            class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-sm font-semibold transition-all outline-none text-slate-800">
                        <option value="">Pilih Alokasi Unit</option>
                        @foreach($outlets as $outlet)
                            <option value="{{ str_replace('MS - ', '', $outlet->name) }}">{{ $outlet->code }} - {{ $outlet->name }}</option>
                        @endforeach
                    </select>
                    @error('cost_center') <span class="text-xs text-red-500 font-bold mt-1 block">{{ $message }}</span> @enderror
                </div>
                @endif
            </div>

            <!-- Description / Notes -->
            <div>
                <label class="block text-xs font-black text-slate-500 uppercase tracking-wider mb-2">
                    {{ $expense_type === 'pembelian' ? 'Catatan' : 'Keterangan / Tujuan Beban' }}
                </label>
                <textarea wire:model="description" rows="3" placeholder="Tuliskan catatan pengeluaran..." 
                          class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-sm font-semibold transition-all outline-none text-slate-800 placeholder-slate-400"></textarea>
                @error('description') <span class="text-xs text-red-500 font-bold mt-1 block">{{ $message }}</span> @enderror
            </div>

            <!-- Evidence Upload -->
            <div>
                <label class="block text-xs font-black text-slate-500 uppercase tracking-wider mb-2">
                    {{ $expense_type === 'pembelian' ? 'Upload Bukti' : 'Bukti Pembayaran / Nota (Opsional)' }}
                </label>
                <div x-data="{
                    compressAndUpload(event) {
                        const file = event.target.files[0];
                        if (!file) return;

                        if (!file.type.startsWith('image/')) {
                            @this.upload('evidence_img', file);
                            return;
                        }

                        const reader = new FileReader();
                        reader.readAsDataURL(file);
                        reader.onload = (e) => {
                            const img = new Image();
                            img.src = e.target.result;
                            img.onload = () => {
                                const MAX_WIDTH = 1200;
                                const MAX_HEIGHT = 1200;
                                let width = img.width;
                                let height = img.height;

                                if (width > height) {
                                    if (width > MAX_WIDTH) {
                                        height *= MAX_WIDTH / width;
                                        width = MAX_WIDTH;
                                    }
                                } else {
                                    if (height > MAX_HEIGHT) {
                                        width *= MAX_HEIGHT / height;
                                        height = MAX_HEIGHT;
                                    }
                                }

                                const canvas = document.createElement('canvas');
                                canvas.width = width;
                                canvas.height = height;
                                const ctx = canvas.getContext('2d');
                                ctx.drawImage(img, 0, 0, width, height);

                                canvas.toBlob((blob) => {
                                    if (!blob) {
                                        @this.upload('evidence_img', file);
                                        return;
                                    }
                                    
                                    const compressedFile = new File([blob], file.name || 'evidence.jpg', {
                                        type: 'image/jpeg',
                                        lastModified: Date.now()
                                    });

                                    @this.upload('evidence_img', compressedFile);
                                    event.target.value = '';
                                }, 'image/jpeg', 0.85);
                            };
                        };
                    }
                }" class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-slate-200 border-dashed rounded-3xl bg-slate-50/50 hover:bg-slate-50 transition-colors relative">
                    <div class="space-y-1 text-center">
                        <svg class="mx-auto h-12 w-12 text-slate-400" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                            <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <div class="flex flex-col sm:flex-row gap-3 justify-center items-center mt-2">
                            <!-- Button for Camera -->
                            <label class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-50 border border-blue-100 hover:bg-blue-100 text-blue-700 font-bold text-xs transition-all cursor-pointer shadow-sm">
                                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                <span>Ambil Foto (Kamera)</span>
                                <input type="file" @change="compressAndUpload($event)" accept="image/*" capture="environment" class="sr-only">
                            </label>

                            <!-- Button for Gallery -->
                            <label class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-xs transition-all cursor-pointer shadow-sm">
                                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                <span>Pilih File / Galeri</span>
                                <input type="file" @change="compressAndUpload($event)" accept="image/*,application/pdf" class="sr-only">
                            </label>
                        </div>
                        <p class="text-xs text-slate-400 font-semibold pt-1">PNG, JPG, JPEG, atau PDF hingga 5MB (Kamera otomatis terkompresi)</p>
                    </div>

                    <!-- Upload Loading state -->
                    <div wire:loading wire:target="evidence_img" class="absolute inset-0 bg-white/90 rounded-3xl flex flex-col items-center justify-center gap-2 z-10">
                        <div class="w-8 h-8 border-4 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
                        <p class="text-xs font-bold text-slate-600">Mengompresi & Mengunggah...</p>
                    </div>

                    @if ($evidence_img)
                        <div class="absolute inset-0 bg-white rounded-3xl p-4 flex items-center justify-between border border-slate-200">
                            <div class="flex items-center gap-3">
                                @if(in_array(strtolower($evidence_img->getClientOriginalExtension()), ['png', 'jpg', 'jpeg', 'gif', 'webp']))
                                    <img src="{{ $evidence_img->temporaryUrl() }}" class="w-16 h-16 object-cover rounded-xl border border-slate-100">
                                @else
                                    <div class="w-16 h-16 bg-slate-100 flex items-center justify-center rounded-xl border border-slate-200 text-slate-400 font-bold text-xs uppercase">{{ $evidence_img->getClientOriginalExtension() }}</div>
                                @endif
                                <div class="text-left">
                                    <p class="text-xs font-black text-slate-800 max-w-[200px] truncate">{{ $evidence_img->getClientOriginalName() }}</p>
                                    <p class="text-[10px] text-slate-400 font-bold mt-0.5">{{ number_format($evidence_img->getSize() / 1024, 0) }} KB</p>
                                </div>
                            </div>
                            <button type="button" wire:click="$set('evidence_img', null)" class="text-red-500 hover:text-red-600 font-black text-xs px-3 py-2 bg-red-50 rounded-xl cursor-pointer">Hapus</button>
                        </div>
                    @endif
                </div>
                @error('evidence_img') <span class="text-xs text-red-500 font-bold mt-1 block">{{ $message }}</span> @enderror
            </div>

            <!-- Submit Button -->
            <div class="pt-4 flex flex-col sm:flex-row gap-3">
                @if($isEdit)
                    <button type="button" wire:click="cancelEdit"
                            class="flex-1 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 py-3.5 rounded-2xl text-sm font-bold transition-all cursor-pointer text-center">
                        Batalkan Revisi
                    </button>
                    <button type="submit" wire:loading.attr="disabled" 
                            class="flex-2 text-white py-3.5 rounded-2xl text-sm font-black transition-all shadow-lg flex items-center gap-2 justify-center bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 shadow-orange-500/10 cursor-pointer disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 1121.21 6.89M17 8H21V4"></path></svg>
                        <span>Kirim Ulang Revisi Pengajuan</span>
                    </button>
                @else
                    <button type="submit" wire:loading.attr="disabled" 
                            class="w-full text-white py-3.5 rounded-2xl text-sm font-black transition-all shadow-lg flex items-center gap-2 justify-center bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 shadow-blue-500/10 cursor-pointer disabled:bg-slate-200 disabled:text-slate-400 disabled:cursor-not-allowed">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                        <span>Kirim Pengajuan Kas Beban</span>
                    </button>
                @endif
            </div>
        </form>
    </div>

    <!-- History Modal -->
    @if($showHistoryModal)
    <div class="fixed inset-0 z-50 overflow-y-auto flex items-start sm:items-center justify-center p-4" 
         x-data 
         x-init="document.body.style.overflow = 'hidden'" 
         x-effect="if(!$wire.showHistoryModal) { document.body.style.overflow = '' }"
         x-on:destroy="document.body.style.overflow = ''">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-950/45 backdrop-blur-sm transition-opacity animate-in fade-in duration-200" wire:click="$set('showHistoryModal', false); document.body.style.overflow = '';"></div>

        <!-- Modal Content Wrapper -->
        <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-4xl max-h-[85vh] overflow-hidden flex flex-col transform transition-all animate-in fade-in zoom-in-95 duration-200">
            
            <!-- Header -->
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-black text-slate-800 tracking-tight">Riwayat Permohonan Beban</h3>
                    <p class="text-xs font-bold text-slate-400 mt-0.5">Daftar permohonan yang telah Anda ajukan beserta statusnya.</p>
                </div>
                <button type="button" wire:click="$set('showHistoryModal', false)" class="text-slate-400 hover:text-slate-600 bg-slate-50 hover:bg-slate-100 p-2 rounded-xl transition-all cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            <!-- Filters Area -->
            <div class="px-6 py-4 bg-slate-50/50 border-b border-slate-100">
                <div class="flex flex-col sm:flex-row sm:items-end gap-4">
                    <!-- Date Range -->
                    <div class="flex-1 grid grid-cols-2 gap-4">
                        <div>
                           <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Dari Tanggal</label>
                           <input type="date" wire:model.live="filterStartDate" 
                                  class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2 rounded-xl text-xs font-semibold outline-none transition-all text-slate-800">
                        </div>
                        <div>
                           <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Sampai Tanggal</label>
                           <input type="date" wire:model.live="filterEndDate" 
                                  class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 px-3.5 py-2 rounded-xl text-xs font-semibold outline-none transition-all text-slate-800">
                        </div>
                    </div>
                    <!-- Reset Filter Button -->
                    @if($filterStartDate || $filterEndDate)
                        <div class="flex items-center">
                            <button type="button" wire:click="$set('filterStartDate', ''); $set('filterEndDate', '');"
                                    class="px-4 py-2 rounded-xl border border-red-200 bg-red-50 text-red-600 hover:bg-red-100 font-bold text-xs transition-all cursor-pointer h-[38px]">
                                Reset Filter
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Body / List -->
            <div class="flex-1 overflow-y-auto p-6 space-y-4">
                @forelse($history as $item)
                    <!-- Request Item -->
                    <div class="border border-slate-100 rounded-2xl p-4 sm:p-5 hover:bg-slate-50/40 transition-all flex flex-col md:flex-row md:items-start gap-4 justify-between bg-white shadow-sm shadow-slate-100/50">
                        <div class="space-y-2 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-black text-blue-600 uppercase tracking-wider bg-blue-50 px-2.5 py-1 rounded-lg">
                                    {{ $item->brand_code }}
                                </span>
                                @if($item->expense_type === 'pembelian')
                                <span class="text-[10px] font-black text-indigo-700 bg-indigo-50 border border-indigo-100 uppercase tracking-wider px-2 py-0.5 rounded-lg flex items-center gap-1">
                                    🛒 Pembelian
                                </span>
                                @endif
                                @if($item->was_rejected)
                                <span class="text-[10px] font-black text-red-700 bg-red-50 border border-red-100 uppercase tracking-wider px-2 py-0.5 rounded-lg">
                                    Pernah Direject/Direvisi
                                </span>
                                @endif
                                <span class="text-xs font-bold text-slate-400">
                                    {{ \Carbon\Carbon::parse($item->date)->translatedFormat('d F Y') }}
                                </span>
                            </div>

                            <div class="text-lg font-black text-slate-800 mt-1">
                                Rp {{ number_format($item->amount, 0, ',', '.') }}
                            </div>

                            <p class="text-sm font-medium text-slate-600">
                                {{ $item->description }}
                            </p>

                            @if($item->expense_type === 'pembelian' && $item->supplier_name)
                            <div class="text-xs font-black text-slate-700 bg-slate-50 border border-slate-200/50 px-3 py-2 rounded-xl flex items-center gap-1.5 max-w-max">
                                <span>🏢 Suplier:</span>
                                <span class="text-slate-800">{{ $item->supplier_name }}</span>
                            </div>
                            @endif

                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 pt-2 text-xs text-slate-500">
                                <div>
                                    <span class="font-semibold block text-slate-400 uppercase tracking-widest text-[9px]">Metode Pembayaran</span>
                                    <span class="font-bold text-slate-700">{{ $item->payment_method }}</span>
                                </div>
                                <div>
                                    <span class="font-semibold block text-slate-400 uppercase tracking-widest text-[9px]">Alokasi Unit</span>
                                    <span class="font-bold text-slate-700">{{ $item->cost_center }}</span>
                                </div>
                                @if($item->ipos_transaction_no)
                                <div>
                                    <span class="font-semibold block text-slate-400 uppercase tracking-widest text-[9px]">No. Transaksi IPOS</span>
                                    <span class="font-bold text-slate-700">{{ $item->ipos_transaction_no }}</span>
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- Progress / Status Tracker -->
                        <div class="flex flex-col items-start md:items-end justify-between self-stretch md:min-w-[200px] border-t md:border-t-0 md:border-l border-slate-100 pt-4 md:pt-0 md:pl-4">
                            <!-- Badge -->
                            <div>
                                @if($item->status == 'pending')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        Menunggu Approval Manager
                                    </span>
                                @elseif($item->status == 'pending_revision')
                                    <div class="flex flex-col items-start sm:items-end gap-2">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-orange-50 text-orange-700 border border-orange-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-orange-500 animate-pulse"></span>
                                            Butuh Revisi (di-Rollback)
                                        </span>
                                        @if($item->rollback_notes)
                                        <span class="text-[10px] text-slate-500 font-semibold italic text-right max-w-[180px]">"{{ $item->rollback_notes }}"</span>
                                        @endif
                                        <button type="button" wire:click="editRevision({{ $item->id }}); $set('showHistoryModal', false); document.body.style.overflow = '';"
                                                class="inline-flex items-center gap-1 px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white rounded-xl text-[10px] font-black cursor-pointer transition-all shadow-sm">
                                            ✏️ Revisi Pengajuan
                                        </button>
                                    </div>
                                @elseif($item->status == 'rejected')
                                    <div class="flex flex-col items-start sm:items-end gap-2">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-red-50 text-red-700 border border-red-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse"></span>
                                            Pengajuan Ditolak
                                        </span>
                                        @if($item->reject_notes)
                                        <span class="text-[10px] text-slate-500 font-semibold italic text-right max-w-[180px]">"{{ $item->reject_notes }}"</span>
                                        @endif
                                    </div>
                                @elseif($item->status == 'manager_approved')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500 animate-pulse"></span>
                                        Menunggu Persetujuan Owner/Direktur
                                    </span>
                                @elseif($item->status == 'paid')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-purple-50 text-purple-700 border border-purple-100">
                                        <span class="w-1.5 h-1.5 rounded-full bg-purple-500 animate-pulse"></span>
                                        Sudah Dibayar Kasir (Selesai)
                                    </span>
                                @elseif($item->status == 'approved')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-100">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                        Disetujui Owner – Siap Dibayar Kasir
                                    </span>
                                @endif
                            </div>

                            <!-- Mini Step Tracker -->
                            <div class="mt-4 w-full text-left md:text-right">
                                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest block mb-2">Proses Pengajuan</span>
                                
                                <div class="flex items-center gap-1.5 md:justify-end">
                                    <!-- Step 1: Diajukan -->
                                    <div class="flex items-center gap-1">
                                        <div class="w-2.5 h-2.5 rounded-full {{ in_array($item->status, ['rejected', 'pending_revision']) ? 'bg-slate-300' : 'bg-emerald-500' }}" title="Diajukan oleh Karyawan"></div>
                                        <span class="text-[9px] font-bold text-slate-500">Diajukan</span>
                                    </div>
                                    <div class="w-4 h-0.5 {{ in_array($item->status, ['manager_approved', 'approved', 'paid']) ? 'bg-emerald-500' : 'bg-slate-200' }}"></div>

                                    <!-- Step 2: Manager -->
                                    <div class="flex items-center gap-1">
                                        <div class="w-2.5 h-2.5 rounded-full {{ in_array($item->status, ['manager_approved', 'approved', 'paid']) ? 'bg-emerald-500' : (in_array($item->status, ['rejected', 'pending_revision']) ? 'bg-red-400' : 'bg-slate-200') }}" title="Persetujuan Manager Sales"></div>
                                        <span class="text-[9px] font-bold text-slate-500">Manager</span>
                                    </div>
                                    <div class="w-4 h-0.5 {{ in_array($item->status, ['approved', 'paid']) ? 'bg-emerald-500' : 'bg-slate-200' }}"></div>

                                    <!-- Step 3: Owner -->
                                    <div class="flex items-center gap-1">
                                        <div class="w-2.5 h-2.5 rounded-full {{ in_array($item->status, ['approved', 'paid']) ? 'bg-emerald-500' : 'bg-slate-200' }}" title="Persetujuan Owner/Direktur"></div>
                                        <span class="text-[9px] font-bold text-slate-500">Owner</span>
                                    </div>
                                    <div class="w-4 h-0.5 {{ $item->status == 'paid' ? 'bg-emerald-500' : 'bg-slate-200' }}"></div>

                                    <!-- Step 4: Payment -->
                                    <div class="flex items-center gap-1">
                                        <div class="w-2.5 h-2.5 rounded-full {{ $item->status == 'paid' ? 'bg-emerald-500' : 'bg-slate-200' }}" title="Pembayaran oleh Admin Kasir"></div>
                                        <span class="text-[9px] font-bold text-slate-500">Payment</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Image Preview Link -->
                            @if($item->evidence_img)
                                <div class="mt-3">
                                    <a href="{{ asset('storage/' . $item->evidence_img) }}" target="_blank" class="inline-flex items-center gap-1 text-[11px] font-black text-blue-600 hover:text-blue-700 bg-blue-50/50 hover:bg-blue-50 px-2.5 py-1.5 rounded-xl transition-all">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                        Lihat Bukti Nota
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-center py-12 bg-slate-50/50 rounded-2xl border border-slate-100">
                        <svg class="w-10 h-10 text-slate-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                        <p class="text-xs font-bold text-slate-400">Tidak ada riwayat pengajuan beban pada periode ini.</p>
                    </div>
                @endforelse
            </div>

            <!-- Footer / Pagination -->
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex items-center justify-between">
                <div class="w-full">
                    @if($history->hasPages())
                        {{ $history->links('vendor.pagination.premium') }}
                    @else
                        <span class="text-xs font-bold text-slate-400">Menampilkan {{ $history->count() }} pengajuan.</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif
    @endif

    {{-- ===== MODAL ALERT KETERANGAN MEREK BEBAN ===== --}}
    @if($showBrandAlertModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/60 backdrop-blur-sm animate-in fade-in duration-200" wire:click.self="closeBrandAlertModal">
        <div class="bg-white rounded-3xl border border-slate-200/60 max-w-md w-full shadow-2xl overflow-hidden">
            <div class="p-6 bg-gradient-to-r from-amber-500 to-orange-500 text-white flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-white/20 rounded-2xl flex items-center justify-center font-black text-lg shadow-inner">⚠️</div>
                    <div>
                        <span class="text-[10px] font-black text-white/80 uppercase tracking-widest">PERATURAN MEREK BEBAN</span>
                        <h3 class="text-sm font-black text-white mt-0.5">{{ $brandAlertTitle }}</h3>
                    </div>
                </div>
                <button wire:click="closeBrandAlertModal" class="p-1 rounded-xl text-white/80 hover:text-white hover:bg-white/20 transition-colors cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            <div class="p-6 space-y-4">
                <div class="p-4 bg-amber-50 border border-amber-200 rounded-2xl space-y-2">
                    <div class="flex items-center gap-2 text-amber-800 font-extrabold text-xs">
                        <svg class="w-4.5 h-4.5 text-amber-600 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        <span>Perhatian Peting:</span>
                    </div>
                    <p class="text-xs font-semibold text-amber-900 leading-relaxed pl-6">
                        {{ $brandAlertMessage }}
                    </p>
                </div>
                <p class="text-[11px] font-bold text-rose-600 text-center leading-relaxed">
                    Pengajuan TIDAK BISA diproses tanpa mengunggah foto bukti/nota sesuai instruksi di atas!
                </p>
                <div class="pt-2">
                    <button wire:click="closeBrandAlertModal" class="w-full bg-gradient-to-r from-rose-600 to-red-600 hover:from-rose-700 hover:to-red-700 text-white font-extrabold text-xs py-3 rounded-2xl transition-all shadow-md shadow-rose-600/20 cursor-pointer">
                        Tutup & Upload Foto Bukti Sekarang
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
