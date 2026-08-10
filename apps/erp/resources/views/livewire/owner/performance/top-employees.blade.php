<!-- Right: Employee Grid -->
<div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 overflow-hidden flex flex-col h-[550px]">
    <div class="p-4 border-b border-slate-100 bg-white space-y-3">
        <div>
            <h3 class="text-xs font-black text-slate-400 uppercase tracking-wider">Daftar Karyawan</h3>
            <p class="text-[10px] text-slate-400 font-bold mt-0.5">Peringkat Kinerja POS</p>
        </div>
        <div class="space-y-2">
            <select wire:model.live="employeeSort" class="w-full text-[11px] font-bold text-slate-600 border border-slate-200 rounded-xl px-2.5 py-2 outline-none focus:border-blue-500 bg-slate-50">
                <option value="sales_desc">Omzet Tertinggi</option>
                <option value="sales_asc">Omzet Terendah</option>
                <option value="qty_desc">Qty Terbanyak</option>
                <option value="name_asc">Nama (A-Z)</option>
                <option value="name_desc">Nama (Z-A)</option>
                <option value="outlet_asc">Cabang (A-Z)</option>
                <option value="outlet_desc">Cabang (Z-A)</option>
            </select>
        </div>
    </div>
    
    <div class="flex-1 overflow-y-auto p-4 bg-slate-50">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-3">
            @foreach($employees as $index => $emp)
            @php
                $isSelected = $selectedEmployeeId == $emp->id;
                $rankColor = $index === 0 ? 'bg-amber-500' : ($index < 3 ? 'bg-emerald-500' : 'bg-slate-400');
            @endphp
            <div wire:click="selectEmployee({{ $emp->id }})" 
                 class="bg-white rounded-2xl p-4 cursor-pointer transition-all relative border-2 flex flex-col justify-between min-h-[100px] {{ $isSelected ? 'border-blue-500 shadow-lg shadow-blue-500/10' : 'border-transparent shadow-sm hover:translate-y-[-2px] hover:shadow-md' }}">
                
                <div class="absolute -top-1.5 -right-1.5 {{ $rankColor }} text-white w-5 h-5 rounded-full flex items-center justify-center text-[9px] font-black shadow-sm">
                    #{{ $index + 1 }}
                </div>

                <div class="text-[9px] font-black text-blue-600 uppercase font-mono tracking-wider mb-1.5">
                    {{ $emp->hist_outlet_code }} | {{ $emp->employee_code }}
                </div>

                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg overflow-hidden bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center font-black text-[10px] flex-shrink-0">
                        @if($emp->user && $emp->user->profile_photo_path)
                            <img src="{{ asset('storage/' . $emp->user->profile_photo_path) }}" class="w-full h-full object-cover">
                        @else
                            {{ substr($emp->user->name ?? $emp->employee_code, 0, 1) }}
                        @endif
                    </div>
                    <div class="text-xs font-black text-slate-800 leading-snug truncate">
                        {{ $emp->user->name ?? $emp->employee_code }}
                    </div>
                </div>

                <div class="mt-3 flex justify-between items-end">
                    <div class="text-sm font-black text-slate-800 leading-none">
                        Rp {{ number_format($emp->period_sales / 1000, 0, ',', '.') }}<span class="text-[10px] text-slate-400 font-bold">K</span>
                    </div>
                    <div class="text-[9px] text-slate-400 font-bold">
                        {{ round($emp->contribution_pct, 1) }}% kontr.
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>
