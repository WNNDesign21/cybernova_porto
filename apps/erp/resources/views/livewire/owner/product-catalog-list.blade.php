<div class="bg-white rounded-3xl border border-slate-100 shadow-sm overflow-hidden p-6">
    {{-- TAB SWITCHER --}}
    <div class="flex items-center gap-2 border-b border-slate-100 pb-4 mb-6">
        <button wire:click="setTab('ipos')" class="flex items-center gap-2 px-5 py-2.5 rounded-2xl text-xs font-black transition-all cursor-pointer {{ $activeTab === 'ipos' ? 'bg-emerald-600 text-white shadow-sm shadow-emerald-600/30' : 'bg-slate-50 text-slate-500 hover:bg-slate-100' }}">
            📦 Kategori IPOS (Toko Fisik)
        </button>
        <button wire:click="setTab('otomax')" class="flex items-center gap-2 px-5 py-2.5 rounded-2xl text-xs font-black transition-all cursor-pointer {{ $activeTab === 'otomax' ? 'bg-blue-600 text-white shadow-sm shadow-blue-600/30' : 'bg-slate-50 text-slate-500 hover:bg-slate-100' }}">
            ⚡ Kategori Otomax (Pulsa / Data / E-Money)
        </button>
    </div>

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        {{-- Search --}}
        <div class="relative flex-1 max-w-md">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                <i data-lucide="search" class="w-4 h-4"></i>
            </span>
            <input type="text"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Cari kode, nama produk, kategori, atau merek..."
                   class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition-colors">
        </div>
        {{-- Actions --}}
        <div class="flex items-center gap-3 flex-wrap">
            <select wire:model.live="perPage" class="bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-4 text-xs font-semibold focus:outline-none">
                <option value="10">10 Baris</option>
                <option value="25">25 Baris</option>
                <option value="50">50 Baris</option>
                <option value="100">100 Baris</option>
            </select>
            {{-- Download Template --}}
            <button type="button" onclick="window.location.href='{{ route('product-catalog.template') }}'" class="flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 px-4 py-2.5 rounded-xl text-xs font-black transition-all cursor-pointer">
                <i data-lucide="download" class="w-4 h-4"></i>
                Template
            </button>
            {{-- Upload Data --}}
            <button wire:click="openUploadModal" class="flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2.5 rounded-xl text-xs font-black transition-all shadow-sm shadow-emerald-600/20 cursor-pointer">
                <i data-lucide="upload" class="w-4 h-4"></i>
                Upload Data
            </button>
        </div>
    </div>

    <!-- Table -->
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-left text-xs">
            <thead>
                <tr class="border-b border-slate-100 text-slate-400 font-extrabold uppercase bg-slate-50/50">
                    <th class="py-3 px-4">Gambar</th>
                    <th class="py-3 px-4 cursor-pointer hover:text-slate-700 transition-colors" wire:click="sortBy('item_code')">
                        Kode Item
                        @if($sortField === 'item_code')
                            <i data-lucide="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="inline w-3 h-3 ml-1"></i>
                        @endif
                    </th>
                    <th class="py-3 px-4 cursor-pointer hover:text-slate-700 transition-colors" wire:click="sortBy('item_name')">
                        Nama Item
                        @if($sortField === 'item_name')
                            <i data-lucide="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="inline w-3 h-3 ml-1"></i>
                        @endif
                    </th>
                    <th class="py-3 px-4 cursor-pointer hover:text-slate-700 transition-colors" wire:click="sortBy('category')">
                        Jenis / Kategori
                        @if($sortField === 'category')
                            <i data-lucide="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="inline w-3 h-3 ml-1"></i>
                        @endif
                    </th>
                    <th class="py-3 px-4 cursor-pointer hover:text-slate-700 transition-colors" wire:click="sortBy('brand')">
                        Merek
                        @if($sortField === 'brand')
                            <i data-lucide="{{ $sortDirection === 'asc' ? 'chevron-up' : 'chevron-down' }}" class="inline w-3 h-3 ml-1"></i>
                        @endif
                    </th>
                    <th class="py-3 px-4">Terdaftar Pada</th>
                    <th class="py-3 px-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse($products as $product)
                    <tr class="hover:bg-slate-50/30 transition-colors">
                        <td class="py-3.5 px-4">
                            @if($product->image_path)
                                <img src="{{ asset('storage/' . $product->image_path) }}" 
                                     alt="{{ $product->item_name }}" 
                                     wire:click="openImageModal('{{ asset('storage/' . $product->image_path) }}', '{{ addslashes($product->item_name) }}')"
                                     class="w-10 h-10 object-cover rounded-xl border border-slate-200 shadow-sm cursor-pointer hover:opacity-85 hover:scale-105 transition-all"
                                     title="Klik untuk melihat gambar besar">
                            @else
                                <div class="w-10 h-10 bg-slate-100 rounded-xl border border-slate-200/60 flex items-center justify-center text-slate-400">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                </div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 font-mono font-bold text-slate-500">{{ $product->item_code }}</td>
                        <td class="py-3.5 px-4 font-semibold text-slate-800">{{ $product->item_name }}</td>
                        <td class="py-3.5 px-4 text-slate-500">
                            @if($product->category)
                                <span class="bg-blue-50 text-blue-600 px-2.5 py-1 rounded-lg font-bold text-[10px]">{{ $product->category }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-slate-500">
                            @if($product->brand)
                                <span class="bg-slate-100 text-slate-700 px-2.5 py-1 rounded-lg font-bold text-[10px]">{{ $product->brand }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-slate-400 font-medium">{{ $product->created_at->format('d M Y H:i') }}</td>
                        <td class="py-3.5 px-4 text-center">
                            <button wire:click="openEditModal({{ $product->id }})" class="p-2 bg-slate-100 hover:bg-blue-50 hover:text-blue-600 text-slate-600 rounded-xl transition-all cursor-pointer inline-flex items-center justify-center" title="Edit Produk & Gambar">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-400 font-semibold">
                            <i data-lucide="package" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
                            Belum ada katalog produk. Silakan upload file Excel menggunakan tombol Upload Data.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-6">
        {{ $products->links() }}
    </div>

    {{-- ===== MODAL UPLOAD DATA ===== --}}
    @if($showUploadModal)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-center justify-center z-50 p-4">
        <div class="bg-white w-full max-w-[480px] rounded-3xl shadow-xl shadow-slate-900/10 overflow-hidden">
            {{-- Header --}}
            <div class="flex items-center justify-between p-5 border-b border-slate-100 bg-slate-50">
                <div>
                    <h3 class="text-sm font-black text-slate-900">Upload Data Katalog</h3>
                    <p class="text-[10px] text-slate-400 font-semibold mt-0.5">Format: .xlsx, .xls, .csv — Maks. 5MB</p>
                </div>
                <button wire:click="closeUploadModal" class="text-slate-400 hover:text-slate-600 cursor-pointer p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="p-6 space-y-5">
                {{-- Hasil import --}}
                @if(!empty($uploadResult))
                    @if($uploadResult['success'])
                        @php
                            $importedCount = $uploadResult['count'] ?? 0;
                            $skippedCount  = $uploadResult['skipped'] ?? 0;
                        @endphp

                        @if($importedCount > 0 && $skippedCount == 0)
                            <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-4 flex items-start gap-3">
                                <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5"></i>
                                <div>
                                    <p class="text-xs font-black text-emerald-800">Import Berhasil Sempurna!</p>
                                    <p class="text-[11px] text-emerald-700 font-semibold mt-0.5">Seluruh {{ $importedCount }} data produk berhasil diproses tanpa kendala.</p>
                                </div>
                            </div>
                        @elseif($importedCount > 0 && $skippedCount > 0)
                            <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 flex items-start gap-3">
                                <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 flex-shrink-0 mt-0.5"></i>
                                <div>
                                    <p class="text-xs font-black text-amber-900">Import Selesai dengan Catatan</p>
                                    <p class="text-[11px] text-amber-800 font-semibold mt-0.5">{{ $importedCount }} data berhasil diproses, namun terdapat {{ $skippedCount }} data yang ditolak.</p>
                                </div>
                            </div>
                        @else
                            <div class="bg-red-50 border border-red-200 rounded-2xl p-4 flex items-start gap-3">
                                <i data-lucide="x-circle" class="w-5 h-5 text-red-600 flex-shrink-0 mt-0.5"></i>
                                <div>
                                    <p class="text-xs font-black text-red-800">Import Ditolak!</p>
                                    <p class="text-[11px] text-red-700 font-semibold mt-0.5">Tidak ada data baru yang dimasukkan. Seluruh {{ $skippedCount }} data ditolak karena tidak memenuhi kriteria metode import.</p>
                                </div>
                            </div>
                        @endif

                        {{-- List Rincian Data Ditolak --}}
                        @if(!empty($uploadResult['skippedDetails']))
                            <div class="space-y-2 mt-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-black text-rose-700 uppercase tracking-wider">Rincian Data Ditolak ({{ count($uploadResult['skippedDetails']) }} Baris):</span>
                                </div>
                                <div class="max-h-48 overflow-y-auto border border-rose-200 rounded-2xl bg-rose-50/50 p-2 space-y-1.5 divide-y divide-rose-100">
                                    @foreach($uploadResult['skippedDetails'] as $detail)
                                        <div class="pt-1.5 first:pt-0 text-xs text-rose-900 flex items-start gap-2">
                                            <span class="bg-rose-200 text-rose-800 font-mono text-[10px] font-black px-1.5 py-0.5 rounded shrink-0">Baris {{ $detail['row'] }}</span>
                                            <div class="flex-1">
                                                <span class="font-black">{{ $detail['code'] }}</span> - <span>{{ $detail['name'] }}</span>
                                                <p class="text-[11px] font-semibold text-rose-700 mt-0.5">{{ $detail['reason'] }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @else
                        <div class="bg-red-50 border border-red-200 rounded-2xl p-4 flex items-start gap-3">
                            <i data-lucide="alert-circle" class="w-5 h-5 text-red-500 flex-shrink-0 mt-0.5"></i>
                            <div>
                                <p class="text-xs font-black text-red-700">Import Gagal</p>
                                <p class="text-[11px] text-red-600 font-semibold mt-0.5">{{ $uploadResult['message'] }}</p>
                            </div>
                        </div>
                    @endif
                @endif

                {{-- File Input --}}
                @if(empty($uploadResult) || !($uploadResult['success'] ?? false))
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1.5">Metode Import <span class="text-red-500">*</span></label>
                    <select wire:model="importMode" class="w-full bg-slate-50 border border-slate-200 rounded-xl py-2.5 px-3.5 text-xs font-bold text-slate-800 focus:outline-none focus:border-blue-500 mb-1">
                        <option value="">-- Pilih Metode --</option>
                        <option value="create">Create</option>
                        <option value="update">Update</option>
                    </select>
                    @error('importMode') <span class="text-red-500 text-[10px] font-bold mb-3 block">{{ $message }}</span> @enderror

                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Pilih File <span class="text-red-500">*</span></label>
                    <label for="upload-file-input" class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-slate-200 rounded-2xl bg-slate-50 hover:bg-slate-100 cursor-pointer transition-colors">
                        @if($uploadFile)
                            <i data-lucide="file-spreadsheet" class="w-8 h-8 text-emerald-500 mb-2"></i>
                            <span class="text-xs font-bold text-slate-700">{{ $uploadFile->getClientOriginalName() }}</span>
                            <span class="text-[10px] text-slate-400 mt-0.5">{{ number_format($uploadFile->getSize() / 1024, 1) }} KB</span>
                        @else
                            <i data-lucide="upload-cloud" class="w-8 h-8 text-slate-300 mb-2"></i>
                            <span class="text-xs font-semibold text-slate-400">Klik untuk pilih file Excel / CSV</span>
                        @endif
                        <input id="upload-file-input" wire:key="product-file-input" type="file" wire:model="uploadFile" accept=".xlsx,.xls,.csv" class="hidden">
                    </label>
                    @error('uploadFile') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                </div>

                {{-- Info --}}
                <div class="bg-blue-50 border border-blue-100 rounded-2xl p-3 text-[10px] text-blue-700 font-semibold leading-relaxed">
                    <strong>Format kolom wajib:</strong> item_code, item_name, category, brand, source_type<br>
                    <strong>Mode Create:</strong> Hanya membuat data baru. Jika kode terdaftar, data ditolak.<br>
                    <strong>Mode Update:</strong> Hanya memperbarui data terdaftar. Jika kode tidak ada, data ditolak.
                </div>
                @endif

                {{-- Actions --}}
                <div class="flex gap-3 justify-end pt-2">
                    @if(!empty($uploadResult))
                        <button wire:click="resetUploadForm" type="button" class="bg-slate-100 hover:bg-slate-200 text-slate-700 px-5 py-2.5 rounded-xl text-xs font-extrabold transition-all cursor-pointer">
                            Upload Berkas Lain
                        </button>
                    @endif
                    <button wire:click="closeUploadModal" type="button" class="bg-slate-900 hover:bg-slate-800 text-white px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        {{ !empty($uploadResult) && ($uploadResult['success'] ?? false) ? 'Tutup' : 'Batal' }}
                    </button>
                    @if(empty($uploadResult) || !($uploadResult['success'] ?? false))
                        <button type="button" wire:click="importProducts" @if(!$uploadFile) disabled @endif class="bg-emerald-600 hover:bg-emerald-700 disabled:bg-slate-300 disabled:cursor-not-allowed text-white px-5 py-2.5 rounded-xl text-xs font-black transition-all shadow-sm cursor-pointer">
                            <span wire:loading.remove wire:target="importProducts">Proses Import</span>
                            <span wire:loading wire:target="importProducts" class="flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                                Memproses...
                            </span>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- ===== MODAL EDIT PRODUK & GAMBAR ===== --}}
    @if($showEditModal)
    <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-center justify-center z-50 p-4">
        <div class="bg-white w-full max-w-[500px] rounded-3xl shadow-xl shadow-slate-900/10 overflow-hidden">
            <div class="flex items-center justify-between p-5 border-b border-slate-100 bg-slate-50">
                <div>
                    <h3 class="text-sm font-black text-slate-900">Edit Produk & Gambar</h3>
                    <p class="text-[10px] text-slate-400 font-semibold mt-0.5">Kode Item: <span class="font-mono font-bold text-slate-700">{{ $editItemCode }}</span></p>
                </div>
                <button wire:click="closeEditModal" class="text-slate-400 hover:text-slate-600 cursor-pointer p-1">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form wire:submit.prevent="saveProduct" class="p-6 space-y-4">
                {{-- Preview & Upload Gambar --}}
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-2">Gambar Produk</label>
                    <div class="flex items-center gap-4">
                        <div class="w-20 h-20 bg-slate-50 border border-slate-200 rounded-2xl overflow-hidden flex items-center justify-center flex-shrink-0">
                            @if($editImage)
                                <img src="{{ $editImage->temporaryUrl() }}" class="w-full h-full object-cover">
                            @elseif($existingImagePath)
                                <img src="{{ asset('storage/' . $existingImagePath) }}" class="w-full h-full object-cover">
                            @else
                                <div class="text-slate-300 flex flex-col items-center">
                                    <i data-lucide="image" class="w-6 h-6"></i>
                                    <span class="text-[9px] mt-1 font-bold">No Image</span>
                                </div>
                            @endif
                        </div>
                        <div class="flex-1">
                            <input type="file" wire:model="editImage" accept="image/*" class="text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-extrabold file:bg-blue-50 file:text-blue-600 hover:file:bg-blue-100 cursor-pointer">
                            <p class="text-[10px] text-slate-400 font-semibold mt-1">Format: JPG, PNG, WEBP. Maks 2MB.</p>
                            @error('editImage') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                {{-- Nama Item --}}
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1.5">Nama Item *</label>
                    <input type="text" wire:model="editItemName" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:border-blue-500">
                    @error('editItemName') <span class="text-red-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    {{-- Kategori --}}
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1.5">Kategori</label>
                        <input type="text" wire:model="editCategory" placeholder="Contoh: ROKOK / E-MONEY" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:border-blue-500">
                    </div>
                    {{-- Merek --}}
                    <div>
                        <label class="block text-[10px] font-black text-slate-500 uppercase tracking-wider mb-1.5">Merek</label>
                        <input type="text" wire:model="editBrand" placeholder="Contoh: SURYA / TELKOMSEL" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:outline-none focus:border-blue-500">
                    </div>
                </div>

                {{-- Actions --}}
                <div class="flex gap-3 justify-end pt-4 border-t border-slate-100">
                    <button type="button" wire:click="closeEditModal" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" wire:loading.attr="disabled" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-xs font-black transition-all shadow-sm shadow-blue-600/20 cursor-pointer disabled:opacity-60">
                        <span wire:loading.remove wire:target="saveProduct">Simpan Perubahan</span>
                        <span wire:loading wire:target="saveProduct" class="flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                            Menyimpan...
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- ===== MODAL PREVIEW GAMBAR BESAR ===== --}}
    @if($showImageModal)
    <div class="fixed inset-0 bg-slate-950/70 backdrop-blur-md flex items-center justify-center z-50 p-4 animate-in fade-in duration-200" wire:click.self="closeImageModal">
        <div class="relative max-w-2xl w-full bg-white rounded-3xl overflow-hidden shadow-2xl border border-slate-100/20">
            {{-- Header Modal --}}
            <div class="flex items-center justify-between p-4 px-6 bg-slate-900 text-white">
                <div class="truncate pr-4">
                    <h4 class="text-xs font-black text-white truncate">{{ $previewImageTitle ?: 'Preview Gambar Produk' }}</h4>
                </div>
                <button wire:click="closeImageModal" class="p-1 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-colors cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>
            {{-- Body Image Container --}}
            <div class="p-4 bg-slate-950 flex items-center justify-center min-h-[300px] max-h-[70vh]">
                <img src="{{ $previewImageUrl }}" alt="{{ $previewImageTitle }}" class="max-h-[65vh] w-auto max-w-full object-contain rounded-2xl shadow-lg">
            </div>
        </div>
    </div>
    @endif
</div>
