<div style="margin-top: 3rem; background: white; border-radius: 16px; border: 1px solid #e2e8f0; overflow: hidden; padding: 1.5rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid #f1f5f9;">
        <div>
            <h3 style="margin: 0; font-size: 1.25rem; font-weight: 800; color: #0f172a; display: flex; align-items: center; gap: 0.5rem;">
                <svg style="width: 1.5rem; height: 1.5rem; color: #0f172a;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                </svg>
                Detail Transaksi: {{ \Carbon\Carbon::parse($this->selectedReport->date)->format('d F Y') }}
            </h3>
            <p style="margin: 0.25rem 0 0 0; font-size: 0.85rem; color: #64748b;">
                Menampilkan data dari file: <span style="font-family: monospace; font-weight: 600;">{{ $this->selectedReport->filename }}</span>
            </p>
        </div>
        <button wire:click="closeDetail" style="background: #f1f5f9; border: 1px solid #e2e8f0; color: #475569; padding: 0.5rem 1rem; border-radius: 8px; font-weight: 700; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; gap: 0.25rem; transition: all 0.2s;" onmouseover="this.style.background='#e2e8f0'" onmouseout="this.style.background='#f1f5f9'">
            <svg style="width: 1rem; height: 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
            Tutup
        </button>
    </div>

    <!-- Search & Summary Stats -->
    <div style="display: flex; flex-direction: column; gap: 1rem; margin-bottom: 1.5rem;">
        <div style="display: flex; gap: 1rem; align-items: center; justify-content: space-between; flex-wrap: wrap;">
            <!-- Search bar -->
            <div style="position: relative; flex: 1; min-width: 300px;">
                <span style="position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); color: #64748b; display: flex; align-items: center;">
                    <svg style="width: 1.1rem; height: 1.1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </span>
                <input type="text" 
                       wire:model.live.debounce.300ms="detailSearch" 
                       placeholder="Cari sales code, nama sales, cabang, nama produk, kategori..." 
                       style="width: 100%; padding: 0.6rem 1rem 0.6rem 2.3rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.85rem; outline: none; transition: border-color 0.2s; color: #1e293b;"
                       onfocus="this.style.borderColor='#3b82f6'"
                       onblur="this.style.borderColor='#cbd5e1'">
            </div>

            <!-- Mini Summary info -->
            @php
                $filteredItems = $this->detailItems;
                $sumQty = $filteredItems->sum('quantity');
                $sumOmset = $filteredItems->sum('amount');
                $sumLaba = $filteredItems->sum('laba');
            @endphp
            <div style="display: flex; gap: 1.5rem; background: #f8fafc; padding: 0.75rem 1.25rem; border-radius: 10px; border: 1px solid #e2e8f0; font-size: 0.85rem; font-weight: 700;">
                <div>
                    <span style="color: #64748b; font-size: 0.7rem; text-transform: uppercase; display: block;">Item Terfilter</span>
                    <span style="color: #0f172a;">{{ number_format($filteredItems->count(), 0, ',', '.') }} baris</span>
                </div>
                <div style="border-left: 1px solid #e2e8f0; padding-left: 1rem;">
                    <span style="color: #64748b; font-size: 0.7rem; text-transform: uppercase; display: block;">Total Qty</span>
                    <span style="color: #0f172a;">{{ number_format($sumQty, 0, ',', '.') }}</span>
                </div>
                <div style="border-left: 1px solid #e2e8f0; padding-left: 1rem;">
                    <span style="color: #64748b; font-size: 0.7rem; text-transform: uppercase; display: block;">Total Omset</span>
                    <span style="color: #3b82f6;">Rp {{ number_format($sumOmset, 0, ',', '.') }}</span>
                </div>
                <div style="border-left: 1px solid #e2e8f0; padding-left: 1rem;">
                    <span style="color: #64748b; font-size: 0.7rem; text-transform: uppercase; display: block;">Total Laba</span>
                    <span style="color: #10b981;">Rp {{ number_format($sumLaba, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; background: white;">
        <div style="max-height: 500px; overflow-y: auto;">
            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem;">
                <thead style="position: sticky; top: 0; background: #f8fafc; z-index: 10; box-shadow: 0 1px 0 #e2e8f0;">
                    <tr style="color: #64748b;">
                        <th style="padding: 0.75rem 1rem; font-weight: 800; cursor: pointer; user-select: none;" wire:click="sortByDetail('sales_code')">
                            Kode Sales {!! $detailSortField === 'sales_code' ? ($detailSortDirection === 'asc' ? '&#8593;' : '&#8595;') : '' !!}
                        </th>
                        <th style="padding: 0.75rem 1rem; font-weight: 800; cursor: pointer; user-select: none;" wire:click="sortByDetail('sales_name')">
                            Nama Sales {!! $detailSortField === 'sales_name' ? ($detailSortDirection === 'asc' ? '&#8593;' : '&#8595;') : '' !!}
                        </th>
                        <th style="padding: 0.75rem 1rem; font-weight: 800; cursor: pointer; user-select: none;" wire:click="sortByDetail('outlet_id')">
                            Cabang {!! $detailSortField === 'outlet_id' ? ($detailSortDirection === 'asc' ? '&#8593;' : '&#8595;') : '' !!}
                        </th>
                        <th style="padding: 0.75rem 1rem; font-weight: 800; cursor: pointer; user-select: none;" wire:click="sortByDetail('item_name')">
                            Nama Produk {!! $detailSortField === 'item_name' ? ($detailSortDirection === 'asc' ? '&#8593;' : '&#8595;') : '' !!}
                        </th>
                        <th style="padding: 0.75rem 1rem; font-weight: 800; cursor: pointer; user-select: none;" wire:click="sortByDetail('category')">
                            Kategori/Jenis {!! $detailSortField === 'category' ? ($detailSortDirection === 'asc' ? '&#8593;' : '&#8595;') : '' !!}
                        </th>
                        <th style="padding: 0.75rem 1rem; font-weight: 800; cursor: pointer; user-select: none; text-align: center;" wire:click="sortByDetail('type')">
                            Tipe {!! $detailSortField === 'type' ? ($detailSortDirection === 'asc' ? '&#8593;' : '&#8595;') : '' !!}
                        </th>
                        <th style="padding: 0.75rem 1rem; font-weight: 800; cursor: pointer; user-select: none; text-align: right;" wire:click="sortByDetail('quantity')">
                            Qty {!! $detailSortField === 'quantity' ? ($detailSortDirection === 'asc' ? '&#8593;' : '&#8595;') : '' !!}
                        </th>
                        <th style="padding: 0.75rem 1rem; font-weight: 800; cursor: pointer; user-select: none; text-align: right;" wire:click="sortByDetail('amount')">
                            Omset {!! $detailSortField === 'amount' ? ($detailSortDirection === 'asc' ? '&#8593;' : '&#8595;') : '' !!}
                        </th>
                        <th style="padding: 0.75rem 1rem; font-weight: 800; cursor: pointer; user-select: none; text-align: right;" wire:click="sortByDetail('laba')">
                            Laba {!! $detailSortField === 'laba' ? ($detailSortDirection === 'asc' ? '&#8593;' : '&#8595;') : '' !!}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($filteredItems as $item)
                        <tr style="border-bottom: 1px solid #f1f5f9;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='transparent'">
                            <td style="padding: 0.75rem 1rem; font-weight: 700; color: #0f172a;">{{ $item->sales_code }}</td>
                            <td style="padding: 0.75rem 1rem; color: #334155;">{{ $item->sales_name }}</td>
                            <td style="padding: 0.75rem 1rem; color: #475569; font-weight: 600;">
                                {{ $item->outlet ? $item->outlet->code . ' - ' . $item->outlet->name : '-' }}
                            </td>
                            <td style="padding: 0.75rem 1rem; color: #475569; max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $item->item_name }}">{{ $item->item_name }}</td>
                            <td style="padding: 0.75rem 1rem; color: #64748b;">{{ $item->category ?: '-' }}</td>
                            <td style="padding: 0.75rem 1rem; text-align: center;">
                                <span style="background: #f1f5f9; color: #475569; padding: 0.2rem 0.5rem; border-radius: 4px; font-size: 0.75rem; font-weight: 700;">
                                    {{ $item->type ?: '-' }}
                                </span>
                            </td>
                            <td style="padding: 0.75rem 1rem; text-align: right; font-weight: 700; color: #0f172a;">{{ number_format($item->quantity, 0, ',', '.') }}</td>
                            <td style="padding: 0.75rem 1rem; text-align: right; font-weight: 700; color: #3b82f6;">Rp {{ number_format($item->amount, 0, ',', '.') }}</td>
                            <td style="padding: 0.75rem 1rem; text-align: right; font-weight: 700; color: #10b981;">Rp {{ number_format($item->laba, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="padding: 3rem; text-align: center; color: #94a3b8; font-style: italic;">
                                Tidak ada data transaksi yang cocok dengan pencarian Anda.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
