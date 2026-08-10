<div style="display: flex; flex-direction: column; gap: 1.25rem; margin-top: 1rem;">
    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;">
        {{-- Target Type Selector (Mewah & Minimalis Monokrom Hitam-Putih) --}}
        <div style="position: relative; display: flex; align-items: center; gap: 0.5rem; background: white; border: 1px solid #e2e8f0; border-radius: 14px; padding: 0.4rem 0.85rem; box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);">
            <svg style="width: 1.1rem; height: 1.1rem; color: #0f172a;" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <circle cx="12" cy="12" r="9" stroke-width="2"></circle>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 7v5l3 3"></path>
            </svg>
            <span style="font-size: 0.72rem; font-weight: 800; color: #64748b; text-transform: uppercase; tracking-wider;">Pilih Target KPI:</span>
            <select wire:model.live="targetType" 
                    style="border: none; background: transparent; font-size: 0.825rem; font-weight: 800; color: #0f172a; outline: none; cursor: pointer; padding-right: 0.5rem;">
                <option value="all">📊 Semua Data (IPOS Detail Produk, Otomax)</option>
                <option value="source_ipos">📦 Semua Data IPOS Detail Produk</option>
                <option value="source_otomax">⚡ Semua Data Otomax</option>
                @if($productTargets && count($productTargets) > 0)
                    <optgroup label="── Target Produk Khusus ──">
                        @foreach($productTargets as $targetItem)
                            <option value="{{ $targetItem->target_name }}">🎯 {{ $targetItem->target_name }}</option>
                        @endforeach
                    </optgroup>
                @endif
            </select>
        </div>

        {{-- Period Type Selector --}}
        <div style="background: #f1f5f9; padding: 0.3rem; border-radius: 14px; display: flex; gap: 0.25rem;">
            <button wire:click="$set('period', 'date')" 
                    style="border: none; padding: 0.6rem 1.25rem; border-radius: 10px; font-size: 0.8rem; font-weight: 800; cursor: pointer; transition: all 0.2s; {{ $period === 'date' ? 'background: white; color: #3b82f6; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);' : 'background: transparent; color: #64748b;' }}">Tanggal</button>
            <button wire:click="$set('period', 'monthly')" 
                    style="border: none; padding: 0.6rem 1.25rem; border-radius: 10px; font-size: 0.8rem; font-weight: 800; cursor: pointer; transition: all 0.2s; {{ $period === 'monthly' ? 'background: white; color: #3b82f6; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);' : 'background: transparent; color: #64748b;' }}">Bulanan</button>
            <button wire:click="$set('period', 'yearly')" 
                    style="border: none; padding: 0.6rem 1.25rem; border-radius: 10px; font-size: 0.8rem; font-weight: 800; cursor: pointer; transition: all 0.2s; {{ $period === 'yearly' ? 'background: white; color: #3b82f6; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);' : 'background: transparent; color: #64748b;' }}">Tahunan</button>
            <button wire:click="$set('period', 'all')" 
                    style="border: none; padding: 0.6rem 1.25rem; border-radius: 10px; font-size: 0.8rem; font-weight: 800; cursor: pointer; transition: all 0.2s; {{ $period === 'all' ? 'background: white; color: #3b82f6; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);' : 'background: transparent; color: #64748b;' }}">Semua</button>
        </div>

        {{-- Period range inputs --}}
        @if($period === 'monthly')
            <div style="display: flex; align-items: center; gap: 0.35rem; background: white; border: 1px solid #e2e8f0; border-radius: 14px; padding: 0.55rem 0.75rem;">
                <select wire:model.live="filterFromMonth" style="border: none; background: transparent; font-size: 0.8rem; font-weight: 800; color: #0f172a; outline: none; cursor: pointer;">
                    @for($i = 1; $i <= 12; $i++)
                        <option value="{{ $i }}">{{ \Carbon\Carbon::create()->month($i)->translatedFormat('F') }}</option>
                    @endfor
                </select>
                <span style="font-size: 0.75rem; color: #64748b; font-weight: 800;">s.d</span>
                <select wire:model.live="filterToMonth" style="border: none; background: transparent; font-size: 0.8rem; font-weight: 800; color: #0f172a; outline: none; cursor: pointer;">
                    @for($i = 1; $i <= 12; $i++)
                        <option value="{{ $i }}">{{ \Carbon\Carbon::create()->month($i)->translatedFormat('F') }}</option>
                    @endfor
                </select>
                <div style="width: 1px; height: 16px; background: #cbd5e1; margin: 0 0.25rem;"></div>
                <select wire:model.live="selectedYear" style="border: none; background: transparent; font-size: 0.8rem; font-weight: 800; color: #0f172a; outline: none; cursor: pointer;">
                    @for($i = now()->year; $i >= now()->year - 5; $i--)
                        <option value="{{ $i }}">{{ $i }}</option>
                    @endfor
                </select>
            </div>
        @elseif($period === 'yearly')
            <div style="display: flex; align-items: center; gap: 0.35rem; background: white; border: 1px solid #e2e8f0; border-radius: 14px; padding: 0.55rem 0.75rem;">
                <select wire:model.live="filterFromYear" style="border: none; background: transparent; font-size: 0.8rem; font-weight: 800; color: #0f172a; outline: none; cursor: pointer;">
                    @for($i = now()->year; $i >= now()->year - 5; $i--)
                        <option value="{{ $i }}">{{ $i }}</option>
                    @endfor
                </select>
                <span style="font-size: 0.75rem; color: #64748b; font-weight: 800;">s.d</span>
                <select wire:model.live="filterToYear" style="border: none; background: transparent; font-size: 0.8rem; font-weight: 800; color: #0f172a; outline: none; cursor: pointer;">
                    @for($i = now()->year; $i >= now()->year - 5; $i--)
                        <option value="{{ $i }}">{{ $i }}</option>
                    @endfor
                </select>
            </div>
        @elseif($period === 'date')
            <div style="display: flex; align-items: center; gap: 0.35rem; background: white; border: 1px solid #e2e8f0; border-radius: 14px; padding: 0.55rem 0.75rem;">
                <input type="date" wire:model.live="filterFromDate" style="border: none; background: transparent; font-size: 0.8rem; font-weight: 800; color: #0f172a; outline: none; cursor: pointer;">
                <span style="font-size: 0.75rem; color: #64748b; font-weight: 800;">s.d</span>
                <input type="date" wire:model.live="filterToDate" style="border: none; background: transparent; font-size: 0.8rem; font-weight: 800; color: #0f172a; outline: none; cursor: pointer;">
            </div>
        @endif

        {{-- Cabang/Outlet dropdown --}}
        <div style="display: flex; align-items: center; gap: 0.35rem; background: white; border: 1px solid #e2e8f0; border-radius: 14px; padding: 0.55rem 0.75rem;">
            <select wire:model.live="selectedOutletId" style="border: none; background: transparent; font-size: 0.8rem; font-weight: 800; color: #0f172a; outline: none; cursor: pointer;">
                <option value="">Semua Cabang/Outlet</option>
                @foreach($outlets as $out)
                    <option value="{{ $out->id }}">{{ $out->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- Jabatan dropdown --}}
        <div style="display: flex; align-items: center; gap: 0.35rem; background: white; border: 1px solid #e2e8f0; border-radius: 14px; padding: 0.55rem 0.75rem;">
            <select wire:model.live="selectedPositionId" style="border: none; background: transparent; font-size: 0.8rem; font-weight: 800; color: #0f172a; outline: none; cursor: pointer;">
                <option value="">Semua Jabatan</option>
                @foreach($positions as $pos)
                    <option value="{{ $pos->id }}">{{ $pos->title }}</option>
                @endforeach
            </select>
        </div>
        </div>
    </div>
</div>
