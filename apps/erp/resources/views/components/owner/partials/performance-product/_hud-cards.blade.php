{{-- Partial: HUD Key Metrics Cards --}}
<div x-data="{ showDetails: false }" class="w-full">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; margin-bottom: 1.5rem;">
        {{-- Total Revenue Card --}}
        <div style="background: white; padding: 1.25rem; border-radius: 20px; border: 1px solid #f1f5f9; border-left: 4px solid #3b82f6; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); min-width: 0;">
            <h3 style="font-size: 0.7rem; font-weight: 900; color: #94a3b8; text-transform: uppercase; margin: 0 0 0.5rem 0; tracking-spacing: 0.05em;">Total Omzet Produk</h3>
            <div style="font-size: 1.25rem; font-weight: 900; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
            <div style="font-size: 0.7rem; font-weight: 800; color: #3b82f6; margin-top: 0.75rem; display: flex; align-items: center; gap: 0.25rem;">
                <span>📈</span> Nilai Omzet
            </div>
        </div>

        {{-- Total Items Sold Card --}}
        <div style="background: white; padding: 1.25rem; border-radius: 20px; border: 1px solid #f1f5f9; border-left: 4px solid #f59e0b; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); min-width: 0;">
            <h3 style="font-size: 0.7rem; font-weight: 900; color: #94a3b8; text-transform: uppercase; margin: 0 0 0.5rem 0; tracking-spacing: 0.05em;">Produk Terjual</h3>
            <div style="font-size: 1.25rem; font-weight: 900; color: #1e293b; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                {{ number_format($totalQty, 0, ',', '.') }} <span style="font-size: 0.8rem; color: #94a3b8; font-weight: 700;">Qty</span>
            </div>
            <div style="font-size: 0.7rem; font-weight: 800; color: #f59e0b; margin-top: 0.75rem; display: flex; align-items: center; gap: 0.25rem;">
                <span>📦</span> Total Kuantitas
            </div>
        </div>

        {{-- Total Laba Kotor Card (Clickable to show details) --}}
        @if($showLabaCard)
        <div @click="showDetails = !showDetails"
             class="cursor-pointer hover:scale-[1.02] hover:shadow-md transition-all duration-200 select-none"
             style="background: white; padding: 1.25rem; border-radius: 20px; border: 1px solid #f1f5f9; border-left: 4px solid #10b981; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); min-width: 0;">
            <h3 style="font-size: 0.7rem; font-weight: 900; color: #94a3b8; text-transform: uppercase; margin: 0 0 0.5rem 0; tracking-spacing: 0.05em;">Total Laba Kotor</h3>
            <div style="font-size: 1.25rem; font-weight: 900; color: #10b981; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Rp {{ number_format($totalLaba, 0, ',', '.') }}</div>
            <div style="font-size: 0.7rem; font-weight: 800; color: #10b981; margin-top: 0.75rem; display: flex; align-items: center; justify-content: space-between; gap: 0.25rem;">
                <span class="flex items-center gap-1">💵 Klik untuk Rincian</span>
                <span x-text="showDetails ? '▲ Sembunyikan' : '▼ Tampilkan'" style="font-size: 0.65rem; background: #e6fcf5; padding: 0.1rem 0.4rem; border-radius: 9999px;">▼ Tampilkan</span>
            </div>
        </div>
        @endif

        {{-- Unique Products Count Card (Clickable) --}}
        <div onclick="document.getElementById('product-details-section').scrollIntoView({ behavior: 'smooth' })"
             class="cursor-pointer hover:scale-[1.02] transition-all duration-200"
             style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); padding: 1.25rem; border-radius: 20px; border: 1px solid #334155; border-left: 4px solid #a855f7; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); color: white; min-width: 0;">
            <h3 style="font-size: 0.7rem; font-weight: 900; color: #94a3b8; text-transform: uppercase; margin: 0 0 0.5rem 0; tracking-spacing: 0.05em;">Menu/Item Unik</h3>
            <div style="font-size: 1.25rem; font-weight: 900; color: white; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-bottom: 0.25rem;">
                {{ number_format($totalUnique, 0, ',', '.') }} <span style="font-size: 0.8rem; color: #94a3b8; font-weight: 700;">Varian</span>
            </div>
            <div style="margin-top: 0.5rem; display: flex; align-items: center;">
                <span style="font-size: 0.7rem; font-weight: 900; background: rgba(168, 85, 247, 0.2); color: #e9d5ff; padding: 0.15rem 0.6rem; border-radius: 9999px; border: 1px solid rgba(168, 85, 247, 0.3); max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: flex; align-items: center; gap: 0.25rem;">
                    🔍 Rincian Produk
                </span>
            </div>
        </div>
    </div>

    {{-- Hidden Detailed Cards (Clickable expansion) --}}
    @if($showLabaCard)
    <div x-show="showDetails" x-collapse x-transition
         style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-top: -0.5rem; margin-bottom: 1.5rem; padding: 1rem; background: #f8fafc; border-radius: 20px; border: 1px dashed #cbd5e1;">
        
        {{-- Laba IPOS Card --}}
        <div style="background: white; padding: 1.25rem; border-radius: 16px; border: 1px solid #f1f5f9; border-left: 4px solid #10b981; box-shadow: 0 2px 4px rgba(0,0,0,0.02); min-width: 0;">
            <h3 style="font-size: 0.7rem; font-weight: 900; color: #94a3b8; text-transform: uppercase; margin: 0 0 0.5rem 0; tracking-spacing: 0.05em;">Laba IPOS</h3>
            <div style="font-size: 1.15rem; font-weight: 900; color: #10b981; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Rp {{ number_format($totalLabaIpos, 0, ',', '.') }}</div>
            <div style="font-size: 0.65rem; font-weight: 800; color: #10b981; margin-top: 0.75rem; display: flex; align-items: center; gap: 0.25rem;">
                <span>💵</span> Nilai Laba IPOS
            </div>
        </div>

        {{-- Laba Otomax Card --}}
        <div style="background: white; padding: 1.25rem; border-radius: 16px; border: 1px solid #f1f5f9; border-left: 4px solid #06b6d4; box-shadow: 0 2px 4px rgba(0,0,0,0.02); min-width: 0;">
            <h3 style="font-size: 0.7rem; font-weight: 900; color: #94a3b8; text-transform: uppercase; margin: 0 0 0.5rem 0; tracking-spacing: 0.05em;">Laba Otomax</h3>
            <div style="font-size: 1.15rem; font-weight: 900; color: #06b6d4; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Rp {{ number_format($totalLabaOtomax, 0, ',', '.') }}</div>
            <div style="font-size: 0.65rem; font-weight: 800; color: #06b6d4; margin-top: 0.75rem; display: flex; align-items: center; gap: 0.25rem;">
                <span>⚡</span> Nilai Laba Otomax
            </div>
        </div>

        {{-- Laba Tarik Tunai Card --}}
        <div style="background: white; padding: 1.25rem; border-radius: 16px; border: 1px solid #f1f5f9; border-left: 4px solid #6366f1; box-shadow: 0 2px 4px rgba(0,0,0,0.02); min-width: 0;">
            <h3 style="font-size: 0.7rem; font-weight: 900; color: #94a3b8; text-transform: uppercase; margin: 0 0 0.5rem 0; tracking-spacing: 0.05em;">Laba Tarik Tunai</h3>
            <div style="font-size: 1.15rem; font-weight: 900; color: #6366f1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">Rp {{ number_format($totalLabaTarikTunai, 0, ',', '.') }}</div>
            <div style="font-size: 0.65rem; font-weight: 800; color: #6366f1; margin-top: 0.75rem; display: flex; align-items: center; gap: 0.25rem;">
                <span>🏦</span> Laba Tarik Tunai
            </div>
        </div>
    </div>
    @endif
</div>
