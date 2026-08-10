{{-- Section 3: Modal Rekan Kerja Jaga --}}
@if($showGuardsModal && !empty($guardsListEmployees))
    <div class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/40 backdrop-blur-md p-4 animate-fade-in">
        <div class="fixed inset-0" wire:click="closeGuardsModal"></div>
        <div class="relative bg-white rounded-[24px] w-full max-w-[450px] overflow-hidden shadow-2xl border border-slate-100 animate-scale-up z-10">
            
            {{-- Modal Header --}}
            <div style="background: #f8fafc; border-bottom: 1px solid #f1f5f9; padding: 1.25rem 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h4 style="font-size: 0.95rem; font-weight: 800; color: #0f172a; margin: 0;">Rekan Jaga Bersama</h4>
                    <p style="color: #64748b; font-size: 0.72rem; margin-top: 0.15rem;">{{ \Carbon\Carbon::parse($guardsListDate)->translatedFormat('d F Y') }}</p>
                </div>
                <button wire:click="closeGuardsModal" 
                        style="background: transparent; color: #64748b; border: none; font-size: 1.25rem; font-weight: 700; cursor: pointer;">
                    &times;
                </button>
            </div>

            {{-- Modal Body --}}
            <div style="padding: 1.5rem; display: flex; flex-direction: column; gap: 0.75rem; max-height: 250px; overflow-y: auto;">
                @foreach($guardsListEmployees as $g)
                    @php
                        $guardPhoto = 'https://ui-avatars.com/api/?name=' . urlencode($g['name']) . '&background=f1f5f9&color=475569&bold=true';
                    @endphp
                    <div style="display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem; border-radius: 12px; background: #fafafa; border: 1px solid #f5f5f5;">
                        <img src="{{ $guardPhoto }}" alt="{{ $g['name'] }}" style="width: 2.25rem; height: 2.25rem; border-radius: 8px; object-fit: cover;">
                        <div>
                            <div style="font-size: 0.78rem; font-weight: 800; color: #1e293b;">{{ $g['name'] }}</div>
                            <div style="font-size: 0.68rem; font-weight: 600; color: #94a3b8; margin-top: 0.05rem;">{{ $g['employee_code'] }} • {{ $g['position'] }}</div>
                            <div style="font-size: 0.65rem; font-weight: 700; color: #3b82f6; margin-top: 0.05rem;">{{ $g['status'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Modal Footer --}}
            <div style="background: #f8fafc; border-top: 1px solid #f1f5f9; padding: 1rem 1.5rem; display: flex; justify-content: flex-end;">
                <button wire:click="closeGuardsModal" 
                        style="background: #0f172a; color: white; border: none; padding: 0.5rem 1rem; border-radius: 8px; font-size: 0.75rem; font-weight: 800; cursor: pointer;">
                    Tutup
                </button>
            </div>

        </div>
    </div>
@endif
