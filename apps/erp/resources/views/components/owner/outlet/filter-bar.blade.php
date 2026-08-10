        <!-- Toolbar: Search & Filters -->
        <div class="p-5 bg-slate-50/50 border-b border-slate-100/80 flex flex-col lg:flex-row gap-4 items-center">
            <div class="relative w-full lg:flex-1">
                <i data-lucide="search" class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari kode, nama outlet, atau alamat..." 
                    class="w-full bg-white border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 pl-11 pr-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400">
            </div>

            <div class="flex flex-col sm:flex-row gap-4 w-full lg:w-auto">
                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-wider whitespace-nowrap">Status:</label>
                    <select wire:model.live="filterStatus" class="w-full sm:w-auto bg-white border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-650 outline-none cursor-pointer">
                        <option value="">Semua Status</option>
                        <option value="active">🟢 Aktif</option>
                        <option value="under_construction">🟡 Pembangunan</option>
                        <option value="inactive">🔴 Nonaktif</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <label class="text-[10px] font-black text-slate-400 uppercase tracking-wider whitespace-nowrap">Kategori:</label>
                    <select wire:model.live="filterCategory" class="w-full sm:w-auto bg-white border border-slate-200 px-4 py-2.5 rounded-2xl text-xs font-bold text-slate-650 outline-none cursor-pointer">
                        <option value="">Semua Kategori</option>
                        <option value="R1">R1</option>
                        <option value="R2">R2</option>
                        <option value="R3">R3</option>
                    </select>
                </div>
            </div>
        </div>
