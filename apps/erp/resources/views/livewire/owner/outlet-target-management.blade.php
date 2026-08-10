<div>
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-white p-6 rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 mb-6">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="flex h-2 w-2 rounded-full bg-blue-500 animate-pulse"></span>
                <span class="text-[10px] font-black text-blue-600 uppercase tracking-widest">Pengaturan Target Outlet & KPI</span>
            </div>
            <h2 class="text-2xl font-black text-slate-800 tracking-tight">Manajemen Target Cabang</h2>
            <p class="text-xs font-semibold text-slate-400 mt-0.5">Tentukan nilai target dasar harian & persentase kenaikan target bulanan.</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <!-- Filter Bulan & Tahun & Outlet -->
            <div class="flex items-center bg-slate-50 border border-slate-200 px-3 py-2 rounded-2xl gap-2">
                <select wire:model.live="month" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
                    @foreach(range(1, 12) as $m)
                        <option value="{{ sprintf('%02d', $m) }}">{{ \Carbon\Carbon::create(null, $m)->translatedFormat('F') }}</option>
                    @endforeach
                </select>
                <div class="w-px h-4 bg-slate-200"></div>
                <select wire:model.live="year" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
                    @foreach(range(\Carbon\Carbon::now()->year, \Carbon\Carbon::now()->year - 2) as $yVal)
                        <option value="{{ $yVal }}">{{ $yVal }}</option>
                    @endforeach
                </select>
                <div class="w-px h-4 bg-slate-200"></div>
                <select wire:model.live="selectedOutletId" class="border-0 bg-transparent text-xs font-extrabold text-slate-700 outline-none cursor-pointer">
                    <option value="">Semua Outlet</option>
                    @foreach($allOutlets as $ot)
                        <option value="{{ $ot->id }}">{{ $ot->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Action Buttons -->
            <button wire:click="recommendBaseline" class="flex items-center gap-1.5 bg-amber-500 hover:bg-amber-600 text-white font-extrabold text-xs px-4 py-2.5 rounded-2xl shadow-sm transition-all cursor-pointer">
                Rekomendasikan Baseline (3 Bln Lalu)
            </button>

            <button wire:click="copyFromLastMonth" class="flex items-center gap-1.5 bg-slate-600 hover:bg-slate-700 text-white font-extrabold text-xs px-4 py-2.5 rounded-2xl shadow-sm transition-all cursor-pointer">
                Salin dari Bulan Lalu
            </button>

            <!-- Excel Export Button -->
            <button wire:click="exportExcel" class="flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs px-4 py-2.5 rounded-2xl shadow-sm transition-all cursor-pointer">
                Ekspor Excel
            </button>

            <!-- Excel Import Button -->
            <div class="relative bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs px-4 py-2.5 rounded-2xl shadow-sm transition-all cursor-pointer flex items-center justify-center gap-1.5 overflow-hidden">
                <input type="file" wire:model="excelFile" wire:change="importExcel" accept=".xlsx" class="absolute inset-0 opacity-0 cursor-pointer z-10">
                <span>Impor Excel</span>
                <div wire:loading wire:target="excelFile" class="absolute inset-0 bg-blue-600 flex items-center justify-center z-20">
                    <span class="w-3.5 h-3.5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Notifications -->
    @if (session()->has('message'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-2xl text-xs font-semibold mb-6">
            {{ session('message') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-700 px-4 py-3 rounded-2xl text-xs font-semibold mb-6">
            {{ session('error') }}
        </div>
    @endif

    <!-- Target Table Matrix -->
    <div class="bg-white rounded-3xl border border-slate-100 shadow-sm shadow-slate-100/40 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/50 text-[10px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                        <th class="py-3 px-6">Nama Cabang / Kode</th>
                        <th class="py-3 px-6">Target Otomax (Rp)</th>
                        <th class="py-3 px-6">Kenaikan Otomax (%)</th>
                        <th class="py-3 px-6">Target IPOS (Rp)</th>
                        <th class="py-3 px-6">Kenaikan IPOS (%)</th>
                        <th class="py-3 px-6">Target Tarik Tunai (Rp)</th>
                        <th class="py-3 px-6">Kenaikan Tarik Tunai (%)</th>
                        <th class="py-3 px-6 text-center">Jumlah Karyawan</th>
                        <th class="py-3 px-6 text-center">Target Jenis & Merek</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs font-semibold text-slate-600">
                    @foreach($outlets as $outlet)
                        <tr wire:key="outlet-target-{{ $outlet->id }}">
                            <td class="py-3.5 px-6">
                                <div class="font-black text-slate-800">{{ $outlet->name }}</div>
                                <div class="text-[9px] text-slate-400 font-mono">{{ $outlet->code }}</div>
                            </td>
                            <!-- Otomax -->
                            <td class="py-3.5 px-6">
                                <input type="number" step="0.01" wire:model.live="targets.{{ $outlet->id }}.target_otomax" class="w-32 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-xl outline-none font-bold text-slate-700">
                                <span class="text-[10px] text-blue-500 font-bold block mt-1">
                                    Rp {{ number_format((float) ($targets[$outlet->id]['target_otomax'] ?? 0), 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6">
                                <input type="number" step="0.01" wire:model="targets.{{ $outlet->id }}.growth_otomax" class="w-20 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-xl outline-none font-bold text-slate-700">
                            </td>
                            <!-- IPOS -->
                            <td class="py-3.5 px-6">
                                <input type="number" step="0.01" wire:model.live="targets.{{ $outlet->id }}.target_ipos" class="w-32 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-xl outline-none font-bold text-slate-700">
                                <span class="text-[10px] text-blue-500 font-bold block mt-1">
                                    Rp {{ number_format((float) ($targets[$outlet->id]['target_ipos'] ?? 0), 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6">
                                <input type="number" step="0.01" wire:model="targets.{{ $outlet->id }}.growth_ipos" class="w-20 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-xl outline-none font-bold text-slate-700">
                            </td>
                            <!-- Tarik Tunai -->
                            <td class="py-3.5 px-6">
                                <input type="number" step="0.01" wire:model.live="targets.{{ $outlet->id }}.target_tarik_tunai" class="w-32 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-xl outline-none font-bold text-slate-700">
                                <span class="text-[10px] text-blue-500 font-bold block mt-1">
                                    Rp {{ number_format((float) ($targets[$outlet->id]['target_tarik_tunai'] ?? 0), 0, ',', '.') }}
                                </span>
                            </td>
                            <td class="py-3.5 px-6">
                                <input type="number" step="0.01" wire:model="targets.{{ $outlet->id }}.growth_tarik_tunai" class="w-20 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-xl outline-none font-bold text-slate-700">
                            </td>
                            <!-- Karyawan -->
                            <td class="py-3.5 px-6 text-center">
                                <input type="number" wire:model="targets.{{ $outlet->id }}.employee_count" class="w-20 text-center bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-xl outline-none font-bold text-slate-700">
                            </td>
                            <!-- Target Jenis / Merek -->
                            <td class="py-3.5 px-6 text-center">
                                <div class="flex flex-col gap-1.5 items-center">
                                    @php $oProductTargets = $productTargets->get($outlet->id, collect()); @endphp
                                    @foreach($oProductTargets as $pt)
                                        <div class="inline-flex items-center gap-1.5 bg-slate-100 border border-slate-200 px-2.5 py-1 rounded-xl text-[10px] font-bold text-slate-700">
                                            <span class="px-1.5 py-0.5 rounded text-[8px] uppercase tracking-wider {{ $pt->target_type === 'brand' ? 'bg-purple-100 text-purple-700' : 'bg-emerald-100 text-emerald-700' }}">
                                                {{ $pt->target_type === 'brand' ? 'Merek' : 'Jenis' }}
                                            </span>
                                            <span>{{ $pt->target_name }}</span>
                                            <span class="text-blue-600 font-extrabold">Rp {{ number_format($pt->target_amount, 0, ',', '.') }} / {{ $pt->target_qty }} pcs</span>
                                            <button wire:click="editProductTarget({{ $pt->id }})" class="text-slate-400 hover:text-blue-600 font-bold ml-1">✏️</button>
                                            <button wire:click="deleteProductTarget({{ $pt->id }})" class="text-slate-400 hover:text-red-600 font-bold">🗑️</button>
                                        </div>
                                    @endforeach

                                    <button wire:click="openProductTargetModal({{ $outlet->id }})" class="inline-flex items-center gap-1 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-700 font-black text-[10px] px-2.5 py-1 rounded-xl cursor-pointer transition-all">
                                        <span>➕ Target Jenis / Merek</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Footer Actions -->
        <div class="p-6 border-t border-slate-100 bg-white flex justify-end gap-3">
            <button wire:click="save" class="flex items-center gap-1.5 bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs px-6 py-3 rounded-2xl shadow-sm transition-all cursor-pointer">
                Simpan Target Bulanan
            </button>
        </div>
    </div>

    <!-- Modal Form Target Jenis / Merek Barang -->
    @if($showProductTargetModal)
        <div class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl shadow-2xl border border-slate-100 w-full max-w-md overflow-hidden p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="font-black text-sm text-slate-800 uppercase tracking-wide">
                        🎯 {{ $editingProductTargetId ? 'Edit Target Jenis / Merek' : 'Tambah Target Jenis / Merek Barang' }}
                    </h3>
                    <button wire:click="$set('showProductTargetModal', false)" class="text-slate-400 hover:text-slate-600 font-bold text-lg cursor-pointer">×</button>
                </div>

                <form wire:submit.prevent="saveProductTarget" class="space-y-3 text-xs font-semibold">
                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Tipe Target *</label>
                        <select wire:model="productTargetType" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl outline-none font-bold text-slate-800">
                            <option value="category">Jenis Barang (Category)</option>
                            <option value="brand">Merek Barang (Brand)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Nama Jenis / Merek Barang *</label>
                        <input type="text" wire:model="productTargetName" placeholder="Contoh: Aksesoris, Sembako, Samsung, Robot" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl outline-none font-bold text-slate-800">
                        @error('productTargetName') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Target Nominal (Rp)</label>
                            <input type="number" step="0.01" wire:model="productTargetAmount" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl outline-none font-bold text-slate-800">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Target Kuantitas (Pcs)</label>
                            <input type="number" wire:model="productTargetQty" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl outline-none font-bold text-slate-800">
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-black text-slate-400 uppercase tracking-wider mb-1">Target Kenaikan / Growth (%)</label>
                        <input type="number" step="0.01" wire:model="productTargetGrowth" class="w-full bg-slate-50 border border-slate-200 px-3 py-2 rounded-xl outline-none font-bold text-slate-800">
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" wire:click="$set('showProductTargetModal', false)" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl font-bold">Batal</button>
                        <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-black">Simpan Target</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
