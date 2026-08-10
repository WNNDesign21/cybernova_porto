{{-- Bulk Actions Panel --}}
<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:16px;padding:1rem 1.25rem;margin-bottom:1.25rem;display:flex;align-items:center;justify-content:between;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
    <div style="display:flex;align-items:center;gap:0.75rem;">
        <input type="checkbox" wire:model.live="selectAll" id="master-select-all" style="width:1.2rem;height:1.2rem;cursor:pointer;border-radius:4px;">
        <label for="master-select-all" style="font-size:0.82rem;font-weight:800;color:#334155;cursor:pointer;user-select:none;">
            Pilih Semua Absensi Halaman Ini
        </label>
    </div>
    @if(count($selectedIds) > 0)
    <div style="display:flex;align-items:center;gap:0.5rem;">
        <span style="font-size:0.78rem;font-weight:800;color:#2563eb;margin-right:0.5rem;">⚡ {{ count($selectedIds) }} Terpilih</span>
        @if($activeTab === 'tier2')
        <button wire:click="rejectSelected" wire:confirm="Tolak semua absensi terpilih?"
                style="background:#fef2f2;color:#ef4444;border:1px solid #fca5a5;border-radius:10px;padding:0.5rem 1rem;font-weight:800;font-size:0.75rem;cursor:pointer;transition:all 0.15s;"
                onmouseover="this.style.background='#fee2e2'" onmouseout="this.style.background='#fef2f2'">
            ❌ Tolak Semua
        </button>
        <button wire:click="approveSelected" wire:confirm="Setujui final semua absensi terpilih?"
                style="background:#0f172a;color:white;border:none;border-radius:10px;padding:0.5rem 1rem;font-weight:800;font-size:0.75rem;cursor:pointer;transition:all 0.15s;"
                onmouseover="this.style.background='#10b981'" onmouseout="this.style.background='#0f172a'">
            ✅ Setujui Semua
        </button>
        @endif
    </div>
    @endif
</div>
