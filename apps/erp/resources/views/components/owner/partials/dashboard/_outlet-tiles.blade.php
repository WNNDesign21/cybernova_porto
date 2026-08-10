{{-- Partial: Outlet Performance Tiles Grid (Right Panel) --}}
<div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 flex flex-col max-h-[720px] overflow-hidden">
    {{-- Header with search & filters --}}
    <div class="p-4 border-b border-slate-100 bg-white space-y-3">
        <div class="flex justify-between items-center">
            <h3 class="text-sm font-black text-slate-900 tracking-tight">Performance Outlet</h3>
            <span class="text-[9px] font-black text-slate-400 uppercase bg-slate-100 px-2 py-0.5 rounded-md">Total: {{ count($outlets) }}</span>
        </div>
        <div class="space-y-2">
            <input type="text" wire:model.live.debounce.300ms="outletSearch" placeholder="Cari cabang..." class="w-full text-[10px] font-semibold text-slate-600 border border-slate-200 rounded-xl px-3 py-1.5 outline-none focus:border-blue-500 bg-slate-50">
            <div class="grid grid-cols-2 gap-2">
                <select wire:model.live="outletFilterStatus" class="w-full text-[10px] font-bold text-slate-600 border border-slate-200 rounded-xl px-2 py-1.5 outline-none focus:border-blue-500 bg-slate-50">
                    <option value="all">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="under_construction">Konstruksi</option>
                </select>
                <select wire:model.live="outletSort" class="w-full text-[10px] font-bold text-slate-600 border border-slate-200 rounded-xl px-2 py-1.5 outline-none focus:border-blue-500 bg-slate-50">
                    <option value="code_asc">Kode (A-Z)</option>
                    <option value="code_desc">Kode (Z-A)</option>
                    <option value="achievement_desc">Pencapaian (Tinggi)</option>
                    <option value="achievement_asc">Pencapaian (Rendah)</option>
                    <option value="sales_desc">Omzet (Tinggi)</option>
                    <option value="sales_asc">Omzet (Rendah)</option>
                </select>
            </div>
        </div>
    </div>

    {{-- Grid of Outlet Tiles --}}
    <div class="flex-1 overflow-y-auto p-4 bg-slate-50">
        <div class="grid grid-cols-2 gap-3">
            @foreach($outlets as $out)
            @php
                $statusColorClass = $out->achievement_pct >= 100 ? 'border-emerald-500 text-emerald-500' : ($out->achievement_pct >= 50 ? 'border-blue-500 text-blue-500' : 'border-red-500 text-red-500');
                $isSelected = $selectedOutletId == $out->id;
            @endphp
            <div wire:click="selectOutlet({{ $out->id }})"
                 class="bg-white rounded-2xl border-2 p-4 cursor-pointer transition-all duration-300 flex flex-col gap-2 relative {{ $isSelected ? $statusColorClass . ' shadow-md scale-[1.02] z-10' : 'border-transparent border-slate-100 shadow-sm hover:translate-y-[-2px] hover:shadow-md' }}">

                <div class="flex justify-between items-center">
                    <div class="bg-slate-100 px-1.5 py-0.5 rounded text-[9px] font-mono font-bold text-slate-500">{{ $out->code }}</div>
                    <div class="text-base font-black tracking-tight {{ $isSelected ? '' : ($out->achievement_pct >= 100 ? 'text-emerald-500' : ($out->achievement_pct >= 50 ? 'text-blue-500' : 'text-red-500')) }}">
                        {{ $out->achievement_pct }}%
                    </div>
                </div>

                <div class="text-xs font-black text-slate-800 leading-tight line-clamp-2 min-h-[2rem]">{{ $out->name }}</div>

                {{-- Mini Progress Bar --}}
                <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                    @php $barBg = $out->achievement_pct >= 100 ? 'bg-emerald-500' : ($out->achievement_pct >= 50 ? 'bg-blue-500' : 'bg-red-500'); @endphp
                    <div class="{{ $barBg }} h-full rounded-full transition-all duration-1000" style="width: {{ min(100, $out->achievement_pct) }}%"></div>
                </div>

                @if($out->status != 'active')
                    <div class="absolute inset-0 bg-white/90 flex items-center justify-center rounded-2xl backdrop-blur-[0.5px] z-5">
                        <div class="bg-amber-50 border border-amber-100 text-amber-700 px-2 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider">Const.</div>
                    </div>
                @endif
            </div>
            @endforeach
        </div>
    </div>
</div>
