     <!-- Outlet Form Modal (Add / Edit) -->
    @if($showFormModal)
    <div x-data="{ show: true }" x-show="show" class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 py-8 px-4 md:py-12 overflow-y-auto" x-transition.opacity>
        <div class="fixed inset-0" wire:click="closeFormModal"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-[440px] shadow-2xl overflow-hidden max-h-[90vh] sm:max-h-[80vh] flex flex-col my-auto">
            <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                        <i data-lucide="store" class="w-4.5 h-4.5"></i>
                    </div>
                    <h3 class="text-sm font-black text-slate-900">{{ $formTitle }}</h3>
                </div>
                <button wire:click="closeFormModal" class="text-slate-400 hover:text-slate-600 cursor-pointer p-1 transition-colors border-none bg-transparent">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            
            <form wire:submit.prevent="saveOutlet" class="flex-1 overflow-y-auto p-6 space-y-6">
                <!-- Group 1: Informasi Utama -->
                <div class="space-y-4">
                    <h4 class="text-[10px] font-black uppercase tracking-wider text-blue-600 flex items-center gap-1.5 border-b border-slate-100 pb-1.5">
                        <i data-lucide="info" class="w-3.5 h-3.5"></i>
                        <span>Informasi Utama</span>
                    </h4>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Kode Cabang</label>
                            <input type="text" wire:model="code" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400" placeholder="Contoh: TKCAB99" required>
                            @error('code') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                        </div>
                        
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Nama Outlet</label>
                            <input type="text" wire:model="name" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400" placeholder="Contoh: MS - SUKAMAKMUR" required>
                            @error('name') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Kategori</label>
                                <input type="text" wire:model="category" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400" placeholder="R1 / R2 / R3">
                                @error('category') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Status</label>
                                <select wire:model="status" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer" required>
                                    <option value="active">🟢 Aktif</option>
                                    <option value="under_construction">🟡 Pembangunan</option>
                                    <option value="inactive">🔴 Nonaktif</option>
                                </select>
                                @error('status') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Target Bulanan (Rp)</label>
                            <input type="number" wire:model="target_monthly" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400" required>
                            @error('target_monthly') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <!-- Group 2: PIC & Jam Operasional -->
                <div class="space-y-4">
                    <h4 class="text-[10px] font-black uppercase tracking-wider text-blue-600 flex items-center gap-1.5 border-b border-slate-100 pb-1.5">
                        <i data-lucide="user" class="w-3.5 h-3.5"></i>
                        <span>PIC & Jam Operasional</span>
                    </h4>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Nama PIC (Kepala Toko)</label>
                            <input type="text" wire:model="pic_name" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400" placeholder="Nama PIC">
                            @error('pic_name') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                        </div>
                        
                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Nomor Telepon</label>
                            <input type="text" wire:model="phone_number" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400" placeholder="Nomor Telepon">
                            @error('phone_number') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Jam Buka</label>
                                <input type="time" wire:model="opening_time" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer" required>
                                @error('opening_time') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Jam Tutup</label>
                                <input type="time" wire:model="closing_time" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 cursor-pointer" required>
                                @error('closing_time') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Group 3: Koordinat GPS & Lokasi Absensi -->
                <div class="space-y-4">
                    <h4 class="text-[10px] font-black uppercase tracking-wider text-blue-600 flex items-center gap-1.5 border-b border-slate-100 pb-1.5">
                        <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                        <span>Koordinat & Jangkauan Absensi</span>
                    </h4>
                    
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Latitude</label>
                                <input type="number" step="any" wire:model="coord_lat" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400" placeholder="-6.123456">
                                @error('coord_lat') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                            
                            <div>
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Longitude</label>
                                <input type="number" step="any" wire:model="coord_long" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400" placeholder="107.123456">
                                @error('coord_long') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wider mb-2">Radius Absensi (Meter)</label>
                            <input type="number" wire:model="radius_check" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-2.5 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400" required>
                            @error('radius_check') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <!-- Group 4: Alamat -->
                <div class="space-y-4">
                    <h4 class="text-[10px] font-black uppercase tracking-wider text-blue-600 flex items-center gap-1.5 border-b border-slate-100 pb-1.5">
                        <i data-lucide="navigation" class="w-3.5 h-3.5"></i>
                        <span>Alamat Lengkap</span>
                    </h4>
                    
                    <div>
                        <textarea wire:model="address" rows="3" class="w-full bg-slate-50 border border-slate-200 focus:border-blue-500 focus:bg-white focus:ring-4 focus:ring-blue-500/10 px-4 py-3 rounded-2xl text-xs font-semibold transition-all outline-none text-slate-800 placeholder-slate-400" placeholder="Tulis alamat lengkap outlet..."></textarea>
                        @error('address') <span class="text-red-500 text-[10px] font-bold mt-1.5 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="flex gap-3 justify-end pt-4 border-t border-slate-100">
                    <button type="button" wire:click="closeFormModal" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">Batal</button>
                    <button type="submit" class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white px-5 py-2.5 rounded-xl text-xs font-black transition-all shadow-lg shadow-blue-500/10 cursor-pointer">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
    @endif
