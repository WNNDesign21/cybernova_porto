{{-- Partial: Dashboard Header & All Filters --}}
<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Dashboard Performance Outlet</h1>
        <p class="text-xs font-semibold text-slate-400 mt-1">Analisis Keuangan &amp; Operasional Real-time Cabang</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-wrap items-center gap-3 w-full lg:w-auto">
        {{-- Date/Month/Year Range Selector --}}
        @if($period === 'monthly')
            <div class="flex items-center justify-between gap-2 bg-white border border-slate-200 px-3 py-2 rounded-xl shadow-sm w-full lg:w-auto">
                <select wire:model.live="filterFromMonth" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer flex-1">
                    @for($i = 1; $i <= 12; $i++)
                        <option value="{{ $i }}">{{ \Carbon\Carbon::create()->month($i)->format('F') }}</option>
                    @endfor
                </select>
                <span class="text-xs text-slate-400 font-bold px-1">s.d</span>
                <select wire:model.live="filterToMonth" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer flex-1">
                    @for($i = 1; $i <= 12; $i++)
                        <option value="{{ $i }}">{{ \Carbon\Carbon::create()->month($i)->format('F') }}</option>
                    @endfor
                </select>
                <div class="w-px h-4 bg-slate-200 mx-1"></div>
                <select wire:model.live="selectedYear" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
                    @for($i = now()->year; $i >= now()->year - 5; $i--)
                        <option value="{{ $i }}">{{ $i }}</option>
                    @endfor
                </select>
            </div>
        @elseif($period === 'yearly')
            <div class="flex items-center justify-between gap-2 bg-white border border-slate-200 px-3 py-2 rounded-xl shadow-sm w-full lg:w-auto">
                <select wire:model.live="filterFromYear" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer flex-1">
                    @for($i = now()->year; $i >= now()->year - 5; $i--)
                        <option value="{{ $i }}">{{ $i }}</option>
                    @endfor
                </select>
                <span class="text-xs text-slate-400 font-bold px-1">s.d</span>
                <select wire:model.live="filterToYear" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer flex-1">
                    @for($i = now()->year; $i >= now()->year - 5; $i--)
                        <option value="{{ $i }}">{{ $i }}</option>
                    @endfor
                </select>
            </div>
        @elseif($period === 'date')
            <div class="flex items-center justify-between gap-2 bg-white border border-slate-200 px-3 py-2 rounded-xl shadow-sm w-full lg:w-auto">
                <input type="date" wire:model.live="filterFromDate" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer flex-1 min-w-[90px]">
                <span class="text-xs text-slate-400 font-bold px-1">s.d</span>
                <input type="date" wire:model.live="filterToDate" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer flex-1 min-w-[90px]">
            </div>
        @endif

        {{-- Period Type Selector --}}
        <div class="flex bg-slate-100 p-1 rounded-xl border border-slate-200 w-full lg:w-auto justify-between lg:justify-start">
            <button wire:click="$set('period', 'date')" class="flex-1 lg:flex-none px-3 py-2 rounded-lg text-xs font-extrabold transition-all cursor-pointer {{ $period === 'date' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Tanggal</button>
            <button wire:click="$set('period', 'monthly')" class="flex-1 lg:flex-none px-3 py-2 rounded-lg text-xs font-extrabold transition-all cursor-pointer {{ $period === 'monthly' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Bulanan</button>
            <button wire:click="$set('period', 'yearly')" class="flex-1 lg:flex-none px-3 py-2 rounded-lg text-xs font-extrabold transition-all cursor-pointer {{ $period === 'yearly' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Tahunan</button>
            <button wire:click="$set('period', 'all')" class="flex-1 lg:flex-none px-3 py-2 rounded-lg text-xs font-extrabold transition-all cursor-pointer {{ $period === 'all' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-500 hover:text-slate-800' }}">Semua</button>
        </div>

        {{-- Achievement Filter --}}
        <div class="flex items-center gap-2 bg-white border border-slate-200 px-3 py-2 rounded-xl shadow-sm w-full lg:w-auto">
            <select wire:model.live="outletAchievementFilter" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer w-full">
                <option value="all">Semua Pencapaian</option>
                <option value="ipos">Pencapaian IPOS</option>
                <option value="otomax">Pencapaian OTOMAX</option>
                <option value="tarik_tunai">Pencapaian Tarik Tunai</option>
            </select>
        </div>

        {{-- Cabang/Outlet Selector --}}
        <div class="flex items-center gap-2 bg-white border border-slate-200 px-3 py-2 rounded-xl shadow-sm w-full lg:w-auto">
            <select wire:model.live="selectedOutletId" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer w-full">
                <option value="">Semua Cabang/Outlet</option>
                @foreach($outletsDropdown as $out)
                    <option value="{{ $out->id }}">{{ $out->name }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
