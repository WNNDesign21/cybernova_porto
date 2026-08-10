<div style="background: white; padding: 1.5rem; border-radius: 16px; border: 1px solid #e2e8f0; position: sticky; top: 5.5rem;">
    <h3 style="margin: 0 0 1.5rem 0; font-size: 1rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 0.5rem;">
        <svg style="width: 1.2rem; height: 1.2rem; color: #3b82f6;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        Verifikasi Data
    </h3>

    <div style="display: flex; flex-direction: column; gap: 1rem; margin-bottom: 1.5rem;">
        <div>
            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #64748b; margin-bottom: 0.5rem; text-transform: uppercase;">Tanggal Laporan</label>
            <input type="date" wire:model="reportDate" style="width: 100%; padding: 0.6rem 1rem; border-radius: 8px; border: 1px solid #cbd5e1; font-family: inherit; font-size: 0.9rem; font-weight: 600; outline: none;">
        </div>
        
        <div style="background: #f8fafc; padding: 1rem; border-radius: 8px; border: 1px solid #e2e8f0;">
            <div style="font-size: 0.7rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Total Transaksi / Qty</div>
            <div style="font-size: 1.5rem; font-weight: 900; color: #0f172a;">{{ number_format($totalQty, 0, ',', '.') }} <span style="font-size: 0.9rem; color: #94a3b8; font-weight: 600;">Items</span></div>
        </div>

        <div style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); padding: 1rem; border-radius: 8px; color: white;">
            <div style="font-size: 0.7rem; font-weight: 700; opacity: 0.8; text-transform: uppercase;">Total Revenue (Rp)</div>
            <div style="font-size: 1.5rem; font-weight: 900;">{{ number_format($totalAmount, 0, ',', '.') }}</div>
        </div>

        <div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); padding: 1rem; border-radius: 8px; color: white;">
            <div style="font-size: 0.7rem; font-weight: 700; opacity: 0.8; text-transform: uppercase;">Total Laba / Profit (Rp)</div>
            <div style="font-size: 1.5rem; font-weight: 900;">{{ number_format($totalLaba, 0, ',', '.') }}</div>
        </div>
    </div>

    @if($reportFile && count($previewData) > 0)
        <button wire:click="saveReport" wire:loading.attr="disabled" style="width: 100%; background: #0f172a; color: white; border: none; padding: 1rem; border-radius: 12px; font-weight: 800; font-size: 0.95rem; cursor: pointer; transition: all 0.2s; display: flex; justify-content: center; align-items: center; gap: 0.5rem;" onmouseover="this.style.background='#1e293b'" onmouseout="this.style.background='#0f172a'">
            <span wire:loading.remove wire:target="saveReport">Simpan Laporan Sekarang</span>
            <span wire:loading wire:target="saveReport">Menyimpan...</span>
        </button>
    @else
        <button disabled style="width: 100%; background: #f1f5f9; color: #94a3b8; border: none; padding: 1rem; border-radius: 12px; font-weight: 800; font-size: 0.95rem; cursor: not-allowed;">
            Pilih File Terlebih Dahulu
        </button>
    @endif
</div>
