{{-- Partial: Master Command Card (Left Panel) - Chart, Metrics, Target Progress, Employee Roster --}}
<div class="bg-white p-6 rounded-3xl border border-slate-200 shadow-md flex flex-col space-y-6">
    {{-- Header Master Card --}}
    <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start gap-4 pb-4 border-b border-slate-100">
        @if($selectedOutlet)
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="bg-blue-600 text-white px-2 py-0.5 rounded text-[10px] font-mono font-bold">{{ $selectedOutlet->code }}</span>
                    @if($selectedOutlet->status == 'active')
                        <span class="bg-emerald-50 text-emerald-600 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold">ONLINE</span>
                    @else
                        <span class="bg-amber-50 text-amber-600 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold">OFFLINE</span>
                    @endif
                </div>
                <h2 class="text-xl font-black text-slate-900 tracking-tight">{{ $selectedOutlet->name }}</h2>
                <div class="text-slate-400 font-semibold text-xs flex items-center gap-1 mt-1">
                    📍 {{ $selectedOutlet->address }}
                </div>
            </div>
            <div class="sm:text-right">
                <div class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Kepala Toko (PIC)</div>
                <div class="text-sm font-black text-slate-900">{{ $selectedOutlet->pic_name ?? 'N/A' }}</div>
                <div class="text-xs font-bold text-blue-600">{{ $selectedOutlet->phone_number }}</div>
            </div>
        @else
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="bg-blue-600 text-white px-2 py-0.5 rounded text-[10px] font-mono font-bold">ALL</span>
                    <span class="bg-emerald-50 text-emerald-600 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold">MONITORING</span>
                </div>
                <h2 class="text-xl font-black text-slate-900 tracking-tight">Semua Cabang/Outlet</h2>
                <div class="text-slate-400 font-semibold text-xs flex items-center gap-1 mt-1">
                    📍 Multi-location Consolidated View
                </div>
            </div>
            <div class="sm:text-right">
                <div class="text-[10px] font-bold uppercase text-slate-400 tracking-wider">Total Outlet Aktif</div>
                <div class="text-sm font-black text-slate-900">{{ $activeOutletsCount }} Outlet</div>
            </div>
        @endif
    </div>

    {{-- Dynamic Pulse Area Chart --}}
    <div class="bg-slate-50 border border-slate-200/60 rounded-2xl p-4">
        <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2">Trend Penjualan ({{ $period === 'monthly' ? 'Harian' : ($period === 'yearly' ? 'Bulanan' : 'Tahunan') }})</h4>
        <div wire:ignore>
            <div id="pulse-chart" class="w-full h-[280px]"
                 x-data="{
                     chart: null,
                     init() {
                          const options = {
                              series: [
                                 { name: 'Sales', data: @js($initialPulseSales) },
                                 { name: 'Expenses', data: @js($initialPulseExpenses) }
                              ],
                              chart: { 
                                  type: 'area', 
                                  height: 280, 
                                  fontFamily: 'Instrument Sans, sans-serif', 
                                  toolbar: { show: false }, 
                                  zoom: { enabled: false },
                                  animations: { enabled: true, easing: 'easeinout', speed: 800, dynamicAnimation: { speed: 350 } },
                                  dropShadow: {
                                      enabled: true,
                                      top: 6,
                                      left: 0,
                                      blur: 6,
                                      color: ['#10b981', '#ef4444'],
                                      opacity: 0.12
                                  }
                              },
                              colors: ['#10b981', '#ef4444'],
                              fill: { 
                                  type: 'gradient', 
                                  gradient: { 
                                      shadeIntensity: 1, 
                                      opacityFrom: 0.28, 
                                      opacityTo: 0.01, 
                                      stops: [0, 90, 100] 
                                  } 
                              },
                              dataLabels: { enabled: false },
                              stroke: { curve: 'smooth', width: 3 },
                              markers: { size: 0, hover: { size: 5 } },
                              grid: {
                                  borderColor: '#f1f5f9',
                                  strokeDashArray: 4,
                                  xaxis: { lines: { show: false } },
                                  yaxis: { lines: { show: true } },
                                  padding: { top: 0, right: 10, bottom: 0, left: 10 }
                              },
                              xaxis: { 
                                  categories: @js($initialPulseDates), 
                                  labels: { style: { fontSize: '10px', colors: '#64748b', fontWeight: 600 } }, 
                                  axisBorder: { show: false },
                                  axisTicks: { show: false },
                                  tooltip: { enabled: false } 
                              },
                              yaxis: { 
                                  labels: { 
                                      style: { fontSize: '10px', colors: '#64748b', fontWeight: 600 }, 
                                      formatter: function (value) { return 'Rp ' + (value / 1000).toFixed(0) + 'K'; } 
                                  } 
                              },
                              tooltip: { y: { formatter: function (val) { return 'Rp ' + val.toLocaleString('id-ID'); } } },
                              legend: { position: 'top', horizontalAlign: 'right', fontSize: '10px', fontWeight: 600, offsetTop: -10 }
                          };
                         this.chart = new ApexCharts(this.$el, options);
                         this.chart.render();
                         window.pulseChartInstance = this.chart;
                     }
                 }">
            </div>
        </div>
    </div>



    {{-- Employee Roster (Disabled) --}}
    {{--
    <div class="flex-1">
        <div class="flex justify-between items-center mb-3">
            <h4 class="text-sm font-black text-slate-900">Staf Cabang (Live Roster)</h4>
            <span class="bg-blue-50 text-blue-600 px-2.5 py-0.5 rounded-full text-[10px] font-black">{{ count($outletEmployees) }} Personil</span>
        </div>

        @if(count($outletEmployees) > 0)
            <div class="border border-slate-100 rounded-2xl overflow-hidden shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                                <th class="py-3 px-4">Nama Staf</th>
                                <th class="py-3 px-4">Jabatan</th>
                                <th class="py-3 px-4">Kehadiran</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            @foreach($outletEmployees as $emp)
                            <tr>
                                <td class="py-3.5 px-4">
                                    <div class="font-black text-slate-800">{{ $emp->user->name }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono">{{ $emp->nik }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="bg-blue-50 text-blue-600 px-2 py-0.5 rounded font-extrabold text-[10px]">{{ $emp->position->title }}</span>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-1.5 text-xs font-semibold text-slate-700">
                                        <div class="w-1.5 h-1.5 rounded-full {{ rand(0,1) ? 'bg-emerald-500' : 'bg-slate-300' }}"></div>
                                        {{ rand(0,1) ? 'In' : 'Off' }}
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="p-8 text-center bg-slate-50 border border-dashed border-slate-200 rounded-2xl">
                <div class="text-xs font-semibold text-slate-400">Belum ada staf di cabang ini.</div>
            </div>
        @endif
    </div>
    --}}
</div>
