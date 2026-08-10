{{-- Partial: Product Details Table + Pagination --}}
<div id="product-details-section" class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 p-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h3 class="font-black text-slate-800 text-sm">Daftar Detail Penjualan Produk</h3>
            <p class="text-[10px] text-slate-400 font-bold mt-0.5">Analisis rinci kuantitas, nominal, rata-rata harga, dan agen terbaik</p>
        </div>

        {{-- Search & Limit Controls --}}
        <div class="flex flex-wrap items-center gap-3">
            {{-- Limit Select --}}
            <div class="flex items-center gap-2">
                <label class="text-[9px] font-black text-slate-400 uppercase tracking-wider">Tampilkan</label>
                <select wire:model.live="perPage" 
                        class="bg-slate-50 border border-slate-200 text-xs font-bold text-slate-700 px-3 py-2 rounded-xl outline-none cursor-pointer focus:border-blue-500 focus:bg-white transition-all">
                    <option value="10">10 Baris</option>
                    <option value="50">50 Baris</option>
                    <option value="100">100 Baris</option>
                    <option value="200">200 Baris</option>
                    <option value="500">500 Baris</option>
                    <option value="1000">1000 Baris</option>
                </select>
            </div>

            {{-- Live Search Bar --}}
            <div style="position: relative; width: 280px;">
                <span style="position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 0.95rem;">🔍</span>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari nama produk..."
                       style="width: 100%; border: 1px solid #e2e8f0; border-radius: 14px; padding: 0.55rem 0.75rem 0.55rem 2.25rem; font-size: 0.8rem; font-weight: 600; color: #334155; outline: none; background: #f8fafc; transition: all 0.15s;"
                       onfocus="this.style.background='white'; this.style.borderColor='#3b82f6'; this.style.boxShadow='0 0 0 3px rgba(59, 130, 246, 0.1)';"
                       onblur="this.style.background='#f8fafc'; this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                @if($search)
                    <button wire:click="$set('search', '')" style="position: absolute; right: 0.85rem; top: 50%; transform: translateY(-50%); background: none; border: none; color: #94a3b8; cursor: pointer; font-size: 0.8rem; font-weight: bold; padding: 0;">✖</button>
                @endif
            </div>
        </div>
    </div>

    <div class="overflow-x-auto rounded-2xl border border-slate-100">
        <table class="w-full text-left border-collapse" style="font-size: 0.8rem;">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-100 text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                    <th class="py-4 px-5 cursor-pointer select-none transition-colors hover:text-slate-800" wire:click="setSort('item_name')">
                        Nama Produk
                        @if($sortBy === 'item_name')
                            <span class="ml-1 text-blue-500">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                        @endif
                    </th>
                    <th class="py-4 px-5 cursor-pointer select-none transition-colors hover:text-slate-800" wire:click="setSort('category')">
                        Kategori
                        @if($sortBy === 'category')
                            <span class="ml-1 text-blue-500">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                        @endif
                    </th>
                    <th class="py-4 px-5 cursor-pointer select-none transition-colors hover:text-slate-800" wire:click="setSort('type')">
                        Tipe
                        @if($sortBy === 'type')
                            <span class="ml-1 text-blue-500">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                        @endif
                    </th>
                    <th class="py-4 px-5 text-right cursor-pointer select-none transition-colors hover:text-slate-800" wire:click="setSort('total_qty')">
                        Qty Terjual
                        @if($sortBy === 'total_qty')
                            <span class="ml-1 text-blue-500">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                        @endif
                    </th>
                    <th class="py-4 px-5 text-right cursor-pointer select-none transition-colors hover:text-slate-800" wire:click="setSort('total_amount')">
                        Total Omzet
                        @if($sortBy === 'total_amount')
                            <span class="ml-1 text-blue-500">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                        @endif
                    </th>
                    <th class="py-4 px-5 text-right font-bold text-slate-400">Rata-rata Harga</th>
                    <th class="py-4 px-5 font-bold text-slate-400">Best Sales Agent</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs font-semibold">
                @forelse($this->productDetails as $product)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="py-3.5 px-5">
                            <div class="font-black text-slate-800 max-w-[240px] truncate" title="{{ $product->item_name }}">{{ $product->item_name }}</div>
                        </td>
                        <td class="py-3.5 px-5">
                            <span class="bg-slate-100 text-slate-600 px-2.5 py-0.5 rounded-md text-[9px] font-black uppercase tracking-wider border border-slate-200/40">
                                {{ $product->category ?: '-' }}
                            </span>
                        </td>
                        <td class="py-3.5 px-5 text-slate-500">
                            {{ $product->type ?: '-' }}
                        </td>
                        <td class="py-3.5 px-5 text-right font-black text-blue-600 font-mono">
                            {{ number_format($product->total_qty, 0, ',', '.') }}
                        </td>
                        <td class="py-3.5 px-5 text-right font-black text-emerald-600 font-mono">
                            Rp {{ number_format($product->total_amount, 0, ',', '.') }}
                        </td>
                        <td class="py-3.5 px-5 text-right text-slate-700 font-mono">
                            Rp {{ number_format($product->total_qty > 0 ? ($product->total_amount / $product->total_qty) : 0, 0, ',', '.') }}
                        </td>
                        <td class="py-3.5 px-5">
                            @if($product->best_agent_name !== '-')
                                <div class="flex items-center gap-1.5">
                                    <span class="text-slate-800 font-bold">{{ $product->best_agent_name }}</span>
                                    <span class="bg-amber-100 text-amber-800 px-1.5 py-0.2 rounded text-[8px] font-black font-mono">
                                        {{ $product->best_agent_qty }} pcs
                                    </span>
                                </div>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-400 font-black italic">
                            Tidak ada data penjualan produk yang ditemukan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Custom Pagination --}}
    @if($this->productDetails->hasPages())
        <div class="mt-6 pt-4 border-t border-slate-100">
            {{ $this->productDetails->links(data: ['scrollTo' => false]) }}
        </div>
    @endif
</div>
