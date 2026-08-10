{{-- Partial: Charts Section (Trend Chart Full Width) --}}
<div class="w-full">
    {{-- Trend Chart: Line/Area --}}
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 p-6">
        <div class="flex justify-between items-center mb-4">
            <div>
                <h3 class="font-black text-slate-800 text-sm">Tren Penjualan Produk</h3>
                <p class="text-[10px] text-slate-400 font-bold mt-0.5">Statistik harian volume penjualan &amp; nominal omzet</p>
            </div>
        </div>
        <div wire:ignore>
            <div id="product-trend-chart" class="w-full h-[280px]"
                 x-data="{
                     chart: null,
                     init() {
                         const options = {
                             series: [
                                 { name: 'Omzet (Rp)', type: 'area', data: @js($initialTrendSales) },
                                 { name: 'Qty Terjual', type: 'column', data: @js($initialTrendQty) }
                             ],
                             chart: {
                                 height: 280,
                                 fontFamily: 'Instrument Sans, sans-serif',
                                 toolbar: { show: false },
                                 zoom: { enabled: false },
                                 animations: { enabled: true }
                             },
                             stroke: { width: [2.5, 0], curve: 'smooth' },
                             fill: {
                                 type: ['gradient', 'solid'],
                                 gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.02, stops: [0, 90, 100] }
                             },
                             colors: ['#3b82f6', '#f59e0b'],
                             plotOptions: {
                                 bar: { columnWidth: '35%', borderRadius: 4 }
                             },
                             markers: { size: 0 },
                             xaxis: {
                                 categories: @js($initialTrendDates),
                                 labels: { style: { fontSize: '9px', fontWeight: 600 } }
                             },
                             yaxis: [
                                 {
                                     title: { text: 'Omzet', style: { color: '#3b82f6', fontWeight: 800, fontSize: '9px' } },
                                     labels: {
                                         style: { fontSize: '9px' },
                                         formatter: function (value) { return 'Rp ' + (value / 1000).toFixed(0) + 'K'; }
                                     }
                                 },
                                 {
                                     opposite: true,
                                     title: { text: 'Kuantitas', style: { color: '#f59e0b', fontWeight: 800, fontSize: '9px' } },
                                     labels: {
                                         style: { fontSize: '9px' },
                                         formatter: function (value) { return value.toLocaleString('id-ID') + ' pcs'; }
                                     }
                                 }
                             ],
                             tooltip: {
                                 shared: true,
                                 intersect: false,
                                 y: {
                                     formatter: function (y, { seriesIndex }) {
                                         if (seriesIndex === 0) return 'Rp ' + y.toLocaleString('id-ID');
                                         return y.toLocaleString('id-ID') + ' pcs';
                                     }
                                 }
                             },
                             legend: { fontSize: '10px', fontWeight: 700 }
                         };
                         this.chart = new ApexCharts(this.$el, options);
                         this.chart.render();
                         window.productTrendInstance = this.chart;
                     }
                 }">
            </div>
        </div>
    </div>
</div>
