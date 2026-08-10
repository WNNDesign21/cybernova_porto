@if($selectedEmployee)
    <!-- Header Master Card -->
    <div class="flex justify-between items-start pb-5 border-b border-slate-100 mb-6">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl overflow-hidden bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center font-black text-lg shadow-md shadow-blue-600/20 flex-shrink-0">
                @if($selectedEmployee->user && $selectedEmployee->user->profile_photo_path)
                    <img src="{{ asset('storage/' . $selectedEmployee->user->profile_photo_path) }}" class="w-full h-full object-cover">
                @else
                    {{ substr($selectedEmployee->user->name ?? $selectedEmployee->employee_code, 0, 1) }}
                @endif
            </div>
            <div>
                <div class="flex items-center gap-2 mb-1.5">
                    <span class="bg-slate-900 text-white px-2 py-0.5 rounded text-[9px] font-black font-mono tracking-wider">{{ $selectedEmployee->employee_code }}</span>
                    <span class="bg-blue-50 text-blue-600 px-2 py-0.5 rounded-full text-[9px] font-black tracking-wider uppercase border border-blue-100/50">{{ $selectedEmployee->position->title ?? 'Sales' }}</span>
                </div>
                <h3 class="text-base font-black text-slate-800 leading-tight">{{ $selectedEmployee->user->name ?? $selectedEmployee->employee_code }}</h3>
                <div class="text-[10px] text-slate-400 font-bold mt-1">
                    🏠 {{ $selectedEmployeeHistOutlet->name ?? 'Unknown Outlet' }}
                </div>
            </div>
        </div>
        <div class="text-right">
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-1">Kontribusi Outlet</div>
            <div class="text-xl font-black {{ $empContribution >= 20 ? 'text-emerald-600' : 'text-blue-600' }}">{{ round($empContribution, 1) }}%</div>
        </div>
    </div>

    <!-- Dynamic Pulse Area Chart -->
    <div class="border border-slate-200/60 rounded-2xl p-4 bg-slate-50 mb-6">
        <h4 class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Trend Penjualan Karyawan</h4>
        <div wire:ignore>
            <div id="salestrend-chart" class="w-full h-[180px]"
                 x-data="{
                     chart: null,
                     init() {
                         const dataSales = @js($initialPulseSales);
                         const isSingle = dataSales.length <= 1;
                         const options = {
                             series: [
                                { name: 'Omzet', data: dataSales }
                             ],
                             chart: { type: isSingle ? 'bar' : 'area', height: 180, fontFamily: 'Instrument Sans, sans-serif', toolbar: { show: false }, zoom: { enabled: false },
                                      animations: { enabled: true, easing: 'easeinout', speed: 800, dynamicAnimation: { speed: 350 } } },
                             colors: ['#3b82f6'],
                             fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.4, opacityTo: 0.05, stops: [0, 90, 100] } },
                             dataLabels: { enabled: false },
                             stroke: { curve: 'smooth', width: isSingle ? 0 : 2.5 },
                             plotOptions: { bar: { borderRadius: 4, columnWidth: '20%' } },
                             markers: { size: 0, hover: { size: 5 } },
                             xaxis: { categories: @js($initialPulseDates), labels: { style: { fontSize: '9px' } }, tooltip: { enabled: false } },
                             yaxis: { labels: { style: { fontSize: '9px' }, formatter: function (value) { return 'Rp ' + (value / 1000).toFixed(0) + 'K'; } } },
                             tooltip: { y: { formatter: function (val) { return 'Rp ' + val.toLocaleString('id-ID'); } } }
                         };
                         this.chart = new ApexCharts(this.$el, options);
                         this.chart.render();
                         window.salesTrendInstance = this.chart;
                     }
                 }">
            </div>
        </div>
    </div>

    <!-- Metrics Grid dalam Master Card -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
        <!-- Today's Stats -->
        <div class="bg-white border border-slate-200/60 rounded-2xl p-4 border-l-4 border-l-emerald-500 shadow-sm">
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">Hari Ini</div>
            <div class="text-[9px] text-slate-400 font-bold">Penjualan</div>
            <div class="text-base font-black text-emerald-600 font-mono mt-1">Rp {{ number_format($empTodaySales, 0, ',', '.') }}</div>
        </div>

        <!-- Period Stats -->
        <div class="bg-slate-50 border border-slate-200/60 rounded-2xl p-4 border-l-4 border-l-blue-500 shadow-sm">
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-wider mb-2">
                @if($period === 'monthly')
                    Akumulasi Bulan Ini
                @elseif($period === 'yearly')
                    Akumulasi Tahun Ini
                @elseif($period === 'date')
                    Akumulasi Tanggal Ini
                @else
                    Akumulasi Semua Waktu
                @endif
            </div>
            <div class="text-[9px] text-slate-400 font-bold">Total Omzet</div>
            <div class="text-base font-black text-blue-600 font-mono mt-1">Rp {{ number_format($empPeriodSales, 0, ',', '.') }}</div>
            <div class="text-[10px] text-slate-400 font-bold mt-1.5">Dari {{ number_format($empPeriodQty, 0, ',', '.') }} Item Terjual</div>
        </div>
    </div>

    <!-- Product Details Trigger Button -->
    <div class="mt-auto pt-5 border-t border-slate-100">
        <button wire:click="openProductModal" wire:loading.attr="disabled" 
                class="w-full bg-slate-950 hover:bg-slate-900 text-white py-3.5 rounded-2xl font-black text-xs cursor-pointer transition-all shadow-md shadow-slate-950/15 flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
            <span>Lihat Detail Produk Terjual</span>
        </button>
    </div>

@else
    <div class="flex flex-col items-center justify-center flex-1 py-20 text-slate-400 text-center space-y-3">
        <div class="w-12 h-12 bg-slate-50 text-slate-300 rounded-full flex items-center justify-center border border-slate-100">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
        </div>
        <p class="font-bold text-xs">Pilih karyawan dari daftar di sebelah kanan untuk menganalisis kinerja detail.</p>
    </div>
@endif
