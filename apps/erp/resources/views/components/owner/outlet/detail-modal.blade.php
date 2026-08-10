    <!-- Outlet Detail Modal -->
    @if($showDetailModal && $selectedOutlet)
    <div x-data="{ show: true }" x-show="show" class="fixed inset-0 bg-slate-900/40 backdrop-blur-md flex items-start sm:items-center justify-center z-50 py-8 px-4 md:py-12 overflow-y-auto" x-transition.opacity>
        <div class="fixed inset-0" wire:click="closeDetailModal"></div>
        <div class="relative bg-white rounded-3xl w-full max-w-[440px] shadow-2xl overflow-hidden max-h-[90vh] sm:max-h-[80vh] flex flex-col my-auto">
            <!-- Header Modal -->
            <div class="bg-gradient-to-br from-slate-900 to-slate-800 p-6 text-white relative flex-shrink-0">
                <button wire:click="closeDetailModal" class="absolute top-4 right-4 bg-white/10 hover:bg-white/20 text-white rounded-full p-1 transition-colors cursor-pointer border-none flex items-center justify-center">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 bg-white/10 border border-white/20 rounded-2xl flex items-center justify-center font-black text-white text-xl shadow-lg shadow-black/10">
                        <i data-lucide="store" class="w-7 h-7 text-blue-400"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-black tracking-tight">{{ $selectedOutlet->name }}</h2>
                        <div class="text-[10px] font-bold text-slate-300 tracking-wider uppercase mt-1 flex items-center gap-1.5">
                            <span>Kode: <span class="font-mono text-white">{{ $selectedOutlet->code }}</span></span>
                            <span>•</span>
                            <span>Kategori: <span class="text-white">{{ $selectedOutlet->category ?: 'N/A' }}</span></span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Body Modal -->
            <div class="flex-1 overflow-y-auto p-6 space-y-6">
                <!-- Status Badge -->
                <div class="flex items-center justify-between bg-slate-50 border border-slate-100 p-3.5 rounded-2xl">
                    <span class="text-[10px] font-black uppercase text-slate-400 tracking-wider">Status Operasional</span>
                    @if($selectedOutlet->status === 'active')
                        <span class="bg-emerald-50 text-emerald-700 border border-emerald-100 px-3 py-1 rounded-full text-[10px] font-black uppercase">🟢 Aktif</span>
                    @elseif($selectedOutlet->status === 'under_construction')
                        <span class="bg-amber-50 text-amber-700 border border-amber-100 px-3 py-1 rounded-full text-[10px] font-black uppercase">🟡 Pembangunan</span>
                    @else
                        <span class="bg-red-50 text-red-750 border border-red-100 px-3 py-1 rounded-full text-[10px] font-black uppercase">🔴 Nonaktif</span>
                    @endif
                </div>

                <!-- Informasi Operasional -->
                <div class="space-y-3">
                    <h4 class="text-[10px] font-black uppercase tracking-wider text-slate-400 flex items-center gap-1.5 border-b border-slate-100 pb-1.5">
                        <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                        <span>Informasi Operasional</span>
                    </h4>
                    <div class="grid grid-cols-2 gap-4 text-xs">
                        <div class="bg-slate-50/50 p-3 rounded-2xl border border-slate-100/50">
                            <span class="text-[10px] text-slate-400 font-bold block mb-1">Kepala Toko (PIC)</span>
                            <span class="font-extrabold text-slate-800">{{ $selectedOutlet->pic_name ?: 'Belum Ditunjuk' }}</span>
                        </div>
                        <div class="bg-slate-50/50 p-3 rounded-2xl border border-slate-100/50">
                            <span class="text-[10px] text-slate-400 font-bold block mb-1">Nomor Telepon</span>
                            <span class="font-extrabold text-slate-800">{{ $selectedOutlet->phone_number ?: '-' }}</span>
                        </div>
                        <div class="bg-slate-50/50 p-3 rounded-2xl border border-slate-100/50 col-span-2">
                            <span class="text-[10px] text-slate-400 font-bold block mb-1">Jam Operasional</span>
                            <span class="font-extrabold text-blue-600 flex items-center gap-1">
                                <i data-lucide="clock" class="w-3.5 h-3.5 inline"></i>
                                <span>{{ substr($selectedOutlet->opening_time, 0, 5) }}</span> - <span>{{ substr($selectedOutlet->closing_time, 0, 5) }}</span> WIB
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Target & Jangkauan -->
                <div class="space-y-3">
                    <h4 class="text-[10px] font-black uppercase tracking-wider text-slate-450 flex items-center gap-1.5 border-b border-slate-100 pb-1.5">
                        <i data-lucide="trending-up" class="w-3.5 h-3.5"></i>
                        <span>Target & Jangkauan Absensi</span>
                    </h4>
                    <div class="grid grid-cols-2 gap-4 text-xs">
                        <div class="bg-slate-50/50 p-3 rounded-2xl border border-slate-100/50 col-span-2 flex items-center justify-between">
                            <div>
                                <span class="text-[10px] text-slate-400 font-bold block mb-1">Target Sales Bulanan</span>
                                <span class="font-black text-slate-900 text-sm">Rp {{ number_format($selectedOutlet->target_monthly, 0, ',', '.') }}</span>
                            </div>
                            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                                <i data-lucide="target" class="w-5 h-5"></i>
                            </div>
                        </div>
                        <div class="bg-slate-50/50 p-3 rounded-2xl border border-slate-100/50 col-span-2">
                            <span class="text-[10px] text-slate-400 font-bold block mb-1">Koordinat GPS</span>
                            <span class="font-mono text-slate-700 flex items-center gap-1">
                                <i data-lucide="map-pin" class="w-3.5 h-3.5 inline text-red-500"></i>
                                <span>{{ $selectedOutlet->coord_lat ?: '-' }}</span>, <span>{{ $selectedOutlet->coord_long ?: '-' }}</span>
                            </span>
                        </div>
                        <div class="bg-slate-50/50 p-3 rounded-2xl border border-slate-100/50 col-span-2">
                            <span class="text-[10px] text-slate-400 font-bold block mb-1">Radius Absensi</span>
                            <span class="font-extrabold text-slate-800">{{ $selectedOutlet->radius_check }} Meter</span>
                        </div>
                    </div>
                </div>

                <!-- Alamat -->
                <div class="space-y-2">
                    <h4 class="text-[10px] font-black uppercase tracking-wider text-slate-400 flex items-center gap-1.5 border-b border-slate-100 pb-1.5">
                        <i data-lucide="navigation" class="w-3.5 h-3.5"></i>
                        <span>Alamat Lengkap</span>
                    </h4>
                    <p class="text-xs font-semibold text-slate-600 leading-relaxed bg-slate-50/50 p-3.5 rounded-2xl border border-slate-100/50">{{ $selectedOutlet->address ?: '-' }}</p>
                </div>
            </div>
            
            <!-- Footer -->
            <div class="p-4 bg-slate-50 border-t border-slate-100 flex justify-between items-center flex-shrink-0">
                <button wire:click="viewEmployees({{ $selectedOutlet->id }})" class="bg-emerald-50 hover:bg-emerald-100 border border-emerald-100 text-emerald-600 px-4 py-2.5 rounded-xl text-xs font-bold transition-all inline-flex items-center gap-1.5 cursor-pointer" title="Lihat Karyawan">
                    <i data-lucide="users" class="w-3.5 h-3.5"></i>
                    <span>Lihat Karyawan</span>
                </button>
                <button wire:click="closeDetailModal" class="bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 px-5 py-2.5 rounded-xl text-xs font-bold transition-all cursor-pointer">Tutup Detail</button>
            </div>
        </div>
    </div>
    @endif
